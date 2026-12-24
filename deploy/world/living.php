<?php
// Open World 2.0 — Living Foresight. Persistent research projects, versioned analyses, assumption and evidence
// registries, forecast ledger, decision journal and monitoring. Shares toolspec/dispatch with the web UI and MCP.
// Model calls go only through lfCall(): every call is logged, budgeted and announced in advance (lfPlan).
declare(strict_types=1);
require_once __DIR__.'/living_pipeline.php';
require_once __DIR__.'/living_ledger.php';
require_once __DIR__.'/living_evidence.php';
require_once __DIR__.'/living_export.php';

const LF_VERSION='2.0.0-beta';
const LF_PROJECT_STATES=['DRAFT','ANALYZING','ACTIVE','NEEDS_REVIEW','UPDATED','ARCHIVED','FAILED'];
const LF_ASSUMPTION_STATES=['USER_PROVIDED','SUPPORTED','PARTIALLY_SUPPORTED','UNVERIFIED','CHALLENGED','INVALIDATED','SUPERSEDED'];
const LF_PAGE=25;

/** Additive migration: new tables only; existing tables are never altered. Safe to run on every request. */
function lfMigrate(): void {
 global $db;
 $db->exec('CREATE TABLE IF NOT EXISTS lf_meta(k TEXT PRIMARY KEY,v TEXT);
 CREATE TABLE IF NOT EXISTS lf_projects(id TEXT PRIMARY KEY,owner TEXT NOT NULL,title TEXT,question TEXT,industry TEXT,geography TEXT,horizon TEXT,lang TEXT,mode TEXT,status TEXT,interpretation TEXT,monitor TEXT,parent TEXT,current_version TEXT,revision INTEGER DEFAULT 0,created INTEGER,updated INTEGER);
 CREATE INDEX IF NOT EXISTS lf_projects_owner ON lf_projects(owner,updated);
 CREATE TABLE IF NOT EXISTS lf_versions(id TEXT PRIMARY KEY,project TEXT NOT NULL,owner TEXT NOT NULL,n INTEGER,trigger_kind TEXT,note TEXT,mode TEXT,based_on TEXT,report TEXT,extras TEXT,evidence_hash TEXT,assumption_ids TEXT,usage TEXT,created INTEGER,UNIQUE(project,n));
 CREATE TABLE IF NOT EXISTS lf_jobs(id TEXT PRIMARY KEY,project TEXT NOT NULL,owner TEXT NOT NULL,kind TEXT,mode TEXT,stages TEXT,stage INTEGER DEFAULT 0,state TEXT,status TEXT,calls_used INTEGER DEFAULT 0,calls_max INTEGER,error TEXT,idem TEXT,created INTEGER,updated INTEGER);
 CREATE UNIQUE INDEX IF NOT EXISTS lf_jobs_idem ON lf_jobs(owner,idem);
 CREATE TABLE IF NOT EXISTS lf_assumptions(id TEXT PRIMARY KEY,project TEXT NOT NULL,owner TEXT NOT NULL,text TEXT,origin TEXT,status TEXT,note TEXT,superseded_by TEXT,created INTEGER,updated INTEGER);
 CREATE TABLE IF NOT EXISTS lf_evidence(id TEXT PRIMARY KEY,owner TEXT NOT NULL,project TEXT,kind TEXT,title TEXT,content TEXT,source TEXT,url TEXT,published TEXT,retrieved TEXT,adapter TEXT,hash TEXT,verified INTEGER DEFAULT 0,verified_note TEXT,created INTEGER);
 CREATE INDEX IF NOT EXISTS lf_evidence_project ON lf_evidence(owner,project);
 CREATE TABLE IF NOT EXISTS lf_conflicts(id TEXT PRIMARY KEY,owner TEXT NOT NULL,project TEXT,a TEXT,b TEXT,origin TEXT,note TEXT,status TEXT,created INTEGER);
 CREATE TABLE IF NOT EXISTS lf_forecasts(id TEXT PRIMARY KEY,owner TEXT NOT NULL,project TEXT,version TEXT,kind TEXT,statement TEXT,condition_text TEXT,resolution TEXT,deadline TEXT,probability REAL,probability_source TEXT,status TEXT,frozen TEXT,frozen_hash TEXT,revises TEXT,outcome TEXT,resolved_at INTEGER,resolution_note TEXT,model TEXT,mode TEXT,industry TEXT,created INTEGER,updated INTEGER);
 CREATE TABLE IF NOT EXISTS lf_decisions(id TEXT PRIMARY KEY,owner TEXT NOT NULL,project TEXT,decision TEXT,rationale TEXT,assumptions TEXT,expected TEXT,risks TEXT,review_date TEXT,outcome TEXT,lessons TEXT,created INTEGER,updated INTEGER);
 CREATE TABLE IF NOT EXISTS lf_updates(id TEXT PRIMARY KEY,owner TEXT NOT NULL,project TEXT,trigger_kind TEXT,classification TEXT,summary TEXT,affected TEXT,evidence_hash TEXT,version_from TEXT,version_to TEXT,calls INTEGER,created INTEGER);
 CREATE TABLE IF NOT EXISTS lf_calls(id INTEGER PRIMARY KEY AUTOINCREMENT,owner TEXT,project TEXT,job TEXT,stage TEXT,provider TEXT,model TEXT,prompt_chars INTEGER,response_chars INTEGER,ms INTEGER,ok INTEGER,error TEXT,created INTEGER);');
 sql('INSERT OR IGNORE INTO lf_meta VALUES (?,?)','schema','1');
}

function lfId(): string { return bin2hex(random_bytes(12)); }
function lfNow(): int { return time(); }
function lfJ($x): string { return json_encode($x,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); }
function lfD(?string $s,$def=[]) { $x=$s===null?null:json_decode($s,true); return $x??$def; }
function lfOwner(): string { global $owner; check(is_string($owner)&&$owner!=='','Sign in'); return $owner; }

/** Load an owned row; foreign rows look exactly like missing rows (no ownership oracle). */
function lfRow(string $table,string $id): array {
 check(in_array($table,['lf_projects','lf_versions','lf_jobs','lf_assumptions','lf_evidence','lf_forecasts','lf_decisions','lf_conflicts'],true));
 $r=sql("SELECT * FROM $table WHERE id=? AND owner=?",$id,lfOwner())->fetch(PDO::FETCH_ASSOC);
 check((bool)$r,'Not found');
 return $r;
}
function lfProject(string $id): array { return lfRow('lf_projects',$id); }

/** Optimistic revision: mutation of a project must quote its current revision. */
function lfTouch(array $p,?int $revision,array $set=[]): array {
 if($revision!==null)check($revision===(int)$p['revision'],'Stale revision. Reload the project.');
 $set['revision']=(int)$p['revision']+1;$set['updated']=lfNow();
 $cols=implode(',',array_map(fn($k)=>"$k=?",array_keys($set)));
 sql("UPDATE lf_projects SET $cols WHERE id=? AND owner=?",...array_merge(array_values($set),[$p['id'],lfOwner()]));
 return lfProject($p['id']);
}

function lfPage(array $a): array { $page=max(0,(int)($a['page']??0)); return [$page*LF_PAGE,LF_PAGE,$page]; }

// ---------------------------------------------------------------------------------------------------- projects
/** Free pre-parse of a question: horizon and language. No model call. */
function lfPreparse(string $q): array {
 $latin=strtr($q,['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
 $h=null;
 if(preg_match('/(\d{1,2})\s*(?:years?|سال)/iu',$latin,$m))$h=$m[1].' years';
 elseif(preg_match('/(\d{1,2})\s*(?:months?|ماه)/iu',$latin,$m))$h=$m[1].' months';
 return ['horizon'=>$h,'lang'=>preg_match('/[\x{0600}-\x{06FF}]/u',$q)?'fa':'en'];
}

function lfProjectView(array $p,bool $full=true): array {
 $o=['id'=>$p['id'],'title'=>$p['title'],'question'=>$p['question'],'industry'=>$p['industry'],'geography'=>$p['geography'],'horizon'=>$p['horizon'],'lang'=>$p['lang'],'mode'=>$p['mode'],'status'=>$p['status'],'parent'=>$p['parent'],'revision'=>(int)$p['revision'],'current_version'=>$p['current_version'],'created'=>(int)$p['created'],'updated'=>(int)$p['updated']];
 if(!$full)return $o;
 $o['interpretation']=lfD($p['interpretation'],null);
 $o['monitor']=lfD($p['monitor'],null);
 $o['assumptions']=lfAssumptions($p['id']);
 $o['versions']=array_map(fn($v)=>['id'=>$v['id'],'n'=>(int)$v['n'],'trigger'=>$v['trigger_kind'],'note'=>$v['note'],'mode'=>$v['mode'],'created'=>(int)$v['created']],sql('SELECT id,n,trigger_kind,note,mode,created FROM lf_versions WHERE project=? AND owner=? ORDER BY n',$p['id'],lfOwner())->fetchAll(PDO::FETCH_ASSOC));
 $o['job']=lfJobView(sql("SELECT * FROM lf_jobs WHERE project=? AND owner=? ORDER BY created DESC,rowid DESC LIMIT 1",$p['id'],lfOwner())->fetch(PDO::FETCH_ASSOC)?:null);
 $o['report']=$p['current_version']?lfVersionView(lfRow('lf_versions',$p['current_version'])):null;
 $o['counts']=['evidence'=>(int)sql('SELECT COUNT(*) FROM lf_evidence WHERE owner=? AND project=?',lfOwner(),$p['id'])->fetchColumn(),'forecasts'=>(int)sql('SELECT COUNT(*) FROM lf_forecasts WHERE owner=? AND project=?',lfOwner(),$p['id'])->fetchColumn(),'decisions'=>(int)sql('SELECT COUNT(*) FROM lf_decisions WHERE owner=? AND project=?',lfOwner(),$p['id'])->fetchColumn(),'updates'=>(int)sql('SELECT COUNT(*) FROM lf_updates WHERE owner=? AND project=?',lfOwner(),$p['id'])->fetchColumn()];
 return $o;
}

function lfVersionView(array $v): array {
 return ['id'=>$v['id'],'n'=>(int)$v['n'],'trigger'=>$v['trigger_kind'],'note'=>$v['note'],'mode'=>$v['mode'],'based_on'=>$v['based_on'],'report'=>lfD($v['report']),'extras'=>lfD($v['extras']),'assumption_ids'=>lfD($v['assumption_ids']),'evidence_hash'=>$v['evidence_hash'],'usage'=>lfD($v['usage']),'created'=>(int)$v['created']];
}

function lfCreate(array $a): array {
 $q=trim($a['question']);$pre=lfPreparse($q);$id=lfId();$t=lfNow();
 $lang=$a['lang']??$pre['lang'];
 sql('INSERT INTO lf_projects(id,owner,title,question,industry,geography,horizon,lang,mode,status,interpretation,monitor,parent,current_version,revision,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
  $id,lfOwner(),$a['title']??mb_substr($q,0,90),$q,$a['industry']??'',$a['geography']??'',$a['horizon']??($pre['horizon']??''),$lang,$a['mode']??lfDefaultMode(),'DRAFT',null,null,null,null,0,$t,$t);
 foreach(($a['assumptions']??[]) as $x){check(is_string($x)&&trim($x)!==''&&mb_strlen($x)<=500,'Each assumption is a short text.');lfAddAssumption($id,trim($x),'user','USER_PROVIDED');}
 return lfProjectView(lfProject($id));
}

function lfAssumptions(string $project): array {
 return array_map(fn($r)=>['id'=>$r['id'],'text'=>$r['text'],'origin'=>$r['origin'],'status'=>$r['status'],'note'=>$r['note'],'superseded_by'=>$r['superseded_by'],'updated'=>(int)$r['updated']],
  sql('SELECT * FROM lf_assumptions WHERE project=? AND owner=? ORDER BY created,rowid',$project,lfOwner())->fetchAll(PDO::FETCH_ASSOC));
}
function lfAddAssumption(string $project,string $text,string $origin,string $status): string {
 check(in_array($status,LF_ASSUMPTION_STATES,true));
 check((int)sql('SELECT COUNT(*) FROM lf_assumptions WHERE project=? AND owner=?',$project,lfOwner())->fetchColumn()<60,'Assumption limit');
 $id=lfId();sql('INSERT INTO lf_assumptions(id,project,owner,text,origin,status,note,superseded_by,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?)',$id,$project,lfOwner(),$text,$origin,$status,'',null,lfNow(),lfNow());
 return $id;
}
/** Assumptions the next analysis must respect: everything not invalidated or superseded. */
function lfActiveAssumptions(string $project): array { return array_values(array_filter(lfAssumptions($project),fn($x)=>!in_array($x['status'],['INVALIDATED','SUPERSEDED'],true))); }

function lfDuplicate(array $p,bool $fork,?string $note): array {
 $id=lfId();$t=lfNow();
 sql('INSERT INTO lf_projects(id,owner,title,question,industry,geography,horizon,lang,mode,status,interpretation,monitor,parent,current_version,revision,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
  $id,lfOwner(),($fork?'⑂ ':'').$p['title'],$p['question'],$p['industry'],$p['geography'],$p['horizon'],$p['lang'],$p['mode'],'DRAFT',$p['interpretation'],null,$p['id'],null,0,$t,$t);
 foreach(lfAssumptions($p['id']) as $x)if(!in_array($x['status'],['SUPERSEDED'],true))lfAddAssumption($id,$x['text'],$x['origin'],$x['status']);
 if($p['current_version']){ // copy the current analysis as version 1 of the copy, marked as inherited
  $v=lfRow('lf_versions',$p['current_version']);$vid=lfId();
  sql('INSERT INTO lf_versions(id,project,owner,n,trigger_kind,note,mode,based_on,report,extras,evidence_hash,assumption_ids,usage,created) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',$vid,$id,lfOwner(),1,'copied',$note??('Copied from '.$p['id']),$v['mode'],$v['id'],$v['report'],$v['extras'],$v['evidence_hash'],'[]',lfJ(['calls'=>0]),$t);
  sql('UPDATE lf_projects SET current_version=?,status=? WHERE id=?',$vid,$fork?'NEEDS_REVIEW':'ACTIVE',$id);
 }
 return lfProjectView(lfProject($id));
}

/** Deterministic, section-level comparison of two versions. No model call. */
function lfCompare(array $a,array $b): array {
 $ra=lfD($a['report']);$rb=lfD($b['report']);$out=[];
 foreach(LF_SECTIONS as $k=>$_){
  $x=array_map(fn($i)=>$i['t']??'',lfItems($ra[$k]??[]));$y=array_map(fn($i)=>$i['t']??'',lfItems($rb[$k]??[]));
  $nx=array_map('lfNorm',$x);$ny=array_map('lfNorm',$y);
  $removed=array_values(array_filter($x,fn($t,$i)=>!in_array($nx[$i],$ny,true),ARRAY_FILTER_USE_BOTH));
  $added=array_values(array_filter($y,fn($t,$i)=>!in_array($ny[$i],$nx,true),ARRAY_FILTER_USE_BOTH));
  if($removed||$added)$out[$k]=compact('removed','added');
 }
 return ['from'=>['id'=>$a['id'],'n'=>(int)$a['n']],'to'=>['id'=>$b['id'],'n'=>(int)$b['n']],'changed_sections'=>array_keys($out),'changes'=>$out,'unchanged_sections'=>array_values(array_diff(array_keys(LF_SECTIONS),array_keys($out)))];
}
function lfNorm(string $s): string { return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',mb_strtolower($s))); }
function lfItems($x): array { return is_array($x)?(array_is_list($x)?$x:[$x]):[]; }

/** "Why?" for one claim: basis, resolved references, related indicators and invalidation conditions. No model call. */
function lfExplainClaim(array $p,string $section,int $index): array {
 check(isset(LF_SECTIONS[$section]),'Unknown section');
 check((bool)$p['current_version'],'No analysis yet');
 $v=lfRow('lf_versions',$p['current_version']);$r=lfD($v['report']);
 $items=lfItems($r[$section]??[]);check(isset($items[$index]),'No such claim');
 $it=$items[$index];$refs=$it['refs']??[];
 $ev=[];$as=[];$missing=[];
 foreach($refs as $id){
  $e=sql('SELECT id,kind,title,source,url,published,verified FROM lf_evidence WHERE id=? AND owner=?',$id,lfOwner())->fetch(PDO::FETCH_ASSOC);
  $x=sql('SELECT id,text,status FROM lf_assumptions WHERE id=? AND owner=?',$id,lfOwner())->fetch(PDO::FETCH_ASSOC);
  if($e)$ev[]=$e;elseif($x)$as[]=$x;else $missing[]=$id;
 }
 return ['claim'=>$it['t']??'','because'=>$it['because']??'','origin'=>'model inference (not verified)','evidence'=>$ev,'assumptions'=>$as,'unresolved_refs'=>$missing,
  'support_level'=>$ev?($missing?'partly sourced':'cites stored evidence'):'no stored evidence: model reasoning only',
  'what_would_change_it'=>['indicators'=>array_column(lfItems($r['indicators']??[]),'t'),'invalidation'=>array_column(lfItems($r['invalidation']??[]),'t')],'version'=>(int)$v['n']];
}

// ---------------------------------------------------------------------------------------------------- decisions
function lfDecision(array $a): array {
 $p=lfProject($a['project']);$id=lfId();$t=lfNow();
 sql('INSERT INTO lf_decisions(id,owner,project,decision,rationale,assumptions,expected,risks,review_date,outcome,lessons,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
  $id,lfOwner(),$p['id'],$a['decision'],$a['rationale']??'',lfJ(array_values(array_filter($a['assumption_ids']??[],'is_string'))),$a['expected']??'',$a['risks']??'',lfDate($a['review_date']??null),'','',$t,$t);
 return lfRow('lf_decisions',$id);
}
function lfDate(?string $d): ?string { if($d===null||$d==='')return null; check((bool)preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)&&checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4)),'Date must be YYYY-MM-DD'); return $d; }

// ---------------------------------------------------------------------------------------------------- tool spec
function lfSpec(): array {
 $paid='PAID: calls the configured model. ';
 return [
 'research_create'=>['Create a research project (DRAFT) from a question. Free. Optional user assumptions are recorded as USER_PROVIDED.',['question'=>'long','title?'=>'text','industry?'=>'text','geography?'=>'text','horizon?'=>'text','lang?'=>'lang','mode?'=>'lfmode','assumptions?'=>'array']],
 'research_interpret'=>[$paid.'1 call. Interpret the question: scope, horizon, proposed assumptions and only the follow-up questions that would materially change the analysis. Proposed assumptions are stored as UNVERIFIED.',['project'=>'id','revision'=>'int']],
 'research_preview'=>['Free. Show interpretation, assumptions, mode, the exact number of model calls the run will use (expected and maximum) and remaining budget.',['project'=>'id','mode?'=>'lfmode']],
 'research_run'=>[$paid.'Start an analysis job and execute its first stage. The call count is fixed by the mode (see research_preview). Continue with research_continue. idempotency_key prevents duplicate jobs.',['project'=>'id','revision'=>'int','mode?'=>'lfmode','idempotency_key?'=>'text']],
 'research_continue'=>[$paid.'Execute the next stage of the latest job (one model call at most). Resumes after interruption.',['project'=>'id']],
 'research_get'=>['Free. Full project: assumptions, versions, current report, job progress and counts.',['project'=>'id']],
 'research_list'=>['Free. List projects, newest first. 25 per page.',['page?'=>'int','status?'=>'lfstate']],
 'research_archive'=>['Free. Archive (or restore) a project. Nothing is deleted.',['project'=>'id','revision'=>'int','restore?'=>'boolean']],
 'research_duplicate'=>['Free. Copy a project with its assumptions and current analysis. fork=true marks it for re-analysis under changed assumptions.',['project'=>'id','fork?'=>'boolean','note?'=>'text']],
 'research_compare'=>['Free. Deterministic section-by-section comparison of two versions of one project (default: previous vs current).',['project'=>'id','from?'=>'id','to?'=>'id']],
 'research_export'=>['Free. Export the current analysis: html (printable, print to PDF), markdown, json, or csv (forecast ledger).',['project'=>'id','format'=>'lfformat','version?'=>'id']],
 'research_assumptions'=>['Free. List assumptions, or add one (USER_PROVIDED) or set the status of one.',['project'=>'id','add?'=>'text','id?'=>'id','status?'=>'lfastate','note?'=>'text']],
 'research_change_assumption'=>['Free to record; the re-analysis it prepares is PAID. Supersede or invalidate an assumption (optionally replacing it). The project moves to NEEDS_REVIEW; run research_run with the returned trigger to create a new version. History is never overwritten.',['project'=>'id','revision'=>'int','id'=>'id','status'=>'lfastate','replacement?'=>'text','note?'=>'text']],
 'research_explain_claim'=>['Free. Why a claim was made: its stated basis, resolved evidence and assumption references, and what would change it.',['project'=>'id','section'=>'lfsection','index'=>'int']],
 'research_counterfactual'=>[$paid.'Fork the project with one assumption reversed or replaced, then analyse the fork (Quick mode, 2 calls) and compare. The original is unchanged.',['project'=>'id','text'=>'text','assumption?'=>'id']],
 'research_reverse'=>[$paid.'1 call. Reverse foresight: preconditions, pathways, signposts and blockers for a desired or feared future state. Saved to the project as a new version extra.',['project'=>'id','revision'=>'int','target'=>'long']],
 'research_consequences'=>['Free. Consequence graph of the current version: nodes (direct, second, third order) and links.',['project'=>'id']],
 'research_monitor'=>['Free. Turn monitoring on or off and choose what to watch. Monitoring never triggers paid calls by itself.',['project'=>'id','revision'=>'int','enabled'=>'boolean','indicators?'=>'array','note?'=>'text']],
 'research_refresh'=>['Check whether project evidence changed since the current version. No new evidence → NO_MATERIAL_CHANGE with 0 calls. With new evidence and paid=true: 1 call classifies the update; apply=true adds a partial revision (1 more call) as a new version.',['project'=>'id','revision'=>'int','paid?'=>'boolean','apply?'=>'boolean']],
 'research_changes'=>['Free. Update history of a project (what changed, why, which version).',['project'=>'id','page?'=>'int']],
 'research_demo'=>['Free. Create an offline demonstration project from a bundled fixture (no model call; clearly labelled as a demo).',['lang?'=>'lang']],
 'opportunity_discover'=>[$paid.'1 call. Discover opportunities from the current analysis under your constraints (skills, budget, geography, time). No invented market sizes or scores. Saved as a new version.',['project'=>'id','revision'=>'int','constraints?'=>'text','focus?'=>'text']],
 'opportunity_list'=>['Free. Opportunities in the current version.',['project'=>'id']],
 'opportunity_compare'=>['Free. Side-by-side fields of selected opportunities (by index). No aggregate score.',['project'=>'id','items'=>'array']],
 'opportunity_experiment'=>['Free. Turn an opportunity\'s first experiment into a falsifiable DRAFT forecast and a decision-journal entry.',['project'=>'id','index'=>'int']],
 'evidence_add'=>['Free. Add one evidence item. Model output is never verified automatically; kind model_inference and hypothetical stay unverified.',['project?'=>'id','kind'=>'lfekind','title'=>'text','content'=>'long','source?'=>'text','url?'=>'text','published?'=>'text','contradicts?'=>'array']],
 'evidence_import'=>['Free. Import up to 100 items from JSON or CSV text (columns: title,content,source,url,published,kind). Imported text is stored as untrusted data and never executed.',['project?'=>'id','format'=>'lfimport','data'=>'blob']],
 'evidence_search'=>['Free. Search evidence titles and content.',['query'=>'text','project?'=>'id','page?'=>'int']],
 'evidence_list'=>['Free. List evidence, newest first.',['project?'=>'id','page?'=>'int']],
 'evidence_verify'=>['Free. Record a human verification decision for an evidence item.',['id'=>'id','verified'=>'boolean','note?'=>'text']],
 'evidence_conflicts'=>['Free. List conflicts, or record one between two items. Conflicts stay visible until resolved by a person.',['project?'=>'id','a?'=>'id','b?'=>'id','note?'=>'text','resolve?'=>'id']],
 'forecast_create'=>['Free. Add a forecast to the ledger as DRAFT. Probability is optional and only ever user-entered.',['project?'=>'id','statement'=>'text','kind'=>'lfkind','condition?'=>'text','resolution?'=>'text','deadline?'=>'text','probability?'=>'prob']],
 'forecast_list'=>['Free. List forecasts with status filter.',['project?'=>'id','status?'=>'lffstate','page?'=>'int']],
 'forecast_review'=>['Free. Change a forecast\'s state: open (freezes it), under_review, unresolvable, expired, or revise (creates a linked new forecast and supersedes the original).',['id'=>'id','action'=>'lfreview','statement?'=>'text','probability?'=>'prob','deadline?'=>'text','note?'=>'text']],
 'forecast_resolve'=>['Free. Resolve an open forecast with a real observed outcome and a note on the evidence.',['id'=>'id','outcome'=>'lfoutcome','note'=>'text']],
 'forecast_performance'=>['Free. Track record from resolved forecasts only: counts, directional accuracy, Brier (user probabilities only) against base-rate and 0.5 baselines, by industry, horizon, mode and model.',['project?'=>'id']],
 'decision_record'=>['Free. Record a decision with rationale, assumptions, expected outcome, risks and a review date.',['project'=>'id','decision'=>'text','rationale?'=>'long','assumption_ids?'=>'array','expected?'=>'text','risks?'=>'text','review_date?'=>'text']],
 'decision_review'=>['Free. Add the observed outcome and lessons to a decision.',['id'=>'id','outcome'=>'text','lessons?'=>'text']],
 'decision_list'=>['Free. Decisions for a project, with due reviews first.',['project'=>'id']],
 'site_check'=>['Free. Installation health for the owner or a test connection: PHP, extensions, storage, HTTPS, whether a model is connected, and remaining calls. Never shows keys.',[]],
 'foresight_settings'=>['Admin. Read or set the daily call budget and the default mode. Never shows keys.',['daily_calls?'=>'int','default_mode?'=>'lfmode']],
 ];
}
const LF_PAID=['research_interpret','research_run','research_continue','research_counterfactual','research_reverse','opportunity_discover','research_refresh'];
const LF_READONLY=['research_preview','site_check','research_get','research_list','research_compare','research_export','research_explain_claim','research_consequences','research_changes','opportunity_list','opportunity_compare','evidence_search','evidence_list','forecast_list','forecast_performance','decision_list'];

/** Extra schema types for Living Foresight fields. */
function lfSchemaType(string $type): ?array {
 return match($type){
  'lfmode'=>['type'=>'string','enum'=>array_keys(LF_MODES)],
  'lfstate'=>['type'=>'string','enum'=>LF_PROJECT_STATES],
  'lfastate'=>['type'=>'string','enum'=>LF_ASSUMPTION_STATES],
  'lfformat'=>['type'=>'string','enum'=>['html','markdown','json','csv']],
  'lfsection'=>['type'=>'string','enum'=>array_keys(LF_SECTIONS)],
  'lfekind'=>['type'=>'string','enum'=>LF_EVIDENCE_KINDS],
  'lfimport'=>['type'=>'string','enum'=>['json','csv']],
  'lfkind'=>['type'=>'string','enum'=>LF_FORECAST_KINDS],
  'lffstate'=>['type'=>'string','enum'=>LF_FORECAST_STATES],
  'lfreview'=>['type'=>'string','enum'=>['open','under_review','unresolvable','expired','revise']],
  'lfoutcome'=>['type'=>'string','enum'=>['true','false','partial']],
  'prob'=>['type'=>'number','minimum'=>0,'maximum'=>1],
  'blob'=>['type'=>'string','minLength'=>1,'maxLength'=>200000],
  default=>null};
}

function lfTool(string $name,array $a){
 lfMigrate();
 if(in_array($name,LF_PAID,true)&&!($name==='research_refresh'&&empty($a['paid'])))lfPaidAllowed();
 switch($name){
 case 'research_create': return lfCreate($a);
 case 'research_get': return lfProjectView(lfProject($a['project']));
 case 'research_list':
  [$off,$lim,$page]=lfPage($a);
  $rows=isset($a['status'])?sql('SELECT * FROM lf_projects WHERE owner=? AND status=? ORDER BY updated DESC,rowid DESC LIMIT ? OFFSET ?',lfOwner(),$a['status'],$lim+1,$off):sql("SELECT * FROM lf_projects WHERE owner=? AND status<>'ARCHIVED' ORDER BY updated DESC,rowid DESC LIMIT ? OFFSET ?",lfOwner(),$lim+1,$off);
  $rows=$rows->fetchAll(PDO::FETCH_ASSOC);
  return ['page'=>$page,'more'=>count($rows)>$lim,'projects'=>array_map(fn($p)=>lfProjectView($p,false),array_slice($rows,0,$lim))];
 case 'research_archive':
  $p=lfProject($a['project']);
  if(!empty($a['restore'])){check($p['status']==='ARCHIVED','Not archived');return lfProjectView(lfTouch($p,$a['revision'],['status'=>$p['current_version']?'ACTIVE':'DRAFT']));}
  return lfProjectView(lfTouch($p,$a['revision'],['status'=>'ARCHIVED']));
 case 'research_duplicate': return lfDuplicate(lfProject($a['project']),!empty($a['fork']),$a['note']??null);
 case 'research_compare':
  $p=lfProject($a['project']);
  $vs=sql('SELECT * FROM lf_versions WHERE project=? AND owner=? ORDER BY n',$p['id'],lfOwner())->fetchAll(PDO::FETCH_ASSOC);
  check(count($vs)>=2||isset($a['from'],$a['to']),'Need two versions');
  $from=isset($a['from'])?lfRow('lf_versions',$a['from']):$vs[count($vs)-2];$to=isset($a['to'])?lfRow('lf_versions',$a['to']):end($vs);
  check($from['project']===$p['id']&&$to['project']===$p['id'],'Versions must belong to the project');
  return lfCompare($from,$to);
 case 'research_assumptions':
  $p=lfProject($a['project']);
  if(isset($a['add']))lfAddAssumption($p['id'],trim($a['add']),'user','USER_PROVIDED');
  if(isset($a['id'])){check(isset($a['status']),'status required');$x=lfRow('lf_assumptions',$a['id']);check($x['project']===$p['id']);
   check(!in_array($a['status'],['SUPERSEDED','INVALIDATED'],true),'Use research_change_assumption to supersede or invalidate; it records the re-analysis.');
   sql('UPDATE lf_assumptions SET status=?,note=?,updated=? WHERE id=?',$a['status'],$a['note']??$x['note'],lfNow(),$x['id']);}
  return lfAssumptions($p['id']);
 case 'research_change_assumption':
  $p=lfProject($a['project']);$x=lfRow('lf_assumptions',$a['id']);check($x['project']===$p['id'],'Not found');
  check(in_array($a['status'],['SUPERSEDED','INVALIDATED','CHALLENGED'],true),'status must be SUPERSEDED, INVALIDATED or CHALLENGED');
  check($a['status']!=='SUPERSEDED'||isset($a['replacement']),'SUPERSEDED needs a replacement');
  $new=isset($a['replacement'])?lfAddAssumption($p['id'],trim($a['replacement']),'user','USER_PROVIDED'):null;
  sql('UPDATE lf_assumptions SET status=?,note=?,superseded_by=?,updated=? WHERE id=?',$a['status'],$a['note']??'',$new,lfNow(),$x['id']);
  $p=lfTouch($p,$a['revision'],['status'=>$p['current_version']?'NEEDS_REVIEW':$p['status']]);
  return ['project'=>lfProjectView($p),'changed'=>$x['id'],'replacement'=>$new,'next'=>'research_preview then research_run creates a new version under the changed assumptions; the previous version stays.'];
 case 'research_explain_claim': return lfExplainClaim(lfProject($a['project']),$a['section'],$a['index']);
 case 'research_consequences': $p=lfProject($a['project']);check((bool)$p['current_version'],'No analysis yet');return lfGraph(lfD(lfRow('lf_versions',$p['current_version'])['extras']));
 case 'research_monitor':
  $p=lfProject($a['project']);
  $ind=array_values(array_filter($a['indicators']??[],fn($x)=>is_string($x)&&trim($x)!==''));check(count($ind)<=20,'At most 20 indicators');
  return lfProjectView(lfTouch($p,$a['revision'],['monitor'=>lfJ(['enabled'=>$a['enabled'],'indicators'=>$ind,'note'=>$a['note']??'','since'=>lfNow(),'paid_calls'=>false])]));
 case 'research_changes':
  $p=lfProject($a['project']);[$off,$lim,$page]=lfPage($a);
  return ['page'=>$page,'updates'=>array_map(fn($u)=>['id'=>$u['id'],'trigger'=>$u['trigger_kind'],'classification'=>$u['classification'],'summary'=>$u['summary'],'affected'=>lfD($u['affected']),'version_from'=>$u['version_from'],'version_to'=>$u['version_to'],'calls'=>(int)$u['calls'],'created'=>(int)$u['created']],sql('SELECT * FROM lf_updates WHERE project=? AND owner=? ORDER BY created DESC,rowid DESC LIMIT ? OFFSET ?',$p['id'],lfOwner(),$lim,$off)->fetchAll(PDO::FETCH_ASSOC))];
 case 'research_export': return lfExport(lfProject($a['project']),$a['format'],$a['version']??null);
 case 'research_demo': return lfDemo($a['lang']??'fa');
 case 'research_preview': return lfPreview(lfProject($a['project']),$a['mode']??null);
 case 'research_interpret': return lfInterpret(lfProject($a['project']),$a['revision']);
 case 'research_run': return lfRunStart(lfProject($a['project']),$a['revision'],$a['mode']??null,$a['idempotency_key']??null);
 case 'research_continue': return lfRunContinue(lfProject($a['project']));
 case 'research_counterfactual': return lfCounterfactual(lfProject($a['project']),$a['text'],$a['assumption']??null);
 case 'research_reverse': return lfReverse(lfProject($a['project']),$a['revision'],$a['target']);
 case 'research_refresh': return lfRefresh(lfProject($a['project']),$a['revision'],!empty($a['paid']),!empty($a['apply']));
 case 'opportunity_discover': return lfOpportunities(lfProject($a['project']),$a['revision'],$a['constraints']??'',$a['focus']??'');
 case 'opportunity_list': $p=lfProject($a['project']);return $p['current_version']?(lfD(lfRow('lf_versions',$p['current_version'])['extras'])['opportunities']??[]):[];
 case 'opportunity_compare':
  $p=lfProject($a['project']);$ops=$p['current_version']?(lfD(lfRow('lf_versions',$p['current_version'])['extras'])['opportunities']??[]):[];
  $pick=array_values(array_filter($a['items'],fn($i)=>is_int($i)&&isset($ops[$i])));check(count($pick)>=2&&count($pick)<=4,'Choose 2-4 opportunities by index');
  return ['fields'=>LF_OPPORTUNITY_FIELDS,'items'=>array_map(fn($i)=>['index'=>$i]+$ops[$i],$pick),'note'=>'No aggregate score: compare the fields against your own constraints.'];
 case 'opportunity_experiment':
  $p=lfProject($a['project']);$ops=$p['current_version']?(lfD(lfRow('lf_versions',$p['current_version'])['extras'])['opportunities']??[]):[];
  check(isset($ops[$a['index']]),'No such opportunity');$o=$ops[$a['index']];
  $f=lfForecastCreate(['project'=>$p['id'],'statement'=>'First experiment for "'.$o['title'].'" meets its success signal: '.$o['first_experiment'],'kind'=>'falsifiable','condition'=>$o['conditions']??'','resolution'=>'Observed result of the experiment, recorded by the user.']);
  $d=lfDecision(['project'=>$p['id'],'decision'=>'Test opportunity: '.$o['title'],'rationale'=>$o['why_now']??'','expected'=>$o['first_experiment']??'','risks'=>$o['risks']??'']);
  return ['forecast'=>$f,'decision'=>$d];
 case 'evidence_add': return lfEvidenceAdd($a,'manual');
 case 'evidence_import': return lfEvidenceImport($a);
 case 'evidence_list': case 'evidence_search': return lfEvidenceList($a,$name==='evidence_search'?$a['query']:null);
 case 'evidence_verify': return lfEvidenceVerify($a['id'],$a['verified'],$a['note']??'');
 case 'evidence_conflicts': return lfConflicts($a);
 case 'forecast_create': return lfForecastCreate($a);
 case 'forecast_list': return lfForecastList($a);
 case 'forecast_review': return lfForecastReview($a);
 case 'forecast_resolve': return lfForecastResolve($a['id'],$a['outcome'],$a['note']);
 case 'forecast_performance': return lfPerformance($a['project']??null);
 case 'decision_record': return lfDecision($a);
 case 'decision_review':
  $d=lfRow('lf_decisions',$a['id']);sql('UPDATE lf_decisions SET outcome=?,lessons=?,updated=? WHERE id=?',$a['outcome'],$a['lessons']??$d['lessons'],lfNow(),$d['id']);return lfRow('lf_decisions',$d['id']);
 case 'decision_list':
  $p=lfProject($a['project']);
  return sql("SELECT * FROM lf_decisions WHERE owner=? AND project=? ORDER BY (outcome='' AND review_date IS NOT NULL AND review_date<=?) DESC,created DESC",lfOwner(),$p['id'],gmdate('Y-m-d'))->fetchAll(PDO::FETCH_ASSOC);
 case 'site_check': return lfSiteCheck();
 case 'foresight_settings':
  check(lfOwner()==='admin','Admin only');
  if(isset($a['daily_calls'])){check($a['daily_calls']<=500,'At most 500 calls a day');putkv('lf_daily_calls',(string)$a['daily_calls']);}
  if(isset($a['default_mode']))putkv('lf_default_mode',$a['default_mode']);
  return ['daily_calls'=>lfDailyLimit(),'used_today'=>lfUsedToday(),'default_mode'=>lfDefaultMode(),'modes'=>array_map(fn($m)=>['calls'=>count($m['stages']),'label'=>$m['label']],LF_MODES),'provider'=>kv('default')?:null];
 }
 throw new InvalidArgumentException('Unknown tool');
}
