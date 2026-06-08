<?php
declare(strict_types=1); // est de type strict pour une meilleure sécurité et performance
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) { // Rediriger vers la page de connexion si l'utilisateur n'est pas connecté
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8');// Utiliser htmlspecialchars pour éviter les attaques XSS
// Récupérer les modules
$stmt = $pdo->prepare("SELECT * FROM modules WHERE user_id = ? ORDER BY exam_date ASC");
$stmt->execute([$user_id]);
$modules = $stmt->fetchAll();

// Calcul des stats
$totalModules = count($modules);
$avgProgress = 0;
$nextExam = null;
$daysUntilExam = null;


if ($totalModules > 0) {
    $sumProgress = array_sum(array_column($modules, 'progress'));
    $avgProgress = round($sumProgress / $totalModules);
    
    $today = date('Y-m-d');
    $upcoming = array_filter($modules, fn($m) => $m['exam_date'] >= $today);
    if (!empty($upcoming)) {
        usort($upcoming, fn($a, $b) => strtotime($a['exam_date']) - strtotime($b['exam_date']));
        $nextExam = $upcoming[0];
        $daysUntilExam = max(0, (int)((strtotime($nextExam['exam_date']) - strtotime($today)) / 86400));
    }
}
// Calculer la priorité globale
$highPriority = count(array_filter($modules, fn($m) => $m['career_importance'] === 'Critique'));
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Exam Planner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Sidebar Navigation -->
   <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="nav-logo">
                <div class="logo-icon"></div>
                <img src="logo1.jpeg" alt="Exam Planner" class="logo-img">
            </a>
            <button class="sidebar-close" id="sidebarClose" aria-label="Fermer le menu">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active"><i class="fa-solid fa-house"></i><span>Tableau de bord</span></a>
           <a href="generate_plan.php" class="nav-item"><i class="fas fa-magic"></i><span>Générer un plan</span></a>
            <a href="my_plans.php" class="nav-item"><i class="fas fa-history"></i><span>Mes plans</span></a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <!-- Overlay pour mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
<div id="loader">
    <div class="spinner"></div>
</div>
<script>
window.addEventListener("load", () => {
    document.getElementById("loader").style.display = "none";
});
</script>
   <!-- RIGHT FLOAT MENU -->
    <div class="right-float-menu">

        <a href="profile.php" class="float-btn">
            <i class="fas fa-user"></i>
        </a>

        <button id="themeToggleFloat" class="float-btn">
            <i class="fas fa-moon"></i>
        </button>

        <a href="logout.php" class="float-btn danger">
            <i class="fas fa-right-from-bracket"></i>
        </a>

    </div>
    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Header -->
        <header class="top-header">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle" aria-label="Ouvrir le menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <span>Dashboard</span>
                </div>
            </div>
            <div class="header-right">
                <button class="header-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
                
                <div class="header-user">
                    <div class="header-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
                    <span class="header-name"><?= $user_name ?></span>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-text">
                    <h1>Bonjour, <?= $user_name ?> ! 👋</h1>
                    <p><?= $nextExam ? 'Prochain examen dans ' . $daysUntilExam . ' jour' . ($daysUntilExam > 1 ? 's' : '') : 'Aucun examen programmé' ?></p>
                </div>
                <div class="welcome-actions">
                    <a href="add_module.php" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i>
                        Ajouter un module
                    </a>
                     <a href="generate_plan.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Générer un plan
                    </a>                   

                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-row">
                <div class="stat-card stat-total">
                    <div class="stat-icon-wrap">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?= $totalModules ?></span>
                        <span class="stat-label">Modules</span>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i>
                        <span>Actifs</span>
                    </div>
                </div>

                <div class="stat-card stat-progress">
                    <div class="stat-icon-wrap">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?= $avgProgress ?>%</span>
                        <span class="stat-label">Progression</span>
                    </div>
                    <div class="stat-trend">
                        <div class="mini-progress">
                            <div class="mini-progress-bar" style="width: <?= $avgProgress ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="stat-card stat-next">
                    <div class="stat-icon-wrap">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value">
                            <?php if ($nextExam): ?>
                                <?= date('d/m', strtotime($nextExam['exam_date'])) ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </span>
                        <span class="stat-label">Prochain examen</span>
                    </div>
                    <div class="stat-trend">
                        <?php if ($daysUntilExam !== null): ?>
                            <span class="urgency-badge urgency-<?= $daysUntilExam <= 7 ? 'high' : ($daysUntilExam <= 14 ? 'medium' : 'low') ?>">
                                <?= $daysUntilExam ?>j
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-card stat-priority">
                    <div class="stat-icon-wrap">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?= $highPriority ?></span>
                        <span class="stat-label">Prioritaires</span>
                    </div>
                    <div class="stat-trend">
                        <span>Modules critiques</span>
                    </div>
                </div>
            </div>

            <!-- Modules Section -->
            <div class="section-header">
                <h2><i class="fas fa-layer-group"></i> Mes modules d'étude</h2>
                <div class="section-filters">
                    <button class="filter-btn active" data-filter="all">Tous</button>
                    <button class="filter-btn" data-filter="upcoming">À venir</button>
                    <button class="filter-btn" data-filter="urgent">Urgents</button>
                </div>
            </div>

            <?php if ($totalModules > 0): ?>
                <div class="modules-grid" id="modulesGrid">
                    <?php foreach ($modules as $module): 
                        $daysLeft = max(0, (int)((strtotime($module['exam_date']) - strtotime(date('Y-m-d'))) / 86400));
                        $isUrgent = $daysLeft <= 7;
                        $isUpcoming = $daysLeft <= 30;
                    ?>
                        <article class="module-card" data-urgent="<?= $isUrgent ? '1' : '0' ?>" data-upcoming="<?= $isUpcoming ? '1' : '0' ?>">
                            <div class="module-card-header">
                                <div class="module-title-group">
                                    <h3><?= htmlspecialchars($module['module_name']) ?></h3>
                                    <span class="module-date">
                                        <i class="fas fa-clock"></i>
                                        <?= $daysLeft > 0 ? $daysLeft . ' jour' . ($daysLeft > 1 ? 's' : '') . ' restants' : 'Aujourd\'hui' ?>
                                    </span>
                                </div>
                                <div class="module-badges">
                                    <span class="badge badge-difficulty difficulty-<?= strtolower($module['difficulty']) ?>">
                                        <?= $module['difficulty'] ?>
                                    </span>
                                    <?php if ($module['career_importance'] === 'Critique'): ?>
                                        <span class="badge badge-priority">
                                            <i class="fas fa-fire"></i> Prioritaire
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="module-body">
                                <div class="module-meta-grid">
                                    <div class="meta-item">
                                        <i class="fas fa-chalkboard-teacher"></i>
                                        <div>
                                            <span class="meta-label">Professeur</span>
                                            <span class="meta-value"><?= htmlspecialchars($module['teacher'] ?? 'Non renseigné') ?></span>
                                        </div>
                                    </div>
                                    <div class="meta-item">
                                        <i class="fas fa-star"></i>
                                        <div>
                                            <span class="meta-label">Importance</span>
                                            <span class="meta-value"><?= $module['career_importance'] ?></span>
                                        </div>
                                    </div>
                                    <div class="meta-item">
                                        <i class="fas fa-brain"></i>
                                        <div>
                                            <span class="meta-label">Compréhension</span>
                                            <span class="meta-value"><?= $module['understanding_level'] ?></span>
                                        </div>
                                    </div>
                                    <div class="meta-item">
                                        <i class="fas fa-calendar"></i>
                                        <div>
                                            <span class="meta-label">Examen</span>
                                            <span class="meta-value"><?= date('d/m/Y', strtotime($module['exam_date'])) ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="progress-section">
                                    <div class="progress-header">
                                        <span class="progress-label">Progression</span>
                                        <span class="progress-value"><?= $module['progress'] ?>%</span>
                                    </div>
                                    <div class="progress-track">
                                        <div class="progress-bar" style="width: <?= $module['progress'] ?>%;" data-progress="<?= $module['progress'] ?>"></div>
                                    </div>
                                    <div class="progress-footer">
                                        <span class="progress-estimate">
                                            <?php if ($module['progress'] < 100 && $daysLeft > 0): ?>
                                                ~<?= ceil((100 - $module['progress']) / max(1, $daysLeft) * 60) ?> min/jour nécessaires
                                            <?php elseif ($module['progress'] >= 100): ?>
                                                <i class="fas fa-check-circle"></i> Module terminé
                                            <?php else: ?>
                                                <i class="fas fa-exclamation-circle"></i> Date dépassée
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="module-footer">
                                <div class="module-quick-actions">
                                  
                                    <a href="edit_module.php?id=<?= $module['id'] ?>" class="btn btn-edit" title="Modifier">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                </div>
                                <a href="delete_module.php?id=<?= $module['id'] ?>" class="btn btn-delete" onclick="return confirm('Supprimer ce module ?')" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-illustration">
                        <i class="fas fa-rocket"></i>
                    </div>
                    <h3>Commencez votre voyage !</h3>
                    <p>Ajoutez votre premier module pour commencer à suivre votre progression.</p>
                    <a href="add_module.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus"></i>
                        Créer mon premier module
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

<script>
// ============================================
    // LOADER
    // ============================================
    window.addEventListener("load", () => {
        const loader = document.getElementById("loader");
        if (loader) loader.style.display = "none";
    });

    // ============================================
    // SIDEBAR TOGGLE
    // ============================================
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const menuToggle = document.getElementById('menuToggle');
    const sidebarClose = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('active');
        if (sidebarOverlay) sidebarOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('active');
        if (sidebarOverlay) sidebarOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (menuToggle) menuToggle.addEventListener('click', openSidebar);
    if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

    // ============================================
    // THEME TOGGLE (Dark / Light)
    // ============================================
    const themeToggle = document.getElementById('themeToggle');
    const html = document.documentElement;

    if (themeToggle) {
        const icon = themeToggle.querySelector('i');

        const savedTheme = localStorage.getItem('theme') || 'light';
        html.setAttribute('data-theme', savedTheme);
        if (icon) icon.className = savedTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';

        themeToggle.addEventListener('click', (e) => {
            e.preventDefault();
            const current = html.getAttribute('data-theme');
            const next = current === 'light' ? 'dark' : 'light';

            themeToggle.style.transform = 'rotate(360deg)';
            setTimeout(() => { themeToggle.style.transform = 'rotate(0deg)'; }, 300);

            html.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            if (icon) icon.className = next === 'light' ? 'fas fa-moon' : 'fas fa-sun';
        });
    }

    // ============================================
    // MODULE FILTERS
    // ============================================
    const filterBtns = document.querySelectorAll('.filter-btn');
    const moduleCards = document.querySelectorAll('.module-card');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const filter = btn.dataset.filter;

            moduleCards.forEach(card => {
                if (filter === 'all') {
                    card.style.display = '';
                    card.style.animation = 'fadeInUp 0.4s ease';
                } else if (filter === 'urgent' && card.dataset.urgent === '1') {
                    card.style.display = '';
                    card.style.animation = 'fadeInUp 0.4s ease';
                } else if (filter === 'upcoming' && card.dataset.upcoming === '1') {
                    card.style.display = '';
                    card.style.animation = 'fadeInUp 0.4s ease';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // ============================================
    // PROGRESS BARS ANIMATION
    // ============================================
    const progressBars = document.querySelectorAll('.progress-bar');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const bar = entry.target;
                bar.style.width = bar.dataset.progress + '%';
            }
        });
    }, { threshold: 0.5 });

    progressBars.forEach(bar => observer.observe(bar));

    // ============================================
    // RESPONSIVE
    // ============================================
    window.addEventListener('resize', () => {
        if (window.innerWidth > 1024) {
            closeSidebar();
        }
    });
</script>


   
</body>
</html>