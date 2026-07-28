<?php

require 'db_connect.php';
require 'vendor/autoload.php';
require 'classes/User.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

//initialise an array for success and error messages
$messages = [];

//check if the user is in the process of registration
if (!isset($_SESSION['pending_user']) || !isset($_SESSION['verification_code'])) {
    header("Location: register.php");
    exit();
}

$pending_user = $_SESSION['pending_user'];
$email = $pending_user['email'];

//handle verification form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = htmlspecialchars($_POST['code']);

    if ($code == $_SESSION['verification_code']) {
        try {
            $user = new User($pdo);
            
            //check if user already exists before creating account
            if ($user->userExists($pending_user['email'], $pending_user['phone_number'])) {
                $messages[] = "An account with this email or phone number already exists.";
                unset($_SESSION['pending_user'], $_SESSION['verification_code']);
                header("refresh:2;url=register.php");
                exit();
            }

            //create user account if verified
            $sql_stmt = $pdo->prepare("INSERT INTO users (email, password, first_name, last_name, phone_number) 
                                  VALUES (:email, :password, :first_name, :last_name, :phone_number)");
            $sql_stmt->execute([
                'email' => $pending_user['email'],
                'password' => $pending_user['password'],
                'first_name' => $pending_user['first_name'],
                'last_name' => $pending_user['last_name'],
                'phone_number' => $pending_user['phone_number']
            ]);

            $userID = $pdo->lastInsertId();
            $_SESSION['user_id'] = $userID;
            $_SESSION['email'] = $pending_user['email'];
            $_SESSION['first_name'] = $pending_user['first_name'];
            $_SESSION['last_name'] = $pending_user['last_name'];

            //clear verification data
            unset($_SESSION['pending_user'], $_SESSION['verification_code']);

            //output the success message and redirect the user to the home page
            echo '<!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Account Verified</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body {
                        background-color: #c7edda;
                        font-family: Arial, sans-serif;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        height: 100vh;
                        margin: 0;
                    }
                    .message-container {
                        background-color: #ffffff;
                        border-radius: 8px;
                        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
                        padding: 30px;
                        text-align: center;
                        max-width: 800px;
                    }
                    .message-title {
                        color: #3986ff;
                        font-size: 2rem;
                        font-weight: bold;
                        margin-bottom: 10px;
                        text-transform: uppercase;
                    }
                    .message-text {
                        color: #333;
                        font-size: 1.1rem;
                        margin-bottom: 20px;
                    }
                </style>
                <meta http-equiv="refresh" content="2;url=home.php">
            </head>
            <body>
                <div class="message-container">
                    <h1 class="message-title">Your Account Has Been Verified!</h1>
                    <p class="message-text">You will be redirected to the homepage shortly...</p>
                </div>
            </body>
            </html>';
            exit();
        } catch (Exception $e) {
            $messages[] = "An error occurred while creating your account. Please try again.";
        }
    } else {
        if (!isset($_SESSION['failed_attempts'])) {
            $_SESSION['failed_attempts'] = 0;
        }

        $_SESSION['failed_attempts']++;

        if ($_SESSION['failed_attempts'] >= 3) {
            unset($_SESSION['pending_user'], $_SESSION['verification_code'], $_SESSION['failed_attempts']);
            
            //output failure message if verification fails and redirect the user to the registration page
            echo '<!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Registration Failed</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body {
                        background-color: #f8d7da;
                        font-family: Arial, sans-serif;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        height: 100vh;
                        margin: 0;
                    }
                    .message-container {
                        background-color: #ffffff;
                        border-radius: 8px;
                        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
                        padding: 30px;
                        text-align: center;
                        max-width: 800px;
                    }
                    .message-title {
                        color: #dc3545;
                        font-size: 2rem;
                        font-weight: bold;
                        margin-bottom: 10px;
                        text-transform: uppercase;
                    }
                    .message-text {
                        color: #333;
                        font-size: 1.1rem;
                        margin-bottom: 20px;
                    }
                </style>
                <meta http-equiv="refresh" content="4;url=register.php">
            </head>
            <body>
                <div class="message-container">
                    <h1 class="message-title">Registration Failed</h1>
                    <p class="message-text">Too many failed attempts. Please try registering again.</p>
                </div>
            </body>
            </html>';
            exit();
        } else {
            $messages[] = "Invalid verification code. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<!-- verification page with the form in center -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Account</title>
    <!-- include bootstrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .verify-container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            padding: 30px;
            text-align: center;
            width: 100%;
            max-width: 500px;
            margin: 20px;
        }
        .verify-title {
            color: #3986ff;
            font-size: 2.5rem;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .messages {
            margin-bottom: 15px;
        }
        .message-success {
            color: #286bdb;
            font-weight: bold;
        }
        .message-error {
            color: #dc3545;
            font-weight: bold;
        }
        .verify-form {
            margin-top: 20px;
        }
        .form-label {
            color: #3986ff;
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }
        .form-control {
            border: 2px solid #3986ff;
            border-radius: 5px;
            padding: 10px;
            width: 100%;
            margin-bottom: 20px;
        }
        .form-control:focus {
            box-shadow: 0 0 5px #3986ff;
            outline: none;
        }
        .btn-verify {
            background-color: #3986ff;
            color: #ffffff;
            border: none;
            padding: 12px 30px;
            font-size: 1.2rem;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            transition: background-color 0.3s;
        }
        .btn-verify:hover {
            background-color: #286bdb;
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <h1 class="verify-title">Verify Your Email</h1>
        
        <div class="messages">
            <?php foreach ($messages as $message): ?>
                <p class="<?php echo strpos($message, 'Invalid') !== false ? 'message-error' : 'message-success'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endforeach; ?>
        </div>

        <form class="verify-form" action="verify.php" method="POST">
            <label for="code" class="form-label">Enter Verification Code:</label>
            <input type="text" id="code" name="code" class="form-control" required>
            <button type="submit" class="btn-verify">Verify</button>
        </form>
    </div>
</body>
</html>
