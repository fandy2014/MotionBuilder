# TTS edge-tts dengan waktu per kata (untuk subtitle).
# Pakai: python3 tts.py <voice> <rate> <pitch> <out.mp3> <out.json>   (teks lewat stdin)
import asyncio, json, sys
import edge_tts


async def main():
    voice, rate, pitch, out_mp3, out_json = sys.argv[1:6]
    text = sys.stdin.read().strip()
    c = edge_tts.Communicate(text, voice, rate=rate, pitch=pitch, boundary="WordBoundary")
    words = []
    with open(out_mp3, "wb") as f:
        async for ch in c.stream():
            if ch["type"] == "audio":
                f.write(ch["data"])
            elif ch["type"] == "WordBoundary":
                s = ch["offset"] / 1e7
                words.append([ch["text"], round(s, 3), round(s + ch["duration"] / 1e7, 3)])
    with open(out_json, "w") as f:
        json.dump(words, f, ensure_ascii=False)


asyncio.run(main())
