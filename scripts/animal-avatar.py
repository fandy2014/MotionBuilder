#!/usr/bin/env python3
"""Render an original animal mask over a local talking-head clip.

Usage: python3 scripts/animal-avatar.py INPUT OUTPUT cat|dog
Requires Linux, Python 3, Pillow, ffmpeg/ffprobe with libx264 and AAC. No
models, downloads or GPU. Input: self-contained MP4/MOV, square pixels,
ordinary unrotated footage. Output: new MP4, 24 fps, longest side <=640,
first audio track re-encoded as AAC stereo. No subtitles or metadata copied.
Best on one well-lit frontal speaker against a still backdrop. Tracks coarse
skin-colour regions or foreground motion, not facial landmarks or identity;
lighting, camera motion, multiple people and occlusion can cause drift. Holds
last position (initially centre) when uncertain. Blinks and ear motion are
procedural, not expression capture or lip sync.
"""
import argparse
from contextlib import contextmanager
from fractions import Fraction
import json
import math
import os
from pathlib import Path
import signal
import subprocess as sp
import sys
import tempfile

from PIL import Image, ImageChops, ImageDraw

FPS = 24
LIMIT = 60
SAFE_INPUT = ['-protocol_whitelist', 'file', '-format_whitelist', 'mov', '-max_streams', '8']
FF = ['ffmpeg', '-nostdin', '-v', 'error', '-xerror', '-filter_threads', '1']


class Tracker:
    def __init__(self):
        self.pose = None
        self.previous = None

    def locate(self, frame):
        w, h = frame.size
        small = frame.resize((64, max(8, round(64*h/w))), Image.Resampling.BILINEAR)
        sw, sh = small.size
        mask = {(x, y) for y in range(sh) for x in range(sw)
                for r,g,b in [small.getpixel((x,y))]
                if r > 45 and r > g*1.06 and g > b*.96 and 12 < r-b < 150}
        best = None
        score = 0
        while mask:
            group = [mask.pop()]
            for x,y in group:
                for p in ((x+1,y),(x-1,y),(x,y+1),(x,y-1)):
                    if p in mask:
                        mask.remove(p)
                        group.append(p)
            if not 5 <= len(group) <= sw*sh*.5:
                continue
            xs, ys = zip(*group)
            x, y = sum(xs)/len(xs)*w/sw, sum(ys)/len(ys)*h/sh
            rank = len(group)
            if self.pose:
                rank /= 1 + 5*math.hypot((x-self.pose[0])/w,(y-self.pose[1])/h)
            if rank > score:
                score = rank
                best = (x,y,(max(xs)-min(xs)+1)*w/sw*.63)
        if best is None and self.previous is not None:
            diff = ImageChops.difference(small, self.previous).convert('L').point(lambda v: 255 if v>20 else 0)
            box = diff.getbbox()
            if box and (box[2]-box[0]) < sw*.65 and (box[3]-box[1]) < sh*.8:
                best = ((box[0]+box[2])*w/(2*sw),(box[1]+box[3])*h/(2*sh), self.pose[2])
        self.previous = small
        if best:
            x,y,r = best
            best = x,y,max(min(w,h)*.09,min(r,min(w,h)*.42))
            self.pose = best if not self.pose else tuple(.65*b+.35*a for a,b in zip(self.pose,best))
        elif self.pose is None:
            self.pose = w*.5,h*.44,min(w,h)*.23
        return self.pose


def paint(frame, pose, animal, t):
    x,y,r = pose
    d = ImageDraw.Draw(frame)
    ink, cream = '#382735','#fff1d5'
    cat = animal == 'cat'
    fur = '#e98754' if cat else '#ba8054'
    def pt(a,b): return round(x+a*r),round(y+b*r)
    def oval(a,b,c,e,col): d.ellipse([pt(a,b),pt(c,e)], fill=col)
    def poly(points,col): d.polygon([pt(a,b) for a,b in points],fill=col)
    flick = .09*math.sin(6*t)
    for s in (-1,1):
        if cat:
            poly([(s*.98,-.26),(s*(.91+flick),-1.47),(s*.23,-.85)],fur)
            poly([(s*.84,-.50),(s*(.85+flick),-1.14),(s*.52,-.75)],'#f2af9f')
        else:
            oval(min(s*.62,s*1.22),-.82,max(s*.62,s*1.22),.75+s*flick,'#724539')
    oval(-1,-1,1,1,fur)
    for s in (-1,1):
        ex = s*.42
        blink = .025 if t%2.8 > 2.63 else .16
        oval(ex-.105,-.16-blink,ex+.105,-.16+blink,ink)
        if blink>.1: oval(ex-.05,-.26,ex+.018,-.19,'white')
    oval(-.56,.10,.56,.79,cream)
    poly([(-.19,.17),(.19,.17),(0,.40)],ink)
    d.arc([pt(-.28,.29),pt(.01,.58)],0,155,fill=ink,width=max(1,round(.045*r)))
    d.arc([pt(-.01,.29),pt(.28,.58)],25,180,fill=ink,width=max(1,round(.045*r)))
    if cat:
        for s in (-1,1):
            for j in (0,.18): d.line([pt(s*.57,.28+j),pt(s*1.11,.20+2*j)],fill=ink,width=max(1,round(.04*r)))


@contextmanager
def child(cmd, **kwargs):
    p = sp.Popen(cmd, **kwargs)
    try:
        yield p
    finally:
        if p.poll() is None: p.kill()
        p.wait()
        for pipe in (p.stdin,p.stdout):
            if pipe: pipe.close()


def render(src, dst, animal):
    src = src.resolve(strict=True)
    if not src.is_file() or src.stat().st_size > 128*1024**2:
        raise ValueError('input must be a regular file <=128 MiB')
    if os.path.lexists(dst): raise ValueError('output already exists')
    opts = SAFE_INPUT + ['-i',str(src)]
    info = json.loads(sp.check_output(['ffprobe','-v','error',*opts,'-show_entries',
        'format=duration:stream=codec_type,width,height,avg_frame_rate,duration,start_time', '-of','json'],timeout=10))
    streams = info['streams']
    duration = float(info['format']['duration'])
    if not 0 < duration <= LIMIT: raise ValueError('duration must be 0–60 seconds')
    v = next((s for s in streams if s['codec_type']=='video'),None)
    if not v: raise ValueError('no video stream')
    iw,ih = v['width'],v['height']
    if not (16 <= min(iw,ih) and max(iw,ih)<=3840 and iw*ih<=3840*2160 and max(iw/ih,ih/iw)<=4 and 0<Fraction(v['avg_frame_rate'])<=60):
        raise ValueError('unsupported dimensions or frame rate')
    scale = min(1,640/max(iw,ih))
    w,h = (max(2,2*round(n*scale/2)) for n in (iw,ih))
    decode = FF+['-threads','1','-noautorotate',*opts,'-map','0:v:0','-vf',f'fps={FPS},scale={w}:{h}',
                 '-pix_fmt','rgb24','-threads','1','-f','rawvideo','pipe:1']
    with tempfile.TemporaryDirectory(dir=dst.parent,prefix='.animal-avatar-') as tmp:
        part = Path(tmp)/'clip.mp4'
        encode = FF+['-f','rawvideo','-pixel_format','rgb24','-video_size',f'{w}x{h}','-framerate',str(FPS),'-i','pipe:0',
                     '-threads','1',*opts,'-map','0:v','-map','1:a:0?','-map_metadata','-1','-map_chapters','-1',
                     '-c:v','libx264','-threads','1','-preset','veryfast','-pix_fmt','yuv420p','-c:a','aac','-ac','2','-ar','48000','-t',str(duration),str(part)]
        tracker = Tracker()
        count = 0
        with child(decode,stdout=sp.PIPE) as dec, child(encode,stdin=sp.PIPE) as enc:
            while True:
                buf = dec.stdout.read(w*h*3)
                if not buf: break
                if count >= FPS*LIMIT: raise ValueError('decoded video exceeds 60 seconds')
                frame = Image.frombytes('RGB',(w,h),buf)
                paint(frame,tracker.locate(frame),animal,count/FPS)
                enc.stdin.write(frame.tobytes())
                count += 1
            enc.stdin.close()
            if dec.wait() or enc.wait() or not count: raise ValueError('incomplete render')
        os.link(part,dst)  # atomic no-clobber publication on the same filesystem


def main():
    parser = argparse.ArgumentParser(description=__doc__,formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('input',type=Path)
    parser.add_argument('output',type=Path)
    parser.add_argument('animal',choices=['cat','dog'])
    args = parser.parse_args()
    def expired(*_): raise TimeoutError('render deadline exceeded')
    signal.signal(signal.SIGALRM,expired)
    signal.alarm(180)
    try:
        render(args.input,args.output,args.animal)
    except (OSError,ValueError,KeyError,ZeroDivisionError,sp.SubprocessError) as e:
        parser.exit(1,f'animal-avatar: {e}\n')
    finally:
        signal.alarm(0)

if __name__ == '__main__': main()
