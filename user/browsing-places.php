<?php
session_start();
require_once "../classes/database.php";

// Redirect if user is not logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header("Location: ../log-in/login.php");
    exit;
}

// Fetch user name
$db = new Database();
$conn = $db->connect();
$stmt = $conn->prepare("SELECT fname, lname FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$fname = $user['fname'];
$lname = $user['lname'];

// Places array
$places = [
    ["Pasonanca Park","Green spaces and playgrounds for the family.","pasonanca.jpeg"],
    ["Sta. Cruz Island","Famous pink sand beaches and clear waters.","sta cruz.jpeg"],
    ["Merloquet Falls","Hidden waterfall for a refreshing experience.","merloquet.jpeg"],
    ["Vinta Boat Tour","Experience traditional boats along the coastline.","vintattt.jpeg"],
    ["Zamboanga Cathedral","Historical church in the heart of the city.","myhome2].jpeg"],
    ["Peak view","A peaceful retreat with lush greenery.","peak view.jpeg"],
    ["White Sand Beach","Perfect for sunbathing and beach activities.","whitesa.jpeg"],
    ["Muti","A quiet coastal barangay known for its mangroves and scenic rural charm.","muti.jpeg"],
    ["Fort Pilar","A historical Spanish-era fortress and religious shrine.","fort_pilar.jpeg"],
    ["Paseo del Mar","A lively seaside promenade with restaurants and sunset views.","paseo.jpeg"],
    ["Once Islas","A stunning cluster of 11 islands for snorkeling and eco-adventures.","once_islas.jpg"],
    ["Yakan Weaving Village","Discover traditional Yakan textiles and handwoven fabrics.","yakan weaving.webp"],
    ["Zamboanga Boulevard","A relaxing beachfront avenue ideal for walks and local food.","zamboanga_boulevard.jpeg"],
    ["Grassland","A wide open green field perfect for picnics and sunset viewing.","grassland_lantawan.jpeg"]
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Browsing Places - Zamboanga Tour</title>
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

/* Main content */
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


#topSearch { 
    width: 50%; margin: 20px auto; display: block; border-radius: 30px; 
    padding: 10px 15px; border: 1px solid #ccc; 
}

.place-card { 
    border-radius: 25px; overflow: hidden; position: relative; 
    box-shadow: 0 12px 25px rgba(0,0,0,0.2); 
    transition: transform 0.3s, box-shadow 0.3s; 
    background-color: #000; color: #fff; height: 300px; cursor: pointer; 
}
.place-card:hover { transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.25); }
.place-bg { 
    position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
    object-fit: cover; filter: brightness(0.6); 
}
.place-overlay { 
    position: absolute; bottom: 0; width: 100%; padding: 20px; 
    background: linear-gradient(transparent, rgba(0,0,0,0.85)); 
    border-radius: 0 0 25px 25px; 
}
.place-overlay h5 { margin-bottom: 8px; }
.place-overlay p { font-size: 0.85rem; color: #ccc; margin-bottom: 10px; }
.highlight { background-color: yellow; color: #000; }

.place-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 2rem; }

/* Footer */
footer { background: #1f2937; color: #fff; padding: 30px 0; margin-top: auto; }
footer a { color: #fff; text-decoration: none; }
footer a:hover { color: #3b82f6; text-decoration: underline; }
footer .footer-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; border-top: 1px solid #4b5563; padding-top: 20px; margin-top: 20px; }
footer .footer-top img { width: 60px; transition: transform 0.3s; }
footer .footer-top img:hover { transform: scale(1.15); }


@media (max-width: 768px) {
    .main-navbar { margin-left: 0 !important; }
    
    #main { margin-left: 0 !important; padding: 15px; }
    #main.shifted { margin-left: 0 !important; opacity: 0.3; pointer-events: none; }
    
    .sidebar { width: 0 !important; padding-top: 20px; box-shadow: none; }
    .sidebar.expanded { width: 250px !important; box-shadow: 5px 0 15px rgba(0,0,0,0.5); }
    
    #topSearch { width: 90%; }
    .place-grid { grid-template-columns: 1fr; } 
    
    /* Fix Notification Dropdown on Mobile */
    #notifList.dropdown-menu {
        width: 90vw; max-width: 360px; position: fixed; top: 60px; left: 50%; transform: translateX(-50%); display: none;
    }
    #notifList.dropdown-menu.show { display: block; }
    
    footer .row { text-align: center; }
    footer .footer-top { justify-content: center; gap: 10px; }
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
  <h2 class="text-center mb-4 pt-3">Welcome, <?= htmlspecialchars($fname) . " " . htmlspecialchars($lname) ?>!</h2>
  <input type="text" id="topSearch" placeholder="Search places...">

  <div class="container mt-4 mb-5">
    <div class="place-grid" id="placeGrid">
      <?php foreach($places as $place): ?>
      <div class="place-card" data-name="<?= strtolower($place[0]) ?>" data-desc="<?= strtolower($place[1]) ?>">
        <img src="<?= $place[2] ?>" class="place-bg" alt="<?= $place[0] ?>">
        <div class="place-overlay">
          <h5><?= $place[0] ?></h5>
          <p><?= $place[1] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-body p-0">
        <img src="" class="modal-img" style="width:100%" alt="Preview">
      </div>
    </div>
  </div>
</div>

<footer>
  <div class="container">
    <div class="row">
      <div class="col-md-6 mb-3">
        <h5>Contact Information</h5>
        <p class="mb-1">Tel: (062) 992-0420 | 991-4525</p>
        <p>Email: <a href="mailto:pio.zamboangacity@superadmin">pio.zamboangacity@superadmin</a></p>
      </div>
      <div class="col-md-6 mb-3">
        <h5>Location</h5>
        <p class="mb-1">City Government of Zamboanga</p>
        <p>Zamboanga City Hall, NS Valderrosa Street, Zone IV</p>
        <p>Zamboanga City</p>
      </div>
    </div>
    <div class="footer-top mt-3 pt-3 border-top">
      <small>&copy; <?= date("Y") ?> Zamboanga Tour. All Rights Reserved.</small>
      <img src="../log-in/Seal_of_Zamboanga_City.png" alt="Seal of Zamboanga">
    </div>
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

// Image modal
document.querySelectorAll('.place-card').forEach(card => {
  card.addEventListener('click', function() {
    const img = this.querySelector('.place-bg');
    document.querySelector('.modal-img').src = img.src;
    new bootstrap.Modal(document.getElementById('imageModal')).show();
  });
});

// Live search
const searchInput = document.getElementById('topSearch');
const placeCards = document.querySelectorAll('.place-card');

searchInput.addEventListener('input', () => {
    const term = searchInput.value.toLowerCase();
    placeCards.forEach(card => {
        let matched = card.dataset.name.includes(term) || card.dataset.desc.includes(term);
        card.style.display = matched || term==='' ? '' : 'none';

        // Highlight
        const h = card.querySelector('h5');
        const p = card.querySelector('p');
        // Reset content first to prevent tag nesting issues on backspace
        h.innerHTML = card.dataset.name.charAt(0).toUpperCase() + card.dataset.name.slice(1);
        p.innerHTML = card.dataset.desc.charAt(0).toUpperCase() + card.dataset.desc.slice(1);

        if (term !== '') {
            h.innerHTML = h.textContent.replace(new RegExp(`(${term})`, 'gi'), '<span class="highlight">$1</span>');
            p.innerHTML = p.textContent.replace(new RegExp(`(${term})`, 'gi'), '<span class="highlight">$1</span>');
        }
    });
});
</script>
</body>
</html>