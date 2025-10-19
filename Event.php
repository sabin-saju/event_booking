<?php
class Event {
    private $conn;
    private $table = "events";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Add a new event (store image as BLOB)
    public function addEvent($name, $place, $details, $created_by, $imageData, $amount, $start_datetime, $end_datetime) {
        $stmt = $this->conn->prepare("INSERT INTO $this->table (event_name, event_place, details, created_by, event_photo, amount, start_datetime, end_datetime) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssibdds", $name, $place, $details, $created_by, $imageData, $amount, $start_datetime, $end_datetime);
        return $stmt->execute();
    }

    // Get all events
    public function getAllEvents() {
        $query = "SELECT * FROM $this->table ORDER BY start_datetime ASC";
        return $this->conn->query($query);
    }

    // Get event by ID
    public function getEventById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
?>
