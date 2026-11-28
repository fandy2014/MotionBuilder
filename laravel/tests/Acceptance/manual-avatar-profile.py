#!/usr/bin/python3
"""Host acceptance: run as root; uses only the pinned synthetic fixture."""
import hashlib, json, os, shutil, sqlite3, subprocess as sp, tempfile
from pathlib import Path
F = Path('/var/lib/animasi-worker-check.sJeEeTQo')
S = Path(__file__).resolve().parents[3]
os.umask(0o077)
def cmd(*args): return sp.check_output(args,text=True).strip()
def check(ok,msg):
    if not ok: raise RuntimeError(msg)
check(cmd('systemctl','show','animasi-worker','-p','ActiveState','--value')=='inactive' and cmd('systemctl','show','animasi-worker','-p','UnitFileState','--value')=='disabled','Live worker not parked')
check(not cmd('systemctl','show','animasi-worker','-p','DropInPaths','--value'),'Review installed drop-ins first')
base=Path(cmd('systemctl','show','animasi-worker','-p','FragmentPath','--value')).read_text()
W=Path(tempfile.mkdtemp(prefix='animasi-ma-',dir='/var/lib')); print(W,flush=True)
def own(p): shutil.chown(p,group='animasi')
def writable(p): p.mkdir(parents=True,exist_ok=True); shutil.chown(p,user='animasi',group='animasi'); p.chmod(0o700)
own(W); W.chmod(0o750)
db=W/'state/worker.sqlite'; seed=F/'state/seed.sqlite'; clip=F/'clip.mp4'
for f,h in [(seed,'270735f6595a4e0e4c26621deed7a2d3fb1ea33fe9725bd9a205a3f30c49ef82'),(clip,'d105743608d7a5881107e70314bb672b65dde90bbccc3f4a6e507ace2ccefd3e')]: check(hashlib.sha256(f.read_bytes()).hexdigest()==h,'Fixture changed')
# Copy code, never .env, storage data, or live DB. Use existing installed dependencies.
app=W/'laravel'; app.mkdir(mode=0o755); app.chmod(0o755)
for f in ['app','bootstrap','config','routes','resources','composer.json','artisan']:
    src=F/'laravel'/f; dest=app/f
    if src.is_dir(): shutil.copytree(src,dest)
    else: shutil.copy2(src,dest)
for f in ['IsolatedRender.php','RenderSandbox.php']:
    shutil.copy2(S/'laravel/app/Services'/f,app/'app/Services'/f)
(W/'node_modules').symlink_to('/srv/animasi/node_modules')
for f in ['server','scripts','src']:
    shutil.copytree(F/f,W/f)
for f in ['package.json','tsconfig.json']: shutil.copy2(F/f,W/f)
for f in ['server/studio-worker.mjs','server/render.mjs','scripts/animal-avatar.py','scripts/render-guard.py']: shutil.copy2(S/f,W/f)
for d,dirs,files in os.walk(W):
    for n in dirs+files:
        p=Path(d)/n
        if not p.is_symlink(): own(p); p.chmod(p.stat().st_mode | (0o550 if p.is_dir() else 0o440))
sp.run(['cp','-a',F/'laravel/vendor',app/'vendor'],check=True)
for p in [W/'state',W/'data',app/'storage/logs',app/'storage/framework/cache']: writable(p)
for p in [app/'storage',app/'storage/framework']: own(p); p.chmod(0o750)
shutil.copyfile(seed,db); shutil.chown(db,user='animasi',group='animasi')
con=sqlite3.connect(db); rows=dict(con.execute('select kind,id from videos')); check(set(rows)=={'auto','manual','avatar'},'Unexpected fixture')
# Leave the sibling pipeline out of this acceptance queue.
auto=[i for i,p in con.execute('select id,payload from jobs') if rows['auto'] in p]; check(len(auto)==1,'Unexpected auto job count'); con.execute('delete from jobs where id=?',auto); con.commit(); con.close()
av=W/'data/avatars'/rows['avatar']; writable(W/'data/avatars'); writable(av); shutil.copyfile(clip,av/'input'); shutil.chown(av/'input',user='animasi',group='animasi')
line='ReadWritePaths=/srv/animasi/state/database /srv/animasi/laravel/storage/app/private/studio /srv/animasi/laravel/storage/logs /srv/animasi/laravel/storage/framework/cache'; check(line in base and ' --memory=384\n' in base,'Installed profile changed; review path mapping')
unit=base.replace(line,f'ReadWritePaths={W}/state {W}/data {app}/storage/logs {app}/storage/framework/cache').replace('WorkingDirectory=/srv/animasi/laravel',f'WorkingDirectory={app}\nEnvironment=APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE={db} STUDIO_DATA={W}/data CACHE_STORE=array QUEUE_CONNECTION=database').replace(' --memory=384\n',' --memory=384 --stop-when-empty\n')
check('WorkingDirectory=/srv/' not in unit and '/srv/animasi/' not in unit,'Unexpected live path'); name=W.name+'.service'; profile=W/name; profile.write_text(unit); runtime=Path('/run/systemd/system')/name; runtime.symlink_to(profile)
try:
    cmd('systemctl','daemon-reload'); cmd('systemctl','start',name)
    import time
    for _ in range(1800):
        check(cmd('systemctl','show',name,'-p','NRestarts','--value')=='0','Worker restarted')
        if cmd('systemctl','show',name,'-p','ActiveState','--value') not in ('active','activating','deactivating'): break
        time.sleep(1)
    check(cmd('systemctl','show',name,'-p','Result','--value')=='success','Worker failed')
finally:
    sp.run(['systemctl','stop',name]); (W/'journal.log').write_text(cmd('journalctl','-u',name,'--no-pager')); runtime.unlink(); cmd('systemctl','daemon-reload')
con=sqlite3.connect(f'file:{db}?mode=ro',uri=True); failures=[x.split('Stack trace:')[0] for x, in con.execute('select exception from failed_jobs')]; (W/'failures.json').write_text(json.dumps(failures,indent=2)); print([f[-2500:] for f in failures]); states=dict(con.execute('select kind,status from videos')); print(states); check(not failures and states=={'manual':'selesai','avatar':'selesai','auto':'antri'} and con.execute('select count(*) from jobs').fetchone()==(0,), 'Queue acceptance failed'); check(not av.exists() and not list((W/'data').glob('.render-*')),'Scratch not cleaned')
for kind in ['manual','avatar']:
    p=W/'data/out'/(rows[kind]+'.mp4'); codec=cmd('ffprobe','-v','error','-select_streams','v:0','-show_entries','stream=codec_name','-of','csv=p=0',p); check(codec=='h264','Not H.264'); cmd('ffmpeg','-v','error','-xerror','-i',p,'-f','null','-'); print(kind,p)
