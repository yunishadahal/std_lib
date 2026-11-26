<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php'; require_login(); postOnly(); $id=recordId($_POST['id']??null); book($id); $uid=current_user()['id'];
if(($_POST['action']??'')==='delete'){ $q=getPDO()->prepare('DELETE FROM reviews WHERE user_id=? AND book_id=?'); $q->execute([$uid,$id]); flash('Review removed.'); }
else { $rating=filter_var($_POST['rating']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>5]]); $text=field($_POST,'review_text'); if(!$rating||$text===''||mb_strlen($text)>2000) fail(400,'Choose a rating and enter a review of up to 2000 characters.'); $q=getPDO()->prepare('INSERT INTO reviews(user_id,book_id,rating,review_text) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),review_text=VALUES(review_text)'); $q->execute([$uid,$id,$rating,$text]); flash('Review saved.'); } redirect('view.php?id='.$id);
