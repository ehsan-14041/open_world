<?php
require __DIR__.'/../../deploy/world/core.php';
$db=new PDO('sqlite::memory:');
$db->exec('CREATE TABLE limits(k TEXT PRIMARY KEY,n INTEGER,until_ts INTEGER)');
$owner='admin';
runStart('world_create','web');
runStage('quota');
limitCalls('llm',1,3600);
try{limitCalls('llm',1,3600);throw new RuntimeException('missed limit');}
catch(InvalidArgumentException $e){runFail($e);}
$row=runList()[0];
check($row['code']==='local_limit' && $row['bucket']==='installation' && $row['retry']>0);
check(array_column($row['events'],0)===['prepare','quota']);
$owner='guest';
check(runList()===[] && runList($row['id'])===[]);
runStart('world_step','web');
runFail(new InvalidArgumentException('SECRET_PAYLOAD'));
check(!str_contains(json_encode(runList()),'SECRET_PAYLOAD'));
check(runList()[0]['status']==='error');
sql('UPDATE run_log SET started=0 WHERE owner=?',$owner);
check(runList()===[]);
runStart('world_step','web');
runFinish('done');
check(runList()[0]['status']==='done');
check((int)sql('SELECT count(*) FROM run_log')->fetchColumn()===2);
echo "Journal limits, isolation, redaction and expiry OK\n";
