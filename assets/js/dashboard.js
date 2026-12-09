(function () {
  var D = window.D || { bulan: [], status: [], tipe: [] };
  var BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  var charts = [];

  Chart.defaults.maintainAspectRatio = false;
  Chart.defaults.font.family = '"Plus Jakarta Sans", system-ui, sans-serif';
  Chart.defaults.font.size = 12;

  // palet mengikuti tema (hijau hutan + emas, sama dengan style.css)
  function pal() {
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    return dark
      ? { bar: '#3f9b76', line: '#d6ae70', gold: '#d6ae70', text: '#8fa296', grid: 'rgba(255,255,255,.07)', edge: '#111e17', tip: '#0a140f',
          st: { dipesan: '#d6ae70', checkin: '#5bc08f', checkout: '#2f7a5a', batal: '#e0766c' } }
      : { bar: '#2f7a5a', line: '#b88a4b', gold: '#b88a4b', text: '#66736a', grid: 'rgba(20,35,26,.07)', edge: '#ffffff', tip: '#14231a',
          st: { dipesan: '#d6ae70', checkin: '#2f8f69', checkout: '#164a37', batal: '#b9544a' } };
  }
  function rpPendek(v) { return v >= 1e9 ? +(v / 1e9).toFixed(1) + ' M' : v >= 1e6 ? +(v / 1e6).toFixed(0) + ' jt' : v; }
  function rp(v) { return 'Rp ' + Math.round(v).toLocaleString('id-ID'); }
  function bulan(ym) { var p = String(ym).split('-'); return (BLN[(+p[1]) - 1] || p[1]) + ' ' + String(p[0]).slice(2); }
  function cap(s) { s = String(s); return s.charAt(0).toUpperCase() + s.slice(1); }

  function base(c) {
    return {
      plugins: {
        legend: { labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 9, boxHeight: 9, padding: 16, color: c.text } },
        tooltip: { backgroundColor: c.tip, titleColor: '#fff', bodyColor: '#e8e4d8', padding: 11, cornerRadius: 10, boxPadding: 5, displayColors: true }
      }
    };
  }
  function axis(c, extra) {
    var a = { grid: { color: c.grid, drawTicks: false }, border: { display: false }, ticks: { color: c.text, padding: 8 } };
    for (var k in extra) a[k] = extra[k];
    return a;
  }

  function build() {
    var c = pal();
    charts.forEach(function (x) { x.destroy(); }); charts = [];
    function make(id, cfg) { var el = document.getElementById(id); if (el) charts.push(new Chart(el, cfg)); }

    var o1 = base(c);
    o1.interaction = { mode: 'index', intersect: false };
    o1.plugins.tooltip.callbacks = { label: function (i) { return ' ' + i.dataset.label.replace(' (Rp)', '') + ': ' + (i.datasetIndex === 1 ? rp(i.parsed.y) : i.parsed.y); } };
    o1.scales = {
      x: axis(c, { grid: { display: false } }),
      y: axis(c, { beginAtZero: true, title: { display: true, text: 'Reservasi', color: c.text } }),
      y1: axis(c, { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { color: c.text, padding: 8, callback: rpPendek }, title: { display: true, text: 'Pendapatan (Rp)', color: c.text } })
    };
    make('cBulan', {
      type: 'bar',
      data: {
        labels: D.bulan.map(function (x) { return bulan(x.ym); }),
        datasets: [
          { label: 'Jumlah reservasi', data: D.bulan.map(function (x) { return +x.n; }), yAxisID: 'y', backgroundColor: c.bar, borderRadius: 7, borderSkipped: false, maxBarThickness: 34, order: 2 },
          { label: 'Pendapatan (Rp)', type: 'line', data: D.bulan.map(function (x) { return +x.rev; }), yAxisID: 'y1', borderColor: c.line, backgroundColor: c.line, borderWidth: 2.5, tension: 0.35, pointRadius: 3.5, pointHoverRadius: 5, pointBackgroundColor: c.edge, pointBorderColor: c.line, pointBorderWidth: 2, order: 1 }
        ]
      },
      options: o1
    });

    var o2 = base(c);
    o2.cutout = '68%'; o2.plugins.legend.position = 'bottom';
    o2.plugins.tooltip.callbacks = { label: function (i) { return ' ' + i.label + ': ' + i.parsed.toLocaleString('id-ID'); } };
    make('cStatus', {
      type: 'doughnut',
      data: {
        labels: D.status.map(function (x) { return cap(x.status); }),
        datasets: [{ data: D.status.map(function (x) { return +x.n; }), backgroundColor: D.status.map(function (x) { return c.st[x.status] || c.bar; }), borderColor: c.edge, borderWidth: 3, hoverOffset: 6 }]
      },
      options: o2
    });

    var o3 = base(c);
    o3.plugins.legend.display = false;
    o3.plugins.tooltip.callbacks = { label: function (i) { return ' ' + rp(i.parsed.y); } };
    o3.scales = { x: axis(c, { grid: { display: false } }), y: axis(c, { beginAtZero: true, ticks: { color: c.text, padding: 8, callback: rpPendek } }) };
    make('cTipe', {
      type: 'bar',
      data: { labels: D.tipe.map(function (x) { return x.nama; }), datasets: [{ label: 'Pendapatan (Rp)', data: D.tipe.map(function (x) { return +x.rev; }), backgroundColor: c.gold, borderRadius: 8, borderSkipped: false, maxBarThickness: 64 }] },
      options: o3
    });
  }

  // bangun chart setelah font web siap: kalau tidak, lebar teks legenda terukur pakai font cadangan
  // lalu melebar saat font dimuat, dan baris legenda yang turun terpotong di luar canvas.
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(build); else build();
  window.addEventListener('themechange', build);
})();
