<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php'; require_once __DIR__.'/inc/book_form.php'; require_admin();
$id=recordId($_GET['id']??null); $form=book($id); $errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){ postOnly(); [$form,$errors]=validateBook($_POST); if(!$errors){ $q=getPDO()->prepare('UPDATE books SET title=?,author=?,genre=?,`year`=?,price=?,summary=? WHERE id=?'); $q->execute([$form['title'],$form['author'],$form['genre'],$form['year'],$form['price']===''?null:$form['price'],$form['summary'],$id]); audit('book_update','Book #'.$id); flash('Book updated.'); redirect('view.php?id='.$id); } }
render('book_form',['form'=>$form,'errors'=>$errors,'heading'=>'Edit book','action'=>'edit.php?id='.$id,'year'=>(int)date('Y')]);
