<?php
// src/Views/layouts/header.php
require_once __DIR__ . '/../../Helpers/routing.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>NéoSanté - Enregistrement Nouveau-Né</title>
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>assets/css/style.css">
    <link rel="icon" href="<?php echo BASE_PATH; ?>assets/images/logo.png">
</head>
<body>
    <header class="hospital-header">
        <div class="logo-container">
            <!-- something here -->
        </div>
        <div class="hospital-info">
            <div class="hospital-info-logo">
            <a href="<?php echo route('/'); ?>">
                <img src="<?php echo BASE_PATH; ?>assets/images/logo.png" alt="Logo de l'Hôpital" style="height: 50px;">
            </a>
            </div>
            <div class="hospital-info-text">
                <h1><?php echo HOSPITAL_NAME; ?></h1>
                <p><?php echo HOSPITAL_ADDRESS; ?></p>
            </div>
        </div>
        <div class="user-info">
            <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                <p>Bienvenue, <strong><?php echo htmlspecialchars($_SESSION["prenom"]); ?></strong> 
                   (<?php echo htmlspecialchars($_SESSION["role"]); ?>)</p>
                <nav>
                    <a href="<?php echo route('babies/search'); ?>" 
                       class="<?php echo is_active('babies/search') ? 'active' : ''; ?>">
                        Recherche
                    </a> |
                    <a href="<?php echo route('babies/register'); ?>"
                       class="<?php echo is_active('babies/register') ? 'active' : ''; ?>">
                        Nouveau-né
                    </a>
                    <?php if ($_SESSION["role"] == 'admin'): ?>
                        | <a href="<?php echo route('admin/dashboard'); ?>"
                             class="<?php echo is_active('admin') ? 'active' : ''; ?>">
                            Administration
                        </a>
                    <?php endif; ?>
                    | <a href="<?php echo route('auth/logout'); ?>">Déconnexion</a>
                </nav>
            <?php endif; ?>
        </div>
    </header>
    <main class="content-wrapper">
        
        <?php 
        // Display flash messages
        if ($success = flash('success_message')): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error = flash('error_message')): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

