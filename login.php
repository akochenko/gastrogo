<?php
session_start();
require 'db_connect.php';

//set login method based on user input (email or phone)
$login_method = isset($_POST['login_method']) && $_POST['login_method'] === 'phone' ? 'phone' : 'email';

//handle login form submission and authenticate user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_login'])) {
    $identifier = htmlspecialchars($_POST['identifier']);
    $password = $_POST['password'];

    //query database based on login method, a prepared statement to prevent SQL injection
    $query = ($login_method === 'email') ? "SELECT * FROM users WHERE email = :identifier" : "SELECT * FROM users WHERE phone_number = :identifier";

    //start the session if user credentials are valid and redirect user to home page
    $sql_stmt = $pdo->prepare($query);
    $sql_stmt->execute(['identifier' => $identifier]);
    $user = $sql_stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header('Location: home.php');
        exit();
    } else {
        $error = "Invalid credentials.";
    }
}
?>

<!DOCTYPE html>
<!-- login page with two columns for logo and form -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - GastroGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .btn-login {
            background-color: #3986ff;
            border: none;
            border-radius: 5px;
            color: #ffffff;
            font-size: 1.2rem;
            margin-top: 15px;
            padding: 10px 20px;
        }
        .btn-login:hover {
            background-color: #286bdb;
        }
        .form-control {
            border: 2px solid #3986ff;
            border-radius: 5px;
        }
        .form-control:focus {
            border-color: #3986ff;
            box-shadow: 0 0 5px #3986ff;
        }
        .form-label {
            color: #3986ff;
            font-weight: bold;
        }
        .image-section {
            display: flex;
            flex: 1;
            justify-content: center;
            align-items: center;
        }
        .image-section img {
            border-radius: 8px;
            max-width: 100%;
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
        .login-container {
            align-items: center;
            display: flex;
            justify-content: center;
            min-height: 100vh;
        }
        .login-form {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            flex: 1;
            padding: 30px;
        }
        .login-title {
            color: #3986ff;
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
            text-transform: uppercase;
        }
    </style>

</head>
<body>

<!-- main page container -->
<div class="container login-container">
    <div class="row align-items-center">
        <!-- image section -->
        <div class="col-md-6 image-section">
            <img src="images/logo.png" alt="GastroGo Logo">
        </div>

        <!-- form section -->
        <div class="col-md-6">
            <div class="login-form">
                <h1 class="login-title">LOGIN</h1>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- form for email/phone login -->
                <form action="login.php" method="POST">
                    <input type="hidden" name="login_method" value="<?php echo $login_method; ?>">

                    <?php if ($login_method === 'email'): ?>
                        <label for="identifier" class="form-label">Email:</label>
                        <input type="text" id="identifier" name="identifier" class="form-control" placeholder="Enter your email" required>
                    <?php else: ?>
                        <label for="identifier" class="form-label">Phone Number:</label>
                        <input type="text" id="identifier" name="identifier" class="form-control" placeholder="Enter your phone number" required>
                    <?php endif; ?>

                    <label for="password" class="form-label mt-3">Password:</label>
                    <input type="password" id="password" name="password" class="form-control" required>

                    <button type="submit" name="submit_login" class="btn btn-login w-100">Login</button>
                </form>

                <!-- links for registration and forgot password -->
                <div class="links">
                    <p><a href="forgot_password_login.php">Forgot password?</a></p>
                    <p><a href="register.php">Don't have an account? Sign up</a></p>
                    <form action="login.php" method="POST" style="display: inline;">
                        <input type="hidden" name="login_method" value="<?php echo ($login_method === 'email') ? 'phone' : 'email'; ?>">
                        <button type="submit" name="toggle_login" style="background:none; border:none; color:#3986ff; cursor:pointer; text-decoration:underline;">
                            <?php echo ($login_method === 'email') ? 'Login with phone instead' : 'Login with email instead'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
