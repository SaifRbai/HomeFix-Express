<?php
// ajax/recherche_live.php — Retourne les prestataires en JSON pour le polling temps réel
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getPDO();

$q       = trim($_GET['q']      ?? '');
$catId   = (int)($_GET['cat']   ?? 0);
$ville   = trim($_GET['ville']  ?? '');
$prixMax = isset($_GET['prix'])   ? (int)$_GET['prix']   : 100;
$noteMin = isset($_GET['rating']) ? (float)$_GET['rating']: 0;
$typeF   = $_GET['type']          ?? 'all';
$triF    = $_GET['tri']           ?? 'note_desc';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$where  = ['p.valide = 1', 'u.actif = 1', 'p.tarif_base <= ?'];
$params = [$prixMax];

if ($q) {
    $where[]  = '(p.nom LIKE ? OR p.bio LIKE ? OR p.localisation LIKE ?
                  OR EXISTS(SELECT 1 FROM services sv
                            LEFT JOIN categories cv ON cv.id = sv.id_categorie
                            WHERE sv.id_prestataire = p.id AND sv.actif = 1
                            AND (sv.titre LIKE ? OR sv.description LIKE ? OR cv.nom LIKE ?)))';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($catId) {
    $where[]  = 'EXISTS(SELECT 1 FROM services s2 WHERE s2.id_prestataire=p.id AND s2.id_categorie=? AND s2.actif=1)';
    $params[] = $catId;
}
if ($ville) {
    $where[]  = 'p.localisation LIKE ?';
    $params[] = "%$ville%";
}
if ($noteMin > 0) {
    $where[] = 'p.note_moyenne >= ?';
    $params[] = $noteMin;
}
if ($typeF === 'ind') { $where[] = "p.type='individu'"; }
if ($typeF === 'ag')  { $where[] = "p.type='agence'"; }

$orderBy = match($triF) {
    'prix_asc'  => 'p.tarif_base ASC',
    'prix_desc' => 'p.tarif_base DESC',
    'note_desc' => 'p.note_moyenne DESC',
    default     => 'p.note_moyenne DESC, p.nombre_avis DESC',
};

$whereStr = implode(' AND ', $where);
$baseSQL  = "FROM prestataires p JOIN utilisateurs u ON u.id = p.id_utilisateur WHERE $whereStr";

$totalRow = $pdo->prepare("SELECT COUNT(*) $baseSQL");
$totalRow->execute($params);
$total = (int)$totalRow->fetchColumn();

$offset = ($page - 1) * $perPage;
$st = $pdo->prepare("
    SELECT p.id, p.nom, p.photo, p.type, p.tarif_base, p.localisation,
           p.note_moyenne, p.nombre_avis, p.bio,
           (SELECT c.nom FROM categories c JOIN services s ON s.id_categorie=c.id
            WHERE s.id_prestataire=p.id AND s.actif=1 LIMIT 1) AS categorie
    $baseSQL
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");
$st->execute($params);
$rows = $st->fetchAll();

$prestataires = [];
foreach ($rows as $p) {
    $photoUrl = null;
    if ($p['photo']) {
        if (file_exists(BASE_PATH . '/images/' . $p['photo']))          $photoUrl = BASE_URL . '/images/' . $p['photo'];
        elseif (file_exists(BASE_PATH . '/uploads/profils/' . $p['photo'])) $photoUrl = BASE_URL . '/uploads/profils/' . $p['photo'];
    }
    $prestataires[] = [
        'id'          => $p['id'],
        'nom'         => $p['nom'],
        'photo'       => $photoUrl,
        'type'        => $p['type'],
        'tarif_base'  => (float)$p['tarif_base'],
        'localisation'=> $p['localisation'] ?? '',
        'note_moyenne'=> round((float)$p['note_moyenne'], 1),
        'nombre_avis' => (int)$p['nombre_avis'],
        'bio'         => mb_substr($p['bio'] ?? '', 0, 140) . (mb_strlen($p['bio'] ?? '') > 140 ? '…' : ''),
        'categorie'   => $p['categorie'] ?? '',
    ];
}

echo json_encode(['total' => $total, 'prestataires' => $prestataires, 'ts' => time()]);
