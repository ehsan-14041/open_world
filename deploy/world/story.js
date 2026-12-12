let story=null, running=false;
function storyStart(){
 const recent=home.stories;
 const status=home.storyReady?t('هر نوبت یک درخواست به مدل می‌فرستد. اطلاعات محرمانه وارد نکن.','Each turn sends a request to the model. Omit sensitive information.'):home.admin?t('ابتدا کلید و شناسهٔ مدل را در تنظیمات ذخیره کن.','Save a model and API key in Settings first.'):t('مدیر باید دسترسی مهمان به مدل را فعال کند.','Ask the administrator to enable guest AI.');
 return '<section class="hero free"><span class="tag">'+t('سناریوی آزاد · هوش مصنوعی','OPEN SCENARIO · AI')+'</span><h1>'+t('چه اتفاقی بیفتد؟','What if…?')+'</h1><p>'+t('دنیا، اتفاق و نقشت را بنویس. بعد می‌توانی تصمیم بگیری یا بگذاری داستان خودش پیش برود.','Describe a world, an event and your role. Decide what to do or let events unfold.')+'</p><textarea id="idea" aria-label="Scenario" maxlength="3000" rows="3" placeholder="'+t('مثلاً اگر از فردا در تهران هفتهٔ کاری چهارروزه شود، چه اتفاقی برای کافهٔ من می‌افتد؟','What if my city adopted a four-day workweek tomorrow? I run a café.')+'">'+esc(sessionStorage.getItem('ow-idea')||'')+'</textarea><div class="spread"><small>'+status+'</small>'+(home.storyReady?btn('storyStart',t('شروع شبیه‌سازی','Start simulation'),'primary'):home.admin?btn('settings',t('اتصال مدل','Connect model')):'')+'</div></section>'+
 (recent.length?detail(t('سناریوهای آزاد من','My simulations')+' · '+recent.length,recent.map(s=>'<div class="spread line"><div><strong>'+esc(s.headline)+'</strong><br><small>'+esc(s.prompt.slice(0,75))+' · <bdi>'+short(s.id)+'</bdi> · '+t('نوبت ','Turn ')+s.turn+'</small></div>'+btn('storyOpen:'+s.id,t('ادامه','Resume'))+'</div>').join(''),true):'')
}
function storyCard(x){
 return '<div class="box"><small>'+esc(x.time)+' · '+t('نوبت ','Turn ')+x.turn+'</small><h3>'+esc(x.headline)+'</h3>'+(x.turn?'<strong>'+esc(x.decision||t('بدون مداخله','No intervention'))+'</strong>':'')+'<p class="note">'+esc(x.event)+'</p><div class="flow">'+esc(x.cause)+'</div>'+x.effects.map(s=>'<p>• '+esc(s)+'</p>').join('')+'</div>'
}
function storyDraw(){
 const s=story,x=s.timeline.at(-1),others=home.stories.filter(o=>o.root===s.root&&o.id!==s.id);
 view='story';
 app.innerHTML='<div class="hero"><div class="spread"><span class="tag">'+t('شبیه‌سازی فرضی · نوبت ','Fictional simulation · Turn ')+x.turn+' · '+esc(x.time)+'</span><small>'+esc(x.provider)+' / '+esc(x.model)+' · <bdi>'+short(s.id)+'</bdi></small></div><h1>'+esc(x.headline)+'</h1><p class="note">'+esc(s.prompt)+'</p></div><div class="two"><div>'+
 panel((x.turn?'<small>'+t('تصمیم قبلی','Last decision')+'</small><div class="flow">'+esc(x.decision||t('بدون مداخله','No intervention'))+'</div>':'')+'<h2>'+t('چه اتفاقی افتاد؟','What happened?')+'</h2><p class="note">'+esc(x.event)+'</p><h3>'+t('چرا؟','Why?')+'</h3><p>'+esc(x.cause)+'</p><h3>'+t('پیامدها','Consequences')+'</h3>'+x.effects.map(v=>'<div class="flow">'+esc(v)+'</div>').join('')+'<div class="box"><strong>'+t('چه چیزی هنوز معلوم نیست؟','What remains uncertain?')+'</strong><br>'+esc(x.uncertainty)+'</div>')+'</div><div>'+
 panel('<h2>'+t('حالا چه کار می‌کنی؟','What will you do?')+'</h2><p>'+t('یکی از پیشنهادها را ویرایش کن یا تصمیم خودت را بنویس.','Edit a suggestion or write your own decision.')+'</p>'+x.choices.map((v,i)=>btn('storyChoice:'+i,esc(v),'choice')).join('')+'<textarea id="decision" maxlength="3000" rows="3" placeholder="'+t('تصمیم من…','My decision…')+'"></textarea><div class="row">'+btn('storyAct',t('اجرای تصمیم','Act'),'primary')+btn('storyNext',t('ادامه بده','Let it unfold'))+'</div><p><small>'+t('«ادامه بده» یک نوبت بدون دخالت تو پیش می‌رود. هر نوبت یک فراخوانی پولی است.','Let it unfold advances one turn without your input. Each turn uses a paid call.')+'</small></p>'+btn('storyAuto',t('۳ نوبت خودکار','Run 3 turns')))+
 detail(t('حافظهٔ جهان','World memory'),'<p>'+esc(x.memory)+'</p><code>'+s.id+'</code>')+'</div></div>'+
 detail(t('تاریخچه و ساخت مسیر جایگزین','History and alternate paths'),'<div id="past">'+pastRows(s.timeline)+'</div>')+
 (others.length?detail(t('مقایسه دو مسیر','Compare timelines'),sel('storyLeft',t('مسیر دیگر','Other branch'),others.map(o=>[o.id,short(o.id)+' · '+o.headline]),s.parent)+btn('storyCompare',t('مقایسه','Compare'))+'<div id="storyResult"></div>',true):'')+
 '<p class="box">'+t('این روایت را مدل از روی فرض‌های شما ساخته است. رویدادها و اعداد را خبر یا پیش‌بینی قطعی تلقی نکن.','This model-generated narrative is hypothetical. Events and numbers are not verified forecasts.')+'</p>';
}
function pastRows(rows){
 return [...rows].reverse().map(v=>storyCard(v)+btn('storyFork:'+v.turn,t('از اینجا مسیر تازه بساز','Fork here'))).join('')+(rows[0].turn?btn('storyPast:'+(rows[0].turn-1),t('قدیمی‌تر','Earlier')):'')
}
async function storyShow(s){
 story=s;home=await api('home');if(!home)return;storyDraw();scrollTo(0,0)
}
async function storyAction(k,v){
 const base=story?{branch:story.id,revision:story.revision}:{};
 if(k==='storyOpen')return storyShow(await api('get_story',{branch:v}));
 if(k==='storyChoice'){$('decision').value=story.timeline.at(-1).choices[+v];$('decision').focus();return}
 if(k==='storyPast'){$('past').innerHTML=pastRows((await api('get_story',{branch:story.id,turn:+v})).timeline);return}
 if(k==='storyFork')return storyShow(await api('fork_story',{...base,turn:+v}));
 if(k==='storyCompare'){
  const c=await api('compare_stories',{left:$('storyLeft').value,right:story.id});
  $('storyResult').innerHTML='<p>'+t('آخرین نوبت مشترک، زمان روایت‌ها ممکن است متفاوت باشد.','Last common turn. Narrative dates may differ.')+'</p><div class="two"><div>'+t('مسیر دیگر','Other')+storyCard(c.left)+'</div><div>'+t('مسیر فعلی','Current')+storyCard(c.right)+'</div></div>';return
 }
 const auto=k==='storyAuto',decision=$('decision')?.value.trim(),prompt=$('idea')?.value.trim();
 if(k==='storyStart'&&!prompt||k==='storyAct'&&!decision)throw Error(t('اول متن را وارد کن.','Please enter text first.'));
 if(auto&&!confirm(t('تا سه درخواست پولی بدون مداخله ارسال شود؟','Send up to three paid requests without intervention?')))return;
 if((auto||k==='storyNext')&&decision&&!confirm(t('متن تصمیم نادیده گرفته شود؟','Ignore your typed decision?')))return;
 running=true;
 try{
  for(let i=1;i<=(auto?3:1)&&running;i++){
   $('progress').hidden=false;$('progress').innerHTML=t('در حال ساخت ادامهٔ سناریو…','Simulating…')+(auto?' '+i+'/3 <button id="stopAuto">'+t('توقف بعد از این نوبت','Stop after this turn')+'</button>':'');
   if(auto)$('stopAuto').onclick=()=>{running=false;$('stopAuto').disabled=true};
   const s=k==='storyStart'?await api('start_story',{prompt,lang:en?'en':'fa'}):await api('continue_story',{branch:story.id,revision:story.revision,...(k==='storyAct'?{decision}:{})});
   sessionStorage.removeItem('ow-idea');await storyShow(s);
  }
 }finally{running=false;$('progress').hidden=true}
}
