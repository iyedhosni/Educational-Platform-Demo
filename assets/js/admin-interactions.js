/**
 * Admin Panel Modern Interactions
 * Handles all interactive features for the admin panel
 */

(function() {
    'use strict';

    // ============================================
    // SIDEBAR TOGGLE
    // ============================================
    
    function initSidebarToggle() {
        const sidebar = document.getElementById('adminSidebar');
        const main = document.getElementById('adminMain');
        const overlay = document.getElementById('sidebarOverlay');
        const toggleButtons = document.querySelectorAll('.sidebar-toggle, .sidebar-toggle-mobile');
        const storageKey = 'admin_sidebar_collapsed';
        
        if (!sidebar || !main || !overlay) return;
        
        // Restore collapsed state on page load (desktop only)
        function restoreSidebarState() {
            if (window.innerWidth > 768 && sidebar && main) {
                const savedState = localStorage.getItem(storageKey);
                const isCollapsed = savedState === 'true';
                const currentlyCollapsed = sidebar.classList.contains('collapsed');
                
                // Always ensure the state matches what's saved (force application)
                if (savedState !== null) {
                    // Disable transitions during restoration
                    sidebar.classList.add('no-transition');
                    main.classList.add('no-transition');
                    
                    // Force apply the correct state
                    if (isCollapsed) {
                        sidebar.classList.add('collapsed');
                        main.classList.add('sidebar-collapsed');
                    } else {
                        sidebar.classList.remove('collapsed');
                        main.classList.remove('sidebar-collapsed');
                    }
                    
                    // Re-enable transitions after state is applied
                    setTimeout(function() {
                        sidebar.classList.remove('no-transition');
                        main.classList.remove('no-transition');
                    }, 150);
                }
            }
        }
        
        // Save collapsed state to localStorage
        function saveSidebarState() {
            if (window.innerWidth > 768) {
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem(storageKey, isCollapsed.toString());
            }
        }
        
        // On mobile, immediately remove collapsed class on page load
        function removeCollapsedOnMobile() {
            const isMobile = window.innerWidth <= 768;
            if (isMobile && sidebar) {
                sidebar.classList.remove('collapsed');
                main.classList.remove('sidebar-collapsed');
            }
        }
        
        // Remove collapsed immediately if on mobile
        removeCollapsedOnMobile();
        
        // Restore state on page load - but check if inline script already applied it
        function ensureSidebarState() {
            // On mobile, ensure collapsed is removed
            removeCollapsedOnMobile();
            
            // Wait a bit to let inline script run first
            setTimeout(function() {
                restoreSidebarState();
            }, 50);
        }
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', ensureSidebarState);
        } else {
            ensureSidebarState();
        }
        
        // Save state before page unload (as backup)
        window.addEventListener('beforeunload', saveSidebarState);
        
        // Also save on visibility change (when tab becomes hidden)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                saveSidebarState();
            }
        });
        
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const isMobile = window.innerWidth <= 768;
                
                if (isMobile) {
                    sidebar.classList.toggle('show');
                    overlay.classList.toggle('active');
                } else {
                    sidebar.classList.toggle('collapsed');
                    main.classList.toggle('sidebar-collapsed');
                    saveSidebarState(); // Save state when toggling
                }
            });
        });
        
        // Close sidebar when clicking overlay
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('active');
        });
        
        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                if (window.innerWidth <= 768) {
                    // On mobile, remove collapsed state and hide sidebar
                    sidebar.classList.remove('collapsed');
                    main.classList.remove('sidebar-collapsed');
                    sidebar.classList.remove('show');
                    overlay.classList.remove('active');
                } else {
                    // On desktop, restore saved state (without animation)
                    sidebar.classList.remove('show');
                    overlay.classList.remove('active');
                    // Temporarily disable transitions for resize restoration
                    sidebar.classList.add('no-transition');
                    if (main) main.classList.add('no-transition');
                    restoreSidebarState();
                    setTimeout(function() {
                        sidebar.classList.remove('no-transition');
                        if (main) main.classList.remove('no-transition');
                    }, 50);
                }
            }, 250);
        });
    }

    // ============================================
    // USER MENU DROPDOWN
    // ============================================
    
    function initUserMenu() {
        const userMenuToggle = document.querySelector('.user-menu-toggle');
        const userDropdown = document.getElementById('userDropdown');
        
        if (!userMenuToggle || !userDropdown) return;
        
        userMenuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.user-menu')) {
                userDropdown.classList.remove('show');
            }
        });
        
        // Close dropdown when pressing ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                userDropdown.classList.remove('show');
            }
        });
    }

    // ============================================
    // MODAL SYSTEM
    // ============================================
    
    const ModalManager = {
        currentModal: null,
        
        open: function(modalId) {
            const modal = document.getElementById(modalId);
            const backdrop = document.getElementById('modalBackdrop') || this.createBackdrop();
            
            if (!modal) return;
            
            this.currentModal = modal;
            backdrop.classList.add('show');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            // Focus first input in modal
            setTimeout(() => {
                const firstInput = modal.querySelector('input, textarea, select');
                if (firstInput) firstInput.focus();
            }, 300);
        },
        
        close: function(modalId) {
            const modal = modalId ? document.getElementById(modalId) : this.currentModal;
            const backdrop = document.getElementById('modalBackdrop');
            
            if (!modal) return;
            
            modal.classList.remove('show');
            if (backdrop) backdrop.classList.remove('show');
            document.body.style.overflow = '';
            this.currentModal = null;
        },
        
        createBackdrop: function() {
            const backdrop = document.createElement('div');
            backdrop.id = 'modalBackdrop';
            backdrop.className = 'modal-backdrop';
            backdrop.addEventListener('click', () => this.close());
            document.body.appendChild(backdrop);
            return backdrop;
        }
    };
    
    // Initialize modal close buttons
    function initModals() {
        // Close button handlers
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal-close') || 
                e.target.closest('.modal-close')) {
                const modal = e.target.closest('.modal');
                if (modal) ModalManager.close(modal.id);
            }
        });
        
        // ESC key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && ModalManager.currentModal) {
                ModalManager.close();
            }
        });
        
        // Prevent modal dialog clicks from closing modal
        document.querySelectorAll('.modal-dialog').forEach(dialog => {
            dialog.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
    }
    
    // Expose modal functions globally
    window.openModal = function(modalId) {
        ModalManager.open(modalId);
    };
    
    window.closeModal = function(modalId) {
        ModalManager.close(modalId);
    };

    // ============================================
    // TABLE INTERACTIONS
    // ============================================
    
    const TableManager = {
        init: function(tableId) {
            const table = document.getElementById(tableId);
            if (!table) return;
            
            this.initSearch(table);
            this.initSort(table);
            this.initPagination(table);
        },
        
        initSearch: function(table) {
            const searchInput = table.querySelector('.table-search-input');
            if (!searchInput) return;
            
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            searchInput.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
                
                // Update empty state
                const visibleRows = rows.filter(row => row.style.display !== 'none');
                TableManager.updateEmptyState(table, visibleRows.length === 0);
            });
        },
        
        initSort: function(table) {
            const headers = table.querySelectorAll('th.sortable');
            if (!headers.length) return;
            
            headers.forEach(header => {
                header.addEventListener('click', function() {
                    const tbody = table.querySelector('tbody');
                    const rows = Array.from(tbody.querySelectorAll('tr'));
                    const columnIndex = Array.from(header.parentNode.children).indexOf(header);
                    const currentDirection = header.dataset.sortDirection || 'asc';
                    const newDirection = currentDirection === 'asc' ? 'desc' : 'asc';
                    
                    // Remove sorted class from all headers
                    headers.forEach(h => {
                        h.classList.remove('sorted');
                        delete h.dataset.sortDirection;
                    });
                    
                    // Add sorted class to current header
                    header.classList.add('sorted');
                    header.dataset.sortDirection = newDirection;
                    
                    // Sort rows
                    rows.sort((a, b) => {
                        const aValue = a.children[columnIndex].textContent.trim();
                        const bValue = b.children[columnIndex].textContent.trim();
                        
                        // Try to parse as numbers
                        const aNum = parseFloat(aValue.replace(/[^0-9.-]+/g, ''));
                        const bNum = parseFloat(bValue.replace(/[^0-9.-]+/g, ''));
                        
                        if (!isNaN(aNum) && !isNaN(bNum)) {
                            return newDirection === 'asc' ? aNum - bNum : bNum - aNum;
                        }
                        
                        // String comparison
                        return newDirection === 'asc' 
                            ? aValue.localeCompare(bValue)
                            : bValue.localeCompare(aValue);
                    });
                    
                    // Re-append sorted rows
                    rows.forEach(row => tbody.appendChild(row));
                });
            });
        },
        
        initPagination: function(table) {
            const paginationContainer = table.querySelector('.table-pagination');
            if (!paginationContainer) return;
            
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const perPage = parseInt(table.dataset.perPage) || 10;
            let currentPage = 1;
            const totalPages = Math.ceil(rows.length / perPage);
            
            function showPage(page) {
                const start = (page - 1) * perPage;
                const end = start + perPage;
                
                rows.forEach((row, index) => {
                    row.style.display = (index >= start && index < end) ? '' : 'none';
                });
                
                updatePaginationControls();
            }
            
            function updatePaginationControls() {
                const info = paginationContainer.querySelector('.pagination-info');
                const start = (currentPage - 1) * perPage + 1;
                const end = Math.min(currentPage * perPage, rows.length);
                
                if (info) {
                    info.textContent = `Showing ${start} to ${end} of ${rows.length} entries`;
                }
                
                // Update button states
                const prevBtn = paginationContainer.querySelector('[data-page="prev"]');
                const nextBtn = paginationContainer.querySelector('[data-page="next"]');
                
                if (prevBtn) prevBtn.disabled = currentPage === 1;
                if (nextBtn) nextBtn.disabled = currentPage === totalPages;
            }
            
            // Initialize pagination controls
            paginationContainer.addEventListener('click', function(e) {
                const btn = e.target.closest('.pagination-btn');
                if (!btn) return;
                
                const page = btn.dataset.page;
                
                if (page === 'prev' && currentPage > 1) {
                    currentPage--;
                } else if (page === 'next' && currentPage < totalPages) {
                    currentPage++;
                } else if (!isNaN(page)) {
                    currentPage = parseInt(page);
                }
                
                showPage(currentPage);
            });
            
            showPage(currentPage);
        },
        
        updateEmptyState: function(table, isEmpty) {
            let emptyRow = table.querySelector('.empty-state-row');
            
            if (isEmpty) {
                if (!emptyRow) {
                    const tbody = table.querySelector('tbody');
                    const colCount = table.querySelectorAll('thead th').length;
                    emptyRow = document.createElement('tr');
                    emptyRow.className = 'empty-state-row';
                    emptyRow.innerHTML = `
                        <td colspan="${colCount}" class="text-center" style="padding: 3rem;">
                            <div class="text-muted">
                                <div style="font-size: 3rem; margin-bottom: 1rem;">🔍</div>
                                <h4>No results found</h4>
                                <p>Try adjusting your search or filter criteria</p>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(emptyRow);
                }
            } else if (emptyRow) {
                emptyRow.remove();
            }
        }
    };
    
    // Expose table manager globally
    window.TableManager = TableManager;

    // ============================================
    // FORM ENHANCEMENTS
    // ============================================
    
    function initFormEnhancements() {
        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert:not(.alert-permanent)').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });
        
        // Alert close buttons
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('alert-close') ||
                e.target.closest('.alert-close')) {
                const alert = e.target.closest('.alert');
                if (alert) {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }
            }
        });
        
        // Form validation state
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                } else if (this.value.trim()) {
                    this.classList.add('is-valid');
                    this.classList.remove('is-invalid');
                }
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid') && this.value.trim()) {
                    this.classList.remove('is-invalid');
                }
            });
        });
    }

    // ============================================
    // LOADING STATES
    // ============================================
    
    window.showLoading = function(button) {
        if (!button) return;
        
        const originalContent = button.innerHTML;
        button.dataset.originalContent = originalContent;
        button.innerHTML = '<span class="spinner"></span> Loading...';
        button.disabled = true;
    };
    
    window.hideLoading = function(button) {
        if (!button) return;
        
        const originalContent = button.dataset.originalContent;
        if (originalContent) {
            button.innerHTML = originalContent;
            delete button.dataset.originalContent;
        }
        button.disabled = false;
    };

    // ============================================
    // TOAST NOTIFICATIONS
    // ============================================
    
    window.showToast = function(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `alert alert-${type} slide-in-up`;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            max-width: 500px;
            box-shadow: var(--shadow-xl);
        `;
        
        const icon = {
            success: '✓',
            danger: '✕',
            warning: '⚠',
            info: 'ℹ'
        }[type] || 'ℹ';
        
        toast.innerHTML = `
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.25rem;">${icon}</span>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    };

    // ============================================
    // CONFIRM DIALOG
    // ============================================
    
    window.confirmDialog = function(message, callback) {
        if (confirm(message)) {
            callback();
        }
    };

    // ============================================
    // UTILITY FUNCTIONS
    // ============================================
    
    // Debounce function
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
    
    // Throttle function
    function throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    // ============================================
    // INITIALIZE ALL
    // ============================================
    
    function init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
            return;
        }
        
        initSidebarToggle();
        initUserMenu();
        initModals();
        initFormEnhancements();
        
        // Auto-initialize tables with data-table attribute
        document.querySelectorAll('[data-table]').forEach(table => {
            TableManager.init(table.id);
        });
        
        console.log('Admin Panel Interactions Initialized');
    }
    
    // Start initialization
    init();

})();









