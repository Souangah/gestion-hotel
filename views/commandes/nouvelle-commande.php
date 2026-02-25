<?php

include "database/db.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$messageType = '';

// Récupération de la liste des boissons disponibles
try {
    $stmt_boissons = $pdo->prepare("SELECT code_boisson, type_boisson, quantite_stock, prix_vente FROM boissons WHERE statut = 'disponible' AND quantite_stock > 0 ORDER BY type_boisson ASC");
    $stmt_boissons->execute();
    $boissons = $stmt_boissons->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $boissons = [];
}

// Récupération de la liste des plats disponibles
try {
    $stmt_plats = $pdo->prepare("SELECT code_plat, type_plat as nom_plat, prix, quantite FROM plats WHERE statut = 'disponible' AND quantite > 0 ORDER BY type_plat ASC");
    $stmt_plats->execute();
    $plats = $stmt_plats->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $plats = [];
}

// Compter le nombre total d'articles
$total_articles = count($plats) + count($boissons);

// Récupération de l'utilisateur connecté
$user_id = $_SESSION['user_id'] ?? '';

// Traitement du formulaire de commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'add_commande') {
        $code_commande = uniqid('CMD-');
        
        // Récupération des articles commandés
        $articles = isset($_POST['articles']) ? json_decode($_POST['articles'], true) : [];
        $canal_paiement = $_POST['canal_paiement'] ?? '';
        $statut = $_POST['statut'] ?? 'en_attente';
        $date = date('Y-m-d H:i:s');
        
        $errors = [];
        
        if (empty($articles)) $errors[] = "Veuillez sélectionner au moins un article";
        if (empty($canal_paiement)) $errors[] = "Veuillez sélectionner un canal de paiement";
        
        // Séparer les plats et boissons
        $code_plats = [];
        $code_boissons = [];
        $quantite_totale = 0;
        $prix_total = 0;
        
        foreach ($articles as $article) {
            $type = $article['type'];
            $code = $article['code'];
            $quantite = intval($article['quantite']);
            
            if ($quantite <= 0) {
                $errors[] = "Les quantités doivent être positives";
                continue;
            }
            
            $quantite_totale += $quantite;
            
            if ($type === 'boisson') {
                // Vérifier le stock de la boisson
                $check = $pdo->prepare("SELECT quantite_stock, prix_vente FROM boissons WHERE code_boisson = :code");
                $check->bindParam(':code', $code, PDO::PARAM_STR);
                $check->execute();
                $boisson = $check->fetch();
                
                if (!$boisson) {
                    $errors[] = "Boisson introuvable";
                } elseif ($boisson['quantite_stock'] < $quantite) {
                    $errors[] = "Stock insuffisant pour la boisson sélectionnée";
                } else {
                    $code_boissons[] = [
                        'code' => $code,
                        'nom' => $article['nom'],
                        'quantite' => $quantite,
                        'prix_unitaire' => floatval($boisson['prix_vente'])
                    ];
                    $prix_total += $boisson['prix_vente'] * $quantite;
                }
            } elseif ($type === 'plat') {
                // Vérifier le plat
                $check = $pdo->prepare("SELECT prix, quantite FROM plats WHERE code_plat = :code");
                $check->bindParam(':code', $code, PDO::PARAM_STR);
                $check->execute();
                $plat = $check->fetch();
                
                if (!$plat) {
                    $errors[] = "Plat introuvable";
                } elseif ($plat['quantite'] < $quantite) {
                    $errors[] = "Stock insuffisant pour le plat sélectionné";
                } else {
                    $code_plats[] = [
                        'code' => $code,
                        'nom' => $article['nom'],
                        'quantite' => $quantite,
                        'prix_unitaire' => floatval($plat['prix'])
                    ];
                    $prix_total += $plat['prix'] * $quantite;
                }
            }
        }
        
        if (empty($errors)) {
            try {
                // Démarrer une transaction
                $pdo->beginTransaction();
                
                // Convertir en JSON
                $json_plats = json_encode($code_plats, JSON_UNESCAPED_UNICODE);
                $json_boissons = json_encode($code_boissons, JSON_UNESCAPED_UNICODE);
                
                // Insertion de la commande avec user_id
                $sql = "INSERT INTO commande (code_commande, code_plat, code_boisson, quantite, prix_total, canal_paiement, statut, date, user_id) 
                        VALUES (:code_commande, :code_plat, :code_boisson, :quantite, :prix_total, :canal_paiement, :statut, :date, :user_id)";
                $stmt = $pdo->prepare($sql);
                
                $stmt->bindParam(':code_commande', $code_commande, PDO::PARAM_STR);
                $stmt->bindParam(':code_plat', $json_plats, PDO::PARAM_STR);
                $stmt->bindParam(':code_boisson', $json_boissons, PDO::PARAM_STR);
                $stmt->bindParam(':quantite', $quantite_totale, PDO::PARAM_STR);
                $stmt->bindParam(':prix_total', $prix_total, PDO::PARAM_STR);
                $stmt->bindParam(':canal_paiement', $canal_paiement, PDO::PARAM_STR);
                $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
                $stmt->bindParam(':date', $date, PDO::PARAM_STR);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
                
                $stmt->execute();
                
                // Mise à jour des stocks pour les boissons
                foreach ($code_boissons as $item) {
                    $update = $pdo->prepare("UPDATE boissons SET 
                                            quantite_stock = quantite_stock - :quantite,
                                            prix_total = (quantite_stock - :quantite) * prix_vente
                                            WHERE code_boisson = :code");
                    $update->bindParam(':quantite', $item['quantite'], PDO::PARAM_INT);
                    $update->bindParam(':code', $item['code'], PDO::PARAM_STR);
                    $update->execute();
                }
                
                // Mise à jour des stocks pour les plats
                foreach ($code_plats as $item) {
                    $update = $pdo->prepare("UPDATE plats SET 
                                            quantite = quantite - :quantite,
                                            prix_total = (quantite - :quantite) * prix
                                            WHERE code_plat = :code");
                    $update->bindParam(':quantite', $item['quantite'], PDO::PARAM_INT);
                    $update->bindParam(':code', $item['code'], PDO::PARAM_STR);
                    $update->execute();
                }
                
                // Valider la transaction
                $pdo->commit();
                
                $message = "Commande enregistrée avec succès !";
                $messageType = "success";
                
               
                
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

// Récupération du message de succès depuis l'URL
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $message = "Commande enregistrée avec succès !";
    $messageType = "success";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle commande - HT-MINISTRE</title>
    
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

        /* Form Container */
        .form-container {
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

        /* Sélection d'articles */
        .articles-container {
            background: var(--gray-100);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .articles-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--gray-300);
            padding-bottom: 10px;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 10px 20px;
            border: none;
            background: none;
            color: var(--gray-600);
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .tab-btn:hover {
            background: var(--gray-200);
            color: var(--black);
        }

        .tab-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 0.8rem;
            margin-left: 5px;
        }

        .tab-btn.active .tab-count {
            background: rgba(255, 255, 255, 0.3);
        }

        .articles-search {
            margin-bottom: 20px;
        }

        .search-input {
            border: 2px solid var(--gray-300);
            border-radius: 10px;
            padding: 12px 15px;
            width: 100%;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: var(--black);
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
        }

        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 15px;
            max-height: 400px;
            overflow-y: auto;
            padding: 5px;
        }

        .article-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .article-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border-color: var(--primary-color);
        }

        .article-card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .article-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .article-icon.boisson { background: #cff4fc; color: #055160; }
        .article-icon.plat { background: #fff3cd; color: #856404; }

        .article-title {
            font-weight: 600;
            font-size: 1.1rem;
            margin: 0;
        }

        .article-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 10px 0;
        }

        .article-stock {
            font-size: 0.9rem;
            color: var(--gray-600);
        }

        .stock-faible {
            color: var(--danger-color);
            font-weight: 600;
        }

        .article-price {
            font-weight: 700;
            color: var(--success-color);
        }

        .article-quantite-input {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .article-quantite-input input {
            width: 80px;
            text-align: center;
            border: 2px solid var(--gray-300);
            border-radius: 8px;
            padding: 5px;
        }

        .btn-add-single {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 15px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
        }

        .btn-add-single:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-add-all {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s ease;
        }

        .btn-add-all:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        /* Panier - Plus de position sticky */
        .panier {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-top: 0;
            width: 100%;
        }

        .panier-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--gray-200);
        }

        .panier-header h5 {
            margin: 0;
            font-weight: 700;
        }

        .panier-count {
            background: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
        }

        .panier-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 15px;
        }

        .panier-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: var(--gray-100);
            border-radius: 10px;
            margin-bottom: 8px;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .panier-item-info {
            flex: 1;
        }

        .panier-item-nom {
            font-weight: 600;
            margin-bottom: 3px;
            font-size: 0.9rem;
        }

        .panier-item-prix {
            font-size: 0.8rem;
            color: var(--success-color);
        }

        .panier-item-actions {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .panier-item-quantite {
            font-weight: 700;
            min-width: 25px;
            text-align: center;
            font-size: 0.9rem;
        }

        .btn-quantite {
            width: 25px;
            height: 25px;
            border-radius: 6px;
            border: none;
            background: white;
            color: var(--black);
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
        }

        .btn-quantite:hover {
            background: var(--primary-color);
            color: white;
        }

        .btn-remove {
            color: var(--danger-color);
            background: none;
            border: none;
            font-size: 1rem;
            cursor: pointer;
            padding: 5px;
        }

        .panier-total {
            background: var(--black);
            color: white;
            padding: 15px;
            border-radius: 12px;
            margin-top: 15px;
        }

        .panier-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.1rem;
            font-weight: 700;
        }

        /* Espacement pour les éléments du formulaire */
        .payment-section {
            margin-top: 20px;
        }

        .btn-back {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.4);
            color: white;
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

        .alert-success {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #155724;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: #721c24;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            .form-container { padding: 20px; }
            .articles-grid {
                grid-template-columns: 1fr;
            }
            .panier {
                margin-top: 20px;
            }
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
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title" style="margin-bottom: 0;">Nouvelle commande</h1>
        <a href="http://localhost/hotel/gestion/ListeCommande" class="btn-back">
            <i class="bi bi-list"></i> Voir les commandes
        </a>
    </div>

    <!-- Formulaire de commande -->
    <div class="form-container">
        <form method="POST" id="commandeForm">
            <input type="hidden" name="action" value="add_commande">
            <input type="hidden" name="articles" id="articlesInput">
            
            <div class="row">
                <!-- Sélection des articles -->
                <div class="col-md-8">
                    <div class="articles-container">
                        <!-- Onglets avec data-filter et compteurs -->
                        <div class="articles-tabs">
                            <button type="button" class="tab-btn active" data-filter="all" onclick="filterArticles('all', this)">
                                <i class="bi bi-grid"></i> Tous 
                                <span class="tab-count"><?php echo $total_articles; ?></span>
                            </button>
                            <button type="button" class="tab-btn" data-filter="plat" onclick="filterArticles('plat', this)">
                                <i class="bi bi-egg-fried"></i> Plats 
                                <span class="tab-count"><?php echo count($plats); ?></span>
                            </button>
                            <button type="button" class="tab-btn" data-filter="boisson" onclick="filterArticles('boisson', this)">
                                <i class="bi bi-cup-straw"></i> Boissons 
                                <span class="tab-count"><?php echo count($boissons); ?></span>
                            </button>
                        </div>
                        
                        <!-- Barre de recherche -->
                        <div class="articles-search">
                            <input type="text" class="search-input" id="searchArticles" 
                                   placeholder="Rechercher un article..." onkeyup="filterArticles()">
                        </div>
                        
                        <!-- Grille des articles -->
                        <div class="articles-grid" id="articlesGrid">
                            <!-- Plats -->
                            <?php foreach ($plats as $plat): ?>
                            <div class="article-card" data-type="plat" data-nom="<?php echo htmlspecialchars(strtolower($plat['nom_plat'])); ?>">
                                <div class="article-card-header">
                                    <div class="article-icon plat">
                                        <i class="bi bi-egg-fried"></i>
                                    </div>
                                    <h6 class="article-title"><?php echo htmlspecialchars($plat['nom_plat']); ?></h6>
                                </div>
                                <div class="article-details">
                                    <span class="article-stock <?php echo $plat['quantite'] <= 5 ? 'stock-faible' : ''; ?>">
                                        <i class="bi bi-box"></i> Stock: <?php echo $plat['quantite']; ?>
                                    </span>
                                    <span class="article-price">
                                        <?php echo number_format($plat['prix'], 0, ',', ' '); ?> FCFA
                                    </span>
                                </div>
                                <div class="article-quantite-input">
                                    <input type="number" class="form-control" 
                                           id="qte_plat_<?php echo $plat['code_plat']; ?>" 
                                           min="0" max="<?php echo $plat['quantite']; ?>" value="0"
                                           data-type="plat" 
                                           data-code="<?php echo $plat['code_plat']; ?>"
                                           data-nom="<?php echo htmlspecialchars($plat['nom_plat']); ?>"
                                           data-prix="<?php echo $plat['prix']; ?>">
                                    <button type="button" class="btn-add-single" 
                                            onclick="ajouterArticle(this.previousElementSibling)">
                                        <i class="bi bi-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <!-- Boissons -->
                            <?php foreach ($boissons as $boisson): ?>
                            <div class="article-card" data-type="boisson" data-nom="<?php echo htmlspecialchars(strtolower($boisson['type_boisson'])); ?>">
                                <div class="article-card-header">
                                    <div class="article-icon boisson">
                                        <i class="bi bi-cup-straw"></i>
                                    </div>
                                    <h6 class="article-title"><?php echo htmlspecialchars($boisson['type_boisson']); ?></h6>
                                </div>
                                <div class="article-details">
                                    <span class="article-stock <?php echo $boisson['quantite_stock'] <= 5 ? 'stock-faible' : ''; ?>">
                                        <i class="bi bi-box"></i> Stock: <?php echo $boisson['quantite_stock']; ?>
                                    </span>
                                    <span class="article-price">
                                        <?php echo number_format($boisson['prix_vente'], 0, ',', ' '); ?> FCFA
                                    </span>
                                </div>
                                <div class="article-quantite-input">
                                    <input type="number" class="form-control" 
                                           id="qte_boisson_<?php echo $boisson['code_boisson']; ?>" 
                                           min="0" max="<?php echo $boisson['quantite_stock']; ?>" value="0"
                                           data-type="boisson" 
                                           data-code="<?php echo $boisson['code_boisson']; ?>"
                                           data-nom="<?php echo htmlspecialchars($boisson['type_boisson']); ?>"
                                           data-prix="<?php echo $boisson['prix_vente']; ?>">
                                    <button type="button" class="btn-add-single" 
                                            onclick="ajouterArticle(this.previousElementSibling)">
                                        <i class="bi bi-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Bouton pour ajouter tous les articles sélectionnés -->
                        <button type="button" class="btn-add-all" onclick="ajouterTousAuPanier()">
                            <i class="bi bi-cart-check"></i> Ajouter les articles sélectionnés au panier
                        </button>
                    </div>
                </div>
                
                <!-- Panier et paiement -->
                <div class="col-md-4">
                    <div class="panier" id="panier">
                        <div class="panier-header">
                            <h5><i class="bi bi-basket"></i> Panier</h5>
                            <span class="panier-count" id="panierCount">0</span>
                        </div>
                        
                        <div class="panier-items" id="panier-items"></div>
                        
                        <div class="panier-total">
                            <div class="panier-total-row">
                                <span>Total</span>
                                <span id="panier-total">0 FCFA</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="payment-section">
                        <label class="form-label"><i class="bi bi-credit-card"></i> Canal de paiement</label>
                        <select class="form-select" name="canal_paiement" required>
                            <option value="">Sélectionner</option>
                            <option value="especes">Espèces</option>
                            <option value="carte">Carte bancaire</option>
                            <option value="mobile">Mobile Money</option>
                            <option value="facture">À facturer</option>
                        </select>
                    </div>
                    
                    <div class="mt-3">
                        <label class="form-label"><i class="bi bi-flag"></i> Statut</label>
                        <select class="form-select" name="statut">
                            <option value="en_attente">En attente</option>
                            <option value="terminee">Terminée</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-success w-100 mt-3 py-3">
                        <i class="bi bi-check-circle"></i> Valider la commande
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let panier = [];
let currentFilter = 'all';

// Fonction pour filtrer les articles
function filterArticles(filter, element) {
    // Si filter est fourni, mettre à jour le filtre actuel et l'onglet actif
    if (filter) {
        currentFilter = filter;
        
        // Mettre à jour les classes des onglets
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        element.classList.add('active');
    }
    
    const searchTerm = document.getElementById('searchArticles').value.toLowerCase();
    
    document.querySelectorAll('.article-card').forEach(card => {
        const type = card.getAttribute('data-type');
        const nom = card.getAttribute('data-nom');
        
        // Filtre par type (utilise currentFilter au lieu du texte du bouton)
        let showByType = currentFilter === 'all' || type === currentFilter;
        
        // Filtre par recherche
        let showBySearch = searchTerm === '' || nom.includes(searchTerm);
        
        if (showByType && showBySearch) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Recherche en temps réel
document.getElementById('searchArticles').addEventListener('keyup', function() {
    filterArticles();
});

// Fonction pour ajouter un article individuel
function ajouterArticle(input) {
    const qte = parseInt(input.value);
    if (qte <= 0) {
        alert("Veuillez saisir une quantité > 0");
        return;
    }
    
    const max = parseInt(input.getAttribute('max'));
    if (qte > max) {
        alert("Stock insuffisant !");
        return;
    }
    
    const article = {
        type: input.dataset.type,
        code: input.dataset.code,
        nom: input.dataset.nom,
        quantite: qte,
        prix: parseFloat(input.dataset.prix)
    };
    
    // Vérifier si l'article est déjà dans le panier
    const existingIndex = panier.findIndex(item => item.code === article.code);
    
    if (existingIndex !== -1) {
        // Mettre à jour la quantité
        const newQte = panier[existingIndex].quantite + qte;
        if (newQte > max) {
            alert("La quantité totale dépasse le stock disponible !");
            return;
        }
        panier[existingIndex].quantite = newQte;
    } else {
        panier.push(article);
    }
    
    input.value = 0;
    afficherPanier();
    mettreAJourInput();
}

// Fonction pour ajouter tous les articles sélectionnés
function ajouterTousAuPanier() {
    const inputs = document.querySelectorAll('.article-card:not([style*="display: none"]) .article-quantite-input input');
    let hasError = false;
    let articlesAjoutes = [];
    
    inputs.forEach(input => {
        const qte = parseInt(input.value);
        if (qte > 0) {
            const max = parseInt(input.getAttribute('max'));
            if (qte > max) {
                alert("Stock insuffisant pour " + input.dataset.nom);
                hasError = true;
                return;
            }
            
            articlesAjoutes.push({
                input: input,
                qte: qte,
                max: max,
                article: {
                    type: input.dataset.type,
                    code: input.dataset.code,
                    nom: input.dataset.nom,
                    quantite: qte,
                    prix: parseFloat(input.dataset.prix)
                }
            });
        }
    });
    
    if (!hasError && articlesAjoutes.length > 0) {
        articlesAjoutes.forEach(item => {
            const existingIndex = panier.findIndex(p => p.code === item.article.code);
            
            if (existingIndex !== -1) {
                const newQte = panier[existingIndex].quantite + item.qte;
                if (newQte > item.max) {
                    alert("La quantité totale pour " + item.article.nom + " dépasse le stock !");
                    hasError = true;
                    return;
                }
                panier[existingIndex].quantite = newQte;
            } else {
                panier.push(item.article);
            }
            
            item.input.value = 0;
        });
    }
    
    if (!hasError) {
        if (articlesAjoutes.length > 0) {
            afficherPanier();
            mettreAJourInput();
        } else {
            alert("Veuillez sélectionner au moins un article avec une quantité > 0");
        }
    }
}

function afficherPanier() {
    const container = document.getElementById('panier-items');
    const totalSpan = document.getElementById('panier-total');
    const countSpan = document.getElementById('panierCount');
    let total = 0;
    let html = '';
    
    panier.forEach((item, index) => {
        const itemTotal = item.quantite * item.prix;
        total += itemTotal;
        
        html += `
            <div class="panier-item">
                <div class="panier-item-info">
                    <div class="panier-item-nom">
                        <span class="badge ${item.type === 'boisson' ? 'bg-info' : 'bg-warning'} me-2">${item.type}</span>
                        ${item.nom}
                    </div>
                    <div class="panier-item-prix">
                        ${item.prix.toLocaleString()} FCFA × ${item.quantite}
                    </div>
                </div>
                <div class="panier-item-actions">
                    <button class="btn-quantite" onclick="modifierQuantite(${index}, -1)">-</button>
                    <span class="panier-item-quantite">${item.quantite}</span>
                    <button class="btn-quantite" onclick="modifierQuantite(${index}, 1)">+</button>
                    <button class="btn-remove" onclick="retirerDuPanier(${index})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    if (panier.length === 0) {
        html = '<p class="text-center text-muted py-4">Panier vide</p>';
    }
    
    container.innerHTML = html;
    totalSpan.textContent = total.toLocaleString() + ' FCFA';
    countSpan.textContent = panier.length;
}

function modifierQuantite(index, delta) {
    const item = panier[index];
    const newQte = item.quantite + delta;
    
    if (newQte <= 0) {
        retirerDuPanier(index);
        return;
    }
    
    // Vérifier le stock maximum
    const input = document.querySelector(`input[data-code="${item.code}"]`);
    if (input) {
        const max = parseInt(input.getAttribute('max'));
        if (newQte > max) {
            alert("Stock insuffisant !");
            return;
        }
    }
    
    item.quantite = newQte;
    afficherPanier();
    mettreAJourInput();
}

function retirerDuPanier(index) {
    panier.splice(index, 1);
    afficherPanier();
    mettreAJourInput();
}

function mettreAJourInput() {
    document.getElementById('articlesInput').value = JSON.stringify(panier);
}

// Validation avant soumission
document.getElementById('commandeForm').addEventListener('submit', function(e) {
    if (panier.length === 0) {
        e.preventDefault();
        alert("Veuillez ajouter des articles au panier");
        return false;
    }
    
    const canal = document.querySelector('select[name="canal_paiement"]').value;
    if (!canal) {
        e.preventDefault();
        alert("Veuillez sélectionner un canal de paiement");
        return false;
    }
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

document.addEventListener('DOMContentLoaded', function() {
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
</script>

</body>
</html>