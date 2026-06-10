<?php
// client/dashboard.php — Tableau de bord client
$pageTitle   = 'Mon Tableau de bord · Homefix-Express';
$currentPage = 'dashboard';
require_once '../config/db.php';
require_once '../includes/functions.php';

requireRole('client');

$pdo = getPDO();
$userId = $_SESSION['actor_id'] ?? 0;
$user = getCurrentUser();

// Stats des demandes
$stStats = $pdo->prepare("
    SELECT 
        SUM(statut = 'terminee') AS nb_terminee,
        SUM(statut = 'acceptee') AS nb_acceptee,
        SUM(statut IN ('refusee', 'annulee')) AS nb_annulee,
        SUM(statut IN ('en_attente', 'negociation')) AS nb_attente
    FROM demandes 
    WHERE id_client = ?
");
$stStats->execute([$userId]);
$stats = $stStats->fetch() ?: ['nb_terminee'=>0, 'nb_acceptee'=>0, 'nb_annulee'=>0, 'nb_attente'=>0];

// Dernières demandes
$stLast = $pdo->prepare("
    SELECT d.*, s.titre AS service_nom, p.nom AS prestataire_nom, p.photo AS prestataire_photo
    FROM demandes d
    LEFT JOIN services s ON s.id = d.id_service
    LEFT JOIN prestataires p ON p.id = d.id_prestataire
    WHERE d.id_client = ?
    ORDER BY d.date_creation DESC
    LIMIT 3
");
$stLast->execute([$userId]);
$recentDemands = $stLast->fetchAll();

// Catégories populaires
$categories = $pdo->query("SELECT * FROM categories LIMIT 4")->fetchAll();

// Calcul du pourcentage de complétion du profil
$profilFields = [
    'nom'       => $user['nom']       ?? '',
    'email'     => $user['email']     ?? '',
    'telephone' => $user['telephone'] ?? '',
    'adresse'   => $user['adresse']   ?? '',
    'photo'     => $user['photo']     ?? '',
];
$totalFields    = count($profilFields);
$filledFields   = count(array_filter($profilFields, fn($v) => trim((string)$v) !== ''));
$profilPercent  = (int)round(($filledFields / $totalFields) * 100);

include '../includes/head.php';
include '../includes/nav.php';
?>

<style>
.dashboard-hero {
    background: linear-gradient(135deg, #1E40AF 0%, #312E81 100%);
    padding: 60px 0;
    color: #fff;
    border-radius: 0 0 40px 40px;
    margin-bottom: -40px;
}
.stat-card {
    transition: transform 0.2s;
}
.stat-card:hover {
    transform: translateY(-5px);
}
.quick-action-card {
    background: #fff;
    border: 1px solid var(--border-subtle);
    border-radius: 20px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 12px;
    transition: all 0.2s;
}
.quick-action-card:hover {
    border-color: var(--blue-600);
    box-shadow: var(--shadow-md);
}
.demand-row {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 16px;
    border-bottom: 1px solid var(--border-subtle);
    transition: background 0.2s;
}
.demand-row:last-child { border-bottom: none; }
.demand-row:hover { background: var(--neutral-50); }

.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}
.status-en_attente { background: #FEF3C7; color: #92400E; }
.status-acceptee { background: #D1FAE5; color: #065F46; }
.status-terminee { background: #DBEAFE; color: #1E40AF; }
.status-refusee { background: #FEE2E2; color: #991B1B; }
</style>

<div style="background:var(--bg-app);min-height:100vh">
    
    <!-- Hero Header -->
    <div class="dashboard-hero">
        <div class="container">
            <div class="flex justify-between items-center">
                <div>
                    <span style="color:rgba(255,255,255,0.7); font-weight:600; font-size:14px; text-transform:uppercase; letter-spacing:1px;">Tableau de bord</span>
                    <h1 class="h2 mt-8" style="color:#fff">Ravi de vous revoir, <?= clean($user['nom'] ?? 'Client') ?> !</h1>
                    <p style="color:rgba(255,255,255,0.8)" class="mt-4">Que pouvons-nous faire pour vous aujourd'hui ?</p>
                </div>
                <div class="flex items-center gap-16">
                    <div style="text-align:right">
                        <div style="font-weight:700; font-size:18px"><?= (int)$stats['nb_terminee'] + (int)$stats['nb_acceptee'] ?></div>
                        <div style="font-size:12px; opacity:0.8">Services complétés</div>
                    </div>
                    <?php 
                        $colors = avatarColor($user['nom'] ?? 'C');
                        $ini = initials($user['nom'] ?? 'C');
                    ?>
                    <div class="avatar" style="width:64px; height:64px; font-size:24px; background:<?= $colors[0] ?>; color:<?= $colors[1] ?>; border:3px solid rgba(255,255,255,0.2)">
                        <?= $ini ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container" style="padding-bottom:80px">
        
        <!-- Quick Actions -->
        <div class="grid-4 gap-20 mb-40">
            <a href="<?= BASE_URL ?>/recherche.php" class="quick-action-card">
                <div style="width:48px; height:48px; border-radius:14px; background:#EFF6FF; color:#2563EB; display:flex; align-items:center; justify-content:center">
                    <i data-lucide="search" style="width:24px; height:24px"></i>
                </div>
                <div>
                    <div class="fw-700 text-primary">Trouver un pro</div>
                    <div class="text-xs text-secondary mt-4">Parcourez nos experts</div>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/client/mes_demandes.php" class="quick-action-card">
                <div style="width:48px; height:48px; border-radius:14px; background:#F0FDF4; color:#16A34A; display:flex; align-items:center; justify-content:center">
                    <i data-lucide="file-text" style="width:24px; height:24px"></i>
                </div>
                <div>
                    <div class="fw-700 text-primary">Mes demandes</div>
                    <div class="text-xs text-secondary mt-4">Suivre vos projets</div>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/client/profil.php" class="quick-action-card">
                <div style="width:48px; height:48px; border-radius:14px; background:#FFF7ED; color:#EA580C; display:flex; align-items:center; justify-content:center">
                    <i data-lucide="user-cog" style="width:24px; height:24px"></i>
                </div>
                <div>
                    <div class="fw-700 text-primary">Mon Profil</div>
                    <div class="text-xs text-secondary mt-4">Gérer vos infos</div>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/pages/contact.php" class="quick-action-card">
                <div style="width:48px; height:48px; border-radius:14px; background:#F5F3FF; color:#7C3AED; display:flex; align-items:center; justify-content:center">
                    <i data-lucide="help-circle" style="width:24px; height:24px"></i>
                </div>
                <div>
                    <div class="fw-700 text-primary">Besoin d'aide ?</div>
                    <div class="text-xs text-secondary mt-4">Contactez le support</div>
                </div>
            </a>
        </div>

        <div class="grid-3 gap-32">
            <!-- Left Column: Recent Activity -->
            <div style="grid-column: span 2">
                <div class="flex justify-between items-center mb-16">
                    <h2 class="h4">Activités récentes</h2>
                    <a href="<?= BASE_URL ?>/client/mes_demandes.php" class="text-sm fw-600 text-brand">Voir tout →</a>
                </div>
                
                <div class="card overflow-hidden">
                    <?php if (empty($recentDemands)): ?>
                        <div style="padding:40px; text-align:center">
                            <div style="width:64px; height:64px; background:var(--neutral-100); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 16px">
                                <i data-lucide="clipboard-list" style="width:32px; height:32px; color:var(--neutral-400)"></i>
                            </div>
                            <p class="text-secondary">Vous n'avez pas encore de demandes.</p>
                            <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-primary btn-sm mt-16">Lancer ma première demande</a>
                        </div>
                    <?php else: ?>
                        <?php foreach($recentDemands as $d): ?>
                            <div class="demand-row">
                                <div class="avatar" style="width:48px; height:48px; background:var(--blue-50); color:var(--blue-600)">
                                    <?php if($d['prestataire_photo']): ?>
                                        <img src="<?= BASE_URL ?>/uploads/profils/<?= $d['prestataire_photo'] ?>" alt="" style="width:100%; height:100%; border-radius:50%">
                                    <?php else: ?>
                                        <?= initials($d['prestataire_nom']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="fw-700 text-primary truncate"><?= clean($d['service_nom'] ?? 'Service') ?></div>
                                    <div class="text-sm text-secondary">avec <?= clean($d['prestataire_nom']) ?></div>
                                </div>
                                <div style="text-align:right">
                                    <div class="status-badge status-<?= $d['statut'] ?>">
                                        <?= ucfirst(str_replace('_', ' ', $d['statut'])) ?>
                                    </div>
                                    <div class="text-xs text-tertiary mt-4"><?= timeAgo($d['date_creation']) ?></div>
                                </div>
                                <a href="<?= BASE_URL ?>/chat.php?demande=<?= $d['id'] ?>" class="btn btn-ghost btn-sm" title="Voir la conversation">
                                    <i data-lucide="message-square" style="width:18px; height:18px"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Explore Categories -->
                <div class="mt-40">
                    <h2 class="h4 mb-16">Explorer les catégories</h2>
                    <div class="grid-4 gap-16">
                        <?php foreach($categories as $cat): ?>
                            <a href="<?= BASE_URL ?>/recherche.php?cat=<?= $cat['id'] ?>" class="card card-hover card-p16 flex items-center gap-12">
                                <div style="width:36px; height:36px; border-radius:8px; background:<?= $cat['couleur'] ?>20; color:<?= $cat['couleur'] ?>; display:flex; align-items:center; justify-content:center; flex-shrink:0">
                                    <i data-lucide="<?= $cat['icone'] ?>" style="width:18px; height:18px"></i>
                                </div>
                                <span class="fw-600 text-sm truncate"><?= clean($cat['nom']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Stats & Profile -->
            <div>
                <h2 class="h4 mb-16">Aperçu</h2>
                <div class="card card-p24 mb-24">
                    <div class="flex flex-col gap-20">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-12">
                                <div style="width:32px; height:32px; border-radius:8px; background:#ECFDF5; color:#059669; display:flex; align-items:center; justify-content:center">
                                    <i data-lucide="check" style="width:16px; height:16px"></i>
                                </div>
                                <span class="text-sm fw-600">Terminées</span>
                            </div>
                            <span class="fw-700"><?= (int)$stats['nb_terminee'] ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-12">
                                <div style="width:32px; height:32px; border-radius:8px; background:#EFF6FF; color:#2563EB; display:flex; align-items:center; justify-content:center">
                                    <i data-lucide="play" style="width:16px; height:16px"></i>
                                </div>
                                <span class="text-sm fw-600">En cours</span>
                            </div>
                            <span class="fw-700"><?= (int)$stats['nb_acceptee'] ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-12">
                                <div style="width:32px; height:32px; border-radius:8px; background:#FFFBEB; color:#D97706; display:flex; align-items:center; justify-content:center">
                                    <i data-lucide="clock" style="width:16px; height:16px"></i>
                                </div>
                                <span class="text-sm fw-600">En attente</span>
                            </div>
                            <span class="fw-700"><?= (int)$stats['nb_attente'] ?></span>
                        </div>
                    </div>

                    <div class="border-top mt-20 pt-20">
                        <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-primary btn-full">
                            <i data-lucide="plus-circle" style="width:18px; height:18px"></i> Nouvelle demande
                        </a>
                    </div>
                </div>

                <!-- Profile Completion -->
                <?php
                    $barColor = $profilPercent === 100 ? '#10B981' : ($profilPercent >= 60 ? 'var(--blue-600)' : '#F59E0B');
                    $textColor = $profilPercent === 100 ? '#059669' : ($profilPercent >= 60 ? 'var(--blue-600)' : '#D97706');
                ?>
                <div class="card card-p24" style="background: linear-gradient(135deg, #F8FAFC 0%, #EFF6FF 100%);">
                    <h3 class="h5 mb-8">Votre profil</h3>
                    <p class="text-xs text-secondary mb-16">
                        <?php if ($profilPercent === 100): ?>
                            Bravo ! Votre profil est complet.
                        <?php else: ?>
                            Complétez vos informations pour une meilleure expérience (<?= $filledFields ?>/<?= $totalFields ?> champs).
                        <?php endif; ?>
                    </p>
                    <div style="height:8px; background:#E2E8F0; border-radius:4px; margin-bottom:8px;overflow:hidden">
                        <div style="width:<?= $profilPercent ?>%; height:100%; background:<?= $barColor ?>; border-radius:4px;transition:width .4s"></div>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-xs fw-600" style="color:<?= $textColor ?>"><?= $profilPercent ?>% complété</span>
                        <a href="<?= BASE_URL ?>/client/profil.php" class="text-xs fw-700">Modifier →</a>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>

<?php include '../includes/footer.php'; ?>
