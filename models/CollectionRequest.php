<?php
class CollectionRequest {
    private $conn;
    private $table_name = "collection_requests";

    public $id;
    public $user_id;
    public $request_type;
    public $preferred_date;
    public $estimated_quantity;
    public $contact_number;
    public $hazardous_type;
    public $status;
    public $reference_id;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET user_id=:user_id, request_type=:request_type, preferred_date=:preferred_date,
                    estimated_quantity=:estimated_quantity, contact_number=:contact_number,
                    hazardous_type=:hazardous_type, reference_id=:reference_id, status='pending'";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->request_type = htmlspecialchars(strip_tags($this->request_type));
        $this->preferred_date = htmlspecialchars(strip_tags($this->preferred_date));
        $this->estimated_quantity = htmlspecialchars(strip_tags($this->estimated_quantity));
        $this->contact_number = htmlspecialchars(strip_tags($this->contact_number));
        $this->hazardous_type = htmlspecialchars(strip_tags($this->hazardous_type));
        $this->reference_id = htmlspecialchars(strip_tags($this->reference_id));
        
        // Bind values
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":request_type", $this->request_type);
        $stmt->bindParam(":preferred_date", $this->preferred_date);
        $stmt->bindParam(":estimated_quantity", $this->estimated_quantity);
        $stmt->bindParam(":contact_number", $this->contact_number);
        $stmt->bindParam(":hazardous_type", $this->hazardous_type);
        $stmt->bindParam(":reference_id", $this->reference_id);
        
        return $stmt->execute();
    }
}
?>