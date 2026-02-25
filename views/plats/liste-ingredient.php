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
    
    // SUPPRESSION D'UN INGRÉDIENT
    if ($_POST['action'] === 'delete' && isset($_POST['code_ingredient'])) {
        $code_ingredient = $_POST['code_ingredient'];
        
        try {
            // Vérifier si l'ingrédient est utilisé dans des approvisionnements
            $check = $pdo->prepare("SELECT COUNT(*) FROM approvisionnement_cuisine WHERE code_ingredient = :code_ingredient");
            $check->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_INT);
            $check->execute();
            $count = $check->fetchColumn();
            
            if ($count == 0) {
                $stmt = $pdo->prepare("DELETE FROM ingredients WHERE code_ingredient = :code_ingredient");
                $stmt->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_INT);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $_SESSION['success_message'] = "Ingrédient supprimé avec succès !";
                } else {
                    $_SESSION['error_message'] = "Ingrédient non trouvé !";
                }
            } else {
                $_SESSION['error_message'] = "Impossible de supprimer cet ingrédient car il est utilisé dans des approvisionnements !";
            }
            
            
            
        } catch(PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // MODIFICATION D'UN INGRÉDIENT
    if ($_POST['action'] === 'update' && isset($_POST['code_ingredient'])) {
        $code_ingredient = $_POST['code_ingredient'];
        $nom_ingredient = $_POST['nom_ingredient'] ?? '';
        $quantite_stock = $_POST['quantite_stock'] ?? '';
        $prix_unitaire = $_POST['prix_unitaire'] ?? 0;
        $etat = $_POST['etat'] ?? 'actif';
        
        $errors = [];
        
        if (empty($nom_ingredient)) $errors[] = "Le nom de l'ingrédient est requis";
        if (empty($quantite_stock) && $quantite_stock !== '0') $errors[] = "La quantité en stock est requise";
        if (!is_numeric($quantite_stock) || $quantite_stock < 0) $errors[] = "La quantité doit être un nombre positif";
        if (empty($prix_unitaire) || $prix_unitaire < 0) $errors[] = "Le prix unitaire doit être un nombre positif";
        
        if (empty($errors)) {
            try {
                // Vérifier si le nom existe déjà pour un autre ingrédient
                $req = $pdo->prepare("SELECT nom_ingredient FROM ingredients WHERE nom_ingredient = :nom_ingredient AND code_ingredient != :code_ingredient");
                $req->bindParam(":nom_ingredient", $nom_ingredient);
                $req->bindParam(":code_ingredient", $code_ingredient, PDO::PARAM_INT);
                $req->execute();
                $sol = $req->fetch();
                
                if (empty($sol)) {
                    // Calcul du prix total
                    $prix_total = $quantite_stock * $prix_unitaire;
                    
                    $sql = "UPDATE ingredients SET 
                            nom_ingredient = :nom_ingredient, 
                            quantite_stock = :quantite_stock,
                            prix_unitaire = :prix_unitaire,
                            prix_total = :prix_total, 
                            etat = :etat 
                            WHERE code_ingredient = :code_ingredient";
                    
                    $stmt = $pdo->prepare($sql);
                    
                    $stmt->bindParam(':nom_ingredient', $nom_ingredient, PDO::PARAM_STR);
                    $stmt->bindParam(':quantite_stock', $quantite_stock, PDO::PARAM_STR);
                    $stmt->bindParam(':prix_unitaire', $prix_unitaire, PDO::PARAM_STR);
                    $stmt->bindParam(':prix_total', $prix_total, PDO::PARAM_STR);
                    $stmt->bindParam(':etat', $etat, PDO::PARAM_STR);
                    $stmt->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_INT);
                    
                    $stmt->execute();
                    
                    $_SESSION['success_message'] = "Ingrédient modifié avec succès !";
                   
                    
                } else {
                    $message = "Cet ingrédient existe déjà !";
                    $messageType = "danger";
                }
            } catch(PDOException $e) {
                $message = "Erreur : " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = implode("<br>", $errors);
            $messageType = "danger";
        }
    }
    
    // RÉCUPÉRER LES DONNÉES POUR MODIFICATION
    if ($_POST['action'] === 'get_ingredient' && isset($_POST['code_ingredient'])) {
        $code_ingredient = $_POST['code_ingredient'];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM ingredients WHERE code_ingredient = :code_ingredient");
            $stmt->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_INT);
            $stmt->execute();
            $ingredient = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($ingredient) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'data' => $ingredient]);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Ingrédient non trouvé']);
                exit();
            }
        } catch(PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit();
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

// Récupération de la liste des ingrédients
try {
    $stmt = $pdo->prepare("SELECT * FROM ingredients ORDER BY nom_ingredient ASC");
    $stmt->execute();
    $ingredients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $ingredients = [];
    error_log("Erreur récupération ingrédients: " . $e->getMessage());
}

// Statistiques
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM ingredients")->fetchColumn(),
        'actif' => $pdo->query("SELECT COUNT(*) FROM ingredients WHERE etat = 'actif'")->fetchColumn(),
        'inactif' => $pdo->query("SELECT COUNT(*) FROM ingredients WHERE etat = 'inactif'")->fetchColumn(),
        'stock_total' => $pdo->query("SELECT SUM(quantite_stock) FROM ingredients")->fetchColumn(),
        'valeur_totale' => $pdo->query("SELECT SUM(prix_total) FROM ingredients")->fetchColumn()
    ];
} catch(PDOException $e) {
    $stats = ['total' => 0, 'actif' => 0, 'inactif' => 0, 'stock_total' => 0, 'valeur_totale' => 0];
}

// Fonction pour obtenir la classe du badge d'état
function getEtatBadgeClass($etat) {
    return $etat === 'actif' ? 'bg-success' : 'bg-secondary';
}

// Fonction pour obtenir l'icône d'état
function getEtatIcon($etat) {
    return $etat === 'actif' ? 'bi-check-circle-fill' : 'bi-slash-circle-fill';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des ingrédients - HT-MINISTRE</title>
    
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
        .stat-icon.actif { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #155724; }
        .stat-icon.inactif { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #721c24; }
        .stat-icon.stock { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
        .stat-icon.valeur { background: linear-gradient(135deg, #f72585 0%, #b5179e 100%); color: white; }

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

        /* Code ingrédient */
        .code-badge {
            background: var(--gray-100);
            color: var(--gray-700);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            font-family: monospace;
            display: inline-block;
        }

        /* Quantité badge */
        .quantite-badge {
            background: var(--gray-100);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .quantite-faible {
            color: var(--danger-color);
        }

        .quantite-moyenne {
            color: var(--warning-color);
        }

        .quantite-elevee {
            color: var(--success-color);
        }

        /* Prix badge */
        .prix-badge {
            font-weight: 600;
        }

        .prix-unitaire {
            color: var(--info-color);
        }

        .prix-total {
            color: var(--success-color);
        }

        /* État badge */
        .etat-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: white;
        }

        .etat-badge i {
            font-size: 1rem;
        }

        .bg-success { background: var(--success-color); }
        .bg-secondary { background: var(--gray-600); }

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

        /* Aperçu du prix total dans la modal */
        .prix-total-preview {
            background: var(--gray-100);
            padding: 10px 15px;
            border-radius: 10px;
            margin-top: 10px;
            font-size: 0.95rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .prix-total-value {
            font-weight: 700;
            color: var(--success-color);
            font-size: 1.1rem;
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
                <i class="bi bi-basket"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total ingrédients</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon actif">
                <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['actif']; ?></h3>
                <p>Actifs</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon inactif">
                <i class="bi bi-slash-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['inactif']; ?></h3>
                <p>Inactifs</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon stock">
                <i class="bi bi-boxes"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['stock_total'] ?: 0, 2, ',', ' '); ?></h3>
                <p>Stock total</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon valeur">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['valeur_totale'] ?: 0, 0, ',', ' '); ?> FCFA</h3>
                <p>Valeur totale</p>
            </div>
        </div>
    </div>
    
    <!-- Barre d'actions -->
    <div class="actions-bar">
        <a href="http://localhost/hotel/gestion/NouveauIngredient" class="btn-add">
            <i class="bi bi-plus-circle"></i>
            Nouvel ingrédient
        </a>
        <div class="total-badge">
            <i class="bi bi-list-ul me-2"></i>
            <?php echo count($ingredients); ?> ingrédient(s)
        </div>
    </div>

    <!-- Tableau des ingrédients -->
    <div class="table-container">
        <h2 class="section-title">
            <i class="bi bi-basket"></i>
            Liste des ingrédients
        </h2>
        
        <div class="table-responsive">
            <table id="ingredientsTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Nom</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Prix total</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ingredients as $ing): 
                        // Déterminer la classe de couleur pour la quantité
                        $quantite = floatval($ing['quantite_stock']);
                        if ($quantite <= 5) {
                            $quantiteClass = 'quantite-faible';
                        } elseif ($quantite <= 20) {
                            $quantiteClass = 'quantite-moyenne';
                        } else {
                            $quantiteClass = 'quantite-elevee';
                        }
                    ?>
                    <tr>
                        <td>
                            <span class="code-badge">
                                <i class="bi bi-hash me-1"></i>
                                #<?php echo str_pad($ing['code_ingredient'], 3, '0', STR_PAD_LEFT); ?>
                            </span>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($ing['nom_ingredient']); ?></strong>
                        </td>
                        <td>
                            <span class="quantite-badge <?php echo $quantiteClass; ?>">
                                <i class="bi bi-box"></i>
                                <?php echo number_format($ing['quantite_stock'], 2, ',', ' '); ?>
                            </span>
                        </td>
                        <td>
                            <span class="prix-badge prix-unitaire">
                                <?php echo number_format($ing['prix_unitaire'], 0, ',', ' '); ?> FCFA
                            </span>
                        </td>
                        <td>
                            <span class="prix-badge prix-total">
                                <?php echo number_format($ing['prix_total'], 0, ',', ' '); ?> FCFA
                            </span>
                        </td>
                        <td>
                            <span class="etat-badge <?php echo getEtatBadgeClass($ing['etat']); ?>">
                                <i class="bi <?php echo getEtatIcon($ing['etat']); ?>"></i>
                                <?php echo ucfirst($ing['etat']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <!-- Bouton Modifier -->
                                <button type="button" class="btn-action btn-edit" title="Modifier" 
                                        onclick="modifierIngredient(<?php echo $ing['code_ingredient']; ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                
                                <!-- Bouton Supprimer -->
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet ingrédient ? Cette action est irréversible.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="code_ingredient" value="<?php echo $ing['code_ingredient']; ?>">
                                    <button type="submit" class="btn-action btn-delete" title="Supprimer">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($ingredients)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="bi bi-basket"></i>
                                <h4>Aucun ingrédient trouvé</h4>
                                <p>Commencez par ajouter un nouvel ingrédient</p>
                                <a href="ajout_ingredient.php" class="btn-add">
                                    <i class="bi bi-plus-circle"></i>
                                    Nouvel ingrédient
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

<!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square me-2"></i>
                    Modifier l'ingrédient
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
    $('#ingredientsTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        order: [[1, 'asc']], // Tri par nom
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]],
        columnDefs: [
            { orderable: false, targets: [6] } // Désactiver le tri sur la colonne actions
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

// Fonction pour modifier un ingrédient
function modifierIngredient(codeIngredient) {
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
        action: 'get_ingredient',
        code_ingredient: codeIngredient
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
    
    // Suggestions pour les ingrédients
    const suggestions = [
        'Farine', 'Sucre', 'Sel', 'Huile', 'Beurre', 'Lait', 'Œufs', 'Riz', 'Pâtes', 
        'Tomates', 'Oignons', 'Ail', 'Poulet', 'Bœuf', 'Poisson', 'Pommes de terre', 
        'Carottes', 'Courgettes', 'Aubergines', 'Champignons', 'Fromage', 'Crème fraîche',
        'Yaourt', 'Jus de citron', 'Vinaigre', 'Moutarde', 'Mayonnaise', 'Ketchup',
        'Épices', 'Herbes aromatiques'
    ];
    
    let optionsHtml = '';
    suggestions.forEach(suggestion => {
        optionsHtml += `<option value="${suggestion}">`;
    });
    
    modalBody.innerHTML = `
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="code_ingredient" value="${data.code_ingredient}">
        
        <div class="mb-3">
            <label for="edit_nom_ingredient" class="form-label">
                <i class="bi bi-basket me-2"></i>Nom de l'ingrédient
            </label>
            <input type="text" class="form-control" id="edit_nom_ingredient" name="nom_ingredient" 
                   value="${data.nom_ingredient}" required list="editIngredientSuggestions">
            <datalist id="editIngredientSuggestions">
                ${optionsHtml}
            </datalist>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="edit_quantite_stock" class="form-label">
                    <i class="bi bi-box me-2"></i>Quantité
                </label>
                <input type="number" class="form-control" id="edit_quantite_stock" name="quantite_stock" 
                       value="${data.quantite_stock}" required min="0" step="0.01">
            </div>
            
            <div class="col-md-6 mb-3">
                <label for="edit_prix_unitaire" class="form-label">
                    <i class="bi bi-currency-euro me-2"></i>Prix unitaire
                </label>
                <input type="number" class="form-control" id="edit_prix_unitaire" name="prix_unitaire" 
                       value="${data.prix_unitaire}" required min="0" step="0.01">
            </div>
        </div>
        
        <!-- Aperçu du prix total -->
        <div class="prix-total-preview">
            <span><i class="bi bi-calculator"></i> Valeur totale :</span>
            <span class="prix-total-value" id="editPrixTotalDisplay">
                ${(data.quantite_stock * data.prix_unitaire).toLocaleString()} FCFA
            </span>
        </div>
        
        <div class="mb-3">
            <label for="edit_etat" class="form-label">
                <i class="bi bi-toggle-on me-2"></i>État
            </label>
            <select class="form-select" id="edit_etat" name="etat" required>
                <option value="actif" ${data.etat === 'actif' ? 'selected' : ''}>Actif</option>
                <option value="inactif" ${data.etat === 'inactif' ? 'selected' : ''}>Inactif</option>
            </select>
        </div>
    `;
    
    // Ajouter le calcul automatique du prix total
    const quantiteInput = document.getElementById('edit_quantite_stock');
    const prixInput = document.getElementById('edit_prix_unitaire');
    const totalDisplay = document.getElementById('editPrixTotalDisplay');
    
    function calculerPrixTotal() {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const prix = parseFloat(prixInput.value) || 0;
        const total = quantite * prix;
        totalDisplay.textContent = total.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }) + ' FCFA';
    }
    
    quantiteInput.addEventListener('input', calculerPrixTotal);
    prixInput.addEventListener('input', calculerPrixTotal);
}
</script>

</body>
</html>