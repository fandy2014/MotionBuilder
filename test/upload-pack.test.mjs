import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import test from "node:test";
import { buildUploadPack, packFilename } from "../laravel/public/publication/upload-pack.js";

const mp4 = Uint8Array.of(0, 1, 255, 65), png = Uint8Array.of(137, 80, 78, 71);
const job = { url: "/media/out/test.mp4", cover: "/media/out/test-cover.png" };
const title = "Kenapa karang berwarna? 🐠", description = "Coba lihat lebih dekat.\n\n#Karang #Animasi";
const text = title + "\n\n" + description + "\n";

async function unzip(archive) {
  const binary = Buffer.from(await archive.arrayBuffer());
  const dir = mkdtempSync(join(tmpdir(), "upload-pack-"));
  try {
    writeFileSync(join(dir, "pack.zip"), binary);
    const reader = "import base64, json, zipfile\nfrom pathlib import Path\n" +
      "with zipfile.ZipFile('pack.zip') as z:\n" +
      " assert z.testzip() is None\n" +
      " Path('entries.json').write_text(json.dumps({k: base64.b64encode(z.read(k)).decode() for k in z.namelist()}))";
    execFileSync("python3", ["-c", reader], { cwd: dir, stdio: "inherit" });
    const entries = JSON.parse(readFileSync(join(dir, "entries.json"), "utf8"));
    return Object.fromEntries(Object.entries(entries).map(([key, value]) => [key, Buffer.from(value, "base64")]));
  } finally { rmSync(dir, { force: true, recursive: true }); }
}

test("packages exact media bytes and the selected Unicode copy through existing media URLs", async t => {
  const calls = [];
  t.mock.method(globalThis, "fetch", async (url, options) => {
    calls.push(url);
    assert.equal(options.credentials, "same-origin");
    assert.equal(options.mode, "same-origin");
    assert.equal(options.redirect, "error");
    const cover = url === job.cover;
    return new Response(cover ? png : mp4, { headers: { "Content-Type": cover ? "image/png" : "video/mp4" } });
  });
  const { archive, hasCover } = await buildUploadPack(job, title, description);
  assert.equal(hasCover, true);
  assert.deepEqual(calls, [job.url, job.cover]);
  assert.deepEqual(await unzip(archive), { "video.mp4": Buffer.from(mp4), "cover.png": Buffer.from(png), "unggahan.txt": Buffer.from(text) });
});

test("old results without covers stay downloadable, including a stale cover URL", async t => {
  t.mock.method(globalThis, "fetch", async url => url === job.url
    ? new Response(mp4, { headers: { "Content-Type": "application/octet-stream" } }) : new Response(null, { status: 404 }));
  for (const cover of [null, job.cover]) {
    const result = await buildUploadPack({ ...job, cover }, title, description);
    assert.equal(result.hasCover, false);
    assert.deepEqual(await unzip(result.archive), { "video.mp4": Buffer.from(mp4), "unggahan.txt": Buffer.from(text) });
  }
});

test("a partial video, missing MP4, login page or inaccessible cover never produces a download", async t => {
  let response;
  t.mock.method(globalThis, "fetch", async () => response);
  for (response of [new Response(mp4, { status: 206 }), new Response(null, { status: 404 }),
    new Response("login", { headers: { "Content-Type": "text/html" } })]) {
    await assert.rejects(buildUploadPack(job, title, description), /MP4/);
  }
  globalThis.fetch.mock.mockImplementation(async url => url === job.url
    ? new Response(mp4, { headers: { "Content-Type": "video/mp4" } }) : new Response(null, { status: 403 }));
  await assert.rejects(buildUploadPack(job, title, description), /Cover/);
  assert.equal(packFilename("../CON.txt?"), "_CON.txt - paket unggah.zip");
});
