<?php
// A triggered priority replaces the normal goals only for decisions taken in that state.
function stRule($r,$nodes){
 if($r===[])return [];
 [$i,$op,$v,$goal]=gwRows($r,4,4,'priority');
 gwIndex($i,$nodes);labNum($v,0,200);
 check(in_array($op,['gte','lte'],true),'Invalid threshold operator');
 dynGoals([$goal],$nodes);
 return $r;
}
function stActive($a,$values){
 if(empty($a['priority']))return false;
 [$i,$op,$v]=$a['priority'];
 return $op==='gte'?$values[$i]>=$v:$values[$i]<=$v;
}
function stActor($a,$values){
 if(stActive($a,$values))$a['goals']=[$a['priority'][3]];
 return $a;
}
function stSignals($w){
 $represented=[];$out=[];
 foreach($w['actors'] as $a)foreach(stActor($a,$w['values'])['goals'] as $g)$represented[$g[0]]=true;
 $path=dynPath($w,[]);$future=end($path);
 foreach($w['nodes'] as $i=>$name){
  if(isset($represented[$i]))continue;
  $delta=$w['record']['delta'][$i]??($w['values'][$i]-100);
  $forward=round($future[$i]-$w['values'][$i],3);
  if(max(abs($delta),abs($forward))>=5)$out[]=['node'=>$i,'last'=>$delta,'projected'=>$forward];
 }
 return $out;
}
function stPlan($w,$picks){
 $plain=gwMenus($w);
 $normal=gwResolve($w,$picks,$plain);
 $menus=$picks?gwMenus($w,$picks):$plain;
 $plan=gwResolve($w,$picks,$menus);
 $changes=[];
 foreach($plan['record']['actions'] as $i=>$a){
  $old=$normal['record']['actions'][$i];
  if($old['index']!==$a['index'])$changes[]=['actor'=>$i,'before'=>$old['name'],'after'=>$a['name']];
 }
 return ['menus'=>$menus,'changed'=>$changes,'simultaneous'=>$normal['values'],'announced'=>$plan['values']];
}
// Compare a first-step commitment with keeping this actor idle for the
// entire horizon. All free actors replan from the evolving state.
function stOutlook($w,$args){
 $i=gwIndex($args['actor'],$w['actors']);
 $wait=count($w['actors'][$i]['options']);
 $peers=$args['peers']??[];
 gwRows($peers,0,count($w['actors'])-1,'peer choices');
 $paths=[];
 foreach(['plan','idle'] as $mode){
  $state=$w;
  for($s=0;$s<($w['horizon']??1);$s++){
   $p=$s===0?$peers:[];
   if($mode==='idle'||$s===0)$p[]=[$i,$mode==='idle'?$wait:$args['option']];
   $state=gwAdvance($state,$p,$s===0&&($args['announce']??false));
   $paths[$mode][]=['turn'=>$state['turn'],'values'=>$state['values'],'budgets'=>array_column($state['actors'],'budget'),
    'actions'=>array_column($state['record']['actions'],'name'),'switches'=>$state['record']['priority_changes']??[]];
  }
 }
 $last=count($paths['plan'])-1;
 $paths['delta']=array_map(fn($v,$b)=>round($v-$b,3),$paths['plan'][$last]['values'],$paths['idle'][$last]['values']);
 return $paths;
}
