// Server UI + render untuk "Pembuat Video Penjelasan".
import express from "express";
import multer from "multer";
import { execFile } from "node:child_process";
import crypto from "node:crypto";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import { promisify } from "node:util";
import { createRenderer, durationOf, tts } from "./render.mjs";
import { SFX, HITS } from "./presets.mjs";
import { CLAUDE_MODELS, codexModels } from "./ai.mjs";
import { applyPlanEdits, assetPath, publicPlan, runAutoJob } from "./auto.mjs";
import { cleanPitch, cleanRate, LANGS, MUSIC, musicOf, STYLES, VOICES as VOICE_LIST, voiceOf } from "./presets.mjs";

const run = promisify(execFile);
const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const DATA = process.env.VG_DATA ? path.resolve(process.env.VG_DATA) : path.join(ROOT, "data");
const PORT = Number(process.env.PORT || 8080);
const BASE = `http://127.0.0.1:${PORT}`;
const LEGACY_FILES = { "/terowongan-tbm.mp4": "/root/tbm-download/terowongan-tbm.mp4" };

for (const d of ["uploads", "uploads/u", "uploads/tmp", "jobs", "out", "projects", "tts", "sfx", "auto"]) fs.mkdirSync(path.join(DATA, d), { recursive: true });

// ---------- Konfigurasi & password ----------
const CONFIG = path.join(DATA, "config.json");
if (!fs.existsSync(CONFIG)) {
  fs.writeFileSync(CONFIG, JSON.stringify({ password: crypto.randomBytes(6).toString("base64url") }, null, 2));
}
const config = JSON.parse(fs.readFileSync(CONFIG, "utf8"));
if (!config.adminToken) {
  config.adminToken = crypto.randomBytes(12).toString("base64url");
  fs.writeFileSync(CONFIG, JSON.stringify(config, null, 2));
}
const saveConfig = () => fs.writeFileSync(CONFIG, JSON.stringify(config, null, 2));
const freeLimit = () => (Number.isFinite(+config.freeLimit) && config.freeLimit !== "" && config.freeLimit != null ? +config.freeLimit : 3);

// ---------- Kuota gratis per perangkat ----------
const USAGE_FILE = path.join(DATA, "usage.json");
const usage = fs.existsSync(USAGE_FILE) ? JSON.parse(fs.readFileSync(USAGE_FILE, "utf8")) : { devices: {}, ips: {} };
usage.bonus ||= {};
usage.revs ||= {}; // revisi terpakai per video asli
const REV_LIMIT = 3;
const revLeft = (rootId) => Math.max(0, REV_LIMIT - (usage.revs[rootId] || 0));
function writeJson(file, data) {
  const tmp = file + ".tmp";
  fs.writeFileSync(tmp, JSON.stringify(data, null, 2), { mode: 0o600 });
  fs.renameSync(tmp, file);
}
const saveUsage = () => writeJson(USAGE_FILE, usage);
const cookies = (req) =>
  Object.fromEntries(
    (req.headers.cookie || "")
      .split(";")
      .map((c) => c.trim().split("="))
      .filter((c) => c[0])
      .map(([k, ...v]) => [k, decodeURIComponent(v.join("="))]),
  );
const LOOPBACK = ["127.0.0.1", "::1", "::ffff:127.0.0.1"];
// Di belakang Caddy (domain), IP asli pengunjung ada di header X-Real-IP.
const viaProxy = (req) => LOOPBACK.includes(req.socket.remoteAddress) && Boolean(req.headers["x-real-ip"] || req.headers["x-forwarded-for"]);
const clientIp = (req) =>
  viaProxy(req) ? String(req.headers["x-real-ip"] || "").trim() || "proxy" : String(req.socket.remoteAddress || "").replace(/^::ffff:/, "");
const isAdmin = (req) => cookies(req).vg_admin === config.adminToken;
const usedBy = (req) => Math.max(usage.devices[req.deviceId] || 0, usage.ips[clientIp(req)] || 0);
const limitFor = (req) => config.videoQuotaEnabled === true && !isAdmin(req)
  ? freeLimit() + (usage.bonus[req.deviceId] || 0)
  : null;
const addUsage = (job, n) => {
  if (job.root) {
    // revisi: tidak memakai kuota video, hanya jatah revisi
    usage.revs[job.root] = Math.max(0, (usage.revs[job.root] || 0) + n);
    return saveUsage();
  }
  // Pekerjaan lama tanpa penanda sudah memakai kuota, kecuali milik admin.
  const charged = !job.admin && job.quotaCharged !== false;
  if (job.series?.from && n > 0) {
    usage.seriesNumbers ||= {};
    usage.seriesNumbers[job.series.id] = job.series.number;
    if (!charged) return saveUsage();
  }
  if (!charged) return;
  usage.devices[job.device] = Math.max(0, (usage.devices[job.device] || 0) + n);
  usage.ips[job.ip] = Math.max(0, (usage.ips[job.ip] || 0) + n);
  saveUsage();
};

const app = express();
app.use(express.json({ limit: "5mb" }));

const isLocal = (req) => LOOPBACK.includes(req.socket.remoteAddress) && !viaProxy(req);

// Akses lewat IP (bukan domain) dialihkan ke domain. Renderer di localhost tidak ikut dialihkan.
const DOMAIN = process.env.VG_DOMAIN ?? "animasi.srt.si";
app.use((req, res, next) => {
  if (!DOMAIN || viaProxy(req) || LOOPBACK.includes(req.socket.remoteAddress)) return next();
  res.redirect(req.method === "GET" || req.method === "HEAD" ? 301 : 308, `https://${DOMAIN}${req.originalUrl}`);
});

// file lama (video TBM) tetap bisa diunduh tanpa password
for (const [route, file] of Object.entries(LEGACY_FILES)) {
  app.get(route, (req, res) => (fs.existsSync(file) ? res.sendFile(file) : res.sendStatus(404)));
}

// identitas perangkat (cookie) & link admin
app.use((req, res, next) => {
  let id = cookies(req).vg_dev;
  if (!/^[A-Za-z0-9_-]{16,40}$/.test(id || "")) {
    id = crypto.randomBytes(16).toString("base64url");
    res.cookie?.("vg_dev", id, { maxAge: 2 * 365 * 864e5, httpOnly: true, sameSite: "lax" });
    if (!res.cookie) res.append("Set-Cookie", `vg_dev=${id}; Max-Age=${2 * 365 * 86400}; Path=/; HttpOnly; SameSite=Lax`);
  }
  req.deviceId = id;
  next();
});
app.get("/admin/:token", (req, res) => {
  if (req.params.token !== config.adminToken) return res.sendStatus(404);
  res.cookie("vg_admin", config.adminToken, { maxAge: 5 * 365 * 864e5, httpOnly: true, sameSite: "lax" });
  res.redirect("/");
});
// fitur lanjutan hanya untuk admin
const adminOnly = ["/editor.html", "/admin.html", "/api/admin", "/api/render", "/api/projects", "/api/upload", "/api/tts"];
app.use((req, res, next) => {
  if (!isLocal(req) && !isAdmin(req) && adminOnly.some((p) => req.path === p || req.path.startsWith(p + "/")))
    return req.path.startsWith("/api") ? res.status(403).json({ error: "Khusus admin" }) : res.redirect("/");
  next();
});

app.use((req, res, next) => {
  if (!config.password) return next(); // password kosong = tanpa login
  if (isLocal(req)) return next(); // renderer mengambil media dari localhost
  const h = req.headers.authorization || "";
  const [, b64] = h.split(" ");
  const pass = b64 ? Buffer.from(b64, "base64").toString().split(":").slice(1).join(":") : "";
  const ok =
    pass.length === config.password.length &&
    crypto.timingSafeEqual(Buffer.from(pass), Buffer.from(config.password));
  if (ok) return next();
  res.set("WWW-Authenticate", 'Basic realm="Pembuat Video", charset="UTF-8"').status(401).send("Butuh password");
});

app.use("/media", (req, res, next) => {
  res.set("Access-Control-Allow-Origin", "*");
  res.set("Access-Control-Expose-Headers", "Content-Length, Content-Range, Accept-Ranges");
  next();
});
app.use(
  "/",
  express.static(path.join(ROOT, "ui"), {
    setHeaders: (res, file) => {
      if (file.endsWith(".html")) res.set("Cache-Control", "no-cache, no-store, must-revalidate");
    },
  }),
);
app.use("/media/uploads/tmp", (req, res) => res.sendStatus(404));
for (const d of ["uploads", "sfx", "jobs", "out", "tts"]) app.use(`/media/${d}`, express.static(path.join(DATA, d)));

// ---------- Unggah gambar ----------
const upload = multer({
  storage: multer.diskStorage({
    destination: path.join(DATA, "uploads"),
    filename: (req, file, cb) =>
      cb(null, `${Date.now()}-${crypto.randomBytes(4).toString("hex")}${path.extname(file.originalname).toLowerCase()}`),
  }),
  limits: { fileSize: 25 * 1024 * 1024 },
  fileFilter: (req, file, cb) => cb(null, /^image\/(png|jpe?g|webp|gif)$/.test(file.mimetype)),
});
app.post("/api/upload", upload.single("file"), (req, res) => {
  if (!req.file) return res.status(400).json({ error: "File harus berupa gambar PNG/JPG/WEBP/GIF" });
  res.json({ url: `/media/uploads/${req.file.filename}` });
});

// ---------- Daftar efek suara ----------
app.get("/api/sfx", (req, res) => {
  const map = (l) => l.map(([f, label]) => ({ url: f ? `/media/sfx/${f}` : "", label }));
  res.json({ ambient: map(SFX), hits: map(HITS), music: "/media/sfx/musik.wav", whoosh: "/media/sfx/sfx-whoosh.wav" });
});

// ---------- Preset untuk halaman utama ----------
app.get("/api/presets", (req, res) => {
  res.json({
    styles: Object.entries(STYLES).map(([id, s]) => ({ id, name: s.name, desc: s.desc, swatch: s.swatch })),
    langs: Object.entries(LANGS).map(([id, l]) => ({ id, name: l.name })),
    voices: VOICE_LIST,
    music: Object.entries(MUSIC).map(([id, m]) => ({ id, name: m.name, desc: m.desc, preview: `/music/${m.file.replace(/\.wav$/, ".mp3")}` })),
    buyText: String(config.buyText || ""),
  });
});

// Pratinjau suara: teks contoh tetap per bahasa (di-cache).
app.get("/api/voice-preview", async (req, res) => {
  try {
    const v = voiceOf(req.query.voice);
    const rate = cleanRate(req.query.rate);
    const pitch = cleanPitch(req.query.pitch);
    const key = crypto.createHash("sha1").update(`preview|${v.id}|${rate}|${pitch}`).digest("hex");
    const file = path.join(DATA, "tts", `p-${key}.mp3`);
    if (!fs.existsSync(file)) await tts((LANGS[v.lang] || LANGS.id).sample, { voice: v.id, rate, pitch }, file);
    res.set("Cache-Control", "public, max-age=86400").sendFile(file);
  } catch (e) {
    res.status(500).json({ error: String(e.message || e) });
  }
});

// Unggah foto / logo dari pengguna (dinormalisasi jadi PNG lewat ffmpeg).
const uploadsToday = new Map();
const assetUpload = multer({
  dest: path.join(DATA, "uploads", "tmp"),
  limits: { fileSize: 10 * 1024 * 1024, files: 1 },
  fileFilter: (req, file, cb) => cb(null, /^image\/(png|jpe?g|webp|gif)$/.test(file.mimetype)),
});
app.post("/api/assets", (req, res) => {
  assetUpload.single("file")(req, res, async (err) => {
    const tmp = req.file?.path;
    try {
      if (err) throw new Error(err.code === "LIMIT_FILE_SIZE" ? "Ukuran gambar maksimal 10 MB" : err.message);
      if (!req.file) throw new Error("File harus berupa gambar PNG/JPG/WEBP/GIF");
      const day = new Date().toISOString().slice(0, 10);
      const k = `${day}|${isAdmin(req) ? "admin" : req.deviceId}`;
      const n = uploadsToday.get(k) || 0;
      if (!isAdmin(req) && n >= 40) throw new Error("Batas unggah harian tercapai (40 gambar)");
      uploadsToday.set(k, n + 1);
      const kind = req.query.kind === "logo" ? "logo" : "photo";
      const max = kind === "logo" ? 600 : 1600;
      const name = `${crypto.randomBytes(12).toString("base64url")}.png`;
      const out = path.join(DATA, "uploads", "u", name);
      await run("ffmpeg", ["-v", "error", "-y", "-i", tmp, "-frames:v", "1", "-vf", `scale='min(${max},iw)':'min(${max},ih)':force_original_aspect_ratio=decrease`, out], { timeout: 60000 });
      res.json({ url: `/media/uploads/u/${name}` });
    } catch (e) {
      res.status(400).json({ error: /Invalid data|could not find|error while decoding/i.test(e.message) ? "Gambar rusak atau tidak didukung" : e.message });
    } finally {
      if (tmp) fs.rmSync(tmp, { force: true });
    }
  });
});

// ---------- TTS ----------
// edge-tts lewat helper Python: menulis mp3 dan mengembalikan waktu per kata [[kata, mulai, selesai], ...]
app.post("/api/tts", async (req, res) => {
  try {
    const { text, voice, rate } = req.body || {};
    if (!text || text.length > 2000) return res.status(400).json({ error: "Teks kosong atau terlalu panjang" });
    const key = crypto.createHash("sha1").update(`${voice}|${rate}|${text}`).digest("hex");
    const file = path.join(DATA, "tts", `${key}.mp3`);
    if (!fs.existsSync(file)) await tts(text, { voice, rate }, file);
    res.json({ url: `/media/tts/${key}.mp3`, duration: await durationOf(file) });
  } catch (e) {
    res.status(500).json({ error: String(e.message || e) });
  }
});

// ---------- Proyek ----------
const safeId = (id) => /^[a-z0-9-]{1,64}$/.test(id);
app.get("/api/projects", (req, res) => {
  const list = fs
    .readdirSync(path.join(DATA, "projects"))
    .filter((f) => f.endsWith(".json"))
    .map((f) => {
      const p = JSON.parse(fs.readFileSync(path.join(DATA, "projects", f), "utf8"));
      return { id: f.replace(/\.json$/, ""), name: p.name, updated: p._updated || 0 };
    })
    .sort((a, b) => b.updated - a.updated);
  res.json(list);
});
app.get("/api/projects/:id", (req, res) => {
  if (!safeId(req.params.id)) return res.sendStatus(400);
  const f = path.join(DATA, "projects", `${req.params.id}.json`);
  if (!fs.existsSync(f)) return res.sendStatus(404);
  res.sendFile(f);
});
app.post("/api/projects", (req, res) => {
  const p = req.body;
  const id = p._id && safeId(p._id) ? p._id : `${Date.now().toString(36)}-${crypto.randomBytes(3).toString("hex")}`;
  p._id = id;
  p._updated = Date.now();
  fs.writeFileSync(path.join(DATA, "projects", `${id}.json`), JSON.stringify(p, null, 2));
  res.json({ id });
});
app.delete("/api/projects/:id", (req, res) => {
  if (!safeId(req.params.id)) return res.sendStatus(400);
  fs.rmSync(path.join(DATA, "projects", `${req.params.id}.json`), { force: true });
  res.json({ ok: true });
});

// ---------- Render ----------
const JOBS_FILE = path.join(DATA, "jobs.json");
const jobs = fs.existsSync(JOBS_FILE) ? JSON.parse(fs.readFileSync(JOBS_FILE, "utf8")) : [];
const queue = [];
const saveJobs = () => writeJson(JOBS_FILE, jobs
  .filter((job, i) => i < 100 || ["antri", "proses", "review"].includes(job.status))
  .map(({ apiKey, ...job }) => job));

// The quota receipt and its pending jobs are committed in the same rename.
// A restart between the two JSON writes can safely finish publishing the jobs.
function flushPendingSeries() {
  const batch = usage.pendingSeries;
  if (!batch) return [];
  const missing = batch.filter(episode => !jobs.some(job => job.id === episode.id));
  jobs.unshift(...missing.reverse());
  saveJobs();
  const { pendingSeries, ...settled } = usage;
  writeJson(USAGE_FILE, settled);
  delete usage.pendingSeries;
  return batch;
}
flushPendingSeries();
// job yang masih antre dilanjutkan lagi; yang sedang diproses dianggap gagal (kuota dikembalikan)
for (const j of [...jobs].reverse())
  if (j.status === "antri") queue.push(j);
  else if (j.status === "proses") {
    j.status = "gagal";
    j.error = "Server dimulai ulang saat video diproses";
    j.finished = Date.now();
    if (j.kind === "auto") addUsage(j, -1);
  }
// video lama (sebelum fitur revisi) belum menyimpan naskah di daftar: ambil dari plan.json
for (const j of jobs)
  if (j.kind === "auto" && j.status === "selesai" && !j.plan)
    try {
      j.plan = publicPlan(JSON.parse(fs.readFileSync(path.join(DATA, "auto", j.id, "plan.json"), "utf8")));
    } catch {}
let busy = false;
let current = null;

// ---------- Statistik (untuk dashboard admin) ----------
const STATS_FILE = path.join(DATA, "stats.jsonl");
const statRow = (j) => ({
  id: j.id,
  kind: j.kind || "manual",
  created: j.created,
  started: j.started || j.created,
  finished: j.finished || Date.now(),
  status: j.status,
  device: j.device || "",
  ip: j.ip || "",
  admin: !!j.admin,
  engine: j.options?.engine || "",
  provider: j.options?.provider || "",
  style: j.options?.style || "",
  tokens: j.tokens ? (j.tokens.input || 0) + (j.tokens.output || 0) : 0,
  duration: j.duration || 0,
  title: String(j.title || j.name || "").slice(0, 80),
  error: j.status === "gagal" ? String(j.error || "").slice(0, 200) : "",
});
if (!fs.existsSync(STATS_FILE))
  fs.writeFileSync(STATS_FILE, jobs.filter((j) => j.status === "selesai" || j.status === "gagal").reverse().map((j) => JSON.stringify(statRow(j))).join("\n") + "\n");
const logStat = (j) => fs.appendFileSync(STATS_FILE, JSON.stringify(statRow(j)) + "\n");
const readStats = () =>
  fs
    .readFileSync(STATS_FILE, "utf8")
    .split("\n")
    .filter(Boolean)
    .map((l) => {
      try {
        return JSON.parse(l);
      } catch {
        return null;
      }
    })
    .filter(Boolean);

// Perkiraan lama pembuatan: rata-rata 10 video otomatis terakhir yang berhasil.
const avgJobSec = () => {
  const done = jobs.filter((j) => j.kind === "auto" && j.status === "selesai" && j.started && j.finished).slice(0, 10);
  if (!done.length) return 8 * 60;
  return done.reduce((a, j) => a + (j.finished - j.started) / 1000, 0) / done.length;
};
const etaFor = (job) => {
  const avg = avgJobSec();
  const curLeft = current ? Math.max(30, avg * (current.phase === "build" ? 0.85 : 1) - (Date.now() - (current.phaseStarted || current.started || Date.now())) / 1000) : 0;
  if (job === current) return Math.round(curLeft);
  const pos = queue.indexOf(job);
  if (pos < 0) return null;
  return Math.round(curLeft + pos * avg + avg);
};

// ---------- Cover (thumbnail) ----------
const { processJob, renderCover, getServeUrl } = createRenderer({
  ROOT, DATA, saveJobs, abs: (u) => (u && u.startsWith("/") ? BASE + u : u || ""),
});

const pump = async () => {
  if (busy) return;
  const job = queue.shift();
  if (!job) return;
  busy = true;
  current = job;
  job.started ||= Date.now();
  job.phaseStarted = Date.now();
  let paused = false;
  try {
    if (job.kind === "auto") {
      job.status = "proses";
      saveJobs();
      paused = (await runAutoJob(job, { ROOT, DATA, tts, save: saveJobs, renderCover }))?.paused;
      if (paused) {
        job.status = "review";
        job.reviewSince = Date.now();
      } else {
        job.status = "selesai";
        job.progress = 1;
        job.stage = "Selesai";
      }
    } else await processJob(job);
  } catch (e) {
    if (job.kind === "auto") addUsage(job, -1);
    job.status = "gagal";
    job.error = String(e.message || e).slice(0, 500);
    console.error(e);
  }
  delete job.apiKey;
  if (!paused) {
    job.finished = Date.now();
    logStat(job);
  }
  saveJobs();
  busy = false;
  current = null;
  pump();
};

app.post("/api/render", (req, res) => {
  const { project, draft } = req.body || {};
  if (!project || !Array.isArray(project.scenes) || project.scenes.length === 0)
    return res.status(400).json({ error: "Proyek harus punya minimal satu adegan" });
  if (project.scenes.length > 60) return res.status(400).json({ error: "Maksimal 60 adegan" });
  const job = {
    id: `${Date.now().toString(36)}-${crypto.randomBytes(3).toString("hex")}`,
    name: String(project.name || "Video"),
    draft: !!draft,
    status: "antri",
    stage: "Menunggu antrean",
    progress: 0,
    created: Date.now(),
    project,
  };
  jobs.unshift(job);
  queue.push(job);
  saveJobs();
  pump();
  res.json({ id: job.id });
});
// ---------- Prompt -> video (AI) ----------
app.get("/api/ai/models", (req, res) => res.json(req.query.provider === "codex" ? codexModels() : CLAUDE_MODELS));
app.get("/api/quota", (req, res) => {
  const admin = isAdmin(req);
  const used = usedBy(req);
  const limit = limitFor(req);
  res.set("Cache-Control", "private, no-store").json({ admin, used, limit, free: limit === null ? null : freeLimit(),
    bonus: usage.bonus[req.deviceId] || 0, remaining: limit === null ? null : Math.max(0, limit - used), buyText: String(config.buyText || "") });
});

// ---------- Revisi (gratis, maks. 3x per video) ----------
app.post("/api/jobs/:id/revise", (req, res) => {
  const parent = jobFor(req, res);
  if (!parent) return;
  if (parent.kind !== "auto" || parent.status !== "selesai") return res.status(400).json({ error: "Hanya video yang sudah selesai yang bisa direvisi" });
  const root = parent.root || parent.id;
  if (revLeft(root) <= 0) return res.status(402).json({ error: `Jatah revisi video ini sudah habis (${REV_LIMIT}x)` });
  const pdir = path.join(DATA, "auto", parent.id);
  if (!fs.existsSync(path.join(pdir, "plan.json"))) return res.status(400).json({ error: "Data video ini sudah tidak lengkap, buat video baru saja" });
  const b = req.body || {};
  const note = String(b.note || "").replace(/\s+/g, " ").trim().slice(0, 1000);
  let plan;
  try {
    const prev = JSON.parse(fs.readFileSync(path.join(pdir, "plan.json"), "utf8"));
    // tanpa naskah baru: pakai naskah video sebelumnya apa adanya
    const edit = b.plan && Array.isArray(b.plan.scenes) ? b.plan : { ...prev, scenes: prev.scenes.map((sc, i) => ({ ...sc, src: i, redo: false })) };
    plan = applyPlanEdits(prev, edit, (parent.options.images || []).length);
  } catch (e) {
    return res.status(400).json({ error: String(e.message || e) });
  }
  // tanpa adegan yang dipilih tapi ada catatan: semua adegan digambar ulang
  if (note && !plan.scenes.some((sc) => sc.redo)) plan.scenes.forEach((sc) => (sc.redo = true));
  const o = b.options || {};
  const options = {
    ...parent.options,
    ...(o.voice ? { voice: voiceOf(o.voice).id } : {}),
    ...(o.rate !== undefined ? { rate: cleanRate(o.rate) } : {}),
    ...(o.pitch !== undefined ? { pitch: cleanPitch(o.pitch) } : {}),
    ...(o.music !== undefined ? { music: musicOf(o.music) } : {}),
    ...(o.subtitles !== undefined ? { subtitles: !!o.subtitles } : {}),
    review: false,
  };
  const n = REV_LIMIT - revLeft(root) + 1;
  const base = (parent.title || parent.name).replace(/ \(revisi \d+\)$/, "");
  const job = {
    id: `${Date.now().toString(36)}-${crypto.randomBytes(3).toString("hex")}`,
    kind: "auto",
    device: parent.device,
    ip: clientIp(req),
    admin: isAdmin(req),
    root,
    revNo: n,
    name: `${base} (revisi ${n})`,
    title: `${base} (revisi ${n})`,
    prompt: parent.prompt,
    status: "antri",
    stage: "Menunggu antrean",
    progress: 0,
    phase: "build",
    revision: { from: parent.id, note, engine: parent.options.engine },
    ...(parent.series ? { series: parent.series } : {}),
    log: [`${new Date().toLocaleTimeString("id-ID")} Revisi ${n} dari "${base}"${note ? `: ${note}` : ""}`],
    created: Date.now(),
    options,
  };
  plan.title = job.title;
  const dir = path.join(DATA, "auto", job.id);
  fs.mkdirSync(dir, { recursive: true });
  fs.writeFileSync(path.join(dir, "plan.json"), JSON.stringify(plan, null, 2));
  job.plan = publicPlan(plan);
  jobs.unshift(job);
  queue.push(job);
  addUsage(job, 1);
  saveJobs();
  pump();
  res.json({ id: job.id, left: revLeft(root) });
});

// ---------- Voucher ----------
const VOUCHER_FILE = path.join(DATA, "vouchers.json");
const vouchers = fs.existsSync(VOUCHER_FILE) ? JSON.parse(fs.readFileSync(VOUCHER_FILE, "utf8")) : {};
const saveVouchers = () => fs.writeFileSync(VOUCHER_FILE, JSON.stringify(vouchers, null, 2));
const redeemTries = new Map();
app.post("/api/redeem", (req, res) => {
  const key = `${req.deviceId}|${clientIp(req)}`;
  const tries = (redeemTries.get(key) || []).filter((t) => Date.now() - t < 10 * 60 * 1000);
  if (tries.length >= 10) return res.status(429).json({ error: "Terlalu banyak percobaan. Coba lagi 10 menit lagi." });
  tries.push(Date.now());
  redeemTries.set(key, tries);
  const code = String(req.body?.code || "").trim().toUpperCase();
  const v = vouchers[code];
  if (!v || v.disabled) return res.status(404).json({ error: "Kode voucher tidak ditemukan" });
  if (v.usedBy.includes(req.deviceId)) return res.status(400).json({ error: "Kode ini sudah dipakai di perangkat ini" });
  if (v.usedBy.length >= v.maxUses) return res.status(400).json({ error: "Kode voucher sudah habis dipakai" });
  v.usedBy.push(req.deviceId);
  v.lastUsed = Date.now();
  usage.bonus[req.deviceId] = (usage.bonus[req.deviceId] || 0) + v.videos;
  saveVouchers();
  saveUsage();
  res.json({ ok: true, added: v.videos });
});
function makeAutoJob(req, prompt, o, metadata, mix = {}) {
  return {
    id: `${Date.now().toString(36)}-${crypto.randomBytes(3).toString("hex")}`,
    kind: "auto",
    device: req.deviceId,
    ip: clientIp(req),
    admin: isAdmin(req),
    quotaCharged: limitFor(req) !== null,
    name: String(prompt).trim().slice(0, 60),
    ...metadata,
    prompt: String(prompt).slice(0, 4000),
    status: "antri",
    stage: "Menunggu antrean",
    progress: 0,
    log: [],
    created: Date.now(),
    options: {
      engine: o.engine === "motlab" ? "motlab" : "remotion",
      provider: o.provider === "codex" ? "codex" : "claude",
      model: String(o.model ?? "").replace(/[^a-zA-Z0-9._-]/g, "").slice(0, 80),
      length: ["pendek", "sedang", "panjang"].includes(o.length) ? o.length : "sedang",
      ratio: o.ratio === "9:16" ? "9:16" : "16:9",
      voice: voiceOf(o.voice).id,
      rate: cleanRate(o.rate),
      pitch: cleanPitch(o.pitch),
      style: STYLES[o.style] ? o.style : "auto",
      subtitles: o.subtitles !== false,
      review: !!o.review,
      accent: /^#[0-9a-fA-F]{6}$/.test(o.accent || "") ? o.accent : "#ffd34d",
      watermark: String(o.watermark ?? "").slice(0, 40),
      logo: assetPath(DATA, o.logo) ? o.logo : "",
      images: (Array.isArray(o.images) ? o.images : [])
        .filter((im) => assetPath(DATA, im?.url))
        .slice(0, 4)
        .map((im) => ({ url: im.url, note: String(im.note || "").replace(/\s+/g, " ").slice(0, 200) })),
      music: musicOf(o.music === undefined ? "dokumenter" : o.music === false ? "" : o.music),
      musicVolume: mix.musicVolume ?? 0.25,
      narrationVolume: mix.narrationVolume ?? 0.6,
      sfxVolume: mix.sfxVolume ?? 0.8,
    },
  };
}

app.post("/api/series", (req, res) => {
  for (const job of flushPendingSeries()) {
    if (job.status === "antri" && !queue.some(queued => queued.id === job.id)) queue.push(job);
  }
  const { name, requestKey, episodes, options } = req.body || {};
  const valid = (text, min, max) => typeof text === "string" && text.trim().length >= min && text.trim().length <= max;
  if (!valid(name, 1, 100) || typeof requestKey !== "string" || !/^[a-f0-9]{32}$/.test(requestKey) ||
      !Array.isArray(episodes) || episodes.length < 2 || episodes.length > 8 ||
      !episodes.every(episode => valid(episode?.title, 1, 100) && valid(episode?.prompt, 5, 4000)))
    return res.status(422).json({ error: "Periksa judul dan naskah setiap episode (5–4.000 karakter)." });
  const key = req.deviceId + ":" + requestKey;
  const receipt = usage.seriesBatches?.[key];
  if (receipt) { pump(); return res.json({ ids: receipt }); }
  const limit = limitFor(req);
  if (limit !== null && limit - usedBy(req) < episodes.length)
    return res.status(402).json({ error: "Kuota tidak cukup untuk membuat semua episode." });
  const seriesId = crypto.randomUUID();
  const batch = episodes.map((episode, index) => makeAutoJob(req, episode.prompt.trim(), options || {}, {
    name: episode.title.trim(), verbatimScript: true, series: { id: seriesId, name: name.trim(), number: index + 1 },
  }));
  const ids = batch.map(job => job.id);
  const next = { ...usage, pendingSeries: batch, seriesBatches: { ...usage.seriesBatches, [key]: ids },
    seriesNumbers: { ...usage.seriesNumbers, [seriesId]: batch.length } };
  if (limit !== null) {
    next.devices = { ...usage.devices, [req.deviceId]: (usage.devices[req.deviceId] || 0) + batch.length };
    const ip = clientIp(req);
    next.ips = { ...usage.ips, [ip]: (usage.ips[ip] || 0) + batch.length };
  }
  writeJson(USAGE_FILE, next);
  Object.assign(usage, next);
  queue.push(...flushPendingSeries());
  pump();
  res.json({ ids });
});

app.post(["/api/auto", "/api/jobs/:id/episodes"], (req, res) => {
  const { prompt, options } = req.body || {};
  let source, series, title;
  if (req.params.id) {
    source = jobs.find(j => j.id === req.params.id && j.kind === "auto" && j.device === req.deviceId);
    if (!source) return res.status(404).json({ error: "Video tidak ditemukan." });
    if (source.status !== "selesai") return res.status(409).json({ error: "Pilih video yang sudah selesai." });
    title = typeof req.body?.title === "string" ? req.body.title.trim() : "";
    if (!title || title.length > 100 || typeof prompt !== "string" || prompt.length > 4000 ||
        typeof req.body.requestKey !== "string" || !/^[a-f0-9]{32}$/.test(req.body.requestKey))
      return res.status(422).json({ error: "Judul atau isi episode tidak valid." });
    const previous = jobs.find(j => j.device === source.device && j.series?.from === source.id && j.episodeRequest === req.body.requestKey);
    if (previous) return res.json({ id: previous.id, number: previous.series.number });
    const id = source.series?.id || source.root || source.id;
    const episodes = jobs.filter(j => j.series?.id === id);
    const name = episodes[0]?.series.name || (source.title || source.name || "Video").replace(/\s*\(revisi \d+\)$/iu, "");
    const last = episodes.reduce((n, j) => Math.max(n, j.series.number), usage.seriesNumbers?.[id] || 1);
    const scenes = Array.isArray(source.plan?.scenes) ? source.plan.scenes : [];
    const recap = scenes.map(scene => scene?.caption_title || scene?.narration || "").join(" · ").slice(0, 450);
    series = { id, name, number: last + 1, from: source.id, previousTitle: source.title || source.name, recap };
  }
  const limit = limitFor(req);
  if (limit !== null && usedBy(req) >= limit)
    return res.status(402).json({ error: `Kuota habis (${limit} video untuk perangkat ini)`, code: "limit" });
  if (!prompt || String(prompt).trim().length < 5) return res.status(400).json({ error: "Tulis prompt dulu (minimal beberapa kata)" });
  const metadata = source ? { name: title, series, episodeRequest: req.body.requestKey } : {};
  const job = makeAutoJob(req, prompt, (source ? source.options : options) || {}, metadata, source?.options);
  if (source && !source.series) source.series = { id: series.id, name: series.name, number: 1 };
  jobs.unshift(job);
  queue.push(job);
  addUsage(job, 1);
  saveJobs();
  pump();
  res.json(series ? { id: job.id, number: series.number } : { id: job.id });
});

app.get("/api/jobs", (req, res) => {
  const admin = isAdmin(req) || isLocal(req);
  const avg = Math.round(avgJobSec());
  res.json(
    jobs
      .filter((j) => admin || (j.kind === "auto" && j.device === req.deviceId))
      .slice(0, Math.min(100, Number(req.query.limit) || 60))
      .map((orig) => {
        const { project, apiKey, device, ip, prompt, episodeRequest, ...j } = orig;
        return {
          ...j,
          prompt: admin || device === req.deviceId ? prompt : undefined,
          mine: device === req.deviceId,
          canContinueSeries: j.kind === "auto" && j.status === "selesai" && device === req.deviceId,
          queuePos: j.status === "antri" ? queue.indexOf(orig) + 1 + (current ? 1 : 0) : orig === current ? 1 : null,
          eta: j.status === "antri" || j.status === "proses" ? etaFor(orig) : null,
          revLeft: j.kind === "auto" ? revLeft(j.root || j.id) : 0,
          revLimit: REV_LIMIT,
          avgSec: avg,
        };
      }),
  );
});

// Setujui naskah (boleh diubah dulu) lalu lanjutkan pembuatan video.
const jobFor = (req, res) => {
  const j = jobs.find((x) => x.id === req.params.id);
  if (!j) return res.status(404).json({ error: "Video tidak ditemukan" }), null;
  if (!isAdmin(req) && !isLocal(req) && j.device !== req.deviceId) return res.status(403).json({ error: "Bukan video Anda" }), null;
  return j;
};
app.post("/api/jobs/:id/plan", (req, res) => {
  const j = jobFor(req, res);
  if (!j) return;
  if (j.status !== "review") return res.status(400).json({ error: "Naskah ini tidak sedang menunggu diperiksa" });
  const file = path.join(DATA, "auto", j.id, "plan.json");
  try {
    const plan = applyPlanEdits(JSON.parse(fs.readFileSync(file, "utf8")), req.body || {}, (j.options.images || []).length);
    fs.writeFileSync(file, JSON.stringify(plan, null, 2));
    j.plan = publicPlan(plan);
    j.title = plan.title;
    j.phase = "build";
    j.status = "antri";
    j.stage = "Menunggu antrean";
    j.log.push(`${new Date().toLocaleTimeString("id-ID")} Naskah disetujui (${plan.scenes.length} adegan)`);
    queue.push(j);
    saveJobs();
    pump();
    res.json({ ok: true });
  } catch (e) {
    res.status(400).json({ error: String(e.message || e) });
  }
});
app.delete("/api/jobs/:id", (req, res) => {
  const i = jobs.findIndex((j) => j.id === req.params.id);
  if (i < 0 || jobs[i].status === "proses" || jobs[i].status === "antri") return res.status(400).json({ error: "Tidak bisa dihapus" });
  if (!isAdmin(req) && !isLocal(req) && jobs[i].device !== req.deviceId) return res.status(403).json({ error: "Bukan video Anda" });
  fs.rmSync(path.join(DATA, "out", `${jobs[i].id}.mp4`), { force: true });
  fs.rmSync(path.join(DATA, "out", `${jobs[i].id}-cover.png`), { force: true });
  if (jobs[i].status === "review") {
    jobs[i].status = "gagal";
    jobs[i].error = "Dibatalkan saat memeriksa naskah";
    jobs[i].finished = Date.now();
    logStat(jobs[i]);
  }
  fs.rmSync(path.join(DATA, "jobs", jobs[i].id), { recursive: true, force: true });
  fs.rmSync(path.join(DATA, "auto", jobs[i].id), { recursive: true, force: true });
  jobs.splice(i, 1);
  saveJobs();
  res.json({ ok: true });
});

// ---------- Dashboard admin ----------
app.get("/api/admin/stats", (req, res) => {
  const rows = readStats().filter((r) => r.kind === "auto");
  const dayKey = (t) => new Date(t + 7 * 3600e3).toISOString().slice(0, 10); // WIB
  const days = [];
  for (let k = 13; k >= 0; k--) days.push(dayKey(Date.now() - k * 864e5));
  const perDay = Object.fromEntries(days.map((d) => [d, { day: d, selesai: 0, gagal: 0 }]));
  for (const r of rows) {
    const d = perDay[dayKey(r.finished)];
    if (d) d[r.status === "selesai" ? "selesai" : "gagal"]++;
  }
  const ok = rows.filter((r) => r.status === "selesai");
  const users = {};
  for (const r of rows) {
    if (r.admin) continue;
    const u = (users[r.device || r.ip] ||= { device: r.device, ip: r.ip, videos: 0, failed: 0, last: 0 });
    u[r.status === "selesai" ? "videos" : "failed"]++;
    u.last = Math.max(u.last, r.finished);
  }
  const top = Object.values(users)
    .map((u) => ({ ...u, used: usage.devices[u.device] || 0, bonus: usage.bonus[u.device] || 0, device: u.device ? u.device.slice(0, 8) : "" }))
    .sort((a, b) => b.videos + b.failed - (a.videos + a.failed))
    .slice(0, 15);
  const count = (k) => Object.entries(rows.reduce((m, r) => ((m[r[k] || "-"] = (m[r[k] || "-"] || 0) + 1), m), {})).sort((a, b) => b[1] - a[1]);
  res.json({
    days: Object.values(perDay),
    totals: {
      all: rows.length,
      ok: ok.length,
      failed: rows.length - ok.length,
      today: perDay[days[13]].selesai + perDay[days[13]].gagal,
      users: Object.keys(users).length,
      tokens: rows.reduce((a, r) => a + (r.tokens || 0), 0),
      avgMin: ok.length ? ok.reduce((a, r) => a + (r.finished - r.started) / 60000, 0) / ok.length : 0,
      seconds: ok.reduce((a, r) => a + (r.duration || 0), 0),
    },
    byEngine: count("engine"),
    byProvider: count("provider"),
    byStyle: count("style"),
    failures: rows.filter((r) => r.status !== "selesai").slice(-12).reverse(),
    top,
    queue: { running: current ? { id: current.id, title: current.title || current.name, stage: current.stage } : null, waiting: queue.length, review: jobs.filter((j) => j.status === "review").length },
    config: { videoQuotaEnabled: config.videoQuotaEnabled === true, freeLimit: freeLimit(), buyText: String(config.buyText || "") },
  });
});
app.post("/api/admin/config", (req, res) => {
  const b = req.body || {};
  if (b.videoQuotaEnabled !== undefined && typeof b.videoQuotaEnabled !== "boolean")
    return res.status(400).json({ error: "Mode kuota video tidak valid" });
  if (b.freeLimit !== undefined) {
    const n = Math.round(Number(b.freeLimit));
    if (!Number.isFinite(n) || n < 0 || n > 1000) return res.status(400).json({ error: "Kuota gratis harus 0-1000" });
    config.freeLimit = n;
  }
  if (b.buyText !== undefined) config.buyText = String(b.buyText).slice(0, 300);
  if (b.videoQuotaEnabled !== undefined) config.videoQuotaEnabled = b.videoQuotaEnabled;
  saveConfig();
  res.json({ ok: true });
});
app.get("/api/admin/vouchers", (req, res) =>
  res.json(Object.entries(vouchers).map(([code, v]) => ({ code, ...v, used: v.usedBy.length, usedBy: undefined })).sort((a, b) => b.created - a.created)),
);
app.post("/api/admin/vouchers", (req, res) => {
  const b = req.body || {};
  const videos = Math.round(Number(b.videos));
  const maxUses = Math.round(Number(b.maxUses) || 1);
  const count = Math.round(Number(b.count) || 1);
  if (!(videos >= 1 && videos <= 1000)) return res.status(400).json({ error: "Jumlah video per kode harus 1-1000" });
  if (!(maxUses >= 1 && maxUses <= 10000)) return res.status(400).json({ error: "Batas pemakaian harus 1-10000" });
  if (!(count >= 1 && count <= 200)) return res.status(400).json({ error: "Jumlah kode harus 1-200" });
  const prefix = String(b.prefix || "VID").toUpperCase().replace(/[^A-Z0-9]/g, "").slice(0, 8) || "VID";
  const ABC = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  const made = [];
  while (made.length < count) {
    const code = `${prefix}-${Array.from(crypto.randomBytes(8), (x) => ABC[x % ABC.length]).join("")}`;
    if (vouchers[code]) continue;
    vouchers[code] = { videos, maxUses, usedBy: [], created: Date.now(), note: String(b.note || "").slice(0, 100) };
    made.push(code);
  }
  saveVouchers();
  res.json({ codes: made });
});
app.post("/api/admin/vouchers/:code/toggle", (req, res) => {
  const v = vouchers[req.params.code];
  if (!v) return res.sendStatus(404);
  v.disabled = !v.disabled;
  saveVouchers();
  res.json({ ok: true, disabled: v.disabled });
});
app.delete("/api/admin/vouchers/:code", (req, res) => {
  delete vouchers[req.params.code];
  saveVouchers();
  res.json({ ok: true });
});

app.listen(PORT, "0.0.0.0", () => {
  console.log(`Pembuat Video berjalan di port ${PORT}`);
  pump();
  getServeUrl().then(() => console.log("Bundle siap"), (e) => console.error("Bundle gagal", e));
});
