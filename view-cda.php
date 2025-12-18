<?php
session_start();
include 'app/connect.php';

if (!isset($_GET['patient_id'])) {
    header('Location: patients.php');
    exit();
}

$patientId = $_GET['patient_id'];

// Get patient info
$query = $pdo->prepare('SELECT * FROM patient WHERE IDpat = ?');
$query->execute([$patientId]);
$patient = $query->fetch();

// Get CDA documents
$cdaQuery = $pdo->prepare('SELECT * FROM patient_cda WHERE patient_id = ? ORDER BY generation_date DESC');
$cdaQuery->execute([$patientId]);
$cdaDocuments = $cdaQuery->fetchAll();

$title = 'CDA - ' . $patient['prenom'] . ' ' . $patient['nom'];
$template = 'view-cda';
include 'layout.phtml';