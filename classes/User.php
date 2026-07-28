<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class User {
    private $pdo;
    private $id;
    private $first_name;       
    private $last_name;        
    private $email;            
    private $password;         
    private $phone_number;     
    private $addresses = [];   
    private $paymentMethods = [];

    //constructor method
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    //accessor and mutator methods 
    public function getId() {
        return $this->id;
    }

    public function getFirstName() {
        return $this->first_name;
    }

    public function getLastName() {
        return $this->last_name;
    }

    public function getEmail() {
        return $this->email;
    }

    public function getPhoneNumber() {
        return $this->phone_number;
    }

    public function getAddresses() {
        return $this->addresses;
    }

    public function getPaymentMethods() {
        return $this->paymentMethods;
    }

    public function getPassword() {
        return $this->password;
    }

    public function setFirstName($first_name) {
        $this->first_name = $first_name;
    }

    public function setLastName($last_name) {
        $this->last_name = $last_name;
    }

    public function setEmail($email) {
        $this->email = $email;
    }

    public function setPhoneNumber($phone_number) {
        $this->phone_number = $phone_number;
    }

    public function setId($id) {
        $this->id = $id;
    }

    //this method creates a new user in the database
    //preconditions: a user with this email or phone number does not already exist
    //postconditions: the user's detailes are stored in the session before verification
    public function register($first_name, $last_name, $email, $phone_number, $password) {
        if ($this->userExists($email, $phone_number)) {
            return false;
        }
        
        $_SESSION['pending_user'] = [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone_number' => $phone_number,
            'password' => password_hash($password, PASSWORD_DEFAULT)
        ];
        
        return true;
    }

    //this method updates the user's details in the database
    //preconditions: the user id exists
    //postconditions: the user's details are updated in the database    
    public function updateProfile($first_name, $last_name, $email, $phone_number) {
        try {
            $sql_stmt = $this->pdo->prepare('UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, phone_number = :phone_number WHERE id = :id');
            return $sql_stmt->execute([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'phone_number' => $phone_number,
                'id' => $this->id
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    //this method updates the user's password in the database
    //preconditions: the user id exists and the two inputs match
    //postconditions: the user's password is updated in the database
    public function updatePassword($new_password) {
        try {
            $new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $sql_stmt = $this->pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
            return $sql_stmt->execute([
                'password' => $new_password_hashed,
                'id' => $this->id
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    //this method adds a new address with the user's id
    //preconditions: all the required fields are filled
    //postconditions: the address with the user's id is added to the database
    public function addAddress($address) {
        $sql_stmt = $this->pdo->prepare('INSERT INTO addresses (user_id, street, city, postal_code, country, floor, doorbell, additional_details) 
            VALUES (:user_id, :street, :city, :postal_code, :country, :floor, :doorbell, :additional_details)');
        $sql_stmt->execute([
            'user_id' => $this->id,
            'street' => $address->getStreet(),
            'city' => $address->getCity(),
            'postal_code' => $address->getPostalCode(),
            'country' => $address->getCountry(),
            'floor' => $address->getFloor(),
            'doorbell' => $address->getDoorbell(),
            'additional_details' => $address->getAdditionalDetails()
        ]);
        $address->setID($this->pdo->lastInsertId());
        $this->addresses[] = $address;
    }

    //this method removes an address from the user's existing addresses
    //preconditions: the address id exists
    //postconditions: the address is marked as deleted in the database
    public function removeAddress($addressID) {
        try {
            $sql_stmt = $this->pdo->prepare("UPDATE addresses SET deleted = TRUE WHERE id = ? AND user_id = ?");
            $result =$sql_stmt->execute([$addressID, $this->id]);
            return $result;
        } catch (PDOException $e) {
            return false;
        }
    }

    //this method adds a new payment method with the user's id
    //preconditions: all the required fields are filled
    //postconditions: the payment method with the user's id is added to the database
    public function addPaymentMethod($paymentMethod) {
        $sql_stmt = $this->pdo->prepare('INSERT INTO payment_methods (user_id, card_number, expiration_date, cvv, card_type) VALUES (:user_id, :card_number, :expiration_date, :cvv, :card_type)');
        $sql_stmt->execute([
            'user_id' => $this->id,
            'card_number' => $paymentMethod->getCardNumber(),
            'expiration_date' => $paymentMethod->getExpirationDate(),
            'cvv' => $paymentMethod->getCVV(),
            'card_type' => $paymentMethod->getCardType()
        ]);
        $paymentMethod->setID($this->pdo->lastInsertId());
        $this->paymentMethods[] = $paymentMethod;
    }

    //this method removes a payment method from the user's existing payment methods
    //preconditions: the payment method id exists
    //postconditions: the payment method is removed from the database
    public function removePaymentMethod($paymentMethodID) {
        try {
            $sql_stmt = $this->pdo->prepare("UPDATE payment_methods SET deleted = TRUE WHERE id = ? AND user_id = ?");
            $result = $sql_stmt->execute([$paymentMethodID, $this->id]);
            return $result;
        } catch (PDOException $e) {
            return false;
        }
    }

    //this method retrieves all the non-deleted payment methods for this user from the database
    //preconditions: the user id exists 
    //postconditions: an array of non-deleted payment methods for this user is returned
    public function loadPaymentMethods() {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM payment_methods WHERE user_id = :user_id AND (deleted = FALSE OR deleted IS NULL)');
        $sql_stmt->execute(['user_id' => $this->id]);
    
        $this->paymentMethods = [];
        while ($row = $sql_stmt->fetch(PDO::FETCH_ASSOC)) {
            $paymentMethod = new PaymentMethod(
                $row['id'],
                $row['user_id'],
                $row['card_number'],
                $row['expiration_date'],
                $row['cvv'],
                $row['card_type']
            );
            $this->paymentMethods[] = $paymentMethod;
        }
    }
    
    //this method retrieves all the orders for this user from the database
    //preconditions: the user id exists
    //postconditions: an array of all orders for this user is returned
    public function viewOrderHistory() {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM orders WHERE user_id = :user_id');
        $sql_stmt->execute(['user_id' => $this->id]);
        return $sql_stmt->fetchAll();
    }

    //this method deletes the user from the database
    //preconditions: the user id exists
    //postconditions: the user and all associated instances are deleted from the database
    public function deleteAccount() {
        $this->pdo->prepare('DELETE FROM addresses WHERE user_id = :user_id')->execute(['user_id' => $this->id]);
        $this->pdo->prepare('DELETE FROM payment_methods WHERE user_id = :user_id')->execute(['user_id' => $this->id]);
        $sql_stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $sql_stmt->execute(['id' => $this->id]);
    }
    
    //this method retrieves all non-deleted addresses for this user from the database
    //preconditions: the user id exists 
    //postconditions: an array of non-deleted addresses for this user is returned 
    public function loadAddresses() {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM addresses WHERE user_id = :user_id AND (deleted = FALSE OR deleted IS NULL)');
        $sql_stmt->execute(['user_id' => $this->id]);
        $this->addresses = $sql_stmt->fetchAll(PDO::FETCH_ASSOC);
        return $this->addresses;
    }

    //this method allows the user to login via email
    //preconditions: the email exists and the password is correct
    //postconditions: the user is loggen in and the user details are stored in the session
    public function loginByEmail($email, $password) {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email');
        $sql_stmt->execute(['email' => $email]);
        $user = $sql_stmt->fetch();
    
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        } else {
            return false;
        }
    }
    
    //this method allows the user to login via phone number
    //preconditions: the phone number exists and the password is correct
    //postconditions: the user is loggen in and the user details are stored in the session
    public function loginByPhoneNumber($phone_number, $password) {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM users WHERE phone_number = :phone_number');
        $sql_stmt->execute(['phone_number' => $phone_number]);
        $user = $sql_stmt->fetch();
    
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        } else {
            return false;
        }
    }

    //this method checks if a user with the given email or phone number exists in the database
    //preconditions: the email and phone number must exist
    //postconditions: returns true if a user with the given email or phone number exists
    public function userExists($email, $phone_number) {
        $sql_stmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email OR phone_number = :phone_number');
        $sql_stmt->execute(['email' => $email, 'phone_number' => $phone_number]);
        return $sql_stmt->fetchColumn() > 0;
    }
}