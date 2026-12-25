<?php
require_once "config/session.php";
require_once "config/database.php";

include "includes/header.php";
include "includes/navbar.php";

$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM trips WHERE user_id = ? ORDER BY trip_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i",$user_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">
                <i class="fas fa-route"></i>
                Trip History
            </h4>
        </div>
        
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <input type="text" id="searchTrip" class="form-control" placeholder="Search Trip.." onkeyup="SearchTrip()">
                </div>

                <div class="col-md-6 text-end">
                    <button class="btn btn-success" onclick="window.print();">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="tripTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Start Location</th>
                            <th>End Location</th>
                            <th>Distance (KM)</th>
                            <th>Average Speed</th>
                            <th>Road Type</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()){ ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($row['start_location']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($row['end_location']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($row['distance']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($row['average_speed']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($row['road_type']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($row['trip_date']); ?>
                                </td>
                                <td>
                                    <a href="delete_trip.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this trip?');">
                                        Delete
                                    </a>
                                </td>
                            </tr><?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function searchTrip(){
        let input = document.getElementById("searchTrip").value.toLowerCase();

        let table = document.getElementById("tripTable");

        let tr = table.getElementsByTagName("tr");

        for(let i=1; i<tr.length; i++){
            let text = tr[i].innerText.toLowerCase();

            tr[i].style.display = text.includes(input) ? "" : "none";
        }
    }
</script>

<?php 
include "includes/footer.php";
?>