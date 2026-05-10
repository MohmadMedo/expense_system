<?php
session_start();
include "dbc.php";

if(isset($_SESSION['user_id'])){
    header("Location: dashboard.php");
    exit();
}

$form_error = "";
$email = "";

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if(empty($email) || empty($password)){
        $form_error = "Please enter your email and password.";
    } else {
        $sql = "SELECT * FROM users WHERE email='$email' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if($result && mysqli_num_rows($result) > 0){
            $row = mysqli_fetch_assoc($result);

            if(password_verify($password, $row['password']) || $password === $row['password']){
                $_SESSION['user_id'] = $row['id'];

                if(isset($row['name'])){
                    $_SESSION['name'] = $row['name'];
                }

                if(isset($row['username'])){
                    $_SESSION['username'] = $row['username'];
                }

                $_SESSION['success_message'] = "Welcome back!";
                header("Location: dashboard.php");
                exit();
            } else {
                $form_error = "Wrong password.";
            }
        } else {
            $form_error = "Email not found.";
        }
    }
}
?>
<?php $body_class = "auth-body"; ?>
<?php include "header.php"; ?>

<div class="auth-page">
    <div class="auth-card animate-zoom delay-1">

        <div class="form-header" style="text-align: center;">
            <h1 class="form-title">Login</h1>
            <p class="form-subtitle">Sign in to access your expense dashboard.</p>
        </div>

        <?php if(!empty($form_error)): ?>
            <div class="flash-message error animate-fade-up delay-2">
                <span class="flash-icon">✖</span>
                <span><?php echo htmlspecialchars($form_error); ?></span>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['success_message'])): ?>
            <div class="flash-message success animate-fade-up delay-2">
                <span class="flash-icon">✔</span>
                <span><?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <form method="POST" style="margin-bottom: 0; box-shadow: none; border: none; padding: 0; background: transparent;">
            <div class="input-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <div class="form-actions" style="margin-top: 20px;">
                <button type="submit" name="login" style="width: 100%;">Login</button>
            </div>

            <p class="form-note" style="text-align: center; margin-top: 18px;">
                Don’t have an account?
                <a href="register.php" style="background: none; color: var(--primary); box-shadow: none; padding: 0; display: inline;">Create one</a>
            </p>
        </form>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const flashMessages = document.querySelectorAll(".flash-message");

    flashMessages.forEach(message => {
        setTimeout(() => {
            message.classList.add("flash-hide");

            setTimeout(() => {
                message.remove();
            }, 450);
        }, 3000);
    });
});
</script>

<?php include "footer.php"; ?>