<?php
class CollectionPoint {
    private $conn;
    private $table_name = "collection_points";

    public $id;
    public $name;
    public $type;
    public $latitude;
    public $longitude;
    public $address;
    public $capacity;
    public $current_level;
    public $status;
    public $opening_hours;
    public $contact_phone;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET name=:name, type=:type, latitude=:latitude, longitude=:longitude,
                    address=:address, capacity=:capacity, current_level=0, status='available'";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->type = htmlspecialchars(strip_tags($this->type));
        $this->latitude = htmlspecialchars(strip_tags($this->latitude));
        $this->longitude = htmlspecialchars(strip_tags($this->longitude));
        $this->address = htmlspecialchars(strip_tags($this->address));
        $this->capacity = htmlspecialchars(strip_tags($this->capacity));
        
        // Bind values
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":latitude", $this->latitude);
        $stmt->bindParam(":longitude", $this->longitude);
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":capacity", $this->capacity);
        
        return $stmt->execute();
    }

    public function getAllPoints() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
?>