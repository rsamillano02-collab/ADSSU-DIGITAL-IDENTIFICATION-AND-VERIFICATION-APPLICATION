<?php
$pageTitle = "Home - Digital ID & Verification Portal";
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section with Visible Official ADSSU Gate Background -->
<section class="hero-adssu text-center">
  <div class="container py-2 py-md-4">
    <div class="mb-2 mb-md-3">
      <img src="<?= BASE_URL ?>assets/images/icons/icon-192x192.png" alt="ADSSU Seal" class="hero-seal-img rounded-circle bg-white p-1 shadow" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
    </div>
    <div class="d-inline-flex align-items-center gap-2 px-2.5 px-md-3 py-1 mb-2 mb-md-3 rounded-pill bg-dark bg-opacity-50 border border-warning text-warning hero-badge-tag fw-bold">
      <i class="fas fa-shield-alt"></i> Official Institutional Identification &amp; Gate Verification
    </div>
    <h1 class="hero-univ-title fw-bold mb-2 text-white text-shadow-sm">
      <?= htmlspecialchars($sys['university_name'] ?? 'Agusan del Sur State University') ?>
    </h1>
    <p class="hero-univ-sub mb-3 mb-md-4 mx-auto text-white text-shadow-sm" style="max-width: 820px;">
      Centralized Digital Identity Registry &bull; Validating bona fide Adssunians at <strong>Main Gate</strong>, <strong>CEIT Building Gate</strong>, and <strong>RIDE Gate (ICT Building)</strong>.
    </p>

    <!-- Quick Search / Verify Form (Clean Glassmorphic Card) -->
    <div class="card hero-search-card mx-auto text-start p-3 p-md-4 mb-3 mb-md-4" style="max-width: 660px;">
      <form action="<?= BASE_URL ?>verify.php" method="GET">
        <label for="searchInput" class="form-label fw-bold text-dark small text-uppercase mb-1 mb-md-2">
          <i class="fas fa-search me-1 text-success"></i> Instant ID Authenticity Check
        </label>
        <div class="input-group hero-search-group">
          <input type="text" class="form-control border-success" id="searchInput" name="query" placeholder="Enter Student / Employee ID (e.g. 2024-0001)" required>
          <button class="btn btn-adssu px-3 px-md-4 fw-bold" type="submit">
            <i class="fas fa-search me-1"></i> Verify ID
          </button>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-1" style="font-size: 0.76rem;">
          <small class="text-muted">Enter ID number or scan token</small>
          <a href="<?= BASE_URL ?>scan.php" class="text-success fw-bold text-decoration-none">
            <i class="fas fa-camera me-1"></i> Open Live Camera Scanner &rarr;
          </a>
        </div>
      </form>
    </div>

    <!-- Quick Action Grid (Desktop: flex pills, Mobile: 3-column app action tiles) -->
    <div class="hero-action-grid d-flex flex-wrap justify-content-center gap-2 gap-md-3 mb-3">
      <a href="<?= BASE_URL ?>scan.php" class="btn btn-adssu-gold shadow-sm px-3 px-md-4 fw-bold">
        <i class="fas fa-qrcode"></i> <span>Live Scanner</span>
      </a>
      <a href="<?= BASE_URL ?>apply_id.php" class="btn btn-outline-light px-3 px-md-4 shadow-sm bg-dark bg-opacity-40 border-2 fw-semibold">
        <i class="fas fa-id-card"></i> <span>Register ID</span>
      </a>
      <a href="<?= BASE_URL ?>track_request.php" class="btn btn-light px-3 px-md-4 shadow-sm text-dark fw-bold">
        <i class="fas fa-search-location text-success"></i> <span>Track Status</span>
      </a>
    </div>

    <!-- Direct 1-Click Install Button on Hero (Android, iOS & PC) -->
    <div class="text-center">
      <button type="button" class="btn btn-warning btn-sm fw-bold px-3 py-1.5 shadow rounded-pill text-dark d-inline-flex align-items-center gap-2 hero-install-btn" data-bs-toggle="modal" data-bs-target="#pwaInstallGuideModal">
        <i class="fas fa-download text-dark"></i>
        <span>Install App on Your Phone / PC</span>
        <span class="badge bg-dark text-warning rounded-pill" style="font-size: 0.65rem;">Free PWA</span>
      </button>
    </div>
  </div>
</section>

<!-- Official 5 Academic Colleges Section -->
<section class="container py-4">
  <div class="text-center mb-5">
    <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 text-uppercase fw-bold">Academic Registry</span>
    <h2 class="fw-bold text-dark mt-2">The Five Academic Colleges of ADSSU</h2>
    <p class="text-muted mx-auto" style="max-width: 680px;">
      Bona fide students and faculty of Agusan del Sur State University Main Campus belong to these official degree-granting academic colleges.
    </p>
  </div>

  <div class="row g-4 justify-content-center">
    
    <!-- 1. College of Agriculture -->
    <div class="col-md-6 col-lg-4">
      <div class="card card-adssu h-100 p-4 border-top border-4 border-success">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="p-2 rounded-3 bg-success bg-opacity-10 text-success fs-3">
            <i class="fas fa-seedling"></i>
          </div>
          <div>
            <h5 class="fw-bold text-dark mb-0">College of Agriculture</h5>
            <span class="badge bg-success text-white small">CA</span>
          </div>
        </div>
        <p class="small text-muted mb-2">Pioneering agro-industrial innovation and sustainable food systems:</p>
        <ul class="small text-dark mb-0 ps-3">
          <li>Bachelor of Science in Agriculture (BSA - Agronomy, Animal Science, Hort)</li>
          <li>Bachelor of Science in Agroforestry (BSAF)</li>
          <li>Bachelor of Science in Agribusiness (BS Agrib)</li>
          <li>Diploma in Inland Fishery Technology (DIFT)</li>
        </ul>
      </div>
    </div>

    <!-- 2. College of Computing and Information Sciences -->
    <div class="col-md-6 col-lg-4">
      <div class="card card-adssu h-100 p-4 border-top border-4 border-primary">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="p-2 rounded-3 bg-primary bg-opacity-10 text-primary fs-3">
            <i class="fas fa-laptop-code"></i>
          </div>
          <div>
            <h5 class="fw-bold text-dark mb-0">College of Computing &amp; Info Sciences</h5>
            <span class="badge bg-primary text-white small">CCIS</span>
          </div>
        </div>
        <p class="small text-muted mb-2">Driving digital transformation, software, and systems engineering:</p>
        <ul class="small text-dark mb-0 ps-3">
          <li>Bachelor of Science in Information Technology (BSIT)</li>
          <li>Bachelor of Science in Information Systems (BSIS)</li>
        </ul>
        <div class="mt-2 text-muted" style="font-size: 0.75rem;">
          <i class="fas fa-check-circle text-success me-1"></i> Official curricular focus: IT &amp; Information Systems
        </div>
      </div>
    </div>

    <!-- 3. College of Engineering and Industrial Technology -->
    <div class="col-md-6 col-lg-4">
      <div class="card card-adssu h-100 p-4 border-top border-4 border-warning">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="p-2 rounded-3 bg-warning bg-opacity-10 text-warning fs-3">
            <i class="fas fa-cogs"></i>
          </div>
          <div>
            <h5 class="fw-bold text-dark mb-0">College of Engineering &amp; Tech</h5>
            <span class="badge bg-warning text-dark small fw-bold">CEIT</span>
          </div>
        </div>
        <p class="small text-muted mb-2">Excellence in civil, electronics, and biosystems engineering:</p>
        <ul class="small text-dark mb-0 ps-3">
          <li>BS Electronics Engineering (BSECE)</li>
          <li>BS Agricultural &amp; Biosystems Engineering (BSABE)</li>
          <li>BS Civil Engineering (BSCE)</li>
          <li>Bachelor of Industrial Technology (BIT - Automotive, Electrical, Electronics, Mechanical)</li>
        </ul>
      </div>
    </div>

    <!-- 4. College of Teacher Education -->
    <div class="col-md-6 col-lg-4">
      <div class="card card-adssu h-100 p-4 border-top border-4 border-info">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="p-2 rounded-3 bg-info bg-opacity-10 text-info fs-3">
            <i class="fas fa-chalkboard-teacher"></i>
          </div>
          <div>
            <h5 class="fw-bold text-dark mb-0">College of Teacher Education</h5>
            <span class="badge bg-info text-white small">CTE</span>
          </div>
        </div>
        <p class="small text-muted mb-2">Forming the next generation of transformational educators:</p>
        <ul class="small text-dark mb-0 ps-3">
          <li>Bachelor of Elementary Education (BEEd)</li>
          <li>Bachelor of Secondary Education (BSEd - English, Math, Science, Social Studies)</li>
          <li>Bachelor of Technology and Livelihood Education (BTLEd)</li>
          <li>Bachelor of Arts in English Language (ABEL)</li>
        </ul>
      </div>
    </div>

    <!-- 5. College of Arts and Sciences -->
    <div class="col-md-6 col-lg-4">
      <div class="card card-adssu h-100 p-4 border-top border-4 border-danger">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="p-2 rounded-3 bg-danger bg-opacity-10 text-danger fs-3">
            <i class="fas fa-flask"></i>
          </div>
          <div>
            <h5 class="fw-bold text-dark mb-0">College of Arts and Sciences</h5>
            <span class="badge bg-danger text-white small">CAS</span>
          </div>
        </div>
        <p class="small text-muted mb-2">Pure science research, environmental stewardship, and analytics:</p>
        <ul class="small text-dark mb-0 ps-3">
          <li>Bachelor of Science in Biology (BS Bio)</li>
          <li>Bachelor of Science in Applied Mathematics (BSAM)</li>
          <li>Bachelor of Science in Environmental Science (BSES)</li>
        </ul>
      </div>
    </div>

  </div>
</section>

<!-- Designated Campus Gates Section -->
<section class="bg-light py-5 my-4 border-top border-bottom">
  <div class="container">
    <div class="text-center mb-5">
      <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 text-uppercase fw-bold">Campus Security Checkpoints</span>
      <h2 class="fw-bold text-dark mt-2">The Three Campus Access Gates</h2>
      <p class="text-muted mx-auto" style="max-width: 650px;">
        All bona fide students, faculty, and personnel must present a verified digital or physical credential at these checkpoints:
      </p>
    </div>

    <div class="row g-4">
      <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center bg-white">
          <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-3">
            <i class="fas fa-archway"></i>
          </div>
          <h5 class="fw-bold text-dark">Main Gate</h5>
          <p class="text-muted small mb-0">
            Primary university pedestrian and vehicle gateway along the national highway. Handles major student and institutional visitor clearances.
          </p>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center bg-white">
          <div class="stat-icon bg-warning bg-opacity-10 text-warning mx-auto mb-3">
            <i class="fas fa-hard-hat"></i>
          </div>
          <h5 class="fw-bold text-dark">CEIT Building Gate</h5>
          <p class="text-muted small mb-0">
            Dedicated checkpoint serving College of Engineering and Industrial Technology labs, engineering workshops, and testing facilities.
          </p>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center bg-white">
          <div class="stat-icon bg-primary bg-opacity-10 text-primary mx-auto mb-3">
            <i class="fas fa-network-wired"></i>
          </div>
          <h5 class="fw-bold text-dark">RIDE Gate (ICT Building)</h5>
          <p class="text-muted small mb-0">
            Research, Innovation &amp; Digital Education entrance leading to the CCIS computer complexes, network operations center, and digital laboratories.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ID Registration & Admin Approval Workflow -->
<section class="container py-5">
  <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
    <div class="row align-items-center g-4">
      <div class="col-lg-6">
        <span class="badge bg-warning text-dark text-uppercase fw-bold px-3 py-2 mb-2">Registration Workflow</span>
        <h3 class="fw-bold text-dark">How Digital ID Registration &amp; Gate Verification Works</h3>
        <p class="text-muted small">
          To ensure strict campus safety and prevent unauthorized access, all registrations follow an authenticated approval process:
        </p>

        <ol class="small text-muted ps-3 mb-4">
          <li class="mb-2">
            <strong class="text-dark">Apply Online with Google Account:</strong> Submit your details using your official <code>@adssu.edu.ph</code> email with Google Profile picture integration.
          </li>
          <li class="mb-2">
            <strong class="text-dark">Registrar Review (Status: Under Review):</strong> Your application is placed on review. During this time, scanning or searching your ID indicates <em>"REGISTRATION UNDER REVIEW - PENDING APPROVAL"</em> with gate access held.
          </li>
          <li class="mb-2">
            <strong class="text-dark">Admin Verification &amp; Approval:</strong> The Office of the University Registrar confirms enrollment and approves your application.
          </li>
          <li class="mb-0">
            <strong class="text-dark">Instant Gate Clearance:</strong> Upon approval, your ID immediately validates as <em>"VERIFIED ADSSUNIAN - ACCESS GRANTED"</em> across all 3 checkpoints.
          </li>
        </ol>

        <div class="d-flex flex-wrap gap-2">
          <a href="<?= BASE_URL ?>apply_id.php" class="btn btn-adssu px-4 fw-bold">
            <i class="fas fa-id-card-alt me-1"></i> Register Your ID Now
          </a>
          <a href="<?= BASE_URL ?>track_request.php" class="btn btn-outline-secondary px-3">
            <i class="fas fa-search-location me-1"></i> Track Existing Application
          </a>
        </div>
      </div>

      <div class="col-lg-6 text-center">
        <div class="p-4 rounded-4 bg-light border">
          <div class="workflow-steps-badge-container d-flex justify-content-center align-items-center gap-2 gap-md-3 mb-3">
            <span class="badge bg-warning text-dark px-2.5 py-1.5"><i class="fas fa-hourglass-half me-1"></i> 1. Pending Review</span>
            <i class="fas fa-arrow-right text-muted d-none d-sm-inline"></i>
            <span class="badge bg-success text-white px-2.5 py-1.5"><i class="fas fa-check-circle me-1"></i> 2. Admin Approved</span>
            <i class="fas fa-arrow-right text-muted d-none d-sm-inline"></i>
            <span class="badge bg-primary text-white px-2.5 py-1.5"><i class="fas fa-door-open me-1"></i> 3. Gate Cleared</span>
          </div>
          <div class="p-3 bg-white rounded-3 shadow-sm text-start small">
            <div class="d-flex align-items-center gap-2 mb-2">
              <i class="fas fa-shield-alt text-success fs-5"></i>
              <strong class="text-dark">Security Guard Kiosk Decision System</strong>
            </div>
            <p class="text-muted mb-0">
              Handheld laser barcode scanners and optical camera stations instantly query the centralized registry and chime with physical audio feedback to confirm authorized entry.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
  // Ensure the page always starts smoothly at the top on desktop & mobile view
  if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
  }
  window.scrollTo(0, 0);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
