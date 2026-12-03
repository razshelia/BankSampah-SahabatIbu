// Hover menu samping.
(function () {
  const side = document.getElementById('side'),
      burger = document.querySelector('.burger'),
      scrim = document.getElementById('scrim');
  if (!side || !burger || !window.matchMedia('(hover:hover) and (pointer:fine)').matches) return;
  let t;
  function open() {
    clearTimeout(t);
    if (!side.classList.contains('open')) side.classList.add('open');
  }
  function close() {
    clearTimeout(t);
    t = setTimeout(function () {
      side.classList.remove('open');
      if (scrim) scrim.classList.remove('on');
    }, 280);
  }
  burger.addEventListener('mouseenter', open);
  burger.addEventListener('mouseleave', close);
  side.addEventListener('mouseenter', function () { clearTimeout(t); });
  side.addEventListener('mouseleave', close);
  burger.addEventListener('click', function () { clearTimeout(t); });
})();
