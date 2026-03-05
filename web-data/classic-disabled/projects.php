<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	session_start();
?>

<?php
	#error_reporting(E_ALL);
	
	// connect to PBDB
	$connect_pbdb = @mysqli_connect (DB_HOST, DB_USER, DB_PASSWORD, DB_NAME_PBDB) 
		OR die ('Could not connect to PBDB via MySQL: ' . mysqli_connect_error() );
	
	// connect to Macrostrat
	$connect_macrostrat = @mysqli_connect (DB_HOST, DB_USER, DB_PASSWORD, DB_NAME_MACROSTRAT) 
		OR die ('Could not connect to Macrostrat via MySQL: ' . mysqli_connect_error() );
		
	// get projects info
	$q = "SELECT project, count(distinct units.id) n_units, count(distinct section_id) n_packages, count(distinct col_id) n_cols FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN projects ON projects.id=project_id
	WHERE status_code LIKE 'active' OR project LIKE 'Australia'
	GROUP BY project
	ORDER BY project, units.id";
	$proj_info = mysqli_query($connect_macrostrat, $q);
	while($row = mysqli_fetch_assoc($proj_info)) {
		$n_units[] = $row['n_units'];
		$n_cols[] = $row['n_cols'];
		$project[$row['project']] = $row;
	}
	$n_units = array_sum($n_units);
	$n_cols = array_sum($n_cols);

	// get North America Map Info
	$q = "SELECT cols.id FROM cols INNER JOIN projects ON projects.id=project_id 
	WHERE project LIKE 'North America' AND status_code LIKE 'active'";
	$no_am = mysqli_query($connect_macrostrat, $q);
	while ($row=mysqli_fetch_assoc($no_am)) $col_id[] = $row['id'];
	mysqli_free_result($no_am);
	list($column_marker, $center) = draw_project_google($col_id);
	$_SESSION['na_column_marker'] = $column_marker; 
	$_SESSION['na_center'] = $center; 
	unset($col_id);
	unset($column_marker);
	unset($center);

	// get New Zealand map info
	$q = "SELECT cols.id FROM cols INNER JOIN projects ON projects.id=project_id 
	WHERE project LIKE 'New Zealand' AND status_code LIKE 'active'";
	$nz = mysqli_query($connect_macrostrat, $q);
	while ($row=mysqli_fetch_assoc($nz)) $col_id[] = $row['id'];
	mysqli_free_result($nz);
	list($column_marker, $center) = draw_project_google($col_id);
	$_SESSION['nz_column_marker'] = $column_marker;
	$_SESSION['nz_center'] = $center;
	unset($col_id);
	unset($column_marker);
	unset($center);
	
	// get Deep Sea map info
	$q = "SELECT cols.id FROM cols INNER JOIN projects ON projects.id=project_id 
	WHERE project LIKE 'Deep Sea' AND status_code LIKE 'active'";
	$ds = mysqli_query($connect_macrostrat, $q);
	while ($row=mysqli_fetch_assoc($ds)) $col_id[] = $row['id'];
	mysqli_free_result($ds);
	list($column_marker, $center) = draw_project_google($col_id);
	$_SESSION['ds_column_marker'] = $column_marker;
	$_SESSION['ds_center'] = $center;
	unset($col_id);
	unset($column_marker);
	unset($center);
	
	// get Caribbean map info
	$q = "SELECT cols.id FROM cols INNER JOIN projects ON projects.id=project_id 
	WHERE project LIKE 'Caribbean' AND status_code LIKE 'active'";
	$ds = mysqli_query($connect_macrostrat, $q);
	while ($row=mysqli_fetch_assoc($ds)) $col_id[] = $row['id'];
	mysqli_free_result($ds);
	list($column_marker, $center) = draw_project_google($col_id);
	$_SESSION['cb_column_marker'] = $column_marker;
	$_SESSION['cb_center'] = $center;
	unset($col_id);
	unset($column_marker);
	unset($center);
	
	// get Australia map info
	$q = "SELECT cols.id FROM cols INNER JOIN projects ON projects.id=project_id 
	WHERE project LIKE 'Australia' AND status_code LIKE 'active'";
	$ds = mysqli_query($connect_macrostrat, $q);
	while ($row=mysqli_fetch_assoc($ds)) $col_id[] = $row['id'];
	mysqli_free_result($ds);
	list($column_marker, $center) = draw_project_google($col_id);
	$_SESSION['au_column_marker'] = $column_marker;
	$_SESSION['au_center'] = $center;
	unset($col_id);
	unset($column_marker);
	unset($center);
		
	require_once('macro_header_map2.html');
	
	echo "<!-- Main body  -->
	<div class=main align=center>
		<h1>Strength in numbers.</h1>
		<h3 id=center>With ".number_format($n_units)." rock units from ".number_format($n_cols)." geographic regions, Macrostrat is off to a good start.</h3>
		<div class=third>
			<h2><a href='index.php'>Here Now!</a></h2>
			<div id=map_na style='width: 323px; height:275px;'></div>
			<h3 id=center>North America</h3>
			<div id=center>".number_format($project['North America']['n_units'])." units, ".number_format($project['North America']['n_packages'])." packages, ".number_format($project['North America']['n_cols'])." columns</div>
			<div class=proj_box>
				<h3>COSUNA and the GSC led the way, Macrostrat has followed.</h3>
				<div>In the 1970s, the Geological Survey of Canada published a series of four correlation charts for the entire country. All rocks known at the 
				time were included in a single, unifying body of knowledge.  The American Association of Petroleum Geologists was impressed and launched COSUNA.  
				These two ground-breaking initiatives serve as the starting point for Macrostrat North America.  Building  and improving on this superb starting 
				point and creating COSUNA II is what this is all about.</div>
			</div>
			<div id=center>
				<a href='http://gsc.nrcan.gc.ca/index_e.php' target=blank><img src='images/GSC_logo.gif'></a>
				<a href='http://www.aapg.org' target=blank><img src='images/AAPG_logo.gif'></a>
				<!--<a href='http://www.geosociety.org' target=blank><img src='images/GoM_Cover.gif'></a>-->
			</div>
		</div>		
		<div class=third>
			<h2><a href='index.php'>Here Now!</a></h2>
			<div id=map_nz style='width: 323px; height:275px;'></div>
			<h3 id=center>New Zealand</h3>
			<div id=center>".number_format($project['New Zealand']['n_units'])." units, ".number_format($project['New Zealand']['n_packages'])." packages, ".number_format($project['New Zealand']['n_cols'])." columns</div>
			<div class=proj_box>
				<h3>Bringing it all together, Kiwi style, means high-density knowledge.</h3>
				<div>Few other regions in the world have a greater density of highly-organized geoinformatics than New Zealand, all thanks to The Institute
				of Geological and Nuclear Sciences (GNS). Making sense of all that information might be tough, but P.R. King and colleagues brilliantly
				integrated two decades of stratigraphic work and analysis in their \"Cretaceous to Recent sedimentary patterns in New Zealand.\"  This
				unparalleled compilation is the rich starting point for Macrostrat New Zealand.</div>
			</div>
			<div id=center>
				<a href='http://www.gns.cri.nz/' target=blank><img src='images/GNS_logo.gif'></a>
				<a href='http://www.gns.cri.nz/Home/Products/Publications-for-Sale/Folio-Poster-Series#folio1' target=blank><img src='images/CRSPNZ_cover.gif'></a>
			</div>
		</div>
		
		<div class=third>
			<h2><a href='index.php'>Here Now!</a></h2>
			<div id=map_ds style='width: 323px; height:275px;'></div>
			<h3 id=center>Deep Sea</h3>
			<div id=center>".number_format($project['Deep Sea']['n_units'])." units, ".number_format($project['Deep Sea']['n_packages'])." packages, ".number_format($project['Deep Sea']['n_cols'])." columns</div>
			<div class=proj_box>
				<h3>Offshore drilling was revolutionary, Macrostrat is evolutionary.</h3>
				<div>Few advances in geoscience have had a bigger impact than the three major offshore drilling initiatives (IODP, DSDP, ODP).
				Originally launched to find evidence for sea floor spreading, offshore drilling is now one of the major research tools for paleoclimatology,
				tectonics, and geophysics.  Macrostrat Deep Sea aims to bring this body of knowledge together into an interactive, quantiative tool.
				Emphasis is now on sediments, but like all missions, that too will evolve.</div>
			</div>
			<div id=center>
				<a href='http://www.iodp.org/' target=blank><img src='images/IODP_logo.gif'></a>
				<a href='http://www.deepseadrilling.org/' target=blank><img src='images/DSDP_logo.gif'></a>
				<a href='http://www.odplegacy.org/' target=blank><img src='images/ODP_logo.gif'></a>
			</div>
		</div>

		<div id=clear></div>
	</div>
	
	<!-- Second row -->
	<div style='padding: 0px 166px 0px 166px'>
		<div class=third>
			<h2><a href='index.php'>Here Now!</a></h2>
			<div id=map_cb style='width: 323px; height:275px;'></div>
			<h3 id=center>Caribbean</h3>
			<div id=center>".number_format($project['Caribbean']['n_units'])." units, ".number_format($project['Caribbean']['n_packages'])." packages, ".number_format($project['Caribbean']['n_cols'])." columns</div>
			<div class=proj_box>
				<h3>Active margins, meet coral reefs, coral reefs, meet Macrostrat.</h3>
				<div>Correlation charts were published for the Caribbean region in the late 1980s and early 90s as part of the Geological Survey of America's 
				<em>Decade of North America Geology</em>. These charts help expand Macrostrat's spatial coverage to include the complex geology of the circum-Caribbean Basin, 
				where active-margin plate tectonics and impressive biodiversity collide.</div>
			</div>
			<div id=center>
				<a href='http://www.geosociety.org' target=blank><img src='images/carib_cover.gif'></a>
			</div>
		</div>		
		<div class=third>
			<h2>Coming Soon!</h2>
			<div id=map_au style='width: 323px; height:275px;'></div>
			<h3 id=center>Australia</h3>
			<div id=center>".number_format(0)." units, ".number_format(0)." packages, ".number_format(0)." columns</div>
			<div class=proj_box>
				<h3>On its way up, Macrostrat is going down under.</h3>
				<div>Australia has a very different tectonic history than North America and many other continents, and soon the data and tools will be available for you to determine exactly how the rock 
				record of Australia has evolved as a result.  The data are many, and we are working hard to make them available to you soon.  Stay tuned and watch as the dataset grows!</div>
			</div>
			<div id=center>
				<a href='http://www.tscreator.com' target=blank><img src='images/construction.gif'></a>
			</div>
		</div>
	</div>"	
?>		

<?php 
	require_once('macro_footer.html');
	exit();
?>