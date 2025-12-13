<?php
/**
 * Common Footer for User Side
 * 
 * Includes footer content, scripts, and closing tags
 */

// Ensure constants are defined
if (!defined('USER_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}
?>
    </main>
    <!-- End Main Content -->
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-top">
            <div class="container">
                <div class="footer-grid">
                    <!-- About Section -->
                    <div class="footer-section">
                        <h3 class="footer-title">
                            <img src="<?php echo BASE_URL; ?>../admin/assets/images/logo.svg" alt="<?php echo SITE_NAME; ?>" height="30">
                            <?php echo SITE_NAME; ?>
                        </h3>
                        <p class="footer-text">
                            <?php echo SITE_TAGLINE; ?>. Experience luxury accommodation with world-class amenities and exceptional service.
                        </p>
                        <div class="social-links">
                            <a href="<?php echo FACEBOOK_URL; ?>" target="_blank" class="social-link">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="<?php echo TWITTER_URL; ?>" target="_blank" class="social-link">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="<?php echo INSTAGRAM_URL; ?>" target="_blank" class="social-link">
                                <i class="fab fa-instagram"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div class="footer-section">
                        <h4 class="footer-heading">Quick Links</h4>
                        <ul class="footer-links">
                            <li><a href="<?php echo BASE_URL; ?>">Home</a></li>
                            <li><a href="<?php echo BASE_URL; ?>rooms/">Our Rooms</a></li>
                            <li><a href="<?php echo BASE_URL; ?>pages/facilities.php">Facilities</a></li>
                            <li><a href="<?php echo BASE_URL; ?>pages/about.php">About Us</a></li>
                            <li><a href="<?php echo BASE_URL; ?>pages/contact.php">Contact</a></li>
                        </ul>
                    </div>
                    
                    <!-- Guest Services -->
                    <div class="footer-section">
                        <h4 class="footer-heading">Guest Services</h4>
                        <ul class="footer-links">
                            <li><a href="<?php echo BASE_URL; ?>booking/check-availability.php">Check Availability</a></li>
                            <li><a href="<?php echo BASE_URL; ?>account/reservations.php">My Reservations</a></li>
                            <li><a href="<?php echo BASE_URL; ?>pages/policies.php">Hotel Policies</a></li>
                            <li><a href="<?php echo BASE_URL; ?>pages/faq.php">FAQs</a></li>
                            <li><a href="<?php echo BASE_URL; ?>auth/register.php">Create Account</a></li>
                        </ul>
                    </div>
                    
                    <!-- Contact Info -->
                    <div class="footer-section">
                        <h4 class="footer-heading">Contact Us</h4>
                        <div class="contact-info">
                            <p>
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo SITE_ADDRESS; ?>
                            </p>
                            <p>
                                <i class="fas fa-phone"></i>
                                <a href="tel:<?php echo str_replace([' ', '-', '(', ')'], '', SITE_PHONE); ?>">
                                    <?php echo SITE_PHONE; ?>
                                </a>
                            </p>
                            <p>
                                <i class="fas fa-envelope"></i>
                                <a href="mailto:<?php echo SITE_EMAIL; ?>">
                                    <?php echo SITE_EMAIL; ?>
                                </a>
                            </p>
                            <p>
                                <i class="fas fa-clock"></i>
                                24/7 Guest Services
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="container">
                <div class="footer-bottom-content">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                    <div class="footer-bottom-links">
                        <a href="<?php echo BASE_URL; ?>pages/privacy.php">Privacy Policy</a>
                        <a href="<?php echo BASE_URL; ?>pages/terms.php">Terms & Conditions</a>
                        <a href="<?php echo BASE_URL; ?>pages/sitemap.php">Sitemap</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTop">
        <i class="fas fa-chevron-up"></i>
    </button>
    
    <!-- jQuery (optional, but useful) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Main JavaScript -->
    <script src="<?php echo JS_URL; ?>main.js"></script>
    
    <!-- Page Specific JS -->
    <?php if (isset($page_js) && is_array($page_js)): ?>
        <?php foreach ($page_js as $js): ?>
            <script src="<?php echo JS_URL . $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Additional Scripts -->
    <?php if (isset($additional_scripts)) echo $additional_scripts; ?>
    
    <!-- Success/Error Messages Toast -->
    <?php if (isset($_SESSION['success_message']) || isset($_SESSION['error_message'])): ?>
    <div class="toast-container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="toast toast-success show">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="toast toast-error show">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['error_message']); ?></span>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    </div>
    
    <script>
        // Auto-hide toast messages
        setTimeout(function() {
            document.querySelectorAll('.toast').forEach(function(toast) {
                toast.classList.remove('show');
            });
        }, 5000);
    </script>
    <?php endif; ?>
</body>
</html>