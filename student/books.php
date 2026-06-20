<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_student();

$search = sanitize_input($_GET['q'] ?? '');
$filter = sanitize_input($_GET['filter'] ?? '');
$cat_id = (int)($_GET['cat'] ?? 0);

// Build books query with optional category filter
$db     = get_db();
$sql    = 'SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
    $like  = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like]);
}

if ($filter === 'available') $sql .= ' AND b.available_copies > 0';
if ($cat_id > 0) { $sql .= ' AND b.category_id = ?'; $params[] = $cat_id; }

$sql .= ' ORDER BY b.title ASC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = get_categories();

$page_title   = 'Browse Books';
$active_nav   = 'books';
$topbar_title = 'Browse Books';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="breadcrumb-sep">/</span> Browse Books</div>
    <h1>Browse Books</h1>
    <p><?= count($books) ?> book<?= count($books) != 1 ? 's' : '' ?> found</p>
  </div>
</div>

<!-- Search & Filter Bar -->
<div class="card" style="margin-bottom:1.5rem;padding:1.1rem 1.4rem;">
  <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
    <div style="flex:1;min-width:200px;">
      <label class="form-label">Search</label>
      <div class="search-box" style="max-width:none;">
        <i class="fas fa-search"></i>
        <input type="text" name="q" class="form-control" style="padding-left:2.25rem;"
               placeholder="Search title, author, ISBN…" value="<?= htmlspecialchars($search) ?>"/>
      </div>
    </div>
    <div style="min-width:170px;">
      <label class="form-label">Category</label>
      <select class="form-control" name="cat">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $cat_id === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="min-width:150px;">
      <label class="form-label">Availability</label>
      <select class="form-control" name="filter">
        <option value="">All Books</option>
        <option value="available" <?= $filter === 'available' ? 'selected' : '' ?>>Available Only</option>
      </select>
    </div>
    <div>
      <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
      <?php if ($search || $cat_id || $filter): ?>
        <a href="books.php" class="btn btn-secondary" style="margin-left:.4rem;"><i class="fas fa-xmark"></i> Clear</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Books Grid -->
<?php if (empty($books)): ?>
  <div class="empty-state">
    <i class="fas fa-books"></i>
    <h3>No books found</h3>
    <p>Try a different search term or clear the filters.</p>
  </div>
<?php else: ?>
<div class="books-grid">
  <?php foreach ($books as $b):
    $pct = $b['total_copies'] > 0 ? round(($b['available_copies'] / $b['total_copies']) * 100) : 0;
    $available = $b['available_copies'] > 0;
  ?>
  <div class="book-card slide-up">
    <div class="book-cover">
      <!-- Decorative cover with initials -->
      <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;width:100%;height:100%;
                  background:linear-gradient(135deg, hsl(<?= (crc32($b['title']) % 360) ?>,40%,15%), hsl(<?= ((crc32($b['title']) + 120) % 360) ?>,30%,20%));">
        <i class="fas fa-book" style="font-size:2.5rem;color:rgba(255,255,255,.15);margin-bottom:.4rem;"></i>
        <div style="font-family:'Syne',sans-serif;font-size:.8rem;font-weight:700;color:rgba(255,255,255,.4);text-align:center;padding:0 .5rem;">
          <?= htmlspecialchars(substr($b['title'], 0, 20)) ?>
        </div>
      </div>
      <!-- Status pill -->
      <div style="position:absolute;top:.6rem;right:.6rem;z-index:2;">
        <span class="badge <?= $available ? 'badge-available' : 'badge-borrowed' ?>">
          <?= $available ? 'Available' : 'Borrowed' ?>
        </span>
      </div>
    </div>

    <div class="book-card-body">
      <div class="book-title"><?= htmlspecialchars($b['title']) ?></div>
      <div class="book-author"><i class="fas fa-pen-nib" style="font-size:.7rem;margin-right:.2rem;"></i><?= htmlspecialchars($b['author']) ?></div>

      <?php if ($b['category_name']): ?>
        <span class="badge badge-admin" style="margin-bottom:.5rem;"><?= htmlspecialchars($b['category_name']) ?></span>
      <?php endif; ?>

      <div style="font-size:.78rem;color:var(--text-secondary);margin-bottom:.4rem;">
        <?= $b['available_copies'] ?>/<?= $b['total_copies'] ?> copies available
      </div>
      <div class="avail-bar"><div class="avail-fill" style="width:<?= $pct ?>%"></div></div>

      <div class="book-meta">
        <?php if ($available): ?>
          <div style="width:100%;padding-top:.5rem;">
            <p style="font-size:.78rem;color:var(--text-secondary);">
              <i class="fas fa-info-circle"></i> Visit the library desk to borrow this book.
            </p>
          </div>
        <?php else: ?>
          <div style="width:100%;padding-top:.5rem;">
            <span style="font-size:.78rem;color:var(--text-muted);">
              <i class="fas fa-hourglass-half"></i> All copies currently borrowed
            </span>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
