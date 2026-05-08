<?php
$pageTitle = 'Contact';
require_once 'includes/auth.php';
require_once 'config/database.php';

// Only logged-in users can send and view queries
requireLogin();

$currentUserId = getCurrentUserId();
$currentUserEmail = $_SESSION['email'] ?? '';
$currentUserFullName = $_SESSION['full_name'] ?? ($_SESSION['username'] ?? '');

$successMessage = '';
$errorMessage = '';

// For "My Queries" list
$myQueries = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($subject === '' || $message === '') {
        $errorMessage = 'Please fill in all required fields.';
    } else {
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare("INSERT INTO contact_queries (user_id, subject, message) VALUES (?, ?, ?)");
            $stmt->execute([$currentUserId, $subject, $message]);

            $successMessage = 'Your message has been sent successfully. We will contact you soon.';

            // Clear form values after successful submission
            $subject = $message = '';
        } catch (Exception $e) {
            $errorMessage = 'Sorry, we could not send your message right now. Please try again later.';
        }
    }
}

// Load "My Queries" list
try {
    $pdo = getDbConnection();
    $myStmt = $pdo->prepare("SELECT id, subject, message, status, created_at FROM contact_queries WHERE user_id = ? ORDER BY created_at DESC");
    $myStmt->execute([$currentUserId]);
    $myQueries = $myStmt->fetchAll();
} catch (Exception $e) {
    $myQueries = [];
}

require_once 'includes/header.php';
?>

<div id="top"></div>

<!-- Page Header -->
<section class="page-header bg-light py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Contact</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">
            <i class="bi bi-envelope-paper me-2"></i>Contact Us
        </h1>
        <p class="text-muted mb-0">We’d love to hear from you. Send us your questions, feedback, or suggestions.</p>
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

                        <?php if ($successMessage): ?>
                            <div class="alert alert-success" role="alert">
                                <?php echo htmlspecialchars($successMessage); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($errorMessage): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo htmlspecialchars($errorMessage); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="contact.php">
                            <div class="row g-3">
                                <!-- <div class="col-12">
                                    <div class="alert alert-info mb-0" role="alert">
                                        <strong>Note:</strong> We’ll use your account details (name/email) linked to your login.
                                    </div>
                                </div> -->
                                <div class="col-12">
                                    <label for="contactSubject" class="form-label">Subject</label>
                                    <input type="text" class="form-control" id="contactSubject" name="subject" placeholder="What is this about?" value="<?php echo htmlspecialchars($subject ?? ''); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label for="contactMessage" class="form-label">Message</label>
                                    <textarea class="form-control" id="contactMessage" name="message" rows="6" placeholder="Write your message..." required><?php echo htmlspecialchars($message ?? ''); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary px-4">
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

<!-- My Queries (Full Width) -->
<section class="my-queries-section py-5 bg-light" id="myQueries">
    <div class="container-fluid px-3 px-md-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
            <div>
                <h2 class="h4 fw-bold mb-1"><i class="bi bi-inbox me-2"></i>My Queries</h2>
                <p class="text-muted mb-0">Track the status of your submitted queries.</p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="#top">
                <i class="bi bi-arrow-up"></i> Back to top
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($myQueries)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">You have not submitted any queries yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($myQueries as $q): ?>
                                    <?php
                                        $st = $q['status'] ?? 'new';
                                        $badge = match ($st) {
                                            'new' => 'primary',
                                            'read' => 'secondary',
                                            'replied' => 'success',
                                            'closed' => 'dark',
                                            default => 'light'
                                        };
                                    ?>
                                    <tr>
                                        <td><?php echo (int)$q['id']; ?></td>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($q['subject']); ?></td>
                                        <td>
                                            <?php
                                                $msg = (string)$q['message'];
                                                echo htmlspecialchars(mb_strlen($msg) > 60 ? mb_substr($msg, 0, 60) . '…' : $msg);
                                            ?>
                                        </td>
                                        <td><span class="badge bg-<?php echo $badge; ?>"><?php echo htmlspecialchars($st); ?></span></td>
                                        <td><small><?php echo date('M j, Y g:i A', strtotime($q['created_at'])); ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>