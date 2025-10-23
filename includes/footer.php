<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <h4>Hakkımızda</h4>
                <p>Türkiye'nin güvenilir otobüs bileti satın alma platformu.</p>
            </div>
            
            <div class="footer-section">
                <h4>Hızlı Linkler</h4>
                <ul>
                    <li><a href="index.php">Ana Sayfa</a></li>
                    <li><a href="ff6364c1-cc80-4321-ba44-0845f0838797.png" target="_blank" rel="noopener noreferrer">Biz</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="my_tickets.php">Biletlerim</a></li>
                    
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>İletişim</h4>
                <p>Email: şubilet@gmail.com</p>
                <p>Tel: +90 (555) 555-5555</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2025 şubilet Projesi. Tüm hakları saklıdır.</p>
        </div>
    </div>
</footer>