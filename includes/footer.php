</main>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                    <h5 class="text-uppercase mb-3">
                        <i class="bi bi-mortarboard-fill me-2"></i>KnowEdge
                    </h5>
                    <p class="text-muted">
                        Your one-stop platform for skill assessment and knowledge testing. 
                        Discover, learn, and validate your expertise across various domains.
                    </p>
                </div>
                <div class="col-lg-2 col-md-6 mb-4 mb-lg-0">
                    <h6 class="text-uppercase mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-muted text-decoration-none"><i class="bi bi-chevron-right me-1"></i>Home</a></li>
                        <li class="mb-2"><a href="tests.php" class="text-muted text-decoration-none"><i class="bi bi-chevron-right me-1"></i>All Tests</a></li>
                        <li class="mb-2"><a href="about.php" class="text-muted text-decoration-none"><i class="bi bi-chevron-right me-1"></i>About Us</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-muted text-decoration-none"><i class="bi bi-chevron-right me-1"></i>Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4 mb-lg-0">
                    <h6 class="text-uppercase mb-3">Categories</h6>
                    <ul class="list-unstyled">
                        <?php
                        require_once 'config/database.php';
                        $pdo = getDbConnection();
                        $stmt = $pdo->query("SELECT DISTINCT category FROM tests WHERE is_active = 1 ORDER BY category LIMIT 5");
                        $footerCategories = $stmt->fetchAll();
                        foreach ($footerCategories as $cat):
                        ?>
                        <li class="mb-2">
                            <a href="tests.php?category=<?php echo urlencode($cat['category']); ?>" class="text-muted text-decoration-none">
                                <i class="bi bi-chevron-right me-1"></i><?php echo htmlspecialchars($cat['category']); ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h6 class="text-uppercase mb-3">Connect With Us</h6>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-muted fs-5"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-muted fs-5"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="text-muted fs-5"><i class="bi bi-linkedin"></i></a>
                        <a href="#" class="text-muted fs-5"><i class="bi bi-github"></i></a>
                    </div>
                </div>
            </div>
            <hr class="my-4 border-secondary">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> KnowEdge. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="#" class="text-muted text-decoration-none me-3">Privacy Policy</a>
                    <a href="#" class="text-muted text-decoration-none">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>