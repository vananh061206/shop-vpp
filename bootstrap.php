<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/demo_assets.php';

$UPLOAD_DIR = $UPLOAD_DIR ?? (__DIR__ . '/uploads');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function findBackgroundImage(): ?string {
    if (is_file(__DIR__ . '/nen.png')) {
        return 'nen.png';
    }
    $files = @scandir(__DIR__);
    if (!is_array($files)) return null;
    $fallback = null;
    foreach ($files as $f) {
        if ($f === '.' || $f === '..' || !is_file(__DIR__ . '/' . $f)) continue;
        if (preg_match('/^nen(\.[a-z0-9]+)*\.(jpe?g|png|webp|gif)$/i', $f)) {
            return $f;
        }
        if ($fallback === null && preg_match('/^(bg|background)(\.[a-z0-9]+)*\.(jpe?g|png|webp|gif)$/i', $f)) {
            $fallback = $f;
        }
    }
    return $fallback;
}

function renderHead(string $title, string $shopName = ''): void {
    $fullTitle = $shopName !== '' && $title !== $shopName ? "{$title} — {$shopName}" : $title;
    $cssVer    = @filemtime(__DIR__ . '/style.css') ?: 1;
    $bgFile    = findBackgroundImage();
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($fullTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Quicksand:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?= $cssVer ?>">
    <?php if ($bgFile !== null):
        $bgVer = @filemtime(__DIR__ . '/' . $bgFile) ?: 1;
        $bgUrl = rawurlencode($bgFile) . '?v=' . $bgVer;
    ?>
    <style>:root { --bg-img: url('<?= $bgUrl ?>'); }</style>
    <?php endif; ?>
    <?php
}

function ensureDatabase(PDO $pdo, string $uploadDir): void {
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name IN ('app_meta', 'users', 'categories', 'products', 'orders', 'order_items')
    ");
    if ((int)$stmt->fetchColumn() < 6) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS app_meta (
                meta_key VARCHAR(60) PRIMARY KEY,
                meta_value VARCHAR(255) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(120) NOT NULL,
                email VARCHAR(160) NOT NULL UNIQUE,
                phone VARCHAR(30) DEFAULT NULL,
                address VARCHAR(255) DEFAULT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL UNIQUE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS products (
                id INT AUTO_INCREMENT PRIMARY KEY,
                category_id INT NULL,
                name VARCHAR(200) NOT NULL,
                description TEXT NULL,
                price INT NOT NULL DEFAULT 0,
                stock INT NOT NULL DEFAULT 0,
                image VARCHAR(255) DEFAULT NULL,
                image2 VARCHAR(255) DEFAULT NULL,
                image3 VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_products_category
                    FOREIGN KEY (category_id) REFERENCES categories(id)
                    ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS orders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                customer_name VARCHAR(120) NOT NULL,
                phone VARCHAR(30) NOT NULL,
                address VARCHAR(255) NOT NULL,
                note VARCHAR(255) DEFAULT NULL,
                total_amount INT NOT NULL DEFAULT 0,
                status ENUM('PENDING', 'CONFIRMED', 'SHIPPING', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_orders_user (user_id),
                CONSTRAINT fk_orders_user
                    FOREIGN KEY (user_id) REFERENCES users(id)
                    ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS order_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NOT NULL,
                product_id INT NULL,
                product_name VARCHAR(200) NOT NULL,
                unit_price INT NOT NULL DEFAULT 0,
                quantity INT NOT NULL DEFAULT 1,
                line_total INT NOT NULL DEFAULT 0,
                INDEX idx_order_items_order (order_id),
                CONSTRAINT fk_order_items_order
                    FOREIGN KEY (order_id) REFERENCES orders(id)
                    ON DELETE CASCADE,
                CONSTRAINT fk_order_items_product
                    FOREIGN KEY (product_id) REFERENCES products(id)
                    ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    // Tự động bổ sung cột image2, image3 nếu database cũ chưa có
    if (!$pdo->query("SHOW COLUMNS FROM products LIKE 'image2'")->fetch()) {
        $pdo->exec("ALTER TABLE products ADD COLUMN image2 VARCHAR(255) DEFAULT NULL AFTER image");
    }
    if (!$pdo->query("SHOW COLUMNS FROM products LIKE 'image3'")->fetch()) {
        $pdo->exec("ALTER TABLE products ADD COLUMN image3 VARCHAR(255) DEFAULT NULL AFTER image2");
    }

    // Luôn bảo đảm có đúng 1 tài khoản Admin mặc định
    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($adminCount === 0) {
        $adminEmail = strtolower(trim((string)(getenv('ADMIN_EMAIL') ?: 'admin@vpp.vn')));
        $adminPass  = (string)(getenv('ADMIN_PASS') ?: 'Admin@123');
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$adminEmail]);
        $existingId = $chk->fetchColumn();
        if ($existingId) {
            $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([(int)$existingId]);
        } else {
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'admin')")
                ->execute(['Quản trị viên', $adminEmail, $hash]);
        }
    }

    // Tự động nâng cấp / tạo đủ 7 loại danh mục, 20 sản phẩm & hình minh họa pastel (chỉ chạy 1 lần)
    $seededV2 = $pdo->query("SELECT meta_value FROM app_meta WHERE meta_key = 'seeded_v2'")->fetchColumn();
    if ($seededV2 === false) {
        generateDemoAssets($uploadDir);

        $pdo->beginTransaction();
        try {
            $catNames = [
                'Bút viết',
                'Sổ tay',
                'Giấy in',
                'Dụng cụ văn phòng',
                'Giấy note & Sticker',
                'Băng dính & Trang trí',
                'Phụ kiện học tập',
            ];
            $insCat = $pdo->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
            foreach ($catNames as $cname) {
                $insCat->execute([$cname]);
            }

            $catIds = [];
            foreach ($pdo->query("SELECT id, name FROM categories")->fetchAll() as $row) {
                $catIds[$row['name']] = (int)$row['id'];
            }

            $catalog = [
                ['Bút viết', 'Bút bi xanh nét mảnh 0.5mm', 'Viết trơn đều mực, không lem, phù hợp học sinh và nhân viên văn phòng.', 5000, 120, 'demo_but_bi_xanh.svg'],
                ['Bút viết', 'Bút gel mực đen nhanh khô', 'Ngòi 0.5mm sắc nét, thân nhựa nhám cầm êm tay khi ghi chép lâu.', 12000, 80, 'demo_but_gel_den.svg'],
                ['Bút viết', 'Bộ bút dạ quang pastel 6 màu', 'Tông màu dịu mắt, không làm nhòe mực in hay chữ viết tay.', 45000, 40, 'demo_but_da_quang.svg'],
                ['Bút viết', 'Bút máy luyện chữ ngòi kim tinh', 'Cán ngòi cầm gọn tay, kèm lọ mực xanh đậm bền màu.', 65000, 28, 'demo_but_may.svg'],
                ['Bút viết', 'Bộ bút lông màu 12 cây 2 đầu', 'Một đầu brush mềm tô màu, một đầu mảnh vẽ nét viết tiêu đề đẹp.', 89000, 42, 'demo_but_long_mau.svg'],

                ['Sổ tay', 'Sổ tay lò xo A5 200 trang', 'Giấy định lượng dày, chống thấm mực, tiện mang theo đi học và họp.', 35000, 60, 'demo_so_lo_xo.svg'],
                ['Sổ tay', 'Sổ kế hoạch bìa cứng kẻ caro', 'Thiết kế tối giản gọn gàng, hỗ trợ ghi chú lịch làm việc theo tuần.', 58000, 35, 'demo_so_ke_hoach.svg'],
                ['Sổ tay', 'Sổ còng bìa nhựa trong A5', 'Tháo lắp thêm giấy dễ dàng, kèm 60 tờ ruột kẻ ngang dày dặn.', 55000, 36, 'demo_so_cong.svg'],

                ['Giấy in', 'Giấy in A4 70gsm (tập 500 tờ)', 'Độ trắng tiêu chuẩn, ít bụi giấy, phù hợp máy in laser và in phun.', 78000, 50, 'demo_giay_a4.svg'],
                ['Giấy in', 'Bìa trình ký kẹp hồ sơ A4 pastel', 'Kẹp kim loại chắc tay, bề mặt mịn chống thấm nhẹ.', 32000, 54, 'demo_bia_trinh_ky.svg'],
                ['Giấy in', 'Túi đựng tài liệu 12 ngăn kéo gọn', 'Phân loại hóa đơn và bài tập gọn gàng theo từng ngăn có nhãn.', 68000, 30, 'demo_tui_ho_so.svg'],

                ['Dụng cụ văn phòng', 'Kẹp bướm pastel hộp 12 cái', 'Kẹp tài liệu chắc chắn, lớp sơn mịn tông xanh bạc hà thanh lịch.', 22000, 75, 'demo_kep_buom.svg'],
                ['Dụng cụ văn phòng', 'Dập ghim mini kèm hộp ghim số 10', 'Kích thước bỏ túi, dập nhẹ tay được khoảng 15 tờ giấy A4.', 38000, 48, 'demo_dap_ghim.svg'],
                ['Dụng cụ văn phòng', 'Kéo văn phòng tay cầm êm màu bạc hà', 'Lưỡi thép không gỉ cắt giấy sắc gọn, tay cầm bo tròn thoải mái.', 27000, 62, 'demo_keo_vp.svg'],

                ['Giấy note & Sticker', 'Giấy note dán ghi chú pastel (5 màu)', 'Keo dính tốt không rách giấy, tiện nhắc việc và đánh dấu trang.', 18000, 110, 'demo_giay_note.svg'],
                ['Giấy note & Sticker', 'Bộ sticker dán sổ tay dễ thương (4 tờ)', 'Chất liệu decal mờ viết đè được, trang trí planner và vở học.', 24000, 95, 'demo_sticker_set.svg'],

                ['Băng dính & Trang trí', 'Bộ băng dính washi 4 cuộn', 'Dễ xé bằng tay, dùng trang trí sổ tay và đánh dấu hồ sơ tiện lợi.', 29000, 45, 'demo_washi_tape.svg'],
                ['Băng dính & Trang trí', 'Băng dính trong & dao rọc giấy mini', 'Bộ đôi cắt dán gọn gàng để gói quà và xử lý bưu kiện nhỏ.', 21000, 66, 'demo_dao_roc_giay.svg'],

                ['Phụ kiện học tập', 'Hộp bút vải canvas tối giản', 'Đựng gọn 20–25 cây bút, khóa kéo mượt và dễ giặt sạch.', 52000, 40, 'demo_hop_but.svg'],
                ['Phụ kiện học tập', 'Bộ thước kẻ tam giác & đo độ pastel', 'Vạch chia rõ nét khó phai, thiết kế bo góc an toàn khi mang theo.', 25000, 70, 'demo_thuoc_ke.svg'],
            ];

            $findProd = $pdo->prepare("SELECT id, image FROM products WHERE name = ? LIMIT 1");
            $updProd  = $pdo->prepare("UPDATE products SET category_id = ?, image = COALESCE(NULLIF(image, ''), ?) WHERE id = ?");
            $insProd  = $pdo->prepare("
                INSERT INTO products (category_id, name, description, price, stock, image)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($catalog as [$cat, $name, $desc, $price, $stock, $imgFile]) {
                $cid = $catIds[$cat] ?? null;
                $findProd->execute([$name]);
                $existing = $findProd->fetch();
                if ($existing) {
                    $updProd->execute([$cid, $imgFile, (int)$existing['id']]);
                } else {
                    $insProd->execute([$cid, $name, $desc, $price, $stock, $imgFile]);
                }
            }

            $pdo->prepare("INSERT IGNORE INTO app_meta (meta_key, meta_value) VALUES ('seeded', '1')")->execute();
            $pdo->prepare("INSERT INTO app_meta (meta_key, meta_value) VALUES ('seeded_v2', '1') ON DUPLICATE KEY UPDATE meta_value = '1'")->execute();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
}

ensureDatabase($pdo, $UPLOAD_DIR);

function e(mixed $val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatMoney(int|float $amount): string {
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool {
    $token = (string)($_POST['csrf_token'] ?? '');
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function safeReturnUrl(string $url): string {
    $url = trim($url);
    if ($url === '' || preg_match('/[\r\n]/', $url) || str_contains($url, '://') || str_starts_with($url, '//') || str_contains($url, '\\')) {
        return 'index.php';
    }
    if (preg_match('/^(index|cart|orders|admin)\.php(\?.*)?$/', $url)) {
        return $url;
    }
    return 'index.php';
}

function currentUser(PDO $pdo): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare("SELECT id, full_name, email, phone, address, role FROM users WHERE id = ?");
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function isAdmin(?array $user): bool {
    return $user !== null && ($user['role'] ?? 'user') === 'admin';
}

function cartCount(): int {
    $total = 0;
    foreach (($_SESSION['cart'] ?? []) as $qty) {
        $total += max(0, (int)$qty);
    }
    return $total;
}

function allOrderStatuses(): array {
    return [
        'PENDING'   => 'Chờ xác nhận',
        'CONFIRMED' => 'Đã xác nhận',
        'SHIPPING'  => 'Đang giao',
        'COMPLETED' => 'Hoàn thành',
        'CANCELLED' => 'Đã hủy',
    ];
}

function orderStatusLabel(string $status): string {
    return allOrderStatuses()[$status] ?? $status;
}

function orderStatusBadgeClass(string $status): string {
    return match ($status) {
        'PENDING'   => 'badge-tint',
        'CONFIRMED' => 'badge-accent',
        'SHIPPING'  => 'badge-accent',
        'COMPLETED' => 'badge-outline',
        'CANCELLED' => 'badge-soft',
        default     => 'badge-soft',
    };
}

function renderPlaceholderSvg(): string {
    return '<div class="thumb-placeholder">'
        . '<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#2F756D" stroke-width="1.6">'
        . '<rect x="4" y="3" width="16" height="18" rx="2"/>'
        . '<line x1="8" y1="8" x2="16" y2="8" stroke="#2B3332"/>'
        . '<line x1="8" y1="12" x2="16" y2="12" stroke="#2B3332"/>'
        . '<line x1="8" y1="16" x2="13" y2="16" stroke="#2B3332"/>'
        . '</svg><span>VPP</span></div>';
}

function renderHeader(string $shopName, ?array $user, string $activePage = 'home', string $search = ''): void {
    $count = cartCount();
    ?>
    <header class="site-header">
      <div class="header-inner">
        <a class="brand" href="index.php">
          <span class="brand-mark">VPP</span>
          <span><?= e($shopName) ?></span>
        </a>

        <nav class="nav-links">
          <a href="index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Trang chủ</a>
          <a href="index.php?view=all" class="<?= $activePage === 'products' ? 'active' : '' ?>">Sản phẩm</a>
          <?php if ($user): ?>
            <a href="orders.php" class="<?= $activePage === 'orders' ? 'active' : '' ?>">Đơn hàng</a>
            <?php if (isAdmin($user)): ?>
              <a href="admin.php" class="<?= $activePage === 'admin' ? 'active' : '' ?>">Quản lý</a>
              <a href="goi_dich_vu.php" class="<?= $activePage === 'plan' ? 'active' : '' ?>">Gói dịch vụ</a>
            <?php endif; ?>
            <form method="post" action="auth.php" class="nav-logout-form" onsubmit="return confirm('Đăng xuất tài khoản này?')">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="nav-link-btn">Đăng xuất (<?= e($user['full_name']) ?>)</button>
            </form>
          <?php else: ?>
            <a href="auth.php?tab=register" class="<?= $activePage === 'register' ? 'active' : '' ?>">Đăng ký</a>
            <a href="auth.php?tab=login" class="<?= in_array($activePage, ['login', 'admin_login'], true) ? 'active' : '' ?>">Đăng nhập</a>
            <a href="orders.php" class="<?= $activePage === 'orders' ? 'active' : '' ?>">Đơn hàng</a>
          <?php endif; ?>
        </nav>

        <div class="header-tools">
          <form class="search-form" method="get" action="index.php">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Tìm kiếm...">
            <button type="submit" aria-label="Tìm kiếm">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <circle cx="11" cy="11" r="7"/>
                <line x1="20" y1="20" x2="16.2" y2="16.2"/>
              </svg>
            </button>
          </form>

          <a class="cart-btn" href="cart.php" aria-label="Giỏ hàng">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
              <circle cx="9" cy="20" r="1.5"/>
              <circle cx="17" cy="20" r="1.5"/>
              <path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6"/>
            </svg>
            <?php if ($count > 0): ?>
              <span class="cart-badge"><?= $count ?></span>
            <?php endif; ?>
          </a>
        </div>
      </div>
    </header>
    <?php
}

function renderFooter(string $shopName): void {
    ?>
    <footer class="site-footer">
      <div class="footer-inner">
        <div>
          <strong><?= e($shopName) ?></strong> — Cửa hàng văn phòng phẩm
        </div>
      </div>
    </footer>
    <?php
}

$currentUser = currentUser($pdo);
function uploadProductImage(array $file, ?string $oldPath = null): ?string {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $oldPath;
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        return $oldPath;
    }

    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($extMap[$mime])) {
        return $oldPath;
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
    if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
        if ($oldPath && strpos($oldPath, 'uploads/') === 0) {
            $oldFull = __DIR__ . '/' . $oldPath;
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }
        return 'uploads/' . $filename;
    }
    return $oldPath;
}

function getProductImages(array $product, string $primaryCol = 'image'): array {
    $images = [];
    foreach ([$primaryCol, 'image2', 'image3'] as $col) {
        $val = trim((string)($product[$col] ?? ''));
        if ($val !== '') {
            $images[] = $val;
        }
    }
    return $images;
}