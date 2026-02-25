<?php

include "database/db.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$messageType = '';

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // SUPPRESSION D'UNE DÉPENSE
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = $_POST['id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM depenses_restauration WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success_message'] = "Dépense supprimée avec succès !";
            } else {
                $_SESSION['error_message'] = "Dépense non trouvée !";
            }
            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
            
        } catch(PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // VOIR LES DÉTAILS D'UNE DÉPENSE
    if ($_POST['action'] === 'view' && isset($_POST['id'])) {
        $id = $_POST['id'];
        
        try {
            $stmt = $pdo->prepare("
                SELECT d.*, u.nom_prenom as user_nom 
                FROM depenses_restauration d 
                LEFT JOIN utilisateurs u ON d.user_id = u.user_id 
                WHERE d.id = :id
            ");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $depense = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($depense) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'data' => $depense]);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Dépense non trouvée']);
                exit();
            }
        } catch(PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit();
        }
    }
    
    // RÉCUPÉRER LES DONNÉES POUR MODIFICATION
    if ($_POST['action'] === 'get_depense' && isset($_POST['id'])) {
        $id = $_POST['id'];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM depenses_restauration WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $depense = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($depense) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'data' => $depense]);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Dépense non trouvée']);
                exit();
            }
        } catch(PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit();
        }
    }
    
    // MODIFICATION D'UNE DÉPENSE
    if ($_POST['action'] === 'update' && isset($_POST['id'])) {
        $id = $_POST['id'];
        $description = $_POST['description'] ?? '';
        $montant = $_POST['montant'] ?? 0;
        $date_depense = $_POST['date_depense'] ?? '';

        $errors = [];
        
        if (empty($description)) $errors[] = "La description est requise";
        if (empty($montant) || $montant <= 0) $errors[] = "Le montant doit être un nombre positif";

        if (empty($errors)) {
            try {
                $sql = "UPDATE depenses_restauration SET 
                        description = :description,
                        montant = :montant,
                        date_depense = :date_depense
                        WHERE id = :id";
                
                $stmt = $pdo->prepare($sql);
                
                $stmt->bindParam(':description', $description, PDO::PARAM_STR);
                $stmt->bindParam(':montant', $montant, PDO::PARAM_STR);
                $stmt->bindParam(':date_depense', $date_depense, PDO::PARAM_STR);
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                
                $stmt->execute();
                
                $_SESSION['success_message'] = "Dépense modifiée avec succès !";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            } catch(PDOException $e) {
                $message = "Erreur : " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = implode("<br>", $errors);
            $messageType = "danger";
        }
    }
}

// Récupération du message de session
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $messageType = 'success';
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $messageType = 'danger';
    unset($_SESSION['error_message']);
}

// Récupération de la liste des dépenses avec jointure pour le nom de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT d.*, u.nom_prenom as user_nom 
        FROM depenses_restauration d 
        LEFT JOIN utilisateurs u ON d.user_id = u.user_id 
        ORDER BY d.date_depense DESC, d.id DESC
    ");
    $stmt->execute();
    $depenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $depenses = [];
    error_log("Erreur récupération dépenses: " . $e->getMessage());
}

// Statistiques
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM depenses_restauration")->fetchColumn(),
        'total_montant' => $pdo->query("SELECT SUM(montant) FROM depenses_restauration")->fetchColumn(),
        'mois_courant' => $pdo->query("SELECT COUNT(*) FROM depenses_restauration WHERE MONTH(date_depense) = MONTH(CURDATE()) AND YEAR(date_depense) = YEAR(CURDATE())")->fetchColumn(),
        'montant_mois' => $pdo->query("SELECT SUM(montant) FROM depenses_restauration WHERE MONTH(date_depense) = MONTH(CURDATE()) AND YEAR(date_depense) = YEAR(CURDATE())")->fetchColumn(),
        'aujourd_hui' => $pdo->query("SELECT COUNT(*) FROM depenses_restauration WHERE date_depense = CURDATE()")->fetchColumn()
    ];
} catch(PDOException $e) {
    $stats = ['total' => 0, 'total_montant' => 0, 'mois_courant' => 0, 'montant_mois' => 0, 'aujourd_hui' => 0];
}

// Fonction pour formater la date
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Fonction pour formater le montant en toutes lettres (optionnel)
function nombreEnLettres($nombre) {
    $nombre = intval($nombre);
    $unites = ['', 'mille', 'million', 'milliard'];
    $chiffres = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
    $dizaines = ['', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix'];
    
    // Version simplifiée pour l'exemple
    return number_format($nombre, 0, ',', ' ') . ' FCFA';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des dépenses - HT-MINISTRE</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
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
            background: #ffffff;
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

        /* Stats Cards */
        .stats-row {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .stat-card {
            flex: 1;
            min-width: 180px;
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .stat-icon.montant { background: linear-gradient(135deg, #f72585 0%, #b5179e 100%); color: white; }
        .stat-icon.mois { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
        .stat-icon.mois-montant { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
        .stat-icon.jour { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #155724; }

        .stat-info h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            color: var(--black);
        }

        .stat-info p {
            margin: 0;
            color: var(--gray-600);
            font-weight: 500;
        }

        /* Actions Bar */
        .actions-bar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .btn-add {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .total-badge {
            background: var(--gray-100);
            padding: 8px 20px;
            border-radius: 20px;
            color: var(--gray-700);
            font-weight: 600;
            font-size: 0.95rem;
        }

        /* Table Container */
        .table-container {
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

        .section-title {
            color: var(--black);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, var(--black), var(--gray-600));
            border-radius: 2px;
        }

        /* Table */
        .table {
            margin-bottom: 0;
        }

        .table thead th {
            border-bottom: 2px solid var(--gray-300);
            color: var(--gray-700);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            background: var(--gray-100);
        }

        .table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }

        .table td {
            padding: 15px 12px;
            vertical-align: middle;
        }

        /* ID badge */
        .id-badge {
            background: var(--gray-100);
            color: var(--gray-700);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            font-family: monospace;
            display: inline-block;
        }

        /* Description */
        .description-cell {
            max-width: 300px;
            white-space: normal;
            word-wrap: break-word;
        }

        .description-text {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Montant */
        .montant-badge {
            font-weight: 700;
            color: var(--danger-color);
        }

        /* Agent badge */
        .agent-badge {
            background: var(--gray-100);
            color: var(--gray-700);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-action {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
            font-size: 1rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-view {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .btn-edit {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f72585 0%, #b5179e 100%);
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

        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            border: none;
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 25px;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid var(--gray-200);
        }

        .form-control, .form-select {
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            padding: 10px 12px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--black);
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
        }

        /* Detail Modal */
        .detail-item {
            margin-bottom: 20px;
            padding: 15px;
            background: var(--gray-100);
            border-radius: 10px;
        }

        .detail-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            color: var(--gray-600);
            font-weight: 600;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .detail-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .detail-value.amount {
            color: var(--danger-color);
            font-size: 1.3rem;
        }

        .detail-description {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid var(--gray-200);
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: 15px;
        }

        .empty-state h4 {
            color: var(--gray-700);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--gray-500);
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            
            .stats-row {
                flex-direction: column;
            }
            
            .actions-bar {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .table td, .table th {
                white-space: nowrap;
            }
            
            .description-cell {
                max-width: 200px;
            }
        }
    </style>
</head>
<body>

<!-- Inclusion du fichier navbar et sidebar -->
<?php include 'config/dashboard.php'; ?>

<div class="main-content">
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> fs-4"></i>
                <span><?php echo $message; ?></span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistiques -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon total">
                <i class="bi bi-receipt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total dépenses</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon montant">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_montant'] ?: 0, 0, ',', ' '); ?> FCFA</h3>
                <p>Montant total</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon mois">
                <i class="bi bi-calendar-month"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['mois_courant']; ?></h3>
                <p>Ce mois-ci</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon mois-montant">
                <i class="bi bi-coin"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['montant_mois'] ?: 0, 0, ',', ' '); ?> FCFA</h3>
                <p>Montant du mois</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon jour">
                <i class="bi bi-calendar-day"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['aujourd_hui']; ?></h3>
                <p>Aujourd'hui</p>
            </div>
        </div>
    </div>
    
    <!-- Barre d'actions -->
    <div class="actions-bar">
        <a href="http://localhost/hotel/gestion/NouvelleDepense" class="btn-add">
            <i class="bi bi-plus-circle"></i>
            Nouvelle dépense
        </a>
        <div class="total-badge">
            <i class="bi bi-list-ul me-2"></i>
            <?php echo count($depenses); ?> dépense(s)
        </div>
    </div>

    <!-- Tableau des dépenses -->
    <div class="table-container">
        <h2 class="section-title">
            <i class="bi bi-cash"></i>
            Liste des dépenses
        </h2>
        
        <div class="table-responsive">
            <table id="depensesTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Montant</th>
                        <th>Agent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($depenses as $dep): ?>
                    <tr>
                        <td>
                            <span class="id-badge">
                                <i class="bi bi-hash me-1"></i>
                                #<?php echo str_pad($dep['id'], 3, '0', STR_PAD_LEFT); ?>
                            </span>
                        </td>
                        <td><?php echo formatDate($dep['date_depense']); ?></td>
                        <td class="description-cell">
                            <div class="description-text" title="<?php echo htmlspecialchars($dep['description']); ?>">
                                <?php echo htmlspecialchars($dep['description']); ?>
                            </div>
                        </td>
                        <td>
                            <span class="montant-badge">
                                <?php echo number_format($dep['montant'], 0, ',', ' '); ?> FCFA
                            </span>
                        </td>
                        <td>
                            <span class="agent-badge">
                                <i class="bi bi-person-circle"></i>
                                <?php echo htmlspecialchars($dep['user_nom'] ?? 'Inconnu'); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <!-- Bouton Voir Détails -->
                                <button type="button" class="btn-action btn-view" title="Voir détails" 
                                        onclick="voirDetails(<?php echo $dep['id']; ?>)">
                                    <i class="bi bi-eye"></i>
                                </button>
                                
                                <!-- Bouton Modifier -->
                                <button type="button" class="btn-action btn-edit" title="Modifier" 
                                        onclick="modifierDepense(<?php echo $dep['id']; ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                
                                <!-- Bouton Supprimer -->
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette dépense ? Cette action est irréversible.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $dep['id']; ?>">
                                    <button type="submit" class="btn-action btn-delete" title="Supprimer">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($depenses)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <i class="bi bi-cash"></i>
                                <h4>Aucune dépense trouvée</h4>
                                <p>Commencez par enregistrer une nouvelle dépense</p>
                                <a href="depense.php" class="btn-add">
                                    <i class="bi bi-plus-circle"></i>
                                    Nouvelle dépense
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal de détails -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-info-circle me-2"></i>
                    Détails de la dépense
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square me-2"></i>
                    Modifier la dépense
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body" id="editModalBody">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Chargement...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    // Initialisation de DataTables
    $('#depensesTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        order: [[1, 'desc']], // Tri par date
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]],
        columnDefs: [
            { orderable: false, targets: [5] } // Désactiver le tri sur la colonne actions
        ]
    });
    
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

// Fonction pour voir les détails
function voirDetails(id) {
    const modal = new bootstrap.Modal(document.getElementById('detailModal'));
    const modalBody = document.getElementById('detailModalBody');
    
    modalBody.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Chargement...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    $.post('', {
        action: 'view',
        id: id
    }, function(response) {
        if (response.success) {
            afficherDetails(response.data);
        } else {
            modalBody.innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    ${response.message}
                </div>
            `;
        }
    }, 'json');
}

// Fonction pour afficher les détails
function afficherDetails(data) {
    const modalBody = document.getElementById('detailModalBody');
    
    const dateFormatee = new Date(data.date_depense).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    modalBody.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-hash"></i>
                        ID de la dépense
                    </div>
                    <div class="detail-value">#${String(data.id).padStart(3, '0')}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-calendar"></i>
                        Date
                    </div>
                    <div class="detail-value">${dateFormatee}</div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-person-circle"></i>
                        Enregistré par
                    </div>
                    <div class="detail-value">${data.user_nom || 'Inconnu'}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-currency-euro"></i>
                        Montant
                    </div>
                    <div class="detail-value amount">${parseFloat(data.montant).toLocaleString('fr-FR')} FCFA</div>
                </div>
            </div>
        </div>
        
        <div class="detail-item">
            <div class="detail-label">
                <i class="bi bi-card-text"></i>
                Description complète
            </div>
            <div class="detail-description">
                ${data.description.replace(/\n/g, '<br>')}
            </div>
        </div>
        
        <div class="alert alert-info mt-3">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-info-circle-fill fs-4"></i>
                <div>
                    <strong>Information :</strong> Cette dépense a été enregistrée le ${new Date(data.date_depense).toLocaleDateString('fr-FR')} pour un montant de ${parseFloat(data.montant).toLocaleString('fr-FR')} FCFA.
                </div>
            </div>
        </div>
    `;
}

// Fonction pour modifier une dépense
function modifierDepense(id) {
    const modal = new bootstrap.Modal(document.getElementById('editModal'));
    const modalBody = document.getElementById('editModalBody');
    
    modalBody.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Chargement...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    $.post('', {
        action: 'get_depense',
        id: id
    }, function(response) {
        if (response.success) {
            afficherFormulaireModification(response.data);
        } else {
            modalBody.innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    ${response.message}
                </div>
            `;
        }
    }, 'json');
}

// Fonction pour afficher le formulaire de modification
function afficherFormulaireModification(data) {
    const modalBody = document.getElementById('editModalBody');
    
    modalBody.innerHTML = `
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="${data.id}">
        
        <div class="mb-3">
            <label for="edit_description" class="form-label">
                <i class="bi bi-card-text me-2"></i>Description
            </label>
            <textarea class="form-control" id="edit_description" name="description" 
                      rows="4" required>${data.description}</textarea>
        </div>
        
        <div class="mb-3">
            <label for="edit_montant" class="form-label">
                <i class="bi bi-currency-euro me-2"></i>Montant (FCFA)
            </label>
            <input type="number" class="form-control" id="edit_montant" name="montant" 
                   value="${data.montant}" required min="0" step="0.01">
        </div>
        
        <div class="mb-3">
            <label for="edit_date_depense" class="form-label">
                <i class="bi bi-calendar me-2"></i>Date
            </label>
            <input type="date" class="form-control" id="edit_date_depense" name="date_depense" 
                   value="${data.date_depense}" required>
        </div>
        
        <div class="alert alert-info">
            <div class="d-flex justify-content-between align-items-center">
                <span>Montant à enregistrer :</span>
                <span class="fw-bold text-danger" id="editMontantDisplay">${parseFloat(data.montant).toLocaleString('fr-FR')} FCFA</span>
            </div>
        </div>
    `;
    
    // Mise à jour dynamique du montant
    const montantInput = document.getElementById('edit_montant');
    const montantDisplay = document.getElementById('editMontantDisplay');
    
    montantInput.addEventListener('input', function() {
        const montant = parseFloat(this.value) || 0;
        montantDisplay.textContent = montant.toLocaleString('fr-FR') + ' FCFA';
    });
}
</script>

</body>
</html>