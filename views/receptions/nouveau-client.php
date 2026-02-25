<?php
include "database/db.php";

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code_client = uniqid('CLI-');
    $nom_prenoms = $_POST['nom_prenoms'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    $email = $_POST['email'] ?? '';
    $adresse = $_POST['adresse'] ?? '';
    $type_piece = $_POST['type_piece'] ?? '';
    $numero_piece = $_POST['numero_piece'] ?? '';

    $errors = [];
    
    // Validations
    if (empty($nom_prenoms)) $errors[] = "Le nom et prénoms sont requis";
    if (empty($telephone)) $errors[] = "Le numéro de téléphone est requis";
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "L'email n'est pas valide";
    
    // Validation du couple type_piece/numero_piece (si l'un est renseigné, l'autre doit l'être aussi)
    if (!empty($type_piece) && empty($numero_piece)) {
        $errors[] = "Le numéro de pièce est requis lorsque le type de pièce est renseigné";
    }
    if (empty($type_piece) && !empty($numero_piece)) {
        $errors[] = "Le type de pièce est requis lorsque le numéro de pièce est renseigné";
    }

    if (empty($errors)) {
        try {
            // Vérifier si le téléphone existe déjà
            $req = $pdo->prepare("SELECT telephone FROM clients WHERE telephone = :telephone");
            $req->bindParam(":telephone", $telephone);
            $req->execute();
            $existingClient = $req->fetch();
            
            if (empty($existingClient)) {
                // Vérifier si l'email existe déjà (si fourni)
                if (!empty($email)) {
                    $reqEmail = $pdo->prepare("SELECT email FROM clients WHERE email = :email");
                    $reqEmail->bindParam(":email", $email);
                    $reqEmail->execute();
                    $existingEmail = $reqEmail->fetch();
                    
                    if (!empty($existingEmail)) {
                        $message = "Cet email est déjà utilisé par un autre client !";
                        $messageType = "danger";
                    }
                }
                
                if (empty($message)) {
                    // Insertion du client
                    $sql = "INSERT INTO clients (code_client, nom_prenoms, telephone, email, adresse, type_piece, numero_piece) 
                            VALUES (:code_client, :nom_prenoms, :telephone, :email, :adresse, :type_piece, :numero_piece)";
                    $stmt = $pdo->prepare($sql);
                    
                    $stmt->bindParam(':code_client', $code_client, PDO::PARAM_STR);
                    $stmt->bindParam(':nom_prenoms', $nom_prenoms, PDO::PARAM_STR);
                    $stmt->bindParam(':telephone', $telephone, PDO::PARAM_STR);
                    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $stmt->bindParam(':adresse', $adresse, PDO::PARAM_STR);
                    $stmt->bindParam(':type_piece', $type_piece, PDO::PARAM_STR);
                    $stmt->bindParam(':numero_piece', $numero_piece, PDO::PARAM_STR);
                    
                    $stmt->execute();
                    
                    $message = "Client créé avec succès !";
                    $messageType = "success";
                    $_POST = [];
                }
            } else {
                $message = "Ce numéro de téléphone est déjà enregistré !";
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un client - HT-MINISTRE</title>
    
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
            max-width: 800px;
            margin: 0 auto;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-title {
            color: var(--black);
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 30px;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }

        .form-title::after {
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

        .form-group { margin-bottom: 25px; }

        .form-label {
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 8px;
            display: block;
        }

        .form-control, .form-select {
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 1rem;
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
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--white);
            border: none;
            border-radius: 10px;
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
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

        /* Section optionnelle */
        .optional-section {
            border: 2px dashed var(--gray-300);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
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

        .optional-section-title i {
            color: var(--warning-color);
            font-size: 1.2rem;
        }

        /* Info text */
        .info-text {
            color: var(--gray-500);
            font-size: 0.9rem;
            margin-top: 5px;
            font-style: italic;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            .form-container { margin: 10px; padding: 20px; }
            .form-title { font-size: 1.5rem; }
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

        /* Changement de couleur au survol - TEXTE BLANC */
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

        /* Changement de couleur au survol en mode rétracté - TEXTE BLANC */
        .sidebar.collapsed .has-submenu:hover .submenu li a:hover {
            color: var(--white) !important;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sidebar-menu a { user-select: none; }

        /* Row et colonnes pour les champs optionnels */
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: -10px;
        }

        .col-md-6 {
            flex: 0 0 50%;
            padding: 10px;
        }

        @media (max-width: 576px) {
            .col-md-6 {
                flex: 0 0 100%;
            }
        }
    </style>
</head>
<body>

<!-- Inclusion du fichier navbar et sidebar -->
<?php include 'config/dashboard.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <div class="form-container">
        <h1 class="form-title">Créer un nouveau client</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="clientForm" novalidate>
            
            <!-- Informations principales -->
            <div class="form-group">
                <label for="nom_prenoms" class="form-label"><i class="bi bi-person me-2"></i>Nom et Prénoms <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nom_prenoms" name="nom_prenoms" 
                       value="<?php echo isset($_POST['nom_prenoms']) ? htmlspecialchars($_POST['nom_prenoms']) : ''; ?>" 
                       required placeholder="Ex: Jean Dupont">
                <div class="invalid-feedback"></div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="telephone" class="form-label"><i class="bi bi-telephone me-2"></i>Téléphone <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="telephone" name="telephone" 
                               value="<?php echo isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : ''; ?>" 
                               required placeholder="Ex: 01 23 45 67 89">
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="email" class="form-label"><i class="bi bi-envelope me-2"></i>Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               placeholder="Ex: jean.dupont@email.com">
                        <div class="invalid-feedback"></div>
                        <div class="info-text">Optionnel, mais doit être valide si renseigné</div>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="adresse" class="form-label"><i class="bi bi-geo-alt me-2"></i>Adresse</label>
                <textarea class="form-control" id="adresse" name="adresse" rows="3" 
                          placeholder="Ex: 123 Rue de la Paix, Ville"><?php echo isset($_POST['adresse']) ? htmlspecialchars($_POST['adresse']) : ''; ?></textarea>
                <div class="invalid-feedback"></div>
                <div class="info-text">Optionnel</div>
            </div>
            
            <!-- Section des pièces d'identité (optionnelle) -->
            <div class="optional-section">
                <div class="optional-section-title">
                    <i class="bi bi-card-text"></i>
                    <span>Pièce d'identité (optionnel)</span>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="type_piece" class="form-label">Type de pièce</label>
                            <select class="form-select" id="type_piece" name="type_piece">
                                <option value="">Sélectionnez un type</option>
                                <option value="CNI" <?php echo (isset($_POST['type_piece']) && $_POST['type_piece'] == 'CNI') ? 'selected' : ''; ?>>Carte Nationale d'Identité</option>
                                <option value="PASSEPORT" <?php echo (isset($_POST['type_piece']) && $_POST['type_piece'] == 'PASSEPORT') ? 'selected' : ''; ?>>Passeport</option>
                                <option value="PERMIS" <?php echo (isset($_POST['type_piece']) && $_POST['type_piece'] == 'PERMIS') ? 'selected' : ''; ?>>Permis de conduire</option>
                                <option value="AUTRE" <?php echo (isset($_POST['type_piece']) && $_POST['type_piece'] == 'AUTRE') ? 'selected' : ''; ?>>Autre</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="numero_piece" class="form-label">Numéro de pièce</label>
                            <input type="text" class="form-control" id="numero_piece" name="numero_piece" 
                                   value="<?php echo isset($_POST['numero_piece']) ? htmlspecialchars($_POST['numero_piece']) : ''; ?>" 
                                   placeholder="Ex: CN123456">
                        </div>
                    </div>
                </div>
                <div class="info-text">Les deux champs doivent être renseignés ensemble ou laissés vides</div>
            </div>
            
            <button type="submit" class="btn-submit" id="submitBtn">
                <span id="submitText">Créer le client</span>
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
    
    // Validation du formulaire
    const form = document.getElementById('clientForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            const nomPrenoms = document.getElementById('nom_prenoms');
            const telephone = document.getElementById('telephone');
            const email = document.getElementById('email');
            const typePiece = document.getElementById('type_piece');
            const numeroPiece = document.getElementById('numero_piece');
            
            // Réinitialiser les erreurs
            document.querySelectorAll('.form-control, .form-select').forEach(field => {
                field.classList.remove('is-invalid');
            });
            document.querySelectorAll('.invalid-feedback').forEach(feedback => {
                feedback.textContent = '';
            });
            
            // Validation du nom
            if (!nomPrenoms.value.trim()) {
                isValid = false;
                nomPrenoms.classList.add('is-invalid');
                nomPrenoms.nextElementSibling.textContent = 'Le nom et prénoms sont requis';
            }
            
            // Validation du téléphone
            if (!telephone.value.trim()) {
                isValid = false;
                telephone.classList.add('is-invalid');
                telephone.nextElementSibling.textContent = 'Le numéro de téléphone est requis';
            }
            
            // Validation de l'email si renseigné
            if (email.value.trim() && !isValidEmail(email.value)) {
                isValid = false;
                email.classList.add('is-invalid');
                email.nextElementSibling.textContent = 'L\'email n\'est pas valide';
            }
            
            // Validation du couple type_piece/numero_piece
            if (typePiece.value && !numeroPiece.value.trim()) {
                isValid = false;
                numeroPiece.classList.add('is-invalid');
                numeroPiece.nextElementSibling.textContent = 'Le numéro de pièce est requis';
            }
            
            if (!typePiece.value && numeroPiece.value.trim()) {
                isValid = false;
                typePiece.classList.add('is-invalid');
                typePiece.nextElementSibling.textContent = 'Le type de pièce est requis';
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    // Fonction de validation d'email
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    // Réinitialiser les erreurs lors de la saisie
    document.querySelectorAll('.form-control, .form-select').forEach(field => {
        field.addEventListener('input', function() {
            this.classList.remove('is-invalid');
            const feedback = this.nextElementSibling;
            if (feedback && feedback.classList.contains('invalid-feedback')) {
                feedback.textContent = '';
            }
        });
    });
});
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>