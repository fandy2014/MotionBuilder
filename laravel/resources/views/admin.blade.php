<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Dashboard Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<style>
  :root {
    --bg: #10161e; --surface: #19222d; --glass: rgba(255,255,255,.045); --stroke: rgba(255,255,255,.09); --stroke2: rgba(255,255,255,.16);
    --text: #f2f5fb; --muted: #bbc6d2; --dim: #a2afbf; --grid: rgba(255,255,255,.07);
    --s-ok: #72cdb4; --s-bad: #e76624; --a1: #8b5cf6;
    --grad: #a8e5d3;
  }
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--bg); color: var(--text); font: 14px/1.5 "Plus Jakarta Sans", Inter, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
  .wrap { max-width: 1120px; margin: 0 auto; padding: 0 16px 60px; }
  nav { display: flex; align-items: center; justify-content: space-between; padding: 20px 0; gap: 12px; flex-wrap: wrap; }
  .brand { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 18px; }
  .logo { width: 36px; height: 36px; border-radius: 12px; background: var(--grad); display: grid; place-items: center; }
  a.back { color: var(--muted); text-decoration: none; padding: 8px 14px; border: 1px solid var(--stroke); border-radius: 12px; }
  a.back:hover { color: var(--text); border-color: var(--stroke2); }
  h2 { font-size: 16px; margin: 0 0 12px; letter-spacing: -.01em; }
  .grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 14px; }
  .card { background: var(--surface); border: 1px solid var(--stroke); border-radius: 18px; padding: 18px; min-width: 0; }
  .c3 { grid-column: span 3; } .c4 { grid-column: span 4; } .c6 { grid-column: span 6; } .c8 { grid-column: span 8; } .c12 { grid-column: span 12; }
  @media (max-width: 900px) { .c3 { grid-column: span 6; } .c4, .c6, .c8 { grid-column: span 12; } }
  @media (max-width: 520px) { .c3 { grid-column: span 12; } }
  .stat .k { color: var(--muted); font-size: 12px; font-weight: 600; }
  .stat .v { font-size: 30px; font-weight: 800; letter-spacing: -.02em; margin-top: 2px; font-variant-numeric: tabular-nums; }
  .stat .s { color: var(--dim); font-size: 12px; }
  .legend { display: flex; gap: 16px; color: var(--muted); font-size: 12px; margin-bottom: 8px; }
  .legend span { display: inline-flex; align-items: center; gap: 6px; }
  .legend i { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }
  .chart { position: relative; }
  .chart svg { display: block; width: 100%; height: 240px; overflow: visible; }
  .chart text { fill: var(--muted); font: 11px "Plus Jakarta Sans", sans-serif; }
  .tip { position: absolute; pointer-events: none; background: #111827; border: 1px solid var(--stroke2); border-radius: 10px; padding: 8px 10px; font-size: 12px; white-space: nowrap; opacity: 0; transform: translate(-50%, -100%); transition: opacity .12s; z-index: 3; }
  .tip b { display: block; margin-bottom: 2px; }
  .tip .r { display: flex; align-items: center; gap: 6px; color: var(--muted); } .tip .r strong { color: var(--text); margin-left: auto; padding-left: 12px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th { text-align: left; color: var(--muted); font-weight: 600; font-size: 12px; padding: 6px 8px; border-bottom: 1px solid var(--stroke); }
  td { padding: 8px; border-bottom: 1px solid var(--stroke); vertical-align: top; }
  td.n, th.n { text-align: right; font-variant-numeric: tabular-nums; }
  .tbl { overflow-x: auto; }
  .bars { display: flex; flex-direction: column; gap: 8px; }
  .hb { display: grid; grid-template-columns: 110px 1fr 40px; gap: 8px; align-items: center; font-size: 13px; }
  .hb .t { height: 10px; border-radius: 0 4px 4px 0; background: var(--s-ok); }
  .hb .n { text-align: right; color: var(--muted); font-variant-numeric: tabular-nums; }
  input, select, textarea { width: 100%; background: rgba(0,0,0,.3); color: var(--text); border: 1px solid var(--stroke); border-radius: 10px; padding: 9px 11px; font: inherit; outline: 0; }
  input:focus, textarea:focus { border-color: rgba(139,92,246,.6); }
  label.f { display: block; color: var(--muted); font-size: 12px; font-weight: 600; margin: 10px 0 4px; }
  .row { display: flex; gap: 8px; align-items: flex-end; flex-wrap: wrap; }
  .row > div { flex: 1; min-width: 110px; }
  button { background: rgba(255,255,255,.06); color: var(--text); border: 1px solid var(--stroke); border-radius: 10px; padding: 9px 14px; font: inherit; font-weight: 600; cursor: pointer; }
  button:hover { border-color: var(--stroke2); }
  button.p { background: var(--grad); border-color: transparent; }
  button.sm { padding: 5px 9px; font-size: 12px; }
  .code { font-family: ui-monospace, monospace; font-weight: 700; letter-spacing: .03em; }
  .muted { color: var(--muted); } .dim { color: var(--dim); }
  .badge { font-size: 11px; padding: 2px 7px; border-radius: 6px; border: 1px solid var(--stroke); color: var(--muted); }
  .badge.off { color: var(--s-bad); border-color: rgba(231,102,36,.4); }
  .newcodes { margin-top: 12px; padding: 12px; background: rgba(51,140,237,.08); border: 1px solid rgba(51,140,237,.3); border-radius: 12px; display: none; }
  .newcodes pre { margin: 6px 0 8px; white-space: pre-wrap; font: 13px/1.6 ui-monospace, monospace; }
  .err { color: #fdba74; }
  details summary { cursor: pointer; color: var(--muted); font-size: 12px; margin-top: 10px; }
  #toast { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: #111827; border: 1px solid var(--stroke2); padding: 10px 16px; border-radius: 12px; opacity: 0; transition: .2s; pointer-events: none; }
  #toast.show { opacity: 1; }
  :root { color-scheme: dark; }
  nav { border-bottom:1px solid var(--stroke2); }
  .overview { display:flex; flex-wrap:wrap; gap:8px 24px; align-items:end; justify-content:space-between; padding:30px 0 20px; }
  .overview p { margin:0; color:var(--grad); text-transform:uppercase; font-size:12px; font-weight:700; letter-spacing:.12em; }
  h1 { margin:4px 0 0; line-height:1.15; letter-spacing:-.045em; font-size:clamp(28px,4vw,42px); }
  #tiles { gap:1px; background:var(--stroke2); border:1px solid var(--stroke2); border-radius:14px; overflow:hidden; }
  .stat { border:0; border-radius:0; overflow-wrap:anywhere; }
  .stat .v { font-size:clamp(20px,2.5vw,28px); }
  .stat:first-child { background:#1a3334; }
  button.p { color:#102d26; } button:hover { background-color:#263443; } button.p:hover { background:#bdf2df; }
  :is(input,button,textarea,summary,a):focus-visible { outline:3px solid var(--grad); outline-offset:2px; }
  @media(max-width:600px) {
    #tiles .c3 { grid-column:span 6; padding:14px; }
    .card { padding:15px; }
    button, button.sm, input, a.back { min-height:44px; }
    .overview { padding-top:22px; }
  }
</style>
@include('http')
</head>
<body>
<div class="wrap">
  <nav>
    <div class="brand"><div class="logo"><svg width="16" height="16" viewBox="0 0 24 24" fill="#13342e"><path d="M8 5v14l11-7z"/></svg></div>Studio Animasi</div>
    <div class="row" style="align-items:center"><a class="back" href="/admin/members">Kelola member</a><form method="post" action="/logout">@csrf <button>Keluar</button></form><a class="back" href="/studio">← Studio</a></div>
  </nav>

  <main><div class="overview"><div><p>Administrasi studio</p><h1>Ringkasan produksi</h1></div><span class="muted" id="live"></span></div>
  <div class="grid" id="tiles"></div>

  <div class="grid" style="margin-top:14px">
    <div class="card c8">
      <h2>Produksi video · 14 hari terakhir</h2>
      <div class="legend"><span><i style="background:var(--s-ok)"></i>✓ Berhasil</span><span><i style="background:var(--s-bad)"></i>× Gagal</span></div>
      <div class="chart" id="chart"><div class="tip" id="tip"></div></div>
      <details><summary>Lihat sebagai tabel</summary><div class="tbl"><table id="dayTable"></table></div></details>
    </div>
    <div class="card c4">
      <h2>Pemakaian</h2>
      <div class="muted" style="font-size:12px;margin-bottom:6px">Engine</div><div class="bars" id="byEngine"></div>
      <div class="muted" style="font-size:12px;margin:14px 0 6px">Model AI</div><div class="bars" id="byProvider"></div>
      <div class="muted" style="font-size:12px;margin:14px 0 6px">Gaya visual</div><div class="bars" id="byStyle"></div>
    </div>

    <div class="card c6">
      <h2>Pengguna teratas</h2>
      <div class="tbl"><table id="users"></table></div>
    </div>
    <div class="card c6">
      <h2>Kegagalan terbaru</h2>
      <div class="tbl"><table id="fails"></table></div>
    </div>

    <div class="card c4" id="quotaSettings">
      <h2>Pengaturan</h2>
      <label class="f" for="quotaMode">Pembuatan video</label>
      <select id="quotaMode" disabled><option value="unlimited">Tanpa batas</option><option value="metered">Gunakan kuota akun</option></select>
      <div id="quotaFields" hidden>
        <label class="f" for="freeLimit">Kuota gratis per akun</label>
        <input type="number" id="freeLimit" min="0" max="1000" />
        <label class="f" for="buyText">Petunjuk pembelian saat kuota habis</label>
        <textarea id="buyText" rows="4" maxlength="300" placeholder="Contoh: Beli voucher lewat WhatsApp https://wa.me/62xxx — 10 video Rp25.000"></textarea>
      </div>
      <button class="p" id="saveCfg" style="margin-top:10px" disabled>Simpan</button>
    </div>
    <div class="card c8">
      <h2>Voucher</h2>
      <div class="row">
        <div><label class="f" for="vVideos">Video per kode</label><input type="number" id="vVideos" value="5" min="1" /></div>
        <div><label class="f" for="vMax">Bisa dipakai (akun)</label><input type="number" id="vMax" value="1" min="1" /></div>
        <div><label class="f" for="vCount">Jumlah kode</label><input type="number" id="vCount" value="1" min="1" max="200" /></div>
        <div><label class="f" for="vPrefix">Awalan</label><input type="text" id="vPrefix" value="VID" maxlength="8" /></div>
      </div>
      <label class="f" for="vNote">Catatan (opsional, mis. nama pembeli)</label>
      <div class="row"><div><input type="text" id="vNote" maxlength="100" /></div><button class="p" id="vMake">Buat kode</button></div>
      <div class="newcodes" id="newCodes"><b>Kode baru:</b><pre id="newCodesList"></pre><button class="sm" id="copyCodes">Salin semua</button></div>
      <div class="tbl" style="margin-top:14px"><table id="vouchers"></table></div>
    </div>
  </div>
</main></div>
<div id="toast" role="status"></div>

<script>
const $ = (s) => document.querySelector(s);
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const toast = (m) => { const t = $("#toast"); t.textContent = m; t.classList.add("show"); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove("show"), 2800); };
const num = (n) => Number(n || 0).toLocaleString("id-ID");
const api = async (u, opt) => { const r = await studioFetch(u, { headers: { "Content-Type": "application/json" }, ...opt }); const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || r.statusText); return j; };
const fmtDay = (d) => new Date(d + "T00:00:00").toLocaleDateString("id-ID", { day: "numeric", month: "short" });
const ago = (t) => { const m = (Date.now() - t) / 60000; return m < 60 ? `${Math.round(m)} mnt lalu` : m < 1440 ? `${Math.round(m / 60)} jam lalu` : `${Math.round(m / 1440)} hari lalu`; };

function tiles(s) {
  const t = s.totals, q = s.queue;
  const rate = t.all ? Math.round((t.ok / t.all) * 100) : 0;
  const items = [
    ["Video berhasil", num(t.ok), `${rate}% dari ${num(t.all)} percobaan`],
    ["Hari ini", num(t.today), `${num(t.failed)} gagal sepanjang waktu`],
    ["Pengguna", num(t.users), "akun member terdaftar"],
    ["Antrean sekarang", q.running ? "1 berjalan" : "Kosong", `${q.waiting} menunggu · ${q.review} perlu diperiksa`],
    ["Rata-rata proses", t.avgMin ? `${t.avgMin.toFixed(1)} mnt` : "–", "dari mulai sampai selesai"],
    ["Total durasi video", t.seconds >= 60 ? `${Math.round(t.seconds / 60)} mnt` : `${Math.round(t.seconds)} dtk`, `${num(Math.round(t.seconds))} detik`],
    ["Token AI", t.tokens > 1e6 ? (t.tokens / 1e6).toFixed(1) + " jt" : num(t.tokens), "masuk + keluar"],
    ["Sedang diproses", q.running ? esc(q.running.title).slice(0, 26) : "–", q.running ? esc(q.running.stage) : "tidak ada"],
  ];
  $("#tiles").innerHTML = items.map(([k, v, s2]) => `<div class="card c3 stat"><div class="k">${k}</div><div class="v">${v}</div><div class="s">${s2}</div></div>`).join("");
}

function chart(days) {
  const el = $("#chart"), W = el.clientWidth || 700, H = 240, pl = 30, pr = 6, pt = 12, pb = 26;
  const max = Math.max(4, ...days.map((d) => d.selesai + d.gagal));
  const step = Math.ceil(max / 4), top = step * 4;
  const iw = W - pl - pr, ih = H - pt - pb, bw = Math.min(34, (iw / days.length) * 0.62), gap = 2;
  const y = (v) => pt + ih - (v / top) * ih;
  const r = 4;
  const topRounded = (x, y0, w, h) => h <= 0 ? "" : h <= r ? `<rect x="${x}" y="${y0}" width="${w}" height="${h}" />` :
    `<path d="M${x},${y0 + h} V${y0 + r} Q${x},${y0} ${x + r},${y0} H${x + w - r} Q${x + w},${y0} ${x + w},${y0 + r} V${y0 + h} Z" />`;
  let g = "";
  for (let k = 0; k <= 4; k++) g += `<line x1="${pl}" x2="${W - pr}" y1="${y(k * step)}" y2="${y(k * step)}" stroke="var(--grid)" /><text x="${pl - 8}" y="${y(k * step) + 4}" text-anchor="end">${k * step}</text>`;
  days.forEach((d, i) => {
    const cx = pl + (iw / days.length) * (i + 0.5), x = cx - bw / 2;
    const hOk = (d.selesai / top) * ih, hBad = (d.gagal / top) * ih;
    const yOk = pt + ih - hOk;
    // bawah: berhasil, atas: gagal; celah 2px di antara segmen
    if (d.selesai) g += `<g fill="var(--s-ok)">${d.gagal ? `<rect x="${x}" y="${yOk}" width="${bw}" height="${hOk}" />` : topRounded(x, yOk, bw, hOk)}</g>`;
    if (d.gagal) g += `<g fill="var(--s-bad)">${topRounded(x, yOk - hBad - (d.selesai ? gap : 0), bw, hBad)}</g>`;
    if (i % 2 === (days.length - 1) % 2) g += `<text x="${cx}" y="${H - 8}" text-anchor="middle">${fmtDay(d.day)}</text>`;
    g += `<rect class="hit" data-i="${i}" x="${cx - iw / days.length / 2}" y="${pt}" width="${iw / days.length}" height="${ih}" fill="transparent" />`;
  });
  g += `<line x1="${pl}" x2="${W - pr}" y1="${pt + ih}" y2="${pt + ih}" stroke="var(--stroke2)" />`;
  el.querySelector("svg")?.remove();
  el.insertAdjacentHTML("afterbegin", `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Grafik video berhasil dan gagal per hari">${g}</svg>`);
  const tip = $("#tip");
  el.querySelectorAll(".hit").forEach((h) => {
    h.onmouseenter = () => { const d = days[+h.dataset.i]; const b = h.getBBox();
      tip.innerHTML = `<b>${fmtDay(d.day)}</b><div class="r"><i style="width:8px;height:8px;border-radius:2px;background:var(--s-ok)"></i>✓ Berhasil<strong>${d.selesai}</strong></div><div class="r"><i style="width:8px;height:8px;border-radius:2px;background:var(--s-bad)"></i>× Gagal<strong>${d.gagal}</strong></div>`;
      const sx = el.clientWidth / W; tip.style.left = `${(b.x + b.width / 2) * sx}px`; tip.style.top = `${Math.max(10, y(d.selesai + d.gagal) - 8) * sx}px`; tip.style.opacity = 1; h.setAttribute("fill", "rgba(255,255,255,.04)"); };
    h.onmouseleave = () => { tip.style.opacity = 0; h.setAttribute("fill", "transparent"); };
  });
  $("#dayTable").innerHTML = `<tr><th>Tanggal</th><th class="n">Berhasil</th><th class="n">Gagal</th></tr>` + [...days].reverse().map((d) => `<tr><td>${fmtDay(d.day)}</td><td class="n">${d.selesai}</td><td class="n">${d.gagal}</td></tr>`).join("");
}

const hbars = (sel, list, names = {}) => {
  const max = Math.max(1, ...list.map((x) => x[1]));
  $(sel).innerHTML = list.length ? list.map(([k, n]) => `<div class="hb"><span>${esc(names[k] || k)}</span><div class="t" style="width:${Math.max(2, (n / max) * 100)}%"></div><span class="n">${n}</span></div>`).join("") : `<span class="dim">Belum ada data</span>`;
};

async function load() {
  try {
    const s = await api("/api/admin/stats");
    tiles(s); chart(s.days);
    hbars("#byEngine", s.byEngine); hbars("#byProvider", s.byProvider, { claude: "Claude", codex: "Codex" });
    hbars("#byStyle", s.byStyle, { auto: "Otomatis", tech: "Teknologi", edukasi: "Edukasi", minimalis: "Minimalis", koran: "Koran", "-": "(lama)" });
    $("#users").innerHTML = s.top.length ? `<tr><th>Member</th><th>Email</th><th class="n">Berhasil</th><th class="n">Gagal</th><th class="n">Bonus</th><th>Terakhir</th></tr>` + s.top.map((u) => `<tr><td class="code">${esc(u.name || "–")}</td><td class="muted">${esc(u.email)}</td><td class="n">${u.videos}</td><td class="n">${u.failed}</td><td class="n">${u.bonus || "–"}</td><td class="muted">${ago(u.last)}</td></tr>`).join("") : `<tr><td class="dim">Belum ada pengguna</td></tr>`;
    $("#fails").innerHTML = s.failures.length ? `<tr><th>Video</th><th>Kesalahan</th><th>Waktu</th></tr>` + s.failures.map((f) => `<tr><td>${esc(f.title || f.id)}<div class="dim" style="font-size:11px">${esc(f.engine)} · ${esc(f.provider)}</div></td><td class="err">${esc(f.error || "–")}</td><td class="muted" style="white-space:nowrap">${ago(f.finished)}</td></tr>`).join("") : `<tr><td class="dim">Tidak ada kegagalan terbaru</td></tr>`;
    if (!$("#quotaSettings").dataset.dirty) {
      $("#quotaMode").value = s.config.videoQuotaEnabled ? "metered" : "unlimited";
      $("#quotaFields").hidden = !s.config.videoQuotaEnabled;
      $("#freeLimit").value = s.config.freeLimit;
      $("#buyText").value = s.config.buyText;
      $("#quotaMode").disabled = $("#saveCfg").disabled = false;
    }
    $("#live").textContent = `Diperbarui ${new Date().toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" })}`;
  } catch (e) { toast("Gagal memuat: " + e.message); }
}
async function loadVouchers() {
  const list = await api("/api/admin/vouchers");
  $("#vouchers").innerHTML = list.length ? `<tr><th>Kode</th><th class="n">Video</th><th class="n">Dipakai</th><th>Catatan</th><th></th></tr>` + list.map((v) => `<tr><td class="code">${esc(v.code)} ${v.disabled ? '<span class="badge off">nonaktif</span>' : v.used >= v.maxUses ? '<span class="badge">habis</span>' : ""}</td><td class="n">${v.videos}</td><td class="n">${v.used}/${v.maxUses}</td><td class="muted">${esc(v.note)}</td><td style="white-space:nowrap;text-align:right"><button class="sm" data-copy="${esc(v.code)}">Salin</button> <button class="sm" data-toggle="${esc(v.code)}">${v.disabled ? "Aktifkan" : "Nonaktifkan"}</button> <button class="sm" data-del="${esc(v.code)}">Hapus</button></td></tr>`).join("") : `<tr><td class="dim">Belum ada voucher</td></tr>`;
}
$("#quotaSettings").oninput = () => { $("#quotaSettings").dataset.dirty = 1; };
$("#quotaMode").onchange = () => { $("#quotaFields").hidden = $("#quotaMode").value !== "metered"; };
$("#saveCfg").onclick = async () => {
  const videoQuotaEnabled = $("#quotaMode").value === "metered";
  const settings = videoQuotaEnabled ? { videoQuotaEnabled, freeLimit: $("#freeLimit").value, buyText: $("#buyText").value } : { videoQuotaEnabled };
  try { await api("/api/admin/config", { method: "POST", body: JSON.stringify(settings) }); delete $("#quotaSettings").dataset.dirty; toast("✓ Pengaturan disimpan"); load(); }
  catch (e) { toast(e.message); }
};
$("#vMake").onclick = async () => {
  try {
    const r = await api("/api/admin/vouchers", { method: "POST", body: JSON.stringify({ videos: $("#vVideos").value, maxUses: $("#vMax").value, count: $("#vCount").value, prefix: $("#vPrefix").value, note: $("#vNote").value }) });
    $("#newCodesList").textContent = r.codes.join("\n"); $("#newCodes").style.display = "block"; toast(`✓ ${r.codes.length} kode dibuat`); loadVouchers();
  } catch (e) { toast(e.message); }
};
const copy = async (t) => { try { await navigator.clipboard.writeText(t); toast("✓ Disalin"); } catch { prompt("Salin:", t); } };
$("#copyCodes").onclick = () => copy($("#newCodesList").textContent);
$("#vouchers").onclick = async (e) => {
  const c = e.target.closest("[data-copy]"), t = e.target.closest("[data-toggle]"), d = e.target.closest("[data-del]");
  if (c) copy(c.dataset.copy);
  if (t) { await api(`/api/admin/vouchers/${encodeURIComponent(t.dataset.toggle)}/toggle`, { method: "POST" }); loadVouchers(); }
  if (d && confirm(`Hapus voucher ${d.dataset.del}? Kuota yang sudah ditukar tetap ada.`)) { await api(`/api/admin/vouchers/${encodeURIComponent(d.dataset.del)}`, { method: "DELETE" }); loadVouchers(); }
};
let resizeT; window.addEventListener("resize", () => { clearTimeout(resizeT); resizeT = setTimeout(load, 200); });
load(); loadVouchers(); setInterval(load, 15000);
</script>
</body>
</html>
