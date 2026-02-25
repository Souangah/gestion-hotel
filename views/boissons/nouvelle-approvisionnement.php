<?php

include "database/db.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$messageType = '';

// Récupération de la liste des boissons pour le select
try {
    $stmt_boissons = $pdo->query("SELECT code_boisson, type_boisson, quantite_stock, prix_vente FROM boissons WHERE statut = 'disponible' ORDER BY type_boisson ASC");
    $boissons = $stmt_boissons->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $boissons = [];
    $message = "Erreur de récupération des boissons : " . $e->getMessage();
    $messageType = "danger";
}

// Traitement du formulaire d'approvisionnement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'add_appro') {
        $id = uniqid('APP-');
        $code_boisson = $_POST['code_boisson'] ?? '';
        $date_appro = $_POST['date_appro'] ?? date('Y-m-d H:i:s');
        $quantite_achetee = $_POST['quantite_achetee'] ?? '';
        $prix_unitaire = $_POST['prix_unitaire'] ?? 0;
        $prix_total = $_POST['prix_total'] ?? '';
        $user_id = $_SESSION['user_id'];

        $errors = [];
        
        if (empty($code_boisson)) $errors[] = "Veuillez sélectionner une boisson";
        if (empty($quantite_achetee) || $quantite_achetee <= 0) $errors[] = "La quantité achetée doit être un nombre positif";
        if (empty($prix_unitaire) || $prix_unitaire <= 0) $errors[] = "Le prix unitaire doit être un nombre positif";

        if (empty($errors)) {
            try {
                // Démarrer une transaction
                $pdo->beginTransaction();
                
                // Calcul du prix total
                $prix_total = $quantite_achetee * $prix_unitaire;
                
                // Insertion dans la table approvisionnement
                $sql = "INSERT INTO approvisionnement_boissons (id, code_boisson, date_appro, quantite_achetee, prix_unitaire, prix_total, user_id) 
                        VALUES (:id, :code_boisson, :date_appro, :quantite_achetee, :prix_unitaire, :prix_total, :user_id)";
                $stmt = $pdo->prepare($sql);
                
                $stmt->bindParam(':id', $id, PDO::PARAM_STR);
                $stmt->bindParam(':code_boisson', $code_boisson, PDO::PARAM_STR);
                $stmt->bindParam(':date_appro', $date_appro, PDO::PARAM_STR);
                $stmt->bindParam(':quantite_achetee', $quantite_achetee, PDO::PARAM_STR);
                $stmt->bindParam(':prix_unitaire', $prix_unitaire, PDO::PARAM_STR);
                $stmt->bindParam(':prix_total', $prix_total, PDO::PARAM_STR);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
                
                $stmt->execute();
                
                // Mise à jour du stock de la boisson
                $update_sql = "UPDATE boissons SET 
                                quantite_stock = quantite_stock + :quantite,
                                prix_vente = :prix_vente,
                                prix_total = (quantite_stock + :quantite) * :prix_vente,
                                statut = 'disponible'
                              WHERE code_boisson = :code_boisson";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->bindParam(':quantite', $quantite_achetee, PDO::PARAM_STR);
                $update_stmt->bindParam(':prix_vente', $prix_unitaire, PDO::PARAM_STR);
                $update_stmt->bindParam(':code_boisson', $code_boisson, PDO::PARAM_STR);
                $update_stmt->execute();
                
                // Valider la transaction
                $pdo->commit();
                
                $message = "Approvisionnement ajouté avec succès !";
                $messageType = "success";
                
            } catch(PDOException $e) {
                // Annuler la transaction en cas d'erreur
                $pdo->rollBack();
                $message = "Erreur : " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = implode("<br>", $errors);
            $messageType = "danger";
        }
    }
    
    // SUPPRESSION D'UN APPROVISIONNEMENT
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = $_POST['id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM approvisionnement_boissons WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_STR);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $message = "Approvisionnement supprimé avec succès !";
                $messageType = "success";
            } else {
                $message = "Approvisionnement non trouvé !";
                $messageType = "danger";
            }
        } catch(PDOException $e) {
            $message = "Erreur lors de la suppression : " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Récupération de la liste des approvisionnements avec jointures
try {
    $stmt = $pdo->query("
        SELECT a.*, b.type_boisson, u.nom_prenom as user_nom 
        FROM approvisionnement_boissons a 
        LEFT JOIN boissons b ON a.code_boisson = b.code_boisson 
        LEFT JOIN utilisateurs u ON a.user_id = u.user_id 
        ORDER BY a.date_appro DESC
    ");
    $approvisionnements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $message = "Erreur de récupération des données : " . $e->getMessage();
    $messageType = "danger";
    $approvisionnements = [];
}

// Statistiques
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM approvisionnement_boissons")->fetchColumn(),
        'total_quantite' => $pdo->query("SELECT SUM(quantite_achetee) FROM approvisionnement_boissons")->fetchColumn(),
        'total_prix' => $pdo->query("SELECT SUM(prix_total) FROM approvisionnement_boissons")->fetchColumn(),
        'dernier' => $pdo->query("SELECT COUNT(*) FROM approvisionnement_boissons WHERE date_appro >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn()
    ];
} catch(PDOException $e) {
    $stats = ['total' => 0, 'total_quantite' => 0, 'total_prix' => 0, 'dernier' => 0];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approvisionnement des boissons - HT-MINISTRE</title>
    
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

        /* Form Container */
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
            animation: slideIn 0.5s ease;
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

        /* Stats Cards */
        .stats-row {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .stat-card {
            flex: 1;
            min-width: 200px;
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
        .stat-icon.quantite { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #155724; }
        .stat-icon.prix { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #721c24; }
        .stat-icon.recent { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }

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

        /* Form Styles */
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin-right: -15px;
            margin-left: -15px;
        }

        .form-group {
            flex: 1;
            padding-right: 15px;
            padding-left: 15px;
            min-width: 200px;
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 8px;
            display: block;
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

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 32px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .prix-total-preview {
            background: var(--gray-100);
            padding: 10px 15px;
            border-radius: 10px;
            margin-top: 5px;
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

        .stock-info {
            background: #e7f3ff;
            border-left: 4px solid var(--info-color);
            padding: 10px 15px;
            border-radius: 8px;
            margin-top: 5px;
            font-size: 0.9rem;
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

        .badge-boisson {
            background: var(--info-color);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.85rem;
        }

        .badge-user {
            background: var(--gray-200);
            color: var(--gray-700);
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.85rem;
        }

        .btn-action {
            padding: 5px 10px;
            margin: 0 2px;
            border-radius: 5px;
            transition: all 0.3s ease;
            border: none;
            color: white;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            .form-container, .table-container { margin: 10px; padding: 20px; }
            .form-row { flex-direction: column; }
            .form-group { margin-bottom: 15px; }
            .btn-submit { margin-top: 0; }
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
    
    <!-- Message d'alerte -->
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
                <i class="bi bi-truck"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total approvisionnements</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon quantite">
                <i class="bi bi-boxes"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total_quantite'] ?: 0; ?></h3>
                <p>Unités achetées</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon prix">
                <i class="bi bi-currency-euro"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_prix'] ?: 0, 0, ',', ' '); ?> FCFA</h3>
                <p>Total investi</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon recent">
                <i class="bi bi-calendar-week"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['dernier']; ?></h3>
                <p>7 derniers jours</p>
            </div>
        </div>
    </div>
    
    <!-- Formulaire d'approvisionnement -->
    <div class="form-container">
        <h2 class="section-title">
            <i class="bi bi-plus-circle me-2"></i>Nouvel approvisionnement
        </h2>
        
        <form method="POST" action="" id="approForm" autocomplete="off">
            <input type="hidden" name="action" value="add_appro">
            <input type="hidden" name="prix_total" id="prix_total" value="">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="code_boisson" class="form-label">
                        <i class="bi bi-cup-straw me-2"></i>Sélectionner une boisson
                    </label>
                    <select class="form-select" id="code_boisson" name="code_boisson" required>
                        <option value="">Choisir une boisson</option>
                        <?php foreach ($boissons as $boisson): ?>
                        <option value="<?php echo htmlspecialchars($boisson['code_boisson']); ?>" 
                                data-stock="<?php echo $boisson['quantite_stock']; ?>"
                                data-prix="<?php echo $boisson['prix_vente']; ?>">
                            <?php echo htmlspecialchars($boisson['type_boisson']); ?> 
                            (Stock: <?php echo $boisson['quantite_stock']; ?> unités)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"></div>
                    
                    <!-- Info stock actuel -->
                    <div class="stock-info" id="stockInfo" style="display: none;">
                        <i class="bi bi-info-circle"></i> 
                        Stock actuel: <strong id="stockActuel">0</strong> unités
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="date_appro" class="form-label">
                        <i class="bi bi-calendar me-2"></i>Date d'approvisionnement
                    </label>
                    <input type="datetime-local" class="form-control" id="date_appro" name="date_appro" 
                           value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                    <div class="invalid-feedback"></div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="quantite_achetee" class="form-label">
                        <i class="bi bi-box me-2"></i>Quantité achetée
                    </label>
                    <input type="number" class="form-control" id="quantite_achetee" name="quantite_achetee" 
                           required min="1" step="1" placeholder="Ex: 10">
                    <div class="invalid-feedback"></div>
                </div>
                
                <div class="form-group">
                    <label for="prix_unitaire" class="form-label">
                        <i class="bi bi-currency-euro me-2"></i>Prix unitaire d'achat (FCFA)
                    </label>
                    <input type="number" class="form-control" id="prix_unitaire" name="prix_unitaire" 
                           required min="0" step="0.01" placeholder="Ex: 500">
                    <div class="invalid-feedback"></div>
                </div>
            </div>
            
            <!-- Aperçu du prix total -->
            <div class="prix-total-preview">
                <span><i class="bi bi-calculator"></i> Prix total de l'approvisionnement :</span>
                <span class="prix-total-value" id="prixTotalDisplay">0 FCFA</span>
            </div>
            
            <button type="submit" class="btn-submit" id="submitBtn">
                <i class="bi bi-truck me-2"></i>Enregistrer l'approvisionnement
            </button>
        </form>
    </div>
    
    <!-- Liste des approvisionnements -->
    <div class="table-container">
        <h2 class="section-title">
            <i class="bi bi-list me-2"></i>Historique des approvisionnements
        </h2>
        
        <div class="table-responsive">
            <table id="approTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Boisson</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Prix total</th>
                        <th>Agent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($approvisionnements as $appro): ?>
                    <tr>
                        <td><small><?php echo htmlspecialchars($appro['id']); ?></small></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($appro['date_appro'])); ?></td>
                        <td>
                            <span class="badge-boisson">
                                <i class="bi bi-cup-straw"></i>
                                <?php echo htmlspecialchars($appro['type_boisson'] ?? 'Inconnue'); ?>
                            </span>
                        </td>
                        <td class="fw-bold"><?php echo htmlspecialchars($appro['quantite_achetee']); ?> unités</td>
                        <td><?php echo number_format($appro['prix_unitaire'], 0, ',', ' '); ?> FCFA</td>
                        <td class="fw-bold text-success"><?php echo number_format($appro['prix_total'], 0, ',', ' '); ?> FCFA</td>
                        <td>
                            <span class="badge-user">
                                <i class="bi bi-person"></i>
                                <?php echo htmlspecialchars($appro['user_nom'] ?? 'Inconnu'); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <!-- Bouton Supprimer -->
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet approvisionnement ? Cette action est irréversible.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $appro['id']; ?>">
                                    <button type="submit" class="btn-action btn-delete" title="Supprimer">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($approvisionnements)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="bi bi-truck fs-1 d-block text-muted mb-2"></i>
                            <span class="text-muted">Aucun approvisionnement enregistré</span>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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
    $('#approTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        order: [[1, 'desc']], // Tri par date décroissante
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]],
        columnDefs: [
            { orderable: false, targets: [7] } // Désactiver le tri sur la colonne actions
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
    
    // Gestion de la sélection de boisson
    const selectBoisson = document.getElementById('code_boisson');
    const stockInfo = document.getElementById('stockInfo');
    const stockActuel = document.getElementById('stockActuel');
    
    if (selectBoisson) {
        selectBoisson.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            if (selected.value) {
                const stock = selected.dataset.stock;
                stockActuel.textContent = stock;
                stockInfo.style.display = 'block';
            } else {
                stockInfo.style.display = 'none';
            }
        });
    }
    
    // Calcul du prix total
    const quantiteInput = document.getElementById('quantite_achetee');
    const prixUnitaireInput = document.getElementById('prix_unitaire');
    const prixTotalHidden = document.getElementById('prix_total');
    const prixTotalDisplay = document.getElementById('prixTotalDisplay');
    
    function calculerPrixTotal() {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const prixUnitaire = parseFloat(prixUnitaireInput.value) || 0;
        const prixTotal = quantite * prixUnitaire;
        
        prixTotalHidden.value = prixTotal.toFixed(2);
        prixTotalDisplay.textContent = prixTotal.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }) + ' FCFA';
    }
    
    if (quantiteInput && prixUnitaireInput) {
        quantiteInput.addEventListener('input', calculerPrixTotal);
        prixUnitaireInput.addEventListener('input', calculerPrixTotal);
    }
    
    // Validation du formulaire
    const form = document.getElementById('approForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            const select = document.getElementById('code_boisson');
            const quantite = document.getElementById('quantite_achetee');
            const prixUnitaire = document.getElementById('prix_unitaire');
            
            document.querySelectorAll('.form-control, .form-select').forEach(field => {
                field.classList.remove('is-invalid');
            });
            document.querySelectorAll('.invalid-feedback').forEach(feedback => {
                feedback.textContent = '';
            });
            
            if (!select.value) {
                isValid = false;
                select.classList.add('is-invalid');
                select.nextElementSibling.textContent = 'Veuillez sélectionner une boisson';
            }
            
            if (!quantite.value || quantite.value <= 0) {
                isValid = false;
                quantite.classList.add('is-invalid');
                quantite.nextElementSibling.textContent = 'La quantité doit être un nombre positif';
            }
            
            if (!prixUnitaire.value || prixUnitaire.value <= 0) {
                isValid = false;
                prixUnitaire.classList.add('is-invalid');
                prixUnitaire.nextElementSibling.textContent = 'Le prix unitaire doit être un nombre positif';
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
});
</script>

</body>
</html>