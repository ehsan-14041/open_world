'use strict';
let templates=[],lab=null,model=null,cut=0,horizon=24,selected=0,comparison=null,band=null;
const label=x=>esc(L(x)),nameOf=i=>label(model.nodes[i][0]),indices=()=>model.nodes.map(([n],i)=>[i,L(n)]);
function causalMap(m,i){
 const links=(incoming)=>m.edges.filter(e=>e[incoming?1:0]===i).map(([a,b,w,delay])=>{
 const index=incoming?a:b;
 return btn('labSelect:'+index,nameOf(index)+'<br>'+signed(w)+' · '+(delay+1)+' '+label(m.unit),'linknode')}).join('')||'<small>—</small>';
 return '<div class="chainmap"><div><strong>'+t('علت‌ها','Inputs')+'</strong>'+links(true)+'</div><div class="pivot">'+(en?'→':'←')+' '+nameOf(i)+' '+(en?'→':'←')+'</div><div><strong>'+t('پیامدها','Outputs')+'</strong>'+links(false)+'</div></div>'
}
function labHero(){
 return '<section class="hero free"><span class="tag">OPEN WORLD / 0.3</span><h1>'+t('چه چیزی نتیجه را تغییر می‌دهد؟','Which assumptions change the outcome?')+'</h1><p>'+t('سؤالت را بنویس. مدل، متغیرها و روابط را پیشنهاد می‌دهد. قبل از محاسبه می‌توانی همه را تغییر دهی.','Describe a scenario. Review the proposed variables and relationships before calculating.')+'</p><textarea id="idea" rows="3" maxlength="3000" placeholder="'+t('اگر یک خط مترو در نزدیکی فروشگاه من افتتاح شود، فروش در ۱۲ ماه آینده چه تغییری می‌کند؟','How would a new metro line affect my shop over 12 months?')+'">'+esc(sessionStorage.getItem('ow-idea')||'')+'</textarea><div class="spread"><small>'+(home.storyReady?t('یک درخواست پولی برای ساخت مدل. محاسبات بعدی محلی است.','One paid call for model design. Calculations run locally.'):t('مدل دستی و نمونه‌ها بدون کلید کار می‌کنند.','Manual models and templates need no API key.'))+'</small><div class="row">'+btn('labBlank',t('ساخت دستی','Manual model'))+(home.storyReady?btn('labCompile',t('استخراج مدل از متن','Build from text'),'primary'):home.admin?btn('settings',t('اتصال مدل زبانی','Connect AI')):'')+'</div></div></section>'
}
async function labHome(){
 view='home';home=await api('home');if(!home)return;layout();
 templates=await api('lab_templates');const list=await api('lab_list');
 app.innerHTML=labHero()+'<h2>'+t('شروع با یک مدل آماده','Explore a template')+'</h2><div class="samples">'+templates.map((m,i)=>btn('labTemplate:'+i,'<small>0'+(i+1)+' · '+m.nodes.length+t(' متغیر',' variables')+'</small><strong>'+label(m.title)+'</strong><span>'+label(m.nodes[m.target][0])+' ↗</span>','sample')).join('')+'</div>'+
 (list.length?panel('<h2>'+t('شبیه‌سازی‌های ذخیره‌شده','Saved simulations')+'</h2>'+list.map(r=>'<div class="spread line"><div>'+label(r.title)+' · <bdi>'+short(r.id)+'</bdi><br><small>'+new Date(r.updated*1000).toLocaleString(en?'en':'fa')+'</small></div>'+btn('labOpen:'+r.id,t('بررسی','Inspect'))+'</div>').join('')):'')+
 detail(t('نسخهٔ قبلی و روایت آزاد','Earlier workspace & free narratives'),'<p>'+t('روایت آزاد جداگانه با مدل زبانی تولید می‌شود و محاسبهٔ عددی نیست.','Free narratives are separate from calculated simulations.')+'</p>'+btn('legacy',t('باز کردن نسخهٔ قبلی','Open earlier workspace')));
}
const inp=(k,v,type='text',lo='',hi='',step='any')=>`<input data-key="${k}" aria-label="${k}" type="${type}" value="${esc(v)}" min="${lo}" max="${hi}" step="${step}" required>`;
const dropdown=(k,v,values)=>`<select data-key="${k}" aria-label="${k}">${opts(values,v)}</select>`;
function editor(){
 view='edit';
 const row=(k,i,cells)=>'<div class="editrow">'+cells.map(([l,el])=>'<label>'+l+el+'</label>').join('')+btn('labDelete:'+k+'-'+i,'×','del')+'</div>';
 const names=indices(),pick=(k,v)=>dropdown(k,v,names),amount=(k,v,l=-100,h=200,st='any')=>inp(k,v,'number',l,h,st);
 const vars=model.nodes.map(([n,x,r],i)=>'<div class="varrow"><label>'+t('متغیر ','Variable ')+(i+1)+inp('nodes.'+i+'.0',n)+'</label><label>'+t('تغییر پایدار','Offset')+amount('nodes.'+i+'.1',x)+'</label><label>'+t('سرعت تعدیل','Response')+amount('nodes.'+i+'.2',r,.01,1)+'</label>'+btn('labDelete:nodes-'+i,'×','del')+'<input type="range" min="-100" max="200" step=".1" value="'+x+'" data-slide="'+i+'" aria-label="offset '+i+'"></div>').join('');
 const edges=model.edges.map(([a,b,w,d],i)=>{const k='edges.'+i+'.';return row('edges',i,[[t('علت','From'),pick(k+0,a)],[t('معلول','To'),pick(k+1,b)],[t('ضریب','Weight'),amount(k+2,w,-2,2)],[t('تأخیر اضافه','Extra lag'),amount(k+3,d,0,30,1)]])}).join('');
 const rules=model.rules.map(([n,a,d,z,b,v],i)=>{const k='rules.'+i+'.';return row('rules',i,[[t('بازیگر','Actor'),inp(k+0,n)],[t('اگر','When'),pick(k+1,a)],[t('شرط','Condition'),dropdown(k+2,d,[[1,t('بیشتر از','Above')],[-1,t('کمتر از','Below')]])],[t('آستانه','Threshold'),amount(k+3,z,0,300)],[t('اثر روی','Affects'),pick(k+4,b)],[t('تغییر','Offset'),amount(k+5,v,-100,100)]])}).join('');
 const events=model.events.map(([n,t0,d,i,v],j)=>{const k='events.'+j+'.';return row('events',j,[[t('رویداد','Event'),inp(k+0,n)],[t('شروع','Start'),amount(k+1,t0,1,120,1)],[t('مدت','Duration'),amount(k+2,d,1,120,1)],[t('متغیر','Variable'),pick(k+3,i)],[t('تغییر','Offset'),amount(k+4,v)]])}).join('');
 const add=k=>btn('labAdd:'+k,t('＋ افزودن','＋ Add'));
 app.innerHTML='<div class="spread"><span class="tag">'+(lab?t('تغییر پس از دورهٔ ','Changes after period ')+cut:t('بازبینی قبل از اجرا','Review before calculating'))+'</span>'+btn('home',t('خانه','Home'))+'</div><h2>'+label(model.title)+'</h2><small>'+esc(model.source)+' · '+t('همهٔ روابط را به‌عنوان فرض بررسی کن.','Review all links as assumptions.')+'</small>'+
 panel((model.question?'<p class="note">'+esc(model.question)+'</p>':'')+'<label>'+t('عنوان مدل','Model title')+inp('title',model.title)+'</label><div class="fields"><label>'+t('واحد زمان','Time unit')+inp('unit',model.unit)+'</label><label>'+t('تا دورهٔ','Through period')+amount('horizon',horizon,cut+1,120,1)+'</label><label>'+t('خروجی اصلی','Main outcome')+pick('target',model.target)+'</label></div><label>'+t('فرض‌ها، منبع و محدودیت‌ها','Assumptions, sources and exclusions')+'<textarea data-key="scope" rows="2" required>'+esc(model.scope)+'</textarea></label>')+
 panel('<h2>'+t('فرض‌های مستقل','Independent assumptions')+'</h2><p>'+t('هر شاخص از ۱۰۰ شروع می‌شود. تغییر ۲۰+ یعنی افزودن ۲۰ واحد به سطح شاخص در هر دوره، بدون انباشت. سرعت تعدیل از ۰٫۰۱ تا ۱ تعیین می‌کند چه سهمی از فاصله تا سطح ناشی از روابط در هر دوره طی شود.','Indices start at 100. A +20 offset adds 20 points to the level, without accumulation. Response from 0.01 to 1 is the fraction of the gap closed each period.')+'</p>'+vars+add('nodes'))+
 detail(t('روابط علّی','Causal links')+' · '+model.edges.length,'<p>'+t('ضریب مثبت هم‌جهت و منفی معکوس است. اثر پس از یک دوره به‌علاوهٔ تأخیر اضافه می‌رسد.','Signed weights propagate deviations after one period plus extra lag.')+'</p>'+edges+add('edges'))+
 detail(t('واکنش بازیگران','Actor responses')+' · '+model.rules.length,'<p>'+t('تا وقتی شرط در دورهٔ قبل برقرار باشد، تغییر روی شاخص مقصد اعمال می‌شود.','An offset applies while the prior period meets the condition.')+'</p>'+rules+add('rules'))+
 detail(t('رویدادهای زمان‌بندی‌شده','Scheduled shocks')+' · '+model.events.length,events+add('events'))+
 '<div class="dock spread"><small>'+t('افق ۱ تا ۱۲۰ دوره · پایه ۱۰۰','1–120 periods · baseline 100')+'</small><div class="row">'+(lab?btn('labIndependent',t('مدل مستقل از صفر','New model from zero')):'')+btn('labRun',lab?t('محاسبهٔ شاخهٔ تازه','Calculate branch'):t('اجرای شبیه‌سازی','Run simulation'),'primary')+'</div></div>';
}
document.addEventListener('input',e=>{
 const i=e.target.dataset.slide,k=e.target.dataset.key;
 if(i!==undefined)document.querySelector('[data-key="nodes.'+i+'.1"]').value=e.target.value;
 if(k?.match(/^nodes\.\d+\.1$/))document.querySelector('[data-slide="'+k.split('.')[1]+'"]').value=e.target.value;
 if(k?.match(/^nodes\.\d+\.0$/))document.querySelectorAll('select[data-key]').forEach(s=>{if(!s.dataset.key.match(/^rules\.\d+\.2$/))s.options[+k.split('.')[1]].text=L(e.target.value)});
});
function collect(validate=true){
 for(const el of app.querySelectorAll('[data-key]')){
  if(validate&&!el.checkValidity()){if(el.closest('details'))el.closest('details').open=true;el.reportValidity();throw Error(t('مقدار را اصلاح کن','Check the input'))}
  const [k,i,j]=el.dataset.key.split('.'),v=el.type==='number'||el.tagName==='SELECT'?+el.value:el.value;
  if(k==='horizon')horizon=v;else if(i===undefined)model[k]=v;else model[k][i][j]=v;
 }
}
function editList(k,v){
 collect(false);const open=[...app.querySelectorAll('details')].map(d=>d.open);
 let [type,id]=v.split('-');id=+id;
 if(k==='labAdd'){
  const n=model.nodes.length;
  model[type].push(({nodes:[t('متغیر ','Variable ')+(n+1),0,.5],edges:[0,n-1,.3,0],rules:[t('بازیگر','Actor'),0,1,110,1,3],events:[t('شوک','Shock'),cut+1,1,0,10]})[type]);
 }else{
  if(type==='nodes'){
   if(model.nodes.length<=2)throw Error(t('حداقل دو متغیر لازم است.','At least two nodes required.'));
   if(!confirm(t('متغیر و روابط مرتبط حذف شوند؟','Remove this variable and all its links?')))return;
   for(const [key,cols] of Object.entries({edges:[0,1],rules:[1,4],events:[3]})){
    model[key]=model[key].filter(r=>!cols.some(c=>r[c]===id));
    for(const r of model[key])for(const c of cols)if(r[c]>id)r[c]--;
   }
   model.target=model.target===id?0:model.target-(model.target>id?1:0);
  }
  model[type].splice(id,1);
 }
 editor();app.querySelectorAll('details').forEach((d,i)=>d.open=open[i]);
}
function linePlot(lines,at){
 let vals=lines.flat().concat(band?[...band.min,...band.max]:[]),low=Math.min(...vals,98)-1,high=Math.max(102,...vals)+1;
 const X=i=>42+540*i/(lab.rows.length-1),Y=y=>184-155*(y-low)/(high-low);
 return '<svg class="plot" viewBox="0 0 604 220">'+[low,100,high].map(v=>`<path d="M42 ${Y(v)}H582" stroke="#d3dfdc"/><text x="1" y="${Y(v)+5}">${num(v)}</text>`).join('')+
 (band?'<polygon fill="#c6e8df" points="'+[...band.min.map((y,i)=>X(i)+','+Y(y)),...band.max.map((y,i)=>X(i)+','+Y(y)).reverse()].join(' ')+'"/>':'')+
 lines.map((ys,j)=>'<polyline fill="none" stroke="'+(j?'#d57c38':'#007764')+'" stroke-width="3" points="'+ys.slice(0,lab.rows.length).map((y,i)=>X(i)+','+Y(y)).join(' ')+'"/>').join('')+
 '<path d="M'+X(at)+' 12V188" stroke="#203c45" stroke-dasharray="4 4"/><circle cx="'+X(at)+'" cy="'+Y(lines[0][at])+'" r="5" fill="#163741"/>'+
 [...new Set([0,Math.floor(lab.horizon/2),lab.horizon])].map(i=>'<text x="'+X(i)+'" y="210" text-anchor="middle">'+i+'</text>').join('')+'</svg>';
}
function renderRun(x){
 lab=x;view='lab';model=structuredClone(x.phases.at(-1).model);selected=model.target;band=null;comparison=null;
 app.innerHTML='<div class="spread"><div><span class="tag">SIM / '+short(x.id)+'</span><h2>'+label(model.title)+'</h2></div><div class="row">'+btn('labExport',t('خروجی JSON','Export JSON'))+btn('labExtend',t('ادامهٔ زمان','Extend time'),'primary')+'</div></div><p>'+label(model.scope)+' · '+esc(model.source)+'</p>'+
 (x.clipped?'<p class="warning">'+t('حداقل یک مقدار به کران ۰ یا ۳۰۰ محدود شد. ضرایب را بررسی کن.','An index hit a 0 or 300 bound. Review coefficients.')+'</p>':'')+
 '<div class="labgrid">'+panel('<div class="spread"><strong>'+t('روند شاخص','Index trajectory')+'</strong><select id="target">'+opts(indices(),selected)+'</select></div><div id="trend"></div><input id="period" aria-label="Period" type="range" min="0" max="'+x.horizon+'" value="'+x.horizon+'"><div class="spread">'+btn('labBack','− 1')+'<strong id="date"></strong>'+btn('labForward','+ 1')+btn('labFork',t('تغییر فرض در این نقطه','Change assumptions here'),'primary')+'</div><p id="legend"></p>')+
 panel('<h3>'+t('علت تغییر در این دوره','Drivers this period')+'</h3><div id="drivers"></div>')+'</div><div id="values" class="samples"></div>'+
 '<div id="comparisons"></div>'+detail(t('نقشهٔ روابط · انتخاب هر شاخص برای دنبال کردن زنجیره','Causal map · select a node to trace the chain'),'<div id="map"></div>',true)+
 detail(t('تحلیل حساسیت و نقاط تغییر','Sensitivity and crossings'),'<p>'+t('یک تا شش ورودی انتخاب کن. تغییر پایدار هر ورودی در سه سطح آزموده می‌شود. در شاخه‌ها فقط آخرین بازه تغییر می‌کند.','Choose 1–6 offsets. Each is tested at three levels, only during the last phase.')+'</p><div class="axes">'+indices().map(([i,n])=>'<label><input type="checkbox" class="axis" value="'+i+'" '+(model.nodes[i][1]!==0&&model.nodes.slice(0,i).filter(n=>n[1]).length<4?'checked':'')+'>'+esc(n)+'</label>').join('')+'</div><div class="fields">'+field('radius',t('دامنهٔ تغییر ±','Offset radius ±'),'number','15')+field('threshold',t('آستانهٔ خروجی نهایی','Final output threshold'),'number','100')+'</div>'+btn('labSweep',t('اجرای تحلیل','Run sensitivity'),'primary')+'<div id="sweep"></div>',true)+
 detail(t('اعتبارسنجی با دادهٔ واقعی','Check against observations'),'<p>'+t('برای شاخص انتخابی هر سطر را به صورت شمارهٔ دوره و مقدار واقعی با پایهٔ ۱۰۰ بنویس. دورهٔ صفر را وارد نکن.','Enter period and observed index (base 100) on each line. Exclude period zero.')+'</p><textarea id="observations" dir="ltr" rows="3" placeholder="1, 103&#10;2, 106"></textarea>'+btn('labEval',t('محاسبهٔ خطا','Evaluate'))+'<p id="evaluation"></p>')+
 detail(t('ساختار و منبع مدل','Model structure and source'),(model.question?'<p class="note">'+esc(model.question)+'</p>':'')+'<code>'+x.fingerprint+'</code>'+x.phases.map(p=>'<h3>'+t('بعد از دوره ','After period ')+p.at+'</h3><div>'+p.model.nodes.map(([n,v])=>label(n)+' '+signed(v)).join(' · ')+'</div>'+p.model.edges.map(([a,b,w,d])=>'<div class="line">'+nameOf(a)+(en?' → ':' ← ')+nameOf(b)+' '+signed(w)+' · '+(1+d)+' '+label(model.unit)+'</div>').join('')).join(''))+
 (home.llm?panel(btn('labExplain',t('تفسیر نتایج با مدل زبانی · پولی','Interpret results with AI · paid'))+'<p class="note" id="analysis"></p>'):'');
 $('target').onchange=()=>changeTarget(+$('target').value);$('period').oninput=paint;paint();scrollTo(0,0)
}
function changeTarget(i){
 selected=i;$('target').value=i;band=null;
 for(const id of ['sweep','evaluation','analysis','observations'])if($(id)){$(id).textContent='';if(id==='observations')$(id).value=''}
 paint()
}
function paint(){
 const t0=+$('period').value,i=selected,r=lab.rows[t0],v=r[i],before=lab.rows[Math.max(0,t0-1)][i];
 const lines=[lab.rows.map(y=>y[i])];if(comparison)lines.push(comparison.left.map(y=>y[i]));

 $('trend').innerHTML='<div class="big"><bdi>'+num(v)+'</bdi> '+signed(v-before)+' <small>'+t('نسبت به دورهٔ قبل','vs previous period')+'</small></div>'+linePlot(lines,t0);
 $('date').textContent=L(model.unit)+' '+t0+' / '+lab.horizon;
 $('legend').textContent=t('سبز مسیر فعلی · پایه ۱۰۰','Green: current run · baseline 100')+(comparison?t(' · نارنجی مسیر مقایسه',' · Orange: comparison'):'')+(band?t(' · ناحیهٔ سایه‌دار دامنهٔ آزمون',' · Shading: tested range'):'');
 const periodModel=lab.phases.filter(p=>p.at<t0).at(-1)?.model||lab.phases[0].model;
 const speed=periodModel.nodes[i][2];
 let reasons=[];
 if(t0){
  reasons=periodModel.edges.filter(e=>e[1]===i).map(([a,b,w,d])=>{
   const at=t0-d-1,change=((lab.rows[at]?.[a]??100)-100)*w*speed;
   return [nameOf(a)+' · '+(at<0?'—':at),change]});
  const external=(s,target)=>{
   if(!s)return 0;
   let current=lab.phases.filter(p=>p.at<s).at(-1).model;
   return current.nodes[target][1]+current.events.filter(([n,start,dur,id])=>id===target&&s>=start&&s<start+dur).reduce((a,e)=>a+e[4],0)+lab.triggers.filter(e=>e[0]===s&&e[3]===target).reduce((a,e)=>a+e[4],0)
  };
  const last=external(t0-1,i);
  reasons.push([t('بازگشت به پایه','Adjustment to baseline'),-(before-100-last)*speed],[t('تغییر ورودی مستقیم','Change in direct input'),external(t0,i)-last]);
  const diff=v-before-reasons.reduce((s,e)=>s+e[1],0);if(Math.abs(diff)>.001)reasons.push([t('اثر کران','Bounding effect'),diff]);
 }
 $('drivers').innerHTML=(reasons.sort((a,b)=>Math.abs(b[1])-Math.abs(a[1])).map(([n,y])=>'<div class="spread line">'+n+signed(y)+'</div>').join('')||t('وضعیت اولیه','Initial state'))+
 lab.triggers.filter(e=>e[0]===t0).map(e=>'<div class="box">'+label(e[1])+' · '+nameOf(e[3])+' '+signed(e[4])+'</div>').join('')+
 periodModel.events.filter(e=>e[1]<=t0&&t0<e[1]+e[2]).map(e=>'<div class="box">'+label(e[0])+' · '+nameOf(e[3])+' '+signed(e[4])+'</div>').join('');
 $('values').innerHTML=r.map((v,j)=>btn('labSelect:'+j,nameOf(j)+'<strong><bdi>'+num(v)+'</bdi></strong>',j===i?'on sample':'sample')).join('');
 $('map').innerHTML=causalMap(periodModel,i);
 if(comparison&&$('versus'))$('versus').innerHTML=t('اولین اختلاف در دورهٔ ','First difference at period ')+(comparison.first??'—')+' · '+nameOf(i)+' '+(comparison.delta[t0]?signed(comparison.delta[t0][i]):t('دورهٔ مشترک نیست','Outside common horizon'));
}
async function inspect(x){
 renderRun(x);
 const related=(await api('lab_list')).filter(o=>o.root===x.root&&o.id!==x.id);
 if(related.length){
 const pick=related.find(o=>o.id===x.parent)||related[0];
 $('comparisons').innerHTML=panel('<h3>'+t('مقایسه با مسیر دیگر','Compare another timeline')+'</h3>'+sel('other',t('مسیر نارنجی','Orange line'),related.map(o=>[o.id,short(o.id)+' · '+L(o.title)+' · '+o.horizon]),pick.id)+'<div id="versus"></div>');
 $('other').onchange=()=>run('labCompare');
 comparison=await api('lab_compare',{left:pick.id,right:x.id});paint()
 }
}
async function labAction(k,v){
 switch(k){
 case 'labTemplate':case 'labBlank':case 'labCompile':{
  let next;
  if(k==='labCompile'){
   const prompt=$('idea').value.trim();if(!prompt)throw Error(t('سؤال را بنویس','Enter a question'));
   $('progress').hidden=false;$('progress').textContent=t('در حال ساخت شبکهٔ علّی…','Building causal model…');
   try{next=await api('lab_compile',{prompt,lang:en?'en':'fa'})}finally{$('progress').hidden=true}
  }else if(k==='labBlank')next={title:$('idea').value.trim().slice(0,480)||t('مدل شخصی','New model'),source:'User',unit:t('ماه','Month'),scope:t('فرضیهٔ کاربر','User hypothesis'),nodes:[[t('عامل اول','Driver'),10,1],[t('شاخص نتیجه','Outcome'),0,.5]],edges:[[0,1,.5,0]],events:[],rules:[],target:1};
  else next=structuredClone(templates[+v]);
  lab=null;cut=0;horizon=24;model=next;editor();scrollTo(0,0);return}
 case 'labAdd':case 'labDelete':return editList(k,v);
 case 'labCompare':comparison=await api('lab_compare',{left:$('other').value,right:lab.id});return paint();
 case 'labOpen':return inspect(await api('lab_get',{id:v}));
 case 'labRun':case 'labIndependent':{
  collect();let args={model,horizon};if(lab&&k==='labRun')Object.assign(args,{parent:lab.id,at:cut});
  if(lab&&k==='labRun'&&(model.unit!==lab.phases[0].model.unit||JSON.stringify(model.nodes.map(n=>n[0]))!==JSON.stringify(lab.phases[0].model.nodes.map(n=>n[0]))))throw Error(t('با تغییر نام یا تعداد متغیرها، گزینهٔ مدل مستقل از صفر را بزن.','Use new model from zero after changing variable names or time unit.'));
  const x=await api('lab_run',args);sessionStorage.removeItem('ow-idea');return inspect(x)}
 case 'labSelect':return changeTarget(+v);
 case 'labBack':case 'labForward':$('period').value=+$('period').value+(k==='labBack'?-1:1);return paint();
 case 'labExtend':case 'labFork':
  cut=k==='labExtend'?lab.horizon:+$('period').value;
  if(cut===120)throw Error(t('برای شاخهٔ تازه یک دورهٔ قبل از ۱۲۰ را انتخاب کن.','Choose an earlier period.'));
  horizon=cut===lab.horizon?Math.min(120,cut+12):lab.horizon;
  model=structuredClone(lab.phases.filter(p=>p.at<=cut).at(-1).model);model.target=selected;
  editor();scrollTo(0,0);return;
 case 'labSweep':{
  const axes=[...app.querySelectorAll('.axis:checked')].map(e=>+e.value);
  if(!axes.length||axes.length>6)throw Error(t('یک تا شش ورودی انتخاب کن.','Select 1–6 assumptions.'));
  const x=await api('lab_sweep',{id:lab.id,target:selected,axes,radius:+$('radius').value,threshold:+$('threshold').value});
  band=x;paint();
  $('sweep').innerHTML='<div class="box"><h3>'+nameOf(selected)+' · <bdi>'+num(x.min.at(-1))+' … '+num(x.max.at(-1))+'</bdi></h3>'+x.above+t(' از ',' of ')+x.count+t(' ترکیب به آستانه رسیدند. این نسبت احتمال نیست.',' combinations met the threshold. This is not a probability.')+'</div><p>'+t('رتبه بر اساس فاصلهٔ بیشترین و کمترین میانگین خروجی در سه سطح هر ورودی است.','Ranked by the range of mean outcomes across the three settings.')+'</p>'+x.rank.map(q=>'<div class="line"><div class="spread"><strong>'+nameOf(q.node)+'</strong><bdi>'+num(q.span)+'</bdi></div><meter min="0" max="'+(x.rank[0].span||1)+'" value="'+q.span+'"></meter><div class="spread">'+q.levels.map((z,i)=>'<bdi>'+num(z)+' → '+num(q.means[i])+'</bdi>').join('')+'</div><small>'+t('گروه‌های با تغییر نتیجه در آستانه ','Groups crossing threshold ')+q.flips+' / '+x.count/3+'</small></div>').join('')+'<h3>'+t('بازهٔ عبور با ثابت ماندن سایر ورودی‌ها','Crossings with other inputs held fixed')+'</h3>'+(x.crossings.map(([n,a,b])=>'<div>'+nameOf(n)+' <bdi>'+num(a)+' … '+num(b)+'</bdi></div>').join('')||t('در ۲۱ نقطهٔ بررسی‌شده عبوری دیده نشد.','No crossing among 21 tested settings.'));return}
 case 'labEval':{
  const observations=$('observations').value.trim().replace(/[۰-۹]/g,c=>String('۰۱۲۳۴۵۶۷۸۹'.indexOf(c))).replace(/٫/g,'.').split(/\n/).map(x=>x.trim().split(/[ ,،]+/).map(Number));
  const x=await api('lab_evaluate',{id:lab.id,target:selected,observations});
  $('evaluation').textContent=t('میانگین قدر مطلق خطا ','Mean absolute error ')+num(x.mae)+t(' · خطای مدل ثابت ۱۰۰ ',' · Flat baseline error ')+num(x.flat_mae)+' · n='+x.n;return}
 case 'labExplain':$('analysis').textContent=(await api('lab_explain',{id:lab.id,target:selected,lang:en?'en':'fa'})).text;return;
 case 'labExport':{
  const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([JSON.stringify(lab,null,2)],{type:'application/json'}));a.download='simulation-'+short(lab.id)+'.json';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000);return}
 }
}
