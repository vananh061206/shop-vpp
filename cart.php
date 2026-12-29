<?php
require_once __DIR__ . '/bootstrap.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('err', 'Phiên làm việc hết hạn, vui lòng thử lại.');
        header('Location: cart.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $buyNow = ($_POST['buy_now'] ?? '') === '1';
        $returnUrl = safeReturnUrl((string)($_POST['return_url'] ?? 'index.php'));

        $stmt = $pdo->prepare("SELECT id, name, stock FROM products WHERE id = ?");
        $stmt->execute([$pid]);
        $prod = $stmt->fetch();

        if (!$prod || (int)$prod['stock'] <= 0) {
            setFlash('err', 'Sản phẩm không tồn tại hoặc đã hết hàng.');
        } else {
            $_SESSION['cart'][$pid] = min((int)$prod['stock'], (int)($_SESSION['cart'][$pid] ?? 0) + $qty);
            setFlash('ok', 'Đã thêm "' . $prod['name'] . '" vào giỏ hàng.');
        }
        header('Location: ' . ($buyNow ? 'cart.php' : $returnUrl));
        exit;
    }

    if ($action === 'update') {
        $qtys = $_POST['qty'] ?? [];
        if (is_array($qtys)) {
            foreach ($qtys as $pidRaw => $qRaw) {
                $pid = (int)$pidRaw;
                $q   = (int)$qRaw;
                if ($q <= 0) {
                    unset($_SESSION['cart'][$pid]);
                } else {
                    $st = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                    $st->execute([$pid]);
                    $stock = $st->fetchColumn();
                    if ($stock === false || (int)$stock <= 0) {
                        unset($_SESSION['cart'][$pid]);
                    } else {
                        $_SESSION['cart'][$pid] = min((int)$stock, $q);
                    }
                }
            }
        }
        setFlash('ok', 'Đã cập nhật giỏ hàng.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove') {
        unset($_SESSION['cart'][(int)($_POST['product_id'] ?? 0)]);
        setFlash('ok', 'Đã xóa sản phẩm khỏi giỏ.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        setFlash('ok', 'Đã xóa toàn bộ giỏ hàng.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'checkout') {
        $name    = trim((string)($_POST['customer_name'] ?? ''));
        $phone   = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $note    = trim((string)($_POST['note'] ?? ''));

        if (empty($_SESSION['cart'])) {
            setFlash('err', 'Giỏ hàng đang trống.');
            header('Location: cart.php');
            exit;
        }
        if ($name === '' || $phone === '' || $address === '') {
            setFlash('err', 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ giao hàng.');
            header('Location: cart.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            $ids = array_map('intval', array_keys($_SESSION['cart']));
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id IN ($ph) FOR UPDATE");
            $stmt->execute($ids);
            $byId = [];
            foreach ($stmt->fetchAll() as $row) {
                $byId[(int)$row['id']] = $row;
            }

            $total = 0;
            $lines = [];
            foreach ($_SESSION['cart'] as $pid => $qty) {
                $pid = (int)$pid;
                $qty = max(1, (int)$qty);
                if (!isset($byId[$pid])) {
                    throw new RuntimeException('Một sản phẩm trong giỏ đã không còn tồn tại.');
                }
                $prod = $byId[$pid];
                if ((int)$prod['stock'] < $qty) {
                    throw new RuntimeException('Sản phẩm "' . $prod['name'] . '" chỉ còn ' . (int)$prod['stock'] . ' trong kho.');
                }
                $price = (int)$prod['price'];
                $lineTotal = $price * $qty;
                $total += $lineTotal;
                $lines[] = [
                    'product_id'   => $pid,
                    'product_name' => $prod['name'],
                    'unit_price'   => $price,
                    'quantity'     => $qty,
                    'line_total'   => $lineTotal,
                ];
            }

            $insOrder = $pdo->prepare("
                INSERT INTO orders (user_id, customer_name, phone, address, note, total_amount, status)
                VALUES (?, ?, ?, ?, ?, ?, 'PENDING')
            ");
            $insOrder->execute([
                $currentUser ? (int)$currentUser['id'] : null,
                $name, $phone, $address, $note !== '' ? $note : null, $total,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $decStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($lines as $line) {
                $insItem->execute([
                    $orderId, $line['product_id'], $line['product_name'],
                    $line['unit_price'], $line['quantity'], $line['line_total'],
                ]);
                $decStock->execute([$line['quantity'], $line['product_id']]);
            }

            $pdo->commit();

            $_SESSION['cart'] = [];
            if (!isset($_SESSION['guest_order_ids']) || !is_array($_SESSION['guest_order_ids'])) {
                $_SESSION['guest_order_ids'] = [];
            }
            $_SESSION['guest_order_ids'][] = $orderId;
            $_SESSION['guest_order_ids'] = array_slice(array_unique($_SESSION['guest_order_ids']), -20);

            setFlash('ok', "Đặt hàng thành công! Mã đơn hàng của bạn là #{$orderId}.");
            header("Location: orders.php?placed={$orderId}");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('err', $e->getMessage());
            header('Location: cart.php');
            exit;
        }
    }
}

$cartItems = [];
$grandTotal = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($ph)");
    $stmt->execute($ids);
    $found = [];
    foreach ($stmt->fetchAll() as $p) {
        $found[(int)$p['id']] = $p;
    }

    $pruned = false;
    foreach ($ids as $pid) {
        if (!isset($found[$pid]) || (int)$found[$pid]['stock'] <= 0) {
            unset($_SESSION['cart'][$pid]);
            $pruned = true;
            continue;
        }
        $p = $found[$pid];
        $qty = min(max(1, (int)$_SESSION['cart'][$pid]), (int)$p['stock']);
        $_SESSION['cart'][$pid] = $qty;
        $lineTotal = (int)$p['price'] * $qty;
        $grandTotal += $lineTotal;
        $p['cart_qty'] = $qty;
        $p['line_total'] = $lineTotal;
        $cartItems[] = $p;
    }
    if ($pruned) {
        setFlash('err', 'Một số sản phẩm đã hết hàng hoặc bị xóa nên đã được bỏ khỏi giỏ.');
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <?php renderHead('Giỏ hàng', $SHOP_NAME); ?>
</head>
<body>
<?php renderHeader($SHOP_NAME, $currentUser, 'cart'); ?>

<main class="container">
  <div class="section-head" style="text-align:left;">
    <h2>Giỏ hàng của bạn</h2>
    <div class="section-line" style="margin:8px 0 0;"></div>
  </div>

  <?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if (!$cartItems): ?>
    <div class="empty-state">
      <h3>Giỏ hàng đang trống</h3>
      <p style="color:var(--muted);">Hãy chọn thêm sản phẩm văn phòng phẩm bạn cần nhé.</p>
      <a class="btn btn-accent" href="index.php?view=all">Tiếp tục mua sắm</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">
      <div class="panel">
        <form method="post" id="cartUpdateForm">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="update">
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Sản phẩm</th><th>Đơn giá</th><th style="width:92px;">Số lượng</th><th>Thành tiền</th><th></th></tr>
              </thead>
              <tbody>
                <?php foreach ($cartItems as $item): ?>
                  <tr>
                    <td>
                      <div style="display:flex; align-items:center; gap:10px;">
                        <?php if (!empty($item['image'])): ?>
                          <img class="thumb-sm" src="uploads/<?= e($item['image']) ?>" alt="">
                        <?php endif; ?>
                        <a href="index.php?id=<?= (int)$item['id'] ?>" style="font-weight:700;"><?= e($item['name']) ?></a>
                      </div>
                    </td>
                    <td><?= formatMoney((int)$item['price']) ?></td>
                    <td>
                      <input type="number" name="qty[<?= (int)$item['id'] ?>]" value="<?= (int)$item['cart_qty'] ?>" min="1" max="<?= (int)$item['stock'] ?>">
                    </td>
                    <td style="font-weight:700; color:var(--accent);"><?= formatMoney((int)$item['line_total']) ?></td>
                    <td>
                      <button class="btn btn-soft btn-sm" type="submit" form="removeForm_<?= (int)$item['id'] ?>">Xóa</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-top:16px;">
            <a class="btn btn-outline btn-sm" href="index.php?view=all">← Mua thêm</a>
            <div style="display:flex; gap:8px;">
              <button class="btn btn-soft btn-sm" type="submit" form="clearCartForm" onclick="return confirm('Xóa toàn bộ giỏ hàng?')">Xóa hết</button>
              <button class="btn btn-outline-accent btn-sm" type="submit">Cập nhật số lượng</button>
            </div>
          </div>
        </form>

        <form method="post" id="clearCartForm" style="display:none;">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="clear">
        </form>
        <?php foreach ($cartItems as $item): ?>
          <form method="post" id="removeForm_<?= (int)$item['id'] ?>" style="display:none;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
          </form>
        <?php endforeach; ?>
      </div>

      <div class="panel panel-accent">
        <h3 style="margin-top:0;">Thông tin đặt hàng</h3>
        <?php if (!$currentUser): ?>
          <p style="font-size:13px; color:var(--muted); margin-top:0;">
            Đã có tài khoản? <a href="auth.php?tab=login&next=cart" style="color:var(--accent); font-weight:700;">Đăng nhập</a> để tự điền thông tin và lưu lịch sử đơn.
          </p>
        <?php endif; ?>

        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="checkout">
          <div class="form-group">
            <label class="field-label">Họ và tên người nhận</label>
            <input type="text" name="customer_name" value="<?= e($currentUser['full_name'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="field-label">Số điện thoại</label>
            <input type="text" name="phone" value="<?= e($currentUser['phone'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="field-label">Địa chỉ giao hàng</label>
            <input type="text" name="address" value="<?= e($currentUser['address'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="field-label">Ghi chú (không bắt buộc)</label>
            <input type="text" name="note" placeholder="Vd: Giao giờ hành chính">
          </div>
          <div style="font-size:13px; padding:10px; border:1px solid var(--line); border-radius:6px; margin-bottom:12px;">
            Hình thức: <strong>Thanh toán khi nhận hàng (COD)</strong>
          </div>
          <div class="total-line">
            <span>Tổng cộng:</span>
            <span class="amount"><?= formatMoney($grandTotal) ?></span>
          </div>
          <button class="btn btn-accent btn-block" type="submit">Đặt hàng ngay</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</main>

<?php renderFooter($SHOP_NAME); ?>
</body>
</html>