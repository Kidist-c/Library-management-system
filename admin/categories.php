<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize_input($_POST['action'] ?? '');
    $db     = get_db();

    if ($action === 'add') {
        $name = sanitize_input($_POST['name'] ?? '');
        $desc = sanitize_input($_POST['description'] ?? '');
        if ($name) {
            $db->prepare('INSERT INTO categories (name, description) VALUES (?,?)')->execute([$name, $desc]);
            set_flash('success', 'Category added.');
        } else {
            set_flash('error', 'Category name is required.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['cat_id'] ?? 0);
        // Check if books exist in category
        $cnt = $db->prepare('SELECT COUNT(*) FROM books WHERE category_id = ?');
        $cnt->execute([$id]);
        if ($cnt->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete — books are assigned to this category.');
        } else {
            $db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            set_flash('success', 'Category deleted.');
        }
    }
    header('Location: categories.php'); exit;
}

$categories = get_db()->query('SELECT c.*, COUNT(b.id) AS book_count FROM categories c LEFT JOIN books b ON b.category_id = c.id GROUP BY c.id ORDER BY c.name')->fetchAll();

$page_title   = 'Categories';
$active_nav   = 'categories';
$topbar_title = 'Book Categories';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="breadcrumb-sep">/</span> Categories</div>
    <h1>Categories</h1>
    <p>Organise your book catalogue</p>
  </div>
  <button class="btn btn-primary" data-modal-open="addCatModal">
    <i class="fas fa-plus"></i> Add Category
  </button>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">All Categories</div>
    <div class="table-actions">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search…" data-search-table="catsTable"/>
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table id="catsTable">
      <thead><tr><th>#</th><th>Name</th><th>Description</th><th>Books</th><th>Created</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $i => $c): ?>
        <tr>
          <td style="color:var(--text-muted);font-size:.8rem;"><?= $i + 1 ?></td>
          <td style="font-weight:600;"><?= htmlspecialchars($c['name']) ?></td>
          <td style="color:var(--text-secondary);font-size:.875rem;"><?= $c['description'] ? htmlspecialchars($c['description']) : '<span class="text-muted">—</span>' ?></td>
          <td><span class="badge badge-admin"><?= $c['book_count'] ?> book<?= $c['book_count'] != 1 ? 's' : '' ?></span></td>
          <td style="color:var(--text-secondary);font-size:.85rem;"><?= format_date($c['created_at']) ?></td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="delete"/>
              <input type="hidden" name="cat_id" value="<?= $c['id'] ?>"/>
              <button class="btn btn-danger btn-sm"
                data-confirm="Delete category '<?= htmlspecialchars($c['name']) ?>'?">
                <i class="fas fa-trash"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Category Modal -->
<div class="modal-backdrop" id="addCatModal">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-tag text-teal" style="margin-right:.4rem;"></i> Add Category</div>
      <button class="modal-close" data-modal-close="addCatModal"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add"/>
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Category Name *</label>
          <input class="form-control" type="text" name="name" placeholder="e.g. Science Fiction" required autofocus/>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="3" placeholder="Brief description…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close="addCatModal">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Add</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
