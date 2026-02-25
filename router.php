<?php
session_start();
ini_set('memory_limit', '2G'); 
date_default_timezone_set('UTC');
$pages_controllers = scandir('controllers/');

$nombre = count($pages_controllers);
//echo $nombre;

for ($i=2; $i < $nombre; $i++) { 

	$page = $pages_controllers[$i];
	
        include 'controllers/'.$page;   
        
}



if (isset($_GET['c']) && isset($_GET['a'])) 
{
	$controller = $_GET['c'];
	$action     = $_GET['a'];
	
if (class_exists($controller, true) and method_exists($controller,$action)) 
{
	$controller = new $controller();
    $controller->$action();
} 
else 
{
	//include "erreur.php";
	       ?>
            <script type='text/javascript'>document.location.replace('<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/utilisateur/erreur');</script>
           <?php
}

} 
else
{
	//include "erreur.php";
	        ?>
            <script type='text/javascript'>document.location.replace('<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/utilisateur/erreur');</script>
            <?php
}






?>