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
  var origins = document.body.dataset.origins.split(' ');
  var eltern  = '';
  try { eltern = new URL(document.referrer).origin; } catch (e) {}
  if (origins.indexOf(eltern) === -1) {
    eltern = origins[0];
  } else {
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
  function zeigeReiter(liste) {
    feld.dataset.aktiv = liste;
    reiter.forEach(function (r) { r.setAttribute('aria-pressed', String(r.dataset.liste === liste)); });
    meldeHoehe();
  }
  reiter.forEach(function (knopf) {
    knopf.addEventListener('click', function () { zeigeReiter(knopf.dataset.liste); });
  });

  meineSeiten();

  // ── Meine Seiten: die Auswahl kennt nur dieser Browser ──
  function meineSeiten() {
    var bereich = document.getElementById('meine');
    if (!bereich || !window.ZSMerkliste || !ZSMerkliste.verfuegbar()) return;

    var teaser   = document.querySelector('.teaser');
    var zeile    = document.getElementById('gemerkt');
    var liste    = document.getElementById('meine-liste');
    var leer     = document.getElementById('leer');
    var anpassen = document.getElementById('anpassen');
    var auswahl  = document.getElementById('auswahl');
    var stand    = document.getElementById('auswahl-stand');
    var boxen    = Array.prototype.slice.call(auswahl.querySelectorAll('input'));

    bereich.hidden = false;
    document.querySelector('.reiter [data-liste="meine"]').hidden = false;

    // Nur was im Katalog steht. Unbekanntes bleibt gespeichert, bis die Person
    // die Auswahl ändert: ein Beitrag kann beim nächsten Lauf wieder da sein.
    function gemerkte() {
      return ZSMerkliste.lesen().map(function (key) {
        return boxen.find(function (b) { return b.value === key; });
      }).filter(Boolean);
    }

    function link(box) {
      var a = document.createElement('a');
      a.href = eltern + box.dataset.link; // link beginnt immer mit «/» (PlacementMonitor)
      a.target = '_top';
      a.textContent = box.nextElementSibling.textContent;
      return a;
    }

    // Nur ganze Einträge zeigen: was in die zweite Zeile rutscht, steht im Feld
    function passeZeileAn() {
      var links = Array.prototype.slice.call(zeile.children);
      links.forEach(function (a) { a.hidden = false; });
      links.filter(function (a) { return a.offsetTop > links[0].offsetTop; })
           .forEach(function (a) { a.hidden = true; });
    }

    function zeige() {
      var items = gemerkte();
      var offen = !auswahl.hidden;

      teaser.hidden = items.length > 0;
      zeile.hidden  = items.length === 0;
      zeile.replaceChildren.apply(zeile, items.map(link));
      if (items.length) passeZeileAn();

      liste.replaceChildren.apply(liste, items.map(function (box) {
        var li = document.createElement('li');
        li.appendChild(link(box));
        return li;
      }));
      liste.hidden = offen || items.length === 0;
      leer.hidden  = offen || items.length > 0;
      anpassen.textContent = offen ? 'Fertig' : items.length ? 'Anpassen' : 'Seite merken';
      anpassen.setAttribute('aria-expanded', String(offen));

      var voll = items.length >= ZSMerkliste.MAX;
      boxen.forEach(function (b) {
        b.checked  = items.indexOf(b) !== -1;
        b.disabled = voll && !b.checked;
      });
      stand.textContent = items.length + ' von ' + ZSMerkliste.MAX + ' Seiten gemerkt';
      meldeHoehe();
    }

    anpassen.addEventListener('click', function () {
      auswahl.hidden = !auswahl.hidden;
      // Beiträge merkt man sich auf der Beitragsseite. Hier stehen nur die bereits
      // gemerkten, damit sie sich entfernen lassen. Beim Öffnen festgelegt, damit
      // ein eben entferntes Häkchen nicht unter dem Finger verschwindet.
      var items = gemerkte();
      boxen.forEach(function (b) {
        b.closest('li').hidden = b.value.indexOf('/beitrag/') === 0 && items.indexOf(b) === -1;
      });
      zeige();
    });

    auswahl.addEventListener('change', function (e) {
      var keys = gemerkte().map(function (b) { return b.value; })
                           .filter(function (k) { return k !== e.target.value; });
      if (e.target.checked) keys.push(e.target.value);
      ZSMerkliste.schreiben(keys);
      zeige();
    });

    window.addEventListener('resize', function () { if (!zeile.hidden) passeZeileAn(); });
    ZSMerkliste.beiAenderung(zeige);
    zeige();
    if (gemerkte().length) zeigeReiter('meine');
  }

  // Klick neben dem Modul: die Website meldet ihn, hier kommt er sonst nicht an
  window.addEventListener('message', function (e) {
    if (e.source !== window.parent) return;
    if (e.data && e.data.source === 'zs-startseite-host' && e.data.action === 'close') setzeOffen(false);
  });
})();
