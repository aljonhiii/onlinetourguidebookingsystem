<?php
session_start();
require_once "../classes/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['user_type']!=='guide'){
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

// Get guide ID
$stmt = $conn->prepare("SELECT id FROM guides WHERE user_id=?");
$stmt->execute([$_SESSION['user_id']]);
$guide = $stmt->fetch(PDO::FETCH_ASSOC);
$guide_id = $guide['id'] ?? exit("Guide not found.");

// Fetch hire requests: accepted, ongoing, completed
$stmt = $conn->prepare("
    SELECT hr.*, u.fname, u.lname
    FROM hire_requests hr
    JOIN users u ON hr.user_id = u.id
    WHERE hr.guide_id = ? AND hr.status IN ('accepted','ongoing','completed')
    ORDER BY hr.created_at DESC
");
$stmt->execute([$guide_id]);
$hire_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch custom requests: accepted, ongoing, completed
$stmt = $conn->prepare("
    SELECT 
        cr.id, cr.user_id, cr.guide_id,
        CONCAT(u.fname, ' ', COALESCE(u.mname, ''), ' ', u.lname) AS user_name,
        cr.place, cr.message, cr.tour_start_date, cr.tour_end_date,
        cr.hours_per_day, cr.payment, cr.total_payment,
        cr.payment_mode AS cr_payment_mode, cr.status, cr.created_at,
        COALESCE(cr.amount_paid, 0) AS amount_paid,
        DATEDIFF(cr.tour_end_date, cr.tour_start_date) + 1 AS total_days
    FROM custom_requests cr
    INNER JOIN users u ON cr.user_id = u.id
    WHERE cr.guide_id = ? AND cr.status IN ('accepted','ongoing','completed')
    ORDER BY cr.created_at DESC
");
$stmt->execute([$guide_id]);
$custom_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Guide Bookings</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    :root {
        --primary: #212832;
        --secondary: #aaa;
        --bg: #f1f3f6;
        --card-bg: #fff;
        --accent: #eaecef;
        --success: #22c55e;
        --danger: #ef4444;
        --info: #3b82f6;
    }

    body {
        background-color: var(--bg);
        font-family: 'Poppins', sans-serif;
        color: var(--primary);
        margin: 0;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        padding-top: 60px;
    }

    .sidebar {
        position: fixed; top: 0; left: 0;
        width: 240px; height: 100vh;
        background: #fff; box-shadow: 2px 0 12px rgba(0,0,0,0.05);
        padding: 25px 20px;
        display: flex; flex-direction: column; justify-content: space-between;
        transition: width 0.3s ease, transform 0.3s ease;
        z-index: 1040;
        padding-top: 25px;
    }

    .sidebar h2 {
        font-weight: 700; color: var(--primary); text-align: center; margin-bottom: 35px; font-size: 1.5rem;
    }

    .sidebar ul { list-style: none; padding: 0; }
    .sidebar ul li { margin: 18px 0; }
    
    .sidebar ul li a {
        color: var(--primary); text-decoration: none;
        display: flex; align-items: center; gap: 12px;
        font-weight: 500; transition: 0.3s;
        padding: 8px 10px; border-radius: 8px;
    }
    .sidebar ul li a:hover, .sidebar ul li a.active { background-color: var(--accent); }
    
    .logout { color: var(--danger); text-align: center; text-decoration: none; font-weight: 600; }


    .main-content {
        margin-left: 240px; /* Default Desktop Margin */
        padding: 40px;
        transition: margin-left 0.3s ease;
        flex: 1;
    }

    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .header h1 { font-size: 28px; font-weight: 700; color: var(--primary); }
    .header img {
        width: 60px; height: 60px; border-radius: 50%; object-fit: cover;
        border: 3px solid var(--primary); background-color: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    /* Cards & Tables */
    .card {
        border: none; background: var(--card-bg); border-radius: 15px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.05); margin-bottom: 30px;
    }
    .card h3 { font-size: 20px; font-weight: 600; color: var(--primary); margin-bottom: 15px; }

    .table { border-collapse: separate; border-spacing: 0 8px; width: 100%; }
    .table td, .table th { padding: 14px 18px !important; text-align: center; white-space: nowrap; }
    .table tr:hover td { background-color: #f9fafb; }

    .text-success { color: var(--success)!important; font-weight:600; }
    .text-info { color: var(--info)!important; font-weight:600; }
    
    .btn-start { background-color: var(--info); color:#fff; border:none; border-radius:6px; padding:5px 12px; }
    .btn-start:hover { background-color:#2563eb; }
    
    .btn-complete { background-color: var(--success); color:#fff; border:none; border-radius:6px; padding:5px 12px; }
    .btn-complete:hover { background-color:#16a34a; }
    .btn-disabled { background-color: #ccc; cursor: not-allowed; }


    .main-navbar {
        margin-left: 240px; /* Matches Sidebar Width */
        height: 60px;
        transition: margin-left 0.3s ease;
        background: #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .nav-item.dropdown { position: relative; }

    @media (min-width: 769px) {
        #notifList.dropdown-menu {
            width: 360px; padding: 0; border: none;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            border-radius: 12px; overflow: hidden; background: #fff;
            position: absolute; top: 100%; right: 0; left: auto;
            margin-top: 10px; z-index: 1060; display: none;
        }
        #notifList.dropdown-menu.show { display: block; }
    }

    .notif-header { padding: 12px 16px; background: #fff; border-bottom: 1px solid #f0f0f0; font-weight: 600; color: #1f2937; display: flex; justify-content: space-between; align-items: center; }
    .notif-scroll-area { max-height: 350px; overflow-y: auto; }
    .notif-scroll-area::-webkit-scrollbar { width: 6px; }
    .notif-scroll-area::-webkit-scrollbar-thumb { background-color: #e5e7eb; border-radius: 3px; }

    .notif-item { display: flex; align-items: flex-start; padding: 12px 16px; border-bottom: 1px solid #f9fafb; text-decoration: none; transition: background 0.2s; color: #374151; }
    .notif-item:hover { background-color: #f9fafb; color: #111827; }
    .notif-item.unread { background-color: #eff6ff; border-left: 4px solid #3b82f6; }
    .notif-item.unread .notif-text { font-weight: 600; color: #1e3a8a; }
    .notif-item.read { background-color: #fff; border-left: 4px solid transparent; color: #6b7280; }
    .notif-icon { margin-right: 12px; margin-top: 2px; color: #3b82f6; }
    .notif-content { flex: 1; }
    .notif-text { font-size: 0.9rem; line-height: 1.4; display: block; }
    .notif-empty { padding: 30px 20px; text-align: center; color: #9ca3af; }
    .notif-empty i { font-size: 2rem; margin-bottom: 10px; display: block; color: #d1d5db; }

    @media (max-width: 768px) {
        .sidebar { width: 0; overflow: hidden; padding: 20px 0; box-shadow: none; }
        .sidebar.expanded { width: 240px; padding: 25px 20px; box-shadow: 5px 0 15px rgba(0,0,0,0.3); }
        
        .main-navbar { margin-left: 0 !important; }
        .main-content { margin-left: 0 !important; padding: 20px; }
        .main-content.shifted { opacity: 0.3; pointer-events: none; }

        .header h1 { font-size: 20px; }
        .header img { width: 45px; height: 45px; }
        
        /* Table Scroll */
        .table-responsive { overflow-x: auto; }

        /* Fix Notification Dropdown on Mobile */
        #notifList.dropdown-menu {
            width: 90vw; max-width: 360px; position: fixed; top: 60px; left: 50%; transform: translateX(-50%); display: none;
        }
        #notifList.dropdown-menu.show { display: block; }
    }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar fixed-top main-navbar">
    <div class="container-fluid">
        <button class="btn btn-outline-dark d-md-none me-2" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars"></i>
        </button>

        <!-- Notification Bell -->
        <ul class="navbar-nav ms-auto">
            <li class="nav-item dropdown">
                <a class="nav-link position-relative" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa-solid fa-bell fa-lg text-dark"></i>
                    <span id="notifCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display:none;">0</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="notifDropdown" id="notifList">
                    <div class="notif-header">
                        <span>Notifications</span>
                    </div>
                    <div class="notif-scroll-area" id="notifContent">
                        <div class="notif-empty">
                            <i class="fa-regular fa-bell-slash"></i>
                            <p>No new notifications</p>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</nav>

<!-- Sidebar -->
<div id="mySidebar" class="sidebar">
    <div>
        <div class="d-flex justify-content-end d-md-none mb-3">
            <button class="btn btn-sm btn-light" onclick="toggleSidebar()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <h2>Guide Panel</h2>
        <ul>
            <li><a href="-dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
            <li><a href="guide-requested.php" class="active"><i class="fa-solid fa-calendar-check"></i> Bookings</a></li>
            <li><a href="profile-guide.php"><i class="fa-solid fa-user-circle"></i> Profile</a></li>
            <li><a href="statistic.php"><i class="fa-solid fa-chart-line"></i> Statistics </a></li>
        </ul>
    </div>
    <a href="../log-in/logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<!-- Main Content -->
<div id="main" class="main-content">
    <div class="header">
        <h1><i class="fa-solid fa-calendar-check me-2"></i>Bookings</h1>
        <img src="../log-in/Seal_of_Zamboanga_City.png" alt="City Logo">
    </div>

    <!-- Hire Requests -->
    <div class="card p-4">
        <h3><i class="fa-solid fa-user-tie me-2"></i>Accepted / Ongoing Hire Requests</h3>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Message/Place</th>
                        <th>Tour Dates</th>
                        <th>Total Payment</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Payment Status</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($hire_requests): ?>
                    <?php foreach($hire_requests as $r): 
                        $stmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) as paid FROM hire_payments WHERE hire_request_id=?");
                        $stmt->execute([$r['id']]);
                        $db_amount_paid = $stmt->fetchColumn();
                        
                        $total_payment = $r['total_payment'];

                        // Logic: If 'completed', treat as fully paid visually
                        if ($r['status'] === 'completed') {
                            $amount_paid = $total_payment; 
                            $remaining = 0;               
                            $payment_status = 'Paid';
                        } else {
                            $amount_paid = $db_amount_paid;
                            $remaining = $total_payment - $amount_paid;
                            $payment_status = $remaining <= 0 ? 'Paid' : 'Not Yet Paid';
                        }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($r['fname'].' '.$r['lname']) ?></td>
                        <td><?= htmlspecialchars($r['message']) ?></td>
                        <td>
                            <?= date("M d", strtotime($r['tour_start_date'])) ?> - <?= date("M d", strtotime($r['tour_end_date'])) ?>
                        </td>
                        <td>₱<?= number_format($total_payment,2) ?></td>
                        <td>
                            ₱<?= number_format($amount_paid,2) ?>
                            <?php if($r['status'] === 'ongoing'): ?>
                                <button class="btn btn-sm btn-outline-primary btn-edit-payment ms-1"
                                    data-hire-id="<?= $r['id'] ?>"
                                    data-amount="<?= $amount_paid ?>"
                                    data-total-payment="<?= $total_payment ?>"
                                    data-payment-method="<?= $r['payment_mode'] ?>">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                        <td>₱<?= number_format($remaining,2) ?></td>
                        <td>
                            <?= $payment_status==='Paid' ? '<span class="text-success">Paid</span>' : '<span class="text-info">Pending</span>' ?>
                        </td>
                        <td><?= htmlspecialchars($r['payment_mode']) ?></td>
                        <td>
                            <?php
                            if($r['status']=='accepted') echo '<span class="text-info">Waiting</span>';
                            elseif($r['status']=='ongoing') echo '<span class="text-primary">Ongoing</span>';
                            elseif($r['status']=='completed') echo '<span class="text-success">Completed</span>';
                            ?>
                        </td>
                        <td>
                            <?php if($r['status']=='accepted'): ?>
                                <button class="btn-start" data-id="<?= $r['id'] ?>" data-type="hire">Start</button>
                            <?php elseif($r['status']=='ongoing'): ?>
                                <?php if($remaining <= 0): ?>
                                    <button class="btn-complete" data-id="<?= $r['id'] ?>" data-type="hire">Complete</button>
                                <?php else: ?>
                                    <button class="btn-complete btn-disabled" disabled title="Balance unpaid">Complete</button>
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-center text-muted">No active hire requests.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Custom Requests -->
    <div class="card p-4">
        <h3><i class="fa-solid fa-map-location-dot me-2"></i>Accepted / Ongoing Custom Requests</h3>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Place</th>
                        <th>Dates</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($custom_requests): ?>
                    <?php foreach($custom_requests as $r): 
                        $total_days = $r['total_days'] ?? 0;
                        $total_payment = $r['total_payment'] ?? ($total_days * $r['hours_per_day'] * $r['payment']);
                        $db_amount_paid = $r['amount_paid'] ?? 0;

                        if ($r['status'] === 'completed') {
                            $amount_paid = $total_payment;
                            $remaining = 0;
                            $payment_status = 'Paid';
                        } else {
                            $amount_paid = $db_amount_paid;
                            $remaining = $total_payment - $amount_paid;
                            $payment_status = $remaining <= 0 ? 'Paid' : 'Not Yet Paid';
                        }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($r['user_name']) ?></td>
                        <td><?= htmlspecialchars($r['place']) ?></td>
                        <td><?= date("M d", strtotime($r['tour_start_date'])) ?> - <?= date("M d", strtotime($r['tour_end_date'])) ?></td>
                        <td>₱<?= number_format($total_payment, 2) ?></td>
                        <td>
                            ₱<?= number_format($amount_paid, 2) ?>
                            <?php if ($r['status'] === 'ongoing'): ?>
                                <button class="btn btn-sm btn-outline-primary btn-edit-custom-payment ms-1"
                                    data-custom-id="<?= $r['id'] ?>"
                                    data-total-payment="<?= $total_payment ?>"
                                    data-already-paid="<?= $amount_paid ?>"
                                    data-payment-method="<?= htmlspecialchars($r['cr_payment_mode'] ?? 'cash') ?>">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                        <td>₱<?= number_format($remaining, 2) ?></td>
                        <td>
                            <?php
                            if($r['status']=='accepted') echo '<span class="text-info">Waiting</span>';
                            elseif($r['status']=='ongoing') echo '<span class="text-primary">Ongoing</span>';
                            elseif($r['status']=='completed') echo '<span class="text-success">Completed</span>';
                            ?>
                        </td>
                        <td>
                            <?php if($r['status']=='accepted'): ?>
                                <button class="btn-start" data-id="<?= $r['id'] ?>" data-type="custom">Start</button>
                            <?php elseif($r['status']=='ongoing'): ?>
                                <?php if($remaining <= 0): ?>
                                    <button class="btn-complete" data-id="<?= $r['id'] ?>" data-type="custom">Complete</button>
                                <?php else: ?>
                                    <button class="btn-complete btn-disabled" disabled title="Balance unpaid">Complete</button>
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted">No active custom requests.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="editPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Record Hire Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editPaymentForm">
                    <input type="hidden" name="hire_request_id" id="hire_request_id">
                    
                    <input type="hidden" id="current_balance_hire">

                    <div class="mb-3">
                        <label>New Payment Amount (₱)</label>
                        <input type="number" class="form-control" id="amount" name="amount" min="0" step="0.01" required 
                               oninput="validatePayment('amount', 'current_balance_hire', 'remaining_balance', 'btn_save_hire')">
                        <small class="text-muted">Enter the amount received now.</small>
                    </div>
                    <div class="mb-3">
                        <label>New Remaining Balance (₱)</label>
                        <input type="number" class="form-control" id="remaining_balance" readonly>
                    </div>
                    <div class="mb-3">
                        <label>Payment Method</label>
                        <select class="form-select" id="payment_method" name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="gcash">GCash</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success w-100" id="btn_save_hire">Save Payment</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editCustomPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Record Custom Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editCustomPaymentForm">
                    <input type="hidden" name="custom_request_id" id="custom_request_id">
                    
                    <input type="hidden" id="current_balance_custom">

                    <div class="mb-3">
                        <label>New Payment Amount (₱)</label>
                        <input type="number" class="form-control" name="amount" id="custom_amount" min="0" step="0.01" required
                               oninput="validatePayment('custom_amount', 'current_balance_custom', 'custom_remaining_balance', 'btn_save_custom')">
                        <small class="text-muted">Enter the amount received now.</small>
                    </div>
                    <div class="mb-3">
                        <label>New Remaining Balance (₱)</label>
                        <input type="number" class="form-control" id="custom_remaining_balance" readonly>
                    </div>
                    <div class="mb-3">
                        <label>Payment Method</label>
                        <select class="form-select" name="payment_method" id="custom_payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="gcash">GCash</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success w-100" id="btn_save_custom">Save Payment</button>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- Toast Container for Notifications -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
    <div id="liveToast" class="toast align-items-center text-bg-primary border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="toastMessage"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar Logic
const sidebar = document.getElementById('mySidebar');
const main = document.getElementById('main');

function toggleSidebar() {
    sidebar.classList.toggle('expanded');
    if (window.innerWidth <= 768) {
        main.classList.toggle('shifted');
    }
}

// Notification Logic
const notifDropdown = document.getElementById('notifDropdown');
const notifContent = document.getElementById('notifContent');
const notifCount = document.getElementById('notifCount');
let lastNotifIds = [];

function fetchNotifications() {
    fetch('fetch-notificatio.php')
        .then(res => res.json())
        .then(data => {
            const unreadCount = data.filter(n => n.is_read == 0).length;
            if (unreadCount > 0) {
                notifCount.textContent = unreadCount;
                notifCount.style.display = 'inline-block';
            } else {
                notifCount.style.display = 'none';
            }
            notifContent.innerHTML = '';
            if (data.length === 0) {
                notifContent.innerHTML = `<div class="notif-empty"><i class="fa-regular fa-bell-slash"></i><p>No new notifications</p></div>`;
                return;
            }
            data.forEach(n => {
                const statusClass = n.is_read == 0 ? 'unread' : 'read';
                const dateDisplay = new Date(n.created_at).toLocaleString();

                const itemHtml = `
                <div class="notif-item ${statusClass}">
                    <div>
                        <div class="fw-bold">${n.message}</div>
                        <small class="text-muted">${dateDisplay}</small>
                    </div>
                </div>`;
                
                notifContent.insertAdjacentHTML('beforeend', itemHtml);
                
                if (!lastNotifIds.includes(n.id) && n.is_read == 0) {
                    showToast(n.message);
                }
            });
            lastNotifIds = data.map(n => n.id);
        })
        .catch(err => console.error(err));
}

function showToast(message) {
    const toastEl = document.getElementById('liveToast');
    if(toastEl) {
        document.getElementById('toastMessage').textContent = message;
        const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
        toast.show();
    } else {
        alert(message);
    }
}

fetchNotifications();
setInterval(fetchNotifications, 10000);

notifDropdown.addEventListener('click', () => {
    notifCount.style.display = 'none';
    notifCount.textContent = '0';
    fetch('mark-as-read.php', { method: 'POST' }).catch(err => console.error(err));
});

// Start / Complete Logic
document.querySelectorAll('.btn-start, .btn-complete').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        const type = btn.dataset.type;
        const action = btn.classList.contains('btn-start') ? 'start' : 'complete';
        
        if(!confirm(`Are you sure you want to ${action} this tour?`)) return;

        const formData = new FormData();
        formData.append('request_id', id);
        formData.append('type', type);
        formData.append('action', action);

        fetch('update-request-status.php', { method: 'POST', body: formData })
            .then(res => res.text())
            .then(res => {
                if(res.trim() === 'success') location.reload();
                else alert('Error: '+res);
            })
            .catch(err => console.error(err));
    });
});

// ===============================================
// 1. HIRE PAYMENT LOGIC (UPDATED WITH VALIDATION)
// ===============================================
const hireModal = new bootstrap.Modal(document.getElementById('editPaymentModal'));
const hireAmountInput = document.getElementById('amount');
const hireRemainingInput = document.getElementById('remaining_balance');
const hireSaveBtn = document.getElementById('btn_save_hire');
let currentHireTotal = 0;
let currentHirePaid = 0;

document.querySelectorAll('.btn-edit-payment').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('hire_request_id').value = btn.dataset.hireId;
        currentHireTotal = parseFloat(btn.dataset.totalPayment);
        currentHirePaid = parseFloat(btn.dataset.amount);
        
        hireAmountInput.value = ''; 
        hireRemainingInput.value = (currentHireTotal - currentHirePaid).toFixed(2);
        document.getElementById('payment_method').value = btn.dataset.paymentMethod;
        
        // RESET VALIDATION STATE ON OPEN
        hireRemainingInput.classList.remove('text-danger', 'is-invalid');
        hireSaveBtn.disabled = false;
        
        hireModal.show();
    });
});

hireAmountInput.addEventListener('input', function(){
    const payNow = parseFloat(this.value) || 0;
    // Remaining = Total - (Already Paid + Paying Now)
    const rem = currentHireTotal - (currentHirePaid + payNow);
    
    hireRemainingInput.value = rem.toFixed(2);

    // VALIDATION: Disable button if negative
    if(rem < 0) {
        hireRemainingInput.classList.add('text-danger', 'is-invalid');
        hireSaveBtn.disabled = true;
    } else {
        hireRemainingInput.classList.remove('text-danger', 'is-invalid');
        hireSaveBtn.disabled = false;
    }
});

document.getElementById('editPaymentForm').addEventListener('submit', e => {
    e.preventDefault();
    fetch('update-payment.php',{ method:'POST', body:new FormData(e.target) })
        .then(res=>res.json())
        .then(data=>{
            if(data.success){ location.reload(); }
            else alert(data.message);
        });
});

// =================================================
// 2. CUSTOM PAYMENT LOGIC (UPDATED WITH VALIDATION)
// =================================================
const customModal = new bootstrap.Modal(document.getElementById('editCustomPaymentModal'));
const customAmountInput = document.getElementById('custom_amount');
const customRemainingInput = document.getElementById('custom_remaining_balance');
const customSaveBtn = document.getElementById('btn_save_custom');
let currentCustomTotal = 0;
let currentCustomPaid = 0;

document.querySelectorAll('.btn-edit-custom-payment').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('custom_request_id').value = btn.dataset.customId;
        currentCustomTotal = parseFloat(btn.dataset.totalPayment);
        currentCustomPaid = parseFloat(btn.dataset.alreadyPaid);
        
        customAmountInput.value = '';
        customRemainingInput.value = (currentCustomTotal - currentCustomPaid).toFixed(2);
        document.getElementById('custom_payment_method').value = btn.dataset.paymentMethod;
        
        // RESET VALIDATION STATE ON OPEN
        customRemainingInput.classList.remove('text-danger', 'is-invalid');
        customSaveBtn.disabled = false;
        
        customModal.show();
    });
});

customAmountInput.addEventListener('input', function(){
    const payNow = parseFloat(this.value) || 0;
    const rem = currentCustomTotal - (currentCustomPaid + payNow);
    
    customRemainingInput.value = rem.toFixed(2);

    // VALIDATION: Disable button if negative
    if(rem < 0) {
        customRemainingInput.classList.add('text-danger', 'is-invalid');
        customSaveBtn.disabled = true;
    } else {
        customRemainingInput.classList.remove('text-danger', 'is-invalid');
        customSaveBtn.disabled = false;
    }
});

document.getElementById('editCustomPaymentForm').addEventListener('submit', e => {
    e.preventDefault();
    fetch('update_custom-payments.php',{ method:'POST', body:new FormData(e.target) })
        .then(res=>res.json())
        .then(data=>{
            if(data.success){ location.reload(); }
            else alert(data.message);
        });
});

// Basic Input Prevention (e.g. typing -5)
function preventNegativeInput(inputId) {
    const inputEl = document.getElementById(inputId);
    if(inputEl) {
        inputEl.addEventListener('input', function() {
            if (this.value < 0) {
                this.value = ''; 
                showToast("Payment amount cannot be negative.");
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
        });
        inputEl.addEventListener('keydown', function(e) {
            if (e.key === '-' || e.key === 'e') {
                e.preventDefault();
            }
        });
    }
}

preventNegativeInput('amount');
preventNegativeInput('custom_amount');
</script>
</body>
</html>