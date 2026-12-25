var map = window.map || null;
var marker = window.marker || null;
var dashboardSearchMarker = null;
var dashboardInfoWindow = null;
var dashboardRoutePolyline = null;
var dashboardSuggestTimer = null;
var defaultDashboardLocation = { lat: 21.1702, lng: 72.8311 }; // Surat, Gujarat default
var lastDashboardUserPos = null;

function getDashboardUserPosition() {
    return lastDashboardUserPos || defaultDashboardLocation;
}

// Initialize Google Map for Dashboard (used on dashboard.php)
function initDashboardMap() {
    const mapElement = document.getElementById("map");
    if (!mapElement) return;

    const defaultLocation = getDashboardUserPosition();

    map = new google.maps.Map(mapElement, {
        zoom: 14,
        center: defaultLocation,
        mapTypeControl: true,
        streetViewControl: false
    });

    const liveDotSvg = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
        '<svg width="36" height="36" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg">' +
        '  <circle cx="18" cy="18" r="7" fill="#1a73e8" fill-opacity="0.35">' +
        '    <animate attributeName="r" values="7;16;7" dur="2s" repeatCount="indefinite"/>' +
        '    <animate attributeName="fill-opacity" values="0.45;0;0.45" dur="2s" repeatCount="indefinite"/>' +
        '  </circle>' +
        '  <circle cx="18" cy="18" r="8" fill="#ffffff" stroke="#1a73e8" stroke-width="2"/>' +
        '  <circle cx="18" cy="18" r="4.5" fill="#1a73e8"/>' +
        '</svg>'
    );

    marker = new google.maps.Marker({
        position: defaultLocation,
        map: map,
        title: "Live Location",
        icon: {
            url: liveDotSvg,
            scaledSize: new google.maps.Size(36, 36),
            anchor: new google.maps.Point(18, 18)
        },
        zIndex: 999
    });

    dashboardInfoWindow = new google.maps.InfoWindow();

    marker.addListener("click", function () {
        const pos = getDashboardUserPosition();
        if (dashboardInfoWindow) {
            dashboardInfoWindow.setContent(
                '<div style="padding:6px; font-family:sans-serif;">' +
                '<strong class="text-primary"><i class="fas fa-satellite-dish text-success me-1"></i> Live Location</strong><br>' +
                '<small class="text-muted">Lat: ' + pos.lat.toFixed(6) + ', Lng: ' + pos.lng.toFixed(6) + '</small>' +
                '</div>'
            );
            dashboardInfoWindow.open(map, marker);
        }
    });

    // Setup search on dashboard if present
    initDashboardSearchAutocomplete();

    // Start tracking GPS
    getDashboardCurrentLocation();
}

// Recenter Live Location on Dashboard Map
function recenterDashboardLiveLocation() {
    const pos = getDashboardUserPosition();
    if (map) {
        map.panTo(pos);
        map.setZoom(16);
    }
}
window.recenterDashboardLiveLocation = recenterDashboardLiveLocation;

// Ensure initMap is exposed for dashboard only when not on map.php (map.php handles its own navigation map)
if (document.getElementById("dashboardLocationSearch") || (!document.getElementById("locationSearch") && document.getElementById("map"))) {
    window.initMap = initDashboardMap;
}

// Initialize Autocomplete for Dashboard search
function initDashboardSearchAutocomplete() {
    const searchInput = document.getElementById("dashboardLocationSearch");
    if (!searchInput) return;

    try {
        if (google.maps.places && google.maps.places.Autocomplete) {
            const autocomplete = new google.maps.places.Autocomplete(searchInput, {
                fields: ["geometry", "name", "formatted_address"],
                componentRestrictions: { country: "in" }
            });

            if (map) {
                autocomplete.bindTo("bounds", map);
            }

            autocomplete.addListener("place_changed", function () {
                const place = autocomplete.getPlace();
                if (place && place.geometry && place.geometry.location) {
                    displayDashboardSearchResult({
                        lat: place.geometry.location.lat(),
                        lng: place.geometry.location.lng(),
                        name: place.name || searchInput.value,
                        address: place.formatted_address || place.name || "",
                        viewport: place.geometry.viewport
                    });
                } else {
                    searchLocationDashboard();
                }
            });
        }
    } catch(e) {
        console.warn("Places Autocomplete not available on dashboard:", e);
    }

    searchInput.addEventListener("keydown", function(e) {
        if (e.key === "Enter") {
            e.preventDefault();
            hideDashboardSuggestions();
            searchLocationDashboard();
        }
    });

    searchInput.addEventListener("input", function() {
        const query = this.value.trim();
        clearTimeout(dashboardSuggestTimer);
        if (query.length < 2) {
            hideDashboardSuggestions();
            return;
        }
        dashboardSuggestTimer = setTimeout(function() {
            fetchDashboardLiveSuggestions(query);
        }, 300);
    });

    document.addEventListener("click", function(e) {
        const list = document.getElementById("dashboardSearchResultsList");
        if (list && e.target !== searchInput && !list.contains(e.target)) {
            list.style.display = "none";
        }
    });
}

// Search location on Dashboard with proximity bias
function searchLocationDashboard() {
    const searchInput = document.getElementById("dashboardLocationSearch");
    if (!searchInput || !searchInput.value.trim()) {
        alert("Please enter a location to search.");
        return;
    }

    const query = searchInput.value.trim();
    hideDashboardSuggestions();

    const btn = document.getElementById("btnDashboardSearch");
    const originalBtn = btn ? btn.innerHTML : "";
    if (btn) {
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        btn.disabled = true;
    }

    function restoreBtn() {
        if (btn) {
            btn.innerHTML = originalBtn;
            btn.disabled = false;
        }
    }

    const userPos = getDashboardUserPosition();

    // Try Google Maps Geocoder first with proximity bounds
    let geocoder = null;
    try {
        geocoder = new google.maps.Geocoder();
    } catch(e) {}

    if (geocoder) {
        const req = {
            address: query,
            componentRestrictions: { country: "in" }
        };
        if (map && map.getBounds()) {
            req.bounds = map.getBounds();
        }

        geocoder.geocode(req, function(results, status) {
            if (status === google.maps.GeocoderStatus.OK && results && results.length > 0) {
                // Sort by distance to user
                results.sort(function(a, b) {
                    const distA = calculateDistanceScript(userPos.lat, userPos.lng, a.geometry.location.lat(), a.geometry.location.lng());
                    const distB = calculateDistanceScript(userPos.lat, userPos.lng, b.geometry.location.lat(), b.geometry.location.lng());
                    return distA - distB;
                });

                const item = results[0];
                displayDashboardSearchResult({
                    lat: item.geometry.location.lat(),
                    lng: item.geometry.location.lng(),
                    name: query,
                    address: item.formatted_address || query,
                    viewport: item.geometry.viewport
                });
                restoreBtn();
            } else {
                console.log("Google Geocoder on dashboard failed, fallback to nearby Nominatim...");
                searchWithNominatimDashboard(query, restoreBtn);
            }
        });
    } else {
        searchWithNominatimDashboard(query, restoreBtn);
    }
}

// Nominatim search fallback for Dashboard with nearby viewbox & distance sorting
function searchWithNominatimDashboard(query, callback) {
    const userPos = getDashboardUserPosition();
    const delta = 1.0;
    const minLon = (userPos.lng - delta).toFixed(4);
    const maxLon = (userPos.lng + delta).toFixed(4);
    const minLat = (userPos.lat - delta).toFixed(4);
    const maxLat = (userPos.lat + delta).toFixed(4);

    const url = "https://nominatim.openstreetmap.org/search?format=json&limit=10&countrycodes=in" +
                "&viewbox=" + minLon + "," + maxLat + "," + maxLon + "," + minLat +
                "&bounded=0&q=" + encodeURIComponent(query);

    fetch(url, { headers: { "Accept": "application/json" } })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data && data.length > 0) {
            // Sort closest first
            data.sort(function(a, b) {
                const distA = calculateDistanceScript(userPos.lat, userPos.lng, parseFloat(a.lat), parseFloat(a.lon));
                const distB = calculateDistanceScript(userPos.lat, userPos.lng, parseFloat(b.lat), parseFloat(b.lon));
                return distA - distB;
            });

            const closest = data[0];
            displayDashboardSearchResult({
                lat: parseFloat(closest.lat),
                lng: parseFloat(closest.lon),
                name: query,
                address: closest.display_name
            });
        } else {
            alert("Location '" + query + "' not found nearby.");
        }
    })
    .catch(function(err) {
        console.error("Dashboard search error:", err);
        alert("Search failed. Please check your network connection.");
    })
    .finally(function() {
        if (typeof callback === "function") callback();
    });
}

// Display Searched Result on Dashboard Map with driving distance and route
function displayDashboardSearchResult(placeData) {
    if (!map) return;

    const userPos = getDashboardUserPosition();
    const latLng = new google.maps.LatLng(placeData.lat, placeData.lng);

    // Fit bounds for user position and target
    const bounds = new google.maps.LatLngBounds();
    bounds.extend(new google.maps.LatLng(userPos.lat, userPos.lng));
    bounds.extend(latLng);
    map.fitBounds(bounds);

    if (dashboardSearchMarker) {
        dashboardSearchMarker.setMap(null);
    }

    dashboardSearchMarker = new google.maps.Marker({
        position: latLng,
        map: map,
        title: placeData.name,
        animation: google.maps.Animation.DROP,
        icon: {
            url: "https://maps.google.com/mapfiles/ms/icons/red-dot.png"
        }
    });

    const aerialKm = calculateDistanceScript(userPos.lat, userPos.lng, placeData.lat, placeData.lng);
    const aerialText = aerialKm < 1 ? (aerialKm * 1000).toFixed(0) + " m" : aerialKm.toFixed(2) + " km";

    // Update Dashboard Distance Pill & Bar immediately with aerial distance
    const dashPill = document.getElementById("dashboardDistancePill");
    const dashPillText = document.getElementById("dashboardDistanceText");
    if (dashPill && dashPillText) {
        dashPillText.innerHTML = '<i class="fas fa-location-arrow me-1"></i> ' + aerialText;
        dashPill.className = "input-group-text bg-primary text-white fw-bold";
        dashPill.style.display = "flex";
    }

    const dashBar = document.getElementById("dashboardDistanceBar");
    const dashBarDest = document.getElementById("dashBarDestName");
    const dashBarRoad = document.getElementById("dashBarRoadDist");
    const dashBarTime = document.getElementById("dashBarRoadTime");
    const dashBarAerial = document.getElementById("dashBarAerialDist");
    if (dashBar) {
        if (dashBarDest) dashBarDest.textContent = placeData.name || "Destination";
        if (dashBarRoad) dashBarRoad.textContent = aerialText;
        if (dashBarTime) dashBarTime.textContent = "Calculating...";
        if (dashBarAerial) dashBarAerial.textContent = aerialText;
        dashBar.style.display = "block";
    }

    // Immediate InfoWindow
    if (dashboardInfoWindow) {
        dashboardInfoWindow.setContent(
            '<div style="padding:4px;max-width:240px;">' +
            '<strong class="text-primary">' + escapeHtmlScript(placeData.name) + '</strong><br>' +
            '<small class="text-muted">' + escapeHtmlScript(placeData.address) + '</small><br>' +
            '<span class="badge bg-primary mt-1">' + aerialText + ' away</span>' +
            '</div>'
        );
        dashboardInfoWindow.open(map, dashboardSearchMarker);
    }

    const infoBadge = document.getElementById("dashboardSearchResultInfo");
    if (infoBadge) {
        infoBadge.innerHTML = '<strong><i class="fas fa-map-marker-alt text-danger"></i> ' +
            escapeHtmlScript(placeData.name) + '</strong>: ' +
            escapeHtmlScript(placeData.address) + ' &bull; <span class="badge bg-primary">' + aerialText + ' away</span>';
        infoBadge.style.display = "block";
    }

    // Fetch OSRM Road Route
    const osrmUrl = "https://router.project-osrm.org/route/v1/driving/" +
        userPos.lng + "," + userPos.lat + ";" + placeData.lng + "," + placeData.lat +
        "?overview=full&geometries=geojson";

    fetch(osrmUrl, { headers: { "Accept": "application/json" } })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data && data.routes && data.routes.length > 0) {
            const route = data.routes[0];
            const roadDistanceKm = (route.distance / 1000).toFixed(2);
            const roadDurationMins = Math.round(route.duration / 60);

            // Update Dashboard Distance Pill & Bar with road driving metrics
            if (dashPill && dashPillText) {
                dashPillText.innerHTML = '<i class="fas fa-road me-1"></i> ' + roadDistanceKm + ' km (~' + (roadDurationMins > 0 ? roadDurationMins + 'm' : '<1m') + ')';
                dashPill.className = "input-group-text bg-success text-white fw-bold";
            }
            if (dashBar) {
                if (dashBarRoad) dashBarRoad.textContent = roadDistanceKm + " km";
                if (dashBarTime) dashBarTime.textContent = (roadDurationMins > 0 ? "~" + roadDurationMins + " mins" : "< 1 min");
            }

            if (infoBadge) {
                infoBadge.innerHTML = '<strong><i class="fas fa-map-marker-alt text-danger"></i> ' +
                    escapeHtmlScript(placeData.name) + '</strong>: ' +
                    escapeHtmlScript(placeData.address) + '<br>' +
                    '<span class="badge bg-primary me-1"><i class="fas fa-road me-1"></i> Road: ' + roadDistanceKm + ' km</span>' +
                    '<span class="badge bg-success me-1"><i class="fas fa-clock me-1"></i> ~' + roadDurationMins + ' mins</span>' +
                    '<span class="text-muted small">(Direct: ' + aerialText + ')</span>';
            }

            if (dashboardInfoWindow) {
                dashboardInfoWindow.setContent(
                    '<div style="padding:4px;max-width:240px;">' +
                    '<strong class="text-primary">' + escapeHtmlScript(placeData.name) + '</strong><br>' +
                    '<small class="text-muted">' + escapeHtmlScript(placeData.address) + '</small><br>' +
                    '<span class="badge bg-primary mt-1"><i class="fas fa-road me-1"></i> ' + roadDistanceKm + ' km (~' + roadDurationMins + ' mins)</span>' +
                    '</div>'
                );
            }

            // Draw route polyline
            if (dashboardRoutePolyline) {
                dashboardRoutePolyline.setMap(null);
            }
            if (route.geometry && route.geometry.coordinates) {
                const path = route.geometry.coordinates.map(function(pt) {
                    return { lat: pt[1], lng: pt[0] };
                });
                dashboardRoutePolyline = new google.maps.Polyline({
                    path: path,
                    geodesic: true,
                    strokeColor: "#0d6efd",
                    strokeOpacity: 0.85,
                    strokeWeight: 4,
                    map: map
                });
            }
        }
    })
    .catch(function(err) {
        console.warn("Dashboard OSRM route error:", err);
    });
}

// Clear Search on Dashboard
function clearLocationDashboard() {
    if (dashboardSearchMarker) {
        dashboardSearchMarker.setMap(null);
        dashboardSearchMarker = null;
    }
    if (dashboardRoutePolyline) {
        dashboardRoutePolyline.setMap(null);
        dashboardRoutePolyline = null;
    }
    if (dashboardInfoWindow) {
        dashboardInfoWindow.close();
    }
    const searchInput = document.getElementById("dashboardLocationSearch");
    if (searchInput) searchInput.value = "";

    const dashPill = document.getElementById("dashboardDistancePill");
    if (dashPill) dashPill.style.display = "none";
    const dashBar = document.getElementById("dashboardDistanceBar");
    if (dashBar) dashBar.style.display = "none";

    const infoBadge = document.getElementById("dashboardSearchResultInfo");
    if (infoBadge) infoBadge.style.display = "none";

    hideDashboardSuggestions();

    const userPos = getDashboardUserPosition();
    if (map) {
        map.setCenter(userPos);
        map.setZoom(15);
    }
}

// Fetch live suggestions for Dashboard with nearby bias & distance
function fetchDashboardLiveSuggestions(query) {
    const userPos = getDashboardUserPosition();
    const delta = 1.0;
    const minLon = (userPos.lng - delta).toFixed(4);
    const maxLon = (userPos.lng + delta).toFixed(4);
    const minLat = (userPos.lat - delta).toFixed(4);
    const maxLat = (userPos.lat + delta).toFixed(4);

    const url = "https://nominatim.openstreetmap.org/search?format=json&limit=8&countrycodes=in" +
                "&viewbox=" + minLon + "," + maxLat + "," + maxLon + "," + minLat +
                "&bounded=0&q=" + encodeURIComponent(query);

    fetch(url, { headers: { "Accept": "application/json" } })
    .then(function(res) { return res.json(); })
    .then(function(items) {
        const list = document.getElementById("dashboardSearchResultsList");
        if (!list) return;

        if (!items || items.length === 0) {
            list.style.display = "none";
            return;
        }

        // Sort suggestions by distance from user position
        items.sort(function(a, b) {
            const distA = calculateDistanceScript(userPos.lat, userPos.lng, parseFloat(a.lat), parseFloat(a.lon));
            const distB = calculateDistanceScript(userPos.lat, userPos.lng, parseFloat(b.lat), parseFloat(b.lon));
            return distA - distB;
        });

        list.innerHTML = "";
        items.forEach(function(item) {
            const itemLat = parseFloat(item.lat);
            const itemLng = parseFloat(item.lon);
            const distKm = calculateDistanceScript(userPos.lat, userPos.lng, itemLat, itemLng);
            const distText = distKm < 1 ? (distKm * 1000).toFixed(0) + " m" : distKm.toFixed(1) + " km";

            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "list-group-item list-group-item-action text-start py-2";
            btn.innerHTML =
                '<div class="d-flex justify-content-between align-items-center">' +
                '<div>' +
                '<i class="fas fa-map-marker-alt text-danger me-2"></i><strong>' +
                escapeHtmlScript(item.name || item.display_name.split(",")[0]) +
                '</strong>' +
                '</div>' +
                '<span class="badge bg-light text-primary border">' + distText + '</span>' +
                '</div>' +
                '<small class="text-muted d-block text-truncate mt-1">' + escapeHtmlScript(item.display_name) + '</small>';

            btn.onclick = function() {
                const searchInput = document.getElementById("dashboardLocationSearch");
                if (searchInput) {
                    searchInput.value = item.name || item.display_name.split(",")[0];
                }
                hideDashboardSuggestions();
                displayDashboardSearchResult({
                    lat: itemLat,
                    lng: itemLng,
                    name: item.name || item.display_name.split(",")[0],
                    address: item.display_name
                });
            };
            list.appendChild(btn);
        });
        list.style.display = "block";
    })
    .catch(function() {
        hideDashboardSuggestions();
    });
}

function calculateDistanceScript(lat1, lon1, lat2, lon2) {
    const R = 6371; // km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function hideDashboardSuggestions() {
    const list = document.getElementById("dashboardSearchResultsList");
    if (list) list.style.display = "none";
}

function escapeHtmlScript(str) {
    if (!str) return "";
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

var isDashboardLiveFixed = false;

// Fallback to IP-based Geolocation if GPS hardware is not responding or permission is denied
function fetchDashboardIpLocation() {
    if (isDashboardLiveFixed && lastDashboardUserPos && (lastDashboardUserPos.lat !== defaultDashboardLocation.lat || lastDashboardUserPos.lng !== defaultDashboardLocation.lng)) {
        return;
    }
    fetch("https://get.geojs.io/v1/ip/geo.json")
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data && data.latitude && data.longitude) {
                const lat = parseFloat(data.latitude);
                const lng = parseFloat(data.longitude);
                const city = data.city || "Detected City";
                if (!isDashboardLiveFixed || !lastDashboardUserPos) {
                    showPosition({
                        coords: {
                            latitude: lat,
                            longitude: lng,
                            speed: 0,
                            accuracy: 2500
                        },
                        source: "ip",
                        city: city
                    });
                }
            }
        })
        .catch(function(err) {
            console.warn("IP Geolocation fallback failed:", err);
            if (!lastDashboardUserPos) {
                applyDashboardDefaultFallback("Surat (Default Location)");
            }
        });
}

function applyDashboardDefaultFallback(label) {
    if (!lastDashboardUserPos) {
        lastDashboardUserPos = defaultDashboardLocation;
        const latEl = document.getElementById("latitude");
        if (latEl) latEl.innerHTML = defaultDashboardLocation.lat.toFixed(6);
        const lngEl = document.getElementById("longitude");
        if (lngEl) lngEl.innerHTML = defaultDashboardLocation.lng.toFixed(6);
    }
    const dashGpsStatus = document.getElementById("dashGpsStatus");
    if (dashGpsStatus) {
        dashGpsStatus.innerHTML = '<span class="text-warning"><i class="fas fa-map-marker-alt me-1"></i> ' + (label || "Surat (Default)") + '</span>';
    }
    const dashLiveStatus = document.getElementById("dashLiveStatus");
    if (dashLiveStatus) dashLiveStatus.textContent = "Ready";
    const topLiveStatus = document.getElementById("topLiveStatus");
    if (topLiveStatus) topLiveStatus.textContent = "Ready";

    const dashTripGps = document.getElementById("dashTripGpsCoord");
    if (dashTripGps) {
        dashTripGps.innerHTML = defaultDashboardLocation.lat.toFixed(4) + ', ' + defaultDashboardLocation.lng.toFixed(4) + ' (Default)';
    }

    if (map && !dashboardSearchMarker) {
        map.setCenter(defaultDashboardLocation);
        if (marker) marker.setPosition(defaultDashboardLocation);
    }
}

// Get Live Location for Dashboard with multi-tier fallback (GPS -> Network -> IP -> Default)
function getDashboardCurrentLocation(){
    if(!navigator.geolocation){
        console.warn("Geolocation is not supported by this browser, trying IP fallback...");
        fetchDashboardIpLocation();
        return;
    }

    // Tier 1: Fast High-Accuracy Fix (e.g. Mobile GPS / Wi-Fi)
    navigator.geolocation.getCurrentPosition(
        function(pos) {
            isDashboardLiveFixed = true;
            showPosition(pos);
        },
        function(err1) {
            console.warn("Tier 1 GPS fix unsuccessful, trying Tier 2 network fix...", err1);
            // Tier 2: Standard Network Accuracy (Fast Wi-Fi / Cell lookup, no GPS chip required)
            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    isDashboardLiveFixed = true;
                    showPosition(pos);
                },
                function(err2) {
                    console.warn("Tier 2 network fix unsuccessful, trying Tier 3 IP location...", err2);
                    // Tier 3: IP Geolocation (City-level real location)
                    fetchDashboardIpLocation();
                },
                { enableHighAccuracy: false, timeout: 5000, maximumAge: 60000 }
            );
        },
        { enableHighAccuracy: true, timeout: 5000, maximumAge: 10000 }
    );

    // Continuous live tracking
    navigator.geolocation.watchPosition(
        function(pos) {
            isDashboardLiveFixed = true;
            showPosition(pos);
        },
        function(err) {
            console.warn("Live watchPosition error:", err);
            if (!isDashboardLiveFixed && !lastDashboardUserPos) {
                fetchDashboardIpLocation();
            }
        },
        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 5000
        }
    );
}

// Automatically start Live Location tracking immediately on dashboard
if (document.getElementById("dashboardLocationSearch") || (!document.getElementById("locationSearch") && document.getElementById("latitude"))) {
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function() {
            getDashboardCurrentLocation();
        });
    } else {
        getDashboardCurrentLocation();
    }
}

// Only expose as window.getCurrentLocation if not on map.php (map.php handles its own live navigation GPS)
if (!document.getElementById("locationSearch")) {
    window.getCurrentLocation = getDashboardCurrentLocation;
}

// Update Location
function showPosition(position){
    const latitude = position.coords.latitude;
    const longitude = position.coords.longitude;
    const speed = position.coords.speed;
    const isIp = position.source === "ip";
    const city = position.city || "";

    lastDashboardUserPos = { lat: latitude, lng: longitude };

    if(document.getElementById("latitude")){
        document.getElementById("latitude").innerHTML = latitude.toFixed(6);
    }

    if(document.getElementById("longitude")){
        document.getElementById("longitude").innerHTML = longitude.toFixed(6);
    }

    const dashTripGps = document.getElementById("dashTripGpsCoord");
    if (dashTripGps) {
        dashTripGps.innerHTML = latitude.toFixed(4) + ', ' + longitude.toFixed(4) + (isIp ? ' (' + city + ')' : '');
    }

    let speedKm = 0;
    if (speed != null && !isNaN(speed)){
        speedKm = (speed * 3.6).toFixed(2);
    }

    if(document.getElementById("speed")){
        document.getElementById("speed").innerHTML = speedKm + " km/h";
    }

    const Location = {
        lat: latitude,
        lng: longitude
    };

    const dashGpsStatus = document.getElementById("dashGpsStatus");
    if (dashGpsStatus) {
        if (isIp) {
            dashGpsStatus.innerHTML = '<span class="text-primary"><i class="fas fa-map-marker-alt me-1"></i> Live Location (' + city + ')</span>';
        } else {
            dashGpsStatus.innerHTML = '<span class="text-success"><i class="fas fa-satellite-dish me-1"></i> Live Location (' + latitude.toFixed(4) + ', ' + longitude.toFixed(4) + ')</span>';
        }
    }
    const dashLiveStatus = document.getElementById("dashLiveStatus");
    if (dashLiveStatus) dashLiveStatus.textContent = isIp ? city : "Live";
    const topLiveStatus = document.getElementById("topLiveStatus");
    if (topLiveStatus) topLiveStatus.textContent = isIp ? (city + " Live") : "Active";

    if(map && !dashboardSearchMarker){
        map.setCenter(Location);
        if (marker) marker.setPosition(Location);
    }

    detectRoadType(speedKm);

    if(typeof updateTrip === "function"){
        updateTrip(latitude, longitude, speedKm);
    }
}

// Basic Road Type Detection
function detectRoadType(speed){
    let roadType = "";
    let limit = 0;

    if(speed >= 80){
        roadType = "Highway";
        limit = 100;
    }
    else if(speed >= 50){
        roadType = "City Road";
        limit = 50;
    }
    else if(speed >= 30){
        roadType = "Village Road";
        limit = 40;
    }
    else{
        roadType = "School Zone";
        limit = 30;
    }

    if(document.getElementById("roadType")){
        document.getElementById("roadType").innerHTML = roadType;
    }

    if(document.getElementById("speedLimit")){
        document.getElementById("speedLimit").innerHTML = limit + " km/h";
    }
    if(speed > limit){
        alert("Warning! Speed Limit Exceeded..");
    }
}

// Live Clock
function startClock(){
    setInterval(function () {
        const now = new Date();
        if (document.getElementById("clock")) {
            document.getElementById("clock").innerHTML = now.toLocaleString();
        }
    }, 1000);
}

// Location Error
function showError(error){
    if (error) {
        switch (error.code){
            case error.PERMISSION_DENIED:
                console.warn("Location permission denied by user, switching to IP location.");
                break;
            case error.POSITION_UNAVAILABLE:
                console.warn("Location unavailable from GPS/device, switching to IP location.");
                break;
            case error.TIMEOUT:
                console.warn("Location request timed out, switching to IP location.");
                break;
            default:
                console.warn("Geolocation error, switching to IP location:", error);
                break;
        }
    }

    if (!isDashboardLiveFixed && (!lastDashboardUserPos || (lastDashboardUserPos.lat === defaultDashboardLocation.lat && lastDashboardUserPos.lng === defaultDashboardLocation.lng))) {
        fetchDashboardIpLocation();
    } else if (!lastDashboardUserPos) {
        applyDashboardDefaultFallback("Surat (Default Location)");
    }
}