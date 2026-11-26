<?php
declare(strict_types=1);
require_once __DIR__.'/../inc/auth.php'; require_once __DIR__.'/../inc/db.php';
header('Content-Type: application/json; charset=utf-8');
function respond(int $code,array $data): never { http_response_code($code); echo json_encode($data); exit; }
if($_SERVER['REQUEST_METHOD']!=='POST') respond(405,['success'=>false]);
if(!is_logged_in()||!validate_csrf_token($_POST['csrf_token']??null)) respond(403,['success'=>false]);
$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); $saved=$_POST['saved']??'';
if(!$id||!in_array($saved,['0','1'],true)) respond(400,['success'=>false]);
try { $pdo=getPDO(); $uid=current_user()['id']; $check=$pdo->prepare('SELECT status FROM users WHERE id=?'); $check->execute([$uid]); if($check->fetchColumn()!=='active') respond(403,['success'=>false]); $q=$pdo->prepare('SELECT id FROM books WHERE id=?'); $q->execute([$id]); if(!$q->fetch()) respond(404,['success'=>false]);
if($saved==='1'){ $q=$pdo->prepare('INSERT INTO favourites(user_id,book_id) VALUES(?,?) ON DUPLICATE KEY UPDATE book_id=VALUES(book_id)'); } else { $q=$pdo->prepare('DELETE FROM favourites WHERE user_id=? AND book_id=?'); } $q->execute([$uid,$id]); respond(200,['success'=>true,'saved'=>$saved==='1']); } catch(Throwable $e){ error_log((string)$e); respond(500,['success'=>false]); }
