<?php
include "database/db.php";

$message = '';
$messageType = '';

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // SUPPRESSION D'UN UTILISATEUR
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['user_id'])) {
        $user_id = $_POST['user_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $message = "Utilisateur supprimé avec succès !";
                $messageType = "success";
            } else {
                $message = "Utilisateur non trouvé !";
                $messageType = "danger";
            }
        } catch(PDOException $e) {
            $message = "Erreur lors de la suppression : " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // MODIFICATION D'UN UTILISATEUR
    if (isset($_POST['action']) && $_POST['action'] === 'update' && isset($_POST['user_id'])) {
        $user_id = $_POST['user_id'];
        $nom_prenom = $_POST['nom_prenom'] ?? '';
        $telephone = $_POST['telephone'] ?? '';
        $login = $_POST['login'] ?? '';
        $mdp = $_POST['mdp'] ?? '';
        $type_utilisateur_id = $_POST['type_utilisateur_id'] ?? '';
        $etat = $_POST['etat'] ?? '';
        
        $errors = [];
        
        if (empty($nom_prenom)) $errors[] = "Le nom et prénom sont requis";
        if (empty($telephone)) $errors[] = "Le numéro de téléphone est requis";
        if (empty($login)) $errors[] = "Le login est requis";
        if (empty($type_utilisateur_id)) $errors[] = "Le type d'utilisateur est requis";
        
        if (empty($errors)) {
            try {
                // Vérifier si le téléphone existe déjà pour un autre utilisateur
                $req = $pdo->prepare("SELECT telephone FROM utilisateurs WHERE telephone = :telephone AND user_id != :user_id");
                $req->bindParam(":telephone", $telephone);
                $req->bindParam(":user_id", $user_id);
                $req->execute();
                $sol = $req->fetch();
                
                // Vérifier si le login existe déjà pour un autre utilisateur
                $req_login = $pdo->prepare("SELECT login FROM utilisateurs WHERE login = :login AND user_id != :user_id");
                $req_login->bindParam(":login", $login);
                $req_login->bindParam(":user_id", $user_id);
                $req_login->execute();
                $sol_login = $req_login->fetch();
                
                if (empty($sol) && empty($sol_login)) {
                    // Construction de la requête de mise à jour
                    if (!empty($mdp)) {
                        // Si un nouveau mot de passe est fourni, on le met à jour
                        $sql = "UPDATE utilisateurs SET 
                                nom_prenom = :nom_prenom, 
                                telephone = :telephone, 
                                login = :login, 
                                mdp = :mdp, 
                                type_utilisateur_id = :type_utilisateur_id, 
                                etat = :etat 
                                WHERE user_id = :user_id";
                    } else {
                        // Sinon, on ne modifie pas le mot de passe
                        $sql = "UPDATE utilisateurs SET 
                                nom_prenom = :nom_prenom, 
                                telephone = :telephone, 
                                login = :login, 
                                type_utilisateur_id = :type_utilisateur_id, 
                                etat = :etat 
                                WHERE user_id = :user_id";
                    }
                    
                    $stmt = $pdo->prepare($sql);
                    
                    $stmt->bindParam(':nom_prenom', $nom_prenom, PDO::PARAM_STR);
                    $stmt->bindParam(':telephone', $telephone, PDO::PARAM_STR);
                    $stmt->bindParam(':login', $login, PDO::PARAM_STR);
                    $stmt->bindParam(':type_utilisateur_id', $type_utilisateur_id, PDO::PARAM_STR);
                    $stmt->bindParam(':etat', $etat, PDO::PARAM_STR);
                    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
                    
                    if (!empty($mdp)) {
                        $stmt->bindParam(':mdp', $mdp, PDO::PARAM_STR);
                    }
                    
                    $stmt->execute();
                    
                    $message = "Utilisateur modifié avec succès !";
                    $messageType = "success";
                } else {
                    if (!empty($sol)) {
                        $message = "Ce numéro de téléphone est déjà utilisé par un autre utilisateur !";
                    } else {
                        $message = "Ce login est déjà utilisé par un autre utilisateur !";
                    }
                    $messageType = "danger";
                }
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

// Récupération de la liste des types d'utilisateurs pour le formulaire de modification
try {
    $stmt_types = $pdo->query("SELECT id_type_utilisateur, libelle FROM type_utilisateur ORDER BY libelle");
    $types_utilisateurs = $stmt_types->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $types_utilisateurs = [];
}

// Récupération de la liste des utilisateurs avec jointure pour avoir le libellé du type
try {
    $stmt = $pdo->query("
        SELECT u.*, t.libelle as type_libelle 
        FROM utilisateurs u 
        LEFT JOIN type_utilisateur t ON u.type_utilisateur_id = t.id_type_utilisateur 
        ORDER BY u.date_creation DESC
    ");
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $message = "Erreur de récupération des données : " . $e->getMessage();
    $messageType = "danger";
    $utilisateurs = [];
}

// Récupération des données pour l'édition
$edit_user = null;
if (isset($_POST['action']) && $_POST['action'] === 'edit' && isset($_POST['user_id'])) {
    $user_id = $_POST['user_id'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $message = "Erreur : " . $e->getMessage();
        $messageType = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des utilisateurs - HT-MINISTRE</title>
    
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

        .btn-add {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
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
        }

        .table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }

        .badge-type {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .badge-etat {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-etat.actif { background: #d4edda; color: #155724; }
        .badge-etat.inactif { background: #f8d7da; color: #721c24; }
        .badge-etat.suspendu { background: #fff3cd; color: #856404; }

        .password-mask {
            font-family: monospace;
            color: var(--gray-600);
            background: var(--gray-100);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.9rem;
        }

        .btn-action {
            padding: 5px 10px;
            margin: 0 2px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .btn-action:hover {
            transform: translateY(-2px);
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

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-custom { left: 0; }
            .sidebar { left: -280px; }
            .sidebar.mobile-open { left: 0; }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block; }
            .table-container { margin: 10px; padding: 15px; }
            .page-title { font-size: 1.5rem; }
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
        <h1 class="page-title">Liste des utilisateurs</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="ajout_utilisateur.php" class="btn btn-add">
                <i class="bi bi-plus-circle me-2"></i>Ajouter un utilisateur
            </a>
            <span class="text-muted">Total: <?php echo count($utilisateurs); ?> utilisateur(s)</span>
        </div>
        
        <div class="table-responsive">
            <table id="usersTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>Nom & Prénom</th>
                        <th>Téléphone</th>
                        <th>Login</th>
                        <th>Mot de passe</th>
                        <th>Type</th>
                        <th>Date création</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['nom_prenom']); ?></td>
                        <td><?php echo htmlspecialchars($user['telephone']); ?></td>
                        <td><?php echo htmlspecialchars($user['login']); ?></td>
                       <td><?php echo htmlspecialchars($user['mdp']); ?></td>
                        <td>
                            <span class="badge-type">
                                <i class="bi bi-people me-1"></i>
                                <?php echo htmlspecialchars($user['type_libelle'] ?? 'Non défini'); ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($user['date_creation'])); ?></td>
                        <td>
                            <span class="badge-etat <?php echo htmlspecialchars($user['etat']); ?>">
                                <?php 
                                $etats = [
                                    'actif' => 'Actif',
                                    'inactif' => 'Inactif',
                                    'suspendu' => 'Suspendu'
                                ];
                                echo $etats[$user['etat']] ?? ucfirst($user['etat']); 
                                ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <!-- Bouton Modifier en POST -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-warning btn-action" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </form>
                                
                                <!-- Bouton Supprimer en POST avec confirmation -->
                                <button type="button" class="btn btn-sm btn-danger btn-action" 
                                        onclick="confirmDelete('<?php echo $user['user_id']; ?>', '<?php echo htmlspecialchars(addslashes($user['nom_prenom'])); ?>')"
                                        title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($utilisateurs)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="bi bi-inbox fs-1 d-block text-muted mb-2"></i>
                            <span class="text-muted">Aucun utilisateur trouvé</span>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal de modification -->
<?php if ($edit_user): ?>
<div class="modal fade show" id="editModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square me-2"></i>Modifier l'utilisateur
                </h5>
                <form method="POST" style="display: inline;">
                    <button type="submit" class="btn-close" aria-label="Close"></button>
                </form>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_nom_prenom" class="form-label">
                                <i class="bi bi-person me-2"></i>Nom et prénom
                            </label>
                            <input type="text" class="form-control" id="edit_nom_prenom" name="nom_prenom" 
                                   value="<?php echo htmlspecialchars($edit_user['nom_prenom']); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_telephone" class="form-label">
                                <i class="bi bi-telephone me-2"></i>Téléphone
                            </label>
                            <input type="tel" class="form-control" id="edit_telephone" name="telephone" 
                                   value="<?php echo htmlspecialchars($edit_user['telephone']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_login" class="form-label">
                                <i class="bi bi-person-badge me-2"></i>Login
                            </label>
                            <input type="text" class="form-control" id="edit_login" name="login" 
                                   value="<?php echo htmlspecialchars($edit_user['login']); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_mdp" class="form-label">
                                <i class="bi bi-lock me-2"></i>Nouveau mot de passe 
                                <small class="text-muted">(laisser vide pour conserver l'actuel)</small>
                            </label>
                            <input type="password" class="form-control" id="edit_mdp" name="mdp" 
                                   placeholder="Entrer un nouveau mot de passe">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_type" class="form-label">
                                <i class="bi bi-people me-2"></i>Type d'utilisateur
                            </label>
                            <select class="form-select" id="edit_type" name="type_utilisateur_id" required>
                                <option value="">Sélectionnez un type</option>
                                <?php foreach ($types_utilisateurs as $type): ?>
                                    <option value="<?php echo $type['id_type_utilisateur']; ?>" 
                                        <?php echo $edit_user['type_utilisateur_id'] == $type['id_type_utilisateur'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['libelle']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_etat" class="form-label">
                                <i class="bi bi-toggle-on me-2"></i>État
                            </label>
                            <select class="form-select" id="edit_etat" name="etat" required>
                                <option value="actif" <?php echo $edit_user['etat'] == 'actif' ? 'selected' : ''; ?>>Actif</option>
                                <option value="inactif" <?php echo $edit_user['etat'] == 'inactif' ? 'selected' : ''; ?>>Inactif</option>
                                <option value="suspendu" <?php echo $edit_user['etat'] == 'suspendu' ? 'selected' : ''; ?>>Suspendu</option>
                            </select>
                        </div>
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
<?php endif; ?>

<!-- Formulaire caché pour la suppression -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="user_id" id="deleteUserId">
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
                        Êtes-vous sûr de vouloir supprimer l'utilisateur <strong id="deleteUserName"></strong> ?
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
    $('#usersTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        order: [[5, 'desc']], // Tri par date de création (colonne index 5)
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]],
        columnDefs: [
            { orderable: false, targets: [3, 7] } // Désactiver le tri sur mot de passe et actions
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
function confirmDelete(userId, userName) {
    document.getElementById('deleteUserId').value = userId;
    document.getElementById('deleteUserName').textContent = userName;
    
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