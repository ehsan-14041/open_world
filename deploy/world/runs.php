<?php
// Only fixed operation names and allowlisted diagnostics enter this journal.
function runTable(){
 global $db;
 $db->exec('CREATE TABLE IF NOT EXISTS run_log(owner TEXT,id TEXT,started INTEGER,body TEXT,PRIMARY KEY(owner,id)); CREATE INDEX IF NOT EXISTS run_time ON run_log(started)');
}
function runStart($op,$channel){
 global $owner,$journal,$startedRun;
 $id=$channel==='web'?($_SERVER['HTTP_X_OW_RUN']??''):'';
 if(!preg_match('/^[a-f0-9]{24}$/D',$id))$id=bin2hex(random_bytes(12));
 $startedRun=microtime(true);
 $journal=['id'=>$id,'started'=>time(),'operation'=>$op,'channel'=>$channel,'status'=>'running','stage'=>'prepare','events'=>[]];
 try{
  runTable();
  sql('DELETE FROM run_log WHERE started<?',time()-7*86400);
  sql('DELETE FROM run_log WHERE rowid IN (SELECT rowid FROM run_log ORDER BY started DESC,rowid DESC LIMIT -1 OFFSET 999)');
  sql('INSERT INTO run_log VALUES(?,?,?,?)',$owner,$id,time(),json_encode($journal));
 }catch(Throwable $e){$journal=null;return;}
 runStage('prepare');
 register_shutdown_function(function(){
  global $journal;
  if(($journal['status']??'')==='running')runFinish('error','interrupted');
 });
}
function runStage($stage,$meta=[]){
 global $journal,$startedRun,$owner;
 if(!$journal)return;
 $journal['stage']=$stage;
 $journal['ms']=(int)round((microtime(true)-$startedRun)*1000);
 if(!$journal['events']||end($journal['events'])[0]!==$stage)$journal['events'][]=[$stage,$journal['ms']];
 $journal=array_merge($journal,$meta);
 try{sql('UPDATE run_log SET body=? WHERE owner=? AND id=?',json_encode($journal),$owner,$journal['id']);}catch(Throwable $e){}
}
function runFinish($status,$code=null){
 global $journal;
 if(!$journal)return;
 $journal['status']=$status;
 if($code)$journal['code']=$code;
 runStage($status==='done'?'done':$journal['stage']);
}
function runIssue($code,$msg,$meta=[]){
 global $journal;
 if($journal)runStage($journal['stage'],['code'=>$code]+$meta);
 throw new InvalidArgumentException($msg);
}
function runFail($e){
 global $journal;
 if(!$journal)return;
 runFinish('error',$journal['code']??(str_contains($e->getMessage(),'Stale world')?'stale':($e instanceof InvalidArgumentException?'invalid':'server')));
}
function runList($id=null){
 global $owner;
 runTable();
 $rows=$id===null?sql('SELECT body FROM run_log WHERE owner=? AND started>=? ORDER BY started DESC,rowid DESC LIMIT 60',$owner,time()-604800):sql('SELECT body FROM run_log WHERE owner=? AND id=? AND started>=?',$owner,$id,time()-604800);
 $out=[];
 foreach($rows as $row){
  $x=json_decode($row[0],true);
  if($x['status']==='running'&&time()-$x['started']>180){$x['status']='unknown';$x['code']='interrupted';}
  $out[]=$x;
 }
 return $out;
}
function runLlmDiagnostics($ch,$raw,$provider,$model){
 $http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$curl=curl_errno($ch);
 $info=compact('provider','model','http','curl');
 foreach(['dns_ms'=>CURLINFO_NAMELOOKUP_TIME,'connect_ms'=>CURLINFO_CONNECT_TIME,'first_byte_ms'=>CURLINFO_STARTTRANSFER_TIME,'total_ms'=>CURLINFO_TOTAL_TIME] as $k=>$key)$info[$k]=(int)round(curl_getinfo($ch,$key)*1000);
 runStage('provider',$info);
 if($raw===false||$curl||$http===0){
  $code=match($curl){5,6=>'dns',7=>'connection',28=>'timeout',35,51,58,60,77,83,90,91=>'tls',52=>'empty_reply',default=>'transport'};
  runIssue($code,"Provider connection failed ($code, curl $curl)");
 }
 if($http!==200){
  $code=match($http){401,403=>'credentials',429=>'provider_limit',404=>'model',402=>'credit',408,504=>'timeout',default=>$http>=500?'provider_down':'provider_request'};
  $retry=defined('CURLINFO_RETRY_AFTER')?(int)curl_getinfo($ch,CURLINFO_RETRY_AFTER):0;
  runIssue($code,"Provider HTTP $http ($code)",$retry>0?['retry'=>$retry]:[]);
 }
 runStage('validate');
}
