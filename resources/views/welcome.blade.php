<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>IoT Dashboard</title>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

  <style>
    /* ─── RESET & BASE ─── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:        #080c12;
      --surface:   #0d1420;
      --border:    #1a2540;
      --green:     #00e5a0;
      --red:       #ff3d5a;
      --amber:     #f5a623;
      --blue:      #2979ff;
      --muted:     #4a5a7a;
      --text:      #d8e4f0;
      --text-dim:  #6b7fa0;
      --card-glow-green: 0 0 30px rgba(0,229,160,.12);
      --card-glow-red:   0 0 30px rgba(255,61,90,.18);
      --font-sans:    'DM Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
      --font-brand:   'Space Grotesk', 'DM Sans', system-ui, sans-serif;
      --font-mono:    'JetBrains Mono', ui-monospace, 'Cascadia Code', monospace;
      --radius: 14px;
    }

    html { scroll-behavior: smooth; }

    body {
      background: var(--bg);
      color: var(--text);
      font-family: var(--font-sans);
      font-size: 15px;
      font-weight: 500;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      text-rendering: optimizeLegibility;
      min-height: 100vh;
      overflow-x: hidden;
    }

    /* grid noise texture */
    body::before {
      content:'';
      position:fixed; inset:0; pointer-events:none; z-index:0;
      background-image:
        linear-gradient(rgba(0,229,160,.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0,229,160,.03) 1px, transparent 1px);
      background-size: 40px 40px;
    }

    /* ─── LAYOUT ─── */
    .app { position: relative; z-index: 1; padding: 0 0 60px; }

    /* ─── TOPBAR ─── */
    header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 18px 28px;
      border-bottom: 1px solid var(--border);
      background: rgba(8,12,18,.85);
      backdrop-filter: blur(10px);
      position: sticky; top: 0; z-index: 100;
    }
    .logo {
      display: flex; align-items: center; gap: 10px;
      font-family: var(--font-brand);
      font-size: 1.2rem; font-weight: 600; letter-spacing: -.04em;
      color: var(--text);
    }
    .logo-dot {
      width: 10px; height: 10px; border-radius: 50%;
      background: var(--green);
      box-shadow: 0 0 10px var(--green);
      animation: blink 2s infinite;
    }
    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

    .header-right {
      display: flex; align-items: center; gap: 14px;
    }
    .live-badge {
      font-family: var(--font-sans); font-size: .7rem; font-weight: 600;
      background: rgba(0,229,160,.1); border: 1px solid rgba(0,229,160,.3);
      color: var(--green); padding: 4px 10px; border-radius: 20px;
      letter-spacing: .06em;
    }
    #clock {
      font-family: var(--font-mono); font-size: .8125rem; font-weight: 500;
      font-variant-numeric: tabular-nums;
      color: var(--text-dim);
    }

    /* ─── SECTIONS ─── */
    .section { padding: 28px 28px 0; }
    .section-title {
      font-size: .6875rem; font-weight: 600; letter-spacing: .12em;
      color: var(--muted); text-transform: uppercase;
      margin-bottom: 16px;
      display: flex; align-items: center; gap: 8px;
    }
    .section-title::after {
      content:''; flex:1; height:1px; background: var(--border);
    }

    /* ─── SENSOR CARDS ─── */
    .sensor-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
    }

    .sensor-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 24px 22px;
      position: relative; overflow: hidden;
      transition: border-color .3s, box-shadow .3s;
    }
    .sensor-card::before {
      content:''; position:absolute; top:0; left:0; right:0; height:2px;
      background: var(--accent, var(--green));
    }
    .sensor-card.danger {
      border-color: rgba(255,61,90,.4);
      box-shadow: var(--card-glow-red);
      --accent: var(--red);
    }
    .sensor-card.safe {
      --accent: var(--green);
    }

    .card-icon {
      font-size: 1.6rem; margin-bottom: 10px; display: block;
    }
    .card-label {
      font-size: .6875rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase;
      color: var(--text-dim); margin-bottom: 8px;
    }
    .card-value {
      font-family: var(--font-mono);
      font-size: 2.35rem; font-weight: 600;
      font-variant-numeric: tabular-nums lining-nums;
      color: var(--text);
      line-height: 1.05;
      letter-spacing: -.02em;
    }
    .card-value span { font-size: .95rem; font-weight: 500; color: var(--text-dim); letter-spacing: 0; }
    .card-status {
      margin-top: 10px; font-size: .75rem; font-weight: 500;
      display: inline-flex; align-items: center; gap: 5px;
      padding: 3px 8px; border-radius: 20px;
    }
    .card-status.ok  { background: rgba(0,229,160,.1); color: var(--green); }
    .card-status.bad { background: rgba(255,61,90,.1); color: var(--red); }
    .status-dot { width:6px; height:6px; border-radius:50%; background:currentColor; }

    /* ─── ALERT BANNER ─── */
    #alert-banner {
      display: none;
      margin: 24px 28px 0;
      background: rgba(255,61,90,.1);
      border: 1px solid rgba(255,61,90,.4);
      border-radius: var(--radius);
      padding: 16px 20px;
      display: none; align-items: center; gap: 14px;
      animation: slideIn .3s ease;
    }
    @keyframes slideIn { from{transform:translateY(-10px);opacity:0} to{transform:none;opacity:1} }
    #alert-banner.show { display: flex !important; }
    .alert-icon { font-size: 1.5rem; flex-shrink: 0; }
    .alert-text strong { display: block; color: var(--red); font-size: .9375rem; font-weight: 600; }
    .alert-text small { color: var(--text-dim); font-size: .8125rem; font-weight: 500; line-height: 1.45; }
    #alert-close {
      margin-left: auto; background: none; border: none; cursor: pointer;
      color: var(--text-dim); font-size: 1.2rem; padding: 4px;
    }
    #alert-close:hover { color: var(--red); }

    /* ─── TWO-COL LAYOUT ─── */
    .two-col {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }
    @media(max-width: 768px) { .two-col { grid-template-columns: 1fr; } }

    /* ─── CARD PANEL ─── */
    .panel {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
    }
    .panel-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
    }
    .panel-title {
      font-size: .75rem; font-weight: 600; letter-spacing: .08em;
      text-transform: uppercase; color: var(--text-dim);
    }
    .panel-body { padding: 20px; }

    /* ─── RELAY CONTROL ─── */
    .relay-status {
      display: flex; align-items: center; gap: 10px;
      font-family: var(--font-mono); font-size: .8125rem; font-weight: 500;
      font-variant-numeric: tabular-nums;
    }
    .relay-indicator {
      width: 12px; height: 12px; border-radius: 50%;
      background: var(--muted); transition: background .3s, box-shadow .3s;
    }
    .relay-indicator.on {
      background: var(--green);
      box-shadow: 0 0 10px var(--green);
    }
    .relay-indicator.off { background: var(--red); }

    .relay-buttons {
      display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
      margin-top: 16px;
    }
    .btn {
      padding: 14px; border: none; border-radius: 10px;
      font-family: var(--font-sans); font-size: .875rem; font-weight: 600;
      cursor: pointer; letter-spacing: .02em; transition: all .2s;
    }
    .btn-on {
      background: rgba(0,229,160,.15); color: var(--green);
      border: 1px solid rgba(0,229,160,.3);
    }
    .btn-on:hover { background: rgba(0,229,160,.25); transform: translateY(-1px); }
    .btn-on:active { transform: none; }

    .btn-off {
      background: rgba(255,61,90,.12); color: var(--red);
      border: 1px solid rgba(255,61,90,.3);
    }
    .btn-off:hover { background: rgba(255,61,90,.22); transform: translateY(-1px); }
    .btn-off:active { transform: none; }

    .btn-loading { opacity: .6; pointer-events: none; }

    .relay-note {
      margin-top: 12px; font-size: .75rem; font-weight: 500; color: var(--text-dim);
      text-align: center; font-family: var(--font-sans);
      line-height: 1.45;
    }

    /* ─── CHART ─── */
    .chart-wrap {
      position: relative; height: 220px;
    }
    .chart-wrap canvas { border-radius: 8px; }

    /* ─── TABLE ─── */
    .table-wrap { overflow-x: auto; }
    table {
      width: 100%; border-collapse: collapse;
      font-family: var(--font-sans); font-size: .8125rem; font-weight: 500;
    }
    thead tr {
      border-bottom: 1px solid var(--border);
    }
    th {
      padding: 10px 14px; text-align: left;
      color: var(--text-dim); font-weight: 600;
      letter-spacing: .06em; text-transform: uppercase; font-size: .65rem;
    }
    td {
      padding: 10px 14px; color: var(--text);
      border-bottom: 1px solid rgba(26,37,64,.5);
    }
    tbody tr:hover { background: rgba(255,255,255,.02); }
    tbody tr:last-child td { border-bottom: none; }

    .badge {
      font-family: var(--font-sans);
      font-size: .6875rem; padding: 3px 9px; border-radius: 8px;
      font-weight: 600; letter-spacing: .02em;
    }
    .badge-temp  { background: rgba(245,166,35,.12); color: var(--amber); }
    .badge-hum   { background: rgba(41,121,255,.12); color: var(--blue); }
    .badge-dist  { background: rgba(0,229,160,.12);  color: var(--green); }

    /* ─── EXPORT BUTTON ─── */
    .btn-export {
      padding: 8px 16px;
      background: rgba(41,121,255,.15); color: var(--blue);
      border: 1px solid rgba(41,121,255,.3);
      border-radius: 8px; font-family: var(--font-sans);
      font-size: .75rem; font-weight: 600; cursor: pointer;
      letter-spacing: .02em; transition: all .2s;
    }
    .btn-export:hover { background: rgba(41,121,255,.25); }

    /* ─── LOADING / EMPTY ─── */
    .loading-row td {
      text-align: center; color: var(--text-dim); padding: 30px;
      animation: pulse 1.5s infinite;
    }
    @keyframes pulse { 0%,100%{opacity:.4} 50%{opacity:1} }

    /* ─── SCROLLBAR ─── */
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: var(--bg); }
    ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

    /* ─── RESPONSIVE ─── */
    @media(max-width: 600px) {
      header { padding: 14px 16px; }
      .section { padding: 20px 16px 0; }
      #alert-banner { margin: 16px 16px 0; }
      .card-value { font-size: 2rem; }
    }
  </style>
</head>

<body>
<div class="app">

  <!-- HEADER -->
  <header>
    <div class="logo">
      <div class="logo-dot"></div>
      IoT Monitor
    </div>
    <div class="header-right">
      <span class="live-badge">● LIVE</span>
      <span id="clock">--:--:--</span>
    </div>
  </header>

  <!-- ALERT BANNER -->
  <div id="alert-banner">
    <span class="alert-icon">⚠️</span>
    <div class="alert-text">
      <strong>Peringatan Jarak Kritis!</strong>
      <small id="alert-msg">Jarak objek terlalu dekat. Segera cek kondisi sensor.</small>
    </div>
    <button id="alert-close" onclick="closeAlert()">✕</button>
  </div>

  <!-- SENSOR CARDS -->
  <div class="section">
    <div class="section-title">Monitoring Sensor</div>
    <div class="sensor-grid">
      <div class="sensor-card safe" id="card-suhu">
        <span class="card-icon">🌡️</span>
        <div class="card-label">Suhu</div>
        <div class="card-value" id="val-suhu">--<span>°C</span></div>
        <div class="card-status ok" id="status-suhu"><span class="status-dot"></span>Normal</div>
      </div>
      <div class="sensor-card safe" id="card-kelembapan">
        <span class="card-icon">💧</span>
        <div class="card-label">Kelembapan</div>
        <div class="card-value" id="val-kelembapan">--<span>%</span></div>
        <div class="card-status ok" id="status-kelembapan"><span class="status-dot"></span>Normal</div>
      </div>
      <div class="sensor-card safe" id="card-jarak">
        <span class="card-icon">📡</span>
        <div class="card-label">Jarak</div>
        <div class="card-value" id="val-jarak">--<span>cm</span></div>
        <div class="card-status ok" id="status-jarak"><span class="status-dot"></span>Aman</div>
      </div>
    </div>
  </div>

  <!-- RELAY + CHART -->
  <div class="section">
    <div class="section-title">Kontrol & Grafik</div>
    <div class="two-col">

      <!-- RELAY -->
      <div class="panel">
        <div class="panel-header">
          <span class="panel-title">Kontrol Relay</span>
          <div class="relay-status">
            <div class="relay-indicator" id="relay-indicator"></div>
            <span id="relay-label">–</span>
          </div>
        </div>
        <div class="panel-body">
          <div class="relay-buttons">
            <button class="btn btn-on" onclick="setRelay(1)">▶ ON</button>
            <button class="btn btn-off" onclick="setRelay(0)">■ OFF</button>
          </div>
          <p class="relay-note" id="relay-note">Memuat status…</p>
        </div>
      </div>

      <!-- CHART -->
      <div class="panel">
        <div class="panel-header">
          <span class="panel-title">Grafik Realtime</span>
        </div>
        <div class="panel-body">
          <div class="chart-wrap">
            <canvas id="sensorChart"></canvas>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- TABLE -->
  <div class="section">
    <div class="section-title">Riwayat Data</div>
    <div class="panel">
      <div class="panel-header">
        <span class="panel-title">Tabel Sensor</span>
        <button class="btn-export" onclick="exportExcel()">⬇ Export Excel</button>
      </div>
      <div class="panel-body" style="padding:0">
        <div class="table-wrap">
          <table id="sensor-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Nama Sensor</th>
                <th>Nilai</th>
                <th>Waktu</th>
              </tr>
            </thead>
            <tbody id="table-body">
              <tr class="loading-row"><td colspan="4">Memuat data…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div><!-- /app -->

<script>
/* ============================================================
   CONFIG
============================================================ */
const BASE = @json(url('/api'));
const CRITICAL_DISTANCE_CM = @json((float) config('iot.critical_distance_cm', 10));
const INTERVAL_SENSOR  = 2000;
const INTERVAL_CHART   = 5000;
const INTERVAL_TABLE   = 10000;
const INTERVAL_RELAY   = 5000;  
const INTERVAL_CLOCK   = 1000;
const MAX_CHART_POINTS = 20;

/* ============================================================
   CLOCK
============================================================ */
function updateClock() {
  const now = new Date();
  document.getElementById('clock').textContent =
    now.toLocaleTimeString('id-ID', {hour12: false});
}
setInterval(updateClock, INTERVAL_CLOCK);
updateClock();

/* ============================================================
   ALERT
============================================================ */
let alertDismissed = false;

function showAlert(msg) {
  if (alertDismissed) return;
  const el = document.getElementById('alert-banner');
  document.getElementById('alert-msg').textContent = msg ||
    `Jarak objek terlalu dekat — kurang dari ${CRITICAL_DISTANCE_CM} cm. Segera cek kondisi sensor.`;
  el.classList.add('show');
}

function hideAlert() {
  document.getElementById('alert-banner').classList.remove('show');
}

function closeAlert() {
  alertDismissed = true;
  hideAlert();
}

/* ============================================================
   SENSOR LATEST
============================================================ */
async function fetchSensorLatest() {
  try {
    const res  = await fetch(`${BASE}/sensor-latest`);
    const data = await res.json();

    /* --- normalise payload --- */
    const fmt = (v) => (v === null || v === undefined || Number.isNaN(v) ? '--' : v);
    const suhu       = fmt(data.suhu       ?? data.temperature ?? data.data?.suhu);
    const kelembapan = fmt(data.kelembapan ?? data.humidity    ?? data.data?.kelembapan);
    const jarak      = fmt(data.jarak      ?? data.distance    ?? data.data?.jarak);
    const alert      = data.alert      ?? data.data?.alert ?? false;

    /* --- suhu --- */
    document.getElementById('val-suhu').innerHTML =
      `${suhu}<span>°C</span>`;

    /* --- kelembapan --- */
    document.getElementById('val-kelembapan').innerHTML =
      `${kelembapan}<span>%</span>`;

    /* --- jarak --- */
    const jarakNum = parseFloat(jarak);
    document.getElementById('val-jarak').innerHTML =
      `${jarak}<span>cm</span>`;

    const jarakCard = document.getElementById('card-jarak');
    const jarakSt   = document.getElementById('status-jarak');

    if (!isNaN(jarakNum) && jarakNum < CRITICAL_DISTANCE_CM) {
      jarakCard.classList.add('danger');
      jarakCard.classList.remove('safe');
      jarakSt.className = 'card-status bad';
      jarakSt.innerHTML = '<span class="status-dot"></span>Bahaya';
      alertDismissed = false;
      showAlert(`Jarak ${jarakNum} cm — di bawah ambang ${CRITICAL_DISTANCE_CM} cm.`);
    } else {
      jarakCard.classList.remove('danger');
      jarakCard.classList.add('safe');
      jarakSt.className = 'card-status ok';
      jarakSt.innerHTML = '<span class="status-dot"></span>Aman';
      if (!alertDismissed) hideAlert();
    }

    /* --- alert field dari API --- */
    if (alert && !alertDismissed) showAlert();

  } catch (e) {
    console.warn('sensor-latest error:', e);
  }
}

/* ============================================================
   RELAY STATUS
============================================================ */
async function fetchRelayStatus() {
  try {
    const res  = await fetch(`${BASE}/get-status`);
    const data = await res.json();
    const status = data.status ?? data.data?.status ?? null;
    updateRelayUI(status);
  } catch (e) {
    console.warn('get-status error:', e);
  }
}

function updateRelayUI(status) {
  const ind   = document.getElementById('relay-indicator');
  const label = document.getElementById('relay-label');
  const note  = document.getElementById('relay-note');
  const isOn  = status == 1 || status === 'on' || status === true;

  if (status === null) {
    label.textContent = 'Tidak diketahui';
    note.textContent  = 'Gagal mengambil status relay.';
    return;
  }

  ind.className   = `relay-indicator ${isOn ? 'on' : 'off'}`;
  label.textContent = isOn ? 'ON' : 'OFF';
  note.textContent  = isOn
    ? 'Relay aktif — perangkat menyala.'
    : 'Relay nonaktif — perangkat mati.';
}

async function setRelay(val) {
  const btns = document.querySelectorAll('.btn-on, .btn-off');
  btns.forEach(b => b.classList.add('btn-loading'));

  try {
    const res = await fetch(`${BASE}/update-status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ status: val })
    });
    const data = await res.json();
    const status = data.status ?? data.data?.status ?? val;
    updateRelayUI(status);
  } catch (e) {
    alert('Gagal mengirim perintah relay. Periksa koneksi API.');
    console.warn('update-status error:', e);
  } finally {
    btns.forEach(b => b.classList.remove('btn-loading'));
  }
}

/* ============================================================
   CHART
============================================================ */
const chartCtx = document.getElementById('sensorChart').getContext('2d');

const chartData = {
  labels: [],
  datasets: [
    {
      label: 'Suhu (°C)',
      data: [], borderColor: '#f5a623',
      backgroundColor: 'rgba(245,166,35,.08)',
      tension: .4, fill: true, pointRadius: 2,
    },
    {
      label: 'Kelembapan (%)',
      data: [], borderColor: '#2979ff',
      backgroundColor: 'rgba(41,121,255,.08)',
      tension: .4, fill: true, pointRadius: 2,
    },
    {
      label: 'Jarak (cm)',
      data: [], borderColor: '#00e5a0',
      backgroundColor: 'rgba(0,229,160,.08)',
      tension: .4, fill: true, pointRadius: 2,
    },
  ]
};

const chart = new Chart(chartCtx, {
  type: 'line',
  data: chartData,
  options: {
    responsive: true, maintainAspectRatio: false,
    animation: { duration: 300 },
    plugins: {
      legend: {
        labels: {
          color: '#6b7fa0', font: { family: 'DM Sans', size: 11, weight: '500' },
          boxWidth: 10,
        }
      },
      tooltip: { mode: 'index', intersect: false }
    },
    scales: {
      x: {
        ticks: { color: '#4a5a7a', font: { family: 'JetBrains Mono', size: 10, weight: '500' }, maxTicksLimit: 8 },
        grid:  { color: 'rgba(26,37,64,.6)' },
      },
      y: {
        ticks: { color: '#4a5a7a', font: { family: 'JetBrains Mono', size: 10, weight: '500' } },
        grid:  { color: 'rgba(26,37,64,.6)' },
      }
    }
  }
});

function pushChart(label, suhu, kelembapan, jarak) {
  if (chartData.labels.length >= MAX_CHART_POINTS) {
    chartData.labels.shift();
    chartData.datasets.forEach(d => d.data.shift());
  }
  chartData.labels.push(label);
  chartData.datasets[0].data.push(suhu);
  chartData.datasets[1].data.push(kelembapan);
  chartData.datasets[2].data.push(jarak);
  chart.update();
}

async function fetchSensorChart() {
  try {
    const res  = await fetch(`${BASE}/sensor-chart`);
    const data = await res.json();
    const rows = data.data ?? data ?? [];

    if (!Array.isArray(rows) || rows.length === 0) return;

    /* reset and rebuild from full history */
    chartData.labels = [];
    chartData.datasets.forEach(d => d.data = []);

    const slice = rows.slice(-MAX_CHART_POINTS);
    slice.forEach(row => {
      const time = row.created_at
        ? new Date(row.created_at).toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'})
        : '--';
      chartData.labels.push(time);
      chartData.datasets[0].data.push(parseFloat(row.suhu       ?? row.temperature ?? 0));
      chartData.datasets[1].data.push(parseFloat(row.kelembapan ?? row.humidity    ?? 0));
      chartData.datasets[2].data.push(parseFloat(row.jarak      ?? row.distance    ?? 0));
    });

    chart.update();
  } catch (e) {
    console.warn('sensor-chart error:', e);
  }
}

/* ============================================================
   TABLE
============================================================ */
let tableRawData = [];

async function fetchSensorAll() {
  try {
    const res  = await fetch(`${BASE}/sensor-all`);
    const data = await res.json();
    const rows = data.data ?? data ?? [];
    tableRawData = rows;
    renderTable(rows);
  } catch (e) {
    document.getElementById('table-body').innerHTML =
      `<tr class="loading-row"><td colspan="4">Gagal memuat data.</td></tr>`;
    console.warn('sensor-all error:', e);
  }
}

function sensorBadge(name) {
  const n = (name || '').toLowerCase();
  if (n.includes('suhu') || n.includes('temp'))   return `<span class="badge badge-temp">${name}</span>`;
  if (n.includes('lembap') || n.includes('hum'))  return `<span class="badge badge-hum">${name}</span>`;
  if (n.includes('jarak') || n.includes('dist'))  return `<span class="badge badge-dist">${name}</span>`;
  return `<span class="badge">${name}</span>`;
}

function renderTable(rows) {
  const tbody = document.getElementById('table-body');
  if (!rows || rows.length === 0) {
    tbody.innerHTML = `<tr class="loading-row"><td colspan="4">Tidak ada data.</td></tr>`;
    return;
  }
  tbody.innerHTML = rows.map((r, i) => {
    const name  = r.sensor_name ?? r.name ?? r.type ?? '–';
    const value = r.value ?? r.val ?? '–';
    const time  = r.created_at
      ? new Date(r.created_at).toLocaleString('id-ID')
      : '–';
    return `
      <tr>
        <td style="color:var(--text-dim)">${i + 1}</td>
        <td>${sensorBadge(name)}</td>
        <td style="font-family:var(--font-mono)">${value}</td>
        <td style="color:var(--text-dim)">${time}</td>
      </tr>`;
  }).join('');
}

/* ============================================================
   EXPORT EXCEL
============================================================ */
function exportExcel() {
  if (!tableRawData.length) { alert('Belum ada data untuk diekspor.'); return; }

  const ws_data = [
    ['No', 'Nama Sensor', 'Nilai', 'Waktu'],
    ...tableRawData.map((r, i) => [
      i + 1,
      r.sensor_name ?? r.name ?? r.type ?? '–',
      r.value ?? r.val ?? '–',
      r.created_at ? new Date(r.created_at).toLocaleString('id-ID') : '–',
    ])
  ];

  const ws  = XLSX.utils.aoa_to_sheet(ws_data);
  const wb  = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'Data Sensor');

  const now = new Date();
  const stamp = `${now.getFullYear()}${String(now.getMonth()+1).padStart(2,'0')}${String(now.getDate()).padStart(2,'0')}_${String(now.getHours()).padStart(2,'0')}${String(now.getMinutes()).padStart(2,'0')}`;
  XLSX.writeFile(wb, `sensor_data_${stamp}.xlsx`);
}

/* ============================================================
   INIT & POLLING
============================================================ */
fetchSensorLatest();
fetchRelayStatus();
fetchSensorChart();
fetchSensorAll();

setInterval(fetchSensorLatest, INTERVAL_SENSOR);
setInterval(fetchRelayStatus,  INTERVAL_RELAY);
setInterval(fetchSensorChart,  INTERVAL_CHART);
setInterval(fetchSensorAll,    INTERVAL_TABLE);
</script>
</body>
</html>