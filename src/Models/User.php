<?php
namespace App\Models;

class User extends Model {
    protected $table = 'utilisateurs';
    protected $primaryKey = 'id_utilisateur';
    
    protected $fillable = [
        'prenom',
        'nom',
        'identifiant',
        'mot_de_passe',
        'role',
        'actif'
    ];
    
    protected $hidden = [
        'mot_de_passe'
    ];
    
    /**
     * Find user by username/identifiant
     */
    public function findByUsername($identifiant) {
        return $this->findBy('identifiant', $identifiant);
    }
    
    /**
     * Find user with password (for authentication)
     */
    public function findByUsernameWithPassword($identifiant) {
        $sql = "SELECT * FROM {$this->table} WHERE identifiant = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $identifiant);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        return $data; // Don't hide password for authentication
    }
    
    /**
     * Create new user with hashed password
     */
    public function createUser($data) {
        // Hash password if provided
        if (isset($data['mot_de_passe'])) {
            $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_DEFAULT);
        }
        
        // Set default active status
        if (!isset($data['actif'])) {
            $data['actif'] = 1;
        }
        
        return $this->create($data);
    }
    
    /**
     * Update user with optional password change
     */
    public function updateUser($id, $data) {
        // Hash password if being updated
        if (isset($data['mot_de_passe']) && !empty($data['mot_de_passe'])) {
            $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_DEFAULT);
        } else {
            // Remove empty password field
            unset($data['mot_de_passe']);
        }
        
        return $this->update($id, $data);
    }
    
    /**
     * Verify user password
     */
    public function verifyPassword($identifiant, $password) {
        $user = $this->findByUsernameWithPassword($identifiant);
        
        if (!$user) {
            return false;
        }
        
        if (!password_verify($password, $user['mot_de_passe'])) {
            return false;
        }
        
        // Return user data without password
        return $this->hideFields($user);
    }
    
    /**
     * Check if username exists
     */
    public function usernameExists($identifiant, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT {$this->primaryKey} FROM {$this->table} 
                    WHERE identifiant = ? AND {$this->primaryKey} != ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("si", $identifiant, $excludeId);
        } else {
            $sql = "SELECT {$this->primaryKey} FROM {$this->table} WHERE identifiant = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("s", $identifiant);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
        
        return $exists;
    }
    
    /**
     * Activate user
     */
    public function activate($id) {
        return $this->update($id, ['actif' => 1]);
    }
    
    /**
     * Deactivate user
     */
    public function deactivate($id) {
        return $this->update($id, ['actif' => 0]);
    }
    
    /**
     * Get all active users
     */
    public function getActive() {
        return $this->where(['actif' => 1], 'prenom', 'ASC');
    }
    
    /**
     * Get users by role
     */
    public function getByRole($role) {
        return $this->where(['role' => $role], 'prenom', 'ASC');
    }
    
    /**
     * Get all admins
     */
    public function getAdmins() {
        return $this->getByRole('admin');
    }
    
    /**
     * Get user statistics
     */
    public function getStats() {
        $sql = "SELECT 
                    role,
                    COUNT(*) as total,
                    SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) as active
                FROM {$this->table}
                GROUP BY role";
        
        return $this->query($sql);
    }
}