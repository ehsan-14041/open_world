<?php
function dynSpec(){
 return ['world_rules'=>['Preview rule changes. commit=true saves on a new branch. horizon 1..5. responses=true includes peer reactions from period two, false assumes peers wait. actors rows [actorIndex,goals,[income,upkeep,waitBonus],optional priority [triggerNode,gte|lte,threshold,replacementGoal] or [] to clear] replace that actor’s goals and flows. Goals [node,target,exact|min|max] or [node,low,range,high]. trends rows [node,totalDelta,periods,linear|early|late|step] replace the named node’s trend from next period. Use [node,0,1,"linear"] to cancel.',['id'=>'id','revision'=>'int','actors?'=>'array','trends?'=>'array','horizon?'=>'int','responses?'=>'boolean','commit?'=>'boolean']]];
}
function dynGoals($rows,$nodes){
 $out=[];
 foreach(gwRows($rows,1,3,'goals') as $g){
  [$i,$v]=gwRows($g,2,4,'goal');gwIndex($i,$nodes);labNum($v,0,200);
  $mode=count($g)>2?$g[2]:'exact';
  check(!isset($out[$i])&&in_array($mode,['exact','min','max','range'],true),'Duplicate or invalid goal');
  if($mode==='range')labNum($g[3]??null,$v,200);
  else check(count($g)<=3,'Unexpected upper bound');
  $out[$i]=$g;
 }
 return array_values($out);
}
function dynGap($g,$x){
 return match($g[2]??'exact'){
  'min'=>max(0,$g[1]-$x),'max'=>min(0,$g[1]-$x),
  'range'=>max(0,$g[1]-$x)+min(0,$g[3]-$x),
  default=>$g[1]-$x
 };
}
function dynFlow($row){
 foreach(gwRows($row,3,3,'flow') as $x)labNum($x,0,100,true);
 return $row;
}
function dynBudget($a,$cost,$wait){
 [$income,$upkeep,$bonus]=$a['flow']??[1,0,3];
 return max(0,min(100,$a['budget']-$cost+$income-$upkeep+($wait?$bonus:0)));
}
function dynTrends($w,$rows){
 $active=[];
 foreach($w['trends']??[] as $r)if($r[4]+$r[2]>$w['turn'])$active[$r[0]]=$r;
 $seen=[];
 foreach(gwRows($rows,0,20,'trends') as $r){
  [$i,$d,$length,$curve]=gwRows($r,4,4,'trend');gwIndex($i,$w['nodes']);
  labNum($d,-200,200);labNum($length,1,520,true);
  check(!isset($seen[$i])&&in_array($curve,['linear','early','late','step'],true),'Invalid or duplicate trend');
  $seen[$i]=true;
  if($d==0)unset($active[$i]);else $active[$i]=[$i,$d,$length,$curve,$w['turn']];
 }
 return array_values($active);
}
function dynDrift($w){
 $out=[];
 foreach($w['trends']??[] as [$i,$d,$len,$curve,$start]){
  $elapsed=$w['turn']-$start;
  if($elapsed<0||$elapsed>=$len)continue;
  $total=static function($t)use($d,$len,$curve){
   $x=$t/$len;
   return round($d*match($curve){'early'=>1-(1-$x)**2,'late'=>$x*$x,'step'=>(int)($x>=1),default=>$x},3);
  };
  $out[$i]=round($total($elapsed+1)-$total($elapsed),3);
 }
 return $out;
}
// Same transition for planning and execution. Preserve pending items already in flight.
function dynMove(&$w,$fx){
 $old=$w['values'];$drift=dynDrift($w);$arrived=$pending=[];
 $w['values']=gwApply($w,$fx);
 $w['turn']++;
 foreach($w['pending'] as $item){
  if($item[0]===$w['turn'])$arrived[]=$item;else $pending[]=$item;
 }
 $w['pending']=$pending;
 $delta=array_map(fn($v,$p)=>round($v-$p,3),$w['values'],$old);
 gwQueue($w,$delta);
 return compact('old','drift','arrived','delta');
}
function dynPath($w,$fx){
 $path=[];
 for($s=0;$s<($w['horizon']??1);$s++){
  dynMove($w,$s===0?$fx:[]);
  $path[]=$w['values'];
 }
 return $path;
}
function dynGain($actor,$baseline,$path){
 $sum=$weights=0;
 foreach($path as $s=>$v){
  $weight=.85**$s;$weights+=$weight;
  $sum+=$weight*(gwDistance($actor,$baseline[$s])-gwDistance($actor,$v));
 }
 return $sum/$weights;
}
function dynRules($w,$a){
 $seen=[];
 foreach(gwRows($a['actors']??[],0,10,'actors') as $row){
  [$i,$goals,$flow]=gwRows($row,3,4,'actor rules');gwIndex($i,$w['actors']);
  check(!isset($seen[$i]),'Duplicate actor');$seen[$i]=true;
  $w['actors'][$i]['goals']=dynGoals($goals,$w['nodes']);
  $w['actors'][$i]['flow']=dynFlow($flow);
  if(count($row)===4)$w['actors'][$i]['priority']=stRule($row[3],$w['nodes']);
 }
 if(isset($a['responses']))$w['responses']=$a['responses'];
 if(isset($a['horizon']))$w['horizon']=labNum($a['horizon'],1,5,true);
 if(isset($a['trends']))$w['trends']=dynTrends($w,$a['trends']);
 check($seen||isset($a['responses'])||isset($a['horizon'])||!empty($a['trends']),'No rules');
 if(empty($a['commit']))return ['preview'=>gwPreview($w),'passive'=>dynPath($w,[])];
 unset($w['review']);
 $w['changes'][]=['turn'=>$w['turn'],'note'=>$w['lang']==='fa'?'تنظیم قواعد جهان':'World rules updated','rules'=>array_intersect_key($a,array_flip(['actors','trends','horizon','responses'])),'offsets'=>[],'weights'=>[],'budgets'=>[]];
 return gwSave($w,true);
}
