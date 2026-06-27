<?php
// customer/footer.php
// Penutup layout customer dashboard bersama
?>
    </div> <!-- Close .main-content -->
</div> <!-- Close .dashboard-wrapper -->

<!-- jQuery CDN -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<!-- Custom JS -->
<script src="../assets/js/main.js"></script>

<!-- SweetAlert session alert handler -->
<?php if(isset($_SESSION['swal_success'])): ?>
<script>
    Swal.fire({
        title: 'Berhasil!',
        text: '<?= $_SESSION['swal_success']; ?>',
        icon: 'success',
        confirmButtonColor: '#2563EB'
    });
</script>
<?php unset($_SESSION['swal_success']); endif; ?>

<?php if(isset($_SESSION['swal_error'])): ?>
<script>
    Swal.fire({
        title: 'Gagal!',
        text: '<?= $_SESSION['swal_error']; ?>',
        icon: 'error',
        confirmButtonColor: '#2563EB'
    });
</script>
<?php unset($_SESSION['swal_error']); endif; ?>

</body>
</html>
