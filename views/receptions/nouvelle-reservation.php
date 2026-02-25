<?php
include "database/db.php";

$message = '';
$messageType = '';

// Récupérer la liste des clients SANS réservation active
$clients_stmt = $pdo->query("SELECT c.code_client, c.nom_prenoms, c.telephone 
                             FROM clients c 
                             LEFT JOIN reservations r ON c.code_client = r.code_client 
                             AND r.statut IN ('réservé', 'en cours')
                             WHERE r.code_client IS NULL
                             ORDER BY c.nom_prenoms ASC");
$clients = $clients_stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer la liste des chambres disponibles UNIQUEMENT
$chambres_stmt = $pdo->query("SELECT code_chambre, numero_chambre, prix_nuit 
                             FROM chambres 
                             WHERE etat_chambre = 'disponible' 
                             ORDER BY numero_chambre ASC");
$chambres = $chambres_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code_reservation = uniqid('RES-');
    $code_client = $_POST['code_client'] ?? '';
    $code_chambre = $_POST['code_chambre'] ?? '';
    $date_entree = $_POST['date_entree'] ?? '';
    $date_sortie = $_POST['date_sortie'] ?? '';
    $nombre_nuitees = $_POST['nombre_nuitees'] ?? 0;
    $montant_total = $_POST['montant_total'] ?? 0;
    $reduction = $_POST['reduction'] ?? 0;
    $montant_paye = $_POST['montant_paye'] ?? 0;
    $reste_a_payer = $_POST['reste_a_payer'] ?? 0;
    $statut = $_POST['statut'] ?? 'réservé';
    $canal_paiement = $_POST['canal_paiement'] ?? '';

    $errors = [];
    
    // Validations
    if (empty($code_client)) $errors[] = "Veuillez sélectionner un client";
    if (empty($code_chambre)) $errors[] = "Veuillez sélectionner une chambre";
    if (empty($date_entree)) $errors[] = "La date d'entrée est requise";
    if (empty($date_sortie)) $errors[] = "La date de sortie est requise";
    
    // Vérifier que la date de sortie est postérieure à la date d'entrée
    if (!empty($date_entree) && !empty($date_sortie) && strtotime($date_sortie) <= strtotime($date_entree)) {
        $errors[] = "La date de sortie doit être postérieure à la date d'entrée";
    }
    
    // Vérifier la disponibilité de la chambre pour les dates choisies
    if (!empty($code_chambre) && !empty($date_entree) && !empty($date_sortie)) {
        $check_sql = "SELECT COUNT(*) FROM reservations 
                      WHERE code_chambre = :code_chambre 
                      AND (
                          (date_entree BETWEEN :date_entree AND :date_sortie)
                          OR (date_sortie BETWEEN :date_entree AND :date_sortie)
                          OR (:date_entree BETWEEN date_entree AND date_sortie)
                          OR (:date_sortie BETWEEN date_entree AND date_sortie)
                      )
                      AND statut != 'terminé'";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':code_chambre', $code_chambre);
        $check_stmt->bindParam(':date_entree', $date_entree);
        $check_stmt->bindParam(':date_sortie', $date_sortie);
        $check_stmt->execute();
        $reservations_conflit = $check_stmt->fetchColumn();
        
        if ($reservations_conflit > 0) {
            $errors[] = "Cette chambre n'est pas disponible pour les dates sélectionnées";
        }
    }
    
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO reservations (
                        code_reservation, code_client, code_chambre, 
                        date_entree, date_sortie, nombre_nuitees, 
                        montant_total, reduction, montant_paye, 
                        reste_a_payer, statut, canal_paiement
                    ) VALUES (
                        :code_reservation, :code_client, :code_chambre,
                        :date_entree, :date_sortie, :nombre_nuitees,
                        :montant_total, :reduction, :montant_paye,
                        :reste_a_payer, :statut, :canal_paiement
                    )";
            
            $stmt = $pdo->prepare($sql);
            
            $stmt->bindParam(':code_reservation', $code_reservation, PDO::PARAM_STR);
            $stmt->bindParam(':code_client', $code_client, PDO::PARAM_STR);
            $stmt->bindParam(':code_chambre', $code_chambre, PDO::PARAM_STR);
            $stmt->bindParam(':date_entree', $date_entree, PDO::PARAM_STR);
            $stmt->bindParam(':date_sortie', $date_sortie, PDO::PARAM_STR);
            $stmt->bindParam(':nombre_nuitees', $nombre_nuitees, PDO::PARAM_STR);
            $stmt->bindParam(':montant_total', $montant_total, PDO::PARAM_STR);
            $stmt->bindParam(':reduction', $reduction, PDO::PARAM_STR);
            $stmt->bindParam(':montant_paye', $montant_paye, PDO::PARAM_STR);
            $stmt->bindParam(':reste_a_payer', $reste_a_payer, PDO::PARAM_STR);
            $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
            $stmt->bindParam(':canal_paiement', $canal_paiement, PDO::PARAM_STR);
            
            $stmt->execute();
            
            // Mettre à jour l'état de la chambre
            $update_chambre = "UPDATE chambres SET etat_chambre = 'reservee' WHERE code_chambre = :code_chambre";
            $update_stmt = $pdo->prepare($update_chambre);
            $update_stmt->bindParam(':code_chambre', $code_chambre);
            $update_stmt->execute();
            
            $message = "Réservation créée avec succès !";
            $messageType = "success";
            $_POST = [];
            
        } catch(PDOException $e) {
            $message = "Erreur : " . $e->getMessage();
            $messageType = "danger";
        }
    } else {
        $message = implode("<br>", $errors);
        $messageType = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle réservation - HT-MINISTRE</title>
    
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

        /* Form Container - Réduit */
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            padding: 20px;
            max-width: 700px;
            margin: 0 auto;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-title {
            color: var(--black);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 20px;
            text-align: center;
            position: relative;
            padding-bottom: 10px;
        }

        .form-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, var(--black), var(--gray-600));
            border-radius: 2px;
        }

        .form-group { margin-bottom: 15px; }

        .form-label {
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 5px;
            display: block;
            font-size: 0.9rem;
        }

        .form-control, .form-select {
            border: 2px solid var(--gray-200);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: var(--white);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--black);
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
            outline: none;
        }

        .form-control.is-invalid, .form-select.is-invalid { border-color: var(--danger-color); }

        .invalid-feedback {
            color: var(--danger-color);
            font-size: 0.8rem;
            margin-top: 3px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--white);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 1rem;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .alert {
            border-radius: 8px;
            padding: 10px 15px;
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

        /* Row et colonnes - Plus compact */
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: -5px;
        }

        .col-md-4, .col-md-6 {
            padding: 5px;
        }

        .col-md-4 { flex: 0 0 33.333%; }
        .col-md-6 { flex: 0 0 50%; }

        @media (max-width: 768px) {
            .col-md-4, .col-md-6 { flex: 0 0 100%; }
        }

        /* Info box - Plus compact */
        .info-box {
            background: var(--gray-100);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 15px;
            border-left: 3px solid var(--info-color);
        }

        .info-box-title {
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        .info-box-title i {
            color: var(--info-color);
            font-size: 1rem;
        }

        .badge-info {
            background: var(--info-color);
            color: white;
            padding: 3px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
        }

        /* Loading */
        .loading {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: var(--white);
            animation: spin 1s ease-in-out infinite;
            margin-right: 8px;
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
            .form-container { margin: 10px; padding: 15px; }
            .form-title { font-size: 1.3rem; }
        }

        /* Texte d'aide */
        .help-text {
            font-size: 0.8rem;
            color: var(--gray-500);
            margin-top: 3px;
        }
    </style>
</head>
<body>

<!-- Inclusion du fichier navbar et sidebar -->
<?php include 'config/dashboard.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <div class="form-container">
        <h1 class="form-title">
            <i class="bi bi-calendar-check me-2"></i>
            Nouvelle réservation
        </h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php 
                    echo $messageType === 'success' ? 'check-circle-fill' : 
                        ($messageType === 'warning' ? 'exclamation-triangle-fill' : 'exclamation-triangle-fill'); 
                ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="reservationForm" novalidate>
            
            <!-- Sélection du client -->
            <div class="info-box">
                <div class="info-box-title">
                    <i class="bi bi-person"></i>
                    <span>Client</span>
                </div>
                <div class="form-group">
                    <select class="form-select" id="code_client" name="code_client" required>
                        <option value="">Sélectionnez un client</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?php echo htmlspecialchars($client['code_client']); ?>" 
                                <?php echo (isset($_POST['code_client']) && $_POST['code_client'] == $client['code_client']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($client['nom_prenoms'] . ' - ' . $client['telephone']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"></div>
                    <?php if (empty($clients)): ?>
                        <small class="help-text">Aucun client disponible sans réservation</small>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Sélection de la chambre -->
            <div class="info-box">
                <div class="info-box-title">
                    <i class="bi bi-door-open"></i>
                    <span>Chambre</span>
                </div>
                <div class="form-group">
                    <select class="form-select" id="code_chambre" name="code_chambre" required onchange="updatePrixChambre()">
                        <option value="">Sélectionnez une chambre</option>
                        <?php foreach ($chambres as $chambre): ?>
                            <option value="<?php echo htmlspecialchars($chambre['code_chambre']); ?>" 
                                    data-prix="<?php echo $chambre['prix_nuit']; ?>"
                                    <?php echo (isset($_POST['code_chambre']) && $_POST['code_chambre'] == $chambre['code_chambre']) ? 'selected' : ''; ?>>
                                Chambre <?php echo htmlspecialchars($chambre['numero_chambre']); ?> - 
                                <?php echo number_format($chambre['prix_nuit'], 0, ',', ' '); ?> FCFA
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"></div>
                    <?php if (empty($chambres)): ?>
                        <small class="help-text">Aucune chambre disponible</small>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Dates du séjour -->
            <div class="info-box">
                <div class="info-box-title">
                    <i class="bi bi-calendar"></i>
                    <span>Dates</span>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="date_entree" class="form-label">Entrée</label>
                            <input type="date" class="form-control" id="date_entree" name="date_entree" 
                                   value="<?php echo isset($_POST['date_entree']) ? htmlspecialchars($_POST['date_entree']) : ''; ?>" 
                                   required onchange="calculerMontant()">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="date_sortie" class="form-label">Sortie</label>
                            <input type="date" class="form-control" id="date_sortie" name="date_sortie" 
                                   value="<?php echo isset($_POST['date_sortie']) ? htmlspecialchars($_POST['date_sortie']) : ''; ?>" 
                                   required onchange="calculerMontant()">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="nombre_nuitees" class="form-label">Nuits</label>
                            <input type="number" class="form-control bg-light" id="nombre_nuitees" name="nombre_nuitees" 
                                   value="<?php echo isset($_POST['nombre_nuitees']) ? htmlspecialchars($_POST['nombre_nuitees']) : 0; ?>" 
                                   readonly>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Informations financières compactes -->
            <div class="info-box">
                <div class="info-box-title">
                    <i class="bi bi-cash"></i>
                    <span>Paiement</span>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="montant_total" class="form-label">Total (FCFA)</label>
                            <input type="number" class="form-control bg-light" id="montant_total" name="montant_total" 
                                   value="<?php echo isset($_POST['montant_total']) ? htmlspecialchars($_POST['montant_total']) : 0; ?>" 
                                   readonly>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="reduction" class="form-label">Réduction</label>
                            <input type="number" class="form-control" id="reduction" name="reduction" 
                                   value="<?php echo isset($_POST['reduction']) ? htmlspecialchars($_POST['reduction']) : 0; ?>" 
                                   min="0" onchange="calculerResteAPayer()">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="montant_paye" class="form-label">Payé</label>
                            <input type="number" class="form-control" id="montant_paye" name="montant_paye" 
                                   value="<?php echo isset($_POST['montant_paye']) ? htmlspecialchars($_POST['montant_paye']) : 0; ?>" 
                                   min="0" onchange="calculerResteAPayer()">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="reste_a_payer" class="form-label">Reste</label>
                            <input type="number" class="form-control bg-light" id="reste_a_payer" name="reste_a_payer" 
                                   value="<?php echo isset($_POST['reste_a_payer']) ? htmlspecialchars($_POST['reste_a_payer']) : 0; ?>" 
                                   readonly>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="statut" class="form-label">Statut</label>
                            <select class="form-select" id="statut" name="statut" required>
                                <option value="réservé" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'réservé') ? 'selected' : ''; ?>>Réservé</option>
                                <option value="en cours" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'en cours') ? 'selected' : ''; ?>>En cours</option>
                                <option value="terminé" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'terminé') ? 'selected' : ''; ?>>Terminé</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="canal_paiement" class="form-label">Canal</label>
                            <select class="form-select" id="canal_paiement" name="canal_paiement" required>
                                <option value="">Sélectionner</option>
                                <option value="espèces" <?php echo (isset($_POST['canal_paiement']) && $_POST['canal_paiement'] == 'espèces') ? 'selected' : ''; ?>>Espèces</option>
                                <option value="carte bancaire" <?php echo (isset($_POST['canal_paiement']) && $_POST['canal_paiement'] == 'carte bancaire') ? 'selected' : ''; ?>>Carte</option>
                                <option value="virement" <?php echo (isset($_POST['canal_paiement']) && $_POST['canal_paiement'] == 'virement') ? 'selected' : ''; ?>>Virement</option>
                                <option value="mobile money" <?php echo (isset($_POST['canal_paiement']) && $_POST['canal_paiement'] == 'mobile money') ? 'selected' : ''; ?>>Mobile Money</option>
                                <option value="chèque" <?php echo (isset($_POST['canal_paiement']) && $_POST['canal_paiement'] == 'chèque') ? 'selected' : ''; ?>>Chèque</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn-submit" id="submitBtn">
                <span id="submitText"><i class="bi bi-check-circle"></i> Créer la réservation</span>
                <span id="submitSpinner" class="loading" style="display: none;"></span>
            </button>
        </form>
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
    
    // Initialisation des valeurs par défaut
    const today = new Date().toISOString().split('T')[0];
    const dateEntree = document.getElementById('date_entree');
    const dateSortie = document.getElementById('date_sortie');
    
    if (!dateEntree.value) {
        dateEntree.value = today;
    }
    
    if (!dateSortie.value) {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        dateSortie.value = tomorrow.toISOString().split('T')[0];
    }
    
    calculerMontant();
});

// Fonction pour mettre à jour le prix de la chambre
function updatePrixChambre() {
    calculerMontant();
}

// Fonction pour calculer le montant total
function calculerMontant() {
    const dateEntree = document.getElementById('date_entree').value;
    const dateSortie = document.getElementById('date_sortie').value;
    const codeChambre = document.getElementById('code_chambre');
    const selectedOption = codeChambre.options[codeChambre.selectedIndex];
    
    if (dateEntree && dateSortie && selectedOption && selectedOption.value) {
        const prixNuit = parseFloat(selectedOption.getAttribute('data-prix')) || 0;
        
        // Calculer le nombre de nuits
        const start = new Date(dateEntree);
        const end = new Date(dateSortie);
        const diffTime = Math.abs(end - start);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffDays > 0) {
            document.getElementById('nombre_nuitees').value = diffDays;
            
            // Calculer le montant total
            const montantTotal = diffDays * prixNuit;
            document.getElementById('montant_total').value = montantTotal;
            
            calculerResteAPayer();
        }
    }
}

// Fonction pour calculer le reste à payer
function calculerResteAPayer() {
    const montantTotal = parseFloat(document.getElementById('montant_total').value) || 0;
    const reduction = parseFloat(document.getElementById('reduction').value) || 0;
    const montantPaye = parseFloat(document.getElementById('montant_paye').value) || 0;
    
    const resteAPayer = montantTotal - reduction - montantPaye;
    document.getElementById('reste_a_payer').value = Math.max(0, resteAPayer);
}

// Validation du formulaire
document.getElementById('reservationForm').addEventListener('submit', function(e) {
    let isValid = true;
    
    const codeClient = document.getElementById('code_client').value;
    const codeChambre = document.getElementById('code_chambre').value;
    const dateEntree = document.getElementById('date_entree').value;
    const dateSortie = document.getElementById('date_sortie').value;
    const canalPaiement = document.getElementById('canal_paiement').value;
    
    // Réinitialiser les erreurs
    document.querySelectorAll('.form-control, .form-select').forEach(field => {
        field.classList.remove('is-invalid');
    });
    document.querySelectorAll('.invalid-feedback').forEach(feedback => {
        feedback.textContent = '';
    });
    
    if (!codeClient) {
        isValid = false;
        document.getElementById('code_client').classList.add('is-invalid');
        document.getElementById('code_client').nextElementSibling.textContent = 'Veuillez sélectionner un client';
    }
    
    if (!codeChambre) {
        isValid = false;
        document.getElementById('code_chambre').classList.add('is-invalid');
        document.getElementById('code_chambre').nextElementSibling.textContent = 'Veuillez sélectionner une chambre';
    }
    
    if (!dateEntree) {
        isValid = false;
        document.getElementById('date_entree').classList.add('is-invalid');
        document.getElementById('date_entree').nextElementSibling.textContent = 'La date d\'entrée est requise';
    }
    
    if (!dateSortie) {
        isValid = false;
        document.getElementById('date_sortie').classList.add('is-invalid');
        document.getElementById('date_sortie').nextElementSibling.textContent = 'La date de sortie est requise';
    }
    
    if (dateEntree && dateSortie && new Date(dateSortie) <= new Date(dateEntree)) {
        isValid = false;
        document.getElementById('date_sortie').classList.add('is-invalid');
        document.getElementById('date_sortie').nextElementSibling.textContent = 'La date de sortie doit être postérieure';
    }
    
    if (!canalPaiement) {
        isValid = false;
        document.getElementById('canal_paiement').classList.add('is-invalid');
        document.getElementById('canal_paiement').nextElementSibling.textContent = 'Veuillez sélectionner un canal';
    }
    
    if (!isValid) {
        e.preventDefault();
    }
});

// Réinitialiser les erreurs lors de la saisie
document.querySelectorAll('.form-control, .form-select').forEach(field => {
    field.addEventListener('input', function() {
        this.classList.remove('is-invalid');
        const feedback = this.nextElementSibling;
        if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.textContent = '';
        }
    });
    
    field.addEventListener('change', function() {
        this.classList.remove('is-invalid');
        const feedback = this.nextElementSibling;
        if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.textContent = '';
        }
    });
});
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>