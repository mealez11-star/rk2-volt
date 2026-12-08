'use strict';
const slides = [...document.querySelectorAll('.hero-slide')];
if (slides.length) {
  const dots = [...document.querySelectorAll('[data-slide]')];
  const names = ['VOLT Air One', 'VOLT Sound Mini', 'VOLT Type 75'];
  const prices = ['12 990 ₽', '6 490 ₽', '8 990 ₽'];
  const toggle = document.querySelector('#slide-toggle');
  const visual = document.querySelector('.hero-visual');
  let current = 0, timer = null;
  let paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function show(index) {
    current = index;
    slides.forEach((slide, i) => {
      slide.classList.toggle('active', i === index);
      slide.setAttribute('aria-hidden', String(i !== index));
    });
    dots.forEach((dot, i) => {
      dot.classList.toggle('active', i === index);
      dot.setAttribute('aria-pressed', String(i === index));
    });
    document.querySelector('#slide-label').textContent = names[index];
    document.querySelector('#slide-price').textContent = prices[index];
  }
  function stop() { clearInterval(timer); timer = null; }
  function start() {
    stop();
    if (!paused && !document.hidden && !visual.contains(document.activeElement)) {
      timer = setInterval(() => show((current + 1) % slides.length), 5500);
    }
    toggle.textContent = paused ? 'Продолжить' : 'Пауза';
    toggle.setAttribute('aria-label', paused ? 'Продолжить слайд-шоу' : 'Приостановить слайд-шоу');
  }
  dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); start(); }));
  toggle.addEventListener('click', () => { paused = !paused; start(); });
  visual.addEventListener('focusin', stop);
  visual.addEventListener('focusout', () => setTimeout(start, 0));
  document.addEventListener('visibilitychange', start);
  show(0); start();
}
const viewButtons = [...document.querySelectorAll('[data-view]')];
viewButtons.forEach(button => button.addEventListener('click', () => {
  const cards = button.dataset.view === 'cards';
  const table = document.querySelector('#table-view');
  const grid = document.querySelector('#cards-view');
  if (!table || !grid) return;
  table.hidden = cards; grid.hidden = !cards;
  viewButtons.forEach(item => {
    const active = item === button;
    item.classList.toggle('active', active);
    item.setAttribute('aria-pressed', String(active));
  });
}));
document.addEventListener('click', event => {
  document.querySelectorAll('.account[open]').forEach(panel => {
    if (!panel.contains(event.target)) panel.open = false;
  });
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') document.querySelectorAll('.account[open]').forEach(panel => { panel.open = false; panel.querySelector('summary').focus(); });
});
