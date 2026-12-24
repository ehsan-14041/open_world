<?php
// Forecast ledger and track record. Probabilities are only ever user-entered; the model never supplies one.
// Opening a forecast freezes it (snapshot + hash); a revision is a new linked forecast and the original is SUPERSEDED.
// Performance uses real resolutions only.
declare(strict_types=1);

const LF_FORECAST_KINDS=['conditional','falsifiable','qualitative','hypothesis','own_test'];
const LF_FORECAST_STATES=['DRAFT','OPEN','UNDER_REVIEW','RESOLVED_TRUE','RESOLVED_FALSE','PARTIALLY_RESOLVED','UNRESOLVABLE','EXPIRED','SUPERSEDED'];

function lfForecastInsert(array $p,?string $version,array $f,?string $model,?string $mode,?float $prob=null): string {
 $id=lfId();$t=lfNow();
 sql('INSERT INTO lf_forecasts(id,owner,project,version,kind,statement,condition_text,resolution,deadline,probability,probability_source,status,frozen,frozen_hash,revises,outcome,resolved_at,resolution_note,model,mode,industry,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
  $id,lfOwner(),$p['id']??null,$version,$f['kind'],$f['statement'],$f['condition']??'',$f['resolution']??'',$f['deadline']??null,$prob,$prob===null?null:'user','DRAFT',null,null,$f['revises']??null,null,null,null,$model,$mode,$p['industry']??'',$t,$t);
 return $id;
}

function lfForecastView(array $r): array {
 return ['id'=>$r['id'],'project'=>$r['project'],'version'=>$r['version'],'kind'=>$r['kind'],'statement'=>$r['statement'],'condition'=>$r['condition_text'],'resolution'=>$r['resolution'],'deadline'=>$r['deadline'],
  'probability'=>$r['probability']===null?null:(float)$r['probability'],'probability_source'=>$r['probability_source'],'status'=>$r['status'],'frozen'=>$r['frozen']!==null,'frozen_hash'=>$r['frozen_hash'],'revises'=>$r['revises'],
  'outcome'=>$r['outcome'],'resolved_at'=>$r['resolved_at']===null?null:(int)$r['resolved_at'],'resolution_note'=>$r['resolution_note'],'model'=>$r['model'],'mode'=>$r['mode'],'created'=>(int)$r['created']];
}

function lfForecastCreate(array $a): array {
 $p=isset($a['project'])?lfProject($a['project']):[];
 $prob=isset($a['probability'])?(float)$a['probability']:null;
 $id=lfForecastInsert($p,$p['current_version']??null,['kind'=>$a['kind'],'statement'=>trim($a['statement']),'condition'=>$a['condition']??'','resolution'=>$a['resolution']??'','deadline'=>lfDate($a['deadline']??null)],null,'manual',$prob);
 return lfForecastView(lfRow('lf_forecasts',$id));
}

function lfForecastList(array $a): array {
 [$off,$lim,$page]=lfPage($a);$w='owner=?';$args=[lfOwner()];
 if(isset($a['project'])){lfProject($a['project']);$w.=' AND project=?';$args[]=$a['project'];}
 if(isset($a['status'])){$w.=' AND status=?';$args[]=$a['status'];}
 lfExpire();
 $rows=sql("SELECT * FROM lf_forecasts WHERE $w ORDER BY created DESC,rowid DESC LIMIT ? OFFSET ?",...array_merge($args,[$lim+1,$off]))->fetchAll(PDO::FETCH_ASSOC);
 return ['page'=>$page,'more'=>count($rows)>$lim,'forecasts'=>array_map('lfForecastView',array_slice($rows,0,$lim))];
}

/** OPEN forecasts whose deadline passed become EXPIRED (still resolvable with a real outcome). */
function lfExpire(): void { sql("UPDATE lf_forecasts SET status='EXPIRED',updated=? WHERE owner=? AND status='OPEN' AND deadline IS NOT NULL AND deadline<?",lfNow(),lfOwner(),gmdate('Y-m-d')); }

function lfFreeze(array $r): array {
 $snap=['statement'=>$r['statement'],'kind'=>$r['kind'],'condition'=>$r['condition_text'],'resolution'=>$r['resolution'],'deadline'=>$r['deadline'],'probability'=>$r['probability']===null?null:(float)$r['probability'],'opened'=>gmdate('c')];
 return [lfJ($snap),hash('sha256',lfJ($snap))];
}

function lfForecastReview(array $a): array {
 $r=lfRow('lf_forecasts',$a['id']);$st=$r['status'];
 switch($a['action']){
 case 'open':
  check($st==='DRAFT','Only a DRAFT can be opened.');
  check(trim($r['resolution'])!==''||isset($a['note']),'Say how it will be resolved before opening (resolution criteria).');
  $prob=isset($a['probability'])?(float)$a['probability']:($r['probability']===null?null:(float)$r['probability']);
  $dl=isset($a['deadline'])?lfDate($a['deadline']):$r['deadline'];
  $r['probability']=$prob;$r['deadline']=$dl;if(isset($a['note'])&&trim($r['resolution'])==='')$r['resolution']=$a['note'];
  [$frozen,$hash]=lfFreeze($r);
  sql("UPDATE lf_forecasts SET status='OPEN',probability=?,probability_source=?,deadline=?,resolution=?,frozen=?,frozen_hash=?,updated=? WHERE id=?",$prob,$prob===null?null:'user',$dl,$r['resolution'],$frozen,$hash,lfNow(),$r['id']);
  break;
 case 'under_review': check(in_array($st,['OPEN','EXPIRED'],true),'Only an open or expired forecast can go under review.');sql("UPDATE lf_forecasts SET status='UNDER_REVIEW',updated=? WHERE id=?",lfNow(),$r['id']);break;
 case 'unresolvable': case 'expired':
  check(in_array($st,['OPEN','UNDER_REVIEW','EXPIRED'],true),'Not open.');
  sql('UPDATE lf_forecasts SET status=?,resolution_note=?,updated=? WHERE id=?',$a['action']==='expired'?'EXPIRED':'UNRESOLVABLE',$a['note']??'',lfNow(),$r['id']);break;
 case 'revise':
  check(in_array($st,['DRAFT','OPEN','UNDER_REVIEW'],true),'Only an active forecast can be revised.');
  check(isset($a['statement'])||isset($a['probability'])||isset($a['deadline']),'Give the revised statement, probability or deadline.');
  $p=$r['project']?lfProject($r['project']):[];
  $new=lfForecastInsert($p,$r['version'],['kind'=>$r['kind'],'statement'=>$a['statement']??$r['statement'],'condition'=>$r['condition_text'],'resolution'=>$r['resolution'],'deadline'=>isset($a['deadline'])?lfDate($a['deadline']):$r['deadline'],'revises'=>$r['id']],$r['model'],$r['mode'],isset($a['probability'])?(float)$a['probability']:($r['probability']===null?null:(float)$r['probability']));
  if($st==='DRAFT')sql("UPDATE lf_forecasts SET status='SUPERSEDED',resolution_note=?,updated=? WHERE id=?",'Revised as '.$new,lfNow(),$r['id']);
  else sql("UPDATE lf_forecasts SET status='SUPERSEDED',resolution_note=?,updated=? WHERE id=?",'Revised as '.$new.($a['note']??'' ?' — '.$a['note']:''),lfNow(),$r['id']);   // frozen snapshot of the original is untouched
  return ['original'=>lfForecastView(lfRow('lf_forecasts',$r['id'])),'revision'=>lfForecastView(lfRow('lf_forecasts',$new))];
 }
 return lfForecastView(lfRow('lf_forecasts',$r['id']));
}

function lfForecastResolve(string $id,string $outcome,string $note): array {
 $r=lfRow('lf_forecasts',$id);
 check(in_array($r['status'],['OPEN','UNDER_REVIEW','EXPIRED'],true),'Only an opened forecast can be resolved (open it first; drafts were never committed).');
 check(trim($note)!=='','Describe the observed outcome and its source.');
 $st=['true'=>'RESOLVED_TRUE','false'=>'RESOLVED_FALSE','partial'=>'PARTIALLY_RESOLVED'][$outcome];
 sql('UPDATE lf_forecasts SET status=?,outcome=?,resolved_at=?,resolution_note=?,updated=? WHERE id=?',$st,$outcome,lfNow(),$note,lfNow(),$r['id']);
 return lfForecastView(lfRow('lf_forecasts',$id));
}

/** Track record from real resolutions. Brier only where a user probability was frozen at opening. */
function lfPerformance(?string $project): array {
 lfExpire();
 $w='owner=?';$args=[lfOwner()];if($project!==null){lfProject($project);$w.=' AND project=?';$args[]=$project;}
 $all=sql("SELECT * FROM lf_forecasts WHERE $w",...$args)->fetchAll(PDO::FETCH_ASSOC);
 $counts=array_fill_keys(LF_FORECAST_STATES,0);foreach($all as $r)$counts[$r['status']]++;
 $bin=array_values(array_filter($all,fn($r)=>in_array($r['status'],['RESOLVED_TRUE','RESOLVED_FALSE'],true)));
 $out=['counts'=>$counts,'total'=>count($all),'resolved_binary'=>count($bin),'partially_resolved'=>$counts['PARTIALLY_RESOLVED'],
  'note'=>'Only real, user-recorded resolutions are counted. Directional accuracy counts forecasts that resolved true among binary resolutions; it says nothing about calibration.'];
 if(!$bin)return $out+['empty'=>true,'message'=>'No resolved forecasts yet. The track record appears after forecasts are opened and resolved against real outcomes.'];
 $out['empty']=false;
 $out['overall']=lfScore($bin);
 foreach(['industry'=>fn($r)=>$r['industry']?:'—','horizon'=>fn($r)=>lfHorizonBucket($r),'mode'=>fn($r)=>$r['mode']?:'—','model'=>fn($r)=>$r['model']?:'manual','kind'=>fn($r)=>$r['kind']] as $dim=>$key){
  $g=[];foreach($bin as $r)$g[$key($r)][]=$r;
  $out['by_'.$dim]=array_map('lfScore',$g);
 }
 return $out;
}
function lfHorizonBucket(array $r): string {
 $frozen=lfD($r['frozen'],null);if(!$r['deadline']||!$frozen)return 'no deadline';
 $days=(strtotime($r['deadline'])-strtotime(substr($frozen['opened'],0,10)))/86400;
 return $days<=90?'≤ 3 months':($days<=365?'≤ 1 year':'> 1 year');
}
/** n, directional accuracy, and Brier vs baselines for the subset with frozen user probabilities. */
function lfScore(array $rows): array {
 $n=count($rows);$true=count(array_filter($rows,fn($r)=>$r['status']==='RESOLVED_TRUE'));
 $o=['n'=>$n,'resolved_true'=>$true,'directional_accuracy'=>round($true/$n,3)];
 $pr=[];foreach($rows as $r){$f=lfD($r['frozen'],null);if($f&&$f['probability']!==null)$pr[]=[(float)$f['probability'],$r['status']==='RESOLVED_TRUE'?1:0];}
 $o['with_probability']=count($pr);
 if($pr){
  $k=count($pr);$base=array_sum(array_column($pr,1))/$k;
  $o['brier']=round(array_sum(array_map(fn($x)=>($x[0]-$x[1])**2,$pr))/$k,4);
  $o['mean_absolute_error']=round(array_sum(array_map(fn($x)=>abs($x[0]-$x[1]),$pr))/$k,4);
  $o['baseline_half_brier']=0.25;
  $o['baseline_base_rate_brier']=round(array_sum(array_map(fn($x)=>($base-$x[1])**2,$pr))/$k,4);
  $o['baseline_note']='Base-rate baseline uses the observed rate in this same set (in-sample), so it is optimistic.';
 }
 return $o;
}
