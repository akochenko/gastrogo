<?php
class MenuItem {
    private $pdo;
    private $id;
    private $name;
    private $price;
    private $restaurant_id;
    private $image_path; 

    //constructor method
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    //request the menu items from the database 
    public function loadById($id) {
        if (!$id) {
            throw new Exception("Invalid menu item ID.");
        }

        $sql_stmt = $this->pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
        $sql_stmt->execute([$id]);
        $item = $sql_stmt->fetch(PDO::FETCH_ASSOC);

        if ($item) {
            $this->id = $item['id'];
            $this->name = $item['name'];
            $this->price = $item['price'];
            $this->restaurant_id = $item['restaurant_id'];
            $this->image_path = $item['image_path']; // Assign image_path
        } else {
            throw new Exception("Menu item not found.");
        }
    }

    //accessor methods
    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getPrice() {
        return $this->price;
    }

    public function getRestaurantId() {
        return $this->restaurant_id;
    }

    public function getImagePath() { 
        return $this->image_path;
    }
}
