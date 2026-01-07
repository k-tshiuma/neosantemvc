<?php
// src/Views/babies/details.php
require_once __DIR__ . '/../../Helpers/routing.php';
require_once __DIR__ . '/../layouts/header.php';
?>

<style>
    .parent-details { 
        display: flex; 
        gap: 30px; 
        flex-wrap: wrap; 
    }
    .parent-column { 
        flex: 1; 
        min-width: 300px; 
    }
    .test-section {
        margin-top: 2rem;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 1.5rem;
        background-color: #f8f9fa;
    }
    .test-category {
        margin-bottom: 1.5rem;
    }
    .test-category h4 {
        color: #007bff;
        border-bottom: 2px solid #007bff;
        padding-bottom: 0.5rem;
        margin-bottom: 1rem;
    }
    .test-item {
        padding: 0.5rem;
        border-bottom: 1px dotted #dee2e6;
    }
    .test-item:last-child {
        border-bottom: none;
    }
    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 4px;
        font-size: 0.875rem;
        font-weight: 600;
    }
    .status-positive, .status-echoue, .status-anormal {
        background-color: #f8d7da;
        color: #721c24;
    }
    .status-negatif, .status-reussi, .status-normal {
        background-color: #d4edda;
        color: #155724;
    }
    .status-non_fait, .status-non_administre {
        background-color: #fff3cd;
        color: #856404;
    }
    .apgar-score {
        font-size: 2rem;
        font-weight: bold;
        text-align: center;
        padding: 1rem;
        margin: 1rem 0;
        border-radius: 8px;
    }
    .apgar-normal { background-color: #d4edda; color: #155724; }
    .apgar-moderate { background-color: #fff3cd; color: #856404; }
    .apgar-critical { background-color: #f8d7da; color: #721c24; }
</style>

<div class="container details-page">
    <h2>Détails du Nouveau-Né: <?php echo htmlspecialchars($data['prenom_enfant'] . ' ' . $data['nom_famille_enfant']); ?></h2>
    
    <?php if ($mode === 'confirmation'): ?>
        <div class="alert alert-info">
            <strong>Mode Confirmation</strong><br>
            Veuillez vérifier les informations ci-dessous avant de confirmer l'enregistrement.
        </div>
    <?php endif; ?>
    
    <!-- Baby Identity -->
    <h3>👶 Identification de l'Enfant</h3>
    <table class="data-table">
        <tr>
            <th>Numéro d'Identification</th>
            <td><strong><?php echo htmlspecialchars($data['num_id_enfant']); ?></strong></td>
        </tr>
        <tr>
            <th>Nom Complet</th>
            <td><?php echo htmlspecialchars(trim($data['prenom_enfant'] . ' ' . $data['deuxieme_prenom_enfant'] . ' ' . $data['nom_famille_enfant'])); ?></td>
        </tr>
        <tr>
            <th>Date de Naissance</th>
            <td><?php echo date('d/m/Y à H:i', strtotime($data['date_naissance_heure'])); ?></td>
        </tr>
        <tr>
            <th>Enregistré par</th>
            <td><?php echo htmlspecialchars(($data['enregistre_par_prenom'] ?? '') . ' ' . ($data['enregistre_par_nom'] ?? '')); ?></td>
        </tr>
    </table>
    
    <hr>

    <!-- Parent Details -->
    <div class="parent-details">
        <div class="parent-column">
            <h3>👨 Identification du Père</h3>
            <table class="data-table">
                <tr><th>Numéro d'ID</th><td><?php echo htmlspecialchars($data['num_id_pere']); ?></td></tr>
                <tr><th>Nom Complet</th><td><?php echo htmlspecialchars($data['prenom_pere'] . ' ' . $data['nom_pere']); ?></td></tr>
                <tr><th>Téléphone Mobile</th><td><?php echo htmlspecialchars($data['tel_mobile_pere']); ?></td></tr>
                <tr><th>Téléphone Fixe</th><td><?php echo htmlspecialchars($data['tel_fixe_pere'] ?? 'N/A'); ?></td></tr>
                <tr><th>Profession</th><td><?php echo htmlspecialchars($data['profession_pere'] ?? 'N/A'); ?></td></tr>
                <tr><th>Adresse</th><td><?php echo htmlspecialchars($data['adresse_pere_rue'] . ', ' . $data['adresse_pere_num'] . ', ' . $data['adresse_pere_commune'] . ', ' . $data['adresse_pere_province']); ?></td></tr>
            </table>
        </div>
        
        <div class="parent-column">
            <h3>👩 Identification de la Mère</h3>
            <table class="data-table">
                <tr><th>Numéro d'ID</th><td><?php echo htmlspecialchars($data['num_id_mere']); ?></td></tr>
                <tr><th>Nom Complet</th><td><?php echo htmlspecialchars($data['prenom_mere'] . ' ' . $data['nom_mere']); ?></td></tr>
                <tr><th>Téléphone Mobile</th><td><?php echo htmlspecialchars($data['tel_mobile_mere']); ?></td></tr>
                <tr><th>Téléphone Fixe</th><td><?php echo htmlspecialchars($data['tel_fixe_mere'] ?? 'N/A'); ?></td></tr>
                <tr><th>Profession</th><td><?php echo htmlspecialchars($data['profession_mere'] ?? 'N/A'); ?></td></tr>
                <tr><th>Adresse</th><td><?php echo htmlspecialchars($data['adresse_mere_rue'] . ', ' . $data['adresse_mere_num'] . ', ' . $data['adresse_mere_commune'] . ', ' . $data['adresse_mere_province']); ?></td></tr>
            </table>
        </div>
    </div>

    <hr>

    <!-- Physical Examination -->
    <h3>🩺 Examen Physique</h3>
    
    <!-- Apgar Score -->
    <div class="apgar-score <?php 
        if ($apgarScore >= 7) echo 'apgar-normal';
        elseif ($apgarScore >= 4) echo 'apgar-moderate';
        else echo 'apgar-critical';
    ?>">
        Score d'Apgar: <?php echo $apgarScore; ?>/10
        <br>
        <small><?php echo $apgarCategory; ?></small>
    </div>
    
    <table class="data-table">
        <tr><th>Poids</th><td><?php echo htmlspecialchars($data['poids_g']); ?> g</td></tr>
        <tr><th>Taille</th><td><?php echo htmlspecialchars($data['taille_cm']); ?> cm</td></tr>
        <tr><th>Périmètre Crânien</th><td><?php echo htmlspecialchars($data['perimetre_cranien_cm']); ?> cm</td></tr>
        <tr>
            <th>Cœur et Poumons</th>
            <td>
                <?php echo $data['coeur_poumons_ok'] == 1 ? '✅ Normal' : '⚠️ Anormal'; ?>
                <?php if ($data['coeur_poumons_ok'] != 1 && !empty($data['coeur_poumons_details'])): ?>
                    <br><small><?php echo htmlspecialchars($data['coeur_poumons_details']); ?></small>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th>Abdomen, Organes, Colonne</th>
            <td>
                <?php echo $data['abdomen_organes_colonne_ok'] == 1 ? '✅ Normal' : '⚠️ Anormal'; ?>
                <?php if ($data['abdomen_organes_colonne_ok'] != 1 && !empty($data['abdomen_organes_colonne_details'])): ?>
                    <br><small><?php echo htmlspecialchars($data['abdomen_organes_colonne_details']); ?></small>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th>Dysplasie des Hanches</th>
            <td><?php echo ucfirst(str_replace('_', ' ', $data['dysplasie_hanches_resultat'] ?? 'Non fait')); ?></td>
        </tr>
        <tr>
            <th>Groupe Sanguin</th>
            <td><?php echo htmlspecialchars($data['groupe_sanguin_bebe'] ?? 'Non déterminé'); ?></td>
        </tr>
        <tr>
            <th>Test de Coombs</th>
            <td><?php echo ucfirst(str_replace('_', ' ', $data['test_coombs_resultat'] ?? 'Non nécessaire')); ?></td>
        </tr>
        <?php if (!empty($data['bilirubine_resultat'])): ?>
        <tr>
            <th>Bilirubine</th>
            <td>
                <?php echo htmlspecialchars($data['bilirubine_resultat']); ?>
                (Méthode: <?php echo htmlspecialchars($data['bilirubine_methode'] ?? 'N/A'); ?>)
            </td>
        </tr>
        <?php endif; ?>
        <?php if (!empty($data['commentaires_medecin_inf'])): ?>
        <tr>
            <th>Commentaires</th>
            <td><?php echo nl2br(htmlspecialchars($data['commentaires_medecin_inf'])); ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <!-- Screening Tests -->
    <?php if (!empty($testsByCategory)): ?>
    <div class="test-section">
        <h3>🔬 Tests de Dépistage</h3>
        
        <?php foreach ($testsByCategory as $category => $categoryTests): ?>
            <div class="test-category">
                <h4><?php echo ucfirst($category); ?></h4>
                <?php foreach ($categoryTests as $test): ?>
                    <div class="test-item">
                        <strong><?php echo htmlspecialchars($test['nom_test']); ?>:</strong>
                        <span class="status-badge status-<?php echo $test['statut']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $test['statut'])); ?>
                        </span>
                        <?php if (!empty($test['details_resultat'])): ?>
                            <br><small><?php echo htmlspecialchars($test['details_resultat']); ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <hr>
    
    <!-- Actions -->
    <div class="action-buttons" style="margin-top: 2rem; text-align: center;">
        <?php if ($mode === 'confirmation'): ?>
            <a href="<?php echo route('babies/confirm/' . $data['id_nouveau_ne']); ?>" 
               class="btn btn-success btn-lg">
                ✅ Confirmer l'Enregistrement
            </a>
            <a href="<?php echo route('babies/register'); ?>" 
               class="btn btn-warning">
                ↩ Modifier / Annuler
            </a>
        <?php else: ?>
            <a href="<?php echo route('babies/certificate/' . $data['id_nouveau_ne']); ?>" 
               target="_blank" 
               class="btn btn-success">
                🖨️ Imprimer l'Acte de Naissance
            </a>
            <a href="<?php echo route('babies/search'); ?>" 
               class="btn btn-primary">
                🔍 Retour à la Recherche
            </a>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>