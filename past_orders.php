<?php

require 'db_connect.php';
require 'classes/Order.php';
require 'classes/Review.php';
require 'classes/OrderBST.php';

session_start();

//check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header('Location: login.php');
    exit();
}

//create new order and review objects
$order = new Order($pdo);
$review = new Review($pdo);

//initialise the binary search tree for orders
$orderBST = new OrderBST();

//get orders with restaurant details from the database
$sql_stmt = $pdo->prepare("SELECT o.*, r.name AS restaurant_name, r.image_path AS restaurant_image 
                      FROM orders o 
                      JOIN restaurants r ON o.restaurant_id = r.id 
                      WHERE o.user_id = ? ORDER BY o.placed_at DESC");
$sql_stmt->execute([$user_id]);
$allOrders = $sql_stmt->fetchAll(PDO::FETCH_ASSOC);

//build the binary search tree with orders
foreach ($allOrders as $orderData) {
    $orderBST->insert($orderData);
}

//handle search functionality, binary search by date, returns orders latest to earliest
$search_query = $_GET['search'] ?? '';
$orders = [];

if (!empty($search_query)) {
    $orders = $orderBST->search($search_query);
} else {
     $orders = array_reverse($orderBST->getAllOrders());
}

//initialise arrays for review form states
$show_review_form = [];
$edit_review_form = [];

//handle requests for placing, editing or deleting reviews
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = intval($_POST['order_id']);

    if (isset($_POST['review_action'])) {
        $action = $_POST['review_action'];
        if ($action == 'save') {
            $rating = intval($_POST['rating']);
            $comment = htmlspecialchars($_POST['comment'] ?? ''); 
            $review->saveReview($user_id, $order_id, $rating, $comment);
            header('Location: past_orders.php#order-' . $order_id); 
            exit();
        } elseif ($action == 'add') {
            $show_review_form[$order_id] = true; 
        } elseif ($action == 'edit') {
            $edit_review_form[$order_id] = true; 
        } elseif ($action == 'delete') {
            $review->deleteReview($user_id, $order_id); 
            header('Location: past_orders.php#order-' . $order_id); 
            exit();
        } elseif ($action == 'cancel') {
            
            header('Location: past_orders.php#order-' . $order_id);
            exit();
        }
    }
}

?>
<!DOCTYPE html>
<!-- past order history page -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Past Orders - GastroGo</title>
    <!-- include bootstrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        body {
            background-color: #c7edda;
            font-family: Arial, sans-serif;
        }
        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }
        h1 {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 30px;
            color: #276c4a;
        }
        .order-box {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            background-color: #ffffff;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        }
        .order-image {
            flex-shrink: 0;
            width: 250px;
            height: 250px;
            border-radius: 8px;
            object-fit: cover;
        }
        .order-details {
            flex: 1;
            position: relative;
        }
        .order-details h3 {
            color: #3986ff;
            margin-bottom: 10px;
        }
        .order-details ul {
            list-style-type: none;
            padding: 0;
        }
        .order-details ul li {
            margin-bottom: 5px;
        }
        .order-total, .order-status {
            font-weight: bold;
            margin-top: 10px;
        }
        .review-box {
            position: absolute;
            right: 0;
            top: 0;
            text-align: right;
            z-index: 1;
            min-width: 300px;
        }
        .review-header {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .review-label {
            color: #286bdb;
            font-weight: bold;
            font-size: 1.2em;
            margin-right: auto;
            margin-left: 20px;
        }
        .review-box .stars {
            color: gold;
            font-size: 32px;
            letter-spacing: -3px;
            line-height: 1;
            display: inline-block;
        }
        .rating-boxes {
            display: flex;
            gap: 5px;
            justify-content: flex-end;
            margin-bottom: 10px;
        }
        .rating-box {
            width: 40px;
            height: 40px;
            border: 2px solid #3986ff;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-weight: bold;
            color: #3986ff;
            background: white;
        }
        .rating-box:hover, .rating-box.selected {
            background: #3986ff;
            color: white;
        }
        .review-form {
            margin-top: 20px;
            text-align: right;
        }
        .review-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #3986ff;
        }
        .review-form textarea {
            width: 300px;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #3986ff;
            border-radius: 5px;
            resize: none;
            max-height: 100px;
            max-width: 300px;
        }
        .review-form button,
        .review-buttons button {
            background-color: #3986ff;
            color: #fff;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-left: 10px;
        }
        .review-form button:hover,
        .review-buttons button:hover {
            background-color: #286bdb;
        }
        .cancel-button {
            background-color: #ff6b6b !important;
        }
        .cancel-button:hover {
            background-color: #e04c4c !important;
        }
        .back-to-home {
            display: inline-block;
            padding: 10px 20px;
            background-color: #276c4a;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            font-weight: normal;
            margin-bottom: 20px;
        }
        .back-to-home:hover {
            background-color: #1e5736;
            text-decoration: none;
            color: white;
        }
        .review-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        .review-buttons form {
            margin: 0;
        }
        .review-form .button-group {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 10px;
        }
        #selected_rating {
            display: none;
        }
        .search-bar {
            text-align: center;
            margin: 30px 0;
            width: 100%;
            max-width: 1100px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 0 25px;
            box-sizing: border-box;
        }
        .search-bar form:first-child {
            flex: 1;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .search-bar input[type="text"] {
            flex: 1;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            font-size: 1.1em;
            background: white;
            cursor: pointer;
        }
        .search-bar button {
            padding: 12px 25px;
            background-color: #276c4a;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            min-width: 120px;
            font-size: 1.1em;
            white-space: nowrap;
        }
        .search-bar button:hover {
            background-color: #1e5736;
        }
        /* Flatpickr customization */
        .flatpickr-calendar {
            background: #fff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }
        .flatpickr-day.selected {
            background: #276c4a !important;
            border-color: #276c4a !important;
        }
        .flatpickr-day:hover {
            background: #c7edda !important;
        }
    </style>
</head>
<body>

    <div class="container">
        <a href="home.php" class="back-to-home">Back to Home</a>
        <h1>Past Orders</h1>

        <!-- date picker search form -->
        <div class="search-bar">
            <form action="past_orders.php" method="GET">
                <input type="text" id="date-picker" name="search" placeholder="Select a date..." value="<?php echo htmlspecialchars($search_query); ?>" readonly>
            </form>
            <form action="past_orders.php" method="GET">
                <button type="submit">Clear</button>
            </form>
        </div>

        <!-- display existing orders' restaurant image and name, items, total and status -->
        <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-box" id="order_<?php echo $order['id']; ?>">
                    <img src="images/<?php echo htmlspecialchars($order['restaurant_image']); ?>" alt="<?php echo htmlspecialchars($order['restaurant_name']); ?>" class="order-image">
                    <div class="order-details">
                        <h3><strong><?php echo htmlspecialchars($order['restaurant_name']); ?></strong></h3>
                        <p style="margin-top: 5px; font-size: 0.9rem; color: #555;">
                            <?php echo date('F j, Y, g:i A', strtotime($order['placed_at'])); ?>
                        </p>
                        <ul>
                            <?php
                            $sql_stmt = $pdo->prepare("SELECT name, quantity FROM order_items oi 
                                                  JOIN menu_items mi ON oi.menu_item_id = mi.id 
                                                  WHERE oi.order_id = ?");
                            $sql_stmt->execute([$order['id']]);
                            $items = $sql_stmt->fetchAll(PDO::FETCH_ASSOC);

                            foreach ($items as $item): ?>
                                <li><?php echo htmlspecialchars($item['name']); ?> - Quantity: <?php echo $item['quantity']; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="order-total">Total: $<?php echo number_format($order['total_price'], 2); ?></p>
                        <p class="order-status">Status: <?php echo htmlspecialchars($order['status']); ?></p>

                        <!-- display the review if it exists -->
                        <div class="review-box">
                            <?php $order_review = $review->loadReviewByOrder($user_id, $order['id']); ?>
                            <?php if ($order_review): ?>
                                <?php if (!isset($edit_review_form[$order['id']])): ?>
                                    <div class="review-header">
                                        <span class="review-label">Your review:</span>
                                        <p class="stars">
                                            <?php echo str_repeat('&#9733;', $order_review['rating']); ?>
                                            <?php echo str_repeat('&#9734;', 5 - $order_review['rating']); ?>
                                        </p>
                                    </div>
                                    <?php if (!empty($order_review['comment'])): ?>
                                        <p style="max-width: 300px; text-align: right;"><?php echo htmlspecialchars($order_review['comment']); ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <!-- form for editting the review -->
                                <?php if (isset($edit_review_form[$order['id']])): ?>
                                    <form action="past_orders.php" method="POST" class="review-form">
                                        <div class="rating-boxes">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <div class="rating-box <?php echo $i == $order_review['rating'] ? 'selected' : ''; ?>" 
                                                     onclick="selectRating(this, <?php echo $i; ?>)"><?php echo $i; ?></div>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" id="selected_rating" name="rating" value="<?php echo $order_review['rating']; ?>" required>
                                        <textarea id="comment" name="comment" placeholder="Add a comment (optional)" maxlength="200"><?php echo htmlspecialchars($order_review['comment']); ?></textarea>
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <input type="hidden" name="review_action" value="save">
                                        <div class="button-group">
                                            <button type="submit">Save Review</button>
                                            <button type="submit" class="cancel-button" name="review_action" value="cancel">Cancel</button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <div class="review-buttons">
                                        <form action="past_orders.php" method="POST">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <input type="hidden" name="review_action" value="edit">
                                            <button type="submit">Edit Review</button>
                                        </form>
                                        <form action="past_orders.php" method="POST">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <input type="hidden" name="review_action" value="delete">
                                            <button type="submit" class="cancel-button">Delete Review</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <!-- adding a new review form -->
                                <?php if (isset($show_review_form[$order['id']])): ?>
                                    <form action="past_orders.php" method="POST" class="review-form">
                                        <div class="rating-boxes">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <div class="rating-box" onclick="selectRating(this, <?php echo $i; ?>)"><?php echo $i; ?></div>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" id="selected_rating" name="rating" value="" required>
                                        <textarea id="comment" name="comment" placeholder="Add a comment (optional)"></textarea>
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <input type="hidden" name="review_action" value="save">
                                        <div class="button-group">
                                            <button type="submit">Submit Review</button>
                                            <button type="submit" class="cancel-button" name="review_action" value="cancel">Cancel</button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <div class="review-buttons">
                                        <form action="past_orders.php" method="POST">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <input type="hidden" name="review_action" value="add">
                                            <button type="submit">Add Review</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No orders found.</p>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['scroll'])): ?>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
    //handle rating selection and maintainin scroll position when submitting forms or refreshing the page
        function selectRating(box, rating) {
            document.querySelectorAll('.rating-box').forEach(b => b.classList.remove('selected'));
            box.classList.add('selected');
            document.getElementById('selected_rating').value = rating;
        }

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

        //initialise flatpickr date picker 
        const fp = flatpickr("#date-picker", {
            enableTime: false,
            dateFormat: "F j, Y",
            allowInput: false,
            altFormat: "F j, Y",
            monthSelectorType: "static",
            onOpen: function(selectedDates, dateStr, instance) {
                if (selectedDates.length === 0) {
                    instance.currentYear = new Date().getFullYear();
                    instance.currentMonth = new Date().getMonth();
                }
            },
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    instance.element.closest('form').submit();
                }
            }
        });
    </script>
</body>
</html>
