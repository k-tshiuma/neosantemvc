<?php
// src/Views/babies/search.php
require_once __DIR__ . '/../../Helpers/routing.php';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container recherche-page">
    <h2>Recherche de Nouveau-Né</h2>
    <p>Recherchez par <strong>Numéro d'identification</strong> (Enfant, Père ou Mère) ou par <strong>Nom</strong>.</p>

    <form action="<?php echo route('babies/search'); ?>" method="post" class="search-form">
        <?php echo csrf_field(); ?>
        
        <div class="form-group">
            <label for="search_id">Recherche:</label>
            <input type="text" 
                   id="search_id" 
                   name="search_id" 
                   class="form-control" 
                   value="<?php echo htmlspecialchars($search_query ?? ''); ?>" 
                   placeholder="Numéro d'identification (9 chiffres) ou Nom"
                   required>
            <small class="form-text text-muted">
                Entrez un numéro de 9 chiffres ou le nom/prénom du bébé
            </small>
        </div>
        
        <button type="submit" class="btn btn-primary">Rechercher</button>
    </form>

    <hr>

    <?php if ($_SERVER["REQUEST_METHOD"] == "POST"): ?>
        <h3>Résultats de la Recherche</h3>
        
        <?php if (!empty($results)): ?>
            <p class="text-success">
                <?php echo count($results); ?> résultat(s) trouvé(s)
            </p>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID Enfant</th>
                        <th>Prénom</th>
                        <th>Nom de Famille</th>
                        <th>Date de Naissance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $bebe): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($bebe['num_id_enfant']); ?></td>
                            <td><?php echo htmlspecialchars($bebe['prenom_enfant']); ?></td>
                            <td><?php echo htmlspecialchars($bebe['nom_famille_enfant']); ?></td>
                            <td><?php echo date('d/m/Y à H:i', strtotime($bebe['date_naissance_heure'])); ?></td>
                            <td>
                                <a href="<?php echo route('babies/details/' . $bebe['id_nouveau_ne']); ?>" 
                                   class="btn btn-primary btn-sm">
                                    📄 Détails
                                </a>
                                <a href="<?php echo route('babies/certificate/' . $bebe['id_nouveau_ne']); ?>" 
                                   target="_blank" 
                                   class="btn btn-success btn-sm">
                                    🖨️ Certificat
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
        <?php else: ?>
            <div class="alert alert-warning">
                <strong>Aucun résultat</strong><br>
                Aucun nouveau-né trouvé avec ce critère de recherche.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>