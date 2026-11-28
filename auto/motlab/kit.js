// Pustaka bantu untuk adegan buatan AI (engine motlab, canvas 2D).
const q = new URLSearchParams(location.search), S = parseFloat(q.get('scale') || '1');
const CFG = window.CFG || {};
const W = CFG.W || 1920, H = CFG.H || 1080, U = Math.min(W, H) / 1080;
const cv = document.getElementById('c'); cv.width = W * S; cv.height = H * S;
const ctx = cv.getContext('2d');
const FONT = 'Inter, "Noto Sans", Arial, sans-serif';
const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
const prog = (t, a, b) => clamp((t - a) / (b - a));
const ease = x => 1 - Math.pow(1 - clamp(x), 3);
const easeInOut = x => { x = clamp(x); return x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2; };
const backOut = x => { x = clamp(x); const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); };
const lerp = (a, b, p) => a + (b - a) * p;
const rand = seed => { let h = 2166136261; for (const c of String(seed)) { h ^= c.charCodeAt(0); h = Math.imul(h, 16777619); } h += h << 13; h ^= h >>> 7; h += h << 3; h ^= h >>> 17; h += h << 5; return ((h >>> 0) % 100000) / 100000; };

// Label penunjuk: titik berdenyut + garis + kotak teks.
function label(x, y, text, t, at, color = '#ffd34d', up = true) {
  const p = backOut(prog(t, at, at + .5)), o = prog(t, at, at + .25); if (o <= 0) return;
  const pulse = .5 + .5 * Math.sin(t * 6), dir = up ? -1 : 1, len = 90 * p;
  ctx.save(); ctx.globalAlpha = o; ctx.strokeStyle = color; ctx.fillStyle = color; ctx.lineWidth = 4;
  ctx.beginPath(); ctx.arc(x, y, 14 + pulse * 8, 0, Math.PI * 2); ctx.stroke();
  ctx.beginPath(); ctx.arc(x, y, 7, 0, Math.PI * 2); ctx.fill();
  ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x, y + dir * len); ctx.stroke();
  ctx.font = `800 36px ${FONT}`; const w = ctx.measureText(text).width + 52;
  ctx.translate(x, y + dir * len + (up ? -28 : 28)); ctx.scale(p, p);
  ctx.beginPath(); ctx.roundRect(-w / 2, -28, w, 56, 12); ctx.fill();
  ctx.fillStyle = '#1a1200'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(text, 0, 2);
  ctx.restore();
}

const CAP = CFG.cap || { bg: 'rgba(10,20,35,.78)', title: '#fff', sub: '#ffd88a', radius: 24, font: FONT };
const CLEAN = !!CFG.clean || q.get('clean') === '1';
const _load = src => { if (!src) return null; const im = new Image(); im.src = src; return im; };
const _photo = _load(CFG.img), _logo = _load(CFG.logo);

function _caption(t, total) {
  const title = CFG.title || '', sub = CFG.sub || ''; if (!title && !sub) return;
  const o = Math.min(prog(t, .27, .67), 1 - prog(t, total - .4, total)), dy = (1 - ease(prog(t, .27, .9))) * 30 * U;
  const F = CAP.font || FONT;
  ctx.save(); ctx.globalAlpha = o;
  ctx.font = `800 ${60 * U}px ${F}`; const w1 = title ? ctx.measureText(title).width : 0;
  ctx.font = `500 ${36 * U}px ${F}`; const w2 = sub ? ctx.measureText(sub).width : 0;
  const pad = 34 * U, bw = Math.min(W - 160 * U, Math.max(w1, w2) + pad * 2 + 10 * U), bh = (title ? 70 * U : 0) + (sub ? 50 * U : 0) + 30 * U;
  const x = 80 * U, y = 70 * U + dy, acc = CFG.accent || '#ffd34d';
  if (CAP.glow) { ctx.shadowColor = acc + '88'; ctx.shadowBlur = 30 * U; }
  else if (CAP.light) { ctx.shadowColor = 'rgba(0,0,0,.18)'; ctx.shadowBlur = 30 * U; ctx.shadowOffsetY = 10 * U; }
  ctx.fillStyle = CAP.bg; ctx.beginPath(); ctx.roundRect(x, y, bw, bh, (CAP.radius ?? 24) * U); ctx.fill();
  ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
  ctx.fillStyle = acc; ctx.fillRect(x, y + 6 * U, 10 * U, bh - 12 * U);
  ctx.textBaseline = 'top'; ctx.textAlign = 'left';
  if (title) { ctx.fillStyle = CAP.title; ctx.font = `800 ${60 * U}px ${F}`; ctx.fillText(title, x + pad + 10 * U, y + 18 * U); }
  if (sub) { ctx.fillStyle = CAP.sub; ctx.font = `500 ${36 * U}px ${F}`; ctx.fillText(sub, x + pad + 10 * U, y + (title ? 90 : 20) * U); }
  ctx.restore();
}

const _onAccent = hex => { const n = parseInt(String(hex).replace('#', '').slice(0, 6), 16); return (.299 * (n >> 16 & 255) + .587 * (n >> 8 & 255) + .114 * (n & 255)) / 255 > .55 ? '#111' : '#fff'; };

// Subtitle gaya TikTok/Reels: kata yang sedang diucapkan disorot warna aksen.
function _subs(t) {
  const cur = (CFG.subs || []).find(c => t >= c.s && t < c.e); if (!cur) return;
  const portrait = H > W, fs = (portrait ? 84 : 66) * U, gap = 16 * U, padX = 12 * U, lh = fs * 1.15;
  const maxW = portrait ? W * .86 : W * .72, acc = CFG.accent || '#ffd34d';
  const pop = .85 + .15 * backOut(Math.min(1, (t - cur.s) / .18));
  ctx.save(); ctx.font = `900 ${fs}px ${FONT}`; ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
  const words = cur.w.map(w => ({ txt: String(w[0]).toUpperCase(), s: w[1], wd: ctx.measureText(String(w[0]).toUpperCase()).width + padX * 2 }));
  const lines = [[]]; let lw = 0;
  for (const w of words) { if (lines.at(-1).length && lw + gap + w.wd > maxW) { lines.push([]); lw = 0; } lw += (lines.at(-1).length ? gap : 0) + w.wd; lines.at(-1).push(w); }
  let active = -1; words.forEach((w, i) => { if (t >= w.s) active = i; });
  const cy = portrait ? H * .7 + lh * lines.length / 2 : H - 120 * U - lh * lines.length / 2;
  ctx.globalAlpha = Math.min(1, (t - cur.s) / .08);
  ctx.translate(W / 2, cy); ctx.scale(pop, pop); ctx.translate(-W / 2, -cy);
  let idx = 0;
  lines.forEach((line, li) => {
    const tw = line.reduce((a, w) => a + w.wd, 0) + gap * (line.length - 1);
    let x = (W - tw) / 2; const y = cy - lh * lines.length / 2 + lh * (li + .5);
    for (const w of line) {
      const on = idx === active;
      ctx.save();
      if (on) {
        const k = backOut(Math.min(1, (t - w.s) / .15));
        ctx.translate(x + w.wd / 2, y); ctx.rotate(-2 * k * Math.PI / 180); ctx.scale(1 + .1 * k, 1 + .1 * k); ctx.translate(-(x + w.wd / 2), -y);
        ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 24 * U; ctx.shadowOffsetY = 8 * U;
        ctx.fillStyle = acc; ctx.beginPath(); ctx.roundRect(x, y - lh / 2, w.wd, lh, 14 * U); ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.fillStyle = _onAccent(acc); ctx.fillText(w.txt, x + padX, y + 2 * U);
      } else {
        ctx.lineJoin = 'round'; ctx.lineWidth = 14 * U; ctx.strokeStyle = '#000';
        ctx.shadowColor = 'rgba(0,0,0,.55)'; ctx.shadowBlur = 14 * U; ctx.shadowOffsetY = 5 * U;
        ctx.strokeText(w.txt, x + padX, y + 2 * U); ctx.shadowColor = 'transparent';
        ctx.fillStyle = idx < active ? '#fff' : 'rgba(255,255,255,.92)'; ctx.fillText(w.txt, x + padX, y + 2 * U);
      }
      ctx.restore(); x += w.wd + gap; idx++;
    }
  });
  ctx.restore();
}

// Foto dari pengguna: kartu berbingkai, muncul memantul lalu melayang pelan.
function _photoCard(t, total) {
  if (!_photo || !_photo.naturalWidth) return;
  const b = H > W ? { x: 140, y: 520, w: 800, h: 680 } : { x: 1010, y: 250, w: 830, h: 560 };
  const p = backOut(prog(t, .6, 1.2)), o = prog(t, .6, .85); if (o <= 0) return;
  const fl = Math.sin(t * 1.3) * 8 * U, pad = 12 * U, z = 1 + .08 * (t / total);
  ctx.save(); ctx.globalAlpha = o;
  ctx.translate(b.x + b.w / 2, b.y + b.h / 2 + fl); ctx.rotate(((1 - p) * -6 + 1.2) * Math.PI / 180); ctx.scale(.6 + .4 * p, .6 + .4 * p);
  ctx.shadowColor = 'rgba(0,0,0,.45)'; ctx.shadowBlur = 60 * U; ctx.shadowOffsetY = 24 * U;
  ctx.fillStyle = CFG.accent || '#ffd34d'; ctx.beginPath(); ctx.roundRect(-b.w / 2 - 4 * U, -b.h / 2 - 4 * U, b.w + 8 * U, b.h + 8 * U, 30 * U); ctx.fill();
  ctx.shadowColor = 'transparent';
  ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.roundRect(-b.w / 2, -b.h / 2, b.w, b.h, 26 * U); ctx.fill();
  const iw = b.w - pad * 2, ih = b.h - pad * 2;
  ctx.beginPath(); ctx.roundRect(-iw / 2, -ih / 2, iw, ih, 18 * U); ctx.clip();
  const s = Math.max(iw / _photo.naturalWidth, ih / _photo.naturalHeight) * z, dw = _photo.naturalWidth * s, dh = _photo.naturalHeight * s;
  ctx.drawImage(_photo, -dw / 2, -dh / 2, dw, dh);
  ctx.restore();
}

function _logoMark() {
  if (!_logo || !_logo.naturalWidth) return;
  const s = Math.min(220 * U / _logo.naturalWidth, 120 * U / _logo.naturalHeight), w = _logo.naturalWidth * s, h = _logo.naturalHeight * s;
  const x = H > W ? 50 * U : W - 50 * U - w, y = H > W ? H - 40 * U - h : 60 * U;
  ctx.save(); ctx.globalAlpha = .92; ctx.shadowColor = 'rgba(0,0,0,.45)'; ctx.shadowBlur = 10 * U; ctx.shadowOffsetY = 4 * U;
  ctx.drawImage(_logo, x, y, w, h); ctx.restore();
}

function _run(total) {
  window.TOTAL = total;
  window.renderAt = t => {
    ctx.setTransform(S, 0, 0, S, 0, 0); ctx.globalAlpha = 1; ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic';
    ctx.save(); render(t); ctx.restore();
    ctx.setTransform(S, 0, 0, S, 0, 0); ctx.globalAlpha = 1;
    _photoCard(t, total);
    if (!CLEAN) {
      _caption(t, total);
      if (CFG.subtitles) _subs(t);
      _logoMark();
      if (CFG.watermark) { ctx.save(); ctx.globalAlpha = .3; ctx.fillStyle = '#fff'; ctx.font = `700 ${38 * U}px ${FONT}`; ctx.textAlign = 'right'; ctx.textBaseline = 'bottom'; ctx.shadowColor = 'rgba(0,0,0,.5)'; ctx.shadowBlur = 6; ctx.fillText(CFG.watermark, W - 50 * U, H - 36 * U); ctx.restore(); }
    }
    const fade = Math.max(1 - prog(t, 0, .33), prog(t, total - .27, total) * .85);
    if (fade > 0) { ctx.globalAlpha = fade; ctx.fillStyle = '#05080f'; ctx.fillRect(0, 0, W, H); ctx.globalAlpha = 1; }
  };
  const imgs = [_photo, _logo].filter(Boolean).map(im => im.decode().catch(() => {}));
  window.ready = Promise.all([document.fonts.ready, ...imgs]).then(() => window.renderAt(parseFloat(q.get('t') || '0')));
}
