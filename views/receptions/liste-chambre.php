<?php
include "database/db.php";

// Initialisation des variables
$filtre_etat = 'tous';
$search = '';
$message = '';
$messageType = '';

// Traitement du formulaire de filtrage (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'filtrer') {
        $filtre_etat = $_POST['etat'] ?? 'tous';
        $search = $_POST['search'] ?? '';
    }
}

// Récupérer les filtres depuis la session ou les paramètres par défaut
$filtre_etat = $_POST['etat'] ?? 'tous';
$search = $_POST['search'] ?? '';

// Construire la requête avec filtres et jointure
$sql = "SELECT c.*, t.libelle as type_libelle 
        FROM chambres c 
        LEFT JOIN type_chambre t ON c.type_chambre_id = t.type_chambre_id 
        WHERE 1=1";
$params = [];

if ($filtre_etat !== 'tous') {
    $sql .= " AND c.etat_chambre = :etat";
    $params[':etat'] = $filtre_etat;
}

if (!empty($search)) {
    $sql .= " AND (c.numero_chambre LIKE :search OR c.code_chambre LIKE :search OR t.libelle LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY c.numero_chambre ASC";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$chambres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement de la suppression (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    try {
        $code_chambre = $_POST['code_chambre'] ?? '';
        if (!empty($code_chambre)) {
            $delete_sql = "DELETE FROM chambres WHERE code_chambre = :code_chambre";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->bindParam(':code_chambre', $code_chambre);
            $delete_stmt->execute();
            
            $message = "Chambre supprimée avec succès !";
            $messageType = "success";
            
            // Recharger la page après suppression
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    } catch(PDOException $e) {
        $message = "Erreur lors de la suppression : " . $e->getMessage();
        $messageType = "danger";
    }
}

// Fonction pour obtenir la classe CSS de l'état
function getEtatClass($etat) {
    switch($etat) {
        case 'disponible': return 'badge-success';
        case 'occupee': return 'badge-danger';
        case 'reservee': return 'badge-warning';
        case 'maintenance': return 'badge-secondary';
        default: return 'badge-secondary';
    }
}

// Fonction pour obtenir le libellé de l'état
function getEtatLabel($etat) {
    switch($etat) {
        case 'disponible': return 'Disponible';
        case 'occupee': return 'Occupée';
        case 'reservee': return 'Réservée';
        case 'maintenance': return 'En maintenance';
        default: return $etat;
    }
}

// Compter les statistiques globales
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM chambres")->fetchColumn(),
        'disponible' => $pdo->query("SELECT COUNT(*) FROM chambres WHERE etat_chambre = 'disponible'")->fetchColumn(),
        'occupee' => $pdo->query("SELECT COUNT(*) FROM chambres WHERE etat_chambre = 'occupee'")->fetchColumn(),
        'reservee' => $pdo->query("SELECT COUNT(*) FROM chambres WHERE etat_chambre = 'reservee'")->fetchColumn(),
        'maintenance' => $pdo->query("SELECT COUNT(*) FROM chambres WHERE etat_chambre = 'maintenance'")->fetchColumn()
    ];
} catch(PDOException $e) {
    $stats = [
        'total' => 0, 'disponible' => 0, 'occupee' => 0, 'reservee' => 0, 'maintenance' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des chambres - HT-MINISTRE</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-color: #000000;
            --secondary-color: #333333;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --white: #ffffff;
            --black: #000000;
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-500: #adb5bd;
            --gray-600: #6c757d;
            --gray-700: #495057;
            --gray-800: #343a40;
            --gray-900: #212529;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* Navbar Styles */
        .navbar-custom {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            height: 70px;
            position: fixed;
            top: 0;
            right: 0;
            left: 280px;
            z-index: 1000;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            transition: left 0.3s ease;
            padding: 0 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .sidebar.collapsed ~ .navbar-custom { left: 80px; }

        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray-700);
            cursor: pointer;
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--black) !important;
            text-decoration: none;
        }

        .navbar-brand i { color: var(--black); margin-right: 10px; }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification-badge {
            position: relative;
            cursor: pointer;
        }

        .notification-badge i {
            font-size: 1.3rem;
            color: var(--gray-700);
        }

        .notification-badge .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 2px 5px;
            font-size: 0.7rem;
        }

        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--gray-300);
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(180deg, #1a1a1a 0%, #2d2d2d 100%);
            color: var(--white);
            z-index: 1001;
            transition: width 0.3s ease;
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.1);
            overflow-y: auto;
        }

        .sidebar.collapsed { width: 80px; }

        .sidebar-header {
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--white);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar.collapsed .sidebar-header h3 { display: none; }

        .toggle-btn {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: var(--white);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .toggle-btn:hover { background: rgba(255, 255, 255, 0.2); }

        .sidebar.collapsed .toggle-btn i { transform: rotate(180deg); }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            margin: 0;
        }

        .sidebar-menu li { margin: 5px 0; }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--gray-400);
            text-decoration: none;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
            border-left: 3px solid var(--white);
        }

        .sidebar-menu a i:first-child {
            font-size: 1.2rem;
            min-width: 30px;
        }

        .sidebar-menu a span {
            margin-left: 10px;
            opacity: 1;
            transition: opacity 0.3s ease;
        }

        .sidebar.collapsed .sidebar-menu a span {
            opacity: 0;
            display: none;
        }

        .menu-label {
            padding: 10px 20px;
            color: var(--gray-500);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar.collapsed .menu-label {
            text-align: center;
            padding: 10px 0;
            font-size: 0.7rem;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 30px;
            transition: margin-left 0.3s ease;
            min-height: calc(100vh - 70px);
        }

        .sidebar.collapsed ~ .main-content { margin-left: 80px; }

        /* Liste Container */
        .liste-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            padding: 30px;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-title {
            color: var(--black);
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 30px;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }

        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: linear-gradient(90deg, var(--black), var(--gray-600));
            border-radius: 2px;
        }

        /* Tabs */
        .status-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .status-tab {
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            background: var(--gray-200);
            color: var(--gray-700);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: none;
            cursor: pointer;
        }

        .status-tab:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            background: var(--gray-600);
            color: var(--white);
        }

        .status-tab.active {
            background: var(--black);
            color: var(--white);
        }

        .status-tab.tous.active { background: var(--black); }
        .status-tab.disponible.active { background: var(--success-color); }
        .status-tab.occupee.active { background: var(--danger-color); }
        .status-tab.reservee.active { background: var(--warning-color); color: var(--black); }
        .status-tab.maintenance.active { background: var(--secondary-color); }

        /* Search Bar */
        .search-bar {
            margin-bottom: 25px;
        }

        .search-input {
            border: 2px solid var(--gray-200);
            border-radius: 25px;
            padding: 12px 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 100%;
            max-width: 300px;
        }

        .search-input:focus {
            border-color: var(--black);
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
            outline: none;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }

        .table thead th {
            background: var(--gray-100);
            color: var(--gray-700);
            font-weight: 600;
            padding: 15px;
            border: none;
            white-space: nowrap;
        }

        .table tbody tr {
            background: var(--white);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-radius: 10px;
        }

        .table tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border: none;
        }

        .table tbody td:first-child {
            border-top-left-radius: 10px;
            border-bottom-left-radius: 10px;
        }

        .table tbody td:last-child {
            border-top-right-radius: 10px;
            border-bottom-right-radius: 10px;
        }

        /* Badge État */
        .etat-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 100px;
        }

        .badge-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .badge-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .badge-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .badge-secondary {
            background-color: #e2e3e5;
            color: #383d41;
            border: 1px solid #d6d8db;
        }

        /* Badge Type */
        .type-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            background: #e9ecef;
            color: #495057;
            display: inline-block;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .btn-action {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
            text-decoration: none;
            background: none;
            padding: 0;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-edit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .btn-view {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #155724;
        }

        /* Forms pour les actions */
        .action-form {
            display: inline-block;
            margin: 0;
            padding: 0;
        }

        /* Prix */
        .prix-cell {
            font-weight: 600;
            color: var(--black);
        }

        /* Alert */
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 30px;
            border: none;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-success {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #155724;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: #721c24;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray-500);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        /* Loading */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: var(--white);
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        /* Sous-menus */
        .has-submenu { position: relative; }

        .submenu-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            cursor: pointer;
        }

        .submenu-toggle span {
            flex: 1;
            text-align: left;
            margin-left: 10px;
        }

        .submenu-icon {
            margin-left: auto;
            transition: transform 0.3s ease;
            font-size: 0.8rem;
        }

        .has-submenu.submenu-open .submenu-icon { transform: rotate(180deg); }

        .submenu {
            list-style: none;
            padding-left: 30px;
            margin: 0;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background-color: rgba(255, 255, 255, 0.05);
        }

        .has-submenu.submenu-open .submenu {
            max-height: 500px;
            padding: 10px 0 10px 30px;
        }

        .submenu li a {
            padding: 8px 15px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            color: var(--gray-400);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .submenu li a i {
            font-size: 1rem;
            margin-right: 8px;
        }

        .submenu li a:hover {
            color: var(--white) !important;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
        }

        .sidebar.collapsed .has-submenu .submenu { display: none; }

        .sidebar.collapsed .has-submenu:hover .submenu {
            display: block;
            position: absolute;
            left: 100%;
            top: 0;
            background: #2d2d2d;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            border-radius: 5px;
            min-width: 200px;
            z-index: 1000;
            max-height: none;
            padding: 10px 0;
        }

        .sidebar.collapsed .has-submenu:hover .submenu li a {
            padding: 8px 20px;
            white-space: nowrap;
            color: var(--gray-400);
        }

        .sidebar.collapsed .has-submenu:hover .submenu li a:hover {
            color: var(--white) !important;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sidebar-menu a { user-select: none; }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            .liste-container { padding: 20px; }
            .page-title { font-size: 1.5rem; }
            .status-tabs { justify-content: center; }
            .search-input { max-width: 100%; }
        }
    </style>
</head>
<body>

<!-- Inclusion du fichier navbar et sidebar -->
<?php include 'config/dashboard.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <div class="liste-container">
        <h1 class="page-title">Liste des chambres</h1>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire de filtrage -->
        <form method="POST" id="filterForm">
            <input type="hidden" name="action" value="filtrer">
            
            <!-- Filtres par onglets -->
            <div class="status-tabs">
                <button type="submit" name="etat" value="tous" 
                        class="status-tab tous <?php echo $filtre_etat === 'tous' ? 'active' : ''; ?>">
                    <i class="bi bi-grid"></i> Tous (<?php echo $stats['total']; ?>)
                </button>
                <button type="submit" name="etat" value="disponible" 
                        class="status-tab disponible <?php echo $filtre_etat === 'disponible' ? 'active' : ''; ?>">
                    <i class="bi bi-check-circle"></i> Disponibles (<?php echo $stats['disponible']; ?>)
                </button>
                <button type="submit" name="etat" value="occupee" 
                        class="status-tab occupee <?php echo $filtre_etat === 'occupee' ? 'active' : ''; ?>">
                    <i class="bi bi-x-circle"></i> Occupées (<?php echo $stats['occupee']; ?>)
                </button>
                <button type="submit" name="etat" value="reservee" 
                        class="status-tab reservee <?php echo $filtre_etat === 'reservee' ? 'active' : ''; ?>">
                    <i class="bi bi-clock"></i> Réservées (<?php echo $stats['reservee']; ?>)
                </button>
                <button type="submit" name="etat" value="maintenance" 
                        class="status-tab maintenance <?php echo $filtre_etat === 'maintenance' ? 'active' : ''; ?>">
                    <i class="bi bi-tools"></i> Maintenance (<?php echo $stats['maintenance']; ?>)
                </button>
            </div>
            
            <!-- Barre de recherche -->
            <div class="search-bar d-flex justify-content-between align-items-center">
                <div class="d-flex gap-2 w-100">
                    <input type="text" name="search" class="search-input" placeholder="Rechercher par numéro, code ou type..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-dark rounded-pill px-4">
                        <i class="bi bi-search"></i> Rechercher
                    </button>
                    <?php if (!empty($search) || $filtre_etat !== 'tous'): ?>
                        <a href="?" class="btn btn-outline-secondary rounded-pill px-4">
                            <i class="bi bi-x-circle"></i> Effacer
                        </a>
                    <?php endif; ?>
                </div>
               
            </div>
        </form>
        
        <!-- Tableau des chambres -->
        <div class="table-container">
            <?php if (count($chambres) > 0): ?>
                <table class="table" id="chambresTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable(0)" style="cursor: pointer">Code <i class="bi bi-arrow-down-up"></i></th>
                            <th onclick="sortTable(1)" style="cursor: pointer">N° Chambre <i class="bi bi-arrow-down-up"></i></th>
                            <th onclick="sortTable(2)" style="cursor: pointer">Type <i class="bi bi-arrow-down-up"></i></th>
                            <th onclick="sortTable(3)" style="cursor: pointer">Prix/Nuit <i class="bi bi-arrow-down-up"></i></th>
                            <th onclick="sortTable(4)" style="cursor: pointer">État <i class="bi bi-arrow-down-up"></i></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php foreach ($chambres as $chambre): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($chambre['code_chambre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($chambre['numero_chambre']); ?></td>
                            <td>
                                <span class="type-badge">
                                    <?php echo htmlspecialchars($chambre['type_libelle'] ?? 'Non défini'); ?>
                                </span>
                            </td>
                            <td class="prix-cell"><?php echo number_format($chambre['prix_nuit'], 0, ',', ' '); ?> FCFA</td>
                            <td>
                                <span class="etat-badge <?php echo getEtatClass($chambre['etat_chambre']); ?>">
                                    <?php echo getEtatLabel($chambre['etat_chambre']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!-- Formulaire pour voir -->
                                    <form method="POST" action="voir_chambre.php" class="action-form">
                                        <input type="hidden" name="code_chambre" value="<?php echo htmlspecialchars($chambre['code_chambre']); ?>">
                                        <button type="submit" class="btn-action btn-view" title="Voir détails">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </form>
                                    
                                    <!-- Formulaire pour modifier -->
                                    <form method="POST" action="modifier_chambre.php" class="action-form">
                                        <input type="hidden" name="code_chambre" value="<?php echo htmlspecialchars($chambre['code_chambre']); ?>">
                                        <button type="submit" class="btn-action btn-edit" title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </form>
                                    
                                    <!-- Formulaire pour supprimer -->
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette chambre ? Cette action est irréversible.')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="code_chambre" value="<?php echo htmlspecialchars($chambre['code_chambre']); ?>">
                                        <button type="submit" class="btn-action btn-delete" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-door-open"></i>
                    <h3>Aucune chambre trouvée</h3>
                    <p class="text-muted">
                        <?php if ($filtre_etat !== 'tous' || !empty($search)): ?>
                            Aucune chambre ne correspond à vos critères de recherche.
                            <br>
                            <a href="?" class="btn btn-outline-primary mt-3">
                                <i class="bi bi-grid"></i> Voir toutes les chambres
                            </a>
                        <?php else: ?>
                            Commencez par ajouter une nouvelle chambre.
                            <br>
                            <a href="NouvelleChambre.php" class="btn btn-success mt-3">
                                <i class="bi bi-plus-circle"></i> Ajouter une chambre
                            </a>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // GESTION DES SOUS-MENUS
    function setupSubmenus() {
        document.querySelectorAll('.submenu-toggle').forEach(toggle => {
            const newToggle = toggle.cloneNode(true);
            toggle.parentNode.replaceChild(newToggle, toggle);
            
            newToggle.addEventListener('click', function(e) {
                e.preventDefault();
                const parent = this.closest('.has-submenu');
                if (!parent) return;
                
                document.querySelectorAll('.has-submenu.submenu-open').forEach(openMenu => {
                    if (openMenu !== parent) openMenu.classList.remove('submenu-open');
                });
                
                parent.classList.toggle('submenu-open');
            });
        });
    }
    
    setupSubmenus();
    
    // Gestion de la sidebar
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggleBtn');
    const mobileToggle = document.getElementById('mobileToggle');
    const mainContent = document.querySelector('.main-content');
    const navbar = document.querySelector('.navbar-custom');
    
    function updateMargins() {
        if (!sidebar || !mainContent || !navbar) return;
        if (window.innerWidth > 768) {
            if (sidebar.classList.contains('collapsed')) {
                mainContent.style.marginLeft = '80px';
                navbar.style.left = '80px';
            } else {
                mainContent.style.marginLeft = '280px';
                navbar.style.left = '280px';
            }
        } else {
            mainContent.style.marginLeft = '0';
            navbar.style.left = '0';
        }
    }
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            sidebar.classList.toggle('collapsed');
            updateMargins();
        });
    }
    
    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener('click', function(e) {
            e.preventDefault();
            sidebar.classList.toggle('mobile-open');
        });
    }
    
    document.addEventListener('click', function(event) {
        if (window.innerWidth <= 768 && sidebar && mobileToggle) {
            if (!sidebar.contains(event.target) && !mobileToggle.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });
    
    window.addEventListener('resize', updateMargins);
    updateMargins();
});

// Fonction de tri du tableau
function sortTable(colIndex) {
    const table = document.getElementById('chambresTable');
    const tbody = document.getElementById('tableBody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    // Déterminer si c'est une colonne numérique (prix)
    const isNumeric = colIndex === 3;
    
    // Trier les lignes
    rows.sort((a, b) => {
        let aVal = a.cells[colIndex].textContent.trim();
        let bVal = b.cells[colIndex].textContent.trim();
        
        // Enlever "FCFA" pour la colonne prix
        if (colIndex === 3) {
            aVal = aVal.replace('FCFA', '').replace(/\s/g, '');
            bVal = bVal.replace('FCFA', '').replace(/\s/g, '');
        }
        
        if (isNumeric) {
            return parseFloat(aVal) - parseFloat(bVal);
        }
        return aVal.localeCompare(bVal);
    });
    
    // Réorganiser le tableau
    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));
}
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>