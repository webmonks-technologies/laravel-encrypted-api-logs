<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title') - API logs</title>
<style>
:root{color-scheme:light dark;--bg:#f6f7f9;--card:#fff;--text:#1b2430;--soft:#5a6675;--line:#dfe3e8;--link:#1d5fc2;--ok:#17703a;--warn:#8a5300;--bad:#b3261e}
@media (prefers-color-scheme:dark){:root{--bg:#12161c;--card:#1a2029;--text:#e6eaf0;--soft:#a3afbd;--line:#2d3643;--link:#8ab8ff;--ok:#74d199;--warn:#f0b75e;--bad:#ff9a92}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--text);font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:1160px;margin:0 auto;padding:28px 20px 48px}
h1{font-size:24px;line-height:1.25;margin:0 0 18px;overflow-wrap:anywhere}
h2{font-size:17px;margin:0 0 10px}
a{color:var(--link)}
:focus-visible{outline:2px solid var(--link);outline-offset:2px}
.card{background:var(--card);border:1px solid var(--line);border-radius:8px}
form{display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-bottom:16px}
label{display:grid;gap:4px;font-size:13px;color:var(--soft)}
label.grow{flex:1 1 220px}
input,select,button{font:inherit;color:var(--text);background:var(--card);border:1px solid var(--line);border-radius:6px;padding:7px 10px;min-height:38px}
button{background:var(--link);border-color:var(--link);color:var(--card);font-weight:600;cursor:pointer}
.scroll{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums}
th,td{text-align:left;padding:9px 14px;border-bottom:1px solid var(--line);white-space:nowrap}
tr:last-child td{border-bottom:0}
th{font-size:13px;color:var(--soft);font-weight:600}
td.url{white-space:normal;overflow-wrap:anywhere;min-width:260px}
.num{text-align:right}
.ok{color:var(--ok)}.warn{color:var(--warn)}.bad{color:var(--bad)}.ok,.warn,.bad{font-weight:600}
.empty{padding:36px 20px;text-align:center;color:var(--soft)}
nav{display:flex;gap:16px;margin-top:16px}
dl{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin:0 0 18px;padding:16px}
dt{font-size:13px;color:var(--soft)}dd{margin:0;overflow-wrap:anywhere}
.parts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:18px}
.parts section{padding:16px;min-width:0}
h3{font-size:13px;color:var(--soft);margin:14px 0 6px}
pre{margin:0;padding:12px;background:var(--bg);border-radius:6px;overflow:auto;max-height:520px;font:13px/1.55 ui-monospace,Consolas,monospace;white-space:pre-wrap;overflow-wrap:anywhere}
</style>
</head>
<body><main>@yield('content')</main></body>
</html>
