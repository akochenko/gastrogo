<?php

class Category {
    private $pdo;
    private $id;
    private $name;

    //constructor method
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    //request all categories from the database
    public function loadById($id) {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $sql_stmt->execute([$id]);
        $category = $sql_stmt->fetch(PDO::FETCH_ASSOC);
        if ($category) {
            $this->id = $category['id'];
            $this->name = $category['name'];
        }
    }

    //accessor methods
    public function getName() {
        return $this->name;
    }

    public function getId() {
        return $this->id;
    }

    public function getMenuItems() {
        $stmt = $this->pdo->prepare('SELECT * FROM menu_items WHERE category_id = ?');
        $stmt->execute([$this->id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>
