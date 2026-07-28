<?php

require 'db_connect.php';
require 'classes/Restaurant.php';
require 'classes/MenuItem.php';
require 'classes/Cart.php';

session_start();

//check if the user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header('Location: login.php');
    exit();
}

//retrieve the restaurant id from the url
$restaurant_id = $_GET['id'] ?? null;
if (!$restaurant_id) {
    header('Location: home.php');
    exit();
}

$_SESSION['current_restaurant_id'] = $restaurant_id; 

//create new restaurant object and load data from the database 
$restaurant = new Restaurant($pdo);
$restaurant->loadById($restaurant_id);

//initialise the cart if it isn't already
if (!isset($_SESSION['cart']) || !$_SESSION['cart'] instanceof Cart) {
    $_SESSION['cart'] = new Cart();
}

//handle adding items to the cart 
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['menu_item_id']) && isset($_POST['quantity'])) {
    $menu_item_id = intval($_POST['menu_item_id']);
    $quantity = intval($_POST['quantity']);
    
    //create a MenuItem object and load data from the database 
    $menuItem = new MenuItem($pdo); 
    $menuItem->loadById($menu_item_id);
    
    $_SESSION['cart']->addItem($menuItem, $quantity);
    
    $search_query = $_GET['search'] ?? '';
    header('Location: restaurant.php?id=' . $restaurant->getId() . '&search=' . urlencode($search_query) . '#item-' . $menu_item_id);
    exit;
}

//get all menu item categories from the databse
$categories = [];
$sql_stmt = $pdo->query("SELECT id, name, parent_id FROM categories ORDER BY parent_id, name");

$all_categories = $sql_stmt->fetchAll(PDO::FETCH_ASSOC);

$categorized_items = [];

//organise categories into a structured array
foreach ($all_categories as $category) {
    if ($category['parent_id'] === null) {
        $categories[$category['id']] = [
            'name' => $category['name'],
            'subcategories' => []
        ];
    } else {
        $categories[$category['parent_id']]['subcategories'][$category['id']] = $category['name'];
    }
}

//handle search functionality
$search_query = $_GET['search'] ?? '';
$menu_items = [];

if (!empty($search_query)) {
    //fetch categories and subcategories that match the search 
    $sql_stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE ?");
    $sql_stmt->execute(["%$search_query%"]);
    $matching_categories = $sql_stmt->fetchAll(PDO::FETCH_COLUMN);

    //include subcategories for matched categories
    $category_ids_to_include = $matching_categories;
    foreach ($matching_categories as $category_id) {
        if (isset($categories[$category_id]['subcategories'])) {
            $category_ids_to_include = array_merge(
                $category_ids_to_include,
                array_keys($categories[$category_id]['subcategories'])
            );
        }
    }

    //build query based on matched categories and broader matches
    if (!empty($category_ids_to_include)) {
        $placeholders = str_repeat('?,', count($category_ids_to_include) - 1) . '?';
        $query = "SELECT * FROM menu_items WHERE restaurant_id = ? AND 
                 (name LIKE ? OR description LIKE ? OR category_id IN ($placeholders))";
        $params = array_merge([$restaurant->getId(), "%$search_query%", "%$search_query%"], $category_ids_to_include);
    } else {
        //search name and description when no categories match
        $query = "SELECT * FROM menu_items WHERE restaurant_id = ? AND (name LIKE ? OR description LIKE ?);";
        $params = [$restaurant->getId(), "%$search_query%", "%$search_query%"];
    }

    $sql_stmt = $pdo->prepare($query);
    $sql_stmt->execute($params);
    $menu_items = $sql_stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $menu_items = $restaurant->getMenuItems();
}

//organise menu items by categories and subcategories
foreach ($menu_items as $item) {
    $category_id = $item['category_id'];
    foreach ($categories as $parent_id => $category) {
        if (isset($category['subcategories'][$category_id])) {
            $categorized_items[$category['name']]['subcategories'][$category['subcategories'][$category_id]][] = $item;
        } elseif ($parent_id == $category_id) {
            $categorized_items[$category['name']]['items'][] = $item;
        }
    }
}

?>

<!DOCTYPE html>
<!-- restaurant page with menu items in the center, cart on the right and restaurant details on top -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($restaurant->getName()); ?> - GastroGo</title>
    <style>
    body {
        background-color: #c7edda;
        font-family: Arial, sans-serif;
    }
    .container {
        max-width: 1100px;
        margin: 30px auto;
        padding: 20px;
        display: flex;
        gap: 40px;
    }
    .menu {
        flex: 3;
    }
    .cart {
        flex: 1;
        padding: 20px;
        border-radius: 8px;
        background-color: #ffffff;
        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        height: fit-content;
        margin-left: 20px;
        min-width: 250px;
        position: sticky;
        top: 85px;
    }
    .categories-sidebar {
        margin-top: 30px;
        padding-top: 20px;
    }
    .categories-list {
        margin-top: 15px;
    }
    .categories-list ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .categories-list li {
        margin-bottom: 12px;
    }
    .categories-list a {
        color: #286bdb;
        text-decoration: none;
        font-size: 1.1em;
        font-weight: bold;
        transition: color 0.2s;
    }
    .categories-list a:hover {
        color: #1a4c9e;
    }
    .restaurant-header {
        display: flex;
        align-items: flex-start;
        padding: 25px;
        margin-bottom: 30px;
        background-color: #ffffff;
        border-radius: 8px;
        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        gap: 25px;
        width: 100%;
        max-width: 1100px;
        box-sizing: border-box;
    }
    .restaurant-header img {
        height: 200px;
        width: 200px;
        object-fit: cover;
        border-radius: 8px;
    }
    .restaurant-header .details {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .restaurant-header h1 {
        color: #276c4a;
        font-weight: bold;
        margin: 0;
        font-size: 2.2em;
    }
    .restaurant-header p {
        margin: 0;
        color: #555;
        font-size: 1.1em;
    }
    .restaurant-header .address {
        color: #666;
        font-size: 1em;
        margin-top: 5px;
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
    }
    .search-bar input[type="text"] {
        flex: 1;
        padding: 12px;
        border: 1px solid #e0e0e0;
        border-radius: 5px;
        font-size: 1.1em;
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
    #search-results {
        text-align: center;
        font-weight: bold;
        color: #276c4a;
        text-transform: uppercase;
        margin: 40px 0 30px 0;
        font-size: 2em;
        padding: 0 25px;
    }
    .divider {
        display: none;
    }
    .top-right-button {
        text-align: right;
        margin-bottom: 20px;
        padding: 0 25px;
        margin-right: -25px;
    }
    .top-right-button a {
        padding: 12px 25px;
        background-color: #276c4a;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        font-size: 1.1em;
    }
    .top-right-button a:hover {
        background-color: #1e5736;
    }
    .stars {
        font-size: 2rem;
        color: #ffc107;
    }
    .categories-sidebar {
        margin-top: 30px;
       
        padding-top: 20px;
    }
    .categories-sidebar h3 {
        color: #276c4a;
        margin-bottom: 15px;
        font-size: 1.2em;
    }
    .categories-sidebar ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .categories-sidebar li {
        margin-bottom: 10px;
    }
    .categories-sidebar a {
        color: #3986ff;
        text-decoration: none;
        font-size: 1.1em;
        transition: color 0.2s;
    }
    .categories-sidebar a:hover {
        color: #286bdb;
    }
    #search-results {
        text-align: center;
        font-weight: bold;
        color: #276c4a;
        text-transform: uppercase;
        margin: 40px 0 30px 0;
        font-size: 2em;
        padding: 0 25px;
    }
    .menu-category {
        margin-bottom: 30px;
    }
    .menu-category h3 {
        font-size: 1.8rem;
        color: #276c4a;
        font-weight: bold;
        text-align: left;
        margin: 40px 0 20px 0;
        border: none;
    }
    .menu-category h4 {
        color: #276c4a;
        font-size: 1.5rem;
        text-align: left;
        margin: 30px 0 20px 0;
        border: none;
    }
    .menu-item {
        flex: 0 1 300px;
        box-sizing: border-box;
        margin: 10px;
        padding: 15px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        background-color: #ffffff;
        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        text-align: center;
        min-height: 200px;
    }
    .menu-items {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        justify-content: center;
    }
    .menu-item img {
        width: 100%;
        max-width: 150px;
        height: auto;
        object-fit: cover;
        border-radius: 8px;
        margin-bottom: 10px;
    }
    .menu-item-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .menu-item h4 {
        color: #3986ff !important;
        font-weight: bold;
        margin-bottom: 10px;
        text-align: center;
    }
    .menu-item p {
        margin: 5px 0;
        line-height: 1.4;
    }
    .menu-item form {
        margin-top: 10px;
    }
    .menu-item button {
        background-color: #3986ff;
        color: white;
        border: none;
        border-radius: 5px;
        padding: 10px;
        cursor: pointer;
        align-self: center;
    }
    .menu-item button:hover {
        background-color: #286bdb;
    }
    .cart-summary {
        margin-top: 20px;
    }
    .cart-summary a {
        display: inline-block;
        padding: 10px 20px;
        background-color: #276c4a;
        color: white;
        text-decoration: none;
        border-radius: 5px;
    }
    </style>

</head>
<body>
    <div class="container">
        <div class="menu">
            <div class="top-right-button">
                <a href="home.php">Back to Home</a>
            </div>
            <!-- restaurant header with logo and details at the top of the page -->
            <div class="restaurant-header">
                <img src="images/<?php echo htmlspecialchars($restaurant->getImagePath()); ?>" alt="<?php echo htmlspecialchars($restaurant->getName()); ?> Logo">
                <div class="details">
                    <h1><?php echo htmlspecialchars($restaurant->getName()); ?></h1>
                    <p><?php echo htmlspecialchars($restaurant->getDescription()); ?></p>
                    <?php if ($restaurant->getAddress()): ?>
                        <p class="address"><?php echo htmlspecialchars($restaurant->getAddress()); ?></p>
                    <?php endif; ?>
                    <div class="stars">
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <?php if ($restaurant->getRating() > $i && $restaurant->getRating() < $i + 1): ?>
                                <span style="position: relative;">
                                    <span style="position: absolute; overflow: hidden; width: <?php echo (($restaurant->getRating() - $i) * 100); ?>%; color: #ffc107;">
                                        &#9733;
                                    </span>
                                    <span style="color: #e4e5e9;">&#9733;</span>
                                </span>
                            <?php elseif ($restaurant->getRating() > $i): ?>
                                &#9733;
                            <?php else: ?>
                                &#9734;
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <!-- search bar below the restaurant details -->
            <div class="search-bar">
                <form action="restaurant.php" method="GET">
                    <input type="hidden" name="id" value="<?php echo urlencode($restaurant->getId()); ?>">
                    <input type="text" name="search" placeholder="Search menu..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit">Search</button>
                </form>
                <form action="restaurant.php" method="GET">
                    <input type="hidden" name="id" value="<?php echo urlencode($restaurant->getId()); ?>">
                    <button type="submit">Clear</button>
                </form>
            </div>

            <h2 id="search-results">Menu</h2>

            <!-- menu items by category -->
            <?php if ($categorized_items): ?>
                <?php foreach ($categorized_items as $category_name => $category_data): ?>
                    <div class="menu-category">
                        <h3 id="category-<?php echo urlencode($category_name); ?>"> <?php echo htmlspecialchars($category_name); ?></h3>

                        <?php if (!empty($category_data['subcategories'])): ?>
                            <?php foreach ($category_data['subcategories'] as $subcategory_name => $items): ?>
                                <h4 id="subcategory-<?php echo urlencode($subcategory_name); ?>"> <?php echo htmlspecialchars($subcategory_name); ?></h4>
                                <ul class="menu-items">
                                    <?php foreach ($items as $item): ?>
                                        <li class="menu-item">
                                            <img src="images/<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?> Image">
                                            <div class="menu-item-content">
                                                <h4 style="color: #276c4a; font-weight: bold;"> <?php echo htmlspecialchars($item['name']); ?></h4>
                                                <p><?php echo htmlspecialchars($item['description']); ?></p>
                                                <p>Price: $<?php echo htmlspecialchars($item['price']); ?></p>
                                                <form method="POST">
                                                    <input type="hidden" name="menu_item_id" value="<?php echo $item['id']; ?>">
                                                    <input type="number" name="quantity" value="1" min="1" required>
                                                    <button>Add to Cart</button>
                                                </form>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($category_data['items'])): ?>
                            <ul class="menu-items">
                                <?php foreach ($category_data['items'] as $item): ?>
                                    <li class="menu-item">
                                        <img src="images/<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?> Image">
                                        <div class="menu-item-content">
                                            <h4 style="color: #276c4a; font-weight: bold;"> <?php echo htmlspecialchars($item['name']); ?></h4>
                                            <p><?php echo htmlspecialchars($item['description']); ?></p>
                                            <p>Price: $<?php echo htmlspecialchars($item['price']); ?></p>
                                            <form method="POST">
                                                <input type="hidden" name="menu_item_id" value="<?php echo $item['id']; ?>">
                                                <input type="number" name="quantity" value="1" min="1" required>
                                                <button>Add to Cart</button>
                                            </form>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                    </div> 
                <?php endforeach; ?>
            <?php else: ?>
                <p>No menu items found.</p>
            <?php endif; ?>
        </div>

        <!-- right side: cart section with a categories sidebar -->
        <div class="cart">
            <h2>Your Cart</h2>
            <a href="cart.php">View Cart (<?php echo $_SESSION['cart']->getTotalItems(); ?> items - $<?php echo number_format($_SESSION['cart']->getTotal(), 2); ?>)</a>
            
            <div class="categories-sidebar">
                <h2>Categories</h2>
                <div class="categories-divider"></div>
                <div class="categories-list">
                    <ul>
                        <?php foreach ($categorized_items as $category_name => $category_data): ?>
                            <li><a href="#category-<?php echo urlencode($category_name); ?>"><?php echo htmlspecialchars($category_name); ?></a></li>
                            <?php if (!empty($category_data['subcategories'])): ?>
                                <?php foreach ($category_data['subcategories'] as $subcategory_name => $items): ?>
                                    <li style="margin-left: 15px;">
                                        <a href="#subcategory-<?php echo urlencode($subcategory_name); ?>">- <?php echo htmlspecialchars($subcategory_name); ?></a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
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
