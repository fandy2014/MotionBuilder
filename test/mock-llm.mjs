// Jawaban AI tiruan untuk menguji pipeline tanpa API key (AI_MOCK=1).
let fixCalls = 0;
const plan = {
  title: "Uji Pipeline",
  cover_title: "Rahasia Bola Kuning",
  cover_scene: 2,
  nextEpisodes: [
    { title: "Ke mana pantulan bola mengarah?", draft: "Bola melambung lagi. Coba ikuti arah pantulannya." },
    { title: "Saat lintasan berubah", draft: "Lintasan bola kini berbelok. Bagaimana bola melewati tikungan?" },
    { title: "Balapan dua bola", draft: "Dua bola berada di garis awal. Bola mana yang mencapai ujung lintasan lebih dulu?" },
  ],
  publication: {
    titles: ["Ke Mana Bola Kuning Bergerak?", "Ikuti Bola Kuning", "Dua Adegan, Satu Bola"],
    descriptions: ["Ikuti bola kuning dari adegan pertama.", "Apa yang berubah saat bola berpindah adegan?"],
    hashtags: ["#BolaKuning", "#Animasi"],
  },
  style: { palette: ["#7fc4f0", "#8a5a30", "#ffb020"], look: "flat", recurring: "bola kuning" },
  scenes: [
    { narration: "Ini adegan pertama untuk menguji pipeline.", caption_title: "1. Adegan pertama", caption_sub: "Uji coba", visual: "bola bergerak", ambient: "kota", hit: "", image: 1 },
    { narration: "Adegan kedua sengaja error dulu, lalu diperbaiki.", caption_title: "2. Adegan kedua", caption_sub: "", visual: "bola", ambient: "bor", hit: "dentum", image: 0 },
  ],
};
const rem = (color) => "```tsx\nimport React from \"react\";\nimport { AbsoluteFill } from \"remotion\";\nimport { useTime, prog, ease, easeInOut, Label } from \"../kit\";\nexport const Scene: React.FC = () => {\n  const { t, total, W, H } = useTime();\n  const z = 1 + 0.15 * easeInOut(t / total);\n  return (\n    <AbsoluteFill style={{ backgroundColor: \"#7fc4f0\" }}>\n      <svg viewBox={`0 0 ${W} ${H}`} width={W} height={H}>\n        <g transform={`translate(${W / 2} ${H / 2}) scale(${z}) translate(${-W / 2} ${-H / 2})`}>\n          <rect x={0} y={H * 0.6} width={W} height={H * 0.4} fill=\"#8a5a30\" />\n          <circle cx={200 + 900 * ease(prog(t, 0.5, 3))} cy={H * 0.55} r={60} fill=\"" + color + "\" />\n        </g>\n      </svg>\n      <Label x={W * 0.7} y={H * 0.55} text=\"Bola\" at={1} />\n    </AbsoluteFill>\n  );\n};\n```";
const mot = (color) => "```js\nfunction render(t) {\n  const z = 1 + 0.15 * easeInOut(t / DUR);\n  ctx.fillStyle = '#7fc4f0'; ctx.fillRect(0, 0, W, H);\n  ctx.save(); ctx.translate(W / 2, H / 2); ctx.scale(z, z); ctx.translate(-W / 2, -H / 2);\n  ctx.fillStyle = '#8a5a30'; ctx.fillRect(0, H * 0.6, W, H * 0.4);\n  ctx.fillStyle = '" + color + "'; ctx.beginPath(); ctx.arc(200 + 900 * ease(prog(t, 0.5, 3)), H * 0.55, 60, 0, Math.PI * 2); ctx.fill();\n  ctx.restore();\n  label(W * 0.7, H * 0.55, 'Bola', t, 1);\n}\n```";
export const mockLLM = async ({ system, user }) => {
  const usage = { input: 100, output: 100 };
  if (system.includes("sutradara")) return { text: "```json\n" + JSON.stringify(plan) + "\n```", usage };
  const motlab = system.includes("ENGINE: motlab");
  const isFix = user.includes("ERROR saat dijalankan");
  if (isFix) fixCalls++;
  if (user.includes("ADEGAN 2") && !isFix) {
    return { text: motlab ? "```js\nfunction render(t) { tidakAda(t); }\n```" : "```tsx\nimport React from \"react\";\nexport const Scene: React.FC = () => { throw new Error(\"sengaja rusak\"); };\n```", usage };
  }
  return { text: motlab ? mot(isFix ? "#ff4040" : "#ffb020") : rem(isFix ? "#ff4040" : "#ffb020"), usage };
};
export const fixCount = () => fixCalls;
