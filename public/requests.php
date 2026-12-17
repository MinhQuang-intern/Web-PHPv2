<?php
require __DIR__.'/../includes/bootstrap.php';
require_login();


// Hiển thị bảng so sánh; cùng file để dễ tìm khi trình bày.
function comparison_table(array $request,array $quotes,array $weights,array $analysis,string $evaluatedOn): void {
?><?php $canChoose=$request['status']==='processing' && count($quotes)>=2 && (bool)$analysis['eligible']; ?>
<div class="section-title"><div><h2><?= count($analysis['eligible']) ?> đạt · <?= count($analysis['rejected']) ?> không đạt</h2></div><span class="badge neutral">Giá <?= (int)$weights['price'] ?>% · Giao <?= (int)$weights['delivery'] ?>% · Bảo hành <?= (int)$weights['warranty'] ?>%</span></div>
<p class="muted">Tính theo ngày <?= e(date('d/m/Y',strtotime($evaluatedOn))) ?>. Còn <?= max(0,$analysis['remaining']) ?> ngày đến hạn cần hàng. </p>
<?php if (count($quotes)<2): ?><div class="alert">Cần lưu ít nhất 2 báo giá để chốt.</div><?php endif; ?>
<?php if ($analysis['leaders']): ?><div class="alert"><strong>Đề xuất<?= count($analysis['leaders'])>1?' đồng điểm':'' ?>: <?= e(implode(', ',array_column($analysis['leaders'],'name'))) ?></strong><p>Điểm cao nhất <?= number_format($analysis['eligible'][0]['score'],2) ?>/100. </p></div><?php else: ?><div class="alert error">Chưa có báo giá đáp ứng điều kiện.</div><?php endif; ?>
<?php if ($canChoose): ?><form method="post" action="requests.php?id=<?= (int)$request['id'] ?>"><?php csrf_field(); ?><input type="hidden" name="action" value="choose"><input type="hidden" name="version" value="<?= (int)$request['version'] ?>"><?php foreach ($weights as $key=>$weight): ?><input type="hidden" name="<?= e($key) ?>_weight" value="<?= (int)$weight ?>"><?php endforeach; ?><?php endif; ?>
<?php if ($analysis['eligible']): ?><div class="table-wrap"><table><thead><tr><?php if ($canChoose): ?><th>Chọn</th><?php endif; ?><th>Nhà cung cấp</th><th>Tổng tiền</th><th>Giao</th><th>Bảo hành</th><th>Điểm giá</th><th>Điểm giao</th><th>Điểm BH</th><th>Tổng /100</th></tr></thead><tbody><?php foreach ($analysis['eligible'] as $index=>$quote): ?><tr><?php if ($canChoose): ?><td class="choice-cell"><input type="radio" name="quote_id" value="<?= (int)$quote['id'] ?>" required aria-label="Chọn <?= e($quote['name']) ?>"></td><?php endif; ?><td><strong><?= e($quote['name']) ?></strong><small><?= e($quote['supplier_code']) ?></small></td><td><?= vnd($quote['total']) ?></td><td><?= (int)$quote['days'] ?> ngày</td><td><?= (int)$quote['warranty'] ?> tháng</td><td><?= number_format($quote['price_score'],2) ?></td><td><?= number_format($quote['delivery_score'],2) ?></td><td><?= number_format($quote['warranty_score'],2) ?></td><td><strong><?= number_format($quote['score'],2) ?></strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if ($canChoose): ?><label class="decision-reason">Lý do lựa chọn *<textarea name="reason" minlength="10" maxlength="2000" rows="3" required placeholder="Giải thích vì sao phương án này đáp ứng nhu cầu…"></textarea><small>Lý do này sẽ hiển thị cho khách.</small></label><button class="btn primary" type="submit"> Chốt và công bố kết quả</button></form><?php endif; ?>
<?php if ($analysis['rejected']): ?><h3 class="rejected-heading">Các phương án không đạt</h3><div class="table-wrap"><table><thead><tr><th>Nhà cung cấp</th><th>Tổng tiền</th><th>Lý do không đạt</th></tr></thead><tbody><?php foreach ($analysis['rejected'] as $quote): ?><tr><td><?= e($quote['name']) ?></td><td><?= vnd($quote['total']) ?></td><td><?php foreach ($quote['reasons'] as $reason): ?><span class="rejection-reason"><?= e($reason) ?></span><?php endforeach; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<details class="formula-panel"><summary>Công thức tính điểm</summary><p class="small muted">Điểm giá = tổng thấp nhất / tổng đang xét × 100. Điểm giao = ngày ít nhất / ngày đang xét × 100. Điểm bảo hành = tháng đang xét / tháng cao nhất × 100 (tất cả 0 tháng thì bằng nhau). Tổng điểm là trung bình theo trọng số; xếp hạng theo số chưa làm tròn.</p></details>
<?php
}

// CHI TIẾT VÀ XỬ LÝ YÊU CẦU: id có trên URL.
if (isset($_GET['id'])) {


$id=positive_id('id',$_GET);$errors=[];$postedRows=null;$previewWeights=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();$action=input('action',$_POST);
    try {
        $pdo->beginTransaction();$locked=locked_request($pdo,$id,$_POST);
        if ($action==='compare') {
            if ($locked['status']!=='processing') throw new DomainException('Chỉ so sánh yêu cầu đang tư vấn.');
            $previewWeights=read_weights($_POST,$errors);
            if (!$errors && isset($_POST['quotes'])) { save_request_quotes($pdo,$locked,$_POST); }
            if ($errors) throw new DomainException(array_shift($errors));
        } elseif ($action==='start') {
            if ($locked['status']!=='new') throw new DomainException('Chỉ tiếp nhận yêu cầu mới.');
            execute($pdo,"UPDATE purchase_requests SET status='processing',processing_at=NOW(),version=version+1 WHERE id=?",[$id]);
        } elseif ($action==='save_quotes') save_request_quotes($pdo,$locked,$_POST);
        elseif ($action==='choose') choose_request_quote($pdo,$locked,$_POST);
        elseif ($action==='cancel') {
            if (!in_array($locked['status'],['new','processing'],true)) throw new DomainException('Yêu cầu đã kết thúc, không thể đổi trạng thái.');
            $reason=input('reason',$_POST);
            if (text_length($reason)<10||text_length($reason)>2000) throw new DomainException('Lý do dừng xử lý cần dài 10–2000 ký tự.');
            execute($pdo,"UPDATE purchase_requests SET status='cancelled',response_note=?,resolved_at=NOW(),version=version+1 WHERE id=?",[$reason,$id]);
        } else throw new DomainException('Thao tác không hợp lệ.');
        $pdo->commit();
        if ($action!=='compare') {flash($action==='choose'?'Đã chốt kết quả. Khách có thể xem bằng mã tra cứu.':'Đã cập nhật yêu cầu.');redirect('requests.php?id='.$id.'#comparison');}
    } catch (DomainException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();$errors[]=$ex->getMessage();
        if (in_array($action,['save_quotes','compare'],true) && is_array($_POST['quotes']??null)) $postedRows=$_POST['quotes'];
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
$request=one($pdo,'SELECT r.*,c.name category_name FROM purchase_requests r JOIN categories c ON c.id=r.category_id WHERE r.id=?',[$id]);
if (!$request) not_found();
$title='Yêu cầu #'.$id;
$quotes=request_quotes($pdo,$request);
$suppliers=all_rows($pdo,"SELECT id,name,code FROM suppliers WHERE status='active' AND category_id=? ORDER BY name",[$request['category_id']]);
$decision=one($pdo,'SELECT d.*,q.supplier_name,q.price,q.shipping,q.days,q.warranty,u.full_name FROM quote_decisions d JOIN supplier_quotes q ON q.id=d.quote_id JOIN users u ON u.id=d.chosen_by WHERE d.request_id=?',[$id]);
$weights=['price'=>(int)$request['price_weight'],'delivery'=>(int)$request['delivery_weight'],'warranty'=>(int)$request['warranty_weight']];
if ($previewWeights && !$errors) $weights=$previewWeights;
$evaluatedOn=$decision['evaluated_on']??date('Y-m-d');
$analysis=analyze_request_quotes($request,$quotes,$weights,$evaluatedOn,$request['status']==='completed');
$weightValues=$weights;
if ($_SERVER['REQUEST_METHOD']==='POST' && $action==='compare') foreach (['price','delivery','warranty'] as $key) $weightValues[$key]=input($key.'_weight',$_POST);
page_header($title); ?>
<div class="toolbar"><a href="requests.php">← Danh sách yêu cầu</a><span class="badge <?= request_badge($request['status']) ?>"><?= e(request_status($request['status'])) ?></span></div><?php show_errors($errors); ?>
<div class="two-columns"><section class="panel"><h2><?= e($request['item']) ?></h2><dl class="details"><?php foreach (['customer_name'=>'Khách hàng','phone'=>'Điện thoại','email'=>'Email','category_name'=>'Nhóm cung cấp','specification'=>'Quy cách'] as $key=>$label): ?><dt><?= e($label) ?></dt><dd><?= nl2br(e($request[$key]?:'—')) ?></dd><?php endforeach; ?></dl></section>
<section class="panel request-guide"><h2>Điều kiện</h2><dl class="details"><dt>Số lượng</dt><dd><?= (int)$request['quantity'] ?></dd><dt>Tổng ngân sách</dt><dd><strong><?= vnd($request['budget']) ?></strong></dd><dt>Ngày cần hàng</dt><dd><?= e(date('d/m/Y',strtotime($request['needed_by']))) ?></dd><dt>Bảo hành</dt><dd>Tối thiểu <?= (int)$request['min_warranty'] ?> tháng</dd></dl><p class="small muted">Ngày giao tính từ ngày so sánh. Đơn giá gồm thuế; vận chuyển cho cả đơn.</p></section></div>
<?php if ($request['status']==='new'): ?><section class="panel"><h2>Tiếp nhận yêu cầu</h2><form method="post"><?php csrf_field(); ?><input type="hidden" name="action" value="start"><input type="hidden" name="version" value="<?= (int)$request['version'] ?>"><button class="btn primary">Tiếp nhận và tư vấn</button></form></section><?php endif; ?>
<?php if ($request['status']==='processing'):
$quoteRows=array_fill(0,5,['supplier_id'=>'','price'=>'','shipping'=>'','days'=>'','warranty'=>'']);
foreach (array_slice($postedRows??$quotes,0,5) as $i=>$row) if (is_array($row)) foreach ($quoteRows[$i] as $key=>$value) $quoteRows[$i][$key]=input($key,$row);
?>
<form method="post" id="consultation-form"><section class="panel"><div class="section-title"><div><h2>Báo giá cho yêu cầu này</h2></div><span class="badge neutral"><?= count($quotes) ?> báo giá đã lưu</span></div><p class="muted">Lưu ít nhất 2 báo giá để chốt. Để trống toàn bộ dòng muốn bỏ.</p>
<?php csrf_field(); ?><input type="hidden" name="version" value="<?= (int)$request['version'] ?>"><div class="table-wrap quote-table"><table><thead><tr><th>Nhà cung cấp trong nhóm</th><th>Đơn giá (VNĐ)</th><th>Vận chuyển (VNĐ)</th><th>Giao (ngày)</th><th>Bảo hành (tháng)</th></tr></thead><tbody>
<?php foreach ($quoteRows as $i=>$row): ?><tr><td><select name="quotes[<?= $i ?>][supplier_id]" aria-label="Nhà cung cấp dòng <?= $i+1 ?>"><option value="">Chọn nhà cung cấp</option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int)$supplier['id'] ?>" <?= $row['supplier_id']==(string)$supplier['id']?'selected':'' ?>><?= e($supplier['code'].' · '.$supplier['name']) ?></option><?php endforeach; ?><?php if ($row['supplier_id']!=='' && !in_array((int)$row['supplier_id'],array_map('intval',array_column($suppliers,'id')),true)): ?><option selected value="<?= e($row['supplier_id']) ?>">Không còn hợp tác / không đúng nhóm</option><?php endif; ?></select></td><?php foreach (['price'=>[1,1000000000000,'Đơn giá'],'shipping'=>[0,1000000000000,'Phí vận chuyển'],'days'=>[1,3650,'Ngày giao'],'warranty'=>[0,1200,'Bảo hành']] as $key=>$range): ?><td><input type="number" name="quotes[<?= $i ?>][<?= e($key) ?>]" min="<?= $range[0] ?>" max="<?= $range[1] ?>" step="1" value="<?= e($row[$key]) ?>" aria-label="<?= e($range[2]) ?> dòng <?= $i+1 ?>"></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><div class="form-actions"><button class="btn primary" type="submit" name="action" value="save_quotes">Lưu các báo giá</button></div></section>
<section class="panel" id="comparison"><h2>So sánh báo giá</h2><div class="three-columns weight-grid"><?php foreach (['price'=>'Giá (%)','delivery'=>'Thời gian giao (%)','warranty'=>'Bảo hành (%)'] as $key=>$label): ?><label class="weight-card"><?= e($label) ?><input type="number" name="<?= e($key) ?>_weight" min="0" max="100" required value="<?= e($weightValues[$key]) ?>"></label><?php endforeach; ?></div><div class="form-actions"><button class="btn primary" type="submit" name="action" value="compare">Lưu và tính đề xuất</button><span class="small muted">Tổng trọng số phải bằng 100%.</span></div></section></form><section class="panel"><div id="request-comparison-results"><?php comparison_table($request,$quotes,$weights,$analysis,$evaluatedOn); ?></div></section>
<?php endif; ?>
<?php if ($decision): ?><section class="panel"><h2><?= e($decision['supplier_name']) ?></h2><div class="alert"><strong><?= vnd((int)$decision['price']*(int)$request['quantity']+(int)$decision['shipping']) ?> · Giao <?= (int)$decision['days'] ?> ngày · Bảo hành <?= (int)$decision['warranty'] ?> tháng</strong><p><?= nl2br(e($decision['reason'])) ?></p></div><p class="muted">Chốt bởi <?= e($decision['full_name']) ?> lúc <?= e(date('d/m/Y H:i',strtotime($decision['created_at']))) ?>. </p><details><summary>Xem bảng so sánh tại thời điểm chốt</summary><?php comparison_table($request,$quotes,$weights,$analysis,$evaluatedOn); ?></details></section><?php endif; ?>
<?php if ($request['status']==='cancelled'): ?><div class="alert error"><strong>Đã dừng xử lý</strong><p><?= nl2br(e($request['response_note'])) ?></p></div><?php endif; ?>
<?php if (in_array($request['status'],['new','processing'],true)): ?><section class="panel"><details><summary>Dừng xử lý yêu cầu</summary><form method="post"><?php csrf_field(); ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="version" value="<?= (int)$request['version'] ?>"><label>Lý do công khai cho khách<textarea name="reason" rows="2" required minlength="10" maxlength="2000"></textarea></label><button class="btn" type="submit">Xác nhận dừng xử lý</button></form></details></section><?php endif; ?>
<?php page_footer(); ?>
<?php
    return;
}

// DANH SÁCH YÊU CẦU: tìm kiếm/lọc bằng GET.


$title='Yêu cầu khách hàng'; $q=substr(input('q',$_GET),0,150); $status=input('status',$_GET);
$where=[]; $params=[];
if ($q!=='') { $where[]='(r.item LIKE ? OR r.customer_name LIKE ?)'; $params[]='%'.$q.'%'; $params[]='%'.$q.'%'; }
if (in_array($status,['new','processing','completed','cancelled'],true)) { $where[]='r.status=?'; $params[]=$status; } else $status='';
$sqlWhere=$where?' WHERE '.implode(' AND ',$where):'';
$total=(int)one($pdo,'SELECT COUNT(*) total FROM purchase_requests r'.$sqlWhere,$params)['total'];
$pages=max(1,(int)ceil($total/10));$page=max(1,min($pages,(int)input('page',$_GET)));$offset=($page-1)*10;
$rows=all_rows($pdo,'SELECT r.*,c.name category_name,(SELECT COUNT(*) FROM supplier_quotes q WHERE q.request_id=r.id) quote_count FROM purchase_requests r JOIN categories c ON c.id=r.category_id'.$sqlWhere." ORDER BY r.id DESC LIMIT 10 OFFSET $offset",$params);
$counts=one($pdo,"SELECT COUNT(*) total,COALESCE(SUM(status='new'),0) fresh,COALESCE(SUM(status='processing'),0) processing,COALESCE(SUM(status='completed'),0) completed FROM purchase_requests");
page_header($title); ?>
<div class="stats"><?php foreach ([['Tổng yêu cầu',$counts['total']],['Mới tiếp nhận',$counts['fresh']],['Đang tư vấn',$counts['processing']],['Đã có kết quả',$counts['completed']]] as $stat): ?><article class="stat"><span><?= e($stat[0]) ?></span><strong><?= (int)$stat[1] ?></strong></article><?php endforeach; ?></div>
<div class="toolbar"><a class="btn" href="index.php" target="_blank" rel="noopener">Xem trang khách hàng </a></div>
<section class="panel"><form class="filters" method="get"><label class="search">Tìm yêu cầu<input name="q" maxlength="150" value="<?= e($q) ?>" placeholder="Tên khách hoặc mặt hàng…"></label><label>Trạng thái<select name="status"><option value="">Tất cả trạng thái</option><?php foreach (['new','processing','completed','cancelled'] as $s): ?><option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e(request_status($s)) ?></option><?php endforeach; ?></select></label><button class="btn primary">Lọc</button><a class="btn" href="requests.php">Bỏ lọc</a></form><br>
<div class="table-wrap"><table><thead><tr><th>Yêu cầu / Khách hàng</th><th>Ngân sách</th><th>Ngày cần hàng</th><th>Báo giá</th><th>Trạng thái</th><th>Xử lý</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="6" class="empty">Chưa có yêu cầu phù hợp. Khách có thể gửi nhu cầu từ trang công khai.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr><td><a class="name-link" href="requests.php?id=<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?> · <?= e($r['item']) ?></a><small><?= e($r['customer_name']) ?> · <?= e($r['category_name']) ?></small></td><td><?= vnd($r['budget']) ?></td><td><?= e(date('d/m/Y',strtotime($r['needed_by']))) ?><?php if ($r['needed_by']<date('Y-m-d') && in_array($r['status'],['new','processing'],true)): ?><small class="text-warning">Đã quá hạn</small><?php endif; ?></td><td><?= (int)$r['quote_count'] ?></td><td><span class="badge <?= request_badge($r['status']) ?>"><?= e(request_status($r['status'])) ?></span></td><td><a class="btn" href="requests.php?id=<?= (int)$r['id'] ?>">Chi tiết </a></td></tr><?php endforeach; ?>
</tbody></table></div><div class="pagination"><span><?= $total ?> yêu cầu · Trang <?= $page ?>/<?= $pages ?></span><div><?php foreach ([$page-1=>'← Trước',$page+1=>'Sau →'] as $p=>$label): if ($p<1||$p>$pages) continue; ?><a class="btn" href="requests.php?<?= e(http_build_query(['q'=>$q,'status'=>$status,'page'=>$p])) ?>"><?= e($label) ?></a> <?php endforeach; ?></div></div></section>
<?php page_footer(); ?>
