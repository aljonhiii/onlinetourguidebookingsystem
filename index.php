<?php

include '../classes/database.php'; 
$db = new Database();
$conn = $db->connect();


$cards = [
    ["img" => "pasonanca.jpeg", "alt" => "Pasonanca Park", "text" => "Pasonanca Park – Green spaces and playgrounds for the family."],
    ["img" => "sta_cruz island.jpg", "alt" => "Sta. Cruz Island", "text" => "Sta. Cruz Island – Famous pink sand beaches and clear waters."],
    ["img" => "merloquet.jpeg", "alt" => "Merloquet Falls", "text" => "Merloquet Falls – Hidden waterfall for a refreshing experience."],
    ["img" => "vintattt.jpeg", "alt" => "Vinta Boat Tour", "text" => "Vinta Boat Tour – Experience traditional boats along the coastline."],
    ["img" => "myhome2].jpeg", "alt" => "Zamboanga Cathedral", "text" => "Zamboanga Cathedral – Historical church in the heart of the city."],
    ["img" => "grassland_lantawan.jpeg", "alt" => "Peak View", "text" => "Peak view – A peaceful retreat with lush greenery."],
    ["img" => "whitesa.jpeg", "alt" => "White Sand Beach", "text" => "White Sand Beach – Perfect for sunbathing and beach activities."],
    ["img" => "muti.jpeg", "alt" => "Muti Zamboanga City", "text" => "Muti – A quiet coastal barangay known for its mangroves and scenic rural charm."],
    ["img" => "fort_pilar.jpeg", "alt" => "Fort Pilar", "text" => "Fort Pilar – A historical Spanish-era fortress and religious shrine."],
    ["img" => "paseo.jpeg", "alt" => "Paseo del Mar", "text" => "Paseo del Mar – A lively seaside promenade with restaurants and sunset views."],
    ["img" => "once_islas.jpg", "alt" => "Once Islas", "text" => "Once Islas – A stunning cluster of 11 islands for snorkeling and eco-adventures."],
    ["img" => "yakan weaving.webp", "alt" => "Yakan Weaving Village", "text" => "Yakan Weaving Village – Discover traditional Yakan textiles and handwoven fabrics."],
    ["img" => "zamboanga_boulevard.jpeg", "alt" => "Zamboanga City Boulevard", "text" => "Zamboanga Boulevard – A relaxing beachfront avenue ideal for walks and local food."],
    ["img" => "grassland_lantawan.jpeg", "alt" => "Grassland Zamboanga", "text" => "Grassland – A wide open green field perfect for picnics and sunset viewing."]
];

// B. STORIES DATA
$stories = [
    ["title" => "The Unique Taste of Curacha", "desc" => "The unique taste of Curacha (Spanner Crab) in Alavar sauce is an unforgettable experience.", "time" => "7 days ago", "img" => "curacha.webp"],
    ["title" => "Hermosa Festival Guide", "desc" => "Experience the vibrant colors, street dancing, and devotion of the annual Hermosa Festival.", "time" => "8 days ago", "img" => "zamboangahermosafestival.jpg"],
    ["title" => "Yakan Weaving Traditions", "desc" => "Discover the intricate geometric patterns and history behind the world-famous Yakan weaving.", "time" => "7 hours ago", "img" => "yakanweaving.jpg"]
];

// C. GUIDES LOGIC
$guides = [];
if (isset($conn)) {
    try {
        $stmt = $conn->prepare("
            SELECT u.fname, u.lname, u.profile_image, g.expertise
            FROM guides g
            JOIN users u ON g.user_id = u.id
            WHERE g.status = 'approved'
            LIMIT 9 
        ");
        $stmt->execute();
        $guides = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
} 

if (empty($guides)) {
    $guides = [
        ["fname" => "Maria", "lname" => "C.", "expertise" => "Chavacano History", "profile_image" => "guide_maria.jpg"],
        ["fname" => "Ramon", "lname" => "S.", "expertise" => "Culinary Adventures", "profile_image" => "guide_pedro.jpg"],
        ["fname" => "Fatima", "lname" => "A.", "expertise" => "Eco-Tours", "profile_image" => "guide_fatima.jpg"],
        ["fname" => "Fomna", "lname" => "C.", "expertise" => "Culture Tours", "profile_image" => "guide_ramon.jpg"]
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zamboanga City Online Tour Guide Booking</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        zamboOrange: '#f37021', 
                        zamboBlue: '#002855',   
                        zamboText: '#333333',
                        zamboGold: '#d97706',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none;  scrollbar-width: none; }
    </style>
</head>
<body class="bg-white text-zamboText font-sans">

    <header class="flex justify-between items-center py-3 px-4 md:px-8 border-b sticky top-0 bg-white/95 backdrop-blur-md z-50 shadow-sm relative">
        
        <div class="flex items-center">
            <button id="mobile-menu-btn" class="md:hidden text-zamboBlue focus:outline-none p-1">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>
            <div class="hidden md:block w-24"></div>
        </div>

        <div class="absolute left-1/2 transform -translate-x-1/2 text-center pointer-events-none">
            <div class="font-serif font-bold text-lg md:text-2xl text-zamboBlue leading-none">
                Zamboanga<br><span class="text-[10px] md:text-sm font-sans font-normal text-gray-500 tracking-widest uppercase">Local Tours</span>
            </div>
        </div>

        <div class="flex items-center gap-2 md:gap-4 ml-auto z-10">
            <a href="../log-in/login.php" class="font-medium text-gray-600 hover:text-zamboOrange text-xs md:text-base">
                Log In
            </a>
            <a href="../log-in/registration.php" class="bg-zamboOrange text-white px-3 py-1.5 md:px-6 md:py-2 rounded-full font-bold hover:bg-orange-600 transition shadow-md text-xs md:text-base whitespace-nowrap">
                Sign up
            </a>
        </div>
    </header>

    <div id="mobile-menu" class="hidden md:hidden fixed top-[60px] left-0 w-full bg-white border-b shadow-lg z-40">
        <div class="flex flex-col p-4 space-y-3 font-medium text-gray-600 text-sm">
            <a href="#" class="hover:text-zamboOrange block border-b pb-2">Home</a>
            <a href="#" class="hover:text-zamboOrange block border-b pb-2">Destinations</a>
            <a href="#" class="hover:text-zamboOrange block border-b pb-2">Guides</a>
            <a href="#" class="hover:text-zamboOrange block border-b pb-2">Stories</a>
        </div>
    </div>

    <section class="relative h-[400px] md:h-[500px] flex items-center justify-center bg-cover bg-center" 
             style="background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('hero sec.jpg');">
        <div class="text-center text-white z-10 w-full max-w-4xl px-4">
            <h1 class="font-serif text-4xl md:text-6xl font-bold mb-6 md:mb-8 leading-tight drop-shadow-lg">Experience the Heart of<br><span class="italic text-yellow-400">Asia's Latin City</span></h1>
            
            <div class="bg-white p-2 rounded-full flex items-center justify-between max-w-2xl mx-auto text-gray-700 shadow-2xl transform transition hover:scale-[1.01]">
                <div class="flex-1 flex items-center px-3 md:px-6">
                    <input type="text" id="searchInput" placeholder="Search places..." class="w-full outline-none text-sm md:text-lg placeholder-gray-400 text-gray-800 h-10 md:h-12">
                </div>
                <button onclick="filterDestinations()" class="bg-zamboOrange text-white px-4 md:px-8 py-2 md:py-3 rounded-full font-bold uppercase tracking-wider hover:bg-orange-600 transition shadow-lg text-xs md:text-base">Search</button>
            </div>
        </div>
    </section>

    <main class="max-w-screen-xl mx-auto px-4 md:px-6 py-10 md:py-16 space-y-16 md:space-y-24">

        <section id="destinations-section">
            <div class="flex justify-between items-end mb-6 md:mb-10">
                <div>
                    <h2 class="font-serif text-2xl md:text-4xl font-bold text-zamboGold mb-1 md:mb-2">Spotlight Zamboanga Destinations</h2>
                    <p class="text-gray-500 font-light text-xs md:text-base">Swipe to explore trending spots</p>
                </div>
                <div class="hidden md:flex gap-2 text-gray-400">
                    <span class="text-sm border px-3 py-1 rounded-full">←</span>
                    <span class="text-sm border px-3 py-1 rounded-full">→</span>
                </div>
            </div>
            
            <div class="flex overflow-x-auto gap-4 md:gap-6 pb-8 snap-x snap-mandatory scroll-smooth no-scrollbar">
                <?php foreach ($cards as $card): 
                    $parts = explode('–', $card['text'], 2);
                    $title = trim($parts[0]);
                    $desc = isset($parts[1]) ? trim($parts[1]) : $card['text'];
                ?>
                <div class="destination-card min-w-[280px] md:min-w-[350px] flex flex-col h-full snap-center group" 
                     data-name="<?php echo strtolower($title); ?>">
                     
                    <div class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden flex flex-col h-full hover:shadow-2xl transition-shadow duration-300">
                        <div class="relative h-48 md:h-60 overflow-hidden">
                            <img src="<?php echo $card['img']; ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" alt="<?php echo $card['alt']; ?>" onerror="this.src='https://via.placeholder.com/400x300?text=Image+Not+Found'">
                        </div>
                        <div class="p-5 md:p-6 flex flex-col flex-grow">
                            <h5 class="font-serif font-bold text-lg md:text-xl text-gray-800 mb-2 truncate"><?php echo $title; ?></h5>
                            <p class="text-gray-500 text-sm mb-4 md:mb-6 flex-grow line-clamp-2 leading-relaxed"><?php echo $desc; ?></p>
                            <div class="flex justify-between items-center pt-4 border-t border-gray-100 mt-auto gap-2 md:gap-3">
                                <a href="../log-in/login.php" class="flex-1 bg-zamboBlue text-white text-center px-4 py-2.5 rounded-full text-xs md:text-sm font-semibold hover:bg-opacity-90 transition shadow-sm">Hire a Guide</a>
                                <button class="px-6 py-2.5 border border-gray-300 text-gray-700 rounded-full text-xs md:text-sm font-semibold hover:bg-gray-50 transition">View</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div id="no-results-msg" class="hidden text-center text-gray-500 py-4 italic">No destination found matching your search.</div>
        </section>

        <section>
            <div class="text-center mb-8 md:mb-12">
                <h2 class="font-serif text-2xl md:text-4xl font-bold text-zamboGold mb-2 md:mb-3">Meet your local Zamboangueño guides</h2>
                <p class="text-gray-500 font-light max-w-2xl mx-auto text-sm md:text-base">Connect with verified locals who know the city best.</p>
            </div>

            <div class="flex overflow-x-auto gap-6 md:gap-8 pb-8 snap-x snap-mandatory scroll-smooth no-scrollbar justify-start md:justify-center px-2">
                <?php foreach ($guides as $guide): 
                    $fullName = $guide['fname'] . ' ' . $guide['lname'];
                    if (strpos($guide['profile_image'], 'guide_') === 0) {
                        $imagePath = "assets/uploads/" . $guide['profile_image'];
                    } else {
                        $filename = !empty($guide['profile_image']) ? $guide['profile_image'] : 'default.jpg';
                        $imagePath = "../log-in/uploads/" . $filename;
                    }
                ?>
                <div class="min-w-[160px] md:min-w-[220px] flex flex-col items-center snap-center group cursor-pointer transition-transform duration-300 hover:-translate-y-2">
                    <div class="w-24 h-24 md:w-32 md:h-32 rounded-full p-1 border-2 border-transparent group-hover:border-zamboGold transition mb-3">
                        <img src="<?= $imagePath ?>" 
                             class="w-full h-full rounded-full object-cover shadow-lg bg-gray-200" 
                             alt="<?= $fullName ?>"
                             onerror="this.src='https://via.placeholder.com/150/CCCCCC/808080?text=User'">
                    </div>
                    <h3 class="font-serif font-bold text-base md:text-xl text-gray-800 group-hover:text-zamboGold transition text-center px-2"><?= $fullName ?></h3>
                    <p class="text-gray-500 text-[10px] md:text-xs font-bold uppercase tracking-wider bg-gray-50 border border-gray-200 px-3 md:px-3 py-1 md:py-1 rounded-full mt-2 whitespace-nowrap"><?= $guide['expertise'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section>
            <h2 class="font-serif text-2xl md:text-4xl font-bold text-zamboGold mb-6 md:mb-10 text-center md:text-left">Stories from Zamboanga</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-10">
                <?php foreach ($stories as $story): ?>
                <div class="group cursor-pointer">
                    <div class="overflow-hidden rounded-2xl mb-3 md:mb-5 h-48 md:h-64 bg-gray-100 shadow-sm group-hover:shadow-xl transition-all duration-300">
                         <img src="<?php echo $story['img']; ?>" class="w-full h-full object-cover transition duration-700 group-hover:scale-105" onerror="this.src='https://via.placeholder.com/400x300?text=Story'">
                    </div>
                    <h3 class="font-serif font-bold text-lg md:text-2xl text-gray-800 mb-2 md:mb-3 group-hover:text-zamboGold transition"><?php echo $story['title']; ?></h3>
                    <p class="text-gray-500 text-sm md:text-base mb-3 md:mb-4 line-clamp-3 leading-relaxed"><?php echo $story['desc']; ?></p>
                    <p class="text-zamboBlue text-[10px] md:text-xs font-bold uppercase tracking-widest border-l-2 border-zamboGold pl-3"><?php echo $story['time']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <section class="relative h-80 md:h-96 bg-slate-900 bg-cover bg-center flex items-center justify-center my-10 md:my-16" 
             style="background-image: linear-gradient(rgba(0,40,85,0.85), rgba(0,40,85,0.85)), url('hero.jpg');">
        <div class="text-center text-white z-10 px-4 max-w-3xl">
            <h2 class="font-serif text-3xl md:text-5xl font-bold mb-4 md:mb-6">Share Your Zamboanga: Become a Local Guide</h2>
            <p class="text-sm md:text-lg mb-8 md:mb-10 opacity-80 font-light">Share your passion for Zamboanga. Join our network of verified locals and earn income showing tourists around.</p>
            <button class="bg-zamboOrange text-white px-8 md:px-10 py-3 md:py-4 rounded-full font-bold uppercase tracking-widest hover:bg-orange-600 transition shadow-2xl transform hover:-translate-y-1 text-xs md:text-base" onclick="window.location.href='../log-in/registration.php'">See More/Register Now as GUIDES</button>
        </div>
    </section>

    <footer class="bg-zamboBlue text-white pt-12 md:pt-20 pb-8 md:pb-10 border-t-8 border-zamboGold">
        <div class="max-w-screen-xl mx-auto px-6 grid grid-cols-1 md:grid-cols-4 gap-8 md:gap-12 mb-10 md:mb-16">
            <div>
                <h3 class="font-serif font-bold text-lg md:text-xl mb-4 md:mb-6 text-zamboGold">Popular Districts</h3>
                <ul class="space-y-2 md:space-y-3 text-gray-300 text-sm">
                    <li><a class="hover:text-white transition">Zamboanga City Proper</a></li>
                    <li><a class="hover:text-white transition">Santa Cruz Island</a></li>
                    <li><a class="hover:text-white transition">Pasonanca</a></li>
                    <li><a class="hover:text-white transition">Tetuan</a></li>
                </ul>
            </div>
             <div>
                <h3 class="font-serif font-bold text-lg md:text-xl mb-4 md:mb-6 text-zamboGold">About Us</h3>
                <ul class="space-y-2 md:space-y-3 text-gray-300 text-sm">
                    <li><a class="hover:text-white transition">Join our Team</a></li>
                    <li><a class="hover:text-white transition">Press & Media</a></li>
                    <li><a class="hover:text-white transition">Blog</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-serif font-bold text-lg md:text-xl mb-4 md:mb-6 text-zamboGold">Support</h3>
                 <ul class="space-y-2 md:space-y-3 text-gray-300 text-sm">
                    <li><a class="hover:text-white transition">Help Center</a></li>
                    <li><a class="hover:text-white transition">Safety Information</a></li>
                    <li><a class="hover:text-white transition">Cancellation Options</a></li>
                </ul>
            </div>
             <div>
                <h3 class="font-serif font-bold text-lg md:text-xl mb-4 md:mb-6 text-zamboGold">Legal</h3>
                 <ul class="space-y-2 md:space-y-3 text-gray-300 text-sm">
                    <li><a class="hover:text-white transition">Terms of Service</a></li>
                    <li><a class="hover:text-white transition">Privacy Policy</a></li>
                    <li><a class="hover:text-white transition">Sitemap</a></li>
                </ul>
            </div>
        </div>

        <div class="max-w-screen-xl mx-auto px-6 pt-8 border-t border-white/10 grid grid-cols-1 md:grid-cols-2 gap-8 items-center text-center md:text-left">
            <div>
                 <div class="font-serif font-bold text-2xl mb-2 flex items-center justify-center md:justify-start gap-3">
                    <span class="w-10 h-10 bg-zamboGold rounded-full text-white flex items-center justify-center text-lg shadow-lg">Z</span>
                    Zamboanga
                 </div>
                 <p class="text-gray-400 text-xs md:text-sm max-w-md font-light mx-auto md:mx-0">Complete travel extension for Zamboanga. Explore the city's best kept secrets with local experts.</p>
            </div>
             <div class="flex flex-col md:flex-row md:justify-end gap-6 md:gap-16">
                 <div>
                     <h4 class="font-bold mb-2 text-gray-300 uppercase tracking-wider text-xs">Contact</h4>
                     <ul class="text-gray-400 text-xs md:text-sm space-y-1">
                         <li>Zamboanga Peninsula, PH</li>
                         <li>zamboguide@gmail.com</li>
                     </ul>
                 </div>
                 <div>
                     <h4 class="font-bold mb-2 text-gray-300 uppercase tracking-wider text-xs">Call Us</h4>
                     <ul class="text-gray-400 text-xs md:text-sm space-y-1">
                         <li>(062) 991-2025</li>
                         <div class="flex justify-center md:justify-start gap-4 mt-4">
                             <a class="w-8 h-8 bg-white/10 rounded-full flex items-center justify-center hover:bg-zamboGold transition text-xs">fb</a>
                             <a class="w-8 h-8 bg-white/10 rounded-full flex items-center justify-center hover:bg-zamboGold transition text-xs">ig</a>
                             <a class="w-8 h-8 bg-white/10 rounded-full flex items-center justify-center hover:bg-zamboGold transition text-xs">tw</a>
                         </div>
                     </ul>
                 </div>
            </div>
        </div>
    </footer>

    <script>
        // 1. Mobile Menu Toggle
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        btn.addEventListener('click', () => {
            menu.classList.toggle('hidden');
        });

        // 2. Search Functionality
        function filterDestinations() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase().trim();
            const cards = document.getElementsByClassName('destination-card');
            let hasResults = false;

            // Scroll to destinations
            document.getElementById('destinations-section').scrollIntoView({ behavior: 'smooth' });

            for (let i = 0; i < cards.length; i++) {
                const cardName = cards[i].getAttribute('data-name');
                if (cardName.includes(filter)) {
                    cards[i].style.display = ""; 
                    hasResults = true;
                } else {
                    cards[i].style.display = "none"; 
                }
            }

            const noResultsMsg = document.getElementById('no-results-msg');
            if (noResultsMsg) {
                noResultsMsg.style.display = hasResults ? "none" : "block";
            }
        }

        // Allow 'Enter' key to trigger search
        document.getElementById('searchInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                filterDestinations();
            }
        });
    </script>

</body>
</html>