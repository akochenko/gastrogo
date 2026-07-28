<?php

class Restaurant {
    private $pdo;
    private $id;
    private $name;
    private $description;
    private $image_path;
    private $rating;
    private $address;
    private $orderQueue;

    //constructor method
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    //this method loads a restaurant's details from the database
    //preconditions: the restaurant id must exist
    //postconditions: the restaurant details and its order queue are loaded into the object
    public function loadById($id) {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM restaurants WHERE id = ?');
        $sql_stmt->execute([$id]);
        $restaurant = $sql_stmt->fetch(PDO::FETCH_ASSOC);
        if ($restaurant) {
            $this->id = $restaurant['id'];
            $this->name = $restaurant['name'];
            $this->description = $restaurant['description'];
            $this->image_path = $restaurant['image_path'];
            $this->rating = $restaurant['rating'];
            $this->address = $restaurant['address'];
            $this->loadQueue();
        }
    }

    //this is a utility method used by loadById to load the restaurant order queue from the database
    //preconditions: the restaurant id must exist
    //postconditions: the restaurant order queue is inserted into the object
    private function loadQueue() {
        $sql_stmt = $this->pdo->prepare('SELECT order_queue FROM restaurants WHERE id = ?');
        $sql_stmt->execute([$this->id]);
        $result = $sql_stmt->fetch(PDO::FETCH_ASSOC);
        $this->orderQueue = json_decode($result['order_queue'] ?? '[]', true);
        if (!is_array($this->orderQueue)) {
            $this->orderQueue = [];
        }
        $this->syncQueue(); //the restaurant order queue is synced with the database
    }

    //this is a utility method used to update the restaurant order queue in the database
    //preconditions: the restaurant id must exist
    //postconditions: the restaurant order queue is updated 
    private function saveQueue() {
        $sql_stmt = $this->pdo->prepare('UPDATE restaurants SET order_queue = ? WHERE id = ?');
        return $sql_stmt->execute([json_encode($this->orderQueue), $this->id]);
    }

    //this method retrieves the restaurant order queue
    //preconditions: the restaurant order queue must exist
    //postconditions: the restaurant order queue is returned
    public function getOrderQueue() {
        if (!isset($this->orderQueue)) {
            $this->loadQueue();
        }
        return $this->orderQueue; 
    }

    //this method adds an order to the restaurant order queue
    //preconditions: the order id must exist
    //postconditions: the order is added to the end of the restaurant order queue (FIFO algorithm)
    public function enqueueOrder($order_id) {
        if (!isset($this->orderQueue)) {
            $this->loadQueue();
        }
        array_push($this->orderQueue, $order_id);
        return $this->saveQueue();
    }

    //this method removes an order from the restaurant order queue
    //preconditions: the restaurant order queue must exist
    //postconditions: the order is removed from the front of the restaurant order queue (FIFO algorithm)
    public function dequeueOrder() {
        if (!isset($this->orderQueue)) {
            $this->loadQueue();
        }
        if (empty($this->orderQueue)) {
            return null;
        }
        $order_id = array_shift($this->orderQueue);
        $this->saveQueue();
        return $order_id;
    }

    //this method removes an order from the restaurant queue by id (for manual queue management through the database)
    //preconditions: the restaurant order queue must exist
    //postconditions: the order with that id is removed from the restaurant order queue
    public function removeFromQueue($order_id) {
        if (!isset($this->orderQueue)) {
            $this->loadQueue();
        }
        $this->orderQueue = array_values(array_filter($this->orderQueue, function($id) use ($order_id) {
            return $id != $order_id;
        }));
        return $this->saveQueue();
    }

    //this method syncs the queue with the database
    public function syncQueue() {
        if (!isset($this->orderQueue)) {
            $this->loadQueue();
        }
        if (empty($this->orderQueue)) {
            return true;
        }
        
        $placeholders = str_repeat('?,', count($this->orderQueue) - 1) . '?';
        $sql_stmt = $this->pdo->prepare("SELECT id FROM orders WHERE id IN ($placeholders)");
        $sql_stmt->execute($this->orderQueue);
        $validOrders = $sql_stmt->fetchAll(PDO::FETCH_COLUMN);

        $this->orderQueue = array_values(array_intersect($this->orderQueue, $validOrders));
        return $this->saveQueue();
    }

    //this method returns the length of the queue
    public function getQueueLength() {
        if (!isset($this->orderQueue)) {
            $this->loadQueue();
        }
        return count($this->orderQueue);
    }

    //accessor methods
    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getDescription() {
        return $this->description;
    }

    public function getImagePath() {
        return $this->image_path;
    }

    public function getRating() {
        return $this->rating;
    }

    public function getAddress() {
        return $this->address;
    }

    //this method retrieves all the menu items for this restaurant from the database
    //preconditions: the restaurant id must exist
    //postconditions: returns an array of all menu items for this restaurant
    public function getMenuItems() {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM menu_items WHERE restaurant_id = ?');
        $sql_stmt->execute([$this->id]);
        return $sql_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>

