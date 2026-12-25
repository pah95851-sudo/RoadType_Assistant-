<?php 
require_once "config/session.php";
require_once "config/database.php";

include "includes/header.php";
include "includes/navbar.php";

$user_id = $_SESSION['user_id'];
$message = "";

//Update Profile

if($_SERVER["REQUEST_METHOD"]=="POST"){

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);

    $stmt = $conn->prepare(
        "UPDATE users SET name=?, email=?, phone=? WHERE id=?"
    );

    $stmt->bind_param("sssi",$name,$email,$phone,$user_id);

    if($stmt->execute()){
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;

        $message = "<div class='alert alert-success'> Profile Update Successfully..</div>";
    }
    else{
        $message = "<div class='alert alert-danger'>Failed to Update Profile..</div>";
    }

    $stmt->close();
}

//Load User Deatils
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");

$stmt->bind_param("i",$user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4>
                        <i class="fas fa-user"></i>
                        My Profile
                    </h4>
                </div>

                <div class="card-body">
                    <?php echo $message; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>"required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>"required>
                        </div>

                        <button type="submit" class="btn btn-success">Update Profile</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
include "includes/footer.php";
?>