<?php

include "database/db.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$messageType = '';

// Récupération des listes pour les sélecteurs
try {
    // Boissons disponibles
    $stmt_boissons = $pdo->query("SELECT code_boisson, type_boisson, prix_vente FROM boissons WHERE statut = 'disponible' ORDER BY type_boisson");
    $boissons = $stmt_boissons->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $boissons = [];
}

try {
    // Plats disponibles
    $stmt_plats = $pdo->query("SELECT code_plat, type_plat as nom_plat, prix FROM plats WHERE statut = 'disponible' ORDER BY type_plat");
    $plats = $stmt_plats->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $plats = [];
}

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // MISE À JOUR DU STATUT
    if ($_POST['action'] === 'update_statut' && isset($_POST['code_commande'])) {
        $code_commande = $_POST['code_commande'];
        $nouveau_statut = $_POST['statut'] ?? '';
        
        try {
            $stmt = $pdo->prepare("UPDATE commande SET statut = :statut WHERE code_commande = :code_commande");
            $stmt->bindParam(':statut', $nouveau_statut, PDO::PARAM_STR);
            $stmt->bindParam(':code_commande', $code_commande, PDO::PARAM_STR);
            $stmt->execute();
            
            $_SESSION['success_message'] = "Statut de la commande mis à jour avec succès !";
          
        } catch(PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // SUPPRESSION
    if ($_POST['action'] === 'delete' && isset($_POST['code_commande'])) {
        $code_commande = $_POST['code_commande'];
        
        try {
            // Récupérer les articles avant suppression pour restaurer les stocks
            $stmt = $pdo->prepare("SELECT code_plat, code_boisson FROM commande WHERE code_commande = :code_commande");
            $stmt->bindParam(':code_commande', $code_commande, PDO::PARAM_STR);
            $stmt->execute();
            $commande = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($commande) {
                // Restaurer les stocks des boissons
                $boissons = json_decode($commande['code_boisson'], true);
                if (!empty($boissons)) {
                    foreach ($boissons as $item) {
                        $update = $pdo->prepare("UPDATE boissons SET 
                                                quantite_stock = quantite_stock + :quantite,
                                                prix_total = (quantite_stock + :quantite) * prix_vente
                                                WHERE code_boisson = :code");
                        $update->bindParam(':quantite', $item['quantite'], PDO::PARAM_INT);
                        $update->bindParam(':code', $item['code'], PDO::PARAM_STR);
                        $update->execute();
                    }
                }
                
                // Restaurer les stocks des plats
                $plats = json_decode($commande['code_plat'], true);
                if (!empty($plats)) {
                    foreach ($plats as $item) {
                        $update = $pdo->prepare("UPDATE plats SET 
                                                quantite = quantite + :quantite,
                                                prix_total = (quantite + :quantite) * prix
                                                WHERE code_plat = :code");
                        $update->bindParam(':quantite', $item['quantite'], PDO::PARAM_INT);
                        $update->bindParam(':code', $item['code'], PDO::PARAM_STR);
                        $update->execute();
                    }
                }
            }
            
            // Supprimer la commande
            $stmt = $pdo->prepare("DELETE FROM commande WHERE code_commande = :code_commande");
            $stmt->bindParam(':code_commande', $code_commande, PDO::PARAM_STR);
            $stmt->execute();
            
            $_SESSION['success_message'] = "Commande supprimée avec succès !";
          
        } catch(PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // RÉCUPÉRER LES DONNÉES POUR MODIFICATION
    if ($_POST['action'] === 'get_commande' && isset($_POST['code_commande'])) {
        $code_commande = $_POST['code_commande'];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM commande WHERE code_commande = :code_commande");
            $stmt->bindParam(':code_commande', $code_commande, PDO::PARAM_STR);
            $stmt->execute();
            $commande = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($commande) {
                // Décoder les JSON
                $commande['code_plat'] = json_decode($commande['code_plat'], true);
                $commande['code_boisson'] = json_decode($commande['code_boisson'], true);
                
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'data' => $commande]);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Commande non trouvée']);
                exit();
            }
        } catch(PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit();
        }
    }
    
    // MODIFIER LA COMMANDE
    if ($_POST['action'] === 'update_commande' && isset($_POST['code_commande'])) {
        $code_commande = $_POST['code_commande'];
        $articles = isset($_POST['articles']) ? json_decode($_POST['articles'], true) : [];
        $canal_paiement = $_POST['canal_paiement'] ?? '';
        $statut = $_POST['statut'] ?? 'en_attente';
        
        $errors = [];
        
        if (empty($articles)) $errors[] = "Veuillez sélectionner au moins un article";
        if (empty($canal_paiement)) $errors[] = "Veuillez sélectionner un canal de paiement";
        
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                // Récupérer l'ancienne commande pour restaurer les stocks
                $stmt = $pdo->prepare("SELECT code_plat, code_boisson FROM commande WHERE code_commande = :code_commande");
                $stmt->bindParam(':code_commande', $code_commande, PDO::PARAM_STR);
                $stmt->execute();
                $ancienne = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Restaurer les anciens stocks
                $anciens_plats = json_decode($ancienne['code_plat'], true);
                if (!empty($anciens_plats)) {
                    foreach ($anciens_plats as $item) {
                        $update = $pdo->prepare("UPDATE plats SET 
                                                quantite = quantite + :quantite,
                                                prix_total = (quantite + :quantite) * prix
                                                WHERE code_plat = :code");
                        $update->bindParam(':quantite', $item['quantite'], PDO::PARAM_INT);
                        $update->bindParam(':code', $item['code'], PDO::PARAM_STR);
                        $update->execute();
                    }
                }
                
                $anciennes_boissons = json_decode($ancienne['code_boisson'], true);
                if (!empty($anciennes_boissons)) {
                    foreach ($anciennes_boissons as $item) {
                        $update = $pdo->prepare("UPDATE boissons SET 
                                                quantite_stock = quantite_stock + :quantite,
                                                prix_total = (quantite_stock + :quantite) * prix_vente
                                                WHERE code_boisson = :code");
                        $update->bindParam(':quantite', $item['quantite'], PDO::PARAM_INT);
                        $update->bindParam(':code', $item['code'], PDO::PARAM_STR);
                        $update->execute();
                    }
                }
                
                // Traiter les nouveaux articles
                $code_plats = [];
                $code_boissons = [];
                $quantite_totale = 0;
                $prix_total = 0;
                
                foreach ($articles as $article) {
                    $type = $article['type'];
                    $code = $article['code'];
                    $quantite = intval($article['quantite']);
                    
                    if ($quantite <= 0) continue;
                    
                    $quantite_totale += $quantite;
                    
                    if ($type === 'boisson') {
                        $check = $pdo->prepare("SELECT quantite_stock, prix_vente FROM boissons WHERE code_boisson = :code");
                        $check->bindParam(':code', $code, PDO::PARAM_STR);
                        $check->execute();
                        $boisson = $check->fetch();
                        
                        if ($boisson && $boisson['quantite_stock'] >= $quantite) {
                            $code_boissons[] = [
                                'code' => $code,
                                'nom' => $article['nom'],
                                'quantite' => $quantite,
                                'prix_unitaire' => floatval($boisson['prix_vente'])
                            ];
                            $prix_total += $boisson['prix_vente'] * $quantite;
                            
                            // Mettre à jour le stock
                            $update = $pdo->prepare("UPDATE boissons SET 
                                                    quantite_stock = quantite_stock - :quantite,
                                                    prix_total = (quantite_stock - :quantite) * prix_vente
                                                    WHERE code_boisson = :code");
                            $update->bindParam(':quantite', $quantite, PDO::PARAM_INT);
                            $update->bindParam(':code', $code, PDO::PARAM_STR);
                            $update->execute();
                        }
                    } elseif ($type === 'plat') {
                        $check = $pdo->prepare("SELECT prix, quantite FROM plats WHERE code_plat = :code");
                        $check->bindParam(':code', $code, PDO::PARAM_STR);
                        $check->execute();
                        $plat = $check->fetch();
                        
                        if ($plat && $plat['quantite'] >= $quantite) {
                            $code_plats[] = [
                                'code' => $code,
                                'nom' => $article['nom'],
                                'quantite' => $quantite,
                                'prix_unitaire' => floatval($plat['prix'])
                            ];
                            $prix_total += $plat['prix'] * $quantite;
                            
                            // Mettre à jour le stock
                            $update = $pdo->prepare("UPDATE plats SET 
                                                    quantite = quantite - :quantite,
                                                    prix_total = (quantite - :quantite) * prix
                                                    WHERE code_plat = :code");
                            $update->bindParam(':quantite', $quantite, PDO::PARAM_INT);
                            $update->bindParam(':code', $code, PDO::PARAM_STR);
                            $update->execute();
                        }
                    }
                }
                
                // Mettre à jour la commande
                $json_plats = json_encode($code_plats, JSON_UNESCAPED_UNICODE);
                $json_boissons = json_encode($code_boissons, JSON_UNESCAPED_UNICODE);
                
                $sql = "UPDATE commande SET 
                        code_plat = :code_plat,
                        code_boisson = :code_boisson,
                        quantite = :quantite,
                        prix_total = :prix_total,
                        canal_paiement = :canal_paiement,
                        statut = :statut
                        WHERE code_commande = :code_commande";
                
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':code_plat', $json_plats, PDO::PARAM_STR);
                $stmt->bindParam(':code_boisson', $json_boissons, PDO::PARAM_STR);
                $stmt->bindParam(':quantite', $quantite_totale, PDO::PARAM_STR);
                $stmt->bindParam(':prix_total', $prix_total, PDO::PARAM_STR);
                $stmt->bindParam(':canal_paiement', $canal_paiement, PDO::PARAM_STR);
                $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
                $stmt->bindParam(':code_commande', $code_commande, PDO::PARAM_STR);
                
                $stmt->execute();
                
                $pdo->commit();
                
                $_SESSION['success_message'] = "Commande modifiée avec succès !";
               
                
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

// Récupération de la liste des commandes avec jointure
try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.nom_prenom as user_nom 
        FROM commande c 
        LEFT JOIN utilisateurs u ON c.user_id = u.user_id 
        ORDER BY c.date DESC
    ");
    $stmt->execute();
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $commandes = [];
    error_log("Erreur récupération commandes: " . $e->getMessage());
}

// Fonction pour décoder et afficher les articles
function afficherArticles($json_plats, $json_boissons) {
    $html = '';
    $total_articles = 0;
    
    $plats = json_decode($json_plats, true);
    $boissons = json_decode($json_boissons, true);
    
    if (!empty($plats)) {
        foreach ($plats as $plat) {
            $total_articles += $plat['quantite'];
        }
    }
    
    if (!empty($boissons)) {
        foreach ($boissons as $boisson) {
            $total_articles += $boisson['quantite'];
        }
    }
    
    $html .= '<span class="badge bg-secondary rounded-pill me-1">' . $total_articles . ' art.</span>';
    
    if (!empty($plats)) {
        $html .= '<div class="mt-2"><small class="text-uppercase text-muted fw-bold">Plats</small></div>';
        foreach ($plats as $plat) {
            $nom = isset($plat['nom']) ? $plat['nom'] : 'Plat #' . $plat['code'];
            $html .= '<div class="d-flex align-items-center mt-1">';
            $html .= '<span class="badge bg-warning bg-opacity-10 text-warning me-2"><i class="bi bi-egg-fried"></i></span>';
            $html .= '<span class="small flex-grow-1">' . htmlspecialchars($nom) . '</span>';
            $html .= '<span class="badge bg-secondary rounded-pill">x' . $plat['quantite'] . '</span>';
            $html .= '</div>';
        }
    }
    
    if (!empty($boissons)) {
        $html .= '<div class="mt-2"><small class="text-uppercase text-muted fw-bold">Boissons</small></div>';
        foreach ($boissons as $boisson) {
            $nom = isset($boisson['nom']) ? $boisson['nom'] : 'Boisson #' . $boisson['code'];
            $html .= '<div class="d-flex align-items-center mt-1">';
            $html .= '<span class="badge bg-info bg-opacity-10 text-info me-2"><i class="bi bi-cup-straw"></i></span>';
            $html .= '<span class="small flex-grow-1">' . htmlspecialchars($nom) . '</span>';
            $html .= '<span class="badge bg-secondary rounded-pill">x' . $boisson['quantite'] . '</span>';
            $html .= '</div>';
        }
    }
    
    return $html;
}

// Statistiques
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM commande")->fetchColumn(),
        'total_ventes' => $pdo->query("SELECT SUM(prix_total) FROM commande")->fetchColumn(),
        'en_attente' => $pdo->query("SELECT COUNT(*) FROM commande WHERE statut = 'en_attente'")->fetchColumn(),
        'terminees' => $pdo->query("SELECT COUNT(*) FROM commande WHERE statut = 'terminee'")->fetchColumn(),
        'aujourd_hui' => $pdo->query("SELECT COUNT(*) FROM commande WHERE DATE(date) = CURDATE()")->fetchColumn()
    ];
} catch(PDOException $e) {
    $stats = ['total' => 0, 'total_ventes' => 0, 'en_attente' => 0, 'terminees' => 0, 'aujourd_hui' => 0];
}

// Fonction pour obtenir la classe du badge statut
function getStatutBadgeClass($statut) {
    switch($statut) {
        case 'en_attente':
            return 'bg-warning';
        case 'terminee':
            return 'bg-success';
        default:
            return 'bg-secondary';
    }
}

// Fonction pour obtenir l'icône du statut
function getStatutIcon($statut) {
    switch($statut) {
        case 'en_attente':
            return 'bi-hourglass-split';
        case 'terminee':
            return 'bi-check-circle-fill';
        default:
            return 'bi-question-circle';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des commandes - HT-MINISTRE</title>
    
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
        .stat-icon.ventes { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #155724; }
        .stat-icon.attente { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #721c24; }
        .stat-icon.termine { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: #155724; }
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

        /* Code commande */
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

        /* Date */
        .date-badge {
            display: inline-flex;
            flex-direction: column;
        }

        .date-day {
            font-weight: 600;
            color: var(--gray-900);
        }

        .date-time {
            font-size: 0.8rem;
            color: var(--gray-500);
        }

        /* Statut */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: white;
        }

        .status-badge i {
            font-size: 1rem;
        }

        .bg-warning { background: var(--warning-color); }
        .bg-success { background: var(--success-color); }

        /* Agent */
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

        /* Status Select */
        .status-select {
            border: 1px solid var(--gray-300);
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            background: white;
            min-width: 120px;
        }

        .status-select:focus {
            border-color: var(--black);
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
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
            max-height: 70vh;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid var(--gray-200);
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

        .detail-articles {
            max-height: 300px;
            overflow-y: auto;
        }

        .detail-article-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: white;
            border-radius: 8px;
            margin-bottom: 5px;
            border: 1px solid var(--gray-200);
        }

        /* Edit Modal */
        .edit-articles-list {
            max-height: 300px;
            overflow-y: auto;
            padding: 10px;
            border: 1px solid var(--gray-200);
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .edit-article-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-bottom: 1px solid var(--gray-200);
        }

        .edit-article-item:last-child {
            border-bottom: none;
        }

        .edit-article-quantite {
            width: 70px;
            text-align: center;
        }

        .edit-article-prix {
            font-weight: 600;
            color: var(--success-color);
            min-width: 100px;
            text-align: right;
        }

        .btn-remove-article {
            color: var(--danger-color);
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 5px;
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
                <i class="bi bi-receipt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total commandes</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon ventes">
                <i class="bi bi-currency-euro"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_ventes'] ?: 0, 0, ',', ' '); ?> FCFA</h3>
                <p>Chiffre d'affaires</p>
            </div>
        </div>
        
        
        
        <div class="stat-card">
            <div class="stat-icon termine">
                <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['terminees']; ?></h3>
                <p>Terminées</p>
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
        <a href="commande.php" class="btn-add">
            <i class="bi bi-plus-circle"></i>
            Nouvelle commande
        </a>
        <div class="total-badge">
            <i class="bi bi-list-ul me-2"></i>
            <?php echo count($commandes); ?> commande(s)
        </div>
    </div>

    <!-- Tableau des commandes -->
    <div class="table-container">
        <h2 class="section-title">
            <i class="bi bi-clock-history"></i>
            Historique des commandes
        </h2>
        
        <div class="table-responsive">
            <table id="commandesTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Date</th>
                        <th>Articles</th>
                        <th>Total</th>
                        <th>Paiement</th>
                        <th>Statut</th>
                        <th>Agent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $cmd): ?>
                    <tr>
                        <td>
                            <span class="code-badge">
                                <i class="bi bi-hash me-1"></i>
                                <?php echo htmlspecialchars($cmd['code_commande']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="date-badge">
                                <span class="date-day"><?php echo date('d/m/Y', strtotime($cmd['date'])); ?></span>
                                <span class="date-time"><?php echo date('H:i', strtotime($cmd['date'])); ?></span>
                            </div>
                        </td>
                        <td>
                            <?php echo afficherArticles($cmd['code_plat'], $cmd['code_boisson']); ?>
                        </td>
                        <td>
                            <span class="fw-bold text-success">
                                <?php echo number_format($cmd['prix_total'], 0, ',', ' '); ?> FCFA
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark rounded-pill px-3 py-2">
                                <i class="bi bi-credit-card me-1"></i>
                                <?php echo ucfirst($cmd['canal_paiement']); ?>
                            </span>
                        </td>
                        <td>
                           
                        </td>
                        <td>
                            <span class="agent-badge">
                                <i class="bi bi-person-circle"></i>
                                <?php echo htmlspecialchars($cmd['user_nom'] ?? 'Inconnu'); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <!-- Bouton Voir Détails -->
                                <button type="button" class="btn-action btn-view" title="Voir détails" 
                                        onclick="voirDetails('<?php echo $cmd['code_commande']; ?>')">
                                    <i class="bi bi-eye"></i>
                                </button>
                                
                                <!-- Bouton Modifier -->
                                <button type="button" class="btn-action btn-edit" title="Modifier" 
                                        onclick="modifierCommande('<?php echo $cmd['code_commande']; ?>')">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                
                              
                                
                                <!-- Bouton Supprimer -->
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette commande ? Cette action est irréversible.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="code_commande" value="<?php echo $cmd['code_commande']; ?>">
                                    <button type="submit" class="btn-action btn-delete" title="Supprimer">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($commandes)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h4>Aucune commande trouvée</h4>
                                <p>Commencez par créer une nouvelle commande</p>
                                <a href="commande.php" class="btn-add">
                                    <i class="bi bi-plus-circle"></i>
                                    Nouvelle commande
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
                    Détails de la commande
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square me-2"></i>
                    Modifier la commande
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
// Variables globales
let plats = <?php echo json_encode($plats); ?>;
let boissons = <?php echo json_encode($boissons); ?>;
let currentEditPanier = [];

$(document).ready(function() {
    // Initialisation de DataTables
    $('#commandesTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        order: [[1, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]],
        columnDefs: [
            { orderable: false, targets: [2, 7] }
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
function voirDetails(codeCommande) {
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
        action: 'get_commande',
        code_commande: codeCommande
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
    
    let platsHtml = '';
    let boissonsHtml = '';
    let totalArticles = 0;
    
    if (data.code_plat && data.code_plat.length > 0) {
        data.code_plat.forEach(plat => {
            totalArticles += plat.quantite;
            platsHtml += `
                <div class="detail-article-item">
                    <span class="detail-article-nom">
                        <span class="badge bg-warning bg-opacity-10 text-warning me-2">
                            <i class="bi bi-egg-fried"></i>
                        </span>
                        ${plat.nom}
                    </span>
                    <span>
                        <span class="badge bg-secondary me-2">x${plat.quantite}</span>
                        <span class="text-success fw-bold">${(plat.prix_unitaire * plat.quantite).toLocaleString()} FCFA</span>
                    </span>
                </div>
            `;
        });
    }
    
    if (data.code_boisson && data.code_boisson.length > 0) {
        data.code_boisson.forEach(boisson => {
            totalArticles += boisson.quantite;
            boissonsHtml += `
                <div class="detail-article-item">
                    <span class="detail-article-nom">
                        <span class="badge bg-info bg-opacity-10 text-info me-2">
                            <i class="bi bi-cup-straw"></i>
                        </span>
                        ${boisson.nom}
                    </span>
                    <span>
                        <span class="badge bg-secondary me-2">x${boisson.quantite}</span>
                        <span class="text-success fw-bold">${(boisson.prix_unitaire * boisson.quantite).toLocaleString()} FCFA</span>
                    </span>
                </div>
            `;
        });
    }
    
    modalBody.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-hash"></i>
                        Code commande
                    </div>
                    <div class="detail-value">${data.code_commande}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-calendar"></i>
                        Date
                    </div>
                    <div class="detail-value">${new Date(data.date).toLocaleString('fr-FR')}</div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-4">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-credit-card"></i>
                        Paiement
                    </div>
                    <div class="detail-value">${data.canal_paiement}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-flag"></i>
                        Statut
                    </div>
                   
                </div>
            </div>
            <div class="col-md-4">
                <div class="detail-item">
                    <div class="detail-label">
                        <i class="bi bi-box"></i>
                        Total articles
                    </div>
                    <div class="detail-value">${totalArticles}</div>
                </div>
            </div>
        </div>
        
        <div class="detail-item">
            <div class="detail-label">
                <i class="bi bi-basket"></i>
                Articles commandés
            </div>
            <div class="detail-articles">
                ${platsHtml}
                ${boissonsHtml}
            </div>
        </div>
        
        <div class="detail-item">
            <div class="detail-label">
                <i class="bi bi-currency-euro"></i>
                Total
            </div>
            <div class="detail-value text-success fs-4">${data.prix_total.toLocaleString()} FCFA</div>
        </div>
    `;
}

// Fonction pour modifier une commande
function modifierCommande(codeCommande) {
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
        action: 'get_commande',
        code_commande: codeCommande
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
    
    let articlesHtml = '';
    currentEditPanier = [];
    
    // Ajouter les plats au panier
    if (data.code_plat && data.code_plat.length > 0) {
        data.code_plat.forEach(plat => {
            currentEditPanier.push({
                type: 'plat',
                code: plat.code,
                nom: plat.nom,
                quantite: plat.quantite,
                prix: plat.prix_unitaire
            });
        });
    }
    
    // Ajouter les boissons au panier
    if (data.code_boisson && data.code_boisson.length > 0) {
        data.code_boisson.forEach(boisson => {
            currentEditPanier.push({
                type: 'boisson',
                code: boisson.code,
                nom: boisson.nom,
                quantite: boisson.quantite,
                prix: boisson.prix_unitaire
            });
        });
    }
    
    // Afficher les articles
    currentEditPanier.forEach(item => {
        articlesHtml += `
            <div class="edit-article-item">
                <span class="badge ${item.type === 'boisson' ? 'bg-info' : 'bg-warning'}">${item.type}</span>
                <span class="flex-grow-1">${item.nom}</span>
                <input type="number" class="form-control form-control-sm edit-article-quantite" 
                       value="${item.quantite}" min="1" style="width: 70px;"
                       onchange="mettreAJourQuantite(this, '${item.code}')">
                <span class="edit-article-prix">${(item.quantite * item.prix).toLocaleString()} FCFA</span>
                <button type="button" class="btn-remove-article" onclick="retirerArticle('${item.code}')">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        `;
    });
    
    // Options pour ajouter des articles
    let optionsPlats = '<option value="">Sélectionner un plat</option>';
    plats.forEach(plat => {
        optionsPlats += `<option value="${plat.code_plat}" data-nom="${plat.nom_plat}" data-prix="${plat.prix}">${plat.nom_plat}</option>`;
    });
    
    let optionsBoissons = '<option value="">Sélectionner une boisson</option>';
    boissons.forEach(boisson => {
        optionsBoissons += `<option value="${boisson.code_boisson}" data-nom="${boisson.type_boisson}" data-prix="${boisson.prix_vente}">${boisson.type_boisson}</option>`;
    });
    
    modalBody.innerHTML = `
        <input type="hidden" name="action" value="update_commande">
        <input type="hidden" name="code_commande" value="${data.code_commande}">
        <input type="hidden" name="articles" id="editArticlesInput" value='${JSON.stringify(currentEditPanier)}'>
        
        <div class="mb-3">
            <label class="form-label fw-bold">Articles dans la commande</label>
            <div class="edit-articles-list" id="editArticlesList">
                ${articlesHtml || '<p class="text-muted text-center py-3">Aucun article</p>'}
            </div>
        </div>
        
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Ajouter un plat</label>
                <div class="input-group">
                    <select class="form-select" id="selectPlat">
                        ${optionsPlats}
                    </select>
                    <input type="number" class="form-control" id="quantitePlat" value="1" min="1" style="width: 70px;">
                    <button class="btn btn-outline-primary" type="button" onclick="ajouterArticle('plat')">
                        <i class="bi bi-plus"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Ajouter une boisson</label>
                <div class="input-group">
                    <select class="form-select" id="selectBoisson">
                        ${optionsBoissons}
                    </select>
                    <input type="number" class="form-control" id="quantiteBoisson" value="1" min="1" style="width: 70px;">
                    <button class="btn btn-outline-primary" type="button" onclick="ajouterArticle('boisson')">
                        <i class="bi bi-plus"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">Canal de paiement</label>
                    <select class="form-select" name="canal_paiement" required>
                        <option value="especes" ${data.canal_paiement === 'especes' ? 'selected' : ''}>Espèces</option>
                        <option value="carte" ${data.canal_paiement === 'carte' ? 'selected' : ''}>Carte bancaire</option>
                        <option value="mobile" ${data.canal_paiement === 'mobile' ? 'selected' : ''}>Mobile Money</option>
                        <option value="facture" ${data.canal_paiement === 'facture' ? 'selected' : ''}>À facturer</option>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
              
            </div>
        </div>
        
        <div class="alert alert-info">
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold">Total de la commande :</span>
                <span class="fs-5 fw-bold text-success" id="editTotal">${data.prix_total.toLocaleString()} FCFA</span>
            </div>
        </div>
    `;
    
    calculerTotal();
}

// Fonction pour ajouter un article
function ajouterArticle(type) {
    let select, quantiteInput, code, nom, prix;
    
    if (type === 'plat') {
        select = document.getElementById('selectPlat');
        if (!select.value) {
            alert('Veuillez sélectionner un plat');
            return;
        }
        quantiteInput = document.getElementById('quantitePlat');
        code = select.value;
        nom = select.options[select.selectedIndex].dataset.nom;
        prix = parseFloat(select.options[select.selectedIndex].dataset.prix);
    } else {
        select = document.getElementById('selectBoisson');
        if (!select.value) {
            alert('Veuillez sélectionner une boisson');
            return;
        }
        quantiteInput = document.getElementById('quantiteBoisson');
        code = select.value;
        nom = select.options[select.selectedIndex].dataset.nom;
        prix = parseFloat(select.options[select.selectedIndex].dataset.prix);
    }
    
    const quantite = parseInt(quantiteInput.value);
    if (quantite <= 0) {
        alert('La quantité doit être supérieure à 0');
        return;
    }
    
    // Vérifier si l'article existe déjà
    const existingIndex = currentEditPanier.findIndex(item => item.code === code);
    if (existingIndex !== -1) {
        currentEditPanier[existingIndex].quantite += quantite;
    } else {
        currentEditPanier.push({
            type: type,
            code: code,
            nom: nom,
            quantite: quantite,
            prix: prix
        });
    }
    
    document.getElementById('editArticlesInput').value = JSON.stringify(currentEditPanier);
    rafraichirListeArticles();
}

// Fonction pour mettre à jour la quantité
function mettreAJourQuantite(input, code) {
    const nouvelleQuantite = parseInt(input.value);
    if (nouvelleQuantite <= 0) {
        input.value = 1;
        return;
    }
    
    const index = currentEditPanier.findIndex(item => item.code === code);
    if (index !== -1) {
        currentEditPanier[index].quantite = nouvelleQuantite;
        document.getElementById('editArticlesInput').value = JSON.stringify(currentEditPanier);
        calculerTotal();
    }
}

// Fonction pour retirer un article
function retirerArticle(code) {
    currentEditPanier = currentEditPanier.filter(item => item.code !== code);
    document.getElementById('editArticlesInput').value = JSON.stringify(currentEditPanier);
    rafraichirListeArticles();
}

// Fonction pour rafraîchir la liste des articles
function rafraichirListeArticles() {
    const container = document.getElementById('editArticlesList');
    const totalSpan = document.getElementById('editTotal');
    
    if (currentEditPanier.length === 0) {
        container.innerHTML = '<p class="text-muted text-center py-3">Aucun article</p>';
        totalSpan.textContent = '0 FCFA';
        return;
    }
    
    let html = '';
    let total = 0;
    
    currentEditPanier.forEach(item => {
        const itemTotal = item.quantite * item.prix;
        total += itemTotal;
        
        html += `
            <div class="edit-article-item">
                <span class="badge ${item.type === 'boisson' ? 'bg-info' : 'bg-warning'}">${item.type}</span>
                <span class="flex-grow-1">${item.nom}</span>
                <input type="number" class="form-control form-control-sm edit-article-quantite" 
                       value="${item.quantite}" min="1" style="width: 70px;"
                       onchange="mettreAJourQuantite(this, '${item.code}')">
                <span class="edit-article-prix">${itemTotal.toLocaleString()} FCFA</span>
                <button type="button" class="btn-remove-article" onclick="retirerArticle('${item.code}')">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        `;
    });
    
    container.innerHTML = html;
    totalSpan.textContent = total.toLocaleString() + ' FCFA';
}

// Fonction pour calculer le total
function calculerTotal() {
    const totalSpan = document.getElementById('editTotal');
    if (!totalSpan) return;
    
    let total = 0;
    currentEditPanier.forEach(item => {
        total += item.quantite * item.prix;
    });
    totalSpan.textContent = total.toLocaleString() + ' FCFA';
}

// Validation du formulaire de modification
document.getElementById('editForm')?.addEventListener('submit', function(e) {
    if (currentEditPanier.length === 0) {
        e.preventDefault();
        alert('Veuillez ajouter au moins un article');
    }
});

// Fonctions pour les badges (copiées depuis PHP)
function getStatutBadgeClass(statut) {
    switch(statut) {
        case 'en_attente':
            return 'bg-warning';
        case 'terminee':
            return 'bg-success';
        default:
            return 'bg-secondary';
    }
}

function getStatutIcon(statut) {
    switch(statut) {
        case 'en_attente':
            return 'bi-hourglass-split';
        case 'terminee':
            return 'bi-check-circle-fill';
        default:
            return 'bi-question-circle';
    }
}
</script>

</body>
</html>