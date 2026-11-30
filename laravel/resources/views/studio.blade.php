<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Studio Video AI</title>
<link rel="stylesheet" href="/publication/studio.css" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<style>
  :root {
    --bg: #06080f; --glass: rgba(255,255,255,.045); --glass2: rgba(255,255,255,.07); --stroke: rgba(255,255,255,.09); --stroke2: rgba(255,255,255,.16);
    --text: #f2f5fb; --muted: #8b95ab; --dim: #5d6880;
    --a1: #8b5cf6; --a2: #ec4899; --a3: #f59e0b; --ok: #34d399; --bad: #f87171;
    --grad: linear-gradient(135deg, #8b5cf6 0%, #ec4899 55%, #f59e0b 100%);
    --r: 20px;
  }
  * { box-sizing: border-box; }
  html { scroll-behavior: smooth; }
  body { margin: 0; background: var(--bg); color: var(--text); font: 15px/1.55 "Plus Jakarta Sans", Inter, system-ui, sans-serif; min-height: 100vh; overflow-x: hidden; -webkit-font-smoothing: antialiased; }
  /* latar bergerak */
  .bg { position: fixed; inset: 0; z-index: -1; overflow: hidden; }
  .bg::after { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px); background-size: 56px 56px; mask-image: radial-gradient(ellipse at 50% 0%, #000 30%, transparent 75%); }
  .blob { position: absolute; border-radius: 50%; filter: blur(90px); opacity: .45; animation: float 22s ease-in-out infinite; }
  .blob.b1 { width: 560px; height: 560px; background: #6d28d9; top: -220px; left: -120px; }
  .blob.b2 { width: 480px; height: 480px; background: #be185d; top: -160px; right: -140px; animation-delay: -7s; }
  .blob.b3 { width: 420px; height: 420px; background: #b45309; top: 420px; left: 40%; opacity: .22; animation-delay: -14s; }
  @keyframes float { 0%,100% { transform: translate(0,0) scale(1); } 33% { transform: translate(60px,40px) scale(1.1); } 66% { transform: translate(-40px,70px) scale(.95); } }

  .wrap { max-width: 1040px; margin: 0 auto; padding: 0 20px; }
  nav { display: flex; align-items: center; justify-content: space-between; padding: 20px 0; }
  .brand { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 18px; letter-spacing: -.01em; }
  .logo { width: 38px; height: 38px; border-radius: 12px; background: var(--grad); display: grid; place-items: center; box-shadow: 0 8px 24px rgba(236,72,153,.35); }
  .nav-r { display: flex; gap: 10px; align-items: center; }
  .ghost { color: var(--muted); text-decoration: none; font-size: 14px; padding: 8px 14px; border-radius: 12px; border: 1px solid transparent; transition: .2s; }
  .ghost:hover { color: var(--text); border-color: var(--stroke); background: var(--glass); }
  .icon-btn { position: relative; display: inline-flex; align-items: center; gap: 8px; background: var(--glass); border: 1px solid var(--stroke); color: var(--text); padding: 9px 14px; border-radius: 12px; cursor: pointer; font: inherit; font-size: 14px; transition: .2s; }
  .icon-btn:hover { border-color: var(--stroke2); background: var(--glass2); }
  .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--bad); box-shadow: 0 0 0 3px rgba(248,113,113,.2); }
  .dot.ok { background: var(--ok); box-shadow: 0 0 0 3px rgba(52,211,153,.2); }

  .hero { text-align: center; padding: 48px 0 30px; }
  .badge { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; background: var(--glass); border: 1px solid var(--stroke); font-size: 13px; color: var(--muted); }
  .badge b { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .hero h1 { font-size: clamp(36px, 6vw, 62px); line-height: 1.05; letter-spacing: -.035em; margin: 20px 0 14px; font-weight: 800; }
  .hero h1 span { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .hero p { color: var(--muted); font-size: 17px; max-width: 560px; margin: 0 auto; }

  /* composer */
  .composer { position: relative; background: linear-gradient(180deg, rgba(255,255,255,.07), rgba(255,255,255,.03)); border: 1px solid var(--stroke); border-radius: 26px; padding: 6px; backdrop-filter: blur(20px); box-shadow: 0 30px 80px rgba(0,0,0,.45); transition: .25s; }
  .composer:focus-within { border-color: rgba(236,72,153,.5); box-shadow: 0 30px 80px rgba(0,0,0,.45), 0 0 0 4px rgba(139,92,246,.15); }
  .composer textarea { width: 100%; min-height: 140px; resize: vertical; background: transparent; border: 0; outline: 0; color: var(--text); font: inherit; font-size: 18px; line-height: 1.6; padding: 18px 20px 8px; }
  .composer textarea::placeholder { color: var(--dim); }
  .composer-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 10px 10px 16px; flex-wrap: wrap; }
  .chips { display: flex; gap: 8px; flex-wrap: wrap; }
  .chip { display: inline-flex; align-items: center; gap: 6px; background: var(--glass); border: 1px solid var(--stroke); color: var(--muted); border-radius: 999px; padding: 6px 12px; font: inherit; font-size: 13px; cursor: pointer; transition: .2s; }
  .chip:hover { color: var(--text); border-color: var(--stroke2); transform: translateY(-1px); }
  .go { display: inline-flex; align-items: center; gap: 10px; border: 0; border-radius: 16px; padding: 14px 24px; background: var(--grad); color: #fff; font: inherit; font-weight: 800; font-size: 16px; cursor: pointer; box-shadow: 0 10px 30px rgba(236,72,153,.35); transition: .2s; white-space: nowrap; }
  .go:hover { transform: translateY(-2px); box-shadow: 0 16px 40px rgba(236,72,153,.45); }
  .go:disabled { opacity: .6; transform: none; cursor: default; }
  .warn { display: none; align-items: center; gap: 10px; margin: 14px 4px 0; padding: 12px 16px; border-radius: 14px; background: rgba(245,158,11,.08); border: 1px solid rgba(245,158,11,.25); color: #fcd34d; font-size: 14px; }
  .warn button { margin-left: auto; background: rgba(245,158,11,.15); border: 1px solid rgba(245,158,11,.35); color: #fcd34d; border-radius: 10px; padding: 6px 12px; font: inherit; font-size: 13px; cursor: pointer; }

  /* pengaturan */
  .settings { display: grid; grid-template-columns: repeat(12, 1fr); gap: 14px; margin-top: 18px; }
  .tile { grid-column: span 4; background: var(--glass); border: 1px solid var(--stroke); border-radius: var(--r); padding: 16px; backdrop-filter: blur(12px); }
  .tile.wide { grid-column: span 6; }
  @media (max-width: 860px) { .tile, .tile.wide { grid-column: span 12; } }
  .tile-h { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 12px; }
  .tile-h svg { opacity: .8; }
  .cards { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
  .opt { position: relative; text-align: left; background: rgba(255,255,255,.025); border: 1px solid var(--stroke); border-radius: 14px; padding: 12px; color: var(--text); font: inherit; cursor: pointer; transition: .2s; }
  .opt:hover { border-color: var(--stroke2); background: var(--glass2); }
  .opt b { display: block; font-size: 15px; }
  .opt small { display: block; color: var(--muted); font-size: 12px; margin-top: 2px; }
  .opt.on { border-color: transparent; background: linear-gradient(var(--bg), var(--bg)) padding-box, var(--grad) border-box; border: 1.5px solid transparent; box-shadow: 0 6px 24px rgba(139,92,246,.18); }
  .opt.on::after { content: "✓"; position: absolute; top: 10px; right: 12px; width: 20px; height: 20px; border-radius: 50%; background: var(--grad); color: #fff; font-size: 12px; font-weight: 800; display: grid; place-items: center; }
  .seg { display: flex; background: rgba(0,0,0,.25); border: 1px solid var(--stroke); border-radius: 14px; padding: 4px; gap: 4px; }
  .seg button { flex: 1; background: transparent; border: 0; color: var(--muted); padding: 9px 8px; border-radius: 10px; cursor: pointer; font: inherit; font-size: 14px; font-weight: 600; transition: .2s; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
  .seg button:hover { color: var(--text); }
  .seg button.on { background: var(--glass2); color: var(--text); box-shadow: inset 0 0 0 1px var(--stroke2), 0 4px 14px rgba(0,0,0,.3); }
  .ratio-ico { display: inline-block; border: 2px solid currentColor; border-radius: 3px; }
  select, input[type=text], input[type=password] { width: 100%; background: rgba(0,0,0,.25); color: var(--text); border: 1px solid var(--stroke); border-radius: 12px; padding: 10px 12px; font: inherit; font-size: 14px; outline: 0; transition: .2s; }
  select:focus, input:focus { border-color: rgba(139,92,246,.6); box-shadow: 0 0 0 3px rgba(139,92,246,.15); }
  select option { background: #111827; }
  .model-row { margin-top: 10px; }
  .switch { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 10px; color: var(--muted); font-size: 14px; cursor: pointer; }
  .switch input { display: none; }
  .switch i { width: 42px; height: 24px; border-radius: 999px; background: rgba(255,255,255,.12); position: relative; transition: .2s; flex: none; }
  .switch i::after { content: ""; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: .2s; }
  .switch input:checked + i { background: var(--a1); }
  .switch input:checked + i::after { left: 21px; }

  /* video */
  .sec-h { display: flex; align-items: baseline; justify-content: space-between; margin: 56px 2px 16px; }
  .sec-h h2 { margin: 0; font-size: 24px; letter-spacing: -.02em; }
  .sec-h span { color: var(--muted); font-size: 14px; }
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; padding-bottom: 80px; align-items: start; }
  .job { background: var(--glass); border: 1px solid var(--stroke); border-radius: 22px; overflow: hidden; backdrop-filter: blur(12px); display: flex; flex-direction: column; transition: .25s; animation: rise .4s ease both; }
  .job:hover { border-color: var(--stroke2); transform: translateY(-2px); }
  @keyframes rise { from { opacity: 0; transform: translateY(10px); } }
  .media { position: relative; background: #000; aspect-ratio: 16/9; display: grid; place-items: center; overflow: hidden; }
  .media video { width: 100%; height: 100%; object-fit: contain; display: block; }
  .media.pending { background: radial-gradient(circle at 30% 30%, rgba(139,92,246,.35), transparent 60%), radial-gradient(circle at 70% 70%, rgba(236,72,153,.28), transparent 60%), #0b0f1c; }
  .media.pending::after { content: ""; position: absolute; inset: 0; background: linear-gradient(110deg, transparent 30%, rgba(255,255,255,.08) 50%, transparent 70%); background-size: 220% 100%; animation: shimmer 2s linear infinite; }
  @keyframes shimmer { from { background-position: 120% 0; } to { background-position: -120% 0; } }
  .media.failed { background: linear-gradient(135deg, rgba(248,113,113,.15), #0b0f1c); }
  .media .big { position: relative; z-index: 1; text-align: center; color: var(--muted); font-size: 13px; }
  .media .big strong { display: block; color: var(--text); font-size: 30px; font-weight: 800; letter-spacing: -.02em; }
  .pill { position: absolute; top: 12px; left: 12px; z-index: 2; display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: rgba(0,0,0,.55); backdrop-filter: blur(8px); border: 1px solid var(--stroke); }
  .pill.ok { color: var(--ok); } .pill.bad { color: var(--bad); } .pill.run { color: #fcd34d; }
  .pill.run::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; animation: pulse 1.2s ease-in-out infinite; }
  @keyframes pulse { 50% { opacity: .3; } }
  .body { padding: 16px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
  .title { font-weight: 700; font-size: 16px; line-height: 1.35; }
  .tags { display: flex; gap: 6px; flex-wrap: wrap; }
  .tag { font-size: 11px; color: var(--muted); padding: 3px 8px; border-radius: 8px; background: rgba(255,255,255,.05); border: 1px solid var(--stroke); }
  .steps { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; }
  .step { font-size: 11px; color: var(--dim); text-align: center; }
  .step i { display: block; height: 4px; border-radius: 2px; background: rgba(255,255,255,.08); margin-bottom: 6px; overflow: hidden; position: relative; }
  .step.done { color: var(--muted); } .step.done i { background: var(--grad); }
  .step.now { color: var(--text); font-weight: 700; }
  .step.now i::after { content: ""; position: absolute; inset: 0; width: var(--p, 40%); background: var(--grad); border-radius: 2px; }
  .step.now.indet i::after { width: 40%; animation: indet 1.3s ease-in-out infinite; }
  @keyframes indet { from { transform: translateX(-100%); } to { transform: translateX(250%); } }
  .stage { font-size: 13px; color: var(--muted); }
  .err { font-size: 13px; color: #fca5a5; background: rgba(248,113,113,.08); border: 1px solid rgba(248,113,113,.2); border-radius: 12px; padding: 10px 12px; word-break: break-word; }
  .actions { display: flex; gap: 8px; margin-top: auto; padding-top: 4px; flex-wrap: wrap; }
  .btn { display: inline-flex; align-items: center; gap: 7px; background: rgba(255,255,255,.05); border: 1px solid var(--stroke); color: var(--text); border-radius: 12px; padding: 8px 12px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; transition: .2s; }
  .btn:hover { background: var(--glass2); border-color: var(--stroke2); }
  .btn.primary { background: var(--grad); border-color: transparent; color: #fff; }
  .btn.danger:hover { color: var(--bad); border-color: rgba(248,113,113,.4); }
  details[open] summary svg { transform: rotate(90deg); } details summary svg { transition: .2s; }
  details summary { cursor: pointer; color: var(--muted); font-size: 13px; list-style: none; display: inline-flex; align-items: center; gap: 6px; }
  details summary::-webkit-details-marker { display: none; }
  details pre { white-space: pre-wrap; font: 12px/1.6 ui-monospace, monospace; color: var(--muted); background: rgba(0,0,0,.3); padding: 12px; border-radius: 12px; max-height: 220px; overflow: auto; border: 1px solid var(--stroke); margin: 8px 0 0; }
  .empty { grid-column: 1 / -1; text-align: center; padding: 50px 20px; border: 1.5px dashed var(--stroke); border-radius: 22px; color: var(--muted); }
  .empty div { font-size: 40px; margin-bottom: 6px; }

  /* drawer */
  .scrim { position: fixed; inset: 0; background: rgba(0,0,0,.55); backdrop-filter: blur(4px); opacity: 0; pointer-events: none; transition: .25s; z-index: 30; }
  .drawer { position: fixed; top: 0; right: 0; height: 100%; width: min(440px, 100%); background: #0b0f1a; border-left: 1px solid var(--stroke); z-index: 31; transform: translateX(100%); transition: transform .3s cubic-bezier(.2,.8,.2,1); padding: 26px; overflow: auto; }
  .open .scrim { opacity: 1; pointer-events: auto; } .open .drawer { transform: none; }
  .drawer h3 { margin: 0 0 4px; font-size: 22px; } .drawer p.sub { color: var(--muted); margin: 0 0 24px; font-size: 14px; }
  .keybox { background: var(--glass); border: 1px solid var(--stroke); border-radius: 18px; padding: 16px; margin-bottom: 14px; }
  .keybox .kh { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; font-weight: 700; }
  .keybox .st { font-size: 12px; font-weight: 600; padding: 3px 8px; border-radius: 8px; }
  .st.y { color: var(--ok); background: rgba(52,211,153,.1); } .st.n { color: var(--muted); background: rgba(255,255,255,.05); }
  .keyin { position: relative; } .keyin input { padding-right: 70px; }
  .keyin button { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background: transparent; border: 0; color: var(--muted); font: inherit; font-size: 12px; cursor: pointer; padding: 6px 8px; }
  .keybox a { color: #c4b5fd; font-size: 12px; text-decoration: none; display: inline-block; margin-top: 8px; }
  .note { font-size: 13px; color: var(--muted); background: rgba(139,92,246,.07); border: 1px solid rgba(139,92,246,.2); border-radius: 14px; padding: 12px 14px; }
  .drawer .close { position: absolute; top: 18px; right: 18px; }


  .quota { display: none; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; background: var(--glass); border: 1px solid var(--stroke); font-size: 13px; color: var(--muted); }
  .quota b { color: var(--text); }
  .quota .bars { display: inline-flex; gap: 3px; }
  .quota .bars i { width: 14px; height: 6px; border-radius: 3px; background: rgba(255,255,255,.12); }
  .quota .bars i.on { background: var(--grad); }
  .pop { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; padding: 20px; background: rgba(3,5,10,.7); backdrop-filter: blur(8px); opacity: 0; pointer-events: none; transition: .25s; }
  .pop.show { opacity: 1; pointer-events: auto; }
  .pop-card { position: relative; width: min(440px, 100%); text-align: center; padding: 34px 28px 26px; border-radius: 28px; background: linear-gradient(180deg, #151a2b, #0c1020); border: 1px solid var(--stroke2); box-shadow: 0 40px 120px rgba(0,0,0,.6), 0 0 0 1px rgba(139,92,246,.15); transform: translateY(16px) scale(.96); transition: .3s cubic-bezier(.2,.9,.3,1.3); overflow: hidden; }
  .pop.show .pop-card { transform: none; }
  .pop-card::before { content: ""; position: absolute; inset: -40% -20% auto; height: 220px; background: radial-gradient(closest-side, rgba(236,72,153,.35), transparent); pointer-events: none; }
  .pop-ico { position: relative; width: 76px; height: 76px; margin: 0 auto 18px; border-radius: 24px; background: var(--grad); display: grid; place-items: center; font-size: 36px; box-shadow: 0 14px 40px rgba(236,72,153,.4); }
  .pop-card h3 { position: relative; margin: 0 0 10px; font-size: 24px; letter-spacing: -.02em; }
  .pop-card p { position: relative; margin: 0 0 8px; color: var(--muted); font-size: 15px; }
  .pop-meter { position: relative; display: flex; justify-content: center; gap: 8px; margin: 20px 0 24px; }
  .pop-meter span { width: 54px; height: 54px; border-radius: 16px; display: grid; place-items: center; font-size: 22px; background: rgba(255,255,255,.04); border: 1px solid var(--stroke); }
  .pop-meter span.on { background: linear-gradient(var(--bg), var(--bg)) padding-box, var(--grad) border-box; border: 1.5px solid transparent; }
  .pop-card .go { width: 100%; justify-content: center; }
  #toast { position: fixed; bottom: 24px; left: 50%; transform: translate(-50%, 20px); background: rgba(17,24,39,.92); backdrop-filter: blur(10px); border: 1px solid var(--stroke2); padding: 12px 18px; border-radius: 14px; opacity: 0; transition: .25s; pointer-events: none; z-index: 40; font-size: 14px; box-shadow: 0 20px 50px rgba(0,0,0,.5); }
  #toast.show { opacity: 1; transform: translate(-50%, 0); }
  @media (max-width: 600px) { .hide-sm { display: none; } .hero { padding-top: 24px; } .composer textarea { font-size: 16px; } .go { width: 100%; justify-content: center; } .ghost { display: none; } }

  /* ---- tambahan: pengaturan baru ---- */
  .tile.full { grid-column: span 12; }
  .advanced-options > summary { display: flex; font-weight: 600; }
  .advanced-options[open] > summary { margin-bottom: 14px; }
  .styles { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
  @media (max-width: 860px) { .styles { grid-template-columns: repeat(2, 1fr); } }
  .sw { display: flex; height: 26px; border-radius: 8px; overflow: hidden; margin-bottom: 9px; border: 1px solid var(--stroke); }
  .sw i { flex: 1; }
  .row { display: flex; gap: 8px; align-items: center; }
  .row > * { min-width: 0; }
  .mini { display: inline-flex; align-items: center; justify-content: center; gap: 6px; background: rgba(255,255,255,.05); border: 1px solid var(--stroke); color: var(--text); border-radius: 12px; padding: 9px 12px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; transition: .2s; }
  .mini:hover { background: var(--glass2); border-color: var(--stroke2); }
  .mini.on { border-color: rgba(139,92,246,.6); background: rgba(139,92,246,.15); }
  .range { margin-top: 12px; }
  .range label { display: flex; justify-content: space-between; color: var(--muted); font-size: 13px; margin-bottom: 4px; }
  .range label b { color: var(--text); font-weight: 600; }
  input[type=range] { width: 100%; accent-color: var(--a1); }
  .moods { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
  .mood { position: relative; text-align: left; background: rgba(255,255,255,.025); border: 1px solid var(--stroke); border-radius: 14px; padding: 10px 12px; color: var(--text); font: inherit; cursor: pointer; transition: .2s; }
  .mood:hover { border-color: var(--stroke2); }
  .mood b { display: block; font-size: 14px; padding-right: 26px; } .mood small { color: var(--muted); font-size: 11px; }
  .mood.on { border-color: transparent; background: linear-gradient(var(--bg), var(--bg)) padding-box, var(--grad) border-box; border: 1.5px solid transparent; }
  .mood .play { position: absolute; right: 8px; top: 8px; width: 26px; height: 26px; border-radius: 50%; border: 1px solid var(--stroke2); background: rgba(0,0,0,.3); color: var(--text); display: grid; place-items: center; font-size: 10px; cursor: pointer; }
  .mood .play.on { background: var(--a1); border-color: transparent; }
  .hint { color: var(--dim); font-size: 12px; margin-top: 8px; }
  .uploads { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; margin-top: 10px; }
  .thumb { position: relative; border-radius: 14px; overflow: hidden; background: rgba(0,0,0,.3); border: 1px solid var(--stroke); }
  .thumb img { width: 100%; aspect-ratio: 4/3; object-fit: cover; display: block; }
  .thumb input { border-radius: 0; border: 0; border-top: 1px solid var(--stroke); font-size: 12px; padding: 8px 10px; }
  .thumb .x { position: absolute; top: 6px; right: 6px; width: 24px; height: 24px; border-radius: 50%; border: 0; background: rgba(0,0,0,.65); color: #fff; cursor: pointer; font-size: 13px; }
  .drop { background: transparent; font-family: inherit; display: grid; place-items: center; text-align: center; min-height: 120px; border: 1.5px dashed var(--stroke2); border-radius: 14px; color: var(--muted); font-size: 13px; cursor: pointer; transition: .2s; padding: 10px; }
  .drop:hover, .drop.over { border-color: rgba(139,92,246,.7); color: var(--text); background: rgba(139,92,246,.06); }
  .logo-row { display: flex; gap: 12px; align-items: center; }
  .logo-box { width: 120px; height: 64px; border-radius: 12px; border: 1.5px dashed var(--stroke2); display: grid; place-items: center; color: var(--muted); font-size: 12px; cursor: pointer; overflow: hidden; flex: none; background: repeating-conic-gradient(rgba(255,255,255,.05) 0 25%, transparent 0 50%) 0 0/14px 14px; }
  .logo-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
  .sub-h { font-size: 13px; font-weight: 700; margin: 14px 0 2px; color: var(--text); }

  /* ---- riwayat ---- */
  .toolbar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin: -4px 2px 16px; }
  .toolbar input { flex: 1; min-width: 200px; }
  .toolbar .seg { flex: none; }
  .toolbar .seg button { padding: 7px 12px; font-size: 13px; }
  .media img.poster { width: 100%; height: 100%; object-fit: cover; display: block; }
  .pill.rev { color: #93c5fd; }
  .eta { font-size: 13px; color: var(--text); display: flex; gap: 8px; align-items: center; }
  .eta span { color: var(--muted); }
  .review-cta { position: relative; z-index: 1; text-align: center; }
  .review-cta strong { display: block; font-size: 22px; margin-bottom: 4px; }
  .review-cta p { margin: 0 0 14px; color: var(--muted); font-size: 13px; }
  .date { font-size: 12px; color: var(--dim); }

  /* ---- editor naskah ---- */
  .sheet { position: fixed; inset: 0; z-index: 45; display: flex; justify-content: center; align-items: flex-start; padding: 30px 16px; background: rgba(3,5,10,.75); backdrop-filter: blur(8px); overflow: auto; opacity: 0; pointer-events: none; transition: .2s; }
  .sheet.show { opacity: 1; pointer-events: auto; }
  .sheet-card { width: min(860px, 100%); background: #0c1120; border: 1px solid var(--stroke2); border-radius: 24px; box-shadow: 0 40px 120px rgba(0,0,0,.6); }
  .sheet-h { position: sticky; top: -30px; z-index: 2; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 20px 22px; background: #0c1120; border-bottom: 1px solid var(--stroke); border-radius: 24px 24px 0 0; }
  .sheet-h h3 { margin: 0; font-size: 20px; } .sheet-h p { margin: 2px 0 0; color: var(--muted); font-size: 13px; }
  .sheet-b { padding: 18px 22px; display: flex; flex-direction: column; gap: 12px; }
  .sheet-f { position: sticky; bottom: -30px; display: flex; gap: 10px; align-items: center; justify-content: space-between; flex-wrap: wrap; padding: 16px 22px; background: #0c1120; border-top: 1px solid var(--stroke); border-radius: 0 0 24px 24px; }
  .field-l { display: block; color: var(--muted); font-size: 12px; font-weight: 600; margin: 0 0 5px; }
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  @media (max-width: 640px) { .two { grid-template-columns: 1fr; } }
  textarea.t { width: 100%; background: rgba(0,0,0,.25); color: var(--text); border: 1px solid var(--stroke); border-radius: 12px; padding: 10px 12px; font: inherit; font-size: 14px; line-height: 1.5; outline: 0; resize: vertical; min-height: 70px; }
  textarea.t:focus { border-color: rgba(139,92,246,.6); }
  .scene { background: var(--glass); border: 1px solid var(--stroke); border-radius: 18px; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
  .scene-h { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
  .scene-h b { font-size: 14px; } .scene-h .meta { color: var(--muted); font-size: 12px; margin-left: 8px; font-weight: 500; }
  .scene-h .tools { display: flex; gap: 4px; }
  .scene-h .tools button { width: 32px; height: 32px; border-radius: 10px; border: 1px solid var(--stroke); background: transparent; color: var(--muted); cursor: pointer; font-size: 14px; }
  .scene-h .tools button:hover { color: var(--text); border-color: var(--stroke2); }
  .scene details summary { font-size: 12px; }
  .ro textarea, .ro input, .ro select { pointer-events: none; opacity: .85; }
  .ro .tools, .ro .add-scene { display: none !important; }
  .revbox { background: rgba(139,92,246,.07); border: 1px solid rgba(139,92,246,.3); border-radius: 18px; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
  .revbox .three { display: grid; grid-template-columns: 1.2fr 1.2fr 1fr; gap: 10px; align-items: end; }
  @media (max-width: 640px) { .revbox .three { grid-template-columns: 1fr; } }
  .redo { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); cursor: pointer; user-select: none; }
  .redo input { width: 16px; height: 16px; accent-color: var(--a1); }
  .redo.on { color: var(--text); font-weight: 600; }
  .scene.redo-on { border-color: rgba(139,92,246,.55); }
  .tag.rev { color: #c4b5fd; border-color: rgba(139,92,246,.4); }
  .btn:disabled { opacity: .45; cursor: default; }
  .add-scene { border: 1.5px dashed var(--stroke2); background: transparent; color: var(--muted); border-radius: 16px; padding: 12px; font: inherit; cursor: pointer; }
  .add-scene:hover { color: var(--text); border-color: rgba(139,92,246,.6); }
  .vin { display: flex; gap: 8px; margin: 6px 0 4px; }
  .vin input { text-transform: uppercase; letter-spacing: .08em; font-weight: 700; text-align: center; }
  .buy { font-size: 13px; color: var(--muted); background: rgba(255,255,255,.04); border: 1px solid var(--stroke); border-radius: 12px; padding: 10px 12px; margin-top: 12px; text-align: left; white-space: pre-wrap; word-break: break-word; }
  .buy a { color: #c4b5fd; }
  @media (max-width: 600px) {
    nav { gap: 8px; } .brand { font-size: 15px; gap: 8px; } .logo { width: 32px; height: 32px; }
    .nav-r { gap: 6px; } .icon-btn { padding: 8px 10px; }
    .quota { padding: 7px 10px; white-space: nowrap; } .quota .bars { display: none; }
    .moods { grid-template-columns: 1fr 1fr; }
  }
nav, .nav-r { flex-wrap: wrap; }
.account-nav { display:inline-flex; align-items:center; min-height:44px; color: inherit; font-size: 0.85rem; font-weight: 700; }
.tile:has(#voice), .tile:has(#styles), .logo-row {display:none}
</style>
@include('http')
</head>
<body>
<div class="bg"><div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div></div>

<div class="wrap">
  <nav>
    <div class="brand"><div class="logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="#fff"><path d="M8 5v14l11-7z"/></svg></div>Studio Video AI</div>
    <div class="nav-r">
      <a class="ghost" href="/admin" id="adminLink" style="display:none">Admin</a>
      <a class="ghost" href="/editor.html" id="advLink" style="display:none">Mode lanjutan</a>
      <a class="account-nav" href="/studio/avatar">Studio avatar</a>
      <a class="account-nav" href="/dashboard">Akun saya</a>
      <button class="icon-btn" id="bell" title="Bunyi & notifikasi saat video selesai">🔕</button>
      <button class="icon-btn" id="voucherBtn" style="display:none" title="Tukar kode voucher">🎟️ <span class="hide-sm">Voucher</span></button>
      <span class="quota" id="quota"></span>
    </div>
  </nav>

  <section class="hero">
    <span class="badge"><svg width="12" height="12" viewBox="0 0 24 24" fill="#f0abfc"><path d="M12 2l2.4 6.6L21 11l-6.6 2.4L12 20l-2.4-6.6L3 11l6.6-2.4z"/></svg> Didukung <b>Claude</b> &amp; <b>Codex</b></span>
    <h1>Ubah ide jadi<br /><span>video animasi</span></h1>
    <p>Tulis topiknya. AI menyusun naskah, mengisi suara, menggambar animasi, lalu merender videonya untuk Anda.</p>
  </section>

  <div class="composer">
    <textarea id="prompt" placeholder="Tulis naskah. Contoh: Air dari waduk mengalir ke turbin. Turbin memutar generator yang menghasilkan listrik."></textarea>
    <div class="composer-bar">
      <div class="chips">
        <button class="chip">🛗 Cara kerja lift</button>
        <button class="chip">🌉 Membangun jembatan gantung</button>
        <button class="chip">🌋 Gunung meletus</button>
        <button class="chip">✈️ Kenapa pesawat bisa terbang</button>
      </div>
      <div class="row" style="flex-wrap:wrap">
        <button type="button" class="btn" id="splitSeries" aria-haspopup="dialog">Pecah naskah jadi seri</button>
        <button class="go" id="go"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 6.6L21 11l-6.6 2.4L12 20l-2.4-6.6L3 11l6.6-2.4z"/></svg>Buat Video</button>
      </div>
    </div>
  </div>

  <div class="settings">
    <div class="tile wide"><b>Template lokal · tanpa AI eksternal</b>
      <p>Tulis naskah yang akan dibacakan. Studio membaginya menjadi adegan teks atau foto. Anda dapat mengubah naskah sebelum render.</p>
      <p>Narator offline menggunakan satu suara sintetis Inggris. Pilihan suara cloud, gaya AI, logo, dan instruksi visual bebas tidak diterapkan.</p>
    </div>
    <div class="tile">
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Durasi</div>
      <div class="seg" data-opt="length"><button data-v="pendek">Ringkas</button><button data-v="sedang">Sedang</button><button data-v="panjang">Rinci</button></div>
    </div>
    <div class="tile">
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="2"/></svg>Rasio</div>
      <div class="seg" data-opt="ratio"><button data-v="16:9"><span class="ratio-ico" style="width:18px;height:11px"></span>16:9</button><button data-v="9:16"><span class="ratio-ico" style="width:10px;height:16px"></span>9:16</button></div>
    </div>
    <div class="tile">
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h10M4 18h7"/></svg>Teks &amp; naskah</div>
      <label class="switch" style="margin-top:0">Tampilkan teks tambahan<input type="checkbox" id="subtitles" /><i></i></label>
      <label class="switch">Periksa naskah dulu<input type="checkbox" id="review" /><i></i></label>
    </div>

    <div class="tile full">
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="13.5" cy="6.5" r="2"/><circle cx="17.5" cy="10.5" r="2"/><circle cx="8.5" cy="7.5" r="2"/><circle cx="6.5" cy="12.5" r="2"/><path d="M12 2a10 10 0 0 0 0 20c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.4A5.6 5.6 0 0 0 22 10c0-4.4-4.5-8-10-8z"/></svg>Gaya visual</div>
      <div class="styles" id="styles"></div>
    </div>

    <div class="tile wide">
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3"/></svg>Suara narator</div>
      <div class="seg" id="langs"></div>
      <div class="row" style="margin-top:10px"><select id="voice"></select><button class="mini" id="vplay">▶ Dengar</button></div>
      <div class="range"><label>Kecepatan <b id="rateV"></b></label><input type="range" id="rate" min="-30" max="30" step="5" /></div>
      <div class="range"><label>Nada suara <b id="pitchV"></b></label><input type="range" id="pitch" min="-10" max="10" step="1" /></div>
      <div class="hint">Bahasa narasi dan caption mengikuti bahasa suara yang dipilih.</div>
    </div>
    <div class="tile wide">
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>Musik latar</div>
      <div class="moods" id="moods"></div>
      <div class="hint">Semua pilihan musik memakai trek latar lokal yang sama.</div>
    </div>

    <div class="tile wide">
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3M9 20h6M12 4v16"/></svg>Logo &amp; watermark</div>
      <div class="logo-row">
        <div class="logo-box" id="logoBox" title="Unggah logo (PNG transparan paling bagus)">+ Logo</div>
        <div style="flex:1">
          <div style="color:var(--muted);font-size:13px">Logo tampil kecil di pojok video dan di cover.</div>
          <button class="mini" id="logoDel" style="margin-top:8px;display:none">Hapus logo</button>
        </div>
      </div>
      <input type="file" id="logoIn" accept="image/png,image/jpeg,image/webp" hidden />
      <label class="switch" style="margin-top:14px">Pakai watermark teks<input type="checkbox" id="wmOn" /><i></i></label>
      <input type="text" id="watermark" placeholder="opsional, contoh: @namaanda" style="margin-top:10px" />
    </div>
    <details class="tile full advanced-options">
      <summary><svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 6l6 6-6 6"/></svg>Fitur lanjutan<span id="photoCount"></span></summary>
      <div class="tile-h"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/></svg>Foto Anda <span style="text-transform:none;letter-spacing:0;font-weight:500">(opsional, maks. 4)</span></div>
      <div class="uploads" id="photos"></div>
      <input type="file" id="photoIn" accept="image/png,image/jpeg,image/webp,image/gif" multiple hidden />
      <div class="hint">Foto ditempatkan sesuai urutan; ubah pilihan foto saat memeriksa naskah.</div>
    </details>
  </div>

  <div class="sec-h"><h2>Video Anda</h2><span id="count"></span></div>
  <div class="toolbar">
    <input type="text" id="search" placeholder="🔎 Cari judul atau prompt…" />
    <div class="seg" id="filter"><button data-v="all" class="on">Semua</button><button data-v="selesai">Selesai</button><button data-v="jalan">Diproses</button><button data-v="gagal">Gagal</button></div>
  </div>
  <div class="grid" id="jobs"></div>
</div>

<!-- editor / penampil naskah -->
<div class="sheet" id="sheet"><div class="sheet-card">
  <div class="sheet-h"><div><h3 id="shTitle">Periksa naskah</h3><p id="shSub">Ubah teks sesuka Anda, lalu lanjutkan pembuatan video.</p></div><button class="mini" id="shClose">×</button></div>
  <div class="sheet-b" id="shBody"></div>
  <div class="sheet-f" id="shFoot">
    <span id="shEst" style="color:var(--muted);font-size:13px"></span>
    <div class="row">
      <button class="btn danger" id="shCancel">Batalkan video</button>
      <button class="go" id="shGo" style="padding:11px 20px;font-size:15px">✓ Lanjut buat video</button>
    </div>
  </div>
</div></div>

<div class="pop" id="pop"><div class="pop-card">
  <div class="pop-ico" id="popIco">🎬</div>
  <h3 id="popTitle"></h3>
  <p id="popText"></p>
  <div class="pop-meter" id="popMeter"></div>
  <div id="popVoucher" style="display:none">
    <div class="vin"><input type="text" id="vcode" placeholder="KODE-VOUCHER" maxlength="24" /><button class="mini" id="vgo">Tukar</button></div>
    <div class="buy" id="buyText" style="display:none"></div>
  </div>
  <button class="go" id="popBtn" style="margin-top:16px">Mengerti</button>
</div></div>
<div id="toast"></div>

<script>
const $ = (s) => document.querySelector(s);
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;" }[c]));
const toast = (m) => { const t = $("#toast"); t.textContent = m; t.classList.add("show"); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove("show"), 3200); };
const store = { get(k, d) { try { const v = localStorage.getItem(accountKey + k); return v === null ? d : JSON.parse(v); } catch { return d; } }, set(k, v) { try { localStorage.setItem(accountKey + k, JSON.stringify(v)); } catch {} } };
const linkify = (s) => esc(s).replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
const mins = (sec) => sec == null ? "" : sec < 90 ? "±1 menit" : `±${Math.round(sec / 60)} menit`;

const DEF = { engine: "remotion", provider: "claude", length: "sedang", ratio: "16:9", voice: "id-ID-ArdiNeural", rate: 0, pitch: 0, style: "auto", music: "dokumenter", subtitles: true, review: true, watermark: "", wmOn: false, logo: "", images: [], model: { claude: "claude-opus-5-5", codex: "" } };
const O = Object.assign({}, DEF, store.get("opts", {}));
if (O.watermark === "nurhasaid_") { O.watermark = ""; O.wmOn = false; }
if (O.music === true) O.music = "dokumenter"; if (O.music === false) O.music = "";
if (!Array.isArray(O.images)) O.images = [];
if (O.provider !== "codex") O.provider = "claude"; O.model = Object.assign({ claude: "claude-opus-5-5", codex: "" }, O.model);
const saveO = () => store.set("opts", O);

document.querySelectorAll("[data-opt]").forEach((g) => {
  const k = g.dataset.opt;
  const paint = () => g.querySelectorAll("button").forEach((b) => b.classList.toggle("on", b.dataset.v === O[k]));
  g.addEventListener("click", (e) => { const b = e.target.closest("button"); if (!b) return; O[k] = b.dataset.v; paint(); saveO();  });
  paint();
});
for (const k of ["subtitles", "review"]) { $("#" + k).checked = !!O[k]; $("#" + k).onchange = (e) => { O[k] = e.target.checked; saveO(); }; }
const paintWm = () => { $("#wmOn").checked = O.wmOn; $("#watermark").disabled = !O.wmOn; $("#watermark").style.opacity = O.wmOn ? 1 : .45; };
$("#watermark").value = O.watermark; $("#watermark").oninput = (e) => { O.watermark = e.target.value; saveO(); };
$("#wmOn").onchange = (e) => { O.wmOn = e.target.checked; saveO(); paintWm(); if (O.wmOn) $("#watermark").focus(); };
paintWm();
$("#prompt").value = store.get("prompt", ""); $("#prompt").oninput = (e) => store.set("prompt", e.target.value);
document.querySelectorAll(".chip").forEach((c) => c.onclick = () => { const v = c.textContent.replace(/^\S+\s/, ""); $("#prompt").value = v; store.set("prompt", v); $("#prompt").focus(); });

// Mode template lokal tidak memerlukan katalog model.

// ---------- preset: gaya, suara, musik ----------
let PR = { styles: [], voices: [], langs: [], music: [] };
const audio = new Audio(); let playing = "";
const stopAudio = () => { audio.pause(); playing = ""; paintMoods(); $("#vplay").textContent = "▶ Dengar"; };
audio.onended = stopAudio;
const play = (src, key) => { if (playing === key) return stopAudio(); audio.src = src; audio.play().catch(() => toast("Tidak bisa memutar audio")); playing = key; paintMoods(); $("#vplay").textContent = key === "voice" ? "■ Berhenti" : "▶ Dengar"; };

const paintStyles = () => {
  $("#styles").innerHTML = PR.styles.map((s) => `<button class="opt ${O.style === s.id ? "on" : ""}" data-style="${s.id}"><div class="sw">${s.swatch.map((c) => `<i style="background:${c}"></i>`).join("")}</div><b>${esc(s.name)}</b><small>${esc(s.desc)}</small></button>`).join("");
};
$("#styles").onclick = (e) => { const b = e.target.closest("[data-style]"); if (!b) return; O.style = b.dataset.style; saveO(); paintStyles(); };

const langOf = (vid) => (PR.voices.find((v) => v.id === vid) || {}).lang || "id";
const paintVoice = () => {
  const lang = langOf(O.voice);
  $("#langs").innerHTML = PR.langs.map((l) => `<button data-lang="${l.id}" class="${l.id === lang ? "on" : ""}">${esc(l.name.replace(/ \(.*\)/, ""))}</button>`).join("");
  $("#voice").innerHTML = PR.voices.filter((v) => v.lang === lang).map((v) => `<option value="${v.id}">${esc(v.label)} · ${v.gender}</option>`).join("");
  $("#voice").value = O.voice;
  $("#rate").value = O.rate; $("#pitch").value = O.pitch;
  $("#rateV").textContent = (O.rate > 0 ? "+" : "") + O.rate + "%" + (O.rate == 0 ? " (normal)" : "");
  $("#pitchV").textContent = (O.pitch > 0 ? "+" : "") + O.pitch + (O.pitch == 0 ? " (normal)" : "");
};
$("#langs").onclick = (e) => { const b = e.target.closest("[data-lang]"); if (!b) return; const v = PR.voices.find((x) => x.lang === b.dataset.lang); if (v) O.voice = v.id; saveO(); paintVoice(); };
$("#voice").onchange = (e) => { O.voice = e.target.value; saveO(); };
$("#rate").oninput = (e) => { O.rate = +e.target.value; saveO(); paintVoice(); };
$("#pitch").oninput = (e) => { O.pitch = +e.target.value; saveO(); paintVoice(); };
$("#vplay").onclick = () => play(`/api/voice-preview?voice=${encodeURIComponent(O.voice)}&rate=${O.rate}&pitch=${O.pitch}`, "voice");

function paintMoods() {
  const list = [{ id: "", name: "Tanpa musik", desc: "Narasi & efek saja" }, ...PR.music];
  $("#moods").innerHTML = list.map((m) => `<button class="mood ${O.music === m.id ? "on" : ""}" data-mood="${m.id}"><b>${esc(m.name)}</b><small>${esc(m.desc)}</small>${m.preview ? `<span class="play ${playing === m.id ? "on" : ""}" data-prev="${m.id}">${playing === m.id ? "■" : "▶"}</span>` : ""}</button>`).join("");
}
$("#moods").onclick = (e) => {
  const p = e.target.closest("[data-prev]");
  if (p) { const m = PR.music.find((x) => x.id === p.dataset.prev); return play(m.preview, m.id); }
  const b = e.target.closest("[data-mood]"); if (!b) return; O.music = b.dataset.mood; saveO(); paintMoods();
};

async function loadPresets() {
  try {
    PR = await (await studioFetch("/api/presets")).json();
    if (!PR.styles.some((s) => s.id === O.style)) O.style = "auto";
    if (!PR.voices.some((v) => v.id === O.voice)) O.voice = PR.voices[0].id;
    if (O.music && !PR.music.some((m) => m.id === O.music)) O.music = "dokumenter";
    paintStyles(); paintVoice(); paintMoods();
  } catch { toast("Gagal memuat pilihan"); }
}

// ---------- foto & logo ----------
const uploadFile = async (file, kind) => {
  const fd = new FormData(); fd.append("file", file);
  const r = await studioFetch(`/api/assets?kind=${kind}`, { method: "POST", body: fd });
  const j = await r.json(); if (!r.ok) throw new Error(j.error || "Gagal unggah"); return j.url;
};
const paintPhotos = () => {
  $("#photoCount").textContent = O.images.length ? "· " + O.images.length + " foto" : "";
  $("#photos").innerHTML = O.images.map((im, i) => `<div class="thumb"><img src="${esc(im.url)}" alt="" onerror="this.closest('.thumb').dataset.bad=1" /><button class="x" data-rm="${i}" title="Hapus">×</button><input type="text" data-note="${i}" value="${esc(im.note)}" placeholder="Keterangan foto…" maxlength="200" /></div>`).join("")
    + (O.images.length < 4 ? `<button type="button" class="drop" id="drop">📷<br />Tambah foto<br /><span style="font-size:11px;color:var(--dim)">klik atau seret ke sini</span></button>` : "");
};
const addPhotos = async (files) => {
  const list = [...files].slice(0, 4 - O.images.length);
  if (!list.length) return toast("Maksimal 4 foto");
  toast(`Mengunggah ${list.length} foto…`);
  for (const f of list) {
    try { O.images.push({ url: await uploadFile(f, "photo"), note: "" }); saveO(); paintPhotos(); }
    catch (e) { toast(e.message); }
  }
};
$("#photos").addEventListener("click", (e) => {
  const rm = e.target.closest("[data-rm]"); if (rm) { O.images.splice(+rm.dataset.rm, 1); saveO(); return paintPhotos(); }
  if (e.target.closest("#drop")) $("#photoIn").click();
});
$("#photos").addEventListener("input", (e) => { const n = e.target.dataset.note; if (n != null) { O.images[+n].note = e.target.value; saveO(); } });
$("#photos").addEventListener("dragover", (e) => { e.preventDefault(); $("#drop")?.classList.add("over"); });
$("#photos").addEventListener("dragleave", () => $("#drop")?.classList.remove("over"));
$("#photos").addEventListener("drop", (e) => { e.preventDefault(); $("#drop")?.classList.remove("over"); addPhotos(e.dataTransfer.files); });
$("#photoIn").onchange = (e) => { addPhotos(e.target.files); e.target.value = ""; };

const paintLogo = () => { $("#logoBox").innerHTML = O.logo ? `<img src="${esc(O.logo)}" alt="logo" />` : "+ Logo"; $("#logoDel").style.display = O.logo ? "" : "none"; };
$("#logoBox").onclick = () => $("#logoIn").click();
$("#logoIn").onchange = async (e) => { const f = e.target.files[0]; e.target.value = ""; if (!f) return; try { toast("Mengunggah logo…"); O.logo = await uploadFile(f, "logo"); saveO(); paintLogo(); toast("✓ Logo siap"); } catch (er) { toast(er.message); } };
$("#logoDel").onclick = () => { O.logo = ""; saveO(); paintLogo(); };

// ---------- buat video ----------
document.addEventListener("keydown", (e) => { if (e.key === "Enter" && (e.ctrlKey || e.metaKey) && !$("#sheet").classList.contains("show")) $("#go").click(); if (e.key === "Escape") closeSheet(); });
function videoOptions() {
  const options = { ...O, watermark: O.wmOn ? O.watermark.trim() : "", model: "", images: O.images.map((im) => ({ url: im.url, note: im.note })) };
  delete options.wmOn;
  return options;
}
$("#splitSeries").onclick = async () => {
  try {
    const { showSplitSeries } = await import("/series/split.js");
    showSplitSeries({ script: $("#prompt").value, options: videoOptions(), fetcher: studioFetch, metered: Q.remaining !== null,
      onCreated: async count => {
        $("#search").value = "";
        $("#filter [data-v=all]").click();
        await Promise.all([loadQuota(), loadJobs()]);
        toast(`${count} episode masuk antrean.`);
        document.querySelector(".sec-h").scrollIntoView({ behavior: "smooth" });
      },
    });
  } catch { toast("Pembagian naskah gagal dimuat. Coba lagi."); }
};
$("#go").onclick = async () => {
  const prompt = $("#prompt").value.trim();
  if (prompt.length < 5) { $("#prompt").focus(); return toast("Tulis dulu video tentang apa"); }
  $("#go").disabled = true;
  try {
    const options = videoOptions();
    const r = await studioFetch("/api/auto", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ prompt, options }) });
    const j = await r.json();
    if (r.status === 402 || j.code === "limit") { await loadQuota(); $("#go").disabled = false; return popup("limit"); }
    if (!r.ok) throw new Error(j.error);
    await loadQuota(); if (Q.remaining !== null) popup("ok"); else toast("✨ Video sedang dibuat"); await loadJobs(); document.querySelector(".sec-h").scrollIntoView({ behavior: "smooth" });
  } catch (e) { toast("Gagal: " + e.message); }
  $("#go").disabled = false;
};

// ---------- kuota & voucher ----------
let Q = { admin: false, used: 0, limit: null, remaining: null };
const paintQuota = () => {
  const el = $("#quota");
  $("#advLink").style.display = Q.admin ? "" : "none";
  $("#adminLink").style.display = Q.admin ? "" : "none";
  $("#voucherBtn").style.display = Q.remaining === null ? "none" : "";
  el.style.display = "inline-flex";
  if (Q.admin) { el.innerHTML = "👑 <b>Admin</b> · tanpa batas"; return; }
  if (Q.remaining === null) { el.textContent = "Video tanpa batas"; return; }
  const bars = Math.min(Q.limit, 10);
  el.innerHTML = `<span class="bars">${Array.from({ length: bars }, (_, i) => `<i class="${i < Math.min(Q.remaining, bars) ? "on" : ""}"></i>`).join("")}</span><span><b>${Q.remaining}</b> dari ${Q.limit} video</span>`;
};
const loadQuota = async () => {
  try {
    const response = await studioFetch("/api/quota");
    if (response.ok) { Q = await response.json(); paintQuota(); }
  } catch {}
};
const popup = (kind) => {
  const used = Math.min(Q.used, Q.limit);
  const n = Math.min(Q.limit, 6);
  $("#popMeter").style.display = kind === "voucher" ? "none" : "";
  $("#popMeter").innerHTML = Array.from({ length: n }, (_, i) => `<span class="${i < Math.min(used, n) ? "on" : ""}">${i < used ? "🎬" : "✨"}</span>`).join("");
  $("#popVoucher").style.display = kind === "ok" ? "none" : "";
  $("#buyText").style.display = Q.buyText ? "" : "none"; $("#buyText").innerHTML = linkify(Q.buyText || "");
  $("#popBtn").textContent = kind === "ok" ? "Mengerti" : "Tutup";
  if (kind === "limit") {
    $("#popIco").textContent = "🔒";
    $("#popTitle").textContent = "Kuota video sudah habis";
    $("#popText").innerHTML = `Akun ini sudah memakai <b>${Q.limit} video</b>. Masukkan kode voucher untuk menambah kuota. Video yang sudah dibuat tetap bisa ditonton dan diunduh.`;
  } else if (kind === "voucher") {
    $("#popIco").textContent = "🎟️";
    $("#popTitle").textContent = "Tukar kode voucher";
    $("#popText").innerHTML = `Sisa kuota Anda: <b>${Q.remaining} video</b>. Masukkan kode voucher untuk menambah kuota.`;
  } else {
    $("#popIco").textContent = "🎉";
    $("#popTitle").textContent = "Video sedang dibuat!";
    $("#popText").innerHTML = (O.review ? "Naskah akan muncul di bawah untuk Anda periksa sebelum animasi dibuat. " : "") + (Q.remaining > 0 ? `Sisa <b>${Q.remaining} dari ${Q.limit}</b> video di akun ini.` : `Ini video terakhir dari kuota Anda.`);
  }
  $("#pop").classList.add("show");
  if (kind !== "ok") setTimeout(() => $("#vcode").focus(), 200);
};
const cancelMessage = () => Q.remaining === null ? "Batalkan video ini?" : "Batalkan video ini? Kuota yang sudah terpakai tidak kembali.";
$("#popBtn").onclick = () => $("#pop").classList.remove("show");
$("#pop").onclick = (e) => { if (e.target.id === "pop") $("#pop").classList.remove("show"); };
$("#voucherBtn").onclick = () => popup("voucher");
$("#vcode").onkeydown = (e) => { if (e.key === "Enter") $("#vgo").click(); };
$("#vgo").onclick = async () => {
  const code = $("#vcode").value.trim(); if (!code) return $("#vcode").focus();
  $("#vgo").disabled = true;
  try {
    const r = await studioFetch("/api/redeem", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ code }) });
    const j = await r.json(); if (!r.ok) throw new Error(j.error);
    $("#vcode").value = ""; await loadQuota(); $("#pop").classList.remove("show"); toast(`🎉 Kuota bertambah ${j.added} video`);
  } catch (e) { toast(e.message); }
  $("#vgo").disabled = false;
};

// ---------- notifikasi ----------
let notifyOn = store.get("notify", false);
const canNotify = () => window.isSecureContext && "Notification" in window;
const paintBell = () => { $("#bell").textContent = notifyOn ? "🔔" : "🔕"; $("#bell").title = notifyOn ? "Notifikasi aktif (klik untuk mematikan)" : "Nyalakan bunyi & notifikasi saat video selesai"; };
$("#bell").onclick = async () => {
  notifyOn = !notifyOn; store.set("notify", notifyOn); paintBell();
  if (notifyOn) { if (canNotify() && Notification.permission === "default") { try { await Notification.requestPermission(); } catch {} } ding(); toast("🔔 Anda akan diberi tahu saat video selesai"); }
  else toast("🔕 Notifikasi dimatikan");
};
let actx;
const ding = (bad) => {
  try {
    actx ||= new (window.AudioContext || window.webkitAudioContext)();
    const notes = bad ? [440, 330] : [660, 880, 1320];
    notes.forEach((f, i) => { const o = actx.createOscillator(), g = actx.createGain(), t = actx.currentTime + i * .13;
      o.type = "sine"; o.frequency.value = f; g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(.18, t + .02); g.gain.exponentialRampToValueAtTime(.001, t + .5);
      o.connect(g).connect(actx.destination); o.start(t); o.stop(t + .55); });
  } catch {}
};
let titleTimer;
const flashTitle = (msg) => { clearInterval(titleTimer); const base = "Studio Video AI"; let on = false; titleTimer = setInterval(() => { document.title = (on = !on) ? msg : base; }, 1000); };
window.addEventListener("focus", () => { clearInterval(titleTimer); document.title = "Studio Video AI"; });
const notify = (j) => {
  const t = j.title || j.name;
  const msg = j.status === "selesai" ? `✅ Video selesai: ${t}` : j.status === "review" ? `📝 Naskah siap diperiksa: ${t}` : `⚠️ Video gagal: ${t}`;
  toast(msg);
  if (!notifyOn) return;
  ding(j.status === "gagal");
  if (document.hidden) flashTitle(msg.slice(0, 40));
  if (canNotify() && Notification.permission === "granted") { try { new Notification("Studio Video AI", { body: msg }); } catch {} }
};
paintBell();

// ---------- daftar video ----------
const STEPS = ["Naskah", "Suara", "Animasi", "Cek", "Render"];
const stepOf = (j) => j.status === "selesai" ? 5 : /Merender|cover/i.test(j.stage) ? 4 : /Mengecek/.test(j.stage) ? 3 : /Menggambar/.test(j.stage) ? 2 : /suara/i.test(j.stage) ? 1 : 0;
const openLogs = new Set();
let JOBS = [], timer, lastHTML = "", prevStatus = null, filter = "all";
const fmtDate = (t) => new Date(t).toLocaleString("id-ID", { day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });
const fileName = (j) => (j.title || "video").replace(/[\\/:*?"<>|]/g, "");

function card(j) {
  const o = j.options || {}; const run = j.status === "proses" || j.status === "antri"; const s = stepOf(j);
  const m = /\((\d+)\/(\d+)\)/.exec(j.stage || ""); const pct = s === 4 ? (j.progress || 0) : m ? m[1] / m[2] : null;
  const portrait = o.ratio === "9:16";
  const ar = portrait ? "aspect-ratio:9/16;max-height:520px" : "";
  let media;
  if (j.status === "selesai" && j.url) media = `<div class="media" style="${ar}"><span class="pill ok">● Selesai</span><video src="${j.url}" ${j.cover ? `poster="${j.cover}"` : ""} controls preload="${j.cover ? "none" : "metadata"}" playsinline></video></div>`;
  else if (j.status === "gagal") media = `<div class="media failed"><span class="pill bad">● Gagal</span><div class="big"><strong>⚠</strong>Proses berhenti</div></div>`;
  else if (j.status === "review") media = `<div class="media pending" style="animation:none"><span class="pill rev">● Perlu diperiksa</span><div class="review-cta"><strong>📝 Naskah siap</strong><p>${j.plan ? j.plan.scenes.length + " adegan · " : ""}periksa & ubah sebelum dianimasikan</p><button class="btn primary" data-review="${j.id}">Periksa naskah</button></div></div>`;
  else media = `<div class="media pending"><span class="pill run">${j.status === "antri" ? "Antre" : "Diproses"}</span><div class="big"><strong>${s === 4 && /Merender/.test(j.stage) ? Math.round((j.progress || 0) * 100) + "%" : STEPS[s]}</strong>${esc(j.stage)}</div></div>`;
  const eta = run ? `<div class="eta">${j.status === "antri" && j.queuePos ? `⏳ Antrean ke-${j.queuePos}` : "⚙️ Sedang dibuat"}${j.eta != null ? ` <span>· selesai ${mins(j.eta)} lagi</span>` : ""}</div>` : "";
  return `<article class="job">${media}<div class="body">
    <div class="title">${esc(j.title || j.name)}</div>
    ${j.series ? `<div class="date">Seri ${esc(j.series.name)} · Episode ${esc(j.series.number)}</div>` : ""}
    <div class="tags"><span class="tag">${j.pipeline === "fixed-template" ? "Template lokal" : o.provider === "codex" ? "Codex" : "Claude"}${o.model ? " · " + esc(o.model.replace(/^claude-/, "")) : ""}</span>${j.revNo ? `<span class="tag rev">Revisi ${j.revNo}</span>` : ""}<span class="tag">${j.pipeline === "fixed-template" ? "Remotion" : esc(o.engine)}</span><span class="tag">${portrait ? "9:16" : "16:9"}</span>${o.style && o.style !== "auto" ? `<span class="tag">${esc((PR.styles.find((x) => x.id === o.style) || {}).name || o.style)}</span>` : ""}${j.duration ? `<span class="tag">${Math.round(j.duration)} dtk</span>` : ""}${j.tokens ? `<span class="tag">${(j.tokens.input + j.tokens.output).toLocaleString("id-ID")} token</span>` : ""}</div>
    <div class="date">${fmtDate(j.created)}</div>
    ${eta}
    ${run ? `<div class="steps">${STEPS.map((n, i) => `<div class="step ${i < s ? "done" : i === s ? "now" + (pct == null ? " indet" : "") : ""}" style="--p:${Math.round((pct || 0) * 100)}%"><i></i>${n}</div>`).join("")}</div>` : ""}
    ${j.status === "gagal" ? `<div class="err">${esc(j.error)}</div>` : ""}
    ${j.log && j.log.length ? `<details data-log="${j.id}" ${openLogs.has(j.id) ? "open" : ""}><summary><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 6l6 6-6 6"/></svg>Detail proses</summary><pre>${esc(j.log.join("\n"))}</pre></details>` : ""}
    <div class="actions">
      ${j.status === "selesai" && j.url ? `<a class="btn primary" href="${j.url}" download="${esc(fileName(j))}.mp4">⬇ Video</a>` : ""}
      ${j.cover ? `<a class="btn" href="${j.cover}" download="${esc(fileName(j))} - cover.png">🖼 Cover</a>` : ""}
      ${j.status === "selesai" && j.url ? `<button class="btn" data-copy="${j.url}">🔗 Link</button>` : ""}
      ${j.status === "selesai" ? `<button type="button" class="btn" data-publication="${esc(j.id)}" aria-haspopup="dialog">Judul &amp; deskripsi</button>` : ""}
      ${j.status === "selesai" && j.url ? `<button type="button" class="btn" data-pack="${esc(j.id)}" aria-haspopup="dialog">Paket siap unggah</button>` : ""}
      ${j.canContinueSeries ? `<button type="button" class="btn" data-episode="${esc(j.id)}" aria-haspopup="dialog">Buat episode berikutnya</button>` : ""}
      ${j.status === "selesai" && j.plan && j.mine !== false ? (j.revLeft > 0 ? `<button class="btn" data-revise="${j.id}" title="Revisi gratis">✏️ Revisi · sisa ${j.revLeft}</button>` : `<button class="btn" disabled title="Jatah revisi gratis video ini sudah dipakai semua">✏️ Revisi habis</button>`) : ""}
      ${j.plan && j.status !== "review" ? `<button class="btn" data-plan="${j.id}">📝 Naskah</button>` : ""}
      ${j.prompt ? `<button class="btn" data-reuse="${j.id}">↻ Pakai prompt</button>` : ""}
      ${!run ? `<button class="btn danger" data-del="${j.id}">${j.status === "review" ? "Batalkan" : "Hapus"}</button>` : ""}
    </div></div></article>`;
}

function render() {
  const q = $("#search").value.trim().toLowerCase();
  const list = JOBS.filter((j) => (filter === "all" || (filter === "jalan" ? ["antri", "proses", "review"].includes(j.status) : j.status === filter))
    && (!q || `${j.title || ""} ${j.name || ""} ${j.prompt || ""}`.toLowerCase().includes(q)));
  $("#count").textContent = JOBS.length ? `${JOBS.length} video` : "";
  const html = list.length ? list.map(card).join("")
    : JOBS.length ? `<div class="empty"><div>🔎</div>Tidak ada video yang cocok.</div>`
    : `<div class="empty"><div>🎬</div>Belum ada video. Tulis ide Anda di atas lalu klik <b>Buat Video</b>.</div>`;
  if (html !== lastHTML) {
    const playingV = [...document.querySelectorAll("#jobs video")].some((v) => !v.paused);
    if (!playingV) { $("#jobs").innerHTML = html; lastHTML = html; }
    document.querySelectorAll("details[data-log]").forEach((d) => d.ontoggle = () => d.open ? openLogs.add(d.dataset.log) : openLogs.delete(d.dataset.log));
  }
}
async function loadJobs() {
  clearTimeout(timer);
  try {
    JOBS = (await (await studioFetch("/api/jobs")).json()).filter((j) => j.kind === "auto");
    const now = Object.fromEntries(JOBS.map((j) => [j.id, j.status]));
    if (prevStatus) for (const j of JOBS) { const p = prevStatus[j.id]; if (p && p !== j.status && ["selesai", "gagal", "review"].includes(j.status) && (p === "proses" || p === "antri")) notify(j); }
    prevStatus = now;
    render();
    if (JOBS.some((j) => j.status === "proses" || j.status === "antri")) timer = setTimeout(loadJobs, 3000);
    else timer = setTimeout(loadJobs, 30000);
  } catch { timer = setTimeout(loadJobs, 6000); }
}
$("#search").oninput = render;
$("#filter").onclick = (e) => { const b = e.target.closest("button"); if (!b) return; filter = b.dataset.v; $("#filter").querySelectorAll("button").forEach((x) => x.classList.toggle("on", x === b)); render(); };
$("#jobs").addEventListener("click", async (e) => {
  const t = (a) => e.target.closest(`[data-${a}]`);
  const episode = t("episode");
  if (episode) {
    const video = JOBS.find(job => job.id === episode.dataset.episode);
    if (!video) return;
    try {
      const { showEpisode } = await import("/series/studio.js");
      showEpisode(video, { fetcher: studioFetch, localScript: true, metered: Q.remaining !== null, onCreated: async result => {
        $("#search").value = "";
        $("#filter [data-v=all]").click();
        await Promise.all([loadQuota(), loadJobs()]);
        toast(`Episode ${result.number} masuk antrean.`);
        document.querySelector(".sec-h").scrollIntoView({ behavior: "smooth" });
      } });
    } catch { toast("Pilihan episode gagal dimuat. Coba lagi."); }
    return;
  }
  const pack = t("pack");
  if (pack) {
    const video = JOBS.find(job => job.id === pack.dataset.pack);
    if (video) {
      try { (await import("/publication/upload-pack.js")).showUploadPack(video); }
      catch { toast("Paket siap unggah gagal dimuat. Coba lagi."); }
    }
    return;
  }
  const publication = t("publication");
  if (publication) {
    const video = JOBS.find(job => job.id === publication.dataset.publication);
    if (video) {
      try { (await import("/publication/studio.js")).showPublication(video); }
      catch { toast("Pilihan judul dan deskripsi gagal dimuat. Coba lagi."); }
    }
    return;
  }
  const del = t("del"), cp = t("copy"), rv = t("review"), pl = t("plan"), ru = t("reuse"), rs = t("revise");
  if (rs) openSheet(rs.dataset.revise, "revise");
  if (cp) { try { await navigator.clipboard.writeText(location.origin + cp.dataset.copy); toast("✓ Link disalin"); } catch { toast(location.origin + cp.dataset.copy); } }
  if (del) { const j = JOBS.find((x) => x.id === del.dataset.del); if (!confirm(j && j.status === "review" ? cancelMessage() : "Hapus video ini?")) return; await studioFetch(`/api/jobs/${del.dataset.del}`, { method: "DELETE" }); lastHTML = ""; loadJobs(); }
  if (rv) openSheet(rv.dataset.review, "review");
  if (pl) openSheet(pl.dataset.plan, "view");
  if (ru) { const j = JOBS.find((x) => x.id === ru.dataset.reuse); if (j) { $("#prompt").value = j.prompt; store.set("prompt", j.prompt); window.scrollTo({ top: 0, behavior: "smooth" }); setTimeout(() => $("#prompt").focus(), 400); toast("Prompt dimuat. Ubah pengaturan bila perlu, lalu klik Buat Video."); } }
});

// ---------- editor naskah ----------
let SH = null; // { id, edit, plan, nImages }
const words = (s) => (s.trim().match(/\S+/g) || []).length;
const estSec = (s) => Math.max(3.5, words(s) / 2.4 + 1.5);
function paintSheet() {
  const p = SH.plan, imgs = SH.images;
  const imgSel = (sc, i) => imgs.length ? `<div><label class="field-l">Foto ditampilkan</label><select data-f="image" data-i="${i}"><option value="0">— tanpa foto —</option>${imgs.map((im, k) => `<option value="${k + 1}" ${+sc.image === k + 1 ? "selected" : ""}>Foto ${k + 1}${im.note ? ": " + esc(im.note.slice(0, 40)) : ""}</option>`).join("")}</select></div>` : "";
  const R = SH.mode === "revise";
  const ro = SH.opts || {};
  const revPanel = R ? `<div class="revbox">
      <div><label class="field-l">Catatan revisi (arsip saja; ubah adegan langsung)</label><textarea class="t" id="revNote" maxlength="1000" placeholder="Contoh: adegan 2 terlalu kosong, tambahkan lebih banyak detail mesin dan orang bekerja. Warna langit lebih cerah.">${esc(SH.note || "")}</textarea></div>
      <div class="three">
        <div><label class="field-l">Suara</label><select id="revVoice">${PR.voices.filter((v) => v.lang === langOf(ro.voice)).map((v) => `<option value="${v.id}" ${v.id === ro.voice ? "selected" : ""}>${esc(v.label)} · ${v.gender}</option>`).join("")}</select></div>
        <div><label class="field-l">Musik latar</label><select id="revMusic"><option value="">Tanpa musik</option>${PR.music.map((m) => `<option value="${m.id}" ${m.id === ro.music ? "selected" : ""}>${esc(m.name)}</option>`).join("")}</select></div>
        <label class="switch" style="margin:0 0 8px">Subtitle<input type="checkbox" id="revSubs" ${ro.subtitles ? "checked" : ""} /><i></i></label>
      </div>
      <div class="hint" style="margin:0">Centang <b>Gambar ulang</b> pada adegan yang animasinya ingin diubah. Adegan lain memakai animasi lama. Kalau tidak ada yang dicentang tapi catatan diisi, semua adegan digambar ulang. Mengubah teks narasi saja tidak memerlukan gambar ulang.</div>
    </div>` : "";
  $("#shBody").innerHTML = revPanel + `<div class="two"><div><label class="field-l">Judul video</label><input type="text" data-top="title" value="${esc(p.title)}" maxlength="120" /></div><div><label class="field-l">Judul di cover / thumbnail</label><input type="text" data-top="cover_title" value="${esc(p.cover_title)}" maxlength="60" /></div></div>`
    + p.scenes.map((sc, i) => `<div class="scene ${R && sc.redo ? "redo-on" : ""}">
      <div class="scene-h"><div><b>Adegan ${i + 1}</b><span class="meta">${words(sc.narration)} kata · ±${Math.round(estSec(sc.narration))} dtk</span>${R ? (Number.isInteger(sc.src) ? ` <label class="redo ${sc.redo ? "on" : ""}" style="margin-left:10px"><input type="checkbox" data-redo="${i}" ${sc.redo ? "checked" : ""} />🎨 Gambar ulang</label>` : ` <span class="tag rev" style="margin-left:10px">adegan baru</span>`) : ""}</div>
        <div class="tools"><button data-mv="-1" data-i="${i}" title="Naik">↑</button><button data-mv="1" data-i="${i}" title="Turun">↓</button><button data-rm="${i}" title="Hapus adegan">🗑</button></div></div>
      <div><label class="field-l">Narasi (dibacakan)</label><textarea class="t" data-f="narration" data-i="${i}" maxlength="600">${esc(sc.narration)}</textarea></div>
      <div class="two"><div><label class="field-l">Judul caption</label><input type="text" data-f="caption_title" data-i="${i}" value="${esc(sc.caption_title)}" maxlength="60" /></div><div><label class="field-l">Keterangan caption</label><input type="text" data-f="caption_sub" data-i="${i}" value="${esc(sc.caption_sub)}" maxlength="90" /></div></div>
      ${imgSel(sc, i)}
      <details><summary><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 6l6 6-6 6"/></svg>Arahan gambar untuk AI</summary><textarea class="t" style="margin-top:8px" data-f="visual" data-i="${i}" maxlength="1500" placeholder="Kosongkan agar AI menggambar sesuai narasi">${esc(sc.visual)}</textarea></details>
    </div>`).join("")
    + `<button class="add-scene" id="addScene">+ Tambah adegan</button>`;
  paintEst();
}
const paintEst = () => { const tot = SH.plan.scenes.reduce((a, s) => a + estSec(s.narration), 0); $("#shEst").textContent = `${SH.plan.scenes.length} adegan · perkiraan ${Math.round(tot)} detik`; };
function openSheet(id, mode) {
  const j = JOBS.find((x) => x.id === id); if (!j || !j.plan) return;
  const edit = mode !== "view";
  const o = j.options || {};
  SH = { id, mode, edit, plan: JSON.parse(JSON.stringify(j.plan)), images: o.images || [],
    opts: { voice: o.voice, music: o.music === true ? "dokumenter" : o.music || "", subtitles: o.subtitles !== false }, orig: JSON.stringify(j.plan), revLeft: j.revLeft };
  SH.plan.scenes.forEach((sc, i) => { if (!Number.isInteger(sc.src)) sc.src = i; });
  SH.origOpts = JSON.stringify(SH.opts);
  $("#shTitle").textContent = mode === "revise" ? "Revisi video" : edit ? "Periksa naskah" : "Naskah video";
  $("#shSub").textContent = mode === "revise" ? `Gratis · sisa ${j.revLeft} dari ${j.revLimit} revisi untuk video ini. Video lama tetap disimpan.` : edit ? "Ubah teks sesuka Anda, lalu lanjutkan pembuatan video." : (j.title || j.name);
  $("#shFoot").querySelector(".row").style.display = edit ? "" : "none";
  $("#shCancel").style.display = mode === "review" ? "" : "none";
  $("#shGo").textContent = mode === "revise" ? "🔁 Kirim revisi" : "✓ Lanjut buat video";
  $("#sheet").querySelector(".sheet-card").classList.toggle("ro", !edit);
  paintSheet();
  $("#sheet").classList.add("show"); document.body.style.overflow = "hidden";
}
function closeSheet() { $("#sheet").classList.remove("show"); document.body.style.overflow = ""; SH = null; }
$("#shClose").onclick = closeSheet;
$("#sheet").onclick = (e) => { if (e.target.id === "sheet") closeSheet(); };
$("#shBody").addEventListener("input", (e) => {
  const el = e.target; if (!SH) return;
  if (el.id === "revNote") { SH.note = el.value; return; }
  if (el.dataset.f === "visual" && SH.mode === "revise") { const i = +el.dataset.i, sc = SH.plan.scenes[i]; if (!sc.redo && Number.isInteger(sc.src)) { sc.redo = true; const cb = $(`[data-redo="${i}"]`); if (cb) { cb.checked = true; cb.closest(".redo").classList.add("on"); el.closest(".scene").classList.add("redo-on"); } } }
  if (el.dataset.top) SH.plan[el.dataset.top] = el.value;
  else if (el.dataset.f) { SH.plan.scenes[+el.dataset.i][el.dataset.f] = el.dataset.f === "image" ? +el.value : el.value;
    if (el.dataset.f === "narration") { el.closest(".scene").querySelector(".meta").textContent = `${words(el.value)} kata · ±${Math.round(estSec(el.value))} dtk`; paintEst(); } }
});
$("#shBody").addEventListener("change", (e) => {
  const el = e.target; if (!SH) return;
  if (el.dataset.f === "image") SH.plan.scenes[+el.dataset.i].image = +el.value;
  if (el.dataset.redo != null) { const sc = SH.plan.scenes[+el.dataset.redo]; sc.redo = el.checked; el.closest(".redo").classList.toggle("on", el.checked); el.closest(".scene").classList.toggle("redo-on", el.checked); }
  if (el.id === "revVoice") SH.opts.voice = el.value;
  if (el.id === "revMusic") SH.opts.music = el.value;
  if (el.id === "revSubs") SH.opts.subtitles = el.checked;
});
$("#shBody").addEventListener("click", (e) => {
  const sc = SH.plan.scenes;
  const mv = e.target.closest("[data-mv]"), rm = e.target.closest("[data-rm]");
  if (mv) { const i = +mv.dataset.i, k = i + +mv.dataset.mv; if (k < 0 || k >= sc.length) return; [sc[i], sc[k]] = [sc[k], sc[i]]; paintSheet(); }
  if (rm) { if (sc.length <= 1) return toast("Minimal satu adegan"); sc.splice(+rm.dataset.rm, 1); paintSheet(); }
  if (e.target.id === "addScene") { if (sc.length >= 16) return toast("Maksimal 16 adegan"); sc.push({ narration: "", caption_title: "", caption_sub: "", visual: "", ambient: "", hit: "", image: 0 }); paintSheet(); $("#shBody").querySelectorAll("textarea[data-f=narration]")[sc.length - 1].focus(); }
});
$("#shGo").onclick = async () => {
  if (!SH) return;
  if (!SH.plan.scenes.some((s) => s.narration.trim())) return toast("Isi narasi minimal satu adegan");
  if (SH.mode === "revise") {
    const note = (SH.note || "").trim();
    const norm = (p) => JSON.stringify([p.title, p.cover_title, p.scenes.map((x, i) => [Number.isInteger(x.src) ? x.src : i, x.narration, x.caption_title, x.caption_sub, x.visual, +x.image || 0])]);
    const changed = note || SH.plan.scenes.some((s) => s.redo) || norm(SH.plan) !== norm(JSON.parse(SH.orig)) || JSON.stringify(SH.opts) !== SH.origOpts;
    if (!changed) { $("#revNote")?.focus(); return toast("Tulis dulu apa yang ingin diubah, atau ubah naskah/pengaturannya"); }
    if (!confirm(`Kirim revisi? Ini memakai 1 dari ${SH.revLeft} revisi gratis untuk video ini.`)) return;
    $("#shGo").disabled = true;
    try {
      const r = await studioFetch(`/api/jobs/${SH.id}/revise`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ note, plan: SH.plan, options: SH.opts }) });
      const j = await r.json(); if (!r.ok) throw new Error(j.error);
      closeSheet(); toast(`🔁 Revisi sedang dibuat (sisa ${j.left} revisi)`); lastHTML = ""; prevStatus = null; await loadJobs(); document.querySelector(".sec-h").scrollIntoView({ behavior: "smooth" });
    } catch (e) { toast("Gagal: " + e.message); }
    $("#shGo").disabled = false;
    return;
  }
  $("#shGo").disabled = true;
  try {
    const r = await studioFetch(`/api/jobs/${SH.id}/plan`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(SH.plan) });
    const j = await r.json(); if (!r.ok) throw new Error(j.error);
    closeSheet(); toast("✓ Naskah disimpan, video sedang dibuat"); lastHTML = ""; prevStatus = null; await loadJobs();
  } catch (e) { toast("Gagal: " + e.message); }
  $("#shGo").disabled = false;
};
$("#shCancel").onclick = async () => {
  if (!SH || !confirm(cancelMessage())) return;
  await studioFetch(`/api/jobs/${SH.id}`, { method: "DELETE" }); closeSheet(); lastHTML = ""; loadJobs();
};

paintPhotos(); paintLogo();
loadPresets().then(() => { lastHTML = ""; render(); });
loadJobs(); loadQuota();
</script>
</body>
</html>
