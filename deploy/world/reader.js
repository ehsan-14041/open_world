'use strict';
let advanced=localStorage.getItem('ow-advanced')==='yes', logRows=[];
function processName(n){
 return ({
  world_foresight:t('مقایسهٔ آینده‌های صنعت','Comparing industry scenarios'),world_create:t('ساخت جهان','Creating world'),world_step:t('اجرای دوره','Advancing world'),world_import:t('ساخت نمونه','Loading example'),
  world_preview:t('باز کردن جهان','Opening world'),world_review:t('بازبینی جهان','Reviewing world'),world_refresh:t('پیشنهاد انتخاب‌های تازه','Refreshing choices'),
  world_discover:t('جست‌وجوی بازیگر تازه','Finding stakeholders'),world_design:t('طراحی تغییر','Drafting change'),world_edit:t('بررسی تغییر','Checking edit'),
  world_rules:t('بررسی قواعد','Checking rules'),world_sensitivity:t('مقایسهٔ مسیرها','Comparing paths'),world_screen:t('بررسی فرض‌ها','Screening assumptions'),
  world_list:t('بارگذاری جهان‌ها','Loading worlds'),world_history:t('مرور اتفاق‌ها','Loading timeline'),world_demo:t('ساخت نمونه','Building example'),
  world_outlook:t('مقایسهٔ تصمیم با صبر','Comparing with waiting'),world_reactions:t('بررسی واکنش‌ها','Checking responses'),probe:t('آزمایش اتصال','Testing provider')
 })[n]||n;
}
function stageName(k){
 return ({prepare:t('بررسی ورودی‌ها','Checking inputs'),quota:t('بررسی سقف درخواست‌ها','Checking local limits'),provider:t('در انتظار پاسخ سرویس مدل','Waiting for the model service'),validate:t('بررسی پاسخ مدل','Validating model response'),build:t('ساخت بازیگرها و روابط','Building actors and links'),decisions:t('محاسبهٔ تصمیم‌ها و پیامدها','Calculating choices and consequences'),save:t('ذخیرهٔ تغییرات','Saving changes'),done:t('انجام شد','Completed'),running:t('در حال اجرا','Running'),error:t('ناموفق','Failed'),unknown:t('نتیجه نامشخص','Unknown outcome')})[k]||k;
}
function plainIssue(r){
 const wait=r.retry?t(' حدود '+Math.ceil(r.retry/60)+' دقیقه دیگر دوباره امتحان کن.',' Try again in about '+Math.ceil(r.retry/60)+' min.'):'';
 return ({
  local_limit:t('به سقف داخلی برنامه رسیدی. '+r.max+' درخواست در '+(r.period/60)+' دقیقه.','Local limit reached. '+r.max+' calls per '+(r.period/60)+' minutes.')+wait,
  provider_limit:t('سرویس مدل درخواست را به‌دلیل محدودیت تعداد یا سهمیه رد کرد. سهمیه را بررسی کن.','The model service rate or quota limit was reached. Check usage.')+wait,
  timeout:t('زمان انتظار برای پاسخ مدل تمام شد. درخواست خودکار تکرار نشد.','The model request timed out. No automatic retry.'),
  dns:t('هاست نتوانست آدرس سرویس مدل را پیدا کند. تنظیمات DNS هاست را بررسی کن.','The host could not resolve the model service address. Check host DNS.'),
  connection:t('هاست به سرویس مدل وصل نشد. دسترسی خروجی هاست را بررسی کن.','The host could not connect. Check outbound access.'),
  tls:t('اتصال امن به مدل برقرار نشد. گواهی و تنظیمات HTTPS هاست را بررسی کن.','Secure connection failed. Check host TLS and certificates.'),
  transport:t('هاست پاسخ HTTP قابل استفاده‌ای از سرویس مدل نگرفت.','No usable HTTP response from the model service.'),
  empty_reply:t('اتصال قبل از دریافت پاسخ قطع شد.','The connection closed without a response.'),
  credentials:t('سرویس اجازهٔ دسترسی نداد. کلید و مجوز مدل را بررسی کن.','Access denied. Check the key and model permissions.'),
  credit:t('اعتبار حساب سرویس مدل را بررسی کن.','Check billing on the provider account.'),
  model:t('نام مدل یا آدرس سرویس پیدا نشد.','Model or endpoint not found.'),
  provider_down:t('سرویس مدل خطای سرور داد. کمی بعد دوباره امتحان کن.','The model service returned a server error. Try later.'),
  provider_request:t('سرویس مدل درخواست را نپذیرفت. تنظیمات مدل را بررسی کن.','The provider rejected the request. Check model settings.'),
  stale:t('این جهان تغییر کرده. آخرین نسخه را باز کن.','This world changed. Reopen it.'),
  invalid:r.stage==='validate'||r.stage==='build'?t('پاسخ مدل برای ساختن این مرحله کامل یا سازگار نبود.','The model response was incomplete or inconsistent.'):t('ورودی این مرحله پذیرفته نشد.','The input was rejected.'),
  interrupted:t('پایان اجرا ثبت نشده. پیش از تلاش دوباره، جهان ذخیره‌شده را بررسی کن.','Completion was not recorded. Check saved worlds before retrying.'),
  server:t('اجرای برنامه روی هاست متوقف شد.','The host could not complete the operation.'),
  network:t('ارتباط مرورگر با هاست قطع شد. پیش از تکرار، گزارش اجراها را ببین.','Browser connection interrupted. Check recent runs before retrying.')
 })[r.code]||r.code;
}
function traceRequest(name,args,id){
 const box=$('progress'),start=Date.now();
 if(!name.startsWith('world_')&& !['probe','lab_compile','start_story','continue_story'].includes(name))return ()=>{};
 const old=box.hidden;
 const row=document.createElement('div');row.className='running';
 const stop=$('gwStop');if(stop)stop.remove();
 const prefix=stop?box.textContent:name==='world_step'?t('دورهٔ ','Period ')+(universe.turn+1):processName(name);
 let stage=name==='world_step'?(args.evolve?t('درخواست بازبینی و محاسبه','Reviewing and calculating'):t('محاسبهٔ انتخاب‌ها','Calculating choices')):name==='world_create'?t('ارسال سناریو برای ساخت جهان','Sending scenario to build the world'):t('ارسال درخواست','Sending request');
 let active=true,pending=false;
 const draw=()=>{row.innerHTML='<strong>'+esc(prefix)+'</strong><span>'+esc(stage)+'</span><small>'+Math.floor((Date.now()-start)/1000)+t(' ثانیه',' s')+'</small>'};
 box.replaceChildren(row);if(stop)box.append(stop);box.hidden=false;draw();
 const clock=setInterval(draw,1000);
 const poll=setInterval(async()=>{
  if(pending)return;pending=true;
  try{
   const res=await fetch('api.php',{method:'POST',headers:{'X-OW':'1','Content-Type':'application/json'},body:JSON.stringify({name:'run_status',args:{id}})});
   if(res.ok){const j=await res.json();if(active&&j?.stage){stage=stageName(j.stage);draw()}}
  }catch{}finally{pending=false}
 },2000);
 return ()=>{active=false;clearInterval(clock);clearInterval(poll);row.remove();if(old)box.hidden=true};
}
function runError(e){
 if(!e.info?.code)return toast(e.message);
 const r=e.info,b=$('notice');
 b.innerHTML='<div class="spread"><strong>'+t('اجرا کامل نشد','Run incomplete')+'</strong>'+btn('dismiss',t('بستن','Close'))+'</div><p>'+esc(plainIssue(r))+'</p>'+
 (r.code==='invalid'?'<small>'+esc(lfSay(e.message))+'</small>':'')+
 ($('seed')?'<p>'+t('متن سناریو در این صفحه باقی مانده.','Your scenario is still here.')+'</p>':'')+
 '<div class="spread"><small>'+t('پیگیری ','Reference ')+esc(r.id?.slice(-8))+'</small>'+btn('runs',t('دیدن گزارش','View logs'))+'</div>';
 b.hidden=false;b.scrollIntoView({block:'start'});
}
async function runLog(){
 logRows=await api('run_list');
 const dlg=$('journal');
 dlg.innerHTML='<div class="spread"><h2>'+t('گزارش اجراها','Run history')+'</h2>'+btn('closeRuns',t('بستن','Close'))+'</div>'+
 '<small>'+t('۶۰ اجرای اخیر تا هفت روز. متن سناریو، پاسخ مدل و کلید در گزارش ذخیره نمی‌شوند.','Latest 60 runs, up to 7 days. Logs omit prompts, responses and keys.')+'</small><div class="row">'+btn('runs',t('تازه‌سازی','Refresh'))+btn('exportRuns',t('دانلود گزارش','Download JSON'))+'</div>'+
 (logRows.map((r,i)=>detail(esc(processName(r.operation))+' · '+stageName(r.status)+' · <bdi>'+r.id.slice(-8)+'</bdi>',
 '<p>'+esc(new Date(r.started*1000).toLocaleString(en?'en':'fa'))+' · '+r.channel+' · '+r.ms+' ms</p>'+
 (r.code?'<p>'+esc(plainIssue(r))+'</p>':'')+
 '<code dir="ltr">'+esc([r.provider,r.model,r.http!=null?'HTTP '+r.http:null,r.curl!=null?'cURL '+r.curl:null,r.code].filter(Boolean).join(' · '))+'</code>'+
 r.events.map(([k,ms])=>'<div class="spread"><span>'+esc(stageName(k))+'</span><bdi>'+ms+' ms</bdi></div>').join(''),i===0)).join('')||'<p>'+t('هنوز اجرایی ثبت نشده.','No runs yet.')+'</p>');
 if(!dlg.open)dlg.showModal();
}
function exportRuns(){
 const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([JSON.stringify(logRows,null,2)],{type:'application/json'}));a.download='open-world-runs.json';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000);
}
function readWorld(w,latest){
 const r=w.record,unit=esc(w.unit);
 const action=o=>Object.keys(o.effects).length?esc(o.name):t('فعلاً صبر کرد','Waited');
 const shifts=(r?r.delta:w.values.map(x=>x-100)).map((d,i)=>[i,d]).filter(([,d])=>Math.abs(d)>=.001).sort((a,b)=>Math.abs(b[1])-Math.abs(a[1]));
 function describe([i,d]){
  const dir=d>0?t('بیشتر شد','rose'):t('کمتر شد','fell');
  const changes=[];
  if(r){
   for(const a of r.actions)if(a.effects[i])changes.push(esc(a.name)+' ('+gwActorName(a.actor)+')');
   for(const x of r.arrived)if(x[2]===i)changes.push(x[5]?esc(x[5]):t('تغییر قبلی در ','Earlier effect of ')+gwName(x[1]));
   if(r.drift?.[i])changes.push(t('روند قبلی این شاخص','Scheduled trend'));
  }
  return '<div class="readChange"><span aria-hidden="true">'+(d>0?'↗':'↘')+'</span><div><strong>'+gwName(i)+' '+(r?dir:t(d>0?'بالاتر از حالت عادی است':'پایین‌تر از حالت عادی است',d>0?'starts above baseline':'starts below baseline'))+'</strong>'+
  (changes.length?'<p>'+t('چه چیزهایی اثر داشت؟ ','Contributors · ')+changes.join(t('، ',' / '))+'</p>':'')+'</div></div>';
 }
 const next=w.pending.slice().sort((a,b)=>a[0]-b[0])[0];
 const upcoming=next?t('اثر ','The effect of ')+(next[5]?esc(next[5]):gwName(next[1]))+t(' در ',' in ')+gwWhen(next[0])+t(' روی «',' affects “')+gwName(next[2])+t('» اعمال می‌شود. نتیجه به تصمیم‌های دیگر هم بستگی دارد.','”. Other choices may change the result.'):'';
 const result=r?(shifts.length?shifts.slice(0,3).map(describe).join(''):'<p>'+t('این دوره تغییری در شاخص‌ها ثبت نشد.','No indicators changed this period.')+'</p>'):'<p>'+esc(w.context)+'</p>'+shifts.slice(0,2).map(describe).join('');
 const actors=r?r.actions.map(a=>'<div class="line"><strong>'+gwActorName(a.actor)+'</strong> · '+action(a)+'</div>').join(''):w.actors.map((a,i)=>'<div class="line"><strong>'+gwActorName(i)+'</strong> · '+esc(a.intent)+'</div>').join('');
 return '<section class="reader"><div class="readerTop"><span>'+ (w.turn?gwWhen(w.turn):t('شروع سناریو','Starting point'))+'</span>'+btn('toggleView',t('نمای پیشرفته','Advanced view'))+'</div><h1>'+esc(w.title)+'</h1><small>'+t('یک مسیر فرضی بر پایهٔ انتخاب‌ها و شرایط سناریو','A possible outcome based on the scenario assumptions')+'</small>'+
 panel('<h2>'+(r?t('چه اتفاقی افتاد؟','What happened?'):t('از کجا شروع می‌کنیم؟','Where do we start?'))+'</h2>'+result+(upcoming?'<div class="coming">'+upcoming+'</div>':''))+
 detail(r?t('هر کس چه تصمیمی گرفت؟','Who did what?'):t('چه کسانی درگیرند؟','Who is involved?'),actors)+
 (latest?panel('<h2>'+t('قدم بعدی','Next step')+'</h2><p>'+t('می‌توانی تصمیم‌ها را به بازیگرها بسپاری یا انتخاب هر کدام را عوض کنی.','Let the participants decide or change their choices.')+'</p>'+
 detail(t('انتخاب تصمیم‌ها','Choose actions'),w.menus.map((m,i)=>sel('simplePick'+i,gwActorName(i),[['auto',t('خودکار · ','Auto · ')+m.items[m.recommended].name],...m.items.filter(x=>x.available).map(o=>[o.index,o.name])],chosen[i]??'auto')).join(''),Object.keys(chosen).length>0)+
 '<div class="readerGo">'+btn('gwStep',t('ادامه تا ','Continue to ')+gwWhen(w.turn+1),'primary')+btn('gwAuto',t('سه دوره جلوتر','Advance 3 periods'))+'</div><small>'+t('بدون درخواست مدل. برای بازبینی با هوش مصنوعی، نمای پیشرفته را باز کن.','No model call. AI reviews are available in Advanced view.')+'</small>'):btn('gwOpen:'+w.id,t('بازگشت به آخرین دوره','Back to latest')))+
 detail(t('جزئیات و روند تغییرات','Details and trends'),'<p>'+esc(w.prompt)+'</p>'+w.nodes.map((n,i)=>'<div class="spread line">'+esc(n)+'<bdi>'+num(w.values[i])+'</bdi></div>').join('')+'<small>'+t('مبنای فرضی ۱۰۰ است. اعداد درصد نیستند.','Illustrative baseline 100. Values are not percentages.')+'</small>')+
 '<div class="row">'+btn('home',t('همهٔ جهان‌ها','All worlds'))+btn('runs',t('گزارش اجراها','Run history'))+'</div></section>';
}
function simpleBind(w){
 w.actors.forEach((a,i)=>{const s=$('simplePick'+i);if(s)s.onchange=()=>{if(s.value==='auto')delete chosen[i];else chosen[i]=+s.value;declaredPlan=null}});
}
