/**
 * School Management System - Main JavaScript
 * Utility functions and event handlers
 */

// API base URL
const API_BASE_URL = '/school_management_system1/api';

/**
 * Make API request
 */
async function apiRequest(endpoint, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            // Let the browser set Content-Type when using FormData
            'X-Requested-With': 'XMLHttpRequest'
        },
        // Ensure cookies (session) are sent to same-origin API
        credentials: 'same-origin'
    };

    // Normalize endpoint: convert '/resource/action' -> '/resource.php?action=action'
    let normalizedEndpoint = endpoint;
    try {
        const m = endpoint.match(/^\/?([a-z0-9_\-]+)\/([a-z0-9_\-]+)$/i);
        if (m) {
            normalizedEndpoint = `/${m[1]}.php?action=${encodeURIComponent(m[2])}`;
        }
    } catch (e) {
        // ignore, use original endpoint
    }

    let url = API_BASE_URL + normalizedEndpoint;

    // If GET and data provided, append as query params
    if (method === 'GET' && data && typeof data === 'object') {
        const params = new URLSearchParams(data).toString();
        url += (url.includes('?') ? '&' : '?') + params;
        // Append CSRF token to GET requests if available
        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
        if (metaCsrf) {
            const csrfVal = metaCsrf.getAttribute('content');
            if (csrfVal) {
                url += '&csrf_token=' + encodeURIComponent(csrfVal);
            }
        }
    } else if (data && method !== 'GET') {
        // If data is already a FormData, use it directly
        if (data instanceof FormData) {
            options.body = data;
        } else {
            // Convert plain object to FormData so PHP can read via $_POST
            const fd = new FormData();
            for (const key in data) {
                if (data.hasOwnProperty(key)) {
                    fd.append(key, data[key]);
                }
            }

            // Append CSRF token from meta tag if available
            const metaCsrf = document.querySelector('meta[name="csrf-token"]');
            if (metaCsrf) {
                fd.append('csrf_token', metaCsrf.getAttribute('content'));
            }

            options.body = fd;
        }
    }

    try {
        // Debug: log final URL and options to help diagnose 404s
        console.log('API Request URL:', url, 'Method:', method, options);
        const response = await fetch(url, options);

        // Read response as text first to avoid json() failing on empty body
        const text = await response.text();
        let result = null;

        if (!text || text.trim() === '') {
            // Empty response body
            if (!response.ok) {
                throw new Error(response.status + ' ' + response.statusText);
            }
            result = {};
        } else {
            // Try to parse JSON from text
            try {
                result = JSON.parse(text);
            } catch (e) {
                console.error('Non-JSON response from API:', text);
                // Include status code and a short snippet of the response in the thrown error
                const snippet = text.length > 500 ? text.slice(0, 500) + '...' : text;
                throw new Error('Unexpected server response (not JSON) - status: ' + response.status + ' - ' + snippet);
            }
        }

        if (!response.ok) {
            throw new Error(result.error || result.message || 'API request failed');
        }

        return result;
    } catch (error) {
        console.error('API Error:', error);
        showNotification('خطأ: ' + error.message, 'danger');
        throw error;
    }
}

/**
 * Show notification
 */
function showNotification(message, type = 'info', duration = 5000) {
    const alertClass = `alert alert-${type}`;
    const alertHtml = `
        <div class="${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-dismiss="alert" aria-label="Close"></button>
        </div>
    `;

    const container = document.getElementById('notification-container') || createNotificationContainer();
    const alertElement = document.createElement('div');
    alertElement.innerHTML = alertHtml;

    container.appendChild(alertElement);

    if (duration > 0) {
        setTimeout(() => {
            alertElement.remove();
        }, duration);
    }

    // Add close button handler
    const closeBtn = alertElement.querySelector('[data-dismiss="alert"]');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            alertElement.remove();
        });
    }
}

/**
 * Create notification container
 */
function createNotificationContainer() {
    const container = document.createElement('div');
    container.id = 'notification-container';
    container.style.position = 'fixed';
    container.style.top = '80px';
    container.style.right = '20px';
    container.style.zIndex = '9999';
    container.style.maxWidth = '400px';
    document.body.appendChild(container);
    return container;
}

/**
 * Format date to display format
 */
function formatDate(dateString, format = 'YYYY-MM-DD') {
    if (!dateString) return '';

    const date = new Date(dateString);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return format
        .replace('YYYY', year)
        .replace('MM', month)
        .replace('DD', day)
        .replace('HH', hours)
        .replace('mm', minutes);
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('ar-SA', {
        style: 'currency',
        currency: 'SAR'
    }).format(amount);
}

/**
 * Validate email
 */
function validateEmail(email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
}

/**
 * Validate phone number
 */
function validatePhone(phone) {
    const regex = /^[0-9\s\-\+\(\)]+$/;
    return regex.test(phone) && phone.replace(/[^0-9]/g, '').length >= 7;
}

/**
 * Show modal
 */
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        modal.style.display = 'flex';
    }
}

/**
 * Hide modal
 */
function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
    }
}

/**
 * Close modal on background click
 */
function setupModalHandlers() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === this) {
                hideModal(this.id);
            }
        });

        const closeBtn = modal.querySelector('.modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                hideModal(modal.id);
            });
        }
    });
}

/**
 * Setup form validation
 */
function setupFormValidation(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', function (e) {
        if (!form.checkValidity() === false) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add('was-validated');
    }, false);
}

/**
 * Clear form
 */
function clearForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
        form.classList.remove('was-validated');
    }
}

/**
 * Get form data as object
 */
function getFormData(formId) {
    const form = document.getElementById(formId);
    if (!form) return {};

    const formData = new FormData(form);
    const data = {};

    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }

    return data;
}

/**
 * Populate form with data
 */
function populateForm(formId, data) {
    const form = document.getElementById(formId);
    if (!form) return;

    for (let [key, value] of Object.entries(data)) {
        const field = form.elements[key];
        if (field) {
            field.value = value;
        }
    }
}

/**
 * Show loading spinner
 */
function showLoading(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.innerHTML = '<div class="spinner"></div>';
    }
}

/**
 * Hide loading spinner
 */
function hideLoading(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.innerHTML = '';
    }
}

/**
 * Confirm action
 */
function confirmAction(message = 'هل تريد تأكيد هذا الإجراء؟') {
    return confirm(message);
}

/**
 * Export table to CSV
 */
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');

    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];

        cols.forEach(col => {
            rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });

        csv.push(rowData.join(','));
    });

    downloadCSV(csv.join('\n'), filename);
}

/**
 * Download CSV file
 */
function downloadCSV(csv, filename) {
    const link = document.createElement('a');
    link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    link.download = filename;
    link.click();
}

/**
 * Print element
 */
function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const printWindow = window.open('', '', 'width=800,height=600');
    printWindow.document.write(element.innerHTML);
    printWindow.document.close();
    printWindow.print();
}

/**
 * Debounce function
 */
function debounce(func, delay) {
    let timeoutId;
    return function (...args) {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => func(...args), delay);
    };
}

/**
 * Throttle function
 */
function throttle(func, limit) {
    let inThrottle;
    return function (...args) {
        if (!inThrottle) {
            func(...args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

/**
 * Get URL parameters
 */
function getUrlParameter(name) {
    const url = new URL(window.location);
    return url.searchParams.get(name);
}

/**
 * Set URL parameter
 */
function setUrlParameter(name, value) {
    const url = new URL(window.location);
    url.searchParams.set(name, value);
    window.history.pushState({}, '', url);
}

/**
 * Initialize tooltips
 */
function initializeTooltips() {
    document.querySelectorAll('[data-tooltip]').forEach(element => {
        element.addEventListener('mouseenter', function () {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.getAttribute('data-tooltip');
            tooltip.style.position = 'absolute';
            tooltip.style.backgroundColor = '#333';
            tooltip.style.color = '#fff';
            tooltip.style.padding = '5px 10px';
            tooltip.style.borderRadius = '4px';
            tooltip.style.fontSize = '12px';
            tooltip.style.zIndex = '1000';
            tooltip.style.whiteSpace = 'nowrap';

            document.body.appendChild(tooltip);

            const rect = this.getBoundingClientRect();
            tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
            tooltip.style.right = (rect.right - tooltip.offsetWidth) + 'px';

            this.addEventListener('mouseleave', () => {
                tooltip.remove();
            }, { once: true });
        });
    });
}

/**
 * Setup sidebar toggle for mobile
 */
function setupSidebarToggle() {
    const toggleBtn = document.getElementById('sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });

        // Close sidebar when clicking outside
        document.addEventListener('click', (e) => {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    }
}

/**
 * Setup user menu button
 */
function setupUserMenu() {
    var userMenuBtn = document.getElementById('userMenuBtn');
    var userMenu = document.getElementById('user-menu');
    
    if (!userMenuBtn || !userMenu) return;
    
    userMenuBtn.onclick = function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        // Toggle display
        if (userMenu.style.display === 'block') {
            userMenu.style.display = 'none';
            userMenuBtn.classList.remove('active');
        } else {
            // Position menu below the button
            var btnRect = userMenuBtn.getBoundingClientRect();
            userMenu.style.left = (btnRect.left - 100) + 'px';
            userMenu.style.top = '75px';
            userMenu.style.display = 'block';
            userMenuBtn.classList.add('active');
            
            // Close other menus
            var allGroups = document.querySelectorAll('.nav-group');
            for (var i = 0; i < allGroups.length; i++) {
                if (allGroups[i].id !== 'user-menu') {
                    allGroups[i].style.display = 'none';
                }
            }
            
            var allBtns = document.querySelectorAll('.nav-group-btn');
            for (var j = 0; j < allBtns.length; j++) {
                if (allBtns[j].id !== 'userMenuBtn') {
                    allBtns[j].classList.remove('active');
                }
            }
        }
    };
}

/**
 * Setup navigation group buttons
 */
function setupNavGroups() {
    const navGroupBtns = document.querySelectorAll('.nav-group-btn:not(#userMenuBtn)');
    
    navGroupBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            
            const groupId = btn.getAttribute('data-group');
            const groupElement = document.getElementById(groupId + '-group');
            
            if (groupElement) {
                // Close all other groups and remove active class
                document.querySelectorAll('.nav-group').forEach(group => {
                    if (group !== groupElement) {
                        group.classList.remove('show');
                        group.style.display = 'none';
                    }
                });
                document.querySelectorAll('.nav-group-btn').forEach(b => {
                    if (b !== btn) {
                        b.classList.remove('active');
                    }
                });
                
                // Toggle current group
                const isVisible = groupElement.classList.contains('show');
                if (!isVisible) {
                    // Position dropdown below the button
                    const btnRect = btn.getBoundingClientRect();
                    groupElement.style.left = btnRect.left + 'px';
                    groupElement.style.top = '75px';
                    groupElement.classList.add('show');
                    groupElement.style.display = 'block';
                    btn.classList.add('active');
                } else {
                    groupElement.classList.remove('show');
                    groupElement.style.display = 'none';
                    btn.classList.remove('active');
                }
            }
        });
    });
    
    // Close groups when clicking outside
    document.addEventListener('click', (e) => {
        // Close if not clicking on nav-group-btn or nav-group
        if (!e.target.closest('.nav-group-btn') && !e.target.closest('.nav-group')) {
            document.querySelectorAll('.nav-group').forEach(group => {
                group.style.display = 'none';
            });
            document.querySelectorAll('.nav-group-btn').forEach(btn => {
                btn.classList.remove('active');
            });
        }
    });
}

/**
 * Initialize on document ready
 */
document.addEventListener('DOMContentLoaded', function () {
    setupModalHandlers();
    initializeTooltips();
    setupSidebarToggle();
    setupUserMenu();
    setupNavGroups();

    // Setup all forms with validation
    document.querySelectorAll('form').forEach(form => {
        setupFormValidation(form.id);
    });
});

/**
 * Logout function
 */
function logout() {
    if (confirmAction('هل تريد تسجيل الخروج؟')) {
        window.location.href = '/school_management_system1/pages/logout.php';
    }
}
