<?php
require __DIR__.'/../../deploy/world/core.php';
$db=new PDO('sqlite::memory:');$owner='local';
function must($v,$msg){if(!$v)throw new RuntimeException($msg);}
function rejects($fn){try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Invalid input accepted');}
function agentModel($name,$goal,$target,$action,$alt){
 $dir=$target>100?'up':'down';
 return ['name'=>$name,'belief'=>'Limited evidence','intent'=>$action,'budget'=>10,'risk'=>5,'goals'=>[[$goal,$target]],'options'=>[[$action,2,2,[[$goal,$dir,'small']]],[$alt,5,4,[[$goal,$dir,'medium']]]]];
}
$cases=[
 ['Digitise oral histories','month',['Access','Consent backlog','Public trust'],[[0,1,.6,1],[1,2,-.8,2]],agentModel('Archivists',0,145,'Index interviews','Publish collection'),agentModel('Families',1,70,'Review terms','Consent workshop'),'Language cooperative','Translate captions',0,'up'],
 ['Restore a wetland','season',['Flooded area','Nesting habitat','Pasture'],[[0,1,.7,2],[0,2,-.3,1],[2,1,-.2,3]],agentModel('Park',0,125,'Restore channels','Expand marsh'),agentModel('Herders',0,85,'Drain paddock','Repair drains'),'Bird surveyors','Protect nests',1,'up'],
 ['Volunteer software maintenance','week',['Releases','Issue queue','Contributor fatigue'],[[0,1,.9,1],[1,2,.4,1],[2,0,-.7,2]],agentModel('Maintainers',2,75,'Rotate duties','Pause reviews'),agentModel('Users',0,150,'Submit patches','Sponsor releases'),'Test collective','Triage issues',1,'down'],
 ['Quiet hours in shared housing','day',['Noise','Sleep','Social contact'],[[0,1,-.5,1],[0,2,.3,1]],agentModel('Residents',1,125,'Rest','Fit insulation'),agentModel('Hosts',2,135,'Dinner','Gathering'),'Caretaker','Close common room',0,'down']
];
foreach($cases as [$title,$unit,$names,$edges,$a,$b,$new,$label,$node,$dir]){
 $model=compact('title','unit','edges')+['context'=>$title,'actors'=>[$a,$b],'nodes'=>array_map(fn($n)=>[$n,100],$names)];
 $w=executeTool('world_import',['prompt'=>$title,'lang'=>'en','model'=>$model]);
 $base=['id'=>$w['id'],'revision'=>1];
 $edit=fn($kind,$data,$args=[])=>executeTool('world_edit',$args+$base+['edit'=>compact('kind','data'),'commit'=>true]);
 $c=agentModel($new,$node,$dir==='up'?130:70,$label,'Pilot')+['ties'=>[[0,.5,-.4]]];
 $branch=$edit('actor',$c);
 must(count($branch['actors'])===3&&count($branch['relations'])===2,'new actor');
 must(count(gwLoad($w['id'])['actors'])===2,'parent mutated');
 $option=[$label,2,2,[[$node,$dir,'medium']]];
 $run=['execute'=>true,'choices'=>[[1,2]]];
 $draft=$edit('action',[0,$option],$run+['commit'=>false]);
 $x=$edit('action',[0,$option],$run);
 $y=executeTool('world_step',$base+['choices'=>[[0,2],[1,2]]]);
 must($x['values']==$draft['preview']['values']&&count($x['actors'][0]['options'])===2,'preview or one-shot');
 must(abs($x['values'][$node]-$y['values'][$node])===6.0||abs($x['values'][$node]-$y['values'][$node])===6,'direct effect');
 rejects(fn()=>$edit('actor',$c));
 for($i=2;$i<=12;$i++){
  foreach(['x','y','branch'] as $s){
   $v=$$s;
   $$s=executeTool('world_step',['id'=>$v['id'],'revision'=>$v['revision']]);
   must(min($$s['values'])>=0&&max($$s['values'])<=200&&min(array_column($$s['actors'],'budget'))>=0,'bounds');
   must(!in_array('unexplained',array_column($$s['gaps'],'code')),'accounting');
  }
 }
 echo $title.' 12 periods, differences '.json_encode(array_map(fn($p,$q)=>round($p-$q,3),$x['values'],$y['values'])).PHP_EOL;
}
$base['revision']=$y['revision'];
$edit=fn($kind,$data,$args=[])=>executeTool('world_edit',$args+$base+['edit'=>compact('kind','data'),'commit'=>true]);
must(count($edit('edge',[1,2,.3,1])['edges'])===3,'edge');
must(count($edit('factor',['Light',120,0,.4,1,-.2,2])['nodes'])===4,'factor');
must(count($edit('event',['Festival',0,10,2])['pending'])===1,'event');
rejects(fn()=>$edit('edge',[0,1,.3,1]));
rejects(fn()=>$edit('action',[0,['Bad',10,1,[[8,'up','large']]]]));
rejects(fn()=>$edit('actor',$a));
rejects(fn()=>$edit('action',[0,$option],['execute'=>true,'choices'=>[[0,0]]]));
$w['actors'][0]['budget']=0;
must(in_array('budget',array_column(arGaps($w,gwMenus($w)),'code')),'budget signal');
echo "OK\n";
