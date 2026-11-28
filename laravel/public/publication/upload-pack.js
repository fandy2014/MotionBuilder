import { downloadZip } from "./vendor/client-zip-2.5.1.js";
import { publicationFor } from "./suggestions.js";

export function packFilename(title) {
  const name = title.normalize("NFC").replace(/[\\/:*?"<>|\u0000-\u001f\u007f-\u009f\u202a-\u202e\u2066-\u2069]/gu, " ")
    .replace(/\s+/gu, " ").trim();
  const base = Array.from(name).slice(0, 48).join("").replace(/^[. ]+|[ .]+$/gu, "")
    .replace(/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(?=\.|$)/iu, "_$1") || "Video";
  return base + " - paket unggah.zip";
}

async function fetchMedia(url, type, optional, signal) {
  const response = await fetch(url, { credentials: "same-origin", mode: "same-origin", redirect: "error", signal });
  if (optional && [404, 410].includes(response.status)) {
    await response.body?.cancel();
    return null;
  }
  const mime = (response.headers.get("Content-Type") || "").split(";")[0].trim().toLowerCase();
  if (response.status !== 200 || !response.body || response.headers.has("Content-Range") ||
      response.headers.get("Content-Length") === "0" || ![type, "application/octet-stream"].includes(mime)) {
    await response.body?.cancel();
    throw new Error(optional ? "Cover gagal diambil. Coba lagi." : "MP4 gagal diambil. Periksa akses video lalu coba lagi.");
  }
  return response;
}

export async function buildUploadPack(job, title, description, signal) {
  const video = await fetchMedia(job.url, "video/mp4", false, signal);
  let cover;
  try { cover = job.cover ? await fetchMedia(job.cover, "image/png", true, signal) : null; }
  catch (error) { await video.body.cancel().catch(() => {}); throw error; }
  const files = [{ name: "video.mp4", input: video }];
  if (cover) files.push({ name: "cover.png", input: cover });
  files.push({ name: "unggahan.txt", input: title + "\n\n" + description + "\n" });
  return { archive: downloadZip(files), hasCover: Boolean(cover) };
}

function choices(field, texts, name) {
  texts.forEach((text, index) => {
    const label = document.createElement("label");
    const radio = document.createElement("input");
    radio.type = "radio";
    radio.name = name;
    radio.value = String(index);
    radio.checked = index === 0;
    const content = document.createElement("span");
    content.textContent = text;
    label.append(radio, content);
    field.append(label);
  });
}

export function showUploadPack(job) {
  if (job.status !== "selesai" || !job.url || document.querySelector("dialog[open]")) return;
  const { titles, descriptions } = publicationFor(job);
  const dialog = document.createElement("dialog");
  dialog.className = "publication upload-pack";
  dialog.setAttribute("aria-labelledby", "pack-title");
  dialog.innerHTML = `<header><h2 id="pack-title">Paket siap unggah</h2><button type="button" class="btn" data-close>Tutup</button></header>
    <form class="publication-body">
      <fieldset><legend>Pilih judul</legend></fieldset><fieldset><legend>Pilih deskripsi &amp; hashtag</legend></fieldset>
      <p data-contents></p><button type="submit" class="btn primary">Unduh ZIP</button>
      <a class="btn" data-download hidden>Unduh lagi</a>
    </form><p class="publication-status" role="status" aria-live="polite"></p>`;
  const form = dialog.querySelector("form");
  const fields = [...form.querySelectorAll("fieldset")];
  const submit = form.querySelector("button"), link = form.querySelector("a");
  const status = dialog.querySelector("[role=status]");
  form.querySelector("[data-contents]").textContent = job.cover
    ? "ZIP berisi video MP4, cover PNG, dan teks unggahan." : "ZIP berisi video MP4 dan teks unggahan.";
  choices(fields[0], titles, "titleIndex");
  choices(fields[1], descriptions, "descriptionIndex");
  let active, objectUrl;
  function clearDownload() {
    link.hidden = true;
    link.removeAttribute("href");
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = undefined;
  }
  form.onchange = () => { clearDownload(); status.textContent = ""; };
  const dismiss = () => { active?.abort(); dialog.close(); };
  dialog.querySelector("[data-close]").onclick = dismiss;
  dialog.addEventListener("cancel", () => active?.abort());
  dialog.addEventListener("close", () => { active?.abort(); clearDownload(); dialog.remove(); }, { once: true });
  dialog.addEventListener("keydown", event => event.stopPropagation());
  form.onsubmit = async event => {
    event.preventDefault();
    if (active) return;
    const title = titles[Number(form.elements.titleIndex.value)];
    const description = descriptions[Number(form.elements.descriptionIndex.value)];
    const filename = packFilename(title);
    const controller = new AbortController();
    active = controller;
    clearDownload();
    submit.disabled = true;
    for (const field of fields) field.disabled = true;
    status.textContent = "Menyiapkan ZIP…";
    let writer;
    try {
      // Request a file handle during the click so large videos can stream straight to disk.
      if (typeof window.showSaveFilePicker === "function") {
        try {
          const handle = await window.showSaveFilePicker({ suggestedName: filename,
            types: [{ description: "Arsip ZIP", accept: { "application/zip": [".zip"] } }] });
          writer = await handle.createWritable();
        } catch (error) {
          if (error.name !== "SecurityError") throw error;
        }
      }
      const { archive, hasCover } = await buildUploadPack(job, title, description, controller.signal);
      if (writer) {
        await archive.body.pipeTo(writer, { signal: controller.signal });
      } else {
        const blob = await archive.blob();
        if (controller.signal.aborted) return;
        objectUrl = URL.createObjectURL(blob);
        link.href = objectUrl;
        link.download = filename;
        link.hidden = false;
        link.click();
      }
      status.textContent = job.cover && !hasCover ? "ZIP siap. Cover tidak tersedia untuk video ini." : "Paket siap diunggah.";
    } catch (error) {
      controller.abort();
      if (writer) await writer.abort().catch(() => {});
      status.textContent = error.name === "AbortError" ? "Unduhan dibatalkan." : (error.message || "Unduhan gagal. Coba lagi.");
    } finally {
      active = undefined;
      submit.disabled = false;
      for (const field of fields) field.disabled = false;
    }
  };
  document.body.append(dialog);
  dialog.showModal();
}
