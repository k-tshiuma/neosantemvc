<?php
require_once __DIR__ . '/../src/Config/database.php';
include '../includes/header.php';
// Pour check_login() et les variables globales
check_login('../default.php');

// 1. Initialisation
$success = true;
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Démarre la transaction MySQL pour garantir l'intégrité des données
    $conn->begin_transaction(); 
    
    try {
        // ====================================================
        // A. RÉCUPÉRATION ET INSERTION DANS nouveau_nes (SECTION 1)
        // ====================================================

        // Récupération des données d'identification
        $num_id_enfant = $_POST['num_id_enfant']; 
        $prenom_enfant = $_POST['prenom_enfant']; 
        $deuxieme_prenom_enfant = $_POST['deuxieme_prenom_enfant'];
        $nom_famille_enfant = $_POST['nom_famille_enfant'];
        $date_naissance_heure = date("Y-m-d H:i:s"); // Date et heure de l'enregistrement
        $enregistre_par_id = $_SESSION['id'];

        // Données Père
        $num_id_pere = $_POST['num_id_pere'];
        $prenom_pere = $_POST['prenom_pere'];
        $nom_pere = $_POST['nom_pere'];
        $tel_mobile_pere = $_POST['tel_mobile_pere'];
        $tel_fixe_pere = $_POST['tel_fixe_pere'];
        $adresse_pere_rue = $_POST['adresse_pere_rue'];
        $adresse_pere_num = $_POST['adresse_pere_num'];
        $adresse_pere_commune = $_POST['adresse_pere_commune'];
        $adresse_pere_province = $_POST['adresse_pere_province'];
        $profession_pere = $_POST['profession_pere'];

        // Données Mère
        $num_id_mere = $_POST['num_id_mere'];
        $prenom_mere = $_POST['prenom_mere'];
        $nom_mere = $_POST['nom_mere'];
        $tel_mobile_mere = $_POST['tel_mobile_mere'];
        $tel_fixe_mere = $_POST['tel_fixe_mere'];
        $adresse_mere_rue = $_POST['adresse_mere_rue'];
        $adresse_mere_num = $_POST['adresse_mere_num'];
        $adresse_mere_commune = $_POST['adresse_mere_commune'];
        $adresse_mere_province = $_POST['adresse_mere_province'];
        $profession_mere = $_POST['profession_mere'];
        
        // Requête d'insertion dans `nouveau_nes`
        $sql_ne = "INSERT INTO nouveau_nes (
                    num_id_enfant, prenom_enfant, deuxieme_prenom_enfant, nom_famille_enfant, date_naissance_heure, enregistre_par_id, 
                    num_id_pere, prenom_pere, nom_pere, tel_mobile_pere, tel_fixe_pere, adresse_pere_rue, adresse_pere_num, adresse_pere_commune, adresse_pere_province, profession_pere, 
                    num_id_mere, prenom_mere, nom_mere, tel_mobile_mere, tel_fixe_mere, adresse_mere_rue, adresse_mere_num, adresse_mere_commune, adresse_mere_province, profession_mere) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                   
        $stmt_ne = $conn->prepare($sql_ne);
        // Liaison de tous les 26 paramètres (s = string, i = integer)
        $stmt_ne->bind_param("sssssissssssssssssssssssss", 
                             $num_id_enfant, $prenom_enfant, $deuxieme_prenom_enfant, $nom_famille_enfant, $date_naissance_heure, $enregistre_par_id, 
                             $num_id_pere, $prenom_pere, $nom_pere, $tel_mobile_pere, $tel_fixe_pere, $adresse_pere_rue, $adresse_pere_num, $adresse_pere_commune, $adresse_pere_province, $profession_pere, 
                             $num_id_mere, $prenom_mere, $nom_mere, $tel_mobile_mere, $tel_fixe_mere, $adresse_mere_rue, $adresse_mere_num, $adresse_mere_commune, $adresse_mere_province, $profession_mere);
                             
        if (!$stmt_ne->execute()) {
            throw new Exception("Erreur lors de l'insertion de l'identité : " . $stmt_ne->error);
        }
        $id_nouveau_ne = $conn->insert_id;
        $stmt_ne->close();

        // ====================================================
        // B. RÉCUPÉRATION ET INSERTION DANS examen_physique (SECTION 2, 7, 8, 11)
        // ====================================================
        
        // Score d'Apgar
        $apgar_rythme_cardiaque = $_POST['apgar_rythme_cardiaque'] ?? 0;
        $apgar_respiration = $_POST['apgar_respiration'] ?? 0;
        $apgar_tonus_musculaire = $_POST['apgar_tonus_musculaire'] ?? 0;
        $apgar_reflexes = $_POST['apgar_reflexes'] ?? 0;
        $apgar_couleur_peau = $_POST['apgar_couleur_peau'] ?? 0;

        // Mensurations et Examen Physique
        $poids_g = $_POST['poids_g'] ?? 0;
        $taille_cm = $_POST['taille_cm'] ?? 0;
        $perimetre_cranien_cm = $_POST['perimetre_cranien_cm'] ?? 0;
        $coeur_poumons_ok = $_POST['coeur_poumons_ok'] ?? NULL;
        $coeur_poumons_details = $_POST['coeur_poumons_details'] ?? NULL;
        $abdomen_organes_colonne_ok = $_POST['abdomen_colonne_ok'] ?? NULL;
        $abdomen_organes_colonne_details = $_POST['abdomen_colonne_details'] ?? NULL;
        $dysplasie_hanches_resultat = $_POST['dysplasie_hanches_resultat'] ?? 'non_fait';

        // Jaunisse (Section 7)
        $bilirubine_resultat = $_POST['bilirubine_resultat'] ?? NULL;
        $bilirubine_methode = $_POST['bilirubine_methode'] ?? NULL;
        
        // Groupe Sanguin (Section 8)
        $groupe_sanguin_bebe = $_POST['groupe_sanguin_bebe'] ?? NULL;
        $test_coombs_resultat = $_POST['test_coombs_resultat'] ?? 'non_necessaire';
        
        // Commentaire (Section 11)
        $commentaires_medecin_inf = $_POST['commentaire_med_inf'] ?? NULL;


        $sql_exam = "INSERT INTO examen_physique (
            id_nouveau_ne, apgar_rythme_cardiaque, apgar_respiration, apgar_tonus_musculaire, apgar_reflexes, apgar_couleur_peau, 
            poids_g, taille_cm, perimetre_cranien_cm, coeur_poumons_ok, coeur_poumons_details, 
            abdomen_organes_colonne_ok, abdomen_organes_colonne_details, dysplasie_hanches_resultat, 
            bilirubine_resultat, bilirubine_methode, groupe_sanguin_bebe, test_coombs_resultat, commentaires_medecin_inf) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
        $stmt_exam = $conn->prepare($sql_exam);
        // Liaison des paramètres (i=int, d=decimal/double, s=string, b=boolean)

        $types_string = "iiiiiddississssssss"; // 19 caractères

        // Assurez-vous d'utiliser les types de liaison correspondants :
        $stmt_exam->bind_param($types_string, 
            $id_nouveau_ne, 
            $apgar_rythme_cardiaque, $apgar_respiration, $apgar_tonus_musculaire, $apgar_reflexes, $apgar_couleur_peau, 
            $poids_g, $taille_cm, $perimetre_cranien_cm, 
            $coeur_poumons_ok, $coeur_poumons_details,
            $abdomen_organes_colonne_ok, $abdomen_organes_colonne_details, $dysplasie_hanches_resultat, 
            $bilirubine_resultat, $bilirubine_methode, $groupe_sanguin_bebe, $test_coombs_resultat, $commentaires_medecin_inf
        );
        
        if (!$stmt_exam->execute()) {
             throw new Exception("Erreur lors de l'insertion de l'examen physique : " . $stmt_exam->error);
        }
        $stmt_exam->close();

        // ====================================================
        // C. INSERTION DANS tests_depistage (SECTION 3, 4, 5, 6, 9, 10)
        // ====================================================

        $sql_tests = "INSERT INTO tests_depistage (id_nouveau_ne, categorie, nom_test, statut, details_resultat) VALUES (?, ?, ?, ?, NULL)";
        $stmt_tests = $conn->prepare($sql_tests);

        // --- Section 3: Dépistage Sanguin ---
        $tests_sanguins_map = [
            'PKU', 'Hypothyroïdie congénitale', 'HCS', 'Galactosémie', 'Déficit en biotinidase', 'MSUD', 
            'Troubles de l’oxydation des acides gras', 'Troubles du métabolisme des acides aminés',
            'Troubles du métabolisme des acides organiques', 'Drépanocytose', 'Thalassémie', 'Mucoviscidose'
        ];
        foreach ($tests_sanguins_map as $nom_test) {
             $input_name = "depistage_sanguin_" . str_replace([' ', '’'], '_', $nom_test);
             $statut = $_POST[$input_name] ?? 'non_fait';
             $categorie = 'sanguin';
             $stmt_tests->bind_param("isss", $id_nouveau_ne, $categorie, $nom_test, $statut);
             if (!$stmt_tests->execute()) {
                 throw new Exception("Erreur insertion test sanguin.");
             }
        }
        
        // --- Section 4: Dépistage Auditif ---
        $tests_auditifs_map = ['OAE', 'ABR'];
        foreach ($tests_auditifs_map as $nom_test) {
             $statut = $_POST["depistage_" . $nom_test] ?? 'non_fait';
             $categorie = 'auditif';
             $stmt_tests->bind_param("isss", $id_nouveau_ne, $categorie, $nom_test, $statut);
             if (!$stmt_tests->execute()) {
                 throw new Exception("Erreur insertion test auditif.");
             }
        }

        // --- Section 5 & 6 (Cardiaque & Yeux) ---
        // CCHD est déjà dans examen_physique (pour simplification)
        $statut_yeux = $_POST['examen_yeux_reflexe_rouge'] ?? 'non_fait';
        $nom_test = 'Reflexe Rouge';
        $categorie = 'yeux';
        $stmt_tests->bind_param("isss", $id_nouveau_ne, $categorie, $nom_test, $statut_yeux);
        if (!$stmt_tests->execute()) {
            throw new Exception("Erreur insertion examen yeux.");
        }


        // --- Section 9: Maladies Infectieuses ---
        $tests_infectieux_map = ['VIH', 'Hépatite B', 'Syphilis', 'Streptocoque du groupe B', 'CMV'];
        foreach ($tests_infectieux_map as $nom_test) {
             $input_name = "depistage_infectieux_" . str_replace([' '], '_', $nom_test);
             $statut = $_POST[$input_name] ?? 'non_fait_non_necessaire';
             $categorie = 'infectieux';
             $stmt_tests->bind_param("isss", $id_nouveau_ne, $categorie, $nom_test, $statut);
             if (!$stmt_tests->execute()) {
                 throw new Exception("Erreur insertion test infectieux.");
             }
        }

        // --- Section 10: Vaccinations et Préventions (Checkboxes) ---
        $tests_prevention_map = [
            'Vaccin contre l’hépatite B' => 'vaccin_hepatite_B', 
            'Injection de vitamine K' => 'injection_vitamine_K', 
            'Pommade oculaire à l’érythromycine' => 'pommade_erythromycine'
        ];
        foreach ($tests_prevention_map as $nom_test => $input_name) {
             // Si la checkbox est cochée, la valeur est 'administre', sinon 'non_administre'
             $statut = isset($_POST[$input_name]) ? 'administre' : 'non_administre';
             $categorie = 'prevention';
             $stmt_tests->bind_param("isss", $id_nouveau_ne, $categorie, $nom_test, $statut);
             if (!$stmt_tests->execute()) {
                 throw new Exception("Erreur insertion prévention.");
             }
        }
        
        $stmt_tests->close();

        // 4. Si tout réussit, on valide la transaction
        $conn->commit();
        
        // Stocker les infos nécessaires en session pour la page de détails
        $_SESSION['temp_nouveau_ne_id'] = $id_nouveau_ne;
        
        // Redirection vers la page de Détails/Confirmation
        header("location: details.php"); 
        exit;

    } catch (Exception $e) {
        // 5. En cas d'erreur, annuler toutes les insertions
        $conn->rollback();
        $success = false;
        $message = "Échec de l'enregistrement. Veuillez vérifier les données. Erreur: " . $e->getMessage();
        error_log($message); 
    }
} else {
    // Accès non POST, rediriger
    header("location: enregistrement.php");
    exit;
}

// Affichage de l'erreur en cas d'échec de la transaction
if (!$success) {
    include 'includes/header.php';
    echo "<div class='container'><div class='alert alert-danger'>{$message}</div><a href='enregistrement.php' class='btn btn-warning'>Retour au formulaire</a></div>";
    
    include '../includes/footer.php';
}
?>