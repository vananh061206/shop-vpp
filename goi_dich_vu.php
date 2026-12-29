<?php
require_once __DIR__ . '/bootstrap.php';
if (!isAdmin($currentUser)) {
    header('Location: auth.php?tab=admin');
    exit;
}

$pdo->exec("CREATE TABLE IF NOT EXISTS hoa_don (
    id INT AUTO_INCREMENT PRIMARY KEY,
    goi VARCHAR(20) NOT NULL,
    so_tien INT NOT NULL,
    trang_thai VARCHAR(20) NOT NULL DEFAULT 'cho_thanh_toan',
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Giá ví dụ, giá lấy ở máy chủ chứ không lấy từ form
$bangGia = [
    'web'    => ['Máy chủ web: RAM 1 GB lên 4 GB', 500000],
    'csdl'   => ['Máy chủ CSDL: B1ms lên B2s (2 vCPU, 4 GB)', 700000],
    'luutru' => ['Lưu trữ CSDL: 20 GB lên 32 GB', 100000],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $goi = (string)($_POST['goi'] ?? '');
    if (isset($bangGia[$goi])) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM hoa_don WHERE goi = ?");
        $st->execute([$goi]);
        if ((int)$st->fetchColumn() === 0) {
            $pdo->prepare("INSERT INTO hoa_don (goi, so_tien) VALUES (?, ?)")
                ->execute([$goi, $bangGia[$goi][1]]);
        }
    }
    header('Location: goi_dich_vu.php');
    exit;
}

$dbMb = (float)$pdo->query("SELECT COALESCE(SUM(data_length + index_length), 0) / 1048576
    FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn();

$anhMb = 0;
foreach (glob($UPLOAD_DIR . '/*') ?: [] as $f) {
    $anhMb += filesize($f) / 1048576;
}

$diskTong = disk_total_space(__DIR__) / 1073741824;
$diskDung = $diskTong - disk_free_space(__DIR__) / 1073741824;

$ram = $cpu = 'Chỉ đo được trên máy chủ Linux';
if (@is_readable('/proc/meminfo')) {
    $m = file_get_contents('/proc/meminfo');
    preg_match('/MemTotal:\s+(\d+)/', $m, $t);
    preg_match('/MemAvailable:\s+(\d+)/', $m, $a);
    $ram = sprintf('%.0f / %.0f MB', ($t[1] - $a[1]) / 1024, $t[1] / 1024);
    $loi = max(1, substr_count(file_get_contents('/proc/cpuinfo'), "\nprocessor") + 1);
    $cpu = sprintf('%.0f%% của %d vCPU', min(100, sys_getloadavg()[0] / $loi * 100), $loi);
}

$dong = [
    'Gói máy chủ web'        => getenv('GOI_WEB') ?: 'Máy cục bộ',
    'CPU đang dùng'          => $cpu,
    'RAM đang dùng'          => $ram,
    'Ổ đĩa máy chủ web'      => sprintf('%.1f / %.1f GB', $diskDung, $diskTong),
    'Ảnh sản phẩm'           => sprintf('%.2f MB', $anhMb),
    'Gói máy chủ CSDL'       => getenv('GOI_CSDL') ?: 'Máy cục bộ',
    'Dữ liệu CSDL đã dùng'   => sprintf('%.2f MB / %s GB', $dbMb, getenv('CSDL_GB') ?: '20'),
    'Tên máy chủ CSDL'       => $DB_HOST,
];
$hoaDon = $pdo->query("SELECT * FROM hoa_don ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><?php renderHead('Gói dịch vụ', $SHOP_NAME); ?></head>
<body>
<?php renderHeader($SHOP_NAME, $currentUser, 'plan'); ?>
<main class="container">
  <div class="panel panel-accent">
    <h2>Tài nguyên đang dùng</h2>
    <div class="table-wrap"><table>
      <?php foreach ($dong as $ten => $giaTri): ?>
        <tr><td><?= e($ten) ?></td><td><strong><?= e($giaTri) ?></strong></td></tr>
      <?php endforeach; ?>
    </table></div>
  </div>
  <div class="panel">
    <h2>Nâng cấp (thanh toán trước)</h2>
    <?php foreach ($bangGia as $ma => [$moTa, $gia]): ?>
      <form method="post" style="margin-bottom:10px">
        <?= csrfField() ?>
        <input type="hidden" name="goi" value="<?= e($ma) ?>">
        <?= e($moTa) ?> — <?= formatMoney($gia) ?>
        <button class="btn btn-accent btn-sm" type="submit">Đăng ký</button>
      </form>
    <?php endforeach; ?>
  </div>
  <div class="panel">
    <h2>Hóa đơn</h2>
    <p>Chuyển khoản với nội dung "HD + số hóa đơn". Tài nguyên được nâng sau khi nhà cung cấp xác nhận đã nhận tiền.</p>
    <div class="table-wrap"><table>
      <tr><th>Số</th><th>Gói</th><th>Số tiền</th><th>Trạng thái</th></tr>
      <?php foreach ($hoaDon as $h): ?>
        <tr><td>HD<?= (int)$h['id'] ?></td><td><?= e($bangGia[$h['goi']][0] ?? $h['goi']) ?></td>
        <td><?= formatMoney((int)$h['so_tien']) ?></td>
        <td><?= $h['trang_thai'] === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chờ thanh toán' ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  </div>
</main>
<?php renderFooter($SHOP_NAME); ?>
</body>
</html>
