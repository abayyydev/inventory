</main>
</div>
</div>

<script>
    // Initialize Icons
    lucide.createIcons();

    // SweetAlert Logic from PHP Session
    <?php if (isset($_SESSION['flash'])): ?>
        Swal.fire({
            icon: '<?php echo $_SESSION['flash']['type']; ?>',
            title: '<?php echo ucfirst($_SESSION['flash']['type']); ?>!',
            text: '<?php echo $_SESSION['flash']['message']; ?>',
            timer: 3000,
            showConfirmButton: false
        });
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    // Confirm Delete Helper
    function confirmDelete(url) {
        Swal.fire({
            title: 'Yakin hapus data?',
            text: "Data yang dihapus tidak bisa dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            cancelButtonColor: '#64748B',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        })
    }
</script>
</body>

</html>