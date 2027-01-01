/**
 * Social Widget (public/widget.php): Zahlen laden, Like, Merken, Teilen-Menü.
 * Das Markup kommt fertig vom Server, hier ändern sich nur Texte und Zustände.
 */
(function () {
  'use strict';

  var PAGE_URL = document.body.dataset.url;
  var API_URL  = document.body.dataset.api;
  var MIN_HOEHE = 60; // feste Höhe im Einbettungscode, nie darunter

  var $ = function (id) { return document.getElementById(id); };
  var widget = $('widget'), like = $('btn-like'), merken = $('btn-merken');
  var share = $('btn-share'), menu = $('share-menu');

  // ── Höhe an die Website melden (Teilen-Menü offen, Knöpfe auf zwei Zeilen) ──
  function meldeHoehe() {
    var h = widget.offsetHeight;
    if (menu.classList.contains('open')) h = Math.max(h, menu.getBoundingClientRect().bottom + 8);
    window.parent.postMessage({ source: 'zs-widget', height: Math.max(MIN_HOEHE, Math.ceil(h)) }, '*');
  }

  // ── Zahlen und Like ──
  function zeigeLike(liked, zahl) {
    like.classList.toggle('liked', liked);
    like.setAttribute('aria-pressed', String(liked));
    like.title = liked ? like.dataset.an : like.dataset.aus;
    $('like-val').textContent = zahl;
  }

  async function ladeZahlen() {
    try {
      var res = await fetch(API_URL + '?action=stats&url=' + encodeURIComponent(PAGE_URL));
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var data = await res.json();
      $('view-val').textContent = data.views_fmt;
      zeigeLike(data.user_liked, data.likes_fmt);
    } catch (e) {
      // Zahlen bleiben auf «–», der Rest funktioniert trotzdem
    }
    widget.classList.remove('laedt');
    meldeHoehe();
  }

  like.addEventListener('click', async function () {
    like.disabled = true;
    try {
      var res = await fetch(API_URL + '?action=like', {
        method: 'POST',
        body: new URLSearchParams({ url: PAGE_URL })
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var data = await res.json();
      zeigeLike(data.liked, data.likes_fmt);
    } catch (e) {
      toast('⚠ ' + document.body.dataset.fehler);
    } finally {
      like.disabled = false;
    }
  });

  // ── Merken ──
  if (merken && window.ZSMerkliste && ZSMerkliste.verfuegbar()) {
    var key = merken.dataset.key;

    var zeigeMerken = function () {
      var an = ZSMerkliste.lesen().indexOf(key) !== -1;
      merken.classList.toggle('gemerkt', an);
      merken.setAttribute('aria-pressed', String(an));
      $('merken-text').textContent = an ? merken.dataset.an : merken.dataset.aus;
      meldeHoehe();
    };

    merken.addEventListener('click', function () {
      var items = ZSMerkliste.lesen();
      var an    = items.indexOf(key) !== -1;
      if (!an && items.length >= ZSMerkliste.MAX) return toast(merken.dataset.voll);

      var ok = ZSMerkliste.schreiben(an ? items.filter(function (k) { return k !== key; }) : items.concat(key));
      toast(!ok ? '⚠ ' + document.body.dataset.fehler : an ? merken.dataset.weg : merken.dataset.ok);
      zeigeMerken();
    });

    ZSMerkliste.beiAenderung(zeigeMerken);
    merken.hidden = false;
    zeigeMerken();
  }

  // ── Teilen-Menü ──
  // iOS verlangt beim sms:-Schema das Trennzeichen `&`, macOS und andere `?`.
  // iPadOS meldet sich als "MacIntel" mit Touch – daher zusätzlich maxTouchPoints.
  if (/iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
    $('share-sms').href = 'sms:&body=' + encodeURIComponent(PAGE_URL);
  }

  function setzeMenu(offen) {
    if (menu.classList.contains('open') === offen) return;
    menu.classList.remove('rechts');
    menu.classList.toggle('open', offen);
    share.setAttribute('aria-expanded', String(offen));
    if (offen && menu.getBoundingClientRect().right > document.documentElement.clientWidth) menu.classList.add('rechts');
    meldeHoehe();
  }

  share.addEventListener('click', function () { setzeMenu(!menu.classList.contains('open')); });
  document.addEventListener('click', function (e) { if (!share.contains(e.target)) setzeMenu(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || !menu.classList.contains('open')) return;
    setzeMenu(false);
    share.focus();
  });

  // Klicks auf der Website selbst kommen hier nicht an, sie meldet sie deshalb
  window.addEventListener('message', function (e) {
    if (e.source !== window.parent) return;
    if (e.data && e.data.source === 'zs-widget-host' && e.data.action === 'close') setzeMenu(false);
  });

  // ── Toast ──
  var toastTimer;
  function toast(text) {
    var el = $('toast');
    el.textContent = text;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('show'); }, 2400);
  }

  window.addEventListener('resize', meldeHoehe);
  meldeHoehe();
  ladeZahlen();
})();
