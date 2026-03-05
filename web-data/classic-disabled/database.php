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
	<div class=main>
		<h1>Out of sight, but not out of mind.</h1>
		<div id=center><img src='images/schema.gif'></div>

		<div id=center><big>Good database design means speed, scalability, and adaptability.  Macrostrat combines near normal-form with a sound data
		structure that makes it easy to integrate and analyze diverse datasets.</big></div>

		<hr>

		<div id=db_box>
			<h3>Open access, down to the fundamental tech.</h3>
			<div>Macrostrat was built not just for number crunching, but to make exploring and using geological data easy.&nbsp;&nbsp;Openness starts with
			the user interface and extends right down to the command line.&nbsp;&nbsp;Macrostrat is 100% powered by open source software.<br>
			<img src='images/opensources.gif'></div>
		</div>

		<div id=db_box>
			<h3>Advantages of easy access include easy fixes.</h3>
			<div>Being able to see the rock record in a whole new way is fun, but the real point of Macrostrat is to make the data better for teaching
			and research.&nbsp;&nbsp;See something that you know is wrong?&nbsp;&nbsp;Don’t complain, help us make it right!  It’ll soon be fast and easy.<br>
			<img src='images/construction.gif'></div>
		</div>

		<div id=db_box>
			<h3>Seamless integration with new and existing datasets.</h3>
			<div>Macrostrat was created to leverage modern database and internet technology and to capitalize on a large initial dataset.&nbsp;&nbsp;But it doesn’t
			stop there.&nbsp;&nbsp;Have some coordinates and an age or a lithostratigraphic name?&nbsp;&nbsp;Integration can be fast and easy with no change to the data.<br>
			<img src='images/integrated.gif'></div>
		</div>

		<div id=db_box>
			<h3>Room for expansion.&nbsp;&nbsp;Lots and lots of expansion.</h3>
			<div>Of course we like the data now in Macrostrat, but they are really only a scaffold.&nbsp;&nbsp;One of the principal goals of this website is to provide
			the tools that are necessary to easily and rapidly fill in all of the geographic holes and to expand into new regions.&nbsp;&nbsp;You can pitch in!<br>
			<img src='images/help.gif' height='90'></div>
		</div>

		<div id=clear></div>
	</div>"
?>

<?php
	require_once('macro_footer.html');
	exit();
?>
