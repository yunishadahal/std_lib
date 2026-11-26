<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php'; require_admin(); postOnly(); $id=recordId($_POST['id']??null); book($id); $q=getPDO()->prepare('DELETE FROM books WHERE id=?'); $q->execute([$id]); audit('book_delete','Book #'.$id); flash('Book deleted.'); redirect('index.php');
