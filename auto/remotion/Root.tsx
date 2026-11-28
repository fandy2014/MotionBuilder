import { Composition } from "remotion";
import data from "./data.json";
import { Full } from "./Shell";

export const RemotionRoot: React.FC = () => (
  <Composition
    id="Full"
    component={Full}
    fps={30}
    width={data.width}
    height={data.height}
    durationInFrames={Math.max(30, data.scenes.reduce((a, s) => a + Math.round(s.duration * 30), 0))}
  />
);
