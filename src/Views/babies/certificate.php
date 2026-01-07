<?php
require_once __DIR__ . '/../../src/Config/bootstrap.php';
require_once __DIR__ . '/../../src/Config/database.php';
require_once __DIR__ . '/../../src/Controllers/CertificateController.php';

$controller = new \App\Controllers\CertificateController($conn);
// 1. Démarrer le tampon et la session TRES TÔT
ob_start();
session_start();

// Activer le reporting d'erreurs pour le diagnostic (À ENLEVER PLUS TARD)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Augmenter les limites si nécessaire
set_time_limit(60); 
ini_set('memory_limit', '256M');

// Inclure Dompdf (après installation via Composer)
require '../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// Inclure la connexion DB et la logique de sécurité (sans HTML)
include '../config/db.php'; 
include '../includes/functions.php';
include '../config/hospital_config.php';

// Appeler la fonction de sécurité (Ligne 23)
check_login('default.php');

// Define hospital constants if not already defined
if (!defined('HOSPITAL_NAME')) {
    define('HOSPITAL_NAME', 'Centre Hospitalier NéoSanté');
    define('HOSPITAL_ADDRESS', '123 Rue de la Santé, Kinshasa, RDC');
    define('HOSPITAL_EMAIL', 'contact@neosante.cd');
    define('HOSPITAL_PHONE', '+243 XX XXX XXXX');
}

$nouveau_ne_id = $_GET['id'] ?? null;

if (!$nouveau_ne_id || !is_numeric($nouveau_ne_id)) {
    error_log("Invalid ID provided: " . $nouveau_ne_id);
    header("location: recherche.php");
    exit;
}

// 1. Récupérer les données pour l'affichage et le PDF
$data = [];
$sql = "SELECT * FROM nouveau_nes WHERE id_nouveau_ne = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $nouveau_ne_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    echo "<div class='alert alert-warning'>Nouveau-né non trouvé pour attestation.</div>";
    include 'includes/footer.php';
    exit;
}

// Cast measurement values to float to handle decimals correctly.
$data['poids'] = isset($data['poids']) ? (float)$data['poids'] : 0.0;
$data['taille'] = isset($data['taille']) ? (float)$data['taille'] : 0.0;
$data['perimetre_cranien'] = isset($data['perimetre_cranien']) ? (float)$data['perimetre_cranien'] : 0.0;

$prenom_bebe = htmlspecialchars($data['prenom_enfant']);

// --- 2. Génération du Contenu HTML pour le PDF ---
// Convert logo to base64 for PDF embedding
function get_logo_base64($logo_path) {
    $full_path = __DIR__ . '/' . $logo_path;
    if (file_exists($full_path)) {
        $image_data = file_get_contents($full_path);
        $base64 = base64_encode($image_data);
        $mime_type = mime_content_type($full_path);
        return "data:{$mime_type};base64,{$base64}";
    }
    return ''; // Return empty if file doesn't exist
}

$logo_base64 = get_logo_base64(HOSPITAL_LOGO);
// Utiliser les variables globales de l'hôpital de 'header.php'
$html_content = "
<html>
<head>
    <style>
/* Global page background */
body {
    font-family: 'Roboto', sans-serif;
    background-color: #f5f7fa;
    color: #333;
    margin: 0;
    padding: 40px 0;
}

/* Header (hospital info section) */
.header {
    text-align: center;
    border-bottom: none;
    padding: 0 20px 20px 20px;
    margin-bottom: 30px;
    position: relative;
}

.header img {
    height: 70px;
    position: absolute;
    left: 40px;
    top: 0;
}

.header h1 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: #0d6efd;
}

.header p {
    margin: 3px 0;
    font-size: 13px;
    color: #555;
}

/* Title section (baby name) */
.certificat {
    text-align: center;
    margin-top: 20px;
}

.certificat h2 {
    font-size: 20px;
    color: #0d6efd;
    font-weight: 600;
    margin-bottom: 5px;
}

.certificat h1 {
    font-size: 32px;
    font-weight: 800;
    color: #222;
    text-transform: uppercase;
    margin-bottom: 20px;
}

/* Details block */
.details {
    width: 80%;
    margin: 40px auto;
    padding: 30px;
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e3e6f0;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.details p {
    font-size: 16px;
    line-height: 1.7;
    margin: 10px 0;
    color: #444;
}

.details p strong {
    color: #222;
}

/* Footer (signature) */
body p[style] {
    font-size: 15px;
    color: #444 !important;
}

    </style>
</head>
<body>
    <div class='header'>
        <img src='" . $logo_base64 . "' alt='Logo Hôpital'>
        <h1>ACTE DE NAISSANCE </h1> <br>
        <h1>". HOSPITAL_NAME . "</h1>
        <p>" . HOSPITAL_ADDRESS . "</p>
        <p>Email: " . HOSPITAL_EMAIL . " | Tél: " . HOSPITAL_PHONE . "</p>
    </div>
    
    <div class='certificat'>
        <h2>Félicitations pour la naissance de:</h2>
        <h1>" . strtoupper($prenom_bebe) . " " . strtoupper($data['nom_famille_enfant']) . "</h1>
    </div>
    
    <div class='details'>
        <p><strong>Numéro d'Identification:</strong> " . $data['num_id_enfant'] . "</p>
        <p><strong>Né(e) le:</strong> " . date('d/m/Y à H:i', strtotime($data['date_naissance_heure'])) . "</p>
        <p><strong>Père:</strong> " . $data['prenom_pere'] . " " . $data['nom_pere'] . " (ID: " . $data['num_id_pere'] . ")</p>
        <p><strong>Mère:</strong> " . $data['prenom_mere'] . " " . $data['nom_mere'] . " (ID: " . $data['num_id_mere'] . ")</p>
        <p><strong>Adresse:</strong> " . $data['adresse_mere_rue'] . " <strong>No:</strong> " . $data['adresse_mere_num'] ." , ". $data['adresse_mere_commune']."</p>
        <p> <strong>Province:</strong> " . $data['adresse_mere_province']."</p>
        <p> <strong>Pays:</strong> RD Congo</p>
    </div>
    
    <p style='text-align: right; margin-top: 80px; margin-right:10px'>Fait à: ... Le: " . date('d/m/Y') . "</p>
    <p style='text-align: right; margin-right:10px'>Signature du Médecin/Sage-femme </p>

</body>
</html>
";
// Clean output buffer before PDF generation
ob_end_clean();
// --- 3. Configuration et Génération du PDF via Dompdf ---
$options = new Options();
$options->set('defaultFont', 'Helvetica');
$dompdf = new Dompdf($options);

$dompdf->loadHtml($html_content);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Envoyer le PDF au navigateur pour le téléchargement
$pdf_filename = "Attestation_Naissance_" . $data['num_id_enfant'] . ".pdf";

// Utiliser 'attachment' pour forcer le téléchargement ou 'inline' pour l'affichage direct
//$dompdf->stream($pdf_filename, array("Attachment" => false)); 

//Open the certificate in a different tab
$dompdf->stream($pdf_filename, array("Attachment" => 0));

// Supprimer l'ID temporaire après confirmation
unset($_SESSION['temp_nouveau_ne_id']);
exit; // Stop script execution after sending the PDF