<!-- Navbar -->
<nav class="navbar-custom" id="navbar">
    <div class="container-fluid px-0 d-flex justify-content-between align-items-center h-100">
        <div class="d-flex align-items-center">
            <button class="mobile-toggle" id="mobileToggle">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand" href="#">
                <i class="bi bi-building"></i>
                <span>HT-MINISTRE</span>
            </a>
        </div>
        <div class="user-info">
            
            <div class="d-flex align-items-center gap-2">
                <img src="https://ui-avatars.com/api/?name=Admin+HM&background=000000&color=fff&size=128&bold=true" alt="Admin">
                <div class="d-none d-lg-block">
                    <div class="fw-bold" style="color: var(--black);"><?php echo $_SESSION['nom_prenom']; ?></div>
                    <div style="color: var(--gray-500); font-size: 0.7rem;"><?php echo $_SESSION['type_libelle']; ?></div>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="bi bi-building me-2"></i> HT-MINISTRE</h3>
        <button class="toggle-btn" id="toggleBtn">
            <i class="bi bi-chevron-left"></i>
        </button>
    </div>
    <ul class="sidebar-menu">
        
        <li><a href="http://localhost/hotel/gestion/TableauBord" class="active"><i class="bi bi-speedometer2"></i><span>Tableau de bord</span></a></li>
        <li class="menu-label">Général</li>
          <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-person-x"></i><span>Utilisateurs</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="http://localhost/hotel/gestion/NouveauUtilisateur"><i class="bi bi-dot"></i>Nouveau</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeUtilisateur"><i class="bi bi-dot"></i>Liste utilisateur</a></li>
                <li><a href="http://localhost/hotel/gestion/TypeUtilisateur"><i class="bi bi-dot"></i>Type utilisateur</a></li>
            </ul>
        </li>
        
       
        <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-door-open"></i><span>Reception</span>
                
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="http://localhost/hotel/gestion/NouvelleChambre"><i class="bi bi-dot"></i>Creer chambre</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeChambre"><i class="bi bi-dot"></i> liste des Chambres</a></li>
                <li><a href="http://localhost/hotel/gestion/TypeChambre"><i class="bi bi-dot"></i> Type Chambres</a></li>
                <li><a href="http://localhost/hotel/gestion/NouveauClient"><i class="bi bi-dot"></i>Nouveau client*</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeClient"><i class="bi bi-dot"></i> liste des clients*</a></li>
                <li><a href="http://localhost/hotel/gestion/Reservation"><i class="bi bi-dot"></i>Faire une reservation*</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeReservation"><i class="bi bi-dot"></i> liste des reservation*</a></li>
                
            </ul>
        </li>
        <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-cup-straw"></i><span>Plein air</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="http://localhost/hotel/gestion/NouvelleBoisson"><i class="bi bi-dot"></i>Enregistré une boisson</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeBoisson"><i class="bi bi-dot"></i>Liste des boissons</a></li>
                <li><a href="http://localhost/hotel/gestion/NouvelleApprovisionnement"><i class="bi bi-dot"></i>Approvisionnement</a></li>
                
            </ul>
        </li>
         <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-receipt"></i><span>Commande</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="http://localhost/hotel/gestion/NouvelleCommande"><i class="bi bi-dot"></i>Nouvelle commade</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeCommande"><i class="bi bi-dot"></i>Liste commande</a></li>
                
                
            </ul>
        </li>
        <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-water"></i><span>Piscine</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="#"><i class="bi bi-dot"></i>Nouveau nageur</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>liste des nageurs</a></li>
            </ul>
        </li>
        <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-egg-fried"></i><span>Resto</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="http://localhost/hotel/gestion/NouveauIngredient"><i class="bi bi-dot"></i>Enregistrer un ingredient</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeIngredient"><i class="bi bi-dot"></i>Liste des ingredients</a></li>
                <li><a href="http://localhost/hotel/gestion/NouveauPlat"><i class="bi bi-dot"></i>Enregistrer un plat</a></li>
                <li><a href="http://localhost/hotel/gestion/ListePlat"><i class="bi bi-dot"></i>Liste des plats</a></li>
                  <li><a href="http://localhost/hotel/gestion/Approvisionnement"><i class="bi bi-dot"></i>Approvisionnement</a></li>
                <li><a href="http://localhost/hotel/gestion/NouvelleDepense"><i class="bi bi-dot"></i>Nouvelle Dépense</a></li>
                <li><a href="http://localhost/hotel/gestion/ListeDepense"><i class="bi bi-dot"></i>Liste Dépenses</a></li>
              
               
            </ul>
        </li>
        
        <li class="menu-label">Gestion</li>
        <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-calculator"></i><span>Comptabilité</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="#"><i class="bi bi-dot"></i>Recette du jour</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Dépenses du jour</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Revenus</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Dettes fournisseurs</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Créances clients</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Immobilisations</a></li>
            </ul>
        </li>
        <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-calendar-event"></i><span>Utilitaires</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="#"><i class="bi bi-dot"></i>Nouveau personnel</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Liste des personnel</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Nouveau prestataire</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Liste des prestataire</a></li>
                
            </ul>
        </li>
        <li class="has-submenu">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-piggy-bank-fill"></i><span>Trésoreries</span>
                <i class="bi bi-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li><a href="#"><i class="bi bi-dot"></i>Transfert Banque-caisse</a></li>
                <li><a href="#"><i class="bi bi-dot"></i>Historique des transferts</a></li>
            </ul>
        </li>
        
        <li><a href="#"><i class="bi bi-box-arrow-right"></i><span>Déconnexion</span></a></li>
    </ul>
</div>

<!-- JavaScript pour gérer les sous-menus -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gestion des sous-menus
    const submenuToggles = document.querySelectorAll('.submenu-toggle');
    
    submenuToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Fermer les autres sous-menus ouverts
            const parent = this.closest('.has-submenu');
            const isOpen = parent.classList.contains('submenu-open');
            
            // Optionnel: fermer tous les autres sous-menus
            document.querySelectorAll('.has-submenu.submenu-open').forEach(openMenu => {
                if (openMenu !== parent) {
                    openMenu.classList.remove('submenu-open');
                }
            });
            
            // Toggle le menu actuel
            if (!isOpen) {
                parent.classList.add('submenu-open');
            } else {
                parent.classList.remove('submenu-open');
            }
        });
    });
});
</script>

<!-- CSS pour les sous-menus -->
<style>
/* Styles pour les sous-menus */
.has-submenu {
    position: relative;
}

.submenu-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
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

.has-submenu.submenu-open .submenu-icon {
    transform: rotate(180deg);
}

.submenu {
    list-style: none;
    padding-left: 30px;
    margin: 0;
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
    background-color: rgba(0, 0, 0, 0.02);
}

.has-submenu.submenu-open .submenu {
    max-height: 300px; /* Ajustez selon le contenu */
    padding: 10px 0 10px 30px;
}

.submenu li a {
    padding: 8px 15px;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    color: var(--gray-600);
    text-decoration: none;
}

.submenu li a i {
    font-size: 1rem;
    margin-right: 8px;
}

.submenu li a:hover {
    color: var(--primary-color);
    background-color: rgba(0, 0, 0, 0.05);
    border-radius: 5px;
}

/* Ajustements pour le mode rétracté */
.sidebar.collapsed .has-submenu .submenu {
    display: none;
}

.sidebar.collapsed .has-submenu:hover .submenu {
    display: block;
    position: absolute;
    left: 100%;
    top: 0;
    background: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-radius: 5px;
    min-width: 200px;
    z-index: 1000;
    max-height: none;
    padding: 10px 0;
}

.sidebar.collapsed .has-submenu:hover .submenu li a {
    padding: 8px 20px;
    white-space: nowrap;
}
</style>