<?php
class Cart {
    private $conn;
    private $table = "cart";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Add event to cart
    public function addToCart($user_id, $event_id) {
        $stmtCheck = $this->conn->prepare("SELECT * FROM $this->table WHERE user_id=? AND event_id=?");
        $stmtCheck->bind_param("ii", $user_id, $event_id);
        $stmtCheck->execute();
        $result = $stmtCheck->get_result();
        if ($result->num_rows > 0) return false; // already in cart

        $stmt = $this->conn->prepare("INSERT INTO $this->table (user_id, event_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $event_id);
        return $stmt->execute();
    }

    // Fetch all cart items for user, excluding events already paid
    public function getUserCart($user_id) {
        $stmt = $this->conn->prepare("
            SELECT e.id, e.event_name, e.event_place, e.details, e.event_photo, e.amount, e.start_datetime, e.end_datetime
            FROM $this->table c
            LEFT JOIN events e ON e.id = c.event_id
            LEFT JOIN payments p ON p.user_id = c.user_id AND p.event_id = e.id AND p.status='success'
            WHERE c.user_id = ? AND p.id IS NULL
            ORDER BY c.id ASC
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Clear cart for user
    public function clearCart($user_id) {
        $stmt = $this->conn->prepare("DELETE FROM $this->table WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        return $stmt->execute();
    }

    // Remove specific event from cart
    public function removeFromCart($user_id, $event_id) {
        $stmt = $this->conn->prepare("DELETE FROM $this->table WHERE user_id = ? AND event_id = ?");
        $stmt->bind_param("ii", $user_id, $event_id);
        return $stmt->execute();
    }

    // Remove multiple events from cart (after payment)
    public function removePaidEvents($user_id, $event_ids) {
        if (empty($event_ids)) return false;
        
        $ids_placeholder = implode(',', array_fill(0, count($event_ids), '?'));
        $stmt = $this->conn->prepare("DELETE FROM $this->table WHERE user_id = ? AND event_id IN ($ids_placeholder)");
        
        $types = 'i' . str_repeat('i', count($event_ids));
        $params = array_merge([$user_id], $event_ids);
        $stmt->bind_param($types, ...$params);
        
        return $stmt->execute();
    }
}
?>