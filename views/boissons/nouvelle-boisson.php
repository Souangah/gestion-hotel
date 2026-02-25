<?php
include "database/db.php";

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code_boisson = uniqid('BOIS-');
    $type_boisson = $_POST['type_boisson'] ?? '';
    $quantite_stock = $_POST['quantite_stock'] ?? '';
    $prix_vente = $_POST['prix_vente'] ?? 0;
    $prix_total = $_POST['prix_total'] ?? '';
    $statut = $_POST['statut'] ?? 'disponible';

    $errors = [];
    
    if (empty($type_boisson)) $errors[] = "Le type de boisson est requis";
    if (empty($quantite_stock) && $quantite_stock !== '0') $errors[] = "La quantité en stock est requise";
    if (!is_numeric($quantite_stock) || $quantite_stock < 0) $errors[] = "La quantité doit être un nombre positif";
    if (empty($prix_vente) || $prix_vente <= 0) $errors[] = "Le prix de vente doit être un nombre positif";

    if (empty($errors)) {
        try {
            // Calcul automatique du prix total si non fourni
            if (empty($prix_total)) {
                $prix_total = $quantite_stock * $prix_vente;
            }
            
            $sql = "INSERT INTO boissons (code_boisson, type_boisson, quantite_stock, prix_vente, prix_total, statut) 
                    VALUES (:code_boisson, :type_boisson, :quantite_stock, :prix_vente, :prix_total, :statut)";
            $stmt = $pdo->prepare($sql);
            
            $stmt->bindParam(':code_boisson', $code_boisson, PDO::PARAM_STR);
            $stmt->bindParam(':type_boisson', $type_boisson, PDO::PARAM_STR);
            $stmt->bindParam(':quantite_stock', $quantite_stock, PDO::PARAM_STR);
            $stmt->bindParam(':prix_vente', $prix_vente, PDO::PARAM_STR);
            $stmt->bindParam(':prix_total', $prix_total, PDO::PARAM_STR);
            $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
            
            $stmt->execute();
            
            $message = "Boisson ajoutée avec succès !";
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
    <title>Ajouter une boisson - HT-MINISTRE</title>
    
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
            max-width: 900px;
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

        /* Style pour l'alignement horizontal */
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin-right: -15px;
            margin-left: -15px;
            margin-bottom: 20px;
        }

        .form-group {
            flex: 1;
            padding-right: 15px;
            padding-left: 15px;
            min-width: 200px;
        }

        .form-label {
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 8px;
            display: block;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--white);
            width: 100%;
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
            margin-top: 10px;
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

        /* Prix total calculé */
        .prix-total-preview {
            background: var(--gray-100);
            padding: 10px 15px;
            border-radius: 10px;
            margin-top: 5px;
            font-size: 0.9rem;
            color: var(--gray-700);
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
            .form-container { margin: 10px; padding: 20px; }
            .form-title { font-size: 1.5rem; }
            .form-row {
                flex-direction: column;
            }
            .form-group {
                margin-bottom: 15px;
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

<!-- Main Content -->
<div class="main-content">
    <div class="form-container">
        <h1 class="form-title">Ajouter une boisson</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="boissonForm" novalidate>
            
            <!-- Première ligne : Type de boisson + Quantité -->
            <div class="form-row">
                <div class="form-group" style="position: relative;">
                    <label for="type_boisson" class="form-label">
                        <i class="bi bi-cup-straw me-2"></i>Type de boisson
                    </label>
                    <input type="text" class="form-control" id="type_boisson" name="type_boisson" 
                           value="<?php echo isset($_POST['type_boisson']) ? htmlspecialchars($_POST['type_boisson']) : ''; ?>" 
                           required placeholder="Ex: Coca-Cola, Jus d'orange, Eau, etc."
                           autocomplete="off" list="typeSuggestions">
                    <datalist id="typeSuggestions">
                        <option value="Coca-Cola">
                        <option value="Fanta">
                        <option value="Sprite">
                        <option value="Eau minérale">
                        <option value="Jus d'orange">
                        <option value="Jus d'ananas">
                        <option value="Bière">
                        <option value="Vin rouge">
                        <option value="Vin blanc">
                        <option value="Champagne">
                        <option value="Café">
                        <option value="Thé">
                        <option value="Lait">
                    </datalist>
                    <div class="invalid-feedback"></div>
                </div>
                
                <div class="form-group">
                    <label for="quantite_stock" class="form-label">
                        <i class="bi bi-box me-2"></i>Quantité en stock
                    </label>
                    <input type="number" class="form-control" id="quantite_stock" name="quantite_stock" 
                           value="<?php echo isset($_POST['quantite_stock']) ? htmlspecialchars($_POST['quantite_stock']) : ''; ?>" 
                           required min="0" step="1" placeholder="Ex: 50">
                    <div class="invalid-feedback"></div>
                </div>
            </div>
            
            <!-- Deuxième ligne : Prix de vente + Statut -->
            <div class="form-row">
                <div class="form-group">
                    <label for="prix_vente" class="form-label">
                        <i class="bi bi-currency-euro me-2"></i>Prix de vente unitaire (FCFA)
                    </label>
                    <input type="number" class="form-control" id="prix_vente" name="prix_vente" 
                           value="<?php echo isset($_POST['prix_vente']) ? htmlspecialchars($_POST['prix_vente']) : ''; ?>" 
                           required min="0" step="0.01" placeholder="Ex: 500">
                    <div class="invalid-feedback"></div>
                </div>
                
                <div class="form-group">
                    <label for="statut" class="form-label">
                        <i class="bi bi-toggle-on me-2"></i>Statut
                    </label>
                    <select class="form-select" id="statut" name="statut" required>
                        <option value="disponible" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'disponible') ? 'selected' : ''; ?>>Disponible</option>
                        <option value="rupture" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'rupture') ? 'selected' : ''; ?>>Rupture de stock</option>
                        <option value="inactif" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'inactif') ? 'selected' : ''; ?>>Inactif</option>
                    </select>
                    <div class="invalid-feedback"></div>
                </div>
            </div>
            
            <!-- Champ caché pour prix_total (calculé automatiquement) -->
            <input type="hidden" name="prix_total" id="prix_total" value="">
            
            <!-- Aperçu du prix total calculé -->
            <div class="prix-total-preview">
                <span><i class="bi bi-calculator"></i> Prix total du stock :</span>
                <span class="prix-total-value" id="prixTotalDisplay">0 FCFA</span>
            </div>
            
            <button type="submit" class="btn-submit" id="submitBtn">
                <span id="submitText">Ajouter la boisson</span>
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
    
    // Calcul automatique du prix total
    const quantiteInput = document.getElementById('quantite_stock');
    const prixVenteInput = document.getElementById('prix_vente');
    const prixTotalHidden = document.getElementById('prix_total');
    const prixTotalDisplay = document.getElementById('prixTotalDisplay');
    
    function calculerPrixTotal() {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const prixVente = parseFloat(prixVenteInput.value) || 0;
        const prixTotal = quantite * prixVente;
        
        // Mettre à jour le champ caché
        prixTotalHidden.value = prixTotal.toFixed(2);
        
        // Mettre à jour l'affichage
        prixTotalDisplay.textContent = prixTotal.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }) + ' FCFA';
    }
    
    if (quantiteInput && prixVenteInput) {
        quantiteInput.addEventListener('input', calculerPrixTotal);
        prixVenteInput.addEventListener('input', calculerPrixTotal);
        
        // Calcul initial
        calculerPrixTotal();
    }
    
    // Validation du formulaire
    const form = document.getElementById('boissonForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            const typeBoisson = document.getElementById('type_boisson');
            const quantiteStock = document.getElementById('quantite_stock');
            const prixVente = document.getElementById('prix_vente');
            
            // Réinitialiser les erreurs
            document.querySelectorAll('.form-control, .form-select').forEach(field => {
                field.classList.remove('is-invalid');
            });
            document.querySelectorAll('.invalid-feedback').forEach(feedback => {
                feedback.textContent = '';
            });
            
            if (!typeBoisson.value.trim()) {
                isValid = false;
                typeBoisson.classList.add('is-invalid');
                typeBoisson.nextElementSibling.textContent = 'Le type de boisson est requis';
            }
            
            if (!quantiteStock.value && quantiteStock.value !== '0') {
                isValid = false;
                quantiteStock.classList.add('is-invalid');
                quantiteStock.nextElementSibling.textContent = 'La quantité en stock est requise';
            } else if (quantiteStock.value < 0) {
                isValid = false;
                quantiteStock.classList.add('is-invalid');
                quantiteStock.nextElementSibling.textContent = 'La quantité doit être positive';
            }
            
            if (!prixVente.value || prixVente.value <= 0) {
                isValid = false;
                prixVente.classList.add('is-invalid');
                prixVente.nextElementSibling.textContent = 'Le prix de vente doit être un nombre positif';
            }
            
            if (!isValid) {
                e.preventDefault();
                document.getElementById('submitBtn').disabled = false;
                document.getElementById('submitText').style.opacity = '1';
                document.getElementById('submitSpinner').style.display = 'none';
            }
        });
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
        
        // Pour les selects, gérer aussi le changement
        if (field.tagName === 'SELECT') {
            field.addEventListener('change', function() {
                this.classList.remove('is-invalid');
                const feedback = this.nextElementSibling;
                if (feedback && feedback.classList.contains('invalid-feedback')) {
                    feedback.textContent = '';
                }
            });
        }
    });
});
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>