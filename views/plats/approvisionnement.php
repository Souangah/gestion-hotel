<?php

include "database/db.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$messageType = '';

// Récupération de la liste des ingrédients pour le select
try {
    $stmt_ingredients = $pdo->prepare("SELECT code_ingredient, nom_ingredient, quantite_stock FROM ingredients WHERE etat = 'actif' ORDER BY nom_ingredient ASC");
    $stmt_ingredients->execute();
    $ingredients = $stmt_ingredients->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $ingredients = [];
}

// Récupération de l'utilisateur connecté
$user_id = $_SESSION['user_id'] ?? '';

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // AJOUT D'UN APPROVISIONNEMENT
    if ($_POST['action'] === 'add_appro') {
        $code_ingredient = $_POST['code_ingredient'] ?? '';
        $date_appro = $_POST['date_appro'] ?? date('Y-m-d H:i:s');
        $quantite = $_POST['quantite'] ?? 0;
        $prix = $_POST['prix'] ?? 0;

        $errors = [];
        
        if (empty($code_ingredient)) $errors[] = "Veuillez sélectionner un ingrédient";
        if (empty($quantite) || $quantite <= 0) $errors[] = "La quantité doit être un nombre positif";
        if (empty($prix) || $prix <= 0) $errors[] = "Le prix doit être un nombre positif";

        if (empty($errors)) {
            try {
                // Démarrer une transaction
                $pdo->beginTransaction();
                
                // Insertion dans la table approvisionnement avec user_id
                $sql = "INSERT INTO approvisionnement_cuisine (code_ingredient, date_appro, quantite, prix, user_id) 
                        VALUES (:code_ingredient, :date_appro, :quantite, :prix, :user_id)";
                $stmt = $pdo->prepare($sql);
                
                $stmt->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_STR);
                $stmt->bindParam(':date_appro', $date_appro, PDO::PARAM_STR);
                $stmt->bindParam(':quantite', $quantite, PDO::PARAM_STR);
                $stmt->bindParam(':prix', $prix, PDO::PARAM_STR);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
                
                $stmt->execute();
                
                // Mise à jour du stock de l'ingrédient
                $update_sql = "UPDATE ingredients SET 
                                quantite_stock = quantite_stock + :quantite
                              WHERE code_ingredient = :code_ingredient";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->bindParam(':quantite', $quantite, PDO::PARAM_STR);
                $update_stmt->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_STR);
                $update_stmt->execute();
                
                // Valider la transaction
                $pdo->commit();
                
                $_SESSION['success_message'] = "Approvisionnement enregistré avec succès !";
                
                
            } catch(PDOException $e) {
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
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = $_POST['id'];
        
        try {
            // Récupérer les informations avant suppression pour restaurer le stock
            $stmt = $pdo->prepare("SELECT code_ingredient, quantite FROM approvisionnement_cuisine WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $appro = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($appro) {
                // Restaurer le stock de l'ingrédient
                $update_sql = "UPDATE ingredients SET 
                                quantite_stock = quantite_stock - :quantite
                              WHERE code_ingredient = :code_ingredient";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->bindParam(':quantite', $appro['quantite'], PDO::PARAM_STR);
                $update_stmt->bindParam(':code_ingredient', $appro['code_ingredient'], PDO::PARAM_STR);
                $update_stmt->execute();
            }
            
            // Supprimer l'approvisionnement
            $stmt = $pdo->prepare("DELETE FROM approvisionnement_cuisine WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $_SESSION['success_message'] = "Approvisionnement supprimé avec succès !";
            
            
        } catch(PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // RÉCUPÉRER LES DONNÉES POUR MODIFICATION
    if ($_POST['action'] === 'get_appro' && isset($_POST['id'])) {
        $id = $_POST['id'];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM approvisionnement_cuisine WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $appro = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($appro) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'data' => $appro]);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Approvisionnement non trouvé']);
                exit();
            }
        } catch(PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit();
        }
    }
    
    // MODIFIER UN APPROVISIONNEMENT
    if ($_POST['action'] === 'update' && isset($_POST['id'])) {
        $id = $_POST['id'];
        $code_ingredient = $_POST['code_ingredient'] ?? '';
        $date_appro = $_POST['date_appro'] ?? '';
        $quantite = $_POST['quantite'] ?? 0;
        $prix = $_POST['prix'] ?? 0;

        $errors = [];
        
        if (empty($code_ingredient)) $errors[] = "Veuillez sélectionner un ingrédient";
        if (empty($quantite) || $quantite <= 0) $errors[] = "La quantité doit être un nombre positif";
        if (empty($prix) || $prix <= 0) $errors[] = "Le prix doit être un nombre positif";

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                // Récupérer l'ancienne quantité
                $stmt = $pdo->prepare("SELECT code_ingredient, quantite FROM approvisionnement_cuisine WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
                $ancien = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Restaurer l'ancien stock
                $restore_sql = "UPDATE ingredients SET 
                                quantite_stock = quantite_stock - :quantite
                              WHERE code_ingredient = :code_ingredient";
                $restore_stmt = $pdo->prepare($restore_sql);
                $restore_stmt->bindParam(':quantite', $ancien['quantite'], PDO::PARAM_STR);
                $restore_stmt->bindParam(':code_ingredient', $ancien['code_ingredient'], PDO::PARAM_STR);
                $restore_stmt->execute();
                
                // Mettre à jour l'approvisionnement
                $sql = "UPDATE approvisionnement_cuisine SET 
                        code_ingredient = :code_ingredient,
                        date_appro = :date_appro,
                        quantite = :quantite,
                        prix = :prix
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                
                $stmt->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_STR);
                $stmt->bindParam(':date_appro', $date_appro, PDO::PARAM_STR);
                $stmt->bindParam(':quantite', $quantite, PDO::PARAM_STR);
                $stmt->bindParam(':prix', $prix, PDO::PARAM_STR);
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                
                $stmt->execute();
                
                // Ajouter le nouveau stock
                $update_sql = "UPDATE ingredients SET 
                                quantite_stock = quantite_stock + :quantite
                              WHERE code_ingredient = :code_ingredient";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->bindParam(':quantite', $quantite, PDO::PARAM_STR);
                $update_stmt->bindParam(':code_ingredient', $code_ingredient, PDO::PARAM_STR);
                $update_stmt->execute();
                
                $pdo->commit();
                
                $_SESSION['success_message'] = "Approvisionnement modifié avec succès !";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            } catch(PDOException $e) {
                $pdo->rollBack();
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

// Récupération de la liste des approvisionnements avec jointure sur ingrédients et utilisateurs
try {
    $stmt = $pdo->prepare("
        SELECT a.*, i.nom_ingredient, u.nom_prenom as user_nom 
        FROM approvisionnement_cuisine a 
        LEFT JOIN ingredients i ON a.code_ingredient = i.code_ingredient 
        LEFT JOIN utilisateurs u ON a.user_id = u.user_id 
        ORDER BY a.date_appro DESC
    ");
    $stmt->execute();
    $approvisionnements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $approvisionnements = [];
    error_log("Erreur récupération approvisionnements: " . $e->getMessage());
}

// Statistiques
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM approvisionnement_cuisine")->fetchColumn(),
        'total_quantite' => $pdo->query("SELECT SUM(quantite) FROM approvisionnement_cuisine")->fetchColumn(),
        'total_prix' => $pdo->query("SELECT SUM(prix) FROM approvisionnement_cuisine")->fetchColumn(),
        'aujourd_hui' => $pdo->query("SELECT COUNT(*) FROM approvisionnement_cuisine WHERE DATE(date_appro) = CURDATE()")->fetchColumn()
    ];
} catch(PDOException $e) {
    $stats = ['total' => 0, 'total_quantite' => 0, 'total_prix' => 0, 'aujourd_hui' => 0];
}

// Fonction pour formater la date
function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approvisionnement cuisine - HT-MINISTRE</title>
    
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
        .stat-icon.quantite { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #155724; }
        .stat-icon.prix { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #721c24; }
        .stat-icon.jour { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }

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
            width: 100%;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--black);
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
            outline: none;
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

        /* Info stock */
        .stock-info {
            background: var(--gray-100);
            padding: 10px 15px;
            border-radius: 10px;
            margin-top: 5px;
            font-size: 0.95rem;
            border-left: 4px solid var(--info-color);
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

        .badge-ingredient {
            background: var(--info-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-user {
            background: var(--gray-600);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }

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
            padding: 30px;
        }

        .modal-footer {
            border-top: 1px solid var(--gray-200);
            padding: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            .stats-row { flex-direction: column; }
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

<div class="main-content">
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
            <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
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
                <h3><?php echo number_format($stats['total_quantite'] ?: 0, 2, ',', ' '); ?></h3>
                <p>Unités achetées</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon prix">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_prix'] ?: 0, 0, ',', ' '); ?> FCFA</h3>
                <p>Total investi</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon jour">
                <i class="bi bi-calendar-week"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['aujourd_hui']; ?></h3>
                <p>Aujourd'hui</p>
            </div>
        </div>
    </div>
    
    <!-- Formulaire d'approvisionnement -->
    <div class="form-container">
        <h2 class="section-title">
            <i class="bi bi-plus-circle me-2"></i>Nouvel approvisionnement
        </h2>
        
        <form method="POST" id="approForm">
            <input type="hidden" name="action" value="add_appro">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="code_ingredient" class="form-label">
                        <i class="bi bi-basket me-2"></i>Ingrédient
                    </label>
                    <select class="form-select" id="code_ingredient" name="code_ingredient" required>
                        <option value="">Sélectionner un ingrédient</option>
                        <?php foreach ($ingredients as $ing): ?>
                        <option value="<?php echo htmlspecialchars($ing['code_ingredient']); ?>" 
                                data-stock="<?php echo $ing['quantite_stock']; ?>">
                            <?php echo htmlspecialchars($ing['nom_ingredient']); ?> 
                            (Stock: <?php echo number_format($ing['quantite_stock'], 2, ',', ' '); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="stock-info" id="stockInfo" style="display: none;">
                        <i class="bi bi-info-circle"></i> 
                        Stock actuel: <strong id="stockActuel">0</strong>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="date_appro" class="form-label">
                        <i class="bi bi-calendar me-2"></i>Date
                    </label>
                    <input type="datetime-local" class="form-control" id="date_appro" name="date_appro" 
                           value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="quantite" class="form-label">
                        <i class="bi bi-box me-2"></i>Quantité
                    </label>
                    <input type="number" class="form-control" id="quantite" name="quantite" 
                           required min="0" step="0.01" placeholder="Ex: 10.5">
                </div>
                
                <div class="form-group">
                    <label for="prix" class="form-label">
                        <i class="bi bi-currency-euro me-2"></i>Prix (FCFA)
                    </label>
                    <input type="number" class="form-control" id="prix" name="prix" 
                           required min="0" step="0.01" placeholder="Ex: 5000">
                </div>
            </div>
            
            <button type="submit" class="btn-submit">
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
                        <th>Ingrédient</th>
                        <th>Quantité</th>
                        <th>Prix</th>
                        <th>Total</th>
                        <th>Agent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($approvisionnements as $appro): ?>
                    <tr>
                        <td><small>#<?php echo str_pad($appro['id'], 3, '0', STR_PAD_LEFT); ?></small></td>
                        <td><?php echo formatDate($appro['date_appro']); ?></td>
                        <td>
                            <span class="badge-ingredient">
                                <i class="bi bi-basket"></i>
                                <?php echo htmlspecialchars($appro['nom_ingredient'] ?? 'Inconnu'); ?>
                            </span>
                        </td>
                        <td class="fw-bold"><?php echo number_format($appro['quantite'], 2, ',', ' '); ?></td>
                        <td><?php echo number_format($appro['prix'], 0, ',', ' '); ?> FCFA</td>
                        <td class="fw-bold text-success"><?php echo number_format($appro['quantite'] * $appro['prix'], 0, ',', ' '); ?> FCFA</td>
                        <td>
                            <span class="badge-user">
                                <i class="bi bi-person-circle"></i>
                                <?php echo htmlspecialchars($appro['user_nom'] ?? 'Inconnu'); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <!-- Bouton Modifier -->
                                <button type="button" class="btn-action btn-edit" title="Modifier" 
                                        onclick="modifierAppro(<?php echo $appro['id']; ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                
                                <!-- Bouton Supprimer -->
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet approvisionnement ? Cette action est irréversible.')">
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

<!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square me-2"></i>Modifier l'approvisionnement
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
                        <i class="bi bi-check-circle me-2"></i>Enregistrer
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
    $('#approTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        order: [[1, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]],
        columnDefs: [
            { orderable: false, targets: [7] }
        ]
    });
    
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
    
    // Gestion de la sélection d'ingrédient
    const selectIngredient = document.getElementById('code_ingredient');
    const stockInfo = document.getElementById('stockInfo');
    const stockActuel = document.getElementById('stockActuel');
    
    if (selectIngredient) {
        selectIngredient.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            if (selected.value) {
                const stock = selected.dataset.stock;
                stockActuel.textContent = parseFloat(stock).toLocaleString('fr-FR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                stockInfo.style.display = 'block';
            } else {
                stockInfo.style.display = 'none';
            }
        });
    }
});

// Fonction pour modifier un approvisionnement
function modifierAppro(id) {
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
        action: 'get_appro',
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
    
    // Générer les options du select
    let optionsHtml = '<option value="">Sélectionner un ingrédient</option>';
    <?php foreach ($ingredients as $ing): ?>
    optionsHtml += `<option value="<?php echo $ing['code_ingredient']; ?>" 
                       data-stock="<?php echo $ing['quantite_stock']; ?>"
                       ${data.code_ingredient == '<?php echo $ing['code_ingredient']; ?>' ? 'selected' : ''}>
                       <?php echo htmlspecialchars($ing['nom_ingredient']); ?> 
                       (Stock: <?php echo number_format($ing['quantite_stock'], 2, ',', ' '); ?>)
                   </option>`;
    <?php endforeach; ?>
    
    // Formater la date pour l'input datetime-local
    const date = new Date(data.date_appro);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const formattedDate = `${year}-${month}-${day}T${hours}:${minutes}`;
    
    modalBody.innerHTML = `
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="${data.id}">
        
        <div class="mb-3">
            <label class="form-label">Ingrédient</label>
            <select class="form-select" name="code_ingredient" required>
                ${optionsHtml}
            </select>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="datetime-local" class="form-control" name="date_appro" 
                   value="${formattedDate}" required>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Quantité</label>
                <input type="number" class="form-control" name="quantite" 
                       value="${data.quantite}" required min="0" step="0.01">
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label">Prix (FCFA)</label>
                <input type="number" class="form-control" name="prix" 
                       value="${data.prix}" required min="0" step="0.01">
            </div>
        </div>
    `;
}
</script>

</body>
</html>