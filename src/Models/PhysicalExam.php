<?php
namespace App\Models;

class PhysicalExam extends Model {
    protected $table = 'examen_physique';
    protected $primaryKey = 'id_examen';
    
    protected $fillable = [
        'id_nouveau_ne',
        'apgar_rythme_cardiaque',
        'apgar_respiration',
        'apgar_tonus_musculaire',
        'apgar_reflexes',
        'apgar_couleur_peau',
        'poids_g',
        'taille_cm',
        'perimetre_cranien_cm',
        'coeur_poumons_ok',
        'coeur_poumons_details',
        'abdomen_organes_colonne_ok',
        'abdomen_organes_colonne_details',
        'dysplasie_hanches_resultat',
        'bilirubine_resultat',
        'bilirubine_methode',
        'groupe_sanguin_bebe',
        'test_coombs_resultat',
        'commentaires_medecin_inf'
    ];
    
    /**
     * Get physical exam by baby ID
     */
    public function getByBabyId($babyId) {
        return $this->findBy('id_nouveau_ne', $babyId);
    }
    
    /**
     * Calculate total Apgar score
     */
    public function calculateApgarScore($examData) {
        return (int)$examData['apgar_rythme_cardiaque'] +
               (int)$examData['apgar_respiration'] +
               (int)$examData['apgar_tonus_musculaire'] +
               (int)$examData['apgar_reflexes'] +
               (int)$examData['apgar_couleur_peau'];
    }
    
    /**
     * Get Apgar score category
     */
    public function getApgarCategory($score) {
        if ($score >= 7) {
            return 'Normal';
        } elseif ($score >= 4) {
            return 'Modérément anormal';
        } else {
            return 'Très anormal';
        }
    }
    
    /**
     * Get exams with abnormal findings
     */
    public function getAbnormalExams() {
        $sql = "SELECT ep.*, nn.prenom_enfant, nn.nom_famille_enfant, nn.num_id_enfant
                FROM {$this->table} ep
                JOIN nouveau_nes nn ON ep.id_nouveau_ne = nn.id_nouveau_ne
                WHERE (ep.apgar_rythme_cardiaque + ep.apgar_respiration + ep.apgar_tonus_musculaire + 
                       ep.apgar_reflexes + ep.apgar_couleur_peau) < 7
                   OR ep.coeur_poumons_ok = 0
                   OR ep.abdomen_organes_colonne_ok = 0
                   OR ep.dysplasie_hanches_resultat = 'anormal'
                ORDER BY nn.date_naissance_heure DESC";
        
        return $this->query($sql);
    }
    
    /**
     * Get average measurements
     */
    public function getAverageMeasurements($startDate = null, $endDate = null) {
        $sql = "SELECT 
                    AVG(poids_g) as avg_weight,
                    AVG(taille_cm) as avg_height,
                    AVG(perimetre_cranien_cm) as avg_head_circumference,
                    MIN(poids_g) as min_weight,
                    MAX(poids_g) as max_weight,
                    COUNT(*) as total_exams
                FROM {$this->table} ep
                JOIN nouveau_nes nn ON ep.id_nouveau_ne = nn.id_nouveau_ne";
        
        if ($startDate && $endDate) {
            $sql .= " WHERE DATE(nn.date_naissance_heure) BETWEEN ? AND ?";
            return $this->query($sql, [$startDate, $endDate])[0] ?? null;
        }
        
        return $this->query($sql)[0] ?? null;
    }
    
    /**
     * Get low birth weight babies (< 2500g)
     */
    public function getLowBirthWeightBabies() {
        $sql = "SELECT ep.*, nn.prenom_enfant, nn.nom_famille_enfant, nn.num_id_enfant
                FROM {$this->table} ep
                JOIN nouveau_nes nn ON ep.id_nouveau_ne = nn.id_nouveau_ne
                WHERE ep.poids_g < 2500
                ORDER BY ep.poids_g ASC";
        
        return $this->query($sql);
    }
    
    /**
     * Get blood group distribution
     */
    public function getBloodGroupDistribution() {
        $sql = "SELECT 
                    groupe_sanguin_bebe,
                    COUNT(*) as count
                FROM {$this->table}
                WHERE groupe_sanguin_bebe IS NOT NULL
                GROUP BY groupe_sanguin_bebe
                ORDER BY count DESC";
        
        return $this->query($sql);
    }
    
    /**
     * Create or update physical exam
     */
    public function createOrUpdate($babyId, $data) {
        $existing = $this->getByBabyId($babyId);
        
        if ($existing) {
            return $this->update($existing['id_examen'], $data);
        } else {
            $data['id_nouveau_ne'] = $babyId;
            return $this->create($data);
        }
    }
    
    /**
     * Validate measurements
     */
    public function validateMeasurements($data) {
        $errors = [];
        
        // Weight validation (500g - 6000g)
        if (isset($data['poids_g'])) {
            if ($data['poids_g'] < 500 || $data['poids_g'] > 6000) {
                $errors['poids_g'] = "Le poids doit être entre 500g et 6000g";
            }
        }
        
        // Height validation (25cm - 60cm)
        if (isset($data['taille_cm'])) {
            if ($data['taille_cm'] < 25 || $data['taille_cm'] > 60) {
                $errors['taille_cm'] = "La taille doit être entre 25cm et 60cm";
            }
        }
        
        // Head circumference validation (20cm - 45cm)
        if (isset($data['perimetre_cranien_cm'])) {
            if ($data['perimetre_cranien_cm'] < 20 || $data['perimetre_cranien_cm'] > 45) {
                $errors['perimetre_cranien_cm'] = "Le périmètre crânien doit être entre 20cm et 45cm";
            }
        }
        
        // Apgar scores validation (0-2)
        $apgarFields = ['apgar_rythme_cardiaque', 'apgar_respiration', 'apgar_tonus_musculaire', 
                        'apgar_reflexes', 'apgar_couleur_peau'];
        
        foreach ($apgarFields as $field) {
            if (isset($data[$field])) {
                if ($data[$field] < 0 || $data[$field] > 2) {
                    $errors[$field] = "Le score Apgar doit être entre 0 et 2";
                }
            }
        }
        
        return $errors;
    }
}