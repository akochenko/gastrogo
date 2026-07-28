<?php

require 'db_connect.php';
require 'classes/User.php';
require 'classes/Address.php';
session_start();

//check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header('Location: login.php');
    exit();
}

//create new address object
$address = new Address($pdo);
$address->setUserID($user_id);

//handle form submission to add an address
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['street']) && isset($_POST['city']) && isset($_POST['postal_code']) && isset($_POST['country']) && isset($_POST['doorbell'])) {
        $address->setStreet(htmlspecialchars($_POST['street']));
        $address->setCity(htmlspecialchars($_POST['city']));
        $address->setPostalCode(htmlspecialchars($_POST['postal_code']));  
        $address->setCountry(htmlspecialchars($_POST['country']));
        $address->setFloor(htmlspecialchars($_POST['floor']));
        $address->setDoorbell(htmlspecialchars($_POST['doorbell']));
        $address->setAdditionalDetails(htmlspecialchars($_POST['additional_details']));

        $address->add();
    } elseif (isset($_POST['address_id'])) {
        //remove address if requested
        $address_id = intval($_POST['address_id']);
        $address->remove($address_id);
    }
}

//get all addresses of this user
$addresses = $address->loadUserAddresses($user_id);

?>
<!DOCTYPE html>
<!-- address management page with two columns -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Addresses - GastroGo</title>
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
            margin: 30px auto;
            max-width: 1200px;
        }
        .left-section, .right-section {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            flex: 1;
            padding: 20px;
        }
        h1, h2 {
            color: #3986ff;
            font-weight: bold;
            margin-bottom: 20px;
            text-transform: uppercase;
        }
        form label {
            color: #3986ff;
            font-weight: bold;
            margin-top: 10px;
        }
        form input[type="text"],
        form select {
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
            color: #fff;
            cursor: pointer;
            font-weight: bold;
            padding: 10px 20px;
        }
        form button:hover {
            background-color: #286bdb;
        }
        ul {
            list-style-type: none;
            padding: 0;
        }
        ul li {
            align-items: center;
            background-color: #f9f9f9;
            border: 1px solid #ccc;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding: 10px;
        }
        ul li form {
            margin: 0;
        }
        ul li button {
            background-color: #ff6b6b;
            border: none;
            border-radius: 5px;
            color: #fff;
            cursor: pointer;
            padding: 5px 10px;
        }
        ul li button:hover {
            background-color: #ff4c4c;
        }
        .back-to-home {
            display: block;
            margin: 30px auto 50px auto;
            text-align: center;
        }
        .back-to-home a {
            background-color: #276c4a;
            border-radius: 5px;
            color: #ffffff;
            font-weight: bold;
            padding: 10px 20px;
            text-decoration: none;
        }
        .back-to-home a:hover {
            background-color: #1e5736;
        }
</style>

</head>
<body>

    <div class="container">

        <!-- left side with add address form -->
        <div class="left-section">
            <h2>Add a New Address</h2>
            <form action="addresses.php" method="POST">
                <label for="street">Street:</label>
                <input type="text" id="street" name="street" required>

                <label for="city">City:</label>
                <input type="text" id="city" name="city" required>

                <label for="postal_code">Postal Code:</label>
                <input type="text" id="postal_code" name="postal_code" required>

                <label for="country">Country:</label>
                <input type="text" id="country" name="country" required>

                <label for="doorbell">Doorbell:</label>
                <input type="text" id="doorbell" name="doorbell" required>

                <label for="floor">Floor:</label>
                <input type="text" id="floor" name="floor">

                <label for="additional_details">Additional Details:</label>
                <input type="text" id="additional_details" name="additional_details">

                <button type="submit">Add Address</button>
            </form>
        </div>

        <!-- right side with the list of existing addresses -->
        <div class="right-section">
            <h2>Existing Addresses</h2>

            <?php if (!empty($addresses)): ?>
                <ul>
                    <?php foreach ($addresses as $address): ?>
                        <li>
                            <?php echo htmlspecialchars($address['street']) . ', ' . htmlspecialchars($address['city']) . ', ' . htmlspecialchars($address['postal_code']) . ', ' . htmlspecialchars($address['country']); ?>
                            <form action="addresses.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this address?');">
                                <input type="hidden" name="address_id" value="<?php echo $address['id']; ?>">
                                <button type="submit">Remove</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No addresses found.</p>
            <?php endif; ?>
        </div>

    </div>

    <!-- back to home button -->
    <div class="back-to-home">
        <a href="home.php">Back to Home</a>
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
