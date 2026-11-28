<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Pembuat Video Penjelasan</title>
<style>
  :root {
    --bg: #0b1220; --panel: #121b2e; --panel2: #18233a; --line: #26344f;
    --text: #e8eef7; --muted: #8fa1bd; --accent: #ffc83d; --danger: #ff6b6b; --ok: #3ddc84;
  }
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--bg); color: var(--text); font: 15px/1.45 Inter, system-ui, sans-serif; }
  header { position: sticky; top: 0; z-index: 5; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
    padding: 12px 20px; background: #0e1628ee; backdrop-filter: blur(6px); border-bottom: 1px solid var(--line); }
  header h1 { font-size: 18px; margin: 0 12px 0 0; white-space: nowrap; }
  header h1 span { color: var(--accent); }
  input, select, textarea, button { font: inherit; color: inherit; }
  input[type=text], input[type=number], select, textarea {
    background: var(--panel2); border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; width: 100%; }
  textarea { resize: vertical; min-height: 84px; }
  input:focus, select:focus, textarea:focus { outline: 2px solid var(--accent); outline-offset: -1px; }
  button { background: var(--panel2); border: 1px solid var(--line); border-radius: 8px; padding: 8px 12px; cursor: pointer; white-space: nowrap; }
  button:hover { border-color: var(--accent); }
  button.primary { background: var(--accent); color: #1a1300; border-color: var(--accent); font-weight: 700; }
  button.danger:hover { border-color: var(--danger); color: var(--danger); }
  button.small { padding: 4px 8px; font-size: 13px; }
  button:disabled { opacity: .5; cursor: default; }
  #projName { max-width: 320px; font-weight: 600; }
  .layout { display: grid; grid-template-columns: 340px 1fr; gap: 20px; padding: 20px; max-width: 1500px; margin: 0 auto; }
  @media (max-width: 900px) { .layout { grid-template-columns: 1fr; padding: 12px; } }
  aside { display: flex; flex-direction: column; gap: 16px; }
  .box { background: var(--panel); border: 1px solid var(--line); border-radius: 14px; padding: 16px; }
  .box h2 { font-size: 14px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); margin: 0 0 12px; }
  .field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 10px; }
  .field > span { font-size: 13px; color: var(--muted); }
  .row { display: flex; gap: 8px; align-items: center; }
  .row > * { flex: 1; }
  .range { display: flex; gap: 8px; align-items: center; }
  .range input { flex: 1; accent-color: var(--accent); }
  .range output { width: 40px; text-align: right; color: var(--muted); }
  .check { display: flex; gap: 8px; align-items: center; margin-bottom: 10px; }
  .scenes { display: flex; flex-direction: column; gap: 16px; }
  .scene { background: var(--panel); border: 1px solid var(--line); border-radius: 14px; overflow: hidden; }
  .scene-head { display: flex; gap: 8px; align-items: center; padding: 10px 14px; background: var(--panel2); border-bottom: 1px solid var(--line); flex-wrap: wrap; }
  .scene-head b { font-size: 15px; margin-right: 4px; }
  .scene-head select { width: auto; }
  .scene-head .sp { flex: 1; }
  .scene-body { display: grid; grid-template-columns: 360px 1fr; gap: 16px; padding: 14px; }
  @media (max-width: 1100px) { .scene-body { grid-template-columns: 1fr; } }
  .thumb { position: relative; background: #060c16 repeating-conic-gradient(#0f192b 0 25%, #0b1424 0 50%) 0 0/20px 20px;
    border: 1px dashed var(--line); border-radius: 10px; overflow: hidden; cursor: crosshair; user-select: none; }
  .thumb.r169 { aspect-ratio: 16/9; } .thumb.r916 { aspect-ratio: 9/16; max-height: 520px; margin: 0 auto; }
  .thumb img { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; }
  .thumb .empty { position: absolute; inset: 0; display: grid; place-items: center; color: var(--muted); text-align: center; padding: 10px; font-size: 13px; pointer-events: none; }
  .marker { position: absolute; transform: translate(-50%, -50%); pointer-events: none; }
  .marker.focus { width: 26px; height: 26px; border: 3px solid #4cc3ff; border-radius: 50%; box-shadow: 0 0 0 2px #0008; }
  .marker.label { background: var(--accent); color: #1a1300; font-size: 11px; font-weight: 700; padding: 2px 6px; border-radius: 6px; transform: translate(-50%, -130%); white-space: nowrap; box-shadow: 0 2px 6px #0008; }
  .marker.dot { width: 10px; height: 10px; background: var(--accent); border-radius: 50%; }
  .thumb.placing { outline: 3px solid var(--accent); }
  .hint { font-size: 12px; color: var(--muted); margin-top: 6px; }
  .mini { display: grid; gap: 6px; }
  .mini-row { display: grid; gap: 6px; align-items: center; }
  .labels .mini-row { grid-template-columns: 1fr 70px auto auto; }
  .cards .mini-row { grid-template-columns: 60px 1fr 1.6fr auto; }
  .sub { margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--line); }
  .sub h3 { font-size: 13px; margin: 0 0 8px; color: var(--muted); font-weight: 600; }
  .narr-meta { display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); margin-top: 4px; gap: 8px; align-items: center; }
  .add-scene { display: flex; gap: 10px; flex-wrap: wrap; }
  .job { padding: 10px 0; border-bottom: 1px solid var(--line); font-size: 13px; }
  .job:last-child { border-bottom: 0; }
  .job .t { display: flex; justify-content: space-between; gap: 8px; }
  .bar { height: 6px; background: var(--panel2); border-radius: 3px; margin: 6px 0; overflow: hidden; }
  .bar i { display: block; height: 100%; background: var(--accent); }
  .st-selesai { color: var(--ok); } .st-gagal { color: var(--danger); }
  .job a { color: var(--accent); }
  .muted { color: var(--muted); font-size: 13px; }
  .modal { position: fixed; inset: 0; background: #000a; display: none; place-items: center; z-index: 10; }
  .modal.open { display: grid; }
  .modal .box { width: min(520px, 92vw); max-height: 80vh; overflow: auto; }
  .proj { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 8px 0; border-bottom: 1px solid var(--line); }
  #toast { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: var(--panel2); border: 1px solid var(--accent);
    padding: 10px 16px; border-radius: 10px; opacity: 0; transition: opacity .2s; pointer-events: none; z-index: 20; }
  #toast.show { opacity: 1; }
  .total { font-size: 13px; color: var(--muted); }
</style>
@include('http')
</head>
<body>
<header>
  <a href="/studio" style="color:inherit">← Studio</a>
  <h1>🎬 Pembuat <span>Video Penjelasan</span></h1>
  <input type="text" id="projName" placeholder="Nama proyek" />
  <button id="btnNew">Baru</button>
  <button id="btnOpen">Buka…</button>
  <button id="btnSave">💾 Simpan</button>
  <button id="btnSample">Muat contoh</button>
</header>

<div class="layout">
  <aside>
    <div class="box">
      <h2>Pengaturan video</h2>
      <div class="field"><span>Rasio</span>
        <select data-p="ratio"><option value="16:9">16:9 — YouTube (1920×1080)</option><option value="9:16">9:16 — Reels/TikTok/Shorts (1080×1920)</option></select></div>
      <div class="field"><span>Suara narator</span>
        <select data-p="voice"><option value="id-ID-ArdiNeural">Pria (Ardi)</option><option value="id-ID-GadisNeural">Wanita (Gadis)</option></select></div>
      <div class="field"><span>Kecepatan bicara</span>
        <select data-p="rate"><option value="-10%">Lambat</option><option value="+0%">Normal</option><option value="+10%">Agak cepat</option><option value="+20%">Cepat</option></select></div>
      <div class="row">
        <div class="field"><span>Warna aksen</span><input type="color" data-p="accent" style="height:38px;padding:2px" /></div>
        <div class="field"><span>Watermark</span><input type="text" data-p="watermark" placeholder="opsional" /></div>
      </div>
    </div>
    <div class="box">
      <h2>Suara</h2>
      <div class="field"><span>Volume narasi</span><div class="range"><input type="range" min="0" max="1" step="0.05" data-p="narrationVolume" /><output></output></div></div>
      <div class="field"><span>Volume efek suara</span><div class="range"><input type="range" min="0" max="1" step="0.05" data-p="sfxVolume" /><output></output></div></div>
      <label class="check"><input type="checkbox" data-p="musicOn" /> Musik latar</label>
      <div class="field"><span>Volume musik</span><div class="range"><input type="range" min="0" max="1" step="0.05" data-p="musicVolume" /><output></output></div></div>
      <label class="check"><input type="checkbox" data-p="whooshOn" /> Suara "whoosh" antar adegan</label>
    </div>
    <div class="box">
      <h2>Render</h2>
      <div class="total" id="total"></div>
      <div class="row" style="margin-top:10px">
        <button id="btnDraft" title="Setengah resolusi, lebih cepat untuk mengecek">⚡ Draft cepat</button>
        <button id="btnRender" class="primary">🎬 Render final</button>
      </div>
      <p class="muted">Render berjalan di server; Anda boleh menutup halaman. Video ±1 menit butuh sekitar 2–4 menit.</p>
      <div id="jobs"></div>
    </div>
  </aside>

  <main>
    <div class="scenes" id="scenes"></div>
    <div class="box add-scene" style="margin-top:16px">
      <button data-add="judul">+ Adegan judul</button>
      <button data-add="gambar">+ Adegan gambar</button>
      <button data-add="kartu">+ Adegan kartu</button>
    </div>
  </main>
</div>

<div class="modal" id="openModal"><div class="box"><h2>Buka proyek</h2><div id="projList"></div><div style="margin-top:12px;text-align:right"><button id="closeOpen">Tutup</button></div></div></div>
<div id="toast"></div>
<input type="file" id="filePick" accept="image/png,image/jpeg,image/webp,image/gif" hidden />

<script>
const $ = (s, el = document) => el.querySelector(s);
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const toast = (m) => { const t = $("#toast"); t.textContent = m; t.classList.add("show"); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove("show"), 2600); };
const api = async (url, opt = {}) => {
  const r = await studioFetch(url, { headers: opt.body && !(opt.body instanceof FormData) ? { "Content-Type": "application/json" } : {}, ...opt });
  const j = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(j.error || r.statusText);
  return j;
};

let SFX = { ambient: [{ url: "", label: "— tanpa —" }], hits: [{ url: "", label: "— tanpa —" }] };
const CAMS = [["zoom-in", "Zoom masuk ke titik fokus"], ["zoom-out", "Zoom keluar dari titik fokus"], ["pan-left", "Geser ke kiri"], ["pan-right", "Geser ke kanan"], ["pan-up", "Geser ke atas"], ["pan-down", "Geser ke bawah"], ["diam", "Diam (gerak halus)"]];

const newScene = (type) => ({
  type, title: type === "judul" ? "Judul video" : type === "kartu" ? "Mengapa?" : "", subtitle: "", narration: "", image: "",
  camera: type === "kartu" ? "diam" : "zoom-in", focusX: 0.5, focusY: 0.5, labels: [],
  cards: type === "kartu" ? [{ icon: "💡", title: "", text: "" }] : [], sfx: "", hit: "", captionPos: "atas", minDuration: 0,
});
const defaults = () => ({
  name: "Proyek baru", ratio: "16:9", voice: "id-ID-ArdiNeural", rate: "+0%", accent: "#ffd34d", watermark: "",
  narrationVolume: 0.55, sfxVolume: 0.8, musicOn: true, musicVolume: 0.3, whooshOn: true, scenes: [newScene("judul"), newScene("gambar")],
});

let P = defaults();
try { const d = JSON.parse(localStorage.getItem(accountKey + "draft")); if (d && d.scenes) { if (d.watermark === "nurhasaid_") d.watermark = ""; P = { ...defaults(), ...d }; } } catch {}
const persist = () => { try { localStorage.setItem(accountKey + "draft", JSON.stringify(P)); } catch {} updateTotal(); };

// ---------- Pengaturan proyek ----------
const bindSettings = () => {
  $("#projName").value = P.name;
  document.querySelectorAll("[data-p]").forEach((el) => {
    const k = el.dataset.p;
    if (el.type === "checkbox") el.checked = !!P[k]; else el.value = P[k];
    const out = el.parentElement.querySelector("output");
    if (out) out.textContent = Math.round(P[k] * 100) + "%";
  });
};
document.querySelectorAll("[data-p]").forEach((el) => {
  el.addEventListener("input", () => {
    const k = el.dataset.p;
    P[k] = el.type === "checkbox" ? el.checked : el.type === "range" ? +el.value : el.value;
    const out = el.parentElement.querySelector("output");
    if (out) out.textContent = Math.round(P[k] * 100) + "%";
    if (k === "ratio") renderScenes();
    persist();
  });
});
$("#projName").addEventListener("input", (e) => { P.name = e.target.value; persist(); });

// ---------- Adegan ----------
let placing = null; // {i, kind: 'focus'|'label', li}
const typeName = { judul: "Judul", gambar: "Gambar", kartu: "Kartu" };

const sceneHTML = (s, i) => {
  const ratioCls = P.ratio === "9:16" ? "r916" : "r169";
  const markers = [
    s.type !== "kartu" ? `<div class="marker focus" style="left:${s.focusX * 100}%;top:${s.focusY * 100}%" title="Titik fokus"></div>` : "",
    ...(s.type === "gambar" ? s.labels.map((l) => `<div class="marker dot" style="left:${l.x * 100}%;top:${l.y * 100}%"></div><div class="marker label" style="left:${l.x * 100}%;top:${l.y * 100}%">${esc(l.text || "label")}</div>`) : []),
  ].join("");
  const opts = (list, val) => list.map((o) => `<option value="${esc(o.url)}" ${o.url === val ? "selected" : ""}>${esc(o.label)}</option>`).join("");
  return `
  <div class="scene" data-i="${i}">
    <div class="scene-head">
      <b>Adegan ${i + 1}</b>
      <select data-f="type">${Object.entries(typeName).map(([k, v]) => `<option value="${k}" ${k === s.type ? "selected" : ""}>${v}</option>`).join("")}</select>
      <span class="sp"></span>
      <button class="small" data-act="up" ${i === 0 ? "disabled" : ""} title="Naik">↑</button>
      <button class="small" data-act="down" ${i === P.scenes.length - 1 ? "disabled" : ""} title="Turun">↓</button>
      <button class="small" data-act="dup" title="Duplikat">⧉</button>
      <button class="small danger" data-act="del" title="Hapus">✕</button>
    </div>
    <div class="scene-body">
      <div>
        <div class="thumb ${ratioCls} ${placing && placing.i === i ? "placing" : ""}" data-thumb>
          ${s.image ? `<img src="${esc(s.image)}" alt="" />` : `<div class="empty">Belum ada gambar.<br/>Tanpa gambar, latar memakai gradasi warna aksen.</div>`}
          ${markers}
        </div>
        <div class="row" style="margin-top:8px">
          <button class="small" data-act="upload">🖼️ ${s.image ? "Ganti" : "Unggah"} gambar</button>
          ${s.image ? `<button class="small danger" data-act="rmimg">Hapus gambar</button>` : ""}
        </div>
        <div class="hint">${placing && placing.i === i ? "👉 Klik pada gambar untuk menentukan posisi…" : s.type === "kartu" ? "Gambar dipakai sebagai latar (digelapkan)." : "Klik gambar untuk memindah titik fokus kamera (lingkaran biru)."}</div>
        ${s.type !== "kartu" ? `<div class="field" style="margin-top:8px"><span>Gerakan kamera</span><select data-f="camera">${CAMS.map(([k, v]) => `<option value="${k}" ${k === s.camera ? "selected" : ""}>${v}</option>`).join("")}</select></div>` : ""}
      </div>
      <div>
        <div class="row">
          <div class="field"><span>${s.type === "gambar" ? "Judul caption" : "Judul"}</span><input type="text" data-f="title" value="${esc(s.title)}" /></div>
          <div class="field"><span>${s.type === "gambar" ? "Keterangan caption" : "Subjudul"}</span><input type="text" data-f="subtitle" value="${esc(s.subtitle)}" /></div>
        </div>
        <div class="field"><span>Narasi (dibacakan suara)</span><textarea data-f="narration" placeholder="Tulis kalimat yang akan dibacakan narator di adegan ini…">${esc(s.narration)}</textarea>
          <div class="narr-meta"><span data-est>${estimate(s.narration)}</span><button class="small" data-act="listen">▶ Dengar</button></div></div>
        <div class="row">
          <div class="field"><span>Suara latar adegan</span><select data-f="sfx">${opts(SFX.ambient, s.sfx)}</select></div>
          <div class="field"><span>Efek di awal adegan</span><select data-f="hit">${opts(SFX.hits, s.hit)}</select></div>
        </div>
        <div class="row">
          ${s.type === "gambar" ? `<div class="field"><span>Posisi caption</span><select data-f="captionPos"><option value="atas" ${s.captionPos === "atas" ? "selected" : ""}>Atas</option><option value="bawah" ${s.captionPos === "bawah" ? "selected" : ""}>Bawah</option></select></div>` : ""}
          <div class="field"><span>Durasi minimal (detik)</span><input type="number" min="0" max="120" step="0.5" data-f="minDuration" value="${s.minDuration || 0}" /></div>
        </div>
        ${s.type === "gambar" ? `
        <div class="sub labels"><h3>Label penunjuk (muncul di atas gambar)</h3><div class="mini">
          ${s.labels.map((l, li) => `<div class="mini-row" data-li="${li}">
            <input type="text" data-lf="text" value="${esc(l.text)}" placeholder="Teks label" />
            <input type="number" data-lf="at" min="0" step="0.5" value="${l.at}" title="Muncul pada detik ke-" />
            <button class="small" data-act="placeLabel" title="Klik di gambar untuk menaruh label">📍</button>
            <button class="small danger" data-act="delLabel">✕</button></div>`).join("")}
          </div><div class="row" style="margin-top:6px"><button class="small" data-act="addLabel" style="flex:0">+ Label</button><span class="muted">kolom angka = muncul di detik ke-berapa</span></div></div>` : ""}
        ${s.type === "kartu" ? `
        <div class="sub cards"><h3>Kartu (maks. 4, muncul bergiliran)</h3><div class="mini">
          ${s.cards.map((c, ci) => `<div class="mini-row" data-ci="${ci}">
            <input type="text" data-cf="icon" value="${esc(c.icon)}" placeholder="🙂" style="text-align:center;font-size:20px" />
            <input type="text" data-cf="title" value="${esc(c.title)}" placeholder="Judul kartu" />
            <input type="text" data-cf="text" value="${esc(c.text)}" placeholder="Penjelasan singkat" />
            <button class="small danger" data-act="delCard">✕</button></div>`).join("")}
          </div>${s.cards.length < 4 ? `<button class="small" data-act="addCard" style="margin-top:6px">+ Kartu</button>` : ""}</div>` : ""}
      </div>
    </div>
  </div>`;
};
function estimate(t) {
  const n = (t || "").trim().split(/\s+/).filter(Boolean).length;
  if (!n) return "Tanpa narasi — durasi adegan 3 detik (atau durasi minimal)";
  const rate = { "-10%": 1.1, "+0%": 1, "+10%": 0.91, "+20%": 0.83 }[P.rate] || 1;
  return `${n} kata · perkiraan ${(n * 0.48 * rate + 1.3).toFixed(1)} detik`;
}
const renderScenes = () => { $("#scenes").innerHTML = P.scenes.map(sceneHTML).join(""); updateTotal(); };
const updateTotal = () => {
  const rate = { "-10%": 1.1, "+0%": 1, "+10%": 0.91, "+20%": 0.83 }[P.rate] || 1;
  const sec = P.scenes.reduce((a, s) => { const n = (s.narration || "").trim().split(/\s+/).filter(Boolean).length; return a + Math.max(3, +s.minDuration || 0, n ? n * 0.48 * rate + 1.3 : 0); }, 0);
  $("#total").textContent = `${P.scenes.length} adegan · perkiraan durasi ${Math.floor(sec / 60)}:${String(Math.round(sec % 60)).padStart(2, "0")}`;
};

const sceneOf = (el) => { const c = el.closest(".scene"); return c ? +c.dataset.i : -1; };
$("#scenes").addEventListener("input", (e) => {
  const i = sceneOf(e.target); if (i < 0) return; const s = P.scenes[i]; const t = e.target;
  if (t.dataset.f) {
    const k = t.dataset.f; s[k] = t.type === "number" ? +t.value : t.value;
    if (k === "narration") t.closest(".field").querySelector("[data-est]").textContent = estimate(s.narration);
  } else if (t.dataset.lf) { const li = +t.closest("[data-li]").dataset.li; s.labels[li][t.dataset.lf] = t.dataset.lf === "at" ? +t.value : t.value; }
  else if (t.dataset.cf) { const ci = +t.closest("[data-ci]").dataset.ci; s.cards[ci][t.dataset.cf] = t.value; }
  persist();
});
$("#scenes").addEventListener("change", (e) => {
  const t = e.target; const i = sceneOf(t); if (i < 0) return;
  if (t.dataset.f === "type") { const s = P.scenes[i]; if (s.type === "kartu" && !s.cards.length) s.cards.push({ icon: "💡", title: "", text: "" }); renderScenes(); persist(); }
  if (t.dataset.lf === "text") renderScenes();
});
let uploadFor = -1;
$("#scenes").addEventListener("click", async (e) => {
  const thumb = e.target.closest("[data-thumb]");
  if (thumb) {
    const i = sceneOf(thumb); const s = P.scenes[i]; const r = thumb.getBoundingClientRect();
    const x = Math.min(1, Math.max(0, (e.clientX - r.left) / r.width)), y = Math.min(1, Math.max(0, (e.clientY - r.top) / r.height));
    if (placing && placing.i === i) { const l = s.labels[placing.li]; l.x = +x.toFixed(3); l.y = +y.toFixed(3); placing = null; }
    else if (s.type !== "kartu") { s.focusX = +x.toFixed(3); s.focusY = +y.toFixed(3); }
    renderScenes(); persist(); return;
  }
  const b = e.target.closest("[data-act]"); if (!b) return;
  const i = sceneOf(b); const s = P.scenes[i]; const act = b.dataset.act;
  if (act === "up") [P.scenes[i - 1], P.scenes[i]] = [P.scenes[i], P.scenes[i - 1]];
  else if (act === "down") [P.scenes[i + 1], P.scenes[i]] = [P.scenes[i], P.scenes[i + 1]];
  else if (act === "dup") P.scenes.splice(i + 1, 0, JSON.parse(JSON.stringify(s)));
  else if (act === "del") { if (!confirm(`Hapus adegan ${i + 1}?`)) return; P.scenes.splice(i, 1); }
  else if (act === "upload") { uploadFor = i; $("#filePick").click(); return; }
  else if (act === "rmimg") s.image = "";
  else if (act === "addLabel") s.labels.push({ text: "Label baru", x: 0.5, y: 0.5, at: 1 + s.labels.length * 1.5 });
  else if (act === "delLabel") s.labels.splice(+b.closest("[data-li]").dataset.li, 1);
  else if (act === "placeLabel") placing = { i, li: +b.closest("[data-li]").dataset.li };
  else if (act === "addCard") s.cards.push({ icon: "💡", title: "", text: "" });
  else if (act === "delCard") s.cards.splice(+b.closest("[data-ci]").dataset.ci, 1);
  else if (act === "listen") {
    if (!s.narration.trim()) return toast("Narasi masih kosong");
    b.disabled = true; b.textContent = "⏳ Membuat suara…";
    try { const r = await api("/api/tts", { method: "POST", body: JSON.stringify({ text: s.narration, voice: P.voice, rate: P.rate }) });
      new Audio(r.url).play(); b.textContent = `▶ Dengar (${r.duration.toFixed(1)} dtk)`; }
    catch (err) { toast("Gagal: " + err.message); b.textContent = "▶ Dengar"; }
    b.disabled = false; return;
  }
  renderScenes(); persist();
});
$("#filePick").addEventListener("change", async (e) => {
  const f = e.target.files[0]; e.target.value = ""; if (!f || uploadFor < 0) return;
  const fd = new FormData(); fd.append("file", f); toast("Mengunggah gambar…");
  try { const r = await api("/api/upload", { method: "POST", body: fd }); P.scenes[uploadFor].image = r.url; renderScenes(); persist(); toast("Gambar terunggah"); }
  catch (err) { toast("Gagal unggah: " + err.message); }
});
document.querySelectorAll("[data-add]").forEach((b) => b.addEventListener("click", () => {
  P.scenes.push(newScene(b.dataset.add)); renderScenes(); persist();
  window.scrollTo({ top: document.body.scrollHeight, behavior: "smooth" });
}));

// ---------- Proyek ----------
$("#btnNew").onclick = () => { if (!confirm("Mulai proyek baru? Perubahan yang belum disimpan akan hilang.")) return; P = defaults(); bindSettings(); renderScenes(); persist(); };
$("#btnSave").onclick = async () => { try { const r = await api("/api/projects", { method: "POST", body: JSON.stringify(P) }); P._id = r.id; persist(); toast("Proyek tersimpan"); } catch (err) { toast("Gagal simpan: " + err.message); } };
$("#btnOpen").onclick = async () => {
  const list = await api("/api/projects");
  $("#projList").innerHTML = list.length ? list.map((p) => `<div class="proj"><span>${esc(p.name)}<br/><span class="muted">${new Date(p.updated).toLocaleString("id-ID")}</span></span><span><button class="small" data-open="${p.id}">Buka</button> <button class="small danger" data-delp="${p.id}">✕</button></span></div>`).join("") : `<p class="muted">Belum ada proyek tersimpan.</p>`;
  $("#openModal").classList.add("open");
};
$("#closeOpen").onclick = () => $("#openModal").classList.remove("open");
$("#projList").addEventListener("click", async (e) => {
  const o = e.target.dataset.open, d = e.target.dataset.delp;
  if (o) { const p = await api(`/api/projects/${o}`); P = { ...defaults(), ...p }; bindSettings(); renderScenes(); persist(); $("#openModal").classList.remove("open"); toast("Proyek dibuka"); }
  if (d && confirm("Hapus proyek ini?")) { await api(`/api/projects/${d}`, { method: "DELETE" }); $("#btnOpen").onclick(); }
});
$("#btnSample").onclick = () => {
  if (!confirm("Ganti isi editor dengan contoh?")) return;
  const S = (o) => ({ ...newScene(o.type), ...o });
  P = { ...defaults(), name: "Contoh: Kereta bawah tanah", scenes: [
    S({ type: "judul", title: "Jalur Kereta Bawah Tanah", subtitle: "dan nasib mesin bor raksasanya", narration: "Bagaimana jalur kereta bawah tanah dibangun di bawah kota yang sibuk?", sfx: SFX.ambient[1]?.url || "" }),
    S({ type: "gambar", title: "1. Menggali poros peluncuran", subtitle: "Lubang vertikal sedalam puluhan meter", narration: "Pertama, pekerja menggali poros peluncuran, sebuah lubang vertikal yang dalam.", camera: "zoom-in", focusX: 0.3, focusY: 0.6, sfx: "/media/sfx/sfx-gali.wav", labels: [{ text: "Poros peluncuran", x: 0.3, y: 0.6, at: 1.5 }] }),
    S({ type: "gambar", title: "2. Mengebor terowongan", subtitle: "Kepala pemotong berputar menggerus tanah", narration: "Mesin bor terowongan mulai bekerja. Kepala pemotongnya berputar menghancurkan tanah dan batuan.", camera: "pan-right", sfx: "/media/sfx/sfx-bor.wav", hit: "/media/sfx/sfx-batu.wav" }),
    S({ type: "kartu", title: "Mengapa TBM dikubur?", narration: "Mengapa mesinnya dikubur? Membuat poros keluar mahal, membongkarnya lama, sehingga mengubur perisainya lebih hemat.", cards: [{ icon: "💰", title: "Poros keluar mahal", text: "Menggali di tengah kota butuh biaya besar" }, { icon: "⏱️", title: "Bongkar itu lama", text: "Ruang di bawah tanah sangat sempit" }, { icon: "✅", title: "Dikubur: hemat", text: "Perisai dicor beton, proyek lanjut" }] }),
    S({ type: "gambar", title: "Jalur siap dilalui kereta", subtitle: "", narration: "Kini kereta melaju di terowongan baru, tak jauh dari mesin yang membangunnya.", camera: "zoom-out", sfx: "/media/sfx/sfx-kereta.wav", hit: "/media/sfx/sfx-klakson.wav" }),
  ] };
  bindSettings(); renderScenes(); persist(); toast("Contoh dimuat — unggah gambar Anda di tiap adegan");
};

// ---------- Render & antrean ----------
const startRender = async (draft) => {
  if (!P.scenes.length) return toast("Tambahkan minimal satu adegan");
  try { await api("/api/render", { method: "POST", body: JSON.stringify({ project: P, draft }) }); toast(draft ? "Draft masuk antrean" : "Render final masuk antrean"); loadJobs(); }
  catch (err) { toast("Gagal: " + err.message); }
};
$("#btnDraft").onclick = () => startRender(true);
$("#btnRender").onclick = () => startRender(false);
let jobTimer;
const loadJobs = async () => {
  clearTimeout(jobTimer);
  try {
    const jobs = await api("/api/jobs");
    $("#jobs").innerHTML = jobs.length ? jobs.map((j) => `<div class="job"><div class="t"><b>${esc(j.name)}${j.draft ? " <span class='muted'>(draft)</span>" : ""}</b><span class="st-${j.status}">${esc(j.status)}</span></div>
      ${j.status === "proses" || j.status === "antri" ? `<div class="bar"><i style="width:${Math.round((j.progress || 0) * 100)}%"></i></div><div class="muted">${esc(j.stage)} · ${Math.round((j.progress || 0) * 100)}%</div>` : ""}
      ${j.status === "selesai" ? `<div style="margin-top:4px"><a href="${j.url}" target="_blank">▶ Tonton</a> · <a href="${j.url}" download="${esc(j.name)}.mp4">⬇ Unduh</a> · <span class="muted">${j.duration ? j.duration.toFixed(0) + " dtk" : ""}</span> · <a href="#" data-deljob="${j.id}" style="color:var(--muted)">hapus</a></div>` : ""}
      ${j.status === "gagal" ? `<div class="muted">${esc(j.error || "")}</div> <a href="#" data-deljob="${j.id}" style="color:var(--muted)">hapus</a>` : ""}</div>`).join("") : `<p class="muted">Belum ada render.</p>`;
    if (jobs.some((j) => j.status === "proses" || j.status === "antri")) jobTimer = setTimeout(loadJobs, 2000);
  } catch { jobTimer = setTimeout(loadJobs, 5000); }
};
$("#jobs").addEventListener("click", async (e) => {
  const id = e.target.dataset.deljob; if (!id) return; e.preventDefault();
  if (!confirm("Hapus video ini dari server?")) return;
  await api(`/api/jobs/${id}`, { method: "DELETE" }).catch((err) => toast(err.message)); loadJobs();
});

(async () => {
  try { SFX = await api("/api/sfx"); } catch {}
  bindSettings(); renderScenes(); loadJobs();
})();
</script>
</body>
</html>
