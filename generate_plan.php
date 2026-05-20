<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id      = $_SESSION['user_id'];
$user_name    = htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8');

$stmt = $pdo->prepare("SELECT * FROM modules WHERE user_id = ? ORDER BY exam_date ASC");
$stmt->execute([$user_id]);
$modules = $stmt->fetchAll();

$totalModules  = count($modules);
$planGenerated = false;
$planContent   = '';
$planJson      = null;
$error         = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $totalModules > 0) {
    $hoursPerDay  = max(1, min(10, (int)($_POST['hours_per_day'] ?? 4)));
    $studentNotes = trim($_POST['student_notes'] ?? '');

    if (empty(GROQ_API_KEY)) {
        $error = "Clé API Groq non configurée.";
    } else {
        $modulesData = [];
        foreach ($modules as $module) {
            $daysLeft      = max(0, (int)((strtotime($module['exam_date']) - strtotime(date('Y-m-d'))) / 86400));
            $modulesData[] = [
                'nom'            => $module['module_name'],
                'difficulte'     => $module['difficulty'],
                'importance'     => $module['career_importance'],
                'progression'    => $module['progress'],
                'jours_restants' => $daysLeft
            ];
        }

        // PHP calcule la distribution des heures
        $nbModules   = count($modulesData);
        $sessions    = [];

        // Trier modules par priorité
        usort($modulesData, function($a, $b) {
            $score = ['Hard'=>3,'Medium'=>2,'Easy'=>1];
            $imp   = ['High'=>3,'Medium'=>2,'Low'=>1];
            return ($score[$b['difficulte']] + $imp[$b['importance']]) 
                 - ($score[$a['difficulte']] + $imp[$a['importance']]);
        });

        // Distribuer sur 7 jours
        for ($day = 1; $day <= 7; $day++) {
            $dayHours    = $hoursPerDay;
            $daySessions = [];
            $moduleIndex = ($day - 1) % $nbModules;

            // session 1 (60%)
            $h1 = round($dayHours * 0.6);
            $daySessions[] = [
                'module' => $modulesData[$moduleIndex]['nom'],
                'hours'  => $h1
            ];

            // session 2 (40%)
            $nextIndex = ($moduleIndex + 1) % $nbModules;
            $h2 = $dayHours - $h1;
            $daySessions[] = [
                'module' => $modulesData[$nextIndex]['nom'],
                'hours'  => $h2
            ];

            $sessions[] = ['day' => $day, 'sessions' => $daySessions];
        }

        // AI donne seulement les conseils
        $prompt  = "Tu es un coach étudiant. Pour chaque module, donne un conseil d'étude court (max 10 mots).\n";
        $prompt .= "Réponds UNIQUEMENT en JSON valide, sans texte avant ou après, sans markdown, sans backticks.\n";
        $prompt .= 'Format exact : {\"tips\":{\"NomModule\":\"conseil court\",\"NomModule2\":\"conseil2\"}}' . "\n\n";
        $prompt .= "Modules :\n";
        foreach ($modulesData as $m) {
            $prompt .= "- {$m['nom']} (Difficulté: {$m['difficulte']}, Progression: {$m['progression']}%)\n";
        }
        if (!empty($studentNotes)) {
            $prompt .= "\nNote de l'étudiant : $studentNotes\n";
        }

        $url      = 'https://api.groq.com/openai/v1/chat/completions';
        $postData = [
            'model'           => 'llama-3.3-70b-versatile',
            'messages'        => [
                ['role' => 'system', 'content' => 'Tu réponds uniquement en JSON valide.'],
                ['role' => 'user',   'content' => $prompt]
            ],
            'max_tokens'      => 2000,
            'temperature'     => 0.3,
            'response_format' => ['type' => 'json_object'],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . GROQ_API_KEY
            ],
            CURLOPT_POSTFIELDS     => json_encode($postData),
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RESOLVE        => ['api.groq.com:443:172.64.149.20'],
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
            $data       = json_decode($response, true);
            $rawContent = $data['choices'][0]['message']['content'] ?? '';
            $tipsJson   = json_decode($rawContent, true);
            $tips       = $tipsJson['tips'] ?? [];

            // Fusionner sessions + tips
            $planJson = ['days' => []];
            foreach ($sessions as $dayData) {
                $daySessions = [];
                foreach ($dayData['sessions'] as $s) {
                    $daySessions[] = [
                        'module' => $s['module'],
                        'hours'  => $s['hours'],
                        'tip'    => $tips[$s['module']] ?? 'Révise bien ce module.'
                    ];
                }
                $planJson['days'][] = [
                    'day'      => $dayData['day'],
                    'sessions' => $daySessions
                ];
            }

            $planGenerated = true;
            $planContent   = json_encode($planJson);

            try {
                $saveStmt = $pdo->prepare("INSERT INTO study_plans (user_id, generated_plan, created_at) VALUES (?, ?, NOW())");
                $saveStmt->execute([$user_id, $planContent]);
            } catch (Exception $e) {
                error_log("Erreur sauvegarde: " . $e->getMessage());
            }
        }
    }
}

function jsonToText(array $planJson): string {
    $html = '';
    foreach ($planJson['days'] as $day) {
        $html .= "<h2>Jour {$day['day']}</h2><ul>";
        foreach ($day['sessions'] as $s) {
            $html .= "<li><strong>" . htmlspecialchars($s['module']) . "</strong> : {$s['hours']}h — " . htmlspecialchars($s['tip']) . "</li>";
        }
        $html .= "</ul>";
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générer un Plan | Exam Planner</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/generate_plan.css">
    <style>
        .hours-input {
            margin-bottom: 24px;
            text-align: center;
        }
        .hours-input label {
            display: block;
            font-weight: 600;
            color: #475569;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }
        .hours-selector {
            display: inline-flex;
            gap: 0;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }
        .hour-btn {
            padding: 10px 22px;
            border: none;
            border-right: 1px solid #e2e8f0;
            background: white;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            color: #64748b;
            transition: all 0.2s;
        }
        .hour-btn:last-child { border-right: none; }
        .hour-btn:hover { background: #f1f5f9; color: #2563eb; }
        .hour-btn.active { background: #2563eb; color: white; }

        .notes-input {
            margin-bottom: 24px;
        }
        .notes-input label {
            display: block;
            font-weight: 600;
            color: #475569;
            margin-bottom: 10px;
            font-size: 0.95rem;
        }
        .notes-input label i {
            color: #2563eb;
            margin-right: 6px;
        }
        .notes-input textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            color: #334155;
            resize: vertical;
            transition: border-color 0.2s;
            box-sizing: border-box;
            background: white;
        }
        .notes-input textarea:focus {
            outline: none;
            border-color: #2563eb;
        }

        .result-content h2 {
            color: #1e3a8a;
            margin: 20px 0 10px;
            font-size: 1.3rem;
        }
        .result-content ul {
            padding-left: 20px;
            margin: 8px 0;
        }
        .result-content li {
            margin-bottom: 8px;
            line-height: 1.6;
            color: #334155;
        }
        .result-content strong {
            color: #1e3a8a;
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
            <a href="generate_plan.php" class="nav-item active"><i class="fas fa-magic"></i><span>Générer un plan</span></a>
            <a href="my_plans.php"      class="nav-item"><i class="fas fa-history"></i><span>Mes plans</span></a>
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
                <div class="breadcrumb"><span>Générer un Plan d'Étude</span></div>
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
                    <div class="plan-icon"><i class="fas fa-magic"></i></div>
                    <h1>Générer mon Plan d'Étude</h1>
                </div>

                <?php if ($totalModules === 0): ?>
                    <div class="empty-modules">
                        <i class="fas fa-book-open"></i>
                        <h3>Aucun module trouvé</h3>
                        <p>Ajoute des modules pour générer un plan.</p>
                        <a href="add_module.php" class="btn btn-primary" style="margin-top:16px">
                            <i class="fas fa-plus"></i> Ajouter un module
                        </a>
                    </div>

                <?php elseif ($planGenerated && $planJson): ?>
                    <div class="plan-success-badge">
                        <span class="badge">
                            <i class="fas fa-check-circle"></i>
                            Plan généré le <?= date('d/m/Y à H:i') ?>
                        </span>
                    </div>

                    <div class="result-content">
                        <?= jsonToText($planJson) ?>
                    </div>

                    <div class="plan-actions">
                        <a href="generate_plan.php" class="btn btn-primary">
                            <i class="fas fa-redo"></i> Régénérer un plan
                        </a>
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
                    </div>

                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="error-message">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="planForm" class="plan-form">
                        <div class="hours-input">
                            <label for="hours_per_day">
                                <i class="fas fa-clock"></i>
                                Combien d'heures peux-tu étudier par jour ?
                            </label>
                            <div class="hours-selector">
                                <button type="button" class="hour-btn" onclick="setHours(2, this)">2h</button>
                                <button type="button" class="hour-btn active" onclick="setHours(4, this)">4h</button>
                                <button type="button" class="hour-btn" onclick="setHours(5, this)">5h</button>
                                <button type="button" class="hour-btn" onclick="setHours(6, this)">6h</button>
                                <button type="button" class="hour-btn" onclick="setHours(8, this)">8h</button>
                            </div>
                            <input type="hidden" name="hours_per_day" id="hours_per_day" value="4">
                        </div>

                        <div class="notes-input">
                            <label for="student_notes">
                                <i class="fas fa-pen"></i>
                                As-tu des remarques particulières ? (optionnel)
                            </label>
                            <textarea 
                                name="student_notes" 
                                id="student_notes" 
                                placeholder="Ex: Je suis faible en algorithmique, j'ai un projet à rendre jeudi, je préfère étudier le matin..."
                                rows="3"
                            ></textarea>
                        </div>

                        <button type="submit" class="generate-btn" id="generateBtn">
                            <i class="fas fa-sparkles"></i>
                            Générer mon plan d'étude
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function setHours(h, btn) {
            document.getElementById('hours_per_day').value = h;
            document.querySelectorAll('.hour-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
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
