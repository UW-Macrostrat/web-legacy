<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	
	// if no search has been done, redirect to home page
	session_start();
	if(isset($_SESSION['error'])==FALSE) {
		redirect_page(0, 'search_form', ''); exit;
	}
?>

<?php
	#error_reporting(E_ALL);
		
	// load header
	require_once('macro_header.html');
	
	echo "<div class=thin_bg>
		<h1>Error: ".$_SESSION['error']."!</h1>
		<h2>
			<a href='search_form.php'>Search Again</a>
		</h2>
	</div>";
	unset($_SESSION['error'])
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>