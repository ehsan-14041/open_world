<?php
// Builds reports/foresight_methods_2_0/compare.html: an offline, self-contained bilingual blind-comparison page for the owner.
// Research only, not production. It shows the same five final documents the judges saw (E0-E4), the critique issues
// each chain addressed, actual call usage, and, once revealed, the model judges' rankings.
// Usage: php compare_page.php
declare(strict_types=1);
require_once __DIR__ . '/judge.php';

$tok = [];
foreach (file(FM_DIR . '/usage.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $r = json_decode($l, true); $tok[$r['id']] = (int)$r['tokens']; }

function fmMdHtml(string $md): string {
    $out = []; $open = false;
    foreach (explode("\n", $md) as $line) {
        if (str_starts_with($line, '- ')) { if (!$open) { $out[] = '<ul>'; $open = true; } $out[] = '<li>' . htmlspecialchars(substr($line, 2)) . '</li>'; continue; }
        if ($open) { $out[] = '</ul>'; $open = false; }
        if (str_starts_with($line, '## ')) $out[] = '<h4>' . htmlspecialchars(substr($line, 3)) . '</h4>';
        elseif (trim($line) !== '') $out[] = '<p>' . htmlspecialchars($line) . '</p>';
    }
    if ($open) $out[] = '</ul>';
    return implode('', $out);
}

$data = [];
foreach (fmScenarios()['scenarios'] as $s) {
    $k = $s['key'];
    $jf = FM_DIR . "/results/$k/judge.json";
    if (!is_file($jf)) continue;                       // only judged scenarios are shown
    $j = json_decode(file_get_contents($jf), true);
    $G = json_decode(file_get_contents(FM_DIR . "/results/$k/G.json"), true);
    $S = json_decode(file_get_contents(FM_DIR . "/results/$k/S.json"), true);
    $docs = []; foreach (fmDocs($k) as $m => $d) $docs[$m] = fmMdHtml($d['markdown']);
    // Actual calls per method: the shared draft (+ length fix and retries) and the chain steps up to that method.
    $base = array_values(array_filter($G['calls'], fn($c) => !preg_match('#/(critique|revise)\d#', $c)));
    $usage = [];
    foreach (['E0' => 0, 'E1' => 1, 'E2' => 2, 'E3' => 3] as $m => $n) {
        $ids = array_merge($base, array_values(array_filter($G['calls'], fn($c) => preg_match('#/(critique|revise)(\d)#', $c, $x) && (int)$x[2] <= $n)));
        $usage[$m] = ['calls' => count($ids), 'tokens' => array_sum(array_map(fn($c) => $tok[$c] ?? 0, $ids))];
    }
    $ids = array_merge($base, array_values(array_filter($S['calls'], fn($c) => preg_match('#/S/#', $c))));
    $usage['E4'] = ['calls' => count($ids), 'tokens' => array_sum(array_map(fn($c) => $tok[$c] ?? 0, $ids))];
    $issues = fn($chain) => array_map(fn($r) => ['round' => $r['round'], 'focus' => $r['focus'], 'issues' => array_map(fn($i) => $i['issue'] ?? '', $r['issues'] ?? [])], $chain['rounds'] ?? []);
    $data[$k] = [
        'question' => $s['question'], 'split' => $s['split'] ?? '',
        'docs' => $docs, 'words' => array_map(fn($d) => $d['words'], fmDocs($k)),
        'critiques' => ['G' => $issues($G), 'S' => $issues($S)],
        'usage' => $usage,
        'judges' => array_map(fn($p) => ['rank' => $p['rank'], 'mean' => array_map(fn($sc) => round(array_sum($sc) / count($sc), 2), $p['scores']), 'model' => $p['model']], $j['panels']),
    ];
}

$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$html = <<<'HTML'
<!DOCTYPE html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Open World 2.0 — blind comparison of reasoning methods</title>
<style>
:root{--bg:#fafaf7;--fg:#1d1d1b;--mut:#6b6b66;--line:#ddd9d0;--card:#fff;--acc:#2f6d5a}
@media (prefers-color-scheme:dark){:root{--bg:#1a1a18;--fg:#ecebe6;--mut:#a09f98;--line:#3a3934;--card:#23231f;--acc:#7cc9b0}}
*{box-sizing:border-box}body{margin:0;font:15px/1.6 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;background:var(--bg);color:var(--fg)}
header{padding:14px 18px;border-bottom:1px solid var(--line);display:flex;flex-wrap:wrap;gap:10px;align-items:center}
header h1{font-size:17px;margin:0 10px 0 0}select,button{font:inherit;padding:6px 10px;border:1px solid var(--line);background:var(--card);color:var(--fg);border-radius:6px;cursor:pointer}
button.on{background:var(--acc);color:#fff;border-color:var(--acc)}main{padding:14px 18px;max-width:1600px;margin:auto}
.q{font-size:16px;margin:4px 0 12px;direction:ltr;text-align:left}.note{color:var(--mut);font-size:13px}
.cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:12px}
.doc{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:10px 12px;direction:ltr;text-align:left;max-height:80vh;overflow:auto}
.doc h3{margin:0 0 6px;font-size:15px;position:sticky;top:-10px;background:var(--card);padding:4px 0}.doc h4{margin:10px 0 3px;font-size:13px}
.doc ul{margin:0;padding-left:18px}.doc li,.doc p{margin:3px 0;font-size:14px}
.tabs{display:flex;gap:6px;flex-wrap:wrap;margin:16px 0 8px}.panel{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:12px 14px;direction:ltr;text-align:left;overflow:auto}
table{border-collapse:collapse;width:100%}td,th{border-bottom:1px solid var(--line);padding:5px 8px;text-align:left;vertical-align:top;font-size:14px}
.pref{margin:12px 0;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.tag{font-size:12px;color:var(--mut)}
</style></head>
<body><header>
<h1 data-i="title"></h1>
<label><span data-i="scenario"></span> <select id="sc"></select></label>
<button id="blind" class="on"></button>
<button id="lang">English</button>
</header>
<main>
<div class="q" id="q"></div>
<p class="note" data-i="intro"></p>
<div class="cols" id="cols"></div>
<div class="pref" id="pref"></div>
<div class="tabs" id="tabs"></div>
<div class="panel" id="detail"></div>
</main>
<script>
const D = __DATA__;
const T = {
 en:{title:"Open World 2.0 — blind comparison of reasoning methods",scenario:"Scenario",blindOn:"Methods hidden",blindOff:"Methods shown",
  intro:"Five final reports for the same question, each 900-1100 words, in a fixed shuffled order. Read them, pick the most useful one, then reveal the methods. Your choice is stored only in this browser (export below). Report text is English.",
  pick:"Your preference:",tie:"No clear winner",saved:"Saved locally",reveal:"Reveal methods",export:"Export my choices (JSON)",
  critiques:"Critique issues",usage:"Inference usage",judges:"Model judges",hidden:"Reveal the methods to see this.",
  method:"Method",calls:"Calls (actual)",tokens:"Subagent tokens",words:"Words",rank:"Rank",mean:"Mean of 15 criteria",
  chainG:"General critique chain (E1-E3)",chainS:"Specialised critics (E4: causal, discovery, counterforces)",round:"Round",
  arms:{E0:"E0 — direct answer",E1:"E1 — 1 general critique",E2:"E2 — 2 general critiques",E3:"E3 — 3 general critiques",E4:"E4 — 3 specialised critics"}},
 fa:{title:"Open World 2.0 — مقایسهٔ کور روش‌های استدلال",scenario:"سناریو",blindOn:"نام روش‌ها پنهان است",blindOff:"نام روش‌ها نمایش داده می‌شود",
  intro:"پنج گزارش نهایی برای یک سؤال، هر کدام ۹۰۰ تا ۱۱۰۰ کلمه، با ترتیبی ثابت و درهم. بخوان، مفیدترین را انتخاب کن و بعد روش‌ها را آشکار کن. انتخاب تو فقط در همین مرورگر ذخیره می‌شود (پایین صفحه قابل خروجی است). متن گزارش‌ها انگلیسی است.",
  pick:"انتخاب تو:",tie:"برندهٔ روشنی نیست",saved:"به‌صورت محلی ذخیره شد",reveal:"آشکار کردن روش‌ها",export:"خروجی انتخاب‌های من (JSON)",
  critiques:"ایرادهای نقد",usage:"مصرف استنتاج",judges:"داورهای مدلی",hidden:"برای دیدن این بخش، روش‌ها را آشکار کن.",
  method:"روش",calls:"فراخوانی (واقعی)",tokens:"توکن زیرعامل‌ها",words:"کلمه",rank:"رتبه",mean:"میانگین ۱۵ معیار",
  chainG:"زنجیرهٔ نقد عمومی (E1 تا E3)",chainS:"منتقدان تخصصی (E4: علّی، کشف پیامد، نیروهای مخالف)",round:"دور",
  arms:{E0:"E0 — پاسخ مستقیم",E1:"E1 — یک نقد عمومی",E2:"E2 — دو نقد عمومی",E3:"E3 — سه نقد عمومی",E4:"E4 — سه منتقد تخصصی"}}
};
let lang="fa", blind=true, tab="critiques";
const sc=document.getElementById("sc");
Object.keys(D).forEach(k=>{const o=document.createElement("option");o.value=k;o.textContent=k+(D[k].split?" ("+D[k].split+")":"");sc.appendChild(o)});
function seeded(k){let h=7;for(const c of "human:"+k)h=(h*31+c.charCodeAt(0))>>>0;const a=Object.keys(D[k].docs);
 for(let i=a.length-1;i>0;i--){h=(h*1103515245+12345)>>>0;const j=h%(i+1);[a[i],a[j]]=[a[j],a[i]]}return a}
const LET="VWXYZ";
function esc(s){return String(s??"").replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]))}
function render(){
 const t=T[lang],k=sc.value,s=D[k],order=seeded(k);
 document.documentElement.lang=lang;document.documentElement.dir=lang==="fa"?"rtl":"ltr";
 document.querySelectorAll("[data-i]").forEach(e=>e.textContent=t[e.dataset.i]);
 const bb=document.getElementById("blind");bb.textContent=blind?t.blindOn:t.blindOff;bb.classList.toggle("on",blind);
 document.getElementById("lang").textContent=lang==="en"?"فارسی":"English";
 document.getElementById("q").textContent=s.question;
 document.getElementById("cols").innerHTML=order.map((m,i)=>`<div class="doc"><h3>${blind?"Report "+LET[i]:esc(t.arms[m])} <span class="tag">${s.words[m]} w</span></h3>${s.docs[m]}</div>`).join("");
 const saved=JSON.parse(localStorage.getItem("ow20pref")||"{}"),cur=saved[k];
 document.getElementById("pref").innerHTML=`<b>${t.pick}</b>`+order.map((m,i)=>`<button data-a="${m}" class="${cur===m?"on":""}">${blind?LET[i]:m}</button>`).join("")+
  `<button data-a="tie" class="${cur==="tie"?"on":""}">${t.tie}</button>`+(cur?` <span class="tag">${t.saved}${blind?"":" — "+(cur==="tie"?t.tie:esc(t.arms[cur]))}</span>`:"")+
  (blind?` <button id="rv">${t.reveal}</button>`:"")+` <button id="ex">${t.export}</button>`;
 document.querySelectorAll("#pref button[data-a]").forEach(b=>b.onclick=()=>{saved[k]=b.dataset.a;localStorage.setItem("ow20pref",JSON.stringify(saved));render()});
 const rv=document.getElementById("rv");if(rv)rv.onclick=()=>{blind=false;render()};
 document.getElementById("ex").onclick=()=>{const a=document.createElement("a");a.href=URL.createObjectURL(new Blob([JSON.stringify({page:"foresight_methods_2_0",choices:saved},null,1)],{type:"application/json"}));a.download="owner_blind_choices.json";a.click()};
 const tabs=["critiques","usage","judges"];
 document.getElementById("tabs").innerHTML=tabs.map(x=>`<button data-t="${x}" class="${tab===x?"on":""}">${t[x]}</button>`).join("");
 document.querySelectorAll("#tabs button").forEach(b=>b.onclick=()=>{tab=b.dataset.t;render()});
 let h="";
 if(blind)h=`<p class="note">${t.hidden}</p>`;
 else if(tab==="critiques"){for(const [c,lab] of [["G",t.chainG],["S",t.chainS]]){h+=`<h4>${lab}</h4>`+s.critiques[c].map(r=>`<p><b>${t.round} ${r.round}</b> <span class="tag">${esc(r.focus)}</span></p><ul>`+r.issues.map(i=>`<li>${esc(i)}</li>`).join("")+"</ul>").join("")}}
 else if(tab==="usage"){h=`<table><tr><th>${t.method}</th><th>${t.calls}</th><th>${t.tokens}</th><th>${t.words}</th></tr>`+Object.keys(s.usage).map(m=>`<tr><td>${esc(t.arms[m])}</td><td>${s.usage[m].calls}</td><td>${s.usage[m].tokens.toLocaleString()}</td><td>${s.words[m]}</td></tr>`).join("")+`</table><p class="note">E1-E3 and E4 share the E0 draft (nested design). Calls include length fixes and format retries.</p>`}
 else if(tab==="judges"){const ms=Object.keys(s.docs).sort();h=`<table><tr><th>judge</th>`+ms.map(m=>`<th>${m}</th>`).join("")+"</tr>"+Object.entries(s.judges).map(([j,p])=>`<tr><td>${esc(j)}<br><span class="tag">${esc(p.model)}</span></td>`+ms.map(m=>`<td>${t.rank} ${p.rank[m]}<br><span class="tag">${p.mean[m]}</span></td>`).join("")+"</tr>").join("")+`</table><p class="note">${t.mean}. Model preference is not forecast accuracy.</p>`}
 document.getElementById("detail").innerHTML=h;
}
sc.onchange=()=>{blind=true;render()};
document.getElementById("blind").onclick=()=>{blind=!blind;render()};
document.getElementById("lang").onclick=()=>{lang=lang==="en"?"fa":"en";render()};
render();
</script></body></html>
HTML;
$out = dirname(FM_DIR, 2) . '/reports/foresight_methods_2_0/compare.html';
file_put_contents($out, str_replace('__DATA__', $json, $html));
echo "wrote $out (" . round(filesize($out) / 1024) . " KB, " . count($data) . " scenarios)\n";
