// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\js\map.js

// Standard route coordinate lists for our 3 demo cities
const DEMO_ROUTES = {
    nagpur_pune: [
        [21.1458, 79.0882], // Nagpur
        [20.7453, 78.6023], 
        [20.5937, 78.9629],
        [20.3012, 78.1254],
        [19.9755, 77.9472],
        [19.4589, 76.8856],
        [19.0760, 74.8777], // Ahmednagar
        [18.8251, 74.4512],
        [18.5204, 73.8567]  // Pune
    ],
    bathinda_delhi: [
        [30.2110, 74.9454], // Bathinda
        [29.9695, 75.3873], // Mansa
        [29.6857, 76.3264], // Kaithal
        [29.3989, 76.6987], // Jind
        [28.9845, 77.0125], // Sonipat
        [28.7161, 77.1706]  // Delhi (Azadpur)
    ],
    coorg_mangalore: [
        [12.4244, 75.7382], // Coorg
        [12.5855, 75.5684], // Puttur
        [12.7214, 75.2154], // Bantwal
        [12.8701, 74.8801]  // Mangalore
    ]
};

// Initialize interactive demo map
function initTrackerMap(mapId, routeKey, startTrackingImmediately = false) {
    const route = DEMO_ROUTES[routeKey] || DEMO_ROUTES['nagpur_pune'];
    const startLoc = route[0];
    const endLoc = route[route.length - 1];
    
    // Create map
    const map = L.map(mapId).setView(startLoc, 7);
    
    // Add open street map tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    
    // Custom icons
    const farmIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/2829/2829816.png', // Farm icon
        iconSize: [35, 35],
        iconAnchor: [17, 35]
    });
    
    const warehouseIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/2897/2897818.png', // Warehouse icon
        iconSize: [35, 35],
        iconAnchor: [17, 35]
    });
    
    const truckIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/2554/2554978.png', // Truck icon
        iconSize: [40, 40],
        iconAnchor: [20, 20]
    });
    
    // Add Markers
    L.marker(startLoc, {icon: farmIcon}).addTo(map).bindPopup("<b>Pickup Location:</b> Farm").openPopup();
    L.marker(endLoc, {icon: warehouseIcon}).addTo(map).bindPopup("<b>Delivery Destination:</b> Market/Mandi");
    
    // Draw route polyline
    const polyline = L.polyline(route, {
        color: '#1A5F7A',
        weight: 5,
        opacity: 0.7,
        dashArray: '10, 10'
    }).addTo(map);
    
    // Fit map bounds
    map.fitBounds(polyline.getBounds(), {padding: [50, 50]});
    
    // Active delivery marker (animated truck)
    const truckMarker = L.marker(startLoc, {icon: truckIcon}).addTo(map);
    truckMarker.bindPopup("<b>Vehicle GPS Tracker</b><br>Speed: 45 km/h");
    
    if (startTrackingImmediately) {
        animateTruckAlongRoute(map, truckMarker, route);
    }
    
    return { map, truckMarker, route };
}

// Animate Truck Along Route simulation
function animateTruckAlongRoute(map, marker, route) {
    let index = 0;
    
    function move() {
        if (index >= route.length) {
            index = 0; // Loop tracking animation for visual demonstration
        }
        
        const nextCoord = route[index];
        marker.setLatLng(nextCoord);
        map.panTo(nextCoord);
        
        // Update dashboard status coords on page
        const latVal = document.getElementById('gps-lat');
        const lngVal = document.getElementById('gps-lng');
        const updatedTime = document.getElementById('gps-updated');
        
        if (latVal) latVal.textContent = nextCoord[0].toFixed(5);
        if (lngVal) lngVal.textContent = nextCoord[1].toFixed(5);
        if (updatedTime) {
            const now = new Date();
            updatedTime.textContent = now.toLocaleTimeString();
        }
        
        index++;
        
        // Trigger next location movement every 3 seconds
        setTimeout(move, 3000);
    }
    
    move();
}

// Simple Route Optimization Simulator showing steps
function simulateRouteOptimization(pickup, delivery, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    container.innerHTML = `
        <div class="d-flex align-items-center justify-content-center p-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Analyzing Routes...</span>
            </div>
            <span class="ms-3 fw-semibold">Analyzing traffic & route profiles...</span>
        </div>
    `;
    
    setTimeout(() => {
        container.innerHTML = `
            <div class="alert alert-success border-0 shadow-sm p-4 animate__animated animate__fadeIn">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-square-check me-2"></i>Route Optimized!</h5>
                <div class="row g-3">
                    <div class="col-md-6 border-end">
                        <p class="small mb-1 text-muted">Optimized Route Path</p>
                        <p class="fw-bold text-primary mb-0"><i class="fa-solid fa-map-pin me-2 text-danger"></i>${pickup} &rarr; ${delivery}</p>
                        <p class="small text-muted mb-0">via NH-44 Fast Corridor</p>
                    </div>
                    <div class="col-md-3 border-end text-center">
                        <p class="small mb-1 text-muted">Distance</p>
                        <p class="h4 fw-bold text-success mb-0" id="opt-dist">320 km</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <p class="small mb-1 text-muted">Estimated Duration</p>
                        <p class="h4 fw-bold text-success mb-0">6.5 Hours</p>
                    </div>
                </div>
                <div class="mt-3 bg-light p-2 rounded small text-dark d-flex align-items-center gap-2">
                    <i class="fa-solid fa-circle-info text-info"></i>
                    <span><strong>Note:</strong> Artificial Intelligence has selected this path to bypass 3 heavy rural bottlenecks.</span>
                </div>
            </div>
        `;
    }, 1500);
}
