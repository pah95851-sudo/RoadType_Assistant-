<?php 
session_start();
 
require_once "../config/database.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

//Total users
$userQuery = $conn->query("SELECT COUNT(*) AS total FROM users");

$totalUsers = $userQuery->fetch_assoc()['total'];

// Total Trips
$tripQuery = $conn->query("SELECT COUNT(*) AS total FROM trips");

$totalTrips = $tripQuery->fetch_assoc()['total'];

// Total Distance
$distanceQuery = $conn->query("SELECT SUM(distance) AS total FROM trips");

$totalDistance = $distanceQuery->fetch_assoc()['total'] ?? 0;

// Recent Trips
$recentTrips = $conn->query("SELECT trips.*,users.name FROM trips INNER JOIN users ON trips.user_id = users.id ORDER BY trips.trip_date DESC LIMIT 5");

include "../includes/header.php";
?>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand">
            <i class="fas fa-user-shield"></i>
            Admin Panel
        </a>

        <a href="logout.php" class="bnt btn-danger">
            logout
        </a>
    </div>
</nav>

<div class="container mt-4">
    <h2 class="mb-4">
        Welcome Admin
    </h2>

    <div class="row">
        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-users"></i>
                <h3>Total Users</h3>
                <p>
                    <?php echo $totalUsers; ?>
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-route"></i>
                <h3> Total Trips</h3>
                <p>
                    <?php echo $totalTrips; ?>
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card">
                <i class="fas fa-road"></i>
                <h3>Total Distance</h3>
                <p>
                    <?php echo $totalDistance; ?> KM
                </p>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            Recent Trips
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr>
                        <th>User</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Distance</th>
                        <th>Road Type</th>
                        <th>Date</th>
                    </tr>

                    <?php while($row=$recentTrips->fetch_assoc()){ ?>
                
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($row['name']); ?>
                        </td>

                        <td>
                            <?php echo $row['start_location']; ?>
                        </td>
                        
                        <td>
                            <?php echo $row['end_location']; ?>
                        </td>
                        
                        <td>
                            <?php echo $row['distance']; ?>
                        </td>
                        
                        <td>
                            <?php echo $row['road_type']; ?>
                        </td>
                        
                        <td>
                            <?php echo $row['trip_date']; ?>
                        </td>
                        
                    </tr>
                    <?php } ?>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
include "../includes/footer.php";
?>