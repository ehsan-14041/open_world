<?php
require __DIR__.'/core.php';
try{
check($_SERVER['REQUEST_METHOD']==='POST'&&($_SERVER['HTTP_X_OW']??'')==='1');
initdb();
session_name('OW'.substr(md5(__DIR__),0,10));
if(ini_get("session.save_handler")==="files"){if(!is_dir($privateDir."/sessions"))@mkdir($privateDir."/sessions",0700,true);session_save_path($privateDir."/sessions");}
check(session_start(['cookie_httponly'=>true,'cookie_secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','cookie_samesite'=>'Strict','use_strict_mode'=>1]),"Session unavailable");
$j=json_decode(file_get_contents('php://input',false,null,0,65536),true);
$n=$j['name']??'';$a=$j['args']??[];check(is_array($a)&&is_string($n));
if($n==='logout'){session_destroy();output(true);}
if($n==='login'){
 $pass=$a['password']??'';
 $admin=hash_equals($config['password'],$pass);
 $guest=kv('invite')&&hash_equals(kv('invite'),hash('sha256',$pass));
 if(!$admin&&!$guest){limitCalls('login'.$_SERVER['REMOTE_ADDR'],10,600);output(['error'=>'Incorrect password'],401);}
 session_regenerate_id(true);$_SESSION['owner']=$admin?'admin':($_SESSION['guest']??=bin2hex(random_bytes(12)));
 $_SESSION['auth']=hash('sha256',$config['password'].($admin?'':kv('invite')));
}
$owner=$_SESSION['owner']??'';
if(!$owner||($_SESSION['auth']??'')!==hash('sha256',$config['password'].($owner==='admin'?'':kv('invite'))))output(['error'=>'Sign in'],401);
session_write_close();
if(in_array($n,['login','home'],true))output(['stories'=>stories(),'storyReady'=>kv('default')!==''&&($owner==='admin'||kv('guest_story')==='yes'),'admin'=>$owner==='admin','cases'=>executeTool('list_scenarios',[]),'branches'=>executeTool('list_branches',[]),'llm'=>$owner==='admin'&&kv('default')!=='']);
if($n==='run_status'||$n==='run_list'){
 limitCalls('journal'.$owner,120,60);
 if($n==='run_list')output(runList());
 check(is_string($a['id']??null)&&preg_match('/^[a-f0-9]{24}$/D',$a['id']));
 output(runList($a['id'])[0]??null);
}
if(isset(toolspec()[$n])){
 if(!in_array($n,['world_list','world_history','world_preview','world_compare','world_screen_page','lab_list','list_scenarios','list_branches','list_stories'],true))runStart($n,'web');
 limitCalls('web'.$owner,180,60);output(dispatch($n,$a));}
check($owner==='admin','Admin only');
if($n==='guest_story'){putkv('guest_story',($a['enable']??false)===true?'yes':'no');output(true);}
if($n==='settings')output(['test_until'=>kv('test')!==''&&(int)kv('test_until')>time()?(int)kv('test_until'):0,'guest_story'=>kv('guest_story')==='yes','avalai'=>!!kv('avalai'),'gemini'=>!!kv('gemini'),'avalai_model'=>kv('avalai_model'),'gemini_model'=>kv('gemini_model'),'default'=>kv('default'),'token'=>!!kv('token'),'invite'=>!!kv('invite'),'curl'=>extension_loaded('curl')]);
if($n==='rotate'){
 $k=$a['kind'];check(in_array($k,['token','invite','test'],true));
 $secret=empty($a['disable'])?bin2hex(random_bytes(24)):'';
 putkv($k,$secret?hash('sha256',$secret):'');
 if($k==='test')putkv('test_until',$secret?(string)(time()+LF_TEST_HOURS*3600):'');
 output(['secret'=>$secret]+($k==='test'&&$secret?['until'=>(int)kv('test_until')]:[]));
}
if($n==='save'){
 $provider=$a['provider'];check(in_array($provider,['avalai','gemini'],true));
 $model=trim($a['model']);$key=trim($a['key']);
 if(!empty($a['remove'])){putkv($provider,'');if(kv('default')===$provider)putkv('default','');output(true);}
 check(preg_match($provider==='gemini'?'~^[a-zA-Z0-9._-]{1,120}$~D':'~^[a-zA-Z0-9._:/-]{1,120}$~D',$model),'Check model ID.');
 if($key!==''){check(preg_match('/^[!-~]{8,512}$/D',$key),'Invalid key');putkv($provider,$key);}
 check(kv($provider),'Enter API key');putkv($provider.'_model',$model);putkv('default',$provider);output(true);
}
if($n==='probe'){runStart('probe','web');$out=llm($a['provider'],'Reply with just OK.');runFinish('done');output($out);}
output(['error'=>'Unknown operation'],400);
}catch(Throwable $e){
 if(($journal['status']??'')==='running')runFail($e);
 $info=isset($journal)?array_intersect_key($journal,array_flip(['id','code','retry','bucket','max','period','http','curl','stage'])):[];
 output(['error'=>message($e),'run'=>$info],in_array($info['code']??'', ['provider_limit','local_limit'])?429:400);
}
