<?php
// Run from replay.py. Only the archived model outputs enter this offline replay.
require $argv[1].'/core.php';
ini_set('display_errors',1);
function fixture($key){
 return json_decode(file_get_contents(__DIR__."/fixtures/$key.json"),true,32,JSON_THROW_ON_ERROR);
}
$question='اگر هزینه تولید نرم‌افزار به کمک هوش مصنوعی طی سه سال ۹۰ درصد کاهش پیدا کند، چه اتفاقی برای بازار کار، دانشگاه‌ها، شرکت‌های نرم‌افزاری و کسب‌وکارهای کوچک می‌افتد؟';
$model=fixture('create');
$modes=json_decode(file_get_contents($argv[1].'/modes.json'),true,32,JSON_THROW_ON_ERROR);
foreach($model['actors'] as $i=>$actor)foreach($actor['goals'] as $j=>[$node]){
 if(isset($modes[$node]))$model['actors'][$i]['goals'][$j][]=$modes[$node];
}
$w=gwInit($model,$question,'fa','GPT-6 Luna');
$wait=0;$idle=[];$usage=[];$tail=0;
for($t=0;$t<20;$t++){
 if(in_array((string)$t,array_slice($argv,2),true)){
  $review=evCheck($w,fixture("review$t"),'GPT-6 Luna');
  $w=evApply($w,$review,array_keys($review['items']),true);
 }
 $before=$w;
 $w=gwAdvance($w,[]);
 $active=false;
 foreach($w['record']['actions'] as $i=>$action){
  if($action['cost']>$before['actors'][$i]['budget'])throw new Exception('Unaffordable action');
  if(!$action['effects']){$wait++;continue;}
  $active=true;
  $key=$action['name'];
  $usage[$key]=($usage[$key]??0)+1;
 }
 if(!$active)$idle[]=$t+1;
 $tail=$active?0:$tail+1;
}
echo json_encode(compact('wait','idle','tail','usage')+['values'=>$w['values']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
