<?php

require 'db_connect.php';
require 'classes/Restaurant.php';
require 'classes/MenuItem.php';
require 'classes/Cart.php';

session_start();

//create cart if it doesn't exist
if (!isset($_SESSION['cart']) || !$_SESSION['cart'] instanceof Cart) {
    $_SESSION['cart'] = new Cart();
}

$cart = $_SESSION['cart'];

//sync cart with session data
foreach ($_SESSION['cart_items'] ?? [] as $itemData) {
    if (isset($itemData['id'])) {
        $menuItem = new MenuItem($pdo);
        $menuItem->loadById($itemData['id']);
        $cart->addItem($menuItem, $itemData['quantity']);
    }
}

//handle item quantity updates or removal
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $itemId = intval($_POST['item_id'] ?? 0);
    if (isset($_POST['remove'])) {
        $cart->removeItem($itemId);
        unset($_SESSION['cart_items'][$itemId]);
    } elseif (isset($_POST['quantity'])) {
        $quantity = intval($_POST['quantity']);
        $cart->updateItemQuantity($itemId, $quantity);
        $_SESSION['cart_items'][$itemId]['quantity'] = $quantity;
    }
    header('Location: cart.php');
    exit();
}

//get cart items and total
$items = $cart->getItems();
$total = $cart->getTotal();

?>

<!DOCTYPE html>
<!-- cart page -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - GastroGo</title>
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            margin: 30px auto;
            max-width: 1100px;
            padding: 20px;
        }
        h1 {
            color: #276c4a;
            text-align: center;
        }
        .cart-items {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .cart-item {
            align-items: center;
            background-color: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 15px;
        }
        .item-left {
            align-items: center;
            display: flex;
            gap: 15px;
        }
        .item-left img {
            border-radius: 8px;
            height: 60px;
            object-fit: cover;
            width: 60px;
        }
        .item-left .item-name {
            color: #3986ff;
            font-weight: bold;
        }
        .item-right {
            flex-shrink: 0;
            text-align: right;
        }
        .item-price {
            color: #276c4a;
            display: block;
            margin-bottom: 10px;
        }
        .item-quantity form {
            display: inline-block;
            margin-right: 10px;
        }
        .update-button {
            background-color: #3986ff;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            padding: 5px 10px;
        }
        .remove-button {
            background-color: #e74c3c;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            padding: 5px 10px;
        }
        .cart-total {
            color: #276c4a;
            font-size: 1.2rem;
            font-weight: bold;
            margin-top: 20px;
            text-align: right;
        }
        .button {
            background-color: #276c4a;
            border-radius: 5px;
            color: white;
            display: inline-block;
            margin: 10px;
            padding: 10px 20px;
            text-align: center;
            text-decoration: none;
        }
        .button:hover {
            background-color: #1e5736;
        }
        .empty-message {
            color: #276c4a;
            text-align: center;
        }
</style>

</head>
<body>
    <div class="container">
        <h1>Your Cart</h1>
        <?php if ($items): ?>
            <!-- list of items in the cart-->
            <ul class="cart-items">
                <?php foreach ($items as $item): ?>
                    <li class="cart-item">
                        <div class="item-left">
                            <img src="images/<?php echo htmlspecialchars($item['image_path']); ?>" 
                                alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <span class="item-name">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </span>
                        </div>
                        <div class="item-right">
                            <span class="item-price">
                                Price: $<?php echo number_format($item['price'], 2); ?>
                            </span>
                            <div class="item-quantity">
                                <form method="POST" style="display:inline;">
                                    Quantity: <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <button class="update-button" type="submit">Update</button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <button class="remove-button" type="submit" name="remove">Remove</button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- cart total and buttons -->
            <p class="cart-total">Total: $<?php echo number_format($total, 2); ?></p>
            <a href="restaurant.php?id=<?php echo $_SESSION['current_restaurant_id'] ?? 1; ?>" class="button">Back to Menu</a>
            <a href="checkout.php" class="button">Checkout</a>
        <?php else: ?>
            <p class="empty-message">Your cart is empty.</p>
            <a href="restaurant.php?id=<?php echo $_SESSION['current_restaurant_id'] ?? 1; ?>" class="button">Back to Menu</a>
        <?php endif; ?>
    </div>
</body>
</html>
