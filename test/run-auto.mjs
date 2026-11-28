import path from "node:path";
import { execFile } from "node:child_process";
import { promisify } from "node:util";
import { runAutoJob } from "../server/auto.mjs";
const run = promisify(execFile);
const ROOT = path.resolve("."), DATA = path.join(ROOT, "data");
// sama dengan server: edge-tts lewat helper Python, mengembalikan waktu per kata
const tts = async (text, { voice, rate = "+0%", pitch = "+0Hz" }, f) => {
  await new Promise((ok, no) => { const p = execFile("python3", ["server/tts.py", voice, rate, pitch, f, f + ".json"], (e) => (e ? no(e) : ok())); p.stdin.end(text); });
  return JSON.parse((await import("node:fs")).readFileSync(f + ".json", "utf8"));
};
const engine = process.argv[2];
const job = { id: `test-${engine}`, name: "uji", prompt: "uji", log: [], apiKey: "x",
  options: { engine, provider: "claude", model: "mock", length: "pendek", ratio: process.argv[3] || "16:9", voice: "id-ID-ArdiNeural", rate: "+0%", accent: "#ffd34d", watermark: "", music: "dokumenter", subtitles: true, style: "auto", musicVolume: 0.25, narrationVolume: 0.6, sfxVolume: 0.8 } };
const t0 = Date.now();
try { await runAutoJob(job, { ROOT, DATA, tts, save: () => {} }); console.log("OK", job.url, ((Date.now() - t0) / 1000).toFixed(0) + "s"); }
catch (e) { console.log("GAGAL", e.message); }
console.log(job.log.join("\n"));
