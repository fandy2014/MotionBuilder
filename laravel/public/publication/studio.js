import { publicationFor } from "./suggestions.js";

function option(text, label, status) {
  const row = document.createElement("div");
  row.className = "publication-option";
  const value = document.createElement("p");
  value.textContent = text;
  const button = document.createElement("button");
  button.type = "button";
  button.className = "btn";
  button.textContent = "Salin";
  button.setAttribute("aria-label", "Salin " + label);
  button.onclick = async () => {
    try {
      await navigator.clipboard.writeText(text);
    } catch {
      const selection = window.getSelection();
      const range = document.createRange();
      range.selectNodeContents(value);
      selection.removeAllRanges();
      selection.addRange(range);
      let copied = false;
      try { copied = document.execCommand("copy"); } catch { /* Teks tetap dipilih untuk disalin manual. */ }
      if (!copied) {
        status.textContent = "Teks sudah dipilih. Gunakan perintah Salin di perangkat Anda.";
        return;
      }
      selection.removeAllRanges();
    }
    status.textContent = label[0].toUpperCase() + label.slice(1) + " disalin.";
  };
  row.append(value, button);
  return row;
}

export function showPublication(job) {
  if (document.querySelector("dialog.publication")) return;
  const { titles, descriptions } = publicationFor(job);
  const dialog = document.createElement("dialog");
  dialog.className = "publication";
  dialog.setAttribute("aria-labelledby", "publication-title");
  dialog.innerHTML = `<header><h2 id="publication-title">Judul &amp; deskripsi</h2>
    <button type="button" class="btn" autofocus>Tutup</button></header>
    <div class="publication-body"><h3>Pilihan judul</h3><div data-titles></div>
    <h3>Deskripsi &amp; hashtag</h3><div data-descriptions></div></div>
    <p class="publication-status" role="status" aria-live="polite"></p>`;
  const status = dialog.querySelector("[role=status]");
  dialog.querySelector("[data-titles]").append(...titles.map((text, i) => option(text, "judul " + (i + 1), status)));
  dialog.querySelector("[data-descriptions]").append(...descriptions.map((text, i) => option(text, "deskripsi " + (i + 1), status)));
  dialog.querySelector("header button").onclick = () => dialog.close();
  dialog.addEventListener("close", () => dialog.remove(), { once: true });
  dialog.addEventListener("keydown", event => event.stopPropagation());
  document.body.append(dialog);
  dialog.showModal();
}
