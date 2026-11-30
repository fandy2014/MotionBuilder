import { scriptTitle, splitText } from "./split-text.js";

function shiftBoundary(left, right, forward) {
  const source = (forward ? left : right).value.trim();
  const breaks = [...source.matchAll(/(?<=[.!?…。！？])\s+|\n\s*\n/gu)];
  const boundary = forward ? breaks.at(-1) : breaks[0];
  const parts = boundary
    ? [source.slice(0, boundary.index), source.slice(boundary.index + boundary[0].length)]
    : splitText(source, 2);
  const [moved, rest] = forward ? [parts[1], parts[0]] : parts;
  const joined = (forward ? [moved, right.value.trim()] : [left.value.trim(), moved]).join("\n").trim();
  if (rest.length < 5 || joined.length > 4000) throw new Error("Batas ini membuat satu episode terlalu pendek atau terlalu panjang. Ubah teksnya langsung.");
  left.value = forward ? rest : joined;
  right.value = forward ? joined : rest;
}

export function showSplitSeries({ script, options, fetcher, metered, onCreated }) {
  if (document.querySelector("dialog[open]")) return;
  const dialog = document.createElement("dialog");
  dialog.className = "publication series-dialog split-dialog";
  dialog.setAttribute("aria-labelledby", "split-heading");
  dialog.innerHTML = `<header><h2 id="split-heading">Pecah naskah jadi seri</h2><button type="button" class="btn" data-close>Tutup</button></header>
    <div class="publication-body"><section data-input>
      <label>Naskah lengkap<textarea name="source" rows="8" maxlength="32000" placeholder="Tempel naskah yang ingin dibagi" autofocus></textarea></label>
      <label>Jumlah episode<select name="count"></select></label>
      <button type="button" class="btn primary" data-preview>Pratinjau pembagian</button></section>
    <section data-review hidden><label>Nama seri<input type="text" name="seriesName" maxlength="100" required></label>
      <div data-episodes></div><p data-cost></p>
      <div class="actions"><button type="button" class="btn" data-back>Kembali ke naskah</button>
      <button type="button" class="btn primary" data-create></button></div></section>
    <p role="alert"></p></div>`;
  const find = selector => dialog.querySelector(selector);
  const input = find("[data-input]"), review = find("[data-review]"), error = find("[role=alert]");
  const source = find("[name=source]"), count = find("[name=count]"), seriesName = find("[name=seriesName]");
  const episodes = find("[data-episodes]"), submit = find("[data-create]");
  const close = find("[data-close]"), back = find("[data-back]");
  source.value = script;
  for (let n = 2; n <= 8; n++) count.add(new Option(String(n), String(n)));
  count.value = String(Math.max(2, Math.min(8, Math.ceil(script.length / 4000) || 2)));
  const requestKey = Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, "0")).join("");
  let lastSource, lastCount;
  function preview() {
    error.textContent = "";
    const n = Number(count.value);
    if (source.value !== lastSource || n !== lastCount) {
      let parts;
      try { parts = splitText(source.value, n); }
      catch (failure) { error.textContent = failure.message; source.focus(); return; }
      if (!seriesName.value || seriesName.value === scriptTitle(lastSource || "")) seriesName.value = scriptTitle(source.value);
      episodes.replaceChildren();
      parts.forEach((part, index) => {
        const field = document.createElement("fieldset");
        field.innerHTML = `<legend>Episode ${index + 1}</legend><label>Judul episode
          <input type="text" name="episodeTitle" maxlength="100" required></label>
          <label>Naskah episode<textarea name="episodeScript" rows="4" minlength="5" maxlength="4000" required></textarea></label>`;
        field.querySelector("input").value = scriptTitle(part);
        field.querySelector("textarea").value = part;
        episodes.append(field);
        if (index < n - 1) {
          const boundary = document.createElement("div");
          boundary.className = "actions";
          for (const forward of [true, false]) {
            const button = document.createElement("button");
            button.type = "button"; button.className = "btn";
            button.textContent = forward ? `Pindahkan akhir ke Ep. ${index + 2} ↓` : `Tarik awal ke Ep. ${index + 1} ↑`;
            button.onclick = () => {
              const scripts = episodes.querySelectorAll("textarea");
              error.textContent = "";
              try { shiftBoundary(scripts[index], scripts[index + 1], forward); }
              catch (failure) { error.textContent = failure.message; }
            };
            boundary.append(button);
          }
          episodes.append(boundary);
        }
      });
      lastSource = source.value; lastCount = n;
    }
    find("[data-cost]").textContent = !metered ? "Semua episode memakai pengaturan Studio saat ini." :
      `Semua episode memakai pengaturan Studio saat ini. Membuat ${n} episode menggunakan ${n} kuota video.`;
    submit.textContent = `Buat ${n} episode`;
    input.hidden = true; review.hidden = false;
    seriesName.focus();
  }
  find("[data-preview]").onclick = preview;
  back.onclick = () => { review.hidden = true; input.hidden = false; error.textContent = ""; source.focus(); };
  close.onclick = () => dialog.close();
  dialog.addEventListener("cancel", event => { if (submit.disabled) event.preventDefault(); });
  dialog.addEventListener("keydown", event => event.stopPropagation());
  dialog.addEventListener("close", () => dialog.remove(), { once: true });
  submit.onclick = async () => {
    if (submit.disabled) return;
    error.textContent = "";
    const fields = [seriesName, ...episodes.querySelectorAll("input,textarea")];
    const invalid = fields.find(field => !field.value.trim() || (field.tagName === "TEXTAREA" && field.value.trim().length < 5));
    if (invalid) { error.textContent = "Isi nama seri, judul, dan sedikitnya 5 karakter naskah per episode."; invalid.focus(); return; }
    const items = [...episodes.querySelectorAll("fieldset")].map(field => ({
      title: field.querySelector("input").value.trim(), prompt: field.querySelector("textarea").value.trim(),
    }));
    const controls = [...review.querySelectorAll("button, input, textarea"), close];
    for (const control of controls) control.disabled = true;
    submit.textContent = "Mengirim…";
    let result;
    try {
      const response = await fetcher("/api/series", { method: "POST", headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ name: seriesName.value.trim(), requestKey, episodes: items, options }) });
      result = await response.json();
      if (!response.ok || !Array.isArray(result.ids)) throw new Error(result.error || "Seri gagal dibuat. Coba lagi.");
    } catch (failure) {
      error.textContent = failure.message;
      for (const control of controls) control.disabled = false;
      submit.textContent = `Buat ${items.length} episode`;
      return;
    }
    dialog.close();
    onCreated(result.ids.length);
  };
  document.body.append(dialog);
  dialog.showModal();
}
