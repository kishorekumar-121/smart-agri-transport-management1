<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\contact.php

require_once 'includes/header.php';

$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $comments = trim($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($comments)) {
        $error_msg = "Please fill in all required fields.";
    } else {
        global $conn, $is_mocked;
        
        if (!$is_mocked) {
            try {
                // Find a booking ID to link or use null. Since it's a contact form, feedback can link to booking 1 as a placeholder or insert general comment.
                // Let's insert into feedback table if booking exists.
                // We'll write this safely.
                $stmt = $conn->prepare("INSERT INTO feedback (booking_id, rating, comments) VALUES (1, 5, ?)");
                $stmt->execute(["Contact Form message from {$name} ({$email}): {$comments}"]);
                $success_msg = "Thank you! Your message has been sent successfully.";
            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
            }
        } else {
            // Mock insert feedback
            $feedback_id = max(array_keys($_SESSION['mock_feedback'])) + 1;
            $_SESSION['mock_feedback'][$feedback_id] = [
                'id' => $feedback_id,
                'booking_id' => 1,
                'rating' => 5,
                'comments' => "Contact Form message from {$name} ({$email}): {$comments}",
                'created_at' => date('Y-m-d H:i:s')
            ];
            $success_msg = "Thank you! Your message has been sent successfully (Demo Mode).";
        }
    }
}
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-2"><i class="fa-solid fa-envelope me-1"></i> Get in Touch</span>
        <h1 class="fw-bold text-gradient">Contact Our Support Team</h1>
        <p class="text-secondary">Have an inquiry or experiencing logistics bottlenecks? Let us know.</p>
    </div>
    
    <div class="row g-5">
        <div class="col-lg-5">
            <div class="glass-card p-4 h-100">
                <h4 class="fw-bold mb-4 text-primary">Office Information</h4>
                
                <div class="mb-4 d-flex gap-3 align-items-start">
                    <div class="stats-icon green">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Corporate Headquarters</h6>
                        <p class="small text-muted mb-0">NH-67, Covai Road, Karudayampalayam Post, Karur – 639111, Tamilnadu</p>
                    </div>
                </div>
                
                <div class="mb-4 d-flex gap-3 align-items-start">
                    <div class="stats-icon green">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Toll-Free Helpline</h6>
                        <p class="small text-muted mb-0">+91 93443 83745</p>
                        <p class="small text-muted mb-0">Mon - Sat, 8:00 AM - 8:00 PM IST</p>
                    </div>
                </div>
                
                <div class="mb-4 d-flex gap-3 align-items-start">
                    <div class="stats-icon green">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Electronic Mailbox</h6>
                        <p class="small text-muted mb-0">kishorekumarkt3@gmail.com</p>
                        <p class="small text-muted mb-0">support@kishorekumarkt3@gmail.com</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-7">
            <div class="glass-card p-4">
                <h4 class="fw-bold mb-4 text-primary">Send Message</h4>
                
                <?php if ($success_msg): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            showToast("<?= $success_msg ?>", "success");
                        });
                    </script>
                    <div class="alert alert-success border-0 shadow-sm mb-4"><i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($success_msg) ?></div>
                <?php endif; ?>
                
                <?php if ($error_msg): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            showToast("<?= $error_msg ?>", "error");
                        });
                    </script>
                    <div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error_msg) ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required placeholder="Rajesh Patel">
                            <div class="invalid-feedback">Please enter your name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="rajesh@farmer.com">
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        <div class="col-12">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" placeholder="Inquiry about cold storage vehicle dispatch availability">
                        </div>
                        <div class="col-12">
                            <label for="message" class="form-label">Detailed Message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required placeholder="Describe your inquiry..."></textarea>
                            <div class="invalid-feedback">Please enter your message.</div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-2"></i>Send Message</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
