"""Offline integration fixture: generated actor and sine tone, no downloads."""
import array
import subprocess as sp
import sys
import tempfile
import unittest
from pathlib import Path

from PIL import Image, ImageDraw

SCRIPT = Path(__file__).resolve().parents[1] / 'scripts/animal-avatar.py'


def ff(*args, data=None):
    return sp.run(['ffmpeg', '-v', 'error', '-nostdin', *map(str, args)],
                  input=data, stdout=sp.PIPE, check=True, timeout=30).stdout


def cli(src, dst, animal='cat'):
    return sp.run([sys.executable, SCRIPT, src, dst, animal], capture_output=True, timeout=45)


class RendererTest(unittest.TestCase):
    def test_silent_static_actor_animates_and_output_is_not_overwritten(self):
        with tempfile.TemporaryDirectory() as tmp:
            src, out = (Path(tmp)/name for name in ('silent.mp4','render.mp4'))
            ff('-f','lavfi','-i','color=black:s=160x120:r=24:d=3',src)
            result = cli(src,out)
            self.assertEqual(result.returncode,0,result.stderr)
            raw = ff('-i',out,'-f','rawvideo','-pix_fmt','rgb24','-')
            size = 160*120*3
            self.assertNotEqual(raw[:size],raw[65*size:66*size])
            before = out.read_bytes()
            self.assertNotEqual(cli(src,out).returncode,0)
            self.assertEqual(before,out.read_bytes())

    def test_rejects_overlong_and_nonlocal_inputs(self):
        with tempfile.TemporaryDirectory() as tmp:
            src, out = (Path(tmp)/name for name in ('long.mp4','render.mp4'))
            ff('-f','lavfi','-i','color=black:s=32x32:r=1:d=61',src)
            result = cli(src,out)
            self.assertNotEqual(result.returncode,0)
            self.assertIn(b'60 seconds',result.stderr)
            self.assertFalse(out.exists())
            self.assertNotEqual(cli('https://invalid.invalid/movie.mp4',out).returncode,0)
            self.assertFalse(out.exists())

    def test_moving_actor_and_sound(self):
        with tempfile.TemporaryDirectory() as tmp:
            src = Path(tmp) / 'actor.mp4'
            frames = []
            for i in range(24):
                im = Image.new('RGB', (160, 100), '#142035')
                x = 40 + 3*i
                ImageDraw.Draw(im).ellipse((x-16, 27, x+16, 69), fill='#d79d78')
                frames.append(im.tobytes())
            ff('-f','rawvideo','-pix_fmt','rgb24','-s','160x100','-r','12','-i','pipe:0',
               '-f','lavfi','-i','sine=frequency=440:duration=2','-c:v','libx264','-pix_fmt','yuv420p','-c:a','aac',src,data=b''.join(frames))
            art = []
            for species in ('cat', 'dog'):
                out = Path(tmp) / (species+'.mp4')
                result = cli(src, out, species)
                self.assertEqual(result.returncode, 0, result.stderr)
                tone = array.array('h', ff('-i',out,'-vn','-ac','1','-ar','8000','-f','s16le','-'))
                self.assertTrue(15600 <= len(tone) <= 16640)
                self.assertTrue(840 < sum(a<=0<b for a,b in zip(tone,tone[1:])) < 930)
                raw = ff('-i',out,'-vf','fps=12,scale=160:100','-f','rawvideo','-pix_fmt','rgb24','-')
                self.assertEqual(len(raw),24*160*100*3)
                for idx in (2,21):
                    frame = Image.frombytes('RGB',(160,100),raw[idx*48000:(idx+1)*48000])
                    # Cream muzzle pixels are absent from the source actor and backdrop.
                    muzzle = [x for y in range(100) for x in range(160) if min(frame.getpixel((x,y)))>185]
                    self.assertGreater(len(muzzle),25)
                    self.assertAlmostEqual(sum(muzzle)/len(muzzle),40+3*idx,delta=7)
                art.append(raw[:48000])
            self.assertNotEqual(*art)
