        </div>
    </div>
    
    <!-- Modals -->
    <div id="confirmModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div class="modal-dialog" style="background: white; border-radius: var(--radius-lg); max-width: 400px; width: 90%; margin: 0 auto;">
            <div class="modal-header" style="padding: var(--spacing-6); border-bottom: 1px solid var(--gray-200);">
                <h5 class="modal-title">Confirm Action</h5>
                <button type="button" class="modal-close btn btn-sm" style="background: none; border: none; font-size: 1.5rem; color: var(--gray-500);">&times;</button>
            </div>
            <div class="modal-body" style="padding: var(--spacing-6);">
                <p id="confirmMessage">Are you sure you want to perform this action?</p>
            </div>
            <div class="modal-footer" style="padding: var(--spacing-6); border-top: 1px solid var(--gray-200); display: flex; gap: var(--spacing-3); justify-content: flex-end;">
                <button type="button" class="btn btn-secondary modal-close">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmAction">Confirm</button>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Dropdown functionality
        document.querySelectorAll('[data-toggle="dropdown"]').forEach(trigger => {
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Close other dropdowns
                document.querySelectorAll('.dropdown-menu').forEach(menu => {
                    if (menu !== this.nextElementSibling) {
                        menu.style.display = 'none';
                    }
                });
                
                // Toggle current dropdown
                const menu = this.nextElementSibling;
                if (menu && menu.classList.contains('dropdown-menu')) {
                    menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
                    menu.style.position = 'absolute';
                    menu.style.top = '100%';
                    menu.style.right = '0';
                    menu.style.background = 'white';
                    menu.style.border = '1px solid var(--gray-200)';
                    menu.style.borderRadius = 'var(--radius-md)';
                    menu.style.boxShadow = 'var(--shadow-lg)';
                    menu.style.minWidth = '200px';
                    menu.style.zIndex = '1000';
                }
            });
        });
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.style.display = 'none';
            });
        });
        
        // Style dropdown items
        document.querySelectorAll('.dropdown-item').forEach(item => {
            item.style.display = 'block';
            item.style.padding = 'var(--spacing-3) var(--spacing-4)';
            item.style.color = 'var(--gray-700)';
            item.style.textDecoration = 'none';
            item.style.borderBottom = '1px solid var(--gray-100)';
            
            item.addEventListener('mouseenter', function() {
                this.style.background = 'var(--gray-50)';
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.background = 'transparent';
            });
        });
        
        // Style dropdown dividers
        document.querySelectorAll('.dropdown-divider').forEach(divider => {
            divider.style.height = '1px';
            divider.style.background = 'var(--gray-200)';
            divider.style.margin = 'var(--spacing-2) 0';
        });
        
        // Confirmation modal functionality
        function showConfirmModal(message, callback) {
            document.getElementById('confirmMessage').textContent = message;
            document.getElementById('confirmModal').style.display = 'flex';
            
            document.getElementById('confirmAction').onclick = function() {
                callback();
                document.getElementById('confirmModal').style.display = 'none';
            };
        }
        
        // Handle confirmation dialogs
        document.querySelectorAll('[data-confirm]').forEach(element => {
            element.addEventListener('click', function(e) {
                e.preventDefault();
                const message = this.getAttribute('data-confirm');
                const href = this.getAttribute('href');
                
                showConfirmModal(message, function() {
                    window.location.href = href;
                });
            });
        });
        
        // Auto-hide alerts
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
    
    <?php if (isset($additionalJS)): ?>
        <?php echo $additionalJS; ?>
    <?php endif; ?>
</body>
</html>

