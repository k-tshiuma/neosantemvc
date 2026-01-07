<?php

require_once __DIR__ . '/../../Config/database.php';
require_once __DIR__ . '/../layouts/header.php';
check_login(); // Keep session context if an error occurs while logged in

// 1. Get the error message from the URL parameter, with a default message
$error_message = "Une erreur inattendue est survenue. Veuillez réessayer ou contacter le support.";
if (isset($_GET['message']) && !empty(trim($_GET['message']))) {
    $error_message = trim($_GET['message']);
}
?>

<style>
    /* Add specific styles for the error page to keep the main CSS clean */
    .error-page {
        text-align: center;
        padding-top: 40px;
        padding-bottom: 40px;
    }
    .error-image {
        max-width: 400px; /* Adjust size as needed */
        width: 100%;
        height: auto;
        margin: 20px auto;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
</style>

<div class="container error-page">
    <h2>Oups! Une Erreur est Survenue</h2>
    
    <img src="<?php echo BASE_PATH; ?>public/assets/images/error.jpg" alt="Illustration d'erreur système" class="error-image">

    <div class="alert alert-danger" role="alert" style="margin-top: 30px;">
        <?php echo htmlspecialchars($error_message); ?>
    </div>

    <a href="javascript:history.back()" class="btn btn-warning" style="margin-top: 20px;">&laquo; Retour à la page précédente</a>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>