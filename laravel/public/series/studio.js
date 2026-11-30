import { episodeIdeas } from "./ideas.js";

export function showEpisode(job, { fetcher, localScript, metered, onCreated }) {
  if (document.querySelector("dialog[open]")) return;
  const ideas = episodeIdeas(job);
  const dialog = document.createElement("dialog");
  dialog.className = "publication series-dialog";
  dialog.setAttribute("aria-labelledby", "episode-heading");
  dialog.innerHTML = `<header><h2 id="episode-heading">Buat episode berikutnya</h2>
    <button type="button" class="btn" data-close>Tutup</button></header>
    <form class="publication-body"><p data-source></p>
      <fieldset><legend>Pilih topik lanjutan</legend></fieldset>
      <label>Judul episode<input type="text" name="title" maxlength="100" required></label>
      <label><span data-prompt-label></span><textarea name="prompt" minlength="5" maxlength="4000" rows="5" required></textarea></label>
      <p data-quota></p><p role="alert"></p>
      <button class="btn primary" type="submit">Buat episode</button>
    </form>`;
  const form = dialog.querySelector("form");
  const title = form.elements.namedItem("title");
  const prompt = form.elements.namedItem("prompt");
  const submit = form.querySelector('[type="submit"]');
  const close = dialog.querySelector("[data-close]");
  const error = form.querySelector("[role=alert]");
  dialog.querySelector("[data-source]").textContent = "Lanjutan dari “" + (job.title || job.name || "Video") + "”";
  dialog.querySelector("[data-prompt-label]").textContent = localScript ? "Naskah yang akan dibacakan" : "Ide atau naskah episode";
  dialog.querySelector("[data-quota]").textContent = "Pengaturan mengikuti video asal." + (metered ? " Membuat episode memakai 1 kuota video." : "");
  const drafts = ideas.map(idea => ({ ...idea }));
  let selected = 0;
  title.value = ideas[0].title;
  prompt.value = ideas[0].draft;
  const choices = form.querySelector("fieldset");
  function setBusy(busy) {
    for (const control of [submit, close, choices]) control.disabled = busy;
    title.readOnly = prompt.readOnly = busy;
    submit.textContent = busy ? "Mengirim…" : "Buat episode";
  }
  ideas.forEach((idea, index) => {
    const label = document.createElement("label");
    const radio = document.createElement("input");
    radio.type = "radio";
    radio.name = "idea";
    radio.checked = index === 0;
    radio.onchange = () => {
      drafts[selected] = { title: title.value, draft: prompt.value };
      selected = index;
      title.value = drafts[index].title;
      prompt.value = drafts[index].draft;
      error.textContent = "";
    };
    label.append(radio, document.createTextNode(idea.title));
    choices.append(label);
  });
  const requestKey = Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, "0")).join("");
  close.onclick = () => dialog.close();
  dialog.addEventListener("cancel", event => { if (submit.disabled) event.preventDefault(); });
  dialog.addEventListener("keydown", event => event.stopPropagation());
  dialog.addEventListener("close", () => dialog.remove(), { once: true });
  form.onsubmit = async event => {
    event.preventDefault();
    if (submit.disabled) return;
    if (!title.value.trim() || prompt.value.trim().length < 5) {
      error.textContent = "Isi judul dan tulis sedikitnya 5 karakter untuk isi episode.";
      return;
    }
    setBusy(true);
    error.textContent = "";
    let result;
    try {
      const response = await fetcher("/api/jobs/" + encodeURIComponent(job.id) + "/episodes", {
        method: "POST", headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ title: title.value.trim(), prompt: prompt.value.trim(), requestKey }),
      });
      result = await response.json();
      if (!response.ok || !result.id) throw new Error(result.error || "Episode gagal dibuat. Coba lagi.");
    } catch (failure) {
      error.textContent = failure.message;
      setBusy(false);
      return;
    }
    dialog.close();
    onCreated(result);
  };
  document.body.append(dialog);
  dialog.showModal();
}
