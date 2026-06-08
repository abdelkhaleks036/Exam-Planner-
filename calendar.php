<?php
declare(strict_types=1);
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8');

// Get current month/year or from URL params
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

// Validate month/year
if ($month < 1 || $month > 12) $month = date('n');
if ($year < 2020 || $year > 2030) $year = date('Y');

// Calculate calendar data
$firstDay = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = date('t', $firstDay);
$startingDay = date('w', $firstDay); // 0 = Sunday
$monthName = date('F', $firstDay);

// Navigation
$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

// Get modules for this month
$startDate = "$year-" . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . "-01";
$endDate = "$year-" . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . "-$daysInMonth";

$stmt = $pdo->prepare("SELECT * FROM modules WHERE user_id = ? AND exam_date BETWEEN ? AND ? ORDER BY exam_date ASC");
$stmt->execute([$user_id, $startDate, $endDate]);
$modules = $stmt->fetchAll();

// Organize modules by day
$modulesByDay = [];
foreach ($modules as $module) {
    $day = (int)date('j', strtotime($module['exam_date']));
    if (!isset($modulesByDay[$day])) $modulesByDay[$day] = [];
    $modulesByDay[$day][] = $module;
}

// Get upcoming modules for sidebar
$stmt = $pdo->prepare("SELECT * FROM modules WHERE user_id = ? AND exam_date >= CURDATE() ORDER BY exam_date ASC LIMIT 5");
$stmt->execute([$user_id]);
$upcoming = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendrier | Exam Planner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/calendar.css">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="brand-text">
                    <span class="brand-title">ExamPlanner</span>
                    <span class="brand-subtitle">v2.0</span>
                </div>
            </a>
            <button class="sidebar-close" id="sidebarClose"><i class="fas fa-times"></i></button>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">Principal</span>
                <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-house"></i><span>Tableau de bord</span></a>
                <a href="calendar.php" class="nav-item active"><i class="fas fa-calendar-alt"></i><span>Calendrier</span></a>
                
            </div>
            <div class="nav-section">
                <span class="nav-label">Modules</span>
                <a href="add_module.php" class="nav-item"><i class="fas fa-plus-circle"></i><span>Nouveau module</span></a>
                <a href="modules.php" class="nav-item"><i class="fas fa-list"></i><span>Tous les modules</span></a>
            </div>
           
        </nav>

        <div class="sidebar-footer">
            <div class="user-mini">
                <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
                <div class="user-info">
                    <span class="user-name"><?= $user_name ?></span>
                    <span class="user-role">Étudiant</span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Déconnexion</span></a>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Main Content -->
    <main class="main-content">
        <header class="top-header">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a><i class="fas fa-chevron-right"></i><span>Calendrier</span>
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

        <div class="calendar-content">
            <div class="page-title">
                <h1><i class="fas fa-calendar-alt"></i> Calendrier</h1>
                <p>Visualisez vos examens et planifiez vos révisions</p>
            </div>

            <!-- Calendar Header -->
            <div class="calendar-header">
                <div class="month-nav">
                    <a href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="nav-btn"><i class="fas fa-chevron-left"></i></a>
                    <h2><?= ucfirst($monthName) ?> <?= $year ?></h2>
                    <a href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="nav-btn"><i class="fas fa-chevron-right"></i></a>
                </div>
                <a href="?month=<?= date('n') ?>&year=<?= date('Y') ?>" class="btn btn-ghost btn-sm">Aujourd'hui</a>
            </div>

            <!-- Calendar Grid -->
            <div class="calendar-card">
                <div class="calendar-weekdays">
                    <div>Dim</div><div>Lun</div><div>Mar</div><div>Mer</div><div>Jeu</div><div>Ven</div><div>Sam</div>
                </div>
                <div class="calendar-days">
                    <?php
                    // Empty cells before start
                    for ($i = 0; $i < $startingDay; $i++) {
                        echo '<div class="day-cell empty"></div>';
                    }
                    
                    // Days
                    $today = date('j');
                    $currentMonth = date('n') == $month && date('Y') == $year;
                    
                    for ($day = 1; $day <= $daysInMonth; $day++) {
                        $isToday = $currentMonth && $day == $today;
                        $dayModules = $modulesByDay[$day] ?? [];
                        $hasEvents = !empty($dayModules);
                        
                        $cellClass = 'day-cell';
                        if ($isToday) $cellClass .= ' today';
                        if ($hasEvents) $cellClass .= ' has-events';
                        
                        echo '<div class="' . $cellClass . '">';
                        echo '<span class="day-number">' . $day . '</span>';
                        
                        if ($hasEvents) {
                            echo '<div class="day-events">';
                            foreach (array_slice($dayModules, 0, 3) as $mod) {
                                $urgency = (strtotime($mod['exam_date']) - time()) / 86400;
                                $urgClass = $urgency <= 7 ? 'urgent' : ($urgency <= 14 ? 'soon' : 'normal');
                                echo '<div class="event-dot ' . $urgClass . '" title="' . htmlspecialchars($mod['module_name']) . '"></div>';
                            }
                            if (count($dayModules) > 3) {
                                echo '<span class="more-events">+' . (count($dayModules) - 3) . '</span>';
                            }
                            echo '</div>';
                            
                            // Tooltip with module names
                            echo '<div class="day-tooltip">';
                            foreach ($dayModules as $mod) {
                                $progress = $mod['progress'];
                                echo '<div class="tooltip-item">';
                                echo '<span class="tooltip-name">' . htmlspecialchars($mod['module_name']) . '</span>';
                                echo '<span class="tooltip-progress">' . $progress . '%</span>';
                                echo '</div>';
                            }
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>

            <!-- Upcoming Events -->
            <div class="upcoming-section">
                <h3><i class="fas fa-clock"></i> Examens à venir ce mois</h3>
                <div class="upcoming-list">
                    <?php if (!empty($modules)): ?>
                        <?php foreach ($modules as $module): 
                            $daysLeft = (int)((strtotime($module['exam_date']) - time()) / 86400);
                            $urgClass = $daysLeft <= 7 ? 'urgent' : ($daysLeft <= 14 ? 'soon' : 'normal');
                        ?>
                            <div class="upcoming-item <?= $urgClass ?>">
                                <div class="upcoming-date">
                                    <span class="day"><?= date('d', strtotime($module['exam_date'])) ?></span>
                                    <span class="month"><?= date('M', strtotime($module['exam_date'])) ?></span>
                                </div>
                                <div class="upcoming-info">
                                    <h4><?= htmlspecialchars($module['module_name']) ?></h4>
                                    <p><?= htmlspecialchars($module['teacher'] ?? 'Professeur non renseigné') ?></p>
                                </div>
                                <div class="upcoming-meta">
                                    <span class="badge badge-difficulty difficulty-<?= strtolower($module['difficulty']) ?>"><?= $module['difficulty'] ?></span>
                                    <span class="days-left"><?= $daysLeft > 0 ? $daysLeft . 'j restants' : 'Aujourd\'hui' ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-upcoming">
                            <i class="fas fa-calendar-check"></i>
                            <p>Aucun examen ce mois-ci</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const menuToggle = document.getElementById('menuToggle');
        const sidebarClose = document.getElementById('sidebarClose');

        function openSidebar() { if (sidebar) sidebar.classList.add('active'); if (overlay) overlay.classList.add('active'); }
        function closeSidebar() { if (sidebar) sidebar.classList.remove('active'); if (overlay) overlay.classList.remove('active'); }

        if (menuToggle) menuToggle.addEventListener('click', openSidebar);
        if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
        overlay.addEventListener('click', closeSidebar);

        // Theme
        const themeToggle = document.getElementById('themeToggle');
        const html = document.documentElement;
        
        if (themeToggle) {
            const savedTheme = localStorage.getItem('theme') || 'light';
            html.setAttribute('data-theme', savedTheme);
            const themeIcon = themeToggle.querySelector('i');
            if (themeIcon) {
                themeIcon.className = savedTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
            }

            themeToggle.addEventListener('click', (e) => {
                e.preventDefault();
                const current = html.getAttribute('data-theme');
                const next = current === 'light' ? 'dark' : 'light';
                
                // Animation du bouton
                themeToggle.style.transform = 'rotate(360deg)';
                setTimeout(() => {
                    themeToggle.style.transform = 'rotate(0deg)';
                }, 300);
                
                html.setAttribute('data-theme', next);
                localStorage.setItem('theme', next);
                if (themeIcon) {
                    themeIcon.className = next === 'light' ? 'fas fa-moon' : 'fas fa-sun';
                }
            });
        }
    </script>
</body>
</html>