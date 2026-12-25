<?php 
require_once "config/session.php";
require_once "config/database.php";

include "includes/header.php";
include "includes/navbar.php";
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-tachometer-alt text-primary me-2"></i>Dashboard</h4>
        <span class="badge bg-success py-2 px-3 d-flex align-items-center gap-2 shadow-sm" style="font-size:13px;">
            <span class="live-pulse-dot" style="background:#ffffff; box-shadow:0 0 0 0 rgba(255,255,255,0.7);"></span>
            <span>Live Location: <strong id="topLiveStatus">Active</strong></span>
        </span>
    </div>

    <div class="row">
        <div class="col-md-3">
            <div class="card dashboard-card">
                <i class="fas fa-map-marker-alt"></i>
                
                <h3>Latitude</h3>
                <p id="latitude"><span class="spinner-border spinner-border-sm text-primary" role="status"></span> Locating...</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card">
                <i class="fas fa-location-arrow"></i>
               
                <h3>Longitude</h3>
                <p id="longitude"><span class="spinner-border spinner-border-sm text-primary" role="status"></span> Locating...</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card">
                <i class="fas fa-tachometer-alt"></i>
                <h3>Speed</h3>
                <p id="speed">0 km/h</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card">
                <i class="fas fa-road"></i>
                <h3>Road Type</h3>
                <p id="roadType">Unknown</p>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span class="d-flex align-items-center gap-2">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>Live Location Map</span>
                        <span class="badge bg-light text-success d-flex align-items-center gap-1 ms-2">
                            <span class="live-pulse-dot" style="background:#28a745; box-shadow:0 0 0 0 rgba(40,167,69,0.7);"></span>
                            <span id="dashLiveStatus">Active</span>
                        </span>
                    </span>
                    <a href="map.php" class="btn btn-sm btn-light text-primary fw-bold">
                        <i class="fas fa-external-link-alt me-1"></i> Full Navigation Map
                    </a>
                </div>
                <div class="card-body">
                    <!-- Location Search on Dashboard -->
                    <div class="position-relative mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small text-muted mb-0">
                                <i class="fas fa-search-location text-primary"></i> Search Location
                            </label>
                            <small id="dashGpsIndicator" class="text-success fw-bold d-flex align-items-center">
                                <span class="live-pulse-dot me-1" style="background:#28a745; box-shadow:0 0 0 0 rgba(40,167,69,0.7);"></span> Live Location: <span id="dashGpsStatus">Locating...</span>
                            </small>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-map-marker-alt text-danger"></i></span>
                            <input
                                type="text"
                                id="dashboardLocationSearch"
                                class="form-control"
                                placeholder="Search city, address or landmark..."
                                autocomplete="off">
                            <!-- Live Distance Pill on Dashboard Search Bar -->
                            <span id="dashboardDistancePill" class="input-group-text bg-success text-white fw-bold" style="display: none;">
                                <i class="fas fa-road me-1"></i> <span id="dashboardDistanceText">-- km</span>
                            </span>
                            <button
                                class="btn btn-primary"
                                type="button"
                                id="btnDashboardSearch"
                                onclick="searchLocationDashboard()">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <button
                                class="btn btn-outline-secondary"
                                type="button"
                                title="Clear search"
                                onclick="clearLocationDashboard()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div id="dashboardSearchResultsList" class="list-group position-absolute w-100 shadow mt-1" style="z-index: 1050; display: none; max-height: 250px; overflow-y: auto;"></div>

                        <!-- Distance Details Bar Directly Below Search Bar -->
                        <div id="dashboardDistanceBar" class="mt-2 p-2 px-3 bg-white border border-primary rounded shadow-sm" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <span class="badge bg-danger p-2">
                                        <i class="fas fa-map-marker-alt me-1"></i> <span id="dashBarDestName">Destination</span>
                                    </span>
                                    <span class="badge bg-primary fs-6 p-2">
                                        <i class="fas fa-road me-1"></i> Road: <strong id="dashBarRoadDist">-- km</strong>
                                    </span>
                                    <span class="badge bg-success fs-6 p-2">
                                        <i class="fas fa-clock me-1"></i> Drive Time: <strong id="dashBarRoadTime">-- mins</strong>
                                    </span>
                                    <span class="badge bg-secondary p-2">
                                        <i class="fas fa-arrows-alt-h me-1"></i> Direct: <span id="dashBarAerialDist">-- km</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Search Result Info Badge -->
                    <div id="dashboardSearchResultInfo" class="alert alert-info py-2 px-3 mb-3 small" style="display: none;"></div>

                    <div class="position-relative">
                        <div id="map"></div>
                        <!-- Floating Recenter Live Location Button on Dashboard Map -->
                        <button type="button" class="btn map-floating-btn text-primary d-flex align-items-center gap-1 shadow-sm" id="btnDashboardRecenter" onclick="recenterDashboardLiveLocation();" title="Recenter Live Location">
                            <i class="fas fa-crosshairs text-primary"></i> <span class="d-none d-sm-inline small fw-bold">Live Location</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-info-circle me-1"></i> Trip Details
                </div> 

                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th>Date & Time</th>
                            <td id="clock"></td>
                        </tr>

                        <tr>
                            <th>Speed Limit</th>
                            <td id="speedLimit">0 km/h</td>
                        </tr>

                        <tr>
                            <th>Status</th>
                            <td id="tripStatus">
                                <span class="badge bg-secondary">Not Started</span>
                            </td>
                        </tr>

                        <tr>
                            <th>Live Location</th>
                            <td>
                                <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                    <span class="live-pulse-dot" style="background:#ffffff; box-shadow:0 0 0 0 rgba(255,255,255,0.7);"></span>
                                    <span id="dashTripGpsCoord">Locating...</span>
                                </span>
                            </td>
                        </tr>
                    </table>

                    <button class="btn btn-success w-100 mb-2" onclick="startTrip();">
                        <i class="fas fa-play me-1"></i> Start Trip
                    </button>
                    <button class="btn btn-danger w-100 mb-2" onclick="stopTrip();">
                        <i class="fas fa-stop me-1"></i> Stop Trip
                    </button>
                    <button class="btn btn-outline-primary w-100 btn-sm" type="button" onclick="recenterDashboardLiveLocation();">
                        <i class="fas fa-crosshairs me-1"></i> Focus Live Location
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let tripRunning = false;

    function startTrip(){
        tripRunning = true;

        document.getElementById("tripStatus").innerHTML = "Running";
        alert("Trip Started");
    }

    function stopTrip(){
        tripRunning = false;

        document.getElementById("tripStatus").innerHTML = "Stopped";
        alert("Trip Stopped");
    }
</script>

<script>
    window.onload = function(){
        startClock();
    }
</script>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-warning text-dark">
            Save Trip
        </div>

        <div class="card-body">
            <form id="tripForm">
                <input type="hidden" id="start_location" name="start_location">
                <input type="hidden" id="end_location" name="end_location">
                <input type="hidden" id="distance" name="distance">
                <input type="hidden" id="average_speed" name="average_speed">
                <input type="hidden" id="road_type" name="road_type">

                <button type="button" class="btn btn-primary" onclick="saveTrip();">
                    Save Trip
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    let startLat = "";
    let startLng = "";

    let endLat ="";
    let endLng ="";

    let totalDistance =0;

    function saveTrip(){
        document.getElementById("start_location").value = startLat + "," +startLng;

        document.getElementById("end_location").value = endLat + "," + endLng;

        document.getElementById("distance").value =totalDistance;

        document.getElementById("average_speed").value = document.getElementById("speed").innerHTML;

        document.getElementById("road_type").value = document.getElementById("roadType").innerHTML;

        fetch("save_trip.php",{
            method:"POST",
            body:new FormData(
                document.getElementById("tripForm")
                )
            })
        .then(response=>response.text())

        .then(data=>{
            alert(data);
        });
    }

    //Called from script.js

    function updateTrip(lat,lng,speed){
        if(startLat == ""){
            startLat=lat;
            startLng=lng;
        }

        endLat=lat;
        endLng=lng;

        totalDistance += 0.05;

        if(speed>100){
            alert("OverSpeed Warning!");
        }
    }
</script>
<?php
include "includes/footer.php";
?>
