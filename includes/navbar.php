<nav class="navbar">
    <div class="nav-container">
        <div class="nav-logo">
            <a href="index.php">şubilet</a>
        </div>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="index.php" class="nav-link">Ana Sayfa</a>
            </li>
            
           <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_role'] === 'user' || $_SESSION['user_role'] === 'company'): ?>
                    <li class="nav-item">
                        <a href="my_tickets.php" class="nav-link">Biletlerim</a>
                    </li>
                <?php endif; ?>
                
                <?php if ($_SESSION['user_role'] === 'company'): ?>
                    <li class="nav-item">
                        <a href="company_admin.php" class="nav-link">Firma Yönetimi</a>
                    </li>
                <?php endif; ?>
                
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a href="admin_panel.php" class="nav-link">Admin Paneli</a>
                    </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <span class="nav-link user-name">
                        <?php echo htmlspecialchars($_SESSION['user_full_name']); ?>
                    </span>
                </li>

                <li class="nav-item">
                    <a href="logout.php" class="nav-link btn btn-danger">Çıkış</a>
                </li>
            <?php else: ?>
                <li class="nav-item">
                    <a href="login.php" class="nav-link">Giriş Yap</a>
                </li>
                <li class="nav-item">
                    <a href="register.php" class="nav-link btn btn-secondary">Kayıt Ol</a>
                </li>
            <?php endif; ?>
        </ul>
        
        <div class="hamburger">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </div>
    </div>
</nav>

<!-- Background Video -->
<video id="background-video" autoplay muted loop>
    <source src="otobus.mp4" type="video/mp4">
</video>

<!-- Video Overlay -->
<div class="video-overlay"></div>

<!-- Sound Control -->
<div class="sound-control" id="soundControl" onclick="toggleSound()">
    <svg id="soundIcon" viewBox="0 0 24 24">
        <path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/>
    </svg>
</div>

<script>


// ses kontrolu yaptim
function toggleSound() {
    const video = document.getElementById('background-video');
    const soundControl = document.getElementById('soundControl');
    const soundIcon = document.getElementById('soundIcon');
    
    if (video.muted) {
        video.muted = false;
        soundControl.classList.remove('muted');
        soundIcon.innerHTML = '<path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/>';
    } else {
        video.muted = true;
        soundControl.classList.add('muted');
        soundIcon.innerHTML = '<path d="M16.5 12c0-1.77-1.02-3.29-2.5-4.03v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51C20.63 14.91 21 13.5 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3L3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06c1.38-.31 2.63-.95 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4L9.91 6.09 12 8.18V4z"/>';
    }
}

// tarih input 
function centerDateInputs() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        input.style.textAlign = 'center';
        input.style.padding = '0';
        input.style.lineHeight = '1';
        input.style.verticalAlign = 'middle';
    });
}

// sayfa yuklenince calisiyor
document.addEventListener('DOMContentLoaded', centerDateInputs);
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(centerDateInputs, 100);
    setTimeout(centerDateInputs, 500);
});
</script>

<div class="breadcrumb">
    <div class="container">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        $pages = [
            'index.php' => 'Ana Sayfa',
            'login.php' => 'Giriş',
            'register.php' => 'Kayıt',
            'search_trips.php' => 'Sefer Arama',
            'trip_details.php' => 'Sefer Detayları',
            'buy_ticket.php' => 'Bilet Satın Alma',
            'my_tickets.php' => 'Biletlerim',
            'company_admin.php' => 'Firma Yönetimi',
            'admin_panel.php' => 'Admin Paneli'
        ];
        
        if (isset($pages[$current_page])) {
            echo '› ' . $pages[$current_page];
        }
        ?>
    </div>
</div>