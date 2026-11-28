import assert from "node:assert/strict";
import test from "node:test";
import { publicationFor } from "../laravel/public/publication/suggestions.js";
import { applyPlanEdits, publicPlan } from "../server/auto.mjs";

const scene = { narration: "Kartu ini tidak punya baterai. Dari mana energinya?", caption_title: "Kartu tanpa baterai", caption_sub: "" };
const plan = {
  title: "Energi Kartu KRL", cover_title: "Sekali Tap!", scenes: [scene],
  publication: {
    titles: ["Dari mana energi kartu KRL?", "Satu tap di gerbang KRL", "Kartu tanpa baterai"],
    descriptions: ["Kartu KRL ini bekerja tanpa baterai. #KRL", "Apa yang terjadi saat kamu mengetuk kartu di gerbang?"],
    hashtags: ["#KRL", "Kartu", "#krl"],
  },
};

test("saved suggestions reach the result and each description includes unique hashtags", () => {
  const copy = publicationFor({ plan: publicPlan(plan) });
  assert.deepEqual(copy.titles, plan.publication.titles);
  assert.equal(copy.descriptions.length, 2);
  for (const description of copy.descriptions) {
    assert.equal(description.match(/#krl/gi).length, 1);
    assert.match(description, /#Kartu/);
  }
});

test("script edits replace obsolete suggestions, while a visual-only edit preserves them", () => {
  const visual = applyPlanEdits(plan, { ...plan, scenes: [{ ...scene, visual: "Gerbang biru" }] }, 0);
  assert.deepEqual(visual.publication, plan.publication);
  const edited = applyPlanEdits(plan, { ...plan, scenes: [{ ...scene, narration: "Antena di dalam kartu menerima energi." }] }, 0);
  assert.equal(edited.publication, undefined);
  assert.match(publicationFor({ plan: publicPlan(edited) }).descriptions[0], /Antena di dalam kartu/);
});

test("old jobs, fixed-template scripts and incomplete model responses have five usable options", () => {
  const script = "Bagaimana gletser bergerak? Es mengalir 1.5 meter dan meninggalkan jejak panjang di lembah.";
  const truncated = script.slice(0, 60);
  const fixed = { title: truncated, cover_title: truncated, scenes: [{ narration: script, caption_title: truncated }] };
  for (const job of [
    { name: "Terumbu karang (revisi 2)" }, { plan: fixed },
    { plan: { ...fixed, publication: { titles: ["Es", "Es!"], hashtags: [null] } } },
  ]) {
    const { titles, descriptions } = publicationFor(job);
    assert.equal(new Set(titles).size, 3);
    assert.equal(new Set(descriptions).size, 2);
    assert.ok(titles.every(title => title.length > 0 && title.length <= 100 && !title.includes("(revisi")));
    assert.ok(descriptions.every(description => description.includes("\n\n#") && description.includes("#Animasi")));
  }
  const copy = publicationFor({ plan: fixed });
  assert.ok(!copy.titles.includes(truncated));
  assert.match(copy.descriptions[0], /1\.5 meter/);
});
