<?php
require __DIR__.'/../includes/bootstrap.php';require_login();$title='Tổng quan';
$stats=one($pdo,"SELECT COUNT(*) total,COALESCE(SUM(status='active'),0) active FROM suppliers");
$reviewCount=(int)one($pdo,'SELECT COUNT(*) total FROM reviews')['total'];
$low=all_rows($pdo,supplier_select().' WHERE r.avg_score<3 ORDER BY r.avg_score ASC,s.id DESC');
$top=all_rows($pdo,supplier_select()." WHERE s.status='active' AND r.avg_score>=4 ORDER BY r.avg_score DESC,r.review_count DESC,s.id DESC LIMIT 5");
$groups=all_rows($pdo,'SELECT c.name,COUNT(s.id) total FROM categories c LEFT JOIN suppliers s ON s.category_id=c.id GROUP BY c.id,c.name ORDER BY total DESC,c.name');
page_header($title); ?>
<div class="toolbar"><div><a class="btn primary" href="suppliers.php?action=form">Thêm nhà cung cấp</a><a class="btn" href="suppliers.php">Danh sách nhà cung cấp</a></div><a class="btn" href="requests.php">Yêu cầu khách hàng</a></div>
<div class="stats"><?php foreach ([['Tổng nhà cung cấp',$stats['total']],['Đang hợp tác',$stats['active']],['Lượt đánh giá',$reviewCount],['Cần xem xét',count($low)]] as $stat): ?><article class="stat"><span><?= e($stat[0]) ?></span><strong><?= (int)$stat[1] ?></strong></article><?php endforeach; ?></div>
<div class="two-columns">
<section class="panel"><div class="section-title"><h2>Nhà cung cấp ưu tiên</h2><a href="suppliers.php?rating=good">Xem tất cả</a></div>
<?php if(!$top): ?><p class="empty">Chưa có nhà cung cấp đạt từ 4/5 điểm.</p><?php endif; ?>
<?php foreach($top as $s): ?><div class="rank-row"><div class="rank-info"><a class="name-link" href="suppliers.php?action=detail&id=<?= (int)$s['id'] ?>"><?= e($s['name']) ?></a><small><?= e($s['category_name']) ?> · <?= number_format((float)$s['avg_score'],2) ?> / 5</small></div><a class="btn compact" href="suppliers.php?action=form&id=<?= (int)$s['id'] ?>" aria-label="Sửa <?= e($s['name']) ?>">Sửa</a></div><?php endforeach; ?></section>
<section class="panel"><div class="section-title"><h2>Nhóm cung cấp</h2><a href="categories.php">Quản lý nhóm</a></div>
<?php if (!$groups): ?><p class="empty">Chưa có nhóm cung cấp.</p><?php endif; ?>
<?php foreach($groups as $g): ?><div class="group-row"><span><?= e($g['name']) ?></span><b><?= (int)$g['total'] ?></b></div><?php endforeach; ?></section></div>
<section class="panel"><div class="section-title"><h2>Nhà cung cấp cần xem xét</h2><a href="suppliers.php?rating=low">Xem tất cả</a></div>
<?php if(!$low): ?><p class="empty">Không có nhà cung cấp dưới 3/5 điểm.</p><?php endif; ?>
<?php foreach(array_slice($low,0,5) as $s): ?><div class="rank-row"><div class="rank-info"><a class="name-link" href="suppliers.php?action=detail&id=<?= (int)$s['id'] ?>"><?= e($s['name']) ?></a><small><?= number_format((float)$s['avg_score'],2) ?> / 5</small></div><a class="btn compact" href="suppliers.php?action=form&id=<?= (int)$s['id'] ?>" aria-label="Sửa <?= e($s['name']) ?>">Sửa</a></div><?php endforeach; ?></section>
<?php page_footer(); ?>
