<?php
require __DIR__.'/../includes/bootstrap.php';
$pageAction=input('action',$_GET) ?: 'catalog';

// GỬI NHU CẦU: GET mở form, POST lưu yêu cầu.
if ($pageAction==='request') {
$title='Gửi nhu cầu mua hàng'; $errors=[];
$values=['customer_name'=>'','phone'=>'','email'=>'','category_id'=>input('category_id',$_GET),'item'=>'','specification'=>'','quantity'=>'1','budget'=>'','needed_by'=>'','min_warranty'=>'0'];
$categories=all_rows($pdo,'SELECT id,name FROM categories ORDER BY name');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    foreach ($values as $key=>$value) $values[$key]=input($key,$_POST);
    $errors=validate_request_form($pdo,$values);
    if (time()-(int)($_SESSION['last_request_at']??0)<15) $errors[]='Bạn vừa gửi yêu cầu. Hãy đợi 15 giây trước khi gửi tiếp.';
    if (!$errors) {
        $code='SD-'.strtoupper(bin2hex(random_bytes(16)));
        execute($pdo,'INSERT INTO purchase_requests(tracking_hash,customer_name,phone,email,category_id,item,specification,quantity,budget,needed_by,min_warranty) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[hash('sha256',$code),$values['customer_name'],$values['phone'],$values['email'],$values['category_id'],$values['item'],$values['specification'],$values['quantity'],$values['budget'],$values['needed_by'],$values['min_warranty']]);
        $_SESSION['request_receipt']=['code'=>$code,'item'=>$values['item']];
        $_SESSION['last_request_at']=time();
        redirect('index.php?action=sent');
    }
}
page_header($title, true); ?>
<header class="page-heading"><h1>Gửi nhu cầu mua hàng</h1></header>
<section class="panel"><?php show_errors($errors); ?><form method="post"><?php csrf_field(); ?><h2>Liên hệ</h2><div class="form-grid"><label>Họ và tên *<input name="customer_name" value="<?= e($values['customer_name']) ?>" required maxlength="100" autocomplete="name"></label><label>Số điện thoại *<input type="tel" name="phone" value="<?= e($values['phone']) ?>" required maxlength="20" autocomplete="tel"></label><label class="span-2">Email (không bắt buộc)<input type="email" name="email" value="<?= e($values['email']) ?>" maxlength="150" autocomplete="email"></label></div>
<h2>Nhu cầu mua hàng</h2><div class="form-grid"><label>Nhóm cung cấp *<select name="category_id" required><option value="">Chọn nhóm</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $values['category_id']==$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label><label>Mặt hàng cần mua *<input name="item" required maxlength="150" value="<?= e($values['item']) ?>" placeholder="Ví dụ: Bàn làm việc 120 × 60 cm"></label><label class="span-2">Quy cách / yêu cầu thêm<textarea name="specification" rows="3" maxlength="1000" placeholder="Kích thước, chất liệu, mẫu mã…"><?= e($values['specification']) ?></textarea></label><label>Số lượng *<input type="number" name="quantity" min="1" max="1000000" step="1" required value="<?= e($values['quantity']) ?>"></label><label>Tổng ngân sách tối đa (VNĐ) *<input type="number" name="budget" min="1" max="1000000000000000" step="1" required value="<?= e($values['budget']) ?>" placeholder="Bao gồm thuế và vận chuyển"></label><label>Ngày cần nhận hàng *<input type="date" name="needed_by" min="<?= date('Y-m-d',strtotime('+1 day')) ?>" max="<?= date('Y-m-d',strtotime('+10 years')) ?>" required value="<?= e($values['needed_by']) ?>"></label><label>Bảo hành tối thiểu (tháng) *<input type="number" name="min_warranty" min="0" max="1200" step="1" required value="<?= e($values['min_warranty']) ?>"><small>0 nếu không yêu cầu bảo hành.</small></label></div><div class="form-actions"><button class="btn primary">Gửi nhu cầu</button><a class="btn" href="index.php">Về danh sách</a></div></form></section>

<?php page_footer(); ?>
<?php
    return;
}

// MÃ TRA CỨU: hiển thị mã được giữ trong session.
if ($pageAction==='sent') {
$receipt=$_SESSION['request_receipt']??null;
if (!$receipt) redirect('index.php?action=request');
$title='Đã tiếp nhận nhu cầu';
page_header($title, true); ?>
<section class="panel receipt-panel"><h1>Đã gửi nhu cầu</h1><p><?= e($receipt['item']) ?></p><label>Mã tra cứu<input id="tracking-code" readonly value="<?= e($receipt['code']) ?>"></label><p class="muted">Lưu mã này để tra cứu. Ai có mã đều có thể xem kết quả.</p><div class="actions"><form action="index.php?action=track" method="post"><?php csrf_field(); ?><input type="hidden" name="code" value="<?= e($receipt['code']) ?>"><button class="btn primary">Theo dõi yêu cầu</button></form></div><p class="small muted">Bôi đen mã và nhấn Ctrl+C để sao chép.</p></section>
<?php page_footer(); ?>
<?php
    return;
}

// TRA CỨU: POST mã -> SHA-256 -> SELECT yêu cầu và kết quả.
if ($pageAction==='track') {
$title='Tra cứu yêu cầu'; $code=''; $request=null; $decision=null; $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf(); $code=strtoupper(input('code',$_POST));
    if (preg_match('/^SD-[A-F0-9]{32}$/',$code)) $request=one($pdo,'SELECT r.*,c.name category_name FROM purchase_requests r JOIN categories c ON c.id=r.category_id WHERE tracking_hash=?',[hash('sha256',$code)]);
    if (!$request) $errors[]='Không tìm thấy yêu cầu. Hãy kiểm tra lại mã tra cứu.';
    elseif ($request['status']==='completed') $decision=one($pdo,'SELECT d.reason,d.score,d.created_at,q.supplier_name,q.price,q.shipping,q.days,q.warranty FROM quote_decisions d JOIN supplier_quotes q ON q.id=d.quote_id AND q.request_id=d.request_id WHERE d.request_id=?',[$request['id']]);
}
page_header($title, true); ?>
<header class="page-heading"><h1>Tra cứu yêu cầu</h1></header>
<section class="panel"><form method="post" class="filters"><?php csrf_field(); ?><label class="search">Mã tra cứu<input name="code" value="<?= e($code) ?>" required maxlength="35" placeholder="SD-…" autocomplete="off" spellcheck="false"></label><button class="btn primary">Tra cứu</button></form></section>
<?php show_errors($errors); ?>
<?php if ($request): ?><section class="panel"><div class="section-title"><h2><?= e($request['item']) ?></h2><div class="request-progress"><span class="badge <?= request_badge($request['status']) ?>"><?= e(request_status($request['status'])) ?></span></div></div>
<dl class="details"><dt>Khách hàng</dt><dd><?= e($request['customer_name']) ?></dd><dt>Nhóm cung cấp</dt><dd><?= e($request['category_name']) ?></dd><dt>Số lượng</dt><dd><?= (int)$request['quantity'] ?></dd><dt>Ngân sách</dt><dd><?= vnd($request['budget']) ?></dd><dt>Ngày cần hàng</dt><dd><?= e(date('d/m/Y',strtotime($request['needed_by']))) ?></dd><dt>Bảo hành tối thiểu</dt><dd><?= (int)$request['min_warranty'] ?> tháng</dd><dt>Quy cách</dt><dd><?= nl2br(e($request['specification']?:'—')) ?></dd><dt>Ngày gửi</dt><dd><?= e(date('d/m/Y H:i',strtotime($request['created_at']))) ?></dd></dl>
<?php if ($request['status']==='cancelled'): ?><div class="alert error"><strong>Lý do dừng xử lý</strong><p><?= nl2br(e($request['response_note'])) ?></p></div><?php endif; ?></section>
<?php if ($decision): ?><section class="panel"><h2>Kết quả tư vấn</h2><dl class="details"><dt>Nhà cung cấp</dt><dd><?= e($decision['supplier_name']) ?></dd><dt>Tổng tiền</dt><dd><?= vnd((int)$decision['price']*(int)$request['quantity']+(int)$decision['shipping']) ?></dd><dt>Giao hàng</dt><dd><?= (int)$decision['days'] ?> ngày</dd><dt>Bảo hành</dt><dd><?= (int)$decision['warranty'] ?> tháng</dd><dt>Lý do lựa chọn</dt><dd><?= nl2br(e($decision['reason'])) ?></dd></dl><p class="small muted">Kết quả tư vấn, chưa phải xác nhận đặt hàng.</p></section><?php endif; ?>
<?php endif; ?>
<?php page_footer(); ?>
<?php
    return;
}

if($pageAction!=='catalog') not_found();
// DANH BẠ: PHP nhận GET; AJAX gửi lại cùng URL và cập nhật vùng kết quả.
$title='Tìm nhà cung cấp phù hợp';
$data=public_catalog($pdo,$_GET);
$categories=all_rows($pdo,'SELECT id,name FROM categories ORDER BY name');
page_header($title, true); ?>
<header class="page-heading"><h1>Nhà cung cấp</h1><div class="actions"><a class="btn primary" href="index.php?action=request">Gửi nhu cầu mua hàng</a><a class="btn" href="index.php?action=track">Tra cứu yêu cầu</a></div></header>
<section class="panel">
<form id="catalog-filter" class="filters" method="get" action="index.php"><label class="search">Tìm nhà cung cấp<input name="q" maxlength="200" value="<?= e($data['q']) ?>" placeholder="Tên hoặc mã nhà cung cấp…"></label><label>Nhóm cung cấp<select name="category_id"><option value="">Tất cả nhóm</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $data['category_id']==$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label><button class="btn primary">Tìm kiếm</button><a class="btn" href="index.php">Bỏ lọc</a></form><p class="small muted" data-search-status role="status" aria-live="polite"><?= (int)$data['total'] ?> nhà cung cấp</p><div id="catalog-results"><div class="supplier-cards">
<?php if (!$data['rows']): ?><p class="empty">Không tìm thấy nhà cung cấp.</p><?php endif; ?>
<?php foreach ($data['rows'] as $partner): ?><article class="partner-tile"><h2><?= e($partner['name']) ?></h2><p class="muted"><?= e($partner['code']) ?> · <?= e($partner['category_name']) ?></p><p><?= $partner['avg_score']===null?'Chưa có đánh giá':number_format((float)$partner['avg_score'],2).' / 5 · '.(int)$partner['review_count'].' lượt đánh giá' ?></p><div class="actions"><a href="index.php?action=request&category_id=<?= (int)$partner['category_id'] ?>">Gửi nhu cầu trong nhóm này</a></div></article><?php endforeach; ?>
</div><div class="pagination"><span><?= (int)$data['total'] ?> nhà cung cấp · Trang <?= (int)$data['page'] ?>/<?= (int)$data['pages'] ?></span><div>
<?php foreach ([$data['page']-1=>'← Trước',$data['page']+1=>'Sau →'] as $page=>$label): if ($page<1 || $page>$data['pages']) continue; ?><a class="btn" href="index.php?<?= e(http_build_query(['q'=>$data['q'],'category_id'=>$data['category_id'],'page'=>$page])) ?>"><?= e($label) ?></a> <?php endforeach; ?></div></div>
</div></section>
<?php ajax_search('catalog-filter','catalog-results'); page_footer(); ?>
