<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\includes\auth.php

require_once __DIR__ . '/../config/db.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_logged_in_user() {
    if (!is_logged_in()) return null;
    
    global $conn, $is_mocked;
    $user_id = $_SESSION['user_id'];
    
    if (!$is_mocked) {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            if ($user) {
                // Fetch role details
                if ($user['role'] === 'farmer') {
                    $f_stmt = $conn->prepare("SELECT * FROM farmers WHERE user_id = ?");
                    $f_stmt->execute([$user_id]);
                    $user['profile'] = $f_stmt->fetch();
                } elseif ($user['role'] === 'provider') {
                    $p_stmt = $conn->prepare("SELECT * FROM transport_providers WHERE user_id = ?");
                    $p_stmt->execute([$user_id]);
                    $user['profile'] = $p_stmt->fetch();
                }
                return $user;
            }
        } catch (PDOException $e) {
            error_log("Error fetching user: " . $e->getMessage());
        }
    } else {
        if (isset($_SESSION['mock_users'][$user_id])) {
            $user = $_SESSION['mock_users'][$user_id];
            if ($user['role'] === 'farmer') {
                foreach ($_SESSION['mock_farmers'] as $farmer) {
                    if ($farmer['user_id'] == $user_id) {
                        $user['profile'] = $farmer;
                        break;
                    }
                }
            } elseif ($user['role'] === 'provider') {
                foreach ($_SESSION['mock_providers'] as $provider) {
                    if ($provider['user_id'] == $user_id) {
                        $user['profile'] = $provider;
                        break;
                    }
                }
            }
            return $user;
        }
    }
    return null;
}

function require_role($roles) {
    if (!is_logged_in()) {
        header("Location: ../login.php");
        exit;
    }
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    $user = get_logged_in_user();
    if (!$user || !in_array($user['role'], $roles)) {
        // Redirect to homepage or appropriate dashboard
        header("Location: ../index.php?error=unauthorized");
        exit;
    }
    return $user;
}

function login_user($email, $password) {
    global $conn, $is_mocked;
    $email = trim(strtolower($email));
    
    if (!$is_mocked) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            return true;
        }
    } else {
        foreach ($_SESSION['mock_users'] as $user) {
            if (strtolower($user['email']) === $email && $user['status'] === 'active') {
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_name'] = $user['name'];
                    return true;
                }
            }
        }
    }
    return false;
}

function register_user($name, $email, $password, $role, $details = []) {
    global $conn, $is_mocked;
    $email = trim(strtolower($email));
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    if (!$is_mocked) {
        try {
            $conn->beginTransaction();
            
            // Check if email exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return "Email already registered.";
            }
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed_password, $role]);
            $user_id = $conn->lastInsertId();
            
            // Insert profile
            if ($role === 'farmer') {
                $f_stmt = $conn->prepare("INSERT INTO farmers (user_id, phone, address, farm_size) VALUES (?, ?, ?, ?)");
                $f_stmt->execute([$user_id, $details['phone'], $details['address'], $details['farm_size']]);
            } elseif ($role === 'provider') {
                $p_stmt = $conn->prepare("INSERT INTO transport_providers (user_id, company_name, phone, address, license_number) VALUES (?, ?, ?, ?, ?)");
                $p_stmt->execute([$user_id, $details['company_name'], $details['phone'], $details['address'], $details['license_number']]);
            }
            
            $conn->commit();
            
            // Auto login
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_role'] = $role;
            $_SESSION['user_name'] = $name;
            return true;
        } catch (PDOException $e) {
            $conn->rollBack();
            return "Registration error: " . $e->getMessage();
        }
    } else {
        // Mock register
        foreach ($_SESSION['mock_users'] as $user) {
            if (strtolower($user['email']) === $email) {
                return "Email already registered.";
            }
        }
        
        $user_id = max(array_keys($_SESSION['mock_users'])) + 1;
        $_SESSION['mock_users'][$user_id] = [
            'id' => $user_id,
            'name' => $name,
            'email' => $email,
            'password' => $hashed_password,
            'role' => $role,
            'status' => 'active'
        ];
        
        if ($role === 'farmer') {
            $farmer_id = max(array_keys($_SESSION['mock_farmers'])) + 1;
            $_SESSION['mock_farmers'][$farmer_id] = [
                'id' => $farmer_id,
                'user_id' => $user_id,
                'phone' => $details['phone'],
                'address' => $details['address'],
                'farm_size' => (float)$details['farm_size']
            ];
        } elseif ($role === 'provider') {
            $provider_id = max(array_keys($_SESSION['mock_providers'])) + 1;
            $_SESSION['mock_providers'][$provider_id] = [
                'id' => $provider_id,
                'user_id' => $user_id,
                'company_name' => $details['company_name'],
                'phone' => $details['phone'],
                'address' => $details['address'],
                'license_number' => $details['license_number'],
                'rating' => 5.00
            ];
        }
        
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_role'] = $role;
        $_SESSION['user_name'] = $name;
        return true;
    }
}
?>
