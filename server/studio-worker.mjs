// Alat CLI privat. Laravel mengirim satu permintaan lewat stdin.
import fs from "node:fs";
import path from "node:path";
import crypto from "node:crypto";
import http from "node:http";
import { fileURLToPath } from "node:url";
import { CLAUDE_MODELS, codexModels } from "./ai.mjs";
import { applyPlanEdits, publicPlan, runAutoJob } from "./auto.mjs";
import { cleanPitch, cleanRate, LANGS, MUSIC, STYLES, VOICES, musicOf, voiceOf, SFX, HITS } from "./presets.mjs";
import { createRenderer, durationOf, tts } from "./render.mjs";
import express from "express";

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const DATA = process.env.VG_DATA;
const emit = (type, data) => process.stdout.write(JSON.stringify({ type, data }) + "\n");
const validId = (id) => typeof id === "string" && /^[a-zA-Z0-9-]{1,64}$/.test(id);
const catalog = () => ({
  styles: Object.entries(STYLES).map(([id, { name, desc, swatch }]) => ({ id, name, desc, swatch })),
  langs: Object.entries(LANGS).map(([id, { name }]) => ({ id, name })),
  voices: VOICES,
  music: Object.entries(MUSIC).map(([id, { name, desc, file }]) => ({ id, name, desc, preview: "/music/" + file.replace(/\.wav$/, ".mp3") })),
  models: { claude: CLAUDE_MODELS, codex: codexModels() },
  sfx: Object.fromEntries([["ambient", SFX], ["hits", HITS]].map(([k, list]) => [k, list.map(([f, label]) => ({ label, url: f ? "/media/sfx/" + f : "" }))])),
});

async function render(job, editedPlan) {
  if (!validId(job.id) || (job.revision && !validId(job.revision.from))) throw new Error("ID video tidak valid");
  const dir = path.join(DATA, "auto", job.id);
  if (editedPlan) {
    fs.mkdirSync(dir, { recursive: true });
    fs.writeFileSync(path.join(dir, "plan.json"), JSON.stringify(editedPlan));
  }
  for (const sub of ["out", "jobs", "uploads/u", "sfx"]) fs.mkdirSync(path.join(DATA, sub), { recursive: true });
  const allowed = new Map();
  const token = crypto.randomBytes(24).toString("hex");
  const app = express();
  app.get("/" + token + "/:key", (req, res) => {
    const f = allowed.get(req.params.key);
    if (!f) return res.sendStatus(404);
    res.set("Access-Control-Allow-Origin", "*").sendFile(f);
  });
  let server;
  const startMedia = async () => {
    server = http.createServer(app);
    await new Promise((ok, fail) => server.once("error", fail).listen(0, "127.0.0.1", ok));
  };
  const abs = (url) => {
    if (!url) return "";
    if (!/^\/media\/(uploads\/(?:u\/)?[\w-]+\.(?:png|gif|webp|jpe?g)|sfx\/[\w-]+\.wav|jobs\/[\w-]+\/n\d+\.mp3|out\/[\w-]+\.(?:jpg|png))$/i.test(url)) throw new Error("Media tidak valid");
    const key = crypto.randomUUID();
    allowed.set(key, path.join(DATA, url.slice(7)));
    return "http://127.0.0.1:" + server.address().port + "/" + token + "/" + key;
  };
  const save = () => emit("progress", job);
  const renderer = createRenderer({ ROOT, DATA, abs, saveJobs: save });
  try {
    if (job.kind === "auto") {
      const o = job.options;
      // Arsip lama bisa hanya menyimpan mesin dan gaya tanpa pengaturan mixer.
      o.narrationVolume ??= 0.6;
      o.sfxVolume ??= 0.8;
      o.musicVolume ??= 0.25;
      o.accent ??= "#ffd34d";
      Object.assign(o, { voice: voiceOf(o.voice).id, rate: cleanRate(o.rate), pitch: cleanPitch(o.pitch), music: musicOf(o.music) });
      const renderCover = async (args) => {
        await startMedia();
        return renderer.renderCover(args);
      };
      const result = await runAutoJob(job, { ROOT, DATA, tts, save, renderCover });
      job.status = result?.paused ? "review" : "selesai";
    } else {
      await startMedia();
      await renderer.processJob(job);
    }
    if (job.status === "selesai") Object.assign(job, { progress: 1, stage: "Selesai", finished: Date.now() });
    return job;
  } finally {
    if (server) server.close();
  }
}

async function execute(action, args) {
  if (action === "catalog") return catalog();
  if (!DATA || !path.isAbsolute(DATA)) throw new Error("STUDIO_DATA harus berupa path absolut");
  if (action === "manual-isolated" && args.job?.kind === "manual" && DATA === "/work" && ROOT === "/app") return render(args.job, null);
  if (action === "edit") {
    if (!validId(args.from)) throw new Error("ID video tidak valid");
    const original = JSON.parse(fs.readFileSync(path.join(DATA, "auto", args.from, "plan.json")));
    const edit = args.plan || publicPlan(original);
    const full = applyPlanEdits(original, edit, args.images);
    if (args.note && !full.scenes.some(s => s.redo)) full.scenes.forEach(s => { s.redo = true; });
    return { full, plan: publicPlan(full) };
  }
  if (action === "speech") {
    const v = voiceOf(args.voice);
    const text = args.preview ? LANGS[v.lang].sample : args.text;
    const rate = cleanRate(args.rate), pitch = cleanPitch(args.pitch);
    const key = crypto.createHash("sha256").update(JSON.stringify([args.owner, text, v.id, rate, pitch])).digest("hex");
    const folder = path.join(DATA, "tts");
    fs.mkdirSync(folder, { recursive: true });
    const file = path.join(folder, key + ".mp3");
    if (!fs.existsSync(file)) {
      const tmp = file + "." + crypto.randomUUID() + ".mp3";
      try {
        await tts(text, { voice: v.id, rate, pitch }, tmp);
        fs.renameSync(tmp, file);
      } finally {
        fs.rmSync(tmp, { force: true });
        fs.rmSync(tmp + ".words.json", { force: true });
      }
    }
    return { url: "/media/tts/" + key + ".mp3", duration: await durationOf(file) };
  }
  throw new Error("Operasi tidak dikenal");
}

try {
  const chunks = [];
  for await (const chunk of process.stdin) chunks.push(chunk);
  emit("result", await execute(process.argv[2], JSON.parse(Buffer.concat(chunks).toString() || "{}")));
} catch (error) {
  console.error(String(error.message || error));
  process.exitCode = 1;
}
