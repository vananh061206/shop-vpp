<?php
require_once __DIR__ . '/bootstrap.php';

$categories = $pdo->query("
    SELECT c.id, c.name, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.id
")->fetchAll();

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$view      = trim((string)($_GET['view'] ?? ''));
$catId     = isset($_GET['cat']) && $_GET['cat'] !== '' ? (int)$_GET['cat'] : 0;
$search    = trim((string)($_GET['q'] ?? ''));
$sort      = trim((string)($_GET['sort'] ?? 'best'));

$soldJoin = "
    LEFT JOIN (
        SELECT oi.product_id, SUM(oi.quantity) AS sold_qty
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        WHERE o.status <> 'CANCELLED' AND oi.product_id IS NOT NULL
        GROUP BY oi.product_id
    ) s ON s.product_id = p.id
";

$detailProduct = null;
$relatedProducts = [];
if ($productId > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name, COALESCE(s.sold_qty, 0) AS sold_qty
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        {$soldJoin}
        WHERE p.id = ?
    ");
    $stmt->execute([$productId]);
    $detailProduct = $stmt->fetch() ?: null;

    if ($detailProduct) {
        $relStmt = $pdo->prepare("
            SELECT p.*, c.name AS category_name, COALESCE(s.sold_qty, 0) AS sold_qty
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            {$soldJoin}
            WHERE p.id <> ?
            ORDER BY (p.category_id <=> ?) DESC, p.id DESC
            LIMIT 4
        ");
        $relStmt->execute([$productId, $detailProduct['category_id']]);
        $relatedProducts = $relStmt->fetchAll();
    }
}

$isCatalogMode = ($productId === 0) && ($view === 'all' || $catId > 0 || $search !== '');
$orderMap = [
    'best'       => 'sold_qty DESC, p.id ASC',
    'newest'     => 'p.id DESC',
    'price_asc'  => 'p.price ASC, p.id ASC',
    'price_desc' => 'p.price DESC, p.id ASC',
];
$orderBy = $orderMap[$sort] ?? $orderMap['best'];

$products = [];
$totalProductsCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

if ($productId === 0) {
    $sql = "
        SELECT p.*, c.name AS category_name, COALESCE(s.sold_qty, 0) AS sold_qty
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        {$soldJoin}
        WHERE 1=1
    ";
    $params = [];
    if ($catId > 0) {
        $sql .= " AND p.category_id = ?";
        $params[] = $catId;
    }
    if ($search !== '') {
        $sql .= " AND p.name LIKE ?";
        $params[] = "%{$search}%";
    }
    $sql .= " ORDER BY {$orderBy}";
    if (!$isCatalogMode) {
        $sql .= " LIMIT 20";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
}

$currentCatName = '';
if ($catId > 0) {
    foreach ($categories as $c) {
        if ((int)$c['id'] === $catId) {
            $currentCatName = $c['name'];
            break;
        }
    }
}

$activePage = ($isCatalogMode || $detailProduct) ? 'products' : 'home';
$returnPath = 'index.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
$flash = getFlash();

function renderProductCard(array $p, string $returnPath): void {
    $stock = (int)$p['stock'];
    $sold  = (int)($p['sold_qty'] ?? 0);
    ?>
    <article class="product-card">
      <a class="product-thumb" href="index.php?id=<?= (int)$p['id'] ?>">
        <?php if (!empty($p['image'])): ?>
          <img src="uploads/<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>">
        <?php else: ?>
          <?= renderPlaceholderSvg() ?>
        <?php endif; ?>
        <?php if ($stock <= 0): ?>
          <span class="stock-tag">Hết hàng</span>
        <?php endif; ?>
      </a>
      <div class="product-body">
        <span class="cat-chip"><?= e($p['category_name'] ?? 'Văn phòng phẩm') ?></span>
        <a class="product-title" href="index.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a>
        <div class="product-meta">
          <span>Còn: <strong><?= $stock ?></strong></span>
          <span>•</span>
          <span>Đã bán: <?= $sold ?></span>
        </div>
        <div class="product-price"><?= formatMoney((int)$p['price']) ?></div>
        <div class="product-actions">
          <?php if ($stock > 0): ?>
            <form method="post" action="cart.php" class="card-cart-form">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
              <input type="hidden" name="return_url" value="<?= e($returnPath) ?>">
              <input class="card-qty-input" type="number" name="qty" value="1" min="1" max="<?= $stock ?>" aria-label="Số lượng">
              <button class="btn btn-outline-accent btn-sm card-add-btn" type="submit">+ Giỏ hàng</button>
            </form>
          <?php else: ?>
            <button class="btn btn-outline btn-sm btn-block" type="button" disabled>Tạm hết hàng</button>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <?php renderHead($SHOP_NAME, $SHOP_NAME); ?>
</head>
<body>
<?php renderHeader($SHOP_NAME, $currentUser, $activePage, $search); ?>

<main class="container">
  <?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if ($productId > 0): ?>
    <?php if (!$detailProduct): ?>
      <div class="empty-state">
        <h3>Không tìm thấy sản phẩm</h3>
        <a class="btn btn-accent" href="index.php">Về trang chủ</a>
      </div>
    <?php else: ?>
      <p style="margin-top:0; font-size:13px; background:rgba(255,255,255,0.85); display:inline-block; padding:5px 12px; border-radius:99px;">
        <a href="index.php">Trang chủ</a> / <a href="index.php?view=all">Sản phẩm</a> / <?= e($detailProduct['name']) ?>
      </p>

      <div class="detail-grid">
        <?php $galleryImages = getProductImages($detailProduct); ?>
        <div class="product-gallery">
          <div class="gallery-main">
            <?php if ($galleryImages): ?>
              <img id="mainProductImg" src="uploads/<?= e($galleryImages[0]) ?>" alt="<?= e($detailProduct['name']) ?>">
              <?php if (count($galleryImages) > 1): ?>
                <button type="button" class="gallery-nav prev" id="galleryPrev" aria-label="Ảnh trước">‹</button>
                <button type="button" class="gallery-nav next" id="galleryNext" aria-label="Ảnh sau">›</button>
              <?php endif; ?>
            <?php else: ?>
              <?= renderPlaceholderSvg() ?>
            <?php endif; ?>
          </div>

          <?php if (count($galleryImages) > 1): ?>
            <div class="gallery-thumbs">
              <?php foreach ($galleryImages as $idx => $imgFile): ?>
                <button
                  type="button"
                  class="gallery-thumb<?= $idx === 0 ? ' active' : '' ?>"
                  data-src="uploads/<?= e($imgFile) ?>"
                  aria-label="Xem ảnh <?= $idx + 1 ?>"
                >
                  <img src="uploads/<?= e($imgFile) ?>" alt="<?= e($detailProduct['name']) ?> - ảnh <?= $idx + 1 ?>">
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div>
          <span class="badge badge-tint"><?= e($detailProduct['category_name'] ?? 'Văn phòng phẩm') ?></span>
          <h1 style="margin:12px 0 8px; font-size:27px;"><?= e($detailProduct['name']) ?></h1>
          <div class="detail-price"><?= formatMoney((int)$detailProduct['price']) ?></div>

          <?php if (!empty($detailProduct['description'])): ?>
            <div class="detail-desc"><?= nl2br(e($detailProduct['description'])) ?></div>
          <?php endif; ?>

          <div class="detail-meta">
            <div><strong>Loại sản phẩm:</strong> <?= e($detailProduct['category_name'] ?? 'Khác') ?></div>
            <div><strong>Đã bán:</strong> <?= (int)$detailProduct['sold_qty'] ?> sản phẩm</div>
            <div><strong>Số lượng còn lại:</strong> <?= (int)$detailProduct['stock'] > 0 ? (int)$detailProduct['stock'] . ' sản phẩm' : 'Hết hàng' ?></div>
          </div>

          <?php if ((int)$detailProduct['stock'] > 0): ?>
            <form method="post" action="cart.php" style="display:flex; flex-wrap:wrap; gap:10px; align-items:end;">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?= (int)$detailProduct['id'] ?>">
              <input type="hidden" name="return_url" value="<?= e($returnPath) ?>">
              <div style="width:100px;">
                <label class="field-label" for="qty">Số lượng</label>
                <input id="qty" type="number" name="qty" value="1" min="1" max="<?= (int)$detailProduct['stock'] ?>">
              </div>
              <button class="btn btn-outline-accent" type="submit">Thêm vào giỏ</button>
              <button class="btn btn-accent" type="submit" name="buy_now" value="1">Mua ngay</button>
            </form>
          <?php else: ?>
            <button class="btn btn-outline" type="button" disabled>Sản phẩm tạm hết hàng</button>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($relatedProducts): ?>
        <div class="section-head">
          <h2>Sản phẩm liên quan</h2>
          <div class="section-line"></div>
        </div>
        <div class="product-grid">
          <?php foreach ($relatedProducts as $rp) renderProductCard($rp, $returnPath); ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>

  <?php else: ?>
    <?php if (!$isCatalogMode): ?>
      <section class="hero-wrap">
        <div class="hero-carousel" id="heroCarousel">
          <div class="hero-slide slide-accent active">
            <div class="hero-content">
              <span class="hero-kicker">Cửa hàng văn phòng phẩm</span>
              <h1>Đồ dùng gọn gàng, nhẹ nhàng mỗi ngày</h1>
              <p>Hơn <?= $totalProductsCount ?> sản phẩm thuộc <?= count($categories) ?> danh mục: bút viết, sổ tay, giấy in, sticker và phụ kiện học tập pastel.</p>
              <a class="btn btn-white" href="index.php?view=all">Xem tất cả sản phẩm</a>
            </div>
            <div class="hero-art">
              <svg width="150" height="130" viewBox="0 0 160 140" fill="none" stroke="#FFFFFF" stroke-width="3">
                <rect x="42" y="20" width="76" height="100" rx="10" stroke="rgba(255,255,255,0.85)" stroke-width="4"/>
                <line x1="58" y1="46" x2="102" y2="46" stroke="#FFFFFF" stroke-width="4" stroke-linecap="round"/>
                <line x1="58" y1="68" x2="102" y2="68" stroke="#FFFFFF" stroke-width="4" stroke-linecap="round"/>
                <line x1="58" y1="90" x2="88" y2="90" stroke="#FFFFFF" stroke-width="4" stroke-linecap="round"/>
              </svg>
            </div>
          </div>

          <div class="hero-slide slide-accent">
            <div class="hero-content">
              <span class="hero-kicker">Đặt hàng trực tuyến</span>
              <h1>Mua sắm và theo dõi đơn hàng dễ dàng</h1>
              <p>Đăng ký tài khoản miễn phí để lưu thông tin giao hàng và quản lý toàn bộ đơn đã đặt.</p>
              <a class="btn btn-white" href="auth.php?tab=register">Đăng ký tài khoản</a>
            </div>
            <div class="hero-art">
              <svg width="150" height="130" viewBox="0 0 160 140" fill="none" stroke="#FFFFFF" stroke-width="3">
                <circle cx="80" cy="70" r="48" stroke="rgba(255,255,255,0.65)" stroke-width="4"/>
                <path d="M58 72 L73 87 L104 54" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>

          <button class="hero-arrow prev" type="button" onclick="moveSlide(-1)" aria-label="Slide trước">‹</button>
          <button class="hero-arrow next" type="button" onclick="moveSlide(1)" aria-label="Slide sau">›</button>
        </div>
        <div class="hero-dots">
          <button class="hero-dot active" type="button" onclick="showSlide(0)" aria-label="Slide 1"></button>
          <button class="hero-dot" type="button" onclick="showSlide(1)" aria-label="Slide 2"></button>
        </div>
      </section>

      <?php if ($categories): ?>
        <div class="cat-strip">
          <a class="pill active" href="index.php?view=all">Tất cả (<?= $totalProductsCount ?>)</a>
          <?php foreach ($categories as $c): ?>
            <a class="pill" href="index.php?cat=<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= (int)$c['product_count'] ?>)</a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="section-head">
        <h2>Sản phẩm nổi bật</h2>
        <div class="section-line"></div>
      </div>

      <?php if ($products): ?>
        <div class="product-grid">
          <?php foreach ($products as $p) renderProductCard($p, $returnPath); ?>
        </div>
        <?php if ($totalProductsCount > count($products)): ?>
          <div style="text-align:center; margin-top:26px;">
            <a class="btn btn-accent" href="index.php?view=all">Xem tất cả sản phẩm (<?= $totalProductsCount ?>)</a>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty-state">
          <h3>Chưa có sản phẩm nào</h3>
          <a class="btn btn-accent" href="auth.php?tab=admin">Đăng nhập Admin</a>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <div class="section-head" style="text-align:left; margin-bottom:14px;">
        <h2>
          <?php if ($search !== ''): ?>
            Kết quả tìm kiếm: "<?= e($search) ?>"
          <?php elseif ($currentCatName !== ''): ?>
            <?= e($currentCatName) ?>
          <?php else: ?>
            Tất cả sản phẩm
          <?php endif; ?>
          <span style="font-size:15px; font-weight:600; color:var(--muted);">(<?= count($products) ?>)</span>
        </h2>
        <div class="section-line" style="margin:8px 0 0;"></div>
      </div>

      <div class="filter-bar">
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
          <a class="pill <?= $catId === 0 ? 'active' : '' ?>" href="index.php?view=all<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>">Tất cả (<?= $totalProductsCount ?>)</a>
          <?php foreach ($categories as $c): ?>
            <a class="pill <?= $catId === (int)$c['id'] ? 'active' : '' ?>" href="index.php?cat=<?= (int)$c['id'] ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"><?= e($c['name']) ?> (<?= (int)$c['product_count'] ?>)</a>
          <?php endforeach; ?>
        </div>

        <form method="get" action="index.php" style="display:flex; align-items:center; gap:8px;">
          <?php if ($view !== ''): ?><input type="hidden" name="view" value="all"><?php endif; ?>
          <?php if ($catId > 0): ?><input type="hidden" name="cat" value="<?= $catId ?>"><?php endif; ?>
          <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
          <select name="sort" onchange="this.form.submit()" style="width:auto;">
            <option value="best" <?= $sort === 'best' ? 'selected' : '' ?>>Bán chạy nhất</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
          </select>
        </form>
      </div>

      <?php if ($products): ?>
        <div class="product-grid">
          <?php foreach ($products as $p) renderProductCard($p, $returnPath); ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <h3>Không có sản phẩm phù hợp</h3>
          <a class="btn btn-outline" href="index.php?view=all">Xem tất cả sản phẩm</a>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</main>

<?php renderFooter($SHOP_NAME); ?>

<script>
(function() {
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.hero-dot');
  if (slides.length < 2) return;
  let idx = 0;

  window.showSlide = function(i) {
    idx = (i + slides.length) % slides.length;
    slides.forEach((s, k) => s.classList.toggle('active', k === idx));
    dots.forEach((d, k) => d.classList.toggle('active', k === idx));
  };

  window.moveSlide = function(step) { window.showSlide(idx + step); };
  setInterval(() => window.moveSlide(1), 6000);
})();
</script>
<script>
(function() {
  const mainImg = document.getElementById('mainProductImg');
  const thumbs = Array.from(document.querySelectorAll('.gallery-thumb'));
  const prevBtn = document.getElementById('galleryPrev');
  const nextBtn = document.getElementById('galleryNext');
  if (!mainImg || thumbs.length === 0) return;

  let current = 0;
  function showGalleryImage(index) {
    current = (index + thumbs.length) % thumbs.length;
    mainImg.src = thumbs[current].dataset.src;
    thumbs.forEach((btn, i) => btn.classList.toggle('active', i === current));
  }

  thumbs.forEach((btn, i) => {
    btn.addEventListener('click', () => showGalleryImage(i));
  });
  if (prevBtn) prevBtn.addEventListener('click', () => showGalleryImage(current - 1));
  if (nextBtn) nextBtn.addEventListener('click', () => showGalleryImage(current + 1));
})();
</script>
</body>
</html>