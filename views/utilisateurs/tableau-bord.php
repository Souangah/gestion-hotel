<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HM 2026 · Dashboard Prestige</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts - Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        /* ===== PALETTE NOIR & BLANC ÉLÉGANTE ===== */
        :root {
            --black: #000000;
            --black-soft: #1a1a1a;
            --black-light: #2d2d2d;
            --white: #ffffff;
            --white-soft: #f8f9fc;
            --gray-100: #f1f4f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e0;
            --gray-400: #94a3b8;
            --gray-500: #64748b;
            --gray-600: #475569;
            --gray-700: #334155;
            
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            
            --sidebar-width: 280px;
            --sidebar-collapsed: 88px;
            --navbar-height: 80px;
            
            --border-radius-card: 20px;
            --border-radius-sm: 14px;
            
            --box-shadow: 0 20px 35px -10px rgba(0,0,0,0.03), 0 2px 8px rgba(0,0,0,0.02);
            --box-shadow-hover: 0 25px 45px -12px rgba(0,0,0,0.08), 0 4px 12px rgba(0,0,0,0.04);
            
            --transition: all 0.25s cubic-bezier(0.2, 0, 0, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--white-soft);
            color: var(--gray-700);
            font-weight: 400;
            line-height: 1.6;
        }

        /* ===== NAVBAR ===== */
        .navbar-custom {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            height: var(--navbar-height);
            position: fixed;
            top: 0;
            right: 0;
            left: 0;
            z-index: 1030;
            transition: left var(--transition);
            border-bottom: 1px solid var(--gray-200);
            padding: 0 32px;
        }

        .navbar-custom.expanded { left: var(--sidebar-width); }
        .navbar-custom.collapsed { left: var(--sidebar-collapsed); }

        .navbar-brand {
            color: var(--black);
            font-weight: 700;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            letter-spacing: -0.02em;
        }

        .navbar-brand i {
            font-size: 1.8rem;
            margin-right: 12px;
            color: var(--black);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info img {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            border: 2px solid var(--gray-200);
            transition: var(--transition);
        }

        .user-info img:hover {
            border-color: var(--black);
            transform: scale(1.02);
        }

        .notification-badge {
            position: relative;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--white);
            border: 1px solid var(--gray-200);
            transition: var(--transition);
            cursor: pointer;
        }

        .notification-badge:hover {
            background: var(--black);
            border-color: var(--black);
            color: var(--white);
        }

        .notification-badge .badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: var(--danger);
            color: var(--white);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.65rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            border: 2px solid var(--white);
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--black);
            color: var(--white);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            transition: width var(--transition);
            overflow-y: auto;
            overflow-x: hidden;
            box-shadow: 5px 0 30px rgba(0,0,0,0.1);
        }

        .sidebar.collapsed { width: var(--sidebar-collapsed); }

        .sidebar-header {
            height: var(--navbar-height);
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        .sidebar-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
            white-space: nowrap;
            color: var(--white);
            letter-spacing: -0.01em;
        }

        .sidebar.collapsed .sidebar-header h3 { display: none; }

        .toggle-btn {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            color: var(--white);
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            cursor: pointer;
        }

        .toggle-btn:hover {
            background: var(--white);
            color: var(--black);
            border-color: var(--white);
        }

        .sidebar-menu {
            list-style: none;
            padding: 24px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 24px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: var(--transition);
            white-space: nowrap;
            border-left: 3px solid transparent;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.04);
            color: var(--white);
            border-left-color: var(--white);
        }

        .sidebar-menu i {
            font-size: 1.25rem;
            margin-right: 16px;
            min-width: 24px;
            text-align: center;
        }

        .sidebar.collapsed .sidebar-menu span { display: none; }
        .sidebar.collapsed .sidebar-menu i { margin-right: 0; }
        .sidebar.collapsed .sidebar-menu a { justify-content: center; padding: 14px 0; }

        .menu-label {
            padding: 24px 24px 8px;
            color: rgba(255,255,255,0.3);
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 700;
        }

        .sidebar.collapsed .menu-label { display: none; }

        .badge-notification {
            position: absolute;
            right: 24px;
            background: var(--white);
            color: var(--black);
            border-radius: 50%;
            width: 22px;
            height: 22px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--navbar-height);
            padding: 32px;
            transition: margin-left var(--transition);
            min-height: calc(100vh - var(--navbar-height));
            background: var(--white-soft);
        }

        .main-content.collapsed { margin-left: var(--sidebar-collapsed); }

        .page-header {
            margin-bottom: 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--black);
            margin: 0;
            letter-spacing: -0.02em;
        }

        .date-badge {
            background: var(--white);
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 0.85rem;
            border: 1px solid var(--gray-200);
            color: var(--gray-600);
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: var(--box-shadow);
        }

        /* ===== STAT CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            grid-column: span 3;
            background: var(--white);
            border-radius: var(--border-radius-card);
            padding: 24px;
            border: 1px solid var(--gray-200);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            display: flex;
            align-items: flex-start;
            gap: 16px;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--box-shadow-hover);
            border-color: var(--gray-300);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: var(--black);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            flex-shrink: 0;
        }

        .stat-content {
            flex: 1;
        }

        .stat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray-500);
            font-weight: 600;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--black);
            line-height: 1.2;
            margin-bottom: 4px;
        }

        .stat-trend {
            font-size: 0.7rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 30px;
            background: var(--white);
            border: 1px solid var(--gray-200);
            color: var(--gray-600);
        }

        .trend-up { color: var(--success); }
        .trend-down { color: var(--danger); }

        /* ===== CHART CONTAINER ===== */
        .chart-card {
            background: var(--white);
            border-radius: var(--border-radius-card);
            padding: 24px;
            border: 1px solid var(--gray-200);
            box-shadow: var(--box-shadow);
            margin-bottom: 24px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-header h5 {
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray-600);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .badge-black {
            background: var(--black);
            color: var(--white);
            padding: 4px 14px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        #revenueChart {
            height: 200px !important;
            width: 100% !important;
        }

        /* ===== ROOM GRID ===== */
        .room-status-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .room-stat-card {
            background: var(--white);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid var(--gray-200);
            text-align: center;
        }

        .room-stat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: var(--gray-500);
            font-weight: 600;
            margin-bottom: 8px;
        }

        .room-stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 4px;
        }

        .room-stat-percent {
            font-size: 0.7rem;
            color: var(--gray-500);
        }

        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(56px, 1fr));
            gap: 10px;
            margin-top: 16px;
        }

        .room-item {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.8rem;
            color: var(--white);
            transition: var(--transition);
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        }

        .room-item:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 16px rgba(0,0,0,0.06);
        }

        .room-available { background: var(--success); }
        .room-occupied { background: var(--danger); }
        .room-reserved { background: var(--warning); color: var(--black); }

        .room-item small {
            font-size: 0.55rem;
            opacity: 0.9;
        }

        /* ===== SECTION TITLES ===== */
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--black);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            color: var(--black);
        }

        /* ===== DIVIDER ===== */
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--gray-200), transparent);
            margin: 32px 0 24px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1400px) {
            .stat-card { grid-column: span 4; }
        }

        @media (max-width: 1200px) {
            .stat-card { grid-column: span 6; }
            .room-status-cards { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 992px) {
            .stats-grid { grid-template-columns: repeat(6, 1fr); }
            .stat-card { grid-column: span 3; }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: var(--sidebar-collapsed);
                transform: translateX(-100%);
            }
            .sidebar.mobile-open {
                transform: translateX(0);
                width: var(--sidebar-width);
            }
            .main-content {
                margin-left: 0;
                padding: 24px;
            }
            .navbar-custom { left: 0 !important; }
            .mobile-toggle { display: block !important; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .stat-card { grid-column: span 1; }
            .room-status-cards { grid-template-columns: 1fr; }
        }

        .mobile-toggle {
            display: none;
            background: transparent;
            border: none;
            color: var(--black);
            font-size: 1.6rem;
            margin-right: 16px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stat-card, .chart-card, .room-stat-card {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
        }
    </style>
</head>
<body>
<?php include "config/dashboard.php"; ?>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid p-0">
            <!-- Header -->
            <div class="page-header">
                <h1><i class="bi bi-speedometer2 me-2"></i> Tableau de bord</h1>
                <div class="date-badge">
                    <i class="bi bi-calendar3"></i> 11 février 2026
                </div>
            </div>

            <!-- Section 1: Indicateurs clés -->
            <div class="section-title">
                <i class="bi bi-graph-up"></i> Indicateurs financiers
            </div>
            
            <div class="stats-grid">
                <!-- Recette du jour -->
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Recette du jour</div>
                        <div class="stat-value">450 000 F</div>
                        <span class="stat-trend trend-up"><i class="bi bi-arrow-up-short"></i> +12%</span>
                    </div>
                </div>
                
                <!-- Dépense du jour -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--gray-600);"><i class="bi bi-cart-check"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Dépense du jour</div>
                        <div class="stat-value">125 000 F</div>
                        <span class="stat-trend trend-down"><i class="bi bi-arrow-down-short"></i> -5%</span>
                    </div>
                </div>
                
                <!-- Résultat du jour -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--gray-700);"><i class="bi bi-graph-up-arrow"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Résultat du jour</div>
                        <div class="stat-value">325 000 F</div>
                        <span class="stat-trend trend-up"><i class="bi bi-arrow-up-short"></i> +18%</span>
                    </div>
                </div>
                
                <!-- Trésorerie -->
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-bank"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Trésorerie</div>
                        <div class="stat-value">2,45M F</div>
                        <span class="stat-trend trend-up"><i class="bi bi-arrow-up-short"></i> +8%</span>
                    </div>
                </div>
            </div>

            <!-- Section 2: Finances & Fournisseurs -->
            <div class="section-title mt-4">
                <i class="bi bi-pie-chart"></i> Dettes & Créances
            </div>
            
            <div class="stats-grid">
                <!-- Dettes fournisseurs -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--gray-700);"><i class="bi bi-credit-card-2-back"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Dettes fournisseurs</div>
                        <div class="stat-value">850 000 F</div>
                        <span class="stat-trend trend-down"><i class="bi bi-arrow-down-short"></i> -3%</span>
                    </div>
                </div>
                
                <!-- Créances clients -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--gray-600);"><i class="bi bi-receipt"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Créances clients</div>
                        <div class="stat-value">224 500 F</div>
                        <span class="stat-trend trend-up"><i class="bi bi-arrow-up-short"></i> +5%</span>
                    </div>
                </div>
                
                <!-- Immobilisations -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--gray-700);"><i class="bi bi-building"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Immobilisations</div>
                        <div class="stat-value">2 000 F</div>
                        <span class="stat-trend">Stable</span>
                    </div>
                </div>
                
                <!-- Prestataires -->
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-people"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Prestataires</div>
                        <div class="stat-value">5</div>
                        <span class="stat-trend">Actifs</span>
                    </div>
                </div>
            </div>

            <!-- Section 3: Personnel -->
            <div class="section-title mt-4">
                <i class="bi bi-people"></i> Effectifs
            </div>
            
            <div class="stats-grid">
                <!-- Personnel total -->
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Personnel total</div>
                        <div class="stat-value">50</div>
                        <span class="stat-trend">Effectif complet</span>
                    </div>
                </div>
                
                <!-- En congés -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--gray-600);"><i class="bi bi-umbrella"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">En congés</div>
                        <div class="stat-value">5</div>
                        <span class="stat-trend">10%</span>
                    </div>
                </div>
                
                <!-- Absents -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--gray-700);"><i class="bi bi-person-x"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Absents</div>
                        <div class="stat-value">2</div>
                        <span class="stat-trend">4%</span>
                    </div>
                </div>
                
                <!-- Présents -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--success);"><i class="bi bi-person-check"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Présents</div>
                        <div class="stat-value">43</div>
                        <span class="stat-trend">86%</span>
                    </div>
                </div>
            </div>

            <!-- Section 4: Graphique et Chambres -->
            <div class="row g-4 mt-2">
                <div class="col-lg-7">
                    <!-- Graphique -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h5><i class="bi bi-graph-up"></i> Revenus & Dépenses - 7 jours</h5>
                            <span class="badge-black">+8,3% vs N-1</span>
                        </div>
                        <canvas id="revenueChart" height="200"></canvas>
                        <div class="d-flex justify-content-between mt-3 px-2">
                            <span class="small text-muted">Lun: 320k</span>
                            <span class="small text-muted">Mar: 385k</span>
                            <span class="small text-muted">Mer: 410k</span>
                            <span class="small text-muted">Jeu: 395k</span>
                            <span class="small text-muted">Ven: 450k</span>
                            <span class="small text-muted">Sam: 520k</span>
                            <span class="small text-muted">Dim: 480k</span>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-5">
                    <!-- Statistiques chambres -->
                    <div class="chart-card">
                        <h5 class="mb-3"><i class="bi bi-door-open"></i> Occupation - 41 chambres</h5>
                        <div class="room-status-cards">
                            <div class="room-stat-card">
                                <div class="room-stat-label">Disponibles</div>
                                <div class="room-stat-number" style="color: var(--success);">24</div>
                                <div class="room-stat-percent">58,5%</div>
                            </div>
                            <div class="room-stat-card">
                                <div class="room-stat-label">Occupées</div>
                                <div class="room-stat-number" style="color: var(--danger);">14</div>
                                <div class="room-stat-percent">34,1%</div>
                            </div>
                            <div class="room-stat-card">
                                <div class="room-stat-label">Réservées</div>
                                <div class="room-stat-number" style="color: var(--warning);">3</div>
                                <div class="room-stat-percent">7,3%</div>
                            </div>
                        </div>
                        
                        <h6 class="mt-3 mb-2 small fw-semibold">Vue détaillée</h6>
                        <div class="room-grid" id="roomGrid"></div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                            <span class="small text-muted">Taux d'occupation</span>
                            <span class="fw-bold" style="color: var(--black);">41,5%</span>
                            <span class="stat-trend trend-up"><i class="bi bi-arrow-up-short"></i> +5%</span>
                        </div>
                    </div>
                </div>
            </div>

           
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar toggle
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('toggleBtn');
            const mainContent = document.getElementById('mainContent');
            const navbar = document.getElementById('navbar');
            const mobileToggle = document.getElementById('mobileToggle');

            toggleBtn.addEventListener('click', function() {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('collapsed');
                navbar.classList.toggle('collapsed');
                
                const icon = toggleBtn.querySelector('i');
                if (sidebar.classList.contains('collapsed')) {
                    icon.classList.remove('bi-chevron-left');
                    icon.classList.add('bi-chevron-right');
                } else {
                    icon.classList.remove('bi-chevron-right');
                    icon.classList.add('bi-chevron-left');
                }
            });

            mobileToggle.addEventListener('click', function() {
                sidebar.classList.toggle('mobile-open');
            });

            // Génération des chambres
            const roomGrid = document.getElementById('roomGrid');
            let html = '';
            for (let i = 1; i <= 41; i++) {
                let statusClass = 'room-available';
                let statusText = 'Disponible';
                if (i <= 14) {
                    statusClass = 'room-occupied';
                    statusText = 'Occupé';
                } else if (i <= 17) {
                    statusClass = 'room-reserved';
                    statusText = 'Reservé';
                }
                html += `<div class="room-item ${statusClass}" title="Chambre ${i} - ${statusText === 'D' ? 'Disponible' : statusText === 'O' ? 'Occupée' : 'Réservée'}">
                            <div>${i}</div>
                            <small>${statusText}</small>
                        </div>`;
            }
            roomGrid.innerHTML = html;

            // Graphique
            const ctx = document.getElementById('revenueChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
                    datasets: [
                        {
                            label: 'Revenus',
                            data: [320000, 385000, 410000, 395000, 450000, 520000, 480000],
                            borderColor: '#000000',
                            backgroundColor: 'rgba(0, 0, 0, 0.02)',
                            borderWidth: 2.2,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            pointBackgroundColor: '#000000',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 1.5,
                            tension: 0.2,
                            fill: true
                        },
                        {
                            label: 'Dépenses',
                            data: [110000, 115000, 125000, 118000, 125000, 145000, 135000],
                            borderColor: '#64748b',
                            backgroundColor: 'rgba(100, 116, 139, 0.02)',
                            borderWidth: 2,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            pointBackgroundColor: '#64748b',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 1.5,
                            tension: 0.2,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { 
                            display: true,
                            position: 'top',
                            labels: { usePointStyle: true, boxWidth: 6, font: { size: 11 } }
                        },
                        tooltip: { backgroundColor: '#000000' }
                    },
                    scales: {
                        y: { 
                            beginAtZero: false, 
                            grid: { color: 'rgba(0,0,0,0.03)' },
                            ticks: { font: { size: 10 } }
                        },
                        x: { ticks: { font: { size: 10 } } }
                    }
                }
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>