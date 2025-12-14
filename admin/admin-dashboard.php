<?php
session_start();
require_once "../classes/database.php";


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../log-in/login.php");
    exit;
}


$current_role_id = $_SESSION['role_id'] ?? 0; 

$db = new Database();
$conn = $db->connect();


$total_guides = $conn->query("SELECT COUNT(*) FROM guides")->fetchColumn();
$pending_guides = $conn->query("SELECT COUNT(*) FROM guides WHERE status = 'pending'")->fetchColumn();
$total_bookings = $conn->query("SELECT COUNT(*) FROM hire_requests")->fetchColumn();


$total_hire_payments = $conn->query("SELECT SUM(total_payment) FROM hire_requests WHERE status = 'completed'")->fetchColumn();
$total_custom_payments = $conn->query("SELECT SUM(payment) FROM custom_requests WHERE status = 'completed'")->fetchColumn();
$total_completed_payments = ($total_hire_payments ?: 0) + ($total_custom_payments ?: 0);


$stmt = $conn->prepare("
    SELECT g.id AS guide_id, 
           u.fname, u.mname, u.lname, u.email, u.profile_image, u.address,
           g.expertise, g.languages, g.rate, g.availability, g.status
    FROM guides g
    JOIN users u ON g.user_id = u.id
    WHERE g.status = 'pending'
    ORDER BY g.created_at DESC
");
$stmt->execute();
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #212832;
            --bg: #f8f9fa;
            --card-bg: #fff;
            --sidebar-bg: #fff;
            --text-color: #363d47;
            --accent: #f0e3e7;
            --danger: #dc392d;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg);
            margin: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            padding-top: 60px;
        }

        /* SIDEBAR STYLES */
        .sidebar {
            position: fixed; top: 0; left: 0;
            width: 240px; height: 100vh;
            background: var(--sidebar-bg);
            border-right: 1px solid #e0e5ec;
            padding: 25px 20px;
            display: flex; flex-direction: column; justify-content: space-between;
            transition: width 0.3s ease, transform 0.3s ease;
            z-index: 1040;
            padding-top: 10px;
        }

        .sidebar .nav-link {
            color: var(--text-color); font-weight: 500; transition: 0.3s;
            padding: 10px 15px; border-radius: 0.35rem; margin-bottom: 5px;
            display: flex; align-items: center; gap: 10px;
        }
        .sidebar .nav-link:hover { color: #222; background-color: var(--accent); }
        .sidebar .nav-link.active { color: #fff; background-color: #1a1818; }
        .sidebar .nav-link i { width: 20px; text-align: center; }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 240px;
            padding: 30px;
            transition: margin-left 0.3s ease;
            flex: 1;
        }

        /* NAVBAR */
        .top-navbar {
            margin-left: 240px; height: 60px; transition: margin-left 0.3s ease;
            background-color: var(--primary); border-bottom: 1px solid #363d47;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .top-navbar .navbar-brand { color: #fff; font-weight: 600; }
        .top-navbar .btn-outline-light:hover { background-color: var(--danger); border-color: var(--danger); }
        
        .profile-pic { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; }

        /* CARDS & TABLES */
        .card-stats {
            border-radius: 0.8rem; border: none; background: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 20px; margin-bottom: 20px;
            height: 100%;
            display: flex; flex-direction: column; justify-content: center;
        }
        .card-stats h5 { font-size: 0.9rem; color: #6c757d; margin-bottom: 10px; font-weight: 500; }
        .card-stats h3 { font-size: 1.8rem; font-weight: 700; margin: 0; color: var(--primary); }
        
        .btn-red { background-color: #0c0b0b; color: #fff; transition: 0.3s; border: none; padding: 5px 15px; border-radius: 5px;}
        .btn-red:hover { background-color: #b02e24; color: #fff; }

        /* NOTIFICATIONS */
        .nav-item.dropdown { position: relative; }
        
        @media (min-width: 769px) {
            #notifList.dropdown-menu {
                width: 360px; padding: 0; border: none;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
                border-radius: 12px; overflow: hidden; background: #fff;
                position: absolute; top: 100%; right: 0; left: auto;
                margin-top: 15px; z-index: 1060; display: none;
            }
            #notifList.dropdown-menu.show { display: block; }
        }

        .notif-header { padding: 12px 16px; background: #fff; border-bottom: 1px solid #f0f0f0; font-weight: 600; color: #1f2937; }
        .notif-scroll-area { max-height: 350px; overflow-y: auto; }
        .notif-item { display: flex; align-items: flex-start; padding: 12px 16px; border-bottom: 1px solid #f9fafb; text-decoration: none; color: #374151; font-size: 0.9rem; }
        .notif-item:hover { background-color: #f9fafb; color: #111827; }
        .notif-item.unread { background-color: #eff6ff; border-left: 4px solid #3b82f6; font-weight: 600; }
        .notif-item.read { background-color: #fff; border-left: 4px solid transparent; color: #6b7280; }
        .notif-empty { padding: 20px; text-align: center; color: #9ca3af; }

        /* MOBILE RESPONSIVE */
        @media (max-width: 768px) {
            .sidebar { width: 0; overflow: hidden; padding: 20px 0; border: none; }
            .sidebar.expanded { width: 240px; padding: 25px 20px; box-shadow: 5px 0 15px rgba(0,0,0,0.3); }
            
            .top-navbar { margin-left: 0 !important; }
            .main-content { margin-left: 0 !important; padding: 20px; }
            .main-content.shifted { opacity: 0.3; pointer-events: none; }

            #notifList.dropdown-menu {
                width: 90vw; max-width: 360px; position: fixed; top: 60px; left: 50%; transform: translateX(-50%); display: none;
            }
            #notifList.dropdown-menu.show { display: block; }
            
            .col-6 { padding-left: 5px; padding-right: 5px; }
            .card-stats h3 { font-size: 1.5rem; }
            
            #searchForm { display: none; } 
        }
    </style>
</head>
<body>

<nav class="navbar fixed-top top-navbar px-3">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        
        <div class="d-flex align-items-center">
            <button class="btn btn-outline-light d-md-none me-2" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>
            <span class="navbar-brand mb-0 h1">Admin Panel</span>
        </div>

        <form class="d-none d-md-flex mx-auto" id="searchForm" style="width: 40%;">
            <input class="form-control me-2" type="search" id="searchInput" placeholder="Search Pending Requests" style="background-color: #fefeffff; border: 1px solid #363d47; color: #fff;">
        </form>

        <div class="d-flex align-items-center">
            <div class="nav-item dropdown me-3">
                <a class="nav-link position-relative text-white" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa-solid fa-bell fa-lg"></i>
                    <span id="notifCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display:none;">0</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="notifDropdown" id="notifList">
                    <div class="notif-header">Notifications</div>
                    <div class="notif-scroll-area" id="notifContent">
                        <div class="notif-empty"><i class="fa-regular fa-bell-slash"></i><p>No new notifications</p></div>
                    </div>
                </div>
            </div>

            <img src="../admin/uploads/puc.jpeg" alt="Admin" class="profile-pic">
        </div>
    </div>
</nav>

<nav id="mySidebar" class="sidebar">
    <div>
        <div class="d-flex justify-content-end d-md-none mb-3">
            <button class="btn btn-sm btn-light" onclick="toggleSidebar()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a class="nav-link active" href="#"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            </li>
            
            <?php if ($current_role_id == 1): ?>
                <li class="nav-item mb-2">
                    <a class="nav-link" href="admin-account.php" style="color: #dc392d;"><i class="fa-solid fa-user-plus"></i> Add Admin</a>
                </li>
            <?php endif; ?>

            <li class="nav-item mb-2">
                <a class="nav-link" href="see-guides.php"><i class="fa-solid fa-chalkboard-user"></i> Guides</a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link" href="see-users.php"><i class="fa-solid fa-users"></i> Users</a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link" href="see-all-bookings.php"><i class="fa-solid fa-calendar-check"></i> Bookings</a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link" href="profile.php"><i class="fa-solid fa-user-gear"></i> Profile</a>
            </li>
        </ul>
    </div>
    <a href="../log-in/logout.php" class="btn btn-red w-100 mt-auto"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</nav>

<main id="main" class="main-content">
    
    <div class="row mb-4">
        <div class="col-6 col-md-3 mb-3">
            <div class="card card-stats">
                <h5>Total Guides</h5>
                <h3><?= $total_guides ?></h3>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="card card-stats">
                <h5>Pending Approval</h5>
                <h3 class="text-warning" ><?= $pending_guides ?></h3>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="card card-stats">
                <h5>Bookings</h5>
                <h3><?= $total_bookings ?></h3>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="card card-stats bg-success text-white">
                <h5 class="text-white-50">Earnings</h5>
                <h3 class="text-white">₱<?= number_format($total_completed_payments, 1) ?></h3>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="m-0 font-weight-bold text-primary">Pending Guide Approvals</h5>
        </div>
        <div class="card-body">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php elseif (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <div class="card-body">
    <?php if (count($pending) > 0): ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="pendingTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th style="min-width: 200px;">Action</th> </tr>
                </thead>
                <tbody>
                    <?php $count = 1; foreach ($pending as $p): ?>
                        <tr>
                            <td><?= $count++; ?></td>
                            <td>
                                <img src="../log-in/uploads/<?= htmlspecialchars($p['profile_image'] ?? 'default.png'); ?>" 
                                     style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; margin-right:5px;">
                                <?= htmlspecialchars($p['fname'] . ' ' . $p['lname']); ?>
                            </td>
                            <td><?= htmlspecialchars($p['email']); ?></td>
                            <td><span class="badge bg-warning text-dark"><?= ucfirst($p['status']); ?></span></td>
                            
                            <td>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-info text-white view-btn"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#viewGuideModal"
                                            data-img="../log-in/uploads/<?= htmlspecialchars($p['profile_image'] ?? 'default.png'); ?>"
                                            data-name="<?= htmlspecialchars($p['fname'] . ' ' . $p['lname']); ?>"
                                            data-email="<?= htmlspecialchars($p['email']); ?>"
                                            data-address="<?= htmlspecialchars($p['address']); ?>"
                                            data-expertise="<?= htmlspecialchars($p['expertise']); ?>"
                                            data-languages="<?= htmlspecialchars($p['languages']); ?>"
                                            data-rate="<?= htmlspecialchars($p['rate']); ?>"
                                            data-avail="<?= htmlspecialchars($p['availability']); ?>">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>

                                    <?php if ($current_role_id == 1 || $current_role_id == 2): ?>
                                        <form action="process-guide-approval.php" method="POST" class="d-flex gap-2">
                                            <input type="hidden" name="guide_id" value="<?= $p['guide_id']; ?>">
                                            <button name="action" value="approve" class="btn btn-sm btn-success" title="Approve"><i class="fa-solid fa-check"></i></button>
                                            <button name="action" value="reject" class="btn btn-sm btn-danger" title="Reject"><i class="fa-solid fa-xmark"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info m-0">No pending guide requests right now.</div>
    <?php endif; ?>
</div>



<div class="modal fade" id="viewGuideModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Applicant Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img id="modal-img" src="" alt="Profile" class="mb-3 border" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;">
        
        <h4 id="modal-name" class="fw-bold mb-0"></h4>
        <p id="modal-email" class="text-muted mb-3"></p>

        <div class="text-start bg-light p-3 rounded">
            <p class="mb-2"><strong><i class="fa-solid fa-location-dot"></i> Address:</strong> <span id="modal-address"></span></p>
            <p class="mb-2"><strong><i class="fa-solid fa-star"></i> Expertise:</strong> <span id="modal-expertise"></span></p>
            <p class="mb-2"><strong><i class="fa-solid fa-language"></i> Languages:</strong> <span id="modal-languages"></span></p>
            <p class="mb-2"><strong><i class="fa-solid fa-tag"></i> Rate:</strong> ₱<span id="modal-rate"></span> / day</p>
            <p class="mb-0"><strong><i class="fa-regular fa-calendar"></i> Availability:</strong> <span id="modal-avail"></span></p>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
</main>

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

// Admin Notification Logic
const notifDropdown = document.getElementById('notifDropdown');
const notifContent = document.getElementById('notifContent');
const notifCount = document.getElementById('notifCount');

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
                const itemHtml = `
                <div class="notif-item ${statusClass}">
                    <div>
                        <div class="fw-bold">${n.message}</div>
                        <small class="text-muted">${new Date(n.created_at).toLocaleString()}</small>
                    </div>
                </div>`;
                notifContent.insertAdjacentHTML('beforeend', itemHtml);
            });
        })
        .catch(err => console.error(err));
}

fetchNotifications();
setInterval(fetchNotifications, 10000);

notifDropdown.addEventListener('click', () => {
    notifCount.style.display = 'none';
    fetch('mark-notif-as-read.php', { method: 'POST' }).catch(err => console.error(err));
});

// Search Functionality
document.addEventListener("DOMContentLoaded", function() {
    const searchInput = document.getElementById('searchInput');
    const table = document.querySelector('#pendingTable');
    if (!table || !searchInput) return;

    searchInput.addEventListener('keyup', function () {
        const filter = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
});

document.addEventListener('DOMContentLoaded', function() {
        const viewButtons = document.querySelectorAll('.view-btn');
        
        viewButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                // Get data from the button's data-attributes
                const img = this.getAttribute('data-img');
                const name = this.getAttribute('data-name');
                const email = this.getAttribute('data-email');
                const address = this.getAttribute('data-address');
                const expertise = this.getAttribute('data-expertise');
                const languages = this.getAttribute('data-languages');
                const rate = this.getAttribute('data-rate');
                const avail = this.getAttribute('data-avail');

                // Update the Modal Content
                document.getElementById('modal-img').src = img;
                document.getElementById('modal-name').textContent = name;
                document.getElementById('modal-email').textContent = email;
                document.getElementById('modal-address').textContent = address;
                document.getElementById('modal-expertise').textContent = expertise;
                document.getElementById('modal-languages').textContent = languages;
                document.getElementById('modal-rate').textContent = rate;
                document.getElementById('modal-avail').textContent = avail;
            });
        });
    });
</script>
</body>
</html>