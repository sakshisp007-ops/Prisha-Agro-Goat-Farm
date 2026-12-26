<?php
// ============================================================
//  admin/index.php  — Simple Admin Dashboard
//  Access: yoursite.com/admin/index.php
//  Default login: admin@prishaagro.com / Admin@1234
//  (Change password after first login!)
// ============================================================

session_start();
require_once '../config.php';

// ---- Admin Login Logic ----
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $db    = getDB();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $stmt  = $db->prepare("SELECT id, name, password FROM users WHERE email = ? AND role = 'admin' AND is_active = 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($pass, $admin['password'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid admin credentials.';
}

if (isset($_POST['admin_logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ---- Update listing status ----
if (!empty($_POST['update_listing'])) {
    $db = getDB();
    $db->prepare('UPDATE goat_listings SET status = ? WHERE id = ?')
       ->execute([clean($_POST['new_status']), (int)$_POST['listing_id']]);
    header('Location: index.php');
    exit;
}

$isAdmin = !empty($_SESSION['admin_id']);

// ---- Fetch data ----
$listings = $messages = $orders = $users = [];
if ($isAdmin) {
    $db       = getDB();
    $listings = $db->query('SELECT * FROM goat_listings ORDER BY created_at DESC')->fetchAll();
    $messages = $db->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
    $orders   = $db->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll();
    $users    = $db->query('SELECT id, name, email, phone, role, is_active, created_at FROM users ORDER BY created_at DESC')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Panel — Prisha Agro</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: system-ui, sans-serif; background: #f3f4f6; color: #111; }
  header { background: #14532d; color: #fff; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; }
  h1 { font-size: 20px; }
  .container { max-width: 1200px; margin: 24px auto; padding: 0 16px; }
  .card { background: #fff; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.1); margin-bottom: 28px; overflow: hidden; }
  .card h2 { background: #166534; color: #fff; padding: 12px 18px; font-size: 16px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th, td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
  th { background: #f9fafb; font-weight: 600; }
  tr:hover td { background: #f0fdf4; }
  .badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:600; }
  .badge-pending  { background:#fef9c3; color:#854d0e; }
  .badge-approved { background:#dcfce7; color:#166534; }
  .badge-rejected { background:#fee2e2; color:#991b1b; }
  .badge-sold     { background:#e0e7ff; color:#3730a3; }
  .badge-confirmed { background:#d1fae5; color:#065f46; }
  form.login { max-width:340px; margin:80px auto; background:#fff; padding:32px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,.15); }
  form.login h2 { margin-bottom:18px; color:#14532d; }
  input[type=email], input[type=password], select { width:100%; padding:8px 10px; margin-bottom:12px; border:1px solid #d1d5db; border-radius:6px; font-size:14px; }
  button[type=submit] { width:100%; padding:10px; background:#14532d; color:#fff; border:none; border-radius:6px; cursor:pointer; font-size:15px; }
  .error { color:#dc2626; margin-bottom:10px; font-size:14px; }
  select.status-sel { padding:4px 6px; font-size:12px; }
  .stats { display:grid; grid-template-columns: repeat(auto-fit, minmax(160px,1fr)); gap:16px; margin-bottom:28px; }
  .stat { background:#fff; border-radius:10px; padding:18px; text-align:center; box-shadow:0 1px 4px rgba(0,0,0,.08); }
  .stat b { font-size:28px; color:#14532d; display:block; }
  .stat span { font-size:13px; color:#6b7280; }
  .logout-btn { background:rgba(255,255,255,.15); color:#fff; border:1px solid rgba(255,255,255,.3); padding:6px 14px; border-radius:6px; cursor:pointer; font-size:13px; }
  .tabs { display:flex; gap:8px; margin-bottom:0; padding:12px 18px; background:#f9fafb; border-bottom:1px solid #e5e7eb; flex-wrap:wrap; }
  .tab { padding:6px 16px; border-radius:6px; cursor:pointer; font-size:13px; border:1px solid #d1d5db; background:#fff; }
  .tab.active { background:#14532d; color:#fff; border-color:#14532d; }
  .tab-content { display:none; }
  .tab-content.active { display:block; }
</style>
</head>
<body>

<?php if (!$isAdmin): ?>
<form class="login" method="POST">
  <h2>🌿 Admin Login</h2>
  <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <input type="email"    name="email"    placeholder="Admin Email" required>
  <input type="password" name="password" placeholder="Password"    required>
  <button type="submit" name="admin_login">Login</button>
</form>

<?php else: ?>
<header>
  <h1>🌿 Prisha Agro — Admin Panel</h1>
  <form method="POST" style="margin:0">
    <button class="logout-btn" name="admin_logout">Logout</button>
  </form>
</header>

<div class="container">

  <!-- Stats -->
  <div class="stats">
    <div class="stat"><b><?= count($listings) ?></b><span>Total Listings</span></div>
    <div class="stat"><b><?= count(array_filter($listings, fn($l) => $l['status'] === 'pending')) ?></b><span>Pending Review</span></div>
    <div class="stat"><b><?= count($messages) ?></b><span>Messages</span></div>
    <div class="stat"><b><?= count($orders) ?></b><span>Orders</span></div>
    <div class="stat"><b><?= count($users) ?></b><span>Registered Users</span></div>
  </div>

  <!-- Tabs -->
  <div class="card">
    <div class="tabs">
      <button class="tab active" onclick="showTab('listings')">Goat Listings</button>
      <button class="tab"        onclick="showTab('messages')">Contact Messages</button>
      <button class="tab"        onclick="showTab('orders')">Orders</button>
      <button class="tab"        onclick="showTab('users')">Users</button>
    </div>

    <!-- Listings Tab -->
    <div id="tab-listings" class="tab-content active">
      <table>
        <thead><tr><th>#</th><th>Owner</th><th>Phone</th><th>Breed</th><th>Age</th><th>Weight</th><th>Price</th><th>Location</th><th>Use</th><th>Status</th><th>Action</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($listings as $l): ?>
        <tr>
          <td><?= $l['id'] ?></td>
          <td><?= htmlspecialchars($l['owner_name']) ?></td>
          <td><?= htmlspecialchars($l['phone']) ?></td>
          <td><?= htmlspecialchars($l['breed']) ?></td>
          <td><?= $l['age_months'] ?> mo</td>
          <td><?= $l['weight_kg'] ?> kg</td>
          <td>₹<?= number_format($l['price']) ?></td>
          <td><?= htmlspecialchars($l['location']) ?></td>
          <td><?= $l['use_category'] ?></td>
          <td><span class="badge badge-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
          <td>
            <form method="POST" style="display:flex;gap:4px;align-items:center">
              <input type="hidden" name="listing_id" value="<?= $l['id'] ?>">
              <select name="new_status" class="status-sel">
                <option value="pending"  <?= $l['status']==='pending'  ?'selected':'' ?>>Pending</option>
                <option value="approved" <?= $l['status']==='approved' ?'selected':'' ?>>Approve</option>
                <option value="rejected" <?= $l['status']==='rejected' ?'selected':'' ?>>Reject</option>
                <option value="sold"     <?= $l['status']==='sold'     ?'selected':'' ?>>Sold</option>
              </select>
              <button type="submit" name="update_listing" style="padding:3px 8px;background:#14532d;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:12px">Save</button>
            </form>
          </td>
          <td style="white-space:nowrap"><?= date('d M Y', strtotime($l['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$listings): ?><tr><td colspan="12" style="text-align:center;padding:20px;color:#9ca3af">No listings yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Messages Tab -->
    <div id="tab-messages" class="tab-content">
      <table>
        <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Message</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($messages as $m): ?>
        <tr>
          <td><?= $m['id'] ?></td>
          <td><?= htmlspecialchars($m['name']) ?></td>
          <td><a href="https://wa.me/91<?= $m['phone'] ?>" target="_blank"><?= $m['phone'] ?></a></td>
          <td><?= nl2br(htmlspecialchars($m['message'])) ?></td>
          <td style="white-space:nowrap"><?= date('d M Y H:i', strtotime($m['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$messages): ?><tr><td colspan="5" style="text-align:center;padding:20px;color:#9ca3af">No messages yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Orders Tab -->
    <div id="tab-orders" class="tab-content">
      <table>
        <thead><tr><th>#</th><th>Buyer</th><th>Phone</th><th>Email</th><th>City</th><th>State</th><th>Total</th><th>Payment ID</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= $o['id'] ?></td>
          <td><?= htmlspecialchars($o['buyer_name']) ?></td>
          <td><?= htmlspecialchars($o['phone']) ?></td>
          <td><?= htmlspecialchars($o['email'] ?? '—') ?></td>
          <td><?= htmlspecialchars($o['city']) ?></td>
          <td><?= htmlspecialchars($o['state']) ?></td>
          <td>₹<?= number_format($o['total_amount']) ?></td>
          <td><?= htmlspecialchars($o['payment_id'] ?? '—') ?></td>
          <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
          <td style="white-space:nowrap"><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="10" style="text-align:center;padding:20px;color:#9ca3af">No orders yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Users Tab -->
    <div id="tab-users" class="tab-content">
      <table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Active</th><th>Joined</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
          <td><span class="badge badge-<?= $u['role']==='admin'?'approved':'pending' ?>"><?= $u['role'] ?></span></td>
          <td><?= $u['is_active'] ? '✅' : '❌' ?></td>
          <td style="white-space:nowrap"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="7" style="text-align:center;padding:20px;color:#9ca3af">No users yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

  </div><!-- /card -->
</div><!-- /container -->

<script>
function showTab(name) {
  document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
  document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  event.target.classList.add('active');
}
</script>
<?php endif; ?>
</body>
</html>
