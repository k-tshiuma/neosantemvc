<?php
namespace App\Controllers;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../Helpers/security.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class CertificateController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Generate and display birth certificate PDF
     */
    public function generate($nouveau_ne_id) {
        check_login();
        
        if (!$nouveau_ne_id || !is_numeric($nouveau_ne_id)) {
            error_log("Invalid ID provided: " . $nouveau_ne_id);
            header("location: " . BASE_PATH . "public/babies/search.php");
            exit;
        }
        
        // Fetch baby data
        $data = $this->getBabyData($nouveau_ne_id);
        
        if (!$data) {
            $_SESSION['error_message'] = "Nouveau-né non trouvé pour attestation.";
            header("location: " . BASE_PATH . "public/babies/search.php");
            exit;
        }
        
        // Generate HTML content for PDF
        $html_content = $this->generateCertificateHTML($data);
        
        // Clean output buffer before PDF generation
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        // Configure Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html_content);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        // Generate filename
        $pdf_filename = "Attestation_Naissance_" . $data['num_id_enfant'] . ".pdf";
        
        // Clear temporary session data
        unset($_SESSION['temp_nouveau_ne_id']);
        
        // Stream PDF to browser (inline display)
        $dompdf->stream($pdf_filename, array("Attachment" => 0));
        exit;
    }
    
    /**
     * Fetch baby data from database
     */
    private function getBabyData($nouveau_ne_id) {
        $sql = "SELECT * FROM nouveau_nes WHERE id_nouveau_ne = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $nouveau_ne_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        return $data;
    }
    
    /**
     * Generate HTML content for certificate
     */
    private function generateCertificateHTML($data) {
        // Convert logo to base64
        $logo_base64 = $this->getLogoBase64();
        
        // Sanitize data
        $prenom_bebe = htmlspecialchars($data['prenom_enfant']);
        $nom_bebe = htmlspecialchars($data['nom_famille_enfant']);
        $num_id = htmlspecialchars($data['num_id_enfant']);
        $date_naissance = date('d/m/Y à H:i', strtotime($data['date_naissance_heure']));
        
        // Parent information
        $pere = htmlspecialchars($data['prenom_pere'] . ' ' . $data['nom_pere']);
        $num_id_pere = htmlspecialchars($data['num_id_pere']);
        $mere = htmlspecialchars($data['prenom_mere'] . ' ' . $data['nom_mere']);
        $num_id_mere = htmlspecialchars($data['num_id_mere']);
        
        // Address
        $adresse = htmlspecialchars(
            $data['adresse_mere_rue'] . ' No: ' . $data['adresse_mere_num'] . ', ' . 
            $data['adresse_mere_commune']
        );
        $province = htmlspecialchars($data['adresse_mere_province']);
        
        // Get hospital constants
        $hospital_name = HOSPITAL_NAME;
        $hospital_address = HOSPITAL_ADDRESS;
        $hospital_email = HOSPITAL_EMAIL;
        $hospital_phone = HOSPITAL_PHONE;
        $current_date = date('d/m/Y');
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'Roboto', 'Helvetica', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            margin: 0;
            padding: 40px 0;
        }
        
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
        
        .signature {
            font-size: 15px;
            color: #444;
            text-align: right;
            margin-top: 80px;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="$logo_base64" alt="Logo Hôpital">
        <h1>ACTE DE NAISSANCE</h1>
        <br>
        <h1>$hospital_name</h1>
        <p>$hospital_address</p>
        <p>Email: $hospital_email | Tél: $hospital_phone</p>
    </div>
    
    <div class="certificat">
        <h2>Félicitations pour la naissance de:</h2>
        <h1>$prenom_bebe $nom_bebe</h1>
    </div>
    
    <div class="details">
        <p><strong>Numéro d'Identification:</strong> $num_id</p>
        <p><strong>Né(e) le:</strong> $date_naissance</p>
        <p><strong>Père:</strong> $pere (ID: $num_id_pere)</p>
        <p><strong>Mère:</strong> $mere (ID: $num_id_mere)</p>
        <p><strong>Adresse:</strong> $adresse</p>
        <p><strong>Province:</strong> $province</p>
        <p><strong>Pays:</strong> RD Congo</p>
    </div>
    
    <div class="signature">
        <p>Fait à : ... Le: $current_date</p>
        <p>Signature du Médecin/Sage-femme</p>
    </div>
</body>
</html>
HTML;
        
        return $html;
    }
    
    /**
     * Convert logo to base64 for embedding in PDF
     */
    private function getLogoBase64() {
        $logo_path = HOSPITAL_LOGO_PATH;
        
        if (file_exists($logo_path)) {
            $image_data = file_get_contents($logo_path);
            $base64 = base64_encode($image_data);
            $mime_type = mime_content_type($logo_path);
            return "data:{$mime_type};base64,{$base64}";
        }
        
        return '';
    }
}