// Office panel (/admin): side menu on phones, and tables that turn into cards on small screens.
(function () {
  var root = document.documentElement, open = document.getElementById('menu-open'), side = document.getElementById('side');
  if (open && side) {
    var toggle = function (on) {
      root.classList.toggle('nav-open', on);
      open.setAttribute('aria-expanded', on);
      (on ? side.querySelector('nav a') : open).focus({preventScroll: true});
    };
    open.addEventListener('click', function () { toggle(true); });
    document.getElementById('scrim').addEventListener('click', function () { toggle(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('nav-open')) toggle(false); });
    // Keep the current section in view in the long menu.
    var nav = side.querySelector('nav'), on = nav.querySelector('a.on');
    if (on && on.offsetTop + on.offsetHeight > nav.offsetTop + nav.clientHeight) nav.scrollTop = on.offsetTop - nav.offsetTop - nav.clientHeight / 2;
  }
  document.querySelectorAll('.table:not(.plain)').forEach(function (box) {
    var heads = Array.from(box.querySelectorAll('th')).map(function (th) { return th.textContent.trim(); });
    if (!heads.length) return;
    box.querySelectorAll('tr').forEach(function (tr) {
      tr.querySelectorAll('td').forEach(function (td, i) {
        td.dataset.label = heads[i] || '';
        if (td.childNodes.length > 1) { var one = document.createElement('div'); one.append.apply(one, Array.from(td.childNodes)); td.append(one); }
      });
    });
    box.classList.add('stack');
  });
})();
