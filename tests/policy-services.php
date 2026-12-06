<?php
require __DIR__.'/../app/media-services.php';
$records=policyRecords();
if(count($records)!==8||count(array_unique(array_column($records,'key')))!==8)throw new Exception('Policy catalogue mismatch');
foreach(range(1,6) as $category)if(!array_filter($records,fn($p)=>in_array($category,$p['categories'],true)))throw new Exception('Missing category');
foreach($records as $p){
 foreach(['name','issuer','date','number','summary','audience','opportunity','public','industry','delivery','materials','channel','boundary'] as $field)if(empty($p[$field]))throw new Exception('Missing '.$field);
 if(!filter_var($p['url'],FILTER_VALIDATE_URL)||!str_starts_with($p['url'],'https://'))throw new Exception('Invalid source');
 if(!policyFind($p['key']))throw new Exception('Lookup failed');
}
if(policyFind('invalid')!==null)throw new Exception('Invalid lookup');
if(msCatalog()['policy'][0]!=='公益'||msCatalog()['policybiz'][0]!=='产业')throw new Exception('Service classification');
echo "POLICY_SERVICES_TESTS_PASSED\n";
