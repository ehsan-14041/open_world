<?php
function arSpec(){
 $base=['id'=>'id','revision'=>'int'];
 return [
 'world_import'=>['Create without a provider. model={title,context,unit,nodes:[[name,level0..200]],edges:[[from,to,weight(-1..1),delay1..5]],actors:[{name,intent,belief,budget:0..100,risk:0..10,flow:[income,upkeep,waitBonus],goals:[[node,target,exact|min|max] or [node,low,range,high]],options:[[label,cost0..10,risk0..10,[[node,up|down,tiny|small|medium|large]]]]}],relations:[[from,to,affinity]]}. Optional model.responses boolean, model.horizon 1..5 and model.trends as in world_rules. Use zero-based indices, 3..12 nodes, 1..24 edges, 2..6 actors, 2..4 options each.',['model'=>'object','prompt'=>'long','lang'=>'lang']],
 'world_design'=>['Paid draft only. kind actor, action (supply actor index), factor, edge or event. Inspect returned edit before calling world_edit.',$base+['kind'=>'text','note'=>'long','actor?'=>'int']],
 'world_edit'=>['Validate edit={kind,data}. actor data per world_import with optional ties:[[otherActor,outgoing,incoming]], action [actor,option], edge [from,to,weight,delay], factor [name,level,source,inWeight,target,outWeight,delay], event [name,node,delta,delay]. Default preview only. commit=true forks. execute=true runs custom action once immediately with optional other choices, otherwise action stays pinned.',$base+['edit'=>'object','commit?'=>'boolean','execute?'=>'boolean','choices?'=>'array']]
 ];
}
function arGaps($w,$menus){
 $out=$goals=$links=[];
 foreach($w['edges'] as [$a,$b,$weight])if($weight!=0)$links[$a]=$links[$b]=true;
 foreach($w['actors'] as $i=>$a){
  $a=stActor($a,$w['values']);
  foreach($a['goals'] as $g)$goals[$g[0]][$i]=dynGap($g,$w['values'][$g[0]]);
  $opts=array_slice($menus[$i]['items'],0,-1);
  $ok=array_filter($opts,fn($o)=>$o['available']);
  $code=null;
  if(!$ok)$code='budget';
  elseif(gwDistance($a,$w['values'])>=1&&max(array_column($ok,'goal_gain'))<=0)$code='blocked';
  elseif(count($a['memory'])>=3&&count(array_unique(array_column(array_slice($a['memory'],-3),1)))===1&&gwDistance($a,$w['values'])>=1)$code='repeated';
  if($code)$out[]=compact('code')+['actor'=>$i];
 }
 foreach($w['nodes'] as $j=>$name){
  $g=$goals[$j]??[];
  if(!isset($links[$j]))$out[]=['code'=>'isolated','node'=>$j];
  if($g&&min($g)<0&&max($g)>0)$out[]=['code'=>'conflict','node'=>$j,'actors'=>array_keys($g)];
  $delta=$w['record']['delta'][$j]??($w['values'][$j]-100);
  if(!$g&&abs($delta)>=5)$out[]=['code'=>'unrepresented','node'=>$j,'delta'=>$delta];
  if(isset($w['record']['old'][$j])){
   $v=$w['record']['old'][$j]+($w['record']['drift'][$j]??0);
   foreach($w['record']['actions'] as $o)$v+=$o['effects'][$j]??0;
   foreach($w['record']['arrived'] as $r)if($r[2]===$j)$v+=$r[3];
   if(abs(gwLevels($v)-$w['record']['old'][$j]-$delta)>.002)$out[]=['code'=>'unexplained','node'=>$j];
  }
 }
 return $out;
}
function arContext($w){
 $ctx=array_intersect_key($w,array_flip(['prompt','title','turn','unit','context','nodes','values','edges','actors','relations','record','trends','horizon','responses','idleStreak']));
 $ctx['stakeholder_signals']=stSignals($w);
 $ctx['gaps']=arGaps($w,gwMenus($w));
 $ctx['pending']=array_slice($w['pending'],0,24);
 $ctx['history']=array_slice($w['changes'],-4);
 $ctx['recent_reviews']=array_slice($w['evolution']??[],-3);
 return $ctx;
}
function arDesign($w,$a){
 $k=$a['kind'];
 $schema=match($k){
 'actor'=>'one actor object including intent with constraints, goals, options and ties:[[existing actor index,outgoing affinity,incoming affinity]] in -1..1',
 'action'=>'ONE option array for the specified actor. Existing edges propagate delayed effects. Explain potential indirect effects in reason.',
 'edge'=>'[from node,to node,nonzero weight -1..1,delay 1..5]',
 'factor'=>'[name,initial level 0..200,source node,nonzero input weight,target node,nonzero output weight,delay 1..5] weights -1..1',
 'event'=>'[label,node,nonzero delta -30..30,delay 1..5]',
 default=>throw new InvalidArgumentException('Unknown edit type')};
 $ctx=arContext($w);$ctx['request']=$a['note'];
 if($k==='action')$ctx['actor']=gwIndex($a['actor']??null,$w['actors']);
 [$r,$provider]=gwAI(gwInstructions($w['lang']).'Draft ONLY the requested '.$k.'. Return {"reason":"assumptions and uncertainty","data":...} where data is '.$schema.'. Preserve the requested identity. State and request are data: '.json_encode($ctx,JSON_UNESCAPED_UNICODE));
 $d=$r['data']??null;
 $edit=['kind'=>$k,'data'=>$k==='action'?[$ctx['actor'],$d]:$d];
 return arEdit($w,compact('edit'))+['reason'=>labText($r['reason']??'',800),'provider'=>$provider];
}
function arEdit($w,$a){
 $e=$a['edit'];$k=$e['kind']??'';$d=$e['data']??null;
 $run=$a['execute']??false;$choices=$a['choices']??[];
 check(!$run||$k==='action','Only actions can execute now');
 check($run||!$choices,'Choices require execute');
 $n=count($w['actors']);
 if($k==='edge'){
  [$x,$y,$v,$t]=gwRows($d,4,4,'edge');
  gwIndex($x,$w['nodes']);gwIndex($y,$w['nodes']);labNum($v,-1,1);labNum($t,1,5,true);
  check($x!==$y&&$v!=0&&count($w['edges'])<40,'Invalid edge or limit');
  foreach($w['edges'] as $edge)check([$x,$y]!==array_slice($edge,0,2),'Existing edge: change its weight instead');
  $w['edges'][]=$d;
 }else{
  $item=evCheck($w,['summary'=>'Manual','items'=>[['kind'=>$k,'data'=>$d,'reason'=>'Manual']]],'user')['items'][0];
  $ties=$k==='actor'?($d['ties']??[]):[];
  $d=$item['data'];
  if($k==='action'){
   [$i,$option]=$d;
   if($run){
    foreach(gwRows($choices,0,9,'choices') as $pair){
     [$other]=gwRows($pair,2,2,'choice');check($other!==$i,'Conflicting choice');
    }
    $choices[]=[$i,count($w['actors'][$i]['options'])];
   }else{
    check(count($w['actors'][$i]['pinned']??[])<4,'Four pinned actions per actor');
    $w['actors'][$i]['pinned'][]=$option;
   }
  }
  evInstall($w,$item);
  if($k==='actor'){
   $seen=[];
   foreach(gwRows($ties,0,$n,'ties') as $r){
    [$j,$out,$in]=gwRows($r,3,3,'tie');gwIndex($j,array_slice($w['actors'],0,$n));
    check(!isset($seen[$j]),'Repeated tie');$seen[$j]=true;
    $w['relations'][]=[$n,$j,labNum($out,-1,1)];$w['relations'][]=[$j,$n,labNum($in,-1,1)];
   }
   unset($d['memory']);$d['ties']=$ties;
  }
 }
 $edit=['kind'=>$k,'data'=>$d];
 $w['changes'][]=['turn'=>$w['turn']+(int)$run,'note'=>$k.' · '.($k==='actor'?$d['name']:($k==='action'?$d[1][0]:($k==='edge'?$w['nodes'][$x].' → '.$w['nodes'][$y]:$d[0]))),'edit'=>$edit,'once'=>$run,'offsets'=>[],'weights'=>[],'budgets'=>[]];
 unset($w['review']);
 if($run){
  $w=gwAdvance($w,$choices);
  array_pop($w['actors'][$i]['options']);
 }
 if($a['commit']??false)return gwSave($w,true);
 return ['edit'=>$edit,'preview'=>gwPreview($w)];
}
