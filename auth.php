<?php
require_once __DIR__ . '/bootstrap.php';

$requestedNext = in_array($_GET['next'] ?? '', ['cart', 'orders', 'admin'], true) ? $_GET['next'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    if (!verifyCsrf()) {
        setFlash('err', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
        header('Location: index.php');
        exit;
    }
    $redirectNext = (($_POST['next'] ?? '') === 'admin') ? 'auth.php?tab=admin' : 'index.php';
    unset($_SESSION['user_id'], $_SESSION['guest_order_ids']);
    session_regenerate_id(true);
    setFlash('ok', 'Đã đăng xuất thành công.');
    header("Location: {$redirectNext}");
    exit;
}

if ($currentUser) {
    header('Location: ' . (isAdmin($currentUser) ? 'admin.php' : 'orders.php'));
    exit;
}

$tabMap = ['login' => 'login', 'register' => 'register', 'admin' => 'admin'];
$tab   = $tabMap[$_GET['tab'] ?? 'login'] ?? 'login';
$next  = $requestedNext;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $action   = $_POST['action'] ?? '';
        $nextPost = in_array($_POST['next'] ?? '', ['cart', 'orders', 'admin'], true) ? $_POST['next'] : '';

        if ($action === 'register') {
            $tab      = 'register';
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email    = strtolower(trim((string)($_POST['email'] ?? '')));
            $phone    = trim((string)($_POST['phone'] ?? ''));
            $address  = trim((string)($_POST['address'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $confirm  = (string)($_POST['confirm_password'] ?? '');

            if ($fullName === '' || $email === '' || $password === '') {
                $error = 'Vui lòng nhập đầy đủ họ tên, email và mật khẩu.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Địa chỉ email không hợp lệ.';
            } elseif (strlen($password) < 6) {
                $error = 'Mật khẩu cần tối thiểu 6 ký tự.';
            } elseif ($password !== $confirm) {
                $error = 'Mật khẩu xác nhận không khớp.';
            } else {
                $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) {
                    $error = 'Email này đã được đăng ký.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $ins = $pdo->prepare("
                        INSERT INTO users (full_name, email, phone, address, password_hash, role)
                        VALUES (?, ?, ?, ?, ?, 'user')
                    ");
                    $ins->execute([
                        $fullName,
                        $email,
                        $phone !== '' ? $phone : null,
                        $address !== '' ? $address : null,
                        $hash,
                    ]);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$pdo->lastInsertId();
                    setFlash('ok', 'Đăng ký tài khoản thành công!');
                    $redirectAfter = $nextPost === 'cart' ? 'cart.php' : ($nextPost === 'orders' ? 'orders.php' : 'index.php');
                    header("Location: {$redirectAfter}");
                    exit;
                }
            }
        } elseif ($action === 'login' || $action === 'admin_login') {
            $tab      = $action === 'admin_login' ? 'admin' : 'login';
            $email    = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');

            if ($email === '' || $password === '') {
                $error = 'Vui lòng nhập email và mật khẩu.';
            } else {
                $stmt = $pdo->prepare("SELECT id, password_hash, role FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $u = $stmt->fetch();

                if (!$u || !password_verify($password, $u['password_hash'])) {
                    $error = 'Email hoặc mật khẩu không đúng.';
                } elseif ($action === 'admin_login' && ($u['role'] ?? 'user') !== 'admin') {
                    $error = 'Tài khoản này không có quyền Quản trị viên.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$u['id'];
                    if (($u['role'] ?? 'user') === 'admin') {
                        setFlash('ok', 'Đăng nhập Quản trị viên thành công!');
                        header('Location: admin.php');
                        exit;
                    }
                    setFlash('ok', 'Đăng nhập thành công!');
                    $redirectAfter = $nextPost === 'cart' ? 'cart.php' : ($nextPost === 'orders' ? 'orders.php' : 'index.php');
                    header("Location: {$redirectAfter}");
                    exit;
                }
            }
        }
    }
}

$flash = getFlash();
$pageTitle = match ($tab) {
    'register' => 'Đăng ký',
    'admin'    => 'Đăng nhập Admin',
    default    => 'Đăng nhập',
};
$activeNav = $tab === 'admin' ? 'admin_login' : $tab;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <?php renderHead($pageTitle, $SHOP_NAME); ?>
</head>
<body>
<?php renderHeader($SHOP_NAME, $currentUser, $activeNav); ?>

<main class="container">
  <div class="auth-box">
    <div class="tabs">
      <a href="auth.php?tab=login<?= $next ? '&next=' . $next : '' ?>" class="<?= $tab === 'login' ? 'active' : '' ?>">Đăng nhập</a>
      <a href="auth.php?tab=register<?= $next ? '&next=' . $next : '' ?>" class="<?= $tab === 'register' ? 'active' : '' ?>">Đăng ký</a>
      <a href="auth.php?tab=admin" class="<?= $tab === 'admin' ? 'active' : '' ?>">Admin</a>
    </div>

    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-err"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($tab === 'register'): ?>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="register">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-group">
          <label class="field-label">Họ và tên</label>
          <input type="text" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="field-label">Email</label>
          <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="field-label">Số điện thoại</label>
          <input type="text" name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="field-label">Địa chỉ giao hàng</label>
          <input type="text" name="address" value="<?= e($_POST['address'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="field-label">Mật khẩu (tối thiểu 6 ký tự)</label>
          <input type="password" name="password" minlength="6" required>
        </div>
        <div class="form-group">
          <label class="field-label">Xác nhận mật khẩu</label>
          <input type="password" name="confirm_password" minlength="6" required>
        </div>
        <button class="btn btn-accent btn-block" type="submit">Tạo tài khoản</button>
      </form>
    <?php elseif ($tab === 'admin'): ?>
      <p style="font-size:13px; color:var(--muted); margin-top:0;">
        Khu vực dành riêng cho tài khoản <strong>Admin duy nhất</strong> của cửa hàng.
      </p>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="admin_login">
        <div class="form-group">
          <label class="field-label">Email Admin</label>
          <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="admin@vpp.vn" required>
        </div>
        <div class="form-group">
          <label class="field-label">Mật khẩu</label>
          <input type="password" name="password" required>
        </div>
        <button class="btn btn-accent btn-block" type="submit">Đăng nhập Quản trị</button>
      </form>
    <?php else: ?>
      <p style="font-size:13px; color:var(--muted); margin-top:0;">
        Đăng nhập bằng tài khoản <strong>Khách hàng</strong> (hoặc tài khoản Admin).
      </p>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-group">
          <label class="field-label">Email</label>
          <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="field-label">Mật khẩu</label>
          <input type="password" name="password" required>
        </div>
        <button class="btn btn-accent btn-block" type="submit">Đăng nhập</button>
      </form>
    <?php endif; ?>
  </div>
</main>

<?php renderFooter($SHOP_NAME); ?>
</body>
</html>