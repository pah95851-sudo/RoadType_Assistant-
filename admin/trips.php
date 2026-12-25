<?php
session_start();

require_once "../config/database.php";

// Check Admin Login
if(!isset($_SESSION['admin_id'])){

    header("Location: login.php");
    exit();

}

//Delete Trip
if(isset($_GET['delete'])){

    $id = intval($_GET['delete']);

    $stmt = $conn->prepare(
        "DELETE FROM trips WHERE id=?"
    );

    $stmt->bind_param("i",$id);

    $stmt->execute();

    header("Location: trips.php");

    exit();

}

//Fetch Trips

$trips = $conn->query("SELECT trips.*, users.name FROM trips INNER JOIN users ON trips.user_id = users.id ORDER BY trips.id DESC");

include "../includes/header.php";
?>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand">
            <i class="fas fa-route"></i>
            Manage Trips
        </a>

        <a href="dashboard.php" class="btn btn-primary">
            Dashboard
        </a>
    </div>
</nav>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-success text-white">
            <h4>All User trips</h4>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>

                            <th>User</th>

                            <th>Start Location</th>

                            <th>End Location</th>

                            <th>Distance</th>

                            <th>Average Speed</th>

                            <th>Road Type</th>

                            <th>Date</th>

                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while($row->fetch_assoc()){ ?>
                        
                        <tr>
                            <td>
                                <?php echo $row['id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['start_location']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['end_location']); ?>
                            </td>

                            <td>
                                <?php echo $row['distance']; ?>
                            </td>

                            <td>
                                <?php echo $row['average_speed']; ?>
                            </td>

                            <td>
                                <?php echo $row['road_type']; ?>
                            </td>

                            <td>
                                <?php echo $row['trip_date']; ?>
                            </td>

                            <td>
                                <a href="trips.php?delete=<?php echo $row['id']; ?>" class="bnt btn-danger btn-sm" onclick="return confirm('Delete this thip?');">
                                    <i class="fas fa-trash"></i>
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include "../includes/footer.php";
?>