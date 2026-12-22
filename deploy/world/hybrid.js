'use strict';
// Open World 1.8 research view: question → interpretation → world → answer, with details on demand.
let hw={q:'',contract:null,est:null,world:null,report:null,explain:null,futures:null,worlds:null,attach:null,mode:'economical',advanced:{}};
const HW_MODES=()=>[['offline',t('آفلاین · بدون هزینه','Offline · no cost')],['economical',t('اقتصادی · تا ۴ فراخوان','Economical · up to 4 calls')],['balanced',t('متوازن · تا ۱۰ فراخوان','Balanced · up to 10 calls')],['deep',t('عمیق · تا ۲۴ فراخوان','Deep · up to 24 calls')]];
const HW_STATUS={verified:['تأییدشده','verified'],user:['ورودی کاربر','user-provided'],ai_hypothesis:['فرضیهٔ مدل','AI hypothesis'],simulated:['مشاهدهٔ شبیه‌سازی','simulated'],inferred:['استنباط','inferred'],unknown:['نامعلوم','unknown'],user_defined:['ورودی کاربر','user-provided'],measured:['اندازه‌گیری‌شده','measured'],estimated:['برآورد','estimated']};
const HW_STATE={equilibrium:['تعادل سالم','healthy equilibrium'],waiting_for_delayed_effects:['انتظار برای اثرهای تأخیری','waiting for delayed effects'],rational_waiting:['صبر منطقی','rational waiting'],resource_exhaustion:['تمام شدن منابع','resource exhaustion'],missing_actions:['گزینهٔ مناسب وجود ندارد','missing actions'],repeated_actions:['تکرار اقدام‌ها','repeated actions'],unexplained_stagnation:['رکود بی‌توضیح','unexplained stagnation'],broken_structure:['ساختار علّی ناقص','broken causal structure'],active:['فعال','active']};
const hwL=(map,k)=>map[k]?t(map[k][0],map[k][1]):esc(k);
const hwBadge=s=>'<span class="hwBadge hw-'+esc(s)+'">'+hwL(HW_STATUS,s)+'</span>';
const hwArea=(id,name,value='',rows=3)=>`<label>${name}<textarea id="${id}" rows="${rows}" maxlength="3000">${esc(value)}</textarea></label>`;
const hwVal=id=>($(id)?.value??'').trim();
const hwLines=id=>hwVal(id).split('\n').map(x=>x.trim()).filter(Boolean).slice(0,8);

async function hwHome(){
 view='hw';hw.world=null;hw.report=null;hw.explain=null;hw.futures=null;layout();
 hw.worlds=await api('world_list');hwRender();scrollTo(0,0);
}
function hwRender(){
 view='hw';
 if(hw.world)return hwResult();
 const a=hw.advanced;
 app.innerHTML='<section class="hero build free hwStart"><span class="tag">OPEN WORLD / 1.8 · '+t('پژوهش ترکیبی','HYBRID RESEARCH')+'</span><h1>'+t('چه تغییری را می‌خواهی بررسی کنی؟','What change do you want to explore?')+'</h1>'+
 '<label class="sr">'+t('سؤال پژوهش','Research question')+'<textarea id="hwQ" rows="3" maxlength="3000" placeholder="'+t('مثلاً: اگر هزینهٔ تولید نرم‌افزار طی سه سال ۹۰ درصد کاهش یابد چه می‌شود؟','e.g. What if software production costs fall by 90% over three years?')+'">'+esc(hw.q)+'</textarea></label>'+
 detail(t('تنظیمات پیشرفته (اختیاری)','Advanced settings (optional)'),'<div class="hwFields">'+field('hwIndustry',t('صنعت','Industry'),'text',a.industry||'')+field('hwGeo',t('جغرافیا','Geography'),'text',a.geo||'')+sel('hwMode',t('عمق و هزینهٔ هوش مصنوعی','AI depth and cost'),HW_MODES(),hw.mode)+field('hwBudget',t('سقف فراخوان مدل (اختیاری)','Maximum model calls (optional)'),'number',a.budget||'')+'</div>'+hwArea('hwAssume',t('فرض‌ها (هر خط یکی)','Assumptions (one per line)'),a.assume||'')+hwArea('hwExclude',t('خارج از دامنه (هر خط یکی)','Exclusions (one per line)'),a.exclude||'')+hwArea('hwEvidence',t('شواهد اولیه (هر خط یکی، با منبع)','Initial evidence (one per line, with source)'),a.evidence||'')+'<small>'+t('شواهد بعد از ساخت جهان در بخش «شواهد» ثبت می‌شوند.','Evidence is registered in the Evidence view after the world exists.')+'</small>')+
 '<div class="row">'+btn('hwPreview',t('خواندن سؤال · رایگان','Read the question · free'),'primary')+'</div></section>'+
 (hw.contract?hwContractPanel():'')+
 (hw.worlds&&hw.worlds.length?panel('<h2>'+t('جهان‌های ذخیره‌شده','Saved worlds')+'</h2>'+hw.worlds.slice(0,12).map(w=>'<div class="line spread"><div>'+esc(w.title)+'<br><small><bdi>'+short(w.id)+'</bdi> · '+t('دوره ','Period ')+w.last_turn+'</small></div>'+btn('hwOpen:'+w.id,t('نمای پژوهش','Research view'))+'</div>').join('')):'');
}
function hwCapture(){
 if($('hwQ'))hw.q=$('hwQ').value;
 if($('hwMode'))hw.mode=$('hwMode').value;
 if($('hwIndustry'))hw.advanced={industry:hwVal('hwIndustry'),geo:hwVal('hwGeo'),budget:hwVal('hwBudget'),assume:$('hwAssume').value,exclude:$('hwExclude').value,evidence:$('hwEvidence').value};
 if($('hwDriver')&&hw.contract){
  const c=hw.contract;c.driver.label=hwVal('hwDriver');c.direction=hwVal('hwDir');c.magnitude_pct=hwVal('hwMag')===''?null:+hwVal('hwMag');c.change=hwVal('hwChange');
  c.duration=c.change==='gradual'&&hwVal('hwDur')!==''?{value:+hwVal('hwDur'),unit:hwVal('hwDurUnit')}:null;c.time_unit=hwVal('hwUnit');
 }
}
function hwContractBody(){
 const c=hw.contract,a=hw.advanced;
 return {question:hw.q,driver:{label:c.driver.label||''},direction:c.direction,magnitude_pct:c.magnitude_pct,change:c.change,duration:c.duration,time_unit:c.time_unit,
  scope:{geography:a.geo||'',industry:a.industry||''},assumptions:(a.assume||'').split('\n').map(x=>x.trim()).filter(Boolean).slice(0,8),exclusions:(a.exclude||'').split('\n').map(x=>x.trim()).filter(Boolean).slice(0,8),confirmed:true};
}
function hwContractPanel(){
 const c=hw.contract,u=[['week',t('هفته','week')],['month',t('ماه','month')],['quarter',t('فصل','quarter')]];
 const est=hw.est?'<ul class="hwEst">'+HW_MODES().map(([k,l])=>'<li><b>'+l+'</b>: '+(hw.est[k].max?(hw.est[k].min===hw.est[k].max?t('حداکثر ','at most ')+hw.est[k].max:hw.est[k].min+'–'+hw.est[k].max)+t(' فراخوان',' calls'):t('بدون فراخوان','no calls'))+'</li>').join('')+'</ul>':'';
 const notes=(c.notes||[]).map(n=>'<li>'+esc(n)+'</li>').join('');
 const worlds=(hw.worlds||[]).map(w=>[w.id,w.title+' · '+short(w.id)]);
 return panel('<h2>'+t('برداشت من از سؤال؛ قبل از اجرا اصلاح کن','How I read the question; correct it before running')+'</h2>'+(notes?'<ul class="warning">'+notes+'</ul>':'')+
 '<div class="hwFields">'+field('hwDriver',t('متغیر محرک','Driver'),'text',c.driver.label||'')+sel('hwDir',t('جهت','Direction'),[['down',t('کاهش','decrease')],['up',t('افزایش','increase')]],c.direction||'down')+field('hwMag',t('اندازه (درصد)','Magnitude (%)'),'number',c.magnitude_pct??'')+
 sel('hwChange',t('نوع تغییر','Type of change'),[['gradual',t('تدریجی','gradual')],['instant',t('ناگهانی','instantaneous')]],c.change)+field('hwDur',t('مدت','Duration'),'number',c.duration?c.duration.value:'')+
 sel('hwDurUnit',t('واحد مدت','Duration unit'),[['year',t('سال','years')],['quarter',t('فصل','quarters')],['month',t('ماه','months')],['week',t('هفته','weeks')]],c.duration?c.duration.unit:'year')+sel('hwUnit',t('هر دوره','Each period'),u,c.time_unit)+'</div>'+
 '<p class="muted">'+t('تغییر تدریجی به‌صورت روند در طول مدت اجرا می‌شود و در روز اول کامل اعمال نمی‌شود.','A gradual change runs as a trend over its duration; it is not applied in full on day one.')+'</p>'+est+
 '<div class="row">'+(home.storyReady?btn('hwCreate',t('ساخت جهان · ۱ فراخوان پولی','Build the world · 1 paid call'),'primary'):'<span class="tag">'+t('ساخت با مدل غیرفعال است؛ می‌توانی قرارداد را به یک جهان ذخیره‌شده وصل کنی.','Model creation is unavailable; attach the contract to a saved world.')+'</span>')+'</div>'+
 (worlds.length?detail(t('اتصال به جهان ذخیره‌شده · بدون هزینه','Attach to a saved world · no cost'),sel('hwAttachId',t('جهان','World'),worlds,hw.attach?.id)+btn('hwAttachLoad',t('انتخاب','Select'))+
  (hw.attach?sel('hwAttachNode',t('کدام متغیر محرک است؟','Which variable is the driver?'),hw.attach.nodes.map((n,i)=>[i,n]),0)+btn('hwAttach',t('اتصال و اصلاح روند محرک','Attach and set the driver trend'),'primary'):''),!!hw.attach):''));
}
async function hwLoad(id){
 const [w,r]=await Promise.all([api('world_preview',{id}),api('world_export_report',{id})]);
 hw.world=w;hw.report=r;view='hw';hwRender();
}
const hwArgs=()=>({id:hw.world.id,revision:hw.world.revision});
function hwResult(){
 const w=hw.world,r=hw.report,h=w.hybrid||{mode:'offline',budget:0,used:0},d=r.diagnostics;
 const latest=w.turn===w.latest;
 const moves=r.what_happened.map(m=>{const i=w.nodes.indexOf(m.node);return '<div class="line spread"><div><b>'+esc(m.node)+'</b> <bdi>'+num(m.from??0)+' → '+num(m.to)+'</bdi> '+(m.change===null?'':signed(m.change))+'</div>'+(w.turn>0?btn('hwWhy:'+i,t('چرا؟','Why?')):'')+'</div>'}).join('');
 const why=r.why.length?r.why.map(a=>'<li>'+t('دورهٔ ','Period ')+a.period+': '+esc(a.actor)+' — '+esc(a.action)+(a.manual?' · '+t('تصمیم کاربر','user decision'):'')+'</li>').join(''):'<li>'+t('در دوره‌های اخیر اقدامی ثبت نشده است.','No recent actions.')+'</li>';
 const next=r.what_next.length?r.what_next.map(n=>'<li>'+(n.trend?t('روند ','Trend on ')+esc(n.trend)+t(' تا دورهٔ ',' until period ')+n.ends_period:t('دورهٔ ','Period ')+n.period+': '+esc(n.variable)+' '+signed(n.amount)+' · '+esc(n.from))+'</li>').join(''):'<li>'+t('اثر زمان‌بندی‌شده‌ای در سه دورهٔ آینده نیست.','No scheduled effects in the next three periods.')+'</li>';
 const assume=r.key_assumptions.map(a=>'<li>'+esc(a.link)+' <bdi>'+a.weight+'</bdi> '+hwBadge(a.kind)+'</li>').join('');
 const monitor=r.monitor.length?r.monitor.map(m=>'<li>'+esc(m)+'</li>').join(''):'<li>'+t('هنوز شاخصی برای پایش پیشنهاد نشده است.','No indicators proposed yet.')+'</li>';
 const dec=r.decisions.map(x=>'<li><b>'+esc(x.actor)+'</b>: '+esc(x.recommended)+(x.alternatives.length?' · '+t('جایگزین‌ها: ','alternatives: ')+esc(x.alternatives.join('، ')):'')+'</li>').join('');
 const explain=hw.explain?panel('<h3>'+t('چرا این اتفاق افتاد؟','Why did this happen?')+' · '+t('دورهٔ ','period ')+hw.explain.turn+'</h3>'+hw.explain.variables.map(v=>'<div class="flow"><b>'+esc(v.name)+'</b> <bdi>'+num(v.from)+' → '+num(v.to)+'</bdi>'+(v.causes.length?'<ul>'+v.causes.map(c=>'<li>'+signed(c.amount)+' · '+hwCause(c)+'</li>').join('')+'</ul>':'<p>'+esc(v.note)+'</p>')+'</div>').join('')+btn('hwCloseWhy',t('بستن','Close'))):'';
 app.innerHTML='<section class="hero uw"><span class="tag">'+t('شبیه‌سازی شرطی، نه پیش‌بینی','Conditional simulation, not a forecast')+'</span><h1>'+esc(w.title)+'</h1><p>'+esc(r.question)+'</p><small>'+t('دورهٔ ','Period ')+w.turn+' · '+esc(w.unit)+' · '+hwL(Object.fromEntries(HW_MODES().map(([k,l])=>[k,[l,l]])),h.mode)+' · '+t('فراخوان مدل: ','model calls: ')+h.used+'/'+h.budget+(h.degraded?' · '+t('بخشی از دوره‌ها بدون مدل اجرا شد','some periods ran without the model'):'')+'</small></section>'+
 (latest?'<div class="row hwControls">'+btn('hwStep',t('یک دوره جلو','Advance one period'),'primary')+btn('hwRun',t('شش دوره جلو','Advance six periods'))+sel('hwSetMode',t('حالت','Mode'),HW_MODES(),h.mode)+btn('hwApplyMode',t('تغییر حالت (شاخهٔ تازه)','Change mode (new branch)'))+'</div>':'<p class="warning">'+t('این یک دورهٔ گذشته است.','This is an earlier period.')+' '+btn('hwOpen:'+w.id,t('آخرین دوره','Latest period'))+'</p>')+
 explain+
 detail(t('الف · خلاصهٔ مدیریتی','A · Executive summary'),'<div class="two"><div><h3>'+t('چه شد؟','What happened?')+'</h3>'+moves+'</div><div><h3>'+t('چرا؟','Why?')+'</h3><ul>'+why+'</ul><h3>'+t('بعد چه ممکن است بشود؟','What might happen next?')+'</h3><ul>'+next+'</ul></div></div><div class="two"><div><h3>'+t('مهم‌ترین فرض‌ها','Assumptions that matter most')+'</h3><ul>'+assume+'</ul></div><div><h3>'+t('چه چیزی را پایش کنیم؟','What to monitor')+'</h3><ul>'+monitor+'</ul><h3>'+t('تصمیم‌های در دسترس','Available decisions')+'</h3><ul>'+dec+'</ul></div></div>',true)+
 detail(t('ب · خط زمان','B · Timeline'),hwTimeline())+
 detail(t('ج · روابط علّی','C · Causal relationships'),hwLinks())+
 detail(t('د · بازیگران و تصمیم‌ها','D · Actors and decisions'),hwActors())+
 detail(t('ه · تحولات نوظهور','E · Emerging developments'),hwProposals())+
 detail(t('و · آینده‌های بدیل','F · Alternative futures'),hwFuturesView())+
 detail(t('ز · شواهد و فرض‌ها','G · Evidence and assumptions'),hwEvidenceView())+
 detail(t('ح · جزئیات فنی','H · Technical diagnostics'),hwDiagnostics())+
 '<div class="row hwExport">'+btn('hwPrint',t('چاپ گزارش','Print report'))+btn('hwMd',t('دانلود Markdown','Download Markdown'))+btn('hwJson',t('دانلود JSON','Download JSON'))+btn('hwHome',t('پژوهش تازه','New research'))+btn('gwOpen:'+w.id,t('نمای شبیه‌ساز','Simulator view'))+'</div>';
}
function hwCause(c){
 const k={trend:t('روند','trend'),delayed_effect:t('اثر تأخیری','delayed effect'),event:t('رویداد','event'),action:t('اقدام','action')}[c.kind]||c.kind;
 return k+' · '+esc(c.detail)+(c.decided_by?' · '+({user:t('تصمیم کاربر','user decision'),ai:t('پیشنهاد مدل، تأییدشده','model proposal, validated'),numeric:t('امتیاز عددی','numeric score')}[c.decided_by]||esc(c.decided_by)):'')+(c.reason?' · «'+esc(c.reason)+'»':'');
}
function hwTimeline(){
 const w=hw.world,p=(w.hybrid?.periods||[]).slice().reverse();
 if(!p.length)return '<p>'+t('هنوز دوره‌ای در حالت پژوهش اجرا نشده است.','No research periods yet.')+'</p>';
 return p.slice(0,24).map(x=>'<div class="line"><div class="spread"><b>'+t('دورهٔ ','Period ')+x.period+' · '+hwL(HW_STATE,x.state)+'</b>'+btn('hwWhyT:'+x.period,t('چرا؟','Why?'))+'</div><small>'+(x.triggers.length?t('محرک بازبینی: ','Review triggers: ')+esc(x.triggers.join(', '))+' · '+t('فراخوان: ','call: ')+esc(x.call??'—'):t('بدون فراخوان مدل','no model call'))+'</small><ul>'+x.decisions.filter(d=>d.source!=='numeric'||d.option!==undefined).map(d=>{const a=w.actors[d.actor];if(!a)return '';const name=d.option<a.options.length?a.options[d.option][0]:t('صبر','Wait');return '<li>'+esc(a.name)+': '+esc(name)+' · '+({manual:t('کاربر','user'),ai:t('مدل','model'),numeric:t('عددی','numeric')}[d.source])+(d.reason?' · «'+esc(d.reason)+'»':'')+(d.option<a.options.length?' '+btn('hwCf:'+d.actor+'.'+x.period,t('اگر نمی‌شد؟','What if not?')):'')+'</li>'}).join('')+(x.rejected||[]).map(r=>'<li class="neg">'+t('رد شد: ','Rejected: ')+esc(r.reason)+'</li>').join('')+'</ul></div>').join('');
}
function hwLinks(){
 const w=hw.world;
 return '<div class="scroll"><table><tr><th>'+t('رابطه','Link')+'</th><th>'+t('وزن','Weight')+'</th><th>'+t('تأخیر','Delay')+'</th><th>'+t('منشأ','Source')+'</th><th>'+t('وضعیت','Status')+'</th></tr>'+w.edges.map((e,i)=>{const m=(w.edge_meta||{})[i]||{kind:'unknown',status:'active',history:[]};return '<tr><td>'+esc(w.nodes[e[0]])+' → '+esc(w.nodes[e[1]])+'</td><td>'+e[2]+'</td><td>'+e[3]+'</td><td>'+hwBadge(m.kind)+'</td><td>'+esc(m.status)+(m.history.length?'<br><small>'+m.history.map(h=>t('دورهٔ ','P')+h.period+': '+esc(h.event)+(h.reason?' · '+esc(h.reason):'')).join('<br>')+'</small>':'')+'</td></tr>'}).join('')+'</table></div>'+
 ((w.qualitative||[]).length?'<h3>'+t('روابط کیفی','Qualitative links')+'</h3><ul>'+w.qualitative.map(q=>'<li>'+esc(q.from)+' → '+esc(q.to)+': '+esc(q.description)+' '+hwBadge(q.status)+'</li>').join('')+'</ul>':'');
}
function hwActors(){
 const w=hw.world;
 return w.actors.map((a,i)=>{const d=a.dossier||{};const list=k=>(d[k]||[]).map(x=>'<li>'+esc(x.text)+' '+hwBadge(x.status)+'</li>').join('');
  return '<div class="flow"><h3>'+esc(a.name)+'</h3><p>'+esc(a.intent)+' · '+t('بودجه ','budget ')+'<bdi>'+num(a.budget)+'</bdi></p>'+
  '<ul>'+list('public_objectives')+list('beliefs')+list('constraints')+'</ul>'+((d.private_objectives||[]).length?'<small>'+t('هدف‌های خصوصی فقط به همین بازیگر نشان داده می‌شوند:','Private objectives, shown only to this actor:')+'</small><ul>'+list('private_objectives')+'</ul>':'')+
  ((d.unknown_information||[]).length?'<small>'+t('نمی‌داند:','Does not know:')+'</small><ul>'+list('unknown_information')+'</ul>':'')+
  ((a.episodic||[]).length?detail(t('حافظه','Memory')+' ('+a.episodic.length+')','<ul>'+a.episodic.map(m=>'<li>'+t('دورهٔ ','P')+m.period+': '+esc(m.event)+' · '+esc(m.interpretation)+(m.observed?'':' · '+t('مشاهده‌نشده','not observed'))+'</li>').join('')+'</ul>'):'')+(d.current_strategy?'<p>'+t('راهبرد فعلی: ','Current strategy: ')+esc(d.current_strategy)+'</p>':'')+'</div>'}).join('');
}
function hwProposals(){
 const p=hw.world.proposals||[],c=hw.world.consequences||[];
 const st={PROPOSED:t('پیشنهادشده','proposed'),VALIDATED:t('معتبر، منتظر تصمیم','validated, awaiting decision'),REJECTED:t('ردشده','rejected'),ACCEPTED:t('پذیرفته‌شده','accepted'),APPLIED:t('اعمال‌شده','applied')};
 return (p.length?p.map((x,i)=>'<div class="line"><b>'+esc(x.kind)+'</b> · '+st[x.status]+(x.speculative?' · '+t('گمانه‌ای','speculative'):'')+'<br><small>'+esc(x.why||x.rejection||'')+(x.invalidated_by?' · '+t('باطل می‌شود اگر: ','invalidated if: ')+esc(x.invalidated_by):'')+'</small>'+(x.status==='VALIDATED'&&hw.world.turn===hw.world.latest?'<div class="row">'+btn('hwDecide:'+i+'.accept',t('پذیرش (شاخهٔ تازه)','Accept (new branch)'),'primary')+btn('hwDecide:'+i+'.reject',t('رد','Reject'))+'</div>':'')+'</div>').join(''):'<p>'+t('هنوز پیشنهاد ساختاری نیست.','No structural proposals yet.')+'</p>')+
 (c.length?'<h3>'+t('پیامدهای احتمالی (فرضیهٔ مدل)','Possible consequences (model hypotheses)')+'</h3>'+c.map(x=>'<div class="flow"><b>'+t('مرتبهٔ ','Order ')+x.order+'</b>: '+esc(x.cause)+' → '+esc(x.mechanism)+' → '+esc(x.affected)+'<br><small>'+esc(x.time_range)+' · '+t('فرض: ','assumption: ')+esc(x.assumption)+' · '+t('توضیح رقیب: ','competing: ')+esc(x.competing)+' · '+t('شاخص: ','indicator: ')+esc(x.indicator)+' · '+t('عدم قطعیت: ','uncertainty: ')+esc(x.uncertainty)+'</small></div>').join(''):'');
}
function hwFuturesView(){
 const w=hw.world,driver=w.contract?.driver?.node,nodes=w.nodes.map((n,i)=>[i,n]).filter(([i])=>i!==driver);
 const f=hw.futures?hwCompareView(hw.futures):'';
 return '<p>'+t('دو آیندهٔ متفاوت بساز؛ محرک اصلی ثابت می‌ماند. شاخه‌ها بدون مدل اجرا می‌شوند و احتمال ندارند.','Build two different futures; the main driver stays fixed. Branches run without the model and carry no probabilities.')+'</p>'+
 '<div class="hwFields">'+field('hwFaLabel',t('نام آیندهٔ الف','Future A name'),'text',t('رابطهٔ ضعیف‌تر','Weaker link'))+sel('hwFaEdge',t('رابطه','Link'),w.edges.map((e,i)=>[i,w.nodes[e[0]]+' → '+w.nodes[e[1]]]),0)+field('hwFaWeight',t('وزن تازه (−۱ تا ۱)','New weight (−1 to 1)'),'number','0')+
 field('hwFbLabel',t('نام آیندهٔ ب','Future B name'),'text',t('شوک بیرونی','External shock'))+sel('hwFbNode',t('متغیر','Variable'),nodes,nodes[0]?.[0])+field('hwFbSize',t('اندازهٔ شوک (−۳۰ تا ۳۰)','Shock size (−30 to 30)'),'number','15')+field('hwFPeriods',t('چند دوره؟','How many periods?'),'number','6')+'</div>'+
 (w.turn===w.latest?btn('hwFutures',t('ساخت و مقایسه','Build and compare'),'primary'):'')+f;
}
function hwCompareView(c){
 return '<h3>'+t('مقایسه در دورهٔ ','Comparison at period ')+c.turn+'</h3><p class="muted">'+esc(c.note)+'</p><div class="scroll"><table><tr><th>'+t('متغیر','Variable')+'</th>'+c.labels.map(l=>'<th>'+(l==='reference'?t('مرجع','reference'):esc(l))+'</th>').join('')+'<th>'+t('نقطهٔ جدایی','Turning point')+'</th></tr>'+
 c.divergent.map(d=>'<tr><td>'+esc(d.node)+'<br><small>'+esc(d.direct_assumption_differences.join(' · '))+'</small></td>'+d.values.map(v=>'<td>'+num(v)+'</td>').join('')+'<td>'+(d.turning_point??'—')+'</td></tr>').join('')+'</table></div>'+
 '<p>'+t('مشترک در همه: ','Common to all: ')+(c.common.map(x=>esc(x.node)).join('، ')||'—')+'</p><p>'+t('گزینه‌های مقاوم: ','Robust options: ')+(c.robust_options.map(x=>esc(x.actor+': '+x.option)).join('، ')||'—')+'</p>'+
 '<div class="row">'+c.branches.map((id,i)=>btn('hwOpen:'+id,t('باز کردن ','Open ')+(c.labels[i]==='reference'?t('مرجع','reference'):esc(c.labels[i])))).join('')+'</div>';
}
function hwEvidenceView(){
 const w=hw.world,e=w.evidence_registry||[];
 const rel=['official','peer_reviewed','reputable_media','industry_report','expert','anecdotal','unknown'].map(x=>[x,x.replace('_',' ')]);
 return (e.length?e.map(x=>'<div class="line"><b><bdi>'+esc(x.id)+'</bdi></b> · '+esc(x.source)+(x.date?' · '+esc(x.date):'')+' · '+esc(x.reliability)+' · '+esc(x.status)+'<br>'+esc(x.description)+(x.conflicts.length?'<p class="warning">'+x.conflicts.map(c=>esc(c.what)).join('<br>')+'</p>':'')+'</div>').join(''):'<p>'+t('هنوز شاهدی ثبت نشده است. شواهد بدون تأیید «تأییدنشده» می‌مانند.','No evidence yet. Evidence stays unverified unless you mark it.')+'</p>')+
 (w.turn===w.latest?detail(t('افزودن شاهد','Add evidence'),'<div class="hwFields">'+field('hwEvSource',t('منبع','Source'))+field('hwEvDate',t('تاریخ (YYYY-MM-DD)','Date (YYYY-MM-DD)'))+sel('hwEvRel',t('اعتبار منبع','Reliability'),rel,'unknown')+sel('hwEvStatus',t('وضعیت','Status'),[['unverified',t('تأییدنشده','unverified')],['verified',t('تأییدشده','verified')],['disputed',t('مورد اختلاف','disputed')]],'unverified')+'</div>'+hwArea('hwEvDesc',t('شرح','Description'),'',2)+
 '<div class="hwFields">'+sel('hwEvEdge',t('ادعا دربارهٔ رابطه (اختیاری)','Claim about a link (optional)'),[['',t('بدون ادعا','no claim')]].concat(w.edges.map((x,i)=>[i,w.nodes[x[0]]+' → '+w.nodes[x[1]]])),'')+sel('hwEvSign',t('جهت رابطه طبق شاهد','Direction per evidence'),[['1',t('مثبت','positive')],['-1',t('منفی','negative')]],'1')+'</div>'+btn('hwEvAdd',t('ثبت شاهد','Add evidence'),'primary')):'');
}
function hwDiagnostics(){
 const r=hw.report,w=hw.world,log=(w.hybrid?.log||[]).slice(-20).reverse();
 return '<h3>'+t('بررسی‌های سازگاری','Consistency checks')+'</h3><ul>'+(r.checks.length?r.checks.map(c=>'<li class="'+(c.severity==='error'?'neg':'')+'"><b>'+esc(c.code)+'</b> · '+esc(c.detail)+'</li>').join(''):'<li>'+t('مشکلی پیدا نشد.','No issues found.')+'</li>')+'</ul>'+
 '<h3>'+t('وضعیت دوره‌ها','Period states')+'</h3><p>'+Object.entries(r.diagnostics.states||{}).map(([k,v])=>hwL(HW_STATE,k)+': '+v).join(' · ')+'</p>'+
 '<h3>'+t('فراخوان‌های مدل','Model calls')+'</h3>'+(log.length?'<div class="scroll"><table><tr><th>'+t('دوره','Period')+'</th><th>'+t('هدف','Purpose')+'</th><th>'+t('نتیجه','Status')+'</th><th>ms</th></tr>'+log.map(x=>'<tr><td>'+x.period+'</td><td>'+esc(x.purpose)+'</td><td>'+esc(x.status)+(x.error?' · '+esc(x.error):'')+'</td><td>'+x.ms+'</td></tr>').join('')+'</table></div>':'<p>'+t('بدون فراخوان.','No calls.')+'</p>');
}
function hwDownload(name,type,text){const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([text],{type}));a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}
function hwRequest(){return Array.from(crypto.getRandomValues(new Uint8Array(8)),x=>x.toString(16).padStart(2,'0')).join('')}
async function hwAction(k,v){
 hwCapture();
 if(k==='hwHome'){hw.contract=null;hw.est=null;hw.attach=null;return hwHome()}
 if(k==='hwPreview'){
  if(hw.q.trim().length<8)return toast(t('سؤال را کامل‌تر بنویس.','Write a fuller question.'));
  const r=await api('world_hybrid_preview',{prompt:hw.q,lang:en?'en':'fa',mode:hw.mode});
  hw.contract=r.contract;hw.est=r.estimates;if(!hw.worlds)hw.worlds=await api('world_list');hwRender();$('hwDriver')?.focus();return;
 }
 if(k==='hwCreate'){
  const budget=hw.advanced.budget?+hw.advanced.budget:undefined;
  if(hw.mode==='offline')return toast(t('برای ساخت با مدل، حالتی غیر از آفلاین انتخاب کن.','Choose a mode other than offline to build with a model.'));
  if(!confirm(t('یک فراخوان پولی برای ساخت جهان انجام می‌شود. ادامه می‌دهی؟','This makes one paid model call to build the world. Continue?')))return;
  const r=await api('world_hybrid_create',Object.assign({prompt:hw.q,lang:en?'en':'fa',mode:hw.mode,contract:hwContractBody()},budget?{budget}:{}));
  return hwLoad(r.id);
 }
 if(k==='hwAttachLoad'){const id=hwVal('hwAttachId');const w=await api('world_preview',{id});hw.attach={id,revision:w.revision,nodes:w.nodes,unit:w.unit};return hwRender()}
 if(k==='hwAttach'){
  const c=hwContractBody();c.driver.node=+hwVal('hwAttachNode');
  const u=String(hw.attach.unit||'').toLowerCase(),map=[['week',/week|هفته/],['month',/month|ماه/],['quarter',/quarter|فصل/]].find(([,r])=>r.test(u));
  if(map&&map[0]!==c.time_unit){c.time_unit=map[0];toast(t('واحد دوره مطابق جهان انتخابی تنظیم شد.','Period unit set to match the selected world.'))}
  const r=await api('world_hybrid_setup',{id:hw.attach.id,revision:hw.attach.revision,contract:c,mode:hw.mode,repair:true,commit:true});
  hw.attach=null;if(r.issues?.some(x=>x.severity==='error'))toast(r.issues.filter(x=>x.severity==='error').map(x=>x.detail).join(' '));
  return hwLoad(r.id);
 }
 if(k==='hwOpen'){hw.explain=null;hw.futures=null;return hwLoad(v)}
 const w=hw.world;
 if(k==='hwStep'){const r=await api('world_hybrid_step',Object.assign(hwArgs(),{request:hwRequest()}));hw.explain=null;return hwLoad(r.id)}
 if(k==='hwRun'){
  let r=await api('world_hybrid_run',Object.assign(hwArgs(),{periods:6,request:hwRequest()}));
  while(r.remaining>0){r=await api('world_hybrid_run',{id:r.id,revision:r.revision,periods:r.remaining})}
  hw.explain=null;return hwLoad(r.id);
 }
 if(k==='hwApplyMode'){const r=await api('world_hybrid_setup',Object.assign(hwArgs(),{mode:hwVal('hwSetMode'),commit:true}));return hwLoad(r.id)}
 if(k==='hwWhy'){hw.explain=await api('world_explain_event',{id:w.id,turn:w.turn,node:+v});hwRender();return scrollTo(0,0)}
 if(k==='hwWhyT'){hw.explain=await api('world_explain_event',{id:w.id,turn:+v});hwRender();return scrollTo(0,0)}
 if(k==='hwCloseWhy'){hw.explain=null;return hwRender()}
 if(k==='hwCf'){
  const [actor,turn]=v.split('.').map(Number);
  if(!confirm(t('یک شاخهٔ تازه ساخته می‌شود که در آن این اقدام انجام نشده است. ادامه؟','A new branch will be built in which this action did not happen. Continue?')))return;
  const r=await api('world_counterfactual',Object.assign(hwArgs(),{remove:{kind:'action',actor,turn}}));
  toast(t('شاخهٔ خلاف واقع ساخته شد.','Counterfactual branch built.'));return hwLoad(r.branch);
 }
 if(k==='hwDecide'){const [i,choice]=v.split('.');const r=await api('world_review_changes',Object.assign(hwArgs(),{decisions:[[+i,choice]]}));return hwLoad(r.id)}
 if(k==='hwFutures'){
  const periods=Math.max(1,Math.min(24,+hwVal('hwFPeriods')||6));
  const futures=[{label:hwVal('hwFaLabel')||'A',condition:t('وزن رابطه تغییر می‌کند','link weight changes'),changes:{weights:[[+hwVal('hwFaEdge'),Math.max(-1,Math.min(1,+hwVal('hwFaWeight')))]]}},
   {label:hwVal('hwFbLabel')||'B',condition:t('شوک بیرونی','external shock'),changes:{events:[[hwVal('hwFbLabel')||'B',+hwVal('hwFbNode'),Math.max(-30,Math.min(30,+hwVal('hwFbSize'))),1]]}}];
  hw.futures=(await api('world_futures',Object.assign(hwArgs(),{periods,futures}))).comparison;return hwRender();
 }
 if(k==='hwEvAdd'){
  const e={source:hwVal('hwEvSource'),date:hwVal('hwEvDate'),description:hwVal('hwEvDesc'),reliability:hwVal('hwEvRel'),status:hwVal('hwEvStatus')};
  if(hwVal('hwEvEdge')!==''){e.claim={kind:'edge_sign',edge:+hwVal('hwEvEdge'),sign:+hwVal('hwEvSign')};e.affected_assumptions=[+hwVal('hwEvEdge')]}
  const r=await api('world_evidence_add',Object.assign(hwArgs(),{evidence:e}));
  if(r.added.conflicts.length)toast(t('این شاهد با فرض‌های جهان تعارض دارد؛ یک پیشنهاد بازنگری ثبت شد.','This evidence conflicts with the world; a revision proposal was recorded.'));
  return hwLoad(r.id);
 }
 if(k==='hwPrint'){document.querySelectorAll('#app details').forEach(d=>d.open=true);return print()}
 if(k==='hwMd')return hwDownload('open-world-report.md','text/markdown',hw.report.markdown);
 if(k==='hwJson'){const r=Object.assign({},hw.report);delete r.markdown;return hwDownload('open-world-report.json','application/json',JSON.stringify(r,null,2))}
}
