'use strict';
// Meldet den Aufruf an zaehler.php auf demselben Webspace. Ohne Cookies und nichts wird im Browser gespeichert.
// Wer im Browser eingestellt hat, dass er nicht verfolgt werden will, wird nicht gezählt.
if (!navigator.globalPrivacyControl && navigator.doNotTrack !== '1') {
  let von = '';
  try {
    von = new URL(document.referrer).hostname;
  } catch {
    // direkt aufgerufen
  }
  fetch('zaehler.php', {
    method: 'POST',
    body: new URLSearchParams({ von: von === location.hostname ? '' : von }),
    credentials: 'omit',
    keepalive: true,
  }).catch(() => {});
}
