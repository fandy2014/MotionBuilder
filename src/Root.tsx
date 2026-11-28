import { Composition } from "remotion";
import { Cover, coverMetadata } from "./Cover";
import { calculateMetadata, Explainer } from "./Explainer";

export const RemotionRoot: React.FC = () => {
  return (
    <>
    <Composition
      id="Cover"
      component={Cover}
      calculateMetadata={coverMetadata}
      durationInFrames={1}
      fps={30}
      width={1280}
      height={720}
      defaultProps={{ bg: "", logo: "", title: "Kenapa Pesawat Bisa Terbang?", accent: "#ffd34d", portrait: false, style: "auto" }}
    />
    <Composition
      id="Explainer"
      component={Explainer}
      calculateMetadata={calculateMetadata}
      durationInFrames={300}
      fps={30}
      width={1920}
      height={1080}
      defaultProps={{
        name: "Contoh",
        ratio: "16:9",
        voice: "id-ID-ArdiNeural",
        accent: "#ffd34d",
        watermark: "",
        music: "",
        musicVolume: 0.3,
        narrationVolume: 0.6,
        sfxVolume: 0.8,
        whoosh: "",
        scenes: [
          {
            type: "judul",
            title: "Judul Video",
            subtitle: "Subjudul",
            narration: "",
            image: "",
            camera: "zoom-in",
            focusX: 0.5,
            focusY: 0.5,
            labels: [],
            cards: [],
            sfx: "",
            hit: "",
            captionPos: "atas",
            duration: 4,
            audio: "",
          },
          {
            type: "gambar",
            title: "1. Tahap pertama",
            subtitle: "Keterangan singkat",
            narration: "",
            image: "",
            camera: "zoom-in",
            focusX: 0.6,
            focusY: 0.5,
            labels: [{ text: "Bagian penting", x: 0.6, y: 0.55, at: 1 }],
            cards: [],
            sfx: "",
            hit: "",
            captionPos: "atas",
            duration: 5,
            audio: "",
          },
          {
            type: "kartu",
            title: "Mengapa?",
            subtitle: "",
            narration: "",
            image: "",
            camera: "diam",
            focusX: 0.5,
            focusY: 0.5,
            labels: [],
            cards: [
              { icon: "💰", title: "Mahal", text: "Penjelasan singkat" },
              { icon: "⏱️", title: "Lama", text: "Penjelasan singkat" },
              { icon: "✅", title: "Solusi", text: "Penjelasan singkat" },
            ],
            sfx: "",
            hit: "",
            captionPos: "atas",
            duration: 6,
            audio: "",
          },
        ],
      }}
    />
    </>
  );
};
