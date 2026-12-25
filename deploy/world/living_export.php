<?php
// Exports (printable HTML / Markdown / JSON / CSV) and the offline demonstration project. No model calls.
declare(strict_types=1);

function lfLabel(string $pair,string $lang): string { $x=explode('|',$pair); return $lang==='fa'?($x[1]??$x[0]):$x[0]; }

function lfExport(array $p,string $format,?string $vid): array {
 $v=$vid?lfRow('lf_versions',$vid):($p['current_version']?lfRow('lf_versions',$p['current_version']):null);
 if($v)check($v['project']===$p['id'],'Version not in project');
 $view=lfProjectView($p);$report=$v?lfD($v['report']):null;$extras=$v?lfD($v['extras']):[];
 $fc=sql('SELECT * FROM lf_forecasts WHERE owner=? AND project=? ORDER BY created',lfOwner(),$p['id'])->fetchAll(PDO::FETCH_ASSOC);
 $name='open-world-'.substr($p['id'],0,8).($v?'-v'.$v['n']:'');
 if($format==='json')return ['filename'=>"$name.json",'mime'=>'application/json','content'=>json_encode(['exported'=>gmdate('c'),'generator'=>'Open World '.LF_VERSION,'project'=>array_diff_key($view,['report'=>1,'job'=>1]),'version'=>$v?lfVersionView($v):null,'forecasts'=>array_map('lfForecastView',$fc),'evidence'=>lfEvidenceList(['project'=>$p['id']],null)['evidence']],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)];
 if($format==='csv'){
  $rows=[['id','status','kind','statement','condition','resolution','deadline','probability','probability_source','outcome','resolution_note','frozen_hash','revises','created']];
  foreach($fc as $r)$rows[]=[$r['id'],$r['status'],$r['kind'],$r['statement'],$r['condition_text'],$r['resolution'],$r['deadline'],$r['probability'],$r['probability_source'],$r['outcome'],$r['resolution_note'],$r['frozen_hash'],$r['revises'],gmdate('c',(int)$r['created'])];
  $csv=implode("\r\n",array_map(fn($row)=>implode(',',array_map(fn($c)=>'"'.str_replace('"','""',lfCsvSafe((string)$c)).'"',$row)),$rows))."\r\n";
  return ['filename'=>"$name-forecasts.csv",'mime'=>'text/csv','content'=>"\u{FEFF}".$csv];
 }
 $md=lfMarkdown($p,$v,$report,$extras,$fc);
 if($format==='markdown')return ['filename'=>"$name.md",'mime'=>'text/markdown','content'=>$md];
 return ['filename'=>"$name.html",'mime'=>'text/html','content'=>lfHtml($p,$md)];
}
/** Neutralise spreadsheet formula injection in CSV cells. */
function lfCsvSafe(string $s): string { return preg_match('/^[=+\-@\t\r]/',$s)?"'".$s:$s; }

function lfMarkdown(array $p,?array $v,?array $r,array $extras,array $fc): string {
 $L=$p['lang'];$fa=$L==='fa';$o=[];
 $o[]='# '.$p['title'];$o[]='';
 $o[]=($fa?'**پرسش:** ':'**Question:** ').$p['question'];
 $o[]=($fa?'**نسخه:** ':'**Version:** ').($v?$v['n'].' · '.gmdate('Y-m-d',(int)$v['created']).' · '.$v['mode']:'—').'  ';
 $o[]=$fa?'> این گزارش سناریویی شرطی است، نه پیش‌بینی تأییدشده. ادعاها استنتاج مدل‌اند مگر آنکه به شواهد ثبت‌شده ارجاع دهند.':'> A conditional analysis, not a verified forecast. Claims are model inference unless they cite stored evidence.';
 $o[]='';
 $as=lfAssumptions($p['id']);
 if($as){$o[]='## '.($fa?'فرضیات':'Assumptions');foreach($as as $x)$o[]='- ['.$x['status'].'] '.$x['text'];$o[]='';}
 if($r){
  foreach(LF_SECTIONS as $k=>$title){
   $o[]='## '.lfLabel($title,$L);
   foreach(lfItems($r[$k]??[]) as $it){$o[]='- '.$it['t'].(lfBecause($it['because'])!==''?' _('.($fa?'زیرا ':'because ').lfBecause($it['because']).')_':'').($it['refs']?' ['.implode(', ',array_map(fn($x)=>substr($x,0,6),$it['refs'])).']':'').(!empty($it['unsupported'])?($fa?' (ارجاع نامرتبط برداشته شد)':' (unsupported citation removed)'):'');}
   $o[]='';
  }
 }else{$o[]=$fa?'_هنوز تحلیلی اجرا نشده است._':'_No analysis has been run yet._';$o[]='';}
 if(!empty($extras['value_migration'])){$o[]='## '.($fa?'جابه‌جایی ارزش':'Value migration');foreach($extras['value_migration'] as $x)$o[]='- '.$x['from'].' → '.$x['to'].': '.$x['why'];$o[]='';}
 if(!empty($extras['opportunities'])){$o[]='## '.($fa?'فرصت‌ها (جزئیات)':'Opportunities (detail)');foreach($extras['opportunities'] as $x){$o[]='### '.$x['title'];foreach(LF_OPPORTUNITY_FIELDS as $f)if($f!=='title'&&$x[$f]!=='')$o[]='- **'.$f.':** '.$x[$f];$o[]='';}}
 if(!empty($extras['reverse'])){$x=$extras['reverse'];$o[]='## '.($fa?'آینده‌نگاری معکوس: ':'Reverse foresight: ').$x['target'];foreach(['preconditions','blockers'] as $k)foreach((array)($x[$k]??[]) as $i)$o[]='- '.$k.': '.(is_array($i)?($i['t']??''):$i);foreach((array)($x['signposts']??[]) as $i)$o[]='- signpost: '.(is_array($i)?($i['signal']??''):$i);$o[]='';}
 if($fc){$o[]='## '.($fa?'دفتر پیش‌بینی':'Forecast ledger');foreach($fc as $f)$o[]='- ['.$f['status'].'] '.$f['statement'].($f['deadline']?' ('.$f['deadline'].')':'').($f['probability']!==null?' p='.$f['probability'].' (user)':'');$o[]='';}
 $ev=lfProjectEvidence($p['id'],200);
 if($ev){$o[]='## '.($fa?'شواهد':'Evidence');foreach($ev as $e)$o[]='- ['.substr($e['id'],0,6).'] '.$e['title'].' — '.($e['source']?:'?').($e['published']?' ('.$e['published'].')':'').($e['verified']?' ✓':' (unverified)');$o[]='';}
 if($v){$u=lfD($v['usage']);$o[]='---';$o[]=($fa?'مصرف مدل: ':'Model usage: ').($u['calls']??0).' calls'.(isset($u['est_tokens'])?', ~'.$u['est_tokens'].' tokens (estimated)':'').(isset($u['model'])?', '.$u['model']:'');}
 return implode("\n",$o)."\n";
}

/** Minimal, safe Markdown → HTML for the printable export (everything escaped first). */
function lfHtml(array $p,string $md): string {
 $fa=$p['lang']==='fa';$h=[];$inList=false;
 foreach(explode("\n",$md) as $line){
  $e=htmlspecialchars($line,ENT_QUOTES,'UTF-8');
  $e=preg_replace('/\*\*(.+?)\*\*/u','<strong>$1</strong>',$e);$e=preg_replace('/(?<!\w)_(.+?)_(?!\w)/u','<em>$1</em>',$e);
  $isLi=str_starts_with($line,'- ');
  if($isLi&&!$inList){$h[]='<ul>';$inList=true;}if(!$isLi&&$inList){$h[]='</ul>';$inList=false;}
  if(str_starts_with($line,'### '))$h[]='<h3>'.substr($e,4).'</h3>';
  elseif(str_starts_with($line,'## '))$h[]='<h2>'.substr($e,3).'</h2>';
  elseif(str_starts_with($line,'# '))$h[]='<h1>'.substr($e,2).'</h1>';
  elseif(str_starts_with($line,'&gt; '))$h[]='<p class="note">'.substr($e,5).'</p>';
  elseif($isLi)$h[]='<li>'.substr($e,2).'</li>';
  elseif($line==='---')$h[]='<hr>';
  elseif(trim($line)!=='')$h[]='<p>'.$e.'</p>';
 }
 if($inList)$h[]='</ul>';
 return '<!doctype html><html lang="'.($fa?'fa':'en').'" dir="'.($fa?'rtl':'ltr').'"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.htmlspecialchars($p['title'],ENT_QUOTES).'</title>'
  .'<style>body{font:15px/1.8 Tahoma,Arial,sans-serif;max-width:820px;margin:24px auto;padding:0 18px;color:#14232a}h1{font-size:24px}h2{font-size:18px;border-bottom:1px solid #ccd;padding-bottom:4px;margin-top:26px;break-after:avoid}h3{font-size:15px}.note{background:#fff6e0;padding:8px 12px;border-radius:6px}li{margin:4px 0}em{color:#506068}@media print{body{margin:0;max-width:none}a{color:inherit}}</style>'
  .implode("\n",$h).'</html>';
}

/** Offline demonstration: a fixture analysis stored as version 1. Clearly labelled; no model call. */
function lfDemo(string $lang): array {
 $f=json_decode(file_get_contents(__DIR__.'/living_demo.json'),true);$d=$f[$lang]??$f['fa'];
 $p=lfCreate(['question'=>$d['question'],'title'=>$d['title'],'industry'=>$d['industry'],'geography'=>$d['geography'],'horizon'=>$d['horizon'],'lang'=>$lang,'mode'=>'standard','assumptions'=>$d['assumptions']]);
 $alias=[];foreach(lfAssumptions($p['id']) as $i=>$x)$alias['A'.($i+1)]=$x['id'];
 foreach($d['evidence'] as $i=>$e){$id=lfEvidenceInsert($p['id'],$e,'demo');$alias['E'.($i+1)]=$id;}
 [$report]=lfParseReport($d['report'],$alias);check($report!==null,'Demo fixture is invalid');
 [$extras]=lfParseExtras($d['extras']);$extras['demo']=true;$extras['critique_trace']=[];
 $vid=lfId();$row=lfProject($p['id']);
 sql('INSERT INTO lf_versions(id,project,owner,n,trigger_kind,note,mode,based_on,report,extras,evidence_hash,assumption_ids,usage,created) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
  $vid,$p['id'],lfOwner(),1,'demo',$lang==='fa'?'نمونهٔ آفلاین (بدون فراخوانی مدل؛ متن نمونه است، نه تحلیل واقعی)':'Offline demo (no model call; sample text, not a real analysis)','standard',null,lfJ($report),lfJ($extras),lfEvidenceHash($p['id']),lfJ(array_column(lfAssumptions($p['id']),'id')),lfJ(['calls'=>0,'model'=>'demo fixture']),lfNow());
 foreach($extras['forecasts'] as $x)lfForecastInsert($row,$vid,$x,'demo fixture','standard');
 sql("UPDATE lf_projects SET current_version=?,status='ACTIVE',title=?,revision=revision+1 WHERE id=?",$vid,'[DEMO] '.$d['title'],$p['id']);
 return lfProjectView(lfProject($p['id']));
}
