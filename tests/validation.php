<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/logic.php';
$checks = 0;
function check($condition, $message) {
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
    echo "PASS $message\n";
}
$row = ['status'=>'Requested','rate'=>349,'units'=>2];
foreach (['300'=>30000,'0.01'=>1,'397.99'=>39799,'698.00'=>69800] as $amount=>$expected) {
    $_POST = ['amount'=>(string)$amount];
    check(charge($row,'UPI',0)===$expected, "valid payment $amount");
}
foreach (['0','-1','698.01','1.001','1e2','abc','', '999999999999', ['1']] as $value) {
    $_POST = ['amount'=>$value];
    $rejected = false;
    try { charge($row,'UPI',0); } catch (DomainException $e) { $rejected = true; }
    check($rejected, 'invalid amount rejected');
}
$_POST = ['amount'=>'398.01'];
try { charge($row,'UPI',30000); check(false,'overpayment rejected'); } catch (DomainException $e) { check(true,'overpayment rejected'); }
$_POST = ['amount'=>'398'];
check(charge($row,'Card',30000)===39800,'exact remaining balance accepted');
foreach ([['status'=>'Cancelled','rate'=>349,'units'=>2],['status'=>'Confirmed','rate'=>349,'units'=>2]] as $closed) {
    try { charge($closed,'UPI',69800); check(false,'closed payment rejected'); } catch (DomainException $e) { check(true,'closed payment rejected'); }
}
$_POST = ['name'=>str_repeat('ಅ',80)];
check(input('name')===str_repeat('ಅ',80),'Kannada limit');
check(money(paise('300.25'))==='300.25','paise round trip');
check(h('<script>')==='&lt;script&gt;','output escaping');
echo "$checks checks passed.\n";
