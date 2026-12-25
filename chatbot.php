<?php
require_once "config/database.php";
require_once "config/ai_config.php";

// Allow guest roadside emergency access or logged in user
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "includes/header.php";
include "includes/navbar.php";
?>

<!-- Chatbot Custom Styles -->
<link rel="stylesheet" href="assets/css/chatbot.css?v=<?= time() ?>">

<div class="container-fluid py-3 px-lg-4">
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                <i class="fas fa-robot text-primary"></i>
                <span>Roadside AI Assistant</span>
            </h4>
            <small class="text-muted">Intelligent AI Chatbot for Emergency, Breakdown, Fuel & Repair Assistance</small>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span id="locationStatusBadge" class="badge bg-secondary py-2 px-3 shadow-sm" style="font-size: 13px;">
                <i class="fas fa-map-marker-alt me-1"></i> Detecting Location...
            </span>
            <a href="tel:112" class="btn btn-sm btn-danger fw-bold d-flex align-items-center gap-1 shadow-sm px-3">
                <i class="fas fa-phone-alt"></i> Call 112 (Emergency)
            </a>
        </div>
    </div>

    <!-- Mobile View Tabs (Shown on small screens) -->
    <div class="mobile-view-tabs d-lg-none">
        <button type="button" class="mobile-view-tab active" id="mobileTabChat">
            <i class="fas fa-comment-dots me-1"></i> AI Chat
        </button>
        <button type="button" class="mobile-view-tab" id="mobileTabMap">
            <i class="fas fa-map-marked-alt me-1"></i> Live Map
        </button>
    </div>

    <div class="row g-3">
        <!-- Left Column: AI Chatbot Window -->
        <div class="col-lg-7" id="chatColumn">
            <div class="chatbot-container">
                <!-- Chat Header -->
                <div class="chatbot-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="chatbot-avatar">
                            <i class="fas fa-robot"></i>
                            <span class="chatbot-avatar-online" title="AI Assistant Online"></span>
                        </div>
                        <div>
                            <div class="fw-bold fs-6">Roadie AI</div>
                            <small class="text-white-50 d-flex align-items-center gap-1">
                                <span class="live-pulse-dot" style="background:#20c997; width:7px; height:7px;"></span>
                                Active Roadside Support
                            </small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-light py-1 px-2" title="Clear Chat History" onclick="window.location.reload();">
                            <i class="fas fa-redo-alt"></i>
                        </button>
                    </div>
                </div>

                <!-- Quick Action Pills Bar -->
                <div class="chatbot-quick-actions">
                    <button type="button" class="quick-action-pill pill-emergency" data-query="Help! I have an emergency accident situation!">
                        <i class="fas fa-ambulance"></i> Emergency (112)
                    </button>
                    <button type="button" class="quick-action-pill" data-query="Find the nearest hospital">
                        <i class="fas fa-hospital text-danger"></i> Hospital
                    </button>
                    <button type="button" class="quick-action-pill" data-query="Find the nearest petrol pump">
                        <i class="fas fa-gas-pump text-warning"></i> Petrol Pump
                    </button>
                    <button type="button" class="quick-action-pill" data-query="Find nearby police station">
                        <i class="fas fa-shield-alt text-primary"></i> Police Station
                    </button>
                    <button type="button" class="quick-action-pill" data-query="My bike has broken down. Find a nearby mechanic">
                        <i class="fas fa-wrench text-success"></i> Mechanic
                    </button>
                    <button type="button" class="quick-action-pill" data-query="I have a flat tyre. Find nearby puncture repair">
                        <i class="fas fa-circle-notch text-info"></i> Flat Tyre
                    </button>
                    <button type="button" class="quick-action-pill" data-query="My car won't start. Find nearby towing service">
                        <i class="fas fa-truck-pickup text-secondary"></i> Towing
                    </button>
                    <button type="button" class="quick-action-pill" id="btnShareLocation" title="Share current GPS location">
                        <i class="fas fa-map-marker-alt text-danger"></i> Share My Location
                    </button>
                </div>

                <!-- Scrollable Messages Container -->
                <div class="chatbot-messages" id="chatMessages">
                    <!-- Default Bot Greeting -->
                    <div class="chat-bubble-row bot-row">
                        <div class="chatbot-avatar flex-shrink-0">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="chat-bubble chat-bubble-bot flex-grow-1">
                            <div>Hello! I am <strong>Roadie</strong>, your AI-Powered Roadside Assistance Assistant. 🚗</div>
                            <div class="mt-2">I can find real emergency & repair services near your current GPS location:</div>
                            <div class="mt-1">
                                <div class="d-flex gap-1 align-items-baseline mb-1"><i class="fas fa-angle-right text-primary me-1"></i><span>🏥 <strong>Nearest Hospitals & Trauma Centers</strong></span></div>
                                <div class="d-flex gap-1 align-items-baseline mb-1"><i class="fas fa-angle-right text-primary me-1"></i><span>⛽ <strong>Petrol Pumps & CNG Stations</strong></span></div>
                                <div class="d-flex gap-1 align-items-baseline mb-1"><i class="fas fa-angle-right text-primary me-1"></i><span>👮 <strong>Police Stations & Outposts</strong></span></div>
                                <div class="d-flex gap-1 align-items-baseline mb-1"><i class="fas fa-angle-right text-primary me-1"></i><span>🔧 <strong>Automobile Mechanics & Garages</strong></span></div>
                                <div class="d-flex gap-1 align-items-baseline mb-1"><i class="fas fa-angle-right text-primary me-1"></i><span>🛞 <strong>Tyre Puncture & Wheel Repair</strong></span></div>
                                <div class="d-flex gap-1 align-items-baseline mb-1"><i class="fas fa-angle-right text-primary me-1"></i><span>🚜 <strong>24x7 Vehicle Towing Services</strong></span></div>
                            </div>
                            <div class="alert alert-primary py-2 px-3 mt-2 mb-0 small">
                                <i class="fas fa-info-circle me-1"></i> Please click <strong>"Share My Location"</strong> above so I can find services around your exact position!
                            </div>
                            <div class="chat-time"><?= date("h:i A") ?></div>
                        </div>
                    </div>

                    <!-- Typing Indicator Element -->
                    <div class="typing-indicator" id="chatTypingIndicator" style="display: none;">
                        <span class="typing-dot"></span>
                        <span class="typing-dot"></span>
                        <span class="typing-dot"></span>
                    </div>
                </div>

                <!-- Chat Input Form -->
                <form id="chatInputForm" class="chatbot-input-bar">
                    <button type="button" class="btn-chat-mic" id="btnVoiceInput" title="Speak message (Microphone)">
                        <i class="fas fa-microphone"></i>
                    </button>

                    <input
                        type="text"
                        id="chatInputField"
                        class="form-control chatbot-input-field flex-grow-1"
                        placeholder="Ask anything... (e.g., 'Find nearest hospital', 'Flat tyre', 'Need towing')"
                        autocomplete="off"
                        required>

                    <button type="submit" class="btn-chat-send" id="btnChatSend" title="Send message">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Right Column: Interactive Google Map & Directions -->
        <div class="col-lg-5" id="mapColumn">
            <div class="chat-map-panel">
                <div class="chat-map-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-map-marked-alt text-primary"></i>
                        <span class="fw-bold">Interactive Service Map</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-light py-1 px-2" onclick="chatbotRecenterMap();" title="Recenter on your location">
                        <i class="fas fa-crosshairs me-1"></i> My Location
                    </button>
                </div>

                <!-- Active Driving Route Info Banner (Hidden until route calculated) -->
                <div id="mapRouteInfoBanner" class="p-2 px-3 bg-light border-bottom border-primary" style="display: none;"></div>

                <!-- Google Map Canvas -->
                <div id="chatbotMap"></div>

                <!-- Map Footer Bar -->
                <div class="chat-map-footer">
                    <div class="text-muted small">
                        <span class="badge bg-danger me-1">Hospitals</span>
                        <span class="badge bg-warning text-dark me-1">Petrol</span>
                        <span class="badge bg-success me-1">Mechanics</span>
                        <span class="badge bg-secondary">Towing</span>
                    </div>
                    <a href="map.php" class="btn btn-sm btn-outline-primary fw-bold">
                        <i class="fas fa-external-link-alt me-1"></i> Full Live Navigation
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load Chatbot Client Controller -->
<script src="assets/js/chatbot.js?v=<?= time() ?>"></script>

<script>
// Bind Google Maps initMap callback specifically for chatbot page
window.initMap = function() {
    if (window.initChatbotMap) {
        window.initChatbotMap();
    }
};
</script>

<?php
include "includes/footer.php";
?>
