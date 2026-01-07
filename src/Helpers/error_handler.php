<?php
function handle_error($message, $redirect_back = true) {
    $_SESSION['error_message'] = $message;
    
    if ($redirect_back && isset($_SERVER['HTTP_REFERER'])) {
        header("location: " . $_SERVER['HTTP_REFERER']);
    } else {
        require_once __DIR__ . '/../Config/hospital.php';
        header("location: " . BASE_PATH . "public/errors/error.php?message=" . urlencode($message));
    }
    exit;
}

function handle_success($message, $redirect_to) {
    $_SESSION['success_message'] = $message;
    header("location: " . $redirect_to);
    exit;
}
?>
<?php
// ============================================
// src/Views/errors/404.php
// ============================================
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>404 - Page non trouvée | NéoSanté</title>
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>public/assets/css/style.css">
    <style>
        .error-container {
            text-align: center;
            padding: 100px 20px;
            max-width: 600px;
            margin: 0 auto;
        }
        .error-code {
            font-size: 120px;
            font-weight: bold;
            color: #007bff;
            margin: 0;
        }
        .error-message {
            font-size: 24px;
            color: #333;
            margin: 20px 0;
        }
        .error-description {
            color: #666;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-code">404</h1>
        <h2 class="error-message">Page non trouvée</h2>
        <p class="error-description">
            Désolé, la page que vous recherchez n'existe pas ou a été déplacée.
        </p>
        <div style="margin-top: 40px;">
            <a href="<?php echo BASE_PATH; ?>babies/search" class="btn btn-primary">
                Retour à la recherche
            </a>
            <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin']): ?>
                <a href="<?php echo BASE_PATH; ?>babies/register" class="btn btn-secondary">
                    Enregistrer un nouveau-né
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

<?php
// ============================================
// src/Views/errors/500.php
// ============================================
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>500 - Erreur serveur | NéoSanté</title>
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>public/assets/css/style.css">
    <style>
        .error-container {
            text-align: center;
            padding: 100px 20px;
            max-width: 600px;
            margin: 0 auto;
        }
        .error-code {
            font-size: 120px;
            font-weight: bold;
            color: #dc3545;
            margin: 0;
        }
        .error-message {
            font-size: 24px;
            color: #333;
            margin: 20px 0;
        }
        .error-description {
            color: #666;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-code">500</h1>
        <h2 class="error-message">Erreur du serveur</h2>
        <p class="error-description">
            Une erreur inattendue s'est produite. Veuillez réessayer plus tard.
        </p>
        <div style="margin-top: 40px;">
            <a href="<?php echo BASE_PATH; ?>" class="btn btn-primary">
                Retour à l'accueil
            </a>
        </div>
    </div>
</body>
</html>