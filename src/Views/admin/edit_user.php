<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is admin
$access_denied = false;

// Check for user session - using == instead of === for type-flexible comparison
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] != 1 || 
    !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $access_denied = true;
}

$error = '';
$success = '';
$user = null;

// Get user ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: admin.php');
    exit();
}

$user_id = (int)$_GET['id'];

// Fetch user details
if (!$access_denied) {
    $stmt = $conn->prepare("SELECT id_utilisateur, prenom, nom, identifiant, role, actif FROM utilisateurs WHERE id_utilisateur = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if (!$user) {
            $_SESSION['error_message'] = "Utilisateur non trouvé.";
            header('Location: admin.php');
            exit();
        }
    } else {
        $error = "Erreur lors de la récupération des données utilisateur: " . $conn->error;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$access_denied) {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $identifiant = trim($_POST['identifiant'] ?? '');
    $role = $_POST['role'] ?? '';
    $actif = $_POST['actif'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($prenom) || empty($nom) || empty($identifiant) || empty($role) || empty($actif)) {
        $error = "Tous les champs sont obligatoires sauf le mot de passe.";
    } else {
        // Check if identifiant is already used by another user
        $stmt = $conn->prepare("SELECT id_utilisateur FROM utilisateurs WHERE identifiant = ? AND id_utilisateur != ?");
        if ($stmt) {
            $stmt->bind_param("si", $identifiant, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->fetch_assoc()) {
                $error = "Cet identifiant est déjà utilisé par un autre utilisateur.";
            } else {
                // Update user - with or without password
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE utilisateurs SET prenom = ?, nom = ?, identifiant = ?, role = ?, actif = ?, mot_de_passe = ? WHERE id_utilisateur = ?");
                    $stmt->bind_param("ssssssi", $prenom, $nom, $identifiant, $role, $actif, $hashed_password, $user_id);
                } else {
                    $stmt = $conn->prepare("UPDATE utilisateurs SET prenom = ?, nom = ?, identifiant = ?, role = ?, actif = ? WHERE id_utilisateur = ?");
                    $stmt->bind_param("sssssi", $prenom, $nom, $identifiant, $role, $actif, $user_id);
                }
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Utilisateur modifié avec succès.";
                    header('Location: admin.php');
                    exit();
                } else {
                    $error = "Erreur lors de la modification de l'utilisateur.";
                }
            }
            $stmt->close();
        } else {
            $error = "Erreur lors de la validation de l'identifiant.";
        }
        
        // Refresh user data
        $stmt = $conn->prepare("SELECT id_utilisateur, prenom, nom, identifiant, role, actif FROM utilisateurs WHERE id_utilisateur = ?");
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Utilisateur - NéoSanté</title>
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>public/assets/css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        
        .navbar {
            background-color: #2c3e50;
            padding: 15px 30px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h1 {
            margin: 0;
            font-size: 24px;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 4px;
            background-color: #34495e;
        }
        
        .navbar a:hover {
            background-color: #415a77;
        }
        
        .edit-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .edit-container h2 {
            margin-bottom: 30px;
            color: #333;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4CAF50;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #777;
            font-size: 12px;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-align: center;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background-color: #4CAF50;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #45a049;
        }
        
        .btn-secondary {
            background-color: #757575;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #616161;
        }
        
        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .alert-error {
            background-color: #f44336;
            color: white;
        }
        
        .alert-success {
            background-color: #4CAF50;
            color: white;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>NéoSanté - Modifier Utilisateur</h1>
        <a href="admin.php">← Retour à l'administration</a>
    </div>
    
    <div class="edit-container">
        <?php if ($access_denied): ?>
            <div class="alert alert-error">
                <strong>Accès refusé</strong><br>
                Vous devez être connecté en tant qu'administrateur pour accéder à cette page.
                <br><br>
                <a href="admin.php" style="color: white; text-decoration: underline;">Retour à l'administration</a>
            </div>
        <?php else: ?>
        <h2>Modifier l'utilisateur</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($user): ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="prenom">Prénom *</label>
                <input type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="nom">Nom *</label>
                <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="identifiant">Identifiant *</label>
                <input type="text" id="identifiant" name="identifiant" value="<?php echo htmlspecialchars($user['identifiant']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="role">Rôle *</label>
                <select id="role" name="role" required>
                    <option value="">-- Sélectionner un rôle --</option>
                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="medecin" <?php echo $user['role'] === 'medecin' ? 'selected' : ''; ?>>Médecin</option>
                    <option value="infirmier" <?php echo $user['role'] === 'infirmier' ? 'selected' : ''; ?>>Infirmier</option>
                    <option value="sage-femme" <?php echo $user['role'] === 'sage-femme' ? 'selected' : ''; ?>>Sage-femme</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="actif">Statut *</label>
                <select id="actif" name="actif" required>
                    <option value="">-- Sélectionner un statut --</option>
                    <option value="1" <?php echo $user['actif'] == 1 ? 'selected' : ''; ?>>Actif</option>
                    <option value="0" <?php echo $user['actif'] == 0 ? 'selected' : ''; ?>>Inactif</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password">Nouveau mot de passe</label>
                <input type="password" id="password" name="password" placeholder="Laisser vide pour ne pas changer">
                <small>Laissez ce champ vide si vous ne souhaitez pas modifier le mot de passe.</small>
            </div>
            
            <div class="button-group">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="admin.php" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>