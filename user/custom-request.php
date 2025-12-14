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

// Fetch user info
$stmt = $conn->prepare("SELECT fname, lname FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$fname = $user['fname'];
$lname = $user['lname'];

// Fetch all guides
$guide_stmt = $conn->prepare("
    SELECT g.id, CONCAT(u.fname,' ',IFNULL(u.mname,''),' ',u.lname) AS guide_name
    FROM guides g
    JOIN users u ON g.user_id = u.id
    ORDER BY u.fname ASC
");
$guide_stmt->execute();
$guides = $guide_stmt->fetchAll(PDO::FETCH_ASSOC);

// Old inputs and errors
$errors = $_SESSION['form_error'] ?? [];
$old = $_SESSION['form_old'] ?? [];
unset($_SESSION['form_error'], $_SESSION['form_old']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Custom Request - Zamboanga Tour</title>
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
<style>
body { 
    background-color: #f1f3f6;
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

.sidebar.expanded { 
    width: 250px; 
    padding-top: 60px; 
}

.sidebar-img-container { padding: 10px 0; }
.sidebar-img {
    width: 50px; height: 50px; border-radius: 50%; object-fit: cover;
    display: block; margin: 0 auto 10px auto; border: 2px solid #fff;
}

.sidebar a { 
    padding: 15px; 
    text-decoration: none; 
    font-size: 16px; 
    color: #fff; 
    display: flex; 
    align-items: center; 
    transition: all 0.3s;
    white-space: nowrap; 
}
.sidebar a i { width: 25px; text-align: center; flex-shrink: 0; }
.sidebar a span { margin-left: 10px; display: none; }
.sidebar.expanded a span { display: inline; }
.sidebar a:hover { color: #3b82f6; }


#main { 
    transition: margin-left 0.4s; 
    padding: 20px; 
    margin-left: 60px; 
    flex:1; 
}
#main.shifted { margin-left: 250px; }


.main-navbar {
    margin-left: 60px; 
    height: 60px;
    transition: margin-left 0.4s;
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

.notif-header {
    padding: 12px 16px; background-color: #fff; border-bottom: 1px solid #f0f0f0;
    font-weight: 600; color: #1f2937; display: flex; justify-content: space-between; align-items: center;
}
.notif-scroll-area { max-height: 350px; overflow-y: auto; }
.notif-scroll-area::-webkit-scrollbar { width: 6px; }
.notif-scroll-area::-webkit-scrollbar-thumb { background-color: #e5e7eb; border-radius: 3px; }

.notif-item {
    display: flex; align-items: flex-start; padding: 12px 16px; border-bottom: 1px solid #f9fafb;
    text-decoration: none; transition: background 0.2s; color: #374151; white-space: normal;
}
.notif-item:hover { background-color: #f9fafb; color: #111827; }
.notif-item.unread { background-color: #eff6ff; border-left: 4px solid #3b82f6; }
.notif-item.unread .notif-text { font-weight: 600; color: #1e3a8a; }
.notif-item.read { background-color: #fff; border-left: 4px solid transparent; color: #6b7280; }
.notif-icon { margin-right: 12px; margin-top: 2px; color: #3b82f6; }
.notif-content { flex: 1; }
.notif-text { font-size: 0.9rem; line-height: 1.4; display: block; }
.notif-empty { padding: 30px 20px; text-align: center; color: #9ca3af; }
.notif-empty i { font-size: 2rem; margin-bottom: 10px; display: block; color: #d1d5db; }


.custom-request {
  max-width: 600px;
  margin: 20px auto;
  background: #fff;
  padding: 35px 30px;
  border-radius: 25px;
  box-shadow: 0 25px 50px rgba(0,0,0,0.1);
  opacity: 0;
  transform: translateY(-50px);
  transition: all 0.7s ease;
}
.custom-request.visible { opacity: 1; transform: translateY(0); }
.custom-request h5 { font-weight: 700; margin-bottom: 25px; text-align: center; color: #1e3a8a; }
.custom-request button {
  border-radius: 12px; font-weight: 600; background-color: #2563eb; color: #fff; border: none; transition: 0.3s;
}
.custom-request button:hover { background-color: #1e40af; }
.form-floating>.form-control:focus~label,
.form-floating>.form-select:focus~label { color: #2563eb; }

/* Footer */
footer { background: #1f2937; color: #fff; padding: 20px 0; margin-top: auto; text-align: center; }
.footer-seal { width: 60px; height: auto; margin-top: 10px; }

@media (max-width: 768px) {
    .main-navbar { margin-left: 0 !important; }
    
    #main { margin-left: 0 !important; padding: 15px; }
    #main.shifted { margin-left: 0 !important; opacity: 0.3; pointer-events: none; }
    
    .sidebar { width: 0 !important; padding-top: 20px; box-shadow: none; }
    .sidebar.expanded { width: 250px !important; box-shadow: 5px 0 15px rgba(0,0,0,0.5); }
    

    #notifList.dropdown-menu {
        width: 90vw; max-width: 360px; position: fixed; top: 60px; left: 50%; transform: translateX(-50%); display: none;
    }
    #notifList.dropdown-menu.show { display: block; }
    
    .custom-request { padding: 25px 20px; width: 95%; }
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
        <section class="py-2 text-center container welcome-section">
            <div class="row py-lg-4">
                <div class="col-lg-8 col-md-10 mx-auto">
                    <h1 class="fw-bold">Custom Request</h1>
                    <p class="lead text-muted">Hello <?= htmlspecialchars($fname) ?>! Submit your custom tour request below.</p>
                </div>
            </div>
        </section>

        <div class="custom-request visible" id="requestForm">
            <form action="custom-request-process.php" method="POST">
                <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?>">

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success text-center"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php elseif (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger text-center"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="form-floating mb-3">
                    <input type="text" class="form-control <?= isset($errors['place'])?'is-invalid':'' ?>" name="place" placeholder="Place" value="<?= $old['place'] ?? '' ?>">
                    <label>Place</label>
                    <?php if(isset($errors['place'])): ?><div class="invalid-feedback"><?= $errors['place'] ?></div><?php endif; ?>
                </div>

                <div class="form-floating mb-3">
                    <textarea class="form-control <?= isset($errors['message'])?'is-invalid':'' ?>" name="message" placeholder="Message to guide" style="height:100px;"><?= $old['message'] ?? '' ?></textarea>
                    <label>Message to Guide</label>
                    <?php if(isset($errors['message'])): ?><div class="invalid-feedback"><?= $errors['message'] ?></div><?php endif; ?>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="date" class="form-control <?= isset($errors['tour_start_date'])?'is-invalid':'' ?>" name="tour_start_date" id="tour_start_date" value="<?= $old['tour_start_date'] ?? '' ?>">
                            <label>Start Date</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="date" class="form-control <?= isset($errors['tour_end_date'])?'is-invalid':'' ?>" name="tour_end_date" id="tour_end_date" value="<?= $old['tour_end_date'] ?? '' ?>">
                            <label>End Date</label>
                        </div>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="number" class="form-control" name="hours_per_day" id="hours_per_day" value="<?= $old['hours_per_day'] ?? 8 ?>" min="1">
                            <label>Hours/Day</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="number" class="form-control" name="payment" id="payment" value="<?= $old['payment'] ?? '' ?>" placeholder="Payment">
                            <label>Payment (₱)</label>
                        </div>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="number" class="form-control" name="total_days" id="total_days" readonly>
                            <label>Total Days</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="total_payment" id="total_payment" readonly>
                            <label>Total Payment</label>
                        </div>
                    </div>
                </div>

                <div class="form-floating mb-3">
                    <select class="form-select <?= isset($errors['payment_mode'])?'is-invalid':'' ?>" name="payment_mode" required>
                        <option value="">Select Mode</option>
                        <option value="Cash" <?= isset($old['payment_mode']) && $old['payment_mode']=='Cash'?'selected':'' ?>>Cash</option>
                        <option value="Gcash" <?= isset($old['payment_mode']) && $old['payment_mode']=='Gcash'?'selected':'' ?>>Gcash</option>
                        <option value="Bank Transfer" <?= isset($old['payment_mode']) && $old['payment_mode']=='Bank Transfer'?'selected':'' ?>>Bank Transfer</option>
                    </select>
                    <label>Payment Mode</label>
                </div>

                <div class="form-floating mb-3">
                    <select class="form-select <?= isset($errors['guide_id'])?'is-invalid':'' ?>" name="guide_id" required>
                        <option value="">Select a Guide</option>
                        <?php foreach($guides as $g): ?>
                            <option value="<?= $g['id'] ?>" <?= isset($old['guide_id']) && $old['guide_id']==$g['id']?'selected':'' ?>><?= htmlspecialchars($g['guide_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label>Choose a Guide</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">Send Request</button>
            </form>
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


// Form Logic (Entrance Animation & Calculation)
const requestForm = document.getElementById('requestForm');
window.addEventListener('DOMContentLoaded', () => {
    requestForm.classList.add('visible');
});

const tourStart = document.getElementById('tour_start_date');
const tourEnd = document.getElementById('tour_end_date');
const paymentInput = document.getElementById('payment');
const hoursPerDay = document.getElementById('hours_per_day');
const totalDays = document.getElementById('total_days');
const totalPayment = document.getElementById('total_payment');

function calculateTotals() {
    const start = new Date(tourStart.value);
    const end = new Date(tourEnd.value);
    const payment = parseFloat(paymentInput.value) || 0;
    const hours = parseFloat(hoursPerDay.value) || 1;

    if (tourStart.value && tourEnd.value && end >= start) {
        const diffTime = end - start;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
        totalDays.value = diffDays;
        totalPayment.value = "₱" + (diffDays * hours * payment).toFixed(2);
    } else {
        totalDays.value = '';
        totalPayment.value = '';
    }
}

[tourStart, tourEnd, paymentInput, hoursPerDay].forEach(el => el.addEventListener('input', calculateTotals));
</script>
</body>
</html>