<?php
include "database/db.php";

// Initialisation des variables
$search = '';
$filtre_statut = 'tous';
$message = '';
$messageType = '';

// Traitement des filtres (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'filtrer') {
        $search = $_POST['search'] ?? '';
        $filtre_statut = $_POST['statut'] ?? 'tous';
    }
}

// Traitement du paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'payer') {
    try {
        $code_reservation = $_POST['code_reservation'] ?? '';
        $montant_paiement = floatval($_POST['montant_paiement'] ?? 0);
        
        if (!empty($code_reservation) && $montant_paiement > 0) {
            // Récupérer les informations actuelles de la réservation
            $get_reservation_sql = "SELECT montant_paye, reste_a_payer, montant_total, statut FROM reservations WHERE code_reservation = :code_reservation";
            $get_reservation_stmt = $pdo->prepare($get_reservation_sql);
            $get_reservation_stmt->bindParam(':code_reservation', $code_reservation);
            $get_reservation_stmt->execute();
            $reservation = $get_reservation_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reservation) {
                $nouveau_montant_paye = $reservation['montant_paye'] + $montant_paiement;
                $nouveau_reste_a_payer = $reservation['reste_a_payer'] - $montant_paiement;
                
                // Vérifier que le montant payé ne dépasse pas le total
                if ($nouveau_montant_paye <= $reservation['montant_total']) {
                    // Mettre à jour la réservation
                    $update_sql = "UPDATE reservations SET 
                                  montant_paye = :montant_paye,
                                  reste_a_payer = :reste_a_payer
                                  WHERE code_reservation = :code_reservation";
                    $update_stmt = $pdo->prepare($update_sql);
                    $update_stmt->bindParam(':montant_paye', $nouveau_montant_paye);
                    $update_stmt->bindParam(':reste_a_payer', $nouveau_reste_a_payer);
                    $update_stmt->bindParam(':code_reservation', $code_reservation);
                    $update_stmt->execute();
                    
                    $message = "Paiement de " . number_format($montant_paiement, 0, ',', ' ') . " FCFA enregistré avec succès !";
                    $messageType = "success";
                } else {
                    $message = "Le montant payé ne peut pas dépasser le montant total de la réservation !";
                    $messageType = "warning";
                }
            }
        }
    } catch(PDOException $e) {
        $message = "Erreur lors du paiement : " . $e->getMessage();
        $messageType = "danger";
    }
}

// Traitement de la suppression (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    try {
        $code_reservation = $_POST['code_reservation'] ?? '';
        if (!empty($code_reservation)) {
            // Récupérer le code chambre avant suppression
            $get_chambre_sql = "SELECT code_chambre FROM reservations WHERE code_reservation = :code_reservation";
            $get_chambre_stmt = $pdo->prepare($get_chambre_sql);
            $get_chambre_stmt->bindParam(':code_reservation', $code_reservation);
            $get_chambre_stmt->execute();
            $chambre = $get_chambre_stmt->fetch(PDO::FETCH_ASSOC);
            
            // Supprimer la réservation
            $delete_sql = "DELETE FROM reservations WHERE code_reservation = :code_reservation";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->bindParam(':code_reservation', $code_reservation);
            $delete_stmt->execute();
            
            // Remettre la chambre disponible
            if ($chambre) {
                $update_chambre = "UPDATE chambres SET etat_chambre = 'disponible' WHERE code_chambre = :code_chambre";
                $update_stmt = $pdo->prepare($update_chambre);
                $update_stmt->bindParam(':code_chambre', $chambre['code_chambre']);
                $update_stmt->execute();
            }
            
            $message = "Réservation supprimée avec succès !";
            $messageType = "success";
        }
    } catch(PDOException $e) {
        $message = "Erreur lors de la suppression : " . $e->getMessage();
        $messageType = "danger";
    }
}

// Récupérer les filtres
$search = $_POST['search'] ?? '';
$filtre_statut = $_POST['statut'] ?? 'tous';

// Construire la requête avec jointures
$sql = "SELECT r.*, 
               c.nom_prenoms, c.telephone,
               ch.numero_chambre, ch.prix_nuit
        FROM reservations r
        LEFT JOIN clients c ON r.code_client = c.code_client
        LEFT JOIN chambres ch ON r.code_chambre = ch.code_chambre
        WHERE 1=1";
$params = [];

// CORRECTION ICI : Gestion du filtre "impayés"
if ($filtre_statut !== 'tous') {
    if ($filtre_statut === 'impayes') {
        $sql .= " AND r.reste_a_payer > 0";
    } else {
        $sql .= " AND r.statut = :statut";
        $params[':statut'] = $filtre_statut;
    }
}

if (!empty($search)) {
    $sql .= " AND (r.code_reservation LIKE :search 
                   OR c.nom_prenoms LIKE :search 
                   OR c.telephone LIKE :search
                   OR ch.numero_chambre LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY r.date_entree DESC, r.date_sortie DESC";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les statistiques
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn(),
    'reserve' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut = 'réservé'")->fetchColumn(),
    'en_cours' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut = 'en cours'")->fetchColumn(),
    'termine' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut = 'terminé'")->fetchColumn(),
    'impayes' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE reste_a_payer > 0")->fetchColumn()
];

// Calculer le total des impayés
$total_impayes = $pdo->query("SELECT SUM(reste_a_payer) FROM reservations WHERE reste_a_payer > 0")->fetchColumn();
if (!$total_impayes) $total_impayes = 0;

// Fonction pour obtenir la classe CSS du statut
function getStatutClass($statut) {
    switch($statut) {
        case 'réservé': return 'badge-warning';
        case 'en cours': return 'badge-info';
        case 'terminé': return 'badge-success';
        default: return 'badge-secondary';
    }
}

// Fonction pour formater le statut
function formatStatut($statut) {
    switch($statut) {
        case 'réservé': return 'Réservé';
        case 'en cours': return 'En cours';
        case 'terminé': return 'Terminé';
        default: return $statut;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des réservations - HT-MINISTRE</title>
    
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

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
        }

        .stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.reserve { background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%); }
        .stat-icon.en-cours { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); }
        .stat-icon.termine { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .stat-icon.impayes { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); }

        .stat-info h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--black);
            margin: 0;
        }

        .stat-info p {
            color: var(--gray-600);
            margin: 0;
            font-size: 0.85rem;
        }

        .stat-info small {
            font-size: 0.75rem;
            color: var(--gray-500);
        }

        /* Tabs */
        .status-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .status-tab {
            padding: 8px 15px;
            border-radius: 20px;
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
            font-size: 0.9rem;
        }

        .status-tab:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .status-tab.active {
            background: var(--black);
            color: var(--white);
        }

        .status-tab.tous.active { background: var(--black); }
        .status-tab.reserve.active { background: var(--warning-color); color: var(--black); }
        .status-tab.en-cours.active { background: var(--info-color); }
        .status-tab.termine.active { background: var(--success-color); }
        .status-tab.impayes.active { background: var(--danger-color); }

        /* Search Bar */
        .search-bar {
            margin-bottom: 20px;
        }

        .search-input {
            border: 2px solid var(--gray-200);
            border-radius: 25px;
            padding: 10px 18px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            width: 100%;
            max-width: 350px;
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
            border-spacing: 0 8px;
        }

        .table thead th {
            background: var(--gray-100);
            color: var(--gray-700);
            font-weight: 600;
            padding: 12px;
            border: none;
            white-space: nowrap;
            font-size: 0.9rem;
        }

        .table tbody tr {
            background: var(--white);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-radius: 8px;
        }

        .table tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .table tbody td {
            padding: 12px;
            vertical-align: middle;
            border: none;
            font-size: 0.9rem;
        }

        .table tbody td:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }

        .table tbody td:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        /* Badges */
        .badge-reservation {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            text-align: center;
            min-width: 80px;
        }

        .badge-warning {
            background: rgba(255, 193, 7, 0.15);
            color: #856404;
            border: 1px solid var(--warning-color);
        }

        .badge-info {
            background: rgba(23, 162, 184, 0.15);
            color: var(--info-color);
            border: 1px solid var(--info-color);
        }

        .badge-success {
            background: rgba(40, 167, 69, 0.15);
            color: var(--success-color);
            border: 1px solid var(--success-color);
        }

        .badge-danger {
            background: rgba(220, 53, 69, 0.15);
            color: var(--danger-color);
            border: 1px solid var(--danger-color);
        }

        .badge-secondary {
            background: rgba(108, 117, 125, 0.15);
            color: var(--secondary-color);
            border: 1px solid var(--secondary-color);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
        }

        .btn-action {
            width: 32px;
            height: 32px;
            border-radius: 6px;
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
            font-size: 0.9rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(0,0,0,0.2);
        }

        .btn-view {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #155724;
        }

        .btn-edit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .btn-print {
            background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%);
            color: #856404;
        }

        .btn-payment {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        /* Forms pour les actions */
        .action-form {
            display: inline-block;
            margin: 0;
            padding: 0;
        }

        /* Client Info */
        .client-info {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .client-name {
            font-weight: 600;
            color: var(--gray-800);
        }

        .client-phone {
            font-size: 0.8rem;
            color: var(--gray-500);
            display: flex;
            align-items: center;
            gap: 3px;
        }

        /* Chambre Info */
        .chambre-num {
            font-weight: 600;
            color: var(--info-color);
        }

        /* Montants */
        .montant-cell {
            font-weight: 600;
            color: var(--success-color);
        }

        .reste-cell {
            font-weight: 600;
            color: var(--danger-color);
        }

        .paye-cell {
            font-weight: 600;
            color: var(--info-color);
        }

        /* Alert */
        .alert {
            border-radius: 8px;
            padding: 12px 18px;
            margin-bottom: 20px;
            border: none;
            animation: slideDown 0.3s ease;
            font-size: 0.95rem;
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

        .alert-warning {
            background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%);
            color: #856404;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray-500);
        }

        .empty-state i {
            font-size: 3.5rem;
            margin-bottom: 12px;
        }

        .empty-state h3 {
            font-size: 1.3rem;
            margin-bottom: 8px;
        }

        /* Code réservation */
        .code-reservation {
            font-family: monospace;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.85rem;
        }

        /* Dates */
        .date-cell {
            font-size: 0.85rem;
            color: var(--gray-600);
        }

        /* Modal Paiement */
        .modal-content {
            border-radius: 15px;
            border: none;
        }

        .modal-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .payment-info {
            background: var(--gray-100);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .payment-info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .payment-info-label {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .payment-info-value {
            font-weight: 600;
            color: var(--gray-800);
        }

        .payment-info-value.total {
            color: var(--success-color);
            font-size: 1.1rem;
        }

        .payment-info-value.reste {
            color: var(--danger-color);
            font-size: 1.1rem;
        }

        .payment-input-group {
            margin-top: 15px;
        }

        .payment-input-group label {
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 5px;
            display: block;
        }

        .payment-input {
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            padding: 10px 15px;
            font-size: 1rem;
            width: 100%;
        }

        .payment-input:focus {
            border-color: var(--success-color);
            outline: none;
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

        /* Ajustements pour le mode rétracté */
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
            .stats-container { grid-template-columns: 1fr 1fr; }
            .search-input { max-width: 100%; }
            .status-tabs { justify-content: center; }
        }
    </style>
</head>
<body>

<!-- Inclusion du fichier navbar et sidebar -->
<?php include 'config/dashboard.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <div class="liste-container">
        <h1 class="page-title">Liste des réservations</h1>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php 
                    echo $messageType === 'success' ? 'check-circle-fill' : 
                        ($messageType === 'warning' ? 'exclamation-triangle-fill' : 'exclamation-triangle-fill'); 
                ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistiques -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total réservations</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon reserve">
                    <i class="bi bi-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['reserve']; ?></h3>
                    <p>Réservées</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon en-cours">
                    <i class="bi bi-play-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['en_cours']; ?></h3>
                    <p>En cours</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon termine">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['termine']; ?></h3>
                    <p>Terminées</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon impayes">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['impayes']; ?></h3>
                    <p>Impayés</p>
                    <small><?php echo number_format($total_impayes, 0, ',', ' '); ?> FCFA</small>
                </div>
            </div>
        </div>
        
        <!-- Formulaire de filtrage -->
        <form method="POST" id="filterForm">
            <input type="hidden" name="action" value="filtrer">
            
            <!-- Filtres par statut -->
            <div class="status-tabs">
                <button type="submit" name="statut" value="tous" 
                        class="status-tab tous <?php echo $filtre_statut === 'tous' ? 'active' : ''; ?>">
                    <i class="bi bi-grid"></i> Tous (<?php echo $stats['total']; ?>)
                </button>
                <button type="submit" name="statut" value="réservé" 
                        class="status-tab reserve <?php echo $filtre_statut === 'réservé' ? 'active' : ''; ?>">
                    <i class="bi bi-clock"></i> Réservés (<?php echo $stats['reserve']; ?>)
                </button>
                <button type="submit" name="statut" value="en cours" 
                        class="status-tab en-cours <?php echo $filtre_statut === 'en cours' ? 'active' : ''; ?>">
                    <i class="bi bi-play-circle"></i> En cours (<?php echo $stats['en_cours']; ?>)
                </button>
                <button type="submit" name="statut" value="terminé" 
                        class="status-tab termine <?php echo $filtre_statut === 'terminé' ? 'active' : ''; ?>">
                    <i class="bi bi-check-circle"></i> Terminés (<?php echo $stats['termine']; ?>)
                </button>
                <button type="submit" name="statut" value="impayes" 
                        class="status-tab impayes <?php echo $filtre_statut === 'impayes' ? 'active' : ''; ?>">
                    <i class="bi bi-cash-stack"></i> Impayés (<?php echo $stats['impayes']; ?>)
                </button>
            </div>
            
            <!-- Barre de recherche -->
            <div class="search-bar d-flex justify-content-between align-items-center">
                <div class="d-flex gap-2 w-100">
                    <input type="text" name="search" class="search-input" placeholder="Rechercher (code, client, téléphone, chambre)..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-dark rounded-pill px-3" style="padding: 8px 18px;">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if (!empty($search) || $filtre_statut !== 'tous'): ?>
                        <a href="?" class="btn btn-outline-secondary rounded-pill px-3" style="padding: 8px 18px;">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    <?php endif; ?>
                </div>
               
            </div>
        </form>
        
        <!-- Tableau des réservations -->
        <div class="table-container">
            <?php if (count($reservations) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Client</th>
                            <th>Chambre</th>
                            <th>Dates</th>
                            <th>Total</th>
                            <th>Payé</th>
                            <th>Reste</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                        <tr>
                            <td>
                                <span class="code-reservation"><?php echo htmlspecialchars($res['code_reservation']); ?></span>
                            </td>
                            <td>
                                <div class="client-info">
                                    <span class="client-name"><?php echo htmlspecialchars($res['nom_prenoms'] ?? 'N/A'); ?></span>
                                    <span class="client-phone">
                                        <i class="bi bi-telephone"></i>
                                        <?php echo htmlspecialchars($res['telephone'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="chambre-num">Ch. <?php echo htmlspecialchars($res['numero_chambre'] ?? 'N/A'); ?></span>
                            </td>
                            <td>
                                <div class="date-cell">
                                    <div><i class="bi bi-calendar-plus"></i> <?php echo date('d/m/Y', strtotime($res['date_entree'])); ?></div>
                                    <div><i class="bi bi-calendar-minus"></i> <?php echo date('d/m/Y', strtotime($res['date_sortie'])); ?></div>
                                    <small><?php echo $res['nombre_nuitees']; ?> nuit(s)</small>
                                </div>
                            </td>
                            <td class="montant-cell"><?php echo number_format($res['montant_total'], 0, ',', ' '); ?> F</td>
                            <td class="paye-cell"><?php echo number_format($res['montant_paye'], 0, ',', ' '); ?> F</td>
                            <td class="reste-cell"><?php echo number_format($res['reste_a_payer'], 0, ',', ' '); ?> F</td>
                            <td>
                                <span class="badge-reservation <?php echo getStatutClass($res['statut']); ?>">
                                    <?php echo formatStatut($res['statut']); ?>
                                </span>
                                <?php if ($res['reste_a_payer'] > 0): ?>
                                    <br>
                                    <small class="text-danger"><?php echo number_format($res['reste_a_payer'], 0, ',', ' '); ?> F</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!-- Voir détails -->
                                    <button type="button" class="btn-action btn-view" title="Voir détails"
                                            onclick='showDetails(<?php echo json_encode($res, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    
                                    <!-- Paiement (si reste > 0) -->
                                    <?php if ($res['reste_a_payer'] > 0): ?>
                                        <button type="button" class="btn-action btn-payment" title="Effectuer un paiement"
                                                onclick='showPaymentModal(<?php echo json_encode($res, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                            <i class="bi bi-cash"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <!-- Modifier -->
                                    <a href="modifier_reservation.php?code=<?php echo urlencode($res['code_reservation']); ?>" 
                                       class="btn-action btn-edit" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    
                                    <!-- Imprimer facture -->
                                    <a href="facture.php?code=<?php echo urlencode($res['code_reservation']); ?>" 
                                       class="btn-action btn-print" title="Imprimer facture" target="_blank">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    
                                    <!-- Supprimer -->
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette réservation ?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="code_reservation" value="<?php echo htmlspecialchars($res['code_reservation']); ?>">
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
                    <i class="bi bi-calendar-x"></i>
                    <h3>Aucune réservation trouvée</h3>
                    <p class="text-muted">
                        <?php if (!empty($search) || $filtre_statut !== 'tous'): ?>
                            Aucune réservation ne correspond à vos critères.
                            <br>
                            <a href="?" class="btn btn-outline-primary mt-3">
                                Voir toutes les réservations
                            </a>
                        <?php else: ?>
                            Commencez par créer une nouvelle réservation.
                            <br>
                            <a href="NouvelleReservation.php" class="btn btn-success mt-3">
                                <i class="bi bi-plus-circle"></i> Nouvelle réservation
                            </a>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Détails Réservation -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-calendar-check me-2"></i>
                    Détails de la réservation
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalDetailsContent">
                <!-- Le contenu sera injecté par JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <a href="#" id="printFactureBtn" class="btn btn-primary" target="_blank">
                    <i class="bi bi-printer"></i> Imprimer facture
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Paiement -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-cash me-2"></i>
                    Effectuer un paiement
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="paymentForm">
                <input type="hidden" name="action" value="payer">
                <input type="hidden" name="code_reservation" id="payment_code_reservation">
                
                <div class="modal-body">
                    <div class="payment-info">
                        <div class="payment-info-item">
                            <span class="payment-info-label">Client :</span>
                            <span class="payment-info-value" id="payment_client_name"></span>
                        </div>
                        <div class="payment-info-item">
                            <span class="payment-info-label">Chambre :</span>
                            <span class="payment-info-value" id="payment_chambre_num"></span>
                        </div>
                        <div class="payment-info-item">
                            <span class="payment-info-label">Montant total :</span>
                            <span class="payment-info-value total" id="payment_montant_total"></span>
                        </div>
                        <div class="payment-info-item">
                            <span class="payment-info-label">Déjà payé :</span>
                            <span class="payment-info-value" id="payment_montant_paye"></span>
                        </div>
                        <div class="payment-info-item">
                            <span class="payment-info-label">Reste à payer :</span>
                            <span class="payment-info-value reste" id="payment_reste_a_payer"></span>
                        </div>
                    </div>
                    
                    <div class="payment-input-group">
                        <label for="montant_paiement">Montant du paiement (FCFA)</label>
                        <input type="number" class="payment-input" id="montant_paiement" name="montant_paiement" 
                               min="1" required placeholder="Saisissez le montant">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Confirmer le paiement
                    </button>
                </div>
            </form>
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

// Fonction pour afficher les détails
function showDetails(reservation) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    const content = document.getElementById('modalDetailsContent');
    
    const statutClass = {
        'réservé': 'badge-warning',
        'en cours': 'badge-info',
        'terminé': 'badge-success'
    }[reservation.statut] || 'badge-secondary';
    
    const statutText = {
        'réservé': 'Réservé',
        'en cours': 'En cours',
        'terminé': 'Terminé'
    }[reservation.statut] || reservation.statut;
    
    content.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="info-group">
                    <div class="info-label"><i class="bi bi-code-square"></i> Code réservation</div>
                    <div class="info-value">${reservation.code_reservation || '-'}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-group">
                    <div class="info-label"><i class="bi bi-tag"></i> Statut</div>
                    <div class="info-value"><span class="badge-reservation ${statutClass}">${statutText}</span></div>
                </div>
            </div>
        </div>
        
        <div class="info-group">
            <div class="info-label"><i class="bi bi-person"></i> Client</div>
            <div class="info-value">
                <strong>${reservation.nom_prenoms || 'N/A'}</strong><br>
                <small><i class="bi bi-telephone"></i> ${reservation.telephone || 'N/A'}</small>
            </div>
        </div>
        
        <div class="info-group">
            <div class="info-label"><i class="bi bi-door-open"></i> Chambre</div>
            <div class="info-value">
                Chambre ${reservation.numero_chambre || 'N/A'} - ${new Intl.NumberFormat('fr-FR').format(reservation.prix_nuit)} FCFA/nuit
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="info-group">
                    <div class="info-label"><i class="bi bi-calendar-plus"></i> Date d'entrée</div>
                    <div class="info-value">${new Date(reservation.date_entree).toLocaleDateString('fr-FR')}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-group">
                    <div class="info-label"><i class="bi bi-calendar-minus"></i> Date de sortie</div>
                    <div class="info-value">${new Date(reservation.date_sortie).toLocaleDateString('fr-FR')}</div>
                </div>
            </div>
        </div>
        
        <div class="info-group">
            <div class="info-label"><i class="bi bi-moon"></i> Nombre de nuits</div>
            <div class="info-value">${reservation.nombre_nuitees} nuit(s)</div>
        </div>
        
        <div class="row">
            <div class="col-md-4">
                <div class="info-group">
                    <div class="info-label">Montant total</div>
                    <div class="info-value montant-cell">${new Intl.NumberFormat('fr-FR').format(reservation.montant_total)} FCFA</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-group">
                    <div class="info-label">Réduction</div>
                    <div class="info-value">${new Intl.NumberFormat('fr-FR').format(reservation.reduction)} FCFA</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-group">
                    <div class="info-label">Montant payé</div>
                    <div class="info-value paye-cell">${new Intl.NumberFormat('fr-FR').format(reservation.montant_paye)} FCFA</div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="info-group">
                    <div class="info-label">Reste à payer</div>
                    <div class="info-value reste-cell">${new Intl.NumberFormat('fr-FR').format(reservation.reste_a_payer)} FCFA</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-group">
                    <div class="info-label">Canal de paiement</div>
                    <div class="info-value">${reservation.canal_paiement || '-'}</div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('printFactureBtn').href = `facture.php?code=${reservation.code_reservation}`;
    modal.show();
}

// Fonction pour afficher le modal de paiement
function showPaymentModal(reservation) {
    const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
    
    document.getElementById('payment_code_reservation').value = reservation.code_reservation;
    document.getElementById('payment_client_name').textContent = reservation.nom_prenoms || 'N/A';
    document.getElementById('payment_chambre_num').textContent = 'Ch. ' + (reservation.numero_chambre || 'N/A');
    document.getElementById('payment_montant_total').textContent = new Intl.NumberFormat('fr-FR').format(reservation.montant_total) + ' FCFA';
    document.getElementById('payment_montant_paye').textContent = new Intl.NumberFormat('fr-FR').format(reservation.montant_paye) + ' FCFA';
    document.getElementById('payment_reste_a_payer').textContent = new Intl.NumberFormat('fr-FR').format(reservation.reste_a_payer) + ' FCFA';
    
    // Définir le max du champ de paiement
    const montantInput = document.getElementById('montant_paiement');
    montantInput.max = reservation.reste_a_payer;
    montantInput.value = reservation.reste_a_payer;
    
    modal.show();
}

// Validation du formulaire de paiement
document.getElementById('paymentForm')?.addEventListener('submit', function(e) {
    const montant = parseFloat(document.getElementById('montant_paiement').value);
    const resteText = document.getElementById('payment_reste_a_payer').textContent;
    const reste = parseFloat(resteText.replace(/[^0-9]/g, ''));
    
    if (montant <= 0) {
        e.preventDefault();
        alert('Le montant doit être supérieur à 0');
    } else if (montant > reste) {
        e.preventDefault();
        alert('Le montant ne peut pas dépasser le reste à payer');
    }
});
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>