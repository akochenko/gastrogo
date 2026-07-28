<?php

require 'db_connect.php';
require 'classes/User.php';
require 'classes/PaymentMethod.php';

session_start();

//check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header('Location: login.php');
    exit();
}

//create new user object and load payment methods 
$user = new User($pdo);
$user->setId($user_id);
$user->loadPaymentMethods(); 

//innitialise the array for status messages
$messages = [];

//handle form submission to add a payment method
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['card_number']) && isset($_POST['expiration_date']) && isset($_POST['cvv']) && isset($_POST['card_type'])) {
        $card_number = htmlspecialchars($_POST['card_number']);
        $expiration_date = htmlspecialchars($_POST['expiration_date']);
        $cvv = htmlspecialchars($_POST['cvv']);
        $card_type = htmlspecialchars($_POST['card_type']); 
        //validate card inputs
        if (preg_match('/^\d{16}$/', $card_number) && preg_match('/^\d{2}\/\d{2}$/', $expiration_date) && preg_match('/^\d{3}$/', $cvv)) {
            $paymentMethod = new PaymentMethod(null, $user->getId(), $card_number, $expiration_date, $cvv, $card_type);
            $user->addPaymentMethod($paymentMethod);

            //refresh the payment methods list 
            $user->loadPaymentMethods();
            $paymentMethods = $user->getPaymentMethods();
        } else {
            echo "Invalid card details. Please ensure the card number is 16 digits, expiration date is in MM/YY format, and CVV is 3 digits.";
        }
    } elseif (isset($_POST['payment_method_id'])) {
        //handle payment method deletion
        $payment_method_id = intval($_POST['payment_method_id']);
        if (!$user->removePaymentMethod($payment_method_id)) {
            $messages[] = "Failed to remove payment method. Please try again.";
        }
        //refresh the payment methods list after deletion
        $user->loadPaymentMethods();
        $paymentMethods = $user->getPaymentMethods();
    }
}

//get the user's existing payment methods
$paymentMethods = $user->getPaymentMethods();

?>
<!DOCTYPE html>
<!-- payment methods page with two columns -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Methods - GastroGo</title>
    <!-- include bootstrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            display: flex;
            gap: 20px;
        }
        .left-section, .right-section {
            flex: 1;
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        }
        h1, h2 {
            color: #3986ff;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 20px;
        }
        ul {
            list-style-type: none;
            padding: 0;
        }
        ul li {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f9f9f9;
            border: 1px solid #ccc;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        ul li form {
            margin: 0;
        }
        ul li button {
            background-color: #ff6b6b;
            color: #fff;
            border: none;
            border-radius: 5px;
            padding: 5px 10px;
            cursor: pointer;
        }
        ul li button:hover {
            background-color: #ff4c4c;
        }
        form label {
            font-weight: bold;
            color: #3986ff;
            margin-top: 10px;
        }
        form input[type="text"],
        form select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            margin-bottom: 15px;
            border: 1px solid #3986ff;
            border-radius: 5px;
        }
        form button {
            background-color: #3986ff;
            color: #fff;
            border: none;
            border-radius: 5px;
            padding: 10px 20px;
            cursor: pointer;
            font-weight: bold;
        }
        form button:hover {
            background-color: #286bdb;
        }
        .back-to-home {
            display: block;
            margin-top: 20px;
            text-align: center;
        }
        .back-to-home a {
            color: #ffffff;
            background-color: #276c4a;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
        }
        .back-to-home a:hover {
            background-color: #1e5736;
        }
        .messages {
            margin: 20px 0;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            font-weight: bold;
        }
        .messages .success {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .messages .error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>

    <div class="container">

        <?php if (!empty($messages)): ?>
            <div class="messages">
                <?php foreach ($messages as $message): ?>
                    <div class="<?php echo (strpos($message, 'successfully') !== false) ? 'success' : 'error'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- left side with add payment method form -->
        <div class="left-section">
            <h2>Add a New Payment Method</h2>
            <form action="payment_methods.php" method="POST"> <!-- Submitting to the same page -->
                <label for="card_number">Card Number:</label>
                <input type="text" id="card_number" name="card_number" maxlength="16" required>

                <label for="expiration_date">Expiration Date (MM/YY):</label>
                <input type="text" id="expiration_date" name="expiration_date" maxlength="5" required>

                <label for="cvv">CVV:</label>
                <input type="text" id="cvv" name="cvv" maxlength="3" required>

                <label for="card_type">Card Type:</label>
                <select id="card_type" name="card_type" required>
                    <option value="Visa">Visa</option>
                    <option value="MasterCard">MasterCard</option>
                </select>

                <button type="submit">Add Payment Method</button>
            </form>
        </div>

        <!-- right side with the list of existing payment methods -->
        <div class="right-section">
            <h2>Existing Payment Methods</h2>

            <?php if (!empty($paymentMethods)): ?>
                <ul>
                    <?php foreach ($paymentMethods as $paymentMethod): ?>
                        <li>
                            **** **** **** <?php echo substr($paymentMethod->getCardNumber(), -4); ?> - <?php echo htmlspecialchars($paymentMethod->getCardType()); ?>, expires <?php echo htmlspecialchars($paymentMethod->getExpirationDate()); ?>
                            <form action="payment_methods.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this card?');">
                                <input type="hidden" name="payment_method_id" value="<?php echo $paymentMethod->getID(); ?>">
                                <button type="submit">Remove</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No payment methods found.</p>
            <?php endif; ?>
        </div>

    </div>

    <!-- back to home button -->
    <div class="back-to-home">
        <a href="home.php">Back to Home</a>
    </div>

</body>
</html>
