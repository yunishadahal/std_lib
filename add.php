<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php'; require_once __DIR__.'/inc/book_form.php'; require_admin();
[$form,$errors]=validateBook([]); $errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){ postOnly(); [$form,$errors]=validateBook($_POST); if(!$errors){ $q=getPDO()->prepare('INSERT INTO books(title,author,genre,`year`,price,summary) VALUES(?,?,?,?,?,?)'); $q->execute([$form['title'],$form['author'],$form['genre'],$form['year'],$form['price']===''?null:$form['price'],$form['summary']]); $id=(int)getPDO()->lastInsertId(); audit('book_create','Book #'.$id); flash('Book added.'); redirect('view.php?id='.$id); } }
render('book_form',['form'=>$form,'errors'=>$errors,'heading'=>'Add a book','action'=>'add.php','year'=>(int)date('Y')]);
