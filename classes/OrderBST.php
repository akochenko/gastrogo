<?php

//this is the class for a node in the binary search tree for orders
class OrderNode {
    public $order;
    public $date;
    public $left;
    public $right;

    //constructor method
    public function __construct($order) {
        $this->order = $order;
        $this->date = strtotime($order['placed_at']); //the tree is ordered by date of placement
        $this->left = null; //earlier orders (smaller dates)
        $this->right = null; //later orders (larger dates)
    }
}

//this is the class for the binary search tree for orders which allows efficient searching of orders by date
class OrderBST {
    private $root;
    
    //constructor method
    public function __construct() {
        $this->root = null; 
    }
    
    //this method inserts a new node (order) into the binary search tree
    //preconditions: placed_at of the order is not null
    //postconditions: the order is inserted into the binary search tree based on the date of its placement 
    public function insert($order) {
        if ($this->root === null) {
            $this->root = new OrderNode($order);
            return;
        }
        
        $this->insertNode($this->root, $order);
    }

        //this is a utility method used by insert() to handle recursive insertion of nodes
    private function insertNode($node, $order) {
        $orderDate = strtotime($order['placed_at']);
        
        if ($orderDate < $node->date) {
            if ($node->left === null) {
                $node->left = new OrderNode($order);
            } else {
                $this->insertNode($node->left, $order);
            }
        } else {
            if ($node->right === null) {
                $node->right = new OrderNode($order);
            } else {
                $this->insertNode($node->right, $order);
            }
        }
    }
    
    //this method searches for orders placed on a specific date
    //preconditions: the user inputs searchQuery through the calendar
    //postconditions: returns an array of orders from that day, sorted from latest (are shown first) to earliest
    public function search($searchQuery) {
        $searchDate = $this->parseSearchDate($searchQuery);
        if (!$searchDate) {
            return [];
        }
        
        return $this->binarySearch($this->root, $searchDate); //this is the binary search method
    }
    
    //this is a utility method used by search() to handle recursive searching of nodes
    //preconditions: searchDate must be an array containing 'start' and 'end' timestamps for a day
    //postconditions: returns array of orders within the timestamp range, sorted from latest to earliest
    private function binarySearch($node, $searchDate) {
        if ($node === null) {
            return [];
        }
        
        $results = []; //initialise an empty array to store the results
        
        //if the date of the current node is greater than the date input, only the left branch is searched
        if ($node->date > $searchDate['end']) {
            return $this->binarySearch($node->left, $searchDate);
        }
        
        //if the date of the current node is smaller than the date input, only the right branch is searched
        if ($node->date < $searchDate['start']) {
            return $this->binarySearch($node->right, $searchDate);
        }
        
        $results = array_merge($results, $this->binarySearch($node->left, $searchDate));
        
        if ($node->date >= $searchDate['start'] && $node->date <= $searchDate['end']) {
            $results[] = $node->order;
        }
   
        $results = array_merge($results, $this->binarySearch($node->right, $searchDate));
        
        return $results;
    }
    
    //this is utility method used by search() to converting a calendar date into a range (start and end) of timestamps for that day
    //preconditions: the user inputs a date through the calendar
    //postconditions: the start and end of day timestamps are returned
    private function parseSearchDate($query) {
        $query = trim($query);
        
        try {
            $date = new DateTime($query);
            $startOfDay = clone $date;
            $startOfDay->setTime(0, 0, 0);
            
            $endOfDay = clone $date;
            $endOfDay->setTime(23, 59, 59);
            
            return [
                'start' => $startOfDay->getTimestamp(),
                'end' => $endOfDay->getTimestamp()
            ];
        } catch (Exception $e) {
            return null;
        }
    }
    
    //this is a utility method for traversing the tree in order from earliest to latest
    //preconditions: none
    //postconditions: returns an array of orders in ascending order (earliest first) by traversing the left subtree
    //                first, then the current node and then the right subtree
    private function inorderTraversal($node) {
        if ($node === null) {
            return [];
        }
        
        $result = [];
        $result = array_merge($result, $this->inorderTraversal($node->left));
        $result[] = $node->order;
        $result = array_merge($result, $this->inorderTraversal($node->right));
        
        return $result;
    }

    //this method retrieves all orders in the tree in chronological order (will be reversed later)
    //preconditions: none
    //postconditions: an array of all orders of this user is returned in order from earliest to latest
    public function getAllOrders() {
        return $this->inorderTraversal($this->root);
    }
} 