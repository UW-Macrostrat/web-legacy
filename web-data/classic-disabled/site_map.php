<?php
	//error_reporting(E_ALL);

	require_once('macro_header.html');
		
	echo "<!-- Main body  -->
	<div class=short_bg>
		<h1>Site Map</h1>
		
		<UL>
			<li><a href='index.php'>Macrostrat Home</a></li>
			<li><a href='unit_info.php?unit_id=6122'>Unit View</a></li>
			<li><a href='unit_info.php?name_id=1985'>Unit Name View</a></li>
			<li><a href='column_info.php?col_id=187'>Column View</a></li>
			<li><a href='search_form.php'>Search</a></li>
			<li><a href='about.php'>About Macrostrat</a></li>
			<li><a href='database.php'>The Database</a></li>
			<li><a href='projects.php'>Macrostrat Projects</a></li>
			<li><a href='time_scale.php'>Timescales</a></li>
			<li><a href='publications.php'>Publications</a></li>
			<li><a href='contact.php'>Contact Us</a></li>
		</UL>
		
	</div>"
?>		

<?php 
	require_once('macro_footer.html');
	exit();
?>