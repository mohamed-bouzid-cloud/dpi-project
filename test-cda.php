<?php
// check-cda.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'app/connect.php';

$patientId = $_GET['patient_id'] ?? '';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Diagnostic CDA</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Diagnostic CDA pour Patient: $patientId</h1>";

if (empty($patientId)) {
    echo "<p class='error'>Patient ID manquant</p>";
    exit();
}

// 1. Check patient exists
$query = $pdo->prepare('SELECT * FROM patient WHERE IDpat = ?');
$query->execute([$patientId]);
$patient = $query->fetch();

if (!$patient) {
    echo "<p class='error'>Patient non trouvé en base de données</p>";
    exit();
}

echo "<h2>1. Informations Patient</h2>";
echo "<p>Nom: " . $patient['prenom'] . " " . $patient['nom'] . "</p>";
echo "<p>ID: " . $patient['IDpat'] . "</p>";

// 2. Check CDA directory
$cdaDir = "data/patients/cda/" . $patientId . "/";
echo "<h2>2. Répertoire CDA</h2>";
echo "<p>Chemin: $cdaDir</p>";

if (is_dir($cdaDir)) {
    echo "<p class='success'>✓ Le répertoire existe</p>";
    
    // List files
    $files = scandir($cdaDir);
    $fileCount = count($files) - 2;
    echo "<p>Nombre de fichiers: $fileCount</p>";
    
    if ($fileCount > 0) {
        echo "<table><tr><th>Fichier</th><th>Taille</th><th>Dernière modif</th><th>Lien</th></tr>";
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                $filePath = $cdaDir . $file;
                $size = filesize($filePath);
                $modified = date('Y-m-d H:i:s', filemtime($filePath));
                echo "<tr>";
                echo "<td>$file</td>";
                echo "<td>" . round($size/1024, 2) . " KB</td>";
                echo "<td>$modified</td>";
                echo "<td><a href='$filePath' target='_blank'>Ouvrir</a></td>";
                echo "</tr>";
            }
        }
        echo "</table>";
    }
} else {
    echo "<p class='error'>✗ Le répertoire n'existe pas</p>";
    
    // Try to create it
    if (mkdir($cdaDir, 0777, true)) {
        echo "<p class='success'>✓ Répertoire créé avec succès</p>";
    } else {
        echo "<p class='error'>✗ Impossible de créer le répertoire</p>";
    }
}

// 3. Check database records
echo "<h2>3. Base de données (table patient_cda)</h2>";
try {
    $query = $pdo->prepare("SELECT * FROM patient_cda WHERE patient_id = ?");
    $query->execute([$patientId]);
    $cdas = $query->fetchAll();
    
    echo "<p>Nombre d'enregistrements: " . count($cdas) . "</p>";
    
    if (count($cdas) > 0) {
        echo "<table><tr><th>ID</th><th>Document ID</th><th>Fichier</th><th>Chemin</th><th>Existe</th></tr>";
        foreach ($cdas as $cda) {
            $exists = file_exists($cda['file_path']) ? '✓' : '✗';
            $existsClass = file_exists($cda['file_path']) ? 'success' : 'error';
            echo "<tr>";
            echo "<td>{$cda['id']}</td>";
            echo "<td>{$cda['document_id']}</td>";
            echo "<td>{$cda['file_name']}</td>";
            echo "<td>{$cda['file_path']}</td>";
            echo "<td class='$existsClass'>$exists</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p class='error'>Erreur: " . $e->getMessage() . "</p>";
}

// 4. Test CDA generation
echo "<h2>4. Test de Génération CDA</h2>";
echo "<form method='POST' action='generate-cda-simple.php'>
    <input type='hidden' name='patient_id' value='$patientId'>
    <button type='submit' class='btn btn-primary'>Générer un CDA de test</button>
</form>";

echo "</body></html>";