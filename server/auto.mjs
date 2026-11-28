// Pipeline "prompt -> video": naskah (AI) -> suara (edge-tts) -> kode adegan (AI) -> cek & perbaiki -> render.
import { execFile } from "node:child_process";
import fs from "node:fs";
import path from "node:path";
import { promisify } from "node:util";
import { transform } from "esbuild";
import { bundle } from "@remotion/bundler";
import { renderMedia, renderStill, selectComposition } from "@remotion/renderer";
import { callLLM, extractCode, extractJSON } from "./ai.mjs";
import { LANGS, MUSIC, musicOf, styleOf, voiceOf } from "./presets.mjs";

const run = promisify(execFile);

export const SFX_LIB = {
  kota: ["sfx-kota.wav", "suasana kota / lalu lintas"],
  mesin: ["sfx-hum.wav", "dengung mesin halus"],
  gali: ["sfx-gali.wav", "galian, ekskavator, tanah"],
  crane: ["sfx-crane.wav", "derek / winch / mesin angkat"],
  bor: ["sfx-bor.wav", "mesin bor keras / gerinda"],
  denting: ["sfx-cincin.wav", "denting logam berulang"],
  gemuruh: ["sfx-tarik.wav", "gemuruh, benda berat bergerak"],
  cor: ["sfx-cor.wav", "cairan / adukan mengalir"],
  tanah: ["sfx-tanah.wav", "tanah longsor / ditimbun"],
  kereta: ["sfx-kereta.wav", "kereta / kendaraan rel lewat"],
  palu: ["sfx-rel.wav", "ketukan palu"],
};
export const HIT_LIB = {
  dentum: ["sfx-dentum.wav", "dentuman berat"],
  boom: ["sfx-boom.wav", "boom dalam / dramatis"],
  gerus: ["sfx-batu.wav", "gerusan batu"],
  pop: ["sfx-pop.wav", "pop ringan (muncul)"],
  klakson: ["sfx-klakson.wav", "klakson kereta"],
};

const LENGTHS = {
  pendek: { sec: 30, scenes: "4-5" },
  sedang: { sec: 60, scenes: "6-8" },
  panjang: { sec: 120, scenes: "11-14" },
};

// ---------------- Prompt ----------------
const PLAN_SYSTEM = `Kamu adalah sutradara dan penulis naskah video animasi penjelasan (explainer).
Gaya video: ilustrasi vektor datar yang kaya detail, sering memakai penampang/potongan (cutaway) untuk memperlihatkan bagian dalam,
kamera yang bergerak (zoom, geser, mengikuti objek), label penunjuk, dan gerakan yang terus hidup. Mirip video edukasi populer.
Tugasmu: dari permintaan pengguna, tulis rencana video dalam JSON.

Aturan:
- Narasi enak didengar (bahasanya ditentukan di permintaan), kalimat pendek-sedang, 1-3 kalimat per adegan (sekitar 12-35 kata).
- Adegan pertama memperkenalkan topik dengan menarik. Adegan terakhir menutup dengan kesimpulan.
- "visual" adalah deskripsi detail untuk animator: apa yang digambar, dari sudut pandang apa, apa yang bergerak dan kapan
  (kaitkan dengan kalimat narasi), gerakan kamera, label yang muncul. Tulis dengan konkret.
- "style" berlaku untuk semua adegan supaya konsisten: palet warna (hex), gaya, dan deskripsi objek/karakter yang berulang.
- Fakta harus benar. Jika ragu, pakai pernyataan umum yang aman, jangan mengarang angka spesifik.
- Pilih suara latar (ambient) dan efek awal (hit) dari daftar yang diberikan, atau "" jika tidak perlu.
- "cover_title": judul thumbnail/cover yang memancing klik, 2-6 kata. "cover_scene": nomor adegan (mulai 1) yang visualnya paling menarik untuk cover.
- "publication": tulis 3 pilihan judul unggahan pendek dengan sudut berbeda (pertanyaan, detail mencolok, atau kejadian dalam cerita). Tulis 2 deskripsi singkat yang bisa langsung diposting: satu menggugah rasa ingin tahu, satu mengajak penonton menanggapi bagian spesifik. Gunakan bahasa narasi, hanya fakta dari naskah, tanpa janji viral. Berikan 3-5 hashtag relevan di "hashtags" saja.
- "nextEpisodes": usulkan tiga episode lanjutan yang berbeda dan belum dibahas. Untuk masing-masing tulis judul spesifik dan draf narasi 2–4 kalimat siap dibacakan dalam bahasa narasi. Pertahankan tokoh atau tema seri.
- "image": nomor foto dari pengguna yang ditampilkan di adegan itu, atau 0. Setiap foto pengguna tampil tepat di satu adegan yang paling cocok.

Keluarkan HANYA satu blok \`\`\`json dengan bentuk:
{
  "title": "judul video", "cover_title": "...", "cover_scene": 1,
  "publication": { "titles": ["...", "...", "..."], "descriptions": ["...", "..."], "hashtags": ["#TopikVideo", "...", "..."] },
  "nextEpisodes": [{ "title": "...", "draft": "..." }],
  "style": { "palette": ["#..."], "look": "...", "recurring": "..." },
  "scenes": [
    { "narration": "...", "caption_title": "judul caption pendek (maks 40 karakter)", "caption_sub": "keterangan pendek (maks 60 karakter) atau ''",
      "visual": "...", "ambient": "kunci atau ''", "hit": "kunci atau ''", "image": 0 }
  ]
}`;

const COMMON_RULES = (W, H, x = {}) => `ATURAN KUALITAS (penting):
- Kanvas ${W}x${H}. Gambar SEMUANYA sendiri dengan bentuk vektor (tidak ada gambar luar, font luar, fetch, atau internet).
- Gaya: ilustrasi vektor datar, rapi, kaya detail (langit, tanah berlapis, bangunan, orang kecil, mesin, partikel), warna harmonis.
- TIDAK BOLEH KAKU: setiap saat harus ada gerakan. Pakai gerakan kamera (zoom/geser pelan dengan easing), gerakan sekunder
  (awan, partikel, lampu berkedip, roda berputar, getaran mesin), dan objek yang muncul dengan easing (ease/backOut), bukan tiba-tiba.
- Sinkronkan kejadian visual dengan waktu kalimat narasi yang diberikan.
- Pakai label penunjuk (helper label) untuk menamai bagian penting, muncul sesuai narasi. Maksimal 4 label per adegan.
- Area kiri atas (x 0-1350, y 0-280 pada 1920x1080; untuk 9:16 y 0-330 seluruh lebar) dipakai kotak caption otomatis:
  jangan taruh objek/teks penting di sana dan JANGAN menulis ulang caption di dalam adegan.
- Teks di dalam adegan minimal 32px, kontras tinggi, bahasa ${x.langName || "Indonesia"}.${
  x.subtitles ? `\n- Area bawah (y > ${H > W ? "1300 sampai 1650" : H - 260}) dipakai subtitle otomatis: jangan taruh teks atau label penting di sana.` : ""
}${x.style ? `\n- ${x.style}` : ""}
- Deterministik: DILARANG Math.random(), Date, setTimeout, requestAnimationFrame. Pakai rand(seed) untuk variasi acak.
- Semua posisi/warna harus fungsi dari waktu t, supaya tiap frame bisa digambar ulang dari nol.
- Jaga performa: maksimal sekitar 1500 bentuk per frame.
- Latar penuh: isi seluruh kanvas (jangan ada area kosong hitam).`;

const REMOTION_CONTRACT = (W, H) => `ENGINE: Remotion (React). Tulis SATU file TSX adegan.
Kontrak:
- Hanya boleh import dari "react", "remotion", dan "../kit".
- Wajib: export const Scene: React.FC = () => { ... }
- Dari "../kit" tersedia: useTime() -> { t (detik), total (durasi adegan, detik), W, H, frame, fps },
  clamp(x,a=0,b=1), prog(t,a,b) (0..1 antara detik a dan b), ease(x), easeInOut(x), backOut(x), lerp(a,b,p), rand(seed) (0..1),
  FONT, dan komponen <Label x y text at color? up? /> (koordinat piksel kanvas, at = detik muncul).
- Gambar dengan SVG: <svg viewBox={\`0 0 \${W} \${H}\`} width={W} height={H}> ... </svg> di dalam <AbsoluteFill>.
  Kamera: bungkus isi dunia dengan <g transform={...}> yang zoom/geser memakai easing. <Label> ditaruh SETELAH <svg> (overlay).
- Jangan pakai CSS animation/transition. Semua dari useTime().
- Contoh kerangka:
\`\`\`tsx
import React from "react";
import { AbsoluteFill } from "remotion";
import { useTime, prog, ease, easeInOut, rand, Label } from "../kit";
export const Scene: React.FC = () => {
  const { t, total, W, H } = useTime();
  const z = 1 + 0.15 * easeInOut(t / total);
  return (
    <AbsoluteFill style={{ backgroundColor: "#7fc4f0" }}>
      <svg viewBox={\`0 0 \${W} \${H}\`} width={W} height={H}>
        <g transform={\`translate(\${W / 2} \${H / 2}) scale(\${z}) translate(\${-W / 2} \${-H / 2})\`}>
          <rect x={0} y={H * 0.6} width={W} height={H * 0.4} fill="#8a5a30" />
          <circle cx={200 + 900 * ease(prog(t, 0.5, 3))} cy={H * 0.55} r={60} fill="#ffb020" />
        </g>
      </svg>
      <Label x={W * 0.7} y={H * 0.55} text="Contoh label" at={1.5} />
    </AbsoluteFill>
  );
};
\`\`\``;

const MOTLAB_CONTRACT = (W, H) => `ENGINE: motlab (Canvas 2D). Tulis SATU skrip JavaScript biasa (bukan modul).
Kontrak:
- Wajib mendefinisikan: function render(t) { ... }  — menggambar SELURUH frame pada detik t (mulai 0) ke variabel global ctx.
- Global yang tersedia: ctx (CanvasRenderingContext2D, sudah diskalakan ke ${W}x${H}), W, H, DUR (durasi adegan, detik),
  clamp(x,a=0,b=1), prog(t,a,b), ease(x), easeInOut(x), backOut(x), lerp(a,b,p), rand(seed) (0..1), FONT,
  label(x, y, text, t, at, color='#ffd34d', up=true) untuk label penunjuk.
- Kamera: pakai ctx.save(); ctx.translate/scale(...) ... ctx.restore(). Panggil label() di luar transform kamera jika ingin
  tetap di layar, atau di dalam jika menempel ke objek.
- Jangan ubah ukuran kanvas. Jangan pakai DOM lain. Fungsi bantu sendiri boleh dibuat.
- Contoh kerangka:
\`\`\`js
function render(t) {
  const z = 1 + 0.15 * easeInOut(t / DUR);
  ctx.fillStyle = '#7fc4f0'; ctx.fillRect(0, 0, W, H);
  ctx.save(); ctx.translate(W / 2, H / 2); ctx.scale(z, z); ctx.translate(-W / 2, -H / 2);
  ctx.fillStyle = '#8a5a30'; ctx.fillRect(0, H * 0.6, W, H * 0.4);
  ctx.fillStyle = '#ffb020'; ctx.beginPath(); ctx.arc(200 + 900 * ease(prog(t, 0.5, 3)), H * 0.55, 60, 0, Math.PI * 2); ctx.fill();
  ctx.restore();
  label(W * 0.7, H * 0.55, 'Contoh label', t, 1.5);
}
\`\`\``;

const sceneSystem = (engine, W, H, x) =>
  `Kamu animator motion graphics kelas dunia yang menulis kode animasi.\n${
    engine === "motlab" ? MOTLAB_CONTRACT(W, H) : REMOTION_CONTRACT(W, H)
  }\n\n${COMMON_RULES(W, H, x)}\n\nKeluarkan HANYA satu blok kode lengkap, tanpa penjelasan.`;

// Cocokkan kata dari TTS dengan kata asli di naskah (supaya tanda baca ikut tampil di subtitle).
const alignWords = (narration, words) => {
  const toks = narration.split(/\s+/).filter(Boolean);
  const norm = (x) => String(x).toLowerCase().replace(/[^\p{L}\p{N}]+/gu, "");
  const out = [];
  let p = 0;
  for (const [w, s, e] of words) {
    const nw = norm(w);
    let j = -1;
    for (let k = p; k < Math.min(toks.length, p + 4); k++) if (nw && norm(toks[k]).includes(nw)) { j = k; break; }
    if (j < 0) { out.push([w, s, e]); continue; }
    out.push([toks.slice(p, j + 1).join(" "), s, e]);
    p = j + 1;
  }
  if (p < toks.length && out.length) out[out.length - 1][0] += " " + toks.slice(p).join(" ");
  return out;
};

// Kelompokkan kata jadi potongan subtitle 3 (potret) / 5 (landscape) kata, putus di tanda baca.
const makeSubs = (words, offset, portrait) => {
  const max = portrait ? 3 : 5;
  const chunks = [];
  let cur = [];
  words.forEach((w, i) => {
    cur.push(w);
    if (cur.length >= max || /[.,!?;:]["')]*$/.test(w[0]) || i === words.length - 1) (chunks.push(cur), (cur = []));
  });
  return chunks.map((c, k) => {
    const end = c[c.length - 1][2] + 0.5;
    const e = k + 1 < chunks.length ? Math.min(chunks[k + 1][0][1], end) : end;
    const r = (x) => +(x + offset).toFixed(3);
    return { s: r(c[0][1]), e: r(e), w: c.map((x) => [x[0], r(x[1]), r(x[2])]) };
  });
};

const sentenceTimesFromWords = (words, lead) => {
  const out = [];
  let cur = [];
  words.forEach((w, i) => {
    cur.push(w);
    if (/[.!?]["')]*$/.test(w[0]) || i === words.length - 1) {
      out.push(`(${(cur[0][1] + lead).toFixed(1)}–${(cur[cur.length - 1][2] + lead).toFixed(1)} dtk) ${cur.map((x) => x[0]).join(" ")}`);
      cur = [];
    }
  });
  return out;
};

const sentenceTimes = (narration, narrDur, lead) => {
  const parts = narration.match(/[^.!?]+[.!?]*/g) || [narration];
  const total = parts.reduce((a, p) => a + p.length, 0) || 1;
  let acc = lead;
  return parts.map((p) => {
    const d = (p.length / total) * narrDur;
    const s = `(${acc.toFixed(1)}–${(acc + d).toFixed(1)} dtk) ${p.trim()}`;
    acc += d;
    return s;
  });
};

const sceneUser = (plan, i, sc) => `Judul video: ${plan.title}
Gaya bersama: ${JSON.stringify(plan.style)}
Ringkasan semua adegan (untuk kesinambungan):
${plan.scenes.map((s, k) => `${k + 1}. ${s.caption_title} — ${s.visual.slice(0, 160)}`).join("\n")}

SEKARANG BUAT ADEGAN ${i + 1} dari ${plan.scenes.length}.
Durasi adegan: ${sc.duration.toFixed(2)} detik.
Caption otomatis (jangan digambar ulang): "${sc.caption_title}" / "${sc.caption_sub || ""}"
Narasi dan waktunya:
${sc.times.join("\n")}
Arahan visual: ${sc.visual}${
  sc.photo
    ? `\nPENTING: di adegan ini FOTO dari pengguna (${sc.photo.note || "foto"}) otomatis ditampilkan sebagai kartu berbingkai di area ${sc.photo.area} mulai detik 0.6. Jangan menggambar objek atau teks penting di area itu; buat latar dan elemen pendukung yang cocok di sekitarnya, dan jangan menggambar ulang fotonya.`
    : ""
}`;

// ---------------- Util ----------------
const durationOf = async (file) => {
  const { stdout } = await run("ffprobe", ["-v", "error", "-show_entries", "format=duration", "-of", "csv=p=0", file]);
  return parseFloat(stdout);
};

const mixAudio = async ({ entries, total, out }) => {
  // entries: {file, start, volume, length?(loop sampai panjang ini)}
  if (!entries.length) {
    await run("ffmpeg", ["-v", "error", "-y", "-f", "lavfi", "-i", `anullsrc=r=44100:cl=stereo`, "-t", String(total), out]);
    return;
  }
  const args = ["-v", "error", "-y"];
  entries.forEach((e) => {
    if (e.length) args.push("-stream_loop", "-1");
    args.push("-i", e.file);
  });
  const parts = entries.map((e, i) => {
    const ms = Math.round(e.start * 1000);
    const trim = e.length ? `atrim=0:${e.length.toFixed(3)},afade=t=out:st=${Math.max(0, e.length - 0.6).toFixed(3)}:d=0.6,` : "";
    return `[${i}]aresample=44100,aformat=channel_layouts=stereo,${trim}volume=${e.volume.toFixed(3)},adelay=${ms}|${ms}[a${i}]`;
  });
  const filter = `${parts.join(";")};${entries.map((_, i) => `[a${i}]`).join("")}amix=inputs=${entries.length}:normalize=0:dropout_transition=0,alimiter=limit=0.95,apad,atrim=0:${total.toFixed(3)}[out]`;
  args.push("-filter_complex", filter, "-map", "[out]", "-ar", "44100", "-ac", "2", out);
  await run("ffmpeg", args, { maxBuffer: 1 << 24 });
};

const fallbackCode = (engine) =>
  engine === "motlab"
    ? `function render(t) {
  const g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, '#163a6b'); g.addColorStop(1, '#0b1730');
  ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
  for (let i = 0; i < 40; i++) { ctx.globalAlpha = .25; ctx.fillStyle = '#ffd34d';
    ctx.beginPath(); ctx.arc((rand('x' + i) * W + t * 20 * (1 + rand('s' + i))) % W, rand('y' + i) * H, 3 + rand('r' + i) * 6, 0, 7); ctx.fill(); }
  ctx.globalAlpha = 1;
}`
    : `import React from "react";
import { AbsoluteFill } from "remotion";
import { useTime, rand } from "../kit";
export const Scene: React.FC = () => {
  const { t, W, H } = useTime();
  return (
    <AbsoluteFill style={{ background: "linear-gradient(135deg, #163a6b, #0b1730)" }}>
      <svg viewBox={\`0 0 \${W} \${H}\`} width={W} height={H}>
        {new Array(40).fill(0).map((_, i) => (
          <circle key={i} cx={(rand("x" + i) * W + t * 20 * (1 + rand("s" + i))) % W} cy={rand("y" + i) * H} r={3 + rand("r" + i) * 6} fill="#ffd34d" opacity={0.25} />
        ))}
      </svg>
    </AbsoluteFill>
  );
};`;

const staticCheck = async (engine, code) => {
  if (engine === "motlab") {
    if (!/function\s+render\s*\(/.test(code)) return "Kode harus mendefinisikan function render(t).";
    if (/\b(Math\.random|Date\.now|new Date|setTimeout|setInterval|requestAnimationFrame|fetch|XMLHttpRequest|import\s)/.test(code))
      return "Kode memakai hal terlarang (Math.random/Date/timer/fetch/import).";
    try {
      await transform(code, { loader: "js" });
    } catch (e) {
      return `Error sintaks: ${e.message}`;
    }
    return null;
  }
  if (!/export\s+const\s+Scene\b/.test(code)) return "File harus berisi: export const Scene: React.FC = () => {...}";
  const imports = [...code.matchAll(/from\s+["']([^"']+)["']/g)].map((m) => m[1]);
  const bad = imports.filter((s) => !["react", "remotion", "../kit"].includes(s));
  if (bad.length) return `Import tidak diizinkan: ${bad.join(", ")}. Hanya "react", "remotion", "../kit".`;
  if (/\b(Math\.random|Date\.now|new Date|setTimeout|setInterval|requestAnimationFrame|fetch|XMLHttpRequest)/.test(code))
    return "Kode memakai hal terlarang (Math.random/Date/timer/fetch).";
  try {
    await transform(code, { loader: "tsx" });
  } catch (e) {
    return `Error sintaks: ${e.message}`;
  }
  return null;
};

const pLimit = async (items, n, fn) => {
  const out = new Array(items.length);
  let next = 0;
  await Promise.all(
    new Array(Math.min(n, items.length)).fill(0).map(async () => {
      while (next < items.length) {
        const i = next++;
        out[i] = await fn(items[i], i);
      }
    }),
  );
  return out;
};

// ---------------- Pipeline ----------------
// Ubah URL /media/uploads/u/<file> jadi path di disk (hanya file yang benar-benar ada).
export const assetPath = (DATA, url) => {
  const m = /^\/media\/uploads\/u\/([A-Za-z0-9_-]+\.(png|jpg))$/.exec(String(url || ""));
  if (!m) return "";
  const f = path.join(DATA, "uploads", "u", m[1]);
  return fs.existsSync(f) ? f : "";
};

// Bagian naskah yang boleh dilihat & diubah pengguna saat memeriksa naskah.
export const publicPlan = (plan) => ({
  title: plan.title || "",
  cover_title: plan.cover_title || "",
  ...(plan.publication ? { publication: plan.publication } : {}),
  ...(plan.nextEpisodes?.length ? { nextEpisodes: plan.nextEpisodes } : {}),
  scenes: plan.scenes.map((s, i) => ({
    src: i,
    narration: s.narration || "",
    caption_title: s.caption_title || "",
    caption_sub: s.caption_sub || "",
    visual: s.visual || "",
    ambient: s.ambient || "",
    hit: s.hit || "",
    image: +s.image || 0,
  })),
});

// Gabungkan hasil edit pengguna ke rencana (dibersihkan & dibatasi).
export const applyPlanEdits = (plan, edit, nImages) => {
  const str = (v, n) => String(v ?? "").replace(/\s+/g, " ").trim().slice(0, n);
  const scenes = (Array.isArray(edit.scenes) ? edit.scenes : []).slice(0, 16).map((s) => ({
    narration: str(s.narration, 600),
    caption_title: str(s.caption_title, 60),
    caption_sub: str(s.caption_sub, 90),
    visual: str(s.visual, 1500) || `Ilustrasi yang menggambarkan: ${str(s.narration, 300)}`,
    ambient: SFX_LIB[s.ambient] ? s.ambient : "",
    hit: HIT_LIB[s.hit] ? s.hit : "",
    image: Number.isInteger(+s.image) && +s.image >= 0 && +s.image <= nImages ? +s.image : 0,
    ...(Number.isInteger(s.src) && s.src >= 0 && s.src < 16 ? { src: s.src } : {}),
    ...(s.redo ? { redo: true } : {}),
  }));
  if (!scenes.length) throw new Error("Naskah harus punya minimal satu adegan");
  if (!scenes.some((s) => s.narration)) throw new Error("Minimal satu adegan harus punya narasi");
  const result = { ...plan, title: str(edit.title, 120) || plan.title, cover_title: str(edit.cover_title, 60) || plan.cover_title, scenes };
  if ((result.publication || result.nextEpisodes) && edit !== plan) {
    // Setelah isi naskah berubah, Studio menyusun saran baru dari adegan hasil edit.
    const content = (p) => [p.title, p.cover_title, ...p.scenes.map(s => [s.narration, s.caption_title, s.caption_sub])];
    if (JSON.stringify(content(result)) !== JSON.stringify(content(plan))) {
      delete result.publication;
      delete result.nextEpisodes;
    }
  }
  return result;
};

// Ambil kode adegan dari video sebelumnya (untuk revisi): codes.json, atau dari file proyek lama.
export const loadCodes = (dir) => {
  try {
    return JSON.parse(fs.readFileSync(path.join(dir, "codes.json"), "utf8"));
  } catch {}
  const out = [];
  const rem = path.join(dir, "remotion", "src", "scenes");
  const mot = path.join(dir, "motlab", "scenes");
  for (let i = 0; i < 16; i++) {
    const r = path.join(rem, `s${i + 1}.tsx`);
    const m = path.join(mot, `s${String(i + 1).padStart(2, "0")}.html`);
    if (fs.existsSync(r)) out[i] = fs.readFileSync(r, "utf8");
    else if (fs.existsSync(m)) {
      const h = fs.readFileSync(m, "utf8");
      const a = h.indexOf("\n", h.indexOf("const DUR="));
      const b = h.lastIndexOf("\n;_run(DUR);");
      if (a > 0 && b > a) out[i] = h.slice(a + 1, b).replace(/<\\\/script/gi, "</script");
    }
  }
  return out;
};

export const runAutoJob = async (job, { ROOT, DATA, tts, save, renderCover }) => {
  const o = job.options;
  const engine = o.engine === "motlab" ? "motlab" : "remotion";
  const portrait = o.ratio === "9:16";
  const W = portrait ? 1080 : 1920;
  const H = portrait ? 1920 : 1080;
  const len = LENGTHS[o.length] || LENGTHS.sedang;
  const voice = voiceOf(o.voice);
  const lang = LANGS[voice.lang] || LANGS.id;
  const style = styleOf(o.style);
  const accent = o.style && o.style !== "auto" ? style.accent : o.accent;
  const images = (o.images || []).map((im) => ({ file: assetPath(DATA, im.url), note: String(im.note || "") })).filter((im) => im.file);
  const logoFile = assetPath(DATA, o.logo);
  const dir = path.join(DATA, "auto", job.id);
  fs.mkdirSync(dir, { recursive: true });
  const planFile = path.join(dir, "plan.json");
  const log = (m) => {
    job.log.push(`${new Date().toLocaleTimeString("id-ID")} ${m}`);
    save();
  };
  const usage = { input: job.tokens?.input || 0, output: job.tokens?.output || 0 };
  const llm = async (system, user, effort) => {
    const r = await callLLM({ provider: o.provider, model: o.model, system, user, effort });
    usage.input += r.usage.input;
    usage.output += r.usage.output;
    job.tokens = { ...usage };
    return r.text;
  };

  // 1. Naskah (dilewati jika naskah sudah diperiksa & disetujui pengguna)
  let plan;
  if (job.phase === "build" && fs.existsSync(planFile)) {
    plan = JSON.parse(fs.readFileSync(planFile, "utf8"));
    log(job.revision ? "Membuat ulang video dengan revisi…" : "Naskah disetujui, melanjutkan pembuatan video…");
  } else {
    job.stage = "Menulis naskah";
    log(`Menulis naskah dengan ${o.provider === "codex" ? "Codex" : "Claude"}${o.model ? ` (${o.model})` : ""}…`);
    const sfxList = Object.entries(SFX_LIB).map(([k, v]) => `${k}: ${v[1]}`).join("; ");
    const hitList = Object.entries(HIT_LIB).map(([k, v]) => `${k}: ${v[1]}`).join("; ");
    let scriptParts;
    if (job.verbatimScript) {
      const { splitText } = await import("../laravel/public/series/split-text.js");
      const script = job.prompt.trim().replace(/\s+/gu, " ");
      const sceneLimit = { pendek: 5, sedang: 8, panjang: 14 }[o.length] || 8;
      const count = Math.max(Math.ceil(script.length / 590), Math.min(sceneLimit, Math.ceil(script.split(" ").length / 18)));
      scriptParts = splitText(script, count, 600, 1, true);
    }
    const continuation = job.series?.from ? `Episode ${job.series.number} dari seri "${job.series.name}". Lanjutkan dari "${job.series.previousTitle}" (adegan sebelumnya: ${job.series.recap}). Gunakan judul baru "${job.name}" dan kembangkan ide baru tanpa mengulang episode asal.\n` : "";
    const planUser = `${continuation}Permintaan pengguna:\n"""${job.prompt}"""\n\nTarget durasi total sekitar ${len.sec} detik, ${len.scenes} adegan.
Rasio ${o.ratio} (${W}x${H}${portrait ? ", vertikal: susun komposisi ke atas-bawah" : ""}).
BAHASA: tulis "title", "cover_title", "narration", "caption_title", dan "caption_sub" dalam bahasa ${lang.name}${voice.lang === "id" ? "" : " (bukan bahasa Indonesia)"}. Field "visual" boleh bahasa Indonesia.
${scriptParts ? `Naskah episode "${job.name}" sudah diperiksa pengguna. Buat persis ${scriptParts.length} adegan dengan visual yang cocok untuk masing-masing narasi berikut, dalam urutan ini. Pertahankan kata dan bahasa narasinya.\n${JSON.stringify(scriptParts)}\n` : ""}
${style.prompt ? `${style.prompt}\nIsi "style" sesuai gaya wajib ini.\n` : ""}${
      images.length
        ? `Foto dari pengguna (tampilkan masing-masing tepat di satu adegan yang paling cocok lewat field "image"):\n${images.map((im, k) => `${k + 1}. ${im.note || "foto tanpa keterangan"}`).join("\n")}\n`
        : `Tidak ada foto dari pengguna: isi "image": 0.\n`
    }Pilihan ambient: ${sfxList}\nPilihan hit: ${hitList}`;
    for (let attempt = 0; attempt < 2 && !plan; attempt++) {
      try {
        plan = extractJSON(await llm(PLAN_SYSTEM, planUser, "high"));
        if (!Array.isArray(plan.scenes) || !plan.scenes.length) throw new Error("tanpa adegan");
      } catch (e) {
        plan = null;
        log(`Naskah tidak valid (${e.message}), mencoba lagi…`);
      }
    }
    if (!plan) throw new Error("AI gagal membuat naskah yang valid.");
    if (scriptParts) {
      plan.scenes = scriptParts.map((narration, index) => ({
        ...(plan.scenes[index] || { caption_title: job.name, visual: narration }), narration,
      }));
    }
    plan = applyPlanEdits(plan, plan, images.length);
    if (job.series?.from || job.verbatimScript) plan.title = job.name;
    plan.nextEpisodes = Array.isArray(plan.nextEpisodes) ? plan.nextEpisodes
      .filter(idea => typeof idea?.title === "string" && typeof idea.draft === "string")
      .slice(0, 3).map(idea => ({ title: idea.title.trim().slice(0, 100), draft: idea.draft.trim().slice(0, 1000) })) : [];
    if (plan.publication) {
      const list = (value, count, max) => Array.isArray(value)
        ? value.filter(item => typeof item === "string").slice(0, count).map(item => item.trim().slice(0, max)) : [];
      const { titles, descriptions, hashtags } = plan.publication;
      plan.publication = { titles: list(titles, 3, 100), descriptions: list(descriptions, 2, 450), hashtags: list(hashtags, 5, 40) };
    }
    plan.cover_scene = Math.min(plan.scenes.length, Math.max(1, parseInt(plan.cover_scene, 10) || 1));
    fs.writeFileSync(planFile, JSON.stringify(plan, null, 2));
    job.title = plan.title || job.name;
    job.plan = publicPlan(plan);
    log(`Naskah: "${job.title}" — ${plan.scenes.length} adegan`);
    if (o.review) {
      job.stage = "Naskah siap diperiksa";
      log("Menunggu Anda memeriksa naskah…");
      return { paused: true };
    }
  }
  job.title = plan.title || job.name;
  job.plan = publicPlan(plan);

  // 2. Suara (+ waktu per kata untuk subtitle)
  job.stage = "Membuat suara narasi";
  save();
  const audioDir = path.join(dir, "audio");
  fs.mkdirSync(audioDir, { recursive: true });
  const LEAD = 0.5;
  let cursor = 0;
  for (let i = 0; i < plan.scenes.length; i++) {
    const sc = plan.scenes[i];
    sc.narration = String(sc.narration || "").trim();
    let nd = 0;
    let words = [];
    if (sc.narration) {
      const f = path.join(audioDir, `n${i}.mp3`);
      words = alignWords(sc.narration, (await tts(sc.narration, { voice: voice.id, rate: o.rate, pitch: o.pitch }, f)) || []);
      nd = await durationOf(f);
      sc.audio = f;
    }
    sc.duration = Math.max(3.5, nd + LEAD + 1.0);
    sc.start = cursor;
    sc.subs = words.length ? makeSubs(words, LEAD, portrait) : [];
    sc.times = !sc.narration ? ["(tanpa narasi)"] : words.length ? sentenceTimesFromWords(words, LEAD) : sentenceTimes(sc.narration, nd, LEAD);
    const im = images[(+sc.image || 0) - 1];
    sc.photo = im
      ? { ...im, area: portrait ? "tengah (x 140-940, y 520-1200)" : "kanan (x 1010-1840, y 250-810)", name: `img${sc.image}.png` }
      : null;
    cursor += sc.duration;
  }
  const total = cursor;
  log(`Suara selesai — total ${total.toFixed(1)} detik`);

  // 3. Kode adegan
  job.stage = "Menggambar adegan";
  save();
  const system = sceneSystem(engine, W, H, { langName: lang.name, subtitles: o.subtitles, style: style.prompt });
  let done = 0;
  // Revisi: adegan yang tidak diminta diubah memakai kode lama; sisanya digambar ulang dengan catatan pengguna.
  const rev = job.revision;
  const prevCodes = rev ? loadCodes(path.join(DATA, "auto", rev.from)) : [];
  const revNote = rev?.note ? `\n\nREVISI DARI PENGGUNA (wajib dipenuhi untuk adegan ini): ${rev.note}` : "\n\nREVISI: pengguna meminta adegan ini digambar ulang dengan lebih baik dan lebih menarik.";
  const codes = await pLimit(plan.scenes, 3, async (sc, i) => {
    const prev = rev && Number.isInteger(sc.src) ? prevCodes[sc.src] : null;
    if (rev && prev && !sc.redo) {
      done++;
      job.stage = `Menggambar adegan (${done}/${plan.scenes.length})`;
      log(`Adegan ${i + 1}: memakai animasi lama`);
      return engine === rev.engine ? prev : fallbackCode(engine);
    }
    const base = rev
      ? `${sceneUser(plan, i, sc)}${revNote}${prev && engine === rev.engine ? `\nKode versi sebelumnya (ubah sesuai revisi, pertahankan bagian yang sudah bagus):\n\`\`\`\n${prev}\n\`\`\`` : ""}`
      : sceneUser(plan, i, sc);
    let code = "";
    let err = null;
    for (let attempt = 0; attempt < 3; attempt++) {
      try {
        const user = attempt === 0 ? base : `${base}\n\nPercobaan sebelumnya bermasalah: ${err}\nTulis ulang kode lengkap yang benar.`;
        code = extractCode(await llm(system, user, "medium"));
        err = await staticCheck(engine, code);
        if (!err) break;
      } catch (e) {
        err = e.message;
        if (/not logged in|login|authenticat|401|403|usage limit|rate limit|quota/i.test(err)) throw e;
      }
    }
    done++;
    job.stage = `Menggambar adegan (${done}/${plan.scenes.length})`;
    if (err) {
      log(`Adegan ${i + 1}: gagal ditulis (${err.slice(0, 120)}), memakai adegan cadangan`);
      return fallbackCode(engine);
    }
    log(`Adegan ${i + 1} selesai ${rev ? "digambar ulang" : "ditulis"}`);
    return code;
  });

  // 4. Audio campuran
  const sfxDir = path.join(DATA, "sfx");
  const entries = [];
  plan.scenes.forEach((sc, i) => {
    if (sc.audio) entries.push({ file: sc.audio, start: sc.start + LEAD, volume: o.narrationVolume });
    const amb = SFX_LIB[sc.ambient];
    if (amb) entries.push({ file: path.join(sfxDir, amb[0]), start: sc.start, volume: o.sfxVolume * 0.6, length: sc.duration });
    const hit = HIT_LIB[sc.hit];
    if (hit) entries.push({ file: path.join(sfxDir, hit[0]), start: sc.start + 0.3, volume: o.sfxVolume * 0.8 });
    if (sc.photo) entries.push({ file: path.join(sfxDir, "sfx-pop.wav"), start: sc.start + 0.6, volume: o.sfxVolume * 0.5 });
    if (i > 0) entries.push({ file: path.join(sfxDir, "sfx-whoosh.wav"), start: Math.max(0, sc.start - 0.3), volume: o.sfxVolume * 0.5 });
  });
  const mus = musicOf(o.music);
  if (mus && fs.existsSync(path.join(sfxDir, MUSIC[mus].file)))
    entries.push({ file: path.join(sfxDir, MUSIC[mus].file), start: 0, volume: o.musicVolume, length: total });
  const mix = path.join(audioDir, "mix.wav");
  await mixAudio({ entries, total, out: mix });

  // 5. Cek, perbaiki, render
  const out = path.join(DATA, "out", `${job.id}.mp4`);
  const coverBg = path.join(dir, "cover-bg.jpg");
  const coverSc = plan.scenes[(plan.cover_scene || 1) - 1] || plan.scenes[0];
  const coverT = coverSc.start + coverSc.duration * 0.6;
  const fixRound = async (bad) => {
    for (const [i, err] of bad) {
      log(`Adegan ${i + 1} error saat dijalankan: ${err.slice(0, 160)} — meminta AI memperbaiki…`);
      try {
        const fixed = extractCode(
          await llm(system, `${sceneUser(plan, i, plan.scenes[i])}\n\nKode berikut ERROR saat dijalankan:\n${err.slice(0, 1500)}\n\n\`\`\`\n${codes[i]}\n\`\`\`\nPerbaiki dan kirim ulang kode LENGKAP.`, "medium"),
        );
        codes[i] = (await staticCheck(engine, fixed)) ? fallbackCode(engine) : fixed;
      } catch (e) {
        codes[i] = fallbackCode(engine);
      }
    }
  };

  if (engine === "motlab") {
    const proj = path.join(dir, "motlab");
    fs.mkdirSync(path.join(proj, "scenes"), { recursive: true });
    fs.mkdirSync(path.join(proj, "audio"), { recursive: true });
    fs.copyFileSync(path.join(ROOT, "auto/motlab/kit.js"), path.join(proj, "scenes/kit.js"));
    fs.copyFileSync(mix, path.join(proj, "audio/mix.wav"));
    images.forEach((im, k) => fs.copyFileSync(im.file, path.join(proj, "scenes", `img${k + 1}.png`)));
    if (logoFile) fs.copyFileSync(logoFile, path.join(proj, "scenes", "logo.png"));
    const page = (i) => path.join(proj, "scenes", `s${String(i + 1).padStart(2, "0")}.html`);
    const html = (i, extra = {}) => {
      const sc = plan.scenes[i];
      const cfg = {
        W,
        H,
        title: sc.caption_title || "",
        sub: sc.caption_sub || "",
        accent,
        watermark: o.watermark,
        cap: style.caption,
        subtitles: !!o.subtitles,
        subs: sc.subs || [],
        img: sc.photo ? sc.photo.name : "",
        logo: logoFile ? "logo.png" : "",
        ...extra,
      };
      return `<!doctype html><html><head><meta charset="utf-8"></head><body style="margin:0;background:#000"><canvas id="c"></canvas>
<script>window.CFG=${JSON.stringify(cfg).replace(/</g, "\\u003c")};</script><script src="kit.js"></script>
<script>const DUR=${sc.duration.toFixed(3)};
${codes[i].replace(/<\/script/gi, "<\\/script")}
;_run(DUR);</script></body></html>`;
    };
    const write = (i) => fs.writeFileSync(page(i), html(i));
    const check = async (i) => {
      const sc = plan.scenes[i];
      try {
        const { stdout, stderr } = await run(
          "motlab",
          ["stills", page(i), path.join(dir, "stills", `s${i + 1}`), (sc.duration * 0.3).toFixed(2), (sc.duration * 0.85).toFixed(2), "--scale", "0.5", "--format", "jpg"],
          { timeout: 120000 },
        );
        const txt = stdout + stderr;
        return /FAILED/.test(txt) ? txt.slice(txt.indexOf("FAILED")) : null;
      } catch (e) {
        return String(e.stdout || "") + String(e.stderr || e.message);
      }
    };
    job.stage = "Mengecek adegan";
    save();
    plan.scenes.forEach((_, i) => write(i));
    for (let round = 0; round < 3; round++) {
      const bad = [];
      for (let i = 0; i < plan.scenes.length; i++) {
        const err = await check(i);
        if (err) bad.push([i, err]);
      }
      if (!bad.length) break;
      if (round === 2) {
        bad.forEach(([i]) => {
          codes[i] = fallbackCode(engine);
          write(i);
          log(`Adegan ${i + 1} tetap error, memakai adegan cadangan`);
        });
        break;
      }
      await fixRound(bad);
      bad.forEach(([i]) => write(i));
    }
    fs.writeFileSync(
      path.join(proj, "project.json"),
      JSON.stringify({ fps: 30, scenes: plan.scenes.map((_, i) => `scenes/${path.basename(page(i))}`), audio: [{ file: "audio/mix.wav", start: 0, volume: 1 }] }, null, 2),
    );
    job.stage = "Merender video (motlab)";
    log("Merender dengan motlab…");
    const { stdout } = await run("motlab", ["render", proj, out, "--scale", "1"], { timeout: 60 * 60 * 1000, maxBuffer: 1 << 26 });
    if (!fs.existsSync(out)) throw new Error(`motlab render gagal: ${stdout.slice(-500)}`);
    // gambar bersih (tanpa caption/subtitle) untuk cover
    try {
      const ci = plan.scenes.indexOf(coverSc);
      const cp = path.join(proj, "scenes", "cover.html");
      fs.writeFileSync(cp, html(ci, { clean: true }));
      const cdir = path.join(dir, "cover-still");
      fs.rmSync(cdir, { recursive: true, force: true });
      await run("motlab", ["stills", cp, cdir, (coverSc.duration * 0.6).toFixed(2), "--format", "jpg"], { timeout: 120000 });
      const f = fs.readdirSync(cdir).find((x) => /\.jpe?g$/i.test(x));
      if (f) fs.copyFileSync(path.join(cdir, f), coverBg);
    } catch (e) {
      log(`Gambar cover gagal diambil (${String(e.message).slice(0, 100)})`);
    }
  } else {
    const proj = path.join(dir, "remotion");
    const src = path.join(proj, "src");
    fs.mkdirSync(path.join(src, "scenes"), { recursive: true });
    fs.mkdirSync(path.join(proj, "public"), { recursive: true });
    for (const f of ["kit.tsx", "Shell.tsx", "Root.tsx", "index.ts"]) fs.copyFileSync(path.join(ROOT, "auto/remotion", f), path.join(src, f));
    fs.copyFileSync(mix, path.join(proj, "public/mix.wav"));
    images.forEach((im, k) => fs.copyFileSync(im.file, path.join(proj, "public", `img${k + 1}.png`)));
    if (logoFile) fs.copyFileSync(logoFile, path.join(proj, "public", "logo.png"));
    if (!fs.existsSync(path.join(proj, "node_modules"))) fs.symlinkSync(path.join(ROOT, "node_modules"), path.join(proj, "node_modules"));
    fs.writeFileSync(
      path.join(src, "data.json"),
      JSON.stringify({
        width: W,
        height: H,
        accent,
        watermark: o.watermark,
        logo: logoFile ? "logo.png" : "",
        subtitles: !!o.subtitles,
        caption: style.caption,
        scenes: plan.scenes.map((s) => ({
          duration: s.duration,
          title: s.caption_title || "",
          sub: s.caption_sub || "",
          subs: s.subs || [],
          img: s.photo ? s.photo.name : "",
        })),
        audio: [{ file: "mix.wav", start: 0, volume: 1, loop: false, length: 0 }],
      }),
    );
    const writeAll = () => {
      plan.scenes.forEach((_, i) => fs.writeFileSync(path.join(src, "scenes", `s${i + 1}.tsx`), codes[i]));
      fs.writeFileSync(
        path.join(src, "scenes.ts"),
        plan.scenes.map((_, i) => `import { Scene as S${i + 1} } from "./scenes/s${i + 1}";`).join("\n") +
          `\nexport const SCENES = [${plan.scenes.map((_, i) => `S${i + 1}`).join(", ")}];\n`,
      );
    };
    let serveUrl;
    let composition;
    job.stage = "Mengecek adegan";
    save();
    for (let round = 0; round < 3; round++) {
      writeAll();
      try {
        serveUrl = await bundle({ entryPoint: path.join(src, "index.ts"), publicDir: path.join(proj, "public") });
      } catch (e) {
        const m = String(e.message || e);
        const hit = m.match(/scenes[\\/]s(\d+)\.tsx/);
        if (!hit || round === 2) throw new Error(`Bundle gagal: ${m.slice(0, 400)}`);
        await fixRound([[+hit[1] - 1, m]]);
        continue;
      }
      composition = await selectComposition({ serveUrl, id: "Full" });
      const bad = [];
      for (let i = 0; i < plan.scenes.length; i++) {
        const sc = plan.scenes[i];
        for (const p of [0.3, 0.85]) {
          try {
            await renderStill({
              serveUrl,
              composition,
              frame: Math.min(composition.durationInFrames - 1, Math.round((sc.start + sc.duration * p) * 30)),
              output: path.join(dir, "stills", `s${i + 1}-${p}.jpg`),
              imageFormat: "jpeg",
              scale: 0.5,
            });
          } catch (e) {
            bad.push([i, String(e.message || e)]);
            break;
          }
        }
      }
      if (!bad.length) break;
      if (round === 2) {
        bad.forEach(([i]) => {
          codes[i] = fallbackCode(engine);
          log(`Adegan ${i + 1} tetap error, memakai adegan cadangan`);
        });
        writeAll();
        serveUrl = await bundle({ entryPoint: path.join(src, "index.ts"), publicDir: path.join(proj, "public") });
        composition = await selectComposition({ serveUrl, id: "Full" });
        break;
      }
      await fixRound(bad);
    }
    job.stage = "Merender video (Remotion)";
    log("Merender dengan Remotion…");
    let last = 0;
    await renderMedia({
      composition,
      serveUrl,
      codec: "h264",
      outputLocation: out,
      crf: 20,
      onProgress: ({ progress }) => {
        job.progress = progress;
        if (Date.now() - last > 2000) (last = Date.now()), save();
      },
    });
    try {
      await renderStill({
        serveUrl,
        composition,
        frame: Math.min(composition.durationInFrames - 1, Math.round(coverT * 30)),
        output: coverBg,
        imageFormat: "jpeg",
        inputProps: { clean: true },
      });
    } catch (e) {
      log(`Gambar cover gagal diambil (${String(e.message).slice(0, 100)})`);
    }
  }
  job.duration = total;
  job.url = `/media/out/${job.id}.mp4`;
  fs.writeFileSync(path.join(dir, "codes.json"), JSON.stringify(codes));

  // 6. Thumbnail / cover
  if (renderCover && fs.existsSync(coverBg)) {
    job.stage = "Membuat cover";
    save();
    try {
      await renderCover({
        id: job.id,
        bgFile: coverBg,
        logoFile,
        title: plan.cover_title || plan.title || job.name,
        accent,
        portrait,
        style: o.style || "auto",
      });
      job.cover = `/media/out/${job.id}-cover.png`;
      log("Cover selesai dibuat");
    } catch (e) {
      log(`Cover gagal dibuat (${String(e.message).slice(0, 120)})`);
    }
  }
  log(`Selesai! Token AI: ${usage.input} masuk, ${usage.output} keluar`);
  return { paused: false };
};
