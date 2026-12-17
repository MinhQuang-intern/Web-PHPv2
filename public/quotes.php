<?php
require __DIR__.'/../includes/bootstrap.php';
require_login();

$title = 'So sánh báo giá';
$suppliers = all_rows($pdo, "SELECT id,code,name FROM suppliers WHERE status='active' ORDER BY name");
$supplierMap = array_column($suppliers, null, 'id');
$errors = []; $results = []; $weights = [];
$values = ['item'=>'', 'quantity'=>'1', 'price_weight'=>'60', 'delivery_weight'=>'25', 'warranty_weight'=>'15'];
$rows = array_fill(0, 5, ['supplier_id'=>'', 'price'=>'', 'shipping'=>'', 'days'=>'', 'warranty'=>'']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $default) $values[$key] = input($key, $_POST);
    if (text_length($values['item']) < 2 || text_length($values['item']) > 150) $errors[] = 'Tên mặt hàng phải dài 2–150 ký tự.';
    $quantity = filter_var($values['quantity'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>1000000]]);
    if ($quantity === false) $errors[] = 'Số lượng phải là số nguyên từ 1 đến 1.000.000.';
    foreach (['price','delivery','warranty'] as $key) {
        $weights[$key] = filter_var($values[$key.'_weight'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>100]]);
    }
    if (in_array(false, $weights, true) || array_sum($weights) !== 100) $errors[] = 'Trọng số phải là số nguyên từ 0 đến 100 và có tổng bằng 100%.';
    $postedRows = $_POST['quotes'] ?? [];
    if (!is_array($postedRows) || count($postedRows) > 5) {
        $errors[] = 'Chỉ hỗ trợ tối đa 5 báo giá.'; $postedRows = [];
    }
    $quotes = []; $seen = [];
    for ($i = 0; $i < 5; $i++) {
        $raw = $postedRows[$i] ?? [];
        if (!is_array($raw)) { $errors[] = 'Dòng báo giá không hợp lệ.'; continue; }
        foreach ($rows[$i] as $key => $default) $rows[$i][$key] = input($key, $raw);
        $row = $rows[$i];
        if (implode('', $row) === '') continue;
        $id = filter_var($row['supplier_id'], FILTER_VALIDATE_INT);
        if (!$id || !isset($supplierMap[$id])) { $errors[] = 'Dòng '.($i+1).': hãy chọn nhà cung cấp đang hợp tác.'; continue; }
        if (isset($seen[$id])) { $errors[] = 'Mỗi nhà cung cấp chỉ được có một báo giá.'; continue; }
        $seen[$id] = true;
        $numbers = [];
        foreach (['price'=>[0.01,1000000000000], 'shipping'=>[0,1000000000000], 'days'=>[1,3650], 'warranty'=>[0,1200]] as $key=>$limits) {
            $value = filter_var($row[$key], in_array($key, ['days','warranty'], true) ? FILTER_VALIDATE_INT : FILTER_VALIDATE_FLOAT);
            if ($value === false || !is_finite((float)$value) || $value < $limits[0] || $value > $limits[1]) {
                $errors[] = 'Dòng '.($i+1).': giá phải lớn hơn 0; phí vận chuyển không âm; giao hàng 1–3650 ngày; bảo hành 0–1200 tháng.';
                continue 2;
            }
            $numbers[$key] = $value;
        }
        $quotes[] = $numbers + ['supplier_id'=>$id, 'name'=>$supplierMap[$id]['name'], 'total'=>round($numbers['price'] * ($quantity ?: 1) + $numbers['shipping'], 2)];
    }
    if (count($quotes) < 2) $errors[] = 'Cần ít nhất 2 báo giá hợp lệ để so sánh.';
    if (!$errors) $results = rank_quotes($quotes, $weights);
}
page_header($title);
?>
<section class="panel quote-panel"><p class="muted">Đơn giá đã gồm thuế; phí vận chuyển tính cho cả đơn. So sánh nhanh không lưu lịch sử.</p>
<?php show_errors($errors); ?>
<?php if (count($suppliers) < 2): ?><div class="alert">Cần ít nhất 2 nhà cung cấp đang hợp tác. <a href="suppliers.php?action=form">Thêm nhà cung cấp</a>.</div><?php endif; ?>
<form method="post" id="quote-form">
<?php csrf_field(); ?>
<h2>Nhu cầu mua hàng</h2>
<div class="form-grid">
<label>Mặt hàng cần mua<input name="item" maxlength="150" required value="<?= e($values['item']) ?>" placeholder="Ví dụ: Bàn làm việc 120 × 60 cm"></label>
<label>Số lượng<input type="number" name="quantity" min="1" max="1000000" required value="<?= e($values['quantity']) ?>"></label>
</div>
<div class="section-title"><h2>Trọng số (%)</h2><output class="badge neutral">Tổng trọng số: <?= e((string)((float)$values['price_weight']+(float)$values['delivery_weight']+(float)$values['warranty_weight'])) ?>%</output></div>
<div class="three-columns weight-grid">
<?php foreach (['price'=>'Giá (%)','delivery'=>'Thời gian giao (%)','warranty'=>'Bảo hành (%)'] as $key=>$label): ?>
<label class="weight-card"><span class="weight-label"><?= e($label) ?></span><input type="number" name="<?= e($key) ?>_weight" min="0" max="100" required value="<?= e($values[$key.'_weight']) ?>"></label>
<?php endforeach; ?>
</div>
<h2>Báo giá</h2><p class="small muted">Nhập ít nhất 2 dòng; để trống dòng không dùng.</p>
<div class="table-wrap quote-table"><table><thead><tr><th>Nhà cung cấp</th><th>Đơn giá (VNĐ)</th><th>Vận chuyển (VNĐ)</th><th>Giao (ngày)</th><th>Bảo hành (tháng)</th></tr></thead><tbody>
<?php foreach ($rows as $i=>$row): ?><tr>
<td><select name="quotes[<?= $i ?>][supplier_id]" aria-label="Nhà cung cấp dòng <?= $i+1 ?>"><option value="">Chọn nhà cung cấp</option>
<?php foreach ($suppliers as $supplier): ?><option value="<?= (int)$supplier['id'] ?>" <?= (string)$supplier['id']===$row['supplier_id']?'selected':'' ?>><?= e($supplier['code'].' · '.$supplier['name']) ?></option><?php endforeach; ?>
</select></td>
<?php foreach (['price'=>['Đơn giá',0.01,1000000000000,'0.01'], 'shipping'=>['Phí vận chuyển',0,1000000000000,'0.01'], 'days'=>['Ngày giao',1,3650,'1'], 'warranty'=>['Tháng bảo hành',0,1200,'1']] as $key=>$field): ?>
<td><input type="number" name="quotes[<?= $i ?>][<?= e($key) ?>]" min="<?= $field[1] ?>" max="<?= $field[2] ?>" step="<?= $field[3] ?>" value="<?= e($row[$key]) ?>" aria-label="<?= e($field[0]) ?> dòng <?= $i+1 ?>"></td>
<?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div>
<div class="form-actions"><button class="btn primary"> So sánh và đề xuất</button><a class="btn" href="quotes.php">Nhập lại</a></div>
</form></section>
<?php if ($results):
    $best = $results[0];
    $leaders = array_filter($results, function ($row) use ($best) { return abs($row['score'] - $best['score']) < 0.0000001; });
?>
<section class="panel quote-results" id="quote-results"><h2>Kết quả: <?= e($values['item']) ?></h2>
<div class="alert"><strong><?= count($leaders)>1?'Các nhà cung cấp đồng điểm cao nhất: ':'Đề xuất: ' ?><?= e(implode(', ', array_column($leaders, 'name'))) ?></strong>
<p>Đạt <?= number_format($best['score'], 2) ?>/100 điểm theo trọng số bạn chọn. </p></div>
<div class="table-wrap"><table><thead><tr><th>Nhà cung cấp</th><th>Tổng tiền (VNĐ)</th><th>Giao (ngày)</th><th>Bảo hành (tháng)</th><th>Điểm giá</th><th>Điểm giao</th><th>Điểm bảo hành</th><th>Tổng điểm /100</th></tr></thead><tbody>
<?php foreach ($results as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= number_format($row['total'], 2, ',', '.') ?></td><td><?= (int)$row['days'] ?></td><td><?= (int)$row['warranty'] ?></td><td><?= number_format($row['price_score'], 2) ?></td><td><?= number_format($row['delivery_score'], 2) ?></td><td><?= number_format($row['warranty_score'], 2) ?></td><td><strong><?= number_format($row['score'], 2) ?></strong></td></tr><?php endforeach; ?>
</tbody></table></div>

</section>
<?php endif; ?>
<section class="panel formula-panel"><details><summary> Công thức tính điểm </summary>
<p>Điểm giá = tổng tiền thấp nhất ÷ tổng tiền của nhà cung cấp × 100.<br>
Điểm giao = số ngày giao ít nhất ÷ số ngày giao của nhà cung cấp × 100.<br>
Điểm bảo hành = số tháng bảo hành của nhà cung cấp ÷ số tháng bảo hành cao nhất × 100. Nếu tất cả đều 0 tháng, mỗi bên nhận 100 điểm ở tiêu chí này.<br>
Tổng điểm = (điểm giá × trọng số giá + điểm giao × trọng số giao + điểm bảo hành × trọng số bảo hành) ÷ 100.</p>
</details></section>
<?php page_footer(); ?>
