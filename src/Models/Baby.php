<?php
namespace App\Models;

class Baby extends Model {
    protected $table = 'nouveau_nes';
    protected $primaryKey = 'id_nouveau_ne';
    
    protected $fillable = [
        'num_id_enfant',
        'prenom_enfant',
        'deuxieme_prenom_enfant',
        'nom_famille_enfant',
        'date_naissance_heure',
        'enregistre_par_id',
        'num_id_pere',
        'prenom_pere',
        'nom_pere',
        'tel_mobile_pere',
        'tel_fixe_pere',
        'adresse_pere_rue',
        'adresse_pere_num',
        'adresse_pere_commune',
        'adresse_pere_province',
        'profession_pere',
        'num_id_mere',
        'prenom_mere',
        'nom_mere',
        'tel_mobile_mere',
        'tel_fixe_mere',
        'adresse_mere_rue',
        'adresse_mere_num',
        'adresse_mere_commune',
        'adresse_mere_province',
        'profession_mere'
    ];
    
    /**
     * Generate unique ID for baby, father, or mother
     */
    public function generateUniqueId($column = 'num_id_enfant') {
        do {
            $id = str_pad(mt_rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);
            $exists = $this->findBy($column, $id);
        } while ($exists);
        
        return $id;
    }
    
    /**
     * Find baby by unique ID (string)
     */
    public function findByUniqueId($uniqueId) {
        return $this->findBy('num_id_enfant', $uniqueId);
    }
    
    /**
     * Search babies by parent ID (father or mother)
     */
    public function searchByParentId($parentId) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE num_id_enfant = ? OR num_id_pere = ? OR num_id_mere = ?
                ORDER BY date_naissance_heure DESC";
        
        return $this->query($sql, [$parentId, $parentId, $parentId]);
    }
    
    /**
     * Search babies by name
     */
    public function searchByName($name) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE prenom_enfant LIKE ? 
                   OR nom_famille_enfant LIKE ?
                   OR CONCAT(prenom_enfant, ' ', nom_famille_enfant) LIKE ?
                ORDER BY date_naissance_heure DESC";
        
        $searchTerm = "%{$name}%";
        return $this->query($sql, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    /**
     * Get baby with full details (including physical exam and tests)
     */
    public function getFullDetails($id) {
        $sql = "SELECT nn.*, ep.*, u.prenom as enregistre_par_prenom, u.nom as enregistre_par_nom
                FROM {$this->table} nn
                LEFT JOIN examen_physique ep ON nn.id_nouveau_ne = ep.id_nouveau_ne
                LEFT JOIN utilisateurs u ON nn.enregistre_par_id = u.id_utilisateur
                WHERE nn.id_nouveau_ne = ? OR nn.num_id_enfant = ?";
        
        $result = $this->query($sql, [$id, $id]);
        return $result ? $result[0] : null;
    }
    
    /**
     * Get recent babies
     */
    public function getRecent($limit = 10) {
        $sql = "SELECT * FROM {$this->table} 
                ORDER BY date_naissance_heure DESC 
                LIMIT ?";
        
        return $this->query($sql, [$limit]);
    }
    
    /**
     * Get babies registered by specific user
     */
    public function getByRegistrar($userId) {
        return $this->where(['enregistre_par_id' => $userId], 'date_naissance_heure', 'DESC');
    }
    
    /**
     * Get babies born on specific date
     */
    public function getBornOnDate($date) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE DATE(date_naissance_heure) = ?
                ORDER BY date_naissance_heure DESC";
        
        return $this->query($sql, [$date]);
    }
    
    /**
     * Get babies born between dates
     */
    public function getBornBetween($startDate, $endDate) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE DATE(date_naissance_heure) BETWEEN ? AND ?
                ORDER BY date_naissance_heure DESC";
        
        return $this->query($sql, [$startDate, $endDate]);
    }
    
    /**
     * Get birth statistics
     */
    public function getBirthStats($startDate = null, $endDate = null) {
        $sql = "SELECT 
                    COUNT(*) as total_births,
                    COUNT(DISTINCT num_id_pere) as unique_fathers,
                    COUNT(DISTINCT num_id_mere) as unique_mothers,
                    DATE(date_naissance_heure) as birth_date
                FROM {$this->table}";
        
        if ($startDate && $endDate) {
            $sql .= " WHERE DATE(date_naissance_heure) BETWEEN ? AND ?";
            $sql .= " GROUP BY DATE(date_naissance_heure)";
            return $this->query($sql, [$startDate, $endDate]);
        } else {
            return $this->query($sql);
        }
    }
    
    /**
     * Get monthly birth count
     */
    public function getMonthlyBirthCount($year = null) {
        if (!$year) {
            $year = date('Y');
        }
        
        $sql = "SELECT 
                    MONTH(date_naissance_heure) as month,
                    COUNT(*) as count
                FROM {$this->table}
                WHERE YEAR(date_naissance_heure) = ?
                GROUP BY MONTH(date_naissance_heure)
                ORDER BY month";
        
        return $this->query($sql, [$year]);
    }
    
    /**
     * Create baby with transaction support
     */
    public function createBaby($data) {
        // Generate unique IDs if not provided
        if (!isset($data['num_id_enfant'])) {
            $data['num_id_enfant'] = $this->generateUniqueId('num_id_enfant');
        }
        if (!isset($data['num_id_pere'])) {
            $data['num_id_pere'] = $this->generateUniqueId('num_id_pere');
        }
        if (!isset($data['num_id_mere'])) {
            $data['num_id_mere'] = $this->generateUniqueId('num_id_mere');
        }
        
        // Set current timestamp if not provided
        if (!isset($data['date_naissance_heure'])) {
            $data['date_naissance_heure'] = date('Y-m-d H:i:s');
        }
        
        // Set registered by current user
        if (!isset($data['enregistre_par_id']) && isset($_SESSION['id'])) {
            $data['enregistre_par_id'] = $_SESSION['id'];
        }
        
        return $this->create($data);
    }
}