import test from "node:test";
import assert from "node:assert/strict";
import { splitText, scriptTitle } from "../laravel/public/series/split-text.js";

test("paragraph cuts keep the script intact and respect the requested episode count", () => {
  const paragraphs = ["Bor berputar. Tanah terlepas.", "Batuan masuk ke konveyor.", "Segmen beton dipasang."];
  assert.deepEqual(splitText(paragraphs.join("\n\n"), 3), paragraphs);
  assert.equal(scriptTitle("## Segmen beton\nTeks narasi"), "Segmen beton");
  const uneven = ["Pendek saja.", "Kata ".repeat(700).trim(), "Penutup pendek.", "Teks ".repeat(700).trim()].join("\n\n");
  const parts = splitText(uneven, 2);
  assert.ok(parts.every(part => part.length >= 5 && part.length <= 4000));
  assert.equal(parts.join(" ").replace(/\s+/gu, " "), uneven.replace(/\s+/gu, " "));
});

test("checks the full sequence of cuts before choosing a natural boundary", () => {
  const words = ["empat", "lima", "x", "pendek", "dua", "panjang"];
  const script = words.join(" ");
  assert.deepEqual(splitText(script, 3, 12, 5).join(" ").split(" "), words);
  assert.throws(() => splitText("pendek", 2));
  assert.throws(() => splitText("a".repeat(15), 3));
  assert.throws(() => splitText("panjang ".repeat(1200), 2));
});

test("scene partitioning preserves Unicode even for an unbroken string", () => {
  const source = "🎬".repeat(1900);
  const parts = splitText(source, 7, 600, 1, true);
  assert.equal(parts.join(""), source);
  assert.ok(parts.every(part => part.length <= 600 && part.isWellFormed()));
});
