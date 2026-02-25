<?php 

class gestion {

	// utilisateur
	public function NouveauUtilisateur()
	{
		include "views/utilisateurs/nouveau-utilisateur.php";
	}
	public function ListeUtilisateur()
	{
		include "views/utilisateurs/liste-utilisateur.php";
	}

	public function TypeUtilisateur()
	{
		include "views/utilisateurs/type-utilisateur.php";
	}

	public function TableauBord()
	{
		include "views/utilisateurs/tableau-bord.php";
	}
	// reception
	public function NouvelleChambre()
	{
		include "views/receptions/nouvelle-chambre.php";
	}

	public function ListeChambre() {

		include "views/receptions/liste-chambre.php";
	}
	public function TypeChambre()
	{
		include "views/receptions/type-chambre.php";
	}

	public function NouveauClient() 
	{
		include "views/receptions/nouveau-client.php";
	}
	public function ListeClient() 
	{
		include "views/receptions/liste-client.php";
	}
	public function Reservation()
	{
		include "views/receptions/nouvelle-reservation.php";
	}
	public function ListeReservation()
	{
		include "views/receptions/liste-reservation.php";
	}

	// boisson
	public function NouvelleBoisson()
	{
		include "views/boissons/nouvelle-boisson.php";
	}
	public function ListeBoisson()
	{
		include "views/boissons/liste-boisson.php";
	}
	public function NouvelleApprovisionnement()
	{
		include "views/boissons/nouvelle-approvisionnement.php";
	}
	// plat
	public function NouveauPlat()
	{
		include "views/plats/nouveau-plat.php";
	}
	public function ListePlat()
	{
		include "views/plats/liste-plat.php";
	}
	public function NouveauIngredient()
	{
		include "views/plats/nouveau-ingredient.php";
	}
	public function ListeIngredient()
	{
		include "views/plats/liste-ingredient.php";
	}
	public function Approvisionnement()
	{
		include "views/plats/approvisionnement.php";
	}
	public function NouvelleDepense()
	{
		include "views/plats/nouvelle-depense.php";
	}
	public function ListeDepense()
	{
		include "views/plats/liste-depense.php";
	}

	// commande
	public function NouvelleCommande()
	{
		include "views/commandes/nouvelle-commande.php";
	}
	public function ListeCommande()
	{
		include "views/commandes/liste-commande.php";
	}
}


 ?>