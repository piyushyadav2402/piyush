// ===== NOC dashboard: live host stats + simulated rack floor =====

// ---- live host stats from api/stats.php ----
const fmtUptime = s => {
  const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600),
        m = Math.floor(s % 3600 / 60), sec = s % 60;
  return (d ? d + 'd ' : '') + String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
};

let lastStats = null, uptimeBase = 0, uptimeAt = 0;

async function pollStats() {
  const t0 = performance.now();
  try {
    const res = await fetch('api/stats.php', { cache: 'no-store' });
    const latency = Math.round(performance.now() - t0);
    const s = await res.json();
    lastStats = s;
    uptimeBase = s.uptime; uptimeAt = Date.now();
    document.getElementById('hostName').textContent = s.host;
    document.getElementById('hostOs').textContent = s.os;
    document.getElementById('hostServer').textContent = s.server;
    document.getElementById('hostPhp').textContent = 'v' + s.php;
    document.getElementById('hostTime').textContent = s.time;
    document.getElementById('hostDisk').textContent = s.disk_free !== null ? s.disk_free + ' / ' + s.disk_total + ' GiB' : 'n/a';
    document.getElementById('hostMem').textContent = s.mem_used + ' MiB (peak ' + s.mem_peak + ')';
    document.getElementById('hostLatency').textContent = latency + ' ms';
    document.getElementById('ledMysql').classList.toggle('led-on', !!s.mysql);
  } catch (e) {
    document.getElementById('ledHttp').classList.remove('led-on');
    document.getElementById('hostLatency').textContent = 'offline';
  }
}
pollStats();
setInterval(pollStats, 5000);
// tick uptime locally between polls
setInterval(() => {
  if (!lastStats) return;
  const up = uptimeBase + Math.round((Date.now() - uptimeAt) / 1000);
  document.getElementById('hostUptime').textContent = fmtUptime(up);
}, 1000);

// ---- charts (canvas line charts, random-walk seeded by real load when present) ----
function makeChart(canvasId, valId, opts) {
  const cv = document.getElementById(canvasId);
  const ctx = cv.getContext('2d');
  const N = 60;
  const data = new Array(N).fill(opts.base);
  let value = opts.base;

  function next() {
    // seed CPU walk with real 1-min load when the host reports one
    if (opts.kind === 'cpu' && lastStats && lastStats.load !== null) {
      const target = Math.min(lastStats.load * 25, 95);
      value += (target - value) * 0.2 + (Math.random() - 0.5) * 6;
    } else {
      value += (Math.random() - 0.5) * opts.jitter;
      if (Math.random() < 0.06) value += (Math.random() - 0.3) * opts.spike; // bursts
      value += (opts.base - value) * 0.05; // pull to baseline
    }
    value = Math.max(opts.min, Math.min(opts.max, value));
    data.push(value); data.shift();
    draw();
    document.getElementById(valId).textContent = opts.fmt(value);
  }

  function draw() {
    const w = cv.width = cv.clientWidth * devicePixelRatio;
    const h = cv.height = cv.clientHeight * devicePixelRatio || 120 * devicePixelRatio;
    ctx.clearRect(0, 0, w, h);
    // grid
    ctx.strokeStyle = 'rgba(22,48,94,.6)'; ctx.lineWidth = 1;
    for (let i = 1; i < 4; i++) {
      ctx.beginPath(); ctx.moveTo(0, h * i / 4); ctx.lineTo(w, h * i / 4); ctx.stroke();
    }
    const x = i => i / (N - 1) * w;
    const y = v => h - (v - opts.min) / (opts.max - opts.min) * (h * 0.92) - h * 0.04;
    // area fill
    const grad = ctx.createLinearGradient(0, 0, 0, h);
    grad.addColorStop(0, opts.color + '55'); grad.addColorStop(1, opts.color + '00');
    ctx.beginPath(); ctx.moveTo(0, h);
    data.forEach((v, i) => ctx.lineTo(x(i), y(v)));
    ctx.lineTo(w, h); ctx.closePath();
    ctx.fillStyle = grad; ctx.fill();
    // line
    ctx.beginPath();
    data.forEach((v, i) => i ? ctx.lineTo(x(i), y(v)) : ctx.moveTo(x(i), y(v)));
    ctx.strokeStyle = opts.color; ctx.lineWidth = 2 * devicePixelRatio;
    ctx.shadowColor = opts.color; ctx.shadowBlur = 8;
    ctx.stroke(); ctx.shadowBlur = 0;
  }

  setInterval(next, opts.interval);
  next();
}

makeChart('cpuChart', 'cpuVal', {
  kind: 'cpu', base: 24, min: 2, max: 100, jitter: 9, spike: 45,
  color: '#38c8ff', interval: 1000, fmt: v => Math.round(v) + '%'
});
makeChart('netChart', 'netVal', {
  kind: 'net', base: 120, min: 5, max: 1000, jitter: 60, spike: 500,
  color: '#38e08c', interval: 1000, fmt: v => Math.round(v) + ' Mbps'
});

// ---- rack floor ----
(() => {
  const racksEl = document.getElementById('racks');
  const RACKS = ['A1', 'A2', 'A3', 'A4'], UNITS = 12;
  const units = [];
  RACKS.forEach(name => {
    const rack = document.createElement('div'); rack.className = 'rack';
    rack.innerHTML = '<div class="rack-name">RACK ' + name + '</div>';
    const wrap = document.createElement('div'); wrap.className = 'rack-units';
    for (let u = 0; u < UNITS; u++) {
      const ru = document.createElement('div'); ru.className = 'ru';
      for (let l = 0; l < 4; l++) ru.appendChild(document.createElement('i'));
      wrap.appendChild(ru); units.push(ru);
    }
    rack.appendChild(wrap); racksEl.appendChild(rack);
  });
  const paint = () => {
    units.forEach(ru => {
      const leds = ru.children;
      const state = Math.random();
      for (let i = 0; i < leds.length; i++) {
        const r = Math.random();
        if (state > 0.985) leds[i].className = r > .5 ? 'ge' : 'off';       // rare alert
        else if (state > 0.88) leds[i].className = r > .4 ? 'gw' : 'g1';     // busy
        else leds[i].className = r > .6 ? 'g2' : r > .15 ? 'g1' : 'off';     // healthy
      }
    });
  };
  paint();
  setInterval(paint, 1200);
})();

// ---- event stream ----
(() => {
  const win = document.getElementById('logWindow');
  const hosts = ['web-01', 'web-02', 'db-01', 'proxy-01', 'bak-01', 'mail-01', 'dns-01'];
  const events = [
    ['ok',   'sshd[{p}]: Accepted publickey for admin from 10.0.{n}.{m}'],
    ['ok',   'apache2: 200 GET /index.php — {ms}ms'],
    ['ok',   'certbot: certificate for *.piyush.dev is up to date'],
    ['info', 'rsync: incremental backup site-{n} completed ({s} MB)'],
    ['info', 'CRON[{p}]: (root) CMD (/usr/local/bin/backup.sh)'],
    ['info', 'systemd[1]: Started Daily apt upgrade and clean activities.'],
    ['ok',   'mysqld: InnoDB checkpoint complete, LSN {l}'],
    ['warn', 'apache2: slow request /wp-admin — {ms}ms'],
    ['info', 'cloudflare: cache purge zone piyush.dev — success'],
    ['ok',   'ufw: ALLOW IN 443/tcp from {ip}'],
    ['warn', 'fail2ban: banned {ip} after 5 failed attempts'],
    ['info', 'route53: health check web-{n} — healthy'],
    ['ok',   'autoscaling: group web-asg steady at 3 instances'],
    ['info', 'rsyslogd: log rotation complete'],
    ['warn', 'smartd: disk sda temperature 46C on bak-01'],
  ];
  const rnd = n => Math.floor(Math.random() * n);
  const fill = t => t
    .replace('{p}', 1000 + rnd(9000)).replace('{n}', 1 + rnd(9)).replace('{m}', 1 + rnd(250))
    .replace('{ms}', 40 + rnd(900)).replace('{s}', 20 + rnd(400))
    .replace('{l}', 8000000 + rnd(999999)).replace(/\{ip\}/g, rnd(255) + '.' + rnd(255) + '.' + rnd(255) + '.' + rnd(255));
  const add = () => {
    const [lvl, tpl] = events[rnd(events.length)];
    const now = new Date();
    const time = now.toTimeString().slice(0, 8);
    const line = document.createElement('div');
    line.className = 'log-line';
    line.innerHTML = '<span class="log-time">' + time + '</span> <span class="log-' + lvl + '">' +
      hosts[rnd(hosts.length)] + '</span> <span class="log-' + (lvl === 'warn' ? 'warn' : 'info') + '">' + fill(tpl) + '</span>';
    win.appendChild(line);
    while (win.children.length > 120) win.removeChild(win.firstChild);
    win.scrollTop = win.scrollHeight;
  };
  for (let i = 0; i < 14; i++) add();
  setInterval(add, 1500 + rnd(800));
})();
