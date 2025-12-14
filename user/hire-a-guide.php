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
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hire a Guide - Zamboanga Tour</title>
<link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
<style>
body {
    background: #f1f3f6;
    font-family: 'Segoe UI', sans-serif;
    margin: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    padding-top: 60px; /* Space for fixed navbar */
}

/* ============================ */
/* SIDEBAR STYLES        */
/* ============================ */
.sidebar {
  height: 100%;
  width: 60px; /* Default Icon View */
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

/* Main content Defaults (Desktop) */
#main { 
    transition: margin-left 0.4s; 
    padding: 20px; 
    margin-left: 60px; 
    flex:1; 
}
#main.shifted { margin-left: 250px; }

/* Navbar Custom Styles */
.main-navbar {
    margin-left: 60px; 
    height: 60px;
    transition: margin-left 0.4s;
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

/* ============================ */
/* PAGE SPECIFIC STYLES         */
/* ============================ */
#topSearch {
    width: 50%;
    margin: 20px auto;
    display: block;
    border-radius: 30px;
    padding: 10px 15px;
    border: 1px solid #ccc;
}

.guide-card {
    border-radius: 25px;
    overflow: hidden;
    position: relative;
    box-shadow: 0 12px 25px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s, box-shadow 0.3s;
    background-color: #000;
    height: 420px;
    color: #fff;
}
.guide-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.25);
}
.guide-bg {
    position: absolute; top: 0; left: 0; width: 100%; height: 100%;
    object-fit: cover; filter: brightness(0.7);
}
.guide-overlay {
    position: absolute; bottom: 0; width: 100%; padding: 20px;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.85));
    border-radius: 0 0 25px 25px;
}
.guide-overlay h5 { font-weight: 700; color: #fff; margin-bottom: 8px; }
.guide-overlay p { font-size: 0.9rem; color: #ccc; margin-bottom: 10px; }

.guide-details span { display: block; width: 100%; text-align: left; }
.guide-details span:first-child { font-weight: 600; color: #ffc107; }
.guide-details span:last-child { color: #fff; font-size: 0.9rem; }

.btn-request {
    background-color: #fff; color: #000; font-weight: 600; width: 100%;
    padding: 10px 0; border: none; border-radius: 30px; transition: 0.3s;
}
.btn-request:hover { background-color: #1f2937; color: #fff; }

.highlight { background-color: #fff; color: #000; }
.guide-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 2rem; }

/* Footer */
footer { background:#1f2937; color:#fff; text-align:center; padding:20px 0; margin-top: auto; }
footer img { width:60px; margin-top:10px; }

/* ============================ */
/* MOBILE RESPONSIVE            */
/* ============================ */
@media (max-width: 768px) {
    .main-navbar { margin-left: 0 !important; }
    
    #main { margin-left: 0 !important; padding: 15px; }
    #main.shifted { margin-left: 0 !important; opacity: 0.3; pointer-events: none; }
    
    .sidebar { width: 0 !important; padding-top: 20px; box-shadow: none; }
    .sidebar.expanded { width: 250px !important; box-shadow: 5px 0 15px rgba(0,0,0,0.5); }
    
    #topSearch { width: 90%; }
    .guide-grid { grid-template-columns: 1fr; }
    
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
  <section class="py-4 text-center container">
    <div class="row py-lg-4">
      <div class="col-lg-8 col-md-10 mx-auto">
        <h1 class="fw-bold">Hire a Tour Guide</h1>
        <p class="lead text-muted">Browse our list of approved and available guides below.</p>
      </div>
    </div>
  </section>

  <?php if (isset($_SESSION['success'])): ?>
  <div class="alert alert-success w-75 mx-auto mt-3">
      <?= $_SESSION['success']; unset($_SESSION['success']); ?>
  </div>
  <?php elseif (isset($_SESSION['error'])): ?>
  <div class="alert alert-danger w-75 mx-auto mt-3">
      <?= $_SESSION['error']; unset($_SESSION['error']); ?>
  </div>
  <?php endif; ?>

  <input type="text" id="topSearch" placeholder="Search guides by name, expertise, languages, or rate...">

  <div class="container mt-4 mb-5">
    <div class="guide-grid" id="guideGrid">
      <?php
      $stmt = $conn->prepare("
          SELECT g.id AS guide_id, u.fname, u.lname, u.profile_image, g.expertise, g.languages, g.rate, g.availability, g.is_negotiable
          FROM guides g
          JOIN users u ON g.user_id = u.id
          WHERE g.status = 'approved' AND u.is_deleted = 0
      ");
      $stmt->execute();
      $guides = $stmt->fetchAll(PDO::FETCH_ASSOC);

      if ($guides):
          foreach ($guides as $guide):
      ?>
      <div class="guide-card" 
           data-fname="<?= strtolower($guide['fname']) ?>" 
           data-lname="<?= strtolower($guide['lname']) ?>" 
           data-expertise="<?= strtolower($guide['expertise']) ?>" 
           data-languages="<?= strtolower($guide['languages']) ?>"
           data-rate="<?= $guide['rate'] ?>">
          <img src="../log-in/uploads/<?= $guide['profile_image'] ?: 'default.jpg' ?>" class="guide-bg" alt="">
          <div class="guide-overlay">
              <h5><?= $guide['fname'] ?> <?= $guide['lname'] ?></h5>
              <p><?= $guide['expertise'] ?></p>
              <div class="guide-details">
                  <span>
                    <?= $guide['is_negotiable'] ? "Negotiable" : "₱".$guide['rate']."/hour" ?>
                  </span>
                  <span><?= $guide['availability'] ?></span>
              </div>
              <button class="btn-request" data-bs-toggle="modal" data-bs-target="#requestModal<?= $guide['guide_id'] ?>">Request Guide</button>
          </div>
      </div>

      <div class="modal fade" id="requestModal<?= $guide['guide_id'] ?>" tabindex="-1">
          <div class="modal-dialog">
              <div class="modal-content">
                  <div class="modal-header">
                      <h5 class="modal-title">Request <?= $guide['fname'] ?> <?= $guide['lname'] ?></h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <form action="process-hire-a-guide.php" method="POST">
                      <div class="modal-body">
                          <input type="hidden" name="guide_id" value="<?= $guide['guide_id'] ?>">

                          <div class="mb-2">
                              <textarea name="message" class="form-control" rows="3" placeholder="Enter Destination Place / Message....." required></textarea>
                          </div>

                          <div class="mb-2">
                              <label>Date to Tour: From start date to end date</label>
                              <div class="d-flex gap-2">
                                  <input type="date" name="tour_start_date" class="form-control" required placeholder="Start Date">
                                  <input type="date" name="tour_end_date" class="form-control" required placeholder="End Date">
                              </div>
                          </div>

                          <div class="mb-2">
                              <label>Enter how many hour(s) per day you want to accomodate with the guide on your tour. </label>
                              <input type="number" name="hours_per_day" class="form-control" value="8" min="1">
                          </div>

                          <div class="mb-2">
                              <label>Payment Amount (₱) (Default is read-only unless Negotiable)</label>
                              <input type="number" name="payment" class="form-control" 
                                     value="<?= htmlspecialchars($guide['rate']) ?>" 
                                     <?= $guide['is_negotiable'] ? "" : "readonly" ?> 
                                     placeholder="<?= $guide['is_negotiable'] ? "Enter your offer" : "" ?>"
                                     data-negotiable="<?= $guide['is_negotiable'] ? '1' : '0' ?>">
                          </div>

                          <div class="mb-2">
                              <label>Total Payment:</label>
                              <input type="text" class="form-control" name="total_payment" value="₱<?= $guide['rate'] ?>" readonly>
                          </div>

                          <div class="mb-2">
                              <label>Payment Method</label>
                              <select name="payment_mode" class="form-control" required>
                                  <option value="cash">Cash</option>
                                  <option value="card">Card</option>
                                  <option value="gcash">GCash</option>
                              </select>
                          </div>
                      </div>
                      <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                          <button type="submit" class="btn btn-primary">Send Request</button>
                      </div>
                  </form>
              </div>
          </div>
      </div>

      <?php
          endforeach;
      else:
          echo "<p class='text-center text-muted'>No guides are currently available.</p>";
      endif;
      ?>
    </div>
  </div>
</div>

<footer>
    <div>
        <p>&copy; <?= date("Y") ?> Zamboanga Tour. All Rights Reserved.</p>
        <img src="../log-in/Seal_of_Zamboanga_City.png" alt="Seal of Zamboanga">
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

// Live Search Filter with Highlight
const searchInput = document.getElementById('topSearch');
const guideCards = document.querySelectorAll('.guide-card');
searchInput.addEventListener('input', () => {
    const term = searchInput.value.toLowerCase();
    guideCards.forEach(card => {
        let matched = false;
        const fields = [
            {attr: 'fname', el: card.querySelector('.guide-overlay h5')},
            {attr: 'lname', el: card.querySelector('.guide-overlay h5')},
            {attr: 'expertise', el: card.querySelector('.guide-overlay p')},
            {attr: 'languages', el: card.querySelector('.guide-overlay p')},
            {attr: 'rate', el: card.querySelector('.guide-details span:first-child')}
        ];
        fields.forEach(field => {
            const value = card.getAttribute(`data-${field.attr}`);
            if(value.includes(term) && term !== '') {
                matched = true;
                const regex = new RegExp(`(${term})`, 'gi');
                field.el.innerHTML = field.el.textContent.replace(regex, '<span class="highlight">$1</span>');
            } else {
                if(field.attr==='fname' || field.attr==='lname')
                    field.el.innerHTML = card.querySelector('.guide-overlay h5').textContent;
                else if(field.attr==='expertise' || field.attr==='languages')
                    field.el.innerHTML = card.querySelector('.guide-overlay p').textContent;
                else if(field.attr==='rate')
                    field.el.innerHTML = `₱${card.getAttribute('data-rate')}/hour`;
            }
        });
        card.style.display = matched || term === '' ? '' : 'none';
    });
});


// Enable dynamic payment input for negotiable guides
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('show.bs.modal', function () {
        const paymentInput = this.querySelector('input[name="payment"]');
        if (paymentInput && paymentInput.dataset.negotiable === "1") {
            paymentInput.removeAttribute('readonly');
            paymentInput.placeholder = "Enter your offer";
        } else if (paymentInput) {
            paymentInput.setAttribute('readonly', true);
            paymentInput.placeholder = "";
        }
    });
});


// Validate tour start and end date
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const startDateInput = form.querySelector('input[name="tour_start_date"]');
        const endDateInput = form.querySelector('input[name="tour_end_date"]');
        if (startDateInput && endDateInput) {
            const startDate = new Date(startDateInput.value);
            const endDate = new Date(endDateInput.value);
            if (endDate < startDate) {
                e.preventDefault();
                alert("End date cannot be before start date!");
                endDateInput.focus();
            }
        }
    });
});

// Calculate Total Payment
document.querySelectorAll('.modal').forEach(modal => {
    const startDateInput = modal.querySelector('input[name="tour_start_date"]');
    const endDateInput = modal.querySelector('input[name="tour_end_date"]');
    const hoursInput = modal.querySelector('input[name="hours_per_day"]');
    const rateInput = modal.querySelector('input[name="payment"]');
    const totalInput = modal.querySelector('input[name="total_payment"]');

    function updateTotal() {
        const startDate = new Date(startDateInput.value);
        const endDate = new Date(endDateInput.value);
        const hours = parseFloat(hoursInput.value) || 0;
        const rate = parseFloat(rateInput.value) || 0;

        let days = 1;
        if (startDateInput.value && endDateInput.value && endDate >= startDate) {
            days = Math.ceil((endDate - startDate) / (1000*60*60*24)) + 1;
        }

        const total = rate * hours * days;
        totalInput.value = "₱" + total.toLocaleString();
    }

    [startDateInput, endDateInput, hoursInput, rateInput].forEach(el => {
        el.addEventListener('input', updateTotal);
    });

    // Initialize total when modal opens
    modal.addEventListener('show.bs.modal', updateTotal);
});
</script>
</body>
</html>