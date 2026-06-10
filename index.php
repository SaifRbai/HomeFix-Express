<?php
// index.php — Page d'accueil dynamique
$pageTitle   = 'Homefix-Express · Marketplace de services';
$currentPage = 'home';
require_once 'config/db.php';
require_once 'includes/functions.php';
include 'includes/head.php';
include 'includes/nav.php';

$pdo = getPDO();

// Catégories
$cats = $pdo->query('SELECT id,nom,icone,couleur FROM categories ORDER BY nom')->fetchAll();

// Top prestataires validés
$topPrest = $pdo->query('
    SELECT p.id, p.nom, p.type, p.tarif_base, p.localisation, p.note_moyenne, p.nombre_avis,
           (SELECT nom FROM categories c JOIN services s ON s.id_categorie=c.id WHERE s.id_prestataire=p.id AND s.actif=1 LIMIT 1) AS categorie
    FROM prestataires p
    JOIN utilisateurs u ON u.id = p.id_utilisateur
    WHERE p.valide = 1 AND u.actif = 1
    ORDER BY p.note_moyenne DESC, p.nombre_avis DESC
    LIMIT 4
')->fetchAll();

// Icônes catégories (mapping local)
$iconMap = ['Plomberie'=>'wrench','Électricité'=>'zap','Peinture'=>'paint-roller','Médecin'=>'stethoscope','Mécanicien'=>'cog','Ménage'=>'spray-can','Jardinage'=>'leaf','Agences'=>'building-2'];
$bgMap   = ['Plomberie'=>'#DBE8FE','Électricité'=>'#FEF3C7','Peinture'=>'#EDE9FE','Médecin'=>'#FFE4E6','Mécanicien'=>'#E2E8F0','Ménage'=>'#CCFBF1','Jardinage'=>'#DCFCE7','Agences'=>'#FFEDD5'];
$fgMap   = ['Plomberie'=>'#1D4FD7','Électricité'=>'#B45309','Peinture'=>'#6D28D9','Médecin'=>'#BE123C','Mécanicien'=>'#334155','Ménage'=>'#0F766E','Jardinage'=>'#15803D','Agences'=>'#C2410C'];
?>

<style>
/* Styles spécifiques pour la nouvelle index dynamique */
.hero-vibrant {
    background: linear-gradient(135deg, #1E40AF 0%, #312E81 100%);
    color: #fff;
    padding: 100px 0 120px;
    position: relative;
    overflow: hidden;
}
.hero-vibrant .hero-blob {
    position: absolute;
    top: -100px;
    right: -100px;
    width: 600px;
    height: 600px;
    background: #60A5FA;
    border-radius: 50%;
    opacity: 0.15;
    filter: blur(80px);
    pointer-events: none;
}
.hero-vibrant h1 {
    color: #fff;
    font-size: clamp(40px, 6vw, 64px);
    line-height: 1.1;
    margin-bottom: 24px;
}
.hero-vibrant p {
    color: #BFDBFE;
    font-size: 20px;
    max-width: 600px;
    margin-bottom: 40px;
}

.cat-card-modern {
    background: #fff;
    border: 1px solid var(--border-subtle);
    border-radius: 20px;
    padding: 24px;
    text-align: center;
    transition: all 0.3s var(--ease);
}
.cat-card-modern:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.08);
    border-color: var(--blue-200);
}

.step-card {
    background: #fff;
    border-radius: 24px;
    padding: 40px;
    position: relative;
    transition: all 0.3s var(--ease);
}
.step-number {
    position: absolute;
    top: 30px;
    right: 30px;
    font-size: 64px;
    font-weight: 800;
    color: var(--neutral-50);
    line-height: 1;
}

.featured-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.3s var(--ease);
}
.featured-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}
</style>

<!-- HERO SECTION -->
<section class="hero-vibrant">
    <div class="hero-blob"></div>
    <div class="container relative">
        <div style="max-width: 800px;">
            <span class="eyebrow" style="color: #93C5FD; margin-bottom: 16px; display: block;">L'expertise à portée de main</span>
            <h1>Trouvez le prestataire idéal <span style="color: #FBBF24;">pour tous vos besoins.</span></h1>
            <p>Homefix-Express vous connecte aux meilleurs professionnels en Tunisie. Négociez, réservez et payez en toute sécurité.</p>
            
            <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-accent btn-lg" style="padding: 18px 36px; font-size: 18px; border-radius: 16px;">
                Trouver un prestataire <i data-lucide="arrow-right" style="margin-left: 8px;"></i>
            </a>

            <div class="flex gap-32 mt-48" style="color: #93C5FD; font-size: 15px;">
                <div class="flex items-center gap-10">
                    <i data-lucide="shield-check" style="color: #34D399;"></i>
                    <span>Professionnels vérifiés</span>
                </div>
                <div class="flex items-center gap-10">
                    <i data-lucide="message-square" style="color: #60A5FA;"></i>
                    <span>Négociation directe</span>
                </div>
                <div class="flex items-center gap-10">
                    <i data-lucide="star" style="color: #FBBF24;"></i>
                    <span>Avis authentiques</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CATÉGORIES SECTION -->
<section class="section">
    <div class="container">
        <div class="flex items-center justify-between mb-48">
            <div>
                <span class="eyebrow">Explorez nos services</span>
                <h2 class="h2 mt-8">Qu'est-ce qu'on répare aujourd'hui ?</h2>
            </div>
            <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-ghost">Voir tout <i data-lucide="chevron-right"></i></a>
        </div>

        <div class="grid-4 gap-24">
            <?php foreach ($cats as $cat):
                $icon = $iconMap[$cat['nom']] ?? 'briefcase';
                $bg   = $bgMap[$cat['nom']]   ?? '#EFF5FF';
                $fg   = $fgMap[$cat['nom']]   ?? '#1D4FD7';
            ?>
            <a href="<?= BASE_URL ?>/recherche.php?cat=<?= $cat['id'] ?>" class="cat-card-modern">
                <div style="width: 64px; height: 64px; border-radius: 16px; background: <?= $bg ?>; color: <?= $fg ?>; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i data-lucide="<?= $icon ?>" style="width: 32px; height: 32px; stroke-width: 2;"></i>
                </div>
                <div class="fw-700 text-primary" style="font-size: 18px;"><?= clean($cat['nom']) ?></div>
                <div class="caption mt-4">Voir les experts</div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- COMMENT ÇA MARCHE -->
<section class="section section-alt">
    <div class="container">
        <div style="text-align: center; margin-bottom: 64px;">
            <span class="eyebrow">Simplicité & Sécurité</span>
            <h2 class="h2 mt-8">Comment ça marche ?</h2>
        </div>

        <div class="grid-3 gap-32">
            <div class="step-card">
                <div class="step-number">1</div>
                <div style="width: 56px; height: 56px; border-radius: 14px; background: #DBE8FE; color: #2563EB; display: flex; align-items: center; justify-content: center; margin-bottom: 24px;">
                    <i data-lucide="search" style="width: 28px; height: 28px;"></i>
                </div>
                <h3 class="h4 mb-12">Cherchez un expert</h3>
                <p class="body">Utilisez nos filtres pour trouver le prestataire idéal près de chez vous parmi nos experts vérifiés.</p>
            </div>

            <div class="step-card" style="background: #2563EB; color: #fff;">
                <div class="step-number" style="color: rgba(255,255,255,0.1);">2</div>
                <div style="width: 56px; height: 56px; border-radius: 14px; background: rgba(255,255,255,0.2); color: #fff; display: flex; align-items: center; justify-content: center; margin-bottom: 24px;">
                    <i data-lucide="message-circle" style="width: 28px; height: 28px;"></i>
                </div>
                <h3 class="h4 mb-12" style="color: #fff;">Négociez en direct</h3>
                <p class="body" style="color: #BFDBFE;">Discutez en temps réel, proposez votre prix et fixez un horaire qui vous convient.</p>
            </div>

            <div class="step-card">
                <div class="step-number">3</div>
                <div style="width: 56px; height: 56px; border-radius: 14px; background: #DCFCE7; color: #16A34A; display: flex; align-items: center; justify-content: center; margin-bottom: 24px;">
                    <i data-lucide="calendar-check" style="width: 28px; height: 28px;"></i>
                </div>
                <h3 class="h4 mb-12">Réservez & Notez</h3>
                <p class="body">Confirmez la demande et ne payez qu'après l'intervention. Laissez un avis pour aider la communauté.</p>
            </div>
        </div>
    </div>
</section>

<!-- PRESTATAIRES EN VEDETTE -->
<section class="section">
    <div class="container">
        <div class="flex items-center justify-between mb-48">
            <div>
                <span class="eyebrow">Les meilleurs talents</span>
                <h2 class="h2 mt-8">Prestataires à la une</h2>
            </div>
            <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-secondary">Voir tous les experts</a>
        </div>

        <div class="grid-4 gap-24">
            <?php foreach ($topPrest as $p):
                [$bg,$fg] = avatarColor($p['nom']);
            ?>
            <a href="<?= BASE_URL ?>/profil_prestataire.php?id=<?= $p['id'] ?>" class="featured-card card card-hover">
                <div style="height: 120px; background: <?= $bg ?>; opacity: 0.1; position: relative;"></div>
                <div style="padding: 24px; margin-top: -60px; position: relative;">
                    <div class="avatar" style="width: 80px; height: 80px; font-size: 28px; background: <?= $bg ?>; color: <?= $fg ?>; border: 4px solid #fff; box-shadow: var(--shadow-md); margin-bottom: 16px;"><?= initials($p['nom']) ?></div>
                    <div class="fw-800 text-primary" style="font-size: 18px; margin-bottom: 4px;"><?= clean($p['nom']) ?></div>
                    <div class="flex items-center gap-6 caption mb-12">
                        <?= renderStars((float)$p['note_moyenne'], true, (int)$p['nombre_avis']) ?>
                    </div>
                    <div class="flex items-center gap-8 caption mb-20">
                        <i data-lucide="map-pin" style="width: 14px; height: 14px;"></i> <?= clean($p['localisation'] ?? 'Tunis') ?>
                    </div>
                    <div class="flex items-center justify-between pt-16 border-top">
                        <div class="fw-700 text-primary"><?= number_format($p['tarif_base'],0,'','') ?> DT<span class="text-tertiary fw-500">/h</span></div>
                        <span class="text-brand fw-700 text-sm">Voir profil</span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!isLoggedIn()): ?>
<!-- CTA SECTION -->
<section class="section" style="padding: 0 0 80px;">
    <div class="container">
        <div style="background: var(--orange-500); border-radius: 32px; padding: 64px; text-align: center; color: #fff; position: relative; overflow: hidden;">
            <div style="position: absolute; top: -50px; left: -50px; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
            <h2 class="h1 mb-24" style="color: #fff;">Prêt à commencer ?</h2>
            <p style="color: #FFEDD5; font-size: 20px; max-width: 600px; margin: 0 auto 40px;">Rejoignez des milliers de tunisiens qui font confiance à Homefix-Express pour leurs travaux.</p>
            <div class="flex justify-center gap-16">
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-secondary btn-lg" style="color: var(--orange-600); border: none;">Créer un compte</a>
                <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-primary btn-lg" style="background: rgba(0,0,0,0.2); border-color: rgba(255,255,255,0.3);">Parcourir les services</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
