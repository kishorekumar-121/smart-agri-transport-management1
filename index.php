<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\index.php

require_once 'includes/header.php';
?>

<!-- Hero Section -->
<header class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="hero-badge animate__animated animate__fadeInDown">
                    <i class="fa-solid fa-seedling me-1"></i> Logistics Re-imagined
                </span>
                <h1 class="hero-title fw-bold text-gradient mb-3">
                    Smart Agri Transport <br>Management System
                </h1>
                <p class="hero-subtitle text-secondary">
                    Connecting Remote Farmers with Smart Transportation Solutions. Optimize routes, monitor cold chains, track live GPS locations, and deliver produce with maximum efficiency.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <?php if (is_logged_in()): ?>
                        <?php
                        $role = $_SESSION['user_role'];
                        $dash_url = "/{$role}/dashboard.php";
                        ?>
                        <a href="<?= $dash_url ?>" class="btn btn-primary btn-lg"><i class="fa-solid fa-gauge me-2"></i>Go to Dashboard</a>
                    <?php else: ?>
                        <a href="/register.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-rocket me-2"></i>Get Started</a>
                        <a href="/login.php" class="btn btn-outline-primary btn-lg"><i class="fa-solid fa-right-to-bracket me-2"></i>Login</a>
                    <?php endif; ?>
                    <a href="#workflow" class="btn btn-secondary btn-lg"><i class="fa-solid fa-circle-play me-2"></i>Learn More</a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <!-- SVG Illustration of Farms, Trucks, and Logistics -->
                <svg viewBox="0 0 500 400" width="100%" height="auto" style="max-width: 480px;">
                    <defs>
                        <linearGradient id="skyGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="#E8F9FD"/>
                            <stop offset="100%" stop-color="#FFFFFF"/>
                        </linearGradient>
                        <linearGradient id="greenGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#4C9A2A"/>
                            <stop offset="100%" stop-color="#1E5631"/>
                        </linearGradient>
                        <linearGradient id="blueGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#1A5F7A"/>
                            <stop offset="100%" stop-color="#57C5B6"/>
                        </linearGradient>
                    </defs>
                    
                    <!-- Sky -->
                    <rect width="500" height="400" fill="url(#skyGrad)" rx="20"/>
                    
                    <!-- Mountains / Hills -->
                    <path d="M 0 320 Q 120 220 250 300 T 500 240 L 500 400 L 0 400 Z" fill="#E2E8F0" opacity="0.5"/>
                    <path d="M -50 340 Q 150 250 320 330 T 550 280 L 550 400 L -50 400 Z" fill="url(#greenGrad)" opacity="0.8"/>
                    
                    <!-- Farm crop fields lines -->
                    <line x1="20" y1="360" x2="100" y2="400" stroke="#FFFFFF" stroke-width="3" stroke-dasharray="5"/>
                    <line x1="120" y1="350" x2="200" y2="400" stroke="#FFFFFF" stroke-width="3" stroke-dasharray="5"/>
                    <line x1="220" y1="365" x2="300" y2="400" stroke="#FFFFFF" stroke-width="3" stroke-dasharray="5"/>

                    <!-- Road -->
                    <path d="M 280 400 L 320 300 L 420 300 L 480 400 Z" fill="#475569"/>
                    <line x1="380" y1="400" x2="370" y2="300" stroke="#FFFFFF" stroke-width="2" stroke-dasharray="4"/>

                    <!-- Sun -->
                    <circle cx="420" cy="80" r="30" fill="#F59E0B" opacity="0.9"/>
                    
                    <!-- Truck Drawing -->
                    <g transform="translate(310, 260) scale(0.22)">
                        <!-- Cargo box -->
                        <rect x="10" y="10" width="220" height="130" fill="url(#blueGrad)" rx="10"/>
                        <text x="30" y="80" fill="#FFFFFF" font-family="'Outfit', sans-serif" font-weight="bold" font-size="28px">AGRI-CARGO</text>
                        <!-- Driver Cabin -->
                        <path d="M 230 60 L 290 60 L 320 100 L 320 140 L 230 140 Z" fill="#E2E8F0"/>
                        <rect x="240" y="70" width="40" height="30" fill="#1E293B" rx="3"/>
                        <!-- Wheels -->
                        <circle cx="60" cy="155" r="25" fill="#0F172A"/>
                        <circle cx="60" cy="155" r="10" fill="#E2E8F0"/>
                        <circle cx="180" cy="155" r="25" fill="#0F172A"/>
                        <circle cx="180" cy="155" r="10" fill="#E2E8F0"/>
                        <circle cx="270" cy="155" r="25" fill="#0F172A"/>
                        <circle cx="270" cy="155" r="10" fill="#E2E8F0"/>
                    </g>
                    
                    <!-- Barn / Farmhouse icon in background -->
                    <g transform="translate(50, 240) scale(0.08)" fill="#FFFFFF">
                        <path d="M256 0L0 192v320h512V192L256 0zm192 448H64V224l192-144 192 144v224z"/>
                        <rect x="192" y="320" width="128" height="128" fill="#E2E8F0"/>
                    </g>
                    
                    <!-- Clouds -->
                    <path d="M 50 100 Q 70 80 90 100 T 130 100 T 150 110 L 50 110 Z" fill="#FFFFFF" opacity="0.9"/>
                    <path d="M 220 80 Q 240 60 260 80 T 300 80 T 320 90 L 220 90 Z" fill="#FFFFFF" opacity="0.7"/>
                </svg>
            </div>
        </div>
    </div>
</header>

<!-- Statistics Summary -->
<section class="py-5 bg-white border-bottom border-top">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-md-3 col-6">
                <p class="h1 fw-bold text-success mb-1">1,200+</p>
                <p class="text-muted small uppercase fw-semibold mb-0">Registered Farmers</p>
            </div>
            <div class="col-md-3 col-6">
                <p class="h1 fw-bold text-primary mb-1">350+</p>
                <p class="text-muted small uppercase fw-semibold mb-0">Transport Providers</p>
            </div>
            <div class="col-md-3 col-6">
                <p class="h1 fw-bold text-primary mb-1">15,000+</p>
                <p class="text-muted small uppercase fw-semibold mb-0">Tons Delivered</p>
            </div>
            <div class="col-md-3 col-6">
                <p class="h1 fw-bold text-success mb-1">99.2%</p>
                <p class="text-muted small uppercase fw-semibold mb-0">On-Time Deliveries</p>
            </div>
        </div>
    </div>
</section>

<!-- System Booking Workflow -->
<section id="workflow" class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-2"><i class="fa-solid fa-code-fork me-1"></i> End-to-End Workflow</span>
            <h2 class="fw-bold h1 text-primary">How the System Works</h2>
            <p class="text-muted">A fully integrated logistics pipeline specialized for remote farming operations.</p>
        </div>
        
        <div class="row g-4 justify-content-center">
            <!-- Step 1 -->
            <div class="col-lg-3 col-md-6">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon green mx-auto mb-3">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <h5 class="fw-bold mb-2">1. Farmer Registration</h5>
                    <p class="small text-muted mb-0">Farmers sign up, providing details on farm location and typical crop yields.</p>
                </div>
            </div>
            
            <!-- Step 2 -->
            <div class="col-lg-3 col-md-6">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon green mx-auto mb-3">
                        <i class="fa-solid fa-wheat-awn"></i>
                    </div>
                    <h5 class="fw-bold mb-2">2. Crop Details</h5>
                    <p class="small text-muted mb-0">Farmer specifies crop type, weight, package details, and pickup point.</p>
                </div>
            </div>
            
            <!-- Step 3 -->
            <div class="col-lg-3 col-md-6">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon green mx-auto mb-3">
                        <i class="fa-solid fa-truck-pickup"></i>
                    </div>
                    <h5 class="fw-bold mb-2">3. Transport Request</h5>
                    <p class="small text-muted mb-0">System computes price estimates and creates a transportation request.</p>
                </div>
            </div>
            
            <!-- Step 4 -->
            <div class="col-lg-3 col-md-6">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon blue mx-auto mb-3">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <h5 class="fw-bold mb-2">4. Vehicle Allocation</h5>
                    <p class="small text-muted mb-0">Admin/Provider matches request with nearest verified truck or cold storage vehicle.</p>
                </div>
            </div>

            <!-- Step 5 -->
            <div class="col-lg-3 col-md-6 mt-lg-4">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon blue mx-auto mb-3">
                        <i class="fa-solid fa-route"></i>
                    </div>
                    <h5 class="fw-bold mb-2">5. Route Optimization</h5>
                    <p class="small text-muted mb-0">Algorithm maps best transit routes, avoiding remote road delays.</p>
                </div>
            </div>
            
            <!-- Step 6 -->
            <div class="col-lg-3 col-md-6 mt-lg-4">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon blue mx-auto mb-3">
                        <i class="fa-solid fa-map-location-dot"></i>
                    </div>
                    <h5 class="fw-bold mb-2">6. GPS Live Tracking</h5>
                    <p class="small text-muted mb-0">Farmer tracks transit path live with simulated vehicle coordinates.</p>
                </div>
            </div>
            
            <!-- Step 7 -->
            <div class="col-lg-3 col-md-6 mt-lg-4">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon blue mx-auto mb-3">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <h5 class="fw-bold mb-2">7. Delivery Confirmation</h5>
                    <p class="small text-muted mb-0">Mandi/Market registers delivery completion. Status shifts instantly.</p>
                </div>
            </div>
            
            <!-- Step 8 -->
            <div class="col-lg-3 col-md-6 mt-lg-4">
                <div class="glass-card h-100 p-4 text-center">
                    <div class="stats-icon green mx-auto mb-3">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <h5 class="fw-bold mb-2">8. Report & Receipt</h5>
                    <p class="small text-muted mb-0">Generate earnings records, download delivery invoice/receipt.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Key Service Portals -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold h1 text-primary">Specialized Portals</h2>
            <p class="text-muted">Explore dedicated features designed for each operational role.</p>
        </div>
        
        <div class="row g-4">
            <!-- Farmer Portal -->
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm overflow-hidden text-center p-4 glass-card">
                    <div class="card-body">
                        <i class="fa-solid fa-tractor text-success display-4 mb-3"></i>
                        <h4 class="fw-bold mb-3">For Farmers</h4>
                        <p class="text-muted small">
                            Book transport, track vehicle GPS, view status dashboard, download invoices and secure fast logistics for your agricultural products.
                        </p>
                        <a href="/register.php?role=farmer" class="btn btn-outline-primary mt-3">Register as Farmer</a>
                    </div>
                </div>
            </div>
            
            <!-- Transport Portal -->
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm overflow-hidden text-center p-4 glass-card">
                    <div class="card-body">
                        <i class="fa-solid fa-truck-moving text-info display-4 mb-3"></i>
                        <h4 class="fw-bold mb-3">For Transport Partners</h4>
                        <p class="text-muted small">
                            Manage fleet vehicles, claim booking requests, update location, mark trips completed, and monitor earnings with an analytical tool.
                        </p>
                        <a href="/register.php?role=provider" class="btn btn-outline-primary mt-3">Join as Partner</a>
                    </div>
                </div>
            </div>
            
            <!-- Admin Portal -->
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm overflow-hidden text-center p-4 glass-card">
                    <div class="card-body">
                        <i class="fa-solid fa-screwdriver-wrench text-primary display-4 mb-3"></i>
                        <h4 class="fw-bold mb-3">For Admin Panel</h4>
                        <p class="text-muted small">
                            Full control room overview. Manage farmers, companies, vehicles allocations, verify payments, and generate analytical export reports.
                        </p>
                        <a href="/admin_login.php" class="btn btn-outline-primary mt-3">Admin Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
require_once 'includes/footer.php';
?>
