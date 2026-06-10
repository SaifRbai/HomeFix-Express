<?php
// ajax/contact_send.php — Enregistre un message de contact
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$nom     = trim($_POST['nom']     ?? '');
$email   = trim($_POST['email']   ?? '');
$sujet   = trim($_POST['sujet']   ?? '');
$message = trim($_POST['message'] ?? '');

// Validation
if (!$nom || !$email || !$sujet || !$message) {
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
    exit;
}
if (mb_strlen($message) < 10) {
    echo json_encode(['success' => false, 'message' => 'Le message doit comporter au moins 10 caractères.']);
    exit;
}
if (mb_strlen($message) > 1000) {
    echo json_encode(['success' => false, 'message' => 'Le message ne peut pas dépasser 1000 caractères.']);
    exit;
}

// Rate limiting : max 3 messages par IP par heure
if (!rateLimit('contact_' . ($_SERVER['REMOTE_ADDR'] ?? ''), 3, 3600)) {
    echo json_encode(['success' => false, 'message' => 'Trop de messages envoyés. Veuillez patienter avant de réessayer.']);
    exit;
}

try {
    $pdo = getPDO();
    $idUtilisateur = isLoggedIn() ? (int)$_SESSION['user_id'] : null;
    $st  = $pdo->prepare('INSERT INTO contacts (id_utilisateur, nom, email, sujet, message) VALUES (?, ?, ?, ?, ?)');
    $st->execute([$idUtilisateur, $nom, $email, $sujet, $message]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur. Veuillez réessayer.']);
}
