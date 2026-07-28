<?php

class PaymentMethod {
    private $id;
    private $user_id;
    private $card_number;
    private $expiration_date;
    private $cvv;
    private $card_type; 

    //this is an accessor method
    //preconditions: ID is initialised
    //postconditions: the ID of the payment method object is returned
    public function getID() {
        return $this->id;
    }

    //this is a mutator method
    //precoditions: the new ID is valid and non null
    //postconditions: the ID attribute of this payment method object is set to the new ID 
    public function setID($id) {
        $this->id = $id;
    }

    //constructor method
    public function __construct($id, $user_id, $card_number, $expiration_date, $cvv, $card_type) {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->card_number = $card_number;
        $this->expiration_date = $expiration_date;
        $this->cvv = $cvv;
        $this->card_type = $card_type;
    }

 
    //the rest of accessor and mutator methods 
    public function getUserID() {
        return $this->user_id;
    }

    public function getCardNumber() {
        return $this->card_number;
    }

    public function getExpirationDate() {
        return $this->expiration_date;
    }

    public function getCVV() {
        return $this->cvv;
    }

    public function getCardType() {
        return $this->card_type;
    }



    public function setUserID($user_id) {
        $this->user_id = $user_id;
    }

    public function setCardNumber($card_number) {
        $this->card_number = $card_number;
    }

    public function setExpirationDate($expiration_date) {
        $this->expiration_date = $expiration_date;
    }

    public function setCVV($cvv) {
        $this->cvv = $cvv;
    }

    public function setCardType($card_type) {
        $this->card_type = $card_type;
    }
}
