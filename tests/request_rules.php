<?php
if (PHP_SAPI!=='cli') { http_response_code(404);exit; }
require __DIR__.'/../includes/functions.php';

function check(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message);echo "PASS: $message\n"; }
$r=['budget'=>12000000,'quantity'=>10,'needed_by'=>'2030-01-06','min_warranty'=>12,'category_id'=>1];
$base=['supplier_status'=>'active','supplier_category'=>1,'warranty'=>12,'shipping'=>0,'days'=>3];
$a=array_merge($base,['id'=>1,'supplier_id'=>1,'name'=>'A','total'=>10000000,'days'=>10]);
$b=array_merge($base,['id'=>2,'supplier_id'=>2,'name'=>'B','total'=>11000000,'warranty'=>24]);
$c=array_merge($base,['id'=>3,'supplier_id'=>3,'name'=>'C','total'=>13000000,'days'=>2]);
$w=['price'=>60,'delivery'=>25,'warranty'=>15];
$result=analyze_request_quotes($r,[$a,$b,$c],$w,'2030-01-01');
check(count($result['eligible'])===1 && $result['eligible'][0]['name']==='B','Filter budget and deadline before scoring');
check(abs($result['eligible'][0]['score']-100)<0.000001,'Rejected cheap quote does not reduce eligible price score');
$a['days']=5;
$result=analyze_request_quotes($r,[$a,$b,$c],['price'=>100,'delivery'=>0,'warranty'=>0],'2030-01-01');
check($result['eligible'][0]['name']==='A','Price priority chooses A; delivery exactly on deadline accepted');
$result=analyze_request_quotes($r,[$a,$b,$c],['price'=>0,'delivery'=>100,'warranty'=>0],'2030-01-01');
check($result['eligible'][0]['name']==='B','Delivery priority chooses B');
$r['budget']=1;
$result=analyze_request_quotes($r,[$a,$b,$c],$w,'2030-01-01');
check(!$result['eligible'] && !$result['leaders'],'No eligible quote produces no forced winner');
$r['budget']=12000000;$a['total']=12000000;$a['warranty']=11;$a['supplier_status']='inactive';$a['supplier_category']=2;
$result=analyze_request_quotes($r,[$a],$w,'2030-01-01');
check(count($result['rejected'][0]['reasons'])===3,'Reject inactive, wrong category and insufficient warranty, allow exact budget');
$a=array_merge($base,['id'=>1,'supplier_id'=>1,'name'=>'A','total'=>100]);$b=$a;$b['id']=2;$b['supplier_id']=2;$b['name']='B';
$a['warranty']=0;$b['warranty']=0;$r['min_warranty']=0;
$result=analyze_request_quotes($r,[$a,$b],$w,'2030-01-01');
check(count($result['leaders'])===2 && $result['eligible'][0]['warranty_score']===100,'Ties and zero warranty treated equally');
$result=analyze_request_quotes($r,[$a,$b],$w,'2030-01-07');
check(!$result['eligible'],'Expired deadline rejects all quotes');
$result=analyze_request_quotes($r,[],$w,'2030-01-01');
check(!$result['eligible'] && !$result['rejected'],'Empty quotation list is handled');
$errors=[];read_weights(['price_weight'=>'90','delivery_weight'=>'20','warranty_weight'=>'0'],$errors);
check((bool)$errors,'Reject invalid total weight');
$errors=[];read_weights(['price_weight'=>['100'],'delivery_weight'=>'0','warranty_weight'=>'0'],$errors);
check((bool)$errors,'Reject array injection into weights');
echo "All business-rule checks passed.\n";
