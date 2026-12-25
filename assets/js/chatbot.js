/**
 * AI Roadside Assistance Chatbot Client
 * Handles:
 * - Live GPS Geolocation & Consent
 * - Asynchronous Chat Messaging to chat.php
 * - Google Map & Dynamic Marker Management
 * - Driving Directions Calculation
 * - Interactive Place Cards & Voice Input
 */

(function () {
    "use strict";

    // Application State
    var userCoords = { lat: 21.1702, lng: 72.8311 }; // Default Surat
    var locationGranted = false;
    var map = null;
    var userMarker = null;
    var serviceMarkers = [];
    var directionsRenderer = null;
    var directionsService = null;
    var infoWindow = null;
    var conversationHistory = [];
    var speechRecognition = null;
    var isListening = false;

    // DOM Elements
    var messagesContainer = null;
    var chatInput = null;
    var chatForm = null;
    var typingIndicator = null;
    var btnShareLocation = null;
    var locationStatusBadge = null;
    var btnVoiceInput = null;

    // Pulse SVG for user Live Location marker
    var liveRadarDotSvg = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
        '<svg width="36" height="36" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg">' +
        '  <circle cx="18" cy="18" r="7" fill="#0d6efd" fill-opacity="0.35">' +
        '    <animate attributeName="r" values="7;17;7" dur="2s" repeatCount="indefinite"/>' +
        '    <animate attributeName="fill-opacity" values="0.45;0;0.45" dur="2s" repeatCount="indefinite"/>' +
        '  </circle>' +
        '  <circle cx="18" cy="18" r="8" fill="#ffffff" stroke="#0d6efd" stroke-width="2.5"/>' +
        '  <circle cx="18" cy="18" r="4.5" fill="#0d6efd"/>' +
        '</svg>'
    );

    // Initialize Chatbot Application
    function initChatbot() {
        messagesContainer   = document.getElementById("chatMessages");
        chatInput           = document.getElementById("chatInputField");
        chatForm            = document.getElementById("chatInputForm");
        typingIndicator     = document.getElementById("chatTypingIndicator");
        btnShareLocation    = document.getElementById("btnShareLocation");
        locationStatusBadge = document.getElementById("locationStatusBadge");
        btnVoiceInput       = document.getElementById("btnVoiceInput");

        if (chatForm) {
            chatForm.addEventListener("submit", function (e) {
                e.preventDefault();
                handleFormSubmit();
            });
        }

        if (chatInput) {
            chatInput.addEventListener("keydown", function (e) {
                if (e.key === "Enter" && !e.shiftKey) {
                    e.preventDefault();
                    handleFormSubmit();
                }
            });
        }

        if (btnShareLocation) {
            btnShareLocation.addEventListener("click", function () {
                requestUserLocation(true);
            });
        }

        // Initialize Speech Recognition if supported
        initSpeechRecognition();

        // Bind quick action pills
        initQuickActionPills();

        // Setup mobile tab view toggles
        initMobileTabs();

        // Automatically attempt passive location fix
        requestUserLocation(false);

        // Expose initChatbotMap to window for Google Maps callback
        window.initChatbotMap = initChatbotMap;
        if (typeof google !== "undefined" && google.maps) {
            initChatbotMap();
        }
    }

    // Google Maps Initialization
    function initChatbotMap() {
        var mapEl = document.getElementById("chatbotMap");
        if (!mapEl || typeof google === "undefined" || !google.maps) return;

        try {
            map = new google.maps.Map(mapEl, {
                zoom: 14,
                center: userCoords,
                mapTypeControl: true,
                streetViewControl: false,
                fullscreenControl: true,
                zoomControl: true
            });

            infoWindow = new google.maps.InfoWindow();
            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer({
                map: map,
                suppressMarkers: false,
                polylineOptions: {
                    strokeColor: "#0d6efd",
                    strokeWeight: 5,
                    strokeOpacity: 0.8
                }
            });

            updateUserMapMarker();
        } catch (e) {
            console.warn("Chatbot map initialization error:", e);
        }
    }

    // Update or create User Live GPS Marker
    function updateUserMapMarker() {
        if (!map || typeof google === "undefined" || !google.maps) return;

        var latLng = new google.maps.LatLng(userCoords.lat, userCoords.lng);

        if (userMarker) {
            userMarker.setPosition(latLng);
        } else {
            userMarker = new google.maps.Marker({
                position: latLng,
                map: map,
                title: "Your Live Location",
                icon: {
                    url: liveRadarDotSvg,
                    scaledSize: new google.maps.Size(36, 36),
                    anchor: new google.maps.Point(18, 18)
                },
                zIndex: 999
            });

            userMarker.addListener("click", function () {
                if (infoWindow) {
                    infoWindow.setContent(
                        '<div style="padding:6px; font-family:sans-serif;">' +
                        '<strong class="text-primary"><i class="fas fa-satellite-dish me-1"></i> Your Location</strong><br>' +
                        '<small class="text-muted">Lat: ' + userCoords.lat.toFixed(6) + ', Lng: ' + userCoords.lng.toFixed(6) + '</small>' +
                        '</div>'
                    );
                    infoWindow.open(map, userMarker);
                }
            });
        }
    }

    // Request User GPS Location
    function requestUserLocation(isUserInitiated) {
        if (!navigator.geolocation) {
            handleLocationError("Geolocation is not supported by your browser.", isUserInitiated);
            return;
        }

        if (locationStatusBadge) {
            locationStatusBadge.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';
            locationStatusBadge.className = "badge bg-warning text-dark";
        }

        // Fast high-accuracy fix
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                applyLocationFix(pos.coords.latitude, pos.coords.longitude, isUserInitiated, "GPS");
            },
            function (err) {
                console.warn("High accuracy GPS fix failed, trying standard network location...", err);
                // Tier 2: Standard network accuracy
                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        applyLocationFix(pos.coords.latitude, pos.coords.longitude, isUserInitiated, "Network");
                    },
                    function (err2) {
                        console.warn("Browser geolocation unavailable, trying IP location fallback...", err2);
                        // Tier 3: IP Geolocation fallback
                        fetchIpLocation(isUserInitiated);
                    },
                    { enableHighAccuracy: false, timeout: 6000, maximumAge: 60000 }
                );
            },
            { enableHighAccuracy: true, timeout: 5000, maximumAge: 10000 }
        );

        // Continuous watchPosition
        try {
            navigator.geolocation.watchPosition(
                function (pos) {
                    userCoords.lat = pos.coords.latitude;
                    userCoords.lng = pos.coords.longitude;
                    locationGranted = true;
                    updateUserMapMarker();
                },
                function (wErr) {
                    console.warn("Watch position notification:", wErr);
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 5000 }
            );
        } catch (e) {}
    }

    // IP Geolocation Fallback
    function fetchIpLocation(isUserInitiated) {
        fetch("https://get.geojs.io/v1/ip/geo.json")
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.latitude && data.longitude) {
                    var lat = parseFloat(data.latitude);
                    var lng = parseFloat(data.longitude);
                    var city = data.city || "Detected City";
                    applyLocationFix(lat, lng, isUserInitiated, city);
                } else {
                    handleLocationError("Unable to acquire location coordinates.", isUserInitiated);
                }
            })
            .catch(function (e) {
                handleLocationError("Location request timed out. Please allow location access in your browser.", isUserInitiated);
            });
    }

    // Apply Location Coordinates
    function applyLocationFix(lat, lng, isUserInitiated, sourceName) {
        userCoords = { lat: lat, lng: lng };
        locationGranted = true;

        if (locationStatusBadge) {
            locationStatusBadge.innerHTML = '<i class="fas fa-check-circle me-1"></i> Live: ' + (sourceName || 'GPS') + ' (' + lat.toFixed(3) + ', ' + lng.toFixed(3) + ')';
            locationStatusBadge.className = "badge bg-success";
        }

        if (btnShareLocation) {
            btnShareLocation.classList.add("pill-location-active");
            btnShareLocation.innerHTML = '<i class="fas fa-map-marker-alt text-success"></i> Location Active';
        }

        if (map) {
            map.panTo(userCoords);
            map.setZoom(14);
            updateUserMapMarker();
        }

        if (isUserInitiated) {
            appendBotMessage(
                "📍 **Location Connected Successfully!**\n\n" +
                "I am now locked onto your coordinates (**" + lat.toFixed(4) + ", " + lng.toFixed(4) + "** - " + (sourceName || 'GPS') + ").\n" +
                "You can now ask me to find nearest hospitals, petrol pumps, mechanics, tyre repair, or towing services!"
            );
        }
    }

    // Handle Location Errors
    function handleLocationError(errorMsg, isUserInitiated) {
        locationGranted = false;
        if (locationStatusBadge) {
            locationStatusBadge.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> Location Not Shared';
            locationStatusBadge.className = "badge bg-secondary";
        }

        if (isUserInitiated) {
            appendBotMessage(
                "⚠️ **Location Access Needed**\n\n" +
                errorMsg + "\n" +
                "To locate emergency roadside services around you, please click the lock/settings icon in your browser address bar and choose **Allow Location**, then click **Share My Location** again."
            );
        }
    }

    // Speech-to-Text Setup
    function initSpeechRecognition() {
        var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRec || !btnVoiceInput) {
            if (btnVoiceInput) btnVoiceInput.style.display = "none";
            return;
        }

        try {
            speechRecognition = new SpeechRec();
            speechRecognition.continuous = false;
            speechRecognition.interimResults = false;
            speechRecognition.lang = "en-IN";

            speechRecognition.onstart = function () {
                isListening = true;
                btnVoiceInput.classList.add("listening");
                btnVoiceInput.title = "Listening... Speak now";
            };

            speechRecognition.onresult = function (event) {
                var transcript = event.results[0][0].transcript;
                if (chatInput && transcript) {
                    chatInput.value = transcript;
                    chatInput.focus();
                }
            };

            speechRecognition.onerror = function (event) {
                console.warn("Speech recognition error:", event.error);
                stopListening();
            };

            speechRecognition.onend = function () {
                stopListening();
            };

            btnVoiceInput.addEventListener("click", function () {
                if (isListening) {
                    speechRecognition.stop();
                    stopListening();
                } else {
                    speechRecognition.start();
                }
            });
        } catch (e) {
            console.warn("Speech recognition initialization error:", e);
        }
    }

    function stopListening() {
        isListening = false;
        if (btnVoiceInput) {
            btnVoiceInput.classList.remove("listening");
            btnVoiceInput.title = "Speak message";
        }
    }

    // Quick Action Pills
    function initQuickActionPills() {
        var pills = document.querySelectorAll(".quick-action-pill[data-query]");
        pills.forEach(function (pill) {
            pill.addEventListener("click", function () {
                var query = this.getAttribute("data-query");
                if (query) {
                    sendMessage(query);
                }
            });
        });
    }

    // Mobile View Toggle
    function initMobileTabs() {
        var tabChat = document.getElementById("mobileTabChat");
        var tabMap = document.getElementById("mobileTabMap");
        var chatCol = document.getElementById("chatColumn");
        var mapCol = document.getElementById("mapColumn");

        if (tabChat && tabMap && chatCol && mapCol) {
            tabChat.addEventListener("click", function () {
                tabChat.classList.add("active");
                tabMap.classList.remove("active");
                chatCol.classList.remove("mobile-hidden");
                mapCol.classList.add("mobile-hidden");
            });

            tabMap.addEventListener("click", function () {
                tabMap.classList.add("active");
                tabChat.classList.remove("active");
                mapCol.classList.remove("mobile-hidden");
                chatCol.classList.add("mobile-hidden");
                if (map && typeof google !== "undefined") {
                    google.maps.event.trigger(map, "resize");
                    map.panTo(userCoords);
                }
            });
        }
    }

    // Handle Form Submit
    function handleFormSubmit() {
        if (!chatInput) return;
        var text = chatInput.value.trim();
        if (!text) return;
        chatInput.value = "";
        sendMessage(text);
    }

    // Send Message to chat.php
    function sendMessage(text) {
        appendUserMessage(text);
        showTypingIndicator();

        var payload = {
            message: text,
            latitude: locationGranted ? userCoords.lat : null,
            longitude: locationGranted ? userCoords.lng : null,
            location_granted: locationGranted,
            history: conversationHistory
        };

        fetch("chat.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: json_encode_safe(payload)
        })
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                hideTypingIndicator();
                handleBotResponse(data);
            })
            .catch(function (err) {
                hideTypingIndicator();
                console.error("Chat communication error:", err);
                appendBotMessage(
                    "⚠️ **Network Error**\n\n" +
                    "Unable to reach the roadside assistant backend. Please check your connection and try again."
                );
            });
    }

    // Helper JSON encoder
    function json_encode_safe(obj) {
        try {
            return JSON.stringify(obj);
        } catch (e) {
            return "{}";
        }
    }

    // Handle Bot Response Payload
    function handleBotResponse(data) {
        if (!data || data.status === "error") {
            appendBotMessage(data.reply || "An error occurred while processing your request.");
            return;
        }

        var replyText = data.reply || "";
        var action = data.action || null;
        var places = Array.isArray(data.places) ? data.places : [];
        var isEmergency = !!data.emergency;

        // Render Bot text bubble
        appendBotMessage(replyText, places, isEmergency);

        // Update history
        conversationHistory.push({ role: "assistant", content: replyText });

        // Update Interactive Google Map if places were returned
        if (places.length > 0) {
            renderPlacesOnMap(places, action);
        }

        // If action is location request, emphasize Share Location pill
        if (action === "request_location" && btnShareLocation) {
            btnShareLocation.classList.add("btn-pulse");
            setTimeout(function () {
                btnShareLocation.classList.remove("btn-pulse");
            }, 3000);
        }
    }

    // Render Places onto Google Map
    function renderPlacesOnMap(places, actionType) {
        if (!map || typeof google === "undefined" || !google.maps) return;

        // Clear existing markers
        clearServiceMarkers();

        if (places.length === 0) return;

        var bounds = new google.maps.LatLngBounds();
        bounds.extend(new google.maps.LatLng(userCoords.lat, userCoords.lng));

        // Determine Pin Icon color & symbol
        var pinColor = getActionPinColor(actionType);

        places.slice(0, 20).forEach(function (place, index) {
            var latLng = new google.maps.LatLng(place.lat, place.lng);
            bounds.extend(latLng);

            var markerIcon = {
                path: google.maps.SymbolPath.CIRCLE,
                fillColor: pinColor,
                fillOpacity: 0.95,
                strokeWeight: 2,
                strokeColor: "#ffffff",
                scale: 9
            };

            var marker = new google.maps.Marker({
                position: latLng,
                map: map,
                title: place.name,
                icon: markerIcon,
                zIndex: 10 + index
            });

            marker.addListener("click", function () {
                openPlaceInfoWindow(place, marker);
            });

            serviceMarkers.push({
                marker: marker,
                place: place
            });
        });

        // Fit map bounds to encompass user and nearby places
        map.fitBounds(bounds, { top: 40, bottom: 40, left: 40, right: 40 });
    }

    // Get color for action marker
    function getActionPinColor(actionType) {
        if (!actionType) return "#0d6efd";
        if (actionType.indexOf("hospital") !== -1) return "#dc3545"; // Red
        if (actionType.indexOf("petrol") !== -1) return "#f59e0b";   // Orange
        if (actionType.indexOf("police") !== -1) return "#3b82f6";   // Blue
        if (actionType.indexOf("mechanic") !== -1) return "#10b981"; // Green
        if (actionType.indexOf("tyre") !== -1) return "#06b6d4";     // Cyan
        if (actionType.indexOf("towing") !== -1) return "#8b5cf6";   // Purple
        return "#0d6efd";
    }

    // Clear service markers
    function clearServiceMarkers() {
        serviceMarkers.forEach(function (item) {
            if (item.marker) item.marker.setMap(null);
        });
        serviceMarkers = [];
        if (directionsRenderer) {
            directionsRenderer.set('directions', null);
        }
    }

    // Open Place InfoWindow
    function openPlaceInfoWindow(place, marker) {
        if (!infoWindow || !map) return;

        var phoneHtml = place.phone ? ('<div class="mt-1"><i class="fas fa-phone-alt text-success me-1"></i> <a href="tel:' + escapeHtml(place.phone) + '" class="fw-bold">' + escapeHtml(place.phone) + '</a></div>') : '';
        var distHtml = place.distanceKm ? ('<span class="badge bg-primary ms-1">' + place.distanceKm + ' km</span>') : '';

        var content =
            '<div style="max-width:260px; padding:6px; font-family:sans-serif;">' +
            '<div class="fw-bold fs-6 text-dark">' + escapeHtml(place.name) + distHtml + '</div>' +
            '<div class="small text-muted mt-1">' + escapeHtml(place.address || '') + '</div>' +
            phoneHtml +
            '<div class="mt-2 pt-2 border-top d-flex gap-1">' +
            '<button type="button" class="btn btn-sm btn-primary w-100" onclick="window.chatbotGetDirections(' + place.lat + ', ' + place.lng + ', \'' + escapeJsString(place.name) + '\')">' +
            '<i class="fas fa-directions me-1"></i> Directions</button>' +
            '</div>' +
            '</div>';

        infoWindow.setContent(content);
        infoWindow.open(map, marker);
    }

    // Global helper to focus place from chat card
    window.chatbotFocusPlace = function (lat, lng, name) {
        if (!map) return;
        var latLng = new google.maps.LatLng(lat, lng);
        map.panTo(latLng);
        map.setZoom(16);

        // Find marker and trigger click
        for (var i = 0; i < serviceMarkers.length; i++) {
            var item = serviceMarkers[i];
            if (Math.abs(item.place.lat - lat) < 0.0001 && Math.abs(item.place.lng - lng) < 0.0001) {
                openPlaceInfoWindow(item.place, item.marker);
                break;
            }
        }

        // On mobile, switch to map tab
        var tabMap = document.getElementById("mobileTabMap");
        if (tabMap && window.innerWidth < 992) {
            tabMap.click();
        }
    };

    // Global helper to calculate directions
    window.chatbotGetDirections = function (destLat, destLng, destName) {
        if (!directionsService || !directionsRenderer) {
            // Fallback to Google Maps navigation URL
            var gMapsUrl = "https://www.google.com/maps/dir/?api=1&origin=" + userCoords.lat + "," + userCoords.lng + "&destination=" + destLat + "," + destLng;
            window.open(gMapsUrl, "_blank");
            return;
        }

        var request = {
            origin: new google.maps.LatLng(userCoords.lat, userCoords.lng),
            destination: new google.maps.LatLng(destLat, destLng),
            travelMode: google.maps.TravelMode.DRIVING
        };

        directionsService.route(request, function (result, status) {
            if (status === google.maps.DirectionsStatus.OK) {
                directionsRenderer.setDirections(result);
                var route = result.routes[0].legs[0];
                var distText = route.distance.text;
                var durText = route.duration.text;

                var banner = document.getElementById("mapRouteInfoBanner");
                if (banner) {
                    banner.innerHTML =
                        '<div class="d-flex justify-content-between align-items-center">' +
                        '<div><strong>Route to: ' + escapeHtml(destName) + '</strong><br>' +
                        '<small class="text-muted"><i class="fas fa-road me-1"></i> ' + distText + ' &bull; <i class="fas fa-clock me-1"></i> ' + durText + '</small></div>' +
                        '<a href="https://www.google.com/maps/dir/?api=1&origin=' + userCoords.lat + ',' + userCoords.lng + '&destination=' + destLat + ',' + destLng + '" target="_blank" class="btn btn-sm btn-outline-primary">' +
                        '<i class="fas fa-external-link-alt me-1"></i> Open Google Maps</a>' +
                        '</div>';
                    banner.style.display = "block";
                }

                // Switch to map tab on mobile
                var tabMap = document.getElementById("mobileTabMap");
                if (tabMap && window.innerWidth < 992) {
                    tabMap.click();
                }
            } else {
                console.warn("Directions request failed:", status);
                var gMapsUrl = "https://www.google.com/maps/dir/?api=1&origin=" + userCoords.lat + "," + userCoords.lng + "&destination=" + destLat + "," + destLng;
                window.open(gMapsUrl, "_blank");
            }
        });
    };

    // UI Message Appending Helpers
    function appendUserMessage(text) {
        if (!messagesContainer) return;
        var row = document.createElement("div");
        row.className = "chat-bubble-row user-row";

        var bubble = document.createElement("div");
        bubble.className = "chat-bubble chat-bubble-user";
        bubble.innerHTML = formatMarkdown(escapeHtml(text)) + '<div class="chat-time">' + getCurrentTimeString() + '</div>';

        row.appendChild(bubble);
        messagesContainer.appendChild(row);
        scrollToBottom();

        conversationHistory.push({ role: "user", content: text });
    }

    function appendBotMessage(text, places, isEmergency) {
        if (!messagesContainer) return;
        var row = document.createElement("div");
        row.className = "chat-bubble-row bot-row";

        var avatar = document.createElement("div");
        avatar.className = "chatbot-avatar flex-shrink-0";
        avatar.innerHTML = '<i class="fas fa-robot"></i>';

        var bubble = document.createElement("div");
        bubble.className = "chat-bubble chat-bubble-bot flex-grow-1";

        var html = "";
        if (isEmergency) {
            html +=
                '<div class="emergency-callout mb-2">' +
                '<strong class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i> Immediate Safety Notice:</strong><br>' +
                '<small class="text-dark">Dial <strong>112</strong> (National Emergency) or <strong>108</strong> (Ambulance) immediately. Personal safety comes first!</small>' +
                '</div>';
        }

        html += formatMarkdown(escapeHtml(text));

        // Append Rich Place Cards if available
        if (places && places.length > 0) {
            html += '<div class="place-card-list mt-3">';
            places.slice(0, 5).forEach(function (place) {
                var phoneBtn = place.phone ? ('<a href="tel:' + escapeHtml(place.phone) + '" class="btn btn-sm btn-outline-success btn-place-action"><i class="fas fa-phone-alt"></i> Call (' + escapeHtml(place.phone) + ')</a>') : '';
                var distText = place.distanceKm ? (place.distanceKm + ' km') : '-- km';

                html +=
                    '<div class="place-card">' +
                    '<div class="place-card-title">' +
                    '<span>' + escapeHtml(place.name) + '</span>' +
                    '<span class="place-card-dist"><i class="fas fa-location-arrow me-1"></i>' + distText + '</span>' +
                    '</div>' +
                    '<div class="place-card-addr">' + escapeHtml(place.address || '') + '</div>' +
                    '<div class="place-card-actions">' +
                    '<button type="button" class="btn btn-sm btn-primary btn-place-action" onclick="window.chatbotFocusPlace(' + place.lat + ', ' + place.lng + ', \'' + escapeJsString(place.name) + '\')">' +
                    '<i class="fas fa-map-marked-alt"></i> View on Map</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary btn-place-action" onclick="window.chatbotGetDirections(' + place.lat + ', ' + place.lng + ', \'' + escapeJsString(place.name) + '\')">' +
                    '<i class="fas fa-directions"></i> Directions</button>' +
                    phoneBtn +
                    '</div>' +
                    '</div>';
            });
            html += '</div>';
        }

        html += '<div class="chat-time">' + getCurrentTimeString() + '</div>';
        bubble.innerHTML = html;

        row.appendChild(avatar);
        row.appendChild(bubble);
        messagesContainer.appendChild(row);
        scrollToBottom();
    }

    function showTypingIndicator() {
        if (!typingIndicator || !messagesContainer) return;
        messagesContainer.appendChild(typingIndicator);
        typingIndicator.style.display = "inline-flex";
        scrollToBottom();
    }

    function hideTypingIndicator() {
        if (!typingIndicator) return;
        typingIndicator.style.display = "none";
    }

    function scrollToBottom() {
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
    }

    function getCurrentTimeString() {
        var now = new Date();
        var hours = now.getHours();
        var minutes = now.getMinutes();
        var ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12;
        minutes = minutes < 10 ? '0' + minutes : minutes;
        return hours + ':' + minutes + ' ' + ampm;
    }

    // Markdown Formatter (Bold, Bullet Points, Code, Links)
    function formatMarkdown(text) {
        if (!text) return "";
        return text
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/•\s*(.*?)(?=(\n|$))/g, '<div class="d-flex gap-1 align-items-baseline mb-1"><i class="fas fa-angle-right text-primary me-1"></i><span>$1</span></div>')
            .replace(/\n/g, '<br>');
    }

    function escapeHtml(str) {
        if (!str) return "";
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function escapeJsString(str) {
        if (!str) return "";
        return String(str).replace(/'/g, "\\'").replace(/"/g, '\\"');
    }

    // Recenter Live Location on Map
    window.chatbotRecenterMap = function () {
        if (map) {
            map.panTo(userCoords);
            map.setZoom(15);
            if (userMarker) {
                userMarker.setAnimation(google.maps.Animation.BOUNCE);
                setTimeout(function () {
                    userMarker.setAnimation(null);
                }, 1400);
            }
        }
    };

    // DOM Ready
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initChatbot);
    } else {
        initChatbot();
    }
})();
