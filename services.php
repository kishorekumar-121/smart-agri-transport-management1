<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\services.php

require_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-2"><i class="fa-solid fa-gears me-1"></i> What We Do</span>
        <h1 class="fw-bold text-gradient">Agricultural Transport Solutions</h1>
        <p class="text-secondary col-lg-8 mx-auto">We provide logistics modules tailored to rural conditions, ensuring farmers get reliable, secure, and affordable transportation.</p>
    </div>
    
    <div class="row g-4 mb-5">
        <!-- Service 1 -->
        <div class="col-md-6 col-lg-3">
            <div class="glass-card h-100 p-4">
                <div class="stats-icon green mb-3">
                    <i class="fa-solid fa-snowflake"></i>
                </div>
                <h5 class="fw-bold card-title">Cold Chain Transport</h5>
                <p class="small text-muted mb-0">Refrigerated trucks designed for perishable items (fruits, vegetables, dairy) maintaining fresh quality from farm pickup to urban mandi delivery.</p>
            </div>
        </div>
        
        <!-- Service 2 -->
        <div class="col-md-6 col-lg-3">
            <div class="glass-card h-100 p-4">
                <div class="stats-icon blue mb-3">
                    <i class="fa-solid fa-truck"></i>
                </div>
                <h5 class="fw-bold card-title">Bulk Dry Carriage</h5>
                <p class="small text-muted mb-0">Heavy duty multi-ton flatbed and container trucks suitable for massive harvests of grains (wheat, rice, maize), potatoes, and sugarcane.</p>
            </div>
        </div>
        
        <!-- Service 3 -->
        <div class="col-md-6 col-lg-3">
            <div class="glass-card h-100 p-4">
                <div class="stats-icon orange mb-3">
                    <i class="fa-solid fa-truck-pickup"></i>
                </div>
                <h5 class="fw-bold card-title">Express Dispatch</h5>
                <p class="small text-muted mb-0">Small 1.5-ton pickups for rapid, quick-dispatch loads. Ideal for urgent market sales, smallholder farmers, and short-distance transits.</p>
            </div>
        </div>
        
        <!-- Service 4 -->
        <div class="col-md-6 col-lg-3">
            <div class="glass-card h-100 p-4">
                <div class="stats-icon green mb-3">
                    <i class="fa-solid fa-users-viewfinder"></i>
                </div>
                <h5 class="fw-bold card-title">Load Pooling</h5>
                <p class="small text-muted mb-0">Shared logistics options allowing small-scale remote farmers to pool load capacities, share vehicle route slots, and divide transport costs.</p>
            </div>
        </div>
    </div>

    <!-- Optimization Highlight -->
    <div class="row align-items-center g-5 mt-4">
        <div class="col-lg-6">
            <h2 class="fw-bold text-primary mb-3">Powered by Smart Route Optimization</h2>
            <p class="text-secondary">
                Our platform does not just match trucks; it analyzes current weather patterns, road incline parameters, rural bottleneck databases, and city entrance restrictions. 
            </p>
            <p class="text-secondary">
                This helps transport providers decrease fuel consumption by up to 15% and ensures perishable farm items arrive on time, reducing waste and maximizing market sale values.
            </p>
        </div>
        <div class="col-lg-6">
            <div class="p-4 border rounded-4 bg-white shadow-sm">
                <h5 class="fw-bold text-success mb-3"><i class="fa-solid fa-bolt me-2"></i>Smart Routing Engine Features</h5>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2 d-flex gap-2 align-items-center">
                        <i class="fa-solid fa-square-check text-success"></i>
                        <span>Alternative path mapping for monsoon mud-blocks.</span>
                    </li>
                    <li class="mb-2 d-flex gap-2 align-items-center">
                        <i class="fa-solid fa-square-check text-success"></i>
                        <span>Dynamic toll-road avoidance configurations.</span>
                    </li>
                    <li class="mb-2 d-flex gap-2 align-items-center">
                        <i class="fa-solid fa-square-check text-success"></i>
                        <span>Multi-stop crop collection planning.</span>
                    </li>
                    <li class="mb-2 d-flex gap-2 align-items-center">
                        <i class="fa-solid fa-square-check text-success"></i>
                        <span>Real-time fuel efficiency analysis metrics.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
