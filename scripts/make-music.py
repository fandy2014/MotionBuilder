# Membuat musik latar bebas hak cipta dengan synthesizer sederhana (numpy).
# Pakai: python3 scripts/make-music.py data/sfx
import sys, os, wave
import numpy as np

SR = 44100
rng = np.random.default_rng(7)
OUT = sys.argv[1] if len(sys.argv) > 1 else "."

NOTE = {"C": 0, "C#": 1, "Db": 1, "D": 2, "D#": 3, "Eb": 3, "E": 4, "F": 5, "F#": 6, "Gb": 6, "G": 7, "G#": 8, "Ab": 8, "A": 9, "A#": 10, "Bb": 10, "B": 11}


def hz(name, octave):
    return 440.0 * 2 ** ((NOTE[name] + 12 * (octave + 1) - 69) / 12)


def midi_hz(m):
    return 440.0 * 2 ** ((m - 69) / 12)


def chord(root, kind, octave=3):
    r = NOTE[root] + 12 * (octave + 1)
    iv = {"maj": [0, 4, 7], "min": [0, 3, 7], "maj7": [0, 4, 7, 11], "min7": [0, 3, 7, 10], "7": [0, 4, 7, 10], "sus2": [0, 2, 7], "add9": [0, 4, 7, 14]}[kind]
    return [r + i for i in iv]


def env(n, a, d, s, r, sr=SR):
    a, d, r = int(a * sr), int(d * sr), int(r * sr)
    e = np.full(n, s, dtype=np.float64)
    a = min(a, n); e[:a] = np.linspace(0, 1, a, endpoint=False)
    d2 = min(d, n - a)
    if d2 > 0: e[a:a + d2] = np.linspace(1, s, d2, endpoint=False)
    r = min(r, n)
    if r > 0: e[n - r:] *= np.linspace(1, 0, r)
    return e


def lowpass(x, cutoff):
    # one-pole, cukup untuk melembutkan
    a = np.exp(-2 * np.pi * cutoff / SR)
    from scipy.signal import lfilter  # noqa
    return lfilter([1 - a], [1, -a], x)


try:
    from scipy.signal import lfilter, fftconvolve
except Exception:  # cadangan tanpa scipy
    lfilter = None
    def fftconvolve(a, b):
        n = len(a) + len(b) - 1
        N = 1 << (n - 1).bit_length()
        return np.fft.irfft(np.fft.rfft(a, N) * np.fft.rfft(b, N), N)[:n]
    def lowpass(x, cutoff):  # noqa: F811
        a = np.exp(-2 * np.pi * cutoff / SR)
        y = np.empty_like(x); acc = 0.0
        for i in range(len(x)):
            acc = (1 - a) * x[i] + a * acc; y[i] = acc
        return y


def highpass(x, cutoff):
    return x - lowpass(x, cutoff)


def saw(f, n, detune=0.0):
    t = np.arange(n) / SR
    ph = (t * f * (1 + detune)) % 1.0
    return 2 * ph - 1


def sine(f, n, phase=0.0):
    return np.sin(2 * np.pi * f * np.arange(n) / SR + phase)


def tri(f, n):
    ph = (np.arange(n) / SR * f) % 1.0
    return 4 * np.abs(ph - 0.5) - 1


def pluck(f, dur, bright=0.5, decay=0.996):
    n = int(dur * SR)
    N = max(2, int(SR / f))
    buf = rng.uniform(-1, 1, N)
    buf = lowpass(buf, 2000 + 8000 * bright)
    out = np.zeros(n)
    out[:N] = buf[:min(N, n)]
    i = N
    while i < n:
        seg = out[i - N:i]
        nxt = decay * 0.5 * (seg + np.roll(seg, 1))
        m = min(N, n - i)
        out[i:i + m] = nxt[:m]
        i += m
    return out * env(n, 0.002, 0.05, 1.0, 0.05)


def epiano(f, dur):
    n = int(dur * SR)
    t = np.arange(n) / SR
    mod = np.sin(2 * np.pi * f * 2 * t) * 1.2 * np.exp(-t * 3)
    x = np.sin(2 * np.pi * f * t + mod) * np.exp(-t * 1.4) + 0.25 * np.sin(2 * np.pi * f * 3 * t) * np.exp(-t * 4)
    return x * env(n, 0.005, 0.1, 1.0, 0.15)


def bell(f, dur):
    n = int(dur * SR)
    t = np.arange(n) / SR
    mod = np.sin(2 * np.pi * f * 3.5 * t) * 2.5 * np.exp(-t * 5)
    return np.sin(2 * np.pi * f * t + mod) * np.exp(-t * 2.2) * env(n, 0.002, 0.02, 1.0, 0.1)


def pad(freqs, dur, cutoff=1800, attack=0.8):
    n = int(dur * SR)
    x = np.zeros(n)
    for f in freqs:
        for d in (-0.006, 0.0, 0.007):
            x += saw(f, n, d)
    x = lowpass(lowpass(x, cutoff), cutoff * 1.3)
    return x / (len(freqs) * 3) * env(n, attack, 0.5, 0.85, min(1.2, dur * 0.4))


def strings(freqs, dur, cutoff=2600):
    n = int(dur * SR)
    t = np.arange(n) / SR
    x = np.zeros(n)
    for k, f in enumerate(freqs):
        vib = 1 + 0.004 * np.sin(2 * np.pi * (5 + k * 0.3) * t)
        ph = np.cumsum(f * vib / SR)
        for d in (-0.004, 0.0, 0.005):
            x += 2 * ((ph * (1 + d)) % 1.0) - 1
    x = lowpass(lowpass(x, cutoff), cutoff)
    return x / (len(freqs) * 3) * env(n, 1.2, 0.5, 0.9, min(1.5, dur * 0.4))


def bass(f, dur, kind="sine"):
    n = int(dur * SR)
    if kind == "saw":
        x = lowpass(saw(f, n) + 0.6 * saw(f, n, 0.01), 700)
    else:
        x = sine(f, n) + 0.3 * sine(2 * f, n)
        x = np.tanh(1.5 * x)
    return x * env(n, 0.005, 0.08, 0.8, 0.05)


def kick(dur=0.45, punch=1.0):
    n = int(dur * SR)
    t = np.arange(n) / SR
    f = 45 + 110 * np.exp(-t * 28) * punch
    ph = 2 * np.pi * np.cumsum(f) / SR
    return np.sin(ph) * np.exp(-t * 7) + 0.15 * rng.uniform(-1, 1, n) * np.exp(-t * 120)


def snare(dur=0.3):
    n = int(dur * SR)
    t = np.arange(n) / SR
    noise = highpass(rng.uniform(-1, 1, n), 1200) * np.exp(-t * 16)
    tone = np.sin(2 * np.pi * 190 * t) * np.exp(-t * 25)
    return 0.8 * noise + 0.5 * tone


def clap(dur=0.3):
    n = int(dur * SR)
    t = np.arange(n) / SR
    e = np.zeros(n)
    for o in (0, 0.01, 0.02):
        s = int(o * SR)
        e[s:] += np.exp(-(t[: n - s]) * 60)
    e += 0.6 * np.exp(-t * 12)
    return highpass(rng.uniform(-1, 1, n), 900) * e * 0.6


def hat(dur=0.08, open_=False):
    n = int((0.35 if open_ else dur) * SR)
    t = np.arange(n) / SR
    return highpass(rng.uniform(-1, 1, n), 7000) * np.exp(-t * (9 if open_ else 60))


def timpani(f, dur=1.6):
    n = int(dur * SR)
    t = np.arange(n) / SR
    x = np.sin(2 * np.pi * f * t) + 0.5 * np.sin(2 * np.pi * f * 1.5 * t) * np.exp(-t * 3)
    return (x * np.exp(-t * 2.2) + 0.3 * lowpass(rng.uniform(-1, 1, n), 400) * np.exp(-t * 10)) * env(n, 0.003, 0.05, 1, 0.2)


def reverb(x, seconds=2.0, mix=0.25, damp=3000):
    n = int(seconds * SR)
    t = np.arange(n) / SR
    ir = rng.uniform(-1, 1, n) * np.exp(-t * 6.9 / seconds)
    ir = lowpass(ir, damp)
    ir[0] = 0
    ir /= np.sqrt(np.sum(ir ** 2)) + 1e-9
    wet = fftconvolve(x, ir)[: len(x)]
    return (1 - mix) * x + mix * wet * 0.9


class Track:
    def __init__(self, seconds):
        self.n = int(seconds * SR)
        self.L = np.zeros(self.n)
        self.R = np.zeros(self.n)

    def add(self, sig, at, vol=1.0, pan=0.0, bus=None):
        s = int(at * SR)
        if s >= self.n: return
        m = min(len(sig), self.n - s)
        l = np.cos((pan + 1) * np.pi / 4) * vol
        r = np.sin((pan + 1) * np.pi / 4) * vol
        (bus or self).L[s:s + m] += sig[:m] * l
        (bus or self).R[s:s + m] += sig[:m] * r


def bus(seconds):
    return Track(seconds)


def finish(tr, name, sidechain=None, fade_in=0.5):
    x = np.stack([tr.L, tr.R])
    if sidechain is not None:
        x *= sidechain
    peak = np.max(np.abs(x)) + 1e-9
    x = np.tanh(x / peak * 1.4) / np.tanh(1.4) * 0.85
    fi = int(fade_in * SR)
    x[:, :fi] *= np.linspace(0, 1, fi)
    fo = int(1.5 * SR)
    x[:, -fo:] *= np.linspace(1, 0, fo)
    data = (x.T * 32767).astype("<i2")
    path = os.path.join(OUT, name)
    with wave.open(path, "wb") as w:
        w.setnchannels(2); w.setsampwidth(2); w.setframerate(SR); w.writeframes(data.tobytes())
    print("tulis", path, f"{tr.n / SR:.1f}s")


def mix_bus(tr, b, verb=None):
    L, R = b.L, b.R
    if verb:
        L, R = reverb(L, **verb), reverb(R, **verb)
    tr.L += L; tr.R += R


# ---------------- Santai (lofi) ----------------
def santai():
    bpm = 78; beat = 60 / bpm; bar = beat * 4
    prog = [("F", "maj7"), ("E", "min7"), ("D", "min7"), ("C", "maj7")]
    bars = 24
    sec = bars * bar
    tr = Track(sec); keys = bus(sec); drums = bus(sec)
    for b in range(bars):
        root, kind = prog[b % 4]
        notes = chord(root, kind, 3)
        t0 = b * bar
        for k, m in enumerate(notes):
            for hit in (0, 2.5):
                keys.add(epiano(midi_hz(m + 12), beat * 1.6), t0 + hit * beat + k * 0.018, 0.22, pan=-0.3 + 0.2 * k)
        keys.add(bass(midi_hz(notes[0] - 12), beat * 1.8), t0, 0.55)
        keys.add(bass(midi_hz(notes[0] - 12), beat * 0.9), t0 + 2.5 * beat, 0.45)
        if b >= 4 and b % 2 == 0:
            mel = [notes[-1] + 12, notes[1] + 12, notes[2] + 12]
            for i, m in enumerate(mel):
                keys.add(bell(midi_hz(m + 12), 1.4), t0 + (1 + i * 0.75) * beat, 0.07, pan=0.4)
        if b >= 2:
            for q in range(4):
                sw = 0.06 if q % 2 else 0
                drums.add(kick(0.4, 0.6), t0 + q * beat, 0.5 if q in (0, 2) else 0) if q in (0, 2) else None
                if q in (1, 3): drums.add(snare(0.25), t0 + q * beat, 0.22, pan=0.1)
                for e in (0, 0.5):
                    drums.add(hat(), t0 + (q + e) * beat + (sw if e else 0) * beat, 0.08, pan=0.3)
    drums.L = lowpass(drums.L, 5000); drums.R = lowpass(drums.R, 5000)
    mix_bus(tr, keys, dict(seconds=2.2, mix=0.3))
    mix_bus(tr, drums)
    vinyl = lowpass(rng.uniform(-1, 1, tr.n), 3000) * 0.006
    tr.L += vinyl; tr.R += vinyl
    finish(tr, "musik-santai.wav")


# ---------------- Semangat (upbeat) ----------------
def semangat():
    bpm = 122; beat = 60 / bpm; bar = beat * 4
    prog = [("A", "min"), ("F", "maj"), ("C", "maj"), ("G", "maj")]
    bars = 32
    sec = bars * bar
    tr = Track(sec); syn = bus(sec); drums = bus(sec)
    side = np.ones(tr.n)
    for b in range(bars):
        root, kind = prog[b % 4]
        notes = chord(root, kind, 3)
        t0 = b * bar
        syn.add(pad([midi_hz(m + 12) for m in notes], bar, 2600, 0.05), t0, 0.5)
        for e in range(8):
            if b >= 4 or e % 2 == 0:
                syn.add(bass(midi_hz(notes[0] - 12), beat * 0.45, "saw"), t0 + e * beat / 2 + (beat / 2 if b >= 4 and e % 2 else 0) * 0, 0.45)
        if b >= 8:
            arp = notes + [notes[0] + 12]
            for s in range(16):
                m = arp[[0, 1, 2, 3, 2, 1, 2, 3][s % 8]] + 24
                syn.add(pluck(midi_hz(m), 0.3, 0.8, 0.99), t0 + s * beat / 4, 0.12, pan=0.35 if s % 2 else -0.35)
        for q in range(4):
            drums.add(kick(0.4, 1.0), t0 + q * beat, 0.9)
            s = int((t0 + q * beat) * SR)
            k = int(beat * 0.6 * SR)
            if s < tr.n:
                m = min(k, tr.n - s)
                side[s:s + m] = np.minimum(side[s:s + m], 0.35 + 0.65 * np.linspace(0, 1, k)[:m] ** 0.7)
            if b >= 2:
                drums.add(hat(open_=True), t0 + (q + 0.5) * beat, 0.12, pan=0.25)
            if q in (1, 3) and b >= 4:
                drums.add(clap(), t0 + q * beat, 0.5)
            if b >= 8:
                for e in (0.25, 0.75):
                    drums.add(hat(), t0 + (q + e) * beat, 0.05, pan=-0.3)
        if b % 8 == 7:
            for s in range(8):
                drums.add(snare(0.15), t0 + 2 * beat + s * beat / 4, 0.1 + 0.04 * s)
    mix_bus(syn, bus(sec))
    syn.L *= side; syn.R *= side
    mix_bus(tr, syn, dict(seconds=1.4, mix=0.18))
    mix_bus(tr, drums)
    finish(tr, "musik-semangat.wav")


# ---------------- Dramatis (sinematik) ----------------
def dramatis():
    bpm = 72; beat = 60 / bpm; bar = beat * 4
    prog = [("D", "min"), ("Bb", "maj"), ("G", "min"), ("A", "maj")]
    bars = 20
    sec = bars * bar
    tr = Track(sec); orch = bus(sec); perc = bus(sec)
    for b in range(bars):
        root, kind = prog[b % 4]
        notes = chord(root, kind, 3)
        t0 = b * bar
        orch.add(strings([midi_hz(m) for m in notes] + [midi_hz(notes[0] + 12)], bar + 0.6), t0, 0.55)
        orch.add(sine(midi_hz(notes[0] - 24), int((bar + 0.5) * SR)) * env(int((bar + 0.5) * SR), 0.6, 0.3, 0.9, 0.6), t0, 0.35)
        if b >= 4:
            for e in range(8):
                m = notes[[0, 1, 2, 1, 0, 2, 1, 2][e]] + 12
                orch.add(pluck(midi_hz(m), 0.5, 0.4, 0.993), t0 + e * beat / 2, 0.16, pan=-0.2 if e % 2 else 0.2)
        if b % 2 == 0:
            perc.add(timpani(midi_hz(NOTE["D"] + 12 * 2)), t0, 0.7)
        if b >= 8:
            perc.add(timpani(midi_hz(NOTE["A"] + 12 * 2), 1.0), t0 + 2.5 * beat, 0.4)
            perc.add(timpani(midi_hz(NOTE["A"] + 12 * 2), 1.0), t0 + 3 * beat, 0.45)
        if b >= 12 and b % 4 == 0:
            for i, m in enumerate([notes[2] + 24, notes[1] + 24, notes[0] + 24]):
                orch.add(bell(midi_hz(m), 2.5), t0 + i * beat * 1.5, 0.06, pan=0.5)
    mix_bus(tr, orch, dict(seconds=3.2, mix=0.35, damp=2500))
    mix_bus(tr, perc, dict(seconds=2.5, mix=0.25))
    finish(tr, "musik-dramatis.wav", fade_in=2.0)


# ---------------- Ceria (akustik) ----------------
def ceria():
    bpm = 108; beat = 60 / bpm; bar = beat * 4
    prog = [("C", "maj"), ("G", "maj"), ("A", "min"), ("F", "maj")]
    bars = 28
    sec = bars * bar
    tr = Track(sec); gtr = bus(sec); drums = bus(sec); mel = bus(sec)
    strum = [(0, 1, 0.9), (1, -1, 0.5), (1.5, 1, 0.6), (2.5, -1, 0.5), (3, 1, 0.7), (3.5, -1, 0.45)]
    melody = [[76, 79, 81, 79], [74, 79, 78, 74], [76, 72, 76, 81], [77, 76, 74, 72]]
    for b in range(bars):
        root, kind = prog[b % 4]
        notes = chord(root, kind, 3) + [chord(root, kind, 4)[0]]
        t0 = b * bar
        for pos, direction, vol in strum:
            order = notes if direction > 0 else notes[::-1]
            for k, m in enumerate(order):
                gtr.add(pluck(midi_hz(m + 12), 0.9, 0.7, 0.995), t0 + pos * beat + k * 0.012, 0.13 * vol, pan=-0.25)
        gtr.add(bass(midi_hz(notes[0] - 12), beat * 0.9), t0, 0.5)
        gtr.add(bass(midi_hz(notes[2] - 12), beat * 0.9), t0 + 2 * beat, 0.45)
        if b >= 4:
            for q in range(4):
                if q in (0, 2): drums.add(kick(0.3, 0.7), t0 + q * beat, 0.55)
                if q in (1, 3): drums.add(clap(), t0 + q * beat, 0.35, pan=0.1)
                drums.add(hat(), t0 + (q + 0.5) * beat, 0.07, pan=0.3)
        if b >= 8 and (b // 4) % 2 == 0:
            for i, m in enumerate(melody[b % 4]):
                mel.add(bell(midi_hz(m), 1.2), t0 + i * beat, 0.12, pan=0.35)
    mix_bus(tr, gtr, dict(seconds=1.2, mix=0.15))
    mix_bus(tr, mel, dict(seconds=2.0, mix=0.3))
    mix_bus(tr, drums)
    finish(tr, "musik-ceria.wav")


if __name__ == "__main__":
    which = sys.argv[2:] or ["santai", "semangat", "dramatis", "ceria"]
    for w in which:
        globals()[w]()
