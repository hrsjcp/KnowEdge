<?php
$pageTitle = 'Contact';
require_once 'includes/header.php';
?>

<!-- Page Header -->
<section class="page-header bg-light py-5">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Contact</li>
            </ol>
        </nav>
        <h1 class="display-5 fw-bold mb-2">
            <i class="bi bi-envelope-paper me-2"></i>Contact Us
        </h1>
        <p class="lead text-muted mb-0">We’d love to hear from you. Send us your questions, feedback, or suggestions.</p>
    </div>
</section>

<!-- Contact Content -->
<section class="contact-page-section py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4 p-md-5">
                        <h2 class="fw-bold mb-3">Send a Message</h2>
                        <p class="text-muted mb-4">Fill out the form below and our team will get back to you as soon as possible.</p>

                        <form>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="contactName" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="contactName" placeholder="Enter your name">
                                </div>
                                <div class="col-md-6">
                                    <label for="contactEmail" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="contactEmail" placeholder="you@example.com">
                                </div>
                                <div class="col-12">
                                    <label for="contactSubject" class="form-label">Subject</label>
                                    <input type="text" class="form-control" id="contactSubject" placeholder="What is this about?">
                                </div>
                                <div class="col-12">
                                    <label for="contactMessage" class="form-label">Message</label>
                                    <textarea class="form-control" id="contactMessage" rows="6" placeholder="Write your message..."></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="button" class="btn btn-primary px-4">
                                        <i class="bi bi-send me-2"></i>Send Message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h3 class="h5 fw-bold mb-3">Contact Information</h3>
                        <div class="d-flex align-items-start mb-3">
                            <i class="bi bi-envelope text-primary fs-4 me-3"></i>
                            <div>
                                <h6 class="mb-1">Email</h6>
                                <a href="mailto:contact@knowedge.com" class="text-muted text-decoration-none">contact@knowedge.com</a>
                            </div>
                        </div>
                        <div class="d-flex align-items-start mb-3">
                            <i class="bi bi-geo-alt text-primary fs-4 me-3"></i>
                            <div>
                                <h6 class="mb-1">Location</h6>
                                <p class="text-muted mb-0">Global (Online Platform)</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-start">
                            <i class="bi bi-clock text-primary fs-4 me-3"></i>
                            <div>
                                <h6 class="mb-1">Support Hours</h6>
                                <p class="text-muted mb-0">Monday - Saturday, 9:00 AM - 7:00 PM</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="h5 fw-bold mb-3">Follow Us</h3>
                        <p class="text-muted mb-3">Stay updated with new tests and learning resources.</p>
                        <div class="d-flex gap-3">
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-facebook"></i></a>
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-twitter-x"></i></a>
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-linkedin"></i></a>
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-github"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>