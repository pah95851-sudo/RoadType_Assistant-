<?php 
session_start();

require_once "../config/database.php";

//Check Admin Login
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

//Delete User
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);

    $stmt = $conn->prepare("DELETE FROM users WEHRE id=?");

    $stmt->bind_param("i".$id);

    $stmt->execute();

    header("Location: users.php");
    exit();
}

//Fetch Users

$users = $conn->query("SELECT * FROM users ORDER BY id DESC");

include "../includes/header.php";
?>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand">
            <i class="fas fa-users"></i>
            Manage Users
        </a>

        <a href="dashboard.php" class="btn btn-primary">
            Dashboard
        </a>
    </div>
</nav>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4>Register Users</h4>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Created Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while($row=$users->fetch_assoc()){ ?>
                    
                        <tr>
                            <td>
                                <?php echo $row['id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['email']); ?>
                            </td>

                            <td>
                                <?php echo $row['phone']; ?>
                            </td>

                            <td>
                                <?php echo $row['created_at']; ?>
                            </td>

                            <td>
                                <a href="users.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user?');">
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