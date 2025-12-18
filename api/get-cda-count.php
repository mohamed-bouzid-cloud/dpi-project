<?php
// api/get-cda-count.php
session_start();
include '../app/connect.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié', 'count' => 0]);
    exit();
}

// Get patient ID from GET or session
$patient_id = $_GET['patient_id'] ?? $_SESSION['IDpat'] ?? '';

if (empty($patient_id)) {
    echo json_encode(['success' => false, 'error' => 'ID patient manquant', 'count' => 0]);
    exit();
}

try {
    // Count CDA documents
    $query = $pdo->prepare("SELECT COUNT(*) as count FROM patient_cda WHERE patient_id = ?");
    $query->execute([$patient_id]);
    $result = $query->fetch();
    
    // Count by status
    $statusQuery = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM patient_cda 
        WHERE patient_id = ? 
        GROUP BY status
    ");
    $statusQuery->execute([$patient_id]);
    $statusCounts = $statusQuery->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Count by document type
    $typeQuery = $pdo->prepare("
        SELECT document_type, COUNT(*) as count 
        FROM patient_cda 
        WHERE patient_id = ? 
        GROUP BY document_type
    ");
    $typeQuery->execute([$patient_id]);
    $typeCounts = $typeQuery->fetchAll(PDO::FETCH_KEY_PAIR);
    
    echo json_encode([
        'success' => true,
        'count' => $result['count'] ?? 0,
        'status_counts' => $statusCounts,
        'type_counts' => $typeCounts,
        'patient_id' => $patient_id
    ]);
    
} catch (PDOException $e) {
    error_log("CDA count error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'Erreur base de données', 
        'count' => 0
    ]);
}