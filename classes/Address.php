<?php

class Address {
    private $id;
    private $user_id;
    private $street;
    private $city;
    private $postal_code;
    private $country;
    private $floor;
    private $doorbell;
    private $additional_details;
    private $pdo;

    //constructor method
    public function __construct($pdo) {     
        $this->pdo = $pdo;
    }

    //mutator and accessor methods
    public function setID($id) {
        $this->id = $id;
    }

    public function getID() {
        return $this->id;
    }

    public function setUserID($user_id) {
        $this->user_id = $user_id;
    }

    public function getUserID() {
        return $this->user_id;
    }

    public function setStreet($street) {
        $this->street = $street;
    }

    public function getStreet() {
        return $this->street;
    }

    public function setCity($city) {
        $this->city = $city;
    }

    public function getCity() {
        return $this->city;
    }

    public function setPostalCode($postal_code) {
        $this->postal_code = $postal_code;
    }

    public function getPostalCode() {
        return $this->postal_code;
    }

    public function setCountry($country) {
        $this->country = $country;
    }

    public function getCountry() {
        return $this->country;
    }

    public function setFloor($floor) {
        //optional field, so an empty string is converted to null
        $this->floor = empty($floor) ? null : (int)$floor;
    }

    public function getFloor() {
        return $this->floor;
    }

    public function setDoorbell($doorbell) {
        $this->doorbell = $doorbell;
    }

    public function getDoorbell() {
        return $this->doorbell;
    }

    public function setAdditionalDetails($additional_details) {
        $this->additional_details = $additional_details;
    }

    public function getAdditionalDetails() {
        return $this->additional_details;
    }

    //this method adds a new address to the addresses table in the database
    //preconditions: all fields must be filled except for floor (optional)
    //postconditions: a new address added to the database
    public function add() {
        $sql_stmt = $this->pdo->prepare('INSERT INTO addresses (user_id, street, city, postal_code, country, floor, doorbell, additional_details, deleted) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)');
        return $sql_stmt->execute([$this->user_id, $this->street, $this->city, $this->postal_code, $this->country, $this->floor, $this->doorbell, $this->additional_details]);
    }

    //this method soft deletes an address by setting the deleted flag to 1
    //preconditions: the address must exist
    //postconditions: the address is marked as deleted in the database but not physically removed
    public function remove($address_id) {
        $sql_stmt = $this->pdo->prepare('UPDATE addresses SET deleted = 1 WHERE id = ?');
        return $sql_stmt->execute([$address_id]);
    }

    //request all non-deleted addresses from the database for a certain user
    //preconditions: user must exist
    //postconditions: returns array of all non-deleted addresses for the user
    public function loadUserAddresses($user_id) {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM addresses WHERE user_id = ? AND deleted = 0');
        $sql_stmt->execute([$user_id]);
        return $sql_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>
