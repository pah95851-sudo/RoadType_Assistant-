<?php 
require_once "config/session.php";

include "includes/header.php";
include "includes/navbar.php";
?>

<div class="container-fluid mt-3">
    <!-- Search Location Card -->
    <div class="card mb-3 shadow-sm border-0">
        <div class="card-body bg-light rounded-3 p-3">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-2 mb-lg-0">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark mb-0">
                            <i class="fas fa-search-location text-primary"></i> Search Location
                        </label>
                        <small id="searchBarGpsIndicator" class="text-success fw-bold d-flex align-items-center">
                            <span class="live-pulse-dot me-1"></span> Live Location: <span id="gpsStatusText">Locating...</span>
                        </small>
                    </div>

                    <div class="position-relative">
                        <div class="input-group shadow-sm">
                            <span class="input-group-text bg-white text-muted">
                                <i class="fas fa-map-pin text-danger"></i>
                            </span>
                            <input
                                type="text"
                                id="locationSearch"
                                class="form-control"
                                placeholder="Search city, address, landmark or place (e.g., Surat, Marine Drive)..."
                                autocomplete="off">

                            <!-- Live Distance Pill Right Inside Search Bar -->
                            <span id="searchBarDistancePill" class="input-group-text bg-success text-white fw-bold" style="display: none;">
                                <i class="fas fa-road me-1"></i> <span id="searchBarDistanceText">-- km</span>
                            </span>

                            <button
                                type="button"
                                class="btn btn-primary"
                                id="btnSearch"
                                onclick="searchLocation()">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                id="btnClearSearch"
                                title="Clear Search"
                                onclick="clearLocationSearch()">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>

                        <!-- Live Autocomplete Suggestions Dropdown -->
                        <div id="searchResultsList" class="list-group position-absolute w-100 shadow mt-1" style="z-index: 1050; display: none; max-height: 280px; overflow-y: auto;"></div>
                    </div>

                    <!-- Prominent Distance & Route Details Strip Directly Below Search Bar -->
                    <div id="searchBarDistanceBar" class="mt-2 p-2 px-3 bg-white border border-primary rounded shadow-sm" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="badge bg-danger p-2">
                                    <i class="fas fa-map-marker-alt me-1"></i> <span id="barDestName">Destination</span>
                                </span>
                                <span class="badge bg-primary fs-6 p-2">
                                    <i class="fas fa-road me-1"></i> Road: <strong id="barRoadDist">-- km</strong>
                                </span>
                                <span class="badge bg-success fs-6 p-2">
                                    <i class="fas fa-clock me-1"></i> Drive Time: <strong id="barRoadTime">-- mins</strong>
                                </span>
                                <span class="badge bg-secondary p-2">
                                    <i class="fas fa-arrows-alt-h me-1"></i> Direct: <span id="barAerialDist">-- km</span>
                                </span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="recenterSearchMarker();">
                                <i class="fas fa-crosshairs me-1"></i> Focus Route
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <!-- Search Result Info Badge -->
                    <div id="searchResultInfo" class="alert alert-info py-2 px-3 mb-0 shadow-sm" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="pe-2 text-truncate">
                                <strong id="searchPlaceName" class="d-block text-truncate"></strong>
                                <small id="searchPlaceCoords" class="text-muted d-block text-truncate"></small>
                                <span id="searchPlaceDistance" class="badge bg-primary mt-1"></span>
                            </div>
                            <div class="d-flex flex-column gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="recenterSearchMarker();" title="Center marker">
                                    <i class="fas fa-crosshairs"></i> Center
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">

     <!-- Nearby Places Results Card -->
            <div class="card shadow-sm border-0 mt-3" id="nearbyPlacesCard" style="display:none;">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2">
                    <span id="nearbyListTitle" class="fw-bold"><i class="fas fa-list me-1"></i> Nearby Places</span>
                    <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" onclick="clearNearbyPlaces();" title="Close List">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="card-body p-0" style="max-height: 420px; overflow-y: auto;">
                    <div class="list-group list-group-flush" id="nearbyPlacesList"></div>
                </div>
            </div>
        <!-- Map -->
        <div class="col-lg-9">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-map-marked-alt"></i> Live Navigation Map
                    </h5>
                    <span id="mapStatusBadge" class="badge bg-light text-primary">GPS Ready</span>
                </div>

                <div class="card-body p-0 position-relative">
                    <div id="map" style="height:600px;width:100%;"></div>
                    <!-- Floating Recenter Live Location Button -->
                    <button type="button" class="btn map-floating-btn text-primary d-flex align-items-center gap-1 shadow-sm" id="btnFloatingRecenter" onclick="recenterLiveLocation();" title="Recenter Live Location">
                        <i class="fas fa-crosshairs text-primary"></i> <span class="d-none d-sm-inline small fw-bold">Live Location</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Information Panel -->
        <div class="col-lg-3">
            <div class="card mb-3 shadow-sm border-0">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-satellite-dish me-1"></i> Live Location</span>
                    <span class="badge bg-light text-success d-flex align-items-center gap-1">
                        <span class="live-pulse-dot" style="background:#28a745; box-shadow:0 0 0 0 rgba(40,167,69,0.7);"></span>
                        <span id="liveStatusText">Active</span>
                    </span>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>Latitude : </strong>
                        <span id="latitude" class="text-primary fw-bold">Loading...</span>
                    </p>
                    <p class="mb-2">
                        <strong>Longitude : </strong>
                        <span id="longitude" class="text-primary fw-bold">Loading...</span>
                    </p>
                    <p class="mb-0">
                        <strong>Accuracy : </strong>
                        <span id="gpsAccuracy" class="text-muted fw-bold">Detecting...</span>
                    </p>
                </div>
            </div>

            <div class="card mb-3 shadow-sm">
                <div class="card-header bg-warning text-dark">
                    <i class="fas fa-tachometer-alt me-1"></i> Vehicle Status
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>Speed : </strong>
                        <span id="speed" class="fw-bold">0 km/h</span>
                    </p>
                    <p class="mb-2">
                        <strong>Road Type : </strong>
                        <span id="roadType" class="badge bg-secondary">Unknown</span>
                    </p>
                    <p class="mb-0">
                        <strong>Speed Limit : </strong>
                        <span id="speedLimit" class="fw-bold text-danger">--</span>
                    </p>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-bolt me-1"></i> Quick Actions</span>
                    <span id="nearbyCountBadge" class="badge bg-light text-dark" style="display:none;">0 places</span>
                </div>
                <div class="card-body d-grid gap-2">
                    <button type="button" class="btn btn-primary" id="btnQuickRecenter" onclick="recenterLiveLocation();">
                        <i class="fas fa-crosshairs me-1"></i> Recenter Live Location
                    </button>
                    <button type="button" class="btn btn-success" id="btnQuickHospital" onclick="searchPlace('hospital');">
                        <i class="fas fa-hospital me-1"></i> Nearby Hospitals
                    </button>
                    <button type="button" class="btn btn-warning text-dark fw-bold" id="btnQuickGas" onclick="searchPlace('gas_station');">
                        <i class="fas fa-gas-pump me-1"></i> Petrol Pumps
                    </button>
                    <button type="button" class="btn btn-danger" id="btnQuickPolice" onclick="searchPlace('police');">
                        <i class="fas fa-shield-alt me-1"></i> Police Station
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm mt-1" id="btnClearPlaces" style="display:none;" onclick="clearNearbyPlaces();">
                        <i class="fas fa-trash-alt me-1"></i> Clear Nearby Markers
                    </button>
                    <div id="quickActionStatus" style="display:none;"></div>
                </div>
            </div>

           
        </div>
    </div>
</div>

<script>
    var defaultLocation = { lat: 21.1702, lng: 72.8311 }; // Default: Surat, Gujarat
    var map = null;
    var userMarker = null;
    var searchMarker = null;
    var routePolyline = null;
    var placesService = null;
    var geocoder = null;
    var infoWindow = null;
    var searchInfoWindow = null;
    var currentLocation = null;
    var lastSearchedLocation = null;
    var placeMarkers = [];
    var suggestTimer = null;
    var autocomplete = null;
    var userAccuracyCircle = null;
    var hasInitialCenter = false;

    // Helper to get active user reference position (GPS or default)
    function getUserPosition() {
        return currentLocation || defaultLocation;
    }

    // Google Maps API callback entry point
    function initMap() {
        const centerPos = getUserPosition();
        const mapEl = document.getElementById("map");
        if (!mapEl) return;

        try {
            map = new google.maps.Map(mapEl, {
                zoom: 14,
                center: centerPos,
                mapTypeControl: true,
                streetViewControl: false,
                zoomControl: true,
                fullscreenControl: true
            });

            if (google.maps.places) {
                placesService = new google.maps.places.PlacesService(map);
            }

            geocoder = new google.maps.Geocoder();
            infoWindow = new google.maps.InfoWindow();
            searchInfoWindow = new google.maps.InfoWindow();

            // Try attaching Google Places Autocomplete if available
            attachGooglePlacesAutocomplete();

            // If user location is already detected, place user marker
            if (currentLocation) {
                updateUserMarkerOnMap(currentLocation);
            }

            // If search was already completed before map loaded, render it
            if (lastSearchedLocation) {
                renderSearchMarkerAndRoute(lastSearchedLocation);
            }
        } catch(e) {
            console.warn("Google Maps initMap error:", e);
        }
    }
    // Bind to window.initMap for Google Maps callback
    window.initMap = initMap;

    // Attach Google Places Autocomplete to search input
    function attachGooglePlacesAutocomplete() {
        const searchInput = document.getElementById("locationSearch");
        if (!searchInput || autocomplete) return;

        try {
            if (typeof google !== "undefined" && google.maps && google.maps.places && google.maps.places.Autocomplete) {
                autocomplete = new google.maps.places.Autocomplete(searchInput, {
                    fields: ["geometry", "name", "formatted_address"],
                    componentRestrictions: { country: "in" }
                });

                if (map) {
                    autocomplete.bindTo("bounds", map);
                }

                autocomplete.addListener("place_changed", function () {
                    const place = autocomplete.getPlace();
                    if (place && place.geometry && place.geometry.location) {
                        displaySearchResult({
                            lat: place.geometry.location.lat(),
                            lng: place.geometry.location.lng(),
                            name: place.name || searchInput.value,
                            address: place.formatted_address || place.name || ""
                        });
                    } else {
                        searchLocation();
                    }
                });
            }
        } catch(e) {
            console.warn("Google Places Autocomplete failed, fallback active:", e);
        }
    }

    // Initialize Event Listeners on Search Input immediately
    function initSearchAutocomplete() {
        const searchInput = document.getElementById("locationSearch");
        if (!searchInput) return;

        // Enter key to trigger search
        searchInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                hideSuggestions();
                searchLocation();
            }
        });

        // Debounced live typing suggestions with proximity bias & distance
        searchInput.addEventListener("input", function () {
            const query = this.value.trim();
            clearTimeout(suggestTimer);
            if (query.length < 2) {
                hideSuggestions();
                return;
            }
            suggestTimer = setTimeout(function () {
                fetchLiveSuggestions(query);
            }, 300);
        });

        // Close suggestion list when clicking outside
        document.addEventListener("click", function (e) {
            const list = document.getElementById("searchResultsList");
            if (list && e.target !== searchInput && !list.contains(e.target)) {
                list.style.display = "none";
            }
        });

        // Try attaching Google Places Autocomplete if available
        attachGooglePlacesAutocomplete();
    }

    // Perform Search for Location with proximity bias (closest place first)
    function searchLocation() {
        const searchInput = document.getElementById("locationSearch");
        if (!searchInput || !searchInput.value.trim()) {
            alert("Please enter a city, address, or place name to search.");
            return;
        }

        const query = searchInput.value.trim();
        hideSuggestions();

        const lq = query.toLowerCase();
        if (lq.indexOf("petrol") !== -1 || lq.indexOf("fuel") !== -1 || lq.indexOf("gas station") !== -1 || lq.indexOf("cng") !== -1) {
            searchPlace("gas_station");
            return;
        }
        if (lq.indexOf("police") !== -1 || lq.indexOf("thana") !== -1 || lq.indexOf("chowki") !== -1) {
            searchPlace("police");
            return;
        }
        if (lq.indexOf("hospital") !== -1 || lq.indexOf("clinic") !== -1 || lq.indexOf("doctor") !== -1) {
            searchPlace("hospital");
            return;
        }

        const btn = document.getElementById("btnSearch");
        const originalBtnHtml = btn ? btn.innerHTML : "";
        if (btn) {
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Searching...';
            btn.disabled = true;
        }

        function restoreBtn() {
            if (btn) {
                btn.innerHTML = originalBtnHtml;
                btn.disabled = false;
            }
        }

        const userPos = getUserPosition();

        // Primary: Google Maps Geocoder with proximity bounds & country restriction
        if (geocoder && typeof google !== "undefined" && google.maps && google.maps.GeocoderStatus) {
            const geocodeReq = {
                address: query,
                componentRestrictions: { country: "in" }
            };
            if (map && map.getBounds && map.getBounds()) {
                geocodeReq.bounds = map.getBounds();
            }

            geocoder.geocode(geocodeReq, function (results, status) {
                if (status === google.maps.GeocoderStatus.OK && results && results.length > 0) {
                    // Sort Google results by distance to user position
                    results.sort(function(a, b) {
                        const distA = calculateDistance(userPos.lat, userPos.lng, a.geometry.location.lat(), a.geometry.location.lng());
                        const distB = calculateDistance(userPos.lat, userPos.lng, b.geometry.location.lat(), b.geometry.location.lng());
                        return distA - distB;
                    });

                    const item = results[0];
                    displaySearchResult({
                        lat: item.geometry.location.lat(),
                        lng: item.geometry.location.lng(),
                        name: query,
                        address: item.formatted_address || query
                    });
                    restoreBtn();
                } else {
                    console.log("Google Geocoder status: " + status + ", searching nearby via Nominatim...");
                    searchWithNominatim(query, restoreBtn);
                }
            });
        } else {
            searchWithNominatim(query, restoreBtn);
        }
    }

    // OpenStreetMap Nominatim Geocoding Fallback with Proximity Bias and Distance Sorting
    function searchWithNominatim(query, callback) {
        const userPos = getUserPosition();

        // Regional viewbox (~100 km) around user's location
        const delta = 1.0;
        const minLon = (userPos.lng - delta).toFixed(4);
        const maxLon = (userPos.lng + delta).toFixed(4);
        const minLat = (userPos.lat - delta).toFixed(4);
        const maxLat = (userPos.lat + delta).toFixed(4);

        const url = "https://nominatim.openstreetmap.org/search?format=json&limit=10&countrycodes=in" +
                    "&viewbox=" + minLon + "," + maxLat + "," + maxLon + "," + minLat +
                    "&bounded=0&q=" + encodeURIComponent(query);

        fetch(url, {
            headers: {
                "Accept": "application/json"
            }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data && data.length > 0) {
                // Sort results by actual distance from the user's position so the closest one is first!
                data.sort(function(a, b) {
                    const distA = calculateDistance(userPos.lat, userPos.lng, parseFloat(a.lat), parseFloat(a.lon));
                    const distB = calculateDistance(userPos.lat, userPos.lng, parseFloat(b.lat), parseFloat(b.lon));
                    return distA - distB;
                });

                const closest = data[0];
                displaySearchResult({
                    lat: parseFloat(closest.lat),
                    lng: parseFloat(closest.lon),
                    name: closest.name || query,
                    address: closest.display_name
                });
            } else {
                alert("Location '" + query + "' not found nearby. Please check the spelling or add city name.");
            }
        })
        .catch(function(err) {
            console.error("Nominatim search error:", err);
            alert("Search failed. Please check your internet connection and try again.");
        })
        .finally(function() {
            if (typeof callback === "function") callback();
        });
    }

    // Display Search Result on Map, calculate distance, and show route
    function displaySearchResult(placeData) {
        const lat = parseFloat(placeData.lat);
        const lng = parseFloat(placeData.lng);
        const userPos = getUserPosition();

        lastSearchedLocation = {
            lat: lat,
            lng: lng,
            name: placeData.name,
            address: placeData.address
        };

        // Compute direct aerial distance using Haversine formula
        const aerialKm = calculateDistance(userPos.lat, userPos.lng, lat, lng);
        const aerialText = aerialKm < 1 ? (aerialKm * 1000).toFixed(0) + " m" : aerialKm.toFixed(2) + " km";

        // 1. IMMEDIATELY update Search Bar Distance Pill, Distance Bar, and Info Badge
        updateSearchUI(placeData, null, null, aerialText);

        // 2. Render Search Marker and bounds on Google Map (if available)
        renderSearchMarkerAndRoute(lastSearchedLocation);

        // 3. Fetch exact road driving distance & duration via OSRM routing
        fetchRoadRoute(userPos, { lat: lat, lng: lng }, placeData, aerialText);
    }

    // Render search marker and zoom bounds on Google Map
    function renderSearchMarkerAndRoute(loc) {
        if (!map || typeof google === "undefined" || !google.maps) return;
        const latLng = new google.maps.LatLng(loc.lat, loc.lng);
        const userPos = getUserPosition();

        if (searchMarker) {
            searchMarker.setMap(null);
        }

        searchMarker = new google.maps.Marker({
            position: latLng,
            map: map,
            title: loc.name || "Searched Location",
            animation: google.maps.Animation.DROP,
            icon: {
                url: "https://maps.google.com/mapfiles/ms/icons/red-dot.png"
            }
        });

        // Fit bounds to show BOTH user location and searched destination
        const bounds = new google.maps.LatLngBounds();
        bounds.extend(new google.maps.LatLng(userPos.lat, userPos.lng));
        bounds.extend(latLng);
        map.fitBounds(bounds);

        const listener = google.maps.event.addListener(map, "idle", function () {
            if (map.getZoom() > 16) map.setZoom(16);
            google.maps.event.removeListener(listener);
        });
    }

    // Helper to safely extract coordinates from LatLng or plain objects
    function getCoord(pt) {
        if (!pt) return { lat: 0, lng: 0 };
        const lat = typeof pt.lat === 'function' ? pt.lat() : (pt.lat != null ? parseFloat(pt.lat) : 0);
        const lng = typeof pt.lng === 'function' ? pt.lng() : (pt.lng != null ? parseFloat(pt.lng) : (pt.lon != null ? parseFloat(pt.lon) : 0));
        return { lat: lat, lng: lng };
    }

    // Fetch driving road route and accurate distance from OSRM
    function fetchRoadRoute(origin, destination, placeData, aerialText) {
        const orig = getCoord(origin);
        const dest = getCoord(destination);

        const osrmUrl = "https://router.project-osrm.org/route/v1/driving/" +
            orig.lng + "," + orig.lat + ";" + dest.lng + "," + dest.lat +
            "?overview=full&geometries=geojson";

        fetch(osrmUrl, { headers: { "Accept": "application/json" } })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data && data.routes && data.routes.length > 0) {
                const route = data.routes[0];
                const roadDistanceKm = (route.distance / 1000).toFixed(2);
                const roadDurationMins = Math.round(route.duration / 60);

                // Update UI badge, Search Bar Pill, & InfoWindow with road distance
                updateSearchUI(placeData, roadDistanceKm, roadDurationMins, aerialText);

                // Draw driving polyline on the map
                if (routePolyline) {
                    routePolyline.setMap(null);
                }

                if (map && typeof google !== "undefined" && google.maps && google.maps.Polyline && route.geometry && route.geometry.coordinates) {
                    const path = route.geometry.coordinates.map(function(pt) {
                        return { lat: pt[1], lng: pt[0] };
                    });

                    routePolyline = new google.maps.Polyline({
                        path: path,
                        geodesic: true,
                        strokeColor: "#0d6efd",
                        strokeOpacity: 0.85,
                        strokeWeight: 5,
                        map: map
                    });
                }
            } else {
                updateSearchUI(placeData, null, null, aerialText);
            }
        })
        .catch(function(err) {
            console.warn("OSRM routing unavailable, using direct distance:", err);
            updateSearchUI(placeData, null, null, aerialText);
        });
    }

    // Update Search Result Info Badge, Search Bar Pill, and InfoWindow
    function updateSearchUI(placeData, roadDistKm, roadMins, aerialText) {
        const lat = parseFloat(placeData.lat);
        const lng = parseFloat(placeData.lng);

        let distanceHtml = "";
        let distBadgeText = "";

        if (roadDistKm != null) {
            const timeDisplay = roadMins > 0 ? "~" + roadMins + " mins" : "< 1 min";
            distBadgeText = roadDistKm + " km by road (" + timeDisplay + ")";
            distanceHtml =
                '<div class="mb-2">' +
                '<span class="badge bg-primary me-1"><i class="fas fa-road me-1"></i> ' + roadDistKm + ' km (by road)</span>' +
                '<span class="badge bg-success"><i class="fas fa-clock me-1"></i> ' + timeDisplay + '</span>' +
                '<div class="text-muted small mt-1">Straight-line: ' + aerialText + '</div>' +
                '</div>';
        } else {
            distBadgeText = aerialText + " away";
            distanceHtml =
                '<div class="mb-2">' +
                '<span class="badge bg-primary"><i class="fas fa-location-arrow me-1"></i> ' + aerialText + ' away</span>' +
                '</div>';
        }

        // 1. Update Distance Pill RIGHT INSIDE the Search Bar
        const pill = document.getElementById("searchBarDistancePill");
        const pillText = document.getElementById("searchBarDistanceText");
        if (pill && pillText) {
            if (roadDistKm != null) {
                const minStr = roadMins > 0 ? roadMins + "m" : "<1m";
                pillText.innerHTML = '<i class="fas fa-road me-1"></i> ' + roadDistKm + ' km (~' + minStr + ')';
                pill.className = "input-group-text bg-success text-white fw-bold";
            } else {
                pillText.innerHTML = '<i class="fas fa-location-arrow me-1"></i> ' + aerialText;
                pill.className = "input-group-text bg-primary text-white fw-bold";
            }
            pill.style.display = "flex";
        }

        // 2. Update Prominent Distance Strip RIGHT BELOW the Search Bar
        const distBar = document.getElementById("searchBarDistanceBar");
        const barDestName = document.getElementById("barDestName");
        const barRoadDist = document.getElementById("barRoadDist");
        const barRoadTime = document.getElementById("barRoadTime");
        const barAerialDist = document.getElementById("barAerialDist");

        if (distBar) {
            if (barDestName) barDestName.textContent = placeData.name || "Destination";
            if (barRoadDist) barRoadDist.textContent = (roadDistKm != null ? roadDistKm + " km" : aerialText);
            if (barRoadTime) barRoadTime.textContent = (roadMins != null ? (roadMins > 0 ? "~" + roadMins + " mins" : "< 1 min") : "Calculating...");
            if (barAerialDist) barAerialDist.textContent = aerialText || "-- km";

            distBar.style.display = "block";
        }

        // 3. Open InfoWindow on Search Marker safely
        if (typeof google !== "undefined" && google.maps && google.maps.InfoWindow) {
            if (!searchInfoWindow) searchInfoWindow = new google.maps.InfoWindow();
            const infoContent =
                '<div style="padding:4px; max-width:280px;">' +
                '<h6 class="fw-bold mb-1 text-primary"><i class="fas fa-map-marker-alt text-danger me-1"></i> ' + escapeHtml(placeData.name) + '</h6>' +
                '<p class="small text-muted mb-2">' + escapeHtml(placeData.address) + '</p>' +
                distanceHtml +
                '<div class="small mb-2"><strong>Coordinates:</strong> ' + lat.toFixed(5) + ', ' + lng.toFixed(5) + '</div>' +
                '<button class="btn btn-sm btn-outline-primary mt-1" onclick="if(map){map.setCenter({lat: ' + lat + ', lng: ' + lng + '}); map.setZoom(17);}">' +
                '<i class="fas fa-search-plus"></i> Zoom In' +
                '</button>' +
                '</div>';

            searchInfoWindow.setContent(infoContent);
            if (searchMarker && map) {
                searchInfoWindow.open(map, searchMarker);
                searchMarker.addListener("click", function () {
                    searchInfoWindow.open(map, searchMarker);
                });
            }
        }

        // 4. Update Right-column Info Badge
        const infoBadge = document.getElementById("searchResultInfo");
        const placeNameEl = document.getElementById("searchPlaceName");
        const placeCoordsEl = document.getElementById("searchPlaceCoords");
        const placeDistEl = document.getElementById("searchPlaceDistance");

        if (infoBadge && placeNameEl) {
            placeNameEl.textContent = placeData.name;
            if (placeCoordsEl) placeCoordsEl.textContent = lat.toFixed(5) + ", " + lng.toFixed(5) + " (" + placeData.address + ")";
            if (placeDistEl) {
                if (distBadgeText) {
                    placeDistEl.innerHTML = '<i class="fas fa-route me-1"></i> ' + distBadgeText;
                    placeDistEl.style.display = "inline-block";
                } else {
                    placeDistEl.style.display = "none";
                }
            }
            infoBadge.style.display = "block";
        }
    }

    // Recenter map on the last searched marker and route
    function recenterSearchMarker() {
        if (lastSearchedLocation && map && typeof google !== "undefined" && google.maps) {
            const userPos = getUserPosition();
            const bounds = new google.maps.LatLngBounds();
            bounds.extend(new google.maps.LatLng(userPos.lat, userPos.lng));
            bounds.extend(new google.maps.LatLng(lastSearchedLocation.lat, lastSearchedLocation.lng));
            map.fitBounds(bounds);

            if (searchMarker && searchInfoWindow) {
                searchInfoWindow.open(map, searchMarker);
            }
        }
    }

    // Clear Location Search and route polyline
    function clearLocationSearch() {
        if (searchMarker) {
            searchMarker.setMap(null);
            searchMarker = null;
        }
        if (routePolyline) {
            routePolyline.setMap(null);
            routePolyline = null;
        }
        if (searchInfoWindow) {
            searchInfoWindow.close();
        }
        lastSearchedLocation = null;

        const searchInput = document.getElementById("locationSearch");
        if (searchInput) searchInput.value = "";

        // Hide Distance Pill and Distance Bar near search bar
        const pill = document.getElementById("searchBarDistancePill");
        if (pill) pill.style.display = "none";

        const distBar = document.getElementById("searchBarDistanceBar");
        if (distBar) distBar.style.display = "none";

        const infoBadge = document.getElementById("searchResultInfo");
        if (infoBadge) infoBadge.style.display = "none";

        hideSuggestions();

        // Recenter to user's location
        const userPos = getUserPosition();
        if (map) {
            map.setCenter(userPos);
            map.setZoom(15);
        }
    }

    // Fetch Live Suggestions for Dropdown with Proximity Bias and Distance
    function fetchLiveSuggestions(query) {
        const userPos = getUserPosition();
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
            const list = document.getElementById("searchResultsList");
            if (!list) return;

            if (!items || items.length === 0) {
                list.style.display = "none";
                return;
            }

            // Sort suggestions by distance from the user position (closest first!)
            items.sort(function(a, b) {
                const distA = calculateDistance(userPos.lat, userPos.lng, parseFloat(a.lat), parseFloat(a.lon));
                const distB = calculateDistance(userPos.lat, userPos.lng, parseFloat(b.lat), parseFloat(b.lon));
                return distA - distB;
            });

            list.innerHTML = "";

            const lq = query.toLowerCase();
            if (lq.indexOf("petrol") !== -1 || lq.indexOf("fuel") !== -1 || lq.indexOf("gas") !== -1 || lq.indexOf("cng") !== -1) {
                const actionBtn = document.createElement("button");
                actionBtn.type = "button";
                actionBtn.className = "list-group-item list-group-item-action text-start py-2 bg-light border-start border-4 border-warning fw-bold";
                actionBtn.innerHTML = '<i class="fas fa-gas-pump text-warning me-2"></i> Find Nearest Petrol Pumps (Closest First)';
                actionBtn.onclick = function() {
                    hideSuggestions();
                    searchPlace("gas_station");
                };
                list.appendChild(actionBtn);
            } else if (lq.indexOf("police") !== -1 || lq.indexOf("thana") !== -1 || lq.indexOf("chowki") !== -1) {
                const actionBtn = document.createElement("button");
                actionBtn.type = "button";
                actionBtn.className = "list-group-item list-group-item-action text-start py-2 bg-light border-start border-4 border-danger fw-bold";
                actionBtn.innerHTML = '<i class="fas fa-shield-alt text-danger me-2"></i> Find Nearest Police Stations (Closest First)';
                actionBtn.onclick = function() {
                    hideSuggestions();
                    searchPlace("police");
                };
                list.appendChild(actionBtn);
            } else if (lq.indexOf("hospital") !== -1 || lq.indexOf("clinic") !== -1) {
                const actionBtn = document.createElement("button");
                actionBtn.type = "button";
                actionBtn.className = "list-group-item list-group-item-action text-start py-2 bg-light border-start border-4 border-success fw-bold";
                actionBtn.innerHTML = '<i class="fas fa-hospital text-success me-2"></i> Find Nearest Hospitals (Closest First)';
                actionBtn.onclick = function() {
                    hideSuggestions();
                    searchPlace("hospital");
                };
                list.appendChild(actionBtn);
            }

            items.forEach(function(item) {
                const itemLat = parseFloat(item.lat);
                const itemLng = parseFloat(item.lon);
                const distKm = calculateDistance(userPos.lat, userPos.lng, itemLat, itemLng);
                const distText = distKm < 1 ? (distKm * 1000).toFixed(0) + " m" : distKm.toFixed(1) + " km";

                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "list-group-item list-group-item-action text-start py-2";
                btn.innerHTML =
                    '<div class="d-flex justify-content-between align-items-center">' +
                    '<div>' +
                    '<i class="fas fa-map-marker-alt text-danger me-2"></i><strong>' +
                    escapeHtml(item.name || item.display_name.split(",")[0]) +
                    '</strong>' +
                    '</div>' +
                    '<span class="badge bg-success text-white"><i class="fas fa-road me-1"></i> ' + distText + '</span>' +
                    '</div>' +
                    '<small class="text-muted d-block text-truncate mt-1">' + escapeHtml(item.display_name) + '</small>';

                btn.onclick = function() {
                    const searchInput = document.getElementById("locationSearch");
                    if (searchInput) {
                        searchInput.value = item.name || item.display_name.split(",")[0];
                    }
                    hideSuggestions();
                    displaySearchResult({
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
        .catch(function(err) {
            console.warn("Live suggestions fetch error:", err);
            hideSuggestions();
        });
    }

    // Hide Live Suggestions Dropdown
    function hideSuggestions() {
        const list = document.getElementById("searchResultsList");
        if (list) list.style.display = "none";
    }

    // Haversine formula to compute distance in KM
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371; // Earth radius in km
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    // Escape HTML strings for safety
    function escapeHtml(str) {
        if (!str) return "";
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Update live user marker and accuracy radius on Google Map
    function updateUserMarkerOnMap(pos, accuracy) {
        if (!map || typeof google === "undefined" || !google.maps) return;
        const latLng = new google.maps.LatLng(pos.lat, pos.lng);

        // Pulsing Live Location Radar Dot SVG
        const liveDotSvg = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
            '<svg width="40" height="40" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">' +
            '  <circle cx="20" cy="20" r="8" fill="#1a73e8" fill-opacity="0.35">' +
            '    <animate attributeName="r" values="8;18;8" dur="2s" repeatCount="indefinite"/>' +
            '    <animate attributeName="fill-opacity" values="0.45;0;0.45" dur="2s" repeatCount="indefinite"/>' +
            '  </circle>' +
            '  <circle cx="20" cy="20" r="8" fill="#ffffff" stroke="#1a73e8" stroke-width="2.5"/>' +
            '  <circle cx="20" cy="20" r="5" fill="#1a73e8"/>' +
            '</svg>'
        );

        const liveIcon = {
            url: liveDotSvg,
            scaledSize: new google.maps.Size(40, 40),
            anchor: new google.maps.Point(20, 20)
        };

        if (userMarker) {
            userMarker.setPosition(latLng);
            userMarker.setIcon(liveIcon);
        } else {
            userMarker = new google.maps.Marker({
                position: latLng,
                map: map,
                title: "Live Location",
                icon: liveIcon,
                zIndex: 999
            });

            if (!infoWindow) infoWindow = new google.maps.InfoWindow();
            userMarker.addListener("click", function() {
                const accVal = document.getElementById("gpsAccuracy") ? document.getElementById("gpsAccuracy").innerText : "";
                infoWindow.setContent(
                    '<div style="padding:6px; font-family:sans-serif; min-width:140px;">' +
                    '<div class="d-flex align-items-center mb-1 text-success fw-bold">' +
                    '  <span class="live-pulse-dot me-2"></span> Live Location' +
                    '</div>' +
                    '<div class="small text-dark"><strong>Lat:</strong> ' + pos.lat.toFixed(6) + '</div>' +
                    '<div class="small text-dark"><strong>Lng:</strong> ' + pos.lng.toFixed(6) + '</div>' +
                    (accVal ? '<div class="small text-muted mt-1"><i class="fas fa-bullseye me-1"></i> Accuracy: ' + escapeHtml(accVal) + '</div>' : '') +
                    '</div>'
                );
                infoWindow.open(map, userMarker);
            });
        }

        // Live Accuracy Circle (semi-transparent GPS radius)
        if (accuracy && accuracy > 0) {
            if (userAccuracyCircle) {
                userAccuracyCircle.setCenter(latLng);
                userAccuracyCircle.setRadius(accuracy);
            } else {
                userAccuracyCircle = new google.maps.Circle({
                    strokeColor: "#1a73e8",
                    strokeOpacity: 0.35,
                    strokeWeight: 1.5,
                    fillColor: "#1a73e8",
                    fillOpacity: 0.12,
                    map: map,
                    center: latLng,
                    radius: accuracy,
                    clickable: false,
                    zIndex: 1
                });
            }
        }
    }

    // Recenter map on user's Live Location
    function recenterLiveLocation() {
        if (!map) return;
        const pos = getUserPosition();
        map.panTo(pos);
        map.setZoom(16);
        if (userMarker && infoWindow) {
            const accVal = document.getElementById("gpsAccuracy") ? document.getElementById("gpsAccuracy").innerText : "";
            infoWindow.setContent(
                '<div style="padding:6px; font-family:sans-serif; min-width:140px;">' +
                '<div class="d-flex align-items-center mb-1 text-success fw-bold">' +
                '  <span class="live-pulse-dot me-2"></span> Live Location' +
                '</div>' +
                '<div class="small text-dark"><strong>Lat:</strong> ' + pos.lat.toFixed(6) + '</div>' +
                '<div class="small text-dark"><strong>Lng:</strong> ' + pos.lng.toFixed(6) + '</div>' +
                (accVal ? '<div class="small text-muted mt-1"><i class="fas fa-bullseye me-1"></i> Accuracy: ' + escapeHtml(accVal) + '</div>' : '') +
                '</div>'
            );
            infoWindow.open(map, userMarker);
        }
    }

    var isMapLiveFixed = false;

    // Fallback to IP-based Geolocation if GPS hardware is unavailable or denied
    function fetchMapIpLocation() {
        if (isMapLiveFixed && currentLocation && (currentLocation.lat !== defaultLocation.lat || currentLocation.lng !== defaultLocation.lng)) {
            return;
        }
        fetch("https://get.geojs.io/v1/ip/geo.json")
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.latitude && data.longitude) {
                    const lat = parseFloat(data.latitude);
                    const lng = parseFloat(data.longitude);
                    const city = data.city || "Detected City";
                    if (!isMapLiveFixed || !currentLocation) {
                        handleGpsSuccess({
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
                console.warn("Map IP Geolocation fallback failed:", err);
                if (!currentLocation) {
                    applyMapDefaultFallback("Surat (Default Location)");
                }
            });
    }

    function applyMapDefaultFallback(label) {
        const latEl = document.getElementById("latitude");
        const lngEl = document.getElementById("longitude");
        const gpsStatus = document.getElementById("gpsStatusText");
        const gpsAccEl = document.getElementById("gpsAccuracy");
        const liveStatusEl = document.getElementById("liveStatusText");

        if (!currentLocation) {
            currentLocation = defaultLocation;
            if (gpsStatus) gpsStatus.innerHTML = '<span class="text-warning"><i class="fas fa-map-marker-alt me-1"></i> ' + (label || "Surat (Default Location)") + '</span>';
            if (liveStatusEl) liveStatusEl.textContent = "Ready";
            if (latEl) latEl.innerHTML = defaultLocation.lat.toFixed(6);
            if (lngEl) lngEl.innerHTML = defaultLocation.lng.toFixed(6);
            if (gpsAccEl) gpsAccEl.innerHTML = "Default";
            updateUserMarkerOnMap(currentLocation);

            if (map && !lastSearchedLocation && !hasInitialCenter) {
                map.setCenter(currentLocation);
                map.setZoom(14);
                hasInitialCenter = true;
            }
        }
    }

    function handleGpsSuccess(position) {
        const lat = position.coords.latitude;
        const lng = position.coords.longitude;
        const speed = position.coords.speed;
        const accuracy = position.coords.accuracy;
        const isIp = position.source === "ip";
        const city = position.city || "";

        currentLocation = { lat: lat, lng: lng };
        if (!isIp) isMapLiveFixed = true;

        const latEl = document.getElementById("latitude");
        const lngEl = document.getElementById("longitude");
        const gpsStatus = document.getElementById("gpsStatusText");
        const gpsAccEl = document.getElementById("gpsAccuracy");
        const liveStatusEl = document.getElementById("liveStatusText");

        if (gpsStatus) {
            if (isIp) {
                gpsStatus.innerHTML = '<span class="text-primary"><i class="fas fa-map-marker-alt me-1"></i> Live Location (' + city + ')</span>';
            } else {
                gpsStatus.innerHTML = '<span class="text-success"><i class="fas fa-satellite-dish me-1"></i> Live Location (' + lat.toFixed(4) + ', ' + lng.toFixed(4) + ')</span>';
            }
        }
        if (liveStatusEl) {
            liveStatusEl.textContent = isIp ? city : "Live";
        }

        if (latEl) latEl.innerHTML = lat.toFixed(6);
        if (lngEl) lngEl.innerHTML = lng.toFixed(6);
        if (gpsAccEl) {
            gpsAccEl.innerHTML = isIp ? ('&plusmn;' + Math.round(accuracy) + ' m (' + city + ')') : (accuracy ? ('&plusmn;' + Math.round(accuracy) + ' m') : 'High');
        }

        let speedKm = 0;
        if (speed != null && !isNaN(speed)) {
            speedKm = (speed * 3.6).toFixed(1);
        }
        const speedEl = document.getElementById("speed");
        if (speedEl) speedEl.innerHTML = speedKm + " km/h";

        detectRoad(speedKm);

        // Place or move user Live GPS marker and accuracy ring
        updateUserMarkerOnMap(currentLocation, accuracy);

        // Smoothly center on user's live position on first fix
        if (map && !lastSearchedLocation && !hasInitialCenter) {
            map.panTo(currentLocation);
            map.setZoom(16);
            hasInitialCenter = true;
        }

        // Recalculate distance and route to searched place if present
        if (lastSearchedLocation) {
            const aerialKm = calculateDistance(lat, lng, lastSearchedLocation.lat, lastSearchedLocation.lng);
            const aerialText = aerialKm < 1 ? (aerialKm * 1000).toFixed(0) + " m" : aerialKm.toFixed(2) + " km";
            fetchRoadRoute(currentLocation, { lat: lastSearchedLocation.lat, lng: lastSearchedLocation.lng }, lastSearchedLocation, aerialText);
        }
    }

    // Get and track the user's Live GPS location
    function getCurrentLocation() {
        const latEl = document.getElementById("latitude");
        const lngEl = document.getElementById("longitude");
        const gpsStatus = document.getElementById("gpsStatusText");
        const liveStatusEl = document.getElementById("liveStatusText");

        if (latEl && (!currentLocation || latEl.innerHTML === "Loading...")) latEl.innerHTML = "Fetching...";
        if (lngEl && (!currentLocation || lngEl.innerHTML === "Loading...")) lngEl.innerHTML = "Fetching...";
        if (gpsStatus && !currentLocation) gpsStatus.textContent = "Locating GPS...";
        if (liveStatusEl) liveStatusEl.textContent = "Locating...";

        if (!navigator.geolocation) {
            console.warn("Geolocation not supported by browser, trying IP fallback...");
            fetchMapIpLocation();
            return;
        }

        // Tier 1: Fast High-Accuracy Fix (Mobile GPS / Wi-Fi)
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                handleGpsSuccess(pos);
            },
            function(err1) {
                console.warn("Map Tier 1 GPS fix unsuccessful, trying Tier 2 network fix...", err1);
                // Tier 2: Standard Network Accuracy (No GPS chip required)
                navigator.geolocation.getCurrentPosition(
                    function(pos) {
                        handleGpsSuccess(pos);
                    },
                    function(err2) {
                        console.warn("Map Tier 2 network fix unsuccessful, trying Tier 3 IP location...", err2);
                        // Tier 3: IP Geolocation (City-level real location, e.g. Vadodara)
                        fetchMapIpLocation();
                    },
                    { enableHighAccuracy: false, timeout: 5000, maximumAge: 60000 }
                );
            },
            { enableHighAccuracy: true, timeout: 5000, maximumAge: 10000 }
        );

        // Continuous live tracking
        navigator.geolocation.watchPosition(
            function (position) {
                handleGpsSuccess(position);
            },
            function (error) {
                console.warn("Map watchPosition error:", error);
                if (!isMapLiveFixed && !currentLocation) {
                    fetchMapIpLocation();
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 5000
            }
        );
    }

    // Helper to get user-friendly label for place types
    function getPlaceLabel(type) {
        if (type === "hospital") return "Hospitals";
        if (type === "gas_station" || type === "fuel") return "Petrol Pumps";
        if (type === "police") return "Police Stations";
        return type;
    }

    // Helper to update status message under Quick Actions
    function updateQuickStatus(msg, alertType) {
        const statusEl = document.getElementById("quickActionStatus");
        if (!statusEl) return;
        statusEl.style.display = "block";
        const alertClass = alertType === "success" ? "alert alert-success" : (alertType === "warning" ? "alert alert-warning" : "alert alert-danger");
        statusEl.className = alertClass + " py-1 px-2 mt-2 mb-0 small text-center";
        statusEl.innerHTML = msg;
    }

    // Clear all active nearby place markers and sidebar list
    function clearNearbyPlaces() {
        placeMarkers.forEach(function (m) { m.setMap(null); });
        placeMarkers = [];
        const clearBtn = document.getElementById("btnClearPlaces");
        if (clearBtn) clearBtn.style.display = "none";
        const countBadge = document.getElementById("nearbyCountBadge");
        if (countBadge) countBadge.style.display = "none";
        const statusEl = document.getElementById("quickActionStatus");
        if (statusEl) statusEl.style.display = "none";
        const cardEl = document.getElementById("nearbyPlacesCard");
        if (cardEl) cardEl.style.display = "none";
        const listEl = document.getElementById("nearbyPlacesList");
        if (listEl) listEl.innerHTML = "";
        if (infoWindow) infoWindow.close();
        if (routePolyline && !lastSearchedLocation) {
            routePolyline.setMap(null);
            routePolyline = null;
        }
        const distBar = document.getElementById("searchBarDistanceBar");
        if (distBar && !lastSearchedLocation) distBar.style.display = "none";
    }

    // Generate distinct SVG pin icons for each place type
    function getNearbyIcon(type) {
        let color = "#dc3545"; // Hospital Red
        let text = "H";
        if (type === "gas_station" || type === "fuel") {
            color = "#fd7e14"; // Gas Orange
            text = "FUEL";
        } else if (type === "police") {
            color = "#0d6efd"; // Police Blue
            text = "COP";
        }

        const fontSize = text.length > 2 ? "9" : "13";
        const svg =
            '<svg width="34" height="42" viewBox="0 0 34 42" xmlns="http://www.w3.org/2000/svg">' +
            '<path d="M17 0 C7.6 0 0 7.6 0 17 C0 29.8 17 42 17 42 C17 42 34 29.8 34 17 C34 7.6 26.4 0 17 0 Z" fill="' + color + '" stroke="#ffffff" stroke-width="2"/>' +
            '<circle cx="17" cy="16" r="10" fill="#ffffff"/>' +
            '<text x="17" y="20" font-size="' + fontSize + '" font-weight="900" fill="' + color + '" text-anchor="middle" font-family="Arial, sans-serif">' + text + '</text>' +
            '</svg>';

        return {
            url: "data:image/svg+xml;charset=UTF-8," + encodeURIComponent(svg),
            scaledSize: new google.maps.Size(34, 42),
            anchor: new google.maps.Point(17, 42)
        };
    }

    // Called when user clicks "Get Route & Distance" on any nearby place InfoWindow
    function navigateToNearbyPlace(lat, lng, name, address) {
        if (infoWindow) infoWindow.close();
        const searchInput = document.getElementById("locationSearch");
        if (searchInput) searchInput.value = name;

        displaySearchResult({
            lat: lat,
            lng: lng,
            name: name,
            address: address || name
        });
    }

    // Render place markers on map, populate sidebar list, calculate distances, and route to closest
    function renderNearbyResults(places, type) {
        clearNearbyPlaces();

        if (!places || places.length === 0) {
            updateQuickStatus('<i class="fas fa-exclamation-triangle me-1"></i> No nearby ' + getPlaceLabel(type) + ' found in this vicinity.', 'warning');
            return;
        }

        const userPos = getUserPosition();

        // Calculate straight-line distance from user position and sort closest first
        places.forEach(function (p) {
            p.distanceKm = calculateDistance(userPos.lat, userPos.lng, p.lat, p.lng);
        });
        places.sort(function (a, b) { return a.distanceKm - b.distanceKm; });

        const bounds = new google.maps.LatLngBounds();
        bounds.extend(new google.maps.LatLng(userPos.lat, userPos.lng));

        const icon = getNearbyIcon(type);

        places.forEach(function (place, idx) {
            const latLng = new google.maps.LatLng(place.lat, place.lng);
            if (idx < 15 || place.distanceKm <= 5) {
                bounds.extend(latLng);
            }

            const marker = new google.maps.Marker({
                position: latLng,
                map: map,
                title: place.name,
                icon: icon,
                animation: google.maps.Animation.DROP,
                zIndex: 500 - idx
            });

            const distText = place.distanceKm < 1 ? (place.distanceKm * 1000).toFixed(0) + " m" : place.distanceKm.toFixed(2) + " km";
            const safeName = escapeHtml(place.name);
            const safeAddress = escapeHtml(place.address || place.name);
            const jsSafeName = place.name.replace(/\\/g, "\\\\").replace(/'/g, "\\'");
            const jsSafeAddress = (place.address || place.name).replace(/\\/g, "\\\\").replace(/'/g, "\\'");

            marker.addListener("click", function () {
                if (!infoWindow) infoWindow = new google.maps.InfoWindow();
                const content =
                    '<div style="padding:6px; max-width:240px; font-family:sans-serif;">' +
                    '<strong class="text-primary d-block mb-1" style="font-size:14px;">' + safeName + '</strong>' +
                    '<div class="badge bg-success mb-2"><i class="fas fa-location-arrow me-1"></i> ' + distText + ' away</div>' +
                    '<div class="small text-muted mb-2">' + safeAddress + '</div>' +
                    '<button type="button" class="btn btn-sm btn-primary w-100" onclick="navigateToNearbyPlace(' + place.lat + ', ' + place.lng + ', \'' + jsSafeName + '\', \'' + jsSafeAddress + '\')">' +
                    '<i class="fas fa-route me-1"></i> Get Route & Distance' +
                    '</button>' +
                    '</div>';
                infoWindow.setContent(content);
                infoWindow.open(map, marker);
            });

            placeMarkers.push(marker);
        });

        // Populate Sidebar Nearby Places List for Instant Access
        const listEl = document.getElementById("nearbyPlacesList");
        const cardEl = document.getElementById("nearbyPlacesCard");
        const titleEl = document.getElementById("nearbyListTitle");
        if (listEl && cardEl) {
            listEl.innerHTML = "";
            const iconBadge = type === "hospital" ? '<i class="fas fa-hospital text-danger me-1"></i>' : (type === "gas_station" ? '<i class="fas fa-gas-pump text-warning me-1"></i>' : '<i class="fas fa-shield-alt text-primary me-1"></i>');
            if (titleEl) titleEl.innerHTML = iconBadge + ' Nearby ' + getPlaceLabel(type) + ' (' + places.length + ')';

            // Show top 25 closest in the sidebar list
            places.slice(0, 25).forEach(function(place, idx) {
                const distText = place.distanceKm < 1 ? (place.distanceKm * 1000).toFixed(0) + " m" : place.distanceKm.toFixed(2) + " km";
                const isClosest = idx === 0;
                const badgeColor = isClosest ? "bg-success" : (place.distanceKm <= 1.5 ? "bg-primary" : "bg-secondary");

                const a = document.createElement("button");
                a.type = "button";
                a.className = "list-group-item list-group-item-action text-start py-2 px-3 " + (isClosest ? "border-start border-4 border-success bg-light" : "");
                a.innerHTML =
                    '<div class="d-flex justify-content-between align-items-center mb-1">' +
                    '<span class="fw-bold text-dark text-truncate" style="font-size:13px;">' +
                    (isClosest ? '<span class="badge bg-danger me-1">Nearest</span>' : '<span class="badge bg-light text-dark border me-1">#' + (idx + 1) + '</span>') +
                    escapeHtml(place.name) +
                    '</span>' +
                    '<span class="badge ' + badgeColor + ' ms-2 text-nowrap"><i class="fas fa-location-arrow me-1"></i>' + distText + '</span>' +
                    '</div>' +
                    '<div class="small text-muted text-truncate mb-1" style="font-size:11px;">' + escapeHtml(place.address || place.name) + '</div>' +
                    '<div class="d-flex justify-content-end gap-1">' +
                    '<span class="badge bg-outline-primary text-primary border border-primary py-1 px-2" style="font-size:10px;"><i class="fas fa-route me-1"></i> View & Route</span>' +
                    '</div>';

                a.onclick = function() {
                    if (map) {
                        map.panTo({ lat: place.lat, lng: place.lng });
                        map.setZoom(16);
                    }
                    if (placeMarkers[idx]) {
                        google.maps.event.trigger(placeMarkers[idx], "click");
                    }
                    fetchRoadRoute(userPos, { lat: place.lat, lng: place.lng }, place, distText);
                };

                listEl.appendChild(a);
            });
            cardEl.style.display = "block";
        }

        // Auto-select and route to the #1 closest station immediately
        if (places.length > 0 && placeMarkers.length > 0) {
            const closest = places[0];
            const closestDistText = closest.distanceKm < 1 ? (closest.distanceKm * 1000).toFixed(0) + " m" : closest.distanceKm.toFixed(2) + " km";

            // Open InfoWindow on closest place
            setTimeout(function() {
                if (placeMarkers[0]) {
                    google.maps.event.trigger(placeMarkers[0], "click");
                }
            }, 300);

            // Automatically plot navigation driving route to closest place
            fetchRoadRoute(userPos, { lat: closest.lat, lng: closest.lng }, closest, closestDistText);

            // Set camera view centered comfortably between user and closest place
            if (map) {
                const focusBounds = new google.maps.LatLngBounds();
                focusBounds.extend(new google.maps.LatLng(userPos.lat, userPos.lng));
                focusBounds.extend(new google.maps.LatLng(closest.lat, closest.lng));
                if (places[1]) focusBounds.extend(new google.maps.LatLng(places[1].lat, places[1].lng));
                map.fitBounds(focusBounds);
                const listener = google.maps.event.addListener(map, "idle", function () {
                    if (map.getZoom() > 16) map.setZoom(16);
                    if (map.getZoom() < 14) map.setZoom(14);
                    google.maps.event.removeListener(listener);
                });
            }
        }

        // Update status text & badges
        const label = getPlaceLabel(type);
        const closestText = places[0].distanceKm < 1 ? (places[0].distanceKm * 1000).toFixed(0) + " m" : places[0].distanceKm.toFixed(1) + " km";
        updateQuickStatus('<i class="fas fa-check-circle me-1"></i> Found <strong>' + places.length + '</strong> ' + label + ' (Closest: <strong>' + closestText + '</strong>)', 'success');

        const countBadge = document.getElementById("nearbyCountBadge");
        if (countBadge) {
            countBadge.textContent = places.length + " " + label;
            countBadge.style.display = "inline-block";
        }

        const clearBtn = document.getElementById("btnClearPlaces");
        if (clearBtn) clearBtn.style.display = "block";
    }

    // Called by Quick Action buttons (Nearby Hospitals, Petrol Pumps, Police Station)
    function searchPlace(type) {
        if (!map) {
            if (window.google && window.google.maps) {
                try { initMap(); } catch(e) {}
            }
            if (!map) {
                alert("Navigation map is still loading. Please try again in a moment.");
                return;
            }
        }

        const btnId = type === "hospital" ? "btnQuickHospital" : (type === "gas_station" ? "btnQuickGas" : "btnQuickPolice");
        const btn = document.getElementById(btnId);
        const origHtml = btn ? btn.innerHTML : "";
        if (btn) {
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Finding...';
            btn.disabled = true;
        }

        const label = getPlaceLabel(type);
        updateQuickStatus('<span class="spinner-border spinner-border-sm me-1"></span> Locating nearby ' + label + '...', 'warning');

        function restoreBtn() {
            if (btn) {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }
        }

        const userPos = getUserPosition();

        // Safety timeout so button CAN NEVER get stuck on loading
        const timerId = setTimeout(function () {
            restoreBtn();
        }, 5000);

        // Primary: Query our dedicated local backend endpoint api_nearby.php
        const apiUrl = "api_nearby.php?type=" + encodeURIComponent(type) +
                       "&lat=" + encodeURIComponent(userPos.lat) +
                       "&lng=" + encodeURIComponent(userPos.lng);

        fetch(apiUrl, { headers: { "Accept": "application/json" } })
        .then(function (res) {
            if (!res.ok) throw new Error("HTTP error " + res.status);
            return res.json();
        })
        .then(function (data) {
            clearTimeout(timerId);
            restoreBtn();

            if (data && data.places && data.places.length > 0) {
                renderNearbyResults(data.places, type);
            } else {
                searchPlaceWithNominatim(type, restoreBtn);
            }
        })
        .catch(function (err) {
            console.warn("api_nearby.php failed, trying direct Nominatim fallback:", err);
            searchPlaceWithNominatim(type, function () {
                clearTimeout(timerId);
                restoreBtn();
            });
        });
    }

    // Direct client-side fallback for nearby search using bounded OpenStreetMap Nominatim
    function searchPlaceWithNominatim(type, onComplete) {
        const userPos = getUserPosition();
        const delta = 0.14; // ~15km radius around user
        const minLon = (userPos.lng - delta).toFixed(4);
        const maxLon = (userPos.lng + delta).toFixed(4);
        const minLat = (userPos.lat - delta).toFixed(4);
        const maxLat = (userPos.lat + delta).toFixed(4);

        let primaryQuery = "hospital";
        let backupQuery = "clinic";
        if (type === "gas_station") {
            primaryQuery = "fuel";
            backupQuery = "petrol pump";
        } else if (type === "police") {
            primaryQuery = "police station";
            backupQuery = "police";
        }

        const primaryUrl = "https://nominatim.openstreetmap.org/search?format=json&limit=15&countrycodes=in" +
            "&viewbox=" + minLon + "," + maxLat + "," + maxLon + "," + minLat +
            "&bounded=1&q=" + encodeURIComponent(primaryQuery);

        fetch(primaryUrl, { headers: { "Accept": "application/json" } })
        .then(function(res) { return res.json(); })
        .then(function(results) {
            if (results && results.length > 0) return results;
            const backupUrl = "https://nominatim.openstreetmap.org/search?format=json&limit=15&countrycodes=in" +
                "&viewbox=" + minLon + "," + maxLat + "," + maxLon + "," + minLat +
                "&bounded=1&q=" + encodeURIComponent(backupQuery);
            return fetch(backupUrl, { headers: { "Accept": "application/json" } })
                .then(function(r) { return r.json(); });
        })
        .then(function(results) {
            if (onComplete) onComplete();

            if (!results || results.length === 0) {
                updateQuickStatus('<i class="fas fa-exclamation-triangle me-1"></i> No nearby ' + getPlaceLabel(type) + ' found in this vicinity.', 'warning');
                return;
            }

            const items = results.map(function(place) {
                const lat = parseFloat(place.lat);
                const lng = parseFloat(place.lon);
                const name = place.name || (place.display_name ? place.display_name.split(",")[0] : getPlaceLabel(type));
                return {
                    name: name,
                    lat: lat,
                    lng: lng,
                    address: place.display_name || name
                };
            });

            renderNearbyResults(items, type);
        })
        .catch(function(err) {
            console.error("Direct nearby search error:", err);
            if (onComplete) onComplete();
            updateQuickStatus('<i class="fas fa-times-circle me-1"></i> Unable to load places. Please check connection.', 'danger');
        });
    }

    // Basic road type detection based on speed
    function detectRoad(speed) {
        let road = "School Zone";
        let limit = 20;

        if (speed >= 80) {
            road = "Highway";
            limit = 100;
        } else if (speed >= 50) {
            road = "City Road";
            limit = 50;
        } else if (speed >= 30) {
            road = "Village Road";
            limit = 40;
        }

        const roadEl = document.getElementById("roadType");
        if (roadEl) {
            roadEl.innerHTML = road;
            roadEl.className = "badge " + (road === "Highway" ? "bg-danger" : (road === "City Road" ? "bg-primary" : "bg-warning text-dark"));
        }

        const limitEl = document.getElementById("speedLimit");
        if (limitEl) limitEl.innerHTML = limit + " km/h";

        if (speed > limit) {
            alert("Overspeed Warning! Your speed is " + speed + " km/h. Speed limit is " + limit + " km/h.");
        }
    }

    // Immediately initialize autocomplete and GPS tracking without waiting for Google Maps
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function() {
            initSearchAutocomplete();
            getCurrentLocation();
            if (typeof startClock === "function") startClock();
        });
    } else {
        initSearchAutocomplete();
        getCurrentLocation();
        if (typeof startClock === "function") startClock();
    }
</script>

<?php
include "includes/footer.php";
?>