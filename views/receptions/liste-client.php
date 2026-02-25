<?php
include "database/db.php";

// Initialisation des variables
$search = '';
$message = '';
$messageType = '';

// Traitement du formulaire de recherche (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'rechercher') {
        $search = $_POST['search'] ?? '';
    }
}

// Traitement de la suppression (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    try {
        $code_client = $_POST['code_client'] ?? '';
        if (!empty($code_client)) {
            // Vérifier si le client a des réservations avant de supprimer
            $check_sql = "SELECT COUNT(*) FROM reservations WHERE code_client = :code_client";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->bindParam(':code_client', $code_client);
            $check_stmt->execute();
            $reservations_count = $check_stmt->fetchColumn();
            
            if ($reservations_count > 0) {
                $message = "Impossible de supprimer ce client car il a des réservations en cours !";
                $messageType = "warning";
            } else {
                $delete_sql = "DELETE FROM clients WHERE code_client = :code_client";
                $delete_stmt = $pdo->prepare($delete_sql);
                $delete_stmt->bindParam(':code_client', $code_client);
                $delete_stmt->execute();
                
                $message = "Client supprimé avec succès !";
                $messageType = "success";
            }
        }
    } catch(PDOException $e) {
        $message = "Erreur lors de la suppression : " . $e->getMessage();
        $messageType = "danger";
    }
}

// Traitement de la modification (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier') {
    try {
        $code_client = $_POST['code_client'] ?? '';
        $nom_prenoms = $_POST['nom_prenoms'] ?? '';
        $telephone = $_POST['telephone'] ?? '';
        $email = $_POST['email'] ?? '';
        $adresse = $_POST['adresse'] ?? '';
        $type_piece = $_POST['type_piece'] ?? '';
        $numero_piece = $_POST['numero_piece'] ?? '';
        
        $errors = [];
        
        if (empty($nom_prenoms)) $errors[] = "Le nom et prénoms sont requis";
        if (empty($telephone)) $errors[] = "Le numéro de téléphone est requis";
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "L'email n'est pas valide";
        
        if (!empty($type_piece) && empty($numero_piece)) {
            $errors[] = "Le numéro de pièce est requis lorsque le type de pièce est renseigné";
        }
        if (empty($type_piece) && !empty($numero_piece)) {
            $errors[] = "Le type de pièce est requis lorsque le numéro de pièce est renseigné";
        }
        
        if (empty($errors)) {
            // Vérifier si le téléphone existe déjà pour un autre client
            $check_sql = "SELECT COUNT(*) FROM clients WHERE telephone = :telephone AND code_client != :code_client";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->bindParam(':telephone', $telephone);
            $check_stmt->bindParam(':code_client', $code_client);
            $check_stmt->execute();
            $telephone_exists = $check_stmt->fetchColumn();
            
            if ($telephone_exists > 0) {
                $message = "Ce numéro de téléphone est déjà utilisé par un autre client !";
                $messageType = "danger";
            } else {
                // Vérifier si l'email existe déjà pour un autre client (si fourni)
                if (!empty($email)) {
                    $check_email_sql = "SELECT COUNT(*) FROM clients WHERE email = :email AND email != '' AND code_client != :code_client";
                    $check_email_stmt = $pdo->prepare($check_email_sql);
                    $check_email_stmt->bindParam(':email', $email);
                    $check_email_stmt->bindParam(':code_client', $code_client);
                    $check_email_stmt->execute();
                    $email_exists = $check_email_stmt->fetchColumn();
                    
                    if ($email_exists > 0) {
                        $message = "Cet email est déjà utilisé par un autre client !";
                        $messageType = "danger";
                    }
                }
                
                if (empty($message)) {
                    $update_sql = "UPDATE clients SET 
                                  nom_prenoms = :nom_prenoms,
                                  telephone = :telephone,
                                  email = :email,
                                  adresse = :adresse,
                                  type_piece = :type_piece,
                                  numero_piece = :numero_piece
                                  WHERE code_client = :code_client";
                    
                    $update_stmt = $pdo->prepare($update_sql);
                    $update_stmt->bindParam(':nom_prenoms', $nom_prenoms);
                    $update_stmt->bindParam(':telephone', $telephone);
                    $update_stmt->bindParam(':email', $email);
                    $update_stmt->bindParam(':adresse', $adresse);
                    $update_stmt->bindParam(':type_piece', $type_piece);
                    $update_stmt->bindParam(':numero_piece', $numero_piece);
                    $update_stmt->bindParam(':code_client', $code_client);
                    $update_stmt->execute();
                    
                    $message = "Client modifié avec succès !";
                    $messageType = "success";
                }
            }
        } else {
            $message = implode("<br>", $errors);
            $messageType = "danger";
        }
    } catch(PDOException $e) {
        $message = "Erreur lors de la modification : " . $e->getMessage();
        $messageType = "danger";
    }
}

// Récupérer la recherche
$search = $_POST['search'] ?? '';

// Construire la requête avec filtres
$sql = "SELECT * FROM clients WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (nom_prenoms LIKE :search OR telephone LIKE :search OR email LIKE :search OR code_client LIKE :search OR numero_piece LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY date_creation DESC, nom_prenoms ASC";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fonction pour formater le type de pièce
function formatTypePiece($type_piece) {
    switch($type_piece) {
        case 'CNI': return 'CNI';
        case 'PASSEPORT': return 'Passeport';
        case 'PERMIS': return 'Permis';
        case 'AUTRE': return 'Autre';
        default: return '-';
    }
}

// Fonction pour tronquer le texte
function truncateText($text, $length = 30) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des clients - HT-MINISTRE</title>
    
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
            max-width: 400px;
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

        /* Badges */
        .badge-email {
            background: rgba(23, 162, 184, 0.15);
            color: var(--info-color);
            border: 1px solid var(--info-color);
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .badge-piece {
            background: rgba(40, 167, 69, 0.15);
            color: var(--success-color);
            border: 1px solid var(--success-color);
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 3px;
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

        /* Contact Info */
        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .contact-item i {
            font-size: 1rem;
            color: var(--gray-500);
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

        .alert-warning {
            background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%);
            color: #856404;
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

        /* Code client */
        .code-client {
            font-family: monospace;
            font-weight: 600;
            color: var(--gray-700);
        }

        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 20px;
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

        .info-group {
            margin-bottom: 20px;
            padding: 15px;
            background: var(--gray-100);
            border-radius: 10px;
            border-left: 4px solid var(--info-color);
        }

        .info-label {
            font-size: 0.9rem;
            color: var(--gray-600);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-label i {
            color: var(--info-color);
            font-size: 1.1rem;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--gray-900);
            margin-left: 28px;
        }

        .info-value small {
            font-size: 0.9rem;
            color: var(--gray-500);
            font-weight: normal;
        }

        .badge-info-custom {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .badge-info-custom.success {
            background: rgba(40, 167, 69, 0.15);
            color: var(--success-color);
            border: 1px solid var(--success-color);
        }

        .badge-info-custom.warning {
            background: rgba(255, 193, 7, 0.15);
            color: #856404;
            border: 1px solid var(--warning-color);
        }

        /* Form styles dans modal */
        .form-group {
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
            padding: 10px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--info-color);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.1);
            outline: none;
        }

        .optional-section {
            border: 2px dashed var(--gray-300);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: var(--gray-100);
        }

        .optional-section-title {
            color: var(--gray-600);
            font-size: 1rem;
            font-weight: 500;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        <h1 class="page-title">Liste des clients</h1>
        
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
        
        <!-- Formulaire de recherche -->
        <form method="POST" id="searchForm">
            <input type="hidden" name="action" value="rechercher">
            
            <!-- Barre de recherche -->
            <div class="search-bar d-flex justify-content-between align-items-center">
                <div class="d-flex gap-2 w-100">
                    <input type="text" name="search" class="search-input" placeholder="Rechercher par nom, téléphone, email, code..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-dark rounded-pill px-4">
                        <i class="bi bi-search"></i> Rechercher
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="?" class="btn btn-outline-secondary rounded-pill px-4">
                            <i class="bi bi-x-circle"></i> Effacer
                        </a>
                    <?php endif; ?>
                </div>
                <a href="NouveauClient.php" class="btn btn-success rounded-pill px-4 ms-3">
                    <i class="bi bi-plus-circle"></i> Nouveau client
                </a>
            </div>
        </form>
        
        <!-- Tableau des clients -->
        <div class="table-container">
            <?php if (count($clients) > 0): ?>
                <table class="table" id="clientsTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable(0)" style="cursor: pointer">Code <i class="bi bi-arrow-down-up"></i></th>
                            <th onclick="sortTable(1)" style="cursor: pointer">Nom & Prénoms <i class="bi bi-arrow-down-up"></i></th>
                            <th>Contact</th>
                            <th onclick="sortTable(3)" style="cursor: pointer">Pièce d'identité <i class="bi bi-arrow-down-up"></i></th>
                            <th>Date création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php foreach ($clients as $client): ?>
                        <tr>
                            <td>
                                <span class="code-client"><?php echo htmlspecialchars($client['code_client']); ?></span>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($client['nom_prenoms']); ?></strong>
                                <?php if (!empty($client['adresse'])): ?>
                                    <br>
                                    <small class="text-muted">
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars(truncateText($client['adresse'], 20)); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="contact-info">
                                    <div class="contact-item">
                                        <i class="bi bi-telephone"></i>
                                        <?php echo htmlspecialchars($client['telephone']); ?>
                                    </div>
                                    <?php if (!empty($client['email'])): ?>
                                        <div class="contact-item">
                                            <i class="bi bi-envelope"></i>
                                            <?php echo htmlspecialchars(truncateText($client['email'], 20)); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge-email">
                                            <i class="bi bi-envelope-slash"></i> Pas d'email
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($client['type_piece']) && !empty($client['numero_piece'])): ?>
                                    <span class="badge-piece">
                                        <i class="bi bi-check-circle"></i>
                                        <?php echo formatTypePiece($client['type_piece']); ?>
                                    </span>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($client['numero_piece']); ?></small>
                                <?php else: ?>
                                    <span class="badge-email">
                                        <i class="bi bi-dash-circle"></i> Non renseignée
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php 
                                    if (!empty($client['date_creation'])) {
                                        echo date('d/m/Y', strtotime($client['date_creation']));
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </small>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!-- Bouton pour voir (Modal) -->
                                    <button type="button" class="btn-action btn-view" title="Voir détails"
                                            onclick='showDetails(<?php echo json_encode($client, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    
                                    <!-- Bouton pour modifier (Modal) -->
                                    <button type="button" class="btn-action btn-edit" title="Modifier"
                                            onclick='showEditModal(<?php echo json_encode($client, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    
                                    <!-- Formulaire pour supprimer -->
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce client ? Cette action est irréversible.')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="code_client" value="<?php echo htmlspecialchars($client['code_client']); ?>">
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
                    <i class="bi bi-people"></i>
                    <h3>Aucun client trouvé</h3>
                    <p class="text-muted">
                        <?php if (!empty($search)): ?>
                            Aucun client ne correspond à votre recherche.
                            <br>
                            <a href="?" class="btn btn-outline-primary mt-3">
                                Voir tous les clients
                            </a>
                        <?php else: ?>
                            Commencez par ajouter un nouveau client.
                            <br>
                            <a href="NouveauClient.php" class="btn btn-success mt-3">
                                <i class="bi bi-plus-circle"></i> Ajouter un client
                            </a>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Détails Client -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailsModalLabel">
                    <i class="bi bi-person-badge me-2"></i>
                    Détails du client
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-group">
                            <div class="info-label">
                                <i class="bi bi-code-square"></i>
                                Code client
                            </div>
                            <div class="info-value" id="detail_code_client">-</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-group">
                            <div class="info-label">
                                <i class="bi bi-calendar"></i>
                                Date de création
                            </div>
                            <div class="info-value" id="detail_date_creation">-</div>
                        </div>
                    </div>
                </div>
                
                <div class="info-group">
                    <div class="info-label">
                        <i class="bi bi-person"></i>
                        Nom et prénoms
                    </div>
                    <div class="info-value" id="detail_nom_prenoms">-</div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-group">
                            <div class="info-label">
                                <i class="bi bi-telephone"></i>
                                Téléphone
                            </div>
                            <div class="info-value" id="detail_telephone">-</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-group">
                            <div class="info-label">
                                <i class="bi bi-envelope"></i>
                                Email
                            </div>
                            <div class="info-value" id="detail_email">-</div>
                        </div>
                    </div>
                </div>
                
                <div class="info-group">
                    <div class="info-label">
                        <i class="bi bi-geo-alt"></i>
                        Adresse
                    </div>
                    <div class="info-value" id="detail_adresse">-</div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-group">
                            <div class="info-label">
                                <i class="bi bi-card-text"></i>
                                Type de pièce
                            </div>
                            <div class="info-value" id="detail_type_piece">-</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-group">
                            <div class="info-label">
                                <i class="bi bi-hash"></i>
                                Numéro de pièce
                            </div>
                            <div class="info-value" id="detail_numero_piece">-</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Modification Client -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">
                    <i class="bi bi-pencil-square me-2"></i>
                    Modifier le client
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="code_client" id="edit_code_client">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_nom_prenoms" class="form-label">
                            <i class="bi bi-person me-2"></i>Nom et Prénoms <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="edit_nom_prenoms" name="nom_prenoms" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_telephone" class="form-label">
                                    <i class="bi bi-telephone me-2"></i>Téléphone <span class="text-danger">*</span>
                                </label>
                                <input type="tel" class="form-control" id="edit_telephone" name="telephone" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_email" class="form-label">
                                    <i class="bi bi-envelope me-2"></i>Email
                                </label>
                                <input type="email" class="form-control" id="edit_email" name="email">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_adresse" class="form-label">
                            <i class="bi bi-geo-alt me-2"></i>Adresse
                        </label>
                        <textarea class="form-control" id="edit_adresse" name="adresse" rows="2"></textarea>
                    </div>
                    
                    <div class="optional-section">
                        <div class="optional-section-title">
                            <i class="bi bi-card-text"></i>
                            <span>Pièce d'identité (optionnel)</span>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_type_piece" class="form-label">Type de pièce</label>
                                    <select class="form-select" id="edit_type_piece" name="type_piece">
                                        <option value="">Sélectionnez un type</option>
                                        <option value="CNI">Carte Nationale d'Identité</option>
                                        <option value="PASSEPORT">Passeport</option>
                                        <option value="PERMIS">Permis de conduire</option>
                                        <option value="AUTRE">Autre</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_numero_piece" class="form-label">Numéro de pièce</label>
                                    <input type="text" class="form-control" id="edit_numero_piece" name="numero_piece">
                                </div>
                            </div>
                        </div>
                        <small class="text-muted">Les deux champs doivent être renseignés ensemble ou laissés vides</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;">
                        <i class="bi bi-check-circle me-2"></i>Enregistrer les modifications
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
    
    // Initialisation des modals Bootstrap
    const detailsModal = new bootstrap.Modal(document.getElementById('detailsModal'));
    const editModal = new bootstrap.Modal(document.getElementById('editModal'));
    
    // Rendre les fonctions disponibles globalement
    window.showDetails = function(client) {
        document.getElementById('detail_code_client').textContent = client.code_client || '-';
        document.getElementById('detail_nom_prenoms').textContent = client.nom_prenoms || '-';
        document.getElementById('detail_telephone').textContent = client.telephone || '-';
        document.getElementById('detail_email').textContent = client.email || 'Non renseigné';
        document.getElementById('detail_adresse').textContent = client.adresse || 'Non renseignée';
        document.getElementById('detail_type_piece').textContent = client.type_piece ? formatTypePiece(client.type_piece) : 'Non renseigné';
        document.getElementById('detail_numero_piece').textContent = client.numero_piece || 'Non renseigné';
        
        if (client.date_creation) {
            const date = new Date(client.date_creation);
            document.getElementById('detail_date_creation').textContent = date.toLocaleDateString('fr-FR');
        } else {
            document.getElementById('detail_date_creation').textContent = '-';
        }
        
        detailsModal.show();
    };
    
    window.showEditModal = function(client) {
        document.getElementById('edit_code_client').value = client.code_client || '';
        document.getElementById('edit_nom_prenoms').value = client.nom_prenoms || '';
        document.getElementById('edit_telephone').value = client.telephone || '';
        document.getElementById('edit_email').value = client.email || '';
        document.getElementById('edit_adresse').value = client.adresse || '';
        document.getElementById('edit_type_piece').value = client.type_piece || '';
        document.getElementById('edit_numero_piece').value = client.numero_piece || '';
        
        editModal.show();
    };
    
    function formatTypePiece(type) {
        const types = {
            'CNI': 'CNI',
            'PASSEPORT': 'Passeport',
            'PERMIS': 'Permis',
            'AUTRE': 'Autre'
        };
        return types[type] || type;
    }
    
    // Validation du formulaire de modification
    const editForm = document.getElementById('editForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            const nom = document.getElementById('edit_nom_prenoms').value.trim();
            const telephone = document.getElementById('edit_telephone').value.trim();
            const email = document.getElementById('edit_email').value.trim();
            const typePiece = document.getElementById('edit_type_piece').value;
            const numeroPiece = document.getElementById('edit_numero_piece').value.trim();
            
            let isValid = true;
            let errorMessage = '';
            
            if (!nom) {
                isValid = false;
                errorMessage = 'Le nom et prénoms sont requis';
            } else if (!telephone) {
                isValid = false;
                errorMessage = 'Le numéro de téléphone est requis';
            } else if (email && !isValidEmail(email)) {
                isValid = false;
                errorMessage = 'L\'email n\'est pas valide';
            } else if (typePiece && !numeroPiece) {
                isValid = false;
                errorMessage = 'Le numéro de pièce est requis';
            } else if (!typePiece && numeroPiece) {
                isValid = false;
                errorMessage = 'Le type de pièce est requis';
            }
            
            if (!isValid) {
                e.preventDefault();
                alert(errorMessage);
            }
        });
    }
    
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
});

// Fonction de tri du tableau
function sortTable(colIndex) {
    const table = document.getElementById('clientsTable');
    const tbody = document.getElementById('tableBody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        let aVal = a.cells[colIndex].textContent.trim();
        let bVal = b.cells[colIndex].textContent.trim();
        
        return aVal.localeCompare(bVal);
    });
    
    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));
}
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>