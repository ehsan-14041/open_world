'use strict';
const $=id=>document.getElementById(id), app=$('app'), nav=$('nav');
let en=localStorage.getItem('ow-lang')==='en',home,b,m,focusNode=16,view='home',timer,busy=false;
const t=(fa,eng)=>en?eng:fa, L=x=>String(x).split('|')[+en]||String(x).split('|')[0];
const esc=v=>String(v??'').replace(/[&<>"']/g,x=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[x]));
const btn=(id,label,c='')=>`<button data-do="${id}" class="${c}">${label}</button>`;
const panel=x=>'<section class="panel">'+x+'</section>',detail=(name,x,open=false)=>'<details '+(open?'open':'')+'><summary>'+name+'</summary>'+x+'</details>';
const opts=(ar,v)=>ar.map(([i,l])=>`<option value="${esc(i)}" ${i==v?'selected':''}>${esc(l)}</option>`).join('');
const field=(id,name,type='text',value='')=>`<label>${name}<input id="${id}" type="${type}" value="${esc(value)}" maxlength="800" autocomplete="off"></label>`;
const sel=(id,name,ar,v)=>`<label>${name}<select id="${id}">${opts(ar,v)}</select></label>`;
const modes=()=>[['low',t('کم','Low')],['central',t('متوسط','Central')],['high',t('زیاد','High')]];
const num=x=>Math.round(x*100)/100, signed=x=>'<bdi class="'+(x<0?'neg':'pos')+'">'+(x>0?'+':'')+num(x)+'</bdi>';
const day=n=>t('روز ','Day ')+n, short=id=>id.slice(0,6), node=i=>L(m.nodes[i]);
function toast(x){clearTimeout(timer);$('toast').hidden=false;$('toast').textContent=x;timer=setTimeout(()=>$('toast').hidden=true,6500)}
async function api(name,args={}){
 const id=Array.from(crypto.getRandomValues(new Uint8Array(12)),x=>x.toString(16).padStart(2,'0')).join('');
 const finish=traceRequest(name,args,id);
 try{
  let r,j;
  try{
   r=await fetch('api.php',{method:'POST',headers:{'X-OW':'1','X-OW-Run':id,'Content-Type':'application/json'},body:JSON.stringify({name,args})});
   j=await r.json();
  }catch{throw Object.assign(Error('network'),{info:{code:'network',id}})}
  if(r.status===401){login();if(name==='home')return null}
  if(!r.ok)throw Object.assign(Error(j.error==='Incorrect password'?t('رمز درست نیست.','Incorrect password'):j.error),{info:j.run});
  return j;
 }finally{finish()}
}
function layout(){
 document.documentElement.lang=en?'en':'fa';document.documentElement.dir=en?'ltr':'rtl';
 nav.innerHTML=(home?btn('lfHome',t('سؤال‌های من','My questions'))+lfMenu(t('بیشتر','More'),btn('hwHome',t('شبیه‌سازی هیبرید','Hybrid simulation'))+btn('home',t('جهان‌ها','Worlds'))+btn('runs',t('گزارش خطاها و اجراها','Run history'))+(home.admin?btn('settings',t('تنظیمات','Settings')):'')+btn('lfTheme',t('روشن یا تیره','Light or dark'))+btn('logout',t('خروج','Sign out'))):'')+btn('lang',t('English','فارسی'));
}
function login(){
 fsReset();home=null;layout();app.innerHTML='<div class="login"><div class="hero"><h1>'+t('اگر چیزی عوض شود، بعدش چه می‌شود؟','If something changes, what happens next?')+'</h1><p>'+t('یک تغییر را بنویس و پیامدهایش را قدم‌به‌قدم ببین.','Describe a change and see its consequences step by step.')+'</p></div>'+panel(field('pass',t('رمز ورود','Password'),'password')+btn('login',t('ورود','Sign in'),'primary'))+'</div>';
}
function art(i){
 const [bg,ink,accent]=[['#113947','#66cdb4','#ffcb71'],['#253058','#aaa9fb','#f6ac91'],['#14494a','#80d7cb','#d7ec82']][i];
 let paths='';
 for(let k=0;k<11;k++)paths+=i===0?`<path d="M-5 ${92+k*6} Q80 ${26+k*7} 164 ${89+k*6} T370 ${60+k*7}" />`:i===1?`<rect x="${111+k*5}" y="${18+k*5}" width="${132-k*10}" height="${132-k*10}" rx="14" transform="rotate(${k*5} 177 84)"/>`:`<ellipse cx="176" cy="84" rx="115" ry="36" transform="rotate(${k*16} 176 84)"/>`;
 return `<svg class="art" viewBox="0 0 350 170" aria-hidden="true"><rect width="350" height="170" fill="${bg}"/><g stroke="${ink}" fill="none" stroke-width="1.2">${paths}</g><circle cx="${[240,177,176][i]}" cy="${i?84:48}" r="${i?13:24}" fill="${accent}"/><text x="19" y="28" direction="ltr" font-family="monospace" font-size="12" fill="white">0${i+1} / 03</text></svg>`
}
async function landing(){
 home=await api('home');if(!home)return;view='home';layout();
 app.innerHTML=storyStart()+'<span class="tag">'+t('آزمایشگاه سناریو · نسخه ۰٫۲','SCENARIO LAB / ALPHA 0.2')+'</span><h1>'+t('سناریوهای عددی آماده','Preset simulations')+'</h1><p>'+t('۵ تصمیم در هر مسیر · اعداد فرضی‌اند و پیش‌بینی واقعی نیستند.','5 decisions per run · Illustrative assumptions, not real forecasts.')+'</p><div class="grid">'+home.cases.map((c,i)=>'<article class="card">'+art(i)+'<div><small>'+L(c.role)+'</small><h2>'+L(c.title)+'</h2><p>'+L(c.goal)+'</p>'+btn('setup:'+c.id,t('شروع سناریو','Explore scenario'),'primary')+'</div></article>').join('')+'</div>'+
 (home.branches.length?panel('<h2>'+t('مسیرهای ذخیره‌شده','Saved timelines')+'</h2>'+home.branches.map(x=>'<div class="spread line"><div>'+L(home.cases.find(c=>c.id===x.scenario).title)+' · <bdi>'+short(x.id)+'</bdi><br><small>'+t('نوبت ','Turn ')+x.turn+'/5 · '+new Date(x.updated*1000).toLocaleString(en?'en':'fa')+'</small></div>'+btn('open:'+x.id,t('ادامه','Open'))+'</div>').join('')):'');
}
async function setup(id){
 m=await api('scenario_rules',{scenario:id});view='setup';
 app.innerHTML='<div class="hero"><span class="tag">'+L(m.role)+'</span><h1>'+L(m.title)+'</h1><p>'+L(m.goal)+'</p></div><div class="two">'+panel('<h2>'+t('فرض آغازین','Starting assumption')+'</h2>'+sel('spread',t('شدت انتقال اثر بین بخش‌ها','Transmission strength'),modes(),'central')+field('prediction',t('حدست را ثبت کن (اختیاری)','Record a prediction (optional)'))+btn('start',t('ورود به روز صفر','Start on day zero'),'primary'))+panel('<h2>'+t('روش بازی','How it works')+'</h2><p>'+t('شاخص‌ها از ۱۰۰ شروع می‌شوند. هر تصمیم تا پایان مسیر اثر دارد و تکرار آن اثرها را جمع می‌کند. در هر نوبت چهار گام محاسباتی طی می‌شود.','Indices start at 100. Actions persist and stack. Each turn advances four model steps.')+'</p><p>'+t('در هر نوبت می‌توانی به گذشته برگردی و مسیر تازه‌ای بسازی. شدت کم، متوسط و زیاد ضرایب را در ۰٫۸، ۱ و ۱٫۲ ضرب می‌کند.','Fork from a past turn to try another strategy. Low, central and high multiply coefficients by 0.8, 1 and 1.2.')+'</p>')+'</div>';
}
function chart(rows,i){
 let ys=rows.map(r=>r[i]),lo=Math.min(96,...ys)-2,hi=Math.max(104,...ys)+2,Y=y=>130-(y-lo)/(hi-lo)*103;
 return `<svg class="plot" viewBox="0 0 360 166"><path d="M20 ${Y(100)}H340" stroke="#90aaa7" stroke-dasharray="4 4"/><polyline fill="none" stroke="#007763" stroke-width="3" points="${ys.map((y,j)=>(22+63*j)+','+Y(y)).join(' ')}"/>${ys.map((y,j)=>`<circle cx="${22+j*63}" cy="${Y(y)}" r="4" fill="#007763"/><text x="${22+j*63}" y="${Y(y)-10}" text-anchor="middle" font-size="11">${y}</text><text x="${22+j*63}" y="155" text-anchor="middle" font-size="11">${m.days[j]}</text>`).join('')}</svg>`
}
function pathTo(i){
 // Find the shortest directed route from the initiating shock.
 const queue=[[0]],seen=new Set([0]);
 while(queue.length){
  const path=queue.shift(),last=path.at(-1);
  if(last===i)return path;
  for(const edge of m.edges)if(edge.from===last&&!seen.has(edge.to)){
   seen.add(edge.to);queue.push([...path,edge.to])
  }
 }
 return [];
}
function chain(i){
 const path=pathTo(i);
 if(!path.length)return '';
 const r=b.history.at(-1);
 return '<div class="box"><strong>'+t('یک مسیر انتقال از شوک اولیه','One path from the shock')+'</strong><div class="chain">'+path.map((n,j)=>{
 const edge=m.edges.find(x=>x.from===path[j-1]&&x.to===n);
 return (j?'<span>↓ '+(edge.weight<0?t('معکوس','inverse'):t('هم‌جهت','direct'))+'</span>':'')+btn('node:'+n,node(n)+' · <bdi>'+r[n]+'</bdi>',n===i?'on':'')
 }).join('')+'</div><small>'+t('عدد هر گره حاصل همهٔ روابط و تصمیم‌هاست.','Values reflect all links and actions.')+'</small></div>';
}
function relations(i){
 const edge=(x)=>'<div class="flow">'+node(x.from)+(en?' → ':' ← ')+node(x.to)+' · '+signed(x.weight*({low:.8,central:1,high:1.2}[b.spread]))+' · '+t('تأخیر ','Lag ')+(1+x.lag)+t(' گام',' steps')+'</div>';
 const r=b.history.at(-1),effects=m.edges.filter(x=>x.to===i||x.from===i);
 return '<h3>'+node(i)+' · <bdi>'+r[i]+'</bdi></h3>'+chart(b.history,i)+'<small>'+t('محور افقی روز است. حساسیت به شدت انتقال، از کم تا زیاد','Day on horizontal axis. Sensitivity from low to high')+'</small><div class="row">'+modes().map(([k,l])=>'<span>'+l+' <bdi>'+b.sensitivity[k][i]+'</bdi></span>').join('')+'</div><div class="box">'+t('بازیگر مرتبط','Related actor')+' · '+L(m.actors[Math.min(i,9)])+effects.map(edge).join('')+'<small>'+t('منبع همهٔ ضرایب فرض طراح است. علامت، جهت اثر را نشان می‌دهد.','All weights are designer assumptions. Signs indicate direction.')+'</small></div>'+chain(i);
}
function draw(){
 view='play';const turn=b.moves.length,r=b.history.at(-1),prev=b.history.at(-2)||r;
 let metrics=[...new Set([...m.targets.map(x=>x[0]),18,16,17,14])].slice(0,4);
 let rel=home.branches.filter(x=>x.root===b.root&&x.id!==b.id);
 let choices=m.actions.map(([name,fx],i)=>btn('move:'+i,'<strong>'+L(name)+'</strong><small>'+(Object.entries(fx).map(([k,v])=>node(k)+' '+signed(v)).join(' · ')||t('بدون مداخلهٔ تازه','No new intervention'))+'</small>','choice')).join('');
 let ranking=r.map((v,i)=>[i,v-prev[i]]).filter(([i,d])=>i&&Math.abs(d)>.01).sort((a,b)=>Math.abs(b[1])-Math.abs(a[1])).slice(0,3);
 app.innerHTML='<div class="hero"><div class="spread"><span class="tag">'+day(b.day)+' · '+L(m.role)+'</span><small><bdi>'+short(b.id)+'</bdi> · '+modes().find(x=>x[0]===b.spread)[1]+'</small></div><h2>'+L(m.title)+'</h2><p>'+L(m.goal)+'</p><div class="track">'+m.days.map((d,i)=>'<span class="'+(i<=turn?'done':'')+'">'+day(d)+'</span>').join('')+'</div></div>'+
 '<div class="metrics">'+metrics.map(i=>btn('node:'+i,node(i)+'<strong>'+r[i]+'</strong>'+signed(r[i]-prev[i])+' <small>'+t('این دور','this turn')+'</small>')).join('')+'</div>'+
 '<div class="two"><div>'+panel(turn===5?'<span class="tag">'+t('پایان مسیر','Run complete')+'</span><h2>'+(b.targets_met?t('هر دو هدف محقق شد','Both targets met'):t('به هر دو هدف نرسیدی','One or more targets missed'))+'</h2><p>'+L(m.goal)+'</p><p>'+t('حدس اولیه','Initial prediction')+' · '+esc(b.prediction||'—')+'</p>'+btn('retry',t('تکرار با همان فرض','Replay from zero'),'primary'):'<h2>'+t('تصمیم برای ','Decision for ')+day(m.days[turn+1])+'</h2><small>'+t('اثر مستقیم بر شاخص‌ها، پیش از واکنش زنجیره‌ای','Direct index changes before propagation')+'</small>'+choices)+
 panel('<h3>'+t('بیشترین تغییرات این دور','Biggest shifts this turn')+'</h3>'+(ranking.map(([i,v])=>'<div class="spread line">'+node(i)+signed(v)+'</div>').join('')||t('هنوز تصمیمی ثبت نشده','No moves yet')))+
 '</div><div>'+panel('<h2>'+t('نقشهٔ اثرها','Impact explorer')+'</h2><div id="rel">'+relations(focusNode)+'</div>')+'</div></div>'+
 detail(t('شبکهٔ ۲۰ شاخص · برای بررسی انتخاب کن','20 indices · select to inspect'),'<div class="nodes">'+r.map((v,i)=>btn('node:'+i,node(i)+'<bdi>'+v+'</bdi>',focusNode===i?'on':'')).join('')+'</div>',true)+
 detail(t('بازگشت و ساخت شاخه','Fork timeline'),sel('turn',t('برگشت به پایان','Return to'),m.days.slice(0,Math.min(5,turn+1)).map((d,i)=>[i,day(d)]),0)+sel('newSpread',t('شدت انتقال فقط در روز صفر تغییر می‌کند','Change transmission only at day zero'),modes(),b.spread)+btn('fork',t('ساخت مسیر جدید','Create branch'),'primary'),turn===5)+
 (rel.length?detail(t('مقایسه دو آینده','Compare timelines'),sel('left',t('مقایسه با مسیر','Compare with'),rel.map(x=>[x.id,short(x.id)+' · '+day(m.days[x.turn])]),b.parent)+btn('compare',t('مقایسه','Compare'))+'<div id="comparison"></div>',true):'')+
 detail(t('تاریخچه و شواهد','Timeline and evidence'),'<code>'+b.id+'</code>'+b.moves.map((a,i)=>'<div class="line">'+day(m.days[i+1])+' · '+L(m.actions[a][0])+'</div>').join('')+b.evidence.map(x=>'<div class="box">'+day(m.days[x.turn])+' · '+esc(x.note)+' / '+esc(x.source)+'</div>').join('')+field('note',t('یادداشت (بدون اثر عددی)','Note (does not change indices)'))+field('source',t('منبع','Source'))+btn('evidence',t('ثبت شاهد','Save evidence')))+
 (home.admin?detail(t('تحلیل هوش مصنوعی','AI analysis'),home.llm?'<p>'+t('شاخص‌ها، انتخاب‌ها و سؤال به ارائه‌دهنده ارسال می‌شوند. هزینه بر عهدهٔ حساب شماست.','Indices, choices and question go to your provider. Usage may incur charges.')+'</p>'+field('question',t('سؤال اختیاری','Optional question'))+btn('explain',t('تحلیل مسیر','Explain run'))+'<p class="note" id="answer"></p>':btn('settings',t('تنظیم ارائه‌دهنده','Configure provider'))):'');
 $('turn').onchange=()=>{ $('newSpread').disabled=+$('turn').value>0;if($('newSpread').disabled)$('newSpread').value=b.spread };
}
async function settings(){
 const [s,lim]=await Promise.all([api('settings'),api('foresight_settings')]);view='settings';
 app.innerHTML=(b&&home.branches.some(x=>x.id===b.id)?btn('open:'+b.id,t('بازگشت به مسیر','Back to run')):'')+'<h1>'+t('مدیریت اتصال‌ها','Connections')+'</h1><p>'+t('ذخیرهٔ هر مدل آن را پیش‌فرض می‌کند. برای نگه داشتن کلید قبلی کادر را خالی بگذار. تست اتصال یک درخواست واقعی می‌فرستد.','Save to set the default. Leave key blank to retain it. Testing sends a paid request.')+'</p>'+(s.curl?'':'PHP curl missing')+'<div class="two">'+['avalai','gemini'].map(p=>panel('<h2>'+(p==='avalai'?'AvalAI':'Google Gemini')+' '+(s[p]?'✓':'')+'</h2>'+(s.default===p?'<span class="tag">'+t('پیش‌فرض','Default')+'</span>':'')+field(p+'Model',t('شناسهٔ دقیق مدل','Exact model ID'),'text',s[p+'_model'])+field(p+'Key','API key','password')+'<div class="row">'+btn('save:'+p,t('ذخیره','Save'),'primary')+btn('probe:'+p,t('تست اتصال','Test'))+btn('remove:'+p,t('حذف کلید','Remove'))+'</div>')).join('')+'</div>'+
 panel('<h2>'+t('سقف مصرف روزانه','Daily limit')+'</h2><p>'+t(`این سقف را خود برنامه می‌گذارد تا هزینهٔ حسابت از کنترل خارج نشود. امروز ${lfN(lim.used_today)} فراخوانی از ${lfN(lim.daily_calls)} مصرف شده. هر روز ساعت ۳:۳۰ بامداد تهران از نو شروع می‌شود.`,`This app sets the limit so your account cannot run up a surprise bill. ${lim.used_today} of ${lim.daily_calls} calls used today. It resets at 00:00 UTC.`)+'</p><label for="lfDaily">'+t('حداکثر فراخوانی در روز (۰ تا ۵۰۰)','Most calls per day (0 to 500)')+'</label><input id="lfDaily" inputmode="numeric" maxlength="3" autocomplete="off" value="'+lim.daily_calls+'"><p><small>'+t('هر تحلیل عمیق ۸ فراخوانی دارد و برای شروع ۱۰ تا لازم است. سؤال‌های تحلیل را محدود می‌کند، نه شبیه‌سازی‌های قدیمی را.','A deep analysis makes 8 calls and needs 10 free to start. The limit covers question analyses, not the older simulations.')+'</small></p><div class="row">'+btn('saveDaily',t('ذخیرهٔ سقف','Save the limit'),'primary')+'</div>')+
 panel('<h2>'+t('آزمایش سایت با Claude','Let Claude test this site')+'</h2><p>'+t('یک فایل دسترسی موقت می‌سازد. ۲۴ ساعت اعتبار دارد، سؤال‌های تو را نشان نمی‌دهد، به کلیدها و تنظیمات دسترسی ندارد و حداکثر ۱۰ فراخوانی از سهمیهٔ تو مصرف می‌کند. متن فایل را در چت نفرست.','Creates a temporary access file. It lasts 24 hours, cannot see your questions, keys or settings, and can use at most 10 calls from your budget. Do not paste its contents in a chat.')+'</p>'+(s.test_until?'<p><b>'+t('فعال تا ','Active until ')+esc(new Date(s.test_until*1000).toLocaleString(en?'en-GB':'fa-IR'))+'</b></p>':'')+'<div class="row">'+btn('testFile',s.test_until?t('ساخت فایل تازه','Create a new file'):t('ساخت فایل دسترسی','Create the access file'),'primary')+(s.test_until?btn('testOff',t('لغو دسترسی','Revoke')):'')+'</div>')+
 panel('<h2>MCP · Streamable HTTP</h2><code>'+esc(new URL('mcp.php',location.href))+'</code><p>'+t('توکن دسترسی به همهٔ مسیرهای مدیر و تحلیل پولی می‌دهد. فقط یک بار نمایش داده می‌شود.','Bearer grants access to admin runs and paid analysis. Shown once.')+'</p>'+access('token',s.token))+
 panel('<h2>'+t('آزمایش با مهمان','Invite testers')+'</h2><p>'+t('مسیرها خصوصی‌اند. استفاده از مدل برای مهمان اختیاری و با هزینهٔ مدیر است.','Guest sessions are private. Optional AI usage is billed to you.')+'</p>'+access('invite',s.invite)+'<p>'+t('حداکثر ۱۰ درخواست در ساعت برای هر نشست، با سقف مشترک ۴۰ درخواست.','10 calls per guest session per hour within the shared 40-call limit.')+'</p>'+btn('guestAI:'+(s.guest_story?'no':'yes'),s.guest_story?t('غیرفعال کردن مدل برای مهمان','Disable guest AI'):t('فعال کردن مدل برای مهمان','Enable guest AI')));
}
function access(k,yes){return '<div class="row">'+btn('rotate:'+k,yes?t('جایگزینی','Rotate'):t('ساخت','Generate'),'primary')+btn('disable:'+k,t('لغو دسترسی','Revoke'))+'</div><code id="'+k+'">'+(yes?'••••••':'—')+'</code>'}
async function show(x){
 b=x;home=await api('home');m=await api('scenario_rules',{scenario:b.scenario});focusNode=m.targets[0][0];draw();window.scrollTo(0,0)
}
async function action(op){
 const [k,v]=op.split(':'),base=b?{branch:b.id,revision:b.revision}:{};
 if($('fsQ')&&!k.startsWith('fs'))fsCapture();
 if($('idea'))sessionStorage.setItem('ow-idea',$('idea').value);
 if($('seed'))sessionStorage.setItem('ow-seed',$('seed').value);
 if(k==='runs')return runLog();
 if(k==='closeRuns')return $('journal').close();
 if(k==='exportRuns')return exportRuns();
 if(k==='dismiss')return;
 if(k==='toggleView'){
  advanced=!advanced;localStorage.setItem('ow-advanced',advanced?'yes':'no');
  if(!advanced){evolve=live=false;declaredPlan=null}
  gwRender();scrollTo(0,0);return;
 }
 if(k.startsWith('lf'))return lfAction(k,op.slice(k.length+1));
 if(k.startsWith('hw'))return hwAction(k,v);
 if(k.startsWith('fs'))return fsAction(k,v);
 if(k.startsWith('gw'))return gwAction(k,v);
 if(k==='labHome')return labHome();
 if(k==='legacy')return landing();
 if(k.startsWith('lab'))return labAction(k,v);
 if(k.startsWith('story'))return storyAction(k,v);
 switch(k){
 case 'guestAI':if(v==='yes'&&!confirm(t('هزینهٔ مدل مهمان از حساب تو کم می‌شود. فعال شود؟','Guest calls use your paid account. Enable?')))return;await api('guest_story',{enable:v==='yes'});return settings();
 case 'lang':en=!en;localStorage.setItem('ow-lang',en?'en':'fa');layout();if(!home)return login();if(view==='lf')return lf.p?lfOpen(lf.p.id,true):lfHome();if(view==='worldHome')return worldHome();if(view==='hw')return hwRender();if(view==='universe')return gwRender();if(view==='edit'){collect(false);return editor()}if(view==='lab')return inspect(lab);if(view==='story'){const text=$('decision').value;storyDraw();$('decision').value=text;return}if(view==='play')return draw();if(view==='setup')return setup(m.id);if(view==='settings')return settings();return labHome();
 case 'login':await api('login',{password:$('pass').value});return lfHome();
 case 'logout':fsReset();universe=null;chosen={};sessionStorage.removeItem('ow-seed');sessionStorage.removeItem('ow-idea');story=null;await api('logout');b=null;return login();
 case 'home':return worldHome();
 case 'settings':return settings();
 case 'setup':return setup(v);
 case 'start':return show(await api('start_scenario',{scenario:m.id,spread:$('spread').value,...($('prediction').value.trim()?{prediction:$('prediction').value}:{})}));
 case 'open':return show(await api('get_scenario',{branch:v}));
 case 'move':return show(await api('advance_turn',{...base,action:+v}));
 case 'node':focusNode=+v;$('rel').innerHTML=relations(+v);document.querySelectorAll('.nodes button').forEach((el,i)=>el.classList.toggle('on',i===+v));$('rel').scrollIntoView({block:'center',behavior:'smooth'});return;
 case 'fork':case 'retry':return show(await api('fork_scenario',{...base,turn:k==='retry'?0:+$('turn').value,spread:k==='retry'?b.spread:$('newSpread').value}));
 case 'evidence':await show(await api('add_evidence',{...base,note:$('note').value,source:$('source').value}));return toast(t('شاهد ثبت شد','Saved'));
 case 'compare':{
 const c=await api('compare_branches',{left:$('left').value,right:b.id}),r=c.rows.at(-1);
 $('comparison').innerHTML='<p>'+t('آخرین روز مشترک','Last shared day')+' · '+day(m.days[r.turn])+' / '+t('اولین اختلاف','First difference')+' · '+(c.first===null?'—':day(m.days[c.first]))+'</p><div class="scroll"><table><tr><th>'+t('شاخص','Index')+'</th><th>'+short(c.left.id)+'</th><th>'+short(b.id)+'</th><th>Δ</th></tr>'+r.delta.map((x,i)=>'<tr><td>'+node(i)+'</td><td>'+r.left[i]+'</td><td>'+r.right[i]+'</td><td>'+signed(x)+'</td></tr>').join('')+'</table></div>';return}
 case 'explain':$('answer').textContent=(await api('explain_scenario',{branch:b.id,lang:en?'en':'fa',...($('question').value.trim()?{question:$('question').value}:{})})).text;return;
 case 'probe':return toast((await api('probe',{provider:v})).text);
 case 'save':case 'remove':if(k==='remove'&&!confirm(t('کلید حذف شود؟','Remove key?')))return;await api('save',{provider:v,model:$(v+'Model').value,key:$(v+'Key').value,remove:k==='remove'});await settings();return toast(t('ذخیره شد','Saved'));
 case 'saveDaily':{const n=$('lfDaily').value.trim().replace(/[۰-۹]/g,d=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(d));if(!/^\d{1,3}$/.test(n)||+n>500)return toast(t('عددی بین ۰ تا ۵۰۰ بنویس.','Enter a number from 0 to 500.'));await api('foresight_settings',{daily_calls:+n});await settings();return toast(t('سقف روزانه ذخیره شد.','Daily limit saved.'))}
 case 'testOff':await api('rotate',{kind:'test',disable:true});await settings();return toast(t('دسترسی لغو شد.','Access revoked.'));
 case 'testFile':{const r=await api('rotate',{kind:'test'});await lfDownload({mime:'application/json',filename:'open-world-test.json',content:JSON.stringify({url:new URL('mcp.php',location.href).href,token:r.secret,expires:new Date(r.until*1000).toISOString()},null,1)});await settings();return toast(t('فایل open-world-test.json دانلود شد.','open-world-test.json was downloaded.'))}
 case 'rotate':case 'disable':if(!confirm(t('مقدار قبلی از اعتبار می‌افتد. ادامه؟','Previous value will stop working. Continue?')))return;
 const result=await api('rotate',{kind:v,disable:k==='disable'});await settings();$(v).textContent=result.secret||'—';return;
 }
}
async function run(op){
 if(busy)return;busy=true;document.body.classList.add('busy');$('toast').hidden=true;
 if(!['runs','closeRuns','exportRuns'].includes(op))$('notice').hidden=true;
 try{await action(op)}catch(e){if(!home)login();runError(e)}finally{busy=false;document.body.classList.remove('busy')}
}
document.addEventListener('click',e=>{let x=e.target.closest('[data-do]');if(x)run(x.dataset.do)});
document.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.id==='pass')run('login')});
run('lfHome');
