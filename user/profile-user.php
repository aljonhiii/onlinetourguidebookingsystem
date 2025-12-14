<?php
session_start();
require_once "../classes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();
$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) exit("User profile not found.");

// Handle profile update
$pass_msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // Update profile info
        if (isset($_POST['update_profile'])) {
            $address = $_POST['address'];
            $profile_image = $user['profile_image'];

            if (!empty($_FILES['profile_image']['name'])) {
                if (!is_dir("uploads")) mkdir("uploads", 0777, true);
                $img_name = time() . '_' . basename($_FILES['profile_image']['name']);
                move_uploaded_file($_FILES['profile_image']['tmp_name'], "uploads/" . $img_name);
                $profile_image = $img_name;
            }

            $stmt = $conn->prepare("UPDATE users SET address=?, profile_image=? WHERE id=?");
            $stmt->execute([$address, $profile_image, $user_id]);

            $conn->commit();
            header("Location: profile-user.php");
            exit;
        }

        // Change password
        if (isset($_POST['change_password'])) {
            $current = $_POST['current_password'];
            $new = $_POST['new_password'];
            $confirm = $_POST['confirm_password'];

            if (password_verify($current, $user['password'])) {
                if ($new === $confirm) {
                    $hashed = password_hash($new, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->execute([$hashed, $user_id]);
                    $conn->commit();
                    $pass_msg = "Password updated successfully!";
                } else {
                    $conn->rollBack();
                    $pass_msg = "New passwords do not match.";
                }
            } else {
                $conn->rollBack();
                $pass_msg = "Current password is incorrect.";
            }
        }
    } catch (Exception $e) {
        $conn->rollBack();
        $pass_msg = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Profile - Zamboanga Tour</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { 
        font-family:'Segoe UI', sans-serif; 
        background:#f1f3f6; 
        margin:0; 
        color:#212832; 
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

    /* ============================ */
    /* PROFILE PAGE STYLES          */
    /* ============================ */
    .card {
        border: none; background: #fff; border-radius: 15px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.05); margin: 0 auto 30px; padding: 30px; max-width: 600px;
    }
    .card h3 { font-size: 18px; font-weight: 600; margin-bottom: 15px; }

    .form-control { margin-bottom: 15px; }
    
    .profile-img {
        width: 120px; height: 120px; border-radius: 50%; object-fit: cover;
        display: block; margin: 0 auto 20px; border: 4px solid #2563eb;
    }

    .btn-primary {
        background-color: #2563eb; border: none; border-radius: 8px; padding: 10px 20px; width: 100%;
    }
    .btn-primary:hover { background-color: #1e40af; }

    .nav-tabs .nav-link { color: #495057; }
    .nav-tabs .nav-link.active { font-weight: 600; color: #2563eb; }

    /* Footer */
    footer { background: #1f2937; color: #fff; padding: 20px 0; margin-top: auto; text-align: center; }
    .footer-seal { width: 60px; height: auto; margin-top: 10px; }

    /* ============================ */
    /* MOBILE RESPONSIVE            */
    /* ============================ */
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
        <div class="text-center mb-4 pt-3">
            <h2>My Profile</h2>
        </div>

        <div class="card">
            <ul class="nav nav-tabs mb-4" id="profileTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button">Profile Info</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button">Change Password</button>
                </li>
            </ul>

            <div class="tab-content" id="profileTabContent">
                <div class="tab-pane fade show active" id="info">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="update_profile">
                        
                        <img src="<?= $user['profile_image'] ? '../log-in/uploads/'.$user['profile_image'] : '../log-in/uploads/default.jpg' ?>" class="profile-img">
                        
                        <div class="mb-3">
                            <label class="form-label">Change Profile Image</label>
                            <input type="file" name="profile_image" class="form-control" accept="image/*">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['fname'].' '.($user['mname']?$user['mname'].' ':'').$user['lname']) ?>" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($user['address']) ?>">
                        </div>

                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </form>
                </div>

                <div class="tab-pane fade" id="password">
                    <?php if(!empty($pass_msg)) echo "<div class='alert alert-info'>$pass_msg</div>"; ?>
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

                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div>
            <p>&copy; <?= date("Y") ?> Zamboanga Tour. All Rights Reserved.</p>
            <img src="../log-in/Seal_of_Zamboanga_City.png" alt="Seal" class="footer-seal">
        </div>
    </footer>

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
function showToast(message) {
    const toastEl = document.getElementById('liveToast');
    document.getElementById('toastMessage').textContent = message;
    const toast = new bootstrap.Toast(toastEl);
    toast.show();
}

fetchNotifications();
setInterval(fetchNotifications, 10000);

notifDropdown.addEventListener('click', () => {
    fetch('mark-notifications-read.php', { method: 'POST' })
        .then(() => { notifCount.style.display = 'none'; })
        .catch(err => console.error(err));
});
</script>
</body>
</html>