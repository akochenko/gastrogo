<?php

class OrderItem {
    private $pdo;
    private $id;
    private $order_id;
    private $menu_item_id;
    private $quantity;
    private $price;


    //constructor method
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

}
