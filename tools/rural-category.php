<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit;
require dirname(__DIR__).'/app/bootstrap.php';
$db->beginTransaction();
try {
    $id=(int)setting('rural_category_id','0');
    if ($id && !q('SELECT id FROM categories WHERE id=?',[$id])->fetchColumn()) throw new RuntimeException('Unknown binding');
    $created=false;
    if (!$id) {
        $id=(int)q('SELECT id FROM categories WHERE name=?',['乡村振兴'])->fetchColumn();
        if (!$id) {
            q('INSERT INTO categories(name,description) VALUES(?,?)',['乡村振兴','从田间到集市，从村里的书屋到球场，记录乡亲们怎样依靠一门手艺、一份事业和一次次商量，改变家乡的日子。']);
            $id=(int)$db->lastInsertId();
            $created=true;
        }
        if (!$id) throw new RuntimeException('No category');
        q('INSERT INTO settings(name,value) VALUES(?,?)',['rural_category_id',(string)$id]);
        q('INSERT INTO audit(user_id,action,detail,created_at) VALUES(?,?,?,?)',[0,'启用乡村振兴栏目','category='.$id,date('Y-m-d H:i:s')]);
    }
    $db->commit();
    echo json_encode(['id'=>$id,'created'=>$created,'stations'=>count(nsStations())]),PHP_EOL;
} catch(Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    throw $e;
}
