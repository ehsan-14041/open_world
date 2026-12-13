<?php
// Isolate the first decision. Peers observe it after settlement, then use
// one-period scoring. This bounds the search and prevents recursive forecasts.
function rxPath($w,$actor,$option,$firstMenus,$peers=[],$trace=false){
 $limit=$w['horizon']??1;
 $w['responses']=false;$w['horizon']=1;
 $first=[$actor=>$option];
 foreach(gwRows($peers,0,9,'peer choices') as $pair){
  [$i,$j]=gwRows($pair,2,2,'peer choice');gwIndex($i,$firstMenus);
  check(!isset($first[$i]),'Duplicate or focal actor in peer choices');
  $first[$i]=$j;
 }
 $path=$steps=[];
 for($s=0;$s<$limit;$s++){
  $menus=$s===0?$firstMenus:gwMenus($w);
  $choices=[[$actor,$s===0?$option:count($w['actors'][$actor]['options'])]];
  if($s===0)foreach($w['actors'] as $i=>$a)if($i!==$actor)$choices[]=[$i,$first[$i]??count($a['options'])];
  $w=gwResolve($w,$choices,$menus);
  $path[]=$w['values'];
  if($trace)$steps[]=['turn'=>$w['turn'],'picks'=>array_column($w['record']['actions'],'index'),'budgets'=>array_column($w['actors'],'budget'),'values'=>$w['values']];
 }
 return $trace?$steps:$path;
}
function rxCompare($w,$a){
 $i=gwIndex($a['actor'],$w['actors']);
 $w['responses']=false;
 $menus=gwMenus($w);$m=$menus[$i];$j=gwIndex($a['option'],$m['items']);
 $wait=count($m['items'])-1;
 $peers=$a['peers']??[];
 $trial=rxPath($w,$i,$j,$menus,$peers,true);
 $control=rxPath($w,$i,$wait,$menus,$peers,true);
 $changes=[];
 foreach($trial as $s=>$row)if($s>0)foreach($row['picks'] as $k=>$pick){
  $other=$control[$s]['picks'][$k];
  if($pick!==$other)$changes[]=['turn'=>$row['turn'],'actor'=>$k,'with_action'=>$pick,'with_wait'=>$other];
 }
 return ['actor'=>$i,'option'=>$j,'trial'=>$trial,'control'=>$control,'changed_responses'=>$changes,
 'delta'=>array_map(fn($x,$y)=>round($x-$y,3),end($trial)['values'],end($control)['values'])];
}
