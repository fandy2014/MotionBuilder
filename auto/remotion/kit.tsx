// Pustaka bantu untuk adegan buatan AI (engine Remotion).
import React from "react";
import { random, useCurrentFrame, useVideoConfig } from "remotion";

export const clamp = (x: number, a = 0, b = 1) => Math.min(b, Math.max(a, x));
export const prog = (t: number, a: number, b: number) => clamp((t - a) / (b - a));
export const ease = (x: number) => 1 - Math.pow(1 - clamp(x), 3);
export const easeInOut = (x: number) => {
  const v = clamp(x);
  return v < 0.5 ? 4 * v * v * v : 1 - Math.pow(-2 * v + 2, 3) / 2;
};
export const backOut = (x: number) => {
  const v = clamp(x);
  const c1 = 1.70158;
  const c3 = c1 + 1;
  return 1 + c3 * Math.pow(v - 1, 3) + c1 * Math.pow(v - 1, 2);
};
export const lerp = (a: number, b: number, p: number) => a + (b - a) * p;
export const rand = (seed: string | number) => random(String(seed));

export const useTime = () => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames, width, height } = useVideoConfig();
  return { t: frame / fps, total: durationInFrames / fps, W: width, H: height, frame, fps };
};

export const FONT = "Inter, 'Noto Sans', Arial, sans-serif";

// Label penunjuk: titik berdenyut + garis + kotak teks. Koordinat dalam piksel kanvas.
export const Label: React.FC<{ x: number; y: number; text: string; at: number; color?: string; up?: boolean }> = ({
  x,
  y,
  text,
  at,
  color = "#ffd34d",
  up = true,
}) => {
  const { t } = useTime();
  const p = backOut(prog(t, at, at + 0.5));
  const o = clamp(prog(t, at, at + 0.25));
  const pulse = 0.5 + 0.5 * Math.sin(t * 6);
  const len = 90 * p;
  const dir = up ? -1 : 1;
  return (
    <svg style={{ position: "absolute", inset: 0, overflow: "visible", pointerEvents: "none" }} width="100%" height="100%">
      <g opacity={o}>
        <circle cx={x} cy={y} r={14 + pulse * 8} fill="none" stroke={color} strokeWidth={4} />
        <circle cx={x} cy={y} r={7} fill={color} />
        <line x1={x} y1={y} x2={x} y2={y + dir * len} stroke={color} strokeWidth={3} />
        <g transform={`translate(${x} ${y + dir * (len + (up ? 0 : 56))}) scale(${p})`}>
          <rect x={-(text.length * 11 + 26)} y={-56} width={text.length * 22 + 52} height={56} rx={12} fill={color} />
          <text x={0} y={-17} textAnchor="middle" fontFamily={FONT} fontWeight={800} fontSize={36} fill="#1a1200">
            {text}
          </text>
        </g>
      </g>
    </svg>
  );
};
