<footer class="bg-dark text-white text-center py-3 mt-5">
    <div class="container">
        <p class="mb-1">
            <strong>Smart Road Type Assistant</strong>
        </p>

        <p class="mb-0">
            &copy; <?php echo date("Y"); ?> All Rights Reserved.
        </p>
    </div>
</footer>

    <?php if (basename($_SERVER['PHP_SELF'] ?? '') !== 'chatbot.php'): ?>
        <!-- Floating Roadside AI Assistant Launcher Button -->
        <a href="chatbot.php" class="floating-ai-launcher" title="Need roadside emergency help? Ask AI Assistant">
            <i class="fas fa-robot"></i>
            <span>Need Help? Ask AI</span>
        </a>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript with Cache Buster (Loaded before Google Maps so initMap callback is ready) -->
    <script src="assets/js/script.js?v=<?php echo time(); ?>"></script>

    <!-- Google Maps API with Places library -->
    <script async defer
        src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD_lJXf2JbpesIrrImv_RqNTuMu9xS06VI&libraries=places&callback=initMap">
    </script>
</body>
</html>