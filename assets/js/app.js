document.querySelectorAll('[data-hitung]').forEach(function (f) {
  var h = +f.dataset.harga, m = f.querySelector('[name=malam]'), i = f.querySelector('[name=in]');
  var t = f.querySelector('.total'), o = f.querySelector('.out');
  function u() {
    var n = Math.min(30, Math.max(1, parseInt(m.value) || 1));
    var rt = f.dataset.rates ? JSON.parse(f.dataset.rates) : {}, tot = 0;
    if (i.value) { var dd = new Date(i.value); for (var j = 0; j < n; j++) { tot += rt[dd.toISOString().slice(0, 10)] || h; dd.setUTCDate(dd.getUTCDate() + 1); } } else tot = h * n;
    t.textContent = 'Rp ' + tot.toLocaleString('id-ID');
    if (i.value) { var d = new Date(i.value); d.setDate(d.getDate() + n); o.textContent = d.toISOString().slice(0, 10); }
  }
  f.addEventListener('input', u); u();
});
var qr = document.getElementById('qr');
if (qr && window.QRCode) new QRCode(qr, { text: qr.dataset.text, width: 180, height: 180 });
var cd = document.getElementById('cd');
if (cd) {
  var sisa = +cd.dataset.sisa;
  (function tick() {
    if (sisa <= 0) { location.reload(); return; }
    cd.textContent = Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2, '0');
    sisa--; setTimeout(tick, 1000);
  })();
}
document.querySelectorAll('.toast').forEach(function (t) { if (window.bootstrap) new bootstrap.Toast(t, { delay: 5000 }).show(); });
document.querySelectorAll('table.dt').forEach(function (t) {
  var wrap = t.closest('.table-responsive') || t.parentNode, inp = document.createElement('input');
  inp.className = 'form-control form-control-sm dt-search'; inp.type = 'search'; inp.placeholder = 'Cari di tabel...';
  wrap.parentNode.insertBefore(inp, wrap);
  var rows = function () { return Array.prototype.slice.call(t.querySelectorAll('tr')).slice(1); };
  inp.addEventListener('input', function () { var q = inp.value.toLowerCase(); rows().forEach(function (r) { r.style.display = r.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none'; }); });
  t.querySelectorAll('tr:first-child th').forEach(function (th, i) {
    th.style.cursor = 'pointer';
    th.addEventListener('click', function () {
      var asc = th.dataset.asc !== '1'; th.dataset.asc = asc ? '1' : '0';
      var rs = rows(), tb = rs.length ? rs[0].parentNode : null; if (!tb) return;
      rs.sort(function (a, b) {
        var x = a.children[i].textContent.trim(), y = b.children[i].textContent.trim();
        var nx = parseFloat(x.replace(/[^0-9-]/g, '')), ny = parseFloat(y.replace(/[^0-9-]/g, ''));
        var c = (/\d/.test(x) && /\d/.test(y) && !isNaN(nx) && !isNaN(ny) && /^[\sRp0-9.,-]+$/.test(x + y)) ? nx - ny : x.localeCompare(y);
        return asc ? c : -c;
      });
      rs.forEach(function (r) { tb.appendChild(r); });
    });
  });
});
// ===== mode terang/gelap =====
document.querySelectorAll('.tema-btn').forEach(function (b) {
  b.addEventListener('click', function () {
    var n = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-bs-theme', n);
    try { localStorage.setItem('tema', n); } catch (e) {}
    window.dispatchEvent(new Event('themechange'));
  });
});
// ===== lightbox & galeri kamar =====
function bukaLB(list, idx) {
  var el = document.getElementById('lb');
  if (!el) {
    el = document.createElement('div'); el.className = 'modal fade'; el.id = 'lb'; el.tabIndex = -1;
    el.innerHTML = '<div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content"><div class="modal-body p-2 p-md-3 text-center position-relative">' +
      '<button type="button" class="btn-close lb-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Tutup"></button>' +
      '<img class="img-fluid" alt=""><div class="mt-2 small lb-cap opacity-75"></div>' +
      '<button type="button" class="btn lb-nav position-absolute top-50 start-0 ms-2 lb-prev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>' +
      '<button type="button" class="btn lb-nav position-absolute top-50 end-0 me-2 lb-next" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button></div></div></div>';
    document.body.appendChild(el);
  }
  var i = idx, img = el.querySelector('img'), cap = el.querySelector('.lb-cap');
  function t() { img.src = list[i].src; cap.textContent = list[i].cap || ''; }
  function prev() { i = (i - 1 + list.length) % list.length; t(); }
  function next() { i = (i + 1) % list.length; t(); }
  el.querySelector('.lb-prev').onclick = prev;
  el.querySelector('.lb-next').onclick = next;
  // keyboard dipasang di dokumen selama lightbox terbuka, jadi tetap jalan walau fokus belum pindah ke modal
  var modal = window.bootstrap ? bootstrap.Modal.getOrCreateInstance(el) : null;
  function onKey(e) {
    if (e.key === 'ArrowLeft') prev(); else if (e.key === 'ArrowRight') next();
    else if (e.key === 'Escape' && modal) modal.hide();
  }
  document.addEventListener('keydown', onKey);
  el.addEventListener('hidden.bs.modal', function () { document.removeEventListener('keydown', onKey); }, { once: true });
  t(); if (modal) modal.show();
}
var tiles = [].slice.call(document.querySelectorAll('[data-lightbox]'));
tiles.forEach(function (el, i) {
  el.addEventListener('click', function () { bukaLB(tiles.map(function (x) { return { src: x.dataset.src, cap: x.dataset.cap }; }), i); });
});
var gm = document.getElementById('gmain');
if (gm) {
  var th = [].slice.call(document.querySelectorAll('.gthumb')), cur = 0, gc = document.getElementById('gcap');
  var show = function (i, scroll) {
    cur = i; gm.src = th[i].dataset.full; gm.alt = th[i].dataset.cap || ''; if (gc) gc.textContent = th[i].dataset.cap || '';
    th.forEach(function (x, j) { x.classList.toggle('active', j === i); });
    if (scroll) th[i].scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
  };
  th.forEach(function (x, i) { x.addEventListener('click', function () { show(i, true); }); });
  gm.addEventListener('click', function () { bukaLB(th.map(function (x) { return { src: x.dataset.full, cap: x.dataset.cap }; }), cur); });
  if (th.length) show(0, false);
}

// ===== tabel responsif: di layar kecil tiap baris tampil sebagai kartu (label diambil dari header) =====
document.querySelectorAll('.table-responsive > table.table').forEach(function (t) {
  if (t.closest('.rack') || t.classList.contains('cal') || t.classList.contains('no-stack') || t.querySelector('input[type=checkbox]')) return;
  var rows = [].slice.call(t.querySelectorAll('tr')), head = rows[0];
  if (!head || head.querySelector('td') || !head.querySelector('th')) return;
  var labels = [].map.call(head.children, function (c) { return c.textContent.trim(); });
  t.classList.add('rt');
  rows.slice(1).forEach(function (r) {
    if ([].some.call(r.children, function (c) { return c.colSpan > 1; })) return;
    [].forEach.call(r.children, function (c, i) { if (labels[i] !== undefined) c.setAttribute('data-label', labels[i]); });
  });
});

// ===== tombol lihat/sembunyikan password =====
document.querySelectorAll('.pw-toggle').forEach(function (b) {
  b.addEventListener('click', function () {
    var inp = b.parentNode.querySelector('input'), show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    b.querySelector('i').className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye');
  });
});
