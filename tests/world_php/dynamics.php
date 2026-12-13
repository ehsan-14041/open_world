<?php
require __DIR__.'/../../deploy/world/core.php';
ini_set('display_errors',1);
function expectDyn($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
function invalidDyn($fn){try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Invalid rules accepted');}
$db=new PDO('sqlite::memory:');$owner='local';
$cases=[
 ['Seasonal theatre bookings','Bookings','Seats','Queue',30,6,'linear',.8],
 ['Electricity retrofit','Power demand','Storage','Grid strain',-43,12,'early',.6],
 ['Rural fibre buildout','Coverage','Support','Offline households',60,18,'late',-.7],
 ['Return of library loans','Returns','Clerks','Sorting backlog',55,9,'step',.5],
 ['Orchard harvest','Yield','Cold rooms','Spoilage',33,11,'early',.9],
 ['Publishing transition','Print orders','Digital editions','Paper usage',-90,36,'linear',.4]
];
foreach($cases as [$title,$driver,$resource,$impact,$d,$length,$curve,$weight]){
 $actor=['name'=>'Operator','intent'=>'Limit backlog','belief'=>'Demand varies','budget'=>9,'risk'=>7,'flow'=>[1,2,0],'goals'=>[[2,100,'max']],
 'options'=>[['Prepare',2,1,[[1,'up','large']]],['Scale back',1,2,[[1,'down','small']]]]];
 $peer=array_replace($actor,['name'=>'Partner','goals'=>[[1,95,'range',105]],'flow'=>[1,0,1]]);
 $model=['title'=>$title,'unit'=>'period','context'=>$title,'actors'=>[$actor,$peer],'nodes'=>[[$driver,100],[$resource,100],[$impact,100]],
 'edges'=>[[0,2,$weight,1],[1,2,-1,2]],'trends'=>[[0,$d,$length,$curve]],'horizon'=>4];
 $w=executeTool('world_import',['prompt'=>$title,'lang'=>'en','model'=>$model]);
 $args=['id'=>$w['id'],'revision'=>1];
 $trial=executeTool('world_rules',$args+['horizon'=>1]);
 expectDyn($trial['preview']['menus'][0]['recommended']===2,'short horizon should wait');
 if($title==='Seasonal theatre bookings')expectDyn($w['menus'][0]['recommended']===0,'delayed investment');
 $fork=executeTool('world_rules',$args+['commit'=>true,'horizon'=>5,'trends'=>[[0,0,1,'linear']]]);
 expectDyn(!$fork['trends']&&$fork['parent']===$w['id']&&gwLoad($w['id'])['horizon']===4,'isolation');
 $first=executeTool('world_step',$args+['choices'=>[[0,2],[1,2]]]);
 expectDyn($first['values']==$trial['passive'][0]&&$first['actors'][0]['budget']===8&&$first['actors'][1]['budget']===11,'preview and flows');
 invalidDyn(fn()=>executeTool('world_rules',$args+['commit'=>true,'horizon'=>3]));
 $w=gwLoad($w['id']);
 for($i=1;$i<=$length;$i++){
  $w=gwAdvance($w,[[0,2],[1,2]]);
  expectDyn(!in_array('unexplained',array_column(gwPreview($w)['gaps'],'code')),'drift accounting');
  if($curve==='step'&&$w['turn']<$length)expectDyn($w['values'][0]==100,'premature step');
 }
 expectDyn($w['values'][0]==100+$d&&$w['idleStreak']===$length+1,'trend endpoint');
 expectDyn(abs($w['values'][2]-(100+$d*$weight*.65))<.035,'lagged effect');
 echo "$title OK\n";
}
expectDyn(dynGap([0,105,'min'],120)==0&&dynGap([0,105,'max'],120)==-15&&dynGap([0,105],120)==-15,'directions');
expectDyn(dynGap([0,95,'range',105],100)==0&&dynGap([0,95,'range',105],80)==15,'range');
invalidDyn(fn()=>dynGoals([[0,99,'range',90]],['a']));
invalidDyn(fn()=>dynFlow([1,-1,1]));
invalidDyn(fn()=>dynTrends($w,[[0,2,0,'linear']]));
invalidDyn(fn()=>dynTrends($w,[[0,2,3,'early'],[0,2,5,'late']]));
