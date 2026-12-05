<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit('CLI only');}
$root=realpath($argv[1]??'');$backup=realpath($argv[2]??'');
if(!$root||!$backup||!str_starts_with($backup,$root.'/data/upgrade-backups/national-'))throw new RuntimeException('Provide project root and its national backup directory');
$manifest=json_decode(file_get_contents($backup.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
$metadata=is_file($backup.'/metadata.json')?json_decode(file_get_contents($backup.'/metadata.json'),true,512,JSON_THROW_ON_ERROR):[];
$allowed=['app/national.php','app/national-views.php','public/assets/national.css','public/assets/national.js','public/api/stations.php','app/bootstrap.php','public/index.php','public/api/content.php','public/assets/editor.js','public/api/openapi.json'];
foreach($manifest as $name=>$existed){
    if(!in_array($name,$allowed,true)||!is_bool($existed))throw new RuntimeException('Invalid rollback manifest');
    if($existed&&!is_file($backup.'/'.$name))throw new RuntimeException('Backup incomplete: '.$name);
}
foreach(array_reverse($manifest,true) as $name=>$existed){
    $path=$root.'/'.$name;
    if($existed){
        $reference=is_file($path)?$path:dirname($path);
        $meta=$metadata[$name]??['uid'=>fileowner($reference),'gid'=>filegroup($reference),'mode'=>is_file($path)?fileperms($path)&0777:0644];
        $tmp=$path.'.national-next';if(!copy($backup.'/'.$name,$tmp))throw new RuntimeException('Cannot stage restore: '.$name);
        if(fileowner($tmp)!==$meta['uid']&&!chown($tmp,$meta['uid']))throw new RuntimeException('Cannot restore owner: '.$name);
        if(filegroup($tmp)!==$meta['gid']&&!chgrp($tmp,$meta['gid']))throw new RuntimeException('Cannot restore group: '.$name);
        if(!chmod($tmp,$meta['mode']))throw new RuntimeException('Cannot restore permissions: '.$name);
        if(!rename($tmp,$path))throw new RuntimeException('Cannot restore: '.$name);
    }
    elseif(is_file($path)&&!unlink($path))throw new RuntimeException('Cannot remove new file: '.$name);
}
echo "NATIONAL_ROLLBACK_COMPLETE; additive station tables retained, article content untouched\n";
