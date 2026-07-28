<?php

require 'db_connect.php';
require 'classes/Restaurant.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

//get the user's data from database
$user_id = $_SESSION['user_id'] ?? null;
if ($user_id) {
    $sql_stmt = $pdo->prepare("SELECT first_name, last_name, email, phone_number FROM users WHERE id = :id");
    $sql_stmt->execute(['id' => $user_id]);
    $user = $sql_stmt->fetch();
}

//get all restaurants from the database
$sql_stmt = $pdo->query("SELECT id, name, image_path, description, rating FROM restaurants");
$restaurants = $sql_stmt->fetchAll(PDO::FETCH_ASSOC);

unset($_SESSION['cart']);
?>

<!DOCTYPE html>
<!-- home page with restaurants and profile details -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - GastroGo</title>
    <!-- include bootstrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .container {
            display: flex;
            gap: 20px;
            justify-content: space-between;
            margin: 20px auto;
        }
        header {
            margin-bottom: 20px;
            text-align: center;
        }
        .restaurants {
            flex: 3;
        }
        .restaurant {
            align-items: center;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            display: flex;
            margin-bottom: 15px;
            padding: 15px;
            position: relative;
            transition: transform 0.2s ease;
        }
        .restaurant:hover {
            transform: translateY(-5px);
        }
        .restaurant img {
            border-radius: 8px;
            height: 120px;
            margin-right: 15px;
            object-fit: cover;
            width: 120px;
        }
        .restaurant h3 {
            color: #276c4a;
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .restaurant p {
            margin: 0;
        }
        .stars {
            bottom: 10px;
            color: #ffc107;
            font-size: 2rem;
            position: absolute;
            right: 15px;
        }
        .stars svg {
            height: 32px;
            width: 32px;
        }
        aside.profile {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            flex: 1;
            padding: 20px;
        }
        aside h2 {
            color: #3986ff;
            font-weight: bold;
        }
        aside h3 {
            color: #3986ff;
            font-weight: bold;
            margin-top: 20px;
        }
        aside .divider {
            border-bottom: 1px solid #3986ff;
            margin: 10px 0;
        }
        aside ul {
            margin-top: 10px;
            padding: 0;
        }
        aside ul li {
            margin-bottom: 15px;
        }
        aside ul li a {
            color: #286bdb;
            display: block;
            font-weight: bold;
            text-decoration: none;
        }
        aside ul li a:hover {
            text-decoration: underline;
        }
        .logout {
            margin-top: 30px;
        }
        .logout a {
            background-color: #3986ff;
            border-radius: 5px;
            color: #ffffff;
            display: block;
            font-weight: bold;
            padding: 10px 20px;
            text-align: center;
            text-decoration: none;
        }
        .logout a:hover {
            background-color: #286bdb;
        }
        h2.text-center {
            font-weight: bold;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- restaurant list section -->
        <section class="restaurants">
            <h2 class="text-center mb-4" style="color: #276c4a;">Available Restaurants</h2>
            <div class="restaurant-list">
                <!-- get and display restaurants from the database -->
                <?php foreach ($restaurants as $restaurant): ?>
                    <div class="restaurant" onclick="window.location.href='restaurant.php?id=<?php echo $restaurant['id']; ?>'">
                        <img src="images/<?php echo htmlspecialchars($restaurant['image_path']); ?>" alt="<?php echo htmlspecialchars($restaurant['name']); ?> Image">
                        <div>
                            <h3><?php echo htmlspecialchars($restaurant['name']); ?></h3>
                            <p><?php echo htmlspecialchars($restaurant['description']); ?></p>
                        </div>
                        <div class="stars">
                            <!-- display restaurant rating stars -->
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <?php if ($restaurant['rating'] > $i && $restaurant['rating'] < $i + 1): ?>
                                    <span style="position: relative;">
                                        <span style="position: absolute; overflow: hidden; width: <?php echo (($restaurant['rating'] - $i) * 100); ?>%; color: #ffc107;">
                                            &#9733;
                                        </span>
                                        <span style="color: #e4e5e9;">&#9733;</span>
                                    </span>
                                <?php elseif ($restaurant['rating'] > $i): ?>
                                    &#9733;
                                <?php else: ?>
                                    &#9734;
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- profile section -->
        <aside class="profile">
            <h2>Your Profile</h2>
            <?php if ($user_id): ?>
                <!-- display user information -->
                <p><strong>Name:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Phone Number:</strong> <?php echo htmlspecialchars($user['phone_number']); ?></p>
                
                <!-- account management section -->
                <h3>Manage Account</h3>
                <div class="divider"></div>
                <ul>
                    <li><a href="account_settings.php">Manage Account</a></li>
                    <div class="divider"></div>
                    <li><a href="payment_methods.php">Payment Methods</a></li>
                    <div class="divider"></div>
                    <li><a href="addresses.php">Addresses</a></li>
                    <div class="divider"></div>
                    <li><a href="past_orders.php">Past Orders</a></li>
                </ul>
            <?php else: ?>
                <p>You are not logged in.</p>
            <?php endif; ?>

            <!-- logout button -->
            <div class="logout">
                <a href="login.php">Log Out</a>
            </div>
        </aside>
    </div>
</body>
</html>
