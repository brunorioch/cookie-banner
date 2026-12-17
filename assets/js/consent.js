/*
  INSPIRE Cookie Banner: consent + Google Tag Manager (Consent Mode v2).

  Settings arrive in window.ICB_CONFIG, printed just before this file.
  - Basic mode: nothing from GTM loads until a visitor opts in to Analytics or Marketing.
  - The Marketing category can be switched off for sites with no ad tags. Marketing
    consent is then always denied, and the cookie records "m-" (not offered), so
    turning Marketing back on asks those visitors again.
  - Advanced mode: GTM loads straight away with everything optional denied.
  - Choices go to GTM as Consent Mode signals and a "consent_update" dataLayer event.
  - Any element with a data-cc-open attribute opens the cookie settings.
  - window.INSPIREConsent.get() / .set({analytics, marketing}) for other scripts.
*/
(function () {
  'use strict';

  var C = window.ICB_CONFIG || {};
  var SETTINGS = {
    gtmId: C.gtmId || '',
    gtmMode: C.gtmMode === 'advanced' ? 'advanced' : 'basic',
    cookieName: /^[a-z0-9_]+$/.test(C.cookieName || '') ? C.cookieName : 'inspire_consent',
    version: parseInt(C.version, 10) || 1,
    maxAgeDays: parseInt(C.maxAgeDays, 10) || 180,
    marketing: C.marketing !== false   // offered unless switched off in the settings
  };

  /* ---------- consent mode + GTM ---------- */

  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  if (typeof window.gtag !== 'function') window.gtag = gtag;

  // Everything optional is denied until the visitor chooses.
  gtag('consent', 'default', {
    analytics_storage: 'denied',
    ad_storage: 'denied',
    ad_user_data: 'denied',
    ad_personalization: 'denied',
    functionality_storage: 'granted',
    security_storage: 'granted',
    wait_for_update: 500
  });
  gtag('set', 'ads_data_redaction', true);

  var gtmLoaded = false;
  function loadGTM() {
    if (gtmLoaded || !/^GTM-[A-Z0-9]+$/.test(SETTINGS.gtmId)) return;
    gtmLoaded = true;
    window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
    var s = document.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(SETTINGS.gtmId);
    document.head.appendChild(s);
  }

  function readChoice() {
    var m = document.cookie.match(new RegExp('(?:^|; )' + SETTINGS.cookieName + '=([^;]*)'));
    if (!m) return null;
    var p = decodeURIComponent(m[1]).split('.');   // v1.a1.m0.<timestamp>, m- = marketing not offered
    if (p.length < 3 || p[0] !== 'v' + SETTINGS.version) return null;
    // Marketing has been switched on since this visitor chose: ask again.
    if (SETTINGS.marketing && p[2] === 'm-') return null;
    return { analytics: p[1] === 'a1', marketing: SETTINGS.marketing && p[2] === 'm1' };
  }

  function saveChoice(c) {
    var mk = SETTINGS.marketing ? (c.marketing ? '1' : '0') : '-';
    var val = 'v' + SETTINGS.version + '.a' + (c.analytics ? 1 : 0) + '.m' + mk + '.' + Date.now();
    document.cookie = SETTINGS.cookieName + '=' + encodeURIComponent(val) +
      '; Max-Age=' + (SETTINGS.maxAgeDays * 86400) + '; Path=/; SameSite=Lax' +
      (location.protocol === 'https:' ? '; Secure' : '');
  }

  // Remove analytics / ad cookies when consent is withdrawn.
  function clearTrackingCookies(analytics, marketing) {
    var patterns = [];
    if (!analytics) patterns.push(/^_ga/, /^_gid$/, /^_gat/);
    if (!marketing) patterns.push(/^_gcl/, /^_fbp$/, /^_fbc$/, /^_ttp$/, /^_uet/);
    if (!patterns.length) return;
    var host = location.hostname.split('.'), domains = [''];
    for (var i = 0; i < host.length - 1; i++) domains.push('; Domain=.' + host.slice(i).join('.'));
    document.cookie.split('; ').forEach(function (pair) {
      var name = pair.split('=')[0];
      if (!patterns.some(function (re) { return re.test(name); })) return;
      domains.forEach(function (d) { document.cookie = name + '=; Max-Age=0; Path=/' + d; });
    });
  }

  function applyChoice(c) {
    gtag('consent', 'update', {
      analytics_storage: c.analytics ? 'granted' : 'denied',
      ad_storage: c.marketing ? 'granted' : 'denied',
      ad_user_data: c.marketing ? 'granted' : 'denied',
      ad_personalization: c.marketing ? 'granted' : 'denied'
    });
    window.dataLayer.push({ event: 'consent_update', consent_analytics: c.analytics, consent_marketing: c.marketing });
    if (c.analytics || c.marketing) loadGTM();
  }

  // Returns true if the page is reloading.
  function setChoice(c) {
    c = { analytics: !!c.analytics, marketing: SETTINGS.marketing && !!c.marketing };
    var prev = readChoice();
    saveChoice(c);
    clearTrackingCookies(c.analytics, c.marketing);
    applyChoice(c);
    // Once GTM is running it can't be unloaded, so a withdrawal reloads the page cleanly.
    var withdrawn = prev && ((prev.analytics && !c.analytics) || (prev.marketing && !c.marketing));
    if (withdrawn && gtmLoaded) { location.reload(); return true; }
    return false;
  }

  var stored = readChoice();
  if (stored) applyChoice(stored);
  // Marketing switched off since an earlier "accept": remove ad cookies already set.
  if (stored && !SETTINGS.marketing) clearTrackingCookies(stored.analytics, false);
  if (SETTINGS.gtmMode === 'advanced') loadGTM();   // after the default (and any stored update)

  window.INSPIREConsent = { get: readChoice, set: setChoice };

  /* ---------- banner ---------- */

  // Colours left empty in the settings come from the theme.
  // Background: <body>, then <html>, then white. Text: the colour of <body>.
  function isSolid(colour) {
    if (!colour || colour === 'transparent') return false;
    var m = colour.match(/rgba?\(([^)]+)\)/);
    if (!m) return true;
    var parts = m[1].split(/[\s,\/]+/).filter(Boolean);
    return parts.length < 4 || parseFloat(parts[3]) > 0;
  }
  function useThemeBackground() {
    var colour = '#ffffff';
    var candidates = [document.body, document.documentElement];
    for (var i = 0; i < candidates.length; i++) {
      var bg = window.getComputedStyle(candidates[i]).backgroundColor;
      if (isSolid(bg)) { colour = bg; break; }
    }
    document.documentElement.style.setProperty('--icb-bg', colour);
  }
  function useThemeText() {
    var colour = window.getComputedStyle(document.body).color;
    document.documentElement.style.setProperty('--icb-fg', isSolid(colour) ? colour : '#111111');
  }

  function initBanner() {
    if (C.themeBg) useThemeBackground();
    if (C.themeFg) useThemeText();

    var root = document.getElementById('icb-root');
    var reopen = document.getElementById('icb-reopen');
    if (!root || !reopen) return;

    // Banner first in the DOM so keyboard and screen reader users reach it first.
    document.body.insertBefore(root, document.body.firstChild);

    var banner = root.querySelector('#icb');
    var prefs = root.querySelector('#icb-prefs');
    var title = root.querySelector('#icb-title');
    var boxA = root.querySelector('#icb-analytics');
    var boxM = root.querySelector('#icb-marketing');
    var btn = function (name) { return root.querySelector('[data-icb="' + name + '"]'); };
    var returnFocus = null;
    var modal = !!C.modal;

    function setPrefsOpen(open) {
      prefs.hidden = !open;
      btn('save').hidden = !open;
      btn('manage').hidden = open;
      btn('manage').setAttribute('aria-expanded', String(open));
    }

    function show(withPrefs) {
      var current = readChoice();
      boxA.checked = !!(current && current.analytics);
      if (boxM) boxM.checked = !!(current && current.marketing);
      setPrefsOpen(!!withPrefs);
      root.hidden = false;
      reopen.hidden = true;
      if (modal) {
        document.documentElement.classList.add('icb-locked');
        if (!withPrefs) title.focus();
      }
    }

    function hide() {
      root.hidden = true;
      reopen.hidden = !C.showReopen;
      document.documentElement.classList.remove('icb-locked');
    }

    function choose(c) {
      if (setChoice(c)) return;
      hide();
      if (returnFocus && document.contains(returnFocus) && returnFocus.offsetParent !== null) returnFocus.focus();
      returnFocus = null;
    }

    function openSettings(trigger) {
      returnFocus = trigger;
      show(true);
      title.focus();
    }

    // Centred box: keep Tab inside the dialog until a choice is made.
    if (modal) {
      banner.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab') return;
        var items = Array.prototype.filter.call(
          banner.querySelectorAll('a[href], button, input:not([disabled])'),
          function (el) { return !el.hidden && el.offsetParent !== null; }
        );
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (e.shiftKey && (document.activeElement === first || document.activeElement === title)) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      });
    }

    btn('accept').addEventListener('click', function () { choose({ analytics: true, marketing: true }); });
    btn('reject').addEventListener('click', function () { choose({ analytics: false, marketing: false }); });
    btn('save').addEventListener('click', function () { choose({ analytics: boxA.checked, marketing: !!(boxM && boxM.checked) }); });
    btn('manage').addEventListener('click', function () { setPrefsOpen(true); boxA.focus(); });
    reopen.addEventListener('click', function () { openSettings(reopen); });
    document.addEventListener('click', function (e) {
      var t = e.target.closest && e.target.closest('[data-cc-open]');
      if (t) { e.preventDefault(); openSettings(t); }
    });

    if (readChoice() && !C.preview) hide();
    else show(false);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initBanner);
  else initBanner();
})();
