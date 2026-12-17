<?php
// Kiểm thử bằng HTTP và PHP, không cần trình duyệt hay JavaScript.
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
date_default_timezone_set('Asia/Ho_Chi_Minh');
require __DIR__.'/../includes/functions.php';
$config=require __DIR__.'/../config/database.php';
$pdo=new PDO("mysql:host={$config['host']};port={$config['port']};dbname={$config['name']};charset=utf8mb4",$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$base=$argv[1]??'http://localhost/nha-cung-cap/public/';
function expect(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
final class WebClient {
    public string $cookie='';
    public function request(string $path,?array $form=null): array {
        global $base;
        $headers="Connection: close\r\n";
        if($this->cookie!=='')$headers.='Cookie: PHPSESSID='.$this->cookie."\r\n";
        if($form!==null)$headers.="Content-Type: application/x-www-form-urlencoded\r\n";
        $options=['method'=>$form===null?'GET':'POST','header'=>$headers,'timeout'=>15,'ignore_errors'=>true,'follow_location'=>0];
        if($form!==null)$options['content']=http_build_query($form);
        $body=file_get_contents($base.$path,false,stream_context_create(['http'=>$options]));
        $received=$http_response_header??[];
        foreach($received as $header)if(preg_match('/^Set-Cookie: PHPSESSID=([^;]+)/i',$header,$m))$this->cookie=$m[1];
        preg_match('/\s(\d{3})\s/',$received[0]??'',$m);
        if(preg_match('/Fatal error|Warning:|Chưa kết nối được database/',$body))throw new RuntimeException('PHP error at '.$path);
        if(preg_match('/\son[a-z]+\s*=|javascript:/i',$body))throw new RuntimeException('Inline event handler found at '.$path);
        $scriptCount=preg_match_all('/<script\b/i',$body);
        if($scriptCount && ($scriptCount!==1 || !preg_match('/<script data-ajax-search="(?:filter-form|catalog-filter)">/',$body)))throw new RuntimeException('Unexpected script at '.$path);
        return ['code'=>(int)($m[1]??0),'body'=>$body,'headers'=>$received];
    }
}
function token(array $page): string {if(!preg_match('/name="csrf" value="([^"]+)"/',$page['body'],$m))throw new RuntimeException('Missing CSRF');return $m[1];}
function create_request(WebClient $guest,int $category,int $budget): array {
    global $pdo;
    $page=$guest->request('index.php?action=request');
    $result=$guest->request('index.php?action=request',['csrf'=>token($page),'customer_name'=>'Khách kiểm thử '.bin2hex(random_bytes(4)),'phone'=>'0900000099','email'=>'qa@example.com','category_id'=>$category,'item'=>'Bàn kiểm thử '.bin2hex(random_bytes(4)),'specification'=>'120 × 60 cm','quantity'=>'10','budget'=>$budget,'needed_by'=>date('Y-m-d',strtotime('+5 days')),'min_warranty'=>'12','status'=>'completed']);
    expect($result['code']===302,'Guest request submission redirects');
    $receipt=$guest->request('index.php?action=sent');
    if(!preg_match('/id="tracking-code"[^>]*value="(SD-[A-F0-9]{32})"/',$receipt['body'],$m))throw new RuntimeException('Missing tracking code');
    return [one($pdo,'SELECT * FROM purchase_requests WHERE tracking_hash=?',[hash('sha256',$m[1])]),$m[1]];
}
function quote_rows(array $suppliers,bool $late): array {
    return [
        ['supplier_id'=>$suppliers[0]['id'],'price'=>'1000000','shipping'=>'0','days'=>$late?'10':'5','warranty'=>'12'],
        ['supplier_id'=>$suppliers[1]['id'],'price'=>'1100000','shipping'=>'0','days'=>'3','warranty'=>'24'],
        ['supplier_id'=>$suppliers[2]['id'],'price'=>'1300000','shipping'=>'0','days'=>'2','warranty'=>'24'],
    ];
}
$owned=['requests'=>[],'suppliers'=>[],'groups'=>[],'reviews'=>[]];
$tables=['users','categories','suppliers','reviews','purchase_requests','supplier_quotes','quote_decisions'];
$before=[];foreach($tables as $table)$before[$table]=(int)one($pdo,"SELECT COUNT(*) total FROM $table")['total'];
try {
    $guest=new WebClient();$admin=new WebClient();
    expect($guest->request('index.php')['code']===200,'Public catalog works without login with optional AJAX enhancement');
    foreach(['suppliers.php','suppliers.php?action=form&id=1','requests.php','dashboard.php'] as $url)expect($guest->request($url)['code']===302,'Guest cannot access '.$url);
    foreach(['suppliers.php?action=form&id=1','suppliers.php?action=delete'] as $url)expect($guest->request($url,['id'=>'1','confirm'=>'1'])['code']===302,'Guest cannot POST supplier changes: '.$url);
    foreach(['api/catalog.php','api/suppliers.php','api/request_compare.php','assets/js/app.js'] as $url)expect($guest->request($url)['code']===404,'Obsolete script/API is absent: '.$url);
    $login=$admin->request('login.php');
    expect($admin->request('login.php',['csrf'=>token($login),'username'=>'admin','password'=>'Admin@123'])['code']===302,'Admin login succeeds');
    $list=$admin->request('suppliers.php');$csrf=token($list);
    expect($admin->request('suppliers.php?action=form',['csrf'=>'bad'])['code']===403,'Supplier save checks CSRF');
    expect($admin->request('suppliers.php?action=delete')['code']===405,'Supplier deletion cannot be invoked by GET');
    $suffix=strtoupper(bin2hex(random_bytes(4)));$groupName='QA group '.$suffix;
    $admin->request('categories.php',['csrf'=>$csrf,'action'=>'save','name'=>$groupName,'description'=>'Kiểm thử PHP']);
    $group=one($pdo,'SELECT * FROM categories WHERE name=?',[$groupName]);expect((bool)$group,'Create category');$owned['groups'][]=$group['id'];
    expect($admin->request('categories.php?id='.$group['id'],['csrf'=>$csrf,'action'=>'save','name'=>$groupName.' edited','description'=>'Đã sửa'])['code']===302,'Edit category in same page');
    $values=['code'=>'QA'.$suffix,'name'=>'NCC PHP '.$suffix,'category_id'=>$group['id'],'contact_name'=>'Kiểm thử','phone'=>'0900000099','email'=>'qa@example.com','address'=>'','tax_code'=>'','status'=>'active','note'=>'Dữ liệu riêng của lượt test'];
    expect($admin->request('suppliers.php?action=form',['csrf'=>$csrf]+$values)['code']===302,'Create supplier through consolidated form');
    $supplier=one($pdo,'SELECT * FROM suppliers WHERE code=?',[$values['code']]);expect((bool)$supplier,'Supplier created in database');$sid=$supplier['id'];$owned['suppliers'][]=$sid;
    $edit=$admin->request('suppliers.php?action=form&id='.$sid);
    expect(str_contains($edit['body'],e($values['name'])),'Edit form is prefilled');
    $values['name'].=' updated';$admin->request('suppliers.php?action=form&id='.$sid,['csrf'=>$csrf]+$values);
    expect(one($pdo,'SELECT name FROM suppliers WHERE id=?',[$sid])['name']===$values['name'],'Update supplier persists');
    $filtered=$admin->request('suppliers.php?q='.$values['code'].'&category_id='.$group['id'].'&status=active&rating=unrated');
    expect(str_contains($filtered['body'],e($values['name'])) && str_contains($filtered['body'],'1 nhà cung cấp'),'Search and combined filters work by GET');
    expect(!str_contains($admin->request('suppliers.php?q='.$values['code'].'&status=inactive')['body'],e($values['name'])),'Status filter excludes nonmatching supplier');
    expect(str_contains($guest->request('index.php?q='.$values['code'])['body'],e($values['name'])),'Public search supports normal GET fallback');
    expect(!str_contains($guest->request('index.php?q='.$values['code'])['body'],'suppliers.php?action=form'),'Guest cannot see Edit controls');
    expect(!str_contains($admin->request('index.php?q='.$values['code'])['body'],'suppliers.php?action=form'),'Public catalog has no Edit controls even in an admin session');
    expect(str_contains($admin->request('suppliers.php?action=export&q='.$values['code'])['body'],$values['code']),'CSV export still honors filters');
    $reviewValues=['csrf'=>$csrf,'quality'=>'4','delivery'=>'5','price'=>'3','review_date'=>date('Y-m-d'),'comment'=>'Kiểm thử đánh giá'];
    $admin->request('suppliers.php?action=review&supplier_id='.$sid,$reviewValues);
    $review=one($pdo,'SELECT * FROM reviews WHERE supplier_id=?',[$sid]);expect((bool)$review,'Create review in suppliers.php');$owned['reviews'][]=$review['id'];
    $admin->request('suppliers.php?action=review&id='.$review['id'],array_replace($reviewValues,['quality'=>'5']));
    expect((int)one($pdo,'SELECT quality FROM reviews WHERE id=?',[$review['id']])['quality']===5,'Edit review persists');
    $confirmation=$admin->request('suppliers.php?action=delete',['csrf'=>$csrf,'id'=>$sid]);
    expect(str_contains($confirmation['body'],'Xác nhận xóa') && (bool)one($pdo,'SELECT id FROM suppliers WHERE id=?',[$sid]),'PHP confirmation does not delete immediately');
    $admin->request('suppliers.php?action=delete',['csrf'=>$csrf,'id'=>$sid,'confirm'=>'1']);
    expect((bool)one($pdo,'SELECT id FROM suppliers WHERE id=?',[$sid]),'Related review prevents supplier deletion');
    $admin->request('categories.php',['csrf'=>$csrf,'action'=>'delete','id'=>$group['id'],'confirm'=>'1']);
    expect((bool)one($pdo,'SELECT id FROM categories WHERE id=?',[$group['id']]),'Related supplier prevents category deletion');
    $admin->request('suppliers.php?action=delete_review',['csrf'=>$csrf,'id'=>$review['id'],'confirm'=>'1']);
    expect(!one($pdo,'SELECT id FROM reviews WHERE id=?',[$review['id']]),'Delete review after PHP confirmation');
    $admin->request('suppliers.php?action=delete',['csrf'=>$csrf,'id'=>$sid,'confirm'=>'1']);
    expect(!one($pdo,'SELECT id FROM suppliers WHERE id=?',[$sid]),'Delete unused supplier');
    $admin->request('categories.php',['csrf'=>$csrf,'action'=>'delete','id'=>$group['id'],'confirm'=>'1']);
    expect(!one($pdo,'SELECT id FROM categories WHERE id=?',[$group['id']]),'Delete unused category');

    $category=one($pdo,"SELECT category_id FROM suppliers WHERE status='active' GROUP BY category_id HAVING COUNT(*)>=3 LIMIT 1");
    if(!$category)throw new RuntimeException('Need 3 active seed suppliers in one group');
    $suppliers=all_rows($pdo,"SELECT id,name FROM suppliers WHERE category_id=? AND status='active' ORDER BY id LIMIT 3",[$category['category_id']]);
    expect($guest->request('index.php?action=request',['csrf'=>'bad'])['code']===403,'Guest request enforces CSRF');
    [$request,$tracking]=create_request($guest,(int)$category['category_id'],12000000);$id=$request['id'];$owned['requests'][]=$id;
    expect($request['status']==='new' && strlen($request['tracking_hash'])===64 && $request['tracking_hash']!==$tracking,'Request starts new and stores only tracking hash');
    $track=$guest->request('index.php?action=track');$guestCsrf=token($track);
    expect(str_contains($guest->request('index.php?action=track',['csrf'=>$guestCsrf,'code'=>$tracking])['body'],$request['item']),'Guest tracks own request');
    expect(str_contains($guest->request('index.php?action=track',['csrf'=>$guestCsrf,'code'=>'SD-'.str_repeat('0',32)])['body'],'Không tìm thấy yêu cầu'),'Wrong code reveals no request');
    $admin->request('requests.php?id='.$id,['csrf'=>$csrf,'action'=>'start','version'=>'1']);
    $request=one($pdo,'SELECT * FROM purchase_requests WHERE id=?',[$id]);expect($request['status']==='processing','Admin starts consultation');
    $admin->request('requests.php?id='.$id,['csrf'=>$csrf,'action'=>'save_quotes','version'=>$request['version'],'quotes'=>quote_rows($suppliers,true)]);
    $request=one($pdo,'SELECT * FROM purchase_requests WHERE id=?',[$id]);$version=$request['version'];
    $compare=['csrf'=>$csrf,'action'=>'compare','version'=>$version,'price_weight'=>'60','delivery_weight'=>'25','warranty_weight'=>'15'];
    $result=$admin->request('requests.php?id='.$id,$compare);
    expect(str_contains($result['body'],'1 đạt · 2 không đạt') && str_contains($result['body'],'Giao trễ') && str_contains($result['body'],'Vượt ngân sách'),'POST comparison filters invalid quotes and shows reasons');
    $dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$result['body']);$xpath=new DOMXPath($dom);
    expect($xpath->query('//form[@id="consultation-form"]')->length===1 && $xpath->query('//form[@id="consultation-form"]//*[@name="quotes[0][price]"]')->length===1 && $xpath->query('//form[@id="consultation-form"]//*[@name="price_weight"]')->length===1,'One valid HTML form contains quote editor and weights');
    $invalid=$admin->request('requests.php?id='.$id,array_replace($compare,['price_weight'=>'90']));
    expect(str_contains($invalid['body'],'tổng bằng 100%'),'Comparison validates weights on server');
    $bad=quote_rows($suppliers,false);$bad[1]['supplier_id']=$suppliers[0]['id'];
    $admin->request('requests.php?id='.$id,['csrf'=>$csrf,'action'=>'save_quotes','version'=>$version,'quotes'=>$bad]);
    expect((int)one($pdo,'SELECT version FROM purchase_requests WHERE id=?',[$id])['version']===(int)$version,'Invalid quote update rolls back');
    $price=array_replace($compare,['price_weight'=>'100','delivery_weight'=>'0','warranty_weight'=>'0','quotes'=>quote_rows($suppliers,false)]);
    $result=$admin->request('requests.php?id='.$id,$price);
    expect(str_contains($result['body'],'Đề xuất: '.e($suppliers[0]['name'])),'Native compare form saves edited quotes before ranking');
    $request=one($pdo,'SELECT * FROM purchase_requests WHERE id=?',[$id]);$compare['version']=$request['version'];
    $delivery=array_replace($compare,['price_weight'=>'0','delivery_weight'=>'100','warranty_weight'=>'0']);
    expect(str_contains($admin->request('requests.php?id='.$id,$delivery)['body'],'Đề xuất: '.e($suppliers[1]['name'])),'Delivery priority changes recommendation by POST');
    $quotes=all_rows($pdo,'SELECT * FROM supplier_quotes WHERE request_id=? ORDER BY id',[$id]);
    $choose=['csrf'=>$csrf,'action'=>'choose','version'=>$request['version'],'price_weight'=>'100','delivery_weight'=>'0','warranty_weight'=>'0','quote_id'=>$quotes[0]['id'],'reason'=>'Đáp ứng đủ điều kiện và phù hợp ngân sách.'];
    $admin->request('requests.php?id='.$id,array_replace($choose,['version'=>$version]));
    expect(!one($pdo,'SELECT * FROM quote_decisions WHERE request_id=?',[$id]),'Stale decision is rejected');
    $admin->request('requests.php?id='.$id,array_replace($choose,['quote_id'=>$quotes[2]['id']]));
    expect(!one($pdo,'SELECT * FROM quote_decisions WHERE request_id=?',[$id]),'Ineligible quote cannot be selected');
    expect($admin->request('requests.php?id='.$id,$choose)['code']===302,'Admin finalizes eligible result');
    $request=one($pdo,'SELECT * FROM purchase_requests WHERE id=?',[$id]);
    expect($request['status']==='completed' && (int)$request['price_weight']===100,'Final status and weights persist');
    $tracked=$guest->request('index.php?action=track',['csrf'=>$guestCsrf,'code'=>$tracking]);
    expect(str_contains($tracked['body'],$suppliers[0]['name']) && str_contains($tracked['body'],$choose['reason']),'Guest sees chosen supplier and explanation');
    $admin->request('requests.php?id='.$id,['csrf'=>$csrf,'action'=>'save_quotes','version'=>$request['version'],'quotes'=>[]]);
    expect((int)one($pdo,'SELECT COUNT(*) total FROM supplier_quotes WHERE request_id=?',[$id])['total']===3,'Finalized quotes cannot be edited');
    $otherGuest=new WebClient();[$other,$otherTracking]=create_request($otherGuest,(int)$category['category_id'],1);$owned['requests'][]=$other['id'];
    $admin->request('requests.php?id='.$other['id'],['csrf'=>$csrf,'action'=>'start','version'=>'1']);
    $other=one($pdo,'SELECT * FROM purchase_requests WHERE id=?',[$other['id']]);
    $admin->request('requests.php?id='.$other['id'],['csrf'=>$csrf,'action'=>'save_quotes','version'=>$other['version'],'quotes'=>quote_rows($suppliers,false)]);
    $other=one($pdo,'SELECT * FROM purchase_requests WHERE id=?',[$other['id']]);
    $empty=$admin->request('requests.php?id='.$other['id']);expect(str_contains($empty['body'],'Chưa có báo giá đáp ứng điều kiện') && !str_contains($empty['body'],'value="choose"'),'No eligible quote produces no forced choice');
    $admin->request('requests.php?id='.$other['id'],array_replace($choose,['version'=>$other['version']]));
    expect(!one($pdo,'SELECT * FROM quote_decisions WHERE request_id=?',[$other['id']]),'Cannot choose quote from a different request');
    $reason='Chưa có báo giá nằm trong ngân sách yêu cầu.';
    $admin->request('requests.php?id='.$other['id'],['csrf'=>$csrf,'action'=>'cancel','version'=>$other['version'],'reason'=>$reason]);
    $track=$otherGuest->request('index.php?action=track');expect(str_contains($otherGuest->request('index.php?action=track',['csrf'=>token($track),'code'=>$otherTracking])['body'],$reason),'Cancellation reason is visible to guest');
    foreach(['dashboard.php','categories.php','requests.php','quotes.php','suppliers.php'] as $url)expect($admin->request($url)['code']===200,'PHP page loads: '.$url);
    expect($admin->request('login.php?action=logout',['csrf'=>$csrf])['code']===302 && $admin->request('suppliers.php')['code']===302,'Logout destroys admin session');
    echo "All PHP backend HTTP checks passed.\n";
} finally {
    foreach($owned['requests'] as $id){execute($pdo,'DELETE FROM quote_decisions WHERE request_id=?',[$id]);execute($pdo,'DELETE FROM supplier_quotes WHERE request_id=?',[$id]);execute($pdo,'DELETE FROM purchase_requests WHERE id=?',[$id]);}
    foreach($owned['reviews'] as $id)execute($pdo,'DELETE FROM reviews WHERE id=?',[$id]);
    foreach($owned['suppliers'] as $id)execute($pdo,'DELETE FROM suppliers WHERE id=?',[$id]);
    foreach($owned['groups'] as $id)execute($pdo,'DELETE FROM categories WHERE id=?',[$id]);
    foreach($tables as $table)expect((int)one($pdo,"SELECT COUNT(*) total FROM $table")['total']===$before[$table],'Existing rows preserved: '.$table);
    echo "Cleaned only test-owned records.\n";
}
