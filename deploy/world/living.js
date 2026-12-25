'use strict';
// Open World 2.0 · Living Foresight UI. Persian-first, bilingual, mobile-first. Uses the shared api()/t()/esc() helpers.
// Every model call is announced before it happens; nothing paid runs without an explicit click and confirmation.
let lf={p:null,tab:'report',list:null,archived:false,explain:{},open:{happen:true},cmp:null,ev:{},node:null};
// Plain names for the 16 report sections, grouped into five chapters a general reader can follow. Conclusions come first, background last.
const LF_SECTIONS={executive:['پاسخ کوتاه','Short answer'],situation:['وضع فعلی','Where things stand'],drivers:['چه چیزی تغییر را جلو می‌برد','What drives the change'],direct:['اثرهای مستقیم','Direct effects'],indirect:['اثرهای بعدی','Knock-on effects'],cross_industry:['اثر روی حوزه‌های دیگر','Effects on other fields'],winners_losers:['چه کسی سود می‌برد، چه کسی ضرر','Who gains and who loses'],counterforces:['چه چیزی جلویش را می‌گیرد','What pushes back'],futures:['مسیرهای ممکن','Possible paths'],timeline:['ترتیب زمانی','Timing'],opportunities:['فرصت‌ها','Opportunities'],risks:['ریسک‌ها','Risks'],uncertainties:['چیزهایی که هنوز نمی‌دانیم','What we do not know yet'],indicators:['نشانه‌هایی که باید زیر نظر گرفت','Signs to watch'],actions:['کارهایی که می‌توانی بکنی','What you can do'],invalidation:['چه چیزی این تحلیل را باطل می‌کند','What would prove this wrong']};
const LF_CHAPTERS=[['happen','چه اتفاقی می‌افتد؟','What happens?',['direct','indirect','cross_industry','winners_losers','timeline']],['do','چه کار می‌شود کرد؟','What can be done?',['actions','opportunities','risks']],['turn','چه چیزی مسیر را عوض می‌کند؟','What could change the course?',['counterforces','futures','uncertainties']],['check','از کجا بفهمیم اشتباه بوده؟','How would we know it is wrong?',['indicators','invalidation']],['now','این تحلیل از کجا شروع کرد؟','Where did the analysis start?',['situation','drivers']]];
const LF_STATUS={DRAFT:['پیش‌نویس','Draft'],ANALYZING:['در حال تحلیل','Analyzing'],ACTIVE:['آماده','Ready'],NEEDS_REVIEW:['تحلیل دوباره لازم دارد','Needs a new analysis'],UPDATED:['به‌روزشده','Updated'],ARCHIVED:['بایگانی','Archived'],FAILED:['ناموفق','Failed'],
 USER_PROVIDED:['فرض خودت','Yours'],SUPPORTED:['پشتیبانی‌شده','Supported'],PARTIALLY_SUPPORTED:['تا حدی پشتیبانی‌شده','Partly supported'],UNVERIFIED:['تأییدنشده','Unverified'],CHALLENGED:['زیر سؤال','Challenged'],INVALIDATED:['باطل‌شده','Invalidated'],SUPERSEDED:['جایگزین‌شده','Superseded'],
 OPEN:['قطعی‌شده','Committed'],UNDER_REVIEW:['در بررسی','Under review'],RESOLVED_TRUE:['درست درآمد','Resolved true'],RESOLVED_FALSE:['نادرست درآمد','Resolved false'],PARTIALLY_RESOLVED:['تا حدی','Partial'],UNRESOLVABLE:['غیرقابل‌داوری','Unresolvable'],EXPIRED:['وقت بررسی','Due for a check'],PENDING_REVIEW:['منتظر بررسی','Pending review'],
 NO_MATERIAL_CHANGE:['بدون تغییر مهم','No material change'],SUPPORTING_EVIDENCE:['شاهد تقویت‌کننده','Supporting evidence'],WEAKENING_EVIDENCE:['شاهد تضعیف‌کننده','Weakening evidence'],CONTRADICTION:['تناقض','Contradiction'],STRUCTURAL_CHANGE:['تغییر ساختاری','Structural change'],NEW_OPPORTUNITY:['فرصت تازه','New opportunity'],NEW_RISK:['ریسک تازه','New risk']};
const LF_STAGE={interpret:['درک سؤال','Understanding the question'],context:['بررسی اطلاعات','Checking information'],analysis:['تحلیل اولیه','Initial analysis'],'critique:discovery':['بررسی پیامدها','Exploring consequences'],'critique:general':['نقد فرضیات','Challenging assumptions'],'critique:causal':['نقد فرضیات','Challenging assumptions'],'critique:counter':['نقد فرضیات','Challenging assumptions'],'critique:evidence':['بررسی اطلاعات','Checking evidence'],revise:['بازنویسی بر پایهٔ نقد','Revising'],extract:['کشف فرصت‌ها','Discovering opportunities'],done:['آماده‌سازی گزارش','Preparing the report']};
const LF_MODES={quick:['سریع','Quick'],standard:['استاندارد','Standard'],deep:['عمیق','Deep'],evidence:['با منابع تو','With your sources']};
const LF_MODE_ABOUT={quick:['یک پیش‌نویس بدون بازبینی. برای امتحان کردن یک ایده.','One draft with no review. For trying out an idea.'],standard:['یک بار نقد و بازنویسی می‌شود.','Reviewed and rewritten once.'],deep:['سه منتقد جدا تحلیل را زیر سؤال می‌برند. در آزمون ما بهترین نتیجه را داشت.','Three separate critics challenge the analysis. It scored best in our test.'],evidence:['منابعی را که اضافه کرده‌ای هم می‌خواند، پس ادعاها را راحت‌تر بررسی می‌کنی. در آزمون ما افزودن منبع، کیفیت کلی را بهتر نکرد.','Also reads the sources you added, so claims are easier to check. In our test, adding sources did not improve overall quality.']};
const LF_KIND={news:['خبر','News'],official:['منبع رسمی','Official source'],research:['پژوهش','Research'],expert:['نظر متخصص','Expert opinion'],observation:['مشاهدهٔ خودم','My observation'],user:['یادداشت من','My note'],model_inference:['حدس هوش مصنوعی','AI inference'],hypothetical:['فرضی','Hypothetical']};
// Five places instead of nine tabs; "basis" and "follow" hold a few related views each.
const LF_GROUPS=[['report','گزارش','Report',['report']],['graph','موج‌ها','Waves',['graph']],['opps','فرصت‌ها','Opportunities',['opps']],['basis','پشتوانه','Basis',['evidence','assumptions']],['follow','پیگیری','Follow-up',['forecasts','decisions','changes','versions']]];
const LF_VIEW={evidence:['منابع','Sources'],assumptions:['فرض‌ها','Assumptions'],forecasts:['پیش‌بینی‌ها','Forecasts'],decisions:['تصمیم‌ها','Decisions'],changes:['به‌روزرسانی','Updates'],versions:['نسخه‌ها','Versions']};
const lfGroup=tab=>LF_GROUPS.find(g=>g[3].includes(tab));
const lfN=x=>Number(x).toLocaleString(en?'en':'fa-IR');
const lfDay=d=>/^\d{4}-\d{2}-\d{2}$/.test(d||'')?new Date(d+'T12:00').toLocaleDateString(en?'en-GB':'fa-IR',{year:'numeric',month:'long',day:'numeric'}):(d||'');
const lfTitle=x=>String(x||'').replace(/^\[DEMO\]\s*/,'');
const lfSpan=x=>en?x:String(x||'').replace(/(\d+)\s*years?/i,(_,n)=>lfN(n)+' سال').replace(/(\d+)\s*months?/i,(_,n)=>lfN(n)+' ماه');
const lfF=(id,label,control,hint='')=>`<div class="lf-field"><label for="${id}">${label}</label>${control}${hint?'<small>'+hint+'</small>':''}</div>`;
/** Known server messages in plain language; anything else is shown as it came. */
function lfSay(m){
 m=String(m||'');let x;
 if(/^Evidence-based mode needs/.test(m))return t('برای این حالت اول دست‌کم یک منبع اضافه کن.','Add at least one source to use this mode.');
 if(x=m.match(/^Only (-?\d+) model calls left today; this run may need up to (\d+)/))return t(`سهمیهٔ امروز کافی نیست: ${lfN(x[1])} فراخوانی مانده و این حالت تا ${lfN(x[2])} فراخوانی لازم دارد. حالت سبک‌تری انتخاب کن یا سقف را در «تنظیمات» بالا ببر.`,`Not enough budget today: ${x[1]} calls left and this mode may need ${x[2]}. Choose a lighter mode or continue tomorrow.`);
 if(/^No model provider/.test(m))return t('هنوز هیچ هوش مصنوعی‌ای وصل نشده است. از «بیشتر ← تنظیمات» کلید را وارد کن.','No AI provider is connected yet. Add a key under More, Settings.');
 if(/^Daily model-call budget/.test(m))return t('سهمیهٔ امروز تمام شده است. فردا از همین مرحله ادامه بده.','Today’s budget is used up. Continue from this step tomorrow.');
 if(/^CSV needs title/.test(m))return t('سطر اول باید نام ستون‌ها باشد و ستون‌های title و content را داشته باشد.','The first line must name the columns, including title and content.');
 if(/^Invalid JSON/.test(m))return t('متن JSON درست نیست.','This is not valid JSON.');
 return m;
}
/** In-app dialog. Resolves to null when dismissed, true when confirmed, or the text when a field was asked for. */
function lfAsk(o){return new Promise(done=>{
 const d=document.createElement('dialog');d.className='lf-dialog';d.setAttribute('aria-label',o.title);
 d.innerHTML='<form method="dialog"><h2>'+esc(o.title)+'</h2>'+(o.body||'')+(o.label?'<label>'+esc(o.label)+`<textarea rows="4" maxlength="800" ${o.required?'required':''}>${esc(o.value||'')}</textarea></label>`:'')
  +(o.date?'<label>'+esc(o.date)+`<input type="date" required min="${new Date(Date.now()+864e5).toISOString().slice(0,10)}"></label>`:'')
  +'<div class="row"><button value="ok" class="primary">'+esc(o.ok||t('باشه','OK'))+'</button>'+(o.info?'':'<button value="no" formnovalidate>'+t('انصراف','Cancel')+'</button>')+'</div></form>';
 document.body.append(d);
 d.addEventListener('close',()=>{const v=d.returnValue==='ok'?(o.label?d.querySelector('textarea').value.trim():true):null;if(v&&o.date)o.picked=d.querySelector('input[type=date]').value;d.remove();done(v)});
 d.addEventListener('click',e=>{if(e.target===d)d.close()});
 d.showModal();
})}
const lfBc=x=>String(x||'').replace(/^\s*(because|since|زیرا|چون)\s*[:،,]?\s*/i,'').trim();
const lfL=pair=>pair?(en?pair[1]:pair[0]):'';
const lfChip=s=>'<span class="lf-chip lf-'+esc(String(s).toLowerCase())+'">'+esc(lfL(LF_STATUS[s])||s)+'</span>';
const lfDate=ts=>ts?new Date(ts*1000).toLocaleDateString(en?'en-GB':'fa-IR',{year:'numeric',month:'short',day:'numeric'}):'—';
const lfTA=(id,ph,v='',rows=3)=>`<textarea id="${id}" rows="${rows}" placeholder="${esc(ph)}" maxlength="3000">${esc(v)}</textarea>`;
const lfIn=(id,ph,v='',type='text')=>`<input id="${id}" type="${type}" placeholder="${esc(ph)}" value="${esc(v)}" maxlength="800" autocomplete="off">`;
const lfVal=id=>($(id)?.value||'').trim();
const lfOpt=(id,pairs,v)=>`<select id="${id}">${pairs.map(([k,l])=>`<option value="${esc(k)}" ${k===v?'selected':''}>${esc(l)}</option>`).join('')}</select>`;

function lfTheme(){document.documentElement.dataset.theme=localStorage.getItem('ow-theme')||'light'}
lfTheme();
/** Paid actions outside the mode card are confirmed with the exact call count. */
function lfConfirmPaid(calls,what){return lfAsk({title:what,body:'<p>'+t(`این کار ${lfN(calls)} بار از هوش مصنوعی می‌پرسد و از سهمیهٔ امروز کم می‌کند.`,`This asks the AI ${calls} time(s) and counts against today’s budget.`)+'</p>',ok:t(`انجام بده (${lfN(calls)} فراخوانی)`,`Go ahead (${calls} call${calls>1?'s':''})`)})}
const LF_OPP={problem:['چه مشکلی را حل می‌کند','Problem it solves'],beneficiary:['به درد چه کسی می‌خورد','Who it helps'],mechanism:['چطور کار می‌کند','How it works'],why_now:['چرا الان','Why now'],conditions:['چه چیزی لازم است','What it needs'],substitutes:['رقیب‌ها و جایگزین‌ها','Alternatives'],capabilities:['چه مهارتی می‌خواهد','Skills needed'],risks:['ریسک‌ها','Risks'],invalidation:['کِی باید رهایش کرد','When to drop it'],horizon:['زمان','Horizon'],first_experiment:['اولین قدم کوچک','A small first step']};

async function lfHome(){
 home=await api('home');if(!home)return;
 view='lf';layout();lf.p=null;
 const [list,open,late]=await Promise.all([api('research_list',lf.archived?{status:'ARCHIVED'}:{}),api('forecast_list',{status:'OPEN'}),api('forecast_list',{status:'EXPIRED'})]);
 lf.list=list;
 const soon=new Date(Date.now()+14*864e5).toISOString().slice(0,10),due=[...late.forecasts,...open.forecasts.filter(f=>f.deadline&&f.deadline<=soon)].filter(f=>f.project);
 const ex=[t('اگر هزینهٔ تولید نرم‌افزار در ۳ سال ۹۰٪ کم شود، چه می‌شود؟','What happens if software costs fall 90% in 3 years?'),t('اگر هوش مصنوعی کارهای اداری کسب‌وکارهای کوچک را انجام دهد، چه می‌شود؟','What if AI does the office work of small businesses?'),t('اگر آب یک منطقهٔ کشاورزی یک‌سوم کم شود، چه می‌شود؟','What if a farming region loses a third of its water?')];
 app.innerHTML='<div class="lf"><section class="lf-hero"><h1>'+t('اگر چیزی عوض شود، بعدش چه می‌شود؟','If something changes, what happens next?')+'</h1>'
 +'<p>'+t('یک تغییر را بنویس. پیامدها، فرصت‌ها و ریسک‌هایش را قدم‌به‌قدم می‌بینی.','Describe a change. You will see its consequences, opportunities and risks step by step.')+'</p>'
 +'<label class="lf-ask" for="lfQ">'+t('سؤال تو','Your question')+'</label>'+lfTA('lfQ',t('اگر … شود، چه اتفاقی می‌افتد؟','What happens if …?'),sessionStorage.getItem('lf-q')||'',3)
 +'<details class="lf-more"><summary>'+t('جزئیات بیشتر (اختیاری)','More details (optional)')+'</summary><div class="lf-grid">'+lfF('lfIndustry',t('حوزهٔ کار','Field'),lfIn('lfIndustry',t('مثلاً معماری','e.g. architecture')))+lfF('lfGeo',t('کجا','Where'),lfIn('lfGeo',t('مثلاً تهران','e.g. Toronto')))+lfF('lfHorizon',t('تا چه زمانی','Time span'),lfIn('lfHorizon',t('مثلاً ۵ سال','e.g. 5 years')))+lfF('lfAssume',t('چیزهایی که باید درست فرض شوند','Things to take as given'),lfTA('lfAssume',t('هر خط یک فرض','One per line'),'',2))+'</div></details>'
 +'<div class="row">'+btn('lfCreate',t('ادامه','Continue'),'primary')+btn('lfDemo',t('اول یک نمونه ببینم','Show me an example first'))+'</div>'
 +'<small>'+t('تا اینجا رایگان است. قبل از شروع تحلیل، میزان مصرف را می‌بینی.','Free so far. You see what the analysis uses before it starts.')+'</small></section>'
 +'<section class="lf-examples"><h2>'+t('یا با یکی از این‌ها شروع کن','Or start from one of these')+'</h2>'+ex.map((x,i)=>`<button data-do="lfExample:${i}">${esc(x)}</button>`).join('')+'</section>'
 +(due.length?'<section class="lf-due"><h2>'+t('وقت بررسی این پیش‌بینی‌ها رسیده','These forecasts are due for a check')+'</h2><ul>'+due.map(f=>`<li><button data-do="lfDue:${f.project}"><b dir="auto">${esc(f.statement)}</b><small>${f.status==='EXPIRED'?t('مهلتش گذشته: ','Deadline passed: '):t('مهلت: ','Deadline: ')}${esc(lfDay(f.deadline))}</small></button></li>`).join('')+'</ul></section>':'')
 +'<section><div class="spread"><h2>'+(lf.archived?t('بایگانی','Archive'):t('سؤال‌های من','My questions'))+'</h2>'+btn('lfArchived',lf.archived?t('برگشت به سؤال‌های من','Back to my questions'):t('بایگانی','Archive'),'lf-link')+'</div>'
 +(list.projects.length?'<ul class="lf-list">'+list.projects.map(p=>`<li><button data-do="lfOpen:${p.id}"><b dir="auto">${esc(lfTitle(p.title))}</b><span>${/^\[DEMO\]/.test(p.title)?'<span class="lf-chip lf-draft">'+t('نمونه','Example')+'</span>':lfChip(p.status)}<small>${lfDate(p.updated)}</small></span></button></li>`).join('')+'</ul>'
  :'<p class="lf-muted">'+(lf.archived?t('چیزی در بایگانی نیست.','The archive is empty.'):t('هنوز سؤالی نپرسیده‌ای. اولین سؤالت را بالا بنویس.','No questions yet. Write your first one above.'))+'</p>')+'</section></div>';
 scrollTo(0,0);
}

async function lfOpen(id,keepTab){
 const [p,ev]=await Promise.all([api('research_get',{project:id}),api('evidence_list',{project:id})]);
 const fresh=!!p.report&&lf.p&&lf.p.id===id&&!lf.p.report;   // the first report just arrived: show it
 lf.p=p;lf.ev=Object.fromEntries(ev.evidence.map(e=>[e.id,e]));
 if(!keepTab){lf.tab=p.report?'report':'assumptions';lf.explain={};lf.cmp=null;lf.node=null;lf.open={happen:true}}
 if(fresh)lf.tab='report';
 view='lf';lfRender();
 const running=p.job&&['running','failed'].includes(p.job.status);
 if(!p.report&&!running){$('lfPreviewBox').innerHTML=lfModeCard(await api('research_preview',{project:id}));lfModeSync()}
 if(!keepTab)scrollTo(0,0);
 if(p.job&&p.job.status==='running')lfLoop();
}

function lfProgress(job){
 const st=job.stages||[],n=job.stage,failed=job.status==='failed',now=LF_STAGE[st[n]]||LF_STAGE.done;
 return '<h2>'+(failed?t('تحلیل نیمه‌کاره ماند','The analysis stopped part-way'):t('در حال تحلیل','Analysing'))+'</h2>'
  +'<p class="lf-now">'+(failed?t('روی این مرحله ایستاد: ','Stopped at: '):'')+esc(lfL(now))+' <small>'+t(`مرحلهٔ ${lfN(Math.min(n+1,st.length))} از ${lfN(st.length)}`,`Step ${Math.min(n+1,st.length)} of ${st.length}`)+'</small></p>'
  +`<progress max="${st.length}" value="${n}">${n}/${st.length}</progress>`
  +(failed?'<p>'+t('مرحله‌های قبلی ذخیره شده‌اند و دوباره اجرا نمی‌شوند.','Earlier steps are saved and will not run again.')+'</p>'+btn('lfContinue',t('ادامه از همین‌جا','Continue from here'),'primary')+(job.error?'<details class="lf-more"><summary>'+t('چرا ایستاد؟','Why did it stop?')+'</summary><p dir="auto">'+esc(lfSay(job.error))+'</p></details>':'')
   :'<p class="lf-muted">'+t('می‌توانی صفحه را ببندی و بعداً برگردی؛ کار از همین‌جا ادامه پیدا می‌کند.','You can close the page and come back; it continues from here.')+'</p>'+btn('lfContinue',t('ادامه بده','Continue')))
  +'<p class="lf-muted">'+t(`${lfN(job.calls_used)} فراخوانی مصرف شده؛ حداکثر ${lfN(job.calls_max)}.`,`${job.calls_used} calls used, ${job.calls_max} at most.`)+'</p>';
}

/** Choosing a depth is also the cost confirmation: the button states the exact number of calls. */
function lfModeCard(pv){
 const left=Math.max(0,pv.budget.daily_limit-pv.budget.used_today),pick=lf.p.report?lf.p.mode:pv.default_mode;
 return '<section class="panel lf-start"><h2>'+t('تحلیل چقدر عمیق باشد؟','How deep should the analysis go?')+'</h2><div class="lf-modes" role="radiogroup">'
 +pv.modes.map(m=>{const no=m.mode==='evidence'&&!pv.evidence_items;return `<label class="lf-mode${no?' off':''}"><input type="radio" name="lfMode" value="${m.mode}" data-calls="${m.expected_calls}" data-max="${m.max_calls}" ${m.mode===pick&&!no?'checked':''} ${no?'disabled':''}><span><b>${esc(lfL(LF_MODES[m.mode]))}</b>${m.recommended?' <span class="lf-chip lf-supported">'+t('پیشنهاد ما','Our pick')+'</span>':''}<small>${esc(no?lfSay('Evidence-based mode needs'):lfL(LF_MODE_ABOUT[m.mode]))}</small></span><em>${t(lfN(m.expected_calls)+' فراخوانی',m.expected_calls+' calls')}</em></label>`}).join('')+'</div>'
 +'<div class="row"><button data-do="lfRun" class="primary" id="lfRunBtn"></button>'+(lf.p.interpretation||lf.p.report?'':btn('lfInterpret',t('اول سؤالم را روشن‌تر کن (۱ فراخوانی)','Clarify my question first (1 call)')))+'</div>'
 +'<p class="lf-bad" id="lfBlock" role="alert">'+pv.blockers.map(b=>esc(lfSay(b))).join('<br>')+'</p>'
 +'<small>'+t(`هر فراخوانی یک بار پرسیدن از هوش مصنوعی است. امروز ${lfN(left)} تا از ${lfN(pv.budget.daily_limit)} مانده.`,`One call is one request to the AI. ${left} of ${pv.budget.daily_limit} left today.`)+' <span id="lfMax"></span></small></section>';
}
function lfModeSync(){
 const m=document.querySelector('input[name=lfMode]:checked')||document.querySelector('input[name=lfMode]:not(:disabled)');if(!m||!$('lfRunBtn'))return;m.checked=true;
 $('lfRunBtn').textContent=t(`شروع تحلیل (${lfN(m.dataset.calls)} فراخوانی)`,`Start the analysis (${m.dataset.calls} calls)`);
 $('lfMax').textContent=t(`اگر پاسخی خراب باشد دوباره می‌پرسد؛ حداکثر ${lfN(m.dataset.max)} فراخوانی.`,`It asks again if a reply is unusable, up to ${m.dataset.max} calls.`);
}
document.addEventListener('change',e=>{if(e.target.name==='lfMode'){$('lfBlock').textContent='';lfModeSync()}});
document.addEventListener('toggle',e=>{const k=e.target.dataset&&e.target.dataset.chapter;if(k)lf.open[k]=e.target.open},true);
document.addEventListener('click',e=>document.querySelectorAll('details.lf-menu[open]').forEach(d=>{if(!d.contains(e.target)||e.target.closest('[data-do]'))d.open=false}));
document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('details.lf-menu[open]').forEach(d=>{d.open=false;d.querySelector('summary').focus()})});
const lfMenu=(label,items)=>'<details class="lf-menu"><summary>'+label+'</summary><div>'+items+'</div></details>';

function lfRender(){
 const p=lf.p;if(!p)return lfHome();
 const v=p.report,running=p.job&&['running','failed'].includes(p.job.status),demo=v&&v.extras&&v.extras.demo,title=lfTitle(p.title);
 const facts=[p.industry,p.geography,lfSpan(p.horizon)].filter(Boolean).map(x=>'<span dir="auto">'+esc(x)+'</span>').join('');
 let h='<div class="lf"><div class="lf-top">'+btn('lfHome',t('سؤال‌های من','My questions'),'lf-back')+'<span class="lf-sp"></span>'
  +(v&&!running?btn('lfPreview',t('تحلیل دوباره','Analyse again')):'')
  +lfMenu(t('کارهای دیگر','Actions'),(v?btn('lfExport:html',t('چاپ یا PDF','Print or PDF'))+btn('lfExport:markdown',t('دانلود متن (Markdown)','Download text (Markdown)'))+btn('lfExport:json',t('دانلود داده (JSON)','Download data (JSON)')):'')+btn('lfDuplicate',t('ساختن یک کپی','Make a copy'))+btn('lfArchive',p.status==='ARCHIVED'?t('بیرون آوردن از بایگانی','Restore from archive'):t('بایگانی کردن','Move to archive')))+'</div>'
 +'<div class="lf-head"><h1 dir="auto">'+esc(p.question.length<=160?p.question:title)+'</h1>'+(facts?'<p class="lf-facts">'+facts+'</p>':'')+'</div>';
 if(demo)h+='<p class="lf-warn">'+t('این یک نمونهٔ آموزشی است. متنش ساختگی است و هوش مصنوعی آن را ننوشته.','This is an example. Its text is made up and was not written by an AI.')+'</p>';
 if(v&&p.status==='NEEDS_REVIEW'&&!running)h+='<p class="lf-warn">'+t('از آخرین تحلیل چیزی عوض شده است. «تحلیل دوباره» را بزن تا گزارش به‌روز شود.','Something changed since the last analysis. Choose Analyse again to update the report.')+'</p>';
 if(running)h+='<section class="panel lf-run" aria-live="polite">'+lfProgress(p.job)+'</section>';
 h+='<div id="lfPreviewBox"></div>';
 if(p.interpretation)h+=detail(t('سؤالت را این‌طور فهمیدم','How your question was understood'),'<p dir="auto">'+esc(p.interpretation.restated)+'</p>'+(p.interpretation.scope?'<p class="lf-muted" dir="auto">'+esc(p.interpretation.scope)+'</p>':'')+((p.interpretation.follow_up||[]).length?'<p><b>'+t('جواب این‌ها تحلیل را دقیق‌تر می‌کند. به شکل فرض اضافه‌شان کن:','Answering these sharpens the analysis. Add the answers as assumptions:')+'</b></p><ul>'+p.interpretation.follow_up.map(f=>'<li dir="auto">'+esc(f.question)+'<br><small>'+esc(f.why_material)+'</small></li>').join('')+'</ul>':''),!v);
 const groups=v?LF_GROUPS:[];
 if(groups.length)h+='<nav class="lf-tabs" aria-label="'+t('بخش‌های این سؤال','Parts of this question')+'">'+groups.map(([k,fa,e,views])=>{const on=lfGroup(lf.tab)[0]===k;return `<button data-group="${k}" aria-pressed="${on}" class="${on?'on':''}" data-do="lfTab:${views[0]}">${en?e:fa}</button>`}).join('')+'</nav>';
 else if(!running)h+='<h2 class="lf-before">'+t('پیش از شروع، اگر خواستی','Before you start, if you like')+'</h2>';
 app.innerHTML=h+(running&&!v?'':'<div id="lfBody"></div>')+'</div>';lfTabRender();
}

/** How much of the report rests on something checkable. A count, not a confidence score. */
function lfTrust(r){
 const A=new Set((lf.p.assumptions||[]).map(a=>a.id)),all=Object.keys(LF_SECTIONS).flatMap(k=>k==='executive'?[r.executive]:(r[k]||[]));
 const src=all.filter(c=>(c.refs||[]).some(x=>lf.ev[x])).length,asm=all.filter(c=>!(c.refs||[]).some(x=>lf.ev[x])&&(c.refs||[]).some(x=>A.has(x))).length,none=all.length-src-asm,rm=all.reduce((n,c)=>n+(c.unsupported||[]).length,0),w=n=>(n/all.length*100).toFixed(1)+'%';
 return '<section class="lf-trust"><h2>'+t('این گزارش به چه چیزی تکیه دارد؟','What does this report rest on?')+'</h2><div class="lf-bar" aria-hidden="true"><i class="src" style="width:'+w(src)+'"></i><i class="asm" style="width:'+w(asm)+'"></i><i class="non" style="width:'+w(none)+'"></i></div>'
 +'<ul><li class="src">'+t(`${lfN(src)} نکته منبع دارد`,`${src} statements cite a source`)+'</li><li class="asm">'+t(`${lfN(asm)} نکته بر یک فرض تکیه دارد`,`${asm} rest on an assumption`)+'</li><li class="non">'+t(`${lfN(none)} نکته فقط استدلال هوش مصنوعی است`,`${none} are AI reasoning only`)+'</li></ul>'
 +(rm?'<p>'+t(`${lfN(rm)} ارجاع برداشته شد، چون متن منبع از آن نکته پشتیبانی نمی‌کرد. این بررسی را هم هوش مصنوعی انجام داده است.`,`${rm} citations were removed because the source text did not support the point. This check was also done by AI.`)+'</p>':'')
 +'<p class="lf-muted">'+t('این گزارش می‌گوید «اگر این تغییر رخ دهد، احتمالاً چه می‌شود». پیش‌بینی قطعی نیست؛ برای تصمیم مهم، نکته‌های اصلی را خودت بررسی کن.','This report explores what may follow if the change happens. It is not a verified forecast; check the key points yourself before an important decision.')+'</p></section>';
}

function lfReport(v){
 const r=v.report,first=k=>(r[k]||[])[0],glance=[['actions',t('اولین قدم','First step')],['opportunities',t('مهم‌ترین فرصت','Main opportunity')],['risks',t('مهم‌ترین ریسک','Main risk')]].filter(([k])=>first(k));
 return '<section class="lf-answer"><h2>'+t('پاسخ کوتاه','Short answer')+'</h2><ul class="lf-claims">'+lfClaim('executive',0,r.executive)+'</ul></section>'
 +'<dl class="lf-glance">'+glance.map(([k,n])=>`<div class="${k}"><dt>${n}</dt><dd dir="auto">${esc(first(k).t)}</dd></div>`).join('')+'</dl>'
 +lfTrust(r)
 +'<section><h2>'+t('گزارش کامل','Full report')+'</h2>'+LF_CHAPTERS.map(([id,fa,e,secs])=>{const n=secs.reduce((a,k)=>a+(r[k]||[]).length,0);if(!n)return '';
  return `<details class="lf-chapter" data-chapter="${id}" ${lf.open[id]?'open':''}><summary><b>${en?e:fa}</b><small>${t(lfN(n)+' نکته',n+' points')}</small></summary>`+secs.filter(k=>(r[k]||[]).length).map(k=>'<section id="sec-'+k+'"><h3>'+esc(lfL(LF_SECTIONS[k]))+'</h3><ul class="lf-claims">'+r[k].map((it,i)=>lfClaim(k,i,it)).join('')+'</ul></section>').join('')+'</details>'}).join('')+'</section>'
 +'<p class="lf-muted">'+t(`نسخهٔ ${lfN(v.n)}، ${lfDate(v.created)}، حالت ${lfL(LF_MODES[v.mode])||v.mode}، ${lfN(v.usage.calls||0)} فراخوانی`,`Version ${v.n}, ${lfDate(v.created)}, ${lfL(LF_MODES[v.mode])||v.mode} mode, ${v.usage.calls||0} calls`)+(v.usage.model&&!v.extras.demo?t('، مدل ',', model ')+'<bdi>'+esc(v.usage.model)+'</bdi>':'')+'</p>';
}

async function lfTabRender(){
 const p=lf.p,v=p.report,el=$('lfBody');if(!el)return;
 const views=v?lfGroup(lf.tab)[3]:['assumptions','evidence'];
 const sub=views.length>1?'<div class="lf-sub">'+views.map(k=>`<button data-do="lfTab:${k}" aria-pressed="${k===lf.tab}" class="${k===lf.tab?'on':''}">${lfL(LF_VIEW[k])}</button>`).join('')+'</div>':'';
 const put=h=>{el.innerHTML=sub+h};
 switch(lf.tab){
 case 'report':if(v&&v.report)put(lfReport(v));return;
 case 'graph':{
  if(!v)return;const g=await api('research_consequences',{project:p.id});
  put(lfWaves(g)+(g.value_migration.length?'<section><h2>'+t('ارزش از کجا به کجا می‌رود؟','Where does value move?')+'</h2><ul class="lf-moves">'+g.value_migration.map(x=>'<li><p>'+t('از «','From “')+'<b dir="auto">'+esc(x.from)+'</b>'+t('» به «','” to “')+'<b dir="auto">'+esc(x.to)+'</b>'+t('»','”')+'</p><small dir="auto">'+esc(x.why)+'</small></li>').join('')+'</ul></section>':''));if(lf.node)lfWaveMark();return}
 case 'opps':{
  const ops=v?(v.extras.opportunities||[]):[];
  put((ops.length?'<div class="lf-opps">'+ops.map((o,i)=>'<article class="lf-opp"><h2 dir="auto">'+esc(o.title)+'</h2><p dir="auto">'+esc(o.mechanism||o.problem)+'</p>'
    +(o.first_experiment?'<p class="lf-step"><b>'+lfL(LF_OPP.first_experiment)+'</b><span dir="auto">'+esc(o.first_experiment)+'</span></p>':'')
    +'<details class="lf-more"><summary>'+t('جزئیات','Details')+'</summary><dl>'+Object.keys(LF_OPP).filter(f=>o[f]&&f!=='first_experiment').map(f=>'<dt>'+lfL(LF_OPP[f])+'</dt><dd dir="auto">'+esc(f==='horizon'?({near:t('زود','Soon'),medium:t('میان‌مدت','Medium term'),long:t('بلندمدت','Long term')})[o[f]]||o[f]:o[f])+'</dd>').join('')+'</dl></details>'
    +'<div class="row">'+btn('lfExperiment:'+i,t('پیگیری این فرصت','Follow this opportunity'))+(ops.length>1?'<label class="lf-pick"><input type="checkbox" class="lfOppPick" value="'+i+'"> '+t('برای مقایسه','Compare')+'</label>':'')+'</div></article>').join('')+'</div>'+(ops.length>1?btn('lfOppCompare',t('مقایسهٔ انتخاب‌شده‌ها','Compare the selected ones')):'')+'<div id="lfOppCmp"></div>'
    :'<p class="lf-muted">'+t('هنوز فرصتی پیدا نشده است. شرایطت را بنویس تا بگردیم.','No opportunities yet. Describe your situation to look for some.')+'</p>')
   +panel('<h2>'+t('فرصت‌های مناسب من را پیدا کن','Find opportunities that suit me')+'</h2>'+lfF('lfCons',t('شرایط تو','Your situation'),lfTA('lfCons',t('مثلاً: تیم دو نفره، بودجهٔ کم، تهران','e.g. two-person team, small budget, Toronto'),'',2))+btn('lfDiscover',t('پیدا کن (۱ فراخوانی)','Find (1 call)'),'primary')));return}
 case 'assumptions':{
  const act=p.assumptions.filter(a=>!['SUPERSEDED','INVALIDATED'].includes(a.status)),old=p.assumptions.filter(a=>!act.includes(a));
  const row=a=>'<li class="lf-item"><p dir="auto">'+esc(a.text)+'</p><div class="lf-claim-foot">'+lfChip(a.status)+(a.origin==='model'?'<small>'+t('پیشنهاد هوش مصنوعی','Suggested by the AI')+'</small>':'')+(act.includes(a)?btn('lfWrong:'+a.id,t('این درست نیست','This is not true'),'lf-link')+'<details class="lf-more"><summary>'+t('تغییر وضعیت','Change status')+'</summary><div class="row">'+lfOpt('lfAs-'+a.id,['USER_PROVIDED','SUPPORTED','PARTIALLY_SUPPORTED','UNVERIFIED','CHALLENGED'].map(s=>[s,lfL(LF_STATUS[s])]),a.status)+btn('lfSetA:'+a.id,t('ثبت','Save'))+'</div></details>':'')+'</div></li>';
  put('<p class="lf-muted">'+t('فرض یعنی چیزی که تحلیل آن را درست می‌گیرد، بدون اینکه ثابت شده باشد.','An assumption is something the analysis takes as true without proof.')+'</p>'+(act.length?'<ul class="lf-items">'+act.map(row).join('')+'</ul>':'')
   +panel(lfF('lfNewA',t('یک فرض اضافه کن','Add an assumption'),lfIn('lfNewA',t('مثلاً: قوانین در این مدت عوض نمی‌شوند','e.g. regulations stay the same')))+btn('lfAddA',t('اضافه کن','Add')))
   +(old.length?'<details class="lf-more"><summary>'+t('فرض‌های کنارگذاشته','Dropped assumptions')+'</summary><ul class="lf-items">'+old.map(row).join('')+'</ul></details>':''));return}
 case 'evidence':{
  const [ev,cf]=await Promise.all([api('evidence_list',{project:p.id}),api('evidence_conflicts',{project:p.id})]);lf.ev=Object.fromEntries(ev.evidence.map(e=>[e.id,e]));
  put('<p class="lf-muted">'+t('خبر، گزارش یا مشاهده‌ای که می‌خواهی کنار تحلیل باشد. فقط حالت «با منابع تو» آن‌ها را به هوش مصنوعی می‌دهد.','News, reports or observations to keep with the analysis. Only the “With your sources” mode passes them to the AI.')+'</p>'
  +(cf.length?panel('<h2>'+t('منابعی که با هم نمی‌خوانند','Sources that disagree')+'</h2>'+cf.map(c=>'<p dir="auto">'+esc(c.a_title)+' / '+esc(c.b_title)+(c.note?'<br><small>'+esc(c.note)+'</small>':'')+' '+(c.status==='open'?btn('lfResolveC:'+c.id,t('حل شد','Resolved'),'lf-link'):lfChip('SUPPORTED'))+'</p>').join('')):'')
  +(ev.evidence.length?'<ul class="lf-items">'+ev.evidence.map(e=>'<li class="lf-item"><p dir="auto"><b>'+esc(e.title)+'</b></p><p class="lf-clip" dir="auto">'+esc(e.content)+'</p><div class="lf-claim-foot"><small>'+[lfL(LF_KIND[e.kind])||e.kind,e.source,lfDay(e.published)].filter(Boolean).map(esc).join(t('، ',', '))+'</small>'+(e.verified?'<span class="lf-chip lf-supported">'+t('خودت تأیید کرده‌ای','You verified this')+'</span>':'<span class="lf-chip lf-unverified">'+t('بررسی‌نشده','Not checked')+'</span>')+btn('lfRef:'+e.id,t('باز کردن','Open'),'lf-link')+(['model_inference','hypothetical'].includes(e.kind)?'':btn('lfVerify:'+e.id+':'+(e.verified?0:1),e.verified?t('پس گرفتن تأیید','Undo'):t('بررسی کردم، درست است','I checked it, it is right'),'lf-link'))+'</div></li>').join('')+'</ul>':'')
  +panel('<h2>'+t('یک منبع اضافه کن','Add a source')+'</h2>'+lfF('lfEt',t('عنوان','Title'),lfIn('lfEt',''))+lfF('lfEc',t('چه می‌گوید؟','What does it say?'),lfTA('lfEc',t('متن یا خلاصهٔ آن','The text or a summary')))+'<div class="lf-grid">'+lfF('lfEk',t('نوع','Type'),lfOpt('lfEk',Object.keys(LF_KIND).map(k=>[k,lfL(LF_KIND[k])]),'news'))+lfF('lfEs',t('از کجا','From'),lfIn('lfEs',t('نام سایت یا سازمان','Site or organisation')))+lfF('lfEu',t('لینک','Link'),lfIn('lfEu','https://','','url'))+lfF('lfEp',t('تاریخ انتشار','Published on'),lfIn('lfEp','','','date'))+'</div>'+btn('lfAddE',t('اضافه کن','Add'),'primary')
   +'<details class="lf-more"><summary>'+t('وارد کردن چند منبع با هم','Import several at once')+'</summary>'+lfF('lfImpF',t('قالب','Format'),lfOpt('lfImpF',[['csv','CSV'],['json','JSON']],'csv'))+lfF('lfImp',t('داده','Data'),lfTA('lfImp','title,content,source,url,published,kind','',5))+btn('lfImport',t('وارد کن','Import'))+'</details>'));return}
 case 'forecasts':{
  const [fl,perf]=await Promise.all([api('forecast_list',{project:p.id}),api('forecast_performance',{project:p.id})]);lf.fc=fl.forecasts;
  const act=f=>f.status==='DRAFT'?btn('lfFopen:'+f.id,t('قطعی کن','Commit'))+btn('lfFrev:'+f.id,t('اصلاح','Revise'),'lf-link'):['OPEN','UNDER_REVIEW','EXPIRED'].includes(f.status)?'<span>'+t('چه شد؟','What happened?')+'</span>'+btn('lfFres:'+f.id+':true',t('درست درآمد','It came true'))+btn('lfFres:'+f.id+':false',t('درست نبود','It did not'))+btn('lfFres:'+f.id+':partial',t('تا حدی','Partly')):'';
  put('<p class="lf-muted">'+t('یک پیش‌بینی روشن بنویس، تاریخ بگذار و بعداً ببین درست بود یا نه. این‌طور می‌فهمی به این تحلیل‌ها چقدر می‌شود تکیه کرد.','Write a clear prediction, set a date and check later whether it came true. That shows how far these analyses can be trusted.')+'</p>'
  +(perf.empty?'':'<section class="lf-score"><h2>'+t('کارنامهٔ تو','Your record')+'</h2><p>'+t(`از ${lfN(perf.overall.n)} پیش‌بینیِ بررسی‌شده، ${lfN(Math.round(perf.overall.directional_accuracy*100))}٪ درست درآمد.`,`${Math.round(perf.overall.directional_accuracy*100)}% of ${perf.overall.n} checked forecasts came true.`)+'</p>'+(perf.overall.brier!==undefined?'<small>'+t('خطای احتمال‌ها (Brier): ','Error of your probabilities (Brier): ')+'<bdi>'+perf.overall.brier+'</bdi>'+t('. هرچه کمتر بهتر؛ حدس ۵۰٪ برای همه‌چیز ','. Lower is better; saying 50% every time scores ')+'<bdi>0.25</bdi>'+t(' می‌شود.','.')+'</small>':'')+'</section>')
  +(fl.forecasts.length?'<ul class="lf-items">'+fl.forecasts.filter(f=>f.status!=='SUPERSEDED').map(f=>'<li class="lf-item"><p dir="auto">'+esc(f.statement)+'</p><div class="lf-claim-foot">'+lfChip(f.status)+(f.kind==='own_test'?'<small><b>'+t('آزمایش خودت','Your own trial')+'</b></small>':'')+(f.deadline?'<small>'+t('تا ','By ')+esc(lfDay(f.deadline))+'</small>':f.status==='DRAFT'?'<small>'+t('تاریخ ندارد','No date yet')+'</small>':'')+(f.probability!==null?'<small>'+t(`احتمال از نظر تو: ${lfN(Math.round(f.probability*100))}٪`,`Your probability: ${Math.round(f.probability*100)}%`)+'</small>':'')+'</div>'+(f.condition?'<small dir="auto">'+t('به شرط: ','Condition: ')+esc(f.condition)+'</small>':'')+(f.resolution?'<small dir="auto">'+t('راه بررسی: ','How to check: ')+esc(f.resolution)+'</small>':'')+(f.resolution_note?'<small dir="auto">'+esc(f.resolution_note)+'</small>':'')+(act(f)?'<div class="row">'+act(f)+'</div>':'')+'</li>').join('')+'</ul>':'')
  +(fl.forecasts.some(f=>f.status==='SUPERSEDED')?'<details class="lf-more"><summary>'+t('متن‌های قبلیِ پیش‌بینی‌های اصلاح‌شده','Earlier wording of revised forecasts')+'</summary><ul class="lf-items">'+fl.forecasts.filter(f=>f.status==='SUPERSEDED').map(f=>'<li class="lf-item"><p dir="auto">'+esc(f.statement)+'</p></li>').join('')+'</ul></details>':'')
  +panel('<h2>'+t('پیش‌بینی تازه','New forecast')+'</h2>'+lfF('lfFs',t('چه اتفاقی می‌افتد؟','What will happen?'),lfIn('lfFs',''))+'<div class="lf-grid">'+lfF('lfFd',t('تا چه تاریخی','By when'),lfIn('lfFd','','','date'))+lfF('lfFp',t('چند درصد احتمال می‌دهی؟','How likely, in percent?'),`<input id="lfFp" inputmode="numeric" maxlength="3" autocomplete="off">`,t('اختیاری. برنامه از خودش عددی نمی‌سازد.','Optional. The app never makes up a number.'))+lfF('lfFr',t('از کجا می‌فهمیم درست بوده؟','How will we know?'),lfIn('lfFr',''))+lfF('lfFk',t('نوع','Type'),lfOpt('lfFk',[['falsifiable',t('روشن و قابل بررسی','Clear and checkable')],['conditional',t('فقط اگر شرطی برقرار باشد','Only if a condition holds')],['qualitative',t('کلی','General')],['hypothesis',t('حدس اولیه','Early guess')],['own_test',t('آزمایش در کسب‌وکار خودم','A trial in my own business')]],'falsifiable'))+'</div>'+btn('lfAddF',t('ذخیره','Save'),'primary')));return}
 case 'decisions':{
  const ds=await api('decision_list',{project:p.id});
  put('<p class="lf-muted">'+t('تصمیمی را که بر پایهٔ این تحلیل گرفتی بنویس تا بعداً ببینی نتیجه‌اش چه شد.','Write down a decision you made from this analysis, so you can see later how it turned out.')+'</p>'
  +(ds.length?'<ul class="lf-items">'+ds.map(d=>'<li class="lf-item"><p dir="auto"><b>'+esc(d.decision)+'</b></p>'+(d.rationale?'<p dir="auto">'+esc(d.rationale)+'</p>':'')+(d.expected?'<small dir="auto">'+t('انتظار: ','Expected: ')+esc(d.expected)+'</small>':'')+'<small>'+lfDate(+d.created)+(d.review_date?t('، بازبینی: ',', review: ')+esc(lfDay(d.review_date)):'')+'</small>'
   +(d.outcome?'<p dir="auto"><b>'+t('نتیجه: ','Outcome: ')+'</b>'+esc(d.outcome)+(d.lessons?'<br><b>'+t('درس: ','Lesson: ')+'</b>'+esc(d.lessons):'')+'</p>':'<details class="lf-more"><summary>'+t('نتیجه‌اش معلوم شد؟','Do you know the outcome?')+'</summary>'+lfF('lfDo-'+d.id,t('چه شد؟','What happened?'),lfIn('lfDo-'+d.id,''))+lfF('lfDl-'+d.id,t('چه یاد گرفتی؟','What did you learn?'),lfIn('lfDl-'+d.id,''))+btn('lfRevD:'+d.id,t('ثبت نتیجه','Record the outcome'))+'</details>')+'</li>').join('')+'</ul>':'')
  +panel('<h2>'+t('تصمیم تازه','New decision')+'</h2>'+lfF('lfDd',t('چه تصمیمی گرفتی؟','What did you decide?'),lfIn('lfDd',''))+lfF('lfDr',t('چرا؟','Why?'),lfTA('lfDr','','',2))+'<div class="lf-grid">'+lfF('lfDe',t('چه نتیجه‌ای انتظار داری؟','What do you expect?'),lfIn('lfDe',''))+lfF('lfDk',t('چه چیزی ممکن است خراب شود؟','What could go wrong?'),lfIn('lfDk',''))+lfF('lfDt',t('کِی دوباره نگاه کنی؟','When to look again?'),lfIn('lfDt','','','date'))+'</div>'+btn('lfAddD',t('ذخیره','Save'),'primary')));return}
 case 'changes':{
  const ch=await api('research_changes',{project:p.id}),mon=p.monitor&&p.monitor.enabled;
  put(panel('<h2>'+t('آیا چیزی عوض شده؟','Has anything changed?')+'</h2><p>'+t('وقتی منبع تازه‌ای اضافه می‌کنی، از اینجا ببین گزارش را تغییر می‌دهد یا نه. هیچ‌چیز خودکار اجرا نمی‌شود.','After adding a source, check here whether it changes the report. Nothing runs automatically.')+'</p><div class="row">'+btn('lfRefresh:free',t('منبع تازه دارم؟ (رایگان)','Any new sources? (free)'))+btn('lfRefresh:paid',t('اثرش را بگو (۱ فراخوانی)','Explain the effect (1 call)'))+btn('lfRefresh:apply',t('گزارش را به‌روز کن (۲ فراخوانی)','Update the report (2 calls)'))+'</div>'
   +'<p>'+(mon?t('این سؤال زیر نظر است.','You are watching this question.'):t('این سؤال زیر نظر نیست.','You are not watching this question.'))+' '+btn('lfMonitor:'+(mon?0:1),mon?t('دیگر زیر نظر نباشد','Stop watching'):t('زیر نظر بگیر','Watch it'),'lf-link')+'</p>')
  +(ch.updates.length?'<ul class="lf-items">'+ch.updates.map(u=>{const m=u.summary.match(/^(\d+) evidence item/);return '<li class="lf-item"><div class="lf-claim-foot">'+lfChip(u.classification)+'<small>'+lfDate(u.created)+'</small></div><p dir="auto">'+esc(/^No evidence was added/.test(u.summary)?t('از آخرین گزارش منبع تازه‌ای نیامده است.','No new sources since the last report.'):m?t(`${lfN(m[1])} منبع تازه هست که هنوز بررسی نشده.`,`${m[1]} new source(s) not looked at yet.`):u.summary)+'</p>'+(u.affected||[]).map(a=>'<small dir="auto">'+esc(lfL(LF_SECTIONS[a.section]))+': '+esc(a.why)+'</small>').join('')+'</li>'}).join('')+'</ul>':''));return}
 case 'versions':{
  const why={demo:t('نمونه','Example'),copied:t('کپی‌شده','Copied'),analysis:t('تحلیل','Analysis'),evidence_update:t('منبع تازه','New source')};
  put('<p class="lf-muted">'+t('هیچ گزارشی پاک یا بازنویسی نمی‌شود؛ هر تحلیل یک نسخهٔ تازه می‌سازد.','No report is overwritten; each analysis creates a new version.')+'</p><ul class="lf-items">'+[...p.versions].reverse().map(x=>'<li class="lf-item"><p><b>'+t('نسخهٔ ','Version ')+lfN(x.n)+'</b></p><small>'+[lfDate(x.created),lfL(LF_MODES[x.mode])||x.mode,why[x.trigger]].filter(Boolean).map(esc).join(t('، ',', '))+'</small></li>').join('')+'</ul>'
   +(p.versions.length>1?panel('<h2>'+t('چه چیزی عوض شده؟','What changed?')+'</h2><div class="lf-grid">'+lfF('lfVa',t('از','From'),lfOpt('lfVa',p.versions.map(x=>[x.id,t('نسخهٔ ','Version ')+lfN(x.n)]),p.versions.at(-2).id))+lfF('lfVb',t('تا','To'),lfOpt('lfVb',p.versions.map(x=>[x.id,t('نسخهٔ ','Version ')+lfN(x.n)]),p.versions.at(-1).id))+'</div>'+btn('lfCompare',t('مقایسه کن','Compare'),'primary')):'')+'<div id="lfCmp">'+(lf.cmp?lfCmpHtml(lf.cmp):'')+'</div>');return}
 }
}

/** One statement: text, its reason, what it rests on, and a single button that opens everything else. */
function lfClaim(sec,i,it){
 const key=sec+':'+i,x=lf.explain[key],A=Object.fromEntries((lf.p.assumptions||[]).map(a=>[a.id,a]));
 const refs=(it.refs||[]).map(id=>lf.ev[id]?`<button class="lf-ref src" data-do="lfRef:${id}">${t('منبع: ','Source: ')}${esc(lf.ev[id].title)}</button>`:A[id]?`<button class="lf-ref asm" data-do="lfRef:${id}">${t('بر پایهٔ یک فرض','Rests on an assumption')}</button>`:'').join('')
  +((it.unsupported||[]).length&&!(it.refs||[]).some(id=>lf.ev[id])?'<span class="lf-ref nosrc">'+t('منبعی این را تأیید نمی‌کند','No source confirms this')+'</span>':'');
 return '<li class="lf-claim" id="claim-'+sec+'-'+i+'"><p dir="auto">'+esc(it.t)+'</p>'+(lfBc(it.because)?'<p class="lf-because" dir="auto">'+(lf.p.lang==='en'?'Because ':'چون ')+esc(lfBc(it.because))+'</p>':'')
 +'<div class="lf-claim-foot">'+refs+`<button class="lf-link" data-do="lfMore:${key}" aria-expanded="${!!x}">${x?t('بستن','Close'):t('بررسی این نکته','Look into this')}</button></div>`
 +(x?'<div class="lf-explain">'+x+'<div class="row">'+btn('lfCf:'+key,t('اگر درست نباشد؟ (۲ فراخوانی)','What if it is not true? (2 calls)'))+btn('lfOpp:'+key,t('چه فرصتی می‌سازد؟ (۱ فراخوانی)','What opportunity does it open? (1 call)'))+btn('lfTrack:'+key,t('بعداً بررسی کن','Check it later'))+(lf.p.versions.length>1?btn('lfPrev:'+sec,t('مقایسه با نسخهٔ قبلی','Compare with the previous version')):'')+'</div></div>':'')+'</li>';
}
/** Free lookup of what a statement rests on. Only that statement is redrawn, so the reader keeps their place. */
async function lfMore(key){
 const [sec,i]=key.split(':');
 if(lf.explain[key])delete lf.explain[key];
 else{
  const x=await api('research_explain_claim',{project:lf.p.id,section:sec,index:+i}),w=x.what_would_change_it;
  lf.explain[key]='<p><b>'+(x.evidence.length?t('این نکته به منبع وصل است.','This statement cites a source.'):x.assumptions.length?t('این نکته منبع ندارد و بر یک فرض تکیه دارد.','This statement has no source and rests on an assumption.'):t('این نکته منبع ندارد؛ استدلال هوش مصنوعی است.','This statement has no source; it is AI reasoning.'))+'</b></p>'
   +x.assumptions.map(a=>'<p dir="auto">'+t('فرض: ','Assumption: ')+esc(a.text)+' '+lfChip(a.status)+'</p>').join('')
   +(x.unresolved_refs.length?'<p class="lf-bad">'+t('به چیزی ارجاع داده که دیگر در این پروژه نیست.','It cites something that is no longer in this project.')+'</p>':'')
   +(((sec==='executive'?lf.p.report.report.executive:lf.p.report.report[sec][+i]).unsupported)||[]).map(u=>'<p dir="auto">'+t('منبعی که برداشته شد: ','Source removed: ')+esc(lf.ev[u.id]?lf.ev[u.id].title:t('منبع حذف‌شده','deleted source'))+(u.why?t('؛ دلیل: ','. Reason: ')+esc(u.why):'')+'</p>').join('')
   +(w.invalidation.length?'<p dir="auto">'+t('چه چیزی نظر را عوض می‌کند: ','What would change this: ')+esc(w.invalidation[0])+'</p>':'');
 }
 const el=$('claim-'+sec+'-'+i),items=sec==='executive'?[lf.p.report.report.executive]:lf.p.report.report[sec];
 if(el){el.outerHTML=lfClaim(sec,+i,items[+i]);$('claim-'+sec+'-'+i).querySelector('.lf-link').focus({preventScroll:true})}
}
function lfRefShow(id){
 const e=lf.ev[id],a=(lf.p.assumptions||[]).find(x=>x.id===id);
 if(e)return lfAsk({info:true,title:e.title,ok:t('بستن','Close'),body:'<p dir="auto">'+esc(e.content)+'</p><p class="lf-muted">'+esc(lfL(LF_KIND[e.kind])||e.kind)+(e.source?t('، ',', ')+esc(e.source):'')+(e.published?t('، ',', ')+esc(lfDay(e.published)):'')+'</p><p>'+(e.verified?lfChip('SUPPORTED'):t('هنوز کسی درستی این منبع را تأیید نکرده است.','Nobody has verified this source yet.'))+'</p>'+(/^https?:\/\//i.test(e.url||'')?'<p><a href="'+esc(e.url)+'" rel="noopener noreferrer nofollow" target="_blank">'+t('باز کردن منبع','Open the source')+'</a></p>':'')});
 if(a)return lfAsk({info:true,title:t('این نکته بر یک فرض تکیه دارد','This rests on an assumption'),ok:t('بستن','Close'),body:'<p dir="auto">'+esc(a.text)+'</p><p>'+lfChip(a.status)+'</p><p class="lf-muted">'+t('اگر فرض اشتباه است، در «پشتوانه ← فرض‌ها» عوضش کن.','If it is wrong, change it under Basis, Assumptions.')+'</p>'});
}

function lfCmpHtml(c){
 return '<p class="lf-muted">'+t('از نسخهٔ ','From version ')+lfN(c.from.n)+t(' تا نسخهٔ ',' to version ')+lfN(c.to.n)+'. '+t('بخش‌های تغییرکرده: ','Changed sections: ')+(c.changed_sections.length?c.changed_sections.map(k=>esc(lfL(LF_SECTIONS[k]))).join('، '):t('هیچ','none'))+'</p>'
 +Object.entries(c.changes).map(([k,d])=>'<section class="panel"><h3>'+esc(lfL(LF_SECTIONS[k]))+'</h3>'+d.removed.map(x=>'<p class="lf-del">− '+esc(x)+'</p>').join('')+d.added.map(x=>'<p class="lf-add">+ '+esc(x)+'</p>').join('')+'</section>').join('');
}

/** Consequences as ripples: the change is the drop, and each wave is one step further away and one shade fainter. */
function lfWaves(g){
 if(!g.nodes.length)return '<p class="lf-muted">'+t('این گزارش نقشهٔ پیامد ندارد.','This report has no consequence map.')+'</p>';
 lf.graph=g;
 const names=[['موج اول','اثر مستقیم'],['موج دوم','از دل موج اول'],['موج سوم','دورتر و نامطمئن‌تر']],ens=[['First wave','Direct effects'],['Second wave','Caused by the first'],['Third wave','Further away, less certain']];
 const when={near:t('زود','Soon'),medium:t('میان‌مدت','Medium term'),long:t('بلندمدت','Long term')};
 return '<p class="lf-muted">'+t('روی هر پیامد بزن تا ببینی از کجا می‌آید و به کجا می‌رسد.','Choose a consequence to see where it comes from and where it leads.')+'</p>'
 +'<div class="lf-waves"><div class="lf-drop"><span dir="auto">'+esc(lfTitle(lf.p.title))+'</span></div>'
 +[1,2,3].map(o=>{const ns=g.nodes.filter(n=>n.order===o);if(!ns.length)return '';const [a,b]=(en?ens:names)[o-1];
  return `<section class="lf-wave w${o}"><h3>${a}</h3><small>${b}</small>`+ns.map(n=>{const m=(g.edges.find(e=>e.to===n.id)||{}).mechanism;
   return `<button class="lf-node" data-id="${esc(n.id)}" data-do="lfNode:${esc(n.id)}" aria-pressed="false"><b dir="auto">${esc(n.label)}</b>${m?'<span dir="auto">'+(lf.p.lang==='en'?'Because ':'چون ')+esc(lfBc(m))+'</span>':''}<em>${esc(when[n.timing]||n.timing||'')}</em></button>`}).join('')+'</section>'}).join('')+'</div>';
}
/** Highlight the chain through the chosen consequence: everything that leads to it and everything it leads to. */
function lfWaveMark(){
 const E=lf.graph.edges,on=new Set();
 if(lf.node){const walk=(id,a,b)=>{if(on.has(a+id))return;on.add(a+id);E.filter(e=>e[a]===id).forEach(e=>walk(e[b],a,b))};walk(lf.node,'to','from');walk(lf.node,'from','to')}
 document.querySelectorAll('.lf-waves').forEach(w=>w.classList.toggle('picked',!!lf.node));
 document.querySelectorAll('.lf-node').forEach(x=>{const id=x.dataset.id;x.classList.toggle('lf-on',on.has('to'+id)||on.has('from'+id));x.setAttribute('aria-pressed',lf.node===id)});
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
 case 'lfExample':$('lfQ').value=document.querySelectorAll('.lf-examples button')[+v].textContent;$('lfQ').focus();return;
 case 'lfCreate':{
  const q=lfVal('lfQ');if(q.length<8){$('lfQ').focus();return toast(t('سؤال را کمی کامل‌تر بنویس؛ مثلاً «اگر … شود، چه اتفاقی می‌افتد؟»','Write a slightly fuller question, such as “What happens if …?”'))}
  sessionStorage.setItem('lf-q',q);
  const as=lfVal('lfAssume').split('\n').map(x=>x.trim()).filter(Boolean);
  const args={question:q,lang:en?'en':'fa'};if(lfVal('lfIndustry'))args.industry=lfVal('lfIndustry');if(lfVal('lfGeo'))args.geography=lfVal('lfGeo');if(lfVal('lfHorizon'))args.horizon=lfVal('lfHorizon');if(as.length)args.assumptions=as;
  const np=await api('research_create',args);sessionStorage.removeItem('lf-q');return lfOpen(np.id);}
 case 'lfDemo':{const d=await api('research_demo',{lang:en?'en':'fa'});return lfOpen(d.id)}
 case 'lfOpen':return lfOpen(v);
 case 'lfDue':await lfOpen(v);lf.tab='forecasts';return lfRender();
 case 'lfTab':lf.tab=v;document.querySelectorAll('.lf-tabs button').forEach(x=>{const on=x.dataset.group===lfGroup(v)[0];x.classList.toggle('on',on);x.setAttribute('aria-pressed',on)});return lfTabRender();
 case 'lfNode':lf.node=lf.node===v?null:v;return lfWaveMark();
 case 'lfMore':return lfMore(v);
 case 'lfRef':return lfRefShow(v);
 case 'lfTheme':localStorage.setItem('ow-theme',(localStorage.getItem('ow-theme')||'light')==='light'?'dark':'light');lfTheme();return;
 case 'lfInterpret':if(!await lfConfirmPaid(1,t('درک سؤال','Interpret')))return;lf.p=await api('research_interpret',{project:p.id,revision:p.revision});return lfRender();
 case 'lfPreview':{const el=$('lfPreviewBox');el.innerHTML=lfModeCard(await api('research_preview',{project:p.id}));lfModeSync();el.scrollIntoView({block:'nearest'});return}
 case 'lfRun':{
  const mode=(document.querySelector('input[name=lfMode]:checked')||{}).value||'deep';
  const pv=await api('research_preview',{project:p.id,mode});
  if(pv.blockers.length){$('lfBlock').textContent=pv.blockers.map(lfSay).join(' ');return}
  const r=await api('research_run',{project:p.id,revision:p.revision,mode,idempotency_key:'ui-'+p.id+'-'+p.revision+'-'+mode});
  await lfOpen(p.id,true);scrollTo(0,0);if(!r.done&&!r.failed)lfLoop();return}
 case 'lfContinue':{const r=await api('research_continue',{project:p.id});await lfOpen(p.id,true);if(!r.done&&!r.failed)lfLoop();return}
 case 'lfExport':return lfDownload(await api('research_export',{project:p.id,format:v}));
 case 'lfDuplicate':return lfOpen((await api('research_duplicate',{project:p.id})).id);
 case 'lfArchive':await api('research_archive',{project:p.id,revision:p.revision,...(p.status==='ARCHIVED'?{restore:true}:{})});return lfOpen(p.id,true);
 case 'lfCf':{
  const claim=(a==='executive'?p.report.report.executive:p.report.report[a][+b]).t;
  const text=await lfAsk({title:t('اگر این درست نباشد چه می‌شود؟','What if this is not true?'),body:'<p>'+t('یک نسخهٔ جدا از این سؤال با فرض زیر تحلیل می‌شود. گزارش فعلی دست نمی‌خورد. ۲ فراخوانی مدل مصرف می‌کند.','A separate copy is analysed with the assumption below. This report is not touched. It uses 2 model calls.')+'</p>',label:t('فرض تازه','New assumption'),value:t('فرض کن این درست نیست: ','Assume this is false: ')+claim.slice(0,300),required:true,ok:t('تحلیل کن (۲ فراخوانی)','Analyse (2 calls)')});
  if(!text)return;
  const r=await api('research_counterfactual',{project:p.id,text:text.slice(0,800)});await lfOpen(r.fork);if(!r.done)lfLoop();return}
 case 'lfOpp':{
  const claim=(a==='executive'?p.report.report.executive:p.report.report[a][+b]).t;
  if(!await lfConfirmPaid(1,t('پیدا کردن فرصت','Opportunity discovery')))return;
  lf.p=(await api('opportunity_discover',{project:p.id,revision:p.revision,focus:claim.slice(0,780)})).project;lf.tab='opps';return lfRender();}
 case 'lfTrack':{
  const claim=(a==='executive'?p.report.report.executive:p.report.report[a][+b]).t;
  await api('forecast_create',{project:p.id,statement:claim.slice(0,800),kind:'hypothesis'});toast(t('به «پیگیری ← پیش‌بینی‌ها» اضافه شد.','Added under Follow-up, Forecasts.'));return lfOpen(p.id,true);}
 case 'lfPrev':{
  if(p.versions.length<2)return toast(t('نسخهٔ قبلی وجود ندارد.','There is no previous version.'));
  lf.cmp=await api('research_compare',{project:p.id});lf.tab='versions';lfRender();return;}
 case 'lfCompare':lf.cmp=await api('research_compare',{project:p.id,from:lfVal('lfVa'),to:lfVal('lfVb')});$('lfCmp').innerHTML=lfCmpHtml(lf.cmp);return;
 case 'lfDiscover':if(!await lfConfirmPaid(1,t('پیدا کردن فرصت','Opportunity discovery')))return;lf.p=(await api('opportunity_discover',{project:p.id,revision:p.revision,...(lfVal('lfCons')?{constraints:lfVal('lfCons')}:{})})).project;return lfRender();
 case 'lfOppCompare':{const items=[...document.querySelectorAll('.lfOppPick:checked')].map(x=>+x.value);const c=await api('opportunity_compare',{project:p.id,items});
  $('lfOppCmp').innerHTML='<div class="scroll"><table class="lf-table"><tr><th></th>'+c.items.map(o=>'<th>'+esc(o.title)+'</th>').join('')+'</tr>'+c.fields.filter(f=>f!=='title').map(f=>'<tr><td><b>'+esc(lfL(LF_OPP[f])||f)+'</b></td>'+c.items.map(o=>'<td>'+esc(o[f]||'')+'</td>').join('')+'</tr>').join('')+'</table></div>';return}
 case 'lfExperiment':await api('opportunity_experiment',{project:p.id,index:+v});toast(t('به «پیگیری» اضافه شد.','Added to Follow-up.'));return lfOpen(p.id,true);
 case 'lfAddA':if(!lfVal('lfNewA'))return;await api('research_assumptions',{project:p.id,add:lfVal('lfNewA')});return lfOpen(p.id,true);
 case 'lfSetA':await api('research_assumptions',{project:p.id,id:v,status:lfVal('lfAs-'+v)});return lfOpen(p.id,true);
 case 'lfWrong':{
  const rep=await lfAsk({title:t('این فرض اشتباه است؟','Is this assumption wrong?'),body:'<p>'+t('گزارش فعلی حفظ می‌شود. بعد از این می‌توانی تحلیل را با فرض تازه دوباره اجرا کنی.','The current report is kept. You can then run the analysis again with the new assumption.')+'</p>',label:t('به‌جایش چه درست است؟ (اگر خالی بماند، فقط کنار گذاشته می‌شود)','What is true instead? (leave empty to just drop it)'),ok:t('ثبت کن','Save')});
  if(rep===null)return;
  const r=await api('research_change_assumption',{project:p.id,revision:p.revision,id:v,status:rep.trim()?'SUPERSEDED':'INVALIDATED',...(rep.trim()?{replacement:rep.trim().slice(0,800)}:{})});
  lf.p=r.project;lfRender();toast(t('فرض عوض شد. برای دیدن اثرش «تحلیل دوباره» را بزن.','Assumption changed. Choose Analyse again to see the effect.'));return}
 case 'lfAddE':{
  const args={project:p.id,kind:lfVal('lfEk'),title:lfVal('lfEt'),content:lfVal('lfEc')};if(lfVal('lfEs'))args.source=lfVal('lfEs');if(lfVal('lfEu'))args.url=lfVal('lfEu');if(lfVal('lfEp'))args.published=lfVal('lfEp');
  if(!args.title||!args.content)return toast(t('عنوان و متن لازم است.','Title and text are required.'));await api('evidence_add',args);return lfOpen(p.id,true);}
 case 'lfImport':{if(!$('lfImp').value.trim())return toast(t('اول داده را در کادر بگذار.','Paste the data first.'));const r=await api('evidence_import',{project:p.id,format:lfVal('lfImpF'),data:$('lfImp').value});toast(t(`${lfN(r.imported)} منبع وارد شد.`,`${r.imported} imported.`)+(r.errors.length?' '+t(`${lfN(r.errors.length)} ردیف عنوان یا متن نداشت یا پذیرفته نشد.`,`${r.errors.length} rows were missing a title or text, or were rejected.`):''));return lfOpen(p.id,true)}
 case 'lfVerify':await api('evidence_verify',{id:a,verified:b==='1'});return lfTabRender();
 case 'lfResolveC':await api('evidence_conflicts',{project:p.id,resolve:v});return lfTabRender();
 case 'lfAddF':{
  const args={project:p.id,statement:lfVal('lfFs'),kind:lfVal('lfFk')};if(!args.statement)return;if(lfVal('lfFr'))args.resolution=lfVal('lfFr');if(lfVal('lfFd'))args.deadline=lfVal('lfFd');if(lfVal('lfFp')!==''){const pc=+lfVal('lfFp').replace(/[۰-۹]/g,d=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(d));if(!(pc>=0&&pc<=100))return toast(t('احتمال باید بین ۰ تا ۱۰۰ باشد.','The probability must be between 0 and 100.'));args.probability=pc/100}
  await api('forecast_create',args);return lfOpen(p.id,true);}
 case 'lfFopen':{
  const f=lf.fc.find(x=>x.id===v),need=!f.resolution,ask={title:t('قطعی کردن پیش‌بینی','Commit to this forecast'),body:'<p>'+esc(f.statement)+'</p><p>'+t('بعد از این متنش قفل می‌شود تا مقایسهٔ بعدی منصفانه باشد.','Its text is locked after this, so the later check is fair.')+'</p>',...(need?{label:t('از کجا می‌فهمیم درست بوده؟','How will we know if it was right?'),required:true}:{}),...(f.deadline?{}:{date:t('چه تاریخی بررسی‌اش کنیم؟','When should we check it?')}),ok:t('قطعی کن','Commit')},note=await lfAsk(ask);
  if(!note)return;await api('forecast_review',{id:v,action:'open',...(need?{note}:{}),...(ask.picked?{deadline:ask.picked}:{})});return lfTabRender();}
 case 'lfFres':{const note=await lfAsk({title:t('در واقعیت چه شد؟','What actually happened?'),label:t('نتیجه و جایی که آن را دیدی','The outcome and where you saw it'),required:true,ok:t('ثبت نتیجه','Record the outcome')});if(!note)return;await api('forecast_resolve',{id:a,outcome:b,note:note.trim().slice(0,800)});return lfTabRender();}
 case 'lfFrev':{const s=await lfAsk({title:t('اصلاح پیش‌بینی','Revise the forecast'),label:t('متن تازه','New text'),value:(lf.fc.find(x=>x.id===v)||{}).statement,required:true,ok:t('ذخیره','Save')});if(!s)return;await api('forecast_review',{id:v,action:'revise',statement:s.trim().slice(0,800)});return lfTabRender();}
 case 'lfAddD':{const args={project:p.id,decision:lfVal('lfDd')};if(!args.decision)return;if(lfVal('lfDr'))args.rationale=lfVal('lfDr');if(lfVal('lfDe'))args.expected=lfVal('lfDe');if(lfVal('lfDk'))args.risks=lfVal('lfDk');if(lfVal('lfDt'))args.review_date=lfVal('lfDt');await api('decision_record',args);return lfOpen(p.id,true);}
 case 'lfRevD':if(!lfVal('lfDo-'+v))return;await api('decision_review',{id:v,outcome:lfVal('lfDo-'+v),...(lfVal('lfDl-'+v)?{lessons:lfVal('lfDl-'+v)}:{})});return lfTabRender();
 case 'lfRefresh':{
  if(v!=='free'&&!await lfConfirmPaid(v==='apply'?2:1,t('به‌روزرسانی با شواهد','Evidence update')))return;
  const r=await api('research_refresh',{project:p.id,revision:p.revision,...(v!=='free'?{paid:true}:{}),...(v==='apply'?{apply:true}:{})});
  toast(lfL(LF_STATUS[r.classification]));lf.tab='changes';return lfOpen(p.id,true);}
 case 'lfMonitor':await api('research_monitor',{project:p.id,revision:p.revision,enabled:v==='1'});return lfOpen(p.id,true);
 }
}
