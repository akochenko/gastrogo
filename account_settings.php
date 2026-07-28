<?php

require 'db_connect.php';
require 'classes/User.php';
session_start();

//check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header('Location: login.php');
    exit();
}

//get the user's data from database
$user = new User($pdo);
$user->setId($user_id);

$sql_stmt = $pdo->prepare("SELECT first_name, last_name, email, phone_number, password FROM users WHERE id = :id");
$sql_stmt->execute(['id' => $user_id]);
$userData = $sql_stmt->fetch(PDO::FETCH_OBJ);

//initialise message arrays for feedback
$info_messages = [];
$password_messages = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //update profile information
    if (isset($_POST['update_info'])) {
        $first_name = htmlspecialchars($_POST['first_name']);
        $last_name = htmlspecialchars($_POST['last_name']);
        $phone_number = htmlspecialchars($_POST['phone_number']);

        if ($user->updateProfile($first_name, $last_name, $userData->email, $phone_number)) {
            $info_messages[] = "Account information updated successfully.";
            $sql_stmt = $pdo->prepare("SELECT first_name, last_name, email, phone_number, password FROM users WHERE id = :id");
            $sql_stmt->execute(['id' => $user_id]);
            $userData = $sql_stmt->fetch(PDO::FETCH_OBJ);
        } else {
            $info_messages[] = "Failed to update account information.";
        }
    }

    //update password
    if (isset($_POST['update_password'])) {
        $old_password = htmlspecialchars($_POST['old_password']);
        $new_password = htmlspecialchars($_POST['new_password']);
        $confirm_password = htmlspecialchars($_POST['confirm_password']);

        //validate password 
        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $password_messages[] = "All password fields are required.";
        } else if (password_verify($old_password, $userData->password)) {
            if ($new_password === $confirm_password) {
                if ($new_password !== $old_password) {
                    $password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';
                    if (!preg_match($password_pattern, $new_password)) {
                        $password_messages[] = "Password must be at least 8 characters long, contain at least one uppercase letter, one lowercase letter, one number, and one special character.";
                    } else {
                        if ($user->updatePassword($new_password)) {
                            $password_messages[] = "Password updated successfully.";
                        } else {
                            $password_messages[] = "Failed to update password.";
                        }
                    }
                } else {
                    $password_messages[] = "New password cannot be the same as the old password.";
                }
            } else {
                $password_messages[] = "New passwords do not match.";
            }
        } else {
            $password_messages[] = "Old password is incorrect.";
        }
    }

    //handle account deletion
    if (isset($_POST['password'], $_POST['confirm_delete'])) {
        $password = htmlspecialchars($_POST['password']);
        $confirm_delete = isset($_POST['confirm_delete']);
    
        //verify password before deletion
        $sql_stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
        $sql_stmt->execute(['id' => $user_id]);
        $hashed_password = $sql_stmt->fetchColumn();
    
        if (password_verify($password, $hashed_password)) {
            if ($confirm_delete) {
                $user->deleteAccount();
                session_unset();
                session_destroy();
                header('Location: login.php');
                exit();
            } else {
                $info_messages[] = "You must confirm that you understand the account cannot be restored.";
            }
        } else {
            $info_messages[] = "Incorrect password.";
        }
    }
}
?>

<!DOCTYPE html>
<!-- account settings page with a two column layout -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - GastroGo</title>
    <!-- include bootstrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .container {
            margin: 30px auto;
            max-width: 1200px;
        }
        h1 {
            color: #276c4a;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
            text-transform: uppercase;
        }
        .account-settings-container {
            display: flex;
            gap: 30px;
        }
        .left-section, .right-section {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            flex: 1;
            padding: 20px;
        }
        .right-section {
            flex: 0.6;
        }
        .left-section h2, .right-section h2 {
            color: #3986ff;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .left-section h3 {
            border-top: 2px solid #3986ff;
            color: #3986ff;
            font-weight: bold;
            margin-top: 20px;
            padding-top: 10px;
        }
        .messages {
            margin: 10px 0;
            text-align: center;
        }
        .messages p {
            border-radius: 5px;
            font-size: 1.1em;
            font-weight: bold;
            margin: 10px 0;
            padding: 10px;
        }
        .messages .error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #dc3545;
        }
        .messages .success {
            color: #286bdb;
        }
        form label {
            color: #3986ff;
            font-weight: bold;
            margin-top: 10px;
        }
        form input[type="password"],
        form input[type="text"] {
            border: 1px solid #3986ff;
            border-radius: 5px;
            margin-bottom: 15px;
            margin-top: 5px;
            padding: 10px;
            width: 100%;
        }
        form button {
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
        form button:hover {
            background-color: #286bdb;
        }
        .checkbox-container {
            align-items: center;
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            margin-top: 15px;
        }
        .checkbox-container label {
            margin: 0;
        }
        .back-button {
            margin-top: 20px;
            text-align: center;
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
        p a {
            color: #3986ff;
            display: inline-block;
            font-weight: bold;
            margin-top: 20px;
            text-decoration: none;
        }
        p a:hover {
            text-decoration: underline;
        }
</style>

</head>
<body>
    <div class="container">
        <h1>Account Settings</h1>

        <div class="account-settings-container">
            <!-- left side with account info -->
            <div class="left-section">
                <h2>Manage Account</h2>
                
                <!-- updating account information form -->
                <form action="account_settings.php" method="POST">
                    <?php if (!empty($info_messages)): ?>
                        <div class="messages">
                            <?php foreach ($info_messages as $message): ?>
                                <p class="<?php echo (strpos($message, 'successfully') !== false || strpos($message, 'updated') !== false) ? 'success' : 'error'; ?>">
                                    <?php echo htmlspecialchars($message); ?>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <label for="first_name">First Name:</label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($userData->first_name); ?>" required>

                    <label for="last_name">Last Name:</label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($userData->last_name); ?>" required>

                    <label for="phone_number">Phone Number:</label>
                    <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($userData->phone_number); ?>" required>

                    <button type="submit" name="update_info">Update Information</button>
                </form>

                <!-- password change form -->
                <h3>Change Password</h3>
                <form action="account_settings.php" method="POST">
                    <?php if (!empty($password_messages)): ?>
                        <div class="messages">
                            <?php foreach ($password_messages as $message): ?>
                                <p class="<?php echo (strpos($message, 'successfully') !== false) ? 'success' : 'error'; ?>">
                                    <?php echo htmlspecialchars($message); ?>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <label for="old_password">Old Password:</label>
                    <input type="password" id="old_password" name="old_password">

                    <label for="new_password">New Password:</label>
                    <input type="password" id="new_password" name="new_password">

                    <label for="confirm_password">Confirm New Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password">

                    <button type="submit" name="update_password">Update Password</button>
                </form>
                
                <p><a href="forgot_password_account_settings.php">Forgot password?</a></p>
            </div>

            <!-- right Section for deleting the account -->
            <div class="right-section">
                <h2>Delete Account</h2>
                <form action="account_settings.php" method="POST">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>

                    <div class="checkbox-container">
                        <input type="checkbox" id="confirm_delete" name="confirm_delete" required>
                        <label for="confirm_delete">I understand that my account cannot be restored</label>
                    </div>

                    <button type="submit">Delete Account</button>
                </form>
            </div>
        </div>

        <!-- back to home button -->
        <div class="back-button">
            <a href="home.php">Back to Home</a>
        </div>
    </div>

    <!-- maintaining scroll position when submitting forms or refreshing page -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const scrollPos = sessionStorage.getItem('scrollPos');
            if (scrollPos) {
                window.scrollTo({
                    top: scrollPos,
                    behavior: 'instant'
                });
                sessionStorage.removeItem('scrollPos');
            }

            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function() {
                    sessionStorage.setItem('scrollPos', window.scrollY);
                });
            });
        });
    </script>
</body>
</html>
