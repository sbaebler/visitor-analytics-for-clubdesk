/**
 * Merkliste «Meine Seiten»: gemeinsam für das Widget («Merken») und die Leiste
 * auf der Startseite. Liegt im localStorage dieser Domain und verlässt den
 * Browser nicht.
 *
 * Gespeichert sind nur normalisierte Schlüssel, die der Server vorgibt. Titel und
 * Links kommen aus dem Katalog. Spec: docs/startseite-modul.md
 */
window.ZSMerkliste = (function () {
  'use strict';

  var NAME = 'zs-merkliste';
  var MAX  = 5;

  // Der Speicher ist frei veränderbar (alte Version, Browser-Werkzeuge): nur
  // übernehmen, was wie ein Schlüssel aussieht.
  function lesen() {
    try {
      var d = JSON.parse(localStorage.getItem(NAME));
      if (!d || d.v !== 1 || !Array.isArray(d.items)) return [];
      return d.items.filter(function (k, i, alle) {
        return typeof k === 'string' && /^\/[^\s]{1,300}$/.test(k) && alle.indexOf(k) === i;
      }).slice(0, MAX);
    } catch (e) {
      return [];
    }
  }

  /** @return {boolean} false, wenn der Browser das Speichern verweigert */
  function schreiben(items) {
    try {
      if (items.length) localStorage.setItem(NAME, JSON.stringify({ v: 1, items: items.slice(0, MAX) }));
      else localStorage.removeItem(NAME);
      return true;
    } catch (e) {
      return false;
    }
  }

  function verfuegbar() {
    try {
      localStorage.setItem(NAME + '-test', '1');
      localStorage.removeItem(NAME + '-test');
      return true;
    } catch (e) {
      return false;
    }
  }

  /** Änderungen aus einem anderen iframe oder Tab (das eigene Fenster meldet der Browser nicht). */
  function beiAenderung(fn) {
    window.addEventListener('storage', function (e) {
      if (e.key === NAME || e.key === null) fn();
    });
  }

  return { MAX: MAX, lesen: lesen, schreiben: schreiben, verfuegbar: verfuegbar, beiAenderung: beiAenderung };
})();
