<?php
$pageTitle = "Live ID Optical Scanner - ADSSU Portal";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-2 py-md-3">
  <div class="row justify-content-center">
    <div class="col-xl-8 col-lg-9 text-center">

      <!-- Streamlined Header & Camera Controls -->
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 px-1">
        <div class="d-flex align-items-center gap-2">
          <span class="camera-live-dot"></span>
          <span class="fw-bold text-dark font-monospace small letter-spacing-1">OPTICAL SCANNER</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <button id="btn-start-camera" class="btn btn-adssu btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" onclick="startLiveCamera()" title="Start Live Camera">
            <i class="fas fa-play"></i> <span>Start</span>
          </button>
          <button id="btn-stop-camera" class="btn btn-outline-danger btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" disabled onclick="stopLiveCamera()" title="Stop Live Camera">
            <i class="fas fa-stop"></i> <span>Stop</span>
          </button>
          <button id="btn-flip-camera" class="btn btn-outline-success btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" onclick="flipCameraFacingMode()" title="Flip Front / Back Camera" style="display: none;">
            <i class="fas fa-camera-rotate"></i> <span>Flip</span>
          </button>
          <button id="btn-toggle-torch" class="btn btn-outline-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-dark" onclick="toggleCameraTorch()" title="Flashlight" style="display: none;">
            <i class="fas fa-bolt text-warning"></i> <span>Flash</span>
          </button>
          <button id="btn-toggle-sound" class="btn btn-outline-secondary btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" title="Toggle Audio Sound">
            <i class="fas fa-volume-up text-success" id="sound-icon"></i> <span id="sound-label">Audio</span>
          </button>
        </div>
      </div>

      <!-- Scan Mode Selector (Auto / QR Code Back / ID Number Front / Upload Image) -->
      <div class="d-flex align-items-center justify-content-center flex-wrap gap-1.5 mb-2">
        <div class="btn-group btn-group-sm shadow-sm" role="group" aria-label="Scanner Mode">
          <button type="button" class="btn btn-success fw-bold px-3 active" id="mode-btn-auto" onclick="setScannerMode('auto')">
            <i class="fas fa-wand-magic-sparkles me-1"></i> Auto (QR + ID No.)
          </button>
          <button type="button" class="btn btn-outline-success fw-bold px-3" id="mode-btn-qr" onclick="setScannerMode('qr')">
            <i class="fas fa-qrcode me-1"></i> QR Code (Back)
          </button>
          <button type="button" class="btn btn-outline-success fw-bold px-3" id="mode-btn-ocr" onclick="setScannerMode('ocr')">
            <i class="fas fa-id-badge me-1"></i> ID Number (Front)
          </button>
        </div>
        <button type="button" class="btn btn-outline-dark btn-sm fw-bold px-3 shadow-sm" onclick="document.getElementById('qr-file-input').click()" title="Scan Screenshot or ID Photo">
          <i class="fas fa-image me-1"></i> Upload Image
        </button>
      </div>

      <!-- Real Camera Viewport Card (Precision Centered on All Devices) -->
      <div class="camera-live-wrapper position-relative overflow-hidden mb-2" onclick="refocusLiveCamera()" title="Tap to Refocus Lens">

        <!-- REAL-TIME NATIVE CAMERA VIDEO STREAM -->
        <video id="live-scanner-video" autoplay playsinline muted class="camera-video-stream"></video>

        <!-- FROZEN CRISP CAPTURE CANVAS (Stops/Freezes Sharp Frame on Capture) -->
        <canvas id="captured-freeze-canvas" class="camera-freeze-canvas"></canvas>

        <!-- Hidden High-Res Canvas for Optical & OCR Extraction -->
        <canvas id="analysis-canvas" style="display: none;"></canvas>

        <!-- CAPTURE FLASH PULSE OVERLAY -->
        <div id="camera-capture-flash" class="camera-capture-flash"></div>

        <!-- Live Focus / Sharpness Indicator -->
        <div class="position-absolute top-0 start-0 m-2" style="z-index: 24;">
          <span id="hud-sharpness-badge" class="badge bg-dark bg-opacity-75 text-white font-monospace" style="font-size: 0.70rem;">
            <i class="fas fa-crosshairs me-1"></i> INITIALIZING...
          </span>
        </div>

        <!-- Mode Hint Badge -->
        <div class="position-absolute top-0 end-0 m-2" style="z-index: 24;">
          <span id="hud-mode-badge" class="badge bg-success bg-opacity-75 text-white font-monospace" style="font-size: 0.68rem;">
            SCREEN &bull; PRINT READY
          </span>
        </div>

        <!-- Real-Time Guide Notice: Non-blocking alert that flashes without pausing continuous scan -->
        <div id="hud-live-notice" class="position-absolute top-0 start-50 translate-middle-x mt-4" style="display: none; z-index: 28; transition: all 0.3s ease;">
          <span class="badge bg-danger shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-light border-opacity-25" id="hud-notice-text" style="font-size: 0.74rem; letter-spacing: 0.5px;">
            <i class="fas fa-times-circle me-1"></i> UNVERIFIED ID &bull; KEEP SCANNING...
          </span>
        </div>

        <!-- Optical Targeting Reticle & Continuous Up-to-Down Scanning Laser Guide -->
        <div id="reticle-box" class="reticle-box">
          <div class="reticle-corner reticle-tl"></div>
          <div class="reticle-corner reticle-tr"></div>
          <div class="reticle-corner reticle-bl"></div>
          <div class="reticle-corner reticle-br"></div>
          <div class="radar-sweep-ring"></div>
          <div class="reticle-center-crosshair"></div>
          <div class="camera-laser-curtain"></div>
          <div id="laser-line" class="camera-laser-line"></div>
        </div>

        <!-- IN-CAMERA RESULT DRAWER (Sleek identity card shown when verified) -->
        <div id="in-camera-hud-result" class="in-camera-hud-result p-3 text-start text-white" onclick="event.stopPropagation()">
          <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-light border-opacity-10">
            <span class="badge bg-success text-white text-uppercase font-monospace px-2 py-0.5" style="font-size: 0.68rem;" id="in-cam-role-badge">Verified</span>
            <button type="button" class="btn btn-outline-light btn-sm rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 28px; height: 28px; line-height: 1;" onclick="dismissCurrentScan()" title="Dismiss Current Scan" aria-label="Dismiss">
              <i class="fas fa-times" style="font-size: 0.82rem;"></i>
            </button>
          </div>

          <div class="d-flex align-items-center gap-3">
            <img id="in-cam-photo" src="<?= BASE_URL ?>assets/images/sample_id_avatar.svg" alt="Holder Photo" class="rounded-circle border border-2 border-success shadow flex-shrink-0" style="width: 58px; height: 58px; aspect-ratio: 1 / 1; object-fit: cover;" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg';">
            <div class="overflow-hidden flex-grow-1">
              <h6 id="in-cam-name" class="fw-bold text-white mb-0 text-truncate" style="font-size: 0.96rem;">---</h6>
              <div id="in-cam-id" class="text-warning fw-bold font-monospace small">---</div>
              <div class="small text-white-50 text-truncate" style="font-size: 0.72rem;" id="in-cam-dept">---</div>
            </div>
          </div>
        </div>

      </div>

      <!-- Optional Hardware Zoom Slider (auto-shown if camera supports zoom) -->
      <div id="camera-zoom-wrap" class="d-none align-items-center justify-content-center gap-2 mb-2 px-3" style="max-width: 360px; margin: 0 auto;">
        <i class="fas fa-magnifying-glass-minus text-muted small"></i>
        <input type="range" class="form-range" id="camera-zoom-slider" min="1" max="4" step="0.1" value="1" oninput="handleCameraZoom(this.value)">
        <i class="fas fa-magnifying-glass-plus text-success small"></i>
      </div>

      <!-- Action Buttons: Capture Crisp Frame, Scan Next & Full Record -->
      <div class="d-flex align-items-center justify-content-center flex-wrap gap-2 gap-sm-3 mb-3 mt-2">
        <button type="button" class="btn btn-dark fw-bold px-3 py-2.5 rounded-pill shadow-sm d-flex align-items-center gap-2" id="btnCaptureSharp" onclick="triggerManualSnapshot()">
          <i class="fas fa-camera text-warning"></i>
          <span>Capture &amp; Scan</span>
        </button>
        <button type="button" class="btn btn-success fw-bold px-4 py-2.5 rounded-pill shadow d-flex align-items-center gap-2" id="btnScanNext" onclick="resumeScanningFromHud()">
          <i class="fas fa-redo"></i>
          <span>Scan Next</span>
        </button>
        <button type="button" class="btn btn-outline-success fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center gap-2" id="btnFullRecord" onclick="openFullRecord()">
          <i class="fas fa-id-card"></i>
          <span>Full Record</span>
        </button>
      </div>

      <!-- Hidden fallback file input & camera select -->
      <select id="camera-select" class="d-none" onchange="switchCameraDevice()"></select>
      <input type="file" id="qr-file-input" accept="image/*" class="d-none">

    </div>
  </div>
</div>

<script>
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
 * Optical Scanner Controller
 */
let scannerEngine = null;
let currentCameraDeviceId = null;
let lastDecodedText = "";
let lastDecodedTime = 0;
let lastAlreadyScannedAlertTime = 0;
let lastVerifiedQuery = "";
let noticeTimer = null;

document.addEventListener('DOMContentLoaded', async () => {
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
    if (e.code === 'Space' && scannerEngine && scannerEngine.getIsLocked()) {
      const activeEl = document.activeElement;
      if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA')) return;
      e.preventDefault();
      resumeScanningFromHud();
    }
  });

  // File upload scanner
  const fileInput = document.getElementById('qr-file-input');
  if (fileInput) {
    fileInput.addEventListener('change', (e) => {
      if (e.target.files.length > 0 && scannerEngine) {
        scannerEngine.scanImageFile(e.target.files[0]);
        e.target.value = '';
      }
    });
  }

  // Initialize High-Res Optical Scanner Engine
  scannerEngine = AdssuOpticalScanner.createScanner({
    videoEl: document.getElementById('live-scanner-video'),
    analysisCanvas: document.getElementById('analysis-canvas'),
    freezeCanvas: document.getElementById('captured-freeze-canvas'),
    reticleEl: document.getElementById('reticle-box'),
    sharpnessBadgeEl: document.getElementById('hud-sharpness-badge'),
    mode: 'auto',
    onCodeDetected: function (token) {
      handleBarcodeDetected(token);
    },
    onOcrCandidates: function (candidates, isManual) {
      handleOcrCandidatesDetected(candidates, isManual);
    },
    onStatusNotice: function (text, level) {
      showTemporaryNotice(text, level);
    },
    onFrameFrozen: function () {
      const flashOverlay = document.getElementById('camera-capture-flash');
      if (flashOverlay) {
        flashOverlay.classList.remove('active');
        void flashOverlay.offsetWidth;
        flashOverlay.classList.add('active');
      }
    },
    onCameraStarted: function (caps) {
      const startBtn = document.getElementById('btn-start-camera');
      const stopBtn = document.getElementById('btn-stop-camera');
      const torchBtn = document.getElementById('btn-toggle-torch');
      const flipBtn = document.getElementById('btn-flip-camera');
      const zoomWrap = document.getElementById('camera-zoom-wrap');
      const zoomSlider = document.getElementById('camera-zoom-slider');

      if (startBtn) startBtn.disabled = true;
      if (stopBtn) stopBtn.disabled = false;
      if (torchBtn) torchBtn.style.display = caps.hasTorch ? 'inline-flex' : 'none';
      if (flipBtn) flipBtn.style.display = 'inline-flex';

      if (zoomWrap && zoomSlider && caps.hasZoom && caps.zoomCaps) {
        zoomWrap.classList.remove('d-none');
        zoomWrap.classList.add('d-flex');
        zoomSlider.min = caps.zoomCaps.min || 1;
        zoomSlider.max = Math.min(4, caps.zoomCaps.max || 4);
        zoomSlider.step = caps.zoomCaps.step || 0.1;
        zoomSlider.value = caps.settings.zoom || 1;
      }
    },
    onCameraStopped: function () {
      const startBtn = document.getElementById('btn-start-camera');
      const stopBtn = document.getElementById('btn-stop-camera');
      if (startBtn) startBtn.disabled = false;
      if (stopBtn) stopBtn.disabled = true;
    },
    onCameraError: function (err) {
      const startBtn = document.getElementById('btn-start-camera');
      const stopBtn = document.getElementById('btn-stop-camera');
      if (startBtn) startBtn.disabled = false;
      if (stopBtn) stopBtn.disabled = true;
      showTemporaryNotice("CAMERA ACCESS NEEDED &bull; OR USE UPLOAD IMAGE", "warning");
      console.error("Camera access error:", err);
    }
  });

  await loadCameraDevices();
  startLiveCamera();
});

async function loadCameraDevices() {
  const isMobile = /android|iphone|ipad|ipod/i.test(navigator.userAgent) || window.innerWidth < 992;
  const select = document.getElementById('camera-select');
  const flipBtn = document.getElementById('btn-flip-camera');
  if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;

  try {
    const devices = await navigator.mediaDevices.enumerateDevices();
    const videoDevices = devices.filter(d => d.kind === 'videoinput');
    if (select) select.innerHTML = '';

    if (videoDevices.length > 0) {
      let backCamDevice = null;
      videoDevices.forEach((dev, idx) => {
        const opt = document.createElement('option');
        opt.value = dev.deviceId;
        opt.textContent = dev.label || `Camera ${idx + 1}`;
        if (select) select.appendChild(opt);
        if (/back|rear|environment/i.test(dev.label)) backCamDevice = dev;
      });

      if (isMobile) {
        currentCameraDeviceId = backCamDevice ? backCamDevice.deviceId : null;
        if (select && currentCameraDeviceId) select.value = currentCameraDeviceId;
      } else {
        currentCameraDeviceId = videoDevices[0].deviceId;
      }

      if (flipBtn && (isMobile || videoDevices.length > 1)) {
        flipBtn.style.display = 'inline-flex';
      }
    }
  } catch (err) {}
}

function startLiveCamera() {
  if (scannerEngine) scannerEngine.startCamera(currentCameraDeviceId);
}

function stopLiveCamera() {
  if (scannerEngine) scannerEngine.stopCamera();
  dismissCurrentScan(true);
}

function switchCameraDevice() {
  const select = document.getElementById('camera-select');
  if (select) currentCameraDeviceId = select.value;
  if (scannerEngine && scannerEngine.getIsStreaming()) {
    scannerEngine.stopCamera();
    setTimeout(() => startLiveCamera(), 200);
  }
}

async function flipCameraFacingMode() {
  if (!scannerEngine) return;
  const mode = await scannerEngine.flipCamera();
  const flipBtn = document.getElementById('btn-flip-camera');
  if (flipBtn) {
    flipBtn.classList.toggle('btn-success', mode === 'user');
    flipBtn.classList.toggle('btn-outline-success', mode !== 'user');
  }
}

async function toggleCameraTorch() {
  if (!scannerEngine) return;
  const active = await scannerEngine.toggleTorch();
  const torchBtn = document.getElementById('btn-toggle-torch');
  if (torchBtn) {
    torchBtn.className = active
      ? "btn btn-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-dark"
      : "btn btn-outline-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-dark";
  }
}

function handleCameraZoom(val) {
  if (scannerEngine) scannerEngine.setZoom(val);
}

function refocusLiveCamera() {
  if (scannerEngine && scannerEngine.getIsStreaming() && !scannerEngine.getIsLocked()) {
    scannerEngine.refocusCamera();
  }
}

function setScannerMode(mode) {
  if (!scannerEngine) return;
  scannerEngine.setMode(mode);
  ['auto', 'qr', 'ocr'].forEach((m) => {
    const btn = document.getElementById('mode-btn-' + m);
    if (btn) {
      btn.classList.toggle('btn-success', m === mode);
      btn.classList.toggle('active', m === mode);
      btn.classList.toggle('btn-outline-success', m !== mode);
    }
  });
  const modeBadge = document.getElementById('hud-mode-badge');
  if (modeBadge) {
    if (mode === 'qr') modeBadge.textContent = 'QR CODE (BACK OF ID)';
    else if (mode === 'ocr') modeBadge.textContent = 'ID NUMBER OCR (FRONT)';
    else modeBadge.textContent = 'SCREEN &bull; PRINT READY';
    if (mode === 'auto') modeBadge.innerHTML = 'SCREEN &bull; PRINT READY';
  }
  playScannerBeep();
}

function handleBarcodeDetected(decodedText) {
  const now = Date.now();
  const isLocked = scannerEngine && scannerEngine.getIsLocked();

  if (isLocked) {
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
        noticeTimer = setTimeout(() => { notice.style.display = 'none'; }, 2200);
      }
    }
    return;
  }

  if (decodedText === lastDecodedText && (now - lastDecodedTime) < 1800) return;
  lastDecodedText = decodedText;
  lastDecodedTime = now;

  const reticleBox = document.getElementById('reticle-box');
  if (reticleBox) {
    reticleBox.classList.add('state-capturing');
    setTimeout(() => {
      if (scannerEngine && !scannerEngine.getIsLocked()) reticleBox.classList.remove('state-capturing');
    }, 400);
  }

  playScannerBeep();
  verifyIdentifier(decodedText);
}

function handleOcrCandidatesDetected(candidates, isManual) {
  if (!candidates || candidates.length === 0) return;
  const now = Date.now();
  const primary = candidates[0];
  if (!isManual && primary === lastDecodedText && (now - lastDecodedTime) < 2500) {
    if (scannerEngine && !scannerEngine.getIsLocked()) scannerEngine.unfreezeFrame();
    return;
  }
  lastDecodedText = primary;
  lastDecodedTime = now;

  playScannerBeep();
  verifyCandidatesBatch(candidates, isManual);
}

function triggerManualSnapshot() {
  if (!scannerEngine) return;
  playScannerBeep();
  scannerEngine.captureAndScanNow();
}

function showTemporaryNotice(text, level) {
  const notice = document.getElementById('hud-live-notice');
  const noticeText = document.getElementById('hud-notice-text');
  if (notice && noticeText) {
    let cls = "badge bg-danger text-white shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-light border-opacity-25";
    if (level === 'info') cls = "badge bg-dark bg-opacity-90 text-info shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-info border-opacity-50";
    else if (level === 'warning') cls = "badge bg-warning text-dark shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-dark border-opacity-25";
    noticeText.className = cls;
    noticeText.innerHTML = `<i class="fas fa-search me-1"></i> ${text}`;
    notice.style.display = 'block';
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => { notice.style.display = 'none'; }, 1600);
  }
}

window.verifyIdentifier = function(query) {
  fetch(`<?= BASE_URL ?>api/verify_api.php?query=` + encodeURIComponent(query))
    .then(res => res.json())
    .then(data => handleVerificationDecision(data, data.matched_query || query))
    .catch(() => {
      showTemporaryNotice("API CONNECTION BUSY &bull; RESCANNING...", "warning");
      if (scannerEngine) {
        scannerEngine.setLocked(false);
        scannerEngine.unfreezeFrame();
      }
    });
};

function verifyCandidatesBatch(candidates, isManual) {
  const formData = new FormData();
  formData.append('candidates', JSON.stringify(candidates));
  fetch(`<?= BASE_URL ?>api/verify_api.php`, { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
      handleVerificationDecision(data, data.matched_query || candidates[0], isManual);
    })
    .catch(() => {
      showTemporaryNotice("API CONNECTION BUSY &bull; RESCANNING...", "warning");
      if (scannerEngine) {
        scannerEngine.setLocked(false);
        scannerEngine.unfreezeFrame();
      }
    });
}

function handleVerificationDecision(data, query, isManual) {
  const hudResult = document.getElementById('in-camera-hud-result');
  const nameEl = document.getElementById('in-cam-name');
  const idEl = document.getElementById('in-cam-id');
  const deptEl = document.getElementById('in-cam-dept');
  const photoEl = document.getElementById('in-cam-photo');
  const roleBadge = document.getElementById('in-cam-role-badge');

  // 1. VERIFIED ADSSUNIAN - ACCESS GRANTED (Keep captured frame frozen & crisp!)
  if (data.status === 'Valid' && data.success) {
    if (scannerEngine) scannerEngine.setLocked(true);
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
      photoEl.src = (data.photo_url && data.photo_url.trim() !== '')
        ? data.photo_url
        : '<?= BASE_URL ?>assets/images/sample_id_avatar.svg';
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

  // 2. UNVERIFIED / PENDING: Show alert, unfreeze & continue scanning!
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
        noticeText.innerHTML = `<i class="fas fa-times-circle me-1"></i> UNVERIFIED (${query}) &bull; KEEP SCANNING...`;
      }
      notice.style.display = 'block';
      clearTimeout(noticeTimer);
      noticeTimer = setTimeout(() => { notice.style.display = 'none'; }, 1600);
    }

    if (scannerEngine) {
      scannerEngine.setLocked(false);
      setTimeout(() => {
        if (scannerEngine && !scannerEngine.getIsLocked()) {
          scannerEngine.unfreezeFrame();
        }
      }, isManual ? 1200 : 450);
    }
    const reticleBox = document.getElementById('reticle-box');
    if (reticleBox) reticleBox.classList.remove('state-capturing');
  }
}

function dismissCurrentScan(silent) {
  const hudResult = document.getElementById('in-camera-hud-result');
  const reticleBox = document.getElementById('reticle-box');
  if (hudResult) hudResult.classList.remove('active');
  if (reticleBox) reticleBox.classList.remove('state-capturing');

  if (scannerEngine) {
    scannerEngine.setLocked(false);
    scannerEngine.unfreezeFrame();
  }
  lastDecodedText = "";
  lastVerifiedQuery = "";

  const nameEl = document.getElementById('in-cam-name');
  const idEl = document.getElementById('in-cam-id');
  const deptEl = document.getElementById('in-cam-dept');
  const photoEl = document.getElementById('in-cam-photo');
  if (nameEl) nameEl.textContent = '---';
  if (idEl) idEl.textContent = '---';
  if (deptEl) deptEl.textContent = '---';
  if (photoEl) photoEl.src = '<?= BASE_URL ?>assets/images/sample_id_avatar.svg';

  if (!silent) playScannerBeep();
}

function resumeScanningFromHud() {
  dismissCurrentScan(false);
}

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
      customClass: { popup: 'rounded-4 shadow-lg' },
      preConfirm: (val) => {
        if (!val || !val.trim()) Swal.showValidationMessage('Please enter an ID number');
        return val;
      }
    }).then((res) => {
      if (res.isConfirmed && res.value) {
        window.location.href = `<?= BASE_URL ?>verify.php?query=` + encodeURIComponent(res.value.trim());
      }
    });
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
