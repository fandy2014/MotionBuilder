import assert from "node:assert/strict";
import test from "node:test";
import { episodeIdeas } from "../laravel/public/series/ideas.js";
import { applyPlanEdits, publicPlan } from "../server/auto.mjs";

test("completed videos without a saved plan offer three editable episode drafts", () => {
  for (const voice of ["id-ID-ArdiNeural", "en-US-AvaNeural", "ms-MY-YasminNeural"]) {
    const ideas = episodeIdeas({ name: "KRL", options: { voice } });
    assert.equal(new Set(ideas.map(idea => idea.title)).size, 3);
    assert.ok(ideas.every(idea => idea.title.includes("KRL") && idea.draft.includes("KRL")));
  }
});

test("saved ideas reach the studio, incomplete suggestions are filled, and revised scripts get fresh ideas", () => {
  const idea = { title: "Isi saldo tanpa uang tunai", draft: "Apa yang terjadi saat saldo kartu diisi ulang?" };
  const plan = { title: "Kartu KRL", cover_title: "Sekali tap", nextEpisodes: [idea, idea, null],
    scenes: [{ narration: "Kartu berkomunikasi dengan gerbang.", caption_title: "Gerbang", caption_sub: "" }] };
  const suggestions = episodeIdeas({ plan: publicPlan(plan) });
  assert.deepEqual(suggestions[0], idea);
  assert.equal(new Set(suggestions.map(item => item.title)).size, 3);
  const updated = applyPlanEdits(plan, { ...plan, title: "Perjalanan kereta", scenes: [{ narration: "Kereta berangkat dari stasiun." }] }, 0);
  assert.equal(updated.nextEpisodes, undefined);
  assert.match(episodeIdeas({ plan: publicPlan(updated) })[0].draft, /Kereta berangkat/);
});
