<?php

class Review {
    private $pdo;
    private $id;
    private $user_id;
    private $restaurant_id;
    private $order_id;
    private $rating;
    private $comment;
    private $created_at;

    //constructor method
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    //this method retrieves a review from the database for a specific order and user
    //preconditions: the user id and order id must exist
    //postconditions: returns the review as an associative array if found, false otherwise
    public function loadReviewByOrder($user_id, $order_id) {
        $sql_stmt = $this->pdo->prepare('SELECT * FROM reviews WHERE user_id = ? AND order_id = ?');
        $sql_stmt->execute([$user_id, $order_id]);
        return $sql_stmt->fetch(PDO::FETCH_ASSOC);
    }

    //this method saves or updates a review in the database
    //preconditions: the user id and order id must exist, rating must be valid
    //postconditions: if a review exists, it is updated; if not, a new review is created
    public function saveReview($user_id, $order_id, $rating, $comment) {
        $existing_review = $this->loadReviewByOrder($user_id, $order_id);

        if ($existing_review) {
            $sql_stmt = $this->pdo->prepare('UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE id = ?');
            return $sql_stmt->execute([$rating, $comment, $existing_review['id']]);
        } else {
            $sql_stmt = $this->pdo->prepare('INSERT INTO reviews (user_id, restaurant_id, order_id, rating, comment) VALUES (?, (SELECT restaurant_id FROM orders WHERE id = ?), ?, ?, ?)');
            return $sql_stmt->execute([$user_id, $order_id, $order_id, $rating, $comment]);
        }
    }

    //this method removes a review from the database
    //preconditions: the user id and order id must exist
    //postconditions: the review data is deleted from the database
    public function deleteReview($user_id, $order_id) {
        $sql_stmt = $this->pdo->prepare("DELETE FROM reviews WHERE user_id = ? AND order_id = ?");
        return $sql_stmt->execute([$user_id, $order_id]);
    }
}

?>
