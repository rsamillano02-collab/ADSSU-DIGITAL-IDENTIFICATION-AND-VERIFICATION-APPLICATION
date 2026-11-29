
/**
 * Professional Web Audio API Synthesizer (Instant Electronic Audio Chimes)
 */
let soundEnabled = true;
let audioCtx = null;

function getAudioContext() {
  if (!audioCtx) {
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (AudioContext) audioCtx = new AudioContext();
  }
  if (audioCtx && audioCtx.state === 'suspended') {
    audioCtx.resume();
  }
  return audioCtx;
}

// High-tech laser capture beep
function playScannerBeep() {
  if (!soundEnabled) return;
  try {
    const ctx = getAudioContext();
    if (!ctx) return;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = 'sine';
    osc.frequency.setValueAtTime(2400, ctx.currentTime);
    osc.frequency.exponentialRampToValueAtTime(1600, ctx.currentTime + 0.08);

    gain.gain.setValueAtTime(0.28, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.08);

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.start();
    osc.stop(ctx.currentTime + 0.08);
  } catch (e) {}
}

// Access Granted verification chime (Dual-harmonic major third)
function playGrantedChime() {
  if (!soundEnabled) return;
  try {
    const ctx = getAudioContext();
    if (!ctx) return;

    [1046.50, 1318.51].forEach((freq, idx) => {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      const startTime = ctx.currentTime + (idx * 0.07);

      osc.type = 'triangle';
      osc.frequency.setValueAtTime(freq, startTime);

      gain.gain.setValueAtTime(0.22, startTime);
      gain.gain.exponentialRampToValueAtTime(0.001, startTime + 0.20);

      osc.connect(gain);
      gain.connect(ctx.destination);

      osc.start(startTime);
      osc.stop(startTime + 0.20);
    });
  } catch (e) {}
}

// Access Denied / Invalid gentle warning chirp
function playWarningChirp() {
  if (!soundEnabled) return;
  try {
    const ctx = getAudioContext();
    if (!ctx) return;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = 'sawtooth';
    osc.frequency.setValueAtTime(360, ctx.currentTime);
    osc.frequency.exponentialRampToValueAtTime(200, ctx.currentTime + 0.18);

    gain.gain.setValueAtTime(0.18, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.18);

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.start();
    osc.stop(ctx.currentTime + 0.18);
  } catch (e) {}
}

/**
 * Optical Live Camera & Continuous Scanner Engine
 */
let mediaStream = null;
let videoElement = null;
let analysisCanvas = null;
let analysisCtx = null;
let isStreaming = false;
let isScanLocked = false;
let animationFrameId = null;
let currentCameraDeviceId = null;
let currentFacingMode = 'environment'; // Always default to BACK CAMERA on mobile phones
let lastDecodedText = "";
let lastDecodedTime = 0;
let lastAlreadyScannedAlertTime = 0;
let lastVerifiedQuery = "";
let barcodeDetector = null;
let html5QrFallback = null;
let isTorchActive = false;
let videoTrack = null;
let noticeTimer = null;

// Clock ticker
setInterval(() => {
  const clock = document.getElementById('camera-clock');
  if (clock) {
    const now = new Date();
    clock.textContent = now.toTimeString().split(' ')[0];
  }
}, 1000);

document.addEventListener('DOMContentLoaded', async () => {
  videoElement = document.getElementById('live-scanner-video');
  analysisCanvas = document.getElementById('analysis-canvas');
  if (analysisCanvas) {
    analysisCtx = analysisCanvas.getContext('2d', { willReadFrequently: true });
  }

  // Sound toggle button
  const soundBtn = document.getElementById('btn-toggle-sound');
  const soundIcon = document.getElementById('sound-icon');
  const soundLabel = document.getElementById('sound-label');
  if (soundBtn) {
    soundBtn.addEventListener('click', () => {
      soundEnabled = !soundEnabled;
      if (soundEnabled) {
        soundIcon.className = "fas fa-volume-up text-success";
        if (soundLabel) soundLabel.textContent = "Audio";
        playScannerBeep();
      } else {
        soundIcon.className = "fas fa-volume-mute text-danger";
        if (soundLabel) soundLabel.textContent = "Muted";
      }
    });
  }

  // Spacebar shortcut to quickly scan next ID
  document.addEventListener('keydown', (e) => {
    if (e.code === 'Space' && isScanLocked) {
      const activeEl = document.activeElement;
      if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA')) return;
      e.preventDefault();
      resumeScanningFromHud();
    }
  });

  // File upload scanner
  const fileInput = document.getElementById('qr-file-input');
  if (fileInput) {
    fileInput.addEventListener('change', handleFileScan);
  }

  // Initialize Native BarcodeDetector (Hardware Accelerated on Android/Chrome)
  if ('BarcodeDetector' in window) {
    try {
      const formats = await BarcodeDetector.getSupportedFormats();
      barcodeDetector = new BarcodeDetector({ formats: formats });
      console.log("Hardware accelerated BarcodeDetector ready:", formats);
    } catch (e) {
      console.warn("BarcodeDetector fallback:", e);
    }
  }

  // Initialize Html5Qrcode fallback decoder
  if (typeof Html5Qrcode !== 'undefined') {
    try {
      html5QrFallback = new Html5Qrcode("analysis-canvas", { verbose: false });
    } catch (e) {}
  }

  // Enumerate cameras (Defaults to back camera on phones)
  await loadCameraDevices();

  // Auto-start camera in background for instantaneous scanning
  startLiveCamera();
});

// Load available video input devices into dropdown (Defaults to Back camera on phone)
async function loadCameraDevices() {
  const isMobile = /android|iphone|ipad|ipod/i.test(navigator.userAgent) || window.innerWidth < 992;
  const select = document.getElementById('camera-select');
  const flipBtn = document.getElementById('btn-flip-camera');
  if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
    if (select) select.innerHTML = '<option value="">Default Camera</option>';
    return;
  }

  try {
    const devices = await navigator.mediaDevices.enumerateDevices();
    const videoDevices = devices.filter(d => d.kind === 'videoinput');

    if (select) select.innerHTML = '';
    if (videoDevices.length === 0) {
      if (select) select.innerHTML = '<option value="">Default Camera</option>';
    } else {
      let backCamDevice = null;
      videoDevices.forEach((dev, idx) => {
        const opt = document.createElement('option');
        opt.value = dev.deviceId;
        opt.textContent = dev.label || `Camera ${idx + 1}`;
        if (select) select.appendChild(opt);

        // Detect rear/back camera on phones
        if (/back|rear|environment/i.test(dev.label)) {
          backCamDevice = dev;
        }
      });

      if (isMobile) {
        currentFacingMode = 'environment'; // Always default to back camera on mobile phones
        if (backCamDevice) {
          currentCameraDeviceId = backCamDevice.deviceId;
          if (select) select.value = currentCameraDeviceId;
        } else {
          currentCameraDeviceId = null;
        }
      } else {
        currentCameraDeviceId = videoDevices[0].deviceId;
      }

      // Always show Flip button on mobile or when multiple cameras exist
      if (flipBtn && (isMobile || videoDevices.length > 1)) {
        flipBtn.style.display = 'inline-flex';
      }
    }
  } catch (err) {
    if (select) select.innerHTML = '<option value="">Default Camera</option>';
  }
}

// Switch camera device from dropdown
async function switchCameraDevice() {
  const select = document.getElementById('camera-select');
  if (select) currentCameraDeviceId = select.value;
  if (isStreaming) {
    stopLiveCamera();
    setTimeout(() => startLiveCamera(), 200);
  }
}

// Flip camera facing mode (environment <-> user)
async function flipCameraFacingMode() {
  currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
  currentCameraDeviceId = null;
  const flipBtn = document.getElementById('btn-flip-camera');
  if (flipBtn) {
    flipBtn.classList.toggle('btn-success', currentFacingMode === 'user');
    flipBtn.classList.toggle('btn-outline-success', currentFacingMode !== 'user');
  }
  if (isStreaming) {
    stopLiveCamera();
    setTimeout(() => startLiveCamera(), 150);
  }
}

// Toggle torch / flashlight on supported devices
async function toggleCameraTorch() {
  if (!videoTrack) return;
  const capabilities = videoTrack.getCapabilities ? videoTrack.getCapabilities() : {};
  if (!capabilities.torch) return;

  isTorchActive = !isTorchActive;
  try {
    await videoTrack.applyConstraints({
      advanced: [{ torch: isTorchActive }]
    });
    const torchBtn = document.getElementById('btn-toggle-torch');
    if (torchBtn) {
      torchBtn.className = isTorchActive ? "btn btn-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-dark" : "btn btn-outline-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-dark";
    }
  } catch (e) {
    console.warn("Torch constraint error:", e);
  }
}

// Robust camera stream retrieval behind the scenes (Default back camera on mobile)
async function getRobustMediaStream() {
  const isMobile = /android|iphone|ipad|ipod/i.test(navigator.userAgent) || window.innerWidth < 992;
  const attempts = [
    currentCameraDeviceId ? { video: { deviceId: { exact: currentCameraDeviceId } } } : null,
    isMobile ? { video: { facingMode: { exact: currentFacingMode } } } : null,
    { video: { facingMode: { ideal: currentFacingMode }, width: { ideal: 1280 }, height: { ideal: 720 } } },
    { video: { facingMode: currentFacingMode } },
    { video: true }
  ].filter(Boolean);

  let stream = null;
  let lastError = null;

  for (const constraint of attempts) {
    try {
      stream = await navigator.mediaDevices.getUserMedia(constraint);
      if (stream) return stream;
    } catch (err) {
      lastError = err;
    }
  }

  if (!stream && lastError) throw lastError;
  return stream;
}

/**
 * Start Live Real-Time Camera Stream (Seamless Behind-The-Scenes Start)
 */
async function startLiveCamera() {
  const startBtn = document.getElementById('btn-start-camera');
  const stopBtn = document.getElementById('btn-stop-camera');
  const torchBtn = document.getElementById('btn-toggle-torch');
  const flipBtn = document.getElementById('btn-flip-camera');

  try {
    mediaStream = await getRobustMediaStream();
    videoTrack = mediaStream.getVideoTracks()[0];

    // Check if torch/flashlight is supported
    if (videoTrack && videoTrack.getCapabilities && videoTrack.getCapabilities().torch) {
      if (torchBtn) torchBtn.style.display = 'inline-flex';
    }

    if (flipBtn) flipBtn.style.display = 'inline-flex';

    videoElement.srcObject = mediaStream;
    videoElement.setAttribute('playsinline', 'true');
    videoElement.setAttribute('autoplay', 'true');
    videoElement.muted = true;
    videoElement.style.display = 'block';

    try {
      await videoElement.play();
    } catch (e) {
      videoElement.oncanplay = () => videoElement.play();
    }

    isStreaming = true;
    isScanLocked = false;

    if (startBtn) startBtn.disabled = true;
    if (stopBtn) stopBtn.disabled = false;

    if (analysisCanvas) {
      analysisCanvas.width = 320;
      analysisCanvas.height = 240;
    }

    startOpticalProcessingLoop();

  } catch (err) {
    if (startBtn) startBtn.disabled = false;
    if (stopBtn) stopBtn.disabled = true;
    console.error("Camera access error:", err);
  }
}

/**
 * Stop Live Camera Stream
 */
function stopLiveCamera() {
  if (animationFrameId) {
    cancelAnimationFrame(animationFrameId);
    animationFrameId = null;
  }

  if (mediaStream) {
    mediaStream.getTracks().forEach(track => track.stop());
    mediaStream = null;
  }

  if (videoElement) {
    videoElement.srcObject = null;
  }

  isStreaming = false;
  isScanLocked = false;
  videoTrack = null;

  dismissInCameraResult();
  const startBtn = document.getElementById('btn-start-camera');
  const stopBtn = document.getElementById('btn-stop-camera');
  if (startBtn) startBtn.disabled = false;
  if (stopBtn) stopBtn.disabled = true;
}

/**
 * Validates candidate string
 */
function isValidIdCandidate(str) {
  if (!str || typeof str !== 'string') return false;
  const trimmed = str.trim();
  if (trimmed.length < 3) return false;
  return /^[A-Z0-9_\-\.\:\/]{3,72}$/i.test(trimmed);
}

/**
 * Optical Processing Loop (Smooth continuous scanning)
 */
async function startOpticalProcessingLoop() {
  if (!isStreaming) return;
  let frameSkip = 0;

  async function processTick() {
    if (!isStreaming || !videoElement || videoElement.paused || videoElement.ended) {
      return;
    }

    frameSkip++;
    // When unlocked: check every 2nd frame (smooth 30fps)
    // When locked: check every 6th frame to see if user is scanning the card again
    const shouldCheck = !isScanLocked ? (frameSkip % 2 === 0) : (frameSkip % 6 === 0);
    if (shouldCheck) {
      try {
        await attemptDecodeFromLiveVideo(videoElement);
      } catch (err) {}
    }

    if (isStreaming) {
      animationFrameId = requestAnimationFrame(processTick);
    }
  }

  animationFrameId = requestAnimationFrame(processTick);
}

/**
 * Optical Multi-Engine Code Decoder
 */
async function attemptDecodeFromLiveVideo(video) {
  let detectedCode = null;

  // 1. Hardware accelerated BarcodeDetector
  if (barcodeDetector) {
    try {
      const barcodes = await barcodeDetector.detect(video);
      if (barcodes && barcodes.length > 0) {
        const val = barcodes[0].rawValue;
        if (isValidIdCandidate(val)) {
          detectedCode = val;
        }
      }
    } catch (e) {}
  }

  // 2. Html5Qrcode fallback decoder
  if (!detectedCode && html5QrFallback && analysisCanvas && analysisCtx) {
    try {
      analysisCtx.drawImage(video, 0, 0, analysisCanvas.width, analysisCanvas.height);
      const code = await html5QrFallback.scanFile(analysisCanvas.toDataURL('image/jpeg', 0.8), false);
      if (code && isValidIdCandidate(code)) {
        detectedCode = code;
      }
    } catch (e) {}
  }

  if (detectedCode && detectedCode.trim()) {
    handleBarcodeDetected(detectedCode.trim());
  }
}

/**
 * Handle Code Detection Success:
 * If an ID is already verified, alerts: "THIS ID IS ALREADY SCANNED • PLEASE PROCEED TO SCAN NEXT"
 */
function handleBarcodeDetected(decodedText) {
  const now = Date.now();

  // If scanner is currently locked on an already verified ID:
  if (isScanLocked) {
    if (now - lastAlreadyScannedAlertTime > 2000) {
      lastAlreadyScannedAlertTime = now;
      playWarningChirp();
      const notice = document.getElementById('hud-live-notice');
      const noticeText = document.getElementById('hud-notice-text');
      if (notice && noticeText) {
        if (lastVerifiedQuery && (decodedText.trim() === lastVerifiedQuery.trim() || decodedText.includes(lastVerifiedQuery) || lastVerifiedQuery.includes(decodedText))) {
          noticeText.className = "badge bg-warning text-dark shadow-lg px-3 py-2 text-uppercase font-monospace border border-dark border-opacity-25";
          noticeText.innerHTML = `<i class="fas fa-check-circle me-1"></i> THIS ID IS ALREADY SCANNED &bull; PLEASE PROCEED TO SCAN NEXT`;
        } else {
          noticeText.className = "badge bg-info text-dark shadow-lg px-3 py-2 text-uppercase font-monospace border border-dark border-opacity-25";
          noticeText.innerHTML = `<i class="fas fa-redo me-1"></i> CURRENT ID VERIFIED &bull; CLICK "SCAN NEXT" FOR NEW ID`;
        }
        notice.style.display = 'block';
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(() => {
          notice.style.display = 'none';
        }, 2200);
      }
    }
    return;
  }

  // 1.8 second debounce for the exact same unverified code to prevent spamming
  if (decodedText === lastDecodedText && (now - lastDecodedTime) < 1800) {
    return;
  }
  lastDecodedText = decodedText;
  lastDecodedTime = now;

  // Visual capture flash ring animation on the live camera
  const reticleBox = document.getElementById('reticle-box');
  const flashOverlay = document.getElementById('camera-capture-flash');
  if (reticleBox) {
    reticleBox.classList.add('state-capturing');
    setTimeout(() => {
      if (!isScanLocked) reticleBox.classList.remove('state-capturing');
    }, 400);
  }

  if (flashOverlay) {
    flashOverlay.classList.remove('active');
    void flashOverlay.offsetWidth;
    flashOverlay.classList.add('active');
  }

  // Query Server API
  verifyIdentifier(decodedText);
}

/**
 * Manual Instant Capture Button inside the viewfinder
 */
function triggerManualSnapshot() {
  if (!isStreaming || !videoElement) {
    startLiveCamera();
    return;
  }
  playScannerBeep();
  if (barcodeDetector) {
    barcodeDetector.detect(videoElement).then(barcodes => {
      if (barcodes && barcodes.length > 0) {
        handleBarcodeDetected(barcodes[0].rawValue);
      } else {
        if (html5QrFallback && analysisCanvas && analysisCtx) {
          analysisCtx.drawImage(videoElement, 0, 0, analysisCanvas.width, analysisCanvas.height);
          html5QrFallback.scanFile(analysisCanvas.toDataURL('image/jpeg', 0.9), false)
            .then(code => handleBarcodeDetected(code))
            .catch(() => showTemporaryNotice("NO BARCODE IN FRAME • RESCANNING"));
        } else {
          showTemporaryNotice("NO BARCODE IN FRAME • RESCANNING");
        }
      }
    }).catch(() => showTemporaryNotice("ALIGN ID INSIDE LASER"));
  }
}

/**
 * Show temporary non-blocking HUD notice without pausing continuous scan
 */
function showTemporaryNotice(text) {
  const notice = document.getElementById('hud-live-notice');
  const noticeText = document.getElementById('hud-notice-text');
  if (notice && noticeText) {
    noticeText.innerHTML = `<i class="fas fa-search me-1"></i> ${text}`;
    notice.style.display = 'block';
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => {
      notice.style.display = 'none';
    }, 1400);
  }
}

/**
 * Verify Identifier against ADSSU centralized API
 * CONTINUOUS SCANNING: If access denied / unverified, does NOT stop scanning!
 */
window.verifyIdentifier = function(query) {
  fetch(`<?= BASE_URL ?>api/verify_api.php?query=` + encodeURIComponent(query))
    .then(res => res.json())
    .then(data => {
      handleVerificationDecision(data, query);
    })
    .catch(err => {
      showTemporaryNotice("API CONNECTION BUSY &bull; RESCANNING...");
      isScanLocked = false;
    });
};

/**
 * Handle Verification Decision:
 * ONLY VERIFIED IDS LOCK THE SCAN AND SHOW THE SLEEK HUD DRAWER.
 * INVALID / UNVERIFIED IDS SHOW A TEMPORARY ALERT AND CONTINUE SCANNING!
 */
function handleVerificationDecision(data, query) {
  const hudResult = document.getElementById('in-camera-hud-result');
  const nameEl = document.getElementById('in-cam-name');
  const idEl = document.getElementById('in-cam-id');
  const deptEl = document.getElementById('in-cam-dept');
  const photoEl = document.getElementById('in-cam-photo');
  const roleBadge = document.getElementById('in-cam-role-badge');

  // 1. SCENARIO A: VERIFIED ADSSUNIAN - ACCESS GRANTED
  if (data.status === 'Valid' && data.success) {
    isScanLocked = true; // Lock scan so verified credentials can be viewed
    lastVerifiedQuery = query;
    playGrantedChime();

    if (navigator.vibrate) {
      try { navigator.vibrate([40, 60, 40]); } catch (e) {}
    }

    if (nameEl) nameEl.textContent = data.formatted_name || data.full_name || 'Bona fide Adssunian';
    if (idEl) {
      idEl.textContent = data.student_no || data.identifier || query;
      idEl.className = 'text-warning fw-bold font-monospace small';
    }
    if (deptEl) deptEl.textContent = (data.department ? data.department + ' • ' : '') + (data.college || 'ADSSU Main Campus');

    if (photoEl) {
      photoEl.onerror = function() {
        this.onerror = null;
        this.src = '<?= BASE_URL ?>assets/images/sample_id_avatar.svg';
      };
      // Fetch image from returned photo_url with fallback
      if (data.photo_url && data.photo_url.trim() !== '') {
        photoEl.src = data.photo_url;
      } else {
        photoEl.src = '<?= BASE_URL ?>assets/images/sample_id_avatar.svg';
      }
      photoEl.className = 'rounded-circle border border-2 border-success shadow flex-shrink-0';
    }

    if (roleBadge) {
      roleBadge.className = 'badge bg-success text-white text-uppercase font-monospace px-2 py-0.5';
      roleBadge.textContent = data.member_type || 'Verified';
    }

    if (hudResult) {
      hudResult.style.borderTopColor = '#10b981';
      hudResult.classList.add('active');
    }

  // 2. SCENARIO B: UNVERIFIED / ACCESS DENIED / PENDING
  // CONTINUATION: DO NOT STOP SCANNING! Show instant HUD notice and continue!
  } else {
    playWarningChirp();

    const notice = document.getElementById('hud-live-notice');
    const noticeText = document.getElementById('hud-notice-text');
    if (notice && noticeText) {
      if (data.status === 'Pending') {
        noticeText.className = "badge bg-warning text-dark shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-dark border-opacity-25";
        noticeText.innerHTML = `<i class="fas fa-hourglass-half me-1"></i> REGISTRATION PENDING &bull; SCANNING CONTINUES...`;
      } else {
        noticeText.className = "badge bg-danger text-white shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-light border-opacity-25";
        noticeText.innerHTML = `<i class="fas fa-times-circle me-1"></i> UNVERIFIED ID &bull; KEEP SCANNING...`;
      }
      notice.style.display = 'block';

      clearTimeout(noticeTimer);
      noticeTimer = setTimeout(() => {
        notice.style.display = 'none';
      }, 1500);
    }

    // Ensure continuous scanning remains unlocked!
    isScanLocked = false;
    const reticleBox = document.getElementById('reticle-box');
    if (reticleBox) reticleBox.classList.remove('state-capturing');
  }
}

/**
 * Dismiss currently scanned ID and immediately resume scanning
 * Triggered by the (X) button on the verified card
 */
function dismissCurrentScan() {
  const hudResult = document.getElementById('in-camera-hud-result');
  const reticleBox = document.getElementById('reticle-box');
  if (hudResult) hudResult.classList.remove('active');
  if (reticleBox) reticleBox.classList.remove('state-capturing');

  // Clear currently scanned ID so it is removed from view and state
  isScanLocked = false;
  lastDecodedText = "";
  lastVerifiedQuery = "";

  // Reset holder details to clean placeholder
  const nameEl = document.getElementById('in-cam-name');
  const idEl = document.getElementById('in-cam-id');
  const deptEl = document.getElementById('in-cam-dept');
  const photoEl = document.getElementById('in-cam-photo');
  if (nameEl) nameEl.textContent = '---';
  if (idEl) idEl.textContent = '---';
  if (deptEl) deptEl.textContent = '---';
  if (photoEl) {
    photoEl.src = '<?= BASE_URL ?>assets/images/sample_id_avatar.svg';
  }

  playScannerBeep();
}

/**
 * Scan Next ID Action:
 * Dismisses verified result card, unlocks scanning, and plays ready beep
 */
function resumeScanningFromHud() {
  dismissCurrentScan();
}

/**
 * Full Record Action:
 * Opens full official credential view for the scanned ID, or allows looking up any ID
 */
function openFullRecord() {
  if (lastVerifiedQuery && lastVerifiedQuery.trim()) {
    window.location.href = `<?= BASE_URL ?>verify.php?query=` + encodeURIComponent(lastVerifiedQuery.trim());
  } else {
    Swal.fire({
      title: 'View Full Record',
      text: 'Scan an ADSSU ID card first, or enter an ID number below:',
      input: 'text',
      inputPlaceholder: 'Enter Student / Employee ID (e.g. 2024-0001)',
      showCancelButton: true,
      confirmButtonText: 'View Record',
      confirmButtonColor: '#064e3b',
      cancelButtonText: 'Cancel',
      customClass: {
        popup: 'rounded-4 shadow-lg'
      },
      preConfirm: (val) => {
        if (!val || !val.trim()) {
          Swal.showValidationMessage('Please enter an ID number');
        }
        return val;
      }
    }).then((res) => {
      if (res.isConfirmed && res.value) {
        window.location.href = `<?= BASE_URL ?>verify.php?query=` + encodeURIComponent(res.value.trim());
      }
    });
  }
}

// Handle Image File Upload
function handleFileScan(e) {
  if (e.target.files.length === 0) return;
  const file = e.target.files[0];
  if (html5QrFallback) {
    html5QrFallback.scanFile(file, true)
      .then(decodedText => {
        handleBarcodeDetected(decodedText);
      })
      .catch(err => {
        playWarningChirp();
        showTemporaryNotice("FILE UNREADABLE • SCAN AGAIN");
      });
  }
}
