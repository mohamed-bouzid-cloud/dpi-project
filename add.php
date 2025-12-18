<?php
// add.php - FIXED VERSION
// Don't call session_start() here if it's already called in layout.phtml
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'app/connect.php';
include 'cda-functions.php';  // Include the shared function file

$query = $pdo->prepare('SELECT IDpat FROM patient');
$query->execute();
$id = $query->fetchAll(); 
$query->closeCursor();

$erreur = ''; // Initialize error variable

if (isset($_POST['enregistrer'])) {
    do {
        $cin = uniqid();
    } while(in_array($cin, $id));
    
    // Get form data with proper variable names
    $nom = htmlspecialchars($_POST['nom'] ?? '');
    $prenom = htmlspecialchars($_POST['pnom'] ?? '');
    $numtel = htmlspecialchars($_POST['numtel'] ?? '');
    $datenaiss = htmlspecialchars($_POST['datenaiss'] ?? '');
    
    // Handle optional fields
    $correspondance = !empty($_POST['correspondance']) ? 
                      htmlspecialchars($_POST['correspondance']) : 
                      "Pas de correspondance";
    
    $diagnostique = !empty($_POST['diagnostique']) ? 
                    htmlspecialchars($_POST['diagnostique']) : 
                    "Pas de diagnostique";
    
    $address = !empty($_POST['adress']) ? 
               htmlspecialchars($_POST['adress']) : 
               "Pas d'address";
    
    // Validate required fields
    if (!empty($nom) && !empty($prenom) && !empty($numtel) && !empty($datenaiss)) {
        
        // Insert patient into database
        $insertpat = $pdo->prepare('
            INSERT INTO patient 
            (IDpat, IDmed, prenom, nom, datenai, address, numtel, diagnostique, correspondance) 
            VALUES (:ID, :IDmed, :prenom, :nom, :datenai, :address, :numtel, :diagnostique, :correspondance)
        ');
        
        $insertpat->execute([
            "ID" => $cin, 
            "IDmed" => $_SESSION['id'], 
            "prenom" => $prenom, 
            "nom" => $nom, 
            "datenai" => $datenaiss,
            "address" => $address,
            "numtel" => $numtel, 
            "diagnostique" => $diagnostique,
            "correspondance" => $correspondance
        ]);
        
        $_SESSION['IDpat'] = $cin;
        
        // Create directories
        $directories = [
            "data/patients/image/" . $cin,
            "data/patients/document/" . $cin,
            "data/patients/zip/" . $cin,
            "data/patients/video/" . $cin,
            "data/patients/cda/" . $cin
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
        }
        
        // Generate CDA document - USE LOCAL VARIABLES from above
        $cdaResult = generateCDADocument(
            $cin,           // patientId
            $prenom,        // firstName (use $prenom from form)
            $nom,           // lastName (use $nom from form)
            $datenaiss,     // birthDate (use $datenaiss from form)
            $numtel,        // phone (use $numtel from form)
            $address,       // address (use $address from form)
            $diagnostique,  // diagnosis (use $diagnostique from form)
            $correspondance // correspondence (use $correspondance from form)
        );
        
        // Update patient record to mark CDA as generated
        $update = $pdo->prepare('UPDATE patient SET cda_generated = 1, last_cda_date = NOW() WHERE IDpat = ?');
        $update->execute([$cin]);
        
        // Insert CDA metadata into database
        if (isset($cdaResult['document_id'])) {
            $insertCda = $pdo->prepare('
                INSERT INTO patient_cda 
                (patient_id, document_id, file_name, file_path, document_type, 
                 title, cda_version, generation_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)
            ');
            
            $insertCda->execute([
                $cin,
                $cdaResult['document_id'],
                basename($cdaResult['xml_path']),
                $cdaResult['xml_path'],
                'patient_registration',
                'Fiche Patient: ' . $prenom . ' ' . $nom,
                'CDA R2',
                'active'
            ]);
        }
        
        // Redirect to patient page
        header("Location: patient.php?id_patient=" . $cin);
        exit();
        
    } else {
        $erreur = "Vérifier les champs requis (Nom, Prénom, Téléphone, Date de naissance)";
    }
}

$title = 'Ajouter Patient';
$template = 'add';
include 'layout.phtml';