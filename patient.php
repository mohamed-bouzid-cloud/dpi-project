<?php
// patient.php - ULTRA SIMPLIFIED
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'app/connect.php';

// Get patient ID
$patientId = $_GET['id_patient'] ?? '';
if (empty($patientId)) {
    header('Location: index.php');
    exit();
}

$_SESSION['IDpat'] = $patientId;

// Get patient info
$query = $pdo->prepare('SELECT * FROM patient WHERE IDpat = ?');
$query->execute([$patientId]);
$patient = $query->fetch();

if (!$patient) {
    header('Location: index.php');
    exit();
}

// Get notes
$notequery = $pdo->prepare('SELECT *, LEFT(Note, 50) as Excerpt FROM note WHERE ID_patient = ?');
$notequery->execute([$patientId]);
$notes = $notequery->fetchAll();

// Get CDA documents
$cdaQuery = $pdo->prepare('SELECT * FROM patient_cda WHERE patient_id = ? ORDER BY generation_date DESC');
$cdaQuery->execute([$patientId]);
$cdaDocuments = $cdaQuery->fetchAll();

// Define directories
$updirim = "data/patients/image/" . $patientId . "/";
$updirdoc = "data/patients/document/" . $patientId . "/";
$updirzip = "data/patients/zip/" . $patientId . "/";
$updirvid = "data/patients/video/" . $patientId . "/";
$updircda = "data/patients/cda/" . $patientId . "/";

// Handle CDA upload - SIMPLIFIED
if (isset($_POST['upload_cda']) && isset($_FILES['cdaFile'])) {
    $cdaFile = $_FILES['cdaFile'];
    if ($cdaFile['error'] === UPLOAD_ERR_OK) {
        $fileName = basename($cdaFile['name']);
        $fileTmp = $cdaFile['tmp_name'];
        
        // Create CDA directory if it doesn't exist
        if (!is_dir($updircda)) {
            mkdir($updircda, 0777, true);
        }
        
        $fileDestination = $updircda . $fileName;
        
        if (move_uploaded_file($fileTmp, $fileDestination)) {
            // Insert into database
            $insertCda = $pdo->prepare('
                INSERT INTO patient_cda 
                (patient_id, document_id, file_name, file_path, document_type, 
                 title, cda_version, generation_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)
            ');
            
            $documentId = uniqid('CDA_', true);
            $insertCda->execute([
                $patientId,
                $documentId,
                $fileName,
                $fileDestination,
                'uploaded',
                'Document téléchargé: ' . $fileName,
                'CDA R2',
                'active'
            ]);
            
            // Refresh CDA list
            $cdaQuery->execute([$patientId]);
            $cdaDocuments = $cdaQuery->fetchAll();
        }
    }
}

$title = 'Patient ' . $patient['prenom'] . ' ' . $patient['nom'];
$template = 'patient';
include 'layout.phtml';