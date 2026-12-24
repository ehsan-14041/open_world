<?php
// Temporary test connection: an isolated workspace, a short life and a hard cap on model calls.
const LF_TEST_HOURS=24;
const LF_TEST_CALLS=10;
const LF_TEST_TOOLS=['site_check','research_','opportunity_','evidence_','forecast_','decision_'];

function lfIsTester(string $o): bool { return str_starts_with($o,'tester-'); }
/** Owner for a hashed test token, or '' when it is unknown, revoked or expired. Each token gets its own empty workspace. */
function lfTesterOwner(string $hash): string {
 $k=kv('test');
 return $k!==''&&hash_equals($k,$hash)&&(int)kv('test_until')>time()?'tester-'.substr($hash,0,16):'';
}
function lfAllowedTools(string $owner): array {
 $all=toolspec();if(!lfIsTester($owner))return $all;
 return array_filter($all,function($n){foreach(LF_TEST_TOOLS as $x)if($n===$x||(str_ends_with($x,'_')&&str_starts_with($n,$x)))return true;return false;},ARRAY_FILTER_USE_KEY);
}
function lfTesterUsed(): int { return (int)sql('SELECT COUNT(*) FROM lf_calls WHERE owner=?',lfOwner())->fetchColumn(); }
/** Failed calls count too: the provider may still bill them. */
function lfTesterBudget(): void { if(lfIsTester(lfOwner()))check(lfTesterUsed()<LF_TEST_CALLS,'Test connection has used its '.LF_TEST_CALLS.' model calls. Nothing was called.'); }

function lfSiteCheck(): array {
 global $config,$privateDir;
 $o=lfOwner();check($o==='admin'||lfIsTester($o),'Admin only');
 $p=kv('default');$ext=[];foreach(['pdo_sqlite','curl','mbstring','json','openssl'] as $e)$ext[$e]=extension_loaded($e);
 return ['version'=>'2.1.2-beta','php'=>PHP_VERSION,'extensions'=>$ext,'https'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off',
  'storage_writable'=>is_string($privateDir??null)&&is_writable($privateDir),'max_execution_time'=>(int)ini_get('max_execution_time'),
  'model_connected'=>$p!==''&&kv($p)!=='','provider'=>$p?:null,'model'=>$p?kv($p.'_model'):null,
  'daily_limit'=>lfDailyLimit(),'used_today'=>lfUsedToday(),
  'test'=>lfIsTester($o)?['calls_left'=>max(0,LF_TEST_CALLS-lfTesterUsed()),'expires'=>(int)kv('test_until')]:null];
}
