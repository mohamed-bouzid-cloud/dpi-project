<?php
// generate-pdf.php
session_start();
include 'app/connect.php';

// Check authentication
if (!isset($_SESSION['id'])) {
    die('Accès non autorisé');
}

$cda_id = $_GET['cda_id'] ?? 0;
$patient_id = $_GET['patient_id'] ?? $_SESSION['IDpat'] ?? '';

if (empty($cda_id) && empty($patient_id)) {
    die('Paramètres manquants');
}

// Get CDA document
if ($cda_id) {
    $query = $pdo->prepare("
        SELECT pc.*, p.prenom, p.nom, p.datenai, p.numtel, p.address 
        FROM patient_cda pc 
        LEFT JOIN patient p ON pc.patient_id = p.IDpat 
        WHERE pc.id = ?
    ");
    $query->execute([$cda_id]);
    $cda = $query->fetch();
} else {
    // Get latest CDA for patient
    $query = $pdo->prepare("
        SELECT pc.*, p.prenom, p.nom, p.datenai, p.numtel, p.address 
        FROM patient_cda pc 
        LEFT JOIN patient p ON pc.patient_id = p.IDpat 
        WHERE pc.patient_id = ? 
        ORDER BY pc.generation_date DESC 
        LIMIT 1
    ");
    $query->execute([$patient_id]);
    $cda = $query->fetch();
}

if (!$cda) {
    die('Document CDA non trouvé');
}

// Read XML content
$xml_content = '';
if (file_exists($cda['file_path'])) {
    $xml_content = file_get_contents($cda['file_path']);
}

// Create simplified HTML for PDF
$html_content = generatePdfHtml($cda, $xml_content);

// Generate PDF using TCPDF (requires TCPDF library)
require_once('tcpdf/tcpdf.php'); // You need to install TCPDF

class CDA_PDF extends TCPDF {
    // Page header
    public function Header() {
        // Logo
        $image_file = 'assets/logo.png';
        if (file_exists($image_file)) {
            $this->Image($image_file, 10, 10, 30, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
        // Title
        $this->SetFont('helvetica', 'B', 20);
        $this->Cell(0, 15, 'DOCUMENT CDA', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(20);
    }

    // Page footer
    public function Footer() {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        // Page number
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(0, 10, date('d/m/Y H:i:s'), 0, false, 'R', 0, '', 0, false, 'T', 'M');
    }
}

// Create new PDF document
$pdf = new CDA_PDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Système Médical');
$pdf->SetAuthor('Médecin Traitant');
$pdf->SetTitle('CDA - ' . $cda['prenom'] . ' ' . $cda['nom']);
$pdf->SetSubject('Document CDA');
$pdf->SetKeywords('CDA, HL7, Médical, Patient');

// Set default header data
$pdf->SetHeaderData('', 0, 'DOCUMENT CDA', "Patient: " . $cda['prenom'] . ' ' . $cda['nom']);

// Set margins
$pdf->SetMargins(15, 25, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 25);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 10);

// Add content
$pdf->writeHTML($html_content, true, false, true, false, '');

// Close and output PDF document
$pdf->Output('cda_' . $cda['patient_id'] . '_' . date('Ymd_His') . '.pdf', 'D');

exit();

// Function to generate HTML for PDF
function generatePdfHtml($cda, $xml_content) {
    $html = '
    <style>
        .header { background-color: #f8f9fa; padding: 10px; margin-bottom: 20px; border: 1px solid #dee2e6; }
        .section { margin-bottom: 15px; }
        .section-title { background-color: #007bff; color: white; padding: 5px 10px; font-weight: bold; }
        .section-content { padding: 10px; border: 1px solid #dee2e6; border-top: none; }
        .field { margin-bottom: 8px; }
        .field-label { font-weight: bold; color: #495057; }
        .field-value { color: #212529; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        table, th, td { border: 1px solid #dee2e6; }
        th { background-color: #f8f9fa; padding: 8px; text-align: left; }
        td { padding: 8px; }
        .xml-content { font-family: monospace; font-size: 9px; background-color: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; overflow-wrap: break-word; }
    </style>
    
    <div class="header">
        <h2>DOCUMENT CDA - Fiche Patient</h2>
        <p>Document ID: ' . htmlspecialchars($cda['document_id']) . '</p>
    </div>
    
    <div class="section">
        <div class="section-title">Informations Patient</div>
        <div class="section-content">
            <div class="field">
                <span class="field-label">Nom Complet:</span>
                <span class="field-value">' . htmlspecialchars($cda['prenom'] . ' ' . $cda['nom']) . '</span>
            </div>
            <div class="field">
                <span class="field-label">Date de Naissance:</span>
                <span class="field-value">' . htmlspecialchars($cda['datenai']) . '</span>
            </div>
            <div class="field">
                <span class="field-label">Téléphone:</span>
                <span class="field-value">' . htmlspecialchars($cda['numtel']) . '</span>
            </div>
            <div class="field">
                <span class="field-label">Adresse:</span>
                <span class="field-value">' . htmlspecialchars($cda['address']) . '</span>
            </div>
            <div class="field">
                <span class="field-label">ID Patient:</span>
                <span class="field-value">' . htmlspecialchars($cda['patient_id']) . '</span>
            </div>
        </div>
    </div>
    
    <div class="section">
        <div class="section-title">Informations Document CDA</div>
        <div class="section-content">
            <table>
                <tr>
                    <th>Type de Document</th>
                    <td>' . htmlspecialchars($cda['document_type']) . '</td>
                </tr>
                <tr>
                    <th>Titre</th>
                    <td>' . htmlspecialchars($cda['title']) . '</td>
                </tr>
                <tr>
                    <th>Version CDA</th>
                    <td>' . htmlspecialchars($cda['cda_version']) . '</td>
                </tr>
                <tr>
                    <th>Date de Génération</th>
                    <td>' . htmlspecialchars($cda['generation_date']) . '</td>
                </tr>
                <tr>
                    <th>Statut</th>
                    <td>' . htmlspecialchars($cda['status']) . '</td>
                </tr>
                <tr>
                    <th>Fichier</th>
                    <td>' . htmlspecialchars($cda['file_name']) . '</td>
                </tr>
            </table>
        </div>
    </div>';
    
    // Add XML preview if available
    if (!empty($xml_content)) {
        $html .= '
        <div class="section">
            <div class="section-title">Contenu XML CDA (Extrait)</div>
            <div class="section-content">
                <div class="xml-content">' . htmlspecialchars(substr($xml_content, 0, 2000)) . '...</div>
                <p><small>Document complet disponible dans le fichier XML</small></p>
            </div>
        </div>';
    }
    
    $html .= '
    <div class="section">
        <div class="section-title">Métadonnées</div>
        <div class="section-content">
            <table>
                <tr>
                    <th>Généré le</th>
                    <td>' . date('d/m/Y H:i:s') . '</td>
                </tr>
                <tr>
                    <th>Format</th>
                    <td>PDF - Document CDA HL7 R2</td>
                </tr>
                <tr>
                    <th>Usage</th>
                    <td>Documentation médicale - Usage professionnel uniquement</td>
                </tr>
            </table>
        </div>
    </div>
    
    <div style="margin-top: 30px; padding-top: 10px; border-top: 1px solid #dee2e6; font-size: 9px; color: #6c757d;">
        <p>Document généré automatiquement par le système médical</p>
        <p>HL7 CDA R2 - Format standardisé d\'échange de documents cliniques</p>
        <p>Confidential: Ce document contient des informations médicales confidentielles</p>
    </div>';
    
    return $html;
}