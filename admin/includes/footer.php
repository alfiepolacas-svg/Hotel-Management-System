<?php
/**
 * Common Footer
 * 
 * This file contains the HTML footer and closing tags
 * Include this at the bottom of every page
 */

// Ensure constants are defined
if (!defined('ADMIN_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}
?>
        <!-- Page Content Ends Here -->
    </main>
    
    <!-- Logout Confirmation Modal -->
    <div class="modal-overlay" id="logoutModal" style="display: none;">
        <div class="modal-container">
            <div class="modal-header">
                <h3><i class="fas fa-sign-out-alt"></i> Confirm Logout</h3>
            </div>
            <div class="modal-body">
                <div class="logout-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <p>Are you sure you want to logout?</p>
                <p class="logout-subtitle">You will be redirected to the login page and any unsaved changes may be lost.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="hideLogoutModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" onclick="confirmLogout()">
                    <i class="fas fa-sign-out-alt"></i> Yes, Logout
                </button>
            </div>
        </div>
    </div>
    
    <!-- Navigation JavaScript -->
    <script src="<?php echo ASSETS_URL; ?>js/navigation.js"></script>
    
    <!-- Common JavaScript -->
    <?php if (isset($page_js)): ?>
        <?php foreach ($page_js as $js): ?>
            <script src="<?php echo ASSETS_URL; ?>js/<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Modal Styles -->
    <style>
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.show {
            opacity: 1;
        }

        .modal-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            max-width: 450px;
            width: 90%;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }

        .modal-overlay.show .modal-container {
            transform: scale(1);
        }

        .modal-header {
            padding: 24px 24px 0;
            text-align: center;
        }

        .modal-header h3 {
            margin: 0;
            color: var(--gray-900);
            font-size: 20px;
            font-weight: 600;
        }

        .modal-header i {
            color: var(--danger);
            margin-right: 8px;
        }

        .modal-body {
            padding: 24px;
            text-align: center;
        }

        .logout-icon {
            margin-bottom: 16px;
        }

        .logout-icon i {
            font-size: 48px;
            color: var(--warning);
            opacity: 0.8;
        }

        .modal-body p {
            margin: 0 0 8px;
            color: var(--gray-700);
            font-size: 16px;
            line-height: 1.5;
        }

        .logout-subtitle {
            font-size: 14px !important;
            color: var(--gray-500) !important;
        }

        .modal-footer {
            padding: 0 24px 24px;
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .modal-footer .btn {
            flex: 1;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--gray-300);
            color: var(--gray-700);
        }

        .btn-outline:hover {
            background: var(--gray-50);
            border-color: var(--gray-400);
        }

        .btn-danger {
            background: var(--danger);
            border: 2px solid var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
            border-color: #dc2626;
            transform: translateY(-1px);
        }

        /* Animation for loading state */
        .btn-loading {
            pointer-events: none;
            opacity: 0.7;
            position: relative;
        }

        .btn-loading::after {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            margin: auto;
            border: 2px solid currentColor;
            border-radius: 50%;
            border-top-color: transparent;
            animation: button-loading-spinner 1s ease infinite;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        @keyframes button-loading-spinner {
            from { transform: translate(-50%, -50%) rotate(0turn); }
            to { transform: translate(-50%, -50%) rotate(1turn); }
        }
    </style>

    <!-- Modal & Utility Scripts -->
    <script>
        // Logout Modal Functions
        function showLogoutModal() {
            const modal = document.getElementById('logoutModal');
            modal.style.display = 'flex';
            setTimeout(() => modal.classList.add('show'), 10);
            
            // Focus trap
            modal.querySelector('.btn-danger').focus();
        }

        function hideLogoutModal() {
            const modal = document.getElementById('logoutModal');
            modal.classList.remove('show');
            setTimeout(() => modal.style.display = 'none', 300);
        }

        function confirmLogout() {
            const logoutBtn = document.querySelector('.modal-footer .btn-danger');
            const cancelBtn = document.querySelector('.modal-footer .btn-outline');
            
            // Only apply loading to logout button, disable cancel
            logoutBtn.classList.add('btn-loading');
            logoutBtn.innerHTML = '';
            cancelBtn.disabled = true;
            cancelBtn.style.opacity = '0.5';
            
            // Redirect to logout after brief delay for UX
            setTimeout(() => {
                window.location.href = '<?php echo AUTH_URL; ?>logout.php';
            }, 800);
        }

        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideLogoutModal();
            }
        });

        // Close modal on backdrop click
        document.addEventListener('click', function(e) {
            if (e.target && e.target.id === 'logoutModal') {
                hideLogoutModal();
            }
        });

        // Auto-hide success/error messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const messages = document.querySelectorAll('.success, .error');
                messages.forEach(function(msg) {
                    msg.style.transition = 'opacity 0.5s ease-out';
                    msg.style.opacity = '0';
                    setTimeout(function() {
                        msg.style.display = 'none';
                    }, 500);
                });
            }, 5000);
        });
    </script>
    
    <!-- Additional Footer Scripts -->
    <?php if (isset($additional_scripts)): ?>
        <?php echo $additional_scripts; ?>
    <?php endif; ?>
</body>
</html>