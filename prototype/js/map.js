// js/map.js
// Αρχείο JavaScript για τη φόρτωση και εμφάνιση του χάρτη (Leaflet)

(function () {

  // Παίρνουμε το div στο οποίο θα εμφανιστεί ο χάρτης
  const el = document.getElementById("campusMap");

  // Αν δεν υπάρχει το div ή δεν έχει φορτωθεί η βιβλιοθήκη Leaflet, σταματάμε
  if (!el || typeof L === "undefined") return;

  // 📍 Συντεταγμένες του campus (latitude, longitude)
  // Εδώ χρησιμοποιούμε Αθήνα για το υποθετικό πανεπιστήμιο
  const campusLatLng = [37.9838, 23.7275];

  // Δημιουργία αντικειμένου χάρτη
  // scrollWheelZoom: false -> απενεργοποιεί το zoom με ροδέλα
  const map = L.map("campusMap", {
    scrollWheelZoom: false
  }).setView(campusLatLng, 14); // zoom level 14

  // Προσθήκη χάρτη βάσης (tiles) από OpenStreetMap
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19, // μέγιστο zoom
    attribution: "&copy; OpenStreetMap contributors" // υποχρεωτικό attribution
  }).addTo(map);

  // Δημιουργία marker στο campus
  L.marker(campusLatLng)
    .addTo(map) // προσθήκη marker στον χάρτη
    .bindPopup(
      "<b>UniPortal Campus</b><br>Κεντρικές εγκαταστάσεις"
    ) // popup κειμένου
    .openPopup(); // ανοίγει αυτόματα το popup

})();