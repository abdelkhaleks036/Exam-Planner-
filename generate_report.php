<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id  = $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare("SELECT * FROM modules WHERE user_id = ? ORDER BY exam_date ASC");
$stmt->execute([$user_id]);
$modules = $stmt->fetchAll();

$totalModules    = count($modules);
$reportGenerated = false;
$reportContent   = '';
$error           = '';

// Calculer les stats
$avgProgress      = 0;
$completedModules = 0;
$urgentModules    = 0;

if ($totalModules > 0) {
    $sumProgress = array_sum(array_column($modules, 'progress'));
    $avgProgress = round($sumProgress / $totalModules);

    foreach ($modules as $module) {
        $daysLeft = max(0, (int)((strtotime($module['exam_date']) - strtotime(date('Y-m-d'))) / 86400));
        if ($module['progress'] >= 100) $completedModules++;
        if ($daysLeft <= 7) $urgentModules++;
    }
}

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $totalModules > 0) {

    if (empty(GROQ_API_KEY)) {
        $error = "Clé API Groq non configurée.";
    } else {

        $modulesData = [];
        foreach ($modules as $module) {
            $daysLeft      = max(0, (int)((strtotime($module['exam_date']) - strtotime(date('Y-m-d'))) / 86400));
            $modulesData[] = [
                'nom'            => $module['module_name'],
                'professeur'     => $module['teacher'] ?? 'Non renseigné',
                'difficulte'     => $module['difficulty'],
                'importance'     => $module['career_importance'],
                'comprehension'  => $module['understanding_level'],
                'progression'    => $module['progress'],
                'date_examen'    => $module['exam_date'],
                'jours_restants' => $daysLeft
            ];
        }

        $prompt  = "Tu es un coach étudiant expert. Crée un plan d'étude personnalisé en français pour un étudiant nommé $user_name.\n\n";
        $prompt .= "MODULES À ÉTUDIER :\n";
        foreach ($modulesData as $m) {
            $prompt .= "- {$m['nom']} (Difficulté: {$m['difficulte']}, Importance: {$m['importance']}, Compréhension: {$m['comprehension']}, Progression: {$m['progression']}%, Examen dans {$m['jours_restants']} jours le {$m['date_examen']})\n";
        }
        $prompt .= "\nINSTRUCTIONS :\n";
        $prompt .= "1. Organise les modules par priorité\n";
        $prompt .= "2. Propose un emploi du temps quotidien réaliste\n";
        $prompt .= "3. Donne des conseils spécifiques pour chaque module\n";
        $prompt .= "4. Inclus des techniques de mémorisation\n";
        $prompt .= "5. Format : Markdown avec sections claires\n";

        // ✅ GROQ
        $url = 'https://api.groq.com/openai/v1/chat/completions';

        $postData = [
            'model'       => 'llama-3.3-70b-versatile',
            'messages'    => [
                ['role' => 'system', 'content' => 'Tu es un coach étudiant expert et bienveillant.'],
                ['role' => 'user',   'content' => $prompt]
            ],
            'max_tokens'  => 2000,
            'temperature' => 0.7
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . GROQ_API_KEY  // ✅
            ],
            CURLOPT_POSTFIELDS     => json_encode($postData),
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
          
            

        ]);

        $response  = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlError) {
            $error = "Erreur de connexion : " . htmlspecialchars($curlError);
        } elseif ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $error     = "Erreur Groq : " . htmlspecialchars($errorData['error']['message'] ?? "code $httpCode");
        } else {
            $data        = json_decode($response, true);
            $planContent = $data['choices'][0]['message']['content'] ?? '';  // ✅ Groq format

            if (!empty($planContent)) {
                $planGenerated = true;
                try {
                    $saveStmt = $pdo->prepare("INSERT INTO study_plans (user_id, generated_plan, created_at) VALUES (?, ?, NOW())");
                    $saveStmt->execute([$user_id, $planContent]);
                } catch (Exception $e) {
                    error_log("Erreur sauvegarde: " . $e->getMessage());
                }
            } else {
                $error = "Réponse Groq invalide.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générer un Rapport | Exam Planner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/generate_report.css">
</head>
<body>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <button class="sidebar-close" id="sidebarClose" aria-label="Fermer le menu">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-th-large"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="calendar.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Calendrier</span>
            </a>
          
            <a href="add_module.php" class="nav-item">
                <i class="fas fa-plus-circle"></i>
                <span>Nouveau module</span>
            </a>
            <a href="modules.php" class="nav-item">
                <i class="fas fa-list"></i>
                <span>Tous les modules</span>
            </a>
            <a href="generate_report.php" class="nav-item active">
                <i class="fas fa-file-alt"></i>
                <span>Générer un rapport</span>
            </a>
            <a href="generate_plan.php" class="nav-item">
                <i class="fas fa-magic"></i>
                <span>Générer un plan</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">
        <header class="top-header">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle" aria-label="Ouvrir le menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <span>Générer un Rapport</span>
                </div>
            </div>
            <div class="header-right">
                <button class="header-btn" id="themeToggle" aria-label="Changer de thème">
                    <i class="fas fa-moon"></i>
                </button>
                <div class="header-user">
                    <div class="header-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
                    <span class="header-name"><?= $user_name ?></span>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <div class="report-container">
                <div class="report-header">
                    <div class="report-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h1>Rapport de Progression</h1>
                    <p>Analyse Gemini de ta progression et recommandations personnalisées</p>
                </div>

                <?php if ($totalModules === 0): ?>
                    <div class="empty-modules">
                        <div class="empty-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <h3>Aucun module trouvé</h3>
                        <p>Ajoute des modules pour générer un rapport.</p>
                        <a href="add_module.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Ajouter un module
                        </a>
                    </div>

                <?php elseif (!$reportGenerated): ?>
                    <div class="stats-preview">
                        <div class="stat-box stat-total">
                            <div class="stat-icon-bg"><i class="fas fa-book-open"></i></div>
                            <div class="number"><?= $totalModules ?></div>
                            <div class="label">Modules</div>
                        </div>
                        <div class="stat-box stat-progress">
                            <div class="stat-icon-bg"><i class="fas fa-chart-line"></i></div>
                            <div class="number"><?= $avgProgress ?>%</div>
                            <div class="label">Progression</div>
                        </div>
                        <div class="stat-box stat-completed">
                            <div class="stat-icon-bg"><i class="fas fa-check-circle"></i></div>
                            <div class="number"><?= $completedModules ?></div>
                            <div class="label">Terminés</div>
                        </div>
                        <div class="stat-box stat-urgent">
                            <div class="stat-icon-bg"><i class="fas fa-exclamation-triangle"></i></div>
                            <div class="number"><?= $urgentModules ?></div>
                            <div class="label">Urgents</div>
                        </div>
                    </div>

                    <div class="report-intro">
                        <div class="report-analyze-icon">
                            <i class="fas fa-microscope"></i>
                        </div>
                        <p class="report-description">
                            Gemini va analyser tes <strong><?= $totalModules ?> modules</strong> et générer un rapport détaillé avec recommandations.
                        </p>

                        <div class="report-preview-list">
                            <h4><i class="fas fa-clipboard-check"></i> Ce que contiendra le rapport :</h4>
                            <ul>
                                <li><i class="fas fa-chart-pie"></i> Analyse globale de ta progression</li>
                                <li><i class="fas fa-search"></i> Identification des forces et faiblesses</li>
                                <li><i class="fas fa-exclamation-circle"></i> Alertes sur les modules en risque</li>
                                <li><i class="fas fa-lightbulb"></i> Recommandations personnalisées</li>
                                <li><i class="fas fa-bullseye"></i> Objectifs et priorités</li>
                            </ul>
                        </div>

                        <form method="POST" id="reportForm" class="report-form">
                            <button type="submit" class="generate-btn" id="generateBtn">
                                <i class="fas fa-sparkles"></i>
                                Générer mon rapport IA
                            </button>
                        </form>

                        <div class="loading" id="loading">
                            <div class="spinner"></div>
                            <p>Gemini analyse ta progression...</p>
                            <small>Cela peut prendre 10-20 secondes</small>
                        </div>

                        <?php if ($error): ?>
                            <div class="error-msg">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php else: ?>
                    <div class="report-success-badge">
                        <span class="badge">
                            <i class="fas fa-check-circle"></i>
                            Rapport généré le <?= date('d/m/Y à H:i') ?>
                        </span>
                    </div>

                    <div class="report-result">
                        <div class="result-header">
                            <h2><i class="fas fa-file-contract"></i> Rapport de Progression</h2>
                        </div>
                        <div class="result-content">
                            <?= nl2br(htmlspecialchars($reportContent)) ?>
                        </div>
                    </div>

                    <div class="report-actions">
                        <a href="generate_report.php" class="btn btn-primary">
                            <i class="fas fa-redo"></i> Nouveau rapport
                        </a>
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <script>
        document.getElementById('reportForm')?.addEventListener('submit', function () {
            document.getElementById('generateBtn').disabled = true;
            document.getElementById('loading').classList.add('active');
        });

        const sidebar        = document.getElementById('sidebar');
        const menuToggle     = document.getElementById('menuToggle');
        const sidebarClose   = document.getElementById('sidebarClose');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function openSidebar()  { sidebar.classList.add('active'); sidebarOverlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
        function closeSidebar() { sidebar.classList.remove('active'); sidebarOverlay.classList.remove('active'); document.body.style.overflow = ''; }

        menuToggle?.addEventListener('click', openSidebar);
        sidebarClose?.addEventListener('click', closeSidebar);
        sidebarOverlay?.addEventListener('click', closeSidebar);

        const themeToggle = document.getElementById('themeToggle');
        const html        = document.documentElement;
        const icon        = themeToggle.querySelector('i');

        const savedTheme = localStorage.getItem('theme') || 'light';
        html.setAttribute('data-theme', savedTheme);
        updateThemeIcon(savedTheme);

        themeToggle?.addEventListener('click', () => {
            const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            updateThemeIcon(next);
        });

        function updateThemeIcon(theme) {
            icon.className = theme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
        }

        window.addEventListener('resize', () => { if (window.innerWidth > 1024) closeSidebar(); });
    </script>
</body>
</html>