'use strict';
let fsMode=true, fsReport=null, fsDraft={};
function fsReset(){fsMode=true;fsReport=null;fsDraft={}}
function fsExample(){
 const row=(title,condition,early,response,spillover,outcome,signal,counter)=>
   ({title,condition,early,response,spillover,outcome,signal,counter});
 return {
  input:{question:t('اگر هوش مصنوعی هزینهٔ ساخت تبلیغ ویدیویی را نصف کند، سودآوری استودیوهای کوچک ایران چه می‌شود؟','If AI halves video ad production costs, what happens to small Iranian studios’ margins?'),years:3},
  demo:true,
  answer:t('اگر مشتری تخفیفی معادل صرفه‌جویی بخواهد، سود هر پروژه ثابت می‌ماند. قراردادهای مستمر می‌توانند نتیجه را تغییر بدهند.','If clients claim the entire saving, profit per project stays flat. Recurring contracts could change that.'),
  uncertainty:t('چه سهمی از کاهش هزینه به مشتری منتقل می‌شود؟','How much of the saving reaches clients?'),
  action:t('برای یک ماه، دو پیشنهاد تک‌ویدیو و اشتراک ارائه کن و سود هر ساعت کار را مقایسه کن.','Test single-video and subscription quotes for one month. Compare profit per hour.'),
  gap:t('قیمت نهایی، ساعت اصلاح و هزینهٔ واقعی ده پروژهٔ مشابه را جمع کن.','Collect final fees, revision hours and actual costs for ten comparable projects.'),
  paths:[
   row(t('تقسیم صرفه‌جویی','Shared savings'),t('بخشی از کاهش هزینه به مشتری می‌رسد.','Clients get part of the saving.'),
   t('نسخه‌های بیشتر با همان بودجه ممکن می‌شود.','A fixed budget buys more versions.'),t('استودیو برای حفظ مشتری بستهٔ چندنسخه‌ای می‌فروشد.','Studios bundle variants to retain clients.'),
   t('تیم‌های خرید رسانه نسخه‌های بیشتری آزمایش می‌کنند.','Media buyers test more variants.'),t('سود هر پروژه کمی رشد می‌کند، اگر اصلاحات محدود بماند.','Profit per job rises slightly if revisions stay capped.'),t('تعداد نسخه در هر سفارش بالا می‌رود.','Variants per order rise.'),t('زمان اصلاح از زمان ذخیره‌شده بیشتر شود.','Revision time exceeds time saved.')),
   row(t('جنگ قیمت','Price war'),t('تخفیف از صرفه‌جویی بیشتر است.','Discounts exceed savings.'),
   t('تازه‌واردها قیمت را پایین می‌آورند.','New entrants undercut prices.'),t('استودیوها برای پوشش هزینه‌های ثابت کار بیشتری می‌پذیرند.','Studios chase volume to cover overhead.'),
   t('دستمزد تدوینگران آزاد تحت فشار می‌رود.','Freelance editing rates come under pressure.'),t('سود هر پروژه کاهش می‌یابد و خریداران بزرگ منتفع می‌شوند.','Profit per job falls and large buyers gain.'),t('مبلغ قراردادهای مشابه سریع‌تر از هزینه افت می‌کند.','Comparable fees fall faster than costs.'),t('قراردادها با قیمت قبلی تمدید شوند.','Clients renew at previous rates.')),
   row(t('فروش تخصص','Specialist premium'),t('استودیو بیشتر صرفه‌جویی را حفظ می‌کند.','Studios keep most savings.'),
   t('زمان بیشتری برای طراحی ایده می‌ماند.','More time remains for concept work.'),t('برندها برای حفظ هویت بصری قرارداد بلندمدت می‌بندند.','Brands book retainers for consistency.'),
   t('تقاضا برای مشاورهٔ برند بالا می‌رود.','Demand for brand consulting grows.'),t('سود هر پروژه برای تیم‌های صاحب سبک بیشتر می‌شود.','Distinctive teams earn more per job.'),t('سهم سفارش‌های تکراری با قیمت ثابت رشد می‌کند.','Fixed-price repeat orders gain share.'),t('برندها تولید را به داخل شرکت منتقل کنند.','Brands bring production in-house.'))
  ]};
}
function fsHome(){
 const d=fsDraft;
 return '<div id="fsModes">'+btn('fsMode:industry',t('آیندهٔ صنعت','Industry futures'),fsMode?'on':'')+
 btn('fsMode:world',t('شبیه‌سازی آزاد','Free simulation'),fsMode?'':'on')+'</div>'+
 '<div id="fs" '+(fsMode?'':'hidden')+'><section class="fsIntro"><div class="fsSky" aria-hidden="true"><svg viewBox="0 0 300 130"><g fill="none" stroke="#76e0c3" stroke-width="2"><path d="M5 65H85C165 65 150 14 287 14M85 65H287M85 65C165 65 150 116 287 116"/></g><g fill="#ffd28c"><circle cx="85" cy="65" r="6"/><circle cx="287" cy="14" r="5"/><circle cx="287" cy="65" r="5"/><circle cx="287" cy="116" r="5"/></g></svg></div>'+
 '<h1>'+t('آیندهٔ کدام صنعت را بررسی کنیم؟','Which industry are you exploring?')+'</h1><p>'+t('صنعت، بازار و تغییر مدنظرت را بنویس. سه مسیر و نشانه‌های هر کدام را مقایسه کن.','Describe a market and a change. Compare three paths and their early signs.')+'</p>'+
 '<div class="fsForm"><textarea dir="auto" id="fsQ" aria-label="'+t('پرسش صنعت','Industry question')+'" maxlength="3000" rows="3" placeholder="'+t('اگر هزینهٔ ساخت ویدیو نصف شود، سود استودیوهای کوچک ایران چه می‌شود؟','If video costs halve, how will small Iranian studios’ profits change?')+'">'+esc(d.question)+'</textarea>'+
 '<div class="spread">'+sel('fsYears',t('افق بررسی','Horizon'),[1,3,5,10].map(n=>[n,t(n+' سال',n+' year'+(n===1?'':'s'))]),d.years||3)+
 detail(t('داده و فرض‌های بیشتر','Additional evidence or assumptions'),'<textarea id="fsContext" aria-label="Context" maxlength="800" dir="auto" placeholder="'+t('منبع، تاریخ و مشاهدات خودت','Source, date and observations')+'">'+esc(d.context)+'</textarea>',!!d.context)+'</div>'+
 '<div class="row">'+(home.storyReady?btn('fsRun',t('مقایسهٔ سه مسیر · یک درخواست','Compare paths · one call'),'primary'):home.admin?btn('settings',t('اتصال مدل برای تحلیل','Connect AI for analysis'),'primary'):t('مدیر باید دسترسی مدل را فعال کند.','Guest AI disabled.'))+
 btn('fsDemo',t('نمونهٔ تبلیغات ویدیویی · رایگان','Video ads example · free'))+'</div><small>'+t('تحلیل بر اساس فرض‌هاست و به دادهٔ زنده وصل نیست. متن برای مدل ارسال می‌شود. اطلاعات محرمانه ننویس.','Conditional analysis without live data. Input goes to the model. Omit sensitive information.')+'</small></div></section>'+
 '<div id="fsResult" tabindex="-1">'+(fsReport?fsDraw(fsReport):'')+'</div></div>';
}
function fsDraw(r){
 const item=(label,val)=>'<div class="fsItem"><strong>'+label+'</strong><div dir="auto">'+esc(val)+'</div></div>';
 const labels=[t('مسیر مرجع','Reference'),t('مسیر دوم','Alternative A'),t('مسیر سوم','Alternative B')];
 return panel('<div class="spread"><b>'+esc(r.demo?t('نمونهٔ آموزشی','Illustrative example'):r.model)+' · '+r.input.years+t(' سال',' yr')+'</b>'+btn('fsPrint',t('چاپ / PDF','Print / PDF'))+'</div><h2 dir="auto">'+esc(r.input.question)+'</h2>'+
 (r.input.context?item(t('ورودی تکمیلی','Context'),r.input.context):'')+'<p dir="auto">'+esc(r.answer)+'</p>'+item(t('عامل تعیین‌کننده','Critical uncertainty'),r.uncertainty)+
 '<small>'+t('این‌ها فرضیه‌های مشروط‌اند. ترتیب مسیرها بیانگر احتمال نیست.','Conditional hypotheses. Order does not indicate likelihood.')+'</small>')+
 '<div class="fsGrid">'+r.paths.map((p,i)=>'<article><small>'+labels[i]+'</small><h2 dir="auto">'+esc(p.title)+'</h2>'+
 item(t('اگر','If'),p.condition)+item(t('نتیجه در پایان دوره','At the horizon'),p.outcome)+item(t('نشانهٔ زودهنگام','Watch for'),p.signal)+
 detail(t('چطور به اینجا می‌رسیم؟','How does it unfold?'),item(t('اثر اولیه','Direct effect'),p.early)+item(t('واکنش بازیگران','Response'),p.response)+item(t('اثر بر صنعت دیگر','Spillover'),p.spillover)+item(t('چه چیزی این مسیر را رد می‌کند؟','Disconfirming sign'),p.counter))+
 btn('fsSeed:'+i,t('انتقال به شبیه‌سازی','Use in simulation'))+'</article>').join('')+'</div>'+
 panel(item(t('آزمایش کم‌هزینه','Low-regret test'),r.action)+item(t('چه داده‌ای کم داریم؟','Evidence gap'),r.gap));
}
function fsCapture(){
 if($('fsQ'))fsDraft={question:$('fsQ').value.trim(),years:+$('fsYears').value,context:$('fsContext').value.trim()};
}
async function fsAction(k,v){
 fsCapture();
 if(k==='fsPrint')return window.print();
 if(k==='fsSeed'){
  const {input,paths}=fsReport;
  const seed=[input.question,input.context,t('افق به سال','Years'),input.years,t('فرض مسیر','Assumption'),paths[v].condition,t('واکنش‌ها و پیامدهای غیرمستقیم را بررسی کن.','Explore responses and indirect effects.')].filter(Boolean).join('\n');
  if(seed.length>3000)throw Error(t('برای انتقال، متن ورودی را کوتاه کن.','Shorten input before transfer.'));
  if($('seed').value.trim()&&!confirm(t('متن شبیه‌سازی جایگزین شود؟','Replace simulation draft?')))return;
  $('seed').value=seed;sessionStorage.setItem('ow-seed',seed);v='world';
 }
 if(k==='fsMode'||k==='fsSeed'){
  fsMode=v==='industry';$('fs').hidden=!fsMode;$('simulator').hidden=fsMode;
  for(const b of $('fsModes').children)b.classList.toggle('on',b.dataset.do==='fsMode:'+v);
  $(fsMode?'fsQ':'seed').focus();return;
 }
 if(k==='fsRun'){
  if(!fsDraft.question){$('fsQ').focus();throw Error(t('صنعت و تغییر را بنویس.','Describe the industry and change.'))}
  const args={...fsDraft,lang:en?'en':'fa'};if(!args.context)delete args.context;
  fsReport=await api('world_foresight',args);
 }else fsReport=fsExample();
 const el=$('fsResult');el.innerHTML=fsDraw(fsReport);el.focus({preventScroll:true});el.scrollIntoView();
}
