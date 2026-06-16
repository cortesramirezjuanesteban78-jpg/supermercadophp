        </div><!-- /max-w-7xl -->
    </main>
</div><!-- /flex -->

<?php if (!empty($_SESSION['alert'])): ?>
<?php $alert = $_SESSION['alert']; unset($_SESSION['alert']); ?>
<script>
Swal.fire({
    icon:              '<?= htmlspecialchars($alert['icon'])  ?>',
    title:             '<?= htmlspecialchars($alert['title']) ?>',
    text:              '<?= htmlspecialchars($alert['text'])  ?>',
    confirmButtonText: 'Aceptar',
    confirmButtonColor:'#3b82f6',
    customClass: { popup: 'rounded-3xl' }
});
</script>
<?php endif; ?>

</body>
</html>
