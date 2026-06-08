<?php
declare(strict_types=1);
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');//si l'utilisateur n'est pas connecté, redirige vers la page de connexion
    exit;
}

$user_id = $_SESSION['user_id'];
$module_id = (int)($_GET['id'] ?? 0);

// Récupérer le module
$stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ? AND user_id = ?");
$stmt->execute([$module_id, $user_id]);
$module = $stmt->fetch();

if (!$module) {
    header('Location: dashboard.php');
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $module_name = trim($_POST['module_name'] ?? '');
    $teacher = trim($_POST['teacher'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'Medium';
    $career_importance = $_POST['career_importance'] ?? 'Medium';
    $understanding_level = $_POST['understanding_level'] ?? 'Medium';
    $exam_date = $_POST['exam_date'] ?? '';
    $progress = (int)($_POST['progress'] ?? 0);

    if (empty($module_name) || empty($exam_date)) {
        $error = 'Le nom du module et la date d\'examen sont obligatoires.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE modules 
            SET module_name = ?, teacher = ?, difficulty = ?, career_importance = ?, 
                understanding_level = ?, exam_date = ?, progress = ?
            WHERE id = ? AND user_id = ?
        ");
        if ($stmt->execute([$module_name, $teacher, $difficulty, $career_importance, $understanding_level, $exam_date, $progress, $module_id, $user_id])) {
            $success = 'Module mis à jour avec succès !';
            // Refresh module data
            $stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ? AND user_id = ?");
            $stmt->execute([$module_id, $user_id]);
            $module = $stmt->fetch();
        } else {
            $error = 'Erreur lors de la mise à jour.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Module | Exam Planner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/edit_module.css">
</head>
<body>
    <div class="page-container">
        <aside class="sidebar">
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
                <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
                <a href="add_module.php" class="nav-item"><i class="fa-solid fa-plus-circle"></i><span>Nouveau module</span></a>
                <a href="edit_module.php?id=<?= $module_id ?>" class="nav-item active"><i class="fa-solid fa-pen"></i><span>Modifier module</span></a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="page-header">
                <div class="header-left">
                    <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                    <h1><i class="fas fa-pen"></i> Modifier le Module</h1>
                </div>
                <a href="dashboard.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Retour</a>
            </header>

            <div class="form-container">
                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <form method="POST" class="module-form">
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Informations générales</h3>
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="module_name">Nom du module *</label>
                                <input type="text" id="module_name" name="module_name" value="<?= htmlspecialchars($module['module_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="teacher">Professeur</label>
                                <input type="text" id="teacher" name="teacher" value="<?= htmlspecialchars($module['teacher'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="exam_date">Date d'examen *</label>
                                <input type="date" id="exam_date" name="exam_date" value="<?= $module['exam_date'] ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-sliders-h"></i> Paramètres d'évaluation</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="difficulty">Difficulté</label>
                                <select id="difficulty" name="difficulty">
                                    <option value="Easy" <?= $module['difficulty'] === 'Easy' ? 'selected' : '' ?>>Facile</option>
                                    <option value="Medium" <?= $module['difficulty'] === 'Medium' ? 'selected' : '' ?>>Moyen</option>
                                    <option value="Hard" <?= $module['difficulty'] === 'Hard' ? 'selected' : '' ?>>Difficile</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="career_importance">Importance carrière</label>
                                <select id="career_importance" name="career_importance">
                                    <option value="Low" <?= $module['career_importance'] === 'Low' ? 'selected' : '' ?>>Faible</option>
                                    <option value="Medium" <?= $module['career_importance'] === 'Medium' ? 'selected' : '' ?>>Moyenne</option>
                                    <option value="High" <?= $module['career_importance'] === 'High' ? 'selected' : '' ?>>Élevée</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="understanding_level">Niveau de compréhension</label>
                                <select id="understanding_level" name="understanding_level">
                                    <option value="Low" <?= $module['understanding_level'] === 'Low' ? 'selected' : '' ?>>Faible</option>
                                    <option value="Medium" <?= $module['understanding_level'] === 'Medium' ? 'selected' : '' ?>>Moyen</option>
                                    <option value="High" <?= $module['understanding_level'] === 'High' ? 'selected' : '' ?>>Élevé</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-chart-pie"></i> Progression</h3>
                        <div class="progress-input">
                            <div class="form-group">
                                <label for="progress">Progression actuelle (%)</label>
                                <input type="range" id="progress" name="progress" min="0" max="100" value="<?= $module['progress'] ?>" oninput="updateProgress(this.value)">
                            </div>
                            <div class="progress-display">
                                <span id="progressValue"><?= $module['progress'] ?>%</span>
                                <div class="progress-bar-preview">
                                    <div class="progress-fill-preview" id="progressFill" style="width: <?= $module['progress'] ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="dashboard.php" class="btn btn-ghost">Annuler</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function updateProgress(val) {
            document.getElementById('progressValue').textContent = val + '%';
            document.getElementById('progressFill').style.width = val + '%';
        }
        document.getElementById('menuToggle').addEventListener('click', () => {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>