// Each boundary stores the end of one part and the start of the next, so only
// whitespace between episodes is omitted from the reviewed text.
function boundaries(text, allowWordBreak) {
  const cuts = [{ end: 0, start: 0, penalty: 0 }];
  for (let i = 1; i < text.length; i++) {
    if (/[\uDC00-\uDFFF]/u.test(text[i]) || /\s/u.test(text[i - 1])) continue;
    let next = i;
    while (next < text.length && /\s/u.test(text[next])) next++;
    const gap = text.slice(i, next);
    if (!allowWordBreak && !gap && /[\p{Script=Latin}\p{N}]/u.test(text[i - 1]) && /[\p{Script=Latin}\p{N}]/u.test(text[i])) continue;
    let penalty = gap ? .45 : 2;
    if (/[.!?。！？…]["'”’)]?$/u.test(text.slice(Math.max(0, i - 2), i))) penalty = .14;
    if (/\n[\t \r]*\n/u.test(gap)) penalty = 0;
    cuts.push({ end: i, start: next, penalty });
    i = Math.max(i, next - 1);
  }
  cuts.push({ end: text.length, start: text.length, penalty: 0 });
  return cuts;
}

export function splitText(input, count, maximum = 4000, minimum = 5, allowWordBreak = false) {
  if (!Number.isInteger(count) || count < 1 || count > 16) throw new Error("Jumlah bagian tidak valid.");
  const text = input.trim();
  const cuts = boundaries(text, allowWordBreak);
  const last = cuts.length - 1;
  // feasible[n][i] tells us whether exactly n valid parts fit after boundary i.
  // The sliding window counts reachable next boundaries within the length limits.
  const feasible = [new Uint8Array(cuts.length)];
  feasible[0][last] = 1;
  for (let n = 1; n <= count; n++) {
    const previous = feasible[n - 1], level = new Uint8Array(cuts.length);
    let lo = 0, hi = 0, available = 0;
    for (let i = 0; i < last; i++) {
      const start = cuts[i].start;
      while (hi <= last && cuts[hi].end <= start + maximum) available += previous[hi++];
      while (lo < hi && cuts[lo].end < start + minimum) available -= previous[lo++];
      level[i] = Number(available > 0);
    }
    feasible.push(level);
  }
  if (!feasible[count][0]) {
    throw new Error(`Sesuaikan jumlah bagian atau naskah agar setiap bagian memuat ${minimum}–${maximum} karakter.`);
  }
  const parts = [];
  let index = 0;
  for (let left = count; left > 0; left--) {
    const start = cuts[index].start, target = (text.length - start) / left;
    let best = -1, bestScore = Infinity;
    for (let j = index + 1; j <= last; j++) {
      const size = cuts[j].end - start;
      if (size > maximum) break;
      if (size < minimum || !feasible[left - 1][j]) continue;
      const score = Math.abs(size - target) / target + cuts[j].penalty;
      if (score < bestScore) { best = j; bestScore = score; }
    }
    parts.push(text.slice(start, cuts[best].end));
    index = best;
  }
  return parts;
}

export function scriptTitle(text, limit = 100) {
  const line = text.trim().split(/\n|(?<=[.!?])\s+/u)[0].replace(/^#+\s*/u, "").trim();
  if (line.length <= limit) return line;
  const cut = line.slice(0, limit - 1).replace(/[\uD800-\uDBFF]$/u, "");
  return (cut.replace(/\s+\S*$/u, "") || cut) + "…";
}
