<?php
require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!verifyCsrf()) {
        setFlash('err', 'Phiên làm việc hết hạn, vui lòng thử lại.');
        header('Location: orders.php');
        exit;
    }

    $orderId  = (int)($_POST['order_id'] ?? 0);
    $guestIds = $_SESSION['guest_order_ids'] ?? [];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        $allowed = false;
        if ($order) {
            if ($currentUser && (int)$order['user_id'] === (int)$currentUser['id']) {
                $allowed = true;
            } elseif (in_array($orderId, $guestIds, true)) {
                $allowed = true;
            }
        }

        if (!$allowed) {
            throw new RuntimeException('Bạn không có quyền hủy đơn hàng này.');
        }
        if ($order['status'] !== 'PENDING') {
            throw new RuntimeException('Chỉ có thể hủy đơn đang ở trạng thái Chờ xác nhận.');
        }

        $pdo->prepare("UPDATE orders SET status = 'CANCELLED' WHERE id = ?")->execute([$orderId]);
        $itStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
        $itStmt->execute([$orderId]);
        $restock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        foreach ($itStmt->fetchAll() as $it) {
            if ($it['product_id'] !== null) {
                $restock->execute([(int)$it['quantity'], (int)$it['product_id']]);
            }
        }

        $pdo->commit();
        setFlash('ok', "Đã hủy đơn hàng #{$orderId}.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        setFlash('err', $e->getMessage());
    }

    header('Location: orders.php');
    exit;
}

$orders      = [];
$lookupId    = trim((string)($_GET['lookup_id'] ?? ''));
$lookupPhone = trim((string)($_GET['lookup_phone'] ?? ''));
$lookupError = '';
$guestIds    = $_SESSION['guest_order_ids'] ?? [];

if ($currentUser) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([(int)$currentUser['id']]);
    $orders = $stmt->fetchAll();
} elseif ($lookupId !== '' && $lookupPhone !== '') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([(int)$lookupId]);
    $found = $stmt->fetch();
    $cleanInput = preg_replace('/\D+/', '', $lookupPhone);
    $cleanSaved = $found ? preg_replace('/\D+/', '', (string)$found['phone']) : '';
    if ($found && $cleanInput !== '' && $cleanInput === $cleanSaved) {
        $orders = [$found];
    } else {
        $lookupError = 'Không tìm thấy đơn hàng khớp với mã đơn và số điện thoại.';
    }
} elseif (!empty($guestIds)) {
    $ids = array_map('intval', $guestIds);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id IN ($ph) ORDER BY id DESC");
    $stmt->execute($ids);
    $orders = $stmt->fetchAll();
}

$itemsByOrder = [];
if ($orders) {
    $oIds = array_map(fn($o) => (int)$o['id'], $orders);
    $ph   = implode(',', array_fill(0, count($oIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($ph) ORDER BY id");
    $stmt->execute($oIds);
    foreach ($stmt->fetchAll() as $it) {
        $itemsByOrder[(int)$it['order_id']][] = $it;
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <?php renderHead('Đơn hàng', $SHOP_NAME); ?>
</head>
<body>
<?php renderHeader($SHOP_NAME, $currentUser, 'orders'); ?>

<main class="container">
  <div class="section-head" style="text-align:left;">
    <h2>Đơn hàng</h2>
    <div class="section-line" style="margin:8px 0 0;"></div>
  </div>

  <?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if (isAdmin($currentUser)): ?>
    <div class="alert alert-ok">
      Đây là danh sách đơn cá nhân của bạn. Để xem và xử lý đơn hàng của tất cả khách hàng, vào <a href="admin.php?tab=orders" style="color:var(--accent); font-weight:700; text-decoration:underline;">Quản lý → Đơn hàng</a>.
    </div>
  <?php endif; ?>

  <?php if (!$currentUser): ?>
    <div class="panel panel-accent">
      <h3 style="margin-top:0;">Tra cứu đơn hàng</h3>
      <p style="font-size:13px; color:var(--muted); margin-top:0;">
        Nhập mã đơn hàng và số điện thoại đã đặt, hoặc <a href="auth.php?tab=login&next=orders" style="color:var(--accent); font-weight:700;">Đăng nhập</a> để xem toàn bộ lịch sử mua hàng.
      </p>
      <?php if ($lookupError): ?><div class="alert alert-err"><?= e($lookupError) ?></div><?php endif; ?>
      <form method="get" class="form-grid" style="max-width:680px;">
        <div>
          <label class="field-label">Mã đơn hàng</label>
          <input type="number" name="lookup_id" value="<?= e($lookupId) ?>" placeholder="Vd: 1" min="1" required>
        </div>
        <div>
          <label class="field-label">Số điện thoại</label>
          <input type="text" name="lookup_phone" value="<?= e($lookupPhone) ?>" placeholder="Vd: 0912345678" required>
        </div>
        <button class="btn btn-accent" type="submit">Tra cứu</button>
      </form>
    </div>
  <?php endif; ?>

  <?php if (!$orders): ?>
    <div class="empty-state">
      <h3>Chưa có đơn hàng nào</h3>
      <a class="btn btn-outline-accent" href="index.php?view=all">Mua sắm ngay</a>
    </div>
  <?php else: ?>
    <?php foreach ($orders as $o):
      $oid = (int)$o['id'];
      $canCancel = ($o['status'] === 'PENDING') && (
          ($currentUser && (int)$o['user_id'] === (int)$currentUser['id']) ||
          in_array($oid, $guestIds, true)
      );
    ?>
      <div class="panel">
        <div class="order-head">
          <div>
            <strong style="font-size:16px;">Đơn hàng #<?= $oid ?></strong>
            <span style="font-size:13px; color:var(--muted); margin-left:8px;"><?= e($o['created_at']) ?></span>
          </div>
          <div style="display:flex; align-items:center; gap:10px;">
            <span class="badge <?= orderStatusBadgeClass($o['status']) ?>"><?= e(orderStatusLabel($o['status'])) ?></span>
            <?php if ($canCancel): ?>
              <form method="post" style="margin:0;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="order_id" value="<?= $oid ?>">
                <button class="btn btn-soft btn-sm" type="submit" onclick="return confirm('Hủy đơn hàng #<?= $oid ?>?')">Hủy đơn</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <p style="font-size:13px; margin:0 0 12px;">
          <strong>Người nhận:</strong> <?= e($o['customer_name']) ?> |
          <strong>SĐT:</strong> <?= e($o['phone']) ?> |
          <strong>Địa chỉ:</strong> <?= e($o['address']) ?>
          <?php if (!empty($o['note'])): ?> | <strong>Ghi chú:</strong> <?= e($o['note']) ?><?php endif; ?>
        </p>

        <div class="table-wrap">
          <table>
            <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th></tr></thead>
            <tbody>
              <?php foreach (($itemsByOrder[$oid] ?? []) as $it): ?>
                <tr>
                  <td><?= e($it['product_name']) ?></td>
                  <td><?= formatMoney((int)$it['unit_price']) ?></td>
                  <td><?= (int)$it['quantity'] ?></td>
                  <td style="font-weight:700;"><?= formatMoney((int)$it['line_total']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="total-line" style="margin-bottom:0;">
          <span>Tổng tiền:</span>
          <span class="amount"><?= formatMoney((int)$o['total_amount']) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</main>

<?php renderFooter($SHOP_NAME); ?>
</body>
</html>