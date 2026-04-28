<?php
// ============================================================
//  StudySwap Hub — admin.php
//  Only accessible by users with role = 'admin'
// ============================================================
require_once __DIR__ . '/db_connect.php';

// ── Admin guard: not logged in → login page ──
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}
// ── Admin guard: logged in but not admin → home page with message ──
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

// Handle quick actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_user'])) {
        $uid    = (int)$_POST['user_id'];
        $status = (int)$_POST['current_status'];
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')
            ->execute([$status ? 0 : 1, $uid]);
        header('Location: admin.php'); exit;
    }
    if (isset($_POST['remove_book'])) {
        $bid = (int)$_POST['book_id'];
        $pdo->prepare('DELETE FROM books WHERE id = ?')->execute([$bid]);
        header('Location: admin.php'); exit;
    }
}

// Platform stats
$totalUsers   = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role="student"')->fetchColumn();
$totalBooks   = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalSwaps   = (int)$pdo->query('SELECT COUNT(*) FROM swap_history')->fetchColumn();
$totalUnis    = (int)$pdo->query('SELECT COUNT(DISTINCT university) FROM users')->fetchColumn();
$pendingReqs  = (int)$pdo->query('SELECT COUNT(*) FROM requests WHERE status="pending"')->fetchColumn();
$booksAvail   = (int)$pdo->query('SELECT COUNT(*) FROM books WHERE is_available=1')->fetchColumn();

// Recent users
$recentUsers = $pdo->query(
    'SELECT * FROM users ORDER BY created_at DESC LIMIT 10'
)->fetchAll();

// Recent books
$recentBooks = $pdo->query(
    'SELECT b.*, u.first_name, u.last_name
     FROM books b JOIN users u ON b.user_id = u.id
     ORDER BY b.created_at DESC LIMIT 10'
)->fetchAll();

// Recent requests
$recentReqs = $pdo->query(
    'SELECT r.*, b.title AS book_title,
            req.first_name AS req_fn, req.last_name AS req_ln,
            own.first_name AS own_fn, own.last_name AS own_ln
     FROM requests r
     JOIN books b  ON r.book_id      = b.id
     JOIN users req ON r.requester_id = req.id
     JOIN users own ON r.owner_id     = own.id
     ORDER BY r.created_at DESC LIMIT 8'
)->fetchAll();

$statusClass = ['pending'=>'status-pending','accepted'=>'status-accepted','declined'=>'status-declined','completed'=>'status-completed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Admin Panel — StudySwap Hub</title>
<link rel="stylesheet" href="style.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>
<?php require __DIR__ . '/includes/navbar.php'; ?>
<div class="page-header">
  <div class="container">
    <h1>Admin Panel <span class="badge badge-new" style="font-size:.7rem;vertical-align:middle;">Admin</span></h1>
    <p>Platform management and analytics overview</p>
  </div>
</div>

<div class="container" style="padding:32px 0 60px;">

  <!-- ── Platform Stats ──────────────────────────────────── -->
  <div class="admin-stat-grid" style="display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:24px;">
    <div class="admin-stat">
      <i class="fas fa-users"></i>
      <strong><?= number_format($totalUsers) ?></strong><p>Students</p>
    </div>
    <div class="admin-stat">
      <i class="fas fa-book"></i>
      <strong><?= number_format($totalBooks) ?></strong><p>Total Books</p>
    </div>
    <div class="admin-stat">
      <i class="fas fa-check-circle"></i>
      <strong><?= number_format($booksAvail) ?></strong><p>Available</p>
    </div>
    <div class="admin-stat">
      <i class="fas fa-exchange-alt"></i>
      <strong><?= number_format($totalSwaps) ?></strong><p>Swaps Done</p>
    </div>
    <div class="admin-stat">
      <i class="fas fa-clock"></i>
      <strong><?= number_format($pendingReqs) ?></strong><p>Pending Reqs</p>
    </div>
    <div class="admin-stat">
      <i class="fas fa-university"></i>
      <strong><?= $totalUnis ?></strong><p>Universities</p>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">

    <!-- ── Recent Users ─────────────────────────────────── -->
    <div class="dash-card">
      <div class="dash-card-header">
        <h3>Recent Users</h3>
        <span style="font-size:.8rem;color:var(--muted);">Latest <?= count($recentUsers) ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Name</th><th>University</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($recentUsers as $u): ?>
          <tr>
            <td>
              <strong><?= h($u['first_name'].' '.$u['last_name']) ?></strong>
              <br><small style="color:var(--faint)"><?= h($u['email']) ?></small>
            </td>
            <td><?= h($u['university']) ?></td>
            <td><span class="badge <?= $u['role']==='admin' ? 'badge-new' : 'badge-swap' ?>"><?= h($u['role']) ?></span></td>
            <td>
              <span class="status <?= $u['is_active'] ? 'status-accepted' : 'status-declined' ?>">
                <?= $u['is_active'] ? 'Active' : 'Banned' ?>
              </span>
            </td>
            <td>
              <?php if ($u['role'] !== 'admin'): ?>
              <form method="POST" action="admin.php" style="margin:0;">
                <input type="hidden" name="user_id"        value="<?= $u['id'] ?>"/>
                <input type="hidden" name="current_status" value="<?= $u['is_active'] ?>"/>
                <button type="submit" name="toggle_user"
                        class="btn <?= $u['is_active'] ? 'btn-danger' : 'btn-primary' ?> btn-sm">
                  <?= $u['is_active'] ? 'Ban' : 'Unban' ?>
                </button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ── Recent Books ─────────────────────────────────── -->
    <div class="dash-card">
      <div class="dash-card-header">
        <h3>Recent Listings</h3>
        <a href="browse.php" class="btn btn-outline btn-sm">Browse All</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Title</th><th>Owner</th><th>Type</th><th>Available</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($recentBooks as $b): ?>
          <tr>
            <td>
              <a href="book-detail.php?id=<?= $b['id'] ?>" style="color:var(--brown-700);font-weight:600;">
                <?= h($b['title']) ?>
              </a>
            </td>
            <td><?= h($b['first_name'].' '.$b['last_name']) ?></td>
            <td><span class="badge <?= badgeClass($b['listing_type']) ?>"><?= badgeLabel($b['listing_type']) ?></span></td>
            <td>
              <span class="status <?= $b['is_available'] ? 'status-accepted' : 'status-declined' ?>">
                <?= $b['is_available'] ? 'Yes' : 'No' ?>
              </span>
            </td>
            <td>
              <form method="POST" action="admin.php" style="margin:0;">
                <input type="hidden" name="book_id" value="<?= $b['id'] ?>"/>
                <button type="submit" name="remove_book" class="btn btn-danger btn-sm"
                        onclick="return confirm('Remove this book listing?')">
                  Remove
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- end 2-col grid -->

  <!-- ── Recent Requests ──────────────────────────────── -->
  <div class="dash-card">
    <div class="dash-card-header">
      <h3>Recent Swap Requests</h3>
      <span style="font-size:.8rem;color:var(--muted);"><?= $pendingReqs ?> pending</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Book</th><th>Requester</th><th>Owner</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recentReqs as $r): ?>
        <tr>
          <td><strong><?= h($r['book_title']) ?></strong></td>
          <td><?= h($r['req_fn'].' '.$r['req_ln']) ?></td>
          <td><?= h($r['own_fn'].' '.$r['own_ln']) ?></td>
          <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
          <td><span class="status <?= $statusClass[$r['status']] ?? 'status-pending' ?>"><?= ucfirst($r['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ── Quick Actions ────────────────────────────────── -->
  <div class="dash-card" style="margin-top:20px;">
    <div class="dash-card-header"><h3>Quick Actions</h3></div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
      <a href="browse.php"    class="btn btn-outline"><i class="fas fa-book"></i> View All Books</a>
      <a href="add-book.php"  class="btn btn-outline"><i class="fas fa-plus"></i> Add Test Listing</a>
      <a href="register.php"  class="btn btn-outline"><i class="fas fa-user-plus"></i> Add User</a>
      <a href="index.php"     class="btn btn-ghost"><i class="fas fa-home"></i> View Home Page</a>
    </div>
  </div>

</div><!-- end container -->

<?php
// ============================================================
//  StudySwap Hub — includes/footer.php
// ============================================================
?>
<footer>
  <div class="container">
    <div class="footer-inner">
      <div class="footer-brand">
        <a href="index.php" class="nav-logo" style="color:var(--cream)">
          <div class="logo-icon"><i class="fas fa-book-open"></i></div>
          StudySwapHub
        </a>
        <p>Pakistan's student-first platform for sharing, swapping, and discovering study resources near you.</p>
        <div class="footer-socials">
          <a href="#" class="soc-btn"><i class="fab fa-facebook-f"></i></a>
          <a href="#" class="soc-btn"><i class="fab fa-instagram"></i></a>
          <a href="#" class="soc-btn"><i class="fab fa-twitter"></i></a>
          <a href="#" class="soc-btn"><i class="fab fa-whatsapp"></i></a>
        </div>
      </div>
      <div class="footer-col">
        <h5>Platform</h5>
        <ul>
          <li><a href="browse.php">Browse Resources</a></li>
          <li><a href="add-book.php">Add a Book</a></li>
          <li><a href="requests.php">My Requests</a></li>
          <li><a href="my-books.php">My Books</a></li>
          <li><a href="wishlist.php">Wishlist</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h5>Account</h5>
        <ul>
          <li><a href="profile.php">Profile</a></li>
          <li><a href="dashboard.php">Dashboard</a></li>
          <li><a href="swap-history.php">Swap History</a></li>
          <li><a href="notifications.php">Notifications</a></li>
          <li><a href="login.php">Login</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h5>Info</h5>
        <ul>
          <li><a href="index.php#about">About Us</a></li>
          <li><a href="index.php#howitworks">How It Works</a></li>
          <li><a href="index.php#contact">Contact</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Use</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> StudySwap Hub &mdash; Made with &hearts; for Pakistani students.</p>
      <p>Pakistan &#127477;&#127472;</p>
    </div>
  </div>
</footer>
<div id="toast"></div>
<script src="main.js"></script>
<style>
.admin-stat{background:var(--white);border:1px solid var(--border);border-radius:var(--radius-lg);padding:18px;position:relative;}
.admin-stat i{position:absolute;top:16px;right:16px;font-size:1.1rem;color:var(--brown-200);}
.admin-stat strong{display:block;font-family:'Playfair Display',serif;font-size:1.7rem;color:var(--brown-700);line-height:1;}
.admin-stat p{font-size:.76rem;color:var(--muted);margin-top:4px;}
@media(max-width:768px){
  .admin-stat-grid{grid-template-columns:repeat(3,1fr)!important;}
  div[style*="grid-template-columns:1fr 1fr"]{grid-template-columns:1fr!important;}
}
@media(max-width:480px){
  .admin-stat-grid{grid-template-columns:1fr 1fr!important;}
}
</style>
</body>
</html>