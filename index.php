<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php';
$filters=[]; foreach(['title','author','genre','year_from','year_to'] as $key) $filters[$key]=mb_substr(field($_GET,$key),0,255);
$where=[]; $args=[]; $error='';
foreach(['title','author','genre'] as $key) if($filters[$key]!=='') { $where[]=$key.($key==='genre'?' = ?':' LIKE ?'); $args[]=$key==='genre'?$filters[$key]:'%'.$filters[$key].'%'; }
foreach(['year_from'=>'>=','year_to'=>'<='] as $key=>$op) if($filters[$key]!=='') { $year=filter_var($filters[$key],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>(int)date('Y')]]); if(!$year) $error='Enter a valid publication year.'; else { $where[]='`year` '.$op.' ?'; $args[]=$year; } }
if($filters['year_from']!=='' && $filters['year_to']!=='' && (int)$filters['year_from']>(int)$filters['year_to']) $error='The starting year must not exceed the ending year.';
$pdo=getPDO(); $genres=$pdo->query('SELECT DISTINCT genre FROM books ORDER BY genre')->fetchAll(PDO::FETCH_COLUMN);
$books=[]; $total=0; $page=max(1,min(100000,(int)field($_GET,'page'))); $size=12;
if(!$error){ $clause=$where?' WHERE '.implode(' AND ',$where):''; $q=$pdo->prepare('SELECT COUNT(*) FROM books'.$clause); $q->execute($args); $total=(int)$q->fetchColumn(); $page=min($page,max(1,(int)ceil($total/$size))); $offset=($page-1)*$size; $q=$pdo->prepare('SELECT * FROM books'.$clause.' ORDER BY title,id LIMIT '.$size.' OFFSET '.$offset); $q->execute($args); $books=$q->fetchAll(); }
render('index',['books'=>$books,'genres'=>$genres,'filters'=>$filters,'error'=>$error,'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$size)),'query'=>http_build_query($filters),'year'=>(int)date('Y')]);
