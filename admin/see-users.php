<?php
session_start();
require_once "../classes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();


$current_role_id = $_SESSION['role_id'] ?? 0; 

if (isset($_GET['ajax']) && isset($_GET['search'])) {
    $search = "%" . $_GET['search'] . "%";
    $stmt = $conn->prepare("
        SELECT id AS user_id, fname, mname, lname, email, user_type, profile_image, created_at
        FROM users
        WHERE user_type = 'user'
        AND (fname LIKE :search OR lname LIKE :search OR email LIKE :search)
        ORDER BY created_at DESC
    ");
    $stmt->bindValue(':search', $search, PDO::PARAM_STR);
    $stmt->execute();
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

//  Default display
$stmt = $conn->prepare("
    SELECT id AS user_id, fname, mname, lname, email, user_type, profile_image, created_at
    FROM users
    WHERE user_type = 'user' AND is_deleted = 0
    ORDER BY created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Manage Users</title>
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

    .main-content {
        margin-left: 240px; 
        padding: 30px;
        transition: margin-left 0.3s ease;
        flex: 1;
    }

 
    .top-navbar {
        margin-left: 240px; height: 60px; transition: margin-left 0.3s ease;
        background-color: var(--primary); border-bottom: 1px solid #363d47;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .top-navbar .navbar-brand { color: #fff; font-weight: 600; }
    .top-navbar .btn-outline-light:hover { background-color: var(--danger); border-color: var(--danger); }
    
    .profile-pic { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; }
    
    .btn-red { background-color: #0c0b0b; color: #fff; transition: 0.3s; border: none; padding: 5px 15px; border-radius: 5px;}
    .btn-red:hover { background-color: #b02e24; color: #fff; }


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
        
        #searchForm { display: none; } 
        .table-responsive { overflow-x: auto; }
        
        .d-flex.gap-2 { flex-wrap: nowrap; }
    }
</style>
</head>
<body>

<!-- Top Navbar -->
<nav class="navbar fixed-top top-navbar px-3">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        
        <div class="d-flex align-items-center">
            <!-- Mobile Toggle -->
            <button class="btn btn-outline-light d-md-none me-2" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>
            <span class="navbar-brand mb-0 h1">Manage Users</span>
        </div>

        <!-- Search Bar (Desktop Only) -->
        <form class="d-none d-md-flex mx-auto" id="searchForm" style="width: 40%;">
            <input class="form-control me-2" type="search" id="searchBox" placeholder="Search users..." style="background-color: #f8f9f9ff; border: 1px solid #363d47; color: #fff;">
        </form>

        <div class="d-flex align-items-center">
            
            <!-- ADMIN NOTIFICATION BELL -->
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

<!-- Sidebar -->
<nav id="mySidebar" class="sidebar">
    <div>
        <!-- Mobile Close -->
        <div class="d-flex justify-content-end d-md-none mb-3">
            <button class="btn btn-sm btn-light" onclick="toggleSidebar()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a class="nav-link" href="admin-dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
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
                <a class="nav-link active" href="see-users.php"><i class="fa-solid fa-users"></i> Users</a>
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

<!-- Main Content -->
<main id="main" class="main-content">
    
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="m-0 font-weight-bold text-primary">Registered Users List</h5>
        </div>
        <div class="card-body">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-info"><?= htmlspecialchars($_SESSION['message']) ?></div>
                <?php unset($_SESSION['message']); ?>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Profile</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>User Type</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                    <?php if (empty($users)): ?>
                        <tr><td colspan="7" class="text-center text-muted">No users found.</td></tr>
                    <?php else: $count = 1; foreach ($users as $u): ?>
                        <?php $fullPath = "../log-in/uploads/" . ($u['profile_image'] ?: 'default.jpg'); ?>
                        <tr>
                            <td><?= $count++; ?></td>
                            <td><img src="<?= htmlspecialchars($fullPath) ?>" class="profile-pic" onerror="this.src='../guide/uploads/default.png'"></td>
                            <td><?= htmlspecialchars($u['fname'] . ' ' . ($u['mname'] ? $u['mname'] . ' ' : '') . $u['lname']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge bg-secondary"><?= ucfirst($u['user_type']) ?></span></td>
                            <td><?= htmlspecialchars(date("M d, Y", strtotime($u['created_at']))) ?></td>
                            <td>
                                <!-- Flex container added here to fix the stacking issue -->
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="delete-user.php?id=<?= $u['user_id'] ?>" class="btn btn-sm btn-red" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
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

// Search Logic
const searchBox = document.getElementById('searchBox');
const userTableBody = document.getElementById('userTableBody');

if (searchBox) {
    searchBox.addEventListener('keyup', function() {
        const query = this.value.trim();
        fetch(`?ajax=1&search=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                userTableBody.innerHTML = "";
                if (data.length === 0) {
                    userTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No users found.</td></tr>';
                    return;
                }
                let count = 1;
                data.forEach(u => {
                    const imgPath = '../log-in/uploads/' + (u.profile_image || 'default.jpg');
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${count++}</td>
                        <td><img src="${imgPath}" class="profile-pic" onerror="this.src='../guide/uploads/default.png'"></td>
                        <td>${u.fname} ${u.mname ? u.mname + ' ' : ''}${u.lname}</td>
                        <td>${u.email}</td>
                        <td><span class="badge bg-secondary">${u.user_type.charAt(0).toUpperCase() + u.user_type.slice(1)}</span></td>
                        <td>${new Date(u.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</td>
                        <td>
                            <div class="d-flex gap-2 justify-content-center">
                                <a href="edit-user.php?id=${u.user_id}" class="btn btn-sm btn-primary">Edit</a>
                                <a href="delete-user.php?id=${u.user_id}" class="btn btn-sm btn-red" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                            </div>
                        </td>`;
                    userTableBody.appendChild(tr);
                });
            })
            .catch(err => console.error(err));
    });
}
</script>
</body>
</html>