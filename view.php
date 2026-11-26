<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php'; $id=recordId($_GET['id']??null); $book=book($id); $pdo=getPDO();
$q=$pdo->prepare('SELECT r.rating,r.review_text,r.created_at,u.username,r.user_id FROM reviews r JOIN users u ON u.id=r.user_id WHERE book_id=? ORDER BY r.created_at DESC'); $q->execute([$id]); $reviews=$q->fetchAll(); $saved=false; $own=null;
if(is_logged_in()){ $uid=current_user()['id']; $q=$pdo->prepare('SELECT 1 FROM favourites WHERE user_id=? AND book_id=?'); $q->execute([$uid,$id]); $saved=(bool)$q->fetchColumn(); foreach($reviews as $r) if((int)$r['user_id']===$uid) $own=$r; }
render('view',['book'=>$book,'reviews'=>$reviews,'saved'=>$saved,'own'=>$own]);
