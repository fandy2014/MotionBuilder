// Preset bersama: gaya visual, suara narator, musik latar.

const SANS = "Inter, 'Noto Sans', Arial, sans-serif";
const SERIF = "'Liberation Serif', Georgia, 'Times New Roman', serif";

// caption: tampilan kotak judul + subtitle + cover sesuai gaya
export const STYLES = {
  auto: {
    name: "Otomatis",
    desc: "AI memilih gaya sesuai topik",
    swatch: ["#7fc4f0", "#ffb020", "#8a5a30", "#163a6b"],
    prompt: "",
    accent: "#ffd34d",
    caption: { bg: "rgba(10,20,35,0.78)", title: "#ffffff", sub: "#ffd88a", radius: 24, font: SANS },
  },
  tech: {
    name: "Gelap / Teknologi",
    desc: "Latar gelap, neon, hologram",
    swatch: ["#070b1a", "#22d3ee", "#a78bfa", "#1e293b"],
    prompt:
      "GAYA WAJIB: latar gelap biru tua kehitaman (#070b1a, #0d1530, #13203f), aksen neon cyan #22d3ee dan ungu #a78bfa, sedikit magenta #f472b6. Garis grid tipis, efek cahaya (glow) di tepi objek, elemen HUD/hologram, ikon bergaris bercahaya, partikel cahaya kecil. Objek tetap ilustrasi vektor yang rapi dan berdetail.",
    accent: "#22d3ee",
    caption: { bg: "rgba(7,11,26,0.85)", title: "#e6faff", sub: "#67e8f9", radius: 14, font: SANS, glow: true },
  },
  edukasi: {
    name: "Cerah / Edukasi",
    desc: "Warna ceria ala buku pelajaran",
    swatch: ["#8fd3ff", "#ffc531", "#5cc46b", "#ff7a59"],
    prompt:
      "GAYA WAJIB: cerah dan ramah seperti buku pelajaran anak: langit biru muda #8fd3ff, kuning #ffc531, hijau #5cc46b, oranye #ff7a59, putih. Bentuk membulat, garis tepi gelap tebal (#1f2a44, 4-6px) di objek utama, bayangan datar sederhana, ekspresi ceria pada karakter.",
    accent: "#ffc531",
    caption: { bg: "rgba(255,255,255,0.95)", title: "#1f2a44", sub: "#2f6fdc", radius: 28, font: SANS, light: true },
  },
  minimalis: {
    name: "Minimalis",
    desc: "Bersih, sedikit warna, banyak ruang",
    swatch: ["#f6f4ef", "#111111", "#e63946", "#9ca3af"],
    prompt:
      "GAYA WAJIB: minimalis modern. Latar putih gading #f6f4ef, hanya 2-3 warna: hitam #111111, merah #e63946, abu #9ca3af. Banyak ruang kosong, garis tipis 2-3px, bentuk geometris sederhana, tanpa tekstur. Gerakan halus dan elegan.",
    accent: "#e63946",
    caption: { bg: "rgba(255,255,255,0.94)", title: "#111111", sub: "#555555", radius: 6, font: SANS, light: true },
  },
  koran: {
    name: "Koran / Vintage",
    desc: "Kertas tua, tinta, ilustrasi cetak",
    swatch: ["#efe6d2", "#1b140c", "#8b1e1e", "#a8875a"],
    prompt:
      "GAYA WAJIB: koran / poster cetak lama. Latar kertas krem #efe6d2 dengan bercak/serat halus, tinta hitam kecoklatan #1b140c, aksen merah tua #8b1e1e dan coklat #a8875a. Arsiran garis (hatching) dan titik halftone untuk bayangan, garis tepi seperti cukilan kayu. Teks di gambar memakai huruf serif.",
    accent: "#8b1e1e",
    caption: { bg: "rgba(243,234,214,0.96)", title: "#1b140c", sub: "#6b4f2a", radius: 2, font: SERIF, light: true },
  },
};
export const styleOf = (id) => STYLES[id] || STYLES.auto;

export const LANGS = {
  id: { name: "Indonesia", sample: "Halo! Ini contoh suara narator untuk video Anda. Bagaimana menurut Anda?" },
  en: { name: "Inggris", sample: "Hi there! This is a sample of the narrator voice for your video. How does it sound?" },
  ms: { name: "Melayu (Malaysia)", sample: "Hai! Ini contoh suara pencerita untuk video anda. Bagaimana pendapat anda?" },
};

export const VOICES = [
  { id: "id-ID-ArdiNeural", lang: "id", label: "Ardi", gender: "Pria" },
  { id: "id-ID-GadisNeural", lang: "id", label: "Gadis", gender: "Wanita" },
  { id: "en-US-AndrewNeural", lang: "en", label: "Andrew (AS)", gender: "Pria" },
  { id: "en-US-BrianNeural", lang: "en", label: "Brian (AS)", gender: "Pria" },
  { id: "en-US-ChristopherNeural", lang: "en", label: "Christopher (AS)", gender: "Pria" },
  { id: "en-GB-RyanNeural", lang: "en", label: "Ryan (Inggris)", gender: "Pria" },
  { id: "en-US-AvaNeural", lang: "en", label: "Ava (AS)", gender: "Wanita" },
  { id: "en-US-EmmaNeural", lang: "en", label: "Emma (AS)", gender: "Wanita" },
  { id: "en-US-JennyNeural", lang: "en", label: "Jenny (AS)", gender: "Wanita" },
  { id: "en-GB-SoniaNeural", lang: "en", label: "Sonia (Inggris)", gender: "Wanita" },
  { id: "ms-MY-OsmanNeural", lang: "ms", label: "Osman", gender: "Pria" },
  { id: "ms-MY-YasminNeural", lang: "ms", label: "Yasmin", gender: "Wanita" },
];
export const voiceOf = (id) => VOICES.find((v) => v.id === id) || VOICES[0];

// kecepatan -30%..+30%, nada -10..+10 Hz
export const cleanRate = (r) => {
  const n = Math.round(Number(String(r ?? "0").replace("%", "")));
  return `${Number.isFinite(n) && n < 0 ? "-" : "+"}${Math.min(30, Math.abs(Number.isFinite(n) ? n : 0))}%`;
};
export const cleanPitch = (p) => {
  const n = Math.round(Number(String(p ?? "0").replace(/hz/i, "")));
  return `${Number.isFinite(n) && n < 0 ? "-" : "+"}${Math.min(10, Math.abs(Number.isFinite(n) ? n : 0))}Hz`;
};

export const MUSIC = {
  dokumenter: { file: "musik.wav", name: "Dokumenter", desc: "Tenang, mengalir" },
  santai: { file: "musik-santai.wav", name: "Santai", desc: "Lo-fi, hangat" },
  semangat: { file: "musik-semangat.wav", name: "Semangat", desc: "Upbeat, energik" },
  dramatis: { file: "musik-dramatis.wav", name: "Dramatis", desc: "Sinematik, tegang" },
  ceria: { file: "musik-ceria.wav", name: "Ceria", desc: "Akustik, riang" },
};
export const musicOf = (m) => (m === true ? "dokumenter" : MUSIC[m] ? m : "");

export const SFX = [
  ["", "— tanpa —"],
  ["sfx-kota.wav", "Suasana kota"],
  ["sfx-hum.wav", "Dengung mesin"],
  ["sfx-gali.wav", "Galian / ekskavator"],
  ["sfx-crane.wav", "Derek crane"],
  ["sfx-bor.wav", "Mesin bor"],
  ["sfx-cincin.wav", "Denting logam berulang"],
  ["sfx-tarik.wav", "Gemuruh tarikan"],
  ["sfx-cor.wav", "Cor beton"],
  ["sfx-tanah.wav", "Tanah longsor/timbun"],
  ["sfx-kereta.wav", "Kereta lewat"],
  ["sfx-rel.wav", "Ketukan palu"],
];
export const HITS = [
  ["", "— tanpa —"],
  ["sfx-dentum.wav", "Dentuman"],
  ["sfx-boom.wav", "Boom dalam"],
  ["sfx-batu.wav", "Gerusan batu"],
  ["sfx-pop.wav", "Pop"],
  ["sfx-klakson.wav", "Klakson kereta"],
  ["sfx-whoosh.wav", "Whoosh"],
];
