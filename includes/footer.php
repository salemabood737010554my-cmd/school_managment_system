<?php
/**
 * School Management System - Footer Template
 */
?>
    </main>

    <!-- Footer -->
    <footer style="background-color: #f8f9fa; border-top: 1px solid #dee2e6; padding: 2rem; text-align: center; color: #6c757d; margin-top: 3rem;">
        <div class="container">
            <p>&copy; 2024 نظام إدارة المدرسة. جميع الحقوق محفوظة.</p>
            <p style="font-size: 0.875rem;">تم التطوير بواسطة فريق التطوير | النسخة 1.0</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="/school_management_system1/assets/js/main.js"></script>
    
    <!-- Dropdown Menu Handler -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const userDropdown = document.getElementById('userDropdown');
            const userDropdownMenu = document.getElementById('userDropdownMenu');

            if (userDropdown && userDropdownMenu) {
                userDropdown.addEventListener('click', function(e) {
                    e.preventDefault();
                    userDropdownMenu.style.display = userDropdownMenu.style.display === 'block' ? 'none' : 'block';
                });

                document.addEventListener('click', function(e) {
                    if (!userDropdown.contains(e.target) && !userDropdownMenu.contains(e.target)) {
                        userDropdownMenu.style.display = 'none';
                    }
                });
            }
        });
    </script>

    <style>
        .dropdown-menu {
            display: none;
            position: absolute;
            background-color: white;
            min-width: 200px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            padding: 12px 16px;
            z-index: 1;
            border-radius: 4px;
            top: 100%;
            right: 0;
        }

        .dropdown-item {
            color: #333;
            padding: 8px 0;
            text-decoration: none;
            display: block;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            color: #0066cc;
            text-decoration: none;
            padding-right: 5px;
        }

        .dropdown-item.text-danger {
            color: #dc3545;
        }

        .dropdown-item.text-danger:hover {
            color: #c82333;
        }

        .dropdown-divider {
            margin: 8px 0;
            border: none;
            border-top: 1px solid #dee2e6;
        }
    </style>
</body>
</html>
