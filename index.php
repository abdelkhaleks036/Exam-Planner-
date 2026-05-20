<?php
// index.php - Exam Planner Landing Page
// No heavy logic needed, content is static / JS
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Exam Planner | Organisez vos révisions</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
</head>
<body>
    iehve[]
    <!-- Navigation -->
    <nav class="navbar">
                <div class="nav-container">
            <a href="index.php" class="nav-logo">
             <div class="logo-icon"></div>
             <img src="packa.jpeg" alt="Réussie" class="logo-img">
        </a>
            <div class="nav-links">
                <a href="#features" class="nav-link">Fonctionnalités</a>
                <a href="#how-it-works" class="nav-link">Comment ça marche</a>
                <a href="http://localhost/Mesportfolio/Abdelkhaleksadik.php" class="nav-link">Portfolio</a>
                <a href="login.php" class="btn btn-ghost">Connexion</a>
                <a href="register.php" class="btn btn-primary">Inscription</a>
            </div>
            <button class="mobile-menu-btn" aria-label="Menu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-bg">
            <div class="gradient-orb orb-1"></div>
            <div class="gradient-orb orb-2"></div>
            <div class="gradient-orb orb-3"></div>
        </div>
        <div class="hero-container">
            <div class="hero-content">
                <div class="hero-badge">
                    <span class="badge-dot"></span>
                    Nouveau : IA de répartition intelligente
                </div>
                <h1 class="hero-title">
                    Organisez vos révisions<br>
                    <span class="gradient-text">comme un pro</span>
                </h1>
                <p class="hero-description">
                    Exam Planner transforme votre stress en stratégie. Visualisez votre temps, 
                    équilibrez vos matières et maximisez chaque minute de révision.
                </p>
                <div class="hero-actions">
                    <a href="register.php" class="btn btn-primary btn-lg">
                        Commencer gratuitement
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                    <!-- <a href="#demo" class="btn btn-outline btn-lg">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polygon points="10 8 16 12 10 16 10 8"></polygon>
                        </svg>
                        Voir la démo
                    </a>-->
                </div>
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-value">92%</span>
                        <span class="stat-label">Taux de réussite</span>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat">
                        <span class="stat-value">+30min</span>
                        <span class="stat-label">Gagnées/jour</span>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat">
                        <span class="stat-value">15k+</span>
                        <span class="stat-label">Étudiants</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="dashboard-preview">
                    <div class="preview-header">
                        <div class="preview-dots">
                            <span></span><span></span><span></span>
                        </div>
                        <div class="preview-title">Tableau de bord</div>
                    </div>
                    <div class="preview-body">
                        <div class="preview-card">
                            <div class="preview-card-header">
                                <div class="preview-avatar">M</div>
                                <div>
                                    <div class="preview-name">Mathématiques</div>
                                    <div class="preview-meta">12 jours restants</div>
                                </div>
                            </div>
                            <div class="preview-progress">
                                <div class="preview-progress-bar" style="width: 65%"></div>
                            </div>
                            <div class="preview-footer">
                                <span>65% complété</span>
                                <span>2.5h/jour</span>
                            </div>
                        </div>
                        <div class="preview-card">
                            <div class="preview-card-header">
                                <div class="preview-avatar" style="background: #f59e0b;">P</div>
                                <div>
                                    <div class="preview-name">Physique</div>
                                    <div class="preview-meta">8 jours restants</div>
                                </div>
                            </div>
                            <div class="preview-progress">
                                <div class="preview-progress-bar" style="width: 40%; background: #f59e0b;"></div>
                            </div>
                            <div class="preview-footer">
                                <span>40% complété</span>
                                <span>3h/jour</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- Features Section -->
    <section id="features" class="features-section">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">Fonctionnalités</span>
                <h2 class="section-title">Tout ce qu'il faut pour réussir</h2>
                <p class="section-subtitle">Des outils puissants conçus par et pour les étudiants</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon" style="background: #dbeafe; color: #2563eb;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <h3>Calendrier dynamique</h3>
                    <p>Visualisez tous vos examens et deadlines. Synchronisation automatique des dates clés.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon" style="background: #fef3c7; color: #d97706;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <h3>Répartiteur de temps</h3>
                    <p>Algorithme intelligent qui distribue les heures selon la difficulté et le temps restant.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon" style="background: #d1fae5; color: #059669;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                        </svg>
                    </div>
                    <h3>Tableau de bord</h3>
                    <p>Suivez votre progression, objectifs quotidiens et charge de travail en temps réel.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon" style="background: #fce7f3; color: #db2777;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="6"></circle>
                            <circle cx="12" cy="12" r="2"></circle>
                        </svg>
                    </div>
                    <h3>Sessions ciblées</h3>
                    <p>Plages de révision personnalisées avec technique Pomodoro intégrée.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon" style="background: #e0e7ff; color: #4f46e5;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                    </div>
                    <h3>Statistiques avancées</h3>
                    <p>Analysez votre efficacité et améliorez votre méthode de révision.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon" style="background: #f3e8ff; color: #7c3aed;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"></path>
                        </svg>
                    </div>
                    <h3>Sauvegarde Cloud</h3>
                    <p>Accédez à votre planning depuis n'importe quel appareil, en toute sécurité.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="how-section">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">Processus</span>
                <h2 class="section-title">Comment ça marche</h2>
                <p class="section-subtitle">Trois étapes simples pour dominer votre temps</p>
            </div>
            
            <div class="steps-container">
                <div class="step-card">
                    <div class="step-number">01</div>
                    <div class="step-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </div>
                    <h3>Définissez vos examens</h3>
                    <p>Ajoutez vos matières, dates et volume de révision estimé. Notre système fait le reste.</p>
                </div>
                
                <div class="step-connector">
                    <svg width="40" height="12" viewBox="0 0 40 12" fill="none">
                        <path d="M0 6h35m0 0l-5-5m5 5l-5 5" stroke="currentColor" stroke-width="2"/>
                    </svg>
                </div>
                
                <div class="step-card">
                    <div class="step-number">02</div>
                    <div class="step-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 5 15.34a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.66 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.66a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                        </svg>
                    </div>
                    <h3>Analyse automatique</h3>
                    <p>Notre moteur calcule le temps restant et répartit en micro-sessions optimales.</p>
                </div>
                
                <div class="step-connector">
                    <svg width="40" height="12" viewBox="0 0 40 12" fill="none">
                        <path d="M0 6h35m0 0l-5-5m5 5l-5 5" stroke="currentColor" stroke-width="2"/>
                    </svg>
                </div>
                
                <div class="step-card">
                    <div class="step-number">03</div>
                    <div class="step-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </div>
                    <h3>Planification proactive</h3>
                    <p>Recevez un agenda optimisé avec rappels et ajustements en temps réel.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-bg">
            <div class="cta-orb orb-1"></div>
            <div class="cta-orb orb-2"></div>
        </div>
        <div class="container">
            <div class="cta-content">
                <h2>Prêt à maîtriser votre temps ?</h2>
                <p>Rejoignez des milliers d'étudiants qui ont transformé leur stress en réussite.</p>
                <div class="cta-actions">
                    <a href="register.php" class="btn btn-white btn-lg">
                        Créer un compte gratuit
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                    <a href="login.php" class="btn btn-ghost-white btn-lg">J'ai déjà un compte</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                        <a href="index.php" class="nav-logo">
             <div class="logo-icon"></div>
             <img src="packa.jpeg" alt="Réussie" class="logo-img">
        </a>
                    <p>Organisez, répartissez, réussissez.</p>
                </div>
               <!-- <div class="footer-links">
                    <a href="#">Mentions légales</a>
                    <a href="#">Confidentialité</a>
                    <a href="#">Contact</a>
                </div> -->
            </div>
            <div class="footer-bottom">
                <p> Exam Planner. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

   
    </script>
</body>
</html>