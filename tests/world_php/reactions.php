<?php
require __DIR__.'/../../deploy/world/core.php';
ini_set('display_errors',1);
function verifyRx($x,$msg){if(!$x)throw new RuntimeException($msg);}
function rejectRx($f){try{$f();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Invalid forecast accepted');}
$db=new PDO('sqlite::memory:');$owner='local';
$a=['name'=>'Organizer','intent'=>'Increase attendance','belief'=>'Capacity available','risk'=>5,'budget'=>8,'goals'=>[[0,106,'min'],[1,103,'min']],'flow'=>[1,1,0],
 'options'=>[['Promote',1,1,[[0,'up','medium']]],['Mentoring',1,1,[[1,'up','small']]]]];
$b=array_replace($a,['name'=>'Venue','goals'=>[[0,100,'max']],'options'=>[['Limit entry',2,1,[[0,'down','medium']]],['Shorter hours',1,1,[[0,'down','small']]]]]);
$m=['title'=>'Open workshop','unit'=>'week','horizon'=>4,'context'=>'Venue limits','nodes'=>[['Attendance',100],['Learning',100],['Materials',100]],'edges'=>[[0,2,-.5,1]],'actors'=>[$a,$b]];
$w=executeTool('world_import',['prompt'=>'Workshop','lang'=>'en','model'=>$m]);
$base=['id'=>$w['id'],'revision'=>1];
$x=executeTool('world_rules',$base+['responses'=>true,'commit'=>true]);
verifyRx($w['menus'][0]['recommended']===0&&$x['menus'][0]['recommended']===1,'response should flip recommendation');
$req=['id'=>$x['id'],'revision'=>1,'actor'=>0,'option'=>0];
$r=executeTool('world_reactions',$req);
verifyRx($r['changed_responses']===[['turn'=>2,'actor'=>1,'with_action'=>0,'with_wait'=>2]],'unexpected reaction');
verifyRx($r['trial'][0]['values'][0]==106&&$r['trial'][1]['values'][0]==100,'incorrect timing');
verifyRx($r['trial'][1]['budgets'][1]===6,'missing budget debit');
verifyRx(executeTool('world_reactions',$req)===$r&&gwLoad($x['id'])['revision']===1,'mutating forecast');
$manual=executeTool('world_reactions',$req+['peers'=>[[1,1]]]);
verifyRx($manual['control'][0]['picks']===[2,1]&&$manual['trial'][0]['picks']===[0,1],'manual choice lost');
rejectRx(fn()=>executeTool('world_reactions',$req+['peers'=>[[0,1]]]));
rejectRx(fn()=>executeTool('world_reactions',array_replace($req,['revision'=>0])));
$y=gwLoad($x['id']);$y['actors'][1]['budget']=0;
verifyRx(gwMenus($y)[0]['recommended']===0,'unaffordable retaliation');
$y['actors'][1]['budget']=8;$y['horizon']=1;
verifyRx(gwMenus($y)[0]['recommended']===0,'no early retaliation');
echo "Reaction checks OK\n";
$dir=__DIR__.'/../../research/luna_world/fixtures/';
$fixture=fn($n)=>json_decode(file_get_contents($dir.$n.'.json'),true,32,JSON_THROW_ON_ERROR);
foreach([false,true] as $enabled){
 $w=gwInit($fixture('create')+['responses'=>$enabled,'horizon'=>4],'Replay','fa','fixture');
 $wait=$changes=0;
 for($t=0;$t<20;$t++){
  if($t%5===0){$review=evCheck($w,$fixture("review$t"),'fixture');$w=evApply($w,$review,array_keys($review['items']),true);}
  $menus=gwMenus($w);
  foreach($menus as $menu)$changes+=(int)($menu['recommended']!==$menu['passive_pick']);
  $w=gwResolve($w,[],$menus);
  foreach($w['record']['actions'] as $action)$wait+=(int)!$action['effects'];
 }
 echo json_encode(compact('enabled','wait','changes')+['final'=>$w['values']]).PHP_EOL;
}
