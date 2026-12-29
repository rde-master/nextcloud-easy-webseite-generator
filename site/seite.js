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
  const namen = { instagram: 'Instagram', facebook: 'Facebook', youtube: 'YouTube' };

  const zeige = (filter, animiert) => {
    wand.dataset.filter = filter;
    knoepfe.forEach((k) => k.setAttribute('aria-pressed', String(k.dataset.filter === filter)));
    let nr = 0;
    for (const b of beitraege) {
      const netze = b.dataset.netze.split(' ');
      // "Alle" zeigt nur die ersten acht, ein Netzwerkfilter zeigt alles aus diesem Netzwerk
      b.hidden = filter === 'alle' ? !b.hasAttribute('data-start') : !netze.includes(filter);
      if (!b.hidden) b.style.setProperty('--nr', nr++);
      b.querySelector('.beitrag__netz').textContent = namen[filter === 'alle' ? netze[0] : filter];
    }
    wand.classList.remove('wechsel');
    if (animiert) { void wand.offsetWidth; wand.classList.add('wechsel'); }
  };
  knoepfe.forEach((k) => k.addEventListener('click', () => zeige(k.dataset.filter, true)));
  zeige('alle', false);

  // Videos: Verbindung zu YouTube erst nach dem Klick
  wand.addEventListener('click', (e) => {
    const video = e.target.closest('button[data-video]');
    if (!video || !/^[\w-]{11}$/.test(video.dataset.video)) return;
    const rahmen = document.createElement('iframe');
    rahmen.src = `https://www.youtube-nocookie.com/embed/${video.dataset.video}?autoplay=1`;
    rahmen.title = video.getAttribute('aria-label');
    rahmen.allow = 'autoplay; encrypted-media; fullscreen';
    const huelle = document.createElement('div');
    huelle.className = 'beitrag beitrag--video';
    huelle.append(rahmen);
    video.replaceWith(huelle);
    rahmen.focus();
  });
}
