<?php
namespace App\Controllers;

class AuthController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
        error_log("AuthController: Instance created");
    }
    
    /**
     * Display login page
     */
    public function showLoginForm() {
        error_log("AuthController: showLoginForm called");
        
        $errors = $_SESSION['login_errors'] ?? [];
        $old_username = $_SESSION['old_username'] ?? '';
        
        // Clear session data
        unset($_SESSION['login_errors'], $_SESSION['old_username']);
        
        error_log("AuthController: Loading login view");
        
        $viewPath = __DIR__ . '/../Views/auth/login.php';
        
        if (!file_exists($viewPath)) {
            error_log("AuthController: Login view not found at: " . $viewPath);
            die("Login view not found at: " . htmlspecialchars($viewPath));
        }
        
        require_once $viewPath;
        error_log("AuthController: Login view loaded");
    }
    
    /**
     * Process login request
     */
    public function login() {
        error_log("AuthController: login method called");
        
        $username = trim($_POST["identifiant"] ?? '');
        $password = trim($_POST["mot_de_passe"] ?? '');
        
        error_log("AuthController: Login attempt for user: " . $username);
        
        $errors = [];
        
        // Validation
        if (empty($username)) {
            $errors['username'] = "Veuillez entrer l'identifiant.";
        }
        
        if (empty($password)) {
            $errors['password'] = "Veuillez entrer le mot de passe.";
        }
        
        if (!empty($errors)) {
            $_SESSION['login_errors'] = $errors;
            $_SESSION['old_username'] = $username;
            header("location: " . BASE_PATH . "auth/login");
            exit;
        }
        
        // Authenticate user
        $sql = "SELECT id_utilisateur, prenom, identifiant, mot_de_passe, role, actif 
                FROM utilisateurs WHERE identifiant = ?";
        
        if ($stmt = $this->db->prepare($sql)) {
            $stmt->bind_param("s", $username);
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($id, $prenom, $username_db, $hashed_password, $role, $actif);
                    
                    if ($stmt->fetch()) {
                        // Check if account is active
                        if ($actif != 1) {
                            $errors['login'] = "Ce compte a été désactivé.";
                            $stmt->close();
                            $_SESSION['login_errors'] = $errors;
                            header("location: " . BASE_PATH . "auth/login");
                            exit;
                        }
                        
                        // Verify password
                        if (password_verify($password, $hashed_password)) {
                            error_log("AuthController: Login successful for user: " . $username);
                            
                            // Password correct, start session
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["identifiant"] = $username_db;
                            $_SESSION["prenom"] = $prenom;
                            $_SESSION["role"] = $role;
                            
                            // Regenerate session ID for security
                            session_regenerate_id(true);
                            
                            // Redirect all users to the search page upon login
                            $redirect = BASE_PATH . 'babies/search';
                            
                            error_log("AuthController: Redirecting to: " . $redirect);
                            header("location: " . $redirect);
                            exit;
                        } else {
                            error_log("AuthController: Invalid password for user: " . $username);
                            $errors['login'] = "Identifiant ou mot de passe invalide.";
                        }
                    }
                } else {
                    error_log("AuthController: User not found: " . $username);
                    $errors['login'] = "Identifiant ou mot de passe invalide.";
                }
            } else {
                error_log("AuthController: Query execution failed");
                $errors['login'] = "Une erreur s'est produite. Veuillez réessayer.";
            }
            
            $stmt->close();
        } else {
            error_log("AuthController: Query preparation failed");
            $errors['login'] = "Identifiant ou mot de passe invalide.";
        }
        
        // Store errors and redirect back
        $_SESSION['login_errors'] = $errors;
        $_SESSION['old_username'] = $username;
        
        header("location: " . BASE_PATH . "auth/login");
        exit;
    }
    
    /**
     * Logout user
     */
    public function logout() {
        error_log("AuthController: logout called");
        
        // Destroy session
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
        
        // Redirect to login
        header("location: " . BASE_PATH . "auth/login");
        exit;
    }
}