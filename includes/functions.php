<?php
// includes/functions.php — Helpers globaux

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
    session_start();
}

// Définir la locale en français pour les dates
setlocale(LC_TIME, 'fr_FR.UTF8', 'fr_FR', 'fra');
date_default_timezone_set('Africa/Tunis');

/** Nettoyer une chaîne pour affichage HTML */
function clean(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

/** Redirection HTTP */
function redirect(string $url): void {
    if (ob_get_level()) ob_end_clean();
    header('Location: ' . $url);
    exit;
}

/** Stocker un message flash en session */
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

/** Récupérer et supprimer le message flash */
function getFlash(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/** Afficher le flash HTML */
function showFlash(): void {
    $f = getFlash();
    if (!$f) return;
    $colors = [
        'success' => 'background:#ECFDF5;color:#065F46;border-color:#10B981',
        'error'   => 'background:#FEF2F2;color:#991B1B;border-color:#EF4444',
        'info'    => 'background:#EFF6FF;color:#1E40AF;border-color:#3B82F6',
        'warning' => 'background:#FFFBEB;color:#92400E;border-color:#F59E0B',
    ];
    $style = $colors[$f['type']] ?? $colors['info'];
    echo '<div style="'.$style.';border:1px solid;border-radius:10px;padding:12px 18px;margin:16px 0;font-size:14px;font-weight:500">'.clean($f['msg']).'</div>';
}

/** L'utilisateur est-il connecté ? */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

/** Requiert la connexion, sinon redirige */
function requireLogin(): void {
    if (!isLoggedIn()) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
        redirect(BASE_URL . '/auth/login.php?redirect=' . $redirect);
    }
    
    // Vérifier si l'utilisateur est toujours actif
    $user = getCurrentUser();
    if (!$user) {
        // L'utilisateur est connecté en session mais n'existe plus ou est banni
        session_destroy();
        redirect(BASE_URL . '/auth/login.php?error=account_disabled');
    }
}

/** Requiert un rôle précis */
function requireRole(string $role): void {
    requireLogin(); // Assure que l'utilisateur est connecté

    // On utilise toujours le rôle stocké en session pour les validations de haut niveau.
    // La vérification fine sur l'acteur spécifique (clients.id, etc.) se fait dans les fonctions de haut niveau (ex: getCurrentUser, ou fonctions d'actions spécifiques).
    if (($_SESSION['role'] ?? '') !== $role) {
        redirect(BASE_URL . '/errors/403.php');
    }
}

/** Retourne les infos de l'utilisateur connecté (avec cache session) */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    if (!empty($_SESSION['user_cache'])) return $_SESSION['user_cache'];
    
    $pdo = getPDO();
    $userId = $_SESSION['user_id'];
    
    // Récupérer le rôle d'abord
    $stRole = $pdo->prepare('SELECT role FROM utilisateurs WHERE id=? AND actif=1');
    $stRole->execute([$userId]);
    $role = $stRole->fetchColumn();
    
    if (!$role) return null;
    
    // Requête conditionnelle selon le rôle
    $sql = '';
    if ($role === 'client') {
        $sql = 'SELECT u.id as id_utilisateur, u.email, u.role, u.actif, c.* 
                FROM utilisateurs u 
                JOIN clients c ON c.id_utilisateur = u.id 
                WHERE u.id = ?';
    } elseif ($role === 'prestataire') {
        $sql = 'SELECT u.id as id_utilisateur, u.email, u.role, u.actif, p.* 
                FROM utilisateurs u 
                JOIN prestataires p ON p.id_utilisateur = u.id 
                WHERE u.id = ?';
    } elseif ($role === 'admin') {
        $sql = 'SELECT u.id as id_utilisateur, u.email, u.role, u.actif, a.* 
                FROM utilisateurs u 
                JOIN admins a ON a.id_utilisateur = u.id 
                WHERE u.id = ?';
    }
    
    if (!$sql) return null;
    
    $st = $pdo->prepare($sql);
    $st->execute([$userId]);
    $u = $st->fetch();
    
    if ($u) {
        // Note : $u['id'] est ici l'ID de la table spécifique (clients.id, prestataires.id, etc.)
        // C'est ce qu'on veut car les relations (demandes.id_client, etc.) utilisent désormais cet ID.
        $_SESSION['user_cache'] = $u;
        // Stocker l'ID spécifique de l'acteur (client, prestataire, admin) en session
        // $u['id'] contient déjà l'ID de la table spécifique (clients.id, etc.) grâce à la requête SQL.
        $_SESSION['actor_id'] = $u['id']; 
    }
    return $u ?: null;
}

/** Retourne l'URL publique d'une photo de profil (cherche dans images/ puis uploads/profils/) */
function getPhotoUrl(?string $photo): ?string {
    if (!$photo) return null;
    if (file_exists(BASE_PATH . '/images/' . $photo))         return BASE_URL . '/images/' . $photo;
    if (file_exists(BASE_PATH . '/uploads/profils/' . $photo)) return BASE_URL . '/uploads/profils/' . $photo;
    return null;
}

function getServiceImageUrl(?string $image): ?string {
    if (!$image) return null;
    if (file_exists(BASE_PATH . '/images/' . $image))           return BASE_URL . '/images/' . $image;
    if (file_exists(BASE_PATH . '/uploads/services/' . $image)) return BASE_URL . '/uploads/services/' . $image;
    return null;
}

/** Générer un token CSRF */
function generateToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Vérifier un token CSRF */
function verifyToken(string $token): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** Champ CSRF caché prêt pour les formulaires */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="'.generateToken().'">';
}

/** Calculer la pagination */
function paginate(int $total, int $perPage, int $current): array {
    $pages  = (int)ceil($total / $perPage);
    $current = max(1, min($current, $pages));
    $offset = ($current - 1) * $perPage;
    return [
        'offset'  => $offset,
        'pages'   => $pages,
        'current' => $current,
        'hasPrev' => $current > 1,
        'hasNext' => $current < $pages,
        'total'   => $total,
    ];
}

/** Afficher "il y a X" */
function timeAgo(string $date): string {
    $diff = time() - strtotime($date);
    if ($diff < 60)    return 'à l\'instant';
    if ($diff < 3600)  return 'il y a ' . floor($diff/60) . ' min';
    if ($diff < 86400) return 'il y a ' . floor($diff/3600) . ' h';
    if ($diff < 604800)return 'il y a ' . floor($diff/86400) . ' j';
    return date('d/m/Y', strtotime($date));
}

/** Formater un prix tunisien */
function formatPrice(float $p): string {
    return number_format($p, 2, ',', ' ') . ' DT';
}

/** Initiales d'un nom */
function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $ini ?: '?';
}

/** Couleur avatar déterministe */
function avatarColor(string $name): array {
    $palette = [
        ['#DBE8FE','#1D4FD7'],['#FFEDD5','#C2410C'],['#CCFBF1','#0F766E'],
        ['#FFE4E6','#BE123C'],['#EDE9FE','#6D28D9'],['#FEF3C7','#B45309'],
    ];
    return $palette[ord($name) % count($palette)];
}

/** Étoiles HTML */
function renderStars(float $note, bool $showNum = true, int $count = 0): string {
    $full  = (int)round($note);
    $stars = str_repeat('<span style="color:var(--orange-500)">★</span>', $full)
           . str_repeat('<span style="color:var(--neutral-300)">★</span>', 5 - $full);
    $html  = '<span class="stars">' . $stars;
    if ($showNum) $html .= ' <b class="text-primary">' . number_format($note, 1, ',', ' ') . '</b>';
    if ($count)   $html .= ' <span class="count">· ' . $count . ' avis</span>';
    return $html . '</span>';
}

/** Requiert que le token CSRF POST soit valide, sinon abort */
function requireCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyToken($token)) {
        http_response_code(403);
        die('Jeton CSRF invalide.');
    }
}
