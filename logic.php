<?php
date_default_timezone_set('Asia/Kolkata');
$catalog=[
 'Plumbing'=>[349,'Tap leaks, drain blocks and fittings','M5 3h8v5H5zM9 8v5a4 4 0 0 0 4 4h5M18 13h4v8h-4zM5 8v6a8 8 0 0 0 8 8h5'],
 'Electrical'=>[299,'Switches, lights and fan fittings','M14 2L4 14h7l-1 8 10-12h-7z'],
 'Cleaning'=>[599,'Floors, surfaces and dusting','M10 3l2.5 7L20 13l-7.5 2.5L10 23l-2.5-7.5L1 13l6.5-3zM19 2v6m-3-3h6'],
 'Painting'=>[799,'Wall touch-ups and minor patches','M3 3h15v7H3zM18 6h4v7H11v3M9 16h4v6H9z']
];
$slots=['9 am – 11 am','12 pm – 2 pm','3 pm – 5 pm'];
$methods=['UPI','Card','Net banking'];
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function refNo($n){return 'FX'.str_pad($n,3,'0',STR_PAD_LEFT);}
function ensure($ok,$message){if(!$ok)throw new DomainException($message);}
function input($key,$limit=80,$required=true){
 $v=$_POST[$key]??'';
 ensure(is_string($v),'Check the '.$key.' field.');
 $v=trim($v);
 // HTML maxlength counts UTF-16 code units; use the same limit for Unicode text.
 ensure(mb_check_encoding($v,'UTF-8'),'Check the '.$key.' field.');
 $length=strlen(mb_convert_encoding($v,'UTF-16LE','UTF-8'))/2;
 ensure($length<=$limit&&(!$required||$v!==''),'Check the '.$key.' field.');
 return trim($v);
}
function old($key,$default=''){
 $value=$_POST[$key]??$default;
 return is_string($value)?$value:$default;
}
function mobile(){
 $m=input('mobile',10);
 ensure(preg_match('/^[6-9][0-9]{9}$/D',$m),'Use a 10-digit Indian mobile number.');
 return $m;
}
function contact(){
 $email=input('email',150);
 ensure(filter_var($email,FILTER_VALIDATE_EMAIL),'Check your email address.');
 return [input('name'),mobile(),$email,input('address',300)];
}
function quoteVisit(){
 global $catalog,$slots;
 $s=input('service');$u=input('units',1);$d=input('visit',10);$slot=input('slot');
 ensure(isset($catalog[$s])&&in_array($slot,$slots,true)&&preg_match('/^[1-4]$/D',$u),'Choose a service, slot and 1–4 tasks.');
 ensure(preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$d),'Choose a valid date from tomorrow onwards.');
 $date=DateTime::createFromFormat('!Y-m-d',$d);
 ensure($date&&$date->format('Y-m-d')===$d&&$d>date('Y-m-d'),'Choose a valid date from tomorrow onwards.');
 return [$s,$catalog[$s][0],(int)$u,$d,$slot,input('note',300,false)];
}
// Work in integer paise so addition and balance comparisons are exact.
function paise($value){
 $parts=explode('.',(string)$value,2);
 return (int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
}
function money($paise){
 return intdiv($paise,100).'.'.str_pad((string)($paise%100),2,'0',STR_PAD_LEFT);
}
function charge($row,$method,$paid){
 global $methods;
 ensure($row&&$row['status']!=='Cancelled','Cancelled bookings cannot be paid.');
 ensure(in_array($method,$methods,true),'Select a payment method.');
 $value=input('amount',12);
 ensure(preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/D',$value),'Enter a valid amount with at most two decimal places.');
 $amount=paise($value);
 $balance=paise($row['rate'])*(int)$row['units']-$paid;
 ensure($amount>0&&$amount<=$balance,'Enter an amount greater than zero and no more than the remaining balance.');
 return $amount;
}
