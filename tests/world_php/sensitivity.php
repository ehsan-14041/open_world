<?php
require __DIR__.'/../../deploy/world/core.php';
ini_set('display_errors',1);
function verifySn($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
function rejectSn($f){try{$f();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Invalid sensitivity input accepted');}
$db=new PDO('sqlite::memory:');$owner='local';
$a=['name'=>'Coordinator','intent'=>'Preserve quality','belief'=>'Stable demand','budget'=>0,'risk'=>4,'flow'=>[0,0,0],'goals'=>[[2,100]],
 'options'=>[['Train',1,1,[[2,'up','tiny']]],['Revise',2,1,[[2,'down','small']]]]];
$m=['title'=>'Archive','context'=>'Two batches','unit'=>'day','nodes'=>[['Intake',100],['Queue',100],['Quality',100]],
 'edges'=>[[0,1,.5,2],[1,2,-.5,1]],'trends'=>[[0,20,2,'linear']],'actors'=>[$a,array_replace($a,['name'=>'Team'])]];
$w=executeTool('world_import',['lang'=>'en','prompt'=>'Archive','model'=>$m]);
$base=['id'=>$w['id'],'revision'=>1];
$args=$base+['target'=>1,'periods'=>3,'threshold'=>105,'axes'=>[['weight',0,0,1,'Test'],['delay',0,1,3],['weight',1,-1,0]]];
$r=executeTool('world_sensitivity',$args);
verifySn(count($r['runs'])===27&&$r['runs'][$r['baseline']]['end']==103.25,'baseline');
verifySn($r['runs'][$r['low']]['end']==100&&$r['runs'][$r['high']]['end']==113,'endpoints');
$by=array_column($r['ranking'],null,'axis');
verifySn($by[0]['mean_span']==6.5&&$by[0]['flips']===6&&$by[0]['groups']===9&&$by[2]['mean_span']==0,'matched groups');
verifySn(executeTool('world_sensitivity',$args)===$r&&gwLoad($w['id'])['revision']===1,'read only');
$page=executeTool('world_screen',$base+['target'=>1,'periods'=>3,'count'=>1]);
verifySn($page['next']===1&&$page['ranking'][0]['span']==3.25,'screen');
$last=executeTool('world_screen',$base+['target'=>1,'periods'=>3,'start'=>1]);
verifySn($last['next']===null&&$last['ranking'][0]['span']==0,'pagination');
foreach([[],[['delay',0,1.5,3]],[['weight',0,.6,.9]],[['weight',0,0,1],['weight',0,0,1]],[['weight',0,-2,1]],[['income',8,0,5]]] as $bad)
 rejectSn(fn()=>executeTool('world_sensitivity',array_replace($args,['axes'=>$bad])));
$high=$r['runs'][$r['high']];
$v=executeTool('world_variant',$base+['commit'=>true,'settings'=>$high['settings']]);
verifySn($v['parent']===$w['id']&&$v['turn']===0,'fork');
foreach(array_slice($high['series'],1) as $value){
 $v=executeTool('world_step',['id'=>$v['id'],'revision'=>$v['revision']]);
 verifySn($v['values'][1]==$value,'fork replay');
}
$advanced=executeTool('world_step',$base);
rejectSn(fn()=>executeTool('world_sensitivity',$args));
$v=executeTool('world_variant',['id'=>$w['id'],'revision'=>2,'settings'=>[['weight',0,0],['delay',0,5]],'commit'=>true]);
verifySn($v['pending']===$advanced['pending'],'already queued effects');
echo "Sensitivity checks OK\n";
$model=json_decode(file_get_contents(__DIR__.'/../../research/luna_world/fixtures/create.json'),true,32,JSON_THROW_ON_ERROR);
$model['horizon']=4;$model['responses']=true;
$l=executeTool('world_import',['model'=>$model,'lang'=>'fa','prompt'=>'Sensitivity replay']);
$q=['id'=>$l['id'],'revision'=>1,'target'=>0,'periods'=>6];
$scan=executeTool('world_screen',$q);
$axes=array_column(array_slice($scan['ranking'],0,3),'axis');
$r=executeTool('world_sensitivity',$q+['axes'=>$axes,'threshold'=>100]);
verifySn(count($r['runs'])===27&&abs($r['runs'][$r['baseline']]['end']-82.225)<.001&&$r['ranking'][0]['mean_span']==4.317,'Luna replay');
echo json_encode([$axes,$r['ranking'],array_map(fn($key)=>$r['runs'][$r[$key]]['end'],['low','baseline','high'])]).PHP_EOL;
