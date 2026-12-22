<?php
require __DIR__.'/../../deploy/world/core.php';
function fsReject(callable $fn){
    try {$fn();} catch (InvalidArgumentException $e){return;}
    throw new RuntimeException('Unexpected acceptance');
}
$raw=array_fill_keys(['answer','uncertainty','action','gap'],'sample');
foreach(['A','B','C'] as $label){
    $raw['paths'][]=array_fill_keys(['title','condition','early','response','spillover','outcome','signal','counter'],$label);
}
check(fsValidate($raw+['extra'=>1])===$raw);
$bad=$raw;
unset($bad['paths'][0]['signal']);
fsReject(fn()=>fsValidate($bad));
$bad=$raw;
$bad['paths'][2]=$bad['paths'][1];
fsReject(fn()=>fsValidate($bad));
array_pop($bad['paths']);
fsReject(fn()=>fsValidate($bad));
$args=['question'=>'what if?','years'=>2,'lang'=>'fa'];
fsReject(fn()=>executeTool('world_foresight',$args));
$args['years']=3;
$db=new PDO('sqlite::memory:');
$db->exec('CREATE TABLE prefs(k TEXT PRIMARY KEY, v TEXT)');
$owner='guest';
try {executeTool('world_foresight',$args);throw new RuntimeException('Missing guest gate');}
catch(InvalidArgumentException $e){check($e->getMessage()==='Guest AI disabled');}
echo "Foresight validation and guest gate OK\n";
