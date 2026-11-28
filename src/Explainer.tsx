import { Audio } from "@remotion/media";
import React from "react";
import {
  AbsoluteFill,
  CalculateMetadataFunction,
  Easing,
  Img,
  interpolate,
  Series,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import type { Project, Scene } from "./types";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
const FONT = "Inter, 'Noto Sans', Arial, sans-serif";
const LEAD = 0.4; // detik jeda sebelum narasi

export const calculateMetadata: CalculateMetadataFunction<Project> = ({ props }) => {
  const fps = 30;
  const total = props.scenes.reduce((a, s) => a + Math.max(1, Math.round(s.duration * fps)), 0);
  return {
    fps,
    durationInFrames: Math.max(30, total),
    width: props.ratio === "9:16" ? 1080 : 1920,
    height: props.ratio === "9:16" ? 1920 : 1080,
  };
};

const useUnit = () => {
  const { width, height } = useVideoConfig();
  return Math.min(width, height) / 1080;
};

const Background: React.FC<{ image: string; accent: string; dim?: number }> = ({ image, accent, dim = 0 }) => {
  if (image) {
    return (
      <AbsoluteFill>
        <Img src={image} style={{ width: "100%", height: "100%", objectFit: "cover" }} />
        {dim > 0 ? <AbsoluteFill style={{ backgroundColor: `rgba(8,14,24,${dim})` }} /> : null}
      </AbsoluteFill>
    );
  }
  return (
    <AbsoluteFill
      style={{
        background: `radial-gradient(circle at 30% 20%, ${accent}55 0%, #0c2340 55%, #08162a 100%)`,
      }}
    >
      <AbsoluteFill
        style={{
          backgroundImage:
            "linear-gradient(#1d3d66 1px, transparent 1px), linear-gradient(90deg, #1d3d66 1px, transparent 1px)",
          backgroundSize: "48px 48px",
          opacity: 0.5,
        }}
      />
    </AbsoluteFill>
  );
};

const cameraStyle = (scene: Scene, p: number): React.CSSProperties => {
  const e = Easing.inOut(Easing.sin)(p);
  const origin = `${scene.focusX * 100}% ${scene.focusY * 100}%`;
  switch (scene.camera) {
    case "zoom-in":
      return { transformOrigin: origin, scale: String(1 + 0.35 * e) };
    case "zoom-out":
      return { transformOrigin: origin, scale: String(1.35 - 0.35 * e) };
    case "pan-left":
      return { scale: "1.2", translate: `${6 - 12 * e}% 0%` };
    case "pan-right":
      return { scale: "1.2", translate: `${-6 + 12 * e}% 0%` };
    case "pan-up":
      return { scale: "1.2", translate: `0% ${6 - 12 * e}%` };
    case "pan-down":
      return { scale: "1.2", translate: `0% ${-6 + 12 * e}%` };
    default:
      return { transformOrigin: origin, scale: String(1.02 + 0.04 * e) };
  }
};

const Caption: React.FC<{ title: string; subtitle: string; accent: string; pos: "atas" | "bawah" }> = ({
  title,
  subtitle,
  accent,
  pos,
}) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const u = useUnit();
  if (!title && !subtitle) return null;
  return (
    <div
      style={{
        position: "absolute",
        left: 80 * u,
        right: 80 * u,
        [pos === "atas" ? "top" : "bottom"]: 80 * u,
        display: "flex",
      }}
    >
      <div
        style={{
          padding: `${22 * u}px ${36 * u}px`,
          borderRadius: 24 * u,
          backgroundColor: "rgba(10, 20, 35, 0.78)",
          borderLeft: `${10 * u}px solid ${accent}`,
          fontFamily: FONT,
          opacity: interpolate(frame, [6, 18, durationInFrames - 12, durationInFrames], [0, 1, 1, 0], clamp),
          translate: interpolate(frame, [6, 26], [`0px ${30 * u}px`, "0px 0px"], {
            ...clamp,
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          }),
        }}
      >
        {title ? (
          <div style={{ fontSize: 62 * u, fontWeight: 800, color: "#fff", lineHeight: 1.1 }}>{title}</div>
        ) : null}
        {subtitle ? (
          <div style={{ fontSize: 38 * u, fontWeight: 500, color: "#ffd88a", marginTop: 8 * u, lineHeight: 1.25 }}>
            {subtitle}
          </div>
        ) : null}
      </div>
    </div>
  );
};

const GambarScene: React.FC<{ scene: Scene; accent: string }> = ({ scene, accent }) => {
  const frame = useCurrentFrame();
  const { durationInFrames, fps } = useVideoConfig();
  const u = useUnit();
  const p = frame / Math.max(1, durationInFrames - 1);
  const pulse = 0.5 + 0.5 * Math.sin(frame / 5);
  return (
    <AbsoluteFill style={{ overflow: "hidden", backgroundColor: "#08162a" }}>
      <AbsoluteFill style={cameraStyle(scene, p)}>
        <Background image={scene.image} accent={accent} />
        {scene.labels.map((l, i) => {
          const show = interpolate(frame, [l.at * fps, l.at * fps + 14], [0, 1], {
            ...clamp,
            easing: Easing.out(Easing.back(1.6)),
          });
          return (
            <div
              key={i}
              style={{
                position: "absolute",
                left: `${l.x * 100}%`,
                top: `${l.y * 100}%`,
                opacity: Math.min(1, show),
              }}
            >
              <div
                style={{
                  position: "absolute",
                  left: -(14 + pulse * 8) * u,
                  top: -(14 + pulse * 8) * u,
                  width: (28 + pulse * 16) * u,
                  height: (28 + pulse * 16) * u,
                  borderRadius: "50%",
                  border: `${4 * u}px solid ${accent}`,
                }}
              />
              <div
                style={{
                  position: "absolute",
                  left: -7 * u,
                  top: -7 * u,
                  width: 14 * u,
                  height: 14 * u,
                  borderRadius: "50%",
                  backgroundColor: accent,
                }}
              />
              <div
                style={{
                  position: "absolute",
                  left: -1.5 * u,
                  top: -80 * u * show,
                  width: 3 * u,
                  height: 80 * u * show,
                  backgroundColor: accent,
                }}
              />
              <div
                style={{
                  position: "absolute",
                  bottom: 80 * u,
                  left: 0,
                  translate: "-50% 0",
                  scale: String(show),
                  whiteSpace: "nowrap",
                  padding: `${10 * u}px ${24 * u}px`,
                  borderRadius: 12 * u,
                  backgroundColor: accent,
                  color: "#1a1200",
                  fontFamily: FONT,
                  fontSize: 40 * u,
                  fontWeight: 800,
                  boxShadow: "0 6px 20px rgba(0,0,0,0.35)",
                }}
              >
                {l.text}
              </div>
            </div>
          );
        })}
      </AbsoluteFill>
      <Caption title={scene.title} subtitle={scene.subtitle} accent={accent} pos={scene.captionPos} />
    </AbsoluteFill>
  );
};

const KartuScene: React.FC<{ scene: Scene; accent: string }> = ({ scene, accent }) => {
  const frame = useCurrentFrame();
  const { durationInFrames, fps, width, height } = useVideoConfig();
  const u = useUnit();
  const portrait = height > width;
  const n = Math.max(1, scene.cards.length);
  const start = 1.5;
  const span = Math.max(1, durationInFrames / fps - start - 2);
  return (
    <AbsoluteFill style={{ overflow: "hidden" }}>
      <AbsoluteFill style={{ scale: String(1.05 + 0.05 * (frame / durationInFrames)) }}>
        <Background image={scene.image} accent={accent} dim={0.7} />
      </AbsoluteFill>
      <div
        style={{
          position: "absolute",
          top: 90 * u,
          left: 80 * u,
          right: 80 * u,
          textAlign: "center",
          fontFamily: FONT,
          fontSize: 84 * u,
          fontWeight: 900,
          color: "#fff",
          lineHeight: 1.1,
          opacity: interpolate(frame, [6, 18], [0, 1], clamp),
          scale: String(
            interpolate(frame, [6, 24], [0.85, 1], { ...clamp, easing: Easing.out(Easing.back(1.6)) }),
          ),
        }}
      >
        {scene.title}
        {scene.subtitle ? (
          <div style={{ fontSize: 44 * u, fontWeight: 600, color: accent, marginTop: 12 * u }}>{scene.subtitle}</div>
        ) : null}
      </div>
      <div
        style={{
          position: "absolute",
          top: (portrait ? 420 : 330) * u,
          bottom: 100 * u,
          left: 80 * u,
          right: 80 * u,
          display: "flex",
          flexDirection: portrait ? "column" : "row",
          gap: 40 * u,
        }}
      >
        {scene.cards.map((c, i) => {
          const at = (start + (span * i) / n) * fps;
          const pop = interpolate(frame, [at, at + 18], [0, 1], { ...clamp, easing: Easing.out(Easing.back(1.6)) });
          return (
            <div
              key={i}
              style={{
                flex: 1,
                borderRadius: 32 * u,
                backgroundColor: "#ffffff",
                borderTop: `${10 * u}px solid ${accent}`,
                padding: 36 * u,
                display: "flex",
                flexDirection: portrait ? "row" : "column",
                alignItems: "center",
                textAlign: portrait ? "left" : "center",
                gap: 20 * u,
                fontFamily: FONT,
                opacity: Math.min(1, pop * 1.5),
                scale: String(pop),
              }}
            >
              <div style={{ fontSize: 110 * u, lineHeight: 1 }}>{c.icon}</div>
              <div>
                <div style={{ fontSize: 46 * u, fontWeight: 900, color: "#1f2d44" }}>{c.title}</div>
                <div style={{ fontSize: 34 * u, fontWeight: 500, color: "#3b4a63", marginTop: 12 * u, lineHeight: 1.3 }}>
                  {c.text}
                </div>
              </div>
            </div>
          );
        })}
      </div>
    </AbsoluteFill>
  );
};

const JudulScene: React.FC<{ scene: Scene; accent: string }> = ({ scene, accent }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const u = useUnit();
  return (
    <AbsoluteFill style={{ overflow: "hidden" }}>
      <AbsoluteFill style={cameraStyle({ ...scene, camera: scene.camera === "diam" ? "zoom-in" : scene.camera }, frame / durationInFrames)}>
        <Background image={scene.image} accent={accent} />
      </AbsoluteFill>
      <AbsoluteFill style={{ background: "linear-gradient(180deg, rgba(0,0,0,0) 30%, rgba(0,0,0,0.65) 100%)" }} />
      <AbsoluteFill
        style={{ justifyContent: "flex-end", alignItems: "center", paddingBottom: 150 * u, paddingLeft: 80 * u, paddingRight: 80 * u }}
      >
        <div
          style={{
            fontFamily: FONT,
            fontSize: 110 * u,
            fontWeight: 900,
            color: "#fff",
            textAlign: "center",
            lineHeight: 1.1,
            textShadow: "0 6px 24px rgba(0,0,0,0.55)",
            opacity: interpolate(frame, [4, 24], [0, 1], clamp),
            translate: interpolate(frame, [4, 34], [`0px ${60 * u}px`, "0px 0px"], {
              ...clamp,
              easing: Easing.out(Easing.cubic),
            }),
          }}
        >
          {scene.title}
        </div>
        {scene.subtitle ? (
          <div
            style={{
              fontFamily: FONT,
              fontSize: 54 * u,
              fontWeight: 700,
              color: accent,
              marginTop: 14 * u,
              textAlign: "center",
              textShadow: "0 4px 18px rgba(0,0,0,0.6)",
              opacity: interpolate(frame, [20, 40], [0, 1], clamp),
            }}
          >
            {scene.subtitle}
          </div>
        ) : null}
      </AbsoluteFill>
    </AbsoluteFill>
  );
};

const SceneFade: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  return (
    <AbsoluteFill
      style={{
        opacity: interpolate(frame, [0, 10, durationInFrames - 8, durationInFrames], [0, 1, 1, 0.2], clamp),
      }}
    >
      {children}
    </AbsoluteFill>
  );
};

export const Explainer: React.FC<Project> = (p) => {
  const { fps } = useVideoConfig();
  const u = useUnit();
  return (
    <AbsoluteFill style={{ backgroundColor: "#060c16" }}>
      <Series>
        {p.scenes.map((s, i) => (
          <Series.Sequence key={i} name={`Adegan ${i + 1}`} durationInFrames={Math.max(1, Math.round(s.duration * fps))}>
            <SceneFade>
              {s.type === "kartu" ? (
                <KartuScene scene={s} accent={p.accent} />
              ) : s.type === "judul" ? (
                <JudulScene scene={s} accent={p.accent} />
              ) : (
                <GambarScene scene={s} accent={p.accent} />
              )}
            </SceneFade>
            {s.audio ? <Audio src={s.audio} from={Math.round(LEAD * fps)} volume={p.narrationVolume} /> : null}
            {s.sfx ? <Audio src={s.sfx} loop volume={p.sfxVolume} /> : null}
            {s.hit ? <Audio src={s.hit} volume={p.sfxVolume} /> : null}
            {i > 0 && p.whoosh ? <Audio src={p.whoosh} volume={p.sfxVolume * 0.7} /> : null}
          </Series.Sequence>
        ))}
      </Series>
      {p.music ? <Audio src={p.music} loop volume={p.musicVolume} /> : null}
      {p.watermark ? (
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
          {p.watermark}
        </div>
      ) : null}
    </AbsoluteFill>
  );
};
