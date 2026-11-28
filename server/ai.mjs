// Pemanggil AI lewat akun yang sudah login di VPS ini:
//  - "claude": Claude Code CLI (akun Claude)
//  - "codex" : Codex CLI (akun ChatGPT)
import { spawn } from "node:child_process";
import fs from "node:fs";
import os from "node:os";
import path from "node:path";

// PHP-FPM dan worker antrean dapat memakai akun sistem berbeda.
let workDir;
const workspace = () => {
  if (!workDir) {
    workDir = fs.mkdtempSync(path.join(os.tmpdir(), "video-generator-ai-"));
    process.once("exit", () => fs.rmSync(workDir, { recursive: true, force: true }));
  }
  return workDir;
};

export const CLAUDE_MODELS = [
  { id: "claude-opus-5-5", label: "Claude Opus 5.5 (disarankan)" },
  { id: "claude-sonnet-5-5", label: "Claude Sonnet 5.5 (lebih cepat)" },
  { id: "claude-fable-5-2", label: "Claude Fable 5.2 (paling pintar)" },
];

export const codexModels = () => {
  let def = "";
  try {
    def = (fs.readFileSync(path.join(os.homedir(), ".codex/config.toml"), "utf8").match(/^model\s*=\s*"([^"]+)"/m) || [])[1] || "";
  } catch {}
  return [{ id: "", label: def ? `Bawaan akun Codex (${def})` : "Bawaan akun Codex" }];
};

const runCLI = (cmd, args, input, timeoutMs = 20 * 60 * 1000) =>
  new Promise((resolve, reject) => {
    const p = spawn(cmd, args, { cwd: workspace(), env: { ...process.env, HOME: process.env.HOME || os.homedir() } });
    let out = "";
    let err = "";
    const timer = setTimeout(() => {
      p.kill("SIGKILL");
      reject(new Error(`${cmd} melebihi batas waktu`));
    }, timeoutMs);
    p.stdout.on("data", (d) => (out += d));
    p.stderr.on("data", (d) => (err += d));
    p.on("error", (e) => {
      clearTimeout(timer);
      reject(e);
    });
    p.on("close", (code) => {
      clearTimeout(timer);
      resolve({ code, out, err });
    });
    p.stdin.end(input);
  });

const callClaude = async ({ model, system, user, effort }) => {
  const args = ["-p", "--output-format", "json", "--tools", "", "--no-session-persistence", "--strict-mcp-config", "--system-prompt", system];
  if (model) args.push("--model", model);
  if (effort) args.push("--effort", effort);
  const { code, out, err } = await runCLI("claude", args, user);
  let j;
  try {
    j = JSON.parse(out);
  } catch {
    throw new Error(`Claude Code gagal (kode ${code}): ${(err || out).slice(-400)}`);
  }
  if (j.is_error || j.subtype !== "success") throw new Error(`Claude: ${String(j.result || j.subtype || "error").slice(0, 400)}`);
  const u = j.usage || {};
  return {
    text: String(j.result || ""),
    usage: {
      input: (u.input_tokens || 0) + (u.cache_creation_input_tokens || 0) + (u.cache_read_input_tokens || 0),
      output: u.output_tokens || 0,
    },
  };
};

const callCodex = async ({ model, system, user, effort }) => {
  const outFile = path.join(workspace(), `codex-${process.pid}-${Date.now()}-${Math.random().toString(36).slice(2)}.txt`);
  const args = ["exec", "--skip-git-repo-check", "--ephemeral", "-s", "read-only", "-o", outFile];
  if (effort) args.push("-c", `model_reasoning_effort="${effort === "max" ? "xhigh" : effort}"`);
  if (model) args.push("-m", model);
  args.push("-");
  const prompt = `${system}\n\n---\n\n${user}\n\nPenting: jangan menjalankan perintah atau membaca file. Langsung tulis jawabanmu.`;
  const { code, out, err } = await runCLI("codex", args, prompt);
  let text = "";
  try {
    text = fs.readFileSync(outFile, "utf8");
    fs.rmSync(outFile, { force: true });
  } catch {}
  if (code !== 0 || !text.trim()) throw new Error(`Codex gagal (kode ${code}): ${(err || out).slice(-400)}`);
  const m = (out + err).match(/tokens used\s*\n?\s*([\d.,]+)/i);
  const total = m ? parseInt(m[1].replace(/[.,]/g, ""), 10) : 0;
  return { text, usage: { input: 0, output: total } };
};

export const callLLM = async (opts) => {
  if (process.env.AI_MOCK) return (await import("../test/mock-llm.mjs")).mockLLM(opts);
  return opts.provider === "codex" ? callCodex(opts) : callClaude(opts);
};

// Ambil blok JSON pertama dari jawaban model.
export const extractJSON = (text) => {
  const fence = text.match(/```(?:json)?\s*([\s\S]*?)```/);
  const raw = fence ? fence[1] : text.slice(text.indexOf("{"), text.lastIndexOf("}") + 1);
  return JSON.parse(raw);
};

// Ambil blok kode pertama (```tsx / ```js / ```javascript ...).
export const extractCode = (text) => {
  const m = text.match(/```[a-zA-Z]*\s*\n([\s\S]*?)```/);
  return (m ? m[1] : text).trim();
};
