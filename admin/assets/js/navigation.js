/**
 * Navigation JavaScript
 * Handles sidebar collapse/expand and menu interactions
 */

(function() {
    'use strict';
    
    // DOM Elements
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const menuSearch = document.getElementById('menuSearch');
    const mainContent = document.querySelector('.main-content');
    
    // Navigation state management
    const navState = {
        isCollapsed: localStorage.getItem('sidebarCollapsed') === 'true',
        openMenus: JSON.parse(localStorage.getItem('openMenus') || '{}'),
        isMobile: window.innerWidth <= 768
    };
    
    /**
     * Initialize navigation
     */
    function init() {
        // Apply saved states
        if (navState.isCollapsed && !navState.isMobile) {
            sidebar.classList.add('collapsed');
            sidebar.classList.add('manual-collapse'); // Prevent hover expand
            mainContent.classList.add('expanded');
            updateCollapseButton(true);
        }
        
        // Setup event listeners
        setupEventListeners();
        
        // Initialize collapsible menus
        initializeCollapsibleMenus();
        
        // Handle responsive
        handleResponsive();
    }
    
    /**
     * Setup all event listeners
     */
    function setupEventListeners() {
        // Sidebar toggle (mobile)
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', toggleMobileSidebar);
        }
        
        // Sidebar collapse button
        if (sidebarCollapseBtn) {
            sidebarCollapseBtn.addEventListener('click', toggleSidebarCollapse);
        }
        
        // Overlay click (mobile)
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeMobileSidebar);
        }
        
        // Menu search
        if (menuSearch) {
            menuSearch.addEventListener('input', filterMenuItems);
        }
        
        // Window resize
        window.addEventListener('resize', debounce(handleResponsive, 250));
        
        // Handle dropdown toggles
        document.querySelectorAll('.has-dropdown').forEach(link => {
            link.addEventListener('click', handleDropdownClick);
        });
        
        // Prevent navigation when clicking on active parent menu
        document.querySelectorAll('.nav-link').forEach(link => {
            if (link.classList.contains('has-dropdown')) {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                });
            }
        });
    }
    
    /**
     * Initialize collapsible menus based on saved state
     */
    function initializeCollapsibleMenus() {
        Object.keys(navState.openMenus).forEach(menuId => {
            if (navState.openMenus[menuId]) {
                const menu = document.getElementById(menuId);
                const toggle = document.querySelector(`[href="#${menuId}"]`);
                
                if (menu && toggle) {
                    menu.classList.add('show');
                    toggle.classList.remove('collapsed');
                    toggle.setAttribute('aria-expanded', 'true');
                }
            }
        });
    }
    
    /**
     * Handle dropdown menu clicks
     */
    function handleDropdownClick(e) {
        e.preventDefault();
        
        const toggle = e.currentTarget;
        const targetId = toggle.getAttribute('href').substring(1);
        const target = document.getElementById(targetId);
        
        if (!target) return;
        
        // Toggle the menu
        const isOpen = target.classList.contains('show');
        
        if (isOpen) {
            // Close menu
            target.classList.remove('show');
            toggle.classList.add('collapsed');
            toggle.setAttribute('aria-expanded', 'false');
            navState.openMenus[targetId] = false;
        } else {
            // Open menu
            target.classList.add('show');
            toggle.classList.remove('collapsed');
            toggle.setAttribute('aria-expanded', 'true');
            navState.openMenus[targetId] = true;
        }
        
        // Rotate arrow
        const arrow = toggle.querySelector('.nav-arrow i');
        if (arrow) {
            arrow.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
        }
        
        // Save state
        localStorage.setItem('openMenus', JSON.stringify(navState.openMenus));
    }
    
    /**
     * Toggle sidebar collapse/expand
     */
    function toggleSidebarCollapse() {
        navState.isCollapsed = !navState.isCollapsed;
        
        if (navState.isCollapsed) {
            sidebar.classList.add('collapsed');
            sidebar.classList.add('manual-collapse'); // Prevent hover expand
            mainContent.classList.add('expanded');
        } else {
            sidebar.classList.remove('collapsed');
            sidebar.classList.remove('manual-collapse');
            mainContent.classList.remove('expanded');
        }
        
        updateCollapseButton(navState.isCollapsed);
        localStorage.setItem('sidebarCollapsed', navState.isCollapsed);
        
        // Close all menus when collapsing
        if (navState.isCollapsed) {
            closeAllMenus();
        }
    }
    
    /**
     * Update collapse button icon
     */
    function updateCollapseButton(isCollapsed) {
        const icon = sidebarCollapseBtn.querySelector('i');
        if (icon) {
            icon.className = isCollapsed ? 'fas fa-angle-double-right' : 'fas fa-angle-double-left';
        }
    }
    
    /**
     * Toggle mobile sidebar
     */
    function toggleMobileSidebar() {
        sidebar.classList.toggle('mobile-open');
        sidebarOverlay.classList.toggle('active');
        document.body.classList.toggle('sidebar-open');
    }
    
    /**
     * Close mobile sidebar
     */
    function closeMobileSidebar() {
        sidebar.classList.remove('mobile-open');
        sidebarOverlay.classList.remove('active');
        document.body.classList.remove('sidebar-open');
    }
    
    /**
     * Close all dropdown menus
     */
    function closeAllMenus() {
        document.querySelectorAll('.collapse.show').forEach(menu => {
            menu.classList.remove('show');
            const menuId = menu.id;
            const toggle = document.querySelector(`[href="#${menuId}"]`);
            
            if (toggle) {
                toggle.classList.add('collapsed');
                toggle.setAttribute('aria-expanded', 'false');
            }
            
            navState.openMenus[menuId] = false;
        });
        
        localStorage.setItem('openMenus', JSON.stringify(navState.openMenus));
    }
    
    /**
     * Filter menu items based on search
     */
    function filterMenuItems(e) {
        const searchTerm = e.target.value.toLowerCase();
        const menuItems = document.querySelectorAll('.nav-item');
        
        menuItems.forEach(item => {
            const text = item.textContent.toLowerCase();
            const match = text.includes(searchTerm);
            
            item.style.display = match ? '' : 'none';
            
            // If child matches, show parent
            if (match && item.classList.contains('nav-child-item')) {
                const parent = item.closest('.nav-item');
                if (parent) {
                    parent.style.display = '';
                    
                    // Expand parent if searching
                    if (searchTerm.length > 0) {
                        const parentCollapse = parent.querySelector('.collapse');
                        if (parentCollapse && !parentCollapse.classList.contains('show')) {
                            const toggle = parent.querySelector('.has-dropdown');
                            if (toggle) {
                                toggle.click();
                            }
                        }
                    }
                }
            }
        });
        
        // Show all items if search is empty
        if (searchTerm.length === 0) {
            menuItems.forEach(item => {
                item.style.display = '';
            });
        }
    }
    
    /**
     * Handle responsive behavior
     */
    function handleResponsive() {
        const wasMobile = navState.isMobile;
        navState.isMobile = window.innerWidth <= 768;
        
        if (navState.isMobile !== wasMobile) {
            if (navState.isMobile) {
                // Switching to mobile
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
                closeMobileSidebar();
            } else {
                // Switching to desktop
                sidebar.classList.remove('mobile-open');
                sidebarOverlay.classList.remove('active');
                document.body.classList.remove('sidebar-open');
                
                // Restore collapse state
                if (navState.isCollapsed) {
                    sidebar.classList.add('collapsed');
                    sidebar.classList.add('manual-collapse'); // Prevent hover expand
                    mainContent.classList.add('expanded');
                }
            }
        }
    }
    
    /**
     * Debounce function for performance
     */
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    /**
     * Add hover effect for collapsed sidebar (only when not manually collapsed)
     */
    if (sidebar) {
        sidebar.addEventListener('mouseenter', function() {
            if (this.classList.contains('collapsed') && !this.classList.contains('manual-collapse') && !navState.isMobile) {
                this.classList.add('hover-expand');
            }
        });
        
        sidebar.addEventListener('mouseleave', function() {
            if (this.classList.contains('collapsed') && !navState.isMobile) {
                this.classList.remove('hover-expand');
            }
        });
    }
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
})();