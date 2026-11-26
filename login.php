<?php
declare(strict_types=1);
require_once __DIR__.'/inc/bootstrap.php';
require_once __DIR__.'/inc/captcha.php';
if(is_logged_in()) redirect('index.php');
$errors=[]; $identity='';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $identity=field($_POST,'identity'); $password=$_POST['password']??null;
    if(!validate_csrf_token($_POST['csrf_token']??null)) $errors[]='Invalid security token.';
    else {
        $attempts=$_SESSION['login_attempts']??[]; $attempts=array_values(array_filter($attempts,fn($t)=>$t>time()-300));
        if(count($attempts)>=5) $errors[]='Too many attempts. Try again in five minutes.';
        else {
            $attempts[]=time(); $_SESSION['login_attempts']=$attempts;
            if(!verifyCaptcha($_POST['captcha_answer']??null)) $errors[]='Incorrect or expired CAPTCHA.';
            elseif($identity==='' || strlen($identity)>191 || !is_string($password) || strlen($password)>72 || str_contains($password,"\0")) $errors[]='Invalid account details.';
            else {
                $q=getPDO()->prepare('SELECT * FROM users WHERE username=? OR email=? LIMIT 1'); $q->execute([$identity,$identity]); $user=$q->fetch();
                if($user && password_verify($password,$user['password_hash']) && $user['status']==='active') {
                    if(password_needs_rehash($user['password_hash'],PASSWORD_DEFAULT)){ $q=getPDO()->prepare('UPDATE users SET password_hash=? WHERE id=?'); $q->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]); }
                    $q=getPDO()->prepare('UPDATE users SET last_login=NOW() WHERE id=?'); $q->execute([$user['id']]); login_user($user); audit('login','Successful login'); flash('Welcome back, '.$user['full_name'].'!'); redirect('index.php');
                }
                $errors[]='Invalid account details.';
            }
        }
    }
}
render('login',['errors'=>$errors,'identity'=>$identity,'captcha_question'=>getCaptcha(),'csrf_token'=>generate_csrf_token()]);
