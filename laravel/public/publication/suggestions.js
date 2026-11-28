const wording = {
  id: {
    video: "Cerita dalam animasi", tag: "#Animasi",
    closer: topic => `${topic} dalam animasi singkat`,
    angle: topic => `${topic} — detail mana yang kamu tangkap?`,
    invite: "Bagian mana yang ingin kamu lihat lebih dekat?",
    discuss: "Detail mana yang paling bikin kamu penasaran?",
  },
  en: {
    video: "An animated story", tag: "#Animation",
    closer: topic => `${topic} in one short animation`,
    angle: topic => `${topic} — which detail caught your eye?`,
    invite: "Which part would you like to see up close?",
    discuss: "If you told a friend this story, which part would you start with?",
  },
  ms: {
    video: "Kisah dalam animasi", tag: "#Animasi",
    closer: topic => `${topic} dalam animasi pendek`,
    angle: topic => `${topic} — perincian mana yang menarik perhatian anda?`,
    invite: "Bahagian mana yang anda mahu lihat dengan lebih dekat?",
    discuss: "Jika anda ceritakan kisah ini kepada rakan, bahagian mana yang anda pilih?",
  },
};

const clean = value => typeof value === "string" ? value.trim().replace(/\s+/gu, " ") : "";
const key = text => text.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, " ").trim();
const unique = items => {
  const seen = new Set();
  return items.filter(item => {
    const id = key(item);
    if (!id || seen.has(id)) return false;
    seen.add(id);
    return true;
  });
};

function clip(text, limit) {
  if (text.length <= limit) return text;
  const cut = text.slice(0, limit - 1);
  return (cut.replace(/\s+\S*$/u, "") || cut) + "…";
}

function topicText(value) {
  return clean(value).replace(/\s*\(revisi \d+\)$/iu, "")
    .replace(/^(?:tolong\s+)?(?:buat(?:kan)?\s+)?(?:video|animasi)(?:\s+animasi)?\s+(?:tentang|mengenai)\s+/iu, "");
}

const stopWords = new Set(("ada adalah akan aku anda antara apa apakah atau bagaimana bagian banyak baru bisa buat cara " +
  "dalam dan dari dekat dengan dia dibalik itu jadi juga kamu karena ke kita lebih mana mau mengapa mereka " +
  "pada pakai para pun rahasia saja sangat sebuah secara sedang seperti singkat tak telah tentang terjadi " +
  "ternyata tidak untuk yang animasi video cerita kisah buatkan tolong inilah dibahas kenapa ini " +
  "bahagian boleh daripada ialah kerana oleh sahaja sudah " +
  "the and are but can for from has have how into its one that their this what when which who why with you your").split(/\s+/));

function topicHashtags(topic, captions, formatTag) {
  const words = topic.match(/[\p{L}\p{N}]+(?:[-’'][\p{L}\p{N}]+)*/gu) || [];
  const rest = key(captions.join(" ")).split(" ");
  const ranked = unique(words).filter(word => word.length >= 2 && word.length <= 26 &&
    !stopWords.has(word.toLowerCase()) && /\p{L}/u.test(word));
  const score = word => Number(rest.includes(key(word))) + 2 * Number(/\p{Ll}\p{Lu}|\p{Lu}{2}|-/u.test(word));
  ranked.sort((a, b) => score(b) - score(a));
  const tagWord = word => word.split(/[-’']/u)
    .map(part => /\p{Lu}/u.test(part) ? part : part[0].toUpperCase() + part.slice(1)).join("");
  const tags = ranked.slice(0, 2).map(word => "#" + tagWord(word));
  if (words.length >= 2 && words.length <= 3 && ranked.length === words.length && topic.length <= 30) {
    tags.unshift("#" + words.map(tagWord).join(""));
  }
  return [...tags, formatTag];
}

function sentences(text) {
  return clean(text).split(/(?<=[.!?])\s+/u).filter(Boolean);
}

const strings = value => Array.isArray(value) ? value.map(clean).filter(Boolean) : [];
const finish = text => /[.!?…”"]$/u.test(text) ? text : text + ".";

export function publicationFor(job) {
  const plan = job.plan || {};
  const scenes = Array.isArray(plan.scenes) ? plan.scenes : [];
  const copy = wording[clean(job.options?.voice).split("-")[0]] || wording.id;
  const model = plan.publication || {};
  const captions = scenes.map(scene => topicText(scene?.caption_title)).filter(Boolean);
  const narration = scenes.map(scene => clean(scene?.narration)).filter(Boolean);
  const lines = sentences(narration.join(" "));
  const rawTitle = [plan.title, job.title, plan.cover_title, job.name, captions[0], job.prompt]
    .map(topicText).find(value => key(value) && !/^video$/iu.test(value)) || copy.video;
  // The local planner uses the first 60 characters of the script as its default title.
  const scriptTitle = narration.join(" ").startsWith(rawTitle);
  const subject = scriptTitle ? lines[0] : rawTitle;
  const topic = clip(subject, 74);
  const cover = topicText(plan.cover_title);
  const question = lines.find(line => line.endsWith("?") && line.length <= 95);
  const hook = captions.find(line => line.length < 60 && !subject.startsWith(line) && !/^adegan \d+$/iu.test(line));
  const distinctCover = cover !== rawTitle && !subject.startsWith(cover) ? cover : "";
  const sceneLine = lines.find(line => line.length >= 12 && line.length <= 84 && key(line) !== key(subject) && line !== question);
  const angles = [distinctCover, question, topic, hook, sceneLine,
    copy.closer(topic.replace(/[.!?…]+$/u, "")), copy.angle(topic.replace(/[.!?…]+$/u, ""))];
  const titles = unique([...strings(model.titles), ...angles].filter(Boolean).map(text => clip(text, 100))).slice(0, 3);

  const suppliedTags = strings(model.hashtags).map(tag => "#" + tag.replace(/^#/, ""))
    .filter(tag => /^#[\p{L}\p{N}_]{1,40}$/u.test(tag));
  const tags = unique([...suppliedTags, ...topicHashtags(rawTitle, captions, copy.tag)]).slice(0, 5);
  const opening = clip(lines[0] || topic, 200);
  const next = lines.find(line => key(line) !== key(lines[0] || "") && key(line) !== key(subject));
  const first = next ? finish(opening) + " " + finish(clip(next, 185)) : finish(opening) + " " + copy.invite;
  const detail = narration.slice(1).flatMap(sentences).find(line => !line.endsWith("?") && line !== next && line !== lines[0]);
  const secondLead = detail || distinctCover || topic;
  const second = finish(clip(secondLead, 200)) + " " + copy.discuss;
  const descriptions = unique([...strings(model.descriptions), first, second]).slice(0, 2).map(text => {
    const included = (text.match(/#[\p{L}\p{N}_]+/gu) || []).map(key);
    const extra = tags.filter(tag => !included.includes(key(tag)));
    return [text, extra.join(" ")].filter(Boolean).join("\n\n");
  });
  return { titles, descriptions };
}
