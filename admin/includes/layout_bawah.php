    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var tombol = document.querySelector('.adm-menu-toggle');
    var menu = document.getElementById('adm-menu');
    if (tombol && menu) {
        tombol.addEventListener('click', function () {
            var buka = menu.classList.toggle('buka');
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });
    }
})();
</script>
</body>
</html>
