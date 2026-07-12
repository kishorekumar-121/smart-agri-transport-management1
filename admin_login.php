<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin_login.php

require_once 'includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['user_role'];
    if ($role === 'admin') {
        header("Location: /admin/dashboard.php");
        exit;
    }
}

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error_msg = "Please enter both email and password.";
    } else {
        global $conn, $is_mocked;
        $is_admin = false;
        
        if (!$is_mocked) {
            try {
                $stmt = $conn->prepare("SELECT role FROM users WHERE email = ? AND status = 'active'");
                $stmt->execute([$email]);
                $role = $stmt->fetchColumn();
                if ($role === 'admin') {
                    $is_admin = true;
                }
            } catch (PDOException $e) {
                error_log("Admin check query failed: " . $e->getMessage());
            }
        } else {
            foreach ($_SESSION['mock_users'] as $user) {
                if (strtolower($user['email']) === strtolower($email) && $user['status'] === 'active' && $user['role'] === 'admin') {
                    $is_admin = true;
                    break;
                }
            }
        }
        
        if (!$is_admin) {
            $error_msg = "Access Denied: This portal is for Administrators only.";
        } else {
            if (login_user($email, $password)) {
                header("Location: /admin/dashboard.php");
                exit;
            } else {
                $error_msg = "Invalid email or password.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-8">
            <div class="glass-card p-4 shadow-lg border" style="border-top: 5px solid var(--primary) !important;">
                <div class="text-center mb-4">
                    <i class="fa-solid fa-user-shield text-primary display-5 mb-2"></i>
                    <h2 class="fw-bold text-primary">Admin Control Room</h2>
                    <p class="text-secondary small">Authorized Administrative Personnel Only</p>
                </div>
                
                <?php if ($error_msg): ?>
                    <div class="alert alert-danger border-0 shadow-sm small py-2"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error_msg) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Admin Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-muted"></i></span>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="admin@domain.com">
                        </div>
                        <div class="invalid-feedback">Please enter your admin email.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-key text-muted"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Enter password">
                        </div>
                        <div class="invalid-feedback">Please enter your password.</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-right-to-bracket me-2"></i>Access Control Room</button>
                </form>
                
                <!-- Quick Demo Login Credentials Panel -->
                <div class="mt-4 bg-light p-3 rounded border">
                    <h6 class="fw-bold mb-2 small text-primary"><i class="fa-solid fa-circle-info me-1"></i>Admin Credentials:</h6>
                    <ul class="list-unstyled small mb-0" style="font-size: 0.8rem;">
                        <li><strong>Email:</strong> <code>kishorekumarkt1@gmail.com</code></li>
                        <li><strong>Password:</strong> <code>UNPX7DQRPK</code></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
