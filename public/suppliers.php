<?php
require __DIR__.'/../includes/bootstrap.php';
require_login();
$pageAction=input('action',$_GET) ?: 'list';
function supplier_filters(array $source): array {
    $category=filter_var(input('category_id',$source), FILTER_VALIDATE_INT);
    $status=input('status',$source); $rating=input('rating',$source);
    return ['q'=>substr(input('q',$source),0,200),
        'category_id'=>$category && $category>0 ? (int)$category : 0,
        'status'=>in_array($status,['active','inactive'],true)?$status:'',
        'rating'=>in_array($rating,['low','good','unrated'],true)?$rating:''];
}
function supplier_where(array $f): array {
    $parts=[]; $params=[];
    if($f['q']!=='') {
        $parts[]='(s.code LIKE ? OR s.name LIKE ? OR s.phone LIKE ? OR s.tax_code LIKE ?)';
        for($i=0;$i<4;$i++) $params[]='%'.$f['q'].'%';
    }
    if($f['category_id']) {$parts[]='s.category_id=?';$params[]=$f['category_id'];}
    if($f['status']!=='') {$parts[]='s.status=?';$params[]=$f['status'];}
    if($f['rating']==='low') $parts[]='r.avg_score < 3';
    if($f['rating']==='good') $parts[]='r.avg_score >= 4';
    if($f['rating']==='unrated') $parts[]='r.avg_score IS NULL';
    return [$parts?' WHERE '.implode(' AND ',$parts):'', $params];
}
function supplier_page(PDO $pdo,array $source): array {
    $filters=supplier_filters($source); [$where,$params]=supplier_where($filters);
    $base=supplier_select().$where;
    $total=(int)one($pdo,'SELECT COUNT(*) AS total FROM ('.$base.') result',$params)['total'];
    $pages=max(1,(int)ceil($total/8));
    $page=max(1,min($pages,(int)input('page',$source)));
    $offset=($page-1)*8; // Số nguyên tính trên server, không đưa chuỗi người dùng vào LIMIT.
    $rows=all_rows($pdo,$base." ORDER BY s.id DESC LIMIT 8 OFFSET $offset",$params);
    return compact('filters','total','pages','page','rows');
}
function validate_supplier(PDO $pdo,array $data,int $id): array {
    $errors=[];
    if(!preg_match('/^[A-Z0-9-]{3,20}$/',$data['code'])) $errors[]='Mã NCC: 3–20 ký tự A–Z, số hoặc dấu gạch ngang.';
    if(text_length($data['name'])<2 || text_length($data['name'])>150) $errors[]='Tên phải dài 2–150 ký tự.';
    if(!one($pdo,'SELECT id FROM categories WHERE id=?',[$data['category_id']])) $errors[]='Hãy chọn nhóm hợp lệ.';
    if(!preg_match('/^[0-9+(). -]{8,20}$/',$data['phone'])) $errors[]='Số điện thoại phải có 8–20 ký tự hợp lệ.';
    if($data['email']!=='' && (!filter_var($data['email'],FILTER_VALIDATE_EMAIL) || strlen($data['email'])>150)) $errors[]='Email không hợp lệ.';
    if($data['tax_code']!=='' && !preg_match('/^[0-9]{10}(-?[0-9]{3})?$/',$data['tax_code'])) $errors[]='Mã số thuế gồm 10 hoặc 13 chữ số (có thể có dấu - trước 3 số cuối).';
    foreach(['contact_name'=>100,'address'=>255,'note'=>2000] as $key=>$max) {
        if(text_length($data[$key])>$max) $errors[]="Trường $key không được vượt quá $max ký tự.";
    }
    if(!in_array($data['status'],['active','inactive'],true)) $errors[]='Trạng thái không hợp lệ.';
    if(one($pdo,'SELECT id FROM suppliers WHERE code=? AND id<>?',[$data['code'],$id])) $errors[]='Mã nhà cung cấp đã tồn tại.';
    if($data['tax_code']!=='' && one($pdo,'SELECT id FROM suppliers WHERE tax_code=? AND id<>?',[$data['tax_code'],$id])) $errors[]='Mã số thuế đã tồn tại.';
    return $errors;
}


// FORM NCC: GET không có id = thêm; có id = sửa.
if ($pageAction==='form') {

$id=isset($_GET['id'])?positive_id('id',$_GET):0;
$values=['code'=>'','name'=>'','category_id'=>'','contact_name'=>'','phone'=>'','email'=>'','address'=>'','tax_code'=>'','status'=>'active','note'=>''];
if($id) {$record=one($pdo,'SELECT * FROM suppliers WHERE id=?',[$id]);if(!$record) not_found();$values=array_merge($values,$record);}
$title=$id?'Sửa nhà cung cấp':'Thêm nhà cung cấp';$errors=[];
// LƯU NCC: POST -> kiểm tra -> INSERT hoặc UPDATE.
if($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 foreach(['code','name','category_id','contact_name','phone','email','address','tax_code','status','note'] as $key) $values[$key]=input($key,$_POST);
 $values['code']=strtoupper($values['code']);$values['tax_code']=str_replace('-','',$values['tax_code']);
 $errors=validate_supplier($pdo,$values,$id);
 if(!$errors) {
  $params=[$values['code'],$values['name'],$values['category_id'],$values['contact_name'],$values['phone'],$values['email'],$values['address'],$values['tax_code']?:null,$values['status'],$values['note']];
  try {
   if($id) { $params[]=$id;execute($pdo,'UPDATE suppliers SET code=?,name=?,category_id=?,contact_name=?,phone=?,email=?,address=?,tax_code=?,status=?,note=? WHERE id=?',$params); }
   else {execute($pdo,'INSERT INTO suppliers (code,name,category_id,contact_name,phone,email,address,tax_code,status,note) VALUES (?,?,?,?,?,?,?,?,?,?)',$params);$id=(int)$pdo->lastInsertId();}
   flash('Đã lưu nhà cung cấp.');redirect('suppliers.php?action=detail&id='.$id);
  } catch(PDOException $ex) {if($ex->getCode()==='23000') $errors[]='Mã NCC/mã số thuế bị trùng hoặc nhóm đã bị xóa. Hãy kiểm tra lại.'; else throw $ex;}
 }
}
$categories=all_rows($pdo,'SELECT * FROM categories ORDER BY name');
page_header($title); ?>
<section class="panel"><?php show_errors($errors); ?><p class="muted">Các trường có dấu * là bắt buộc.</p>
<?php if(!$categories): ?><div class="alert error">Cần <a href="categories.php">tạo nhóm cung cấp</a> trước khi thêm nhà cung cấp.</div><?php endif; ?>
<form method="post"><?php csrf_field(); ?><div class="form-grid">
<label>Mã nhà cung cấp *<input name="code" value="<?= e($values['code']) ?>" required maxlength="20" placeholder="VD: NCC011"></label>
<label>Tên nhà cung cấp *<input name="name" value="<?= e($values['name']) ?>" required maxlength="150"></label>
<label>Nhóm cung cấp *<select name="category_id" required><option value="">Chọn nhóm</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $values['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
<label>Người liên hệ<input name="contact_name" value="<?= e($values['contact_name']) ?>" maxlength="100"></label>
<label>Số điện thoại *<input name="phone" value="<?= e($values['phone']) ?>" required maxlength="20" type="tel"></label>
<label>Email<input name="email" value="<?= e($values['email']) ?>" maxlength="150" type="email"></label>
<label>Mã số thuế<input name="tax_code" value="<?= e($values['tax_code']) ?>" maxlength="14" placeholder="10 hoặc 13 chữ số"></label>
<label>Trạng thái<select name="status"><?php foreach(['active'=>'Đang hợp tác','inactive'=>'Ngừng hợp tác'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $values['status']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label class="span-2">Địa chỉ<input name="address" value="<?= e($values['address']) ?>" maxlength="255"></label>
<label class="span-2">Ghi chú<textarea name="note" rows="4" maxlength="2000"><?= e($values['note']) ?></textarea></label></div>
<div class="form-actions"><button class="btn primary">Lưu nhà cung cấp</button><a class="btn" href="suppliers.php">Hủy</a></div></form></section>
<?php page_footer(); ?>
<?php
    return;
}

// XÓA NCC: POST lần 1 mở xác nhận; POST confirm=1 mới DELETE.
if ($pageAction==='delete') {
require_post();
verify_csrf();
$id=positive_id('id',$_POST);
$record=one($pdo,'SELECT id,name FROM suppliers WHERE id=?',[$id]);
if(!$record) not_found();
if(input('confirm',$_POST)!=='1') {
    confirm_delete($record['name'],'suppliers.php?action=delete',['id'=>$id],'suppliers.php');
    return;
}
try {
    execute($pdo,'DELETE FROM suppliers WHERE id=?',[$id]);
    flash('Đã xóa nhà cung cấp.');
} catch(PDOException $ex) {
    if($ex->getCode()==='23000') flash('Nhà cung cấp đã có đánh giá hoặc báo giá. Hãy chuyển sang Ngừng hợp tác để giữ lịch sử.','error');
    else throw $ex;
}
redirect('suppliers.php');
    return;
}

// CHI TIẾT NCC: đọc một NCC và lịch sử đánh giá.
if ($pageAction==='detail') {
$id=positive_id('id',$_GET);
$s=one($pdo,supplier_select().' WHERE s.id=?',[$id]);if(!$s) not_found();$title=$s['name'];
$reviews=all_rows($pdo,'SELECT r.*,u.full_name,(quality+delivery+price)/3.0 score FROM reviews r JOIN users u ON u.id=r.user_id WHERE supplier_id=? ORDER BY review_date DESC,r.id DESC',[$id]);
page_header($title); ?>
<div class="toolbar"><a href="suppliers.php">← Danh sách nhà cung cấp</a><a class="btn primary" href="suppliers.php?action=form&id=<?= $id ?>">Sửa thông tin</a></div>
<div class="two-columns"><section class="panel"><div class="section-title"><h2>Thông tin đối tác</h2><span class="badge <?= $s['status']==='active'?'good':'neutral' ?>"><?= e(status_label($s['status'])) ?></span></div>
<dl class="details"><?php foreach(['code'=>'Mã NCC','category_name'=>'Nhóm','contact_name'=>'Người liên hệ','phone'=>'Điện thoại','email'=>'Email','tax_code'=>'Mã số thuế','address'=>'Địa chỉ','note'=>'Ghi chú'] as $k=>$label): ?><dt><?= e($label) ?></dt><dd><?= nl2br(e($s[$k] ?: '—')) ?></dd><?php endforeach; ?></dl></section>
<section class="panel rating-card"><div class="big-score"><?= $s['avg_score']===null?'—':number_format((float)$s['avg_score'],2) ?><span> / 5</span></div><h2><?= e(rating_label($s['avg_score'])) ?></h2><p class="muted"><?= (int)$s['review_count'] ?> lượt đánh giá · 3 tiêu chí</p><a class="btn primary" href="suppliers.php?action=review&supplier_id=<?= $id ?>">Thêm đánh giá</a><p class="small muted">Điểm trung bình của các lượt đánh giá.</p></section></div>
<section class="panel"><h2>Lịch sử đánh giá</h2><div class="table-wrap"><table><thead><tr><th>Ngày / Người đánh giá</th><th>Chất lượng</th><th>Giao hàng</th><th>Giá cả</th><th>Trung bình</th><th>Nhận xét</th><th>Thao tác</th></tr></thead><tbody>
<?php if(!$reviews): ?><tr><td colspan="7" class="empty">Chưa có đánh giá. Thêm đánh giá đầu tiên cho đối tác này.</td></tr><?php endif; ?>
<?php foreach($reviews as $r): ?><tr><td><?= e(date('d/m/Y',strtotime($r['review_date']))) ?><small><?= e($r['full_name']) ?></small></td><td><?= (int)$r['quality'] ?></td><td><?= (int)$r['delivery'] ?></td><td><?= (int)$r['price'] ?></td><td><strong><?= number_format((float)$r['score'],2) ?></strong></td><td class="comment-cell"><?= nl2br(e($r['comment'])) ?></td><td><div class="row-actions"><a class="btn compact" href="suppliers.php?action=review&id=<?= (int)$r['id'] ?>">Sửa</a><form method="post" action="suppliers.php?action=delete_review"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="link danger">Xóa</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php page_footer(); ?>
<?php
    return;
}

// ĐÁNH GIÁ: thêm/sửa dùng chung form và POST về chính URL.
if ($pageAction==='review') {

$id=isset($_GET['id'])?positive_id('id',$_GET):0;
$values=['quality'=>'3','delivery'=>'3','price'=>'3','review_date'=>date('Y-m-d'),'comment'=>''];
if($id) {$record=one($pdo,'SELECT * FROM reviews WHERE id=?',[$id]);if(!$record) not_found();$values=array_merge($values,$record);$supplierId=(int)$record['supplier_id'];}
else $supplierId=positive_id('supplier_id',$_GET);
$supplier=one($pdo,'SELECT id,name FROM suppliers WHERE id=?',[$supplierId]);if(!$supplier) not_found();
$title=$id?'Sửa đánh giá':'Thêm đánh giá';$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();foreach(['quality','delivery','price','review_date','comment'] as $key) $values[$key]=input($key,$_POST);
 foreach(['quality','delivery','price'] as $key) if(!in_array($values[$key],['1','2','3','4','5'],true)) $errors[]='Điểm mỗi tiêu chí phải là số nguyên từ 1 đến 5.';
 $date=DateTime::createFromFormat('!Y-m-d',$values['review_date']);
 if(!$date || $date->format('Y-m-d')!==$values['review_date'] || $values['review_date']>date('Y-m-d') || $values['review_date']<'1000-01-01') $errors[]='Ngày đánh giá không hợp lệ hoặc ở tương lai.';
 if(text_length($values['comment'])>1000) $errors[]='Nhận xét tối đa 1000 ký tự.';
 if(!$errors) {
  $params=[$values['quality'],$values['delivery'],$values['price'],$values['review_date'],$values['comment']];
  if($id) {$params[]=$id;execute($pdo,'UPDATE reviews SET quality=?,delivery=?,price=?,review_date=?,comment=? WHERE id=?',$params);}
  else {$params[]=$supplierId;$params[]=$_SESSION['user_id'];execute($pdo,'INSERT INTO reviews (quality,delivery,price,review_date,comment,supplier_id,user_id) VALUES (?,?,?,?,?,?,?)',$params);}
  flash('Đã lưu đánh giá. Điểm trung bình được tính lại tự động.');redirect('suppliers.php?action=detail&id='.$supplierId);
 }
}
page_header($title); ?>
<section class="panel narrow"><h2><?= e($supplier['name']) ?></h2><p class="muted">1 = Rất kém · 2 = Kém · 3 = Đạt · 4 = Tốt · 5 = Rất tốt.<br>Điểm giá cả càng cao nghĩa là giá càng hợp lý.</p><?php show_errors($errors); ?>
<form method="post" id="review-form"><?php csrf_field(); ?><div class="three-columns"><?php foreach(['quality'=>'Chất lượng','delivery'=>'Giao hàng','price'=>'Giá cả'] as $key=>$label): ?><label><?= e($label) ?><select name="<?= e($key) ?>" class="score-input" required><?php for($n=1;$n<=5;$n++): ?><option value="<?= $n ?>" <?= $values[$key]==$n?'selected':'' ?>><?= $n ?> / 5</option><?php endfor; ?></select></label><?php endforeach; ?></div>
<label>Ngày đánh giá<input type="date" name="review_date" value="<?= e($values['review_date']) ?>" max="<?= date('Y-m-d') ?>" required></label>
<label>Nhận xét<textarea name="comment" maxlength="1000" rows="4"><?= e($values['comment']) ?></textarea></label><div class="form-actions"><button class="btn primary">Lưu đánh giá</button><a class="btn" href="suppliers.php?action=detail&id=<?= $supplierId ?>">Hủy</a></div></form></section>
<?php page_footer(); ?>
<?php
    return;
}

if ($pageAction==='delete_review') {
require_post();verify_csrf();$id=positive_id('id',$_POST);
$record=one($pdo,'SELECT supplier_id FROM reviews WHERE id=?',[$id]);
if(!$record) not_found();
$back='suppliers.php?action=detail&id='.(int)$record['supplier_id'];
if(input('confirm',$_POST)!=='1') {
    confirm_delete('Xóa đánh giá','suppliers.php?action=delete_review',['id'=>$id],$back);
    return;
}
execute($pdo,'DELETE FROM reviews WHERE id=?',[$id]);
flash('Đã xóa đánh giá.');redirect($back);
    return;
}

// XUẤT CSV: cùng bộ lọc, không giới hạn theo trang.
if ($pageAction==='export') {

[$where,$params]=supplier_where(supplier_filters($_GET));
$rows=all_rows($pdo,supplier_select().$where.' ORDER BY s.id DESC',$params);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="nha-cung-cap-'.date('Y-m-d').'.csv"');
$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF"); // BOM để Excel nhận tiếng Việt.
fputcsv($out,['Mã NCC','Tên NCC','Nhóm','Người liên hệ','Điện thoại','Email','Mã số thuế','Địa chỉ','Trạng thái','Điểm TB','Số đánh giá'],',','"','');
foreach($rows as $s) {
 $line=[$s['code'],$s['name'],$s['category_name'],$s['contact_name'],$s['phone'],$s['email'],$s['tax_code'],$s['address'],status_label($s['status']),$s['avg_score']===null?'':number_format((float)$s['avg_score'],2,'.',''),$s['review_count']];
 fputcsv($out,array_map('csv_safe',$line),',','"','');
}
fclose($out);exit;
    return;
}

if($pageAction!=='list') not_found();

// TÌM KIẾM VÀ LỌC: nhận GET -> WHERE -> SELECT -> HTML. AJAX dùng lại chính trang này.
$title='Nhà cung cấp';
$data=supplier_page($pdo,$_GET); $filters=$data['filters'];
$categories=all_rows($pdo,'SELECT * FROM categories ORDER BY name');
page_header($title); ?>
<div class="toolbar"><div><a id="export-link" class="btn" href="suppliers.php?action=export&<?= e(http_build_query($filters)) ?>">Xuất CSV</a> <a class="btn primary" href="suppliers.php?action=form">Thêm nhà cung cấp</a></div></div>
<section class="panel"><form id="filter-form" class="filters" method="get" action="suppliers.php">
<label class="search">Tìm kiếm<input name="q" maxlength="200" value="<?= e($filters['q']) ?>" placeholder="Mã, tên, điện thoại, mã số thuế…"></label>
<label>Nhóm<select name="category_id"><option value="">Tất cả nhóm</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $filters['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
<label>Trạng thái<select name="status"><option value="">Tất cả trạng thái</option><?php foreach(['active'=>'Đang hợp tác','inactive'=>'Ngừng hợp tác'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $filters['status']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>Đánh giá<select name="rating"><option value="">Tất cả mức điểm</option><?php foreach(['good'=>'Ưu tiên (≥ 4)','low'=>'Cần xem xét (< 3)','unrated'=>'Chưa đánh giá'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $filters['rating']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<button class="btn primary">Tìm kiếm / Lọc</button><a class="btn" href="suppliers.php">Bỏ lọc</a></form>
<p class="small muted" data-search-status role="status" aria-live="polite"><?= (int)$data['total'] ?> nhà cung cấp</p>
<div id="supplier-results"><div class="table-wrap"><table><thead><tr><th>Mã / Nhà cung cấp</th><th>Nhóm</th><th>Liên hệ</th><th>Điểm</th><th>Trạng thái</th></tr></thead><tbody>
<?php if(!$data['rows']): ?><tr><td colspan="5" class="empty">Không tìm thấy nhà cung cấp. Thử đổi bộ lọc hoặc thêm mới.</td></tr><?php endif; ?>
<?php foreach($data['rows'] as $s): ?><tr>
<td><small><?= e($s['code']) ?></small><a class="name-link" href="suppliers.php?action=detail&id=<?= (int)$s['id'] ?>"><?= e($s['name']) ?></a><div class="row-actions supplier-actions"><a class="btn compact" href="suppliers.php?action=form&id=<?= (int)$s['id'] ?>" aria-label="Sửa <?= e($s['name']) ?>">Sửa</a><form action="suppliers.php?action=delete" method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="link danger">Xóa</button></form></div></td><td><?= e($s['category_name']) ?></td><td><?= e($s['phone']) ?><small><?= e($s['contact_name']) ?></small></td>
<td><strong><?= $s['avg_score']===null?'—':number_format((float)$s['avg_score'],2).' / 5' ?></strong><small class="<?= $s['avg_score']!==null && $s['avg_score']<3?'text-warning':'' ?>"><?= e(rating_label($s['avg_score'])) ?></small></td>
<td><span class="badge <?= $s['status']==='active'?'good':'neutral' ?>"><?= e(status_label($s['status'])) ?></span></td>
</tr><?php endforeach; ?></tbody></table></div>
<div class="pagination"><span><?= (int)$data['total'] ?> nhà cung cấp · Trang <?= (int)$data['page'] ?>/<?= (int)$data['pages'] ?></span><div>
<?php if($data['page']>1): ?><a class="btn" href="suppliers.php?<?= e(http_build_query(array_merge($data['filters'],['page'=>$data['page']-1]))) ?>">← Trước</a><?php endif; ?>
<?php if($data['page']<$data['pages']): ?><a class="btn" href="suppliers.php?<?= e(http_build_query(array_merge($data['filters'],['page'=>$data['page']+1]))) ?>">Sau →</a><?php endif; ?></div></div>
</div></section>
<?php ajax_search('filter-form','supplier-results'); page_footer(); ?>
