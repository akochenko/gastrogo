<?php

class Order {
    private $pdo;
    private $id;
    private $user_id;
    private $restaurant_id;
    private $address_id;
    private $payment_method_id;
    private $total_price;
    private $status;
    private $estimated_time;
    private $placed_at;
    private $tip_amount;

    //constructor method
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    //this method requests the order details from the database for a certain order id
    //preconditions: the order id must exist
    //postconditions: the order details are inserted into the object
    public function loadById($id) {
        $sql_stmt = $this->pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $sql_stmt->execute([$id]);
        $order = $sql_stmt->fetch();

        if ($order) {
            $this->id = $order['id'];
            $this->user_id = $order['user_id'];
            $this->restaurant_id = $order['restaurant_id'];
            $this->address_id = $order['address_id'];
            $this->payment_method_id = $order['payment_method_id'];
            $this->total_price = $order['total_price'];
            $this->status = $order['status'];
            $this->estimated_time = $order['expected_delivery_time'];
            $this->placed_at = $order['placed_at'];
            $this->tip_amount = $order['tip_amount'];
        }
    }

    //accessor methods
    public function getId() {
        return $this->id;
    }

    public function getUserId() {
        return $this->user_id;
    }

    public function getRestaurantId() {
        return $this->restaurant_id;
    }

    public function getAddressId() {
        return $this->address_id;
    }

    public function getPaymentMethodId() {
        return $this->payment_method_id;
    }

    public function getTotalPrice() {
        return $this->total_price;
    }

    public function getStatus() {
        return $this->status;
    }

    public function getEstimatedTime() {
        return $this->estimated_time;
    }

    public function getPlacedAt() {
        return $this->placed_at;
    }

    public function getTipAmount() {
        return $this->tip_amount;
    }

    //this method adds a new order to the orders table in the database
    //preconditions: cart is not empty, user has selected an address, a payment method and input a tip amount
    //postconditions: a new order added to the database and the restaurant's queue of orders. Delivery time
    //               is calculated based on the number of items in the cart and the length of the restraunt's queue.
    public function createOrder($user_id, $restaurant_id, $address_id, $payment_method_id, $cart_items, $total_price, $tip_amount) {
        try {
            $this->pdo->beginTransaction();

            $restaurant = new Restaurant($this->pdo);
            $restaurant->loadById($restaurant_id);
            
            $total_items = 0;
            foreach ($cart_items as $item) {
                $total_items += intval($item['quantity']);  
            }

            $base_time = 20;  
            $queue_length = $restaurant->getQueueLength();
            $queue_impact = $queue_length * 2;  //2 minutes for each order in queue
            $current_cart_impact = $total_items * 5;  //5 minutes for each item in the cart
            
            $estimated_time = $base_time + $queue_impact + $current_cart_impact;  

            $total_price = floatval($total_price);
            $tip_amount = floatval($tip_amount);

            $sql_stmt = $this->pdo->prepare("
                INSERT INTO orders (user_id, restaurant_id, address_id, payment_method_id, total_price, tip_amount, status, placed_at, expected_delivery_time) 
                VALUES (?, ?, ?, ?, ?, ?, 'Confirmed', NOW(), ?)
            ");
            $sql_stmt->execute([$user_id, $restaurant_id, $address_id, $payment_method_id, $total_price, $tip_amount, $estimated_time]);
            
            $order_id = $this->pdo->lastInsertId();
            
            if (!$order_id) {
                throw new Exception("Failed to create order: Order ID not returned.");
            }
    
            foreach ($cart_items as $item) {
                $sql_stmt = $this->pdo->prepare("
                    INSERT INTO order_items (order_id, menu_item_id, quantity, price) 
                    VALUES (?, ?, ?, ?)
                ");
                $sql_stmt->execute([$order_id, $item['id'], $item['quantity'], $item['price']]);
            }

            //add the order to the restaurant's queue after successful placement
            $restaurant->enqueueOrder($order_id);

            $_SESSION['order_id'] = $order_id;
    
            $this->pdo->commit();
    
            return $order_id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Error placing order: " . $e->getMessage());
        }
    }
    
    //this method removes a previous order from the database
    //preconditions: the order id is valid
    //postconditions: the order is removed from the database and the restaurant's queue
    public function deleteOrder() {
        if (!$this->id) {
            throw new Exception("Order ID not set. Cannot delete order.");
        }

        try {
            $this->pdo->beginTransaction();

            $restaurant = new Restaurant($this->pdo);
            $restaurant->loadById($this->restaurant_id);
            $restaurant->removeFromQueue($this->id);

            $sql_stmt = $this->pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
            $sql_stmt->execute([$this->id]);

            $sql_stmt = $this->pdo->prepare("DELETE FROM orders WHERE id = ?");
            $sql_stmt->execute([$this->id]);

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Error deleting order: " . $e->getMessage());
        }
    }

    //this method retrieves the order items for this order
    //preconditions: the order id must be set
    //postconditions: returns an array of all items in this order, throws exception if order id not set
    public function getOrderItems() {
        if (!$this->id) {
            throw new Exception("Order ID not set. Cannot retrieve items.");
        }

        $sql_stmt = $this->pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $sql_stmt->execute([$this->id]);
        return $sql_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>

