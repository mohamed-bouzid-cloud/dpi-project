<?php
// view-cda-content.php - SIMPLIFIED VERSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'app/connect.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get parameters
$patient_id = $_GET['patient_id'] ?? '';
$document_id = $_GET['document_id'] ?? '';

// Debug output if test parameter is set
if (isset($_GET['test'])) {
    echo "Patient ID: " . htmlspecialchars($patient_id) . "<br>";
    echo "Document ID: " . htmlspecialchars($document_id) . "<br>";
    echo "Session ID: " . ($_SESSION['id'] ?? 'none') . "<br>";
    exit();
}

// Check authentication
if (!isset($_SESSION['id'])) {
    header('HTTP/1.0 401 Unauthorized');
    echo 'Accès non autorisé';
    exit();
}

// Validate parameters
if (empty($document_id) || empty($patient_id)) {
    header('HTTP/1.0 400 Bad Request');
    echo 'Paramètres manquants';
    exit();
}

try {
    // Get CDA document from database
    $query = $pdo->prepare('SELECT * FROM patient_cda WHERE document_id = ? AND patient_id = ?');
    $query->execute([$document_id, $patient_id]);
    $cda = $query->fetch();
    
    if (!$cda) {
        // Try to find any CDA file for this patient
        $cda_dir = "data/patients/cda/" . $patient_id . "/";
        $files = glob($cda_dir . "*.xml");
        
        if (empty($files)) {
            header('HTTP/1.0 404 Not Found');
            echo 'Document CDA non trouvé dans la base de données';
            exit();
        }
        
        // Use the most recent XML file
        $file_path = $files[0];
        $file_content = file_get_contents($file_path);
    } else {
        // Get file from database record
        $file_path = $cda['file_path'];
        
        if (!file_exists($file_path)) {
            header('HTTP/1.0 404 Not Found');
            echo 'Fichier physique non trouvé: ' . htmlspecialchars($file_path);
            exit();
        }
        
        $file_content = file_get_contents($file_path);
    }
    
    // Set appropriate headers for XML
    header('Content-Type: text/xml; charset=utf-8');
    header('Content-Length: ' . strlen($file_content));
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');
    
    // Output the XML content
    echo $file_content;
    
} catch (Exception $e) {
    header('HTTP/1.0 500 Internal Server Error');
    echo 'Erreur serveur: ' . htmlspecialchars($e->getMessage());
}