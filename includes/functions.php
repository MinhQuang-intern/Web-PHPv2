<?php
function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): void { header('Location: ' . $path); exit; }
function input(string $key, array $source): string {
    return isset($source[$key]) && is_scalar($source[$key]) ? trim((string)$source[$key]) : '';
}
function positive_id(string $key, array $source): int {
    $value = filter_var(input($key, $source), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($value === false) { http_response_code(400); exit('Mã bản ghi không hợp lệ.'); }
    return $value;
}
function require_login(): void { if (empty($_SESSION['user_id'])) redirect('login.php'); }
function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Chỉ chấp nhận POST.'); }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): void { echo '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    if (!hash_equals(csrf_token(), input('csrf', $_POST))) {
        http_response_code(403); exit('Phiên biểu mẫu không hợp lệ. Hãy tải lại trang.');
    }
}
function flash(string $message, string $type='success'): void { $_SESSION['flash'] = ['message'=>$message,'type'=>$type]; }
function one(PDO $pdo, string $sql, array $params=[]): ?array {
    $stmt=$pdo->prepare($sql); $stmt->execute($params); return $stmt->fetch() ?: null;
}
function all_rows(PDO $pdo, string $sql, array $params=[]): array {
    $stmt=$pdo->prepare($sql); $stmt->execute($params); return $stmt->fetchAll();
}
function execute(PDO $pdo, string $sql, array $params=[]): void {
    $stmt=$pdo->prepare($sql); $stmt->execute($params);
}
function not_found(): void { http_response_code(404); exit('Không tìm thấy bản ghi.'); }
function status_label(string $status): string { return $status==='active'?'Đang hợp tác':'Ngừng hợp tác'; }
function rating_label($score): string {
    if ($score === null) return 'Chưa đánh giá';
    if ((float)$score < 3) return 'Cần xem xét';
    if ((float)$score < 4) return 'Đạt yêu cầu';
    return 'Ưu tiên';
}
function show_errors(array $errors): void {
    if (!$errors) return;
    echo '<div class="alert error" role="alert"><ul>';
    foreach($errors as $error) echo '<li>'.e($error).'</li>';
    echo '</ul></div>';
}
// Đếm ký tự UTF-8 mà không bắt buộc extension mbstring.
function text_length(string $text): int { return preg_match_all('/./us', $text) ?: 0; }
function csv_safe($value): string {
    $text=(string)($value ?? '');
    // Chặn Excel diễn giải dữ liệu người dùng thành công thức.
    return preg_match('/^[\s]*[=+@\-]/u', $text) ? "'".$text : $text;
}

// SQL đọc NCC dùng ở Tổng quan và quản lý NCC.

// Tổng hợp điểm bằng subquery để mỗi nhà cung cấp chỉ xuất hiện một dòng.
function supplier_select(): string {
    return 'SELECT s.*, c.name AS category_name, r.avg_score, COALESCE(r.review_count,0) AS review_count
    FROM suppliers s JOIN categories c ON c.id=s.category_id
    LEFT JOIN (SELECT supplier_id, AVG((quality+delivery+price)/3.0) AS avg_score,
        COUNT(*) AS review_count FROM reviews GROUP BY supplier_id) r ON r.supplier_id=s.id';
}

// Công thức chấm điểm báo giá.

// Giá và số ngày càng thấp càng tốt; số tháng bảo hành càng cao càng tốt.
// Chỉ gọi với báo giá đã kiểm tra hợp lệ và tổng trọng số bằng 100.
function rank_quotes(array $quotes, array $weights): array {
    $minTotal = min(array_column($quotes, 'total'));
    $minDays = min(array_column($quotes, 'days'));
    $maxWarranty = max(array_column($quotes, 'warranty'));
    foreach ($quotes as &$quote) {
        $quote['price_score'] = $minTotal / $quote['total'] * 100;
        $quote['delivery_score'] = $minDays / $quote['days'] * 100;
        // Nếu tất cả đều không bảo hành, tiêu chí này bằng điểm nhau.
        $quote['warranty_score'] = $maxWarranty > 0 ? $quote['warranty'] / $maxWarranty * 100 : 100;
        $quote['score'] = ($quote['price_score'] * $weights['price']
            + $quote['delivery_score'] * $weights['delivery']
            + $quote['warranty_score'] * $weights['warranty']) / 100;
    }
    unset($quote);
    usort($quotes, function ($a, $b) {
        return ($b['score'] <=> $a['score']) ?: ($a['supplier_id'] <=> $b['supplier_id']);
    });
    return $quotes;
}

// Quy tắc của module nhu cầu mua hàng.



function request_status(string $status): string {
    return ['new'=>'Mới tiếp nhận','processing'=>'Đang tư vấn','completed'=>'Đã có kết quả','cancelled'=>'Đã dừng xử lý'][$status] ?? $status;
}
function request_badge(string $status): string {
    return ['new'=>'warning','processing'=>'neutral','completed'=>'good','cancelled'=>'neutral'][$status] ?? 'neutral';
}
function vnd($value): string { return number_format((float)$value, 0, ',', '.').' đ'; }
function read_weights(array $source, array &$errors): array {
    $weights=[];
    foreach (['price','delivery','warranty'] as $key) $weights[$key]=filter_var(input($key.'_weight',$source),FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);
    if (in_array(false,$weights,true) || array_sum($weights)!==100) $errors[]='Trọng số phải là số nguyên từ 0–100 và có tổng bằng 100%.';
    return $weights;
}
function request_quotes(PDO $pdo, array $request, bool $lock=false): array {
    $quotes=all_rows($pdo,'SELECT q.*,q.supplier_name AS name,s.status AS supplier_status,s.category_id AS supplier_category FROM supplier_quotes q JOIN suppliers s ON s.id=q.supplier_id WHERE q.request_id=? ORDER BY q.id'.($lock?' FOR UPDATE':''),[$request['id']]);
    foreach ($quotes as &$q) $q['total']=(int)$q['price']*(int)$request['quantity']+(int)$q['shipping'];
    unset($q);
    return $quotes;
}
// Bước 1: kiểm tra điều kiện. Bước 2: chỉ chấm điểm các báo giá đạt điều kiện.
function analyze_request_quotes(array $request, array $quotes, array $weights, ?string $today=null, bool $historical=false): array {
    $date=new DateTimeImmutable($today ?? date('Y-m-d'));
    $remaining=(int)$date->diff(new DateTimeImmutable($request['needed_by']))->format('%r%a');
    $eligible=[]; $rejected=[];
    foreach ($quotes as $quote) {
        $reasons=[];
        if (!$historical && $quote['supplier_status']!=='active') $reasons[]='Nhà cung cấp đã ngừng hợp tác';
        if (!$historical && (int)$quote['supplier_category']!==(int)$request['category_id']) $reasons[]='Không thuộc nhóm cung cấp của yêu cầu';
        if ($quote['total']>(int)$request['budget']) $reasons[]='Vượt ngân sách '.vnd($quote['total']-(int)$request['budget']);
        if ((int)$quote['days']>$remaining) $reasons[]=$remaining<1?'Đã quá hạn cần hàng':'Giao trễ '.((int)$quote['days']-$remaining).' ngày';
        if ((int)$quote['warranty']<(int)$request['min_warranty']) $reasons[]='Bảo hành chưa đủ '.$request['min_warranty'].' tháng';
        $quote['reasons']=$reasons;
        if ($reasons) $rejected[]=$quote; else $eligible[]=$quote;
    }
    if ($eligible) $eligible=rank_quotes($eligible,$weights);
    $leaders=$eligible?array_values(array_filter($eligible,function($q) use($eligible){return abs($q['score']-$eligible[0]['score'])<0.0000001;})):[];
    return ['eligible'=>$eligible,'rejected'=>$rejected,'leaders'=>$leaders,'remaining'=>$remaining];
}
function locked_request(PDO $pdo, int $id, array $source): array {
    $request=one($pdo,'SELECT * FROM purchase_requests WHERE id=? FOR UPDATE',[$id]);
    if (!$request) throw new DomainException('Yêu cầu không tồn tại.');
    if (input('version',$source)!==(string)$request['version']) throw new DomainException('Dữ liệu đã thay đổi ở phiên khác. Hãy tải lại trang trước khi tiếp tục.');
    return $request;
}
function validate_request_form(PDO $pdo, array $v): array {
    $errors=[];
    if (text_length($v['customer_name'])<2 || text_length($v['customer_name'])>100) $errors[]='Họ tên cần dài 2–100 ký tự.';
    if (!preg_match('/^[0-9+(). -]{8,20}$/',$v['phone'])) $errors[]='Số điện thoại cần có 8–20 ký tự hợp lệ.';
    if ($v['email']!=='' && (!filter_var($v['email'],FILTER_VALIDATE_EMAIL)||strlen($v['email'])>150)) $errors[]='Email không hợp lệ.';
    if (!one($pdo,'SELECT id FROM categories WHERE id=?',[$v['category_id']])) $errors[]='Hãy chọn nhóm cung cấp hợp lệ.';
    if (text_length($v['item'])<2 || text_length($v['item'])>150) $errors[]='Tên mặt hàng cần dài 2–150 ký tự.';
    if (text_length($v['specification'])>1000) $errors[]='Quy cách tối đa 1.000 ký tự.';
    foreach (['quantity'=>[1,1000000], 'budget'=>[1,1000000000000000], 'min_warranty'=>[0,1200]] as $key=>$range) {
        if (filter_var($v[$key],FILTER_VALIDATE_INT,['options'=>['min_range'=>$range[0],'max_range'=>$range[1]]])===false) $errors[]=['quantity'=>'Số lượng phải là số nguyên từ 1–1.000.000.','budget'=>'Ngân sách phải là số nguyên dương, tối đa 1.000.000.000.000.000 đ.','min_warranty'=>'Bảo hành phải là số nguyên từ 0–1200 tháng.'][$key];
    }
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$v['needed_by']);
    if (!$date || $date->format('Y-m-d')!==$v['needed_by'] || $v['needed_by']<=date('Y-m-d') || $v['needed_by']>date('Y-m-d',strtotime('+10 years'))) $errors[]='Ngày cần hàng phải sau hôm nay và trong vòng 10 năm.';
    return $errors;
}
function save_request_quotes(PDO $pdo, array $request, array $source): void {
    if ($request['status']!=='processing') throw new DomainException('Chỉ nhập báo giá khi yêu cầu đang tư vấn.');
    $rows=$source['quotes'] ?? [];
    if (!is_array($rows) || count($rows)>5) throw new DomainException('Mỗi yêu cầu có tối đa 5 báo giá.');
    $valid=[]; $seen=[];
    for ($i=0;$i<5;$i++) {
        $raw=$rows[$i] ?? [];
        if (!is_array($raw)) throw new DomainException('Dòng báo giá không hợp lệ.');
        $row=[]; foreach (['supplier_id','price','shipping','days','warranty'] as $key) $row[$key]=input($key,$raw);
        if (implode('',$row)==='') continue;
        $supplier=one($pdo,"SELECT id,name,code FROM suppliers WHERE id=? AND status='active' AND category_id=?",[$row['supplier_id'],$request['category_id']]);
        if (!$supplier) throw new DomainException('Dòng '.($i+1).': chọn nhà cung cấp đang hợp tác trong đúng nhóm.');
        if (isset($seen[$supplier['id']])) throw new DomainException('Không chọn trùng nhà cung cấp.');
        $seen[$supplier['id']]=true;
        foreach (['price'=>[1,1000000000000], 'shipping'=>[0,1000000000000], 'days'=>[1,3650], 'warranty'=>[0,1200]] as $key=>$range) {
            $row[$key]=filter_var($row[$key],FILTER_VALIDATE_INT,['options'=>['min_range'=>$range[0],'max_range'=>$range[1]]]);
            if ($row[$key]===false) throw new DomainException('Dòng '.($i+1).': giá/phí dùng số nguyên VNĐ; ngày giao 1–3650; bảo hành 0–1200 tháng. Điền đủ các ô, kể cả giá trị 0.');
        }
        if ($row['price']*(int)$request['quantity']+$row['shipping']>1000000000000000) throw new DomainException('Tổng báo giá vượt giới hạn 1.000.000.000.000.000 đ.');
        $valid[]=[$request['id'],$supplier['id'],$supplier['name'],$supplier['code'],$row['price'],$row['shipping'],$row['days'],$row['warranty']];
    }
    // Yêu cầu chưa chốt nên có thể thay toàn bộ các dòng; mọi thao tác nằm trong transaction.
    execute($pdo,'DELETE FROM supplier_quotes WHERE request_id=?',[$request['id']]);
    foreach ($valid as $params) execute($pdo,'INSERT INTO supplier_quotes(request_id,supplier_id,supplier_name,supplier_code,price,shipping,days,warranty) VALUES (?,?,?,?,?,?,?,?)',$params);
    execute($pdo,'UPDATE purchase_requests SET version=version+1 WHERE id=?',[$request['id']]);
}
function choose_request_quote(PDO $pdo, array $request, array $source): void {
    if ($request['status']!=='processing') throw new DomainException('Chỉ chốt kết quả cho yêu cầu đang tư vấn.');
    $errors=[]; $weights=read_weights($source,$errors);
    if ($errors) throw new DomainException($errors[0]);
    $reason=input('reason',$source);
    if (text_length($reason)<10 || text_length($reason)>2000) throw new DomainException('Lý do lựa chọn phải dài 10–2000 ký tự.');
    $quotes=request_quotes($pdo,$request,true);
    if (count($quotes)<2) throw new DomainException('Cần ít nhất 2 báo giá trước khi chốt.');
    $analysis=analyze_request_quotes($request,$quotes,$weights);
    $chosen=null;
    foreach ($analysis['eligible'] as $quote) if ((string)$quote['id']===input('quote_id',$source)) $chosen=$quote;
    if (!$chosen) throw new DomainException('Báo giá được chọn không thuộc yêu cầu hoặc không đáp ứng điều kiện hiện tại. Hãy tính lại đề xuất.');
    execute($pdo,'INSERT INTO quote_decisions(request_id,quote_id,chosen_by,reason,score,evaluated_on) VALUES (?,?,?,?,?,?)',[$request['id'],$chosen['id'],$_SESSION['user_id'],$reason,round($chosen['score'],4),date('Y-m-d')]);
    execute($pdo,"UPDATE purchase_requests SET status='completed',price_weight=?,delivery_weight=?,warranty_weight=?,version=version+1,resolved_at=NOW() WHERE id=?",[$weights['price'],$weights['delivery'],$weights['warranty'],$request['id']]);
}
function public_catalog(PDO $pdo, array $source): array {
    $q=input('q',$source); $category=filter_var(input('category_id',$source),FILTER_VALIDATE_INT); $where=" WHERE s.status='active'"; $params=[];
    if ($q!=='') { $where.=' AND (s.name LIKE ? OR s.code LIKE ?)'; $params[]='%'.substr($q,0,200).'%'; $params[]='%'.substr($q,0,200).'%'; }
    if ($category && $category>0) { $where.=' AND s.category_id=?'; $params[]=$category; }
    $total=(int)one($pdo,'SELECT COUNT(*) total FROM suppliers s'.$where,$params)['total'];
    $pages=max(1,(int)ceil($total/9)); $page=max(1,min($pages,(int)input('page',$source))); $offset=($page-1)*9;
    $rows=all_rows($pdo,'SELECT s.id,s.code,s.name,s.category_id,c.name category_name,r.avg_score,COALESCE(r.review_count,0) review_count FROM suppliers s JOIN categories c ON c.id=s.category_id LEFT JOIN (SELECT supplier_id,AVG((quality+delivery+price)/3.0) avg_score,COUNT(*) review_count FROM reviews GROUP BY supplier_id) r ON r.supplier_id=s.id'.$where." ORDER BY s.name LIMIT 9 OFFSET $offset",$params);
    return ['rows'=>$rows,'total'=>$total,'page'=>$page,'pages'=>$pages,'q'=>$q,'category_id'=>$category?:0];
}
