<?php
session_start();

if(isset($_SESSION['user_id'])){
    header("Location: dashboard.php");
    exit();
}

include "includes/header.php";
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-road"></i>
            Smart Road Type Assistant
        </a>

        <div class="ms-auto">
            <a href="login.php" class="btn btn-light me-2">
                Login
            </a>
            <a href="register.php" class="btn btn-warning">
                Register
            </a>
            <a href="admin/login.php" class="btn btn-danger">
                Admin
            </a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="display-4 fw-bold text-primary">
                Smart Road Type Assistant
            </h1>

            <a href="register.php" class="btn btn-primary btn-lg mt-3">
                Get Started
            </a>
        </div>

        <div class="col-md-6 text-center">
            <ing src="assets/imager/road.jpg" class="img-fluid" alt="Road Assistant" style="max-height:350px;">
            </ing>
        </div>
    </div>

    <hr class="my-5">
    <div class="row">
        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-map-marked-alt"></i>
                <h3>Live GPS</h3>
                <p>
                    Track Your Live Location Using GPS.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-road"></i>
                <h3>Road Detection</h3>
                <p>
                    Detect Highway, City, Village, and School Zones.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-tachometer-alt"></i>
                <h3>Speed Monitor</h3>
                <p>
                    Moniter Speed and Receive Safety Alerts.
                </p>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-history"></i>
                <h3>Trip History</h3>
                <p>
                    Save And Review All Previous Trips.
                </p>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-bell"></i>
                <h3>Road Alerts</h3>
                <p>
                    Receive Speed and Road Safety Notifications.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-user-shield"></i>
                <h3>Secure Login</h3>
                <p>
                    User Authentication 
                </p>
            </div>
        </div>
    </div>
</div>
<?php include "includes/footer.php"; ?>