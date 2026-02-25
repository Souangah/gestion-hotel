<?php
include "database/db.php";

$message = '';
$messageType = '';

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // SUPPRESSION D'UN PLAT
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['code_plat'])) {
        $code_plat = $_POST['code_plat'];
        
        try {
            // Vérifier si le plat est utilisé dans des commandes
            $check = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE JSON_SEARCH(code_plat, 'one', :code_plat) IS NOT NULL");
            $check->bindParam(':code_plat', $code_plat, PDO::PARAM_STR);
            $check->execute();
            $count = $check->fetchColumn();
            
            if ($count == 0) {
                $stmt = $pdo->prepare("DELETE FROM plats WHERE code_plat = :code_plat");
                $stmt->bindParam(':code_plat', $code_plat, PDO::PARAM_STR);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $message = "Plat supprimé avec succès !";
                    $messageType = "success";
                    
                    // Redirection pour éviter la re-soumission
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    $message = "Plat non trouvé !";
                    $messageType = "danger";
                }
            } else {
                $message = "Impossible de supprimer ce plat car il est utilisé dans des commandes !";
                $messageType = "danger";
            }
        } catch(PDOException $e) {
            $message = "Erreur lors de la suppression : " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // MODIFICATION D'UN PLAT
    if (isset($_POST['action']) && $_POST['action'] === 'update' && isset($_POST['code_plat'])) {
        $code_plat = $_POST['code_plat'];
        $type_plat = $_POST['type_plat'] ?? '';
        $prix = $_POST['prix'] ?? 0;
        $quantite = $_POST['quantite'] ?? '';
        $statut = $_POST['statut'] ?? '';
        
        $errors = [];
        
        if (empty($type_plat)) $errors[] = "Le type de plat est requis";
        if (empty($prix) || $prix <= 0) $errors[] = "Le prix doit être un nombre positif";
        if (empty($quantite) && $quantite !== '0') $errors[] = "La quantité en stock est requise";
        if (!is_numeric($quantite) || $quantite < 0) $errors[] = "La quantité doit être un nombre positif";
        
        if (empty($errors)) {
            try {
                // Calcul du prix total
                $prix_total = $quantite * $prix;
                
                $sql = "UPDATE plats SET 
                        type_plat = :type_plat, 
                        prix = :prix, 
                        quantite = :quantite, 
                        prix_total = :prix_total, 
                        statut = :statut 
                        WHERE code_plat = :code_plat";
                
                $stmt = $pdo->prepare($sql);
                
                $stmt->bindParam(':type_plat', $type_plat, PDO::PARAM_STR);
                $stmt->bindParam(':prix', $prix, PDO::PARAM_STR);
                $stmt->bindParam(':quantite', $quantite, PDO::PARAM_STR);
                $stmt->bindParam(':prix_total', $prix_total, PDO::PARAM_STR);
                $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
                $stmt->bindParam(':code_plat', $code_plat, PDO::PARAM_STR);
                
                $stmt->execute();
                
                $message = "Plat modifié avec succès !";
                $messageType = "success";
                
                // Redirection pour éviter la re-soumission
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            } catch(PDOException $e) {
                $message = "Erreur lors de la modification : " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = implode("<br>", $errors);
            $messageType = "danger";
        }
    }
}

// Récupération de la liste des plats
try {
    $stmt = $pdo->query("SELECT * FROM plats ORDER BY type_plat ASC");
    $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $message = "Erreur de récupération des données : " . $e->getMessage();
    $messageType = "danger";
    $plats = [];
}

// Récupération des données pour l'édition
$edit_plat = null;
if (isset($_POST['action']) && $_POST['action'] === 'edit' && isset($_POST['code_plat'])) {
    $code_plat = $_POST['code_plat'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM plats WHERE code_plat = :code_plat");
        $stmt->bindParam(':code_plat', $code_plat, PDO::PARAM_STR);
        $stmt->execute();
        $edit_plat = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $message = "Erreur : " . $e->getMessage();
        $messageType = "danger";
    }
}

// Fonction pour obtenir la classe CSS du statut
function getStatutClass($statut) {
    switch($statut) {
        case 'disponible': return 'badge-success';
        case 'rupture': return 'badge-danger';
        case 'inactif': return 'badge-secondary';
        default: return 'badge-secondary';
    }
}

// Fonction pour obtenir le libellé du statut
function getStatutLabel($statut) {
    switch($statut) {
        case 'disponible': return 'Disponible';
        case 'rupture': return 'Rupture de stock';
        case 'inactif': return 'Inactif';
        default: return $statut;
    }
}

// Statistiques
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM plats")->fetchColumn(),
        'disponible' => $pdo->query("SELECT COUNT(*) FROM plats WHERE statut = 'disponible'")->fetchColumn(),
        'rupture' => $pdo->query("SELECT COUNT(*) FROM plats WHERE statut = 'rupture'")->fetchColumn(),
        'inactif' => $pdo->query("SELECT COUNT(*) FROM plats WHERE statut = 'inactif'")->fetchColumn(),
        'stock_total' => $pdo->query("SELECT SUM(quantite) FROM plats")->fetchColumn(),
        'valeur_stock' => $pdo->query("SELECT SUM(prix_total) FROM plats")->fetchColumn()
    ];
} catch(PDOException $e) {
    $stats = ['total' => 0, 'disponible' => 0, 'rupture' => 0, 'inactif' => 0, 'stock_total' => 0, 'valeur_stock' => 0];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des plats - HT-MINISTRE</title>
    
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
        .stat-icon.disponible { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #155724; }
        .stat-icon.rupture { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #721c24; }
        .stat-icon.inactif { background: linear-gradient(135deg, #e2e3e5 0%, #d6d8db 100%); color: #383d41; }
        .stat-icon.stock { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }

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

        .btn-add {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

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

        /* Badges */
        .badge-statut {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            min-width: 120px;
            text-align: center;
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

        .badge-secondary {
            background-color: #e2e3e5;
            color: #383d41;
            border: 1px solid #d6d8db;
        }

        /* Quantité badge */
        .quantite-badge {
            background: var(--gray-100);
            padding: 4px 8px;
            border-radius: 12px;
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

        /* Action Buttons */
        .btn-action {
            padding: 8px 12px;
            margin: 0 3px;
            border-radius: 8px;
            transition: all 0.3s ease;
            border: none;
            color: white;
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
            padding: 30px;
        }

        .modal-footer {
            border-top: 1px solid var(--gray-200);
            padding: 20px;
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

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            .table-container { margin: 10px; padding: 15px; }
            .page-title { font-size: 1.5rem; }
            .stats-row { flex-direction: column; }
            .stat-card { min-width: 100%; }
        }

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

        .delete-confirm {
            background: #fff3f3;
            border-left: 4px solid var(--danger-color);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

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
    </style>
</head>
<body>

<!-- Inclusion du fichier navbar et sidebar -->
<?php include 'config/dashboard.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <div class="table-container">
        <h1 class="page-title">Gestion des plats</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistiques -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="bi bi-egg-fried"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total plats</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon disponible">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['disponible']; ?></h3>
                    <p>Disponibles</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon rupture">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['rupture']; ?></h3>
                    <p>Rupture de stock</p>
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
                    <h3><?php echo $stats['stock_total'] ?: 0; ?></h3>
                    <p>Unités en stock</p>
                </div>
            </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="ajout_plat.php" class="btn-add">
                <i class="bi bi-plus-circle me-2"></i>Ajouter un plat
            </a>
            <div>
                <span class="text-muted me-3">Valeur stock: <?php echo number_format($stats['valeur_stock'] ?: 0, 0, ',', ' '); ?> FCFA</span>
                <span class="text-muted">Total: <?php echo count($plats); ?> plat(s)</span>
            </div>
        </div>
        
        <div class="table-responsive">
            <table id="platsTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Type de plat</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Prix total</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plats as $plat): ?>
                    <?php 
                        // Déterminer la classe de couleur pour la quantité
                        $quantite = intval($plat['quantite']);
                        if ($quantite <= 5) {
                            $quantiteClass = 'quantite-faible';
                        } elseif ($quantite <= 20) {
                            $quantiteClass = 'quantite-moyenne';
                        } else {
                            $quantiteClass = 'quantite-elevee';
                        }
                    ?>
                    <tr>
                        <td><small><?php echo htmlspecialchars($plat['code_plat']); ?></small></td>
                        <td>
                            <strong><?php echo htmlspecialchars($plat['type_plat']); ?></strong>
                        </td>
                        <td>
                            <span class="quantite-badge <?php echo $quantiteClass; ?>">
                                <i class="bi bi-box"></i>
                                <?php echo htmlspecialchars($plat['quantite']); ?> unité(s)
                            </span>
                        </td>
                        <td class="fw-bold"><?php echo number_format($plat['prix'], 0, ',', ' '); ?> FCFA</td>
                        <td class="fw-bold text-info"><?php echo number_format($plat['prix_total'], 0, ',', ' '); ?> FCFA</td>
                        <td>
                            <span class="badge-statut <?php echo getStatutClass($plat['statut']); ?>">
                                <?php echo getStatutLabel($plat['statut']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <!-- Bouton Voir -->
                                <form method="POST" action="voir_plat.php" style="display: inline;">
                                    <input type="hidden" name="code_plat" value="<?php echo $plat['code_plat']; ?>">
                                    <button type="submit" class="btn-action btn-view" title="Voir détails">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </form>
                                
                                <!-- Bouton Modifier en POST -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="code_plat" value="<?php echo $plat['code_plat']; ?>">
                                    <button type="submit" class="btn-action btn-edit" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </form>
                                
                                <!-- Bouton Supprimer en POST avec confirmation -->
                                <button type="button" class="btn-action btn-delete" 
                                        onclick="confirmDelete('<?php echo $plat['code_plat']; ?>', '<?php echo htmlspecialchars(addslashes($plat['type_plat'])); ?>')"
                                        title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($plats)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="bi bi-egg-fried fs-1 d-block text-muted mb-2"></i>
                            <span class="text-muted">Aucun plat trouvé</span>
                            <br>
                            <a href="ajout_plat.php" class="btn btn-outline-primary mt-3">
                                <i class="bi bi-plus-circle"></i> Ajouter votre premier plat
                            </a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal de modification -->
<?php if ($edit_plat): ?>
<div class="modal fade show" id="editModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square me-2"></i>Modifier le plat
                </h5>
                <form method="POST" style="display: inline;">
                    <button type="submit" class="btn-close" aria-label="Close"></button>
                </form>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="code_plat" value="<?php echo $edit_plat['code_plat']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_type_plat" class="form-label">
                                <i class="bi bi-egg-fried me-2"></i>Type de plat
                            </label>
                            <input type="text" class="form-control" id="edit_type_plat" name="type_plat" 
                                   value="<?php echo htmlspecialchars($edit_plat['type_plat']); ?>" 
                                   required list="editTypeSuggestions">
                            <datalist id="editTypeSuggestions">
                                <option value="Poulet rôti">
                                <option value="Poulet frit">
                                <option value="Poisson braisé">
                                <option value="Poisson frit">
                                <option value="Riz sauce">
                                <option value="Riz gras">
                                <option value="Riz blanc">
                                <option value="Attiéké">
                                <option value="Alloco">
                                <option value="Frites">
                                <option value="Salade">
                                <option value="Burger">
                                <option value="Pizza">
                                <option value="Pâtes">
                                <option value="Garba">
                                <option value="Kedjenou">
                            </datalist>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_quantite" class="form-label">
                                <i class="bi bi-box me-2"></i>Quantité en stock
                            </label>
                            <input type="number" class="form-control" id="edit_quantite" name="quantite" 
                                   value="<?php echo htmlspecialchars($edit_plat['quantite']); ?>" 
                                   required min="0" step="1">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_prix" class="form-label">
                                <i class="bi bi-currency-euro me-2"></i>Prix unitaire (FCFA)
                            </label>
                            <input type="number" class="form-control" id="edit_prix" name="prix" 
                                   value="<?php echo htmlspecialchars($edit_plat['prix']); ?>" 
                                   required min="0" step="0.01">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_statut" class="form-label">
                                <i class="bi bi-toggle-on me-2"></i>Statut
                            </label>
                            <select class="form-select" id="edit_statut" name="statut" required>
                                <option value="disponible" <?php echo $edit_plat['statut'] == 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                <option value="rupture" <?php echo $edit_plat['statut'] == 'rupture' ? 'selected' : ''; ?>>Rupture de stock</option>
                                <option value="inactif" <?php echo $edit_plat['statut'] == 'inactif' ? 'selected' : ''; ?>>Inactif</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Aperçu du prix total calculé -->
                    <div class="prix-total-preview">
                        <span><i class="bi bi-calculator"></i> Prix total du stock :</span>
                        <span class="prix-total-value" id="editPrixTotalDisplay">
                            <?php 
                            $edit_total = $edit_plat['quantite'] * $edit_plat['prix'];
                            echo number_format($edit_total, 0, ',', ' ') . ' FCFA'; 
                            ?>
                        </span>
                    </div>
                </div>
                <div class="modal-footer">
                    <form method="POST" style="display: inline;">
                        <button type="submit" class="btn btn-secondary">Annuler</button>
                    </form>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script pour le calcul automatique du prix total dans la modal -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const quantiteInput = document.getElementById('edit_quantite');
    const prixInput = document.getElementById('edit_prix');
    const prixTotalDisplay = document.getElementById('editPrixTotalDisplay');
    
    function calculerPrixTotal() {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const prix = parseFloat(prixInput.value) || 0;
        const prixTotal = quantite * prix;
        
        prixTotalDisplay.textContent = prixTotal.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }) + ' FCFA';
    }
    
    if (quantiteInput && prixInput) {
        quantiteInput.addEventListener('input', calculerPrixTotal);
        prixInput.addEventListener('input', calculerPrixTotal);
    }
});
</script>
<?php endif; ?>

<!-- Formulaire caché pour la suppression -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="code_plat" id="deleteCode">
</form>

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle me-2"></i>Confirmation de suppression
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="delete-confirm">
                    <p class="mb-0">
                        Êtes-vous sûr de vouloir supprimer le plat <strong id="deletePlatName"></strong> ?
                    </p>
                </div>
                <p class="text-muted small mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    Cette action est irréversible.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-2"></i>Annuler
                </button>
                <button type="button" class="btn btn-danger" onclick="submitDelete()">
                    <i class="bi bi-trash me-2"></i>Supprimer
                </button>
            </div>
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
    $('#platsTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        order: [[1, 'asc']], // Tri par type de plat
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

// Fonction pour confirmer la suppression
function confirmDelete(code, nom) {
    document.getElementById('deleteCode').value = code;
    document.getElementById('deletePlatName').textContent = nom;
    
    var deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    deleteModal.show();
}

// Fonction pour soumettre la suppression
function submitDelete() {
    document.getElementById('deleteForm').submit();
}
</script>

</body>
</html>