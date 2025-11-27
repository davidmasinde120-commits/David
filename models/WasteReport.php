<?php
class WasteReport {
    private $conn;
    private $table_name = "waste_reports";

    public $id;
    public $user_id;
    public $type;
    public $location;
    public $issue_type;
    public $urgency;
    public $description;
    public $photo_path;
    public $status;
    public $reference_id;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET user_id=:user_id, type=:type, location=:location, 
                    issue_type=:issue_type, urgency=:urgency, description=:description,
                    reference_id=:reference_id, status='pending'";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->type = htmlspecialchars(strip_tags($this->type));
        $this->location = htmlspecialchars(strip_tags($this->location));
        $this->issue_type = htmlspecialchars(strip_tags($this->issue_type));
        $this->urgency = htmlspecialchars(strip_tags($this->urgency));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->reference_id = htmlspecialchars(strip_tags($this->reference_id));
        
        // Bind values
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":location", $this->location);
        $stmt->bindParam(":issue_type", $this->issue_type);
        $stmt->bindParam(":urgency", $this->urgency);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":reference_id", $this->reference_id);
        
        return $stmt->execute();
    }

    public function getUserReports($user_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE user_id = ? 
                 ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->execute();
        
        return $stmt;
    }

    public function getPendingReports() {
        $query = "SELECT wr.*, u.name as user_name 
                 FROM " . $this->table_name . " wr
                 LEFT JOIN users u ON wr.user_id = u.id
                 WHERE wr.status = 'pending'
                 ORDER BY 
                    CASE wr.urgency 
                        WHEN 'critical' THEN 1
                        WHEN 'high' THEN 2
                        WHEN 'medium' THEN 3
                        WHEN 'low' THEN 4
                    END,
                 wr.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    public function updateStatus($report_id, $status) {
        $query = "UPDATE " . $this->table_name . " 
                 SET status = :status 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":id", $report_id);
        
        return $stmt->execute();
    }
}
?>