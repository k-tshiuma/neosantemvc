<?php
// Include header
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container admin-page">
    <h2>Administration du Système NéoSanté</h2>

    <?php if (!empty($message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <h3>Créer un Nouvel Utilisateur</h3>
        <form action="<?php echo route('admin/users/create'); ?>" method="post" class="creation-form">
            <input type="hidden" name="action" value="create_user">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" required>
                </div>
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Identifiant (Login)</label>
                    <input type="text" name="identifiant" required>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="mot_de_passe" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Rôle</label>
                <select name="role" required>
                    <option value="medecin">Médecin</option>
                    <option value="infirmier">Infirmier</option>
                    <option value="sage-femme">Sage-femme</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Créer l'Utilisateur</button>
        </form>
    </div>
    
    <hr>

    <div class="admin-section">
        <h3>Gestion des Utilisateurs Existants</h3>
        <table class="data-table user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Identifiant</th>
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id_utilisateur']); ?></td>
                            <td><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></td>
                            <td><?php echo htmlspecialchars($user['identifiant']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                            <td><?php echo ($user['actif'] == 1) ? 'Actif ✅' : 'Inactif ❌'; ?></td>
                            <td>
                                <a href="<?php echo route('admin/users/edit/' . $user['id_utilisateur']); ?>" class="btn btn-warning btn-sm">Modifier</a>
                                <?php if ($user['id_utilisateur'] != $_SESSION['id']): ?>
                                    <form method="post" action="<?php echo route('admin/users/deactivate/' . $user['id_utilisateur']); ?>" style="display:inline;">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Confirmer la désactivation ?')">Désactiver</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">Aucun utilisateur trouvé</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>