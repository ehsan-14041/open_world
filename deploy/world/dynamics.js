'use strict';
function dyGoal([n,v,m='exact',hi]){
 return gwName(n)+' <bdi>'+num(universe.values[n])+' → '+(m==='range'?v+'–'+hi:({exact:'=',min:'≥',max:'≤'})[m]+v)+'</bdi>';
}
function dyPanel(w,latest){
 const trends=(w.trends||[]).filter(r=>r[4]+r[2]>w.turn);
 const curves=[['linear',t('خطی','Linear')],['early',t('سریع در آغاز','Faster early')],['late',t('سریع در پایان','Faster late')],['step',t('یک‌جا در پایان','At the end')]];
 const modes=[['exact',t('دقیق','Exact')],['min',t('حداقل','Minimum')],['max',t('حداکثر','Maximum')],['range',t('بازه','Range')]];
 const input=(id,label,v)=>'<label>'+label+'<input type="number" step="any" required id="'+id+'" value="'+esc(v)+'"></label>';
 const summary=trends.map(([n,d,len,c,s])=>'<div class="line">'+gwName(n)+' · '+signed(d)+' · '+curves.find(x=>x[0]===c)[1]+' · '+gwWhen(s+1)+' – '+gwWhen(s+len)+'</div>').join('')+
 (w.idleStreak?'<p>'+t('دوره‌های پیاپی با صبر همهٔ بازیگران ','Consecutive periods with all actors waiting ')+w.idleStreak+'</p>':'');
 if(!latest)return summary;
 const actors=w.actors.map((a,i)=>{
  const [income,cost,bonus]=a.flow||[1,0,3];
  return detail(esc(a.name)+' · '+a.goals.map(dyGoal).join(' / '),
   a.goals.map(([n,v,m='exact',hi],j)=>{
    const id='dyG'+i+'_'+j;
    return '<div class="dygrid">'+sel(id+'m',gwName(n),modes,m)+input(id,t('هدف یا کف','Target or lower bound'),v)+input(id+'h',t('سقف بازه','Upper bound'),hi??v)+'</div>'
   }).join('')+'<div class="dygrid">'+input('dyI'+i,t('ورودی هر دوره','Income per period'),income)+input('dyC'+i,t('هزینهٔ ثابت','Upkeep'),cost)+input('dyB'+i,t('منابع اضافه موقع صبر','Wait bonus'),bonus)+'</div>'+stEditor(w,a,i,input,modes));
 }).join('');
 const nodes=[['keep',t('بدون تغییر','Keep existing trends')],...w.nodes.map((n,i)=>[i,n])];
 return summary+'<div id="dyRules">'+detail(t('قواعد جهان · زمان، هدف و منابع','World rules · time, goals and resources'),
 '<p>'+t('موتور یک کنش و سپس صبر را با صبر در تمام دوره‌ها مقایسه می‌کند. روندها و آثار در راه لحاظ می‌شوند.','Compare one action then waiting with waiting throughout. Includes trends and queued effects.')+'</p>'+
 sel('dyResponses',t('رفتار دیگران در محاسبهٔ امتیاز','Peer behavior in scoring'),[['off',t('صبر در همهٔ دوره‌ها','Always wait')],['on',t('واکنش از دورهٔ دوم','React from step two')]],w.responses?'on':'off')+
 sel('dyH',t('افق تصمیم‌گیری','Decision horizon'),[1,2,3,4,5].map(x=>[x,x+' '+w.unit]),w.horizon||1)+
 '<h3>'+t('روند جدید یا جایگزین','Add or replace a trend')+'</h3><p>'+t('از دورهٔ بعد اعمال می‌شود. تغییر کل را به واحد شاخص وارد کن. صفر روند همان شاخص را متوقف می‌کند.','Starts next period. Enter total change in index points. Zero stops the selected trend.')+'</p>'+
 '<div class="dygrid">'+sel('dyN',t('شاخص','Index'),nodes,'keep')+input('dyD',t('تغییر کل','Total change'),0)+input('dyL',t('تعداد دوره‌ها','Periods'),3)+sel('dyShape',t('شکل تغییر','Curve'),curves,'linear')+'</div>'+
 '<h3>'+t('هدف‌ها و جریان منابع','Goals and resource flows')+'</h3><p>'+t('منابع پس از پرداخت هزینهٔ کنش به‌روز می‌شوند و بین صفر تا ۱۰۰ می‌مانند.','Resources settle after action costs and stay within 0–100.')+'</p>'+actors+
 btn('gwDyTry',t('پیش‌نمایش بدون ذخیره','Preview changes'))+'<div id="dyPreview" aria-live="polite"></div>')+'</div>';
}
function dyBind(){
 const root=$('dyRules');if(!root)return;
 const sync=()=>{
  $('dyPreview').innerHTML='';
  root.querySelectorAll('select[id^=dyG]').forEach(s=>$(s.id.slice(0,-1)+'h').parentElement.hidden=s.value!=='range');
 };
 root.oninput=root.onchange=sync;sync();
}
async function dyAction(k,base){
 const w=universe;
 const val=id=>{if($(id).value==='')throw Error(t('فیلد عددی را کامل کن','Enter a number'));return +$(id).value};
 const actors=w.actors.map((a,i)=>[i,a.goals.map(([n],j)=>{
  const id='dyG'+i+'_'+j,m=$(id+'m').value;
  return [n,val(id),m,...(m==='range'?[val(id+'h')]:[])];
 }),[val('dyI'+i),val('dyC'+i),val('dyB'+i)],stRead(i,val)]);
 const req={...base,actors,responses:$('dyResponses').value==='on',horizon:val('dyH'),trends:$('dyN').value==='keep'?[]:[[val('dyN'),val('dyD'),val('dyL'),$('dyShape').value]]};
 const box=$('dyPreview');
 if(k==='gwDySave'){
  if(box.dataset.request!==JSON.stringify(req))throw Error(t('دوباره پیش‌نمایش بگیر','Preview again'));
  const prev={...chosen};await gwShow(await api('world_rules',{...req,commit:true}));chosen=prev;gwSelectUI();return;
 }
 const {passive,preview}=await api('world_rules',req);
 box.innerHTML='<div class="box"><h3>'+t('اگر همه صبر کنند','If everyone waits')+'</h3>'+w.nodes.map((n,i)=>'<div class="line spread">'+esc(n)+'<bdi>'+[w.values[i],...passive.map(v=>v[i])].map(num).join(' → ')+'</bdi></div>').join('')+'<h3>'+t('پیشنهاد دورهٔ بعد','Next recommendations')+'</h3>'+preview.menus.map((m,i)=>'<div>'+gwActorName(i)+' · '+esc(m.items[m.recommended].name)+' · '+t('منابع بعدی ','Next budget ')+m.items[m.recommended].next_budget+'</div>').join('')+'</div>'+btn('gwDySave',t('ثبت قواعد در شاخهٔ تازه','Save rules on new branch'),'primary');
 box.dataset.request=JSON.stringify(req);
}
async function dyExample(lang){
 const title=t('جزیره در آستانهٔ فصل سفر','Island travel season');
 const prompt=t('با افزایش سفرها، چگونه انتظار مسافرها را کم کنیم و فشار بر کارکنان را کنترل کنیم؟','How can the island limit queues and staff strain as travel increases?');
 const model={title,unit:t('هفته','Week'),horizon:4,
  context:t('تقاضا طی شش هفته ۳۰ واحد بالا می‌رود. آموزش نیرو بعد از دو هفته صف را کوتاه می‌کند. افق تصمیم را از چهار به یک تغییر بده و پیشنهاد شرکت را مقایسه کن.','Demand rises 30 points over six weeks. Training reduces queues after two weeks. Change the horizon from four to one and compare the operator’s recommendation.'),
  nodes:[[t('تقاضای سفر','Demand'),100],[t('ظرفیت جابه‌جایی','Capacity'),100],[t('زمان انتظار','Waiting time'),100],[t('فشار کاری','Staff strain'),100]],
  trends:[[0,30,6,'linear']],edges:[[0,2,.8,1],[1,2,-1,2],[2,3,.6,1]],
  actors:[
   {name:t('شرکت کشتی‌رانی','Ferry operator'),intent:t('کوتاه کردن صف با بودجهٔ محدود','Limit queues on a budget'),belief:t('سفرهای بیشتری در راه است','More trips are coming'),budget:12,risk:7,flow:[1,2,0],goals:[[2,100,'max']],priority:[0,'gte',115,[1,120,'min']],
    options:[[t('آموزش خدمه','Train crew'),2,1,[[1,'up','large']]],[t('نوبت‌دهی فوری','Timed arrivals'),3,3,[[2,'down','tiny']]]]},
   {name:t('شورای کارکنان','Staff council'),intent:t('نگه داشتن فشار کاری در محدودهٔ توافق','Keep strain within the agreed band'),belief:t('صف طولانی کارکنان را خسته می‌کند','Queues cause fatigue'),budget:9,risk:4,flow:[2,1,0],goals:[[3,90,'range',102]],
    options:[[t('تغییر شیفت','Rotate shifts'),1,1,[[3,'down','small']]],[t('استراحت اضافه','Extra breaks'),2,2,[[3,'down','medium'],[1,'down','small']]]]}
  ]};
 const x=await api('world_import',{lang,prompt,model});
 activeActor=0;live=evolve=false;return gwShow(x);
}
