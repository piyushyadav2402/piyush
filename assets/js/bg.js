// ===== full-page background: live data-center topology animation =====
(() => {
  const cv = document.getElementById('bgCanvas');
  if (!cv) return;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) { cv.remove(); return; }
  const ctx = cv.getContext('2d');
  let W = 0, H = 0, nodes = [], edges = [], packets = [], racks = [];

  function build() {
    W = cv.width = innerWidth;
    H = cv.height = innerHeight;
    nodes = []; edges = []; packets = []; racks = [];

    // node mesh
    const gap = 170;
    const cols = Math.ceil(W / gap) + 1, rows = Math.ceil(H / gap) + 1;
    for (let r = 0; r < rows; r++) {
      for (let c = 0; c < cols; c++) {
        nodes.push({
          x: c * gap + (Math.random() - 0.5) * 70,
          y: r * gap + (Math.random() - 0.5) * 70,
          ph: Math.random() * Math.PI * 2,
        });
      }
    }
    // edges to right / down neighbours
    for (let r = 0; r < rows; r++) {
      for (let c = 0; c < cols; c++) {
        const i = r * cols + c;
        if (c < cols - 1 && Math.random() < 0.75) edges.push([i, i + 1]);
        if (r < rows - 1 && Math.random() < 0.75) edges.push([i, i + cols]);
        if (c < cols - 1 && r < rows - 1 && Math.random() < 0.18) edges.push([i, i + cols + 1]);
      }
    }
    // travelling packets
    const count = Math.min(26, Math.floor(edges.length / 6));
    for (let i = 0; i < count; i++) packets.push(newPacket());

    // faint mini-racks scattered around
    const rackCount = Math.floor((W * H) / 300000);
    for (let i = 0; i < rackCount; i++) {
      racks.push({
        x: Math.random() * W, y: Math.random() * H,
        w: 26, h: 46, ph: Math.random() * Math.PI * 2,
      });
    }
  }

  function newPacket() {
    const e = edges[Math.floor(Math.random() * edges.length)];
    return {
      e, t: Math.random(),
      sp: 0.003 + Math.random() * 0.006,
      col: Math.random() < 0.25 ? '#38e08c' : '#38c8ff',
    };
  }

  let last = 0;
  function frame(ts) {
    requestAnimationFrame(frame);
    if (ts - last < 33) return; // ~30fps is plenty for a backdrop
    last = ts;
    ctx.clearRect(0, 0, W, H);
    const t = ts / 1000;

    // edges
    ctx.lineWidth = 1;
    ctx.strokeStyle = 'rgba(47,123,255,0.10)';
    ctx.beginPath();
    for (const [a, b] of edges) {
      ctx.moveTo(nodes[a].x, nodes[a].y);
      ctx.lineTo(nodes[b].x, nodes[b].y);
    }
    ctx.stroke();

    // nodes (pulsing)
    for (const n of nodes) {
      const pulse = 0.5 + 0.5 * Math.sin(t * 1.6 + n.ph);
      ctx.fillStyle = 'rgba(56,200,255,' + (0.10 + pulse * 0.22) + ')';
      ctx.beginPath();
      ctx.arc(n.x, n.y, 1.6 + pulse * 1.4, 0, 7);
      ctx.fill();
    }

    // mini racks with blinking LEDs
    for (const rk of racks) {
      ctx.strokeStyle = 'rgba(47,123,255,0.14)';
      ctx.strokeRect(rk.x, rk.y, rk.w, rk.h);
      for (let u = 0; u < 5; u++) {
        const on = Math.sin(t * 2.2 + rk.ph + u * 1.7) > 0.2;
        ctx.fillStyle = on ? 'rgba(56,200,255,0.5)' : 'rgba(47,123,255,0.12)';
        ctx.fillRect(rk.x + 3, rk.y + 4 + u * 8.5, rk.w - 6, 3);
      }
    }

    // packets
    for (const p of packets) {
      p.t += p.sp;
      if (p.t >= 1) Object.assign(p, newPacket(), { t: 0 });
      const a = nodes[p.e[0]], b = nodes[p.e[1]];
      const x = a.x + (b.x - a.x) * p.t, y = a.y + (b.y - a.y) * p.t;
      ctx.shadowColor = p.col; ctx.shadowBlur = 9;
      ctx.fillStyle = p.col;
      ctx.globalAlpha = 0.55;
      ctx.beginPath(); ctx.arc(x, y, 2.2, 0, 7); ctx.fill();
      ctx.globalAlpha = 1; ctx.shadowBlur = 0;
    }
  }

  addEventListener('resize', build);
  build();
  requestAnimationFrame(frame);
})();
