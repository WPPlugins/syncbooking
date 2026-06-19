/* theme01 chrome: apertura/chiusura menu mobile (burger -> drawer) */
document.addEventListener('DOMContentLoaded', function () {
  var burger = document.getElementById('burger');
  var drawer = document.getElementById('drawer');
  if (!burger || !drawer) return;

  function open()  { drawer.classList.add('sbtw-open');  document.documentElement.classList.add('sbtw-menu-open');  document.body.classList.add('sbtw-menu-open'); }
  function close() { drawer.classList.remove('sbtw-open'); document.documentElement.classList.remove('sbtw-menu-open'); document.body.classList.remove('sbtw-menu-open'); }

  burger.addEventListener('click', open);
  var c = document.getElementById('closeDrawer');
  if (c) c.addEventListener('click', close);
  drawer.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', close); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
});
