<?php
require_once __DIR__ . '/../../config/database.php';

class AuthController {
    private $conn;

    public function __construct($db_conn) {
        $this->conn = $db_conn;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function register($username, $password, $role = 'user') {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Check if username exists
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            return ['status' => false, 'message' => 'Username already exists'];
        }

        // Insert new user
        $stmt = $this->conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $hashed_password, $role);
        
        if ($stmt->execute()) {
            return ['status' => true, 'message' => 'Registration successful'];
        } else {
            return ['status' => false, 'message' => 'Error: ' . $this->conn->error];
        }
    }

    public function login($username, $password) {
        $stmt = $this->conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            // Note: The provided dump has various hash types. password_verify handles standard bcrypt.
            // If some are plain text or different algo, this might fail, but we assume password_verify compatible
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                return ['status' => true, 'role' => $user['role']];
            }
        }
        return ['status' => false, 'message' => 'Invalid credentials'];
    }

    public function logout() {
        session_unset();
        session_destroy();
    }
}
?>
