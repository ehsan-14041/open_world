<?php
require __DIR__.'/core.php';
$id=null;
function fault($code,$msg,$http=200){global $id;output(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>$code,'message'=>$msg]],$http);}
try{
 $origin=$_SERVER['HTTP_ORIGIN']??'';
 $self=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'?'https':'http').'://'.$_SERVER['HTTP_HOST'];
 if($origin&&$origin!==$self&&$origin!==$config['origin'])fault(-32600,'Origin rejected',403);
 if($origin){header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');header('Access-Control-Allow-Headers: Authorization, Content-Type, MCP-Protocol-Version, MCP-Session-Id');header('Access-Control-Allow-Methods: POST, OPTIONS');}
 if($_SERVER['REQUEST_METHOD']==='OPTIONS'){http_response_code(204);exit;}
 if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: POST, OPTIONS');http_response_code(405);exit;}
 initdb();
 $auth=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
 $given=preg_match('/^Bearer ([a-f0-9]{48})$/iD',$auth,$match)?hash('sha256',$match[1]):'';
 $owner=$given===''?'':(hash_equals(kv('token'),$given)?'admin':lfTesterOwner($given));
 if($owner===''){
 header('WWW-Authenticate: Bearer realm="Open World"');fault(-32001,'Bearer token required',401);}
 limitCalls('mcp',240,60);
 $versions=['2025-11-25','2025-06-18','2025-03-26'];
 if(!in_array($_SERVER['HTTP_MCP_PROTOCOL_VERSION']??$versions[0],$versions,true))fault(-32600,'Unsupported version',400);
 $j=json_decode(file_get_contents('php://input',false,null,0,65536),true);
 if(json_last_error())fault(-32700,'Parse error',400);
 if(($j['jsonrpc']??'')!=='2.0'||!is_string($j['method']??null))fault(-32600,'Invalid request',400);
 if(!array_key_exists('id',$j)){http_response_code(202);exit;}
 $id=$j['id'];$p=$j['params']??[];
 switch($j['method']){
 case 'initialize':
 $v=$p['protocolVersion']??'';$res=['protocolVersion'=>in_array($v,$versions,true)?$v:$versions[0],'capabilities'=>['tools'=>(object)[]],'serverInfo'=>['name'=>'open-world','version'=>'2.1.2-beta'],'instructions'=>'Living Foresight (2.0): research_create a project, research_preview shows the exact model-call count before anything is spent, research_run then research_continue execute one stage per call (resumable). Tools whose description starts with PAID call the configured model; all others are free. Use research_explain_claim, research_compare, research_consequences, research_assumptions/research_change_assumption, evidence_*, forecast_* (probabilities are user-entered only; resolve only with real outcomes) and decision_*. Model output is never verified evidence. Older engines remain available. Hybrid research (1.8): world_hybrid_preview reads the question into a scenario contract for free; correct it, set confirmed=true, then world_hybrid_create (1 paid call) or attach it to any world with world_hybrid_setup. Modes offline|economical|balanced|deep set a hard call budget; world_hybrid_step and world_hybrid_run call the model only when the scheduler triggers and budget remains, and every model decision or structural proposal is validated before the deterministic engine executes it. Use world_review_changes, world_explain_event, world_counterfactual, world_evidence_add, world_futures, world_validate and world_export_report; none of these call a model. Results are conditional simulations, not forecasts. Use world_foresight to compare three conditional industry futures, then optionally pass one hypothesis to world_create. Use world_import without a key, world_create or world_demo, inspect gaps and menus with world_preview, then world_step with choices [[actorIndex,optionIndex]] and revision. Leave choices empty for automatic selection. Use world_design for drafts and world_edit for previews and forks. Use lab_templates or lab_compile, lab_run and lab_sweep for numeric simulations. For open-ended AI simulations use start_story then continue_story with or without a decision. For numerical runs use list_scenarios then scenario_rules. Labels are Persian|English. Branches shared with web administrator. Read revision before mutation. All weights are illustrative.'];break;
 case 'ping':$res=(object)[];break;
 case 'tools/list':$list=[];foreach(lfAllowedTools($owner) as $name=>[$desc,$fields])$list[]=['name'=>$name,'description'=>$desc,'inputSchema'=>schema($fields),'annotations'=>['readOnlyHint'=>in_array($name,LF_READONLY,true)||in_array($name,['world_hybrid_preview','world_actor_memory','world_explain_event','world_evidence_list','world_compare_futures','world_validate','world_export_report','world_list','world_compare','world_history','world_screen','world_sensitivity','world_outlook','world_plan','world_reactions','world_preview','lab_templates','lab_get','lab_list','lab_compare','lab_evaluate','lab_sweep','list_stories','get_story','compare_stories','list_scenarios','scenario_rules','list_branches','get_scenario','compare_branches']),'destructiveHint'=>false,'openWorldHint'=>in_array($name,LF_PAID,true)||in_array($name,['world_hybrid_create','world_hybrid_step','world_hybrid_run','world_foresight','world_discover','world_design','world_review','world_create','world_step','world_refresh','world_interpret','lab_compile','lab_explain','start_story','continue_story','explain_scenario'])]];$res=['tools'=>$list];break;
 case 'tools/call':
 $name=$p['name']??'';$args=$p['arguments']??[];
 if(!is_string($name)||!isset(lfAllowedTools($owner)[$name])||!is_array($args))fault(-32602,'Unknown tool or invalid arguments');
 runStart($name,'mcp');
 try{$data=dispatch($name,$args);$res=['content'=>[['type'=>'text','text'=>json_encode($data,JSON_UNESCAPED_UNICODE)]],'isError'=>false];}
 catch(Throwable $e){$res=['isError'=>true,'content'=>[['type'=>'text','text'=>message($e)]]];}
 break;
 default:fault(-32601,'Method not found');
 }
 output(['jsonrpc'=>'2.0','id'=>$id,'result'=>$res]);
}catch(Throwable $e){fault(-32603,message($e),500);}
