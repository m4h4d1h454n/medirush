        </main>
    </div>

    <script>
        (function () {
            var menuToggle = document.getElementById('menuToggle');
            var mobileMenu = document.getElementById('mobileMenu');
            var iconOpen   = document.getElementById('menuIconOpen');
            var iconClose  = document.getElementById('menuIconClose');

            menuToggle.addEventListener('click', function () {
                mobileMenu.classList.toggle('hidden');
                iconOpen.classList.toggle('hidden');
                iconClose.classList.toggle('hidden');
            });
        })();
    </script>

    <script src="assets/idle-timeout.js"></script>
</body>
</html>
