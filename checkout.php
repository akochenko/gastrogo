<?php

require 'db_connect.php';
require 'classes/User.php';
require 'classes/PaymentMethod.php';
require 'classes/Address.php';
require 'classes/Cart.php';
require 'classes/Order.php';
require 'classes/Restaurant.php';

session_start();

//check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header('Location: login.php');
    exit();
}

//create user object and load data
$user = new User($pdo);
$user->setId($user_id);

//get user addresses and payment methods
$addresses = $user->loadAddresses();
$user->loadPaymentMethods();
$payment_methods = $user->getPaymentMethods();

//initialise cart if needed
if (!isset($_SESSION['cart']) || !$_SESSION['cart'] instanceof Cart) {
    $_SESSION['cart'] = new Cart();
}

//calculate total with delivery fee
$cart = $_SESSION['cart'];
$total_price = $cart->getTotal();
$delivery_fee = 5.00;
$total_price += $delivery_fee;

$cart_items = $cart->getItems();

//handle tip for new restaurant
if (!isset($_SESSION['last_restaurant_id']) || $_SESSION['last_restaurant_id'] !== ($cart_items[0]['restaurant_id'] ?? null)) {
    $_SESSION['tip'] = 0;
    $_SESSION['last_restaurant_id'] = $cart_items[0]['restaurant_id'] ?? null;
}

//initialise tip if not set
if (!isset($_SESSION['tip'])) {
    $_SESSION['tip'] = 0;
}

//update tip from URL if provided
if (isset($_GET['tip_amount'])) {
    $_SESSION['tip'] = floatval($_GET['tip_amount']);
}

$error_message = '';
$success_message = '';

//handle tip form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_tip'])) {
    $_SESSION['tip'] = max(0, floatval($_POST['tip_amount']));
    if (isset($_POST['selected_address'])) {
        $_SESSION['selected_address'] = intval($_POST['selected_address']);
    }
    if (isset($_POST['selected_payment'])) {
        $_SESSION['selected_payment'] = intval($_POST['selected_payment']);
    }
}

//calculate the total with tip
$tip_amount = $_SESSION['tip'] ?? 0;
$total_price_with_tip = $total_price + $tip_amount;

//handle order placement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $address_id = intval($_POST['address_id']);
    $payment_method_id = intval($_POST['payment_method_id']);
    $tip_amount = isset($_POST['tip_amount']) ? floatval($_POST['tip_amount']) : $_SESSION['tip'];
    $total_price_with_tip = $total_price + $tip_amount;

    //verify address and payment method belong to this user
    $sql_stmt = $pdo->prepare("SELECT id FROM addresses WHERE id = ? AND user_id = ?");
    $sql_stmt->execute([$address_id, $user_id]);
    if ($sql_stmt->rowCount() == 0) {
        $error_message = "Invalid address selected.";
    } else {
        $sql_stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE id = ? AND user_id = ?");
        $sql_stmt->execute([$payment_method_id, $user_id]);
        if ($sql_stmt->rowCount() == 0) {
            $error_message = "Invalid payment method selected.";
        } else {
            $restaurant_id = null;
            foreach ($cart_items as $item) {
                if (!empty($item['restaurant_id'])) {
                    $restaurant_id = $item['restaurant_id'];
                    break;
                }
            }

            if (!$restaurant_id) {
                $error_message = "Unable to determine restaurant for the order.";
            } else {
                $order = new Order($pdo);
                try {
                    //create the order
                    $order_id = $order->createOrder($user_id, $restaurant_id, $address_id, $payment_method_id, $cart_items, $total_price_with_tip, $tip_amount);
                    
                    //clear cart and tip after successful order
                    $_SESSION['cart'] = new Cart();
                    $_SESSION['tip'] = 0;

                    //redirect to success page
                    $_SESSION['order_id'] = $order_id;
                    header('Location: order_placed.php');
                    exit();
                } catch (Exception $e) {
                    $error_message = "Failed to place order: " . $e->getMessage();
                }
            }
        }
    }
}

//handle new address submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_address'])) {
    $street = htmlspecialchars($_POST['street']);
    $city = htmlspecialchars($_POST['city']);
    $postal_code = htmlspecialchars($_POST['postal_code']);
    $country = htmlspecialchars($_POST['country']);
    $floor = isset($_POST['floor']) ? htmlspecialchars($_POST['floor']) : null;
    $doorbell = isset($_POST['doorbell']) ? htmlspecialchars($_POST['doorbell']) : null;
    $additional_details = isset($_POST['additional_details']) ? htmlspecialchars($_POST['additional_details']) : null;

    $address = new Address($pdo);
    $address->setUserID($user_id);
    $address->setStreet($street);
    $address->setCity($city);
    $address->setPostalCode($postal_code);
    $address->setCountry($country);
    $address->setFloor($floor);
    $address->setDoorbell($doorbell);
    $address->setAdditionalDetails($additional_details);
    $address->add();
    
    //sync address list
    $sql_stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ?");
    $sql_stmt->execute([$user_id]);
    $addresses = $sql_stmt->fetchAll(PDO::FETCH_ASSOC);

    if (isset($_POST['selected_payment'])) {
        $_SESSION['selected_payment'] = intval($_POST['selected_payment']);
    }
    if (isset($_POST['tip_amount'])) {
        $_SESSION['tip'] = max(0, floatval($_POST['tip_amount']));
    }
    header('Location: checkout.php');
    exit();
}

//handle new payment method submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_payment'])) {
    $card_number = htmlspecialchars($_POST['card_number']);
    $expiration_date = htmlspecialchars($_POST['expiration_date']);
    $cvv = htmlspecialchars($_POST['cvv']);
    $card_type = htmlspecialchars($_POST['card_type']);

    //validate card details
    if (preg_match('/^\d{16}$/', $card_number) && preg_match('/^\d{2}\/\d{2}$/', $expiration_date) && preg_match('/^\d{3}$/', $cvv)) {
        $paymentMethod = new PaymentMethod(null, $user->getId(), $card_number, $expiration_date, $cvv, $card_type);
        $user->addPaymentMethod($paymentMethod);
        $user->loadPaymentMethods();
        $payment_methods = $user->getPaymentMethods();
        
        if (isset($_POST['selected_address'])) {
            $_SESSION['selected_address'] = intval($_POST['selected_address']);
        }
        if (isset($_POST['tip_amount'])) {
            $_SESSION['tip'] = max(0, floatval($_POST['tip_amount']));
        }
        header('Location: checkout.php');
        exit();
    } else {
        $error_message = "Invalid card details. Please check your input.";
    }
}

//reset selections when cart page is left
if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'cart.php') !== false) {
    unset($_SESSION['selected_address']);
    unset($_SESSION['selected_payment']);
}

?>
<!DOCTYPE html>
<!-- checkout page with order summary and forms -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - GastroGo</title>
    <!-- include bootstrap css -->
    <style>
        body {
            background-color: #c7edda; 
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin: 30px auto;
            max-width: 1100px;
            padding: 20px;
        }
        .checkout-header {
            background-color: #c7edda;
            padding: 40px 0 10px; 
            text-align: center;
        }
        .checkout-header h1 {
            color: #276c4a;
            font-size: 3rem;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
        }
        .back-to-home {
            background-color: #276c4a;
            border-radius: 5px;
            color: white;
            display: inline-block;
            font-weight: bold;
            margin: 20px 0 0 20px;
            padding: 10px 20px;
            text-decoration: none;
        }
        .back-to-home:hover {
            background-color: #1e5736; 
        }
        h2 {
            color: #3986ff;
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 10px;
            margin-top: 20px;
        }
        label {
            color: #555;
            font-weight: bold;
        }
        select, input[type="text"], input[type="number"], textarea {
            border: 1px solid #ddd;
            border-radius: 5px;
            box-shadow: 0px 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
            margin-top: 5px;
            padding: 10px;
            width: 100%;
        }
        textarea {
            resize: none;
        }
        .form-section {
            margin-bottom: 30px;
            position: relative;
        }
        #add-address-form, #add-payment-form {
            background-color: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            margin-top: 15px;
            padding: 20px;
        }
        button {
            background-color: #3986ff; 
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            display: inline-block;
            font-size: 1rem;
            font-weight: bold;
            padding: 10px 20px;
        }
        .button:hover {
            background-color: #1e5736;
        }
        button[type="button"]:not([onclick*="display='block'"]) {
            background-color: #ff6b6b;
        }
        button[type="button"]:not([onclick*="display='block'"]):hover {
            background-color: #e04c4c;
        }
        button[name="place_order"] {
            background-color: #3986ff; 
            border-radius: 5px;
            color: white;
            font-size: 1rem; 
            font-weight: bold;
            padding: 10px 20px;
        }
        button[name="place_order"]:hover {
            background-color: #286bdb; 
        }
</style>

</head>
<body>
    <a href="cart.php" class="back-to-home">Back to Cart</a>
    <div class="checkout-header"><h1>Checkout</h1></div>
    <div class="container">
        <?php if (!empty($error_message)): ?>
            <p style="color: red;"> <?php echo htmlspecialchars($error_message); ?> </p>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <p style="color: green;"> <?php echo htmlspecialchars($success_message); ?> </p>
        <?php endif; ?>

        <!-- cart summary and tip section -->
        <form action="checkout.php" method="POST">
            <div class="form-section">
                <h2>Cart Summary</h2>
                <ul>
                    <?php foreach ($cart_items as $item): ?>
                        <li>
                            <?php echo htmlspecialchars($item['name']); ?> -
                            Quantity: <?php echo $item['quantity']; ?> -
                            Price: $<?php echo $item['price']; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p>Delivery Fee: $<?php echo number_format($delivery_fee, 2); ?></p>
                <p>Tip: $<?php echo number_format($tip_amount, 2); ?></p>
                <p>Total: $<?php echo number_format($total_price_with_tip, 2); ?></p>
            </div>

            <!-- tip amount input -->
            <div class="form-section">
                <h2>Enter Tip</h2>
                <label>Enter Tip Amount: </label>
                <input type="number" name="tip_amount" step="0.01" placeholder="0.00" value="<?php echo $tip_amount; ?>" min="0" required>
                <input type="hidden" name="selected_address" id="hidden_address">
                <input type="hidden" name="selected_payment" id="hidden_payment">
                <button type="submit" name="update_tip">Update Tip</button>
            </div>
        </form>

        <!-- main checkout form -->
        <form action="checkout.php" method="POST">
            <!-- address selection -->
            <div class="form-section">
                <h2>Select Address</h2>
                <select name="address_id" id="address_select" required>
                    <option value="">-- Select Address --</option>
                    <?php foreach ($addresses as $address): ?>
                        <option value="<?php echo htmlspecialchars($address['id']); ?>" <?php echo (isset($_SESSION['selected_address']) && $_SESSION['selected_address'] == $address['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($address['street']) . ', ' . htmlspecialchars($address['city']) . ', ' . htmlspecialchars($address['postal_code']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" onclick="document.getElementById('add-address-form').style.display='block';">Add New Address</button>
            </div>

            <!-- payment method selection -->
            <div class="form-section">
                <h2>Select Payment Method</h2>
                <select name="payment_method_id" id="payment_select" required>
                    <option value="">-- Select Payment Method --</option>
                    <?php foreach ($payment_methods as $method): ?>
                        <option value="<?php echo $method->getID(); ?>" <?php echo (isset($_SESSION['selected_payment']) && $_SESSION['selected_payment'] == $method->getID()) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(str_repeat('*', 12) . substr($method->getCardNumber(), -4)) . ' - ' . htmlspecialchars($method->getCardType()) . ', expires ' . htmlspecialchars($method->getExpirationDate()); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" onclick="document.getElementById('add-payment-form').style.display='block';">Add New Payment Method</button>
            </div>

            <!-- place order button -->
            <input type="hidden" name="tip_amount" value="<?php echo htmlspecialchars($tip_amount); ?>">
            <button type="submit" name="place_order" class="button">Place Order</button>
        </form>

        <!-- form to add a new address -->
        <form action="checkout.php" method="POST" id="add-address-form" style="display:none;">
            <input type="text" name="street" placeholder="Street" required>
            <input type="text" name="city" placeholder="City" required>
            <input type="text" name="postal_code" placeholder="Postal Code" required>
            <input type="text" name="country" placeholder="Country" required>
            <input type="text" name="floor" placeholder="Floor">
            <input type="text" name="doorbell" placeholder="Doorbell">
            <textarea name="additional_details" placeholder="Additional Details"></textarea>
            <input type="hidden" name="selected_payment" id="hidden_payment_address">
            <input type="hidden" name="tip_amount" id="hidden_tip_address">
            <button type="submit" name="add_address">Save Address</button>
            <button type="button" id="cancel-address-btn">Cancel</button>
        </form>

        <!-- form to add new payment method -->
        <form action="checkout.php" method="POST" id="add-payment-form" style="display:none;">
            <select name="card_type" required>
                <option value="Visa">Visa</option>
                <option value="Mastercard">Mastercard</option>
            </select>
            <input type="text" name="card_number" placeholder="Card Number" maxlength="16" pattern="\d{16}" required>
            <input type="text" name="expiration_date" placeholder="MM/YY" pattern="\d{2}/\d{2}" required>
            <input type="text" name="cvv" placeholder="CVV" maxlength="3" pattern="\d{3}" required>
            <input type="hidden" name="selected_address" id="hidden_address_payment">
            <input type="hidden" name="tip_amount" id="hidden_tip_payment">
            <button type="submit" name="add_payment">Save Payment Method</button>
            <button type="button" id="cancel-payment-btn">Cancel</button>
        </form>
    </div>

    <script>
        //handle form submissions and hidden field updates
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('address_select').addEventListener('change', function() {
                document.getElementById('hidden_address').value = this.value;
            });

            document.getElementById('payment_select').addEventListener('change', function() {
                document.getElementById('hidden_payment').value = this.value;
            });

            document.getElementById('hidden_address').value = document.getElementById('address_select').value;
            document.getElementById('hidden_payment').value = document.getElementById('payment_select').value;
            document.getElementById('hidden_payment_address').value = document.getElementById('payment_select').value;
            document.getElementById('hidden_address_payment').value = document.getElementById('address_select').value;
            
            const tipAmount = <?php echo json_encode($tip_amount); ?>;
            document.getElementById('hidden_tip_address').value = tipAmount;
            document.getElementById('hidden_tip_payment').value = tipAmount;

        });

        //maintaining scroll position when submitting forms or refreshing page 
        document.addEventListener('DOMContentLoaded', function () {
            const cancelAddressBtn = document.getElementById('cancel-address-btn');
            const cancelPaymentBtn = document.getElementById('cancel-payment-btn');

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

            cancelAddressBtn.addEventListener('click', function (e) {
                e.preventDefault();
                document.getElementById('add-address-form').style.display = 'none';
            });

            cancelPaymentBtn.addEventListener('click', function (e) {
                e.preventDefault();
                document.getElementById('add-payment-form').style.display = 'none';
            });


        });
    </script>
</body>
</html>


