<?php
$config = require __DIR__ . '/config.php';
require 'db_connect.php';
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

//check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

//initialise message arrays and flags
$messages = [];
$show_code_field = true;
$show_password_reset_fields = false;
$redirect_to_settings = false;

//get the user's email from database
$sql_stmt = $pdo->prepare("SELECT email FROM users WHERE id = :id");
$sql_stmt->execute(['id' => $_SESSION['user_id']]);
$email = $sql_stmt->fetchColumn();
//send verification code when the page is loaded
if (!isset($_POST['verify_code']) && !isset($_POST['reset_password'])) {
    //generate verification code
    $verification_code = rand(100000, 999999);
    $_SESSION['reset_verification_code'] = $verification_code;

    //send the code via email using PHPMailer
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $config['smtp']['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp']['username'];
        $mail->Password   = $config['smtp']['password'];
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('no-reply@gastrogo.com', 'GastroGo');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Code';
        $mail->Body    = "Your verification code is: $verification_code";

        $mail->send();
        $messages[] = "A verification code has been sent to your email.";
    } catch (Exception $e) {
        $messages[] = "Failed to send code. Mailer Error: {$mail->ErrorInfo}";
    }
}

//handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    //verify the code entered by the user
    if (isset($_POST['verify_code'])) {
        $input_code = $_POST['verification_code'];

        if ($input_code == $_SESSION['reset_verification_code']) {
            $messages[] = "Verification successful! Please enter your new password.";
            $show_password_reset_fields = true;
            $show_code_field = false;
        } else {
            $messages[] = "Invalid verification code.";
        }
    }

    //handle password reset
    if (isset($_POST['reset_password'])) {
        $new_password_reset = $_POST['new_password_reset'];
        $confirm_password_reset = $_POST['confirm_password_reset'];

        //check password requirements
        $password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';

        if (!preg_match($password_pattern, $new_password_reset)) {
            $messages[] = "Password must be at least 8 characters long, include 1 uppercase letter, 1 lowercase letter, 1 number, and 1 special character.";
            $show_password_reset_fields = true;
            $show_code_field = false;
        } elseif ($new_password_reset === $confirm_password_reset) {
            //update password in database
            $new_password_hashed = password_hash($new_password_reset, PASSWORD_DEFAULT);
            $sql_stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
            $sql_stmt->execute(['password' => $new_password_hashed, 'id' => $_SESSION['user_id']]);

            $messages[] = "Your password has been reset!";
            $redirect_to_settings = true;
            unset($_SESSION['reset_verification_code']);
            $show_password_reset_fields = false;
            $show_code_field = false;
        } else {
            $messages[] = "Passwords do not match.";
            $show_password_reset_fields = true;
            $show_code_field = false;
        }
    }
}
?>

<!DOCTYPE html>
<!-- password reset page -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - GastroGo</title>
    <!-- include bootstrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php if ($redirect_to_settings): ?>
        <meta http-equiv="refresh" content="2;url=account_settings.php">
    <?php endif; ?>
    <style>
        body {
            align-items: center;
            background-color: #c7edda;
            display: flex;
            flex-direction: column;
            font-family: Arial, sans-serif;
            justify-content: center;
            min-height: 100vh;
        }
        .forgot-password-container {
            align-items: center;
            display: flex;
            justify-content: center;
            padding: 0 20px;
            width: 100%;
        }
        .forgot-password-form {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            padding: 30px;
            width: 100%;
        }
        .forgot-password-title {
            color: #3986ff;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
            text-transform: uppercase;
        }
        .form-label {
            color: #3986ff;
            display: block;
            font-weight: bold;
            margin-top: 10px;
        }
        .form-control {
            border: 2px solid #3986ff;
            border-radius: 5px;
            margin: 8px 0;
            padding: 10px;
            width: 100%;
        }
        .btn-forgot-password {
            background-color: #3986ff;
            border: none;
            border-radius: 5px;
            color: #ffffff;
            cursor: pointer;
            font-weight: bold;
            margin-top: 15px;
            padding: 10px 20px;
            width: 100%;
        }
        .btn-forgot-password:hover {
            background-color: #286bdb;
        }
        .messages {
            margin-bottom: 20px;
            text-align: center;
        }
        .messages p {
            border-radius: 5px;
            color: #286bdb;
            font-size: 1.1em;
            font-weight: bold;
            margin: 10px 0;
            padding: 10px;
        }
        .back-button {
            margin-top: 20px;
        }
        .back-button a {
            background-color: #276c4a;
            border-radius: 5px;
            color: #ffffff;
            font-weight: bold;
            padding: 10px 20px;
            text-decoration: none;
        }
        .back-button a:hover {
            background-color: rgb(31, 87, 59);
        }
    </style>
</head>
<body>

<div class="container forgot-password-container">
    <div class="forgot-password-form">
        <h1 class="forgot-password-title">Reset Password</h1>

        <!-- show error messages -->
        <div class="messages">
            <?php foreach ($messages as $message): ?>
                <p><?php echo htmlspecialchars($message); ?></p>
            <?php endforeach; ?>
        </div>

        <?php if (!$redirect_to_settings): ?>
            <!-- verification code form -->
            <form action="forgot_password_account_settings.php" method="POST">
                <?php if ($show_code_field): ?>
                    <label for="verification_code" class="form-label">Enter the code:</label>
                    <input type="text" id="verification_code" name="verification_code" class="form-control" required>
                    <button type="submit" name="verify_code" class="btn-forgot-password">Submit</button>
                <?php elseif ($show_password_reset_fields): ?>
                    <!-- new password form -->
                    <h3 class="form-label">Reset Password</h3>
                    <label for="new_password_reset" class="form-label">New Password:</label>
                    <input type="password" id="new_password_reset" name="new_password_reset" class="form-control" required>
                    <label for="confirm_password_reset" class="form-label">Confirm New Password:</label>
                    <input type="password" id="confirm_password_reset" name="confirm_password_reset" class="form-control" required>
                    <button type="submit" name="reset_password" class="btn-forgot-password">Reset Password</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!$redirect_to_settings): ?>
    <div class="back-button">
        <a href="account_settings.php">Back</a>
    </div>
<?php endif; ?>

</body>
</html> 