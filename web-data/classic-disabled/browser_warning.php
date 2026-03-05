<?php
	#error_reporting(E_ALL);
	
	$track_page=0;
	
	// load header
	require_once('macro_header.html');
	
	echo "<div class=thin_bg>
		<h1>Welcome to Macrostrat!</h1>
		<h2>You are using an unsupported browser</h2>
		
		<div style='margin: 20px;'>The Macrostrat website is still in development and at this point there is limited browser support.  
		The preffered browser is Safari, but Firefox works well too.  Browsers like Internet Explorer and Opera are very slow in executing 
		Javascrips, which drive the Google Maps interface throughouth the Macrostrat site.  As the Google Maps interface is key to an engaging and fun 
		Macrostrat experience, we strongly encourage you to use either Safari or Firefox.  Firefox is a free web browser and a link is below.  Thank you 
		for your understanding and we hope to soon have much broader browser support.</div>
	
		<h2><a href='http://www.mozilla.com/en-US/firefox/firefox.html'>Mozilla Firefox</a></h2>
		
	</div>";
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>