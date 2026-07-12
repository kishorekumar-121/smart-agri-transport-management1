<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\includes\header.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

$current_user = get_logged_in_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Smart Agri Transport Management System - Connecting Remote Farmers with Smart Transportation Solutions.">
    <title>Smart Agri Transport Management System</title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome 6 CDN -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="/css/style.css" rel="stylesheet">
    
    <!-- Theme Switch Script (placed early to prevent flash of light theme) -->
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'light';
            if (theme === 'dark') {
                document.documentElement.classList.add('dark-mode');
                document.addEventListener('DOMContentLoaded', () => {
                    document.body.classList.add('dark-mode');
                    const toggle = document.getElementById('theme-toggle-chk');
                    if (toggle) toggle.checked = true;
                });
            }
        })();
    </script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg sticky-top navbar-light">
        <div class="container">
            <a class="navbar-brand" href="/index.php">
                <i class="fa-solid fa-truck-ramp-box text-success"></i>
                <span class="d-none d-sm-inline">AgriTransport</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                    <li class="nav-item">
                        <a class="nav-link" href="/index.php"><i class="fa-solid fa-house me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/about.php"><i class="fa-solid fa-circle-info me-1"></i> About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/services.php"><i class="fa-solid fa-gears me-1"></i> Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/faq.php"><i class="fa-solid fa-circle-question me-1"></i> FAQ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/contact.php"><i class="fa-solid fa-envelope me-1"></i> Contact</a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center gap-3">
                    <!-- Theme Toggle Switch -->
                    <div class="theme-switch-wrapper me-2">
                        <i class="fa-solid fa-sun text-warning me-1"></i>
                        <label class="theme-switch" for="theme-toggle-chk">
                            <input type="checkbox" id="theme-toggle-chk" onchange="toggleTheme()">
                            <span class="slider"></span>
                        </label>
                        <i class="fa-solid fa-moon text-info ms-1"></i>
                    </div>

                    <?php if ($current_user): ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center gap-2" type="button" id="userMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-user-circle fs-5"></i>
                                <span>Hi, <?= htmlspecialchars($current_user['name']) ?></span>
                                <span class="badge bg-success text-white text-uppercase" style="font-size: 0.65rem;"><?= $current_user['role'] ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userMenuButton">
                                <?php if ($current_user['role'] === 'farmer'): ?>
                                    <li><a class="dropdown-item" href="/farmer/dashboard.php"><i class="fa-solid fa-chart-line me-2"></i> Dashboard</a></li>
                                    <li><a class="dropdown-item" href="/farmer/book.php"><i class="fa-solid fa-truck-pickup me-2"></i> Book Transport</a></li>
                                <?php elseif ($current_user['role'] === 'provider'): ?>
                                    <li><a class="dropdown-item" href="/provider/dashboard.php"><i class="fa-solid fa-chart-line me-2"></i> Dashboard</a></li>
                                    <li><a class="dropdown-item" href="/provider/vehicles.php"><i class="fa-solid fa-truck me-2"></i> Manage Vehicles</a></li>
                                <?php elseif ($current_user['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="/admin/dashboard.php"><i class="fa-solid fa-gears me-2"></i> Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="/login.php" class="btn btn-outline-primary px-3"><i class="fa-solid fa-right-to-bracket me-1"></i> Login</a>
                        <a href="/register.php" class="btn btn-primary px-3"><i class="fa-solid fa-user-plus me-1"></i> Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <div class="main-content">
        <!-- Database Mock Banner -->
        <?php if ($is_mocked): ?>
            <div class="alert alert-warning alert-dismissible fade show text-center border-0 rounded-0 m-0 py-2 shadow-sm" role="alert" style="z-index: 1000; position: relative;">
                <i class="fa-solid fa-database me-2"></i>
                <strong>Demo Mode Active:</strong> MySQL Database is not connected. The application is running using local session-based mock storage.
                <?php if (isset($db_error) && $db_error): ?>
                    <br><small class="text-danger"><b>Database Connection Error:</b> <?= htmlspecialchars($db_error) ?></small>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.8rem 1rem;"></button>
            </div>
        <?php endif; ?>
