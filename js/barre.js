// Barre de navigation commune : ajoutez <script src="js/barre.js"></script> avant </body>
(function () {
  document.body.insertAdjacentHTML('beforeend', `
<nav class="tabbar" id="tabbar" aria-label="Navigation principale">
  <div class="tb-bg" aria-hidden="true"></div>
  <span class="tb-bubble" aria-hidden="true"></span>
  <div class="tb-list">
    <a href="index.html" aria-label="Accueil">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9.5h13V10"/><path d="M10 19.5v-5h4v5"/></svg>
      <span class="tb-lab" aria-hidden="true">Accueil</span>
    </a>
    <a href="suites.html" aria-label="Suites">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6v12"/><path d="M3 14h18v4"/><path d="M11 14V9h7.5a2.5 2.5 0 0 1 2.5 2.5V14"/><circle cx="7" cy="10.8" r="1.8"/></svg>
      <span class="tb-lab" aria-hidden="true">Suites</span>
    </a>
    <a href="restaurants.html" aria-label="Restaurants">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 3v5.5a3 3 0 0 0 6 0V3"/><path d="M8.5 3v18"/><path d="M17 21V3c-2.2 1.2-3.5 3.8-3.5 7v4H17"/></svg>
      <span class="tb-lab" aria-hidden="true">Restaurants</span>
    </a>
    <a href="bien-etre.html" aria-label="Bien-être">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20c-3.5-1.5-5.5-4.5-5.5-8 2.2.6 4.2 2.4 5.5 5 1.3-2.6 3.3-4.4 5.5-5 0 3.5-2 6.5-5.5 8z"/><path d="M12 17c-1.6-2-2.2-4.6-1.5-8 .4-1.6 1-2.8 1.5-3.5.5.7 1.1 1.9 1.5 3.5.7 3.4.1 6-1.5 8z"/></svg>
      <span class="tb-lab" aria-hidden="true">Bien-être</span>
    </a>
    <a href="contact.html" aria-label="Contacts">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      <span class="tb-lab" aria-hidden="true">Contacts</span>
    </a>
    <a href="connexion.php" aria-label="Connexion">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.8"/><path d="M4.5 20.5c.8-4 3.8-6 7.5-6s6.7 2 7.5 6"/></svg>
      <span class="tb-lab" aria-hidden="true">Connexion</span>
    </a>
  </div>
</nav>
`);
  var tb = document.getElementById('tabbar');
  var tabs = [].slice.call(tb.querySelectorAll('.tb-list a'));
  var page = location.pathname.split('/').pop();
  var numeros = { 'restaurants.html': 2, 'bien-etre.html': 3, 'contact.html': 4 };
  var actif = page in numeros ? numeros[page] : 5; // 5 = Connexion et espaces des comptes

  function choisir(i) {
    tabs.forEach(function (a, k) {
      if (k === i) a.setAttribute('aria-current', 'page');
      else a.removeAttribute('aria-current');
    });
    tb.style.setProperty('--i', i);
  }

  tb.style.transition = 'none';
  choisir(actif);
  tb.offsetWidth;
  tb.style.transition = '';
  document.body.classList.add('avec-barre');

  var calme = matchMedia('(prefers-reduced-motion:reduce)').matches;
  tabs.forEach(function (a, i) {
    a.addEventListener('click', function (e) {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
      e.preventDefault();
      choisir(i);
      setTimeout(function () { location.href = a.getAttribute('href'); }, calme ? 0 : 480);
    });
  });
  window.addEventListener('pageshow', function () { choisir(actif); });
})();