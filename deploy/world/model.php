<?php
require_once __DIR__.'/engine.php';
// Each node is a normalized index. Consecutive pairs form four levels in a transmission chain.
function models(){
$common="تقاضا|Demand;هزینه جاری|Operating costs;اعتماد|Confidence;ظرفیت|Capacity;کیفیت خدمات|Service quality;قیمت فروش|Price;مشتریان|Customers;درآمد|Revenue;نقدینگی|Liquidity;ریسک|Risk;حاشیه سود|Margin;تاب‌آوری|Resilience";
$links=[[0,1,.65],[0,2,.48],[1,3,.65],[2,4,.72],[3,5,.64],[4,6,.6],[5,7,.6],[6,7,.4],[5,8,-.4],[6,10,-.42],[3,9,.58],[7,9,.38],[9,13,.4],[9,18,-.7],[9,16,-.45],[10,14,.36],[11,12,.5],[12,14,.45],[13,14,-.6],[13,15,.55],[14,15,.6],[8,14,.56],[15,18,.5],[15,16,.55],[16,17,-.37],[10,17,-.45],[16,19,.35],[12,19,.38],[17,19,-.45],[18,19,.28]];
$cases=[
'oil'=>['اگر قیمت نفت دو برابر شود؟|What if oil prices double?','مدیر شرکت هواپیمایی|Airline director','نفت از ۷۵ به ۱۵۰ دلار رسیده. تا روز ۹۰ نقدینگی را بالای ۹۰ و مشتریان را بالای ۹۵ نگه دار.|Oil jumps from $75 to $150. Finish with liquidity above 90 and customers above 95.',100,
'نفت|Oil;سوخت جت|Jet fuel;مواد پلیمری|Polymers;کرایه بار|Freight;بسته‌بندی|Packaging;غذا|Food;هزینه هتل|Hotel rates;فشار سفر|Travel pressure',
'صادرکننده نفت|Oil exporter;پالایشگاه|Refinery;پتروشیمی|Petrochemicals;باربری|Freight company;تولیدکننده بسته‌بندی|Packaging firm;فروشگاه|Grocer;هتل|Hotel;مسافر|Traveller;رقیب|Rival;شرکت هواپیمایی|Airline',
[['افزایش قیمت بلیت|Raise fares',[13=>10,16=>4,14=>-6]],['تثبیت هزینه سوخت|Lock fuel costs',[9=>-14,16=>-3,17=>-4]],['کاهش پروازها|Cut flights',[9=>-9,11=>-7,14=>-3]],['حفظ مشتری با تخفیف|Offer discounts',[13=>-6,14=>9,16=>-2]]]],
'board'=>['اگر مدیرعامل ان‌ویدیا استعفا دهد؟|What if NVIDIA’s CEO resigns?','رئیس هیئت‌مدیره|Board chair','استعفا ناگهانی است. تا پایان دوره اعتماد را بالای ۱۰۰ و ریسک را زیر ۱۰۰ برسان.|A sudden resignation. Finish with confidence above 100 and risk below 100.',48,
'ابهام مدیریت|Leadership gap;تردید بازار|Market doubt;ابهام نقشه راه|Roadmap uncertainty;هزینه تأمین مالی|Financing cost;تأخیر طراحی|Design delay;فشار سرمایه|Capital pressure;تأخیر تحویل|Delivery delay;فشار رقبا|Competitive pressure',
'هیئت‌مدیره|Board;سهام‌دار|Shareholder;تیم محصول|Product team;بانک|Bank;طراح تراشه|Chip designer;صندوق|Fund;کارخانه|Foundry;رقیب|Rival;مشتری ابری|Cloud buyer;مدیریت|Management',
[['انتصاب سرپرست|Name interim lead',[1=>-12,10=>6,16=>-3]],['جست‌وجوی بیرونی|External search',[2=>5,17=>-9,16=>-4]],['ارتقای مدیر داخلی|Promote internally',[2=>-13,10=>5,9=>5]],['تضمین تحویل|Guarantee delivery',[6=>-9,14=>6,16=>-4]]]],
'ai'=>['اگر هزینه هوش مصنوعی ۹۰٪ افت کند؟|What if AI costs fall 90%?','مدیر استودیوی نرم‌افزار|Software studio lead','رقبا به مدل‌های ارزان دسترسی دارند. تا روز ۹۰ حاشیه سود و کیفیت را بالای ۱۰۵ برسان.|Rivals gain cheap models. Finish with margin and quality above 105.',-90,
'هزینه مدل|Model cost;هزینه استنتاج|Inference cost;مانع ورود|Entry barrier;هزینه تولید|Production cost;هزینه راه‌اندازی|Launch cost;هزینه پشتیبانی|Support cost;قیمت ابزار|Tool price;هزینه بازار|Market costs',
'آزمایشگاه|AI lab;ابر|Cloud vendor;بنیان‌گذار|Founder;توسعه‌دهنده|Developer;استارتاپ|Startup;پشتیبانی|Support team;فروشنده ابزار|Tool vendor;بازارگاه|Marketplace;خریدار|Buyer;استودیو|Studio',
[['خودکارسازی|Automate',[9=>-9,12=>-4,17=>5]],['آموزش تیم|Train team',[11=>7,12=>6,16=>-4]],['کاهش اشتراک|Lower subscription',[13=>-8,14=>10,18=>-4]],['ممیزی کیفیت|Audit quality',[12=>8,17=>-7,9=>6]]]]
];
foreach($cases as $id=>[$title,$role,$goal,$shock,$nodes,$actors,$actions]){
$actions[]=['صبر و مشاهده|Observe',[]];
$actors=explode(';',$actors);
$all=explode(';',$nodes.';'.$common);
$edges=[];
foreach($links as $i=>[$a,$b,$c]){
 if($id==='ai'&&$a===6&&$b===10)$c=.33;
 $edges[]=['from'=>$a,'to'=>$b,'weight'=>$c,'lag'=>($i%5===1?1:0),'source'=>'designer_assumption'];
}
$days=$id==='board'?[0,1,3,7,14,30]:[0,1,7,30,60,90];
$targets=match($id){'oil'=>[[16,1,90],[14,1,95]],'board'=>[[10,1,100],[17,-1,100]],'ai'=>[[18,1,105],[12,1,105]]};
$out[$id]=compact('id','title','role','goal','shock','actors','actions','edges','days','targets')+['nodes'=>$all];
}
return $out;
}
function calculate($b,$mode=null){
$m=models()[$b['scenario']];
$v=$e=$iv=[];
foreach($m['nodes'] as $i=>$name)$v[]=['id'=>"n$i",'scale'=>100,'baseline'=>100,'min'=>0,'max'=>300,'response'=>.68];
foreach($m['edges'] as $i=>$link){
 $w=$link['weight']; $k=abs($w);
 $e[]=['id'=>"e$i",'source'=>'n'.$link['from'],'target'=>'n'.$link['to'],'effect'=>['low'=>.8*$k,'central'=>$k,'high'=>1.2*$k],'polarity'=>$w<0?'negative':'positive','lag'=>$link['lag']];
}
foreach($b['moves'] as $i=>$a){
 $fx=[];foreach($m['actions'][$a][1] as $n=>$delta)$fx["n$n"]=$delta;
 $iv[]=['start_turn'=>1+4*$i,'duration'=>20,'effects_per_unit'=>$fx,'magnitude'=>1];
}
$axes=[['id'=>'spread','default_setting'=>'central','applies_to'=>array_column($e,'id')]];
$slice=new Slice(['variables'=>$v,'edges'=>$e,'axes'=>$axes,'interventions'=>[]]);
$sim=new Simulation($slice,['spread'=>$mode??$b['spread']],[['start_turn'=>1,'duration'=>20,'shape'=>'hold','targets'=>['n0'=>$m['shock']]]],$iv,count($b['moves'])*4);
$sim->run();
$rows=[];
for($t=0;$t<=count($b['moves']);$t++){
 $row=[];foreach($v as $var)$row[]=round($sim->series($var['id'])[$t*4],2);
 $rows[]=$row;
}
return $rows;
}
function report($b){
 $m=models()[$b['scenario']];$rows=calculate($b);$end=end($rows);$won=true;
 foreach($m['targets'] as [$n,$dir,$val])$won=$won&&($end[$n]-$val)*$dir>0;
 $range=[];foreach(['low','central','high'] as $s){$rr=calculate($b,$s);$range[$s]=end($rr);}
 return $b+['history'=>$rows,'day'=>$m['days'][count($b['moves'])],'targets_met'=>$won,'sensitivity'=>$range,'basis'=>'Hypothetical indices, baseline 100. Designer assumptions, not forecasts.'];
}
