<?php
// index.php – Public Homepage
session_start();
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>UniPortal | University Homepage</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- CSS -->
  <link rel="stylesheet" href="css/style.css">

  <!-- Leaflet CSS -->
  <link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    crossorigin=""
  >
</head>
<body>

<!--HEADER / NAVBAR -->
<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <div class="nav-links">
      <a href="#campus">Campus</a>
      <a href="#map">Χάρτης</a>

      <!-- Dropdown -->
      <div class="dropdown">
        <button class="dropbtn" id="accountBtn" type="button" aria-haspopup="true" aria-expanded="false">
          Account ▾
        </button>

        <div class="dropdown-content" id="accountMenu" role="menu">
          <a role="menuitem" href="login.php">Login</a>
          <a role="menuitem" href="register.php">Register</a>
        </div>
      </div>
    </div>
  </nav>
</header>

<!--HERO -->
<section class="hero">
  <div class="container hero-content">
    <h1>Καλώς ήρθατε στο UniPortal</h1>
    <p>
      Δημόσια αρχική σελίδα υποθετικού πανεπιστημίου.
      Ενημερωθείτε για το campus και αποκτήστε πρόσβαση στην πλατφόρμα.
    </p>

    <div class="hero-buttons">
      <a href="register.php" class="btn-primary">Εγγραφή</a>
      <a href="login.php" class="btn-secondary">Σύνδεση</a>
    </div>
  </div>
</section>

<!--CAMPUS -->
<section id="campus" class="section">
  <div class="container">
    <h2>Το Campus μας</h2>
    <p class="section-text">
      Σύγχρονες εγκαταστάσεις, βιβλιοθήκη, αμφιθέατρα και άνετοι χώροι μελέτης
      για φοιτητές και διδάσκοντες.
    </p>

    <div class="gallery">
      <figure>
        <img src="images/college.jpg" alt="University main building" loading="lazy">
        <figcaption>Κεντρικό Κτίριο</figcaption>
      </figure>

      <figure>
        <img src="images/class.jpg" alt="University classroom" loading="lazy">
        <figcaption>Αμφιθέατρο</figcaption>
      </figure>

      <figure>
        <img src="images/library.jpg" alt="University library" loading="lazy">
        <figcaption>Βιβλιοθήκη</figcaption>
      </figure>

      <figure>
        <img src="images/hallway.jpg" alt="University facilities" loading="lazy">
        <figcaption>Εγκαταστάσεις</figcaption>
      </figure>
    </div>
  </div>
</section>

<!-- MAP -->
<section id="map" class="section">
  <div class="container">
    <h2>Χάρτης Πανεπιστημίου</h2>
    <p class="section-text">
      Η τοποθεσία του campus απεικονίζεται στον παρακάτω διαδραστικό χάρτη.
    </p>

    <div id="campusMap"></div>
  </div>
</section>


<!-- FOOTER  -->
<footer class="footer">
  <div class="container">
    <p>© 2025 UniPortal – Web & Mobile App Development</p>
  </div>
</footer>

<!-- Leaflet JS -->
<script
  src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
  crossorigin=""
></script>

<!-- Custom JS (Leaflet init) -->
<script src="js/map.js"></script>

<!-- Dropdown toggle -->
<script>
  const btn = document.getElementById('accountBtn');
  const menu = document.getElementById('accountMenu');

  if (btn && menu) {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', String(isOpen));
    });

    document.addEventListener('click', () => {
      menu.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    });
  }
</script>

</body>
</html>
