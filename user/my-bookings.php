<?php
session_start();
require_once "../classes/database.php";

// Only logged-in users can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();
$user_id = $_SESSION['user_id'];

// Fetch hire requests
$stmt = $conn->prepare("
    SELECT hr.*, g.id AS guide_id, u.fname, u.lname
    FROM hire_requests hr
    JOIN guides g ON hr.guide_id = g.id
    JOIN users u ON g.user_id = u.id
    WHERE hr.user_id = ?
    ORDER BY hr.created_at DESC
");
$stmt->execute([$user_id]);
$hire_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch custom requests
$stmt = $conn->prepare("
   SELECT *
   FROM custom_requests
   WHERE user_id = ? AND status IN ('pending', 'approved', 'rejected', 'ongoing', 'completed')
   ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$custom_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Requests - Zamboanga Tour</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    :root {
        --primary: #1e3a8a;
        --secondary: #6b7280;
        --bg: #f1f3f6;
        --card-bg: #fff;
    }

    body { 
        background-color: var(--bg);
        font-family: 'Segoe UI', sans-serif;
        margin: 0;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        padding-top: 60px;
    }


    .sidebar {
      height: 100%;
      width: 60px;
      position: fixed;
      top: 0;
      left: 0;
      background-color: #1f2937;
      overflow-x: hidden;
      transition: width 0.4s;
      padding-top: 20px;
      z-index: 1040;
    }

    .sidebar.expanded { width: 250px; padding-top: 60px; }

    .sidebar-img-container { padding: 10px 0; }
    .sidebar-img {
        width: 50px; height: 50px; border-radius: 50%; object-fit: cover;
        display: block; margin: 0 auto 10px auto; border: 2px solid #fff;
    }

    .sidebar a { 
        padding: 15px; text-decoration: none; font-size: 16px; color: #fff; 
        display: flex; align-items: center; transition: all 0.3s; white-space: nowrap; 
    }
    .sidebar a i { width: 25px; text-align: center; flex-shrink: 0; }
    .sidebar a span { margin-left: 10px; display: none; }
    .sidebar.expanded a span { display: inline; }
    .sidebar a:hover { color: #3b82f6; }

    /* Main Content */
    #main { transition: margin-left 0.4s; padding: 20px; margin-left: 60px; flex: 1; }
    #main.shifted { margin-left: 250px; }

    /* Navbar */
    .main-navbar { margin-left: 60px; height: 60px; transition: margin-left 0.4s; }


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


    .card {
        border: none; background: var(--card-bg); border-radius: 20px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1); margin-bottom: 30px; padding: 25px;
        opacity: 0; transform: translateY(30px); transition: transform 0.6s ease, opacity 0.6s ease;
    }
    .card.visible { opacity: 1; transform: translateY(0); }
    .card h3 { font-size: 20px; font-weight: 600; margin-bottom: 20px; color: var(--primary); }

    .table th { background-color: var(--primary); color: #fff; border: none; white-space: nowrap; }
    .table td { background: #fff; vertical-align: middle; white-space: nowrap; }
    .table tr:hover td { background: #f7f8fa; }

    .badge-status { padding: 5px 12px; border-radius: 12px; font-weight: 500; }
    .bg-pending { background-color: #f59e0b; color: #212832; }
    .bg-accepted { background-color: #16a34a; color: #fff; }
    .bg-ongoing { background-color: #3b82f6; color: #fff; }
    .bg-completed { background-color: #22c55e; color: #fff; }
    .bg-rejected { background-color: #dc2626; color: #fff; }
    .bg-cancelled { background-color: #6b7280; color: #fff; }

    .text-center h2 { font-weight: 700; margin-bottom: 10px; color: var(--primary); }
    .text-center p { color: var(--secondary); }

    @media (max-width: 768px) {
        .main-navbar { margin-left: 0 !important; }
        
        #main { margin-left: 0 !important; padding: 15px; }
        #main.shifted { margin-left: 0 !important; opacity: 0.3; pointer-events: none; }
        
        .sidebar { width: 0 !important; padding-top: 20px; box-shadow: none; }
        .sidebar.expanded { width: 250px !important; box-shadow: 5px 0 15px rgba(0,0,0,0.5); }
        
        /* Fix Notification Dropdown on Mobile */
        #notifList.dropdown-menu {
            width: 90vw; max-width: 360px; position: fixed; top: 60px; left: 50%; transform: translateX(-50%); display: none;
        }
        #notifList.dropdown-menu.show { display: block; }
        
        .table-responsive { overflow-x: auto; }
    }
</style>
</head>
<body>

    <nav class="navbar fixed-top bg-white shadow-sm main-navbar">
        <div class="container-fluid">
            <button class="btn btn-outline-dark d-md-none me-2" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>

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

    <div id="mySidebar" class="sidebar">
        <div class="sidebar-img-container text-center mb-3">
            <img src="../log-in/Seal_of_Zamboanga_City.png" alt="ZC Seal" class="sidebar-img">
        </div>
        
        <a href="javascript:void(0)" onclick="toggleSidebar()" class="d-md-none"><i class="fa-solid fa-xmark"></i> <span>Close Menu</span></a>
        <a href="javascript:void(0)" onclick="toggleSidebar()" class="d-none d-md-flex"><i class="fa-solid fa-bars"></i> <span>Menu</span></a>

        <a href="home.php"><i class="fa-solid fa-house"></i> <span>Home</span></a>
        <a href="hire-a-guide.php"><i class="fa-solid fa-user-tie"></i> <span>Hire a Guide</span></a>
        <a href="custom-request.php"><i class="fa-solid fa-map-location-dot"></i> <span>Custom Request</span></a>
        <a href="browsing-places.php"><i class="fa-solid fa-compass"></i> <span>Browse Places</span></a>
        <a href="my-bookings.php"><i class="fa-solid fa-calendar-check"></i> <span>My Bookings</span></a>
        <a href="profile-user.php"><i class="fa-solid fa-user-circle"></i> <span>Profile</span></a>
        <a href="../log-in/logout.php"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <div id="main">
        <div class="text-center mt-4 mb-5">
            <h2>My Requests</h2>
            <p>View and manage your hire and custom requests below.</p>
        </div>

        <div class="card p-3">
            <h3 class="mb-3"><i class="fa-solid fa-user-tie me-2"></i>My Hire Requests</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle text-center">
                    <thead class="table-light">
                        <tr style="font-size:0.85rem;">
                            <th>Guide</th>
                            <th>Message</th>
                            <th>Tour Start - End</th>
                            <th>Total Payment</th>
                            <th>Amount Paid</th>
                            <th>Remaining Balance</th>
                            <th>Payment Status</th>
                            <th>Payment Mode</th>
                            <th>Requested On</th>
                            <th>Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody style="font-size:0.85rem;">
                    <?php if($hire_requests): ?>
                        <?php foreach($hire_requests as $r): 
                            $stmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) as paid FROM hire_payments WHERE hire_request_id=?");
                            $stmt->execute([$r['id']]);
                            $amount_paid = $stmt->fetchColumn();

                            $total_payment = $r['total_payment'];
                            $remaining = $total_payment - $amount_paid;
                            $payment_status = $remaining <= 0 ? 'Paid' : 'Not Yet Paid';

                            $tourStart = date("M d, Y", strtotime($r['tour_start_date']));
                            $tourEnd = date("M d, Y", strtotime($r['tour_end_date']));

                            $statusColors = [
                                'pending' => 'bg-warning text-dark',
                                'accepted' => 'bg-success text-white',
                                'ongoing' => 'bg-primary text-white',
                                'completed' => 'bg-success text-white',
                                'rejected' => 'bg-danger text-white'
                            ];
                            $statusClass = $statusColors[$r['status']] ?? 'bg-secondary text-white';
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($r['fname'].' '.$r['lname']) ?></td>
                            <td><?= htmlspecialchars($r['message']) ?></td>
                            <td><?= $tourStart ?> - <?= $tourEnd ?></td>
                            <td>₱<?= number_format($total_payment,2) ?></td>
                            <td>₱<?= number_format($amount_paid,2) ?></td>
                            <td>₱<?= number_format($remaining,2) ?></td>
                            <td>
                                <span class="badge <?= $payment_status === 'Paid' ? 'bg-success text-white' : 'bg-info text-white' ?>">
                                    <?= $payment_status ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($r['payment_mode']) ?></td>
                            <td><?= date("M d, Y h:i A", strtotime($r['created_at'])) ?></td>
                            <td>
                                <span class="badge badge-status <?= $statusClass ?>" data-id="<?= $r['id'] ?>"><?= ucfirst($r['status']) ?></span>
                            </td>
                            <td>
                                <?php if($r['status'] === 'completed'): ?>
                                    <a href="generate-pdf.php?hire_id=<?= $r['id'] ?>" class="btn btn-sm btn-success" target="_blank">Download</a>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="11" class="text-muted">No hire requests found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-3">
            <h3 class="mb-3"><i class="fa-solid fa-map-location-dot me-2"></i>My Custom Requests</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle text-center">
                    <thead class="table-light">
                        <tr style="font-size:0.85rem;">
                            <th>Place</th>
                            <th>Tour Start - End</th>
                            <th>Description</th>
                            <th>Total Payment</th>
                            <th>Amount Paid</th>
                            <th>Remaining Balance</th>
                            <th>Payment Status</th>
                            <th>Payment Mode</th>
                            <th>Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody style="font-size:0.85rem;">
                    <?php if($custom_requests): ?>
                        <?php foreach($custom_requests as $cr): 
                            $amount_paid = floatval($cr['amount_paid'] ?? 0);
                            $total_payment = floatval($cr['total_payment'] ?? ($cr['hours_per_day'] * $cr['payment']));
                            $remaining = max(0, $total_payment - $amount_paid);
                            $payment_status = ($remaining <= 0) ? 'Paid' : 'Not Yet Paid';
                            $payment_mode = htmlspecialchars($cr['payment_mode'] ?? 'Cash');
                            $tourStart = date("M d, Y", strtotime($cr['tour_start_date']));
                            $tourEnd = date("M d, Y", strtotime($cr['tour_end_date']));

                            $statusColors = [
                                'pending' => 'bg-warning text-dark',
                                'accepted' => 'bg-success text-white',
                                'ongoing' => 'bg-primary text-white',
                                'completed' => 'bg-success text-white',
                                'rejected' => 'bg-danger text-white',
                                'cancelled' => 'bg-secondary text-white'
                            ];
                            $statusClass = $statusColors[$cr['status']] ?? 'bg-secondary text-white';
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($cr['place']) ?></td>
                            <td><?= $tourStart ?> - <?= $tourEnd ?></td>
                            <td><?= nl2br(htmlspecialchars($cr['message'] ?? $cr['description'])) ?></td>
                            <td>₱<?= number_format($total_payment, 2) ?></td>
                            <td>₱<?= number_format($amount_paid, 2) ?></td>
                            <td>₱<?= number_format($remaining, 2) ?></td>
                            <td>
                                <span class="badge <?= $payment_status === 'Paid' ? 'bg-success text-white' : 'bg-info text-white' ?>">
                                    <?= $payment_status ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($payment_mode) ?></td>
                            <td><span class="badge badge-status <?= $statusClass ?>" data-id="<?= $cr['id'] ?>"><?= ucfirst($cr['status']) ?></span></td>
                            <td>
                                <?php if($cr['status'] === 'completed'): ?>
                                    <a href="generate-custom-pdf.php?custom_id=<?= $cr['id'] ?>" class="btn btn-sm btn-success" target="_blank">Download</a>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="10" class="text-muted">No custom requests found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar Logic
const sidebar = document.getElementById('mySidebar');
const main = document.getElementById('main');

function toggleSidebar() {
    sidebar.classList.toggle('expanded');
    if (window.innerWidth > 768) {
        main.classList.toggle('shifted');
    } else {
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
                
                // IMPORTANT: Ensure your DB returns 'created_at'. If it returns 'date_created', change it below.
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
            // ====================================================

            lastNotifIds = data.map(n => n.id);
        })
        .catch(err => console.error(err));
}

fetchNotifications();
setInterval(fetchNotifications, 10000);

notifDropdown.addEventListener('click', () => {
    fetch('mark-notifications-read.php', { method: 'POST' })
        .then(() => { notifCount.style.display = 'none'; })
        .catch(err => console.error(err));
});

// Card Animation
window.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        setTimeout(() => card.classList.add('visible'), index * 150);
    });
});

// Real-time status polling (Preserved from your original code)
function checkStatus() {
    fetch('get-request-status.php')
        .then(res => res.json())
        .then(data => {
            data.forEach(req => {
                // Assuming the script returns an ID for matching
                const badge = document.querySelector(`.badge-status[data-id='${req.id}']`);
                if(badge && badge.textContent.toLowerCase() !== req.status.toLowerCase()){
                    badge.textContent = req.status.charAt(0).toUpperCase() + req.status.slice(1);
                    badge.className = 'badge badge-status ' + ({
                        pending: 'bg-pending',
                        accepted: 'bg-accepted',
                        ongoing: 'bg-ongoing',
                        completed: 'bg-completed',
                        rejected: 'bg-rejected',
                        cancelled: 'bg-cancelled'
                    }[req.status] || 'bg-secondary');
                }
            });
        });
}
setInterval(checkStatus, 5000);
</script>
</body>
</html>