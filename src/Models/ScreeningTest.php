<?php
namespace App\Models;

class ScreeningTest extends Model {
    protected $table = 'tests_depistage';
    protected $primaryKey = 'id_test';
    
    protected $fillable = [
        'id_nouveau_ne',
        'categorie',
        'nom_test',
        'statut',
        'details_resultat',
        'date_test'
    ];
    
    // Test categories
    const CATEGORY_BLOOD = 'sanguin';
    const CATEGORY_HEARING = 'auditif';
    const CATEGORY_EYES = 'yeux';
    const CATEGORY_CARDIAC = 'cardiaque';
    const CATEGORY_INFECTIOUS = 'infectieux';
    const CATEGORY_PREVENTION = 'prevention';
    
    // Test statuses
    const STATUS_POSITIVE = 'positif';
    const STATUS_NEGATIVE = 'negatif';
    const STATUS_PASSED = 'reussi';
    const STATUS_FAILED = 'echoue';
    const STATUS_NOT_DONE = 'non_fait';
    const STATUS_ADMINISTERED = 'administre';
    const STATUS_NOT_ADMINISTERED = 'non_administre';
    
    /**
     * Get all tests for a baby
     */
    public function getByBabyId($babyId) {
        return $this->where(['id_nouveau_ne' => $babyId], 'categorie', 'ASC');
    }
    
    /**
     * Get tests by category for a baby
     */
    public function getByCategory($babyId, $category) {
        return $this->where([
            'id_nouveau_ne' => $babyId,
            'categorie' => $category
        ]);
    }
    
    /**
     * Add multiple tests
     */
    public function addTests($babyId, $tests) {
        $success = true;
        
        foreach ($tests as $test) {
            $test['id_nouveau_ne'] = $babyId;
            if (!isset($test['date_test'])) {
                $test['date_test'] = date('Y-m-d H:i:s');
            }
            
            if (!$this->create($test)) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Get positive/abnormal test results
     */
    public function getAbnormalResults() {
        $sql = "SELECT st.*, nn.prenom_enfant, nn.nom_famille_enfant, nn.num_id_enfant
                FROM {$this->table} st
                JOIN nouveau_nes nn ON st.id_nouveau_ne = nn.id_nouveau_ne
                WHERE st.statut IN ('positif', 'positif_fait', 'echoue', 'anormal')
                ORDER BY st.date_test DESC";
        
        return $this->query($sql);
    }
    
    /**
     * Get tests by status
     */
    public function getByStatus($status, $category = null) {
        $conditions = ['statut' => $status];
        
        if ($category) {
            $conditions['categorie'] = $category;
        }
        
        return $this->where($conditions);
    }
    
    /**
     * Get blood screening tests
     */
    public function getBloodTests($babyId) {
        return $this->getByCategory($babyId, self::CATEGORY_BLOOD);
    }
    
    /**
     * Get hearing tests
     */
    public function getHearingTests($babyId) {
        return $this->getByCategory($babyId, self::CATEGORY_HEARING);
    }
    
    /**
     * Get test statistics by category
     */
    public function getTestStatsByCategory($startDate = null, $endDate = null) {
        $sql = "SELECT 
                    st.categorie,
                    st.statut,
                    COUNT(*) as count
                FROM {$this->table} st
                JOIN nouveau_nes nn ON st.id_nouveau_ne = nn.id_nouveau_ne";
        
        if ($startDate && $endDate) {
            $sql .= " WHERE DATE(nn.date_naissance_heure) BETWEEN ? AND ?";
        }
        
        $sql .= " GROUP BY st.categorie, st.statut
                  ORDER BY st.categorie, st.statut";
        
        if ($startDate && $endDate) {
            return $this->query($sql, [$startDate, $endDate]);
        }
        
        return $this->query($sql);
    }
    
    /**
     * Get completion rate for screening tests
     */
    public function getCompletionRate($category = null) {
        $sql = "SELECT 
                    COUNT(*) as total_tests,
                    SUM(CASE WHEN statut NOT IN ('non_fait', 'non_fait_non_necessaire') THEN 1 ELSE 0 END) as completed_tests
                FROM {$this->table}";
        
        if ($category) {
            $sql .= " WHERE categorie = ?";
            $result = $this->query($sql, [$category])[0] ?? null;
        } else {
            $result = $this->query($sql)[0] ?? null;
        }
        
        if ($result && $result['total_tests'] > 0) {
            $result['completion_rate'] = round(($result['completed_tests'] / $result['total_tests']) * 100, 2);
        } else {
            $result['completion_rate'] = 0;
        }
        
        return $result;
    }
    
    /**
     * Get babies needing follow-up (positive/abnormal tests)
     */
    public function getBabiesNeedingFollowup() {
        $sql = "SELECT DISTINCT nn.id_nouveau_ne, nn.num_id_enfant, nn.prenom_enfant, nn.nom_famille_enfant,
                       nn.date_naissance_heure, COUNT(st.id_test) as abnormal_test_count
                FROM nouveau_nes nn
                JOIN {$this->table} st ON nn.id_nouveau_ne = st.id_nouveau_ne
                WHERE st.statut IN ('positif', 'positif_fait', 'echoue', 'anormal')
                GROUP BY nn.id_nouveau_ne
                ORDER BY abnormal_test_count DESC, nn.date_naissance_heure DESC";
        
        return $this->query($sql);
    }
    
    /**
     * Get test coverage report
     */
    public function getTestCoverageReport($startDate = null, $endDate = null) {
        $sql = "SELECT 
                    st.nom_test,
                    st.categorie,
                    COUNT(*) as total_performed,
                    SUM(CASE WHEN st.statut IN ('positif', 'positif_fait', 'echoue', 'anormal') THEN 1 ELSE 0 END) as abnormal_count,
                    SUM(CASE WHEN st.statut = 'non_fait' THEN 1 ELSE 0 END) as not_done_count
                FROM {$this->table} st
                JOIN nouveau_nes nn ON st.id_nouveau_ne = nn.id_nouveau_ne";
        
        if ($startDate && $endDate) {
            $sql .= " WHERE DATE(nn.date_naissance_heure) BETWEEN ? AND ?";
        }
        
        $sql .= " GROUP BY st.nom_test, st.categorie
                  ORDER BY st.categorie, st.nom_test";
        
        if ($startDate && $endDate) {
            return $this->query($sql, [$startDate, $endDate]);
        }
        
        return $this->query($sql);
    }
    
    /**
     * Batch create standard screening tests for a baby
     */
    public function createStandardTests($babyId, $testData) {
        $tests = [];
        
        // Blood tests
        $bloodTests = [
            'PKU', 'Hypothyroïdie congénitale', 'HCS', 'Galactosémie',
            'Déficit en biotinidase', 'MSUD', 'Troubles de l\'oxydation des acides gras',
            'Troubles du métabolisme des acides aminés', 'Troubles du métabolisme des acides organiques',
            'Drépanocytose', 'Thalassémie', 'Mucoviscidose'
        ];
        
        foreach ($bloodTests as $testName) {
            $key = 'depistage_sanguin_' . str_replace([' ', '\''], '_', $testName);
            $tests[] = [
                'categorie' => self::CATEGORY_BLOOD,
                'nom_test' => $testName,
                'statut' => $testData[$key] ?? self::STATUS_NOT_DONE
            ];
        }
        
        // Hearing tests
        $tests[] = [
            'categorie' => self::CATEGORY_HEARING,
            'nom_test' => 'OAE',
            'statut' => $testData['depistage_OAE'] ?? self::STATUS_NOT_DONE
        ];
        $tests[] = [
            'categorie' => self::CATEGORY_HEARING,
            'nom_test' => 'ABR',
            'statut' => $testData['depistage_ABR'] ?? self::STATUS_NOT_DONE
        ];
        
        // Eye exam
        $tests[] = [
            'categorie' => self::CATEGORY_EYES,
            'nom_test' => 'Reflexe Rouge',
            'statut' => $testData['examen_yeux_reflexe_rouge'] ?? self::STATUS_NOT_DONE
        ];
        
        // Infectious diseases
        $infectiousTests = ['VIH', 'Hépatite B', 'Syphilis', 'Streptocoque du groupe B', 'CMV'];
        foreach ($infectiousTests as $testName) {
            $key = 'depistage_infectieux_' . str_replace(' ', '_', $testName);
            $tests[] = [
                'categorie' => self::CATEGORY_INFECTIOUS,
                'nom_test' => $testName,
                'statut' => $testData[$key] ?? 'non_fait_non_necessaire'
            ];
        }
        
        // Prevention measures
        $preventionTests = [
            'Vaccin contre l\'hépatite B' => 'vaccin_hepatite_B',
            'Injection de vitamine K' => 'injection_vitamine_K',
            'Pommade oculaire à l\'érythromycine' => 'pommade_erythromycine'
        ];
        
        foreach ($preventionTests as $testName => $key) {
            $tests[] = [
                'categorie' => self::CATEGORY_PREVENTION,
                'nom_test' => $testName,
                'statut' => isset($testData[$key]) ? self::STATUS_ADMINISTERED : self::STATUS_NOT_ADMINISTERED
            ];
        }
        
        return $this->addTests($babyId, $tests);
    }
}