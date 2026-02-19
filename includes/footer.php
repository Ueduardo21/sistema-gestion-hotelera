        </main>
        
        <!-- Footer -->
        <footer class="app-footer">
            <div class="footer-content">
                <p>&copy; <?php echo date('Y'); ?> Hostal Fioris. Todos los derechos reservados.</p>
                <p class="footer-version">Versión 1.0.0</p>
            </div>
        </footer>
    </div>

    <!-- Scripts adicionales -->
    <script>
        // Función para toggle del menú "Más" en móvil
        function toggleMoreMenu() {
            const moreMenu = document.getElementById('moreMenu');
            moreMenu.classList.toggle('active');
            
            // Cerrar al hacer clic fuera
            if (moreMenu.classList.contains('active')) {
                document.addEventListener('click', function closeMenu(e) {
                    if (!e.target.closest('.more-menu') && !e.target.closest('#moreMenu')) {
                        moreMenu.classList.remove('active');
                        document.removeEventListener('click', closeMenu);
                    }
                });
            }
        }
        
        // Cerrar sidebar al cambiar de módulo en móvil
        document.querySelectorAll('.sidebar a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    document.getElementById('sidebar').classList.remove('active');
                    document.querySelector('.menu-toggle i').classList.remove('fa-times');
                    document.querySelector('.menu-toggle i').classList.add('fa-bars');
                }
            });
        });
        
        // Mostrar/ocultar dropdown de usuario
        document.querySelector('.user-info').addEventListener('click', function(e) {
            if (!e.target.closest('.user-dropdown')) {
                this.classList.toggle('active');
            }
        });
        
        // Cerrar dropdown al hacer clic fuera
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.user-info')) {
                document.querySelector('.user-info').classList.remove('active');
            }
        });
    </script>
</body>
</html>