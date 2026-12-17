<?php
// Chỉ chứa giao diện chung; nghiệp vụ từng chức năng nằm trong file trang đó.
function page_header(string $title, bool $public=false): void {
    $current=basename($_SERVER['SCRIPT_NAME']);
    $action=input('action',$_GET);
    $navigation=[
        'dashboard.php'=>'Tổng quan',
        'suppliers.php'=>'Nhà cung cấp',
        'categories.php'=>'Nhóm cung cấp',
        'requests.php'=>'Yêu cầu khách hàng',
        'quotes.php'=>'So sánh nhanh',
    ];
    ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> · SupplyDesk</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__.'/../public/assets/css/style.css') ?>">
</head>
<body class="<?= $public?'public-page':'app-page' ?>">
<a class="skip-link" href="#main-content">Đến nội dung chính</a>
<?php if($public): ?>
<header class="public-header">
    <a class="brand" href="index.php">SupplyDesk</a>
    <nav aria-label="Điều hướng khách hàng">
        <a href="index.php" <?= $action===''?'aria-current="page"':'' ?>>Nhà cung cấp</a>
        <a href="index.php?action=request" <?= $action==='request'?'aria-current="page"':'' ?>>Gửi nhu cầu</a>
        <a href="index.php?action=track" <?= $action==='track'?'aria-current="page"':'' ?>>Tra cứu</a>
    </nav>
    <a class="btn" href="<?= empty($_SESSION['user_id'])?'login.php':'suppliers.php' ?>"><?= empty($_SESSION['user_id'])?'Đăng nhập admin':'Quản lý nhà cung cấp' ?></a>
</header>
<?php else: ?>
<aside class="sidebar">
    <a class="brand" href="dashboard.php">SupplyDesk</a>
    <nav aria-label="Điều hướng chính">
        <?php foreach($navigation as $href=>$label): ?>
        <a class="<?= $current===$href?'active':'' ?>" href="<?= e($href) ?>" <?= $current===$href?'aria-current="page"':'' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="account">
        <strong><?= e($_SESSION['full_name']??'') ?></strong>
        <form action="login.php?action=logout" method="post"><?php csrf_field(); ?><button class="btn">Đăng xuất</button></form>
    </div>
</aside>
<?php endif; ?>
<main class="<?= $public?'public-main':'main' ?>" id="main-content">
<?php if(!$public): ?><header class="page-heading"><h1><?= e($title) ?></h1><a class="btn" href="index.php">Trang khách</a></header><?php endif; ?>
<?php if(isset($_SESSION['flash'])): $message=$_SESSION['flash'];unset($_SESSION['flash']); ?>
<div class="alert <?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></div>
<?php endif;
}
function page_footer(): void { echo '</main></body></html>'; }

// AJAX tìm kiếm: chỉ gửi GET và thay HTML; PHP trong trang đích vẫn query database.
// Dùng lại ngay trang index.php/suppliers.php, không cần tạo file API riêng.
function ajax_search(string $formId, string $resultsId): void {
    ?>
<script data-ajax-search="<?= e($formId) ?>">
(() => {
    const form = document.getElementById(<?= json_encode($formId) ?>);
    const results = document.getElementById(<?= json_encode($resultsId) ?>);
    const status = form.closest('section').querySelector('[data-search-status]');
    let timer, controller, sequence = 0;

    function formUrl() {
        const url = new URL(form.action, location.href);
        url.search = new URLSearchParams(new FormData(form));
        url.searchParams.set('page', '1');
        return url;
    }

    async function search(url) {
        clearTimeout(timer);
        const current = ++sequence;
        if (controller) controller.abort();
        controller = new AbortController();
        status.textContent = 'Đang tìm kiếm…';
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                method: 'GET', signal: controller.signal,
                headers: {'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest'}
            });
            if (current !== sequence) return;
            if (response.redirected && new URL(response.url).pathname.endsWith('/login.php')) {
                location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error('Không tải được kết quả.');
            const html = await response.text();
            if (current !== sequence) return;
            const page = new DOMParser().parseFromString(html, 'text/html');
            const next = page.getElementById(results.id);
            const nextStatus = page.querySelector('[data-search-status]');
            if (!next || !nextStatus) throw new Error('Kết quả không hợp lệ.');
            results.innerHTML = next.innerHTML;
            status.textContent = nextStatus.textContent;
            const exportLink = document.getElementById('export-link');
            const nextExport = page.getElementById('export-link');
            if (exportLink && nextExport) exportLink.href = new URL(nextExport.getAttribute('href'), response.url);
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError' && current === sequence) {
                status.textContent = 'Không tải được kết quả. Bấm lại Tìm kiếm hoặc tải lại trang.';
            }
        } finally {
            if (current === sequence) results.removeAttribute('aria-busy');
        }
    }

    form.addEventListener('submit', event => { event.preventDefault(); search(formUrl()); });
    form.querySelector('[name="q"]').addEventListener('input', () => {
        clearTimeout(timer);
        sequence++;
        if (controller) controller.abort();
        timer = setTimeout(() => search(formUrl()), 350);
    });
    form.querySelectorAll('select').forEach(field => field.addEventListener('change', () => search(formUrl())));
    results.addEventListener('click', event => {
        const link = event.target.closest('.pagination a');
        if (link && results.contains(link)) { event.preventDefault(); search(new URL(link.href)); }
    });
})();
</script>
<?php
}

// Màn hình xác nhận dùng form PHP, không có hộp thoại JavaScript.
function confirm_delete(string $label, string $target, array $fields, string $cancel): void {
    page_header('Xác nhận xóa');
    ?>
<section class="panel narrow">
    <h2><?= e($label) ?></h2>
    <p>Bạn có muốn xóa bản ghi này?</p>
    <form method="post" action="<?= e($target) ?>">
        <?php csrf_field(); foreach($fields as $name=>$value): ?>
        <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
        <?php endforeach; ?>
        <input type="hidden" name="confirm" value="1">
        <div class="actions"><button class="btn danger">Xác nhận xóa</button><a class="btn" href="<?= e($cancel) ?>">Hủy</a></div>
    </form>
</section>
<?php
    page_footer();
}
