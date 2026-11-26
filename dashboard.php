<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php'; require_admin(); $pdo=getPDO(); $counts=[]; foreach(['books','users','reviews','favourites'] as $table) $counts[$table]=(int)$pdo->query('SELECT COUNT(*) FROM '.$table)->fetchColumn(); $logs=$pdo->query('SELECT action,description,created_at FROM activity_logs ORDER BY id DESC LIMIT 20')->fetchAll(); render('dashboard',['counts'=>$counts,'logs'=>$logs]);
