<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\faq.php

require_once 'includes/header.php';
?>

<div class="container py-5" style="max-width: 800px;">
    <div class="text-center mb-5">
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-2"><i class="fa-solid fa-circle-question me-1"></i> FAQ</span>
        <h1 class="fw-bold text-gradient">Frequently Asked Questions</h1>
        <p class="text-secondary">Have questions about booking, payments, or live tracking? Find your answers below.</p>
    </div>
    
    <div class="accordion" id="faqAccordion">
        <!-- FAQ 1 -->
        <div class="accordion-item glass-card mb-3 border">
            <h2 class="accordion-header" id="headingOne">
                <button class="accordion-button fw-bold text-primary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne" style="background: transparent; box-shadow: none;">
                    How is the booking price calculated?
                </button>
            </h2>
            <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary small">
                    Pricing is calculated dynamically based on three main parameters: distance in kilometers, total weight of the crop in tons, and the type of vehicle required. Refrigerated trucks have a slightly higher base price due to cooling fuel consumption. Platform base settings are defined in the Admin Control Room (e.g., $15/km base fee).
                </div>
            </div>
        </div>
        
        <!-- FAQ 2 -->
        <div class="accordion-item glass-card mb-3 border">
            <h2 class="accordion-header" id="headingTwo">
                <button class="accordion-button fw-bold text-primary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo" style="background: transparent; box-shadow: none;">
                    Can I track my crops in real-time?
                </button>
            </h2>
            <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary small">
                    Yes! Once a transport provider accepts your request and allocates a vehicle, the trip status changes to "Allocated" and then "In Transit". In your Farmer Dashboard, click on "Track" to view the live GPS coordinate tracker simulation, which receives coordinate packets from the driver's device map.
                </div>
            </div>
        </div>
        
        <!-- FAQ 3 -->
        <div class="accordion-item glass-card mb-3 border">
            <h2 class="accordion-header" id="headingThree">
                <button class="accordion-button fw-bold text-primary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree" style="background: transparent; box-shadow: none;">
                    How do transport providers receive payouts?
                </button>
            </h2>
            <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary small">
                    When the delivery is marked as "Completed" by the driver, a payment record updates to "Paid". Payouts are made directly to the provider's wallet balance after deducting a small platform commission (10% standard rate). Admins can inspect transactions in the payments log.
                </div>
            </div>
        </div>
        
        <!-- FAQ 4 -->
        <div class="accordion-item glass-card mb-3 border">
            <h2 class="accordion-header" id="headingFour">
                <button class="accordion-button fw-bold text-primary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour" style="background: transparent; box-shadow: none;">
                    What happens if road blockages occur?
                </button>
            </h2>
            <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary small">
                    Our platform includes a route optimization module. Drivers are notified of weather alerts or path mudding. If a blockage is registered, the optimization engine re-calculates the coordinate set to navigate safely around the rural blockages, preventing cargo spoilage.
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
