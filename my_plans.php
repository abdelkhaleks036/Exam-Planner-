<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8');

// Récupérer tous les plans de l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM study_plans WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$plans = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Plans | Exam Planner</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/generate_plan.css">
    <style>
        .plans-list { display: flex; flex-direction: column; gap: 24px; margin-top: 20px; }

        .plan-card {
            background: var(--card-bg, #fff);
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .plan-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            background: linear-gradient(135deg, #1e3a8a, #2563eb);
            color: white;
            cursor: pointer;
        }

        .plan-card-header h3 {
            margin: 0;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .plan-card-header .plan-date {
            font-size: 0.85rem;
            opacity: 0.85;
        }

        .plan-card-body {
            padding: 20px;
            display: none;
        }

        .plan-card-body.open { display: block; }

        .toggle-icon { transition: transform 0.3s; }
        .toggle-icon.open { transform: rotate(180deg); }

        .empty-plans {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .empty-plans i { font-size: 3rem; margin-bottom: 16px; display: block; }

        .plan-number {
            background: rgba(255,255,255,0.25);
            border-radius: 50%;
            width: 28px; height: 28px;
            display: flex; align-items: center; justify-content: center;
            font-weight: bold; font-size: 0.85rem;
        }

        /* Cards des jours */
        .days-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 14px;
            margin-top: 16px;
        }
        .day-card { 
            border-radius: 12px; 
            overflow: hidden; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1); 
        }
        .day-header { 
            color: white; 
            padding: 12px 16px; 
            font-weight: 700; 
            font-size: 0.9rem; 
        }
        .day-body { 
            padding: 12px; 
            background: #f8fafc; 
            display: flex; 
            flex-direction: column; 
            gap: 8px; 
        }
        .session-item { 
            background: white; 
            border-radius: 8px; 
            padding: 10px; 
        }
        .session-item strong { 
            display: block; 
            color: #1e3a8a; 
            font-size: 0.88rem; 
            margin-bottom: 3px; 
        }
        .session-hours { 
            font-size: 0.82rem; 
            color: #2563eb; 
            font-weight: 700; 
        }
        .session-item p { 
            font-size: 0.76rem; 
            color: #94a3b8; 
            margin: 4px 0 0; 
        }
    </style>
</head>
<body>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <button class="sidebar-close" id="sidebarClose">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php"     class="nav-item"><i class="fas fa-th-large"></i><span>Tableau de bord</span></a>
            <a href="calendar.php"      class="nav-item"><i class="fas fa-calendar-alt"></i><span>Calendrier</span></a>
            <a href="add_module.php"    class="nav-item"><i class="fas fa-plus-circle"></i><span>Nouveau module</span></a>
            <a href="modules.php"       class="nav-item"><i class="fas fa-list"></i><span>Tous les modules</span></a>
            <a href="generate_report.php" class="nav-item"><i class="fas fa-file-alt"></i><span>Générer un rapport</span></a>
            <a href="generate_plan.php" class="nav-item"><i class="fas fa-magic"></i><span>Générer un plan</span></a>
            <a href="my_plans.php"      class="nav-item active"><i class="fas fa-history"></i><span>Mes plans</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i><span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">
        <header class="top-header">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <div class="breadcrumb"><span>Mes Plans d'Étude</span></div>
            </div>
            <div class="header-right">
                <button class="header-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
                <div class="header-user">
                    <div class="header-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
                    <span class="header-name"><?= $user_name ?></span>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <div class="plan-container">

                <div class="plan-header">
                    <div class="plan-icon"><i class="fas fa-history"></i></div>
                    <h1>Mes Plans d'Étude</h1>
                </div>

                <?php if (empty($plans)): ?>
                    <div class="empty-plans">
                        <i class="fas fa-folder-open"></i>
                        <h3>Aucun plan sauvegardé</h3>
                        <p>Génère ton premier plan d'étude !</p>
                        <a href="generate_plan.php" class="btn btn-primary" style="margin-top:16px">
                            <i class="fas fa-magic"></i> Générer un plan
                        </a>
                    </div>

                <?php else: ?>
                    <p style="color:#64748b; margin-bottom:8px">
                        <i class="fas fa-info-circle"></i>
                        <?= count($plans) ?> plan(s) sauvegardé(s) — clique pour afficher
                    </p>

                    <div class="plans-list">
                        <?php foreach ($plans as $i => $plan): 
                            $colors = ['#1e3a8a','#0d6b5e','#c2410c','#6d28d9','#0369a1','#065f46','#92400e'];
                            $dayData = json_decode($plan['generated_plan'], true);
                        ?>
                            <div class="plan-card">
                                <div class="plan-card-header" onclick="togglePlan(<?= $plan['id'] ?>)" id="header-<?= $plan['id'] ?>">
                                    <h3>
                                        <div class="plan-number"><?= count($plans) - $i ?></div>
                                        <i class="fas fa-clipboard-list"></i>
                                        Plan du <?= date('d/m/Y à H:i', strtotime($plan['created_at'])) ?>
                                    </h3>
                                    <i class="fas fa-chevron-down toggle-icon" id="icon-<?= $plan['id'] ?>"></i>
                                </div>
                                <div class="plan-card-body" id="body-<?= $plan['id'] ?>">
                                    <?php if ($dayData && isset($dayData['days'])): ?>
                                        <div class="days-grid">
                                        <?php foreach ($dayData['days'] as $j => $day): ?>
                                            <div class="day-card">
                                                <div class="day-header" style="background:<?= $colors[$j % 7] ?>">
                                                    <i class="fas fa-calendar"></i> Jour <?= $day['day'] ?>
                                                </div>
                                                <div class="day-body">
                                                <?php foreach ($day['sessions'] as $s): ?>
                                                    <div class="session-item">
                                                        <strong><?= htmlspecialchars($s['module']) ?></strong>
                                                        <span class="session-hours"><?= $s['hours'] ?>h</span>
                                                        <p><?= htmlspecialchars($s['tip']) ?></p>
                                                    </div>
                                                <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p>Plan non disponible</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <script>
        function togglePlan(id) {
            const body = document.getElementById('body-' + id);
            const icon = document.getElementById('icon-' + id);
            body.classList.toggle('open');
            icon.classList.toggle('open');
        }

        // sidebar & theme
        const sidebar = document.getElementById('sidebar');
        const menuToggle = document.getElementById('menuToggle');
        const sidebarClose = document.getElementById('sidebarClose');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function openSidebar()  { sidebar.classList.add('active'); sidebarOverlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
        function closeSidebar() { sidebar.classList.remove('active'); sidebarOverlay.classList.remove('active'); document.body.style.overflow = ''; }

        menuToggle?.addEventListener('click', openSidebar);
        sidebarClose?.addEventListener('click', closeSidebar);
        sidebarOverlay?.addEventListener('click', closeSidebar);

        const themeToggle = document.getElementById('themeToggle');
        const html = document.documentElement;
        const icon = themeToggle.querySelector('i');
        const savedTheme = localStorage.getItem('theme') || 'light';
        html.setAttribute('data-theme', savedTheme);
        icon.className = savedTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';

        themeToggle?.addEventListener('click', () => {
            const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            icon.className = next === 'light' ? 'fas fa-moon' : 'fas fa-sun';
        });
    </script>
</body>
</html>
