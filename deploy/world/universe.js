'use strict';
let universe=null,worldList=[],activeActor=0,chosen={},live=false,continueRun=false,worldHistory=[];
async function worldHome(){
 home=await api('home');if(!home)return;layout();view='worldHome';universe=null;chosen={};
 worldList=await api('world_list');
 app.innerHTML=fsHome()+'<section id="simulator" '+(fsMode?'hidden':'')+' class="hero free build"><span class="tag">OPEN WORLD / 1.7.0 BETA</span><h1>'+t('اگر این اتفاق بیفتد، بعد چه می‌شود؟','What happens next?')+'</h1><p>'+t('سناریوت را بنویس. بعد می‌توانی تصمیم‌ها را عوض کنی و نتیجه را ببینی.','Describe a change. AI builds the actors and options. Choose actions yourself or let the actors respond.')+'</p><textarea id="seed" rows="3" maxlength="3000" aria-label="Scenario" placeholder="'+t('اگر فردا ابزارهای تولید نرم‌افزار رایگان شوند، شرکت‌ها و برنامه‌نویسان چطور واکنش نشان می‌دهند؟','What if software development tools became free tomorrow?')+'">'+esc(sessionStorage.getItem('ow-seed')||'')+'</textarea><div class="spread"><small>'+t('سناریو و وضعیت جهان برای مدل ارسال می‌شود. از اطلاعات محرمانه استفاده نکن.','AI receives the scenario and world state. Omit sensitive data.')+'</small>'+(home.storyReady?btn('gwCreate',t('ساخت جهان با مدل · یک درخواست','Build with AI · one call'),'primary'):home.admin?btn('settings',t('اتصال AvalAI یا Gemini','Connect AvalAI or Gemini'),'primary'):t('مدیر باید دسترسی مدل را فعال کند.','Guest AI is disabled.'))+'</div></section>'+
 detail(t('نمونه‌های آماده و آزمایشگاه','Examples and lab'),panel('<div class="spread"><div><span class="tag">'+t('جدید · تحلیل حساسیت بدون کلید','New · sensitivity without a key')+'</span><h2>'+t('اشتغال برنامه‌نویس‌ها به چه چیزی حساس است؟','What drives developer employment?')+'</h2></div>'+btn('gwSnDemo',t('اجرای آزمایش Luna','Run Luna example'),'primary')+'</div><p>'+t('نمونهٔ ذخیره‌شدهٔ فارسی · شش هفته پس از افت هزینهٔ تولید نرم‌افزار. بدون تماس با مدل.','Archived Persian scenario · six weeks after a software cost drop. No model calls.')+'</p>')+
 panel('<div class="spread"><div><span class="tag">'+t('بدون کلید','No key required')+'</span><h2>'+t('اگر رقیب جواب بدهد چه؟','What if a competitor reacts?')+'</h2></div>'+btn('gwRxDemo',t('آزمایش دو فروشگاه','Try two shops'),'primary')+'</div><p>'+t('اثر تبلیغ را پیش و پس از تخفیف رقیب بسنج.','Compare advertising before and after a competitor’s discount.')+'</p>')+
 panel('<div class="spread"><div><span class="tag">'+t('آزمایش بدون کلید · ۶ هفته','No key needed · 6 weeks')+'</span><h2>'+t('صف کشتی در فصل سفر','Peak season at the ferry')+'</h2></div>'+btn('gwIsland',t('اجرای نمونهٔ جزیره','Run island example'),'primary')+'</div><p>'+t('تقاضا هر هفته بیشتر می‌شود. آیا آموزش خدمه از همین امروز به‌صرفه است؟','Demand grows weekly. Is it worth training the crew now?')+'</p>')+
 '<div class="two">'+panel('<span class="tag">'+t('بدون کلید API','No API key')+'</span><h2>'+t('یک ایستگاه تازه، سه منفعت متفاوت','One metro stop, three interests')+'</h2><p>'+t('صاحب کافه، شورای محله و مالکان در واکنش به افزایش رفت‌وآمد تصمیم می‌گیرند.','A café owner, residents and landlords respond to rising foot traffic.')+'</p>'+btn('gwDemo',t('اجرای نمونهٔ مترو','Run metro example'),'primary'))+
 panel('<span class="tag">'+t('مدل عددی','Numerical model')+'</span><h2>'+t('آزمایشگاه فرض‌ها','Assumption lab')+'</h2><p>'+t('ضرایب را تغییر بده، حساسیت را بسنج و شاخه‌ها را مقایسه کن.','Edit causal links, analyse sensitivity and compare results.')+'</p>'+btn('labHome',t('ورود به آزمایشگاه','Open lab')))+'</div>',!home.storyReady&&!fsMode)+
 (worldList.length?panel('<h2>'+t('جهان‌های ذخیره‌شده','Saved worlds')+'</h2>'+worldList.map(w=>'<div class="line spread"><div>'+esc(w.title)+'<br><small><bdi>'+short(w.id)+'</bdi> · '+t('دوره ','Period ')+w.last_turn+(w.parent?' · '+t('شاخه','Branch'):'')+'</small></div>'+btn('gwOpen:'+w.id,t('ادامه','Open'))+'</div>').join('')):'');scrollTo(0,0)
}
const gwName=i=>esc(universe.nodes[i]),gwActorName=i=>esc(universe.actors[i].name),gwWhen=t0=>esc(universe.unit)+' '+t0;
function gwFX(item){
 return Object.entries(item.effects).map(([i,v])=>gwName(i)+' '+signed(v)).join(' · ')||t('بدون اثر مستقیم','No direct effect')
}
function gwReason(menu){
 const best=menu.items[menu.recommended],pick=menu.items[chosen[menu.actor]??menu.recommended];
 const score=o=>'<div class="line"><strong>'+esc(o.name)+'</strong><br>'+t('اثر فوری ','Immediate ')+signed(o.immediate_gain)+' · '+t('میانگین وزنی پیشرفت در افق تصمیم ','Weighted goal progress ')+signed(o.goal_gain)+' · '+t('اثر روابط ','Relationship ')+signed(o.relationship)+' · '+t('کسر هزینه و ریسک ','Cost and risk ')+signed(-o.friction)+' · '+t('کسر تکرار ','Repetition ')+signed(-o.repeat_penalty)+'</div>';
 return detail(t('چرا این پیشنهاد؟','Why this recommendation?'),'<p>'+(universe.responses?t('رقبا و همکاران از دورهٔ دوم به بعد با افق یک‌دوره‌ای واکنش نشان می‌دهند.','Peers respond from step two with one-step decisions.'):t('موتور هر گزینهٔ قابل اجرا را با صبر مقایسه می‌کند. واکنش‌های هم‌زمان دیگران در این امتیاز لحاظ نمی‌شود.','Each available option is compared with waiting. The score excludes other simultaneous choices.'))+'</p>'+score(best)+(best===pick?'':score(pick)))
}
function gwSelectUI(){
 const w=universe,i=activeActor,a=w.actors[i],menu=(declaredPlan?.menus??w.menus)[i];
 $('actors').innerHTML=w.actors.map((o,j)=>btn('gwActor:'+j,esc(o.name)+'<small>'+(chosen[j]===undefined?t('خودکار','Automatic'):t('انتخاب شما','Your pick'))+'</small>',i===j?'actor active':'actor')).join('');
 $('options').innerHTML='<div class="spread"><h2>'+esc(a.name)+'</h2><span class="tag">'+t('منابع ','Budget ')+a.budget+' · '+t('ریسک‌پذیری ','Risk tolerance ')+a.risk+'/10</span></div><p>'+esc(a.intent)+'</p><div class="goals">'+menu.active_goals.map(dyGoal).join(' · ')+'</div>'+
 detail(t('باور، روابط و حافظه','Beliefs, relationships and memory'),'<p>'+esc(a.belief)+'</p>'+w.relations.filter(r=>r[0]===i).map(r=>'<div>'+gwActorName(r[1])+' '+signed(r[2])+'</div>').join('')+a.memory.map(([n,name])=>'<div>'+gwWhen(n)+' · '+esc(name)+'</div>').join(''))+
 '<p class="hint">'+t('اثر مستقیم برآوردی است. تصمیم بقیه و اثرهای قبلی می‌توانند نتیجه را تغییر بدهند.','These are direct effects. Other actors and delayed changes can alter the outcome.')+'</p>'+
 menu.items.map((o,j)=>'<button data-do="gwPick:'+j+'" class="option '+(chosen[i]===j?'picked':'')+'" aria-pressed="'+(chosen[i]===j)+'" '+(o.available?'':'disabled')+'><span class="spread"><strong>'+esc(o.name)+'</strong><span class="badges">'+(chosen[i]===j?t('✓ انتخاب شما','✓ Your choice'):j===menu.recommended?t('پیشنهاد موتور','Recommended'):o.available?'':t('منابع ناکافی','Over budget'))+'</span></span><span>'+gwFX(o)+'</span><small>'+(o.available?t('منابع بعدی ','Next budget ')+o.next_budget+' · ':'')+t('هزینه ','Cost ')+o.cost+' · '+t('ریسک ','Risk ')+o.risk+'/10 · '+t('امتیاز ','Score ')+'<bdi>'+num(o.score)+'</bdi></small></button>').join('')+
 stInfo(menu)+btn('gwOutlook',t('مقایسهٔ برنامه با صبر مداوم','Compare plan with sustained waiting'))+'<div id="stResult"></div>'+gwReason(menu)+rxPanel(menu)+'<div class="row next">'+btn('gwClear',t('تصمیم این بازیگر با موتور','Let this actor decide'))+(i<w.actors.length-1?btn('gwActor:'+(i+1),t('بازیگر بعدی','Next actor')):'')+'</div>';
 if($('rxChoice'))$('rxChoice').onchange=()=>{$('rxOut').innerHTML=''};
 $('plan').innerHTML=stPlanPanel(w)+(declaredPlan?.menus??w.menus).map((m,j)=>'<div class="line"><small>'+gwActorName(j)+' · '+(chosen[j]===undefined?t('خودکار','Automatic'):t('شما','You'))+'</small><br>'+esc(m.items[chosen[j]??m.recommended].name)+'</div>').join('');
 $('manualCount').textContent=t('انتخاب دستی ','Manual choices ')+Object.keys(chosen).length+' / '+w.actors.length;
}
function gwLast(){
 const w=universe,r=w.record;
 if(!r)return '<p>'+esc(w.context)+'</p>';
 const impacts=r.delta.map((d,i)=>[i,d]).sort((a,b)=>Math.abs(b[1])-Math.abs(a[1])).filter(e=>e[1]).slice(0,3);
 return panel('<div class="spread"><h2>'+t('نتیجهٔ دورهٔ اجراشده','Completed period')+'</h2><span class="tag">'+gwWhen(w.turn)+'</span></div>'+
 '<p>'+impacts.map(([i,d])=>gwName(i)+' '+signed(d)).join(' · ')+'</p>'+
 r.actions.map(o=>'<div class="line spread"><strong>'+gwActorName(o.actor)+'</strong><span>'+esc(o.name)+' · <small>'+(o.manual?t('انتخاب شما','Your choice'):t('خودکار','Automatic'))+'</small></span></div>').join('')+
 (r.conflicts.length?'<div class="box">'+t('اثرهای مخالف روی ','Opposing effects on ')+r.conflicts.map(gwName).join(' · ')+'</div>':'')+
 (Object.keys(r.drift||{}).length?'<div>'+t('سهم روندها پیش از محدود کردن شاخص‌ها ','Trend inputs before clipping ')+Object.entries(r.drift).map(([i,v])=>gwName(i)+' '+signed(v)).join(' · ')+'</div>':'')+
 (r.arrived.length?detail(t('پیامدهای تأخیری این دوره','Arriving effects'),r.arrived.map(q=>'<div>'+(q[5]?esc(q[5]):gwName(q[1]))+' ↦ '+gwName(q[2])+' '+signed(q[3])+'</div>').join('')):'')+
 (w.review?'<div class="box"><small>'+t('برداشت مدل از رویدادها','AI interpretation')+'</small><p>'+esc(w.review)+'</p></div>':''))
}
function gwTrend(i){
 if(worldHistory.length===1)return '<div class="sparkbase">'+signed(universe.values[i]-100)+' '+t('از پایه','vs baseline')+'</div>';
 const ys=worldHistory.map(row=>row.values[i]).filter(Number.isFinite),min=Math.min(98,...ys),max=Math.max(102,...ys);
 const Y=y=>38-(y-min)*34/(max-min);
 return '<svg class="spark" viewBox="0 0 160 42" aria-hidden="true"><path stroke="#cadad8" stroke-dasharray="4 3" d="M0 '+Y(100)+'H160"/><polyline fill="none" stroke="#02806c" stroke-width="2.5" points="'+ys.map((y,j)=>[j*160/Math.max(1,ys.length-1),Y(y)].join(',')).join(' ')+'"/></svg>'
}
function gwRender(){
 const w=universe,latest=w.latest===w.turn,related=worldList.filter(o=>o.root===w.root&&o.id!==w.id);
 view='universe';activeActor=Math.min(activeActor,w.actors.length-1);
 if(!advanced){app.innerHTML=readWorld(w,latest);simpleBind(w);return}
 app.innerHTML='<div class="readerTop">'+btn('toggleView',t('بازگشت به نمای ساده','Simple view'))+'</div><section class="hero uw"><div class="spread"><span class="tag">'+gwWhen(w.turn)+' · '+short(w.id)+'</span><small>'+esc(w.planner||w.origin)+'</small></div><h1>'+esc(w.title)+'</h1><p>'+esc(w.prompt)+'</p><small>'+t('شاخص‌های فرضی با پایهٔ ۱۰۰ · نتیجهٔ قطعی نیست','Hypothetical indices · baseline 100 · not a forecast')+'</small></section>'+
 (w.changes.length?'<div class="box">'+t('آخرین مداخله','Latest intervention')+' · '+gwWhen(w.changes.at(-1).turn)+' · '+esc(w.changes.at(-1).note||t('تغییر فرض','Parameter change'))+'</div>':'')+
 '<div class="samples indicators">'+w.nodes.map((n,i)=>'<div><small>'+esc(n)+'</small><div class="spread"><strong>'+num(w.values[i])+'</strong>'+(Number.isFinite(worldHistory.at(-2)?.values[i])?signed(w.values[i]-worldHistory.at(-2).values[i]):'')+'</div>'+gwTrend(i)+'</div>').join('')+'</div>'+gwLast()+(latest?snPanel(w):'')+stPanel(w)+dyPanel(w,latest)+arPanel(w,latest)+evPanel(w,latest)+
 (latest?'<div class="spread next"><h2>'+t('انتخاب کنش برای ','Choose actions for ')+gwWhen(w.turn+1)+'</h2><small id="manualCount"></small></div><div class="row" id="actors"></div><div class="labgrid">'+panel('<div id="options"></div>')+panel('<h3>'+t('برنامهٔ این دوره','Plan for this period')+'</h3><div id="plan"></div>'+
 (home.storyReady?'<label class="live"><input id="evolve" type="checkbox" '+(evolve?'checked':'')+'> '+t('بازبینی و اعمال خودکار پیش از هر دوره · یک درخواست پولی','Auto-review and apply before each period · one paid call')+'</label><label class="live"><input id="live"  type="checkbox" '+(live?'checked':'')+'> '+t('بعد از اجرا مدل پیشنهادهای جدید بسازد · هر دوره یک درخواست پولی','Refresh options with AI after each step · one paid call per period')+'</label>':'')+
 '<div class="controls">'+btn('gwStep',t('اجرای یک دوره','Advance one period'),'primary')+btn('gwAuto',t('پیشروی ۳ دوره','Advance 3 periods'))+(home.storyReady?btn('gwRefresh',t('فقط پیشنهادهای تازه · پولی','Refresh options only · paid')):'')+'</div><small>'+t('انتخاب‌های دستی فقط برای دورهٔ اول اعمال می‌شوند. در ادامه موتور تصمیم می‌گیرد.','Manual selections apply only to the first step. Later steps are automatic.')+'</small>')+'</div>':'<div class="row">'+btn('gwOpen:'+w.id,t('بازگشت به آخرین دوره','Back to latest'),'primary')+'<p>'+t('برای تغییر گذشته یک شاخه بساز.','Fork to try different actions here.')+'</p></div>')+
 detail(t('تاریخچه و بازگشت به گذشته','Timeline and rewind'),'<div id="gwHistory">'+gwHistoryRows()+'</div>')+
 detail(t('ساخت شاخه و تغییر شرایط','Fork and change assumptions'),'<p>'+t('مسیر فعلی حفظ می‌شود. تغییرها همین‌جا اعمال می‌شوند و کنش‌های بعدی را می‌توان جدا انتخاب کرد.','The original remains intact. Changes apply here, before the next choices.')+'</p>'+field('changeNote',t('شرح اتفاق تازه','New event'))+(home.storyReady?btn('gwInterpret',t('پیشنهاد تغییرها از روی متن · پولی','Suggest changes from text · paid')):'')+'<small id="proposal"></small>'+gwFields()+btn('gwFork',t('ساخت شاخه از اینجا','Fork here'),'primary'))+
 (related.length?detail(t('مقایسه دو آینده','Compare branches'),sel('gwOther',t('مسیر دیگر','Compare with'),related.map(o=>[o.id,short(o.id)+' · '+gwWhen(o.last_turn)]),w.parent)+btn('gwCompare',t('مقایسه','Compare'))+'<div id="gwResults"></div>',true):'')+
 detail(t('روابط، پیامدهای در راه و قواعد','Links, pending effects and rules'),'<p>'+esc(w.context)+'</p><p>'+t('کنش‌ها هم‌زمان اجرا می‌شوند. امتیاز از نزدیک شدن به اهداف، اثر روی متحدان و رقبا، هزینه، ریسک و تکرار به دست می‌آید. جریان منابع هر بازیگر را در قواعد جهان ببین. تغییرات با ضریب انتقال ۰٫۶۵ تکثیر و شاخص‌ها به ۰ تا ۲۰۰ محدود می‌شوند.','Actions resolve simultaneously. Scores reflect goal progress, allies and rivals, cost, risk and repetition. See world rules for individual resource flows. Transmission is damped by 0.65. Indices stay in 0–200.')+'</p>'+w.edges.map(([a,b,v,d])=>'<div class="line">'+gwName(a)+' ↦ '+gwName(b)+' '+signed(v)+' · '+d+' '+esc(w.unit)+'</div>').join('')+'<h3>'+t('پیامدهای در راه','Pending')+'</h3>'+w.pending.map(([at,a,b,v,edge,event])=>'<div>'+gwWhen(at)+' · '+(event?esc(event):gwName(a))+' ↦ '+gwName(b)+' '+signed(v)+'</div>').join('')+'<code>'+w.id+'</code>')+
 '<div class="row next">'+btn('gwExport',t('دریافت وضعیت JSON','Download snapshot'))+btn('home',t('همهٔ جهان‌ها','All worlds'))+'</div>';
 if(latest){snBind(w);arBind();dyBind();gwSelectUI();if($('live')){
 $('live').onchange=()=>{live=$('live').checked;if(live)evolve=$('evolve').checked=false};
 $('evolve').onchange=()=>{evolve=$('evolve').checked;if(evolve)live=$('live').checked=false}
 }}
}
function gwHistoryRows(){
 return [...worldHistory].reverse().map(x=>'<div class="line spread"><div><strong>'+gwWhen(x.turn)+'</strong><br><small>'+x.actions.map(esc).join(' · ')+'</small></div>'+btn('gwPast:'+x.turn,t('دیدن دوره','Inspect'))+'</div>').join('')+(worldHistory[0].turn?btn('gwPast:'+(worldHistory[0].turn-1),t('قدیمی‌تر','Earlier')):'')
}
function gwFields(){
 const w=universe;
 const input=(key,i,label,val,lo,hi,step=1)=>'<label>'+label+'<input type="number" id="'+key+i+'" data-field="'+key+'" data-idx="'+i+'" data-original="'+val+'" min="'+lo+'" max="'+hi+'" step="'+step+'" required value="'+val+'"></label>';
 return '<h3>'+t('تغییر شاخص‌ها ±','Index adjustments ±')+'</h3><div class="fields">'+w.nodes.map((n,i)=>input('offsets',i,esc(n),0,-100,100,.001)).join('')+'</div>'+
 detail(t('منابع و ضرایب','Budgets and weights'),'<div class="fields">'+w.actors.map((a,i)=>input('budgets',i,esc(a.name),a.budget,0,100)).join('')+w.edges.map(([a,b,v],i)=>input('weights',i,gwName(a)+' ↦ '+gwName(b),v,-1,1,'any')).join('')+'</div>')
}
async function gwShow(w){
 universe=w;chosen={};declaredPlan=null;worldHistory=[];
 try{worldList=await api('world_list');worldHistory=await api('world_history',{id:w.id,turn:w.turn})}
 finally{gwRender();scrollTo(0,0)}
}
async function gwAction(k,v){
 const w=universe,base=w?{id:w.id,revision:w.revision}:{},lang=en?'en':'fa';
 if(k==='gwActor'){activeActor=+v;gwSelectUI();document.querySelector('.actor.active').scrollIntoView({block:'nearest',inline:'nearest'});return}
 if(k==='gwPick'||k==='gwClear'){declaredPlan=null;if(k==='gwClear')delete chosen[activeActor];else chosen[activeActor]=+v;return gwSelectUI()}
 if(k==='gwExport'){const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([JSON.stringify({snapshot:w,recent:worldHistory},null,2)],{type:'application/json'}));a.download='world-'+short(w.id)+'-'+w.turn+'.json';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000);return}
 if(k==='gwCompare'){
 const other=$('gwOther').value,turn=Math.min(w.turn,worldList.find(o=>o.id===other).last_turn);
 const c=await api('world_compare',{left:other,right:w.id,turn});
 $('gwResults').innerHTML='<h3>'+gwWhen(c.turn)+'</h3><div class="scroll"><table><tr><th>'+t('شاخص','Index')+'</th><th>'+t('دیگر','Other')+'</th><th>'+t('فعلی','Current')+'</th><th>Δ</th></tr>'+c.nodes.map((n,i)=>'<tr><td>'+esc(n)+'</td><td>'+(c.left[i]==null?'—':num(c.left[i]))+'</td><td>'+(c.right[i]==null?'—':num(c.right[i]))+'</td><td>'+(c.delta[i]==null?'—':signed(c.delta[i]))+'</td></tr>').join('')+'</table></div>';return}
 const progress=$('progress');progress.hidden=false;progress.textContent=t('در حال پردازش…','Working…');
 try{
  if(k.startsWith('gwSn')){if(k==='gwSnDemo')advanced=true;return await snAction(k,base)}
  if(k==='gwOutlook')return await stOutlook(base);
  if(k==='gwAnnounce')return await stAnnounce(base);
  if(k==='gwSilent'){declaredPlan=null;return gwSelectUI()}
  if(k==='gwRx')return await rxShow(base);
  if(k==='gwRxDemo')return await rxDemo(lang);
  if(k==='gwIsland')return await dyExample(lang);
  if(k==='gwDyTry'||k==='gwDySave')return await dyAction(k,base);
  if(k.startsWith('gwAr'))return await arHandle(k,base);
  if(k==='gwReview'||k==='gwDiscover'||k==='gwApply')return await evManual(k,base);
  if(k==='gwCreate'||k==='gwDemo'){
   const prompt=$('seed').value.trim();if(k==='gwCreate'&&!prompt)throw Error(t('سناریو را بنویس.','Enter a scenario.'));
   const x=await api(k==='gwDemo'?'world_demo':'world_create',k==='gwDemo'?{lang}:{lang,prompt});
   if(k==='gwCreate')sessionStorage.removeItem('ow-seed');
   live=false;evolve=false;activeActor=0;return await gwShow(x)
  }
  if(k==='gwOpen'||k==='gwPast'){
   const x=await api('world_preview',k==='gwOpen'?{id:v}:{id:w.id,turn:+v});
   if(k==='gwOpen')live=evolve=false;
   return await gwShow(x)
  }
  if(k==='gwRefresh'){
   if(!confirm(t('پیشنهادهای جدید جایگزین می‌شوند و انتخاب‌های دستی پاک می‌شوند. یک درخواست پولی ارسال شود؟','Replace menus and clear picks using a paid call?')))return;
   return await gwShow(await api('world_refresh',base))
  }
  if(k==='gwFork'||k==='gwInterpret'){
   const note=$('changeNote').value.trim();
   if(k==='gwInterpret'){
    if(!note)throw Error(t('شرح اتفاق را وارد کن.','Enter an event.'));
    const p=await api('world_interpret',{id:w.id,turn:w.turn,note});
    for(const input of document.querySelectorAll('[data-field]'))input.value=input.dataset.original;
    for(const key of Object.keys(p))for(const [i,n] of p[key])$(key+i).value=n;
    $('proposal').textContent=t('تغییرها پیشنهادی‌اند. قبل از ساخت شاخه بررسی کن.','Review proposed changes before forking.');
    document.querySelector('[data-field="weights"]').closest('details').open=true;return
   }
   const a={...base,turn:w.turn,...(note?{note}:{})};
   for(const input of document.querySelectorAll('[data-field]')){
    if(!input.checkValidity())throw Error(t('مقدار خارج از محدوده است.','Invalid adjustment.'));
    if(+input.value!==+input.dataset.original)(a[input.dataset.field]??=[]).push([+input.dataset.idx,+input.value]);
   }
   return await gwShow(await api('world_fork',a))
  }
  const count=k==='gwAuto'?3:1;
  if(count>1&&(live||evolve)&&!confirm(t('تا سه درخواست پولی به مدل ارسال شود؟','Send up to three paid AI requests?')))return;
  continueRun=true;
  for(let i=0;i<count&&continueRun;i++){
   progress.innerHTML=t('اجرای دوره ','Advancing ')+(i+1)+' / '+count+(count>1?'<button id="gwStop">'+t('توقف پس از این دوره','Stop after step')+'</button>':'');
   if($('gwStop'))$('gwStop').onclick=()=>{continueRun=false;$('gwStop').disabled=true};
   const choices=Object.entries(chosen).map(([actor,option])=>[+actor,option]);
   let x;
   try{x=await api('world_step',{id:universe.id,revision:universe.revision,choices,announce:!!declaredPlan,refresh:!!live,evolve:!!evolve})}
   catch(e){if(!e.info?.code&&(live||evolve))throw Error(e.message+t(' برای اجرای بدون درخواست مدل، بازبینی و پیشنهادهای خودکار را خاموش کن.',' Disable review and refresh to advance locally.'));throw e}
   await gwShow(x)
  }
 }finally{progress.hidden=true;continueRun=false}
}
