<?php
session_start();
require_once "../classes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();
$guide_user_id = $_SESSION['user_id'];

// Fetch guide ID
$stmt = $conn->prepare("SELECT id FROM guides WHERE user_id=?");
$stmt->execute([$guide_user_id]);
$guide = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$guide) exit("Guide profile not found.");
$guide_id = $guide['id'];

// Fetch pending hire requests
$stmt = $conn->prepare("
    SELECT hr.*, u.fname, u.lname
    FROM hire_requests hr
    JOIN users u ON hr.user_id=u.id
    WHERE hr.guide_id=? AND hr.status='pending'
    ORDER BY hr.created_at DESC
");
$stmt->execute([$guide_id]);
$hire_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch pending custom requests
$stmt = $conn->prepare("
    SELECT cr.*, 
           CONCAT(u.fname, ' ', IFNULL(u.mname, ''), ' ', u.lname) AS user_name
    FROM custom_requests cr
    JOIN users u ON cr.user_id = u.id
    WHERE (cr.guide_id IS NULL OR cr.guide_id = ?) 
      AND cr.status = 'pending'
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
<title>Guide Dashboard</title>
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
    }

    body {
        background-color: var(--bg);
        font-family: 'Poppins', sans-serif;
        color: var(--primary);
        margin: 0;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        padding-top: 60px; /* Space for navbar */
    }

    /* ============================ */
    /* SIDEBAR STYLES        */
    /* ============================ */
    .sidebar {
        position: fixed; top: 0; left: 0;
        width: 240px; height: 100vh;
        background: #fff; box-shadow: 2px 0 12px rgba(0,0,0,0.05);
        padding: 25px 20px;
        display: flex; flex-direction: column; justify-content: space-between;
        transition: width 0.3s ease, transform 0.3s ease;
        z-index: 1040;
        padding-top: 25px; /* Space for top content */
        overflow-x: hidden;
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
    
    .sidebar ul li a:hover { background-color: var(--accent); }
    
    .logout { color: var(--danger); text-align: center; text-decoration: none; font-weight: 600; }

    /* ============================ */
    /* MAIN CONTENT          */
    /* ============================ */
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

    .btn-accept { background-color: var(--success); color: #fff; border: none; border-radius: 6px; padding: 6px 12px; margin: 2px; transition: 0.2s; }
    .btn-accept:hover { background-color: #16a34a; }
    
    .btn-reject { background-color: var(--danger); color: #fff; border: none; border-radius: 6px; padding: 6px 12px; margin: 2px; transition: 0.2s; }
    .btn-reject:hover { background-color: #b91c1c; }

    /* ============================ */
    /* NAVBAR                       */
    /* ============================ */
    .main-navbar {
        margin-left: 240px; /* Matches Sidebar Width */
        height: 60px;
        transition: margin-left 0.3s ease;
        background: #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    /* ============================ */
    /* NOTIFICATION STYLES          */
    /* ============================ */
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

    /* ============================ */
    /* MOBILE RESPONSIVE            */
    /* ============================ */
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
        <!-- Mobile Toggle Button -->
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
            <li><a href="-dashboard.php"><i class="fa-solid fa-list"></i> Requests</a></li>
            <li><a href="guide-request.php"><i class="fa-solid fa-calendar-check"></i> Bookings</a></li>
            <li><a href="profile-guide.php"><i class="fa-solid fa-user-circle"></i> Profile</a></li>
            <li><a href="statistic.php"><i class="fa-solid fa-chart-line"></i> Statistics </a></li>
        </ul>
    </div>
    <a href="../log-in/logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<!-- Main Content -->
<div id="main" class="main-content">
    <div class="header">
        <h1>Dashboard Overview</h1>
        <img src="../log-in/Seal_of_Zamboanga_City.png" alt="City Logo">
    </div>

    <!-- Pending Hire Requests -->
    <div class="card p-4">
        <h3><i class="fa-solid fa-user-tie"></i> Pending Hire Requests</h3>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Message/Place</th>
                        <th>Tour Dates</th>
                        <th>Hours per Day</th>
                        <th>Total Payment</th>
                        <th>Payment Mode</th>
                        <th>Requested On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($hire_requests): ?>
                    <?php foreach($hire_requests as $r): ?>
                    <tr data-id="<?= $r['id'] ?>" data-type="hire" data-start="<?= $r['tour_start_date'] ?>" data-end="<?= $r['tour_end_date'] ?>">
                        <td><?= htmlspecialchars($r['fname'].' '.$r['lname']) ?></td>
                        <td><?= htmlspecialchars($r['message']) ?></td>
                        <td>
                            <?= htmlspecialchars(date("M d, Y", strtotime($r['tour_start_date'])) . ' → ' . date("M d, Y", strtotime($r['tour_end_date']))) ?>
                        </td>
                        <td><?= htmlspecialchars($r['hours_per_day']) ?></td>
                        <td>₱<?= number_format($r['total_payment'],2) ?></td>
                        <td><?= htmlspecialchars($r['payment_mode']) ?></td>
                        <td><?= date("M d, Y h:i A", strtotime($r['created_at'])) ?></td>
                        <td>
                            <button class="btn-accept action-btn">Accept</button>
                            <button class="btn-reject action-btn">Reject</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted">No pending hire requests.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

   <div class="card p-4">
        <h3><i class="fa-solid fa-map-location-dot"></i> Pending Custom Requests</h3>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Place</th>
                        <th>Message</th>
                        <th>Tour Start</th>
                        <th>Tour End</th>
                        <th>Hours/Day</th>
                        <th>Rate/Hour</th>
                        <th>Total Days</th>
                        <th>Total Payment</th>
                        <th>Payment Mode</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($custom_requests): ?>
                    <?php foreach($custom_requests as $r): ?>
                    
                    <tr data-id="<?= $r['id'] ?>" 
                        data-type="custom" 
                        data-start="<?= $r['tour_start_date'] ?>" 
                        data-end="<?= $r['tour_end_date'] ?>">

                        <td><?= htmlspecialchars($r['user_name']) ?></td>
                        <td><?= htmlspecialchars($r['place']) ?></td>
                        <td><?= htmlspecialchars($r['message']) ?></td>
                        <td><?= htmlspecialchars($r['tour_start_date']) ?></td>
                        <td><?= htmlspecialchars($r['tour_end_date']) ?></td>
                        <td><?= htmlspecialchars($r['hours_per_day']) ?></td>
                        <td>₱<?= number_format($r['payment'], 2) ?></td>
                        <td>
                            <?php
                                $start = new DateTime($r['tour_start_date']);
                                $end = new DateTime($r['tour_end_date']);
                                $total_days = $start->diff($end)->days + 1;
                                echo $total_days;
                            ?>
                        </td>
                        <td>₱<?= number_format($total_days * $r['hours_per_day'] * $r['payment'], 2) ?></td>
                        <td><?= htmlspecialchars($r['payment_mode']) ?></td>
                        <td>
                            <button class="btn-accept action-btn">Accept</button>
                            <button class="btn-reject action-btn">Reject</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="12" class="text-center text-muted">No pending custom requests.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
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
function showToast(message) {
    const toastEl = document.getElementById('liveToast');
    document.getElementById('toastMessage').textContent = message;
    const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
    toast.show();
}

fetchNotifications();
setInterval(fetchNotifications, 10000);

// FIXED: Hide Badge AND Update List Visually Immediately on Click
notifDropdown.addEventListener('click', () => {
    // 1. Hide Badge Immediately
    notifCount.style.display = 'none';
    notifCount.textContent = '0';

    // 2. Visually mark items as read in the list immediately
    const unreadItems = document.querySelectorAll('.notif-item.unread');
    unreadItems.forEach(item => {
        item.classList.remove('unread');
        item.classList.add('read');
        // Optional: Change icon if needed
        const icon = item.querySelector('.notif-icon i');
        if(icon) {
            icon.classList.remove('fa-envelope');
            icon.classList.add('fa-envelope-open');
        }
    });

    // 3. Update Backend
    fetch('mark-as-read.php', { method: 'POST' })
        .catch(err => console.error(err));
});

// Request Action Logic
document.querySelectorAll('.action-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        const tr = btn.closest('tr');
        const request_id = tr.dataset.id;
        const type = tr.dataset.type || 'hire';
        const action = btn.classList.contains('btn-accept') ? 'accept' : 'reject';
        const url = 'update-request-status.php';

        // Simple conflict check on client side (optional, better handled by backend)
        if(action === 'accept' && type === 'hire'){
            try {
                const bookedRes = await fetch('get-guide.php');
                const bookedDates = await bookedRes.json(); 

                const start = new Date(tr.dataset.start);
                const end = new Date(tr.dataset.end);

                const overlap = bookedDates.some(b => {
                    const bStart = new Date(b.start);
                    const bEnd = new Date(b.end);
                    return (start <= bEnd && end >= bStart);
                });

                if(overlap){
                    alert("You can only accept one booking per overlapping dates.");
                    return;
                }
            } catch(err) {
                console.error('Error checking dates:', err);
            }
        }

        const formData = new FormData();
        formData.append('request_id', request_id);
        formData.append('action', action);
        formData.append('type', type);

        fetch(url, { method: 'POST', body: formData })
            .then(res => res.text())
            .then(res => {
                if(res.trim() === 'success'){
                    tr.remove();
                    showToast('Request ' + action + 'ed successfully');
                } else {
                    alert('Error updating request: ' + res);
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error');
            });
    });
});
</script>
</body>
</html>