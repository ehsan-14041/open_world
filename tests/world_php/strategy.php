<?php
require __DIR__.'/../../deploy/world/core.php';
ini_set('display_errors',1);
function ensure15($ok,$label){if(!$ok)throw new RuntimeException($label);}
function fail15($f){try{$f();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Expected rejection');}
$db=new PDO('sqlite::memory:');$owner='local';
$a=['name'=>'Library','intent'=>'Support readers','belief'=>'Local demand','risk'=>8,'budget'=>15,'flow'=>[1,1,0],
 'goals'=>[[1,112,'min']],'priority'=>[0,'gte',110,[2,110,'min']],
 'options'=>[['Acquire books',2,1,[[1,'up','medium']]],['Expand seating',2,1,[[2,'up','medium']]]]];
$b=array_replace($a,['name'=>'School','priority'=>[],'goals'=>[[1,106,'min']]]);
$m=['title'=>'Reading room','context'=>'School holidays','nodes'=>[['Visitors',100],['Books',100],['Seats',100]],'unit'=>'week','edges'=>[[0,2,-.2,1]],'actors'=>[$a,$b],'horizon'=>4,'trends'=>[[0,20,4,'linear']]];
$w=executeTool('world_import',['model'=>$m,'lang'=>'en','prompt'=>'Library']);
$q=['id'=>$w['id'],'revision'=>1];
ensure15($w['signals'][0]['node']===0&&$w['signals'][0]['projected']==20,'discovery');
ensure15($w['menus'][0]['wait_cost']>0&&$w['menus'][0]['items'][0]['opportunity_cost']==0,'cost');
$r=executeTool('world_outlook',$q+['actor'=>0,'option'=>0]);
ensure15(count($r['plan'])===4&&$r['plan'][1]['switches']===[0]&&$r['plan'][2]['actions'][0]==='Expand seating','replan after threshold');
ensure15($r['idle'][3]['budgets'][0]===15&&$r['plan'][3]['values'][0]==120,'idle world still moves');
ensure15(gwLoad($w['id'])['revision']===1,'read only');
$choices=[[0,0]];
$pair=executeTool('world_plan',$q+compact('choices'));
ensure15($pair['changed'][0]['actor']===1&&$pair['menus'][1]['wait_cost']==0,'announced book purchase prevents duplicate purchase');
$step=executeTool('world_step',$q+compact('choices')+['announce'=>true]);
ensure15($pair['announced']==$step['values']&&$step['record']['announced'],'plan parity');
$step=gwAdvance($step,[]);
ensure15(gwMenus($step)[0]['priority_active'],'threshold');
$step['trends']=dynTrends($step,[[0,-5,1,'linear']]);
$step=gwAdvance($step,[]);
ensure15(!gwMenus($step)[0]['priority_active']&&$step['record']['priority_changes']===[0],'return to regular goals');
fail15(fn()=>stRule([0,'gte',120,[5,2]],['x']));
fail15(fn()=>stPlan($w,[[0,0],[0,1]]));
fail15(fn()=>executeTool('world_outlook',$q+['actor'=>0,'option'=>0]));
echo "Strategy checks OK\n";
