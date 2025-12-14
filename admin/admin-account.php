<?php
require_once "../classes/database.php";

$errors = []; 
$success = "";

// 1. CONNECT & FETCH ROLES
try {
    $db = new Database();
    $conn = $db->connect();
    
    // Fetch roles
    $stmt = $conn->query("SELECT role_id, role_name FROM admin_roles");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $errors[] = "Database Error: " . $e->getMessage();
}

// 2. HANDLE FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role_id = $_POST['role_id'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($role_id)) {
        $errors[] = "All fields are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT admin_id FROM admins WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Username or Email already taken.";
        }
    }

    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO admins (username, email, password, role_id) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if ($stmt->execute([$username, $email, $hashed_password, $role_id])) {
                $success = "Admin Account Created Successfully.";
                $username = $email = ""; 
            }
        } catch (PDOException $e) {
            $errors[] = "Insert Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-bg: #fff;
            --text-color: #333;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            display: flex;
            min-height: 100vh;
            flex-direction: column; 
        }


        .mobile-nav {
            display: none; 
            background: #212529;
            color: #fff;
            padding: 15px;
            align-items: center;
            justify-content: space-between;
        }

        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background-color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding: 20px;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .sidebar h4 {
            font-weight: 700;
            text-align: center;
            margin-bottom: 40px;
            font-size: 1.2rem;
            color: #000;
        }


        .mobile-close-btn {
            display: none;
            align-self: flex-end;
            background: none;
            border: none;
            font-size: 1.5rem;
            margin-bottom: 20px;
            cursor: pointer;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: #555;
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 5px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .nav-link i { width: 25px; margin-right: 10px; }

        .nav-link.dashboard { background-color: #1a1a1a; color: #fff; }
        .nav-link.add-admin { color: #dc3545; font-weight: 600; background-color: #fff; }
        .nav-link:hover { background-color: #f0f0f0; color: #000; }

        .logout-btn {
            margin-top: auto;
            background-color: #000;
            color: #fff;
            text-align: center;
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .logout-btn:hover { background-color: #333; color: #fff; }

        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
            transition: margin-left 0.3s ease;
        }

        .form-container {
            width: 100%;
            max-width: 500px;
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .form-container h2 { font-weight: 700; margin-bottom: 25px; text-align: center; color: #333; }
        .form-group { margin-bottom: 20px; }
        label { font-weight: 500; margin-bottom: 8px; display: block; color: #555; }
        
        input, select {
            width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;
            font-family: inherit; outline: none; background-color: #f9f9f9;
        }
        input:focus, select:focus { border-color: #000; background-color: #fff; }

        .btn-submit {
            width: 100%; padding: 12px; background-color: #000; color: #fff;
            border: none; border-radius: 8px; font-weight: 600; cursor: pointer;
            margin-top: 10px; transition: 0.3s;
        }
        .btn-submit:hover { background-color: #333; }

        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-size: 0.9rem; }
        .alert-danger { background: #ffe6e6; color: #d63384; border: 1px solid #f5c6cb; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

   
        @media (max-width: 768px) {
            .mobile-nav { display: flex; } 

            .sidebar {
                transform: translateX(-100%);
                width: 250px;
            }


            .sidebar.active {
                transform: translateX(0);
                box-shadow: 5px 0 15px rgba(0,0,0,0.3);
            }

            .mobile-close-btn { display: block; } 
            

            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 20px;
                padding-top: 40px;
            }

            .form-container { padding: 25px; }

            /* Stack Password inputs */
            .row { display: flex; flex-direction: column; }
            .col-md-6 { width: 100%; }
        }

    </style>
</head>
<body>

    <div class="mobile-nav">
        <span style="font-weight:bold;">Admin Panel</span>
        <button class="btn btn-dark btn-sm" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>

    <div class="sidebar" id="sidebar">
        <button class="mobile-close-btn" onclick="toggleSidebar()">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h4 class="d-none d-md-block">Admin Panel</h4> <a href="admin-dashboard.php" class="nav-link dashboard">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>

        <a href="admin-account.php" class="nav-link add-admin">
            <i class="fa-solid fa-user-plus"></i> Add Admin
        </a>

        <a href="see-guides.php" class="nav-link">
            <i class="fa-solid fa-chalkboard-user"></i> Guides
        </a>
        <a href="see-users.php" class="nav-link">
            <i class="fa-solid fa-users"></i> Users
        </a>
        <a href="see-all-bookings.php" class="nav-link">
            <i class="fa-solid fa-calendar-check"></i> Bookings
        </a>
        <a href="profile.php" class="nav-link">
            <i class="fa-solid fa-user-gear"></i> Profile
        </a>

        <a href="../log-in/logout.php" class="logout-btn">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
        </a>
    </div>

    <div class="main-content">
        <div class="form-container">
            <h2>Add New Admin</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <div>• <?php echo $error; ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Assign Role</label>
                    <select name="role_id" required>
                        <option value="">-- Select --</option>
                        <?php if (!empty($roles)): ?>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?php echo $r['role_id']; ?>">
                                    <?php echo $r['role_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Password</label>
                        <input type="password" name="password" required placeholder="Min 6 chars">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Confirm</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Create Account</button>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }
    </script>

</body>
</html>