<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$message = '';
$msgType = 'success';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize_input($_POST['action'] ?? '');

    if ($action === 'add') {
        $data = [
            'title'          => sanitize_input($_POST['title'] ?? ''),
            'author'         => sanitize_input($_POST['author'] ?? ''),
            'isbn'           => sanitize_input($_POST['isbn'] ?? ''),
            'category_id'    => (int)($_POST['category_id'] ?? 0),
            'publisher'      => sanitize_input($_POST['publisher'] ?? ''),
            'publish_year'   => sanitize_input($_POST['publish_year'] ?? ''),
            'total_copies'   => max(1, (int)($_POST['total_copies'] ?? 1)),
            'description'    => sanitize_input($_POST['description'] ?? ''),
            'location_shelf' => sanitize_input($_POST['location_shelf'] ?? ''),
        ];
        if (empty($data['title']) || empty($data['author'])) {
            set_flash('error', 'Title and Author are required.');
        } else {
            $r = add_book($data);
            set_flash('success', 'Book added successfully.');
            log_activity('admin', current_user()['id'], 'add_book', 'Added: ' . $data['title']);
        }
        header('Location: books.php'); exit;

    } elseif ($action === 'edit') {
        $id   = (int)($_POST['book_id'] ?? 0);
        $data = [
            'title'          => sanitize_input($_POST['title'] ?? ''),
            'author'         => sanitize_input($_POST['author'] ?? ''),
            'isbn'           => sanitize_input($_POST['isbn'] ?? ''),
            'category_id'    => (int)($_POST['category_id'] ?? 0),
            'publisher'      => sanitize_input($_POST['publisher'] ?? ''),
            'publish_year'   => sanitize_input($_POST['publish_year'] ?? ''),
            'total_copies'   => max(1, (int)($_POST['total_copies'] ?? 1)),
            'description'    => sanitize_input($_POST['description'] ?? ''),
            'location_shelf' => sanitize_input($_POST['location_shelf'] ?? ''),
        ];
        update_book($id, $data);
        set_flash('success', 'Book updated.');
        log_activity('admin', current_user()['id'], 'edit_book', "Edited book #{$id}");
        header('Location: books.php'); exit;

    } elseif ($action === 'delete') {
        $id = (int)($_POST['book_id'] ?? 0);
        $r  = delete_book($id);
        set_flash($r['success'] ? 'success' : 'error', $r['success'] ? 'Book deleted.' : ($r['message'] ?? 'Delete failed.'));
        log_activity('admin', current_user()['id'], 'delete_book', "Deleted book #{$id}");
        header('Location: books.php'); exit;
    }
}

$search     = sanitize_input($_GET['q'] ?? '');
$filter     = sanitize_input($_GET['filter'] ?? '');
$books      = get_all_books($search, $filter);
$categories = get_categories();

$page_title   = 'Books';
$active_nav   = 'books';
$topbar_title = 'Book Catalogue';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="breadcrumb-sep">/</span> Books</div>
    <h1>Book Catalogue</h1>
    <p><?= count($books) ?> book<?= count($books)!=1?'s':'' ?> in library</p>
  </div>
  <button class="btn btn-primary" data-modal-open="addBookModal">
    <i class="fas fa-plus"></i> Add Book
  </button>
</div>

<!-- Table -->
<div class="table-card">
  <div class="table-header">
    <div class="table-title">All Books</div>
    <div class="table-actions">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search title, author, ISBN…" data-search-table="booksTable" value="<?= htmlspecialchars($search) ?>"/>
      </div>
      <div data-filter-group style="display:flex;gap:.4rem;">
        <button class="btn btn-secondary btn-sm <?= $filter===''?'active':'' ?>" data-filter-table="booksTable" data-filter="all">All</button>
        <button class="btn btn-secondary btn-sm <?= $filter==='available'?'active':'' ?>" data-filter-table="booksTable" data-filter="available">Available</button>
        <button class="btn btn-secondary btn-sm <?= $filter==='borrowed'?'active':'' ?>" data-filter-table="booksTable" data-filter="borrowed">Borrowed Out</button>
      </div>
      <button class="btn btn-secondary btn-sm" onclick="exportTableCSV('booksTable','books.csv')">
        <i class="fas fa-download"></i> Export
      </button>
    </div>
  </div>

  <div class="table-scroll">
    <table id="booksTable">
      <thead><tr>
        <th>#</th>
        <th>Title</th>
        <th>Author</th>
        <th>Category</th>
        <th>ISBN</th>
        <th>Shelf</th>
        <th>Availability</th>
        <th>Actions</th>
      </tr></thead>
      <tbody>
        <?php if (empty($books)): ?>
        <tr><td colspan="8">
          <div class="empty-state">
            <i class="fas fa-books"></i>
            <h3>No books found</h3>
            <p>Add your first book using the button above.</p>
          </div>
        </td></tr>
        <?php endif; ?>
        <?php foreach ($books as $i => $b):
          $avail_status = $b['available_copies'] > 0 ? 'available' : 'borrowed';
        ?>
        <tr data-status="<?= $avail_status ?>">
          <td style="color:var(--text-muted);font-size:.8rem;"><?= $i+1 ?></td>
          <td>
            <div style="font-weight:600;"><?= htmlspecialchars($b['title']) ?></div>
            <?php if ($b['publish_year']): ?>
              <div style="font-size:.75rem;color:var(--text-muted);"><?= $b['publish_year'] ?></div>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($b['author']) ?></td>
          <td>
            <?php if ($b['category_name']): ?>
              <span class="badge badge-admin"><?= htmlspecialchars($b['category_name']) ?></span>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td style="font-size:.8rem;color:var(--text-muted);"><?= $b['isbn'] ? htmlspecialchars($b['isbn']) : '—' ?></td>
          <td><code style="font-size:.8rem;color:var(--teal-500);"><?= $b['location_shelf'] ? htmlspecialchars($b['location_shelf']) : '—' ?></code></td>
          <td id="avail_<?= $b['id'] ?>">
            <span style="font-size:.85rem;"><?= $b['available_copies'] ?>/<?= $b['total_copies'] ?></span>
            <div class="avail-bar">
              <div class="avail-fill" style="width:<?= $b['total_copies']>0 ? round(($b['available_copies']/$b['total_copies'])*100) : 0 ?>%"></div>
            </div>
          </td>
          <td>
            <div style="display:flex;gap:.4rem;">
              <!-- Edit -->
              <button class="btn btn-secondary btn-sm"
                data-edit-book='<?= htmlspecialchars(json_encode([
                  'book_id' => $b['id'], 'title' => $b['title'], 'author' => $b['author'],
                  'isbn' => $b['isbn'], 'category_id' => $b['category_id'],
                  'publisher' => $b['publisher'], 'publish_year' => $b['publish_year'],
                  'total_copies' => $b['total_copies'], 'description' => $b['description'],
                  'location_shelf' => $b['location_shelf']
                ]), ENT_QUOTES) ?>'>
                <i class="fas fa-pen"></i>
              </button>
              <!-- Delete -->
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete"/>
                <input type="hidden" name="book_id" value="<?= $b['id'] ?>"/>
                <button class="btn btn-danger btn-sm" data-confirm="Delete '<?= htmlspecialchars($b['title']) ?>'? This cannot be undone.">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ============================================================
     ADD BOOK MODAL
     ============================================================ -->
<div class="modal-backdrop" id="addBookModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-plus text-teal" style="margin-right:.4rem;"></i>Add New Book</div>
      <button class="modal-close" data-modal-close="addBookModal"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST" action="books.php">
      <input type="hidden" name="action" value="add"/>
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Title *</label>
            <input class="form-control" type="text" name="title" placeholder="Book title" required/>
          </div>
          <div class="form-group">
            <label class="form-label">Author *</label>
            <input class="form-control" type="text" name="author" placeholder="Author name" required/>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">ISBN</label>
            <input class="form-control" type="text" name="isbn" placeholder="978-…"/>
          </div>
          <div class="form-group">
            <label class="form-label">Category</label>
            <select class="form-control" name="category_id">
              <option value="">— Select —</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Publisher</label>
            <input class="form-control" type="text" name="publisher" placeholder="Publisher name"/>
          </div>
          <div class="form-group">
            <label class="form-label">Publish Year</label>
            <input class="form-control" type="number" name="publish_year" placeholder="2024" min="1000" max="<?= date('Y') ?>"/>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Total Copies</label>
            <input class="form-control" type="number" name="total_copies" value="1" min="1" required/>
          </div>
          <div class="form-group">
            <label class="form-label">Shelf Location</label>
            <input class="form-control" type="text" name="location_shelf" placeholder="e.g. T-01"/>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" placeholder="Brief description…" rows="3"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close="addBookModal">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Add Book</button>
      </div>
    </form>
  </div>
</div>

<!-- ============================================================
     EDIT BOOK MODAL
     ============================================================ -->
<div class="modal-backdrop" id="editBookModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-pen text-teal" style="margin-right:.4rem;"></i>Edit Book</div>
      <button class="modal-close" data-modal-close="editBookModal"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST" action="books.php">
      <input type="hidden" name="action" value="edit"/>
      <input type="hidden" name="book_id" id="edit_book_id"/>
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Title *</label>
            <input class="form-control" type="text" name="title" required/>
          </div>
          <div class="form-group">
            <label class="form-label">Author *</label>
            <input class="form-control" type="text" name="author" required/>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">ISBN</label>
            <input class="form-control" type="text" name="isbn"/>
          </div>
          <div class="form-group">
            <label class="form-label">Category</label>
            <select class="form-control" name="category_id">
              <option value="">— Select —</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Publisher</label>
            <input class="form-control" type="text" name="publisher"/>
          </div>
          <div class="form-group">
            <label class="form-label">Publish Year</label>
            <input class="form-control" type="number" name="publish_year"/>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Total Copies</label>
            <input class="form-control" type="number" name="total_copies" min="1" required/>
          </div>
          <div class="form-group">
            <label class="form-label">Shelf Location</label>
            <input class="form-control" type="text" name="location_shelf"/>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="3"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close="editBookModal">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
// Fix: fill hidden input from data-edit-book
document.addEventListener('click', function(e) {
  const btn = e.target.closest('[data-edit-book]');
  if (!btn) return;
  const d = JSON.parse(btn.dataset.editBook);
  const modal = document.getElementById('editBookModal');
  // Map book_id to the hidden field
  const hiddenId = document.getElementById('edit_book_id');
  if (hiddenId) hiddenId.value = d.book_id;
  // Fill category select
  const catSel = modal.querySelector('select[name="category_id"]');
  if (catSel && d.category_id) catSel.value = d.category_id;
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
