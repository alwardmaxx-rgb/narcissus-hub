/* Narcissus Sana'a — site interactions */
(function () {
  var WA = '967778880838';
  var d = document, root = d.documentElement;
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* intro loader (home only, once per session) */
  var intro = d.querySelector('.intro');
  if (intro) {
    var seen = false;
    try { seen = sessionStorage.getItem('nsIntro') === '1'; sessionStorage.setItem('nsIntro', '1'); } catch (e) {}
    if (seen || reduce) { intro.remove(); }
    else {
      intro.querySelectorAll('path').forEach(function (p) {
        try { p.style.setProperty('--len', Math.ceil(p.getTotalLength())); } catch (e) {}
      });
      var close = function () { intro.classList.add('done'); setTimeout(function () { intro.remove(); }, 900); };
      setTimeout(close, 2300);
      intro.addEventListener('click', close);
    }
  }

  /* header */
  var hdr = d.querySelector('.hdr');
  var onScroll = function () { if (hdr && !hdr.classList.contains('light')) hdr.classList.toggle('solid', scrollY > 40); };
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  var burger = d.querySelector('.burger');
  if (burger) burger.addEventListener('click', function () {
    var open = root.classList.toggle('menu-open');
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  d.querySelectorAll('.nav a').forEach(function (a) { a.addEventListener('click', function () { root.classList.remove('menu-open'); }); });

  /* reveal on scroll */
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: .12, rootMargin: '0px 0px -40px 0px' });
    d.querySelectorAll('.rv').forEach(function (el) { io.observe(el); });
  } else d.querySelectorAll('.rv').forEach(function (el) { el.classList.add('in'); });

  /* hero parallax */
  var heroBg = d.querySelector('.hero .hero-bg');
  if (heroBg && !reduce) addEventListener('scroll', function () {
    var y = scrollY; if (y < innerHeight) heroBg.style.translate = '0 ' + (y * .25) + 'px';
  }, { passive: true });

  /* 3D tilt cards */
  if (!reduce && matchMedia('(hover:hover)').matches) d.querySelectorAll('.card').forEach(function (c) {
    c.insertAdjacentHTML('beforeend', '<span class="glare"></span>');
    c.addEventListener('pointermove', function (e) {
      var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      c.style.transform = 'rotateY(' + ((x - .5) * 10) + 'deg) rotateX(' + ((.5 - y) * 10) + 'deg) translateZ(0)';
      c.style.setProperty('--gx', x * 100 + '%'); c.style.setProperty('--gy', y * 100 + '%');
    });
    c.addEventListener('pointerleave', function () { c.style.transform = ''; });
  });

  /* 3D ring gallery */
  d.querySelectorAll('.ring-stage').forEach(function (stage) {
    var ring = stage.querySelector('.ring'), items = ring.querySelectorAll('figure'), n = items.length;
    var w = ring.offsetWidth, radius = Math.round((w / 2) / Math.tan(Math.PI / n)) + 40;
    items.forEach(function (f, i) { f.style.transform = 'rotateY(' + (i * 360 / n) + 'deg) translateZ(' + radius + 'px)'; });
    var rot = 0, vel = reduce ? 0 : -.12, drag = false, lx = 0, moved = 0;
    function frame() {
      if (!drag) { rot += vel; vel += (-.12 - vel) * .02; }
      ring.style.transform = 'translateZ(' + (-radius) + 'px) rotateX(-6deg) rotateY(' + rot + 'deg)';
      requestAnimationFrame(frame);
    }
    stage.addEventListener('pointerdown', function (e) { drag = true; lx = e.clientX; moved = 0; stage.setPointerCapture(e.pointerId); });
    stage.addEventListener('pointermove', function (e) { if (!drag) return; var dx = e.clientX - lx; lx = e.clientX; moved += Math.abs(dx); rot += dx * .35; vel = dx * .35; });
    stage.addEventListener('pointerup', function (e) {
      drag = false;
      if (moved < 6) { var el = d.elementFromPoint(e.clientX, e.clientY); var fig = el && el.closest && el.closest('figure'); if (fig) openLB(fig.querySelector('img').dataset.full || fig.querySelector('img').src, fig.querySelector('figcaption') ? fig.querySelector('figcaption').textContent : ''); }
    });
    stage.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') vel = -4; if (e.key === 'ArrowRight') vel = 4; });
    frame();
  });

  /* lightbox */
  var lb = d.createElement('div'); lb.className = 'lb'; lb.innerHTML = '<button aria-label="إغلاق">×</button><img alt=""><p></p>';
  d.body.appendChild(lb);
  function openLB(src, cap) { lb.querySelector('img').src = src; lb.querySelector('img').alt = cap || ''; lb.querySelector('p').textContent = cap || ''; lb.classList.add('open'); }
  lb.addEventListener('click', function (e) { if (e.target !== lb.querySelector('img')) lb.classList.remove('open'); });
  addEventListener('keydown', function (e) { if (e.key === 'Escape') lb.classList.remove('open'); });
  d.querySelectorAll('[data-lb]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); openLB(a.getAttribute('href'), a.dataset.lb); });
  });

  /* dates: default today / tomorrow */
  function iso(dt) { return dt.getFullYear() + '-' + ('0' + (dt.getMonth() + 1)).slice(-2) + '-' + ('0' + dt.getDate()).slice(-2); }
  var today = new Date(), tom = new Date(Date.now() + 864e5);
  d.querySelectorAll('input[name=checkin]').forEach(function (i) { i.min = iso(today); if (!i.value) i.value = iso(today); });
  d.querySelectorAll('input[name=checkout]').forEach(function (i) { i.min = iso(tom); if (!i.value) i.value = iso(tom); });

  /* prefill type from ?type= */
  try {
    var qt = new URLSearchParams(location.search).get('type');
    if (qt) d.querySelectorAll('select[name=type]').forEach(function (s) {
      Array.prototype.forEach.call(s.options, function (o) { if (qt.indexOf(o.text) > -1 || o.text.indexOf(qt.replace(/^ال/, '')) > -1) s.value = o.text; });
    });
  } catch (e) {}

  /* booking → WhatsApp (payment on arrival) */
  function fmt(v) { if (!v) return '-'; var p = v.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }
  d.querySelectorAll('form[data-wa]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var g = function (n) { var el = f.elements[n]; return el ? (el.value || '').trim() : ''; };
      var lines = ['مرحبًا فندق ومنتجع نارسس صنعاء،', 'أرغب في حجز:', ''];
      if (g('name')) lines.push('الاسم: ' + g('name'));
      if (g('phone')) lines.push('الجوال: ' + g('phone'));
      lines.push('نوع الإقامة: ' + (g('type') || '-'));
      lines.push('الوصول: ' + fmt(g('checkin')));
      lines.push('المغادرة: ' + fmt(g('checkout')));
      lines.push('عدد الضيوف: ' + (g('guests') || '-'));
      if (g('notes')) lines.push('ملاحظات: ' + g('notes'));
      lines.push('', 'الدفع عند الوصول.');
      window.open('https://wa.me/' + WA + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
      if (typeof gtag === 'function') gtag('event', 'booking_whatsapp', { type: g('type') });
    });
  });

  /* year */
  d.querySelectorAll('[data-year]').forEach(function (el) { el.textContent = new Date().getFullYear(); });
})();

/* Announcement bar, managed from /admin/website */
(function () {
  if (!window.fetch) return;
  fetch('/api/site', { headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (s) {
    if (!s || !s.announcement) return;
    var bar = document.createElement(s.announcement.link ? 'a' : 'div');
    bar.className = 'ann';
    bar.textContent = s.announcement.text;
    if (s.announcement.link) bar.href = s.announcement.link;
    bar.style.cssText = 'display:block;position:relative;z-index:60;background:#b8924f;color:#fff;text-align:center;padding:9px 14px;font-weight:700;font-size:15px;text-decoration:none';
    document.body.insertBefore(bar, document.body.firstChild);
    var hdr = document.querySelector('.hdr');
    if (hdr && getComputedStyle(hdr).position === 'fixed') {
      var h = bar.offsetHeight; hdr.style.top = h + 'px';
      addEventListener('scroll', function () { hdr.style.top = Math.max(0, h - scrollY) + 'px'; }, { passive: true });
    }
  }).catch(function () {});
})();

/* What each room, suite or chalet has, offers and asks of guests: written in /admin/facilities */
(function () {
  var d = document, slots = d.querySelectorAll('[data-facilities]');
  if (!slots.length || !window.fetch) return;
  var titles = { components: 'المكونات', services: 'الخدمات', instructions: 'التعليمات' };
  function el(tag, cls, text) { var e = d.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  fetch('/api/facilities', { headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (data) {
    if (!data) return;
    slots.forEach(function (slot) {
      var kinds = slot.getAttribute('data-facilities').split(','), cards = el('div', 'fcards');
      data.facilities.forEach(function (f) {
        var info = el('div', 'finfo');
        Object.keys(titles).forEach(function (k) {
          if (!f.content || !f.content[k] || !f.content[k].length) return;
          var box = el('div', k), ul = el('ul');
          f.content[k].forEach(function (t) { ul.appendChild(el('li', '', t)); });
          box.appendChild(el('b', '', titles[k])); box.appendChild(ul); info.appendChild(box);
        });
        if (kinds.indexOf(f.kind) < 0 || !info.children.length) return;
        var card = el('article', 'fcard'), top = el('div', 'fcard-top'), a = el('a', 'btn btn-gold', 'احجز الآن');
        a.href = '/booking?facility=' + f.id;
        top.appendChild(el('h3', '', f.name)); top.appendChild(a); card.appendChild(top);
        if (f.description) card.appendChild(el('p', 'note', f.description)).style.margin = '-6px 0 16px';
        card.appendChild(info); cards.appendChild(card);
      });
      if (!cards.children.length) return;
      var sec = el('section', 'sec'), wrap = el('div', 'wrap'), head = el('div', 'sec-head center');
      head.appendChild(el('div', 'kicker', 'قبل أن تحجز'));
      head.appendChild(el('h2', 'display', 'المكونات والخدمات والتعليمات'));
      wrap.appendChild(head); wrap.appendChild(cards); sec.appendChild(wrap); slot.appendChild(sec);
    });
  }).catch(function () {});
})();
