<?php
class User {
    private $conn;
    private $table = "users";

    public $id;
    public $first_name;
    public $last_name;
    public $email;
    public $student_id;
    public $password;
    public $role;
    public $is_active;
    public $specialization;
    public $qualifications;
    public $created_at;
    public $last_login;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  SET first_name = :first_name, 
                      last_name = :last_name, 
                      email = :email, 
                      student_id = :student_id, 
                      password = :password,
                      role = :role,
                      specialization = :specialization,
                      qualifications = :qualifications";

        $stmt = $this->conn->prepare($query);

        // Clean data
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->student_id = htmlspecialchars(strip_tags($this->student_id));
        $this->specialization = htmlspecialchars(strip_tags($this->specialization ?? ''));
        $this->qualifications = htmlspecialchars(strip_tags($this->qualifications ?? ''));

        // Hash password
        $this->password = password_hash($this->password, PASSWORD_BCRYPT);

        // Default role to 'user' if not specified
        $this->role = $this->role ?? 'user';

        // Bind values
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":student_id", $this->student_id);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":specialization", $this->specialization);
        $stmt->bindParam(":qualifications", $this->qualifications);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function emailExists() {
        $query = "SELECT id, first_name, last_name, student_id, password, 
                         role, is_active, specialization, status 
                  FROM " . $this->table . " 
                  WHERE email = :email 
                  LIMIT 0,1";
    
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();
    
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            $this->student_id = $row['student_id'];
            $this->password = $row['password'];
            $this->role = $row['role'] ?? 'user'; // Default to 'user' if not set
            $this->is_active = $row['is_active'] ?? 1; // Default to active
            $this->specialization = $row['specialization'] ?? '';
            $this->status = $row['status'] ?? 'active';
            return true;
        }
        return false;
    }

    public function updateLastLogin() {
        $query = "UPDATE " . $this->table . " 
                  SET last_login = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
    }

    // Get all counselors
    public function getAllCounselors() {
        $query = "SELECT id, first_name, last_name, email, specialization, 
                         qualifications, is_active 
                  FROM " . $this->table . " 
                  WHERE role IN ('counselor', 'admin') 
                  AND is_active = 1 
                  ORDER BY first_name, last_name";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Get active counselors count
    public function getActiveCounselorsCount() {
        $query = "SELECT COUNT(*) as count 
                  FROM " . $this->table . " 
                  WHERE role IN ('counselor', 'admin') 
                  AND is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }
}
?>