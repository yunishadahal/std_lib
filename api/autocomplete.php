<?php
declare(strict_types=1);
require_once __DIR__.'/../inc/db.php'; require_once __DIR__.'/../vendor/autoload.php'; header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
$q=$_GET['q']??''; if(!is_string($q)||mb_strlen(trim($q))<2||mb_strlen($q)>100){ echo '[]'; exit; }
try { $stmt=getPDO()->prepare('SELECT DISTINCT title FROM books WHERE title LIKE ? ORDER BY title LIMIT 10'); $stmt->execute([trim($q).'%']); echo json_encode($stmt->fetchAll(PDO::FETCH_COLUMN),JSON_INVALID_UTF8_SUBSTITUTE); } catch(Throwable $e){ error_log((string)$e); http_response_code(500); echo '[]'; }
