<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php'; require_login(); $q=getPDO()->prepare('SELECT b.* FROM books b JOIN favourites f ON f.book_id=b.id WHERE f.user_id=? ORDER BY f.created_at DESC'); $q->execute([current_user()['id']]); render('favourites',['books'=>$q->fetchAll()]);
