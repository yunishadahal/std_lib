<?php
declare(strict_types=1);
function validateBook(array $input): array {
    $data=[]; foreach(['title','author','genre','year','price','summary'] as $key) $data[$key]=field($input,$key);
    $errors=[];
    foreach(['title'=>255,'author'=>255,'genre'=>100] as $key=>$max) if($data[$key]===''||mb_strlen($data[$key])>$max) $errors[]=ucfirst($key).' is required and must not exceed '.$max.' characters.';
    if(!filter_var($data['year'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>(int)date('Y')]])) $errors[]='Enter a valid publication year.';
    if($data['price']!=='' && !preg_match('/^\d{1,8}(\.\d{1,2})?$/D',$data['price'])) $errors[]='Enter a non-negative price with up to two decimal places.';
    if(mb_strlen($data['summary'])>5000) $errors[]='Summary must not exceed 5000 characters.';
    return [$data,$errors];
}
