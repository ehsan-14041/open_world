'use strict';
// Open World 2.0 · Living Foresight UI. Persian-first, bilingual, mobile-first. Uses the shared api()/t()/esc() helpers.
// Every model call is announced before it happens; nothing paid runs without an explicit click and confirmation.
let lf={p:null,tab:'report',list:null,archived:false,explain:{},cmp:null,perf:null,graphSel:null};
const LF_SECTIONS={executive:['الف. پاسخ اجرایی','A. Executive answer'],situation:['ب. وضعیت کنونی','B. Current situation'],drivers:['ج. پیشران‌های اصلی','C. Primary drivers'],direct:['د. پیامدهای مستقیم','D. Direct consequences'],indirect:['ه. پیامدهای غیرمستقیم','E. Indirect consequences'],cross_industry:['و. اثرات میان‌صنعتی','F. Cross-industry effects'],winners_losers:['ز. برندگان و بازندگان','G. Winners and losers'],counterforces:['ح. نیروهای مخالف','H. Counterforces'],futures:['ط. آینده‌های بدیل','I. Alternative futures'],timeline:['ی. خط زمانی','J. Timeline'],opportunities:['ک. فرصت‌های راهبردی','K. Strategic opportunities'],risks:['ل. ریسک‌ها','L. Risks'],uncertainties:['م. عدم‌قطعیت‌های کلیدی','M. Key uncertainties'],indicators:['ن. نشانه‌های قابل پایش','N. Indicators'],actions:['س. اقدام‌های عملی','O. Practical actions'],invalidation:['ع. شرایط ابطال','P. Invalidation conditions']};
const LF_STATUS={DRAFT:['پیش‌نویس','Draft'],ANALYZING:['در حال تحلیل','Analyzing'],ACTIVE:['فعال','Active'],NEEDS_REVIEW:['نیازمند بازبینی','Needs review'],UPDATED:['به‌روزشده','Updated'],ARCHIVED:['بایگانی','Archived'],FAILED:['ناموفق','Failed'],
 USER_PROVIDED:['ارائه‌شده توسط کاربر','User provided'],SUPPORTED:['پشتیبانی‌شده','Supported'],PARTIALLY_SUPPORTED:['تا حدی پشتیبانی‌شده','Partly supported'],UNVERIFIED:['تأییدنشده','Unverified'],CHALLENGED:['زیر سؤال','Challenged'],INVALIDATED:['باطل‌شده','Invalidated'],SUPERSEDED:['جایگزین‌شده','Superseded'],
 OPEN:['باز','Open'],UNDER_REVIEW:['در بررسی','Under review'],RESOLVED_TRUE:['درست درآمد','Resolved true'],RESOLVED_FALSE:['نادرست درآمد','Resolved false'],PARTIALLY_RESOLVED:['تا حدی','Partial'],UNRESOLVABLE:['غیرقابل‌داوری','Unresolvable'],EXPIRED:['منقضی','Expired'],PENDING_REVIEW:['منتظر بررسی','Pending review'],
 NO_MATERIAL_CHANGE:['بدون تغییر مهم','No material change'],SUPPORTING_EVIDENCE:['شاهد تقویت‌کننده','Supporting evidence'],WEAKENING_EVIDENCE:['شاهد تضعیف‌کننده','Weakening evidence'],CONTRADICTION:['تناقض','Contradiction'],STRUCTURAL_CHANGE:['تغییر ساختاری','Structural change'],NEW_OPPORTUNITY:['فرصت تازه','New opportunity'],NEW_RISK:['ریسک تازه','New risk']};
const LF_STAGE={interpret:['درک سؤال','Understanding the question'],context:['بررسی اطلاعات','Checking information'],analysis:['تحلیل اولیه','Initial analysis'],'critique:discovery':['بررسی پیامدها','Exploring consequences'],'critique:general':['نقد فرضیات','Challenging assumptions'],'critique:causal':['نقد فرضیات','Challenging assumptions'],'critique:counter':['نقد فرضیات','Challenging assumptions'],'critique:evidence':['بررسی اطلاعات','Checking evidence'],revise:['بازنویسی بر پایهٔ نقد','Revising'],extract:['کشف فرصت‌ها','Discovering opportunities'],done:['آماده‌سازی گزارش','Preparing the report']};
const LF_MODES={quick:['سریع','Quick'],standard:['استاندارد','Standard'],deep:['عمیق','Deep'],evidence:['مبتنی بر شواهد','Evidence-based']};
const LF_TABS=[['report','گزارش','Report'],['graph','پیامدها','Consequences'],['opps','فرصت‌ها','Opportunities'],['assumptions','فرضیات','Assumptions'],['evidence','شواهد','Evidence'],['forecasts','پیش‌بینی‌ها','Forecasts'],['decisions','تصمیم‌ها','Decisions'],['changes','تغییرات','Changes'],['versions','نسخه‌ها','Versions']];
const lfBc=x=>String(x||'').replace(/^\s*(because|since|زیرا|چون)\s*[:،,]?\s*/i,'').trim();
const lfL=pair=>pair?(en?pair[1]:pair[0]):'';
const lfChip=s=>'<span class="lf-chip lf-'+esc(String(s).toLowerCase())+'">'+esc(lfL(LF_STATUS[s])||s)+'</span>';
const lfDate=ts=>ts?new Date(ts*1000).toLocaleDateString(en?'en-GB':'fa-IR'):'—';
const lfTA=(id,ph,v='',rows=3)=>`<textarea id="${id}" rows="${rows}" placeholder="${esc(ph)}" maxlength="3000">${esc(v)}</textarea>`;
const lfIn=(id,ph,v='',type='text')=>`<input id="${id}" type="${type}" placeholder="${esc(ph)}" value="${esc(v)}" maxlength="800" autocomplete="off">`;
const lfVal=id=>($(id)?.value||'').trim();
const lfOpt=(id,pairs,v)=>`<select id="${id}">${pairs.map(([k,l])=>`<option value="${esc(k)}" ${k===v?'selected':''}>${esc(l)}</option>`).join('')}</select>`;

function lfTheme(){document.documentElement.dataset.theme=localStorage.getItem('ow-theme')||'light'}
lfTheme();
/** Paid actions are confirmed with the exact call count. */
function lfConfirmPaid(calls,what){return confirm(t(`این کار «${what}» حدود ${calls} فراخوانی مدل مصرف می‌کند و از سهمیهٔ روزانه کم می‌شود. ادامه می‌دهی؟`,`"${what}" uses about ${calls} model call(s) from the daily budget. Continue?`))}

async function lfHome(){
 home=await api('home');if(!home)return;
 view='lf';layout();lf.p=null;
 lf.list=await api('research_list',lf.archived?{status:'ARCHIVED'}:{});
 const ex=[t('اگر هزینهٔ تولید نرم‌افزار در ۳ سال ۹۰٪ کم شود چه می‌شود؟','What happens if software costs fall 90% in 3 years?'),t('اگر عامل‌های هوشمند کارهای اداری کسب‌وکارهای کوچک را انجام دهند چه می‌شود؟','What if small businesses get autonomous admin agents?'),t('اگر آب در یک منطقهٔ کشاورزی یک‌سوم کم شود چه می‌شود؟','What if water declines by a third in a farming region?')];
 app.innerHTML='<div class="lf">'
 +'<section class="lf-hero"><span class="tag">OPEN WORLD 2.0 · '+t('آینده‌نگاری زنده','Living Foresight')+'</span><h1>'+t('آیندهٔ چه چیزی را می‌خواهی بررسی کنی؟','What future do you want to explore?')+'</h1>'
 +lfTA('lfQ',t('سؤالت را بنویس؛ هر تغییری که می‌خواهی پیامدهایش را بفهمی.','Describe the change whose consequences you want to understand.'),sessionStorage.getItem('lf-q')||'',3)
 +'<div class="lf-examples">'+ex.map((x,i)=>`<button class="lf-ghost" data-do="lfExample:${i}">${esc(x)}</button>`).join('')+'</div>'
 +'<details class="lf-more"><summary>'+t('جزئیات اختیاری','Optional details')+'</summary><div class="lf-grid">'+lfIn('lfIndustry',t('صنعت','Industry'))+lfIn('lfGeo',t('جغرافیا','Geography'))+lfIn('lfHorizon',t('افق زمانی (مثلاً ۵ سال)','Horizon (e.g. 5 years)'))+lfTA('lfAssume',t('فرض‌های خودت، هر خط یک فرض','Your assumptions, one per line'),'',2)+'</div></details>'
 +'<div class="row">'+btn('lfCreate',t('ساخت پروژهٔ پژوهشی (رایگان)','Create research project (free)'),'primary')+btn('lfDemo',t('نمونهٔ آفلاین','Offline demo'))+'</div>'
 +'<p class="lf-muted">'+t('ساخت پروژه هزینه‌ای ندارد. پیش از هر فراخوانی مدل، تعداد دقیق فراخوانی‌ها نمایش داده می‌شود.','Creating a project is free. Before any model call you see exactly how many calls it will use.')+'</p></section>'
 +'<section><div class="spread"><h2>'+(lf.archived?t('بایگانی','Archive'):t('پژوهش‌های من','My research'))+'</h2>'+btn('lfArchived',lf.archived?t('پروژه‌های فعال','Active projects'):t('بایگانی','Archive'),'lf-ghost')+'</div>'
 +(lf.list.projects.length?'<div class="lf-cards">'+lf.list.projects.map(p=>`<button class="lf-card" data-do="lfOpen:${p.id}"><b>${esc(p.title)}</b><span>${lfChip(p.status)} <small>${lfL(LF_MODES[p.mode])} · ${lfDate(p.updated)}</small></span></button>`).join('')+'</div>'
  :'<p class="lf-muted">'+t('هنوز پروژه‌ای نداری. یک سؤال بنویس یا نمونهٔ آفلاین را باز کن.','No projects yet. Ask a question or open the offline demo.')+'</p>')
 +'</section><p class="lf-muted lf-legacy">'+t('ابزارهای قبلی (شبیه‌سازی هیبرید، آزمایشگاه، داستان) هنوز در دسترس‌اند: ','Earlier tools (hybrid simulation, lab, stories) remain available: ')+btn('home',t('جهان‌ها و شبیه‌سازها','Worlds and simulators'),'lf-ghost')+'</p></div>';
 scrollTo(0,0);
}

async function lfOpen(id,keepTab){lf.p=await api('research_get',{project:id});if(!keepTab){lf.tab='report';lf.explain={};lf.cmp=null}view='lf';lfRender();if(lf.p.job&&lf.p.job.status==='running')lfLoop()}

function lfProgress(job){
 const st=job.stages||[],done=job.status==='done'?st.length:job.stage;
 const steps=['context',...st,'done'];
 return '<ol class="lf-steps">'+steps.map((s,i)=>{const k=i===0?'ok':i-1<done?'ok':(i-1===done&&job.status==='running'?'now':(job.status==='failed'&&i-1===done?'bad':''));return `<li class="${k}">${esc(lfL(LF_STAGE[s]||[s,s]))}</li>`}).join('')+'</ol>'
  +'<p class="lf-muted">'+t('فراخوانی‌ها: ','Calls: ')+'<bdi>'+job.calls_used+' / '+job.calls_max+'</bdi>'+(job.error?' · <span class="lf-bad">'+esc(job.error)+'</span>':'')+'</p>';
}

function lfRender(){
 const p=lf.p;if(!p)return lfHome();
 const v=p.report,running=p.job&&['running','failed'].includes(p.job.status)&&p.job.status!=='done';
 let h='<div class="lf"><div class="row lf-top">'+btn('lfHome',t('← پژوهش‌ها','← Research'),'lf-ghost')+'<span class="lf-sp"></span>'+lfChip(p.status)+(v?'<span class="tag">'+t('نسخهٔ ','Version ')+v.n+'</span>':'')+'</div>'
 +'<h1 class="lf-title">'+esc(p.title)+'</h1><p class="lf-q">'+esc(p.question)+'</p>'
 +'<p class="lf-meta">'+[p.industry,p.geography,p.horizon].filter(Boolean).map(esc).join(' · ')+'</p>';
 if(v&&v.extras&&v.extras.demo)h+='<p class="lf-warn">'+t('این پروژهٔ نمایشی است: متن نمونه است و هیچ مدلی فراخوانی نشده است.','Demo project: sample text, no model was called.')+'</p>';
 if(running)h+=panel('<h2>'+t('پیشرفت تحلیل','Analysis progress')+'</h2>'+lfProgress(p.job)+(p.job.status==='failed'?btn('lfContinue',t('ادامه از همان مرحله','Resume from this stage'),'primary'):'<p class="lf-muted">'+t('هر مرحله جداگانه ذخیره می‌شود؛ اگر صفحه بسته شود، کار از دست نمی‌رود.','Each stage is saved; closing the page loses nothing.')+'</p>'+btn('lfContinue',t('ادامه','Continue'))));
 h+='<div class="row lf-actions">'+(running?'':btn('lfPreview',v?t('تحلیل دوباره…','Re-analyse…'):t('شروع تحلیل…','Start analysis…'),'primary'))
  +(p.interpretation?'':btn('lfInterpret',t('درک سؤال (۱ فراخوانی)','Interpret question (1 call)')))
  +btn('lfExport:html',t('چاپ / PDF','Print / PDF'))+btn('lfExport:markdown','Markdown')+btn('lfExport:json','JSON')+btn('lfDuplicate',t('کپی','Duplicate'))
  +btn('lfArchive',p.status==='ARCHIVED'?t('بازگردانی','Restore'):t('بایگانی','Archive'))+btn('lfTheme',t('تم روشن/تیره','Light/dark'),'lf-ghost')+'</div>';
 h+='<div id="lfPreviewBox"></div>';
 if(p.interpretation)h+=detail(t('برداشت از سؤال','How the question was read'),'<p>'+esc(p.interpretation.restated)+'</p>'+(p.interpretation.scope?'<p class="lf-muted">'+esc(p.interpretation.scope)+'</p>':'')+(p.interpretation.follow_up||[]).map(f=>'<p>❓ '+esc(f.question)+' <small class="lf-muted">'+esc(f.why_material)+'</small></p>').join(''));
 h+='<nav class="lf-tabs" role="tablist">'+LF_TABS.map(([k,fa,e])=>`<button role="tab" aria-selected="${lf.tab===k}" class="${lf.tab===k?'on':''}" data-do="lfTab:${k}">${en?e:fa}${k==='evidence'&&p.counts.evidence?' <bdi>'+p.counts.evidence+'</bdi>':''}${k==='forecasts'&&p.counts.forecasts?' <bdi>'+p.counts.forecasts+'</bdi>':''}</button>`).join('')+'</nav><div id="lfBody"></div></div>';
 app.innerHTML=h;lfTabRender();
}

async function lfTabRender(){
 const p=lf.p,v=p.report,el=$('lfBody');if(!el)return;
 const none='<p class="lf-muted">'+t('هنوز تحلیلی اجرا نشده است. «شروع تحلیل» را بزن تا تعداد فراخوانی‌ها را ببینی.','No analysis yet. Use "Start analysis" to see the call count first.')+'</p>';
 switch(lf.tab){
 case 'report':{
  if(!v||!v.report){el.innerHTML=none;return}
  const r=v.report;
  el.innerHTML='<p class="lf-note">'+t('این تحلیل سناریویی شرطی است، نه پیش‌بینی تأییدشده. ادعاها استنتاج مدل‌اند مگر آنکه به شاهد ثبت‌شده ارجاع دهند.','A conditional analysis, not a verified forecast. Claims are model inference unless they cite stored evidence.')+'</p>'
  +Object.entries(LF_SECTIONS).map(([k,title])=>{const items=k==='executive'?[r.executive]:(r[k]||[]);
   return '<section class="lf-sec" id="sec-'+k+'"><h2>'+esc(lfL(title))+'</h2>'+items.map((it,i)=>lfClaim(k,i,it)).join('')+'</section>'}).join('')
  +'<p class="lf-muted">'+t('مصرف این نسخه: ','This version used: ')+'<bdi>'+(v.usage.calls||0)+'</bdi> '+t('فراخوانی','calls')+(v.usage.est_tokens?' · ~<bdi>'+v.usage.est_tokens+'</bdi> '+t('توکن (تخمینی)','tokens (estimated)'):'')+(v.usage.model?' · <bdi>'+esc(v.usage.model)+'</bdi>':'')+'</p>';
  return}
 case 'graph':{
  if(!v){el.innerHTML=none;return}
  const g=await api('research_consequences',{project:p.id});
  el.innerHTML=lfGraph(g)+(g.value_migration.length?panel('<h2>'+t('جابه‌جایی ارزش','Value migration')+'</h2>'+g.value_migration.map(x=>'<p><b>'+esc(x.from)+'</b> → <b>'+esc(x.to)+'</b><br><small class="lf-muted">'+esc(x.why)+'</small></p>').join('')):'');return}
 case 'opps':{
  const ops=v?(v.extras.opportunities||[]):[];
  el.innerHTML=panel('<h2>'+t('کشف فرصت با محدودیت‌های تو','Discover opportunities under your constraints')+'</h2>'+lfTA('lfCons',t('مهارت، بودجه، جغرافیا، زمان… (مثلاً: تیم دو نفره، بودجهٔ کم، تهران)','Skills, budget, geography, time… (e.g. two-person team, small budget)'),'',2)+btn('lfDiscover',t('چه چیزی می‌توانم بسازم؟ (۱ فراخوانی)','What can I build? (1 call)'),'primary'))
  +(ops.length?'<div class="lf-opps">'+ops.map((o,i)=>'<article class="panel lf-opp"><label class="lf-pick"><input type="checkbox" class="lfOppPick" value="'+i+'"> '+t('مقایسه','Compare')+'</label><h3>'+esc(o.title)+'</h3>'
   +[['problem','مسئله','Problem'],['beneficiary','ذی‌نفع','Beneficiary'],['mechanism','سازوکار','Mechanism'],['why_now','چرا اکنون','Why now'],['conditions','شرایط لازم','Conditions'],['substitutes','جایگزین‌ها و رقبا','Substitutes'],['capabilities','توانمندی لازم','Capabilities'],['first_experiment','نخستین آزمایش','First experiment'],['risks','ریسک‌ها','Risks'],['invalidation','شرط ابطال','Invalidation'],['horizon','افق','Horizon']].filter(([f])=>o[f]).map(([f,fa,e])=>'<p><b>'+(en?e:fa)+':</b> '+esc(o[f])+'</p>').join('')
   +btn('lfExperiment:'+i,t('تبدیل به آزمایش و پیگیری','Turn into a tracked experiment'))+'</article>').join('')+'</div>'+btn('lfOppCompare',t('مقایسهٔ انتخاب‌شده‌ها','Compare selected'))+'<div id="lfOppCmp"></div>'
   :'<p class="lf-muted">'+t('هنوز فرصتی ثبت نشده است.','No opportunities yet.')+'</p>')
  +'<p class="lf-muted">'+t('عدد بازار یا امتیاز کلی ساخته نمی‌شود؛ فیلدها را با محدودیت‌های خودت مقایسه کن.','No market sizes or aggregate scores are produced; compare the fields against your own constraints.')+'</p>';return}
 case 'assumptions':{
  el.innerHTML=panel('<h2>'+t('ثبت فرض','Add an assumption')+'</h2>'+lfIn('lfNewA',t('فرضی که تحلیل باید رعایت کند','An assumption the analysis must respect'))+btn('lfAddA',t('افزودن','Add')))
  +p.assumptions.map(a=>'<article class="panel lf-row"><div><p>'+esc(a.text)+'</p><small>'+lfChip(a.status)+' · '+(a.origin==='model'?t('پیشنهاد مدل','proposed by model'):t('کاربر','user'))+(a.note?' · '+esc(a.note):'')+'</small></div>'
   +(['SUPERSEDED','INVALIDATED'].includes(a.status)?'':'<div class="row">'+lfOpt('lfAs-'+a.id,['USER_PROVIDED','SUPPORTED','PARTIALLY_SUPPORTED','UNVERIFIED','CHALLENGED'].map(s=>[s,lfL(LF_STATUS[s])]),a.status)+btn('lfSetA:'+a.id,t('ثبت','Set'))+btn('lfWrong:'+a.id,t('اگر اشتباه باشد چه؟','What if wrong?'))+'</div>')+'</article>').join('');return}
 case 'evidence':{
  const [ev,cf]=await Promise.all([api('evidence_list',{project:p.id}),api('evidence_conflicts',{project:p.id})]);
  el.innerHTML=panel('<h2>'+t('افزودن شاهد','Add evidence')+'</h2><div class="lf-grid">'+lfOpt('lfEk',['observation','official','research','news','expert','user','model_inference','hypothetical'].map(k=>[k,k]),'news')+lfIn('lfEt',t('عنوان','Title'))+lfIn('lfEs',t('منبع','Source'))+lfIn('lfEu','https://…','','url')+lfIn('lfEp',t('تاریخ انتشار (2026-12-01)','Published (2026-12-01)'))+'</div>'+lfTA('lfEc',t('متن یا خلاصه','Text or summary'))+btn('lfAddE',t('ثبت شاهد','Add evidence'),'primary'))
  +detail(t('ورود دسته‌ای (JSON یا CSV)','Bulk import (JSON or CSV)'),lfOpt('lfImpF',[['csv','CSV'],['json','JSON']],'csv')+lfTA('lfImp','title,content,source,url,published,kind','',5)+btn('lfImport',t('ورود','Import'))+'<p class="lf-muted">'+t('متن واردشده دادهٔ تأییدنشده است و هرگز به‌عنوان دستور اجرا نمی‌شود.','Imported text is unverified data and is never executed as instructions.')+'</p>')
  +(cf.length?panel('<h2>'+t('تعارض‌ها','Conflicts')+'</h2>'+cf.map(c=>'<p>'+lfChip(c.status==='open'?'CONTRADICTION':'SUPPORTED')+' '+esc(c.a_title)+' ⟷ '+esc(c.b_title)+' <small class="lf-muted">'+esc(c.origin)+(c.note?' · '+esc(c.note):'')+'</small> '+(c.status==='open'?btn('lfResolveC:'+c.id,t('حل شد','Resolved'),'lf-ghost'):'')+'</p>').join('')):'')
  +(ev.evidence.length?ev.evidence.map(e=>'<article class="panel lf-row"><div><b>'+esc(e.title)+'</b> <small class="lf-muted">'+esc(e.kind)+' · '+esc(e.source||'?')+(e.published?' · '+esc(e.published):'')+'</small><p class="lf-clip">'+esc(e.content)+'</p>'+(e.url?'<small><a href="'+esc(e.url)+'" rel="noopener noreferrer nofollow" target="_blank">'+esc(e.url)+'</a></small>':'')+'</div><div>'+(e.verified?'<span class="lf-chip lf-supported">'+t('تأیید انسانی','Human-verified')+'</span>':'<span class="lf-chip lf-unverified">'+t('تأییدنشده','Unverified')+'</span>')+btn('lfVerify:'+e.id+':'+(e.verified?0:1),e.verified?t('لغو تأیید','Unverify'):t('تأیید می‌کنم','I verified this'),'lf-ghost')+'</div></article>').join(''):'<p class="lf-muted">'+t('شاهدی ثبت نشده است. حالت «مبتنی بر شواهد» به دست‌کم یک شاهد نیاز دارد.','No evidence yet. Evidence-based mode needs at least one item.')+'</p>');return}
 case 'forecasts':{
  const [fl,perf]=await Promise.all([api('forecast_list',{project:p.id}),api('forecast_performance',{project:p.id})]);
  el.innerHTML=panel('<h2>'+t('کارنامه','Track record')+'</h2>'+(perf.empty?'<p class="lf-muted">'+esc(t('هنوز پیش‌بینی داوری‌شده‌ای نیست. کارنامه فقط از نتایج واقعی ساخته می‌شود.','No resolved forecasts yet. The record is built from real outcomes only.'))+'</p>'
   :'<p>'+t('داوری‌شده: ','Resolved: ')+'<bdi>'+perf.overall.n+'</bdi> · '+t('درستی جهت: ','Directional accuracy: ')+'<bdi>'+Math.round(perf.overall.directional_accuracy*100)+'%</bdi>'+(perf.overall.brier!==undefined?' · Brier <bdi>'+perf.overall.brier+'</bdi> ('+t('پایه ۰٫۵: ','0.5 baseline: ')+'<bdi>0.25</bdi>, '+t('نرخ پایه: ','base rate: ')+'<bdi>'+perf.overall.baseline_base_rate_brier+'</bdi>)':'')+'</p><p class="lf-muted">'+esc(perf.note)+'</p>'))
  +panel('<h2>'+t('پیش‌بینی تازه','New forecast')+'</h2>'+lfIn('lfFs',t('ادعای قابل بررسی','A checkable claim'))+'<div class="lf-grid">'+lfOpt('lfFk',[['falsifiable',t('ابطال‌پذیر','Falsifiable')],['conditional',t('شرطی','Conditional')],['qualitative',t('کیفی','Qualitative')],['hypothesis',t('فرضیه','Hypothesis')]],'falsifiable')+lfIn('lfFr',t('چگونه داوری می‌شود؟','How will it be resolved?'))+lfIn('lfFd','YYYY-MM-DD')+lfIn('lfFp',t('احتمال از نظر تو (اختیاری، ۰ تا ۱)','Your probability (optional, 0–1)'),'','number')+'</div>'+btn('lfAddF',t('ثبت به‌صورت پیش‌نویس','Save as draft'),'primary')+'<p class="lf-muted">'+t('سیستم هیچ احتمالی نمی‌سازد؛ احتمال فقط از تو است. «باز کردن» پیش‌بینی را منجمد می‌کند.','The system never invents probabilities. Opening a forecast freezes it.')+'</p>')
  +(fl.forecasts.length?'<div class="scroll"><table class="lf-table"><tr><th>'+t('ادعا','Claim')+'</th><th>'+t('وضعیت','Status')+'</th><th>'+t('مهلت','Deadline')+'</th><th>p</th><th></th></tr>'+fl.forecasts.map(f=>'<tr><td>'+esc(f.statement)+(f.revises?'<br><small class="lf-muted">'+t('بازنگری ','revises ')+esc(f.revises.slice(0,6))+'</small>':'')+(f.resolution_note?'<br><small class="lf-muted">'+esc(f.resolution_note)+'</small>':'')+'</td><td>'+lfChip(f.status)+'</td><td><bdi>'+esc(f.deadline||'—')+'</bdi></td><td><bdi>'+(f.probability??'—')+'</bdi></td><td class="lf-nowrap">'
   +(f.status==='DRAFT'?btn('lfFopen:'+f.id,t('باز کن','Open'),'lf-ghost'):'')+(['OPEN','UNDER_REVIEW','EXPIRED'].includes(f.status)?btn('lfFres:'+f.id+':true',t('درست شد','True'),'lf-ghost')+btn('lfFres:'+f.id+':false',t('نادرست شد','False'),'lf-ghost')+btn('lfFres:'+f.id+':partial',t('تا حدی','Partly'),'lf-ghost'):'')+(['DRAFT','OPEN','UNDER_REVIEW'].includes(f.status)?btn('lfFrev:'+f.id,t('بازنگری','Revise'),'lf-ghost'):'')+'</td></tr>').join('')+'</table></div>':'');return}
 case 'decisions':{
  const ds=await api('decision_list',{project:p.id});
  el.innerHTML=panel('<h2>'+t('ثبت تصمیم','Record a decision')+'</h2>'+lfIn('lfDd',t('تصمیم','Decision'))+lfTA('lfDr',t('دلیل','Rationale'),'',2)+'<div class="lf-grid">'+lfIn('lfDe',t('نتیجهٔ مورد انتظار','Expected outcome'))+lfIn('lfDk',t('ریسک‌ها','Risks'))+lfIn('lfDt',t('تاریخ بازبینی YYYY-MM-DD','Review date YYYY-MM-DD'))+'</div>'+btn('lfAddD',t('ثبت','Record'),'primary'))
  +ds.map(d=>'<article class="panel"><b>'+esc(d.decision)+'</b> <small class="lf-muted">'+lfDate(+d.created)+(d.review_date?' · '+t('بازبینی: ','review: ')+esc(d.review_date):'')+'</small>'+(d.rationale?'<p>'+esc(d.rationale)+'</p>':'')+(d.expected?'<p class="lf-muted">'+t('انتظار: ','Expected: ')+esc(d.expected)+'</p>':'')
   +(d.outcome?'<p>✅ '+esc(d.outcome)+(d.lessons?' — '+esc(d.lessons):'')+'</p>':lfIn('lfDo-'+d.id,t('نتیجهٔ واقعی','Actual outcome'))+lfIn('lfDl-'+d.id,t('درس‌ها','Lessons'))+btn('lfRevD:'+d.id,t('ثبت نتیجه','Record outcome'),'lf-ghost'))+'</article>').join('');return}
 case 'changes':{
  const ch=await api('research_changes',{project:p.id});const mon=p.monitor;
  el.innerHTML=panel('<h2>'+t('پایش و به‌روزرسانی','Monitoring and updates')+'</h2><p class="lf-muted">'+t('بررسی رایگان فقط می‌گوید آیا از نسخهٔ فعلی شاهد تازه‌ای آمده است. طبقه‌بندی اثر شاهد تازه ۱ فراخوانی است و اعمال آن ۱ فراخوانی دیگر. هیچ فراخوانی خودکاری انجام نمی‌شود.','The free check only tells you whether evidence changed since the current version. Classifying the effect is 1 call; applying a partial update is 1 more. Nothing runs automatically.')+'</p>'
   +'<div class="row">'+btn('lfRefresh:free',t('بررسی رایگان','Free check'))+btn('lfRefresh:paid',t('طبقه‌بندی اثر (۱ فراخوانی)','Classify (1 call)'))+btn('lfRefresh:apply',t('طبقه‌بندی و اعمال (۲ فراخوانی)','Classify and apply (2 calls)'))+'</div>'
   +'<p>'+t('پایش: ','Monitoring: ')+(mon&&mon.enabled?t('روشن','on'):t('خاموش','off'))+' '+btn('lfMonitor:'+(mon&&mon.enabled?0:1),mon&&mon.enabled?t('خاموش کن','Turn off'):t('روشن کن','Turn on'),'lf-ghost')+'</p>')
  +(ch.updates.length?ch.updates.map(u=>'<article class="panel">'+lfChip(u.classification)+' <small class="lf-muted">'+lfDate(u.created)+' · <bdi>'+u.calls+'</bdi> '+t('فراخوانی','calls')+'</small><p>'+esc(u.summary)+'</p>'+(u.affected||[]).map(a=>'<p class="lf-muted">↳ '+esc(lfL(LF_SECTIONS[a.section]))+' ['+a.index+'] '+esc(a.effect)+': '+esc(a.why)+'</p>').join('')+'</article>').join(''):'<p class="lf-muted">'+t('هنوز به‌روزرسانی‌ای ثبت نشده است.','No updates yet.')+'</p>');return}
 case 'versions':{
  el.innerHTML=(p.versions.length?'<div class="scroll"><table class="lf-table"><tr><th>#</th><th>'+t('علت','Trigger')+'</th><th>'+t('حالت','Mode')+'</th><th>'+t('تاریخ','Date')+'</th><th>'+t('یادداشت','Note')+'</th></tr>'+p.versions.map(x=>'<tr><td><bdi>'+x.n+'</bdi></td><td>'+esc(x.trigger)+'</td><td>'+esc(lfL(LF_MODES[x.mode])||x.mode)+'</td><td>'+lfDate(x.created)+'</td><td>'+esc(x.note||'')+'</td></tr>').join('')+'</table></div>'
   +(p.versions.length>1?'<div class="row">'+lfOpt('lfVa',p.versions.map(x=>[x.id,'v'+x.n]),p.versions.at(-2).id)+'→'+lfOpt('lfVb',p.versions.map(x=>[x.id,'v'+x.n]),p.versions.at(-1).id)+btn('lfCompare',t('مقایسه','Compare'),'primary')+'</div>':''):'<p class="lf-muted">'+t('هنوز نسخه‌ای نیست.','No versions yet.')+'</p>')+'<div id="lfCmp">'+(lf.cmp?lfCmpHtml(lf.cmp):'')+'</div>';return}
 }
}

function lfClaim(sec,i,it){
 const key=sec+':'+i,x=lf.explain[key];
 return '<div class="lf-claim"><p>'+esc(it.t)+(lfBc(it.because)?' <span class="lf-because">'+t('زیرا ','because ')+esc(lfBc(it.because))+'</span>':'')+(it.refs&&it.refs.length?' <span class="lf-ref">['+it.refs.length+' '+t('ارجاع','refs')+']</span>':'')+'</p>'
 +'<div class="lf-claim-actions">'+btn('lfWhy:'+key,t('چرا؟','Why?'),'lf-mini')+btn('lfSrc:'+key,t('منبع چیست؟','Source?'),'lf-mini')+btn('lfCf:'+key,t('اگر اشتباه باشد چه؟','What if wrong?'),'lf-mini')+btn('lfChange:'+key,t('چه چیزی تغییرش می‌دهد؟','What would change it?'),'lf-mini')+btn('lfOpp:'+key,t('چه فرصتی ایجاد می‌کند؟','What opportunity?'),'lf-mini')+btn('lfTrack:'+key,t('پیگیری کن','Track it'),'lf-mini')+btn('lfPrev:'+sec,t('با نسخهٔ قبلی مقایسه کن','Compare with previous'),'lf-mini')+'</div>'
 +(x?'<div class="lf-explain">'+Object.values(x).join('<hr>')+'</div>':'')+'</div>';
}

function lfCmpHtml(c){
 return '<p class="lf-muted">v'+c.from.n+' → v'+c.to.n+' · '+t('بخش‌های تغییرکرده: ','Changed sections: ')+(c.changed_sections.length?c.changed_sections.map(k=>esc(lfL(LF_SECTIONS[k]))).join('، '):t('هیچ','none'))+'</p>'
 +Object.entries(c.changes).map(([k,d])=>'<section class="panel"><h3>'+esc(lfL(LF_SECTIONS[k]))+'</h3>'+d.removed.map(x=>'<p class="lf-del">− '+esc(x)+'</p>').join('')+d.added.map(x=>'<p class="lf-add">+ '+esc(x)+'</p>').join('')+'</section>').join('');
}

/** Layered SVG: drivers → first → second → third order. Text is escaped; nodes wrap. */
function lfGraph(g){
 if(!g.nodes.length)return '<p class="lf-muted">'+t('گرافی موجود نیست.','No graph.')+'</p>';
 const cols=[[{id:'driver',label:t('تغییر اصلی','The change'),order:0}],[],[],[]];g.nodes.forEach(n=>cols[n.order].push(n));
 const W=250,H=82,gx=40,gy=16,rtl=!en,maxRows=Math.max(...cols.map(c=>c.length)),width=4*W+3*gx,height=maxRows*(H+gy)+gy,pos={};
 cols.forEach((c,ci)=>c.forEach((n,ri)=>{const x=rtl?width-(ci+1)*W-ci*gx:ci*(W+gx);pos[n.id]={x,y:gy+ri*(H+gy)}}));
 const wrap=s=>{const w=String(s).split(/\s+/),lines=[];let l='';for(const x of w){if((l+' '+x).trim().length>34){lines.push(l.trim());l=x}else l+=' '+x}if(l.trim())lines.push(l.trim());return lines.slice(0,4)};
 let svg='<svg class="lf-graph" viewBox="0 0 '+width+' '+height+'" role="img" aria-label="'+t('گراف پیامدها','Consequence graph')+'">';
 g.edges.forEach(e=>{const a=pos[e.from]||pos.driver,b=pos[e.to];if(!a||!b)return;const x1=rtl?a.x:a.x+W,x2=rtl?b.x+W:b.x;svg+=`<path d="M${x1},${a.y+H/2} C${(x1+x2)/2},${a.y+H/2} ${(x1+x2)/2},${b.y+H/2} ${x2},${b.y+H/2}" class="lf-edge"><title>${esc(e.mechanism||'')}</title></path>`});
 cols.flat().forEach(n=>{const p=pos[n.id];svg+=`<g class="lf-node o${n.order}"><rect x="${p.x}" y="${p.y}" width="${W}" height="${H}" rx="10"/>`+wrap(n.label).map((l,i)=>`<text x="${p.x+(rtl?W-10:10)}" y="${p.y+20+i*17}" text-anchor="start" direction="${rtl?'rtl':'ltr'}">${esc(l)}</text>`).join('')+'</g>'});
 svg+='</svg>';
 return '<div class="lf-legend"><span class="o1">'+t('مرتبهٔ اول','1st order')+'</span><span class="o2">'+t('مرتبهٔ دوم','2nd order')+'</span><span class="o3">'+t('مرتبهٔ سوم','3rd order')+'</span></div><div class="scroll lf-graph-wrap">'+svg+'</div>'
 +'<div class="scroll"><table class="lf-table"><tr><th>'+t('پیامد','Consequence')+'</th><th>'+t('مرتبه','Order')+'</th><th>'+t('سازوکار','Mechanism')+'</th><th>'+t('زمان','Timing')+'</th></tr>'+g.nodes.map(n=>'<tr><td>'+esc(n.label)+'</td><td><bdi>'+n.order+'</bdi></td><td>'+esc((g.edges.find(e=>e.to===n.id)||{}).mechanism||'')+'</td><td>'+esc(({near:t('نزدیک','near'),medium:t('میان‌مدت','medium'),long:t('بلندمدت','long')})[n.timing]||n.timing)+'</td></tr>').join('')+'</table></div>';
}

async function lfDownload(x){
 const blob=new Blob([x.content],{type:x.mime+';charset=utf-8'}),url=URL.createObjectURL(blob);
 if(x.mime==='text/html'){const w=window.open(url,'_blank');if(!w)toast(t('پنجرهٔ چاپ مسدود شد؛ فایل دانلود می‌شود.','Popup blocked; downloading instead.'));else{setTimeout(()=>URL.revokeObjectURL(url),60000);return}}
 const a=document.createElement('a');a.href=url;a.download=x.filename;document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),5000);
}

let lfLooping=false;
async function lfLoop(){
 if(lfLooping)return;lfLooping=true;
 try{while(lf.p&&view==='lf'&&lf.p.job&&lf.p.job.status==='running'){const r=await api('research_continue',{project:lf.p.id});await lfOpen(lf.p.id,true);if(r.failed||r.done)break}}
 catch(e){runError(e)}finally{lfLooping=false}
}

async function lfAction(k,v){
 const p=lf.p,[a,b]=String(v??'').split(':');
 switch(k){
 case 'lfHome':return lfHome();
 case 'lfArchived':lf.archived=!lf.archived;return lfHome();
 case 'lfExample':$('lfQ').value=$('lfQ').parentElement.querySelectorAll('.lf-examples button')[+v].textContent;return;
 case 'lfCreate':{
  const q=lfVal('lfQ');if(q.length<8)return toast(t('سؤال را کامل‌تر بنویس.','Please write a fuller question.'));
  sessionStorage.setItem('lf-q',q);
  const as=lfVal('lfAssume').split('\n').map(x=>x.trim()).filter(Boolean);
  const args={question:q,lang:en?'en':'fa'};if(lfVal('lfIndustry'))args.industry=lfVal('lfIndustry');if(lfVal('lfGeo'))args.geography=lfVal('lfGeo');if(lfVal('lfHorizon'))args.horizon=lfVal('lfHorizon');if(as.length)args.assumptions=as;
  const np=await api('research_create',args);sessionStorage.removeItem('lf-q');return lfOpen(np.id);}
 case 'lfDemo':{const d=await api('research_demo',{lang:en?'en':'fa'});return lfOpen(d.id)}
 case 'lfOpen':return lfOpen(v);
 case 'lfTab':lf.tab=v;document.querySelectorAll('.lf-tabs button').forEach(x=>{const on=x.dataset.do==='lfTab:'+v;x.classList.toggle('on',on);x.setAttribute('aria-selected',on)});return lfTabRender();
 case 'lfTheme':localStorage.setItem('ow-theme',(localStorage.getItem('ow-theme')||'light')==='light'?'dark':'light');lfTheme();return;
 case 'lfInterpret':if(!lfConfirmPaid(1,t('درک سؤال','Interpret')))return;lf.p=await api('research_interpret',{project:p.id,revision:p.revision});return lfRender();
 case 'lfPreview':{
  const pv=await api('research_preview',{project:p.id});
  $('lfPreviewBox').innerHTML=panel('<h2>'+t('پیش‌نمایش اجرا','Run preview')+'</h2><p>'+t('حالت را انتخاب کن. «عمیق» در آزمون پژوهشی (۶ سناریو، داوری کور) بهترین کیفیت را داشت؛ «استاندارد» ارزان‌تر است. تعداد فراخوانی‌ها ثابت است؛ حداکثر شامل حداکثر ۲ تلاش دوباره برای پاسخ نامعتبر است.','Choose a mode. Deep scored best in the blind research test (6 scenarios); Standard is cheaper. Call counts are fixed; the maximum includes at most 2 retries for invalid replies.')+'</p>'
   +'<div class="lf-modes">'+pv.modes.map(m=>`<label class="lf-mode"><input type="radio" name="lfMode" value="${m.mode}" ${m.mode===(p.mode||pv.default_mode)?'checked':''}> <b>${esc(lfL(LF_MODES[m.mode]))}</b>${m.recommended?' <span class="lf-chip lf-supported">'+t('پیشنهاد پژوهش','research pick')+'</span>':''} <span>${m.expected_calls} ${t('فراخوانی','calls')} (${t('حداکثر','max')} ${m.max_calls})</span></label>`).join('')+'</div>'
   +'<p class="lf-muted">'+t('سهمیهٔ امروز: ','Today: ')+'<bdi>'+pv.budget.used_today+' / '+pv.budget.daily_limit+'</bdi> · '+t('فرض‌ها: ','Assumptions: ')+'<bdi>'+pv.assumptions.filter(x=>!['SUPERSEDED','INVALIDATED'].includes(x.status)).length+'</bdi> · '+t('شواهد: ','Evidence: ')+'<bdi>'+pv.evidence_items+'</bdi></p>'
   +(pv.blockers.length?'<p class="lf-bad">'+pv.blockers.map(esc).join('<br>')+'</p>':'')+btn('lfRun',t('اجرا','Run'),'primary'));return}
 case 'lfRun':{
  const mode=(document.querySelector('input[name=lfMode]:checked')||{}).value||'deep';
  const pv=await api('research_preview',{project:p.id,mode});
  if(pv.blockers.length)return toast(pv.blockers.join(' '));
  if(!lfConfirmPaid(pv.plan.expected_calls+'–'+pv.plan.max_calls,lfL(LF_MODES[mode])))return;
  const r=await api('research_run',{project:p.id,revision:p.revision,mode,idempotency_key:'ui-'+p.id+'-'+p.revision+'-'+mode});
  await lfOpen(p.id,true);if(!r.done&&!r.failed)lfLoop();return}
 case 'lfContinue':{const r=await api('research_continue',{project:p.id});await lfOpen(p.id,true);if(!r.done&&!r.failed)lfLoop();return}
 case 'lfExport':return lfDownload(await api('research_export',{project:p.id,format:v}));
 case 'lfDuplicate':return lfOpen((await api('research_duplicate',{project:p.id})).id);
 case 'lfArchive':await api('research_archive',{project:p.id,revision:p.revision,...(p.status==='ARCHIVED'?{restore:true}:{})});return lfOpen(p.id,true);
 case 'lfWhy':case 'lfSrc':case 'lfChange':{
  const x=await api('research_explain_claim',{project:p.id,section:a,index:+b});
  let h='';
  if(k==='lfWhy')h='<p><b>'+t('مبنای ادعا: ','Basis: ')+'</b>'+esc(x.because||t('مبنایی ذکر نشده است.','No basis was stated.'))+'</p><p class="lf-muted">'+esc(t('استنتاج مدل (تأییدنشده)','Model inference (not verified)'))+' · '+esc(({'cites stored evidence':t('به شاهد ثبت‌شده ارجاع می‌دهد','cites stored evidence'),'partly sourced':t('بخشی مستند','partly sourced')})[x.support_level]||t('بدون شاهد ثبت‌شده؛ فقط استدلال مدل','no stored evidence: model reasoning only'))+' · v'+x.version+'</p>'+(x.assumptions.length?'<p>'+t('متکی بر فرض: ','Relies on: ')+x.assumptions.map(y=>esc(y.text)+' '+lfChip(y.status)).join('، ')+'</p>':'');
  if(k==='lfSrc')h=(x.assumptions.length?'<p>'+t('متکی بر فرض (نه شاهد): ','Rests on an assumption (not evidence): ')+x.assumptions.map(y=>esc(y.text)+' '+lfChip(y.status)).join('، ')+'</p>':'')+(x.evidence.length?x.evidence.map(e=>'<p>📄 '+esc(e.title)+' <small class="lf-muted">'+esc(e.source||'?')+(e.published?' · '+esc(e.published):'')+' · '+(+e.verified?t('تأییدشده','verified'):t('تأییدنشده','unverified'))+'</small></p>').join(''):'<p class="lf-muted">'+t('این ادعا به هیچ شاهد ثبت‌شده‌ای ارجاع نمی‌دهد؛ استنتاج مدل است.','This claim cites no stored evidence; it is model inference.')+'</p>'+(x.unresolved_refs.length?'<p class="lf-bad">'+t('ارجاع حل‌نشده: ','Unresolved refs: ')+x.unresolved_refs.length+'</p>':''));
  if(k==='lfChange')h='<p><b>'+t('نشانه‌ها: ','Indicators: ')+'</b></p>'+x.what_would_change_it.indicators.map(y=>'<p>• '+esc(y)+'</p>').join('')+'<p><b>'+t('شرایط ابطال: ','Invalidation: ')+'</b></p>'+x.what_would_change_it.invalidation.map(y=>'<p>• '+esc(y)+'</p>').join('');
  const kk=a+':'+b;lf.explain[kk]=lf.explain[kk]||{};lf.explain[kk][k]=h;return lfTabRender();}
 case 'lfCf':{
  const claim=(a==='executive'?p.report.report.executive:p.report.report[a][+b]).t;
  const text=prompt(t('فرض مخالف را بنویس (یک شاخهٔ جدید ساخته و با حالت سریع، ۲ فراخوانی، تحلیل می‌شود):','State the opposite assumption (a new fork is analysed in Quick mode, 2 calls):'),t('فرض کن این درست نیست: ','Assume this is false: ')+claim.slice(0,300));
  if(!text||!lfConfirmPaid(2,t('سناریوی خلاف واقع','Counterfactual')))return;
  const r=await api('research_counterfactual',{project:p.id,text:text.slice(0,800)});await lfOpen(r.fork);if(!r.done)lfLoop();return}
 case 'lfOpp':{
  const claim=(a==='executive'?p.report.report.executive:p.report.report[a][+b]).t;
  if(!lfConfirmPaid(1,t('کشف فرصت','Opportunity discovery')))return;
  lf.p=(await api('opportunity_discover',{project:p.id,revision:p.revision,focus:claim.slice(0,780)})).project;lf.tab='opps';return lfRender();}
 case 'lfTrack':{
  const claim=(a==='executive'?p.report.report.executive:p.report.report[a][+b]).t;
  await api('forecast_create',{project:p.id,statement:claim.slice(0,800),kind:'hypothesis'});toast(t('به‌عنوان فرضیهٔ پیش‌نویس در دفتر پیش‌بینی ثبت شد.','Added to the forecast ledger as a draft hypothesis.'));return lfOpen(p.id,true);}
 case 'lfPrev':{
  if(p.versions.length<2)return toast(t('نسخهٔ قبلی وجود ندارد.','There is no previous version.'));
  lf.cmp=await api('research_compare',{project:p.id});lf.tab='versions';lfRender();return;}
 case 'lfCompare':lf.cmp=await api('research_compare',{project:p.id,from:lfVal('lfVa'),to:lfVal('lfVb')});$('lfCmp').innerHTML=lfCmpHtml(lf.cmp);return;
 case 'lfDiscover':if(!lfConfirmPaid(1,t('کشف فرصت','Opportunity discovery')))return;lf.p=(await api('opportunity_discover',{project:p.id,revision:p.revision,...(lfVal('lfCons')?{constraints:lfVal('lfCons')}:{})})).project;return lfRender();
 case 'lfOppCompare':{const items=[...document.querySelectorAll('.lfOppPick:checked')].map(x=>+x.value);const c=await api('opportunity_compare',{project:p.id,items});
  $('lfOppCmp').innerHTML='<div class="scroll"><table class="lf-table"><tr><th></th>'+c.items.map(o=>'<th>'+esc(o.title)+'</th>').join('')+'</tr>'+c.fields.filter(f=>f!=='title').map(f=>'<tr><td><b>'+esc(f)+'</b></td>'+c.items.map(o=>'<td>'+esc(o[f]||'')+'</td>').join('')+'</tr>').join('')+'</table></div><p class="lf-muted">'+esc(c.note)+'</p>';return}
 case 'lfExperiment':await api('opportunity_experiment',{project:p.id,index:+v});toast(t('آزمایش در دفتر پیش‌بینی و دفتر تصمیم ثبت شد.','Experiment added to forecasts and decisions.'));return lfOpen(p.id,true);
 case 'lfAddA':if(!lfVal('lfNewA'))return;await api('research_assumptions',{project:p.id,add:lfVal('lfNewA')});return lfOpen(p.id,true);
 case 'lfSetA':await api('research_assumptions',{project:p.id,id:v,status:lfVal('lfAs-'+v)});return lfOpen(p.id,true);
 case 'lfWrong':{
  const rep=prompt(t('اگر این فرض اشتباه باشد، فرض جایگزین چیست؟ (خالی = فقط باطل شود)','If this assumption is wrong, what replaces it? (empty = just invalidate)'));
  if(rep===null)return;
  const r=await api('research_change_assumption',{project:p.id,revision:p.revision,id:v,status:rep.trim()?'SUPERSEDED':'INVALIDATED',...(rep.trim()?{replacement:rep.trim().slice(0,800)}:{})});
  lf.p=r.project;lfRender();toast(t('فرض تغییر کرد. نسخهٔ قبلی حفظ شد؛ برای تحلیل دوباره «تحلیل دوباره» را بزن.','Assumption changed. The previous version is kept; use Re-analyse to create a new version.'));return}
 case 'lfAddE':{
  const args={project:p.id,kind:lfVal('lfEk'),title:lfVal('lfEt'),content:lfVal('lfEc')};if(lfVal('lfEs'))args.source=lfVal('lfEs');if(lfVal('lfEu'))args.url=lfVal('lfEu');if(lfVal('lfEp'))args.published=lfVal('lfEp');
  if(!args.title||!args.content)return toast(t('عنوان و متن لازم است.','Title and text are required.'));await api('evidence_add',args);return lfOpen(p.id,true);}
 case 'lfImport':{const r=await api('evidence_import',{project:p.id,format:lfVal('lfImpF'),data:$('lfImp').value});toast(t('واردشده: ','Imported: ')+r.imported+(r.errors.length?' · '+t('خطا: ','errors: ')+r.errors.length:''));return lfOpen(p.id,true)}
 case 'lfVerify':await api('evidence_verify',{id:a,verified:b==='1'});return lfTabRender();
 case 'lfResolveC':await api('evidence_conflicts',{project:p.id,resolve:v});return lfTabRender();
 case 'lfAddF':{
  const args={project:p.id,statement:lfVal('lfFs'),kind:lfVal('lfFk')};if(!args.statement)return;if(lfVal('lfFr'))args.resolution=lfVal('lfFr');if(lfVal('lfFd'))args.deadline=lfVal('lfFd');if(lfVal('lfFp')!=='')args.probability=+lfVal('lfFp');
  await api('forecast_create',args);return lfOpen(p.id,true);}
 case 'lfFopen':await api('forecast_review',{id:v,action:'open'});return lfTabRender();
 case 'lfFres':{const note=prompt(t('نتیجهٔ مشاهده‌شده و منبع آن:','Observed outcome and its source:'));if(!note||!note.trim())return;await api('forecast_resolve',{id:a,outcome:b,note:note.trim().slice(0,800)});return lfTabRender();}
 case 'lfFrev':{const s=prompt(t('ادعای بازنگری‌شده:','Revised claim:'));if(!s||!s.trim())return;await api('forecast_review',{id:v,action:'revise',statement:s.trim().slice(0,800)});return lfTabRender();}
 case 'lfAddD':{const args={project:p.id,decision:lfVal('lfDd')};if(!args.decision)return;if(lfVal('lfDr'))args.rationale=lfVal('lfDr');if(lfVal('lfDe'))args.expected=lfVal('lfDe');if(lfVal('lfDk'))args.risks=lfVal('lfDk');if(lfVal('lfDt'))args.review_date=lfVal('lfDt');await api('decision_record',args);return lfOpen(p.id,true);}
 case 'lfRevD':if(!lfVal('lfDo-'+v))return;await api('decision_review',{id:v,outcome:lfVal('lfDo-'+v),...(lfVal('lfDl-'+v)?{lessons:lfVal('lfDl-'+v)}:{})});return lfTabRender();
 case 'lfRefresh':{
  if(v!=='free'&&!lfConfirmPaid(v==='apply'?2:1,t('به‌روزرسانی با شواهد','Evidence update')))return;
  const r=await api('research_refresh',{project:p.id,revision:p.revision,...(v!=='free'?{paid:true}:{}),...(v==='apply'?{apply:true}:{})});
  toast(lfL(LF_STATUS[r.classification])+' · '+r.calls+' '+t('فراخوانی','calls'));lf.tab='changes';return lfOpen(p.id,true);}
 case 'lfMonitor':await api('research_monitor',{project:p.id,revision:p.revision,enabled:v==='1'});return lfOpen(p.id,true);
 }
}
