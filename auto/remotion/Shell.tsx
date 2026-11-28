import { Audio } from "@remotion/media";
import React from "react";
import { AbsoluteFill, Easing, getInputProps, Img, interpolate, Series, staticFile, useCurrentFrame, useVideoConfig } from "remotion";
import { backOut, FONT } from "./kit";
import data from "./data.json";
import { SCENES } from "./scenes";

const clampO = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

type Cap = { bg: string; title: string; sub: string; radius: number; font: string; glow?: boolean; light?: boolean };
type Sub = { s: number; e: number; w: [string, number, number][] };
type SceneData = { duration: number; title: string; sub: string; subs?: Sub[]; img?: string };
type Data = {
  width: number;
  height: number;
  accent: string;
  watermark: string;
  logo?: string;
  subtitles?: boolean;
  caption?: Cap;
  scenes: SceneData[];
  audio: { file: string; start: number; volume: number; loop: boolean; length: number }[];
};
const D = data as unknown as Data;
const CAP: Cap = D.caption || { bg: "rgba(10,20,35,0.78)", title: "#fff", sub: "#ffd88a", radius: 24, font: FONT };
// Warna teks yang kontras di atas warna aksen.
const onAccent = (hex: string) => {
  const n = parseInt(hex.replace("#", "").slice(0, 6), 16);
  const l = (0.299 * ((n >> 16) & 255) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) / 255;
  return l > 0.55 ? "#111" : "#fff";
};
const CLEAN = Boolean((getInputProps() as { clean?: boolean }).clean);

const Caption: React.FC<{ title: string; sub: string; accent: string }> = ({ title, sub, accent }) => {
  const frame = useCurrentFrame();
  const { durationInFrames, width, height } = useVideoConfig();
  const u = Math.min(width, height) / 1080;
  if (!title && !sub) return null;
  return (
    <div style={{ position: "absolute", left: 80 * u, right: 80 * u, top: 70 * u, display: "flex" }}>
      <div
        style={{
          padding: `${20 * u}px ${34 * u}px`,
          borderRadius: CAP.radius * u,
          backgroundColor: CAP.bg,
          borderLeft: `${10 * u}px solid ${accent}`,
          boxShadow: CAP.glow ? `0 0 ${30 * u}px ${accent}55, inset 0 0 0 ${2 * u}px ${accent}66` : CAP.light ? `0 ${10 * u}px ${30 * u}px rgba(0,0,0,0.18)` : undefined,
          fontFamily: CAP.font,
          opacity: interpolate(frame, [8, 20, durationInFrames - 12, durationInFrames], [0, 1, 1, 0], clampO),
          translate: interpolate(frame, [8, 28], [`0px ${30 * u}px`, "0px 0px"], {
            ...clampO,
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        {title ? <div style={{ fontSize: 60 * u, fontWeight: 800, color: CAP.title, lineHeight: 1.1 }}>{title}</div> : null}
        {sub ? <div style={{ fontSize: 36 * u, fontWeight: 500, color: CAP.sub, marginTop: 8 * u, lineHeight: 1.25 }}>{sub}</div> : null}
      </div>
    </div>
  );
};

// Subtitle gaya TikTok/Reels: 3-5 kata per kelompok, kata yang sedang diucapkan disorot.
const Subtitles: React.FC<{ subs: Sub[]; accent: string }> = ({ subs, accent }) => {
  const frame = useCurrentFrame();
  const { fps, width, height } = useVideoConfig();
  const t = frame / fps;
  const u = Math.min(width, height) / 1080;
  const portrait = height > width;
  const cur = subs.find((c) => t >= c.s && t < c.e);
  if (!cur) return null;
  const pop = backOut(Math.min(1, (t - cur.s) / 0.18));
  let active = -1;
  cur.w.forEach((w, i) => {
    if (t >= w[1]) active = i;
  });
  return (
    <div
      style={{
        position: "absolute",
        left: 60 * u,
        right: 60 * u,
        top: portrait ? height * 0.7 : undefined,
        bottom: portrait ? undefined : 120 * u,
        display: "flex",
        justifyContent: "center",
      }}
    >
      <div
        style={{
          display: "flex",
          flexWrap: "wrap",
          justifyContent: "center",
          gap: `${6 * u}px ${16 * u}px`,
          maxWidth: portrait ? width * 0.86 : width * 0.72,
          transform: `scale(${0.85 + 0.15 * pop})`,
          opacity: Math.min(1, (t - cur.s) / 0.08),
          fontFamily: FONT,
          fontWeight: 900,
          fontSize: (portrait ? 84 : 66) * u,
          lineHeight: 1.15,
          textTransform: "uppercase",
          letterSpacing: "-0.01em",
        }}
      >
        {cur.w.map((w, i) => {
          const on = i === active;
          const k = on ? backOut(Math.min(1, (t - w[1]) / 0.15)) : 0;
          return (
            <span
              key={i}
              style={{
                position: "relative",
                padding: `${2 * u}px ${12 * u}px`,
                borderRadius: 14 * u,
                color: on ? onAccent(accent) : i < active ? "#fff" : "rgba(255,255,255,0.92)",
                backgroundColor: on ? accent : "transparent",
                transform: `scale(${1 + 0.1 * k}) rotate(${on ? -2 * k : 0}deg)`,
                WebkitTextStroke: on ? undefined : `${7 * u}px #000`,
                paintOrder: "stroke fill",
                textShadow: on ? undefined : `0 ${5 * u}px ${14 * u}px rgba(0,0,0,0.55)`,
                boxShadow: on ? `0 ${8 * u}px ${24 * u}px rgba(0,0,0,0.35)` : undefined,
              }}
            >
              {w[0]}
            </span>
          );
        })}
      </div>
    </div>
  );
};

// Foto dari pengguna: kartu berbingkai yang muncul memantul lalu melayang pelan.
const PhotoCard: React.FC<{ src: string; accent: string }> = ({ src, accent }) => {
  const frame = useCurrentFrame();
  const { fps, width, height, durationInFrames } = useVideoConfig();
  const t = frame / fps;
  const u = Math.min(width, height) / 1080;
  const portrait = height > width;
  const box = portrait ? { x: 140, y: 520, w: 800, h: 680 } : { x: 1010, y: 250, w: 830, h: 560 };
  const p = backOut(Math.min(1, Math.max(0, (t - 0.6) / 0.6)));
  const o = Math.min(1, Math.max(0, (t - 0.6) / 0.25));
  const float = Math.sin(t * 1.3) * 8 * u;
  const z = 1 + 0.08 * (frame / durationInFrames);
  return (
    <div
      style={{
        position: "absolute",
        left: box.x,
        top: box.y + float,
        width: box.w,
        height: box.h,
        opacity: o,
        transform: `scale(${0.6 + 0.4 * p}) rotate(${(1 - p) * -6 + 1.2}deg)`,
        borderRadius: 26 * u,
        padding: 12 * u,
        background: "#fff",
        boxShadow: `0 ${24 * u}px ${60 * u}px rgba(0,0,0,0.45), 0 0 0 ${4 * u}px ${accent}`,
      }}
    >
      <div style={{ width: "100%", height: "100%", borderRadius: 18 * u, overflow: "hidden", background: "#111" }}>
        <Img src={staticFile(src)} style={{ width: "100%", height: "100%", objectFit: "cover", transform: `scale(${z})` }} />
      </div>
    </div>
  );
};

const Fade: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  return (
    <AbsoluteFill style={{ opacity: interpolate(frame, [0, 10, durationInFrames - 8, durationInFrames], [0, 1, 1, 0.15], clampO) }}>
      {children}
    </AbsoluteFill>
  );
};

export const Full: React.FC = () => {
  const { fps, width, height } = useVideoConfig();
  const u = Math.min(width, height) / 1080;
  return (
    <AbsoluteFill style={{ backgroundColor: "#05080f" }}>
      <Series>
        {D.scenes.map((s, i) => {
          const S = SCENES[i];
          return (
            <Series.Sequence key={i} name={`Adegan ${i + 1}`} durationInFrames={Math.round(s.duration * fps)}>
              <Fade>
                <AbsoluteFill style={{ overflow: "hidden" }}>
                  <S />
                </AbsoluteFill>
                {s.img ? <PhotoCard src={s.img} accent={D.accent} /> : null}
                {CLEAN ? null : <Caption title={s.title} sub={s.sub} accent={D.accent} />}
                {!CLEAN && D.subtitles && s.subs ? <Subtitles subs={s.subs} accent={D.accent} /> : null}
              </Fade>
            </Series.Sequence>
          );
        })}
      </Series>
      {CLEAN
        ? null
        : D.audio.map((a, i) => (
            <Audio
              key={i}
              src={staticFile(a.file)}
              from={Math.round(a.start * fps)}
              volume={a.volume}
              loop={a.loop}
              durationInFrames={a.length ? Math.round(a.length * fps) : undefined}
            />
          ))}
      {D.logo && !CLEAN ? (
        <Img
          src={staticFile(D.logo)}
          style={{ position: "absolute", ...(height > width ? { left: 50 * u, bottom: 40 * u } : { right: 50 * u, top: 60 * u }), maxWidth: 220 * u, maxHeight: 120 * u, objectFit: "contain", opacity: 0.92, filter: "drop-shadow(0 4px 10px rgba(0,0,0,0.45))" }}
        />
      ) : null}
      {D.watermark && !CLEAN ? (
        <div
          style={{
            position: "absolute",
            right: 50 * u,
            bottom: 36 * u,
            fontFamily: FONT,
            fontSize: 38 * u,
            fontWeight: 700,
            color: "#fff",
            opacity: 0.3,
            textShadow: "0 2px 6px rgba(0,0,0,0.5)",
          }}
        >
          {D.watermark}
        </div>
      ) : null}
    </AbsoluteFill>
  );
};
