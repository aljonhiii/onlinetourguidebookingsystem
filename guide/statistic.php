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

// Handle AJAX for chart updates
if(isset($_GET['ajax'], $_GET['year'])){
    $year = (int)$_GET['year'];
    $monthly_hire = array_fill(1,12,0);
    $monthly_custom = array_fill(1,12,0);

    // 1. HIRE REQUESTS
    $stmt = $conn->prepare("
        SELECT MONTH(created_at) AS month, SUM(total_payment) AS total 
        FROM hire_requests 
        WHERE guide_id=? AND status='completed' AND YEAR(created_at)=? 
        GROUP BY MONTH(created_at)
    ");
    $stmt->execute([$guide_id, $year]);
    foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $row){
        $monthly_hire[(int)$row['month']] = (float)$row['total'];
    }

    // 2. CUSTOM REQUESTS
    $stmt = $conn->prepare("
        SELECT MONTH(created_at) AS month, 
               SUM(COALESCE(total_payment, (DATEDIFF(tour_end_date, tour_start_date) + 1) * hours_per_day * payment)) AS total 
        FROM custom_requests 
        WHERE guide_id=? AND status='completed' AND YEAR(created_at)=? 
        GROUP BY MONTH(created_at)
    ");
    $stmt->execute([$guide_id, $year]);
    foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $row){
        $monthly_custom[(int)$row['month']] = (float)$row['total'];
    }

    echo json_encode(['hire'=>array_values($monthly_hire),'custom'=>array_values($monthly_custom)]);
    exit;
}

// Available years
$stmt = $conn->prepare("
    SELECT DISTINCT YEAR(created_at) AS year FROM hire_requests WHERE guide_id=?
    UNION
    SELECT DISTINCT YEAR(created_at) AS year FROM custom_requests WHERE guide_id=?
    ORDER BY year DESC
");
$stmt->execute([$guide_id, $guide_id]);
$available_years = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'year');

$selected_year = $available_years[0] ?? date('Y');

// --- INITIAL LOAD STATS ---
$monthly_hire = $monthly_custom = array_fill(1,12,0);

$stmt = $conn->prepare("
    SELECT MONTH(created_at) AS month, SUM(total_payment) AS total 
    FROM hire_requests 
    WHERE guide_id=? AND status='completed' AND YEAR(created_at)=? 
    GROUP BY MONTH(created_at)
");
$stmt->execute([$guide_id, $selected_year]);
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $monthly_hire[(int)$row['month']] = (float)$row['total'];

$stmt = $conn->prepare("
    SELECT MONTH(created_at) AS month, 
           SUM(COALESCE(total_payment, (DATEDIFF(tour_end_date, tour_start_date) + 1) * hours_per_day * payment)) AS total 
    FROM custom_requests 
    WHERE guide_id=? AND status='completed' AND YEAR(created_at)=? 
    GROUP BY MONTH(created_at)
");
$stmt->execute([$guide_id, $selected_year]);
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $monthly_custom[(int)$row['month']] = (float)$row['total'];

// Total stats
$total_hire_query = $conn->prepare("SELECT SUM(total_payment) FROM hire_requests WHERE guide_id=? AND status='completed'");
$total_hire_query->execute([$guide_id]);
$total_hire = $total_hire_query->fetchColumn() ?: 0;

$total_custom_query = $conn->prepare("
    SELECT SUM(COALESCE(total_payment, (DATEDIFF(tour_end_date, tour_start_date) + 1) * hours_per_day * payment)) 
    FROM custom_requests 
    WHERE guide_id=? AND status='completed'
");
$total_custom_query->execute([$guide_id]);
$total_custom = $total_custom_query->fetchColumn() ?: 0;

$total_hire_count = $conn->prepare("SELECT COUNT(*) FROM hire_requests WHERE guide_id=? AND status='completed'");
$total_hire_count->execute([$guide_id]);
$total_hire_count = $total_hire_count->fetchColumn();

$total_custom_count = $conn->prepare("SELECT COUNT(*) FROM custom_requests WHERE guide_id=? AND status='completed'");
$total_custom_count->execute([$guide_id]);
$total_custom_count = $total_custom_count->fetchColumn();

$total_booking_count = $total_hire_count + $total_custom_count;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Guide Statistics Dashboard</title>
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        margin: 0; 
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        padding-top: 60px;
    }

    /* Sidebar */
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
    .sidebar h2 { font-weight: 700; color: var(--primary); text-align: center; margin-bottom: 35px; font-size: 1.5rem; }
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

    /* Main Content */
    .main-content {
        margin-left: 240px; padding: 40px; transition: margin-left 0.3s ease; flex: 1;
    }
    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .header h1 { font-size: 28px; font-weight: 700; color: var(--primary); }
    .header img { width: 60px; }

    /* Cards */
    .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 20px; }
    .card h5 { font-size: 1rem; opacity: 0.9; }
    .card h3 { font-size: 2rem; font-weight: 700; margin: 0; }

    /* Navbar */
    .main-navbar {
        margin-left: 240px; height: 60px; transition: margin-left 0.3s ease;
        background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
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
    // mobile
    @media (max-width: 768px) {
        .sidebar { width: 0; overflow: hidden; padding: 20px 0; box-shadow: none; }
        .sidebar.expanded { width: 240px; padding: 25px 20px; box-shadow: 5px 0 15px rgba(0,0,0,0.3); }
        .main-navbar { margin-left: 0 !important; }
        .main-content { margin-left: 0 !important; padding: 20px; }
        .main-content.shifted { opacity: 0.3; pointer-events: none; }
        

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
        <!-- Mobile Toggle -->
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
            <li><a href="statistic.php" class="active"><i class="fa-solid fa-chart-line"></i> Statistics</a></li>
        </ul>
    </div>
    <a href="../log-in/logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<!-- Main Content -->
<div id="main" class="main-content">
    <div class="header">
        <h1>Dashboard Overview</h1>
        <img src="../log-in/Seal_of_Zamboanga_City.png" alt="Logo">
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary h-100">
                <h5>Total Completed Bookings</h5>
                <h3><?= $total_booking_count ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success h-100">
                <h5>Total Hire Earnings</h5>
                <h3>₱<?= number_format($total_hire,2) ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-info h-100">
                <h5>Total Custom Earnings</h5>
                <h3>₱<?= number_format($total_custom,2) ?></h3>
            </div>
        </div>
    </div>

    <!-- Chart Card -->
    <div class="card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Monthly Earnings (<?= $selected_year ?>)</h5>
            <select id="yearSelect" class="form-select w-auto">
                <?php foreach($available_years as $y): ?>
                    <option value="<?= $y ?>" <?= $y==$selected_year?'selected':'' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="position: relative; height:300px; width:100%">
            <canvas id="earningsChart"></canvas>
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

// Chart Logic
let ctx = document.getElementById('earningsChart').getContext('2d');
let chartData = {
    labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
    datasets: [
        { label: 'Hire Bookings (₱)', data: <?= json_encode(array_values($monthly_hire)) ?>, backgroundColor: '#22c55e' },
        { label: 'Custom Bookings (₱)', data: <?= json_encode(array_values($monthly_custom)) ?>, backgroundColor: '#2563eb' }
    ]
};
let earningsChart = new Chart(ctx, {
    type: 'bar',
    data: chartData,
    options: { 
        responsive: true, 
        maintainAspectRatio: false,
        plugins:{legend:{position:'top'}}, 
        scales:{x:{stacked:true}, y:{stacked:true, beginAtZero:true}} 
    }
});

document.getElementById('yearSelect').addEventListener('change', function(){
    let year = this.value;
    fetch(`statistic.php?ajax=1&year=${year}`)
    .then(res=>res.json())
    .then(data=>{
        earningsChart.data.datasets[0].data = data.hire;
        earningsChart.data.datasets[1].data = data.custom;
        document.querySelector('h5.mb-0').innerText = `Monthly Earnings (${year})`;
        earningsChart.update();
    });
});
</script>
</body>
</html>