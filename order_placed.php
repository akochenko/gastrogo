<?php
require 'db_connect.php';
require 'classes/Order.php';

session_start();

//check if the order id exists in the session
if (!isset($_SESSION['order_id'])) {
    header('Location: home.php');
    exit();
}

$order_id = $_SESSION['order_id'];

//create new order object
$order = new Order($pdo);
$order->loadById($order_id);

//format order placement and expected delivery times
$placed_at = date('F j, Y, g:i A', strtotime($order->getPlacedAt()));
$delivery_time = date('F j, Y, g:i A', strtotime($order->getPlacedAt() . " +{$order->getEstimatedTime()} minutes"));
?>

<!DOCTYPE html>
<!-- order confirmation page -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success - GastroGo</title>
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            text-align: center;
        }
        h1 {
            color: #276c4a;
            margin-bottom: 20px;
        }
        .order-details {
            display: table;
            margin: 20px 0;
            text-align: left;
            width: 100%;
        }
        .order-details p {
            color: #333;
            display: table-row;
            font-size: 1rem;
        }
        .order-details span {
            display: table-cell;
            padding: 5px 10px;
        }
        .label {
            color: #276c4a;
            text-align: right;
            font-weight: bold;
            width: 1px; 
            white-space: nowrap;
        }
        .value {
            text-align: left;
        }
        .button {
            background-color: #276c4a;
            border-radius: 5px;
            color: white;
            display: inline-block;
            font-size: 1rem;
            margin-top: 20px;
            padding: 10px 20px;
            text-decoration: none;            
        }
        .button:hover {
            background-color: #1e5736;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Order Placed Successfully!</h1>
        <!-- order details section -->
        <div class="order-details">
            <p>
                <span class="label">Order ID:</span>
                <span class="value"><?php echo htmlspecialchars($order_id); ?></span>
            </p>
            <p>
                <span class="label">Order Status:</span>
                <span class="value"><?php echo htmlspecialchars($order->getStatus()); ?></span>
            </p>
            <p>
                <span class="label">Time of Placement:</span>
                <span class="value"><?php echo $placed_at; ?></span>
            </p>
            <p>
                <span class="label">Approximate Delivery Time:</span>
                <span class="value"><?php echo $delivery_time; ?></span>
            </p>
        </div>
        <!-- back button -->
        <a href="home.php" class="button">Back to Home</a>
    </div>
</body>
</html>
