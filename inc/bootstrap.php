<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/template.php';
$twig->addGlobal('user', current_user());
$twig->addGlobal('csrf_token', generate_csrf_token());
$twig->addGlobal('flash', $_SESSION['success_message'] ?? '');
unset($_SESSION['success_message']);
function render(string $page, array $data=[]): void { global $twig; echo $twig->render($page.'.twig', $data); }
function redirect(string $page): never { header('Location: '.BASE_URL.$page, true, 303); exit; }
function fail(int $code, string $message): never { http_response_code($code); render('error',['message'=>$message]); exit; }
function postOnly(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405,'Method not allowed.'); if (!validate_csrf_token($_POST['csrf_token']??null)) fail(403,'Invalid security token.'); }
function field(array $input,string $key): string { $v=$input[$key]??''; return is_string($v)?trim($v):''; }
function recordId(mixed $value): int { $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); if (!$id) fail(404,'Record not found.'); return $id; }
function book(int $id): array { $q=getPDO()->prepare('SELECT * FROM books WHERE id=?'); $q->execute([$id]); $row=$q->fetch(); if (!$row) fail(404,'Book not found.'); return $row; }
function flash(string $message): void { $_SESSION['success_message']=$message; }
function audit(string $action,string $description): void { try { $q=getPDO()->prepare('INSERT INTO activity_logs(user_id,action,description) VALUES(?,?,?)'); $q->execute([current_user()['id']??null,$action,$description]); } catch(Throwable $e) { error_log('Audit write failed'); } }
set_exception_handler(function(Throwable $e): void { error_log((string)$e); http_response_code(500); render('error',['message'=>'The service is temporarily unavailable. Please try again later.']); });
