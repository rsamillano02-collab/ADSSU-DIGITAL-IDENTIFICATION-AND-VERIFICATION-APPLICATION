<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Main Public Footer
 */
$sys = getSystemSettings($pdo);
?>
</main>

<footer class="mt-auto bg-dark text-white pt-4 pb-3 border-top border-4 border-warning no-print" style="background-color: #0b1320 !important;">
  <div class="container">
    <div class="row g-4 mb-4">
      <div class="col-lg-5 col-md-6">
        <div class="d-flex align-items-center gap-2 mb-3">
          <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" width="46" height="46" class="rounded-circle bg-white p-1">
          <div>
            <h6 class="mb-0 fw-bold text-white"><?= htmlspecialchars($sys['university_name'] ?? 'Agusan del Sur State University') ?></h6>
            <small class="text-warning fw-semibold"><?= htmlspecialchars($sys['system_title'] ?? 'Digital ID & Verification Application') ?></small>
          </div>
        </div>
        <p class="text-white small mb-2 opacity-75">
          <?= htmlspecialchars($sys['university_tagline'] ?? 'Cultivating Excellence, Transforming Lives, Sustaining Communities') ?>
        </p>
        <p class="text-white small mb-0 fw-medium">
          <i class="fas fa-map-marker-alt text-warning me-2 fs-6"></i> <span class="text-white"><?= htmlspecialchars($sys['campus_main'] ?? 'San Teodoro, Bunawan, Agusan del Sur') ?></span>
        </p>
      </div>

      <div class="col-lg-3 col-md-6">
        <h6 class="text-uppercase fw-bold text-warning mb-3">Quick Services</h6>
        <ul class="list-unstyled text-white small">
          <li class="mb-2"><a href="<?= BASE_URL ?>verify.php" class="text-decoration-none text-white fw-medium"><i class="fas fa-angle-right me-1 text-warning"></i> Instant ID Verification</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>scan.php" class="text-decoration-none text-white fw-medium"><i class="fas fa-angle-right me-1 text-warning"></i> QR Camera Scanner</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>apply_id.php" class="text-decoration-none text-white fw-medium"><i class="fas fa-angle-right me-1 text-warning"></i> Online ID Application</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>track_request.php" class="text-decoration-none text-white fw-medium"><i class="fas fa-angle-right me-1 text-warning"></i> Track Request Status</a></li>
        </ul>
      </div>

      <div class="col-lg-4 col-md-12">
        <h6 class="text-uppercase fw-bold text-warning mb-3">Institutional Inquiries</h6>
        <p class="text-white small mb-2">
          <i class="fas fa-envelope text-warning me-2"></i> <span class="text-white"><?= htmlspecialchars($sys['contact_email'] ?? 'registrar@adssu.edu.ph') ?></span>
        </p>
        <p class="text-white small mb-2">
          <i class="fas fa-phone-alt text-warning me-2"></i> <span class="text-white"><?= htmlspecialchars($sys['contact_phone'] ?? '(+63) 912-345-6789') ?></span>
        </p>
        <p class="text-white small mb-0">
          <i class="fas fa-calendar-alt text-warning me-2"></i> <span class="text-white">Current Academic Year:</span> <strong class="text-warning"><?= htmlspecialchars($sys['academic_year'] ?? '2024-2025') ?></strong>
        </p>
      </div>
    </div>

    <hr class="border-secondary my-3 opacity-25">

    <div class="row align-items-center">
      <div class="col-md-6 text-center text-md-start small text-white">
        &copy; <?= date('Y') ?> <strong class="text-warning"><?= htmlspecialchars($sys['university_name'] ?? 'Agusan del Sur State University (ADSSU)') ?></strong>. All Rights Reserved.
      </div>
      <div class="col-md-6 text-center text-md-end small text-white-50">
        <span>Official Digital Identification &amp; Gate Verification System</span>
      </div>
    </div>
  </div>
</footer>

<!-- PWA INSTALLATION GUIDE MODAL -->
<div class="modal fade" id="pwaInstallGuideModal" tabindex="-1" aria-labelledby="pwaInstallGuideModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header bg-adssu text-white py-3">
        <div class="d-flex align-items-center gap-2">
          <img src="<?= BASE_URL ?>assets/images/icons/icon-192x192.png" alt="ADSSU Logo" width="40" height="40" class="rounded-circle bg-white p-1 shadow-sm">
          <div>
            <h5 class="modal-title fw-bold mb-0" id="pwaInstallGuideModalLabel">Install ADSSU Digital ID App</h5>
            <small class="text-warning">Official Application for Android, iPhone, iPad, Windows PC &amp; Mac</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-3 p-md-4 bg-light">
        <!-- Direct 1-Click Install Banner -->
        <div class="card border-0 rounded-4 shadow-sm mb-3 bg-white overflow-hidden border-start border-4 border-success">
          <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= BASE_URL ?>assets/images/icons/icon-192x192.png" alt="App Icon" width="52" height="52" class="rounded-3 shadow-sm border border-2 border-success p-1">
              <div>
                <h6 class="fw-bold mb-0 text-dark">ADSSU Digital ID Portal</h6>
                <small class="text-muted d-block">Agusan del Sur State University &bull; Progressive Web App</small>
                <span class="badge bg-success bg-opacity-10 text-success mt-1" style="font-size: 0.68rem;"><i class="fas fa-check-circle me-1"></i> Standalone &bull; Offline Gate Pass</span>
              </div>
            </div>
            <button type="button" class="btn btn-success fw-bold px-4 py-2 shadow-sm rounded-pill d-flex align-items-center gap-2" id="btnPwaDirectInstall">
              <i class="fas fa-download"></i> <span>Install App Now</span>
            </button>
          </div>
        </div>

        <ul class="nav nav-pills nav-fill mb-3 bg-white p-1 rounded-3 border" id="pwaTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active fw-bold small text-uppercase py-2" id="android-tab" data-bs-toggle="tab" data-bs-target="#tab-android" type="button" role="tab">
              <i class="fab fa-android me-1 text-success fs-6"></i> Android
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold small text-uppercase py-2" id="ios-tab" data-bs-toggle="tab" data-bs-target="#tab-ios" type="button" role="tab">
              <i class="fab fa-apple me-1 text-dark fs-6"></i> iPhone / iPad
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold small text-uppercase py-2" id="chrome-tab" data-bs-toggle="tab" data-bs-target="#tab-chrome" type="button" role="tab">
              <i class="fab fa-chrome me-1 text-primary fs-6"></i> PC / Laptop
            </button>
          </li>
        </ul>

        <div class="tab-content bg-white p-3 p-md-4 rounded-3 border shadow-sm" id="pwaTabContent">
          <!-- Android Guide -->
          <div class="tab-pane fade show active" id="tab-android" role="tabpanel">
            <h6 class="fw-bold text-dark mb-3"><i class="fab fa-android text-success me-2"></i> How to Install on Android Phones &amp; Tablets:</h6>
            <div class="row g-2 g-md-3">
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">1</div>
                  <h6 class="fw-bold text-dark mb-1 small">Tap "Install App Now"</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Tap the green button above, or tap the three dots (<i class="fas fa-ellipsis-v"></i>) in your browser menu.</p>
                </div>
              </div>
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">2</div>
                  <h6 class="fw-bold text-dark mb-1 small">Select "Install App"</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Tap <strong>"Install app"</strong> or <strong>"Add to Home screen"</strong> from the menu.</p>
                </div>
              </div>
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">3</div>
                  <h6 class="fw-bold text-dark mb-1 small">Launch with Splash Screen</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">The app installs with the official ADSSU seal icon and opens with full green splash screen!</p>
                </div>
              </div>
            </div>
          </div>

          <!-- iOS Safari Guide -->
          <div class="tab-pane fade" id="tab-ios" role="tabpanel">
            <h6 class="fw-bold text-dark mb-3"><i class="fab fa-apple text-dark me-2"></i> How to Install on Apple iPhone &amp; iPad (Safari):</h6>
            <div class="row g-2 g-md-3">
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-dark text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">1</div>
                  <h6 class="fw-bold text-dark mb-1 small">Open in Safari</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Open this site in Safari, then tap the <strong>Share</strong> button (<i class="fas fa-arrow-up-from-bracket text-primary"></i>) at the bottom toolbar.</p>
                </div>
              </div>
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-dark text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">2</div>
                  <h6 class="fw-bold text-dark mb-1 small">Add to Home Screen</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Scroll down the share sheet and tap <strong class="text-dark"><i class="fas fa-plus-square text-success me-1"></i> Add to Home Screen</strong>.</p>
                </div>
              </div>
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-dark text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">3</div>
                  <h6 class="fw-bold text-dark mb-1 small">Tap "Add"</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Tap <strong>Add</strong> in the top-right corner. The ADSSU Digital ID icon appears on your home screen!</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Chrome / Desktop Guide -->
          <div class="tab-pane fade" id="tab-chrome" role="tabpanel">
            <h6 class="fw-bold text-dark mb-3"><i class="fas fa-desktop text-primary me-2"></i> How to Install on PC / Laptop (Windows, Mac, Chromebook):</h6>
            <div class="row g-2 g-md-3">
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">1</div>
                  <h6 class="fw-bold text-dark mb-1 small">Click Address Bar Icon</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Look at the right side of your Chrome / Edge address bar for the <i class="fas fa-desktop text-primary"></i> <strong>Install</strong> icon.</p>
                </div>
              </div>
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">2</div>
                  <h6 class="fw-bold text-dark mb-1 small">Or Browser Menu</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Click the three dots (<i class="fas fa-ellipsis-v"></i>) &rarr; select <strong>"Install ADSSU Digital ID..."</strong>.</p>
                </div>
              </div>
              <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 text-center h-100 border">
                  <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 32px; height: 32px; font-weight: bold;">3</div>
                  <h6 class="fw-bold text-dark mb-1 small">Standalone Window</h6>
                  <p class="small text-muted mb-0" style="font-size: 0.78rem;">Click <strong>Install</strong>. It launches in its own native desktop window with a taskbar icon!</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="mt-3 p-2.5 p-md-3 bg-white rounded-3 border d-flex align-items-center gap-3">
          <i class="fas fa-bolt text-warning fs-4 flex-shrink-0"></i>
          <div class="small text-muted" style="font-size: 0.78rem;">
            <strong>Offline Ready:</strong> The ADSSU Progressive Web App loads instantly, works offline, enables fast gate scanning, and provides a full-screen native mobile application experience without using app store storage!
          </div>
        </div>
      </div>

      <div class="modal-footer bg-white py-2">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Mobile Floating App Install Pill (< 992px) -->
<div id="pwaMobileFloatingBanner" class="pwa-mobile-banner d-lg-none no-print" style="display: none;">
  <div class="d-flex align-items-center justify-content-between gap-2 p-2 bg-dark bg-opacity-95 text-white border-top border-warning border-3 shadow-lg">
    <div class="d-flex align-items-center gap-2 overflow-hidden">
      <img src="<?= BASE_URL ?>assets/images/icons/icon-192x192.png" alt="App" width="36" height="36" class="rounded-circle bg-white p-0.5 flex-shrink-0">
      <div class="overflow-hidden">
        <div class="fw-bold text-truncate text-white" style="font-size: 0.80rem;">Install ADSSU Digital ID</div>
        <small class="text-warning text-truncate d-block" style="font-size: 0.65rem;">Fast Gate Access &bull; Works Offline</small>
      </div>
    </div>
    <div class="d-flex align-items-center gap-1 flex-shrink-0">
      <button type="button" class="btn btn-warning btn-sm fw-bold px-2.5 py-1 text-dark" style="font-size: 0.74rem;" data-bs-toggle="modal" data-bs-target="#pwaInstallGuideModal">
        <i class="fas fa-download me-1"></i> Install
      </button>
      <button type="button" class="btn btn-link text-white-50 p-1 text-decoration-none" onclick="dismissPwaBanner()" aria-label="Dismiss">
        <i class="fas fa-times fs-6"></i>
      </button>
    </div>
  </div>
</div>

<!-- Bootstrap 5.3.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.8/dist/sweetalert2.all.min.js"></script>

<!-- HTML5-QRCode, jsQR, Tesseract OCR & ADSSU Optical Scanner Engine -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/adssu_scanner.js"></script>

<!-- PWA Service Worker & Intelligent Install Prompt Engine -->
<script>
  let deferredPwaPrompt = null;
  const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  const isAndroid = /android/i.test(navigator.userAgent);

  // If live domain and accessed over insecure HTTP, auto-redirect to HTTPS for PWA & Camera support
  if (location.protocol === 'http:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1' && !location.hostname.startsWith('192.168.')) {
    location.replace(location.href.replace('http:', 'https:'));
  }

  // Register Service Worker with Scope
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' })
        .then((reg) => {
          console.log('ADSSU PWA Service Worker registered:', reg.scope);
        })
        .catch((err) => {
          console.warn('ADSSU PWA Service Worker registration skipped:', err);
        });
    });
  }

  // Capture beforeinstallprompt for direct 1-click install (Chrome / Edge / Android)
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPwaPrompt = e;
    console.log('ADSSU PWA install prompt captured and ready.');
    
    // Show mobile floating banner if not dismissed and not running standalone
    const floatingBanner = document.getElementById('pwaMobileFloatingBanner');
    if (floatingBanner && !sessionStorage.getItem('adssu_pwa_banner_dismissed') && !window.matchMedia('(display-mode: standalone)').matches) {
      floatingBanner.style.display = 'block';
    }
  });

  // Handle direct 1-click install action across all buttons
  async function triggerPwaInstall() {
    if (deferredPwaPrompt) {
      deferredPwaPrompt.prompt();
      const choice = await deferredPwaPrompt.userChoice;
      if (choice && choice.outcome === 'accepted') {
        console.log('User installed ADSSU PWA');
        const floatingBanner = document.getElementById('pwaMobileFloatingBanner');
        if (floatingBanner) floatingBanner.style.display = 'none';
        const modalEl = document.getElementById('pwaInstallGuideModal');
        if (modalEl) {
          const modalInstance = bootstrap.Modal.getInstance(modalEl);
          if (modalInstance) modalInstance.hide();
        }
      }
      deferredPwaPrompt = null;
    } else {
      // If native prompt is not yet ready or on iOS Safari:
      const modalEl = document.getElementById('pwaInstallGuideModal');
      if (modalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
      }
    }
  }

  function dismissPwaBanner() {
    const floatingBanner = document.getElementById('pwaMobileFloatingBanner');
    if (floatingBanner) floatingBanner.style.display = 'none';
    sessionStorage.setItem('adssu_pwa_banner_dismissed', 'true');
  }

  document.addEventListener('DOMContentLoaded', () => {
    // Connect all install trigger buttons
    const btnDirectInstall = document.getElementById('btnPwaDirectInstall');
    if (btnDirectInstall) {
      btnDirectInstall.addEventListener('click', () => {
        if (deferredPwaPrompt) {
          triggerPwaInstall();
        } else {
          // Provide friendly alert inside modal if already open
          if (isIos) {
            Swal.fire({
              title: 'Install on Apple iOS',
              text: 'Tap Safari\'s Share button (square with arrow up) at the bottom of your screen, then select "Add to Home Screen".',
              icon: 'info',
              confirmButtonColor: '#064e3b'
            });
          } else {
            Swal.fire({
              title: 'Manual Install in Browser',
              text: 'Tap the three dots (⋮) in your browser top-right menu and choose "Install app" or "Add to Home screen".',
              icon: 'info',
              confirmButtonColor: '#064e3b'
            });
          }
        }
      });
    }

    // Auto-select tab when modal opens based on current OS
    const pwaModalEl = document.getElementById('pwaInstallGuideModal');
    if (pwaModalEl) {
      pwaModalEl.addEventListener('show.bs.modal', () => {
        if (isIos) {
          const tab = new bootstrap.Tab(document.getElementById('ios-tab'));
          tab.show();
        } else if (isAndroid) {
          const tab = new bootstrap.Tab(document.getElementById('android-tab'));
          tab.show();
        } else {
          const tab = new bootstrap.Tab(document.getElementById('chrome-tab'));
          tab.show();
        }
      });
    }

    // Show floating banner on mobile after 2.5 seconds if not standalone
    if (window.innerWidth < 992 && !window.matchMedia('(display-mode: standalone)').matches && !sessionStorage.getItem('adssu_pwa_banner_dismissed')) {
      setTimeout(() => {
        const floatingBanner = document.getElementById('pwaMobileFloatingBanner');
        if (floatingBanner) floatingBanner.style.display = 'block';
      }, 2500);
    }

    // Initialize Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>
</body>
</html>
