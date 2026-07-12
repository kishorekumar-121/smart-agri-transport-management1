<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\login.php

require_once 'includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['user_role'];
    header("Location: /{$role}/dashboard.php");
    exit;
}

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error_msg = "Please enter both email and password.";
    } else {
        if (login_user($email, $password)) {
            $role = $_SESSION['user_role'];
            header("Location: /{$role}/dashboard.php");
            exit;
        } else {
            $error_msg = "Invalid email, password, or account is inactive.";
        }
    }
}
require_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-8">
            <div class="glass-card p-4 shadow-lg border">
                <div class="text-center mb-4">
                    <i class="fa-solid fa-truck-ramp-box text-success display-5 mb-2"></i>
                    <h2 class="fw-bold text-primary">System Login</h2>
                    <p class="text-secondary small">Access the Smart Agri Transport Portal</p>
                </div>
                
                <?php if ($error_msg): ?>
                    <div class="alert alert-danger border-0 shadow-sm small py-2"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error_msg) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-muted"></i></span>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="name@domain.com">
                        </div>
                        <div class="invalid-feedback">Please enter a valid email.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-key text-muted"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Enter password">
                        </div>
                        <div class="invalid-feedback">Please enter your password.</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-right-to-bracket me-2"></i>Sign In</button>
                </form>
                
                <div class="text-center mt-3 small">
                    <p class="text-muted">Don't have an account? <a href="/register.php" class="fw-semibold">Register here</a></p>
                </div>

                <!-- Quick Demo Login Credentials Panel -->
                <div class="mt-4 bg-light p-3 rounded border">
                    <h6 class="fw-bold mb-2 small text-primary"><i class="fa-solid fa-circle-info me-1"></i>Quick Demo Credentials:</h6>
                    <div class="table-responsive bg-white border-0">
                        <table class="table table-sm text-start small mb-0" style="font-size: 0.75rem;">
                            <thead>
                                <tr>
                                    <th>Role</th>
                                    <th>Email</th>
                                    <th>Password</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Farmer</strong></td>
                                    <td><code>rajesh@farmer.com</code></td>
                                    <td><code>password123</code></td>
                                </tr>
                                <tr>
                                    <td><strong>Provider</strong></td>
                                    <td><code>sohan@provider.com</code></td>
                                    <td><code>password123</code></td>
                                </tr>
                                <tr>
                                    <td><strong>Admin</strong></td>
                                    <td><code>admin@agriport.com</code></td>
                                    <td><code>password123</code></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
