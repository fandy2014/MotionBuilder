const plain = value => typeof value === "string" ? value.replace(/\s+/gu, " ").trim() : "";
const key = text => plain(text).toLowerCase().replace(/[^\p{L}\p{N}]+/gu, " ").trim();
const shorten = (text, limit) => text.length <= limit ? text : (text.slice(0, limit - 1).replace(/\s+\S*$/u, "") || text.slice(0, limit - 1)) + "…";

const angles = {
  id: (focus, topic, clues) => [
    { title: "Melihat lebih dekat " + focus, draft: `Kali ini kita mengikuti satu detail dari dekat. ${clues[0]} Coba perhatikan bagian itu lagi. Apa yang berubah dari awal sampai akhir?` },
    { title: "Bagaimana jika satu hal berubah dalam " + topic + "?", draft: `Mari kita coba satu percobaan pikiran. ${clues[1]} Bayangkan satu hal dari situasi itu berubah. Apa yang akan terlihat berbeda lebih dulu? Bandingkan tebakanmu dengan kejadian semula.` },
    { title: "Kuis singkat tentang " + topic, draft: `Masih ingat cerita tentang “${topic}”? Coba ceritakan satu detail yang kamu ingat sebelum mendengar jawabannya. Salah satunya begini. ${clues[0]} Detail apa lagi yang kamu ingat?` },
  ],
  en: (focus, topic, clues) => [
    { title: "A closer look at " + focus, draft: `Let's follow one detail up close. ${clues[0]} What changes between the beginning and the end?` },
    { title: "What if one thing changed in " + topic + "?", draft: `Try this thought experiment. ${clues[1]} Imagine one part of that situation changes. What difference would you notice first?` },
    { title: "A quick quiz about " + topic, draft: `What do you remember about “${topic}”? Think of one detail before you hear an answer. Here's one. ${clues[0]} Which other detail stood out to you?` },
  ],
  ms: (focus, topic, clues) => [
    { title: "Melihat lebih dekat " + focus, draft: `Mari kita perhatikan satu butiran dari dekat. ${clues[0]} Apakah yang berubah dari awal hingga akhir?` },
    { title: "Bagaimana jika satu perkara berubah dalam " + topic + "?", draft: `Cuba bayangkan keadaan ini. ${clues[1]} Jika satu perkara berubah, apakah perbezaan pertama yang akan anda perhatikan?` },
    { title: "Kuiz ringkas tentang " + topic, draft: `Apa yang anda ingat tentang “${topic}”? Fikirkan satu butiran sebelum mendengar jawapannya. Ini salah satunya. ${clues[0]} Apa lagi yang anda ingat?` },
  ],
};

export function episodeIdeas(job) {
  const plan = job.plan || {};
  const scenes = Array.isArray(plan.scenes) ? plan.scenes : [];
  const topic = shorten((plain(plan.title) || plain(job.title) || plain(job.name) || plain(job.prompt) || "Video")
    .replace(/\s*\(revisi \d+\)$/iu, "").replace(/[.!?]+$/u, ""), 65);
  const detail = scenes.find(scene => {
    const title = plain(scene?.caption_title);
    return key(title) && key(title) !== key(topic) && !/^adegan \d+$/iu.test(title);
  });
  const focus = shorten(plain(detail?.caption_title) || topic, 65);
  const lines = scenes.map(scene => plain(scene?.narration)).filter(Boolean).flatMap(line => line.split(/(?<=[.!?])\s+/u));
  const clue = line => /[.!?…]$/u.test(line) ? line : line + ".";
  const clues = [clue(shorten(plain(detail?.narration) || lines[0] || topic, 220)), clue(shorten(lines.at(-1) || focus, 220))];
  const language = plain(job.options?.voice).split("-")[0];
  const build = Object.hasOwn(angles, language) ? angles[language] : angles.id;
  const saved = Array.isArray(plan.nextEpisodes) ? plan.nextEpisodes : [];
  const ideas = [];
  for (const candidate of [...saved, ...build(focus, topic, clues)]) {
    const title = shorten(plain(candidate?.title), 100);
    const draft = plain(candidate?.draft);
    if (key(title) && draft.length >= 5 && !ideas.some(idea => key(idea.title) === key(title))) {
      ideas.push({ title, draft: shorten(draft, 4000) });
    }
    if (ideas.length === 3) break;
  }
  return ideas;
}
