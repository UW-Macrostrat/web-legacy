<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
?>

<?php
	#error_reporting(E_ALL);
	
	// connect to PBDB
	$connect_pbdb = @mysqli_connect (DB_HOST, DB_USER, DB_PASSWORD, DB_NAME_PBDB) 
		OR die ('Could not connect to PBDB via MySQL: ' . mysqli_connect_error() );
	
	// connect to Macrostrat
	$connect_macrostrat = @mysqli_connect (DB_HOST, DB_USER, DB_PASSWORD, DB_NAME_MACROSTRAT) 
		OR die ('Could not connect to Macrostrat via MySQL: ' . mysqli_connect_error() );
	
	require_once('macro_header.html');
	
	echo "<!-- Main body  -->
	<div class=thin_bg>
		<h1>Login to Macrostrat</h1>
		<h3 style='padding: 30px;'>Currently, Macrostrat does not have nor is it accepting contributing users.  In the near future, however, we hope that the database 
		will reach a structural maturity such that we can accept contributors from the geological community.  In the meantime please explore 
		the site and send us any <a href='contact.php'>comments or criticisms</a>!</h4>
	</div>"
?>		

<?php 
	require_once('macro_footer.html');
	exit();
?>