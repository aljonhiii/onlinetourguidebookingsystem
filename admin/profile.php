<?php
session_start();
require_once "../classes/database.php";

// 1. AUTH CHECK
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

// Use the session ID (which is admin_id for new admins)
$admin_id = $_SESSION['user_id'];
$errors = [];
$success = "";


$stmt = $conn->prepare("SELECT * FROM admins WHERE admin_id = :id");
$stmt->bindValue(':id', $admin_id, PDO::PARAM_INT);
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    // Fallback security: If ID not found in admins, force logout
    header("Location: ../log-in/logout.php");
    exit;
}

// 3. HANDLE FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']); // Changed from fname/lname to username
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Validation
    if (empty($username)) $errors[] = "Username is required.";
    if (empty($email)) $errors[] = "Email is required.";

    // Handle Image Upload (Fixed column name to 'profile_image')
    $imagePath = $admin['profile_image'] ?? 'puc.jpeg'; // Default if null
    
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array(strtolower($ext), $allowed)) {
            $filename = 'admin_' . $admin_id . '_' . time() . '.' . $ext;
            $target = "../admin/uploads/" . $filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
                $imagePath = $filename;
            } else {
                $errors[] = "Failed to upload image.";
            }
        } else {
            $errors[] = "Invalid file type.";
        }
    }

    // Update Database (Targeting 'admins' table)
    if (empty($errors)) {
        $updateQuery = "UPDATE admins SET username=:username, email=:email, profile_image=:image";
        $params = [
            ':username' => $username,
            ':email'    => $email,
            ':image'    => $imagePath
        ];

        // Update password only if provided
        if (!empty($password)) {
            $updateQuery .= ", password=:password";
            $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        
        $updateQuery .= " WHERE admin_id=:id"; // Match 'admin_id'
        $params[':id'] = $admin_id;

        $stmt = $conn->prepare($updateQuery);
        
        if ($stmt->execute($params)) {
            $success = "Profile updated successfully!";
            
            // Refresh Data to show new changes immediately
            $stmt = $conn->prepare("SELECT * FROM admins WHERE admin_id = :id");
            $stmt->bindValue(':id', $admin_id, PDO::PARAM_INT);
            $stmt->execute();
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Update Session Name
            $_SESSION['name'] = $username;
        } else {
            $errors[] = "Failed to update profile.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Profile</title>
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>

    :root { --primary: #212832; --bg: #f8f9fa; --card-bg: #fff; --sidebar-bg: #fff; --text-color: #363d47; --accent: #f0e3e7; --danger: #dc392d; }
    body { font-family: 'Poppins', sans-serif; background-color: var(--bg); margin: 0; display: flex; flex-direction: column; min-height: 100vh; padding-top: 60px; }
    .sidebar { position: fixed; top: 0; left: 0; width: 240px; height: 100vh; background: var(--sidebar-bg); border-right: 1px solid #e0e5ec; padding: 25px 20px; display: flex; flex-direction: column; justify-content: space-between; transition: width 0.3s ease, transform 0.3s ease; z-index: 1040; padding-top: 10px; }
    .sidebar .nav-link { color: var(--text-color); font-weight: 500; transition: 0.3s; padding: 10px 15px; border-radius: 0.35rem; margin-bottom: 5px; display: flex; align-items: center; gap: 10px; }
    .sidebar .nav-link:hover { color: #222; background-color: var(--accent); }
    .sidebar .nav-link.active { color: #fff; background-color: #1a1818; }
    .sidebar .nav-link i { width: 20px; text-align: center; }
    .main-content { margin-left: 240px; padding: 30px; transition: margin-left 0.3s ease; flex: 1; }
    .top-navbar { margin-left: 240px; height: 60px; transition: margin-left 0.3s ease; background-color: var(--primary); border-bottom: 1px solid #363d47; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .top-navbar .navbar-brand { color: #fff; font-weight: 600; }
    .top-navbar .btn-outline-light:hover { background-color: var(--danger); border-color: var(--danger); }
    .profile-pic { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; }
    .btn-red { background-color: #0c0b0b; color: #fff; transition: 0.3s; border: none; padding: 5px 15px; border-radius: 5px;}
    .btn-red:hover { background-color: #b02e24; color: #fff; }
    .nav-item.dropdown { position: relative; }
    @media (min-width: 769px) { #notifList.dropdown-menu { width: 360px; padding: 0; border: none; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15); border-radius: 12px; overflow: hidden; background: #fff; position: absolute; top: 100%; right: 0; left: auto; margin-top: 15px; z-index: 1060; display: none; } #notifList.dropdown-menu.show { display: block; } }
    .notif-header { padding: 12px 16px; background: #fff; border-bottom: 1px solid #f0f0f0; font-weight: 600; color: #1f2937; }
    .notif-scroll-area { max-height: 350px; overflow-y: auto; }
    .notif-item { display: flex; align-items: flex-start; padding: 12px 16px; border-bottom: 1px solid #f9fafb; text-decoration: none; color: #374151; font-size: 0.9rem; }
    .notif-item:hover { background-color: #f9fafb; color: #111827; }
    .notif-item.unread { background-color: #eff6ff; border-left: 4px solid #3b82f6; font-weight: 600; }
    .notif-item.read { background-color: #fff; border-left: 4px solid transparent; color: #6b7280; }
    .notif-empty { padding: 20px; text-align: center; color: #9ca3af; }
    .profile-large { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary); }
    .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .form-label { font-weight: 500; }
    .btn-success { background-color: #198754; border: none; padding: 10px 20px; }
    @media (max-width: 768px) { .sidebar { width: 0; overflow: hidden; padding: 20px 0; border: none; } .sidebar.expanded { width: 240px; padding: 25px 20px; box-shadow: 5px 0 15px rgba(0,0,0,0.3); } .top-navbar { margin-left: 0 !important; } .main-content { margin-left: 0 !important; padding: 20px; } .main-content.shifted { opacity: 0.3; pointer-events: none; } #notifList.dropdown-menu { width: 90vw; max-width: 360px; position: fixed; top: 60px; left: 50%; transform: translateX(-50%); display: none; } #notifList.dropdown-menu.show { display: block; } #searchForm { display: none; } .d-flex.mb-4 { flex-direction: column; align-items: center; text-align: center; } .ms-4 { margin-left: 0 !important; margin-top: 20px; width: 100%; } }
</style>
</head>
<body>

<nav class="navbar fixed-top top-navbar px-3">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <button class="btn btn-outline-light d-md-none me-2" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
            <span class="navbar-brand mb-0 h1">Admin Profile</span>
        </div>
        <div class="d-none d-md-block" style="width: 40%;"></div>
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
            <img src="../admin/uploads/<?= htmlspecialchars($admin['profile_image'] ?? 'puc.jpeg') ?>" alt="Admin" class="profile-pic">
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
                <a class="nav-link" href="admin-dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link" href="admin-account.php" style="color:#dc392d;"><i class="fa-solid fa-user-plus"></i> Add Admin</a>
            </li>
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
                <a class="nav-link active" href="profile.php"><i class="fa-solid fa-user-gear"></i> Profile</a>
            </li>
        </ul>
    </div>
    <a href="../log-in/logout.php" class="btn btn-red w-100 mt-auto"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</nav>

<main id="main" class="main-content">
    <div class="card p-4">
        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <ul class="mb-0"><?php foreach($errors as $e) echo "<li>$e</li>"; ?></ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="d-flex mb-4">
                <div class="text-center">
                    <img id="preview" src="../admin/uploads/<?= htmlspecialchars($admin['profile_image'] ?? 'puc.jpeg') ?>" class="profile-large mb-2">
                    <input type="file" name="profile_image" id="profile_image" class="form-control form-control-sm" accept="image/*">
                </div>
                
                <div class="ms-4 flex-grow-1">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($admin['username']) ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">New Password <small class="text-muted">(Leave blank to keep current)</small></label>
                        <input type="password" name="password" class="form-control" placeholder="Enter new password">
                    </div>
                    
                    <div class="d-grid">
                        <button class="btn btn-success">Save Changes</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar Toggle
const sidebar = document.getElementById('mySidebar');
const main = document.getElementById('main');
function toggleSidebar() {
    sidebar.classList.toggle('expanded');
    if (window.innerWidth <= 768) { main.classList.toggle('shifted'); }
}

// Notifications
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
                notifContent.insertAdjacentHTML('beforeend', `
                <div class="notif-item ${statusClass}">
                    <div>
                        <div class="fw-bold">${n.message}</div>
                        <small class="text-muted">${new Date(n.created_at).toLocaleString()}</small>
                    </div>
                </div>`);
            });
        }).catch(err => console.error(err));
}
fetchNotifications();
setInterval(fetchNotifications, 10000);

// Image Preview
const inputFile = document.getElementById('profile_image');
const preview = document.getElementById('preview');
inputFile.addEventListener('change', e => {
    const file = e.target.files[0];
    if(file){
        const reader = new FileReader();
        reader.onload = e => preview.src = e.target.result;
        reader.readAsDataURL(file);
    }
});
</script>
</body>
</html>