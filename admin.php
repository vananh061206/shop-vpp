<?php
require_once __DIR__ . '/bootstrap.php';

// Khóa truy cập: chỉ duy nhất tài khoản Admin được vào
if (!$currentUser) {
    setFlash('err', 'Vui lòng đăng nhập bằng tài khoản Admin.');
    header('Location: auth.php?tab=admin');
    exit;
}

if (!isAdmin($currentUser)) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
      <?php renderHead('Không có quyền truy cập', $SHOP_NAME); ?>
    </head>
    <body>
    <?php renderHeader($SHOP_NAME, $currentUser, 'home'); ?>
    <main class="container">
      <div class="auth-box" style="text-align:center;">
        <h2 style="margin-top:0;">Không có quyền truy cập</h2>
        <p style="color:var(--muted);">Tài khoản <strong><?= e($currentUser['email']) ?></strong> là tài khoản Khách hàng nên không thể mở khu vực Quản lý.</p>
        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:18px;">
          <a class="btn btn-outline" href="index.php">Về trang chủ</a>
          <form method="post" action="auth.php" style="margin:0;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="logout">
            <input type="hidden" name="next" value="admin">
            <button class="btn btn-accent" type="submit">Đổi sang tài khoản Admin</button>
          </form>
        </div>
      </div>
    </main>
    <?php renderFooter($SHOP_NAME); ?>
    </body>
    </html>
    <?php
    exit;
}

if (!is_dir($UPLOAD_DIR)) {
    mkdir($UPLOAD_DIR, 0755, true);
}

$tab = in_array($_GET['tab'] ?? 'products', ['products', 'orders', 'categories', 'users'], true) ? $_GET['tab'] : 'products';

function handleProductImage(string $uploadDir, string &$error, string $field = 'image', string $label = 'Ảnh'): ?string {
    if (empty($_FILES[$field]['name']) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $errCode = (int)$_FILES[$field]['error'];
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        $error = "$label tải lên vượt quá dung lượng cho phép của máy chủ.";
        return null;
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        $error = "Lỗi tải $label lên (mã $errCode).";
        return null;
    }

    if ((int)$_FILES[$field]['size'] > 3 * 1048576) {
        $error = "$label vượt quá dung lượng tối đa 3 MB.";
        return null;
    }

    $ext = strtolower(pathinfo((string)$_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $error = "$label chỉ cho phép định dạng JPG, PNG hoặc WEBP.";
        return null;
    }

    $imgInfo = @getimagesize($_FILES[$field]['tmp_name']);
    if ($imgInfo === false) {
        $error = "$label tải lên không phải hình ảnh hợp lệ.";
        return null;
    }

    $imageName = 'sp_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $uploadDir . '/' . $imageName)) {
        $error = "Không thể lưu $label vào thư mục uploads.";
        return null;
    }
    return $imageName;
}

function deleteUploadedFile(string $uploadDir, ?string $filename): void {
    if (!$filename) {
        return;
    }
    $path = $uploadDir . '/' . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('err', 'Phiên làm việc hết hạn, vui lòng thử lại.');
        header('Location: admin.php?tab=' . $tab);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $error  = '';

    if ($action === 'add_product' || $action === 'edit_product') {
        $id          = (int)($_POST['id'] ?? 0);
        $name        = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $categoryId  = ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null;
        $price       = max(0, (int)($_POST['price'] ?? 0));
        $stock       = max(0, (int)($_POST['stock'] ?? 0));

        if ($name === '') {
            setFlash('err', 'Vui lòng nhập tên sản phẩm.');
        } else {
            $imgFields = [
                'image'  => 'Ảnh 1',
                'image2' => 'Ảnh 2',
                'image3' => 'Ảnh 3',
            ];
            $newImages = [];
            foreach ($imgFields as $field => $label) {
                $newImages[$field] = handleProductImage($UPLOAD_DIR, $error, $field, $label);
                if ($error !== '') {
                    break;
                }
            }

            if ($error !== '') {
                foreach ($newImages as $uploaded) {
                    deleteUploadedFile($UPLOAD_DIR, $uploaded);
                }
                setFlash('err', $error);
            } elseif ($action === 'add_product') {
                $stmt = $pdo->prepare("
                    INSERT INTO products (category_id, name, description, price, stock, image, image2, image3)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $categoryId,
                    $name,
                    $description !== '' ? $description : null,
                    $price,
                    $stock,
                    $newImages['image'],
                    $newImages['image2'],
                    $newImages['image3'],
                ]);
                setFlash('ok', 'Đã thêm sản phẩm thành công.');
            } else {
                $stOld = $pdo->prepare("SELECT image, image2, image3 FROM products WHERE id = ?");
                $stOld->execute([$id]);
                $oldRow = $stOld->fetch();

                if (!$oldRow) {
                    foreach ($newImages as $uploaded) {
                        deleteUploadedFile($UPLOAD_DIR, $uploaded);
                    }
                    setFlash('err', 'Không tìm thấy sản phẩm.');
                } else {
                    $finalImages = [];
                    foreach (array_keys($imgFields) as $field) {
                        $oldImg = $oldRow[$field] ?? null;
                        $remove = !empty($_POST['remove_' . $field]);

                        if ($newImages[$field] !== null) {
                            deleteUploadedFile($UPLOAD_DIR, $oldImg);
                            $finalImages[$field] = $newImages[$field];
                        } elseif ($remove) {
                            deleteUploadedFile($UPLOAD_DIR, $oldImg);
                            $finalImages[$field] = null;
                        } else {
                            $finalImages[$field] = $oldImg ?: null;
                        }
                    }

                    $stmt = $pdo->prepare("
                        UPDATE products
                        SET category_id = ?, name = ?, description = ?, price = ?, stock = ?,
                            image = ?, image2 = ?, image3 = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $categoryId,
                        $name,
                        $description !== '' ? $description : null,
                        $price,
                        $stock,
                        $finalImages['image'],
                        $finalImages['image2'],
                        $finalImages['image3'],
                        $id,
                    ]);
                    setFlash('ok', 'Đã cập nhật sản phẩm.');
                }
            }
        }
        header('Location: admin.php?tab=products');
        exit;
    }

    if ($action === 'delete_product') {
        $id = (int)($_POST['id'] ?? 0);
        $stOld = $pdo->prepare("SELECT image, image2, image3 FROM products WHERE id = ?");
        $stOld->execute([$id]);
        $oldRow = $stOld->fetch();
        if ($oldRow) {
            foreach (['image', 'image2', 'image3'] as $field) {
                deleteUploadedFile($UPLOAD_DIR, $oldRow[$field] ?? null);
            }
        }
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
        setFlash('ok', 'Đã xóa sản phẩm.');
        header('Location: admin.php?tab=products');
        exit;
    }

    if ($action === 'add_category') {
        $catName = trim((string)($_POST['name'] ?? ''));
        if ($catName === '') {
            setFlash('err', 'Vui lòng nhập tên danh mục.');
        } else {
            try {
                $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$catName]);
                setFlash('ok', 'Đã thêm danh mục mới.');
            } catch (PDOException $e) {
                setFlash('err', 'Danh mục này đã tồn tại.');
            }
        }
        header('Location: admin.php?tab=categories');
        exit;
    }

    if ($action === 'delete_category') {
        $cid = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$cid]);
        setFlash('ok', 'Đã xóa danh mục.');
        header('Location: admin.php?tab=categories');
        exit;
    }

    if ($action === 'update_order_status') {
        $oid = (int)($_POST['order_id'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? '');
        if (!in_array($newStatus, array_keys(allOrderStatuses()), true)) {
            setFlash('err', 'Trạng thái không hợp lệ.');
        } else {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
                $st->execute([$oid]);
                $oldStatus = $st->fetchColumn();
                if ($oldStatus === false) throw new RuntimeException('Không tìm thấy đơn hàng.');
                if ($oldStatus === 'CANCELLED' && $newStatus !== 'CANCELLED') {
                    throw new RuntimeException('Không thể mở lại đơn đã hủy.');
                }
                $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $oid]);
                if ($oldStatus !== 'CANCELLED' && $newStatus === 'CANCELLED') {
                    $itSt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                    $itSt->execute([$oid]);
                    $restock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                    foreach ($itSt->fetchAll() as $it) {
                        if ($it['product_id'] !== null) {
                            $restock->execute([(int)$it['quantity'], (int)$it['product_id']]);
                        }
                    }
                }
                $pdo->commit();
                setFlash('ok', "Đã cập nhật trạng thái đơn #{$oid}.");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                setFlash('err', $e->getMessage());
            }
        }
        header('Location: admin.php?tab=orders');
        exit;
    }

    if ($action === 'delete_user') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $st = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
        $st->execute([$targetId]);
        setFlash($st->rowCount() > 0 ? 'ok' : 'err', $st->rowCount() > 0 ? 'Đã xóa tài khoản khách hàng.' : 'Không thể xóa tài khoản Admin hoặc tài khoản không tồn tại.');
        header('Location: admin.php?tab=users');
        exit;
    }

    if ($action === 'change_password') {
        $oldPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $st = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $st->execute([(int)$currentUser['id']]);
        $savedHash = (string)$st->fetchColumn();

        if (!password_verify($oldPass, $savedHash)) {
            setFlash('err', 'Mật khẩu hiện tại không đúng.');
        } elseif (strlen($newPass) < 6) {
            setFlash('err', 'Mật khẩu mới cần tối thiểu 6 ký tự.');
        } elseif ($newPass !== $confirm) {
            setFlash('err', 'Mật khẩu xác nhận không khớp.');
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, (int)$currentUser['id']]);
            setFlash('ok', 'Đã đổi mật khẩu Admin thành công.');
        }
        header('Location: admin.php?tab=users');
        exit;
    }
}

$totalProducts  = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalOrders    = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalRevenue   = (int)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'COMPLETED'")->fetchColumn();

$categories = $pdo->query("
    SELECT c.id, c.name, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.id
")->fetchAll();

$search = trim((string)($_GET['q'] ?? ''));
$editProduct = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $st->execute([(int)$_GET['edit']]);
    $editProduct = $st->fetch() ?: null;
}

$products = [];
if ($tab === 'products') {
    $sql = "
        SELECT p.*, c.name AS category_name, COALESCE(s.sold_qty, 0) AS sold_qty
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN (
            SELECT oi.product_id, SUM(oi.quantity) AS sold_qty
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE o.status <> 'CANCELLED' AND oi.product_id IS NOT NULL
            GROUP BY oi.product_id
        ) s ON s.product_id = p.id
    ";
    $params = [];
    if ($search !== '') {
        $sql .= " WHERE p.name LIKE ?";
        $params[] = "%{$search}%";
    }
    $sql .= " ORDER BY p.id DESC";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $products = $st->fetchAll();
}

$orders = [];
$itemsByOrder = [];
$statusFilter = trim((string)($_GET['status'] ?? ''));
if ($tab === 'orders') {
    if ($statusFilter !== '' && in_array($statusFilter, array_keys(allOrderStatuses()), true)) {
        $st = $pdo->prepare("SELECT * FROM orders WHERE status = ? ORDER BY id DESC");
        $st->execute([$statusFilter]);
        $orders = $st->fetchAll();
    } else {
        $statusFilter = '';
        $orders = $pdo->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll();
    }
    if ($orders) {
        $oIds = array_map(fn($o) => (int)$o['id'], $orders);
        $ph   = implode(',', array_fill(0, count($oIds), '?'));
        $itSt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($ph) ORDER BY id");
        $itSt->execute($oIds);
        foreach ($itSt->fetchAll() as $it) {
            $itemsByOrder[(int)$it['order_id']][] = $it;
        }
    }
}

$customersList = [];
if ($tab === 'users') {
    $customersList = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.phone, u.address, u.created_at, COUNT(o.id) AS order_count
        FROM users u
        LEFT JOIN orders o ON o.user_id = u.id
        WHERE u.role = 'user'
        GROUP BY u.id, u.full_name, u.email, u.phone, u.address, u.created_at
        ORDER BY u.id DESC
    ")->fetchAll();
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <?php renderHead('Quản lý', $SHOP_NAME); ?>
</head>
<body>
<?php renderHeader($SHOP_NAME, $currentUser, 'admin'); ?>

<main class="container">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
    <h2 style="margin:0;">Quản lý cửa hàng</h2>
    <a class="btn btn-outline btn-sm" href="index.php">← Xem trang bán hàng</a>
  </div>

  <div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Sản phẩm</div><div class="stat-value"><?= $totalProducts ?></div></div>
    <div class="stat-card"><div class="stat-label">Đơn hàng</div><div class="stat-value"><?= $totalOrders ?></div></div>
    <div class="stat-card"><div class="stat-label">Khách hàng</div><div class="stat-value"><?= $totalCustomers ?></div></div>
    <div class="stat-card"><div class="stat-label">Doanh thu (Hoàn thành)</div><div class="stat-value" style="color:var(--accent);"><?= formatMoney($totalRevenue) ?></div></div>
  </div>

  <div class="tabs">
    <a href="admin.php?tab=products" class="<?= $tab === 'products' ? 'active' : '' ?>">Sản phẩm (<?= $totalProducts ?>)</a>
    <a href="admin.php?tab=orders" class="<?= $tab === 'orders' ? 'active' : '' ?>">Đơn hàng (<?= $totalOrders ?>)</a>
    <a href="admin.php?tab=categories" class="<?= $tab === 'categories' ? 'active' : '' ?>">Danh mục (<?= count($categories) ?>)</a>
    <a href="admin.php?tab=users" class="<?= $tab === 'users' ? 'active' : '' ?>">Khách hàng (<?= $totalCustomers ?>)</a>
  </div>

  <?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if ($tab === 'products'): ?>
    <div class="panel panel-accent">
      <h3 style="margin-top:0;"><?= $editProduct ? 'Sửa sản phẩm #' . (int)$editProduct['id'] : 'Thêm sản phẩm mới' ?></h3>
      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $editProduct ? 'edit_product' : 'add_product' ?>">
        <?php if ($editProduct): ?>
          <input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>">
        <?php endif; ?>
        <div class="form-grid" style="margin-bottom:12px;">
          <div>
            <label class="field-label">Tên sản phẩm</label>
            <input type="text" name="name" value="<?= e($editProduct['name'] ?? '') ?>" placeholder="Vd: Bút bi xanh" required>
          </div>
          <div>
            <label class="field-label">Danh mục</label>
            <select name="category_id">
              <option value="">-- Chọn danh mục --</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (string)($editProduct['category_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="field-label">Giá bán (VNĐ)</label>
            <input type="number" name="price" value="<?= e($editProduct['price'] ?? '') ?>" min="0" required>
          </div>
          <div>
            <label class="field-label">Tồn kho</label>
            <input type="number" name="stock" value="<?= e($editProduct['stock'] ?? '') ?>" min="0" required>
          </div>
          <div>
            <label class="field-label">Ảnh <?= $editProduct ? '(bỏ trống nếu giữ cũ)' : '(tối đa 3 MB)' ?></label>
            <div class="form-grid" style="margin-bottom:12px;">
          <?php
          $imgInputs = [
              'image'  => 'Ảnh 1 (ảnh chính)',
              'image2' => 'Ảnh 2',
              'image3' => 'Ảnh 3',
          ];
          foreach ($imgInputs as $field => $label):
              $curImg = $editProduct[$field] ?? '';
          ?>
            <div>
              <label class="field-label"><?= $label ?> <?= $editProduct ? '(trống = giữ cũ)' : '(tối đa 3 MB)' ?></label>
              <?php if ($curImg !== ''): ?>
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                  <img class="thumb-sm" src="uploads/<?= e($curImg) ?>" alt="">
                  <label style="font-size:12px; color:var(--muted); display:flex; align-items:center; gap:4px; margin:0; font-weight:normal;">
                    <input type="checkbox" name="remove_<?= $field ?>" value="1" style="width:auto;"> Xóa ảnh này
                  </label>
                </div>
              <?php endif; ?>
              <input type="file" name="<?= $field ?>" accept=".jpg,.jpeg,.png,.webp">
            </div>
          <?php endforeach; ?>
        </div>
          </div>
        </div>
        <div class="form-group">
          <label class="field-label">Mô tả ngắn (không bắt buộc)</label>
          <textarea name="description" rows="2" placeholder="Đặc điểm, kích thước, màu mực..."><?= e($editProduct['description'] ?? '') ?></textarea>
        </div>
        <div style="display:flex; gap:8px;">
          <button class="btn btn-accent" type="submit"><?= $editProduct ? 'Lưu thay đổi' : '+ Thêm sản phẩm' ?></button>
          <?php if ($editProduct): ?>
            <a class="btn btn-outline" href="admin.php?tab=products">Hủy sửa</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <div class="panel">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <h3 style="margin:0;">Danh sách sản phẩm</h3>
        <form method="get" style="display:flex; gap:8px;">
          <input type="hidden" name="tab" value="products">
          <input type="text" name="q" value="<?= e($search) ?>" placeholder="Tìm sản phẩm..." style="width:200px;">
          <button class="btn btn-outline-accent btn-sm" type="submit">Tìm</button>
        </form>
      </div>

      <div class="table-wrap">
        <table>
          <thead><tr><th>Ảnh</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá bán</th><th>Tồn kho</th><th>Đã bán</th><th>Thao tác</th></tr></thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <?php $rowImgs = getProductImages($p); ?>
                  <?php if ($rowImgs): ?>
                    <div style="display:flex; gap:4px; flex-wrap:nowrap;">
                      <?php foreach ($rowImgs as $imgFile): ?>
                        <img class="thumb-sm" src="uploads/<?= e($imgFile) ?>" alt="">
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <span style="font-size:12px; color:var(--muted);">Chưa có</span>
                  <?php endif; ?>
                </td>
                <td style="font-weight:700;"><?= e($p['name']) ?></td>
                <td><?= e($p['category_name'] ?? 'Khác') ?></td>
                <td style="color:var(--accent); font-weight:700;"><?= formatMoney((int)$p['price']) ?></td>
                <td><?= (int)$p['stock'] ?></td>
                <td><?= (int)$p['sold_qty'] ?></td>
                <td>
                  <div style="display:flex; gap:6px;">
                    <a class="btn btn-outline btn-sm" href="admin.php?tab=products&edit=<?= (int)$p['id'] ?>">Sửa</a>
                    <form method="post" style="margin:0;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete_product">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button class="btn btn-soft btn-sm" type="submit" onclick="return confirm('Xóa sản phẩm này?')">Xóa</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  <?php elseif ($tab === 'orders'): ?>
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
      <a class="pill <?= $statusFilter === '' ? 'active' : '' ?>" href="admin.php?tab=orders">Tất cả</a>
      <?php foreach (allOrderStatuses() as $code => $label): ?>
        <a class="pill <?= $statusFilter === $code ? 'active' : '' ?>" href="admin.php?tab=orders&status=<?= $code ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (!$orders): ?>
      <div class="empty-state"><h3>Chưa có đơn hàng phù hợp</h3></div>
    <?php else: ?>
      <?php foreach ($orders as $o): $oid = (int)$o['id']; ?>
        <div class="panel">
          <div class="order-head">
            <div>
              <strong>Đơn #<?= $oid ?></strong> — <?= e($o['customer_name']) ?> (<?= e($o['phone']) ?>)
              <div style="font-size:12px; color:var(--muted);"><?= e($o['created_at']) ?> | <?= e($o['address']) ?><?= !empty($o['note']) ? ' | Ghi chú: ' . e($o['note']) : '' ?></div>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
              <span class="badge <?= orderStatusBadgeClass($o['status']) ?>"><?= e(orderStatusLabel($o['status'])) ?></span>
              <?php if ($o['status'] !== 'CANCELLED'): ?>
                <form method="post" style="display:flex; gap:6px; margin:0;">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="update_order_status">
                  <input type="hidden" name="order_id" value="<?= $oid ?>">
                  <select name="status" style="width:auto; padding:5px 8px; font-size:13px;">
                    <?php foreach (allOrderStatuses() as $code => $label): ?>
                      <option value="<?= $code ?>" <?= $o['status'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-accent btn-sm" type="submit">Lưu</button>
                </form>
              <?php endif; ?>
            </div>
          </div>

          <div class="table-wrap">
            <table>
              <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th></tr></thead>
              <tbody>
                <?php foreach (($itemsByOrder[$oid] ?? []) as $it): ?>
                  <tr>
                    <td><?= e($it['product_name']) ?></td>
                    <td><?= formatMoney((int)$it['unit_price']) ?></td>
                    <td><?= (int)$it['quantity'] ?></td>
                    <td><?= formatMoney((int)$it['line_total']) ?></td>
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

  <?php elseif ($tab === 'categories'): ?>
    <div class="panel panel-accent">
      <h3 style="margin-top:0;">Thêm danh mục mới</h3>
      <form method="post" style="display:flex; gap:10px; max-width:480px;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add_category">
        <input type="text" name="name" placeholder="Vd: Bút viết, Sổ tay, Giấy in..." required>
        <button class="btn btn-accent" type="submit">Thêm</button>
      </form>
    </div>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead><tr><th>ID</th><th>Tên danh mục</th><th>Số sản phẩm</th><th>Thao tác</th></tr></thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td><?= (int)$c['id'] ?></td>
                <td style="font-weight:700;"><?= e($c['name']) ?></td>
                <td><?= (int)$c['product_count'] ?></td>
                <td>
                  <form method="post" style="margin:0;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_category">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-soft btn-sm" type="submit" onclick="return confirm('Xóa danh mục này?')">Xóa</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  <?php else: ?>
    <div class="panel panel-accent">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
        <h3 style="margin:0;">Tài khoản Admin duy nhất</h3>
        <span class="badge badge-accent"><?= e($currentUser['email']) ?></span>
      </div>
      <form class="form-grid" method="post" style="max-width:780px;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="change_password">
        <div>
          <label class="field-label">Mật khẩu hiện tại</label>
          <input type="password" name="current_password" required>
        </div>
        <div>
          <label class="field-label">Mật khẩu mới (tối thiểu 6 ký tự)</label>
          <input type="password" name="new_password" minlength="6" required>
        </div>
        <div>
          <label class="field-label">Xác nhận mật khẩu mới</label>
          <input type="password" name="confirm_password" minlength="6" required>
        </div>
        <button class="btn btn-accent" type="submit">Đổi mật khẩu</button>
      </form>
    </div>

    <div class="panel">
      <h3 style="margin-top:0;">Danh sách khách hàng đã đăng ký (<?= $totalCustomers ?>)</h3>
      <?php if (!$customersList): ?>
        <p style="color:var(--muted); margin:0;">Chưa có khách hàng nào đăng ký tài khoản.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>ID</th><th>Họ tên</th><th>Email</th><th>SĐT</th><th>Địa chỉ</th><th>Số đơn</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($customersList as $u): ?>
                <tr>
                  <td><?= (int)$u['id'] ?></td>
                  <td style="font-weight:700;"><?= e($u['full_name']) ?></td>
                  <td><?= e($u['email']) ?></td>
                  <td><?= e($u['phone'] ?: '-') ?></td>
                  <td><?= e($u['address'] ?: '-') ?></td>
                  <td><?= (int)$u['order_count'] ?></td>
                  <td><?= e($u['created_at']) ?></td>
                  <td>
                    <form method="post" style="margin:0;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete_user">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <button class="btn btn-soft btn-sm" type="submit" onclick="return confirm('Xóa tài khoản khách hàng này?')">Xóa</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</main>

<?php renderFooter($SHOP_NAME); ?>
</body>
</html>