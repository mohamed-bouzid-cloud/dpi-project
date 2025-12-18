<?php
session_start();
include 'app/connect.php';

header('Content-Type: application/json');

if (!isset($_GET['patient_id'])) {
    echo json_encode(['success' => false, 'message' => 'Patient ID requis']);
    exit();
}

$patientId = $_GET['patient_id'];

// Get patient information
$query = $pdo->prepare('SELECT * FROM patient WHERE IDpat = ?');
$query->execute([$patientId]);
$patient = $query->fetch();

if (!$patient) {
    echo json_encode(['success' => false, 'message' => 'Patient non trouvé']);
    exit();
}

// Include the CDA generation function from add.php
function generateCDADocument($patientId, $firstName, $lastName, $birthDate, $phone, $address, $diagnosis, $correspondence) {
    // Same function as in add.php
    // ... copy the entire function here ...
}

// Generate CDA
$result = generateCDADocument(
    $patient['IDpat'],
    $patient['prenom'],
    $patient['nom'],
    $patient['datenai'],
    $patient['numtel'],
    $patient['address'],
    $patient['diagnostique'],
    $patient['correspondance']
);

// Update patient record
$update = $pdo->prepare('UPDATE patient SET cda_generated = 1, last_cda_date = NOW() WHERE IDpat = ?');
$update->execute([$patientId]);

echo json_encode([
    'success' => true,
    'message' => 'CDA généré avec succès',
    'document_id' => $result['document_id'],
    'file_path' => $result['xml_path']
]);