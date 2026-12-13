<?php
function snSpec(){
 $base=['id'=>'id','revision'=>'int'];
 return [
 'world_screen'=>['Offline, read only. Rank causal weights one at a time within +/-0.25 clipped to [-1,1]. target node, periods 1..12. Optional start edge and count (1..8) for paging. Only changes future propagation.',$base+['target'=>'int','periods'=>'int','start?'=>'int','count?'=>'int']],
 'world_sensitivity'=>['Offline, read only. Test 1-3 assumptions jointly at low, current, high (up to 27 paths). axes rows [kind,index,low,high,optional source note]. Kinds weight or delay use edge index, budget or income or upkeep use actor index. target is node index. periods 1..12. threshold integer 0..200, test final >= threshold. Automatic decisions only. No probabilities.',$base+['axes'=>'array','target'=>'int','periods'=>'int','threshold'=>'int']],
 'world_variant'=>['Preview changed assumptions. Supply settings from one world_sensitivity run, rows [kind,index,value,optional source note]. commit=true forks at current turn before automatic steps. Queued changes stay intact.',$base+['settings'=>'array','commit?'=>'boolean']]
 ];
}
function snParam($w,$kind,$index){
 if($kind==='weight'||$kind==='delay'){
  $e=$w['edges'][gwIndex($index,$w['edges'])];
  return $kind==='weight'?[$e[2],-1,1,false]:[$e[3],1,5,true];
 }
 $actor=$w['actors'][gwIndex($index,$w['actors'])];
 $flow=$actor['flow']??[1,0,3];
 $value=match($kind){
  'budget'=>$actor['budget'],'income'=>$flow[0],'upkeep'=>$flow[1],
  default=>throw new InvalidArgumentException('Unknown assumption')
 };
 return [$value,0,100,true];
}
function snValidate($w,$rows,$range){
 $seen=[];$out=[];$n=$range?4:3;
 foreach(gwRows($rows,1,3,'assumptions') as $r){
  [$kind,$i,$lo]=gwRows($r,$n,$n+1,'assumption');
  [$current,$min,$max,$int]=snParam($w,$kind,$i);
  check(!isset($seen[$kind][$i]),'Duplicate assumption');
  $seen[$kind][$i]=true;
  $lo=labNum($lo,$min,$max,$int);
  $note=count($r)>$n?labText($r[$n],160):'';
  if($range){
   $hi=labNum($r[3],$min,$max,$int);
   check($lo<$hi&&$lo<=$current&&$current<=$hi,'Range must contain the current value');
   $out[]=['kind'=>$kind,'index'=>$i,'current'=>$current,'levels'=>array_values(array_unique([$lo,$current,$hi],SORT_NUMERIC)),'source'=>$note];
  }else $out[]=$note!==''?[$kind,$i,$lo,$note]:[$kind,$i,$lo];
 }
 return $out;
}
function snSet($w,$settings){
 foreach($settings as [$kind,$i,$v]){
  if($kind==='weight'||$kind==='delay')$w['edges'][$i][$kind==='weight'?2:3]=$v;
  elseif($kind==='budget')$w['actors'][$i]['budget']=$v;
  else{
   $w['actors'][$i]['flow']??=[1,0,3];
   $w['actors'][$i]['flow'][$kind==='income'?0:1]=$v;
  }
 }
 return $w;
}
function snRun($w,$settings,$target,$periods,$start){
 $state=snSet($w,$settings);$series=[$state['values'][$target]];$picks=[];
 for($s=0;$s<$periods;$s++){
  check(microtime(true)-$start<8,'Analysis too large. Reduce periods or assumptions.');
  $state=gwAdvance($state,[]);
  $series[]=$state['values'][$target];
  $picks[]=array_column($state['record']['actions'],'index');
 }
 return [$series,$picks];
}
function snScreen($w,$a,$target,$periods){
 $first=gwIndex($a['start']??0,$w['edges']);
 $last=min(count($w['edges']),$first+labNum($a['count']??8,1,8,true));
 $start=microtime(true);$ranking=[];
 [$path]=snRun($w,[],$target,$periods,$start);$current=end($path);
 for($i=$first;$i<$last;$i++){
  $v=$w['edges'][$i][2];$lo=max(-1,$v-.25);$hi=min(1,$v+.25);
  $ends=[];
  foreach([$lo,$hi] as $x){
   if($x==$v){$ends[]=$current;continue;}
   [$path]=snRun($w,[['weight',$i,$x]],$target,$periods,$start);$ends[]=end($path);
  }
  $ranking[]=['axis'=>['weight',$i,$lo,$hi],'span'=>round(max($current,...$ends)-min($current,...$ends),3),'ends'=>[$ends[0],$current,$ends[1]]];
 }
 usort($ranking,fn($a,$b)=>$b['span']<=>$a['span']);
 return ['ranking'=>$ranking,'baseline'=>$current,'next'=>$last<count($w['edges'])?$last:null];
}
function snTool($name,$w,$a){
 if($name==='world_variant'){
  $settings=snValidate($w,$a['settings'],false);
  $variant=snSet($w,$settings);
  if(empty($a['commit']))return gwPreview($variant);
  check($variant!=$w,'No change to save');
  unset($variant['review']);
  $variant['changes'][]=['turn'=>$w['turn'],'note'=>$w['lang']==='fa'?'آزمایش فرض‌ها':'Assumption test','settings'=>$settings,'offsets'=>[],'weights'=>[],'budgets'=>[]];
  return gwSave($variant,true);
 }
 $target=gwIndex($a['target'],$w['nodes']);
 $periods=labNum($a['periods'],1,12,true);
 if($name==='world_screen')return snScreen($w,$a,$target,$periods);
 $threshold=labNum($a['threshold'],0,200,true);
 $axes=snValidate($w,$a['axes'],true);
 $grid=[[]];
 foreach($axes as $axis){
  $next=[];
  foreach($grid as $row)foreach($axis['levels'] as $level)$next[]=[...$row,$level];
  $grid=$next;
 }
 $runs=[];$baseline=null;$start=microtime(true);
 foreach($grid as $k=>$row){
  $central=true;$settings=[];
  foreach($row as $i=>$value){
   $axis=$axes[$i];
   if($axis['current']!=$value)$central=false;
   $setting=[$axis['kind'],$axis['index'],$value];
   if($axis['source']!=='')$setting[]=$axis['source'];
   $settings[]=$setting;
  }
  if($central)$baseline=$k;
  [$series,$picks]=snRun($w,$settings,$target,$periods,$start);
  $end=end($series);
  $runs[]=compact('settings','series','end','picks')+['meets'=>$end>=$threshold];
 }
 // Compare levels only within groups that hold all other settings fixed.
 $ranking=[];
 foreach($axes as $i=>$axis){
  $groups=[];
  foreach($grid as $k=>$row){
   unset($row[$i]);$groups[implode('|',$row)][]=$runs[$k]['end'];
  }
  $spans=[];$flips=0;
  foreach($groups as $ends){
   $spans[]=max($ends)-min($ends);
   if(min($ends)<$threshold&&max($ends)>=$threshold)$flips++;
  }
  $ranking[]=['axis'=>$i,'mean_span'=>round(array_sum($spans)/count($spans),3),'max_span'=>round(max($spans),3),'flips'=>$flips,'groups'=>count($groups)];
 }
 usort($ranking,fn($a,$b)=>($b['mean_span']<=>$a['mean_span'])?:($b['flips']<=>$a['flips']));
 $ends=array_column($runs,'end');
 $low=array_search(min($ends),$ends);$high=array_search(max($ends),$ends);
 return compact('target','periods','threshold','axes','baseline','low','high','runs','ranking');
}
