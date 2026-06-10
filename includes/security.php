<?php
// includes/security.php — Sécurité : upload, rate-limit, log

/**
 * Sécuriser un upload de fichier image
 * Retourne le nom du fichier sauvegardé, ou false en cas d'erreur
 */
function securizeUpload(array $file, array $allowedMimes, int $maxSize, string $destDir): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > $maxSize)         return false;

    // Vérifier le MIME réel
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);
    if (!in_array($realMime, $allowedMimes, true)) return false;

    // Extension depuis MIME
    $ext = match($realMime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => false,
    };
    if (!$ext) return false;

    if (!is_dir($destDir)) mkdir($destDir, 0755, true);

    $filename = uniqid('img_', true) . '.' . $ext;
    $dest     = rtrim($destDir, '/') . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) return false;

    return $filename;
}

/**
 * Rate-limiting basé sur session
 * Retourne true si la requête est autorisée
 */
function rateLimit(string $key, int $maxRequests, int $windowSeconds): bool {
    $now     = time();
    $sKey    = 'rl_' . $key;
    $wKey    = 'rl_w_' . $key;

    if (!isset($_SESSION[$wKey]) || ($now - $_SESSION[$wKey]) > $windowSeconds) {
        $_SESSION[$wKey] = $now;
        $_SESSION[$sKey] = 0;
    }
    $_SESSION[$sKey]++;
    return $_SESSION[$sKey] <= $maxRequests;
}

/**
 * Logger une action admin
 */
function logAction(string $action, string $details = ''): void {
    try {
        $pdo = getPDO();
        // Assurer que nous avons un ID d'admin valide en session (via actor_id)
        $adminId = $_SESSION['actor_id'] ?? null; 
        if (!$adminId || $_SESSION['role'] !== 'admin') {
            // Ne pas logger si ce n'est pas un admin ou si l'ID est manquant
            return;
        }
        $st  = $pdo->prepare('INSERT INTO logs_admin (id_admin, action, cible) VALUES (?,?,?)');
        $st->execute([$adminId, $action, $details]);
    } catch (Exception $e) {
        // Silencieux
    }
}
