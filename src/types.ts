export type Camera =
  | "zoom-in"
  | "zoom-out"
  | "pan-left"
  | "pan-right"
  | "pan-up"
  | "pan-down"
  | "diam";

export type Label = { text: string; x: number; y: number; at: number };
export type Card = { icon: string; title: string; text: string };

export type Scene = {
  type: "gambar" | "kartu" | "judul";
  title: string;
  subtitle: string;
  narration: string;
  image: string; // URL, boleh kosong
  camera: Camera;
  focusX: number; // 0..1
  focusY: number; // 0..1
  labels: Label[];
  cards: Card[];
  sfx: string; // URL suara latar adegan, boleh kosong
  hit: string; // URL efek singkat di awal adegan, boleh kosong
  captionPos: "atas" | "bawah";
  // diisi server
  duration: number; // detik
  audio: string; // URL narasi
};

export type Project = {
  name: string;
  ratio: "16:9" | "9:16";
  voice: string;
  accent: string;
  watermark: string;
  music: string; // URL, boleh kosong
  musicVolume: number;
  narrationVolume: number;
  sfxVolume: number;
  scenes: Scene[];
  whoosh: string;
};
