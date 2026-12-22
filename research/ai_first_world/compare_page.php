<?php
// Builds reports/ai_first_world/compare.html: an offline, self-contained bilingual comparison page for the owner.
// It is not part of production. The page shows the same rendered documents the judges saw.
// Usage: php compare_page.php
declare(strict_types=1);
require_once __DIR__ . '/critic.php';
require_once __DIR__ . '/judge.php';

$usage = [];
foreach (file(AF_DIR . '/usage.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    $r = json_decode($l, true);
    $p = explode('/', $r['id']);
    if ($p[0] === 'judge' || count($p) < 3) continue;
    [$k, $arm, $step] = $p;
    if ($arm === 'CD') $arm = preg_match('/^0[67]_/', $step) ? 'D' : 'C';
    $usage[$k][$arm]['calls'] = ($usage[$k][$arm]['calls'] ?? 0) + 1;
    $usage[$k][$arm]['tokens'] = ($usage[$k][$arm]['tokens'] ?? 0) + (int)($r['tokens'] ?? 0);
}

function mdHtml(string $md): string {
    $out = []; $open = false;
    foreach (explode("\n", $md) as $line) {
        if (str_starts_with($line, '- ')) {
            if (!$open) { $out[] = '<ul>'; $open = true; }
            $out[] = '<li>' . htmlspecialchars(substr($line, 2)) . '</li>';
            continue;
        }
        if ($open) { $out[] = '</ul>'; $open = false; }
        if (str_starts_with($line, '## ')) $out[] = '<h4>' . htmlspecialchars(substr($line, 3)) . '</h4>';
        elseif (trim($line) !== '') $out[] = '<p>' . htmlspecialchars($line) . '</p>';
    }
    if ($open) $out[] = '</ul>';
    return implode('', $out);
}

$data = [];
foreach (afScenarios()['scenarios'] as $s) {
    $k = $s['key'];
    $docs = [];
    foreach (afDocs($k) as $arm => $d) $docs[$arm] = mdHtml($d['markdown']);
    $cd = json_decode((string)@file_get_contents(AF_DIR . "/results/$k/CD.json"), true) ?: [];
    $events = array_map(fn($e) => [
        't' => $e['accepted_time'] ?? $e['proposed_time'] ?? null, 'id' => $e['event_id'] ?? '', 'type' => $e['event_type'] ?? '',
        'desc' => $e['description'] ?? '', 'mech' => $e['mechanism'] ?? '', 'caused_by' => $e['caused_by'] ?? [],
    ], $cd['events'] ?? []);
    usort($events, fn($a, $b) => ($a['t'] ?? 0) <=> ($b['t'] ?? 0));
    $pair = json_decode((string)@file_get_contents(AF_DIR . "/results/$k/judge_pair.json"), true)['pair'] ?? [];
    $panel = json_decode((string)@file_get_contents(AF_DIR . "/results/$k/judge_panel.json"), true)['panel'] ?? null;
    $audit = json_decode((string)@file_get_contents(AF_DIR . "/results/$k/judge_audit.json"), true)['audit'] ?? null;
    $data[$k] = [
        'question' => $s['question'], 'split' => $s['split'],
        'docs' => $docs,
        'events' => $events,
        'structural' => array_map(fn($x) => ['t' => $x['t'] ?? null, 'name' => $x['name'] ?? '', 'kind' => $x['kind'] ?? '', 'what' => $x['what_changed'] ?? ''], $cd['structural'] ?? []),
        'assumptions' => [
            'contract' => $cd['contract']['initial_conditions'] ?? [],
            'restated' => $cd['contract']['restated'] ?? '',
            'drivers' => array_map(fn($d) => ($d['name'] ?? $d['id']) . ': ' . json_encode($d['path'] ?? $d['meaning'] ?? ''), $cd['contract']['drivers'] ?? []),
        ],
        'critique' => array_map(fn($i) => ['cat' => $i['category'] ?? '', 'issue' => $i['issue'] ?? '', 'sev' => $i['severity'] ?? ''], $cd['critique']['accepted'] ?? []),
        'audit_contradictions' => array_map(fn($c) => implode(', ', $c['ids'] ?? []) . ': ' . ($c['issue'] ?? ''), $audit['contradictions'] ?? []),
        'rejected' => count($cd['rejected'] ?? []),
        'usage' => $usage[$k] ?? [],
        'judges' => [
            'pair' => array_map(fn($p) => ['pair' => $p['pair'], 'judge' => $p['judge'], 'winner' => $p['winner']], $pair),
            'panel' => $panel ? array_map(fn($x) => $panel['map'][$x], $panel['raw']['ranking']) : null,
        ],
    ];
}

$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$html = <<<'HTML'
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Open World 1.9 — blind comparison</title>
<style>
:root{--bg:#fafaf7;--fg:#1d1d1b;--mut:#6b6b66;--line:#ddd9d0;--card:#fff;--acc:#2f5d8a}
@media (prefers-color-scheme:dark){:root{--bg:#1a1a18;--fg:#ecebe6;--mut:#a09f98;--line:#3a3934;--card:#23231f;--acc:#8fb4dc}}
*{box-sizing:border-box}body{margin:0;font:15px/1.55 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;background:var(--bg);color:var(--fg)}
header{padding:16px 20px;border-bottom:1px solid var(--line);display:flex;flex-wrap:wrap;gap:12px;align-items:center}
header h1{font-size:18px;margin:0 12px 0 0}select,button{font:inherit;padding:6px 10px;border:1px solid var(--line);background:var(--card);color:var(--fg);border-radius:6px}
button.on{background:var(--acc);color:#fff;border-color:var(--acc)}main{padding:16px 20px;max-width:1500px;margin:auto}
.q{font-size:17px;margin:4px 0 14px;direction:ltr;text-align:left}.note{color:var(--mut);font-size:13px}
.cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px}
.doc{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:12px 14px;direction:ltr;text-align:left}
.doc h3{margin:0 0 6px;font-size:16px;display:flex;justify-content:space-between;gap:8px}.doc h4{margin:12px 0 4px;font-size:14px}
.doc ul{margin:0;padding-left:18px}.doc li{margin:3px 0}.doc p{margin:4px 0}
.tabs{display:flex;gap:6px;flex-wrap:wrap;margin:18px 0 10px}.panel{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:12px 14px;direction:ltr;text-align:left}
table{border-collapse:collapse;width:100%}td,th{border-bottom:1px solid var(--line);padding:5px 8px;text-align:left;vertical-align:top;font-size:14px}
.pref{margin:14px 0;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.tag{font-size:12px;color:var(--mut)}
[dir=rtl] .pref,[dir=rtl] header{direction:rtl}
</style></head>
<body><header>
<h1 data-i="title"></h1>
<label><span data-i="scenario"></span> <select id="sc"></select></label>
<button id="blind" class="on" data-i="blindOn"></button>
<button id="lang">فارسی</button>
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
 en:{title:"Open World 1.9 — blind comparison",scenario:"Scenario",blindOn:"Identities hidden",blindOff:"Identities shown",
  intro:"These are the five final documents exactly as the judges saw them, in a fixed shuffled order per scenario. Pick the one you find most useful, then reveal which method produced it. Your choice is stored only in this browser.",
  pick:"Your preference:",tie:"No clear winner",saved:"Saved locally",reveal:"Reveal methods",
  timeline:"Event timeline (C/D)",assumptions:"Assumptions",contradictions:"Contradictions found",usage:"Inference usage",judges:"Model judges",
  t:"Month",ev:"Development",mech:"Mechanism",cause:"Caused by",struct:"New structure",crit:"Independent critique (accepted issues)",aud:"Event-history audit",
  arm:"Method",calls:"Calls",tokens:"Subagent tokens",panel:"Panel ranking (best first)",pairw:"Pairwise winners",
  hidden:"Reveal the methods to see this.",rej:"Validator rejections",
  arms:{A:"A — direct answer",B:"B — Open World 1.8 hybrid",C:"C — AI-first simulation",D:"D — simulation + critique",E:"E — direct answer + 3 self-reviews (same call budget as D)"}},
 fa:{title:"Open World 1.9 — مقایسهٔ کور",scenario:"سناریو",blindOn:"نام روش‌ها پنهان است",blindOff:"نام روش‌ها نمایش داده می‌شود",
  intro:"این پنج سند نهایی دقیقاً همان چیزی است که داورها دیدند، با ترتیبی ثابت و درهم برای هر سناریو. سند مفیدتر را انتخاب کنید و بعد روش‌ها را آشکار کنید. انتخاب شما فقط در همین مرورگر ذخیره می‌شود. متن اسناد انگلیسی است.",
  pick:"انتخاب شما:",tie:"برنده‌ی روشنی نیست",saved:"به‌صورت محلی ذخیره شد",reveal:"آشکار کردن روش‌ها",
  timeline:"خط زمانی رویدادها (C/D)",assumptions:"فرض‌ها",contradictions:"تناقض‌های پیدا شده",usage:"مصرف استنتاج",judges:"داورهای مدلی",
  t:"ماه",ev:"رویداد",mech:"سازوکار",cause:"علت",struct:"ساختار جدید",crit:"نقد مستقل (موارد پذیرفته‌شده)",aud:"ممیزی تاریخچه‌ی رویدادها",
  arm:"روش",calls:"تعداد فراخوانی",tokens:"توکن زیرعامل‌ها",panel:"رتبه‌بندی پنل (بهترین اول)",pairw:"برنده‌های مقایسه‌ی دوتایی",
  hidden:"برای دیدن این بخش، روش‌ها را آشکار کنید.",rej:"رد شده توسط اعتبارسنج",
  arms:{A:"A — پاسخ مستقیم",B:"B — موتور ترکیبی 1.8",C:"C — شبیه‌سازی AI-first",D:"D — شبیه‌سازی + نقد",E:"E — پاسخ مستقیم + سه دور بازبینی (هم‌بودجه با D)"}}
};
let lang="en", blind=true, tab="timeline";
const sc=document.getElementById("sc");
Object.keys(D).forEach(k=>{const o=document.createElement("option");o.value=k;o.textContent=k+(D[k].split==="pilot"?" (pilot)":"");sc.appendChild(o)});
function seeded(k){let h=0;for(const c of k)h=(h*31+c.charCodeAt(0))>>>0;const a=Object.keys(D[k].docs);
 for(let i=a.length-1;i>0;i--){h=(h*1103515245+12345)>>>0;const j=h%(i+1);[a[i],a[j]]=[a[j],a[i]]}return a}
const LET="PQRST";
function esc(s){return String(s??"").replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]))}
function render(){
 const t=T[lang],k=sc.value,s=D[k],order=seeded(k);
 document.documentElement.lang=lang;document.body.dir=lang==="fa"?"rtl":"ltr";
 document.querySelectorAll("[data-i]").forEach(e=>{const key=e.dataset.i;e.textContent=key==="blindOn"?(blind?t.blindOn:t.blindOff):t[key]});
 document.getElementById("blind").classList.toggle("on",blind);
 document.getElementById("lang").textContent=lang==="en"?"فارسی":"English";
 document.getElementById("q").textContent=s.question;
 document.getElementById("cols").innerHTML=order.map((a,i)=>`<div class="doc"><h3><span>${blind?"Document "+LET[i]:esc(t.arms[a])}</span></h3>${s.docs[a]}</div>`).join("");
 const saved=JSON.parse(localStorage.getItem("ow19pref")||"{}");
 const cur=saved[k];
 document.getElementById("pref").innerHTML=`<b>${t.pick}</b>`+order.map((a,i)=>`<button data-a="${a}" class="${cur===a?"on":""}">${blind?LET[i]:a}</button>`).join("")+
  `<button data-a="tie" class="${cur==="tie"?"on":""}">${t.tie}</button>`+(cur?` <span class="tag">${t.saved}${blind?"":" — "+(cur==="tie"?t.tie:esc(t.arms[cur]))}</span>`:"")+
  (blind?` <button id="rv">${t.reveal}</button>`:"");
 document.querySelectorAll("#pref button[data-a]").forEach(b=>b.onclick=()=>{saved[k]=b.dataset.a;localStorage.setItem("ow19pref",JSON.stringify(saved));render()});
 const rv=document.getElementById("rv");if(rv)rv.onclick=()=>{blind=false;render()};
 const tabs=["timeline","assumptions","contradictions","usage","judges"];
 document.getElementById("tabs").innerHTML=tabs.map(x=>`<button data-t="${x}" class="${tab===x?"on":""}">${t[x]}</button>`).join("");
 document.querySelectorAll("#tabs button").forEach(b=>b.onclick=()=>{tab=b.dataset.t;render()});
 let h="";
 if(blind&&(tab==="usage"||tab==="judges"))h=`<p class="note">${t.hidden}</p>`;
 else if(tab==="timeline"){h=`<table><tr><th>${t.t}</th><th>${t.ev}</th><th>${t.mech}</th><th>${t.cause}</th></tr>`+s.events.map(e=>`<tr><td>${e.t??""}</td><td><b>${esc(e.id)}</b> <span class="tag">${esc(e.type)}</span><br>${esc(e.desc)}</td><td>${esc(e.mech)}</td><td>${esc((e.caused_by||[]).join(", "))}</td></tr>`).join("")+"</table>";
  if(s.structural.length)h+=`<h4>${t.struct}</h4><ul>`+s.structural.map(x=>`<li>${t.t} ${x.t??""}: <b>${esc(x.name)}</b> (${esc(x.kind)}) — ${esc(x.what)}</li>`).join("")+"</ul>";
  h+=`<p class="tag">${t.rej}: ${s.rejected}</p>`}
 else if(tab==="assumptions"){h=`<p>${esc(s.assumptions.restated)}</p><ul>`+s.assumptions.contract.map(x=>`<li>${esc(x)}</li>`).join("")+"</ul><ul>"+s.assumptions.drivers.map(x=>`<li class="tag">${esc(x)}</li>`).join("")+"</ul>"}
 else if(tab==="contradictions"){h=`<h4>${t.crit}</h4><ul>`+s.critique.map(c=>`<li><span class="tag">${esc(c.cat)} · ${esc(c.sev)}</span> ${esc(c.issue)}</li>`).join("")+`</ul><h4>${t.aud}</h4><ul>`+s.audit_contradictions.map(c=>`<li>${esc(c)}</li>`).join("")+"</ul>"}
 else if(tab==="usage"){h=`<table><tr><th>${t.arm}</th><th>${t.calls}</th><th>${t.tokens}</th></tr>`+"ABCDE".split("").map(a=>{const u=s.usage[a]||{};return `<tr><td>${esc(t.arms[a])}</td><td>${u.calls??"—"}</td><td>${u.tokens?u.tokens.toLocaleString():"—"}</td></tr>`}).join("")+
  `</table><p class="note">B: 1.8 engine calls + 1 format call (original-question runs were recorded earlier). D's own calls are the critique and revision; D also depends on all of C's calls.</p>`}
 else if(tab==="judges"){h=`<p><b>${t.panel}:</b> ${s.judges.panel?s.judges.panel.join(" › "):"—"}</p><table><tr><th></th><th>judge</th><th>winner</th></tr>`+s.judges.pair.map(p=>`<tr><td>${p.pair}</td><td>${p.judge}</td><td>${p.winner}</td></tr>`).join("")+"</table>"}
 document.getElementById("detail").innerHTML=h;
}
sc.onchange=()=>{blind=true;render()};
document.getElementById("blind").onclick=()=>{blind=!blind;render()};
document.getElementById("lang").onclick=()=>{lang=lang==="en"?"fa":"en";render()};
render();
</script></body></html>
HTML;
$out = dirname(AF_DIR, 2) . '/reports/ai_first_world/compare.html';
file_put_contents($out, str_replace('__DATA__', $json, $html));
echo "wrote $out (" . round(filesize($out) / 1024) . " KB, " . count($data) . " scenarios)\n";
