<?php
session_start();
require_once "../classes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT g.*, u.fname, u.mname, u.lname, u.address, u.email, u.profile_image 
    FROM guides g 
    JOIN users u ON g.user_id = u.id 
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$guide = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$guide) exit("Guide profile not found.");

$msg = "";
$msg_type = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // 1. Update Profile Info
        if (isset($_POST['update_profile'])) {
            $address = $_POST['address'];
            $expertise = $_POST['expertise'];
            $languages = $_POST['languages'];
            $rate = $_POST['rate'];
            $availability = $_POST['availability'];
            $is_negotiable = isset($_POST['is_negotiable']) ? 1 : 0; 
            
            $profile_image = $guide['profile_image'];
            if (!empty($_FILES['profile_image']['name'])) {
                if (!is_dir("../log-in/uploads")) mkdir("../log-in/uploads", 0777, true);
                $img_name = time() . '_' . basename($_FILES['profile_image']['name']);
                move_uploaded_file($_FILES['profile_image']['tmp_name'], "../log-in/uploads/" . $img_name);
                $profile_image = $img_name;
            }

            // Update Guides Table
            $stmt = $conn->prepare("UPDATE guides SET expertise=?, languages=?, rate=?, availability=?, is_negotiable=? WHERE user_id=?");
            $stmt->execute([$expertise, $languages, $rate, $availability, $is_negotiable, $user_id]);

            // Update Users Table
            $stmt = $conn->prepare("UPDATE users SET address=?, profile_image=? WHERE id=?");
            $stmt->execute([$address, $profile_image, $user_id]);

            $conn->commit();
            $msg = "Profile updated successfully!";
            $msg_type = "success";
            
            // Refresh data to show updates immediately
            header("Refresh:0");
            exit;
        }

        // 2. Change Password
        if (isset($_POST['change_password'])) {
            $current = $_POST['current_password'];
            $new = $_POST['new_password'];
            $confirm = $_POST['confirm_password'];

            $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
            $stmt->execute([$user_id]);
            $user_pass = $stmt->fetchColumn();

            if (password_verify($current, $user_pass)) {
                if ($new === $confirm) {
                    $hashed = password_hash($new, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->execute([$hashed, $user_id]);
                    $conn->commit();
                    $msg = "Password changed successfully!";
                    $msg_type = "success";
                } else {
                    $msg = "New passwords do not match.";
                    $msg_type = "danger";
                }
            } else {
                $msg = "Current password is incorrect.";
                $msg_type = "danger";
            }
        }

    } catch (Exception $e) {
        $conn->rollBack();
        $msg = "Error: " . $e->getMessage();
        $msg_type = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Guide Profile</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    :root {
        --primary: #212832;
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
        padding-top: 60px; /* Space for Navbar */
    }

    /* Sidebar */
    .sidebar {
        position: fixed; top: 0; left: 0;
        width: 240px; height: 100vh;
        background: #fff; box-shadow: 2px 0 12px rgba(0,0,0,0.05);
        padding: 25px 20px;
        display: flex; flex-direction: column; justify-content: space-between;
        transition: width 0.3s ease, padding 0.3s ease;
        z-index: 1040;
        padding-top: 25px;
        overflow-x: hidden;
    }
    .sidebar h2 { font-weight: 700; text-align: center; margin-bottom: 35px; font-size: 1.5rem; white-space: nowrap; }
    .sidebar ul { list-style: none; padding: 0; }
    .sidebar ul li { margin: 18px 0; }
    .sidebar ul li a {
        color: var(--primary); text-decoration: none;
        display: flex; align-items: center; gap: 12px;
        font-weight: 500; transition: 0.3s;
        padding: 8px 10px; border-radius: 8px;
        white-space: nowrap;
    }
    .sidebar ul li a:hover { background-color: var(--accent); }
    .logout { color: var(--danger); text-align: center; text-decoration: none; font-weight: 600; white-space: nowrap; }

    .main-content { margin-left: 240px; padding: 40px; transition: margin-left 0.3s ease; flex: 1; }
    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .header h1 { font-size: 28px; font-weight: 700; }
    .header img { width: 60px; }

    /* Navbar */
    .main-navbar {
        margin-left: 240px; height: 60px; transition: margin-left 0.3s ease;
        background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    /* Profile Card */
    .card {
        border: none; background: var(--card-bg); border-radius: 15px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.05); margin-bottom: 30px; padding: 30px;
    }
    
    .profile-img {
        width: 120px; height: 120px; border-radius: 50%; object-fit: cover;
        display: block; margin: 0 auto 20px; border: 4px solid var(--primary);
    }

    .form-label { font-weight: 600; font-size: 0.9rem; }
    .form-control { margin-bottom: 15px; }
    .btn-primary { background-color: var(--primary); border: none; padding: 10px 25px; width: 100%; }
    .btn-primary:hover { background-color: #000; }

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

    /* Mobile Responsive */
    @media (max-width: 768px) {
        /* Hide sidebar completely */
        .sidebar { width: 0; padding: 0; overflow: hidden; box-shadow: none; }
        
        /* Overlay mode */
        .sidebar.expanded { width: 240px; padding: 25px 20px; padding-top: 80px; box-shadow: 5px 0 15px rgba(0,0,0,0.3); }
        
        .main-navbar { margin-left: 0 !important; }
        .main-content { margin-left: 0 !important; padding: 20px; }
        
        /* Dim Background */
        .main-content.shifted { opacity: 0.3; pointer-events: none; }
        
        .header h1 { font-size: 22px; }
        .header img { width: 40px; }
        .card { padding: 20px; }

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
        <h2>GUIDE PANEL</h2>
        <ul>
            <li><a href="-dashboard.php"><i class="fa-solid fa-list"></i> Requests</a></li>
            <li><a href="guide-request.php"><i class="fa-solid fa-calendar-check"></i> Bookings</a></li>
            <li><a href="profile-guide.php" class="active"><i class="fa-solid fa-user-circle"></i> Profile</a></li>
            <li><a href="statistic.php"><i class="fa-solid fa-chart-line"></i> Statistics</a></li>
        </ul>
    </div>
    <a href="../log-in/logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<!-- Main Content -->
<div id="main" class="main-content">
    
    <?php if($msg): ?>
        <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert">
            <?= $msg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="header">
        <h1>My Profile</h1>
        <img src="../log-in/Seal_of_Zamboanga_City.png" alt="Logo">
    </div>

    <div class="card">
        <ul class="nav nav-pills mb-4 justify-content-center" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pills-profile-tab" data-bs-toggle="pill" data-bs-target="#pills-profile" type="button">Profile Info</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-password-tab" data-bs-toggle="pill" data-bs-target="#pills-password" type="button">Security</button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContent">
            
            <!-- Profile Info Tab -->
            <div class="tab-pane fade show active" id="pills-profile">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile">

                    <div class="text-center">
                        <img src="<?= $guide['profile_image'] ? '../log-in/uploads/'.$guide['profile_image'] : '../log-in/uploads/default.jpg' ?>" class="profile-img" id="previewImg">
                        <div class="mb-3">
                            <label class="btn btn-sm btn-outline-secondary">
                                <i class="fa-solid fa-camera"></i> Change Photo
                                <input type="file" name="profile_image" hidden onchange="previewFile()">
                            </label>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($guide['fname'] . ' ' . ($guide['mname'] ? $guide['mname'] . ' ' : '') . $guide['lname']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($guide['address'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Expertise</label>
                        <input type="text" name="expertise" class="form-control" value="<?= htmlspecialchars($guide['expertise']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Languages</label>
                        <input type="text" name="languages" class="form-control" value="<?= htmlspecialchars($guide['languages']) ?>">
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Rate (₱/hour)</label>
                            <input type="number" name="rate" id="rate" class="form-control" step="0.01" value="<?= htmlspecialchars($guide['rate']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Availability</label>
                            <select name="availability" class="form-select">
                                <option value="Available" <?= $guide['availability'] == 'Available' ? 'selected' : '' ?>>Available</option>
                                <option value="Unavailable" <?= $guide['availability'] == 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="is_negotiable" id="is_negotiable" value="1" <?= $guide['is_negotiable'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_negotiable">
                            Rate is Negotiable
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>

            <!-- Change Password Tab -->
            <div class="tab-pane fade" id="pills-password">
                <form method="post">
                    <input type="hidden" name="change_password">
                    
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-danger w-100">Update Password</button>
                </form>
            </div>

        </div>
    </div>
</div>

<!-- Toast Container -->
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

// Image Preview
function previewFile() {
    const preview = document.getElementById('previewImg');
    const file = document.querySelector('input[type=file]').files[0];
    const reader = new FileReader();
    reader.onloadend = function () { preview.src = reader.result; }
    if (file) { reader.readAsDataURL(file); }
}

// Rate Negotiable Logic
const rateField = document.getElementById('rate');
const negotiableCheckbox = document.getElementById('is_negotiable');

function toggleRateReadonly() {
    // Logic requested: If checked -> Editable. If unchecked -> ReadOnly.
    if (negotiableCheckbox.checked) {
        rateField.readOnly = false;
        rateField.style.backgroundColor = "#fff";
        rateField.style.color = "#212832";
    } else {
        rateField.readOnly = true;
        rateField.style.backgroundColor = "#e9ecef";
        rateField.style.color = "#6c757d";
    }
}

// Initialize & Listen
toggleRateReadonly();
negotiableCheckbox.addEventListener('change', toggleRateReadonly);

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

notifDropdown.addEventListener('click', () => {
    notifCount.style.display = 'none';
    notifCount.textContent = '0';
    fetch('mark-as-read.php', { method: 'POST' })
        .catch(err => console.error(err));
});
</script>
</body>
</html>