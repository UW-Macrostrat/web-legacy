<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require_once('macro_header.html');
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

	$track_page=0;

	echo "<!-- Main body  -->
	<div class=main>
		<div>
			<h1>Contact Us</h1>
		</div>
		<div id=personnel>
			<h2>Macrostrat Personnel</h2>
			<table>
				<tr>
					<td>
						<p><img src='images/peters_mug.gif'></p>
						<p><a href='http://strata.geology.wisc.edu'>Shanan E. Peters</a></p>
						<p>Database Coordinator<br>
						peters@geology.wisc.edu</p>
					</td>
					<td>
						<p><img src='images/heim_mug.gif'></p>
						<p>Noel A. Heim</p>
						<p>Researcher<br>
						nheim@geology.wisc.edu</p>
					</td>
					<td>
						<p><img src='images/kishor_mug.gif'></p>
						<p>Puneet Kishor</p>
						<p>Researcher<br>
						punkish@eidesis.org</p>
					</td>
				</tr>
			</table>
		</div>

		<div>
			<p id=center><strong>Macrostrat is based in the <a href='http://www.geology.wisc.edu' target=blank>Department of Geoscience</a> at the
			<a href='http://www.wisc.edu' target=blank>University of Wisconsin-Madison</a></strong><br>
				1215 W. Dayton Street,Madison, WI&nbsp;&nbsp;53706 &nbsp U.S.A.
			</p>
		</div>
	</div>"
?>

<?php
	require_once('macro_footer.html');
	exit();
?>
