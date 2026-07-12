<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\register.php

require_once 'includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['user_role'];
    header("Location: /{$role}/dashboard.php");
    exit;
}

$error_msg = "";
$success_msg = "";
$preselected_role = trim($_GET['role'] ?? 'farmer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? 'farmer');
    
    // Details array depending on role
    $details = [];
    if ($role === 'farmer') {
        $details['phone'] = trim($_POST['farmer_phone'] ?? '');
        $details['address'] = trim($_POST['farmer_address'] ?? '');
        $details['farm_size'] = floatval($_POST['farm_size'] ?? 0);
    } elseif ($role === 'provider') {
        $details['company_name'] = trim($_POST['company_name'] ?? '');
        $details['phone'] = trim($_POST['provider_phone'] ?? '');
        $details['address'] = trim($_POST['provider_address'] ?? '');
        $details['license_number'] = trim($_POST['license_number'] ?? '');
    }
    
    if (empty($name) || empty($email) || empty($password)) {
        $error_msg = "Please enter all required credentials.";
    } else {
        $result = register_user($name, $email, $password, $role, $details);
        if ($result === true) {
            header("Location: /{$role}/dashboard.php");
            exit;
        } else {
            $error_msg = $result;
        }
    }
}
require_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-9">
            <div class="glass-card p-4 shadow-lg border">
                <div class="text-center mb-4">
                    <i class="fa-solid fa-user-plus text-success display-5 mb-2"></i>
                    <h2 class="fw-bold text-primary">Create Account</h2>
                    <p class="text-secondary small">Join the Smart Agricultural Transportation Platform</p>
                </div>
                
                <?php if ($error_msg): ?>
                    <div class="alert alert-danger border-0 shadow-sm small py-2"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error_msg) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <!-- Account Credentials -->
                    <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary"><i class="fa-solid fa-lock me-2"></i>Credentials</h5>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required placeholder="Rajesh Patel">
                            <div class="invalid-feedback">Please enter your name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="rajesh@farmer.com">
                            <div class="invalid-feedback">Please enter a valid email.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Minimum 6 characters" minlength="6">
                            <div class="invalid-feedback">Password must be at least 6 characters.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="role" class="form-label">Register As</label>
                            <select class="form-select" id="role" name="role" required onchange="toggleRoleFields()">
                                <option value="farmer" <?= $preselected_role === 'farmer' ? 'selected' : '' ?>>Farmer (Produce Shipper)</option>
                                <option value="provider" <?= $preselected_role === 'provider' ? 'selected' : '' ?>>Transport Partner (Fleet Owner)</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Farmer Dynamic Profile Fields -->
                    <div id="farmer-fields" class="role-fields mb-4">
                        <h5 class="fw-bold mb-3 border-bottom pb-2 text-success"><i class="fa-solid fa-wheat-awn me-2"></i>Farmer Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="farmer_phone" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="farmer_phone" name="farmer_phone" placeholder="+91 98765 43210">
                            </div>
                            <div class="col-md-6">
                                <label for="farm_size" class="form-label">Farm Size (in Acres)</label>
                                <input type="number" step="0.1" class="form-control" id="farm_size" name="farm_size" placeholder="12.5">
                            </div>
                            <div class="col-12">
                                <label for="farmer_address" class="form-label">Farm Pickup Address</label>
                                <input type="text" class="form-control" id="farmer_address" name="farmer_address" placeholder="Green Valley Farms, Sector 4, Nagpur">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Transport Partner Dynamic Profile Fields -->
                    <div id="provider-fields" class="role-fields mb-4" style="display: none;">
                        <h5 class="fw-bold mb-3 border-bottom pb-2 text-info"><i class="fa-solid fa-truck me-2"></i>Logistics Partner Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="company_name" class="form-label">Company / Fleet Name</label>
                                <input type="text" class="form-control" id="company_name" name="company_name" placeholder="Kisan Agri Freight">
                            </div>
                            <div class="col-md-6">
                                <label for="provider_phone" class="form-label">Business Phone</label>
                                <input type="text" class="form-control" id="provider_phone" name="provider_phone" placeholder="+91 99988 87777">
                            </div>
                            <div class="col-md-6">
                                <label for="license_number" class="form-label">Commercial Transport License</label>
                                <input type="text" class="form-control" id="license_number" name="license_number" placeholder="KA-25-A-10293">
                            </div>
                            <div class="col-md-6">
                                <label for="provider_address" class="form-label">Corporate Address</label>
                                <input type="text" class="form-control" id="provider_address" name="provider_address" placeholder="Logistics Park, Hubli, Karnataka">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-user-plus me-2"></i>Sign Up</button>
                </form>
                
                <div class="text-center mt-3 small">
                    <p class="text-muted">Already have an account? <a href="/login.php" class="fw-semibold">Sign in here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleRoleFields() {
        const role = document.getElementById('role').value;
        const farmerFields = document.getElementById('farmer-fields');
        const providerFields = document.getElementById('provider-fields');
        
        const farmerInputs = farmerFields.querySelectorAll('input');
        const providerInputs = providerFields.querySelectorAll('input');
        
        if (role === 'farmer') {
            farmerFields.style.display = 'block';
            providerFields.style.display = 'none';
            
            // Set required fields dynamically
            farmerInputs.forEach(i => { if (i.id !== 'farm_size') i.required = true; });
            providerInputs.forEach(i => { i.required = false; });
        } else {
            farmerFields.style.display = 'none';
            providerFields.style.display = 'block';
            
            farmerInputs.forEach(i => { i.required = false; });
            providerInputs.forEach(i => { i.required = true; });
        }
    }
    
    // Run toggle on document load to set initial fields correctly
    document.addEventListener('DOMContentLoaded', toggleRoleFields);
</script>

<?php
require_once 'includes/footer.php';
?>
