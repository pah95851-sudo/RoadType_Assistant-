<?php 
require_once "config/session.php";
require_once "config/database.php";

include "includes/header.php";
include "includes/navbar.php";

$user_id = $_SESSION['user_id'];
$message = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $current_password = trim($_POST["current_password"]);
    $new_password = trim($_POST["new_password"]);
    $confirm_password = trim($_POST["confirm_password"]);

    if($new_password = $confirm_password){
        $message = "<div class='alert alert-danger'>New Password do not match..</div>";
    }
    else{
        $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
        $stmt->bind_param("i",$user_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if(password_verify($current_password,$user['password'])){
            $hashPassword = password_hash($new_password,PASSWORD_DEFAULT);

            $update = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            
            $update->bind_param("si",$hashPassword,$user_id);

            if($update->execute()){
                $message = "<div class'alert alert-success'>Password changed successfully..</div>";
            }
            else{
                $message = "<div class='alert alert-danger'>Failed to change password.</div>";
            }

            $update->close();
        }
        else{
             $message = "<div class='alert alert-danger'>Current password is incorrect.</div>";
        }
        $stmt->close();
    }
}
?>

<div class="container mt-4">
    <div class="row justrify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4>Change Password</h4>
                </div>
                <div class="card-body">
                    <?php echo $message; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">
                                Current Password
                            </label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                New Password
                            </label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Confirm New Password
                            </label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-success w-100">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
include "includes/footer.php";
?>