'use strict';
const ruhig = matchMedia('(prefers-reduced-motion: reduce)');

// Termin-Karussell: Pfeile, sonst normales Wischen
for (const bereich of document.querySelectorAll('.termine')) {
  const reihe = bereich.querySelector('.karussell');
  for (const pfeil of bereich.querySelectorAll('[data-richtung]')) {
    pfeil.addEventListener('click', () => reihe.scrollBy({
      left: Number(pfeil.dataset.richtung) * reihe.clientWidth * 0.8,
      behavior: ruhig.matches ? 'auto' : 'smooth',
    }));
  }
}

// Neues vom Verein: nach Netzwerk filtern
for (const bereich of document.querySelectorAll('.neues')) {
  const wand = bereich.querySelector('.wand');
  const beitraege = [...wand.querySelectorAll('.beitrag')];
  const knoepfe = [...bereich.querySelectorAll('.filter button')];
  const mehr = bereich.querySelector('.neues__mehr');
  const schritt = beitraege.filter((b) => b.hasAttribute('data-start')).length;
  let anzahl = schritt;

  const zeige = (filter, animiert) => {
    anzahl = schritt;
    wand.dataset.filter = filter;
    knoepfe.forEach((k) => k.setAttribute('aria-pressed', String(k.dataset.filter === filter)));
    let nr = 0;
    for (const b of beitraege) {
      const netze = b.dataset.netze.split(' ');
      b.classList.remove('beitrag--neu');
      // "Alle" zeigt erst acht und mit "Weiterlesen" jeweils acht mehr, ein Netzwerkfilter zeigt alles aus diesem Netzwerk
      b.hidden = filter === 'alle' ? !b.hasAttribute('data-start') : !netze.includes(filter);
      if (!b.hidden) b.style.setProperty('--nr', nr++);
    }
    if (mehr) mehr.hidden = filter !== 'alle';
    wand.classList.remove('wechsel');
    if (animiert) { void wand.offsetWidth; wand.classList.add('wechsel'); }
  };
  knoepfe.forEach((k) => k.addEventListener('click', () => zeige(k.dataset.filter, true)));
  mehr?.addEventListener('click', () => {
    const neue = beitraege.slice(anzahl, anzahl + schritt);
    neue.forEach((b, nr) => {
      b.hidden = false;
      b.style.setProperty('--nr', nr);
      b.classList.add('beitrag--neu');
    });
    anzahl += schritt;
    mehr.hidden = anzahl >= beitraege.length;
    neue[0].focus({ preventScroll: true });
  });
  zeige('alle', false);

  // Videos: Verbindung zu YouTube erst nach dem Klick
  wand.addEventListener('click', (e) => {
    const video = e.target.closest('button[data-video]');
    if (!video || !/^[\w-]{11}$/.test(video.dataset.video)) return;
    const rahmen = document.createElement('iframe');
    rahmen.src = `https://www.youtube-nocookie.com/embed/${video.dataset.video}?autoplay=1`;
    rahmen.title = video.querySelector('.beitrag__titel').textContent;
    rahmen.allow = 'autoplay; encrypted-media; fullscreen';
    const huelle = document.createElement('div');
    huelle.className = 'beitrag beitrag--video';
    video.querySelector('.beitrag__bild').replaceChildren(rahmen);
    huelle.append(...video.children);
    video.replaceWith(huelle);
    rahmen.focus();
  });
}
