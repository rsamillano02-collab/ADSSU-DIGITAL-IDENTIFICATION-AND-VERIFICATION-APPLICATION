/**
 * ADSSU Digital Identification & Verification Application
 * High-Resolution Optical Scanner Engine
 * - Supports QR Codes & Barcodes (Back of ID) + Registered ID Number OCR (Front of ID)
 * - Works on Cellphone Screens, Computer Monitors/Software, and Printed ID Cards
 * - Anti-Blur Sharpness & Stability Gate + Freeze-Frame Crisp Capture
 */
(function (global) {
  'use strict';

  /**
   * Extract clean token or ID number from raw QR URLs, prefixes, or text.
   */
  function extractVerificationToken(rawText) {
    if (!rawText || typeof rawText !== 'string') return '';
    const trimmed = rawText.trim();
    if (!trimmed) return '';

    // 1. Parse URL query parameters (e.g. https://.../verify.php?token=adssu_qr_...)
    if (/^https?:\/\//i.test(trimmed) || /verify\.php/i.test(trimmed)) {
      try {
        const urlObj = new URL(trimmed, window.location.origin);
        const paramKeys = ['token', 'query', 'id', 'scan_input'];
        for (const k of paramKeys) {
          const val = urlObj.searchParams.get(k);
          if (val && val.trim()) return val.trim();
        }
      } catch (e) {
        const match = trimmed.match(/[?&](?:token|query|id)=([^&#]+)/i);
        if (match && match[1]) {
          try { return decodeURIComponent(match[1]).trim(); } catch (_) { return match[1].trim(); }
        }
      }
    }

    // 2. Strip common printed card label prefixes
    return trimmed
      .replace(/^(?:student\s*no\.?|employee\s*no\.?|id\s*(?:no\.?|number)?)\s*[:#]?\s*/i, '')
      .trim();
  }

  /**
   * Validate whether a decoded string is a plausible ADSSU ID, token, or verification URL.
   */
  function isValidIdCandidate(str) {
    if (!str || typeof str !== 'string') return false;
    const extracted = extractVerificationToken(str);
    if (!extracted || extracted.length < 3) return false;
    return /^[A-Z0-9_\-\.\:\/]{3,128}$/i.test(extracted);
  }

  /**
   * Extract plausible registered ID numbers from raw OCR text (front of ID card).
   */
  function extractIdCandidatesFromOcrText(rawText) {
    if (!rawText || typeof rawText !== 'string') return [];
    const normalized = rawText.replace(/\r/g, '\n');
    const candidates = [];
    const seen = new Set();

    function addCandidate(val) {
      if (!val) return;
      const cleaned = val.trim().replace(/\s+/g, '');
      if (cleaned.length < 4 || cleaned.length > 32) return;
      if (!seen.has(cleaned)) {
        seen.add(cleaned);
        candidates.push(cleaned);
      }
    }

    // Helper: fix common OCR digit confusions inside numeric segments
    function fixNumericLookalikes(str) {
      return str
        .replace(/[OoQD]/g, '0')
        .replace(/[Il|!]/g, '1')
        .replace(/[Zz]/g, '2')
        .replace(/[Ss]/g, '5')
        .replace(/[Bb]/g, '8');
    }

    // 1. Explicit label patterns on the same line: "Student No. 2024-0001", "Employee No. EMP-001", "ID No: ..."
    const labelRegex = /(?:student|employee|faculty|staff|id)[ \t]*(?:no\.?|number|num|#)[ \t]*[:.\-]?[ \t]*([A-Z0-9][A-Z0-9\- ]{3,22}[A-Z0-9])/gi;
    let m;
    while ((m = labelRegex.exec(normalized)) !== null) {
      const rawId = m[1].trim();
      if (/\d/.test(rawId)) {
        addCandidate(rawId);
        addCandidate(fixNumericLookalikes(rawId));
      }
    }

    // 2. Standard ADSSU year-dash-serial patterns: e.g. 2024-0001, 2023-10423
    const yearDashRegex = /\b([12][09][0-9OIl]{2})\s*[-–—]\s*([0-9OIl]{3,7})\b/gi;
    while ((m = yearDashRegex.exec(normalized)) !== null) {
      const fixed = fixNumericLookalikes(m[1]) + '-' + fixNumericLookalikes(m[2]);
      addCandidate(fixed);
    }

    // 3. Prefixed IDs: ADSSU-2024-00001, EMP-2024-001, FAC-001, STU-001
    const prefixRegex = /\b((?:ADSSU|EMP|FAC|STU|ID)[-\s]?[A-Z0-9]{2,6}(?:[-\s]?[A-Z0-9]{2,8})?)\b/gi;
    while ((m = prefixRegex.exec(normalized)) !== null) {
      addCandidate(m[1].toUpperCase());
    }

    // 4. Standalone alphanumeric/numeric ID tokens (6 to 12 chars with digits)
    const tokenRegex = /\b([A-Z0-9]{2,5}[-]?[0-9OIl]{4,8})\b/gi;
    while ((m = tokenRegex.exec(normalized)) !== null) {
      const tok = m[1];
      if (/\d/.test(tok) && !/^(19|20)\d{2}$/.test(tok)) {
        addCandidate(tok);
      }
    }

    return candidates;
  }

  /**
   * Compute Laplacian-like edge sharpness score and motion stability on a grayscale ROI.
   * Returns { sharpness: number (0-100), isSharp: boolean, motion: number, isSteady: boolean }
   */
  function analyzeFrameQuality(ctx, width, height, prevGray) {
    const imgData = ctx.getImageData(0, 0, width, height).data;
    const len = width * height;
    const gray = new Uint8Array(len);

    let motionSum = 0;
    for (let i = 0, p = 0; i < len; i++, p += 4) {
      const g = (imgData[p] * 77 + imgData[p + 1] * 150 + imgData[p + 2] * 29) >> 8;
      gray[i] = g;
      if (prevGray && prevGray.length === len) {
        motionSum += Math.abs(g - prevGray[i]);
      }
    }

    // Laplacian energy on interior pixels
    let lapSum = 0;
    let count = 0;
    for (let y = 1; y < height - 1; y++) {
      const row = y * width;
      for (let x = 1; x < width - 1; x++) {
        const idx = row + x;
        const lap = Math.abs(
          4 * gray[idx] - gray[idx - 1] - gray[idx + 1] - gray[idx - width] - gray[idx + width]
        );
        lapSum += lap;
        count++;
      }
    }

    const avgLap = count > 0 ? lapSum / count : 0;
    const avgMotion = prevGray ? motionSum / len : 0;

    // Normalize sharpness: typical blurry frame < 4.5, sharp screen/card > 6.0
    const sharpness = Math.min(100, Math.round((avgLap / 18) * 100));
    const isSharp = avgLap >= 4.2;
    const isSteady = !prevGray || avgMotion < 12;

    return {
      sharpness,
      avgLap,
      isSharp,
      motion: avgMotion,
      isSteady,
      gray
    };
  }

  /**
   * Apply contrast stretching + adaptive sharpening to ImageData (helps with screen glare & low-contrast prints).
   */
  function enhanceContrastForScreen(imageData) {
    const src = imageData.data;
    const out = new Uint8ClampedArray(src.length);
    let min = 255;
    let max = 0;

    for (let i = 0; i < src.length; i += 4) {
      const lum = (src[i] * 77 + src[i + 1] * 150 + src[i + 2] * 29) >> 8;
      if (lum < min) min = lum;
      if (lum > max) max = lum;
    }

    const range = Math.max(16, max - min);
    const scale = 255 / range;

    for (let i = 0; i < src.length; i += 4) {
      const lum = (src[i] * 77 + src[i + 1] * 150 + src[i + 2] * 29) >> 8;
      let stretched = (lum - min) * scale;
      // Gentle S-curve contrast boost
      stretched = stretched < 128
        ? Math.max(0, stretched * 0.85)
        : Math.min(255, 255 - (255 - stretched) * 0.85);
      out[i] = stretched;
      out[i + 1] = stretched;
      out[i + 2] = stretched;
      out[i + 3] = 255;
    }

    return new ImageData(out, imageData.width, imageData.height);
  }

  /**
   * Create an AdssuOpticalScanner instance bound to DOM elements and callbacks.
   */
  function createScanner(options) {
    const cfg = Object.assign({
      videoEl: null,
      analysisCanvas: null,
      freezeCanvas: null,
      reticleEl: null,
      sharpnessBadgeEl: null,
      mode: 'auto', // 'auto' | 'qr' | 'ocr'
      onCodeDetected: function () {},
      onOcrCandidates: function () {},
      onStatusNotice: function () {},
      onFrameFrozen: function () {},
      onFrameUnfrozen: function () {},
      onCameraStarted: function () {},
      onCameraStopped: function () {},
      onCameraError: function () {}
    }, options || {});

    let mediaStream = null;
    let videoTrack = null;
    let isStreaming = false;
    let isLocked = false;
    let isFrozen = false;
    let animFrameId = null;
    let currentFacingMode = 'environment';
    let currentDeviceId = null;
    let isTorchActive = false;
    let scanMode = cfg.mode;

    let barcodeDetector = null;
    let html5QrFallback = null;
    let ocrWorker = null;
    let ocrInitPromise = null;
    let isOcrBusy = false;
    let lastOcrRunTime = 0;

    // Offscreen canvas for fast sharpness analysis
    const sharpCanvas = document.createElement('canvas');
    sharpCanvas.width = 200;
    sharpCanvas.height = 140;
    const sharpCtx = sharpCanvas.getContext('2d', { willReadFrequently: true });
    let prevGrayFrame = null;
    let latestQuality = { sharpness: 0, isSharp: false, isSteady: true };

    const analysisCtx = cfg.analysisCanvas
      ? cfg.analysisCanvas.getContext('2d', { willReadFrequently: true })
      : null;

    // Initialize Native BarcodeDetector
    if ('BarcodeDetector' in window) {
      BarcodeDetector.getSupportedFormats()
        .then((formats) => {
          barcodeDetector = new BarcodeDetector({ formats });
        })
        .catch(() => {});
    }

    // Initialize Html5Qrcode for file fallback if available
    if (typeof Html5Qrcode !== 'undefined' && cfg.analysisCanvas && cfg.analysisCanvas.id) {
      try {
        html5QrFallback = new Html5Qrcode(cfg.analysisCanvas.id, { verbose: false });
      } catch (e) {}
    }

    /**
     * Lazy-initialize Tesseract OCR worker in background
     */
    async function ensureOcrWorker() {
      if (ocrWorker) return ocrWorker;
      if (ocrInitPromise) return ocrInitPromise;
      if (typeof Tesseract === 'undefined' || !Tesseract.createWorker) {
        return null;
      }
      ocrInitPromise = Tesseract.createWorker('eng', 1, {
        logger: function () {}
      }).then((worker) => {
        ocrWorker = worker;
        return worker;
      }).catch((err) => {
        console.warn('Tesseract OCR init failed:', err);
        ocrInitPromise = null;
        return null;
      });
      return ocrInitPromise;
    }

    // Pre-warm OCR worker shortly after load if in auto or ocr mode
    if (scanMode === 'auto' || scanMode === 'ocr') {
      setTimeout(() => { ensureOcrWorker(); }, 1200);
    }

    function setMode(newMode) {
      scanMode = newMode;
      if (newMode === 'auto' || newMode === 'ocr') {
        ensureOcrWorker();
      }
    }

    function getMode() {
      return scanMode;
    }

    function setLocked(locked) {
      isLocked = !!locked;
    }

    function getIsLocked() {
      return isLocked;
    }

    function getIsStreaming() {
      return isStreaming;
    }

    /**
     * Freeze the sharpest crisp frame onto freezeCanvas so there is zero blur
     */
    function freezeCurrentFrame(sourceEl) {
      const src = sourceEl || cfg.videoEl;
      if (!src || !cfg.freezeCanvas) return;

      const w = src.videoWidth || src.naturalWidth || src.width || 1280;
      const h = src.videoHeight || src.naturalHeight || src.height || 720;
      if (!w || !h) return;

      cfg.freezeCanvas.width = w;
      cfg.freezeCanvas.height = h;
      const fCtx = cfg.freezeCanvas.getContext('2d');
      fCtx.drawImage(src, 0, 0, w, h);
      cfg.freezeCanvas.style.display = 'block';
      if (cfg.reticleEl) {
        cfg.reticleEl.style.opacity = '0';
      }
      isFrozen = true;
      cfg.onFrameFrozen({ width: w, height: h, sharpness: latestQuality.sharpness });
    }

    function unfreezeFrame() {
      if (cfg.freezeCanvas) {
        cfg.freezeCanvas.style.display = 'none';
      }
      if (cfg.reticleEl) {
        cfg.reticleEl.style.opacity = '1';
      }
      isFrozen = false;
      cfg.onFrameUnfrozen();
    }

    /**
     * Apply continuous autofocus & optimal camera settings for screens/cards
     */
    async function applyOptimalTrackConstraints(track) {
      if (!track || !track.getCapabilities || !track.applyConstraints) return;
      try {
        const caps = track.getCapabilities();
        const adv = [];
        if (caps.focusMode && caps.focusMode.includes('continuous')) {
          adv.push({ focusMode: 'continuous' });
        }
        if (caps.exposureMode && caps.exposureMode.includes('continuous')) {
          adv.push({ exposureMode: 'continuous' });
        }
        if (caps.whiteBalanceMode && caps.whiteBalanceMode.includes('continuous')) {
          adv.push({ whiteBalanceMode: 'continuous' });
        }
        if (adv.length > 0) {
          await track.applyConstraints({ advanced: adv });
        }
      } catch (e) {}
    }

    /**
     * Trigger manual tap-to-refocus
     */
    async function refocusCamera() {
      if (!videoTrack || !videoTrack.getCapabilities) return;
      try {
        const caps = videoTrack.getCapabilities();
        if (caps.focusMode) {
          if (caps.focusMode.includes('single-shot')) {
            await videoTrack.applyConstraints({ advanced: [{ focusMode: 'single-shot' }] });
          }
          if (caps.focusMode.includes('continuous')) {
            setTimeout(() => {
              videoTrack.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
            }, 350);
          }
        }
        cfg.onStatusNotice('REFOCUSING LENS...', 'info');
      } catch (e) {}
    }

    async function getRobustMediaStream() {
      const isMobile = /android|iphone|ipad|ipod/i.test(navigator.userAgent) || window.innerWidth < 992;
      const attempts = [
        currentDeviceId
          ? { video: { deviceId: { exact: currentDeviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } } }
          : null,
        isMobile
          ? { video: { facingMode: { exact: currentFacingMode }, width: { ideal: 1920 }, height: { ideal: 1080 } } }
          : null,
        { video: { facingMode: { ideal: currentFacingMode }, width: { ideal: 1920 }, height: { ideal: 1080 } } },
        { video: { facingMode: { ideal: currentFacingMode }, width: { ideal: 1280 }, height: { ideal: 720 } } },
        { video: { facingMode: currentFacingMode } },
        { video: true }
      ].filter(Boolean);

      let lastErr = null;
      for (const constraint of attempts) {
        try {
          const stream = await navigator.mediaDevices.getUserMedia(constraint);
          if (stream) return stream;
        } catch (err) {
          lastErr = err;
        }
      }
      throw lastErr || new Error('Unable to access camera');
    }

    async function startCamera(deviceId) {
      if (deviceId !== undefined) currentDeviceId = deviceId;
      try {
        mediaStream = await getRobustMediaStream();
        videoTrack = mediaStream.getVideoTracks()[0];
        await applyOptimalTrackConstraints(videoTrack);

        const video = cfg.videoEl;
        video.srcObject = mediaStream;
        video.setAttribute('playsinline', 'true');
        video.setAttribute('autoplay', 'true');
        video.muted = true;
        video.style.display = 'block';

        video.onloadedmetadata = function () {
          if (window.innerWidth < 768 && video.videoWidth > 0 && video.videoHeight > 0) {
            const wrapper = video.closest('.camera-live-wrapper');
            if (wrapper) {
              const ratio = Math.max(0.65, Math.min(1.78, video.videoWidth / video.videoHeight));
              wrapper.style.aspectRatio = ratio.toFixed(3);
            }
          }
        };

        try {
          await video.play();
        } catch (e) {
          video.oncanplay = () => video.play();
        }

        isStreaming = true;
        isLocked = false;
        unfreezeFrame();

        const caps = (videoTrack && videoTrack.getCapabilities) ? videoTrack.getCapabilities() : {};
        cfg.onCameraStarted({
          hasTorch: !!caps.torch,
          hasZoom: !!caps.zoom,
          zoomCaps: caps.zoom || null,
          settings: videoTrack && videoTrack.getSettings ? videoTrack.getSettings() : {}
        });

        startLoop();
      } catch (err) {
        cfg.onCameraError(err);
      }
    }

    function stopCamera() {
      if (animFrameId) {
        cancelAnimationFrame(animFrameId);
        animFrameId = null;
      }
      if (mediaStream) {
        mediaStream.getTracks().forEach((t) => t.stop());
        mediaStream = null;
      }
      if (cfg.videoEl) {
        cfg.videoEl.srcObject = null;
      }
      isStreaming = false;
      isLocked = false;
      isTorchActive = false;
      videoTrack = null;
      prevGrayFrame = null;
      unfreezeFrame();
      cfg.onCameraStopped();
    }

    async function flipCamera() {
      currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
      currentDeviceId = null;
      if (isStreaming) {
        stopCamera();
        setTimeout(() => startCamera(null), 180);
      }
      return currentFacingMode;
    }

    async function toggleTorch() {
      if (!videoTrack || !videoTrack.getCapabilities) return false;
      const caps = videoTrack.getCapabilities();
      if (!caps.torch) return false;
      isTorchActive = !isTorchActive;
      try {
        await videoTrack.applyConstraints({ advanced: [{ torch: isTorchActive }] });
      } catch (e) {}
      return isTorchActive;
    }

    async function setZoom(zoomValue) {
      if (!videoTrack || !videoTrack.getCapabilities) return;
      const caps = videoTrack.getCapabilities();
      if (!caps.zoom) return;
      try {
        await videoTrack.applyConstraints({ advanced: [{ zoom: Number(zoomValue) }] });
      } catch (e) {}
    }

    /**
     * Decode QR / Barcode from a canvas or video element using BarcodeDetector + multi-pass jsQR
     */
    async function decodeQrOrBarcodeFromSource(sourceEl) {
      // 1. Hardware-accelerated BarcodeDetector
      if (barcodeDetector) {
        try {
          const barcodes = await barcodeDetector.detect(sourceEl);
          if (barcodes && barcodes.length > 0) {
            for (const bc of barcodes) {
              if (isValidIdCandidate(bc.rawValue)) {
                return extractVerificationToken(bc.rawValue);
              }
            }
          }
        } catch (e) {}
      }

      // 2. High-Resolution jsQR (works on all browsers, screens, dark-mode, printed cards)
      if (typeof jsQR !== 'undefined' && cfg.analysisCanvas && analysisCtx) {
        const srcW = sourceEl.videoWidth || sourceEl.naturalWidth || sourceEl.width;
        const srcH = sourceEl.videoHeight || sourceEl.naturalHeight || sourceEl.height;
        if (!srcW || !srcH) return null;

        // Scale down only if > 1280px wide to keep 30fps smooth while staying razor sharp
        const scale = srcW > 1280 ? (1280 / srcW) : 1;
        const w = Math.round(srcW * scale);
        const h = Math.round(srcH * scale);

        cfg.analysisCanvas.width = w;
        cfg.analysisCanvas.height = h;
        analysisCtx.drawImage(sourceEl, 0, 0, w, h);

        // Pass A: Center ROI (where reticle is, faster & higher effective density)
        const roiW = Math.round(w * 0.72);
        const roiH = Math.round(h * 0.72);
        const roiX = Math.round((w - roiW) / 2);
        const roiY = Math.round((h - roiH) / 2);

        const roiData = analysisCtx.getImageData(roiX, roiY, roiW, roiH);
        let qr = jsQR(roiData.data, roiW, roiH, { inversionAttempts: 'attemptBoth' });
        if (qr && qr.data && isValidIdCandidate(qr.data)) {
          return extractVerificationToken(qr.data);
        }

        // Pass B: Contrast-enhanced ROI (cuts through cellphone screen glare / backlight)
        const enhancedRoi = enhanceContrastForScreen(roiData);
        qr = jsQR(enhancedRoi.data, roiW, roiH, { inversionAttempts: 'attemptBoth' });
        if (qr && qr.data && isValidIdCandidate(qr.data)) {
          return extractVerificationToken(qr.data);
        }

        // Pass C: Full frame fallback
        const fullData = analysisCtx.getImageData(0, 0, w, h);
        qr = jsQR(fullData.data, w, h, { inversionAttempts: 'attemptBoth' });
        if (qr && qr.data && isValidIdCandidate(qr.data)) {
          return extractVerificationToken(qr.data);
        }
      }

      return null;
    }

    /**
     * Run OCR on a high-res contrast-enhanced ROI of the source element to find registered ID numbers
     */
    async function decodeIdNumberViaOcr(sourceEl) {
      const worker = await ensureOcrWorker();
      if (!worker || !cfg.analysisCanvas || !analysisCtx) return [];

      const srcW = sourceEl.videoWidth || sourceEl.naturalWidth || sourceEl.width;
      const srcH = sourceEl.videoHeight || sourceEl.naturalHeight || sourceEl.height;
      if (!srcW || !srcH) return [];

      // Crop center reticle area at high resolution (up to 1440px) for crisp text
      const cropW = Math.round(srcW * 0.80);
      const cropH = Math.round(srcH * 0.70);
      const cropX = Math.round((srcW - cropW) / 2);
      const cropY = Math.round((srcH - cropH) / 2);

      const targetW = Math.min(1440, cropW);
      const targetH = Math.round(cropH * (targetW / cropW));

      cfg.analysisCanvas.width = targetW;
      cfg.analysisCanvas.height = targetH;
      analysisCtx.drawImage(sourceEl, cropX, cropY, cropW, cropH, 0, 0, targetW, targetH);

      // Enhance contrast for both cellphone screens and printed cards
      const imgData = analysisCtx.getImageData(0, 0, targetW, targetH);
      const enhanced = enhanceContrastForScreen(imgData);
      analysisCtx.putImageData(enhanced, 0, 0);

      const { data } = await worker.recognize(cfg.analysisCanvas);
      if (data && data.text) {
        return extractIdCandidatesFromOcrText(data.text);
      }
      return [];
    }

    /**
     * Update live sharpness UI indicator
     */
    function updateSharpnessUI(quality) {
      if (cfg.reticleEl) {
        if (!quality.isSharp && !isLocked) {
          cfg.reticleEl.classList.add('state-blurry');
        } else {
          cfg.reticleEl.classList.remove('state-blurry');
        }
      }
      if (cfg.sharpnessBadgeEl) {
        if (isFrozen || isLocked) {
          cfg.sharpnessBadgeEl.className = 'badge bg-success text-white font-monospace shadow-sm';
          cfg.sharpnessBadgeEl.innerHTML = `<i class="fas fa-lock me-1"></i> CAPTURED &bull; SHARP (${quality.sharpness}%)`;
        } else if (quality.isSharp && quality.isSteady) {
          cfg.sharpnessBadgeEl.className = 'badge bg-success bg-opacity-75 text-white font-monospace';
          cfg.sharpnessBadgeEl.innerHTML = `<i class="fas fa-crosshairs me-1"></i> SHARP &bull; READY (${quality.sharpness}%)`;
        } else {
          cfg.sharpnessBadgeEl.className = 'badge bg-warning text-dark font-monospace';
          cfg.sharpnessBadgeEl.innerHTML = `<i class="fas fa-bullseye me-1"></i> HOLD STEADY (${quality.sharpness}%)`;
        }
      }
    }

    /**
     * Main continuous optical processing loop
     */
    function startLoop() {
      let frameCount = 0;

      async function tick() {
        if (!isStreaming || !cfg.videoEl || cfg.videoEl.paused || cfg.videoEl.ended) {
          return;
        }

        frameCount++;
        const video = cfg.videoEl;

        if (video.readyState >= 2 && video.videoWidth > 0 && !isFrozen) {
          // 1. Measure sharpness & motion every 3rd frame
          if (frameCount % 3 === 0) {
            const vw = video.videoWidth;
            const vh = video.videoHeight;
            sharpCtx.drawImage(
              video,
              vw * 0.2, vh * 0.2, vw * 0.6, vh * 0.6,
              0, 0, sharpCanvas.width, sharpCanvas.height
            );
            latestQuality = analyzeFrameQuality(sharpCtx, sharpCanvas.width, sharpCanvas.height, prevGrayFrame);
            prevGrayFrame = latestQuality.gray;
            updateSharpnessUI(latestQuality);
          }

          // 2. QR / Barcode decoding (every 2nd frame when unlocked, every 8th when locked)
          const shouldCheckQr = (!isLocked ? (frameCount % 2 === 0) : (frameCount % 8 === 0))
            && (scanMode === 'auto' || scanMode === 'qr');

          if (shouldCheckQr) {
            try {
              const code = await decodeQrOrBarcodeFromSource(video);
              if (code) {
                if (!isLocked) {
                  freezeCurrentFrame(video);
                }
                cfg.onCodeDetected(code, 'qr');
              }
            } catch (e) {}
          }

          // 3. Auto OCR for Front-of-ID Number (only when sharp & steady, never on blurry frames!)
          const now = Date.now();
          const ocrInterval = scanMode === 'ocr' ? 1200 : 2200;
          if (!isLocked && !isOcrBusy && (scanMode === 'ocr' || scanMode === 'auto')
              && latestQuality.isSharp && latestQuality.isSteady
              && (now - lastOcrRunTime > ocrInterval)) {
            isOcrBusy = true;
            lastOcrRunTime = now;
            decodeIdNumberViaOcr(video)
              .then((candidates) => {
                if (candidates.length > 0 && !isLocked && isStreaming) {
                  freezeCurrentFrame(video);
                  cfg.onOcrCandidates(candidates, false);
                }
              })
              .catch(() => {})
              .finally(() => {
                isOcrBusy = false;
              });
          }
        }

        if (isStreaming) {
          animFrameId = requestAnimationFrame(tick);
        }
      }

      animFrameId = requestAnimationFrame(tick);
    }

    /**
     * Manual High-Res Crisp Capture & Scan (stops/freezes image cleanly and runs QR + OCR)
     */
    async function captureAndScanNow() {
      if (!isStreaming || !cfg.videoEl || cfg.videoEl.readyState < 2) {
        await startCamera();
        return;
      }

      const video = cfg.videoEl;
      freezeCurrentFrame(video);
      cfg.onStatusNotice('CAPTURED SHARP FRAME &bull; ANALYZING...', 'info');

      // 1. Try QR / Barcode first on the frozen high-res frame
      if (scanMode === 'auto' || scanMode === 'qr') {
        const code = await decodeQrOrBarcodeFromSource(cfg.freezeCanvas || video);
        if (code) {
          cfg.onCodeDetected(code, 'qr');
          return;
        }
      }

      // 2. Run OCR on the frozen high-res frame
      if (scanMode === 'auto' || scanMode === 'ocr') {
        cfg.onStatusNotice('READING ID NUMBER FROM CAPTURED IMAGE...', 'info');
        const candidates = await decodeIdNumberViaOcr(cfg.freezeCanvas || video);
        if (candidates.length > 0) {
          cfg.onOcrCandidates(candidates, true);
          return;
        }
      }

      cfg.onStatusNotice('NO QR OR ID NUMBER DETECTED &bull; RESUMING...', 'warning');
      setTimeout(() => {
        if (!isLocked) unfreezeFrame();
      }, 1200);
    }

    /**
     * Scan an uploaded image file (screenshot of phone/software or photo of printed ID)
     */
    async function scanImageFile(file) {
      if (!file) return;
      return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = async function (ev) {
          const img = new Image();
          img.onload = async function () {
            if (cfg.freezeCanvas) {
              cfg.freezeCanvas.width = img.naturalWidth;
              cfg.freezeCanvas.height = img.naturalHeight;
              cfg.freezeCanvas.getContext('2d').drawImage(img, 0, 0);
              cfg.freezeCanvas.style.display = 'block';
              isFrozen = true;
            }

            // 1. Try QR / Barcode
            const qrCode = await decodeQrOrBarcodeFromSource(img);
            if (qrCode) {
              cfg.onCodeDetected(qrCode, 'file_qr');
              resolve({ type: 'qr', value: qrCode });
              return;
            }

            // 2. Fallback to Html5Qrcode file scanner if available
            if (html5QrFallback) {
              try {
                const decoded = await html5QrFallback.scanFile(file, false);
                if (decoded && isValidIdCandidate(decoded)) {
                  const token = extractVerificationToken(decoded);
                  cfg.onCodeDetected(token, 'file_qr');
                  resolve({ type: 'qr', value: token });
                  return;
                }
              } catch (_) {}
            }

            // 3. Run OCR on the uploaded image for ID number
            cfg.onStatusNotice('SCANNING IMAGE FOR ID NUMBER...', 'info');
            const candidates = await decodeIdNumberViaOcr(img);
            if (candidates.length > 0) {
              cfg.onOcrCandidates(candidates, true);
              resolve({ type: 'ocr', candidates });
              return;
            }

            cfg.onStatusNotice('NO QR CODE OR ID NUMBER FOUND IN IMAGE', 'danger');
            setTimeout(() => {
              if (!isLocked) unfreezeFrame();
            }, 1500);
            resolve(null);
          };
          img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
      });
    }

    return {
      startCamera,
      stopCamera,
      flipCamera,
      toggleTorch,
      setZoom,
      refocusCamera,
      setMode,
      getMode,
      setLocked,
      getIsLocked,
      getIsStreaming,
      freezeCurrentFrame,
      unfreezeFrame,
      captureAndScanNow,
      scanImageFile
    };
  }

  global.AdssuOpticalScanner = {
    createScanner,
    extractVerificationToken,
    extractIdCandidatesFromOcrText,
    isValidIdCandidate
  };
})(window);
