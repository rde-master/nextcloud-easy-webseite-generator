
/* Ergänzungen zum freigegebenen Skript in seite.js, das unverändert bleibt. */

// Große Veranstaltungen als Karussell: Pfeile, sonst normales Wischen
for (const bereich of document.querySelectorAll('.veranstaltungen')) {
  const reihe = bereich.querySelector('.veranstaltungen__reihe');
  const stand = bereich.querySelector('.veranstaltungen__stand');
  const anzahl = reihe.children.length;
  const breite = () => reihe.children[1].offsetLeft - reihe.children[0].offsetLeft;
  const stelle = () => Math.min(anzahl - 1, Math.round(reihe.scrollLeft / breite()));
  reihe.addEventListener('scroll', () => {
    const text = `${stelle() + 1} von ${anzahl}`;
    if (stand.textContent !== text) stand.textContent = text;
  }, { passive: true });
  for (const pfeil of bereich.querySelectorAll('[data-schritt]')) {
    pfeil.addEventListener('click', () => reihe.scrollTo({
      left: ((stelle() + Number(pfeil.dataset.schritt) + anzahl) % anzahl) * breite(),
      behavior: ruhig.matches ? 'auto' : 'smooth',
    }));
  }
}

// Galerien: Ein Klick zeigt das Foto groß, dort geht es mit Pfeilen, Tasten oder Wischen weiter
const galerien = [...document.querySelectorAll('.galerie, .fotos')];
if (galerien.length) {
  const element = (name, klasse, eigenschaften = {}) => Object.assign(document.createElement(name), { className: klasse, ...eigenschaften });
  const knopf = (klasse, name, pfad) => {
    const k = element('button', `pfeil ${klasse}`, { type: 'button' });
    k.setAttribute('aria-label', name);
    k.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${pfad}"/></svg>`;
    return k;
  };
  const fenster = element('dialog', 'lichtbild');
  fenster.setAttribute('aria-label', 'Foto in groß');
  const bild = element('img', 'lichtbild__bild');
  const text = element('p', 'lichtbild__text');
  const stand = element('p', 'lichtbild__stand');
  text.setAttribute('aria-live', 'polite');
  stand.setAttribute('aria-live', 'polite');
  const zurueck = knopf('lichtbild__zurueck', 'Vorheriges Foto', 'M15 5l-7 7 7 7');
  const weiter = knopf('lichtbild__weiter', 'Nächstes Foto', 'M9 5l7 7-7 7');
  const zu = knopf('lichtbild__zu', 'Schließen', 'M6 6l12 12M18 6L6 18');
  fenster.append(text, stand, zurueck, weiter, zu);
  document.body.append(fenster);

  let fotos = [];
  let nr = 0;
  const zeige = (neu) => {
    nr = (neu + fotos.length) % fotos.length;
    const foto = fotos[nr];
    bild.sizes = '100vw';
    bild.srcset = foto.srcset;
    bild.src = foto.src;
    bild.alt = foto.alt;
    text.textContent = foto.alt;
    stand.textContent = `${nr + 1} von ${fotos.length}`;
    // Ein Bild ohne Adresse gehört nicht in die Seite, deshalb erst jetzt
    if (!bild.isConnected) fenster.prepend(bild);
  };
  zurueck.addEventListener('click', () => zeige(nr - 1));
  weiter.addEventListener('click', () => zeige(nr + 1));
  zu.addEventListener('click', () => fenster.close());
  fenster.addEventListener('click', (e) => { if (e.target === fenster) fenster.close(); });
  fenster.addEventListener('keydown', (e) => {
    const schritt = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
    if (!schritt) return;
    e.preventDefault();
    zeige(nr + schritt);
  });

  // Wischen mit einem Finger, zwei Finger vergrößern wie gewohnt
  let start = null;
  fenster.addEventListener('touchstart', (e) => { start = e.touches.length === 1 ? e.touches[0] : null; }, { passive: true });
  fenster.addEventListener('touchend', (e) => {
    if (!start) return;
    const x = e.changedTouches[0].clientX - start.clientX;
    const y = e.changedTouches[0].clientY - start.clientY;
    start = null;
    if (Math.abs(x) > 50 && Math.abs(x) > 2 * Math.abs(y)) zeige(nr + (x < 0 ? 1 : -1));
  });

  for (const galerie of galerien) {
    const eigene = [...galerie.querySelectorAll('img')];
    eigene.forEach((foto, stelle) => {
      const huelle = element('button', 'foto', { type: 'button' });
      huelle.setAttribute('aria-haspopup', 'dialog');
      huelle.setAttribute('aria-label', `Foto ${stelle + 1} groß zeigen${foto.alt ? `: ${foto.alt}` : ''}`);
      foto.replaceWith(huelle);
      huelle.append(foto);
      huelle.addEventListener('click', () => {
        fotos = eigene;
        zurueck.hidden = weiter.hidden = stand.hidden = fotos.length < 2;
        zeige(stelle);
        fenster.showModal();
      });
    });
  }
}
