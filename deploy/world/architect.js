'use strict';
function arPanel(w,latest){
 const messages={
  blocked:t('کنش قابل پرداختی که فوراً به هدف نزدیک کند ندارد','No affordable immediate gain'),
  budget:t('بودجه برای هیچ کنشی کافی نیست','No affordable action'),
  repeated:t('سه بار یک انتخاب تکرار شده','Same choice three times'),
  conflict:t('هدف‌ها در خلاف جهت هم هستند','Opposing goals'),
  isolated:t('بدون پیوند علّی فعال','No active causal link'),
  unrepresented:t('تغییر محسوس، بدون هدف مستقیم بازیگران','Large change with no direct stakeholder goal'),
  unexplained:t('تغییر با سوابق سازگار نیست','Change inconsistent with log')
 };
 const gaps=w.gaps.length?detail(t('موارد قابل بررسی','Review signals')+' · '+w.gaps.length,w.gaps.map(g=>'<div class="line"><strong>'+(g.actor!=null?gwActorName(g.actor):gwName(g.node))+'</strong> · '+messages[g.code]+(g.actors?' · '+g.actors.map(gwActorName).join(' / '):'')+'</div>').join('')):'';
 if(!latest)return gaps;
 const kinds=[['action',t('کنش','Action')],['actor',t('بازیگر','Actor')],['factor',t('عامل','Factor')],['edge',t('رابطهٔ علّی','Causal link')],['event',t('رویداد','Event')]];
 return gaps+detail(t('تغییر جهان · افزودن بازیگر، کنش یا عامل','Shape the world · add actors, actions or factors'),
 '<p>'+t('هر تغییر یک شاخه می‌سازد. شاخهٔ اصلی دست‌نخورده می‌ماند.','Each edit opens a branch and keeps the original intact.')+'</p><div class="labgrid">'+sel('arKind',t('افزودن','Add'),kinds,'action')+sel('arActor',t('مجری کنش','Acting participant'),w.actors.map((a,i)=>[i,a.name]),activeActor)+'</div>'+
 (home.storyReady?'<textarea id="arNote" maxlength="3000" rows="2" placeholder="'+t('چه کسی وارد می‌شود یا چه کاری انجام می‌دهد؟','Who joins or what do they do?')+'"></textarea>'+btn('gwArAI',t('پیش‌نویس با مدل · یک درخواست پولی','Draft with AI · one paid call')):'')+
 '<div id="arManual"></div><div id="arDraft"></div><div id="arResult" aria-live="polite"></div>');
}
function arBind(){
 if(!$('arKind'))return;
 const reset=()=>{
  const w=universe,k=$('arKind').value;
  $('arActor').parentElement.hidden=k!=='action';
  $('arDraft').innerHTML=$('arResult').innerHTML='';
  const nodes=w.nodes.map((n,i)=>[i,n]);
  const label=field('arName',t('نام','Name')),node=sel('arNode',t('شاخص','Index'),nodes,0);
  const lag=field('arLag',t('تأخیر ۱ تا ۵','Lag 1–5'),'number',1);
  const dir=sel('arDir',t('جهت','Direction'),[['up',t('افزایش','Increase')],['down',t('کاهش','Decrease')]],'up');
  const target=sel('arTarget',t('شاخص مقصد','Destination'),nodes,1);
  const weight=field('arWeight',t('ضریب از منفی یک تا یک','Weight from −1 to 1'),'number',0.5);
  const form={
   actor:label+field('arIntent',t('هدف و محدودیت','Intent and constraint'))+field('arBelief',t('برداشت اولیه','Prior belief'))+field('arBudget',t('منابع ۰ تا ۱۰۰','Budget 0–100'),'number',12)+node+field('arGoal',t('مقدار هدف ۰ تا ۲۰۰','Target 0–200'),'number',125)+field('arFirst',t('کنش اول','First action'))+field('arSecond',t('کنش دوم','Second action')),
   action:label+node+dir+sel('arSize',t('اندازهٔ اثر','Magnitude'),[['tiny','1'],['small','3'],['medium','6'],['large','10']],'small')+field('arCost',t('هزینه ۰ تا ۱۰','Cost 0–10'),'number',2)+field('arRisk',t('ریسک ۰ تا ۱۰','Risk 0–10'),'number',3),
   factor:label+field('arLevel',t('مقدار اولیه','Initial value'),'number',100)+node+weight+target+field('arOut',t('ضریب خروجی','Output weight'),'number',0.5)+lag,
   edge:node+target+weight+lag,
   event:label+node+field('arDelta',t('تغییر از منفی ۳۰ تا ۳۰','Change −30 to 30'),'number',5)+lag
  };
  $('arManual').innerHTML=detail(t('تعریف دستی بدون مدل','Define manually without AI'),'<div class="labgrid">'+form[k]+'</div>'+btn('gwArManual',t('ساخت پیش‌نویس قابل ویرایش','Build editable draft')),!home.storyReady);
 };
 $('arKind').onchange=reset;$('arActor').onchange=reset;reset();
}
function arManual(kind,actor){
 const val=id=>$('ar'+id)?.value.trim(),num=id=>Number(val(id));
 const n=num('Node'),name=val('Name'),goal=num('Goal'),dir=goal>universe.values[n]?'up':'down';
 const data={
  actor:{name,intent:val('Intent'),belief:val('Belief'),budget:num('Budget'),risk:5,goals:[[n,goal]],options:[[val('First'),1,2,[[n,dir,'small']]],[val('Second'),4,5,[[n,dir,'medium']]]],ties:[]},
  action:[actor,[name,num('Cost'),num('Risk'),[[n,val('Dir'),val('Size')]]]],
  factor:[name,num('Level'),n,num('Weight'),num('Target'),num('Out'),num('Lag')],
  event:[name,n,num('Delta'),num('Lag')],
  edge:[n,num('Target'),num('Weight'),num('Lag')]
 };
 return {kind,data:data[kind]};
}
async function arHandle(k,base){
 const w=universe,kind=$('arKind').value,actor=+$('arActor').value;
 if(k==='gwArAI'||k==='gwArManual'){
  const r=k==='gwArAI'?await api('world_design',{...base,kind,actor,note:$('arNote').value.trim()}):await api('world_edit',{...base,edit:arManual(kind,actor)});
  $('arResult').innerHTML='';
  $('arDraft').innerHTML='<p>'+esc(r.reason||'')+'</p>'+detail(t('ویرایش جزئیات و فرض‌ها','Edit details and assumptions'),'<p>'+w.nodes.map((n,i)=>i+' · '+esc(n)).join(' / ')+'</p><textarea id="arJSON" dir="ltr" rows="6" aria-label="JSON">'+esc(JSON.stringify(r.edit.data))+'</textarea>')+
   (kind==='action'?sel('arRun',t('نحوهٔ اعمال','How to apply'),[['pin',t('نگه داشتن در منو','Keep in menu')],['once',t('اجرای یک‌باره همراه سایر انتخاب‌ها','Run once with other choices')]],'pin'):'')+btn('gwArPreview',t('محاسبهٔ دوباره','Recalculate'));
  $('arJSON').oninput=()=>{$('arResult').innerHTML=''};
  if($('arRun'))$('arRun').onchange=()=>{$('arResult').innerHTML=''};
 }
 const edit={kind,data:JSON.parse($('arJSON').value)},execute=$('arRun')?.value==='once';
 if(kind==='action'&&edit.data[0]!==actor)throw Error(t('مجری را از فهرست انتخاب کن','Select the actor from the menu'));
 const choices=execute?Object.entries(chosen).filter(([i])=>+i!==actor).map(([i,j])=>[+i,j]):[];
 const req={...base,edit,execute,choices};
 if(k==='gwArSave'){
  if($('arResult').dataset.request!==JSON.stringify(req))throw Error(t('دوباره محاسبه کن','Recalculate first'));
  const x=await api('world_edit',{...req,commit:true}),prev={...chosen};
  if(kind==='action'&&!execute&&prev[actor]===w.actors[actor].options.length)prev[actor]++;
  if(kind==='actor')activeActor=x.actors.length-1;
  if(kind==='action')activeActor=actor;
  await gwShow(x);if(!execute){chosen=prev;gwSelectUI()}return;
 }
 const x=(await api('world_edit',req)).preview,d=edit.data;
 const desc=kind==='edge'?gwName(d[0])+' → '+gwName(d[1])+' · '+signed(d[2])+' · '+d[3]:evItem(edit);
 const extra=kind==='actor'?'<p>'+esc(d.belief)+' · '+t('منابع ','Budget ')+d.budget+' · '+d.goals.map(([i,v])=>gwName(i)+' → '+v).join(' / ')+'</p>'+x.menus.at(-1).items.slice(0,-1).map(o=>'<div>'+esc(o.name)+' · '+gwFX(o)+' · '+t('هزینه ','Cost ')+o.cost+'</div>').join(''):'';
 $('arResult').innerHTML='<div class="box"><strong>'+desc+'</strong>'+extra+(execute?'<p>'+t('تغییر کل دوره با تصمیم همهٔ بازیگران','Net period change with all decisions')+'</p>'+x.record.delta.map((v,i)=>v?gwName(i)+' '+signed(v):'').filter(Boolean).join(' / '):'')+'</div>'+btn('gwArSave',execute?t('اجرا روی شاخهٔ جدید','Run on new branch'):t('ثبت در شاخهٔ جدید','Save on new branch'),'primary');
 $('arResult').dataset.request=JSON.stringify(req);
}
