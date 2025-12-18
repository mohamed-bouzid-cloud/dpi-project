<?php
include 'app/connect.php';
session_start();
$_SESSION['id'] = 2;

// Gestion des actions
$action = $_GET['action'] ?? 'home';

// Initialiser les variables
$template = 'index';
$title = 'Accueil';
$patients = [];
$rendezvous_list = [];

switch($action) {
    case 'home':
        $query = $pdo->prepare('SELECT * FROM patient');
        $query->execute();
        $patients = $query->fetchAll(); 
        $query->closeCursor();
        $template = 'index';
        $title = 'Accueil';
        break;
        
    case 'add_rendezvous_form':
        $template = 'rendezvous_form';
        $title = 'Prise de Rendez-vous';
        break;
        
    case 'add_rendezvous':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $patient_nom = $_POST['nom'] ?? '';
                $patient_prenom = $_POST['prenom'] ?? '';
                $patient_email = $_POST['email'] ?? '';
                $patient_telephone = $_POST['telephone'] ?? '';
                $medecin = $_POST['medecin'] ?? '';
                $date_rendezvous = $_POST['date_rdv'] ?? '';
                $heure_rendezvous = $_POST['heure_rdv'] ?? '';
                $motif = $_POST['motif'] ?? '';
                $notes = $_POST['notes'] ?? '';
                
                if (empty($patient_nom) || empty($patient_prenom) || empty($patient_email) || empty($medecin)) {
                    throw new Exception("Tous les champs obligatoires doivent être remplis.");
                }
                
                $specialites = [
                    'Dr. Aymen' => 'Neurologie',
                    'Dr. Sarah Smith' => 'Psychiatrie',
                    'Dr. Michael Johnson' => 'Neurochirurgie', 
                    'Dr. Emily Brown' => 'Pédopsychiatrie'
                ];
                $specialite = $specialites[$medecin] ?? 'Neurologie';
                
                $checkTable = $pdo->query("SHOW TABLES LIKE 'rendez_vous'");
                if ($checkTable->rowCount() == 0) {
                    throw new Exception("La table 'rendez_vous' n'existe pas encore.");
                }
                
                $query = $pdo->prepare(
                    'INSERT INTO rendez_vous (patient_nom, patient_prenom, patient_email, patient_telephone, 
                                             medecin, specialite, date_rendezvous, heure_rendezvous, 
                                             motif, notes, statut) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "en_attente")'
                );
                
                $success = $query->execute([
                    $patient_nom, $patient_prenom, $patient_email, $patient_telephone,
                    $medecin, $specialite, $date_rendezvous, $heure_rendezvous,
                    $motif, $notes
                ]);
                
                if ($success) {
                    $_SESSION['message'] = 'Rendez-vous enregistré avec succès!';
                    header('Location: index.php?action=list_rendezvous');
                    exit;
                } else {
                    throw new Exception('Erreur lors de l\'enregistrement');
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                $template = 'rendezvous_form';
                $title = 'Prise de Rendez-vous - Erreur';
            }
        }
        break;
        
    case 'list_rendezvous':
        try {
            $checkTable = $pdo->query("SHOW TABLES LIKE 'rendez_vous'");
            if ($checkTable->rowCount() == 0) {
                throw new Exception("La table 'rendez_vous' n'existe pas encore.");
            }
            
            $query = $pdo->prepare('SELECT * FROM rendez_vous ORDER BY date_rendezvous DESC, heure_rendezvous DESC');
            $query->execute();
            $rendezvous_list = $query->fetchAll();
            $query->closeCursor();
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $rendezvous_list = [];
        }
        
        $template = 'rendezvous_list';
        $title = 'Liste des Rendez-vous';
        break;
        
    case 'delete_rendezvous':
        if (isset($_GET['id'])) {
            try {
                $query = $pdo->prepare('DELETE FROM rendez_vous WHERE id = ?');
                $query->execute([$_GET['id']]);
                $_SESSION['message'] = 'Rendez-vous supprimé avec succès';
            } catch (Exception $e) {
                $_SESSION['error'] = 'Erreur lors de la suppression: ' . $e->getMessage();
            }
        }
        header('Location: index.php?action=list_rendezvous');
        exit;
}

// Messages
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Vérifier que le template existe
$template_file = 'app/views/' . $template . '.phtml';
if (!file_exists($template_file)) {
    die("Template non trouvé: $template_file");
}

include 'layout.phtml';