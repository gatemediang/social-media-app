    <!-- ============================================================
         FOOTER INCLUDE FILE
         ============================================================
         Closes the HTML document and loads JavaScript files.
         Included at the bottom of every logged-in page.
         
         Bootstrap JS Bundle: Required for interactive Bootstrap 
         components (carousel, dropdowns, modals, tooltips).
         
         main.js: Custom JavaScript handling AJAX requests for
         likes, comments, friend requests, and post deletion
         using vanilla JavaScript DOM events and XMLHttpRequest.
         ============================================================ -->

    <!-- Bootstrap 5 JavaScript Bundle (includes Popper.js for dropdowns) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript - AJAX handlers and DOM event listeners -->
    <script src="<?= BASE_URL ?>/js/main.js?v=<?= time() ?>"></script>
</body>
</html>
