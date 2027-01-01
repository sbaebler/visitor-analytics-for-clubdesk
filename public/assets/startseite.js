/**
 * Leiste im Kopfbild der Startseite (public/startseite.php).
 * Klappt das Feld auf und meldet der Website die nötige Höhe.
 */
(function () {
  'use strict';

  var modul    = document.getElementById('modul');
  var schalter = document.getElementById('schalter');
  var feld     = document.getElementById('feld');
  var SCHATTEN = 24; // Platz für den Schatten unter dem offenen Feld

  // Nur eine Zahl, deshalb '*': die Website läuft mit und ohne www. Sie prüft
  // ihrerseits Herkunft und Absender.
  function meldeHoehe() {
    var offen = feld && !feld.hidden;
    window.parent.postMessage({
      source: 'zs-startseite',
      height: modul.offsetHeight + (offen ? SCHATTEN : 0)
    }, '*');
  }

  window.addEventListener('resize', meldeHoehe);
  meldeHoehe();
  if (!schalter) return; // keine Daten: Höhe 0 gemeldet, fertig

  // Website mit und ohne www: auf der Domain bleiben, auf der die Person ist,
  // sonst ginge beim Klick ihre Clubdesk-Anmeldung verloren.
  var eltern = '';
  try { eltern = new URL(document.referrer).origin; } catch (e) {}
  if (document.body.dataset.origins.split(' ').indexOf(eltern) !== -1) {
    document.querySelectorAll('a[href]').forEach(function (a) {
      var ziel = new URL(a.href);
      a.href = eltern + ziel.pathname + ziel.search;
    });
  }

  function setzeOffen(offen) {
    if (feld.hidden === !offen) return;
    feld.hidden = !offen;
    schalter.setAttribute('aria-expanded', String(offen));
    meldeHoehe();
  }

  schalter.addEventListener('click', function () { setzeOffen(feld.hidden); });

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || feld.hidden) return;
    setzeOffen(false);
    schalter.focus();
  });

  // Mobil: Reiter statt Spalten
  var reiter = document.querySelectorAll('.reiter button');
  reiter.forEach(function (knopf) {
    knopf.addEventListener('click', function () {
      feld.dataset.aktiv = knopf.dataset.liste;
      reiter.forEach(function (r) { r.setAttribute('aria-pressed', String(r === knopf)); });
      meldeHoehe();
    });
  });

  // Klick neben dem Modul: die Website meldet ihn, hier kommt er sonst nicht an
  window.addEventListener('message', function (e) {
    if (e.source !== window.parent) return;
    if (e.data && e.data.source === 'zs-startseite-host' && e.data.action === 'close') setzeOffen(false);
  });
})();
