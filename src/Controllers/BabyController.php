<?php
namespace App\Controllers;

use App\Models\Baby;
use App\Models\PhysicalExam;
use App\Models\ScreeningTest;

class BabyController {
    private $db;
    private $babyModel;
    private $examModel;
    private $testModel;
    
    public function __construct($db) {
        $this->db = $db;
        $this->babyModel = new Baby($db);
        $this->examModel = new PhysicalExam($db);
        $this->testModel = new ScreeningTest($db);
    }
    
    /**
     * Display search page
     */
    public function showSearchForm() {
        $search_query = "";
        $results = [];
        
        require_once __DIR__ . '/../Views/babies/search.php';
    }
    
    /**
     * Search for babies by ID or name
     */
    public function search() {
        $search_query = trim($_POST["search_id"] ?? '');
        $results = [];
        
        if (!empty($search_query)) {
            // Check if it's a 9-digit ID
            if (preg_match('/^\d{9}$/', $search_query)) {
                $results = $this->babyModel->searchByParentId($search_query);
            } else {
                // Search by name
                $results = $this->babyModel->searchByName($search_query);
            }
        }
        
        // Display results
        require_once __DIR__ . '/../Views/babies/search.php';
    }
    
    /**
     * Display registration form
     */
    public function showRegistrationForm() {
        // Generate unique IDs for new registration
        $id_enfant = $this->babyModel->generateUniqueId('num_id_enfant');
        $id_pere = $this->babyModel->generateUniqueId('num_id_pere');
        $id_mere = $this->babyModel->generateUniqueId('num_id_mere');
        
        $data = null;
        $edit_id = $_GET['edit_id'] ?? null;
        
        // If edit mode, fetch existing data
        if ($edit_id) {
            $data = $this->babyModel->find($edit_id);
            if ($data) {
                $id_enfant = $data['num_id_enfant'];
                $id_pere = $data['num_id_pere'];
                $id_mere = $data['num_id_mere'];
            }
        }
        
        require_once __DIR__ . '/../Views/babies/register.php';
    }
    
    /**
     * Process baby registration
     */
    public function register() {
        // Start transaction
        $this->db->begin_transaction();
        
        try {
            // Validate CSRF token
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                throw new \Exception("Invalid CSRF token");
            }
            
            // Prepare baby data
            $babyData = [
                'num_id_enfant' => $_POST['num_id_enfant'],
                'prenom_enfant' => trim($_POST['prenom_enfant']),
                'deuxieme_prenom_enfant' => trim($_POST['deuxieme_prenom_enfant'] ?? ''),
                'nom_famille_enfant' => trim($_POST['nom_famille_enfant']),
                'date_naissance_heure' => date("Y-m-d H:i:s"),
                'enregistre_par_id' => $_SESSION['id'],
                'num_id_pere' => $_POST['num_id_pere'],
                'prenom_pere' => trim($_POST['prenom_pere']),
                'nom_pere' => trim($_POST['nom_pere']),
                'tel_mobile_pere' => trim($_POST['tel_mobile_pere'] ?? ''),
                'tel_fixe_pere' => trim($_POST['tel_fixe_pere'] ?? ''),
                'adresse_pere_rue' => trim($_POST['adresse_pere_rue']),
                'adresse_pere_num' => trim($_POST['adresse_pere_num']),
                'adresse_pere_commune' => trim($_POST['adresse_pere_commune']),
                'adresse_pere_province' => trim($_POST['adresse_pere_province']),
                'profession_pere' => trim($_POST['profession_pere'] ?? ''),
                'num_id_mere' => $_POST['num_id_mere'],
                'prenom_mere' => trim($_POST['prenom_mere']),
                'nom_mere' => trim($_POST['nom_mere']),
                'tel_mobile_mere' => trim($_POST['tel_mobile_mere'] ?? ''),
                'tel_fixe_mere' => trim($_POST['tel_fixe_mere'] ?? ''),
                'adresse_mere_rue' => trim($_POST['adresse_mere_rue']),
                'adresse_mere_num' => trim($_POST['adresse_mere_num']),
                'adresse_mere_commune' => trim($_POST['adresse_mere_commune']),
                'adresse_mere_province' => trim($_POST['adresse_mere_province']),
                'profession_mere' => trim($_POST['profession_mere'] ?? '')
            ];
            
            // Create baby record
            $baby = $this->babyModel->create($babyData);
            if (!$baby) {
                throw new \Exception("Failed to create baby record");
            }
            
            $id_nouveau_ne = $baby['id_nouveau_ne'];
            
            // Insert physical examination
            $examData = [
                'id_nouveau_ne' => $id_nouveau_ne,
                'apgar_rythme_cardiaque' => (int)($_POST['apgar_rythme_cardiaque'] ?? 0),
                'apgar_respiration' => (int)($_POST['apgar_respiration'] ?? 0),
                'apgar_tonus_musculaire' => (int)($_POST['apgar_tonus_musculaire'] ?? 0),
                'apgar_reflexes' => (int)($_POST['apgar_reflexes'] ?? 0),
                'apgar_couleur_peau' => (int)($_POST['apgar_couleur_peau'] ?? 0),
                'poids_g' => (float)($_POST['poids_g'] ?? 0),
                'taille_cm' => (float)($_POST['taille_cm'] ?? 0),
                'perimetre_cranien_cm' => (float)($_POST['perimetre_cranien_cm'] ?? 0),
                'coeur_poumons_ok' => $_POST['coeur_poumons_ok'] ?? null,
                'coeur_poumons_details' => trim($_POST['coeur_poumons_details'] ?? ''),
                'abdomen_organes_colonne_ok' => $_POST['abdomen_colonne_ok'] ?? null,
                'abdomen_organes_colonne_details' => trim($_POST['abdomen_colonne_details'] ?? ''),
                'dysplasie_hanches_resultat' => $_POST['dysplasie_hanches_resultat'] ?? 'non_fait',
                'bilirubine_resultat' => trim($_POST['bilirubine_resultat'] ?? ''),
                'bilirubine_methode' => $_POST['bilirubine_methode'] ?? null,
                'groupe_sanguin_bebe' => $_POST['groupe_sanguin_bebe'] ?? null,
                'test_coombs_resultat' => $_POST['test_coombs_resultat'] ?? 'non_necessaire',
                'commentaires_medecin_inf' => trim($_POST['commentaire_med_inf'] ?? '')
            ];
            
            $exam = $this->examModel->create($examData);
            if (!$exam) {
                throw new \Exception("Failed to create physical exam record");
            }
            
            // Insert screening tests
            $testResult = $this->testModel->createStandardTests($id_nouveau_ne, $_POST);
            if (!$testResult) {
                throw new \Exception("Failed to create screening tests");
            }
            
            // Commit transaction
            $this->db->commit();
            
            // Store ID for confirmation page
            $_SESSION['temp_nouveau_ne_id'] = $id_nouveau_ne;
            $_SESSION['success_message'] = "Enregistrement réussi!";
            
            // Redirect to details
            header("Location: " . BASE_PATH . "babies/details/" . $id_nouveau_ne);
            exit;
            
        } catch (\Exception $e) {
            // Rollback on error
            $this->db->rollback();
            error_log("Registration error: " . $e->getMessage());
            
            $_SESSION['error_message'] = "Échec de l'enregistrement: " . $e->getMessage();
            header("Location: " . BASE_PATH . "babies/register");
            exit;
        }
    }
    
    /**
     * Show baby details
     */
    public function showDetails($id) {
        // Determine if this is confirmation mode or view mode
        $mode = 'vue';
        if (isset($_SESSION['temp_nouveau_ne_id']) && $_SESSION['temp_nouveau_ne_id'] == $id) {
            $mode = 'confirmation';
        }
        
        // Fetch baby data with exam info
        $data = $this->babyModel->getFullDetails($id);
        
        if (!$data) {
            $_SESSION['error_message'] = "Nouveau-né non trouvé.";
            header("Location: " . BASE_PATH . "babies/search");
            exit;
        }
        
        // Get screening tests
        $tests = $this->testModel->getByBabyId($data['id_nouveau_ne']);
        
        // Group tests by category
        $testsByCategory = [];
        foreach ($tests as $test) {
            $testsByCategory[$test['categorie']][] = $test;
        }
        
        // Calculate Apgar score
        $apgarScore = $this->examModel->calculateApgarScore($data);
        $apgarCategory = $this->examModel->getApgarCategory($apgarScore);
        
        require_once __DIR__ . '/../Views/babies/details.php';
    }
    
    /**
     * Confirm registration and clear temporary session data
     */
    public function confirmRegistration($id) {
        if (isset($_SESSION['temp_nouveau_ne_id']) && $_SESSION['temp_nouveau_ne_id'] == $id) {
            unset($_SESSION['temp_nouveau_ne_id']);
            $_SESSION['success_message'] = "Enregistrement confirmé avec succès!";
        }
        
        $this->showDetails($id);
    }
}