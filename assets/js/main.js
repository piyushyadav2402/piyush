// ===== nav =====
const navToggle = document.getElementById('navToggle');
const navLinks = document.getElementById('navLinks');
navToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
navLinks.addEventListener('click', e => { if (e.target.tagName === 'A') navLinks.classList.remove('open'); });

// ===== hero rack lights =====
const rackLights = document.getElementById('rackLights');
(() => {
  const frag = document.createDocumentFragment();
  for (let i = 0; i < 24 * 16; i++) {
    const d = document.createElement('div');
    const r = Math.random();
    d.className = 'rl' + (r > 0.93 ? ' white' : r > 0.72 ? ' bright' : '');
    d.style.animationDelay = (Math.random() * 3).toFixed(2) + 's';
    d.style.animationDuration = (2 + Math.random() * 3).toFixed(2) + 's';
    frag.appendChild(d);
  }
  rackLights.appendChild(frag);
})();

// ===== typed role =====
(() => {
  const roles = (window.PORTFOLIO && window.PORTFOLIO.profile.roles) ||
    ['System Administrator', 'Cloud Architect'];
  const el = document.getElementById('typedRole');
  let ri = 0, ci = 0, deleting = false;
  const tick = () => {
    const word = roles[ri];
    el.textContent = word.slice(0, ci);
    let delay = deleting ? 38 : 85;
    if (!deleting && ci === word.length) { deleting = true; delay = 1600; }
    else if (deleting && ci === 0) { deleting = false; ri = (ri + 1) % roles.length; delay = 350; }
    else ci += deleting ? -1 : 1;
    setTimeout(tick, delay);
  };
  tick();
})();

// ===== count-up stats =====
(() => {
  const nums = document.querySelectorAll('.stat-num');
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      io.unobserve(en.target);
      const target = parseFloat(en.target.dataset.count);
      const isFloat = !Number.isInteger(target);
      const t0 = performance.now();
      const step = now => {
        const p = Math.min((now - t0) / 1400, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        en.target.textContent = isFloat ? (target * eased).toFixed(1) : Math.round(target * eased);
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
  }, { threshold: 0.6 });
  nums.forEach(n => io.observe(n));
})();

// ===== reveal on scroll + skill bars =====
(() => {
  const cards = document.querySelectorAll('.card, .tl-item');
  cards.forEach(c => c.classList.add('reveal'));
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      en.target.classList.add('vis');
      en.target.querySelectorAll('.skill-bar').forEach(sb => {
        sb.querySelector('.fill').style.width = sb.dataset.level + '%';
      });
      io.unobserve(en.target);
    });
  }, { threshold: 0.15 });
  cards.forEach(c => io.observe(c));
})();

// ===== active nav link =====
(() => {
  const sections = document.querySelectorAll('section[id], header[id]');
  const links = document.querySelectorAll('.nav-links a');
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      links.forEach(l => l.classList.toggle('active', l.getAttribute('href') === '#' + en.target.id));
    });
  }, { rootMargin: '-40% 0px -55% 0px' });
  sections.forEach(s => io.observe(s));
})();
