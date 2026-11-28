#!/usr/bin/python3
"""Socket-activated private MP4 metadata probe; stdin/stdout are one connection."""
import os
import subprocess
import sys
import tempfile
from pathlib import Path

LIMIT = 25600 * 1024
root = Path(__file__).resolve().parent
with tempfile.TemporaryDirectory() as work:
    path = Path(work) / 'input'
    with path.open('xb') as output:
        while chunk := sys.stdin.buffer.read(65536):
            if output.tell() + len(chunk) > LIMIT:
                sys.exit(1)
            output.write(chunk)
    cmd = ['/usr/bin/bwrap', '--unshare-all', '--die-with-parent', '--new-session',
           '--cap-drop', 'ALL', '--dev', '/dev', '--tmpfs', '/tmp', '--dir', '/app',
           '--setenv', 'PATH', '/usr/bin', '--symlink', 'usr/bin', '/bin',
           '--symlink', 'usr/lib', '/lib', '--symlink', 'usr/lib64', '/lib64']
    for entry in ['/usr/bin', '/usr/lib', '/usr/lib64', '/etc/ld.so.cache']:
        if os.path.exists(entry):
            cmd.extend(['--ro-bind', entry, entry])
    cmd += ['--ro-bind', str(path), '/input', '--ro-bind', str(root / 'render-guard.py'),
            '/app/guard.py', '--chdir', '/app', '--', '/usr/bin/python3', '-I', '/app/guard.py',
            'ffprobe', '-v', 'error', '-protocol_whitelist', 'file', '-format_whitelist', 'mov',
            '-max_streams', '8', '-select_streams', 'V:0', '-show_entries',
            'stream=width,height,duration:format=duration', '-of', 'json', '/input']
    result = subprocess.run(cmd, env={}, stdin=subprocess.DEVNULL, stdout=subprocess.PIPE, timeout=10)
    if result.returncode == 0:
        sys.stdout.buffer.write(result.stdout)
