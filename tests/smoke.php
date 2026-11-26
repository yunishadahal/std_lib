<?php
// Run from project directory: php tests/smoke.php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../inc/bootstrap.php'; require __DIR__.'/../inc/captcha.php'; require __DIR__.'/../inc/book_form.php';
$count=0; function check(bool $ok,string $label):void { global $count; if(!$ok) throw new RuntimeException($label); $count++; echo 'PASS '.$label.PHP_EOL; }
$t=generate_csrf_token(); check(validate_csrf_token($t),'valid CSRF'); check(!validate_csrf_token('wrong'),'invalid CSRF'); check(!validate_csrf_token([]),'array CSRF rejected');
generateCaptcha(); $a=(string)$_SESSION['captcha_answer']; check(verifyCaptcha($a),'correct CAPTCHA'); check(!verifyCaptcha($a),'CAPTCHA replay rejected'); generateCaptcha(); $_SESSION['captcha_expiry']=time()-1; check(!verifyCaptcha((string)$_SESSION['captcha_answer']),'expired CAPTCHA rejected'); generateCaptcha(); check(!verifyCaptcha([]),'array CAPTCHA rejected');
check(password_verify('Example only 123',password_hash('Example only 123',PASSWORD_DEFAULT)),'password hash verification');
[$f,$e]=validateBook(['title'=>'Title','author'=>'Author','genre'=>'Sci-Fi','year'=>'2023','price'=>'9.99']); check(!$e,'valid book'); [, $e]=validateBook(['year'=>'abc','price'=>'-1']); check(count($e)>=5,'invalid book fields');
$b=['id'=>1,'title'=>'<script>alert(1)</script>','author'=>'Author','genre'=>'Sci-Fi','year'=>2023,'price'=>'9.99','summary'=>'Sample'];
$cases=['index'=>['books'=>[$b],'genres'=>['Sci-Fi'],'filters'=>array_fill_keys(['title','author','genre','year_from','year_to'],''),'error'=>'','total'=>1,'page'=>1,'pages'=>1,'query'=>'','year'=>2026],'login'=>['errors'=>[],'identity'=>'','captcha_question'=>'2 + 2'],'register'=>['errors'=>[],'form'=>['full_name'=>'','username'=>'','email'=>''],'captcha_question'=>'2 + 2'],'book_form'=>['form'=>$b,'errors'=>[],'heading'=>'Edit','action'=>'edit.php?id=1','year'=>2026],'view'=>['book'=>$b,'reviews'=>[],'saved'=>false,'own'=>null],'favourites'=>['books'=>[$b]],'dashboard'=>['counts'=>['books'=>1],'logs'=>[]],'error'=>['message'=>'Example']];
foreach($cases as $page=>$data){ $html=$twig->render($page.'.twig',$data); check(str_contains($html,'<!doctype html>'),'render '.$page); check(!str_contains($html,'<script>alert(1)</script>'),'escape '.$page); }
$twig->addGlobal('user',['id'=>1,'role'=>'admin','username'=>'Admin']); $data=$cases['view']; $data['saved']=true; $data['own']=['rating'=>3,'review_text'=>'Text']; $html=$twig->render('view.twig',$data); check(str_contains($html,'Delete book')&&str_contains($html,'Remove my review'),'authenticated view');
echo "$count checks passed\n";
