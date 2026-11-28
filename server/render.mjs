import fs from "node:fs";
import path from "node:path";
import { execFile } from "node:child_process";
import { promisify } from "node:util";
import { fileURLToPath } from "node:url";
import { bundle } from "@remotion/bundler";
import { renderMedia, renderStill, selectComposition } from "@remotion/renderer";
import { cleanPitch, cleanRate, voiceOf } from "./presets.mjs";

const run = promisify(execFile);

const TTS_PY = fileURLToPath(new URL("./tts.py", import.meta.url));
export const tts = async (text, { voice, rate, pitch } = {}, outFile) => {
  const v = voiceOf(voice).id;
  const words = `${outFile}.words.json`;
  let lastErr;
  for (let attempt = 0; attempt < 3; attempt++) {
    try {
      await new Promise((resolve, reject) => {
        const p = execFile("python3", [TTS_PY, v, cleanRate(rate), cleanPitch(pitch), outFile, words], { timeout: 120000 }, (e, so, se) =>
          e ? reject(new Error(`TTS gagal: ${String(se || e.message).slice(-300)}`)) : resolve(),
        );
        p.stdin.end(text);
      });
      const w = JSON.parse(fs.readFileSync(words, "utf8"));
      fs.rmSync(words, { force: true });
      return w;
    } catch (e) {
      lastErr = e;
      await new Promise((r) => setTimeout(r, 1500 * (attempt + 1)));
    }
  }
  throw lastErr;
};
export const durationOf = async (file) => {
  const { stdout } = await run("ffprobe", ["-v", "error", "-show_entries", "format=duration", "-of", "csv=p=0", file]);
  return parseFloat(stdout);
};

export function createRenderer({ ROOT, DATA, abs, saveJobs }) {
  const isolatedBrowser = ROOT === "/app" && DATA === "/work" ? {chromiumOptions: {enableMultiProcessOnLinux: false}} : {};
  const renderCover = async ({ id, bgFile, logoFile, title, accent, portrait, style }) => {
    const bgName = `${id}-coverbg.jpg`;
    fs.copyFileSync(bgFile, path.join(DATA, "out", bgName));
    let logo = "";
    if (logoFile) {
      logo = `${id}-coverlogo.png`;
      fs.copyFileSync(logoFile, path.join(DATA, "out", logo));
    }
    try {
      const serveUrl = await getServeUrl();
      const inputProps = { bg: abs(`/media/out/${bgName}`), logo: logo ? abs(`/media/out/${logo}`) : "", title, accent, portrait, style };
      const composition = await selectComposition({ serveUrl, id: "Cover", inputProps });
      await renderStill({ serveUrl, composition, inputProps, output: path.join(DATA, "out", `${id}-cover.png`), imageFormat: "png" });
    } finally {
      fs.rmSync(path.join(DATA, "out", bgName), { force: true });
      if (logo) fs.rmSync(path.join(DATA, "out", logo), { force: true });
    }
  };
  let serveUrlPromise = null;
  const getServeUrl = () => {
    if (!serveUrlPromise) {
      serveUrlPromise = bundle({ ...(ROOT === "/app" ? {enableCaching: false} : {}), entryPoint: path.join(ROOT, "src/index.ts") }).catch((e) => {
        serveUrlPromise = null;
        throw e;
      });
    }
    return serveUrlPromise;
  };


  const num = (v, d, lo, hi) => (Number.isFinite(+v) ? Math.min(hi, Math.max(lo, +v)) : d);

  const processJob = async (job) => {
    const p = job.project;
    const dir = path.join(DATA, "jobs", job.id);
    fs.mkdirSync(dir, { recursive: true });
    job.status = "proses";
    job.stage = "Membuat suara narasi";
    saveJobs();
    const scenes = [];
    for (let i = 0; i < p.scenes.length; i++) {
      const s = p.scenes[i];
      let audio = "";
      let narr = 0;
      if (job.offlineSpeech && s.spokenText) {
        // The filter is constant. Text is a data file, never filter syntax.
        const textFile = path.join(dir, `speech${i}.txt`);
        const f = path.join(dir, `n${i}.mp3`);
        fs.writeFileSync(textFile, s.spokenText, {mode: 0o600});
        await run('ffmpeg', ['-nostdin','-v','error','-f','lavfi','-i',`flite=textfile=${textFile}:voice=slt`, '-t','120',f], {timeout: 30000});
        narr = await durationOf(f);
        audio = `/media/jobs/${job.id}/n${i}.mp3`;
      } else if (s.narration && s.narration.trim()) {
        const f = path.join(dir, `n${i}.mp3`);
        await tts(s.narration.trim(), { voice: p.voice, rate: p.rate }, f);
        narr = await durationOf(f);
        audio = `/media/jobs/${job.id}/n${i}.mp3`;
      }
      const minDur = num(s.minDuration, 0, 0, 120);
      const duration = Math.max(3, minDur, narr ? narr + 0.4 + 0.9 : 0);
      scenes.push({
        type: ["gambar", "kartu", "judul"].includes(s.type) ? s.type : "gambar",
        title: String(s.title || ""),
        subtitle: String(s.subtitle || ""),
        narration: String(s.narration || ""),
        image: abs(s.image),
        camera: s.camera || "zoom-in",
        focusX: num(s.focusX, 0.5, 0, 1),
        focusY: num(s.focusY, 0.5, 0, 1),
        labels: (s.labels || []).map((l) => ({ text: String(l.text || ""), x: num(l.x, 0.5, 0, 1), y: num(l.y, 0.5, 0, 1), at: num(l.at, 1, 0, 300) })),
        cards: (s.cards || []).map((c) => ({ icon: String(c.icon || ""), title: String(c.title || ""), text: String(c.text || "") })),
        sfx: abs(s.sfx),
        hit: abs(s.hit),
        captionPos: s.captionPos === "bawah" ? "bawah" : "atas",
        duration,
        audio: abs(audio),
      });
    }
    const inputProps = {
      name: String(p.name || "Video"),
      ratio: p.ratio === "9:16" ? "9:16" : "16:9",
      voice: p.voice,
      accent: /^#[0-9a-fA-F]{6}$/.test(p.accent) ? p.accent : "#ffd34d",
      watermark: String(p.watermark || ""),
      music: p.musicOn ? abs("/media/sfx/musik.wav") : "",
      musicVolume: num(p.musicVolume, 0.3, 0, 1),
      narrationVolume: num(p.narrationVolume, 0.6, 0, 1),
      sfxVolume: num(p.sfxVolume, 0.8, 0, 1),
      whoosh: p.whooshOn === false ? "" : abs("/media/sfx/sfx-whoosh.wav"),
      scenes,
    };
    fs.writeFileSync(path.join(dir, "props.json"), JSON.stringify(inputProps, null, 2));
    job.stage = "Menyiapkan renderer";
    saveJobs();
    const serveUrl = await getServeUrl();
    const composition = await selectComposition({ serveUrl, id: "Explainer", inputProps, ...isolatedBrowser });
    job.duration = composition.durationInFrames / composition.fps;
    job.stage = "Merender video";
    const out = path.join(DATA, "out", `${job.id}.mp4`);
    let last = 0;
    await renderMedia({
      composition,
      serveUrl,
      ...isolatedBrowser,
      codec: "h264",
      outputLocation: out,
      inputProps,
      scale: job.draft ? 0.5 : 1,
      crf: job.draft ? 28 : 20,
      onProgress: ({ progress }) => {
        job.progress = progress;
        if (Date.now() - last > 2000) (last = Date.now()), saveJobs();
      },
    });
    job.status = "selesai";
    job.progress = 1;
    job.stage = "Selesai";
    job.url = `/media/out/${job.id}.mp4`;
  };
  return { processJob, renderCover, getServeUrl };
}
