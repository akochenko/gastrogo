<?php
$config = require __DIR__ . '/config.php';

require 'db_connect.php';
require 'classes/User.php';
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

//initialising form variables
$first_name = '';
$last_name = '';
$email = '';
$phone_number = '';
$error_message = '';

//this method masks the email address by replacing the username with asterisks
//preconditions: email must be in the correct format
//postconditions: returns the masked email address
function maskEmail($email) {
    if (strpos($email, '@') !== false) {
        list($name, $domain) = explode('@', $email);
        $masked_name = str_repeat('*', strlen($name));
        return $masked_name . '@' . $domain;
    }
    return $email;
}

//handle registration form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //sanitising user input
    $first_name = htmlspecialchars($_POST['first_name']);
    $last_name = htmlspecialchars($_POST['last_name']);
    $email = htmlspecialchars($_POST['email']);
    $phone_number = htmlspecialchars($_POST['phone_number']);
    $password = htmlspecialchars($_POST['password']);
    $confirm_password = htmlspecialchars($_POST['confirm_password']);

    $user = new User($pdo);

    //validate email format
    $email_pattern = '/^[^@]+@gmail\.com$/';
    if (!preg_match($email_pattern, $email)) {
        $error_message = "Email must be in the format *****@gmail.com.";
    }
    //validate password format
    elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
        $error_message = "Password must be at least 8 characters long, contain at least one uppercase letter, one lowercase letter, one number, and one special character.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    } else {
        $verification_code = rand(100000, 999999);
        $_SESSION['verification_code'] = $verification_code;
        $_SESSION['pending_user'] = [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone_number' => $phone_number,
            'password' => password_hash($password, PASSWORD_DEFAULT)
        ];

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $config['smtp']['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['smtp']['username'];
            $mail->Password = $config['smtp']['password'];
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('no-reply@gastrogo.com', 'GastroGo');
            $mail->addAddress($email);

            $mail->isHTML(false);
            $mail->Subject = 'Email Verification Code';
            $mail->Body = "Your verification code is: $verification_code";

            $mail->send();
            header('Location: verify.php');
            exit();
        } catch (Exception $e) {
            $error_message = "Failed to send verification code. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<!-- registration page with a form in the middle -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - GastroGo</title>
    <!-- include bootstrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .register-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .register-form {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
        }
        .register-title {
            font-size: 2.5rem;
            color: #3986ff;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-label {
            color: #3986ff;
            font-weight: bold;
        }
        .form-control {
            border: 2px solid #3986ff;
            border-radius: 5px;
        }
        .form-control:focus {
            box-shadow: 0 0 5px #3986ff;
            border-color: #3986ff;
        }
        .btn-register {
            background-color: #3986ff;
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            font-size: 1.2rem;
            border-radius: 5px;
            margin-top: 15px;
            width: 100%;
        }
        .btn-register:hover {
            background-color: #286bdb;
        }
        .links {
            margin-top: 15px;
            text-align: center;
        }
        .links a {
            color: #3986ff;
            text-decoration: none;
        }
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="container register-container">
    <div class="register-form">
        <h1 class="register-title">REGISTER</h1>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger text-center">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- registration form -->
        <form action="register.php" method="POST">
            <label for="first_name" class="form-label">First Name:</label>
            <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($first_name); ?>" required>

            <label for="last_name" class="form-label mt-3">Last Name:</label>
            <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($last_name); ?>" required>

            <label for="email" class="form-label mt-3">Email:</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>

            <label for="phone_number" class="form-label mt-3">Phone Number:</label>
            <input type="text" id="phone_number" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($phone_number); ?>" required>

            <label for="password" class="form-label mt-3">Password:</label>
            <input type="password" id="password" name="password" class="form-control" required>

            <label for="confirm_password" class="form-label mt-3">Confirm Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>

            <button type="submit" class="btn btn-register">Register</button>
        </form>

        <div class="links">
            <p><a href="login.php">Already have an account? Log in</a></p>
        </div>
    </div>
</div>
</body>
</html>
