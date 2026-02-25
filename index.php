<?php

include "database/db.php";

// Redirection si déjà connecté


$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'] ?? '';
    $mdp = $_POST['mdp'] ?? '';
    
    $errors = [];
    
    if (empty($login)) $errors[] = "Le login est requis";
    if (empty($mdp)) $errors[] = "Le mot de passe est requis";
    
    if (empty($errors)) {
        try {
            // Récupérer l'utilisateur avec son type
            $req = $pdo->prepare("
                SELECT u.*, t.libelle as type_libelle 
                FROM utilisateurs u 
                LEFT JOIN type_utilisateur t ON u.type_utilisateur_id = t.id_type_utilisateur 
                WHERE u.login = :login AND u.etat = 'actif'
            ");
            $req->bindParam(":login", $login);
            $req->execute();
            $user = $req->fetch(PDO::FETCH_ASSOC);
            
            if ($user && $mdp === $user['mdp']) { // Comparaison directe (mot de passe en clair)
                // Connexion réussie
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['nom_prenom'] = $user['nom_prenom'];
                $_SESSION['login'] = $user['login'];
                $_SESSION['type_utilisateur_id'] = $user['type_utilisateur_id'];
                $_SESSION['type_libelle'] = $user['type_libelle'];
                $_SESSION['etat'] = $user['etat'];
                
                // Redirection vers le dashboard
                header("Location: http://localhost/hotel/gestion/TableauBord");
                exit();
            } else {
                $message = "Login ou mot de passe incorrect !";
                $messageType = "danger";
            }
        } catch(PDOException $e) {
            $message = "Erreur de connexion : " . $e->getMessage();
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
    <title>Connexion - HT-MINISTRE</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --white: #ffffff;
            --black: #000000;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Animation de fond */
        .bg-bubbles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .bg-bubbles span {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: animate 25s linear infinite;
            bottom: -150px;
        }

        @keyframes animate {
            0% {
                transform: translateY(0) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(-1000px) rotate(720deg);
                opacity: 0;
            }
        }

        /* Container principal */
        .login-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 450px;
            margin: 20px;
        }

        /* Carte de connexion */
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Logo et titre */
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header i {
            font-size: 4rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
        }

        .login-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--black);
            margin-bottom: 5px;
        }

        .login-header p {
            color: #6c757d;
            font-size: 0.95rem;
        }

        /* Formulaire */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 1.2rem;
            transition: color 0.3s ease;
            z-index: 10;
        }

        .form-group .toggle-password {
            left: auto;
            right: 15px;
            cursor: pointer;
        }

        .form-group .toggle-password:hover {
            color: var(--primary-color);
        }

        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 12px 15px 12px 45px;
            font-size: 1rem;
            transition: all 0.3s ease;
            height: auto;
            background: white;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
            outline: none;
        }

        .form-control.is-invalid {
            border-color: var(--danger-color);
        }

        .invalid-feedback {
            color: var(--danger-color);
            font-size: 0.85rem;
            margin-top: 5px;
            padding-left: 45px;
        }

        /* Options de connexion */
        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            font-size: 0.9rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
            cursor: pointer;
        }

        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--primary-color);
        }

        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .forgot-password:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        /* Bouton de connexion */
        .btn-login {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-size: 1.1rem;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login i {
            margin-right: 8px;
        }

        /* Pied de page */
        .login-footer {
            text-align: center;
            margin-top: 25px;
            color: #6c757d;
            font-size: 0.9rem;
        }

        .login-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-footer a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        /* Message d'alerte */
        .alert {
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 25px;
            border: none;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #155724;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: #721c24;
        }

        /* Loading spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Informations de démonstration */
        .demo-info {
            margin-top: 20px;
            padding: 15px;
            background: rgba(0, 0, 0, 0.05);
            border-radius: 12px;
            font-size: 0.9rem;
        }

        .demo-info p {
            margin: 5px 0;
            color: #6c757d;
        }

        .demo-info i {
            color: var(--primary-color);
            margin-right: 5px;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .login-card {
                padding: 30px 20px;
            }

            .login-header h1 {
                font-size: 1.75rem;
            }

            .login-options {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }

        /* Animation de chargement pour le bouton */
        .btn-login.loading {
            pointer-events: none;
            opacity: 0.8;
        }

        .btn-login.loading span {
            opacity: 0;
        }

        .btn-login .loading-spinner {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: none;
        }

        .btn-login.loading .loading-spinner {
            display: block;
        }

        /* Désactiver l'autocomplétion */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px white inset !important;
            -webkit-text-fill-color: #000 !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        input[autocomplete="off"]::-webkit-contacts-auto-fill-button {
            visibility: hidden;
            display: none !important;
            pointer-events: none;
        }
    </style>
</head>
<body>

<!-- Bulles d'arrière-plan animées -->
<div class="bg-bubbles">
    <span style="width: 20px; height: 20px; left: 10%; animation-duration: 15s;"></span>
    <span style="width: 40px; height: 40px; left: 20%; animation-duration: 20s; animation-delay: 2s;"></span>
    <span style="width: 60px; height: 60px; left: 30%; animation-duration: 25s; animation-delay: 4s;"></span>
    <span style="width: 30px; height: 30px; left: 40%; animation-duration: 18s; animation-delay: 1s;"></span>
    <span style="width: 50px; height: 50px; left: 50%; animation-duration: 22s; animation-delay: 3s;"></span>
    <span style="width: 25px; height: 25px; left: 60%; animation-duration: 16s; animation-delay: 5s;"></span>
    <span style="width: 45px; height: 45px; left: 70%; animation-duration: 24s; animation-delay: 0s;"></span>
    <span style="width: 35px; height: 35px; left: 80%; animation-duration: 19s; animation-delay: 2.5s;"></span>
    <span style="width: 55px; height: 55px; left: 90%; animation-duration: 21s; animation-delay: 3.5s;"></span>
</div>

<div class="login-container">
    <div class="login-card">
        
        <!-- En-tête -->
        <div class="login-header">
            <i class="bi bi-building"></i>
            <h1>HT-MINISTRE</h1>
            <p>Gestion hôtelière</p>
        </div>
        
        <!-- Message d'alerte -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire de connexion -->
        <form method="POST" action="" id="loginForm" novalidate autocomplete="off">
            
            <!-- Champ Login -->
            <div class="form-group">
                <i class="bi bi-person"></i>
                <input type="text" class="form-control" id="login" name="login" 
                       value="<?php echo isset($_POST['login']) ? htmlspecialchars($_POST['login']) : ''; ?>" 
                       placeholder="Nom d'utilisateur" required 
                       autocomplete="off" 
                       readonly onfocus="this.removeAttribute('readonly')">
                <div class="invalid-feedback"></div>
            </div>
            
            <!-- Champ Mot de passe -->
            <div class="form-group">
                <i class="bi bi-lock"></i>
                <i class="bi bi-eye toggle-password" id="togglePassword"></i>
                <input type="password" class="form-control" id="mdp" name="mdp" 
                       placeholder="Mot de passe" required 
                       autocomplete="new-password"
                       readonly onfocus="this.removeAttribute('readonly')">
                <div class="invalid-feedback"></div>
            </div>
            
            <!-- Options de connexion -->
            <div class="login-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember" id="remember" autocomplete="off">
                    <span>Se souvenir de moi</span>
                </label>
                <a href="forgot_password.php" class="forgot-password">
                    <i class="bi bi-question-circle"></i> Mot de passe oublié ?
                </a>
            </div>
            
            <!-- Bouton de connexion -->
            <button type="submit" class="btn-login" id="submitBtn">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Se connecter</span>
                <div class="loading-spinner">
                    <div class="loading"></div>
                </div>
            </button>
            
        </form>
        
       
        
        <!-- Pied de page -->
        <div class="login-footer">
            <p>&copy; 2026 HT-MINISTRE. Tous droits réservés.</p>
        </div>
        
    </div>
</div>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Afficher/Masquer le mot de passe
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('mdp');
    
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Changer l'icône
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
    }
    
    // Validation du formulaire
    const form = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            const login = document.getElementById('login');
            const mdp = document.getElementById('mdp');
            
            // Réinitialiser les erreurs
            document.querySelectorAll('.form-control').forEach(field => {
                field.classList.remove('is-invalid');
            });
            document.querySelectorAll('.invalid-feedback').forEach(feedback => {
                feedback.textContent = '';
            });
            
            // Validation du login
            if (!login.value.trim()) {
                isValid = false;
                login.classList.add('is-invalid');
                login.nextElementSibling.nextElementSibling.textContent = 'Le login est requis';
            }
            
            // Validation du mot de passe
            if (!mdp.value) {
                isValid = false;
                mdp.classList.add('is-invalid');
                mdp.nextElementSibling.nextElementSibling.nextElementSibling.textContent = 'Le mot de passe est requis';
            }
            
            // Effet de chargement
            if (isValid) {
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
            } else {
                e.preventDefault();
            }
        });
    }
    
    // Réinitialiser les erreurs lors de la saisie
    document.querySelectorAll('.form-control').forEach(field => {
        field.addEventListener('input', function() {
            this.classList.remove('is-invalid');
            const feedbacks = this.parentElement.querySelectorAll('.invalid-feedback');
            if (feedbacks.length > 0) {
                feedbacks.forEach(feedback => {
                    feedback.textContent = '';
                });
            }
        });
    });
    
    // Animation des bulles
    const bubbles = document.querySelectorAll('.bg-bubbles span');
    bubbles.forEach(bubble => {
        const size = Math.random() * 60 + 20;
        const left = Math.random() * 100;
        const duration = Math.random() * 20 + 15;
        const delay = Math.random() * 10;
        
        bubble.style.width = size + 'px';
        bubble.style.height = size + 'px';
        bubble.style.left = left + '%';
        bubble.style.animationDuration = duration + 's';
        bubble.style.animationDelay = delay + 's';
    });
});
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>