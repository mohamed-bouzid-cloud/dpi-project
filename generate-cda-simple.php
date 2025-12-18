<?php
// generate-cda-simple.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'app/connect.php';

$patientId = $_POST['patient_id'] ?? $_GET['patient_id'] ?? '';

if (empty($patientId)) {
    die("Patient ID manquant");
}

// Get patient info
$query = $pdo->prepare('SELECT * FROM patient WHERE IDpat = ?');
$query->execute([$patientId]);
$patient = $query->fetch();

if (!$patient) {
    die("Patient non trouvé");
}

// Create CDA directory if it doesn't exist
$cdaDir = "data/patients/cda/" . $patientId . "/";
if (!is_dir($cdaDir)) {
    mkdir($cdaDir, 0777, true);
}

// Generate simple CDA XML
$currentDate = date('YmdHis');
$currentDateTime = date('Y-m-d H:i:s');
$documentId = uniqid('CDA_', true);

$cdaXml = '<?xml version="1.0" encoding="UTF-8"?>
<ClinicalDocument xmlns="urn:hl7-org:v3">
    <id root="' . $documentId . '"/>
    <title>Fiche Patient: ' . $patient['prenom'] . ' ' . $patient['nom'] . '</title>
    <effectiveTime value="' . $currentDate . '"/>
    <confidentialityCode code="N"/>
    <languageCode code="fr-FR"/>
    <recordTarget>
        <patientRole>
            <id extension="' . $patientId . '"/>
            <patient>
                <name>
                    <given>' . $patient['prenom'] . '</given>
                    <family>' . $patient['nom'] . '</family>
                </name>
                <birthTime value="' . date('Ymd', strtotime($patient['datenai'])) . '"/>
                <telecom value="tel:' . $patient['numtel'] . '"/>
                <addr>
                    <streetAddressLine>' . $patient['address'] . '</streetAddressLine>
                </addr>
            </patient>
        </patientRole>
    </recordTarget>
    <author>
        <time value="' . $currentDate . '"/>
        <assignedAuthor>
            <id extension="MED_' . $_SESSION['id'] . '"/>
            <assignedPerson>
                <name>Médecin Traitant</name>
            </assignedPerson>
        </assignedAuthor>
    </author>
    <component>
        <structuredBody>
            <component>
                <section>
                    <code code="34133-9" displayName="Summarization of episode note"/>
                    <title>Résumé Patient</title>
                    <text>
                        <content>Patient: ' . $patient['prenom'] . ' ' . $patient['nom'] . '</content>
                        <content>Date de naissance: ' . $patient['datenai'] . '</content>
                        <content>Téléphone: ' . $patient['numtel'] . '</content>
                        <content>Adresse: ' . $patient['address'] . '</content>
                        <content>Diagnostic: ' . ($patient['diagnostique'] ?? 'Non spécifié') . '</content>
                        <content>Correspondance: ' . ($patient['correspondance'] ?? 'Non spécifié') . '</content>
                        <content>Généré le: ' . $currentDateTime . '</content>
                    </text>
                </section>
            </component>
        </structuredBody>
    </component>
</ClinicalDocument>';

// Save XML file
$cdaFilename = "patient_" . $patientId . "_" . date('Ymd_His') . ".xml";
$cdaFilePath = $cdaDir . $cdaFilename;
file_put_contents($cdaFilePath, $cdaXml);

// Save metadata JSON
$metadata = [
    'patient_id' => $patientId,
    'document_id' => $documentId,
    'generation_date' => $currentDateTime,
    'file' => $cdaFilename
];

$jsonFilePath = $cdaDir . "metadata_" . $patientId . ".json";
file_put_contents($jsonFilePath, json_encode($metadata, JSON_PRETTY_PRINT));

// Insert into database
$insertCda = $pdo->prepare('
    INSERT INTO patient_cda 
    (patient_id, document_id, file_name, file_path, document_type, 
     title, cda_version, generation_date, status) 
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)
');

$insertCda->execute([
    $patientId,
    $documentId,
    $cdaFilename,
    $cdaFilePath,
    'patient_summary',
    'Fiche Patient: ' . $patient['prenom'] . ' ' . $patient['nom'],
    'CDA R2',
    'active'
]);

// Update patient record
$update = $pdo->prepare('UPDATE patient SET cda_generated = 1, last_cda_date = NOW() WHERE IDpat = ?');
$update->execute([$patientId]);

// Redirect back to patient page
header("Location: patient.php?id_patient=" . $patientId . "#cda");
exit();