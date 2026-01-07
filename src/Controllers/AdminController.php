<?php
namespace App\Controllers;

require_once __DIR__ . '/../Helpers/security.php';

class AdminController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Display admin dashboard
     */
    public function dashboard() {
        require_admin();
        
        $message = $_SESSION['success_message'] ?? '';
        $error = $_SESSION['error_message'] ?? '';
        
        // Clear messages after displaying
        unset($_SESSION['success_message'], $_SESSION['error_message']);
        
        // Get all users
        $users = $this->getAllUsers();

        $conn = $this->db;
        
        require_once __DIR__ . '/../Views/admin/dashboard.php';
    }
    
    /**
     * Get all users from database
     */
    private function getAllUsers() {
        $users = [];
        $sql = "SELECT id_utilisateur, prenom, nom, identifiant, role, actif 
                FROM utilisateurs 
                ORDER BY id_utilisateur DESC";
        
        $result = $this->db->query($sql);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
        }
        
        return $users;
    }
    
    /**
     * Create new user
     */
    public function createUser() {
        require_admin();
        
        if ($_SERVER["REQUEST_METHOD"] != "POST" || $_POST['action'] != 'create_user') {
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
            exit;
        }
        
        $prenom = trim($_POST['prenom']);
        $nom = trim($_POST['nom']);
        $identifiant = trim($_POST['identifiant']);
        $role = $_POST['role'];
        $password = $_POST['mot_de_passe'];
        
        // Validation
        if (empty($identifiant) || empty($password)) {
            $_SESSION['error_message'] = "L'identifiant et le mot de passe sont requis.";
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
            exit;
        }
        
        // Check if username already exists
        if ($this->usernameExists($identifiant)) {
            $_SESSION['error_message'] = "Cet identifiant existe déjà.";
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
            exit;
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $sql = "INSERT INTO utilisateurs (prenom, nom, identifiant, mot_de_passe, role) 
                VALUES (?, ?, ?, ?, ?)";
        
        if ($stmt = $this->db->prepare($sql)) {
            $stmt->bind_param("sssss", $prenom, $nom, $identifiant, $hashed_password, $role);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Utilisateur '$identifiant' créé avec succès !";
            } else {
                $_SESSION['error_message'] = "Erreur lors de la création de l'utilisateur.";
            }
            
            $stmt->close();
        }
        
        header("location: " . BASE_PATH . "public/admin/dashboard.php");
        exit;
    }
    
    /**
     * Show edit user form
     */
    public function showEditForm($user_id) {
        require_admin();
        
        if (!is_numeric($user_id)) {
            $_SESSION['error_message'] = "ID utilisateur invalide.";
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
            exit;
        }
        
        // Fetch user details
        $user = $this->getUserById($user_id);
        
        if (!$user) {
            $_SESSION['error_message'] = "Utilisateur non trouvé.";
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
            exit;
        }
        
        $error = $_SESSION['error_message'] ?? '';
        unset($_SESSION['error_message']);
        
        require_once __DIR__ . '/../Views/admin/edit_user.php';
    }
    
    /**
     * Update user
     */
    public function updateUser($user_id) {
        require_admin();
        
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
            exit;
        }
        
        $prenom = trim($_POST['prenom'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $identifiant = trim($_POST['identifiant'] ?? '');
        $role = $_POST['role'] ?? '';
        $actif = $_POST['actif'] ?? '';
        $password = $_POST['password'] ?? '';
        
        // Validation
        if (empty($prenom) || empty($nom) || empty($identifiant) || empty($role)) {
            $_SESSION['error_message'] = "Tous les champs sont obligatoires sauf le mot de passe.";
            header("location: " . BASE_PATH . "public/admin/edit_user.php?id=$user_id");
            exit;
        }
        
        // Check if identifiant is used by another user
        if ($this->usernameExistsExcept($identifiant, $user_id)) {
            $_SESSION['error_message'] = "Cet identifiant est déjà utilisé par un autre utilisateur.";
            header("location: " . BASE_PATH . "public/admin/edit_user.php?id=$user_id");
            exit;
        }
        
        // Update user
        if (!empty($password)) {
            // Update with new password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE utilisateurs 
                    SET prenom = ?, nom = ?, identifiant = ?, role = ?, actif = ?, mot_de_passe = ? 
                    WHERE id_utilisateur = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ssssssi", $prenom, $nom, $identifiant, $role, $actif, $hashed_password, $user_id);
        } else {
            // Update without password
            $sql = "UPDATE utilisateurs 
                    SET prenom = ?, nom = ?, identifiant = ?, role = ?, actif = ? 
                    WHERE id_utilisateur = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("sssssi", $prenom, $nom, $identifiant, $role, $actif, $user_id);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Utilisateur modifié avec succès.";
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
        } else {
            $_SESSION['error_message'] = "Erreur lors de la modification de l'utilisateur.";
            header("location: " . BASE_PATH . "public/admin/edit_user.php?id=$user_id");
        }
        
        $stmt->close();
        exit;
    }
    
    /**
     * Deactivate user
     */
    public function deactivateUser($user_id) {
        require_admin();
        
        // Don't allow deactivating self
        if ($user_id == $_SESSION['id']) {
            $_SESSION['error_message'] = "Vous ne pouvez pas désactiver votre propre compte.";
            header("location: " . BASE_PATH . "public/admin/dashboard.php");
            exit;
        }
        
        $sql = "UPDATE utilisateurs SET actif = 0 WHERE id_utilisateur = ?";
        
        if ($stmt = $this->db->prepare($sql)) {
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Utilisateur désactivé avec succès.";
            } else {
                $_SESSION['error_message'] = "Erreur lors de la désactivation.";
            }
            
            $stmt->close();
        }
        
        header("location: " . BASE_PATH . "public/admin/dashboard.php");
        exit;
    }
    
    /**
     * Check if username exists
     */
    private function usernameExists($identifiant) {
        $sql = "SELECT id_utilisateur FROM utilisateurs WHERE identifiant = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $identifiant);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
        
        return $exists;
    }
    
    /**
     * Check if username exists for another user
     */
    private function usernameExistsExcept($identifiant, $user_id) {
        $sql = "SELECT id_utilisateur FROM utilisateurs WHERE identifiant = ? AND id_utilisateur != ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $identifiant, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
        
        return $exists;
    }
    
    /**
     * Get user by ID
     */
    private function getUserById($user_id) {
        $sql = "SELECT id_utilisateur, prenom, nom, identifiant, role, actif 
                FROM utilisateurs WHERE id_utilisateur = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        return $user;
    }
}