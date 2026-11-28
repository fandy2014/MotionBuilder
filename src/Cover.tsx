// Thumbnail / cover video: gambar adegan + judul besar yang memancing klik.
import React from "react";
import { AbsoluteFill, CalculateMetadataFunction, Img } from "remotion";

export type CoverProps = {
  bg: string;
  logo: string;
  title: string;
  accent: string;
  portrait: boolean;
  style: string;
};

const SANS = "Inter, 'Noto Sans', Arial, sans-serif";
const SERIF = "'Liberation Serif', Georgia, 'Times New Roman', serif";

export const coverMetadata: CalculateMetadataFunction<CoverProps> = ({ props }) =>
  props.portrait ? { width: 1080, height: 1920 } : { width: 1280, height: 720 };

const onAccent = (hex: string) => {
  const n = parseInt(hex.replace("#", "").slice(0, 6), 16);
  const l = (0.299 * ((n >> 16) & 255) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) / 255;
  return l > 0.55 ? "#111" : "#fff";
};

// Kata terpanjang disorot dengan kotak warna aksen.
const splitTitle = (title: string) => {
  const words = title.trim().split(/\s+/).filter(Boolean);
  let hi = 0;
  words.forEach((w, i) => {
    if (w.replace(/[^\p{L}\p{N}]/gu, "").length >= words[hi].replace(/[^\p{L}\p{N}]/gu, "").length) hi = i;
  });
  return { words, hi };
};

export const Cover: React.FC<CoverProps> = ({ bg, logo, title, accent, portrait, style }) => {
  const serif = style === "koran";
  const light = style === "minimalis" || style === "koran";
  const { words, hi } = splitTitle(title || "Video");
  const chars = title.length;
  const base = portrait ? 150 : 108;
  const size = Math.round(base * Math.max(0.55, Math.min(1, 22 / Math.max(10, chars)) ** 0.6));
  const ink = light ? "#111" : "#fff";
  return (
    <AbsoluteFill style={{ backgroundColor: "#0b1020", overflow: "hidden" }}>
      {bg ? <Img src={bg} style={{ position: "absolute", inset: 0, width: "100%", height: "100%", objectFit: "cover", transform: "scale(1.06)" }} /> : null}
      <AbsoluteFill
        style={{
          background: light
            ? portrait
              ? "linear-gradient(180deg, rgba(255,255,255,0) 35%, rgba(246,244,239,0.92) 62%, rgba(246,244,239,0.98) 100%)"
              : "linear-gradient(90deg, rgba(246,244,239,0.97) 0%, rgba(246,244,239,0.88) 42%, rgba(246,244,239,0) 75%)"
            : portrait
              ? "linear-gradient(180deg, rgba(0,0,0,0) 30%, rgba(0,0,0,0.65) 58%, rgba(0,0,0,0.9) 100%)"
              : "linear-gradient(90deg, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.55) 45%, rgba(0,0,0,0) 78%)",
        }}
      />
      <div
        style={{
          position: "absolute",
          left: portrait ? 70 : 60,
          right: portrait ? 70 : 380,
          ...(portrait ? { top: 1080 } : { top: 0, bottom: 0 }),
          display: "flex",
          flexDirection: "column",
          justifyContent: "center",
          alignItems: portrait ? "center" : "flex-start",
          textAlign: portrait ? "center" : "left",
        }}
      >
        <div style={{ width: portrait ? 140 : 110, height: portrait ? 16 : 12, borderRadius: 8, background: accent, marginBottom: portrait ? 40 : 26 }} />
        <div
          style={{
            display: "flex",
            flexWrap: "wrap",
            justifyContent: portrait ? "center" : "flex-start",
            gap: `${size * 0.08}px ${size * 0.22}px`,
            fontFamily: serif ? SERIF : SANS,
            fontWeight: 900,
            fontSize: size,
            lineHeight: 1.02,
            letterSpacing: serif ? "-0.01em" : "-0.035em",
            textTransform: serif ? "none" : "uppercase",
            color: ink,
          }}
        >
          {words.map((w, i) =>
            i === hi ? (
              <span
                key={i}
                style={{
                  background: accent,
                  color: onAccent(accent),
                  padding: `0 ${size * 0.16}px`,
                  borderRadius: serif ? 2 : size * 0.14,
                  transform: "rotate(-2deg)",
                  display: "inline-block",
                  boxShadow: "0 12px 30px rgba(0,0,0,0.35)",
                }}
              >
                {w}
              </span>
            ) : (
              <span key={i} style={{ textShadow: light ? "none" : "0 6px 24px rgba(0,0,0,0.6)", WebkitTextStroke: light ? undefined : `${size * 0.02}px rgba(0,0,0,0.5)` }}>
                {w}
              </span>
            ),
          )}
        </div>
      </div>
      {logo ? (
        <Img
          src={logo}
          style={{
            position: "absolute",
            right: portrait ? 60 : 40,
            top: portrait ? 70 : 34,
            maxWidth: portrait ? 260 : 190,
            maxHeight: portrait ? 140 : 100,
            objectFit: "contain",
            filter: "drop-shadow(0 6px 16px rgba(0,0,0,0.5))",
          }}
        />
      ) : null}
    </AbsoluteFill>
  );
};
