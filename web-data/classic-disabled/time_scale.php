<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	require_once('macro_header.html');
	if(isset($_SESSION)==FALSE) {
		session_start();
	}
?>

<?php
	//error_reporting(E_ALL);	
	echo "<div class=thin_bg><br><h1>Coming Soon!</h1><br></div>";
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>