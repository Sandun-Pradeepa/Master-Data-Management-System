    </div>
    <footer class="bg-light text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">Master Data Management System &copy; 2025</p>
        </div>
    </footer>

    <?php if (isset($_SESSION['success'])): ?>
    <script>
    Swal.fire({
        icon: 'success',
        title: 'Success',
        text: '<?php echo $_SESSION['success']; unset($_SESSION['success']); ?>',
        customClass: {
            popup: 'my-swal-card'
        }
    });
    </script>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <script>
    Swal.fire({
        icon: 'error',
        title: 'Error',
        text: '<?php echo $_SESSION['error']; unset($_SESSION['error']); ?>',
        customClass: {
            popup: 'my-swal-card'
        }
    });
    </script>
    <?php endif; ?>    
</body>
</html>