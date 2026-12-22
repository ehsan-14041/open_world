<?php
// Evidence registry. Imported or fetched text is untrusted data: it is stored as text, shown escaped, sent to models
// only inside DATA blocks, and never executed or followed. Model output is never marked verified; only a person can.
declare(strict_types=1);

const LF_EVIDENCE_KINDS=['observation','official','research','news','expert','user','model_inference','hypothetical'];

/** External adapters. Endpoints and response formats of the named services are NOT known to this codebase, so they
 *  are not guessed: each adapter stays "not configured" until an administrator sets a base URL, and it then expects
 *  the documented generic feed format {"items":[{"title","content","url","published","source"}]}. Tests use a mock. */
const LF_ADAPTERS=[
 'data_scout'=>['label'=>'Data Scout','status'=>'unverified: endpoint and format unknown'],
 'atlascore'=>['label'=>'AtlasCore','status'=>'unverified: endpoint and format unknown'],
 'dashnews'=>['label'=>'DashNews','status'=>'unverified: endpoint and format unknown'],
 'json_feed'=>['label'=>'Generic JSON feed','status'=>'generic format; works with any endpoint that returns it'],
];

function lfClean(string $s,int $max): string {
 $s=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',$s)??'';   // strip control characters; keep text as text
 return mb_substr(trim($s),0,$max);
}

function lfEvidenceInsert(?string $project,array $e,string $adapter): string {
 $kind=in_array($e['kind']??'',LF_EVIDENCE_KINDS,true)?$e['kind']:'news';
 $title=lfClean((string)($e['title']??''),300);$content=lfClean((string)($e['content']??''),20000);
 check($title!==''&&$content!=='','Evidence needs a title and content.');
 $url=lfClean((string)($e['url']??''),600);
 check($url===''||preg_match('#^https?://#i',$url),'URL must start with http:// or https://');
 $pub=lfClean((string)($e['published']??''),25);
 check($pub===''||preg_match('/^\d{4}(-\d{2}(-\d{2})?)?/',$pub),'published must be a date like 2026-12-01');
 if($project!==null)check((int)sql('SELECT COUNT(*) FROM lf_evidence WHERE owner=? AND project=?',lfOwner(),$project)->fetchColumn()<500,'Evidence limit for this project');
 $hash=hash('sha256',$title."\n".$content."\n".$url);
 $dup=sql('SELECT id FROM lf_evidence WHERE owner=? AND COALESCE(project,"")=? AND hash=?',lfOwner(),$project??'',$hash)->fetchColumn();
 if($dup)return $dup;   // identical item already stored: no duplicate
 $id=lfId();
 sql('INSERT INTO lf_evidence(id,owner,project,kind,title,content,source,url,published,retrieved,adapter,hash,verified,verified_note,created) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
  $id,lfOwner(),$project,$kind,$title,$content,lfClean((string)($e['source']??''),300),$url,$pub,gmdate('c'),$adapter,$hash,0,'',lfNow());
 return $id;
}

function lfEvidenceView(array $r): array {
 return ['id'=>$r['id'],'project'=>$r['project'],'kind'=>$r['kind'],'title'=>$r['title'],'content'=>$r['content'],'source'=>$r['source'],'url'=>$r['url'],'published'=>$r['published'],'retrieved'=>$r['retrieved'],
  'adapter'=>$r['adapter'],'verified'=>(bool)$r['verified'],'verified_note'=>$r['verified_note'],'trust'=>$r['verified']?'verified by a person':'unverified','created'=>(int)$r['created']];
}

function lfEvidenceAdd(array $a,string $adapter): array {
 $project=isset($a['project'])?lfProject($a['project'])['id']:null;
 $id=lfEvidenceInsert($project,$a,$adapter);
 foreach(($a['contradicts']??[]) as $other)if(is_string($other)){lfRow('lf_evidence',$other);lfConflictInsert($project,$id,$other,'user','');}
 return lfEvidenceView(lfRow('lf_evidence',$id));
}

function lfEvidenceImport(array $a): array {
 $project=isset($a['project'])?lfProject($a['project'])['id']:null;
 $items=[];
 if($a['format']==='json'){
  $j=json_decode($a['data'],true);check(is_array($j),'Invalid JSON');
  $items=array_is_list($j)?$j:($j['items']??[]);check(is_array($items),'Expected a list or {"items":[...]}');
 }else{
  $lines=preg_split('/\r\n|\n|\r/',trim($a['data']));$head=str_getcsv(array_shift($lines),',','"','\\');
  $head=array_map(fn($h)=>strtolower(trim($h)),$head);check(in_array('title',$head,true)&&in_array('content',$head,true),'CSV needs title and content columns');
  foreach($lines as $l){if(trim($l)==='')continue;$row=str_getcsv($l,',','"','\\');$items[]=array_combine($head,array_pad(array_slice($row,0,count($head)),count($head),''));}
 }
 check(count($items)<=100,'At most 100 items per import');
 $ok=[];$errors=[];
 foreach($items as $i=>$e){
  if(!is_array($e)){$errors[]=['row'=>$i,'error'=>'not an object'];continue;}
  try{$ok[]=lfEvidenceInsert($project,$e,'import_'.$a['format']);}catch(InvalidArgumentException $x){$errors[]=['row'=>$i,'error'=>$x->getMessage()];}
 }
 return ['imported'=>count(array_unique($ok)),'ids'=>array_values(array_unique($ok)),'errors'=>$errors,'note'=>'Imported text is stored as unverified, untrusted data.'];
}

/** Fetch from a configured adapter. $transport is injectable for tests; production uses curl with strict limits. */
function lfAdapterFetch(string $adapter,?string $project,?callable $transport=null): array {
 check(isset(LF_ADAPTERS[$adapter]),'Unknown adapter');
 check(lfOwner()==='admin','Admin only');
 $url=kv('lf_adapter_'.$adapter);
 check($url!=='','Adapter '.LF_ADAPTERS[$adapter]['label'].' is not configured. Its endpoint is not known to Open World; set it only from the provider\'s documentation.');
 check((bool)preg_match('#^https://#i',$url),'Adapter URL must use https');
 $raw=$transport?$transport($url):lfHttpGet($url);
 $j=json_decode((string)$raw,true);check(is_array($j)&&is_array($j['items']??null),'Adapter response is not in the generic feed format {"items":[...]}');
 return lfEvidenceImport(['project'=>$project,'format'=>'json','data'=>lfJ(['items'=>array_slice($j['items'],0,100)])]);
}
function lfHttpGet(string $url): string {
 check(function_exists('curl_init'),'Enable PHP curl');
 $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXFILESIZE=>2000000,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
 $r=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);
 check(is_string($r)&&$code===200,'Adapter request failed');
 return $r;
}

function lfProjectEvidence(string $project,int $limit): array {
 return sql('SELECT * FROM lf_evidence WHERE owner=? AND project=? ORDER BY verified DESC,created DESC,rowid DESC LIMIT ?',lfOwner(),$project,$limit)->fetchAll(PDO::FETCH_ASSOC);
}

function lfEvidenceList(array $a,?string $query): array {
 [$off,$lim,$page]=lfPage($a);$w='owner=?';$args=[lfOwner()];
 if(isset($a['project'])){lfProject($a['project']);$w.=' AND project=?';$args[]=$a['project'];}
 if($query!==null){$w.=' AND (title LIKE ? ESCAPE "\\" OR content LIKE ? ESCAPE "\\")';$q='%'.addcslashes($query,'%_\\').'%';$args[]=$q;$args[]=$q;}
 $rows=sql("SELECT * FROM lf_evidence WHERE $w ORDER BY created DESC,rowid DESC LIMIT ? OFFSET ?",...array_merge($args,[$lim+1,$off]))->fetchAll(PDO::FETCH_ASSOC);
 return ['page'=>$page,'more'=>count($rows)>$lim,'evidence'=>array_map('lfEvidenceView',array_slice($rows,0,$lim))];
}

function lfEvidenceVerify(string $id,bool $verified,string $note): array {
 $e=lfRow('lf_evidence',$id);
 check(!$verified||!in_array($e['kind'],['model_inference','hypothetical'],true),'Model inferences and hypotheticals cannot be marked verified; add the underlying source as its own item.');
 sql('UPDATE lf_evidence SET verified=?,verified_note=? WHERE id=?',$verified?1:0,$note,$id);
 return lfEvidenceView(lfRow('lf_evidence',$id));
}

function lfConflictInsert(?string $project,string $a,string $b,string $origin,string $note): string {
 check($a!==$b,'An item cannot conflict with itself');
 [$x,$y]=$a<$b?[$a,$b]:[$b,$a];
 $old=sql("SELECT id FROM lf_conflicts WHERE owner=? AND a=? AND b=? AND status='open'",lfOwner(),$x,$y)->fetchColumn();
 if($old)return $old;
 $id=lfId();sql('INSERT INTO lf_conflicts(id,owner,project,a,b,origin,note,status,created) VALUES (?,?,?,?,?,?,?,?,?)',$id,lfOwner(),$project,$x,$y,$origin,$note,'open',lfNow());
 return $id;
}

function lfConflicts(array $a): array {
 $project=isset($a['project'])?lfProject($a['project'])['id']:null;
 if(isset($a['a'],$a['b'])){lfRow('lf_evidence',$a['a']);lfRow('lf_evidence',$a['b']);lfConflictInsert($project,$a['a'],$a['b'],'user',$a['note']??'');}
 if(isset($a['resolve'])){$c=lfRow('lf_conflicts',$a['resolve']);sql("UPDATE lf_conflicts SET status='resolved',note=? WHERE id=?",trim(($c['note']?$c['note'].' — ':'').($a['note']??'resolved by user')),$c['id']);}
 $w='c.owner=?';$args=[lfOwner()];if($project){$w.=' AND c.project=?';$args[]=$project;}
 return array_map(fn($r)=>$r,sql("SELECT c.*,ea.title AS a_title,eb.title AS b_title FROM lf_conflicts c LEFT JOIN lf_evidence ea ON ea.id=c.a LEFT JOIN lf_evidence eb ON eb.id=c.b WHERE $w ORDER BY c.status='open' DESC,c.created DESC",...$args)->fetchAll(PDO::FETCH_ASSOC));
}
