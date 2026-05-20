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

// Sorting
$sort = $_GET['sort'] ?? 'exam_date';
$order = $_GET['order'] ?? 'ASC';
$allowedSorts = ['module_name', 'exam_date', 'progress', 'difficulty', 'career_importance'];
$allowedOrders = ['ASC', 'DESC'];

if (!in_array($sort, $allowedSorts)) $sort = 'exam_date';
if (!in_array($order, $allowedOrders)) $order = 'ASC';

$nextOrder = $order === 'ASC' ? 'DESC' : 'ASC';

// Search
$search = trim($_GET['search'] ?? '');
$params = [$user_id];
$whereClause = "WHERE user_id = ?";

if (!empty($search)) {
    $whereClause .= " AND (module_name LIKE ? OR teacher LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get modules
$stmt = $pdo->prepare("SELECT * FROM modules $whereClause ORDER BY $sort $order");
$stmt->execute($params);
$modules = $stmt->fetchAll();

$totalModules = count($modules);

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    $selected = $_POST['selected'] ?? [];
    if (!empty($selected)) {
        $placeholders = implode(',', array_fill(0, count($selected), '?'));
        $stmt = $pdo->prepare("DELETE FROM modules WHERE id IN ($placeholders) AND user_id = ?");
        $stmt->execute(array_merge($selected, [$user_id]));
        header('Location: modules.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tous les modules | Exam Planner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/modules.css">
</head>
<body>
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
                <a href="dashboard.php" class="nav-item"><i class="fas fa-th-large"></i><span>Tableau de bord</span></a>
                <a href="calendar.php" class="nav-item"><i class="fas fa-calendar-alt"></i><span>Calendrier</span></a>
          
            </div>
            <div class="nav-section">
                <span class="nav-label">Modules</span>
                <a href="add_module.php" class="nav-item"><i class="fas fa-plus-circle"></i><span>Nouveau module</span></a>
                <a href="modules.php" class="nav-item active"><i class="fas fa-list"></i><span>Tous les modules</span></a>
           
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

    <main class="main-content">
        <header class="top-header">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a><i class="fas fa-chevron-right"></i><span>Modules</span>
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

        <div class="modules-content">
            <div class="page-title">
                <h1><i class="fas fa-list"></i> Tous les modules</h1>
                <p>Gérez et organisez vos modules d'étude</p>
            </div>

            <!-- Toolbar -->
            <div class="toolbar">
                <form method="GET" class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Rechercher un module..." value="<?= htmlspecialchars($search) ?>">
                    <?php if ($search): ?><a href="modules.php" class="clear-search"><i class="fas fa-times"></i></a><?php endif; ?>
                </form>
                <a href="add_module.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouveau module</a>
            </div>

            <?php if ($totalModules > 0): ?>
                <form method="POST" id="bulkForm">
                    <div class="table-card">
                        <div class="table-responsive">
                            <table class="modules-table">
                                <thead>
                                    <tr>
                                        <th class="checkbox-col"><input type="checkbox" id="selectAll"></th>
                                        <th>
                                            <a href="?sort=module_name&order=<?= $nextOrder ?>&search=<?= urlencode($search) ?>" class="sort-link">
                                                Module <?= $sort === 'module_name' ? '<i class="fas fa-sort-' . strtolower($order) . '"></i>' : '<i class="fas fa-sort"></i>' ?>
                                            </a>
                                        </th>
                                        <th>Professeur</th>
                                        <th>
                                            <a href="?sort=difficulty&order=<?= $nextOrder ?>&search=<?= urlencode($search) ?>" class="sort-link">
                                                Difficulté <?= $sort === 'difficulty' ? '<i class="fas fa-sort-' . strtolower($order) . '"></i>' : '<i class="fas fa-sort"></i>' ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?sort=career_importance&order=<?= $nextOrder ?>&search=<?= urlencode($search) ?>" class="sort-link">
                                                Importance <?= $sort === 'career_importance' ? '<i class="fas fa-sort-' . strtolower($order) . '"></i>' : '<i class="fas fa-sort"></i>' ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?sort=exam_date&order=<?= $nextOrder ?>&search=<?= urlencode($search) ?>" class="sort-link">
                                                Date <?= $sort === 'exam_date' ? '<i class="fas fa-sort-' . strtolower($order) . '"></i>' : '<i class="fas fa-sort"></i>' ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?sort=progress&order=<?= $nextOrder ?>&search=<?= urlencode($search) ?>" class="sort-link">
                                                Progression <?= $sort === 'progress' ? '<i class="fas fa-sort-' . strtolower($order) . '"></i>' : '<i class="fas fa-sort"></i>' ?>
                                            </a>
                                        </th>
                                        <th class="actions-col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($modules as $module): 
                                        $daysLeft = (int)((strtotime($module['exam_date']) - time()) / 86400);
                                    ?>
                                        <tr>
                                            <td><input type="checkbox" name="selected[]" value="<?= $module['id'] ?>" class="row-checkbox"></td>
                                            <td>
                                                <div class="module-name-cell">
                                                    <div class="module-color" style="background: hsl(<?= (crc32($module['module_name']) % 360) ?>, 70%, 60%);"></div>
                                                    <span><?= htmlspecialchars($module['module_name']) ?></span>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($module['teacher'] ?? '—') ?></td>
                                            <td><span class="badge badge-difficulty difficulty-<?= strtolower($module['difficulty']) ?>"><?= $module['difficulty'] ?></span></td>
                                            <td><span class="badge badge-importance importance-<?= strtolower($module['career_importance']) ?>"><?= $module['career_importance'] ?></span></td>
                                            <td>
                                                <span class="date-cell <?= $daysLeft <= 7 ? 'urgent' : '' ?>">
                                                    <?= date('d/m/Y', strtotime($module['exam_date'])) ?>
                                                    <?php if ($daysLeft <= 7 && $daysLeft >= 0): ?><i class="fas fa-exclamation-circle" title="Urgent"></i><?php endif; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="progress-cell">
                                                    <div class="progress-bar-mini">
                                                        <div class="progress-fill-mini" style="width: <?= $module['progress'] ?>%"></div>
                                                    </div>
                                                    <span><?= $module['progress'] ?>%</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="study.php?id=<?= $module['id'] ?>" class="btn-icon btn-study" title="Étudier"><i class="fas fa-play"></i></a>
                                                    <a href="edit_module.php?id=<?= $module['id'] ?>" class="btn-icon btn-edit" title="Modifier"><i class="fas fa-pen"></i></a>
                                                    <a href="delete_module.php?id=<?= $module['id'] ?>" class="btn-icon btn-delete" onclick="return confirm('Supprimer ce module ?')" title="Supprimer"><i class="fas fa-trash"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Bulk Actions -->
                    <div class="bulk-actions" id="bulkActions">
                        <span class="selected-count"><span id="selectedCount">0</span> sélectionné(s)</span>
                        <button type="submit" name="delete_selected" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer les modules sélectionnés ?')">
                            <i class="fas fa-trash"></i> Supprimer
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-illustration"><i class="fas fa-folder-open"></i></div>
                    <h3>Aucun module trouvé</h3>
                    <p><?= $search ? 'Aucun résultat pour "' . htmlspecialchars($search) . '"' : 'Commencez par ajouter votre premier module.' ?></p>
                    <a href="add_module.php" class="btn btn-primary btn-lg"><i class="fas fa-plus"></i> Ajouter un module</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const menuToggle = document.getElementById('menuToggle');
        const sidebarClose = document.getElementById('sidebarClose');

        function openSidebar() { sidebar.classList.add('active'); overlay.classList.add('active'); }
        function closeSidebar() { sidebar.classList.remove('active'); overlay.classList.remove('active'); }

        menuToggle.addEventListener('click', openSidebar);
        sidebarClose.addEventListener('click', closeSidebar);
        overlay.addEventListener('click', closeSidebar);

        // Theme
        const themeToggle = document.getElementById('themeToggle');
        const html = document.documentElement;
        const savedTheme = localStorage.getItem('theme') || 'light';
        html.setAttribute('data-theme', savedTheme);
        themeToggle.querySelector('i').className = savedTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';

        themeToggle.addEventListener('click', () => {
            const current = html.getAttribute('data-theme');
            const next = current === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            themeToggle.querySelector('i').className = next === 'light' ? 'fas fa-moon' : 'fas fa-sun';
        });

        // Select All
        const selectAll = document.getElementById('selectAll');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        const bulkActions = document.getElementById('bulkActions');
        const selectedCount = document.getElementById('selectedCount');

        function updateBulkActions() {
            const checked = document.querySelectorAll('.row-checkbox:checked');
            selectedCount.textContent = checked.length;
            bulkActions.style.display = checked.length > 0 ? 'flex' : 'none';
        }

        selectAll.addEventListener('change', () => {
            rowCheckboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkActions();
        });

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', updateBulkActions);
        });

        // Chatbase integration
        <?php
        // Get user data for Chatbase token
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            $chatbaseToken = generateChatbaseToken($user);
            echo "const chatbaseToken = '" . $chatbaseToken . "';";
        }
        ?>
        
        if (typeof chatbaseToken !== 'undefined') {
            window.chatbase('identify', { token: chatbaseToken });
        }
    </script>

    <!-- Chatbase Widget -->
    <script>
    (function(){if(!window.chatbase||window.chatbase("getState")!=="initialized"){window.chatbase=(...arguments)=>{if(!window.chatbase.q){window.chatbase.q.push(arguments)};window.chatbase=new Proxy(window.chatbase,{get(target,prop){if(prop==="q"){return target.q}return(...args)=>target(prop,...args)}})}const onLoad=function(){const script=document.createElement("script");script.src="https://www.chatbase.co/embed.min.js";script.id="XUZN3Fo78wofsNNxLAoyL";script.domain="www.chatbase.co";document.body.appendChild(script)};if(document.readyState==="complete"){onLoad()}else{window.addEventListener("load",onLoad)}})();
    </script>
</body>
</html>