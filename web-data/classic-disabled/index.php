<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	session_start();
	
#	$browser = browser_info();
#	if(isset($browser['safari'])==FALSE && isset($browser['firefox'])==FALSE) {
#		redirect_page(0, 'browser_warning', '');
#		exit;
#	}
?>

<?php
	//#error_reporting(E_ALL);
	
	$track_page = 1;
	if(isset($_SESSION['project'])) unset($_SESSION['project']);
	
	// get basic database stats
	$q = "SELECT project, COUNT(distinct section_id), COUNT(distinct units.id), COUNT(distinct collection_no) FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN projects ON projects.id=project_id
	LEFT OUTER JOIN pbdb_matches ON unit_id=units.id
	WHERE project IN ('North America','New Zealand','Caribbean','Deep Sea') and status_code='active'
	GROUP BY project_id ORDER BY field(project, 'North America','Caribbean','New Zealand','Deep Sea')";
	$result = mysqli_query($connect_macrostrat, $q);
	$db_stat=mysqli_fetch_array($result);
	$stat_proj = $db_stat[0];
	$rand_stat[0] = number_format($db_stat[2],0,'.',',')." lithostratigraphic rock units in ".$stat_proj;
	$rand_stat[1] = number_format($db_stat[1],0,'.',',')." gap-bound rock packages in ".$stat_proj;
	$rand_stat[2] = number_format($db_stat[3],0,'.',',')." Paleobiology Database collections matched to rock units in ".$stat_proj;
	$db_stat=mysqli_fetch_array($result);
	$stat_proj = $db_stat[0];
	$rand_stat[3] = number_format($db_stat[2],0,'.',',')." lithostratigraphic rock units in ".$stat_proj;
	$rand_stat[4] = number_format($db_stat[1],0,'.',',')." gap-bound rock packages in ".$stat_proj;
	$rand_stat[5] = number_format($db_stat[3],0,'.',',')." Paleobiology Database collections matched to rock units in ".$stat_proj;
	$db_stat=mysqli_fetch_array($result);
	$stat_proj = $db_stat[0];
	$rand_stat[6] = number_format($db_stat[2],0,'.',',')." lithostratigraphic rock units in ".$stat_proj;
	$rand_stat[7] = number_format($db_stat[1],0,'.',',')." gap-bound rock packages in ".$stat_proj;
	$rand_stat[8] = number_format($db_stat[3],0,'.',',')." Paleobiology Database collections matched to rock units in ".$stat_proj;
	$db_stat=mysqli_fetch_array($result);
	$stat_proj = $db_stat[0];
	$rand_stat[9] = number_format($db_stat[2],0,'.',',')." sedimentary units in ".$stat_proj;
	$rand_stat[10] = number_format($db_stat[1],0,'.',',')." gap-bound sediment packages in ".$stat_proj;
	$rand_stat[11] = number_format($db_stat[3],0,'.',',')." Paleobiology Database collections matched to rock units in ".$stat_proj;
	mysqli_free_result($result);
	
	// select random package
	$q = "SELECT section_id, col_id, col, col_group FROM units 
	INNER JOIN intervals ON LO=intervals.id
	INNER JOIN cols ON col_id=cols.id
	INNER JOIN col_groups ON col_group_id=col_groups.id
	INNER JOIN projects ON projects.id=project_id
	LEFT OUTER JOIN unit_contacts ON unit_contacts.unit_id=units.id AND contact LIKE '%lateral%'
	WHERE project IN ('North America','Caribbean') AND status_code LIKE 'active'
	GROUP BY section_id
	HAVING COUNT(distinct units.id)<=15 AND COUNT(distinct units.id)>2 AND MAX(age_bottom)<=542 AND MIN(age_bottom)>1.806 AND MAX(age_bottom) - MIN(age_bottom) <= 200 AND COUNT(distinct intervals.id)<=5 AND COUNT(distinct contact)=0
	ORDER BY RAND()
	LIMIT 1";
	$rand_pkg = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	
	// get count of number of occurrences
	$q = "SELECT COUNT(distinct occurrence_no) n_occur, COUNT(distinct collections.collection_no) n_coll FROM collections 
	INNER JOIN occurrences ON occurrences.collection_no=collections.collection_no
	INNER JOIN macrostrat.pbdb_matches ON pbdb_matches.collection_no=collections.collection_no
	INNER JOIN macrostrat.units ON units.id=pbdb_matches.unit_id
	WHERE section_id=".$rand_pkg['section_id'];
	$n_occur = mysqli_fetch_assoc(mysqli_query($connect_pbdb, $q));

	$col_len = mysqli_num_rows(mysqli_query($connect_macrostrat, "SELECT id FROM units WHERE section_id=".$rand_pkg['section_id']));
	
	// get section age for randomly selected unit
	$q = "SELECT MAX(max.age_bottom) max_age, MIN(min.age_top) min_age FROM units
	INNER JOIN intervals max ON FO=max.id
	INNER JOIN intervals min ON LO=min.id
	WHERE max.age_bottom<=542 AND section_id=".$rand_pkg['section_id'];
	$col_age = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	
	$column_scaler = 1.5;
	
	// get section polygon
	$q = "SELECT cols.id FROM cols 
	INNER JOIN projects ON projects.id=project_id
	INNER JOIN col_areas ON col_id=cols.id
	WHERE project  IN ('North America','Caribbean','New Zealand','Deep Sea') AND status_code='active'";
	$columns = mysqli_query($connect_macrostrat, $q);
	while ($row=mysqli_fetch_assoc($columns)) {
		$cols[] = $row['id'];
	}
	list($polygons, $center, $matched_collections) = draw_poly(array_unique($cols), 'c', FALSE, $rand_pkg['col_id'], 'front', FALSE);
	$_SESSION['polygons'] = $polygons;
	$_SESSION['center'] = $center; 
	$_SESSION['matched_collections'] = "";
	
	// lead header
	require_once('macro_header_map.html'); 

	
	echo "<!-- Main body  -->
		<div class=main>
			<div id=map></div>
			<h1>Welcome to Macrostrat.<br>(<a href='about.php'>Beta Version 0.3</a>)</h1>";							
		
		// render column
		echo "<h2 style='margin-top:15px;'><a href='column_info.php?col_id=$rand_pkg[col_id]'>".$rand_pkg['col_group']." Column ".number_format($rand_pkg['col'])."</a></h2>
		<h3 id=center>Gap-bound package # $rand_pkg[section_id]</h3>
		<div id=col_rend>";
			render_section($rand_pkg['section_id'], $column_scaler);		
		echo "</div>
		<div id='clear'></div>";
		
		// plot rest of page
		echo "</div>	
		
		<div class='db_stats'>
			<div style='float: left;'><strong>Current Database Statistics:&nbsp&nbsp</strong></div>
			<div class='gallerycontent' subject='1'>".$rand_stat[0]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[1]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[2]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[3]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[4]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[5]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[6]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[7]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[8]."</div>
			<div class='gallerycontent' subject='1'>".$rand_stat[9]."</div>
		</div>
		
		<div class='pubs'>
			<table>
				<tr>
					<td style='vertical-align: top;'><a href='publications.php'><img src='images/Nature.jpg'></a></td>
					<td>
						<h3>Most Recent Publication:</h3>
						<p>Peters, S.E, D.C.Kelly and A.Fraass. 2013. Oceanographic controls on the diversity and extinction of planktonic foraminifera. <em>Nature</em> 4932:398-401.
						<a href='http://www.nature.com/nature/journal/v493/n7432/full/nature11815.html' target=blank>[link]</a></p>
					</td>
				</tr>
			</table>
		</div>
		
		<div class=fund>
			<table>
				<tr>
					<td colspan=4><h3>Major Funding Sources:</h3></td>
				</tr>
				<tr>
					<td><a href='http://www.nsf.gov/' target=blank><img src='images/nsf.gif'></a></td>
					<td><a href='http://www.geology.wisc.edu' target=blank><img src='images/geobucky.gif'></a></td>
					<td><a href='http://portal.acs.org:80/portal/Navigate?nodeid=631' target=blank><img src='images/prf.gif'></a></td>
					<td><a href='http://www.usgs.gov/' target=blank><img src='images/usgs.gif'></a></td>
				</tr>
				<tr id=fund_capt>
					<td>EAR 0819931 EAR 0949416</td>
					<td>Cline-Dott-Pray Fund</td>
					<td>PRF 43888-G8</td>
					<td>Contract Req. 9533432</td>
				</tr>
				
			</table>
		</div>
		<div id='clear'></div>
		<div id='nsf_disclaimer'>
			Macrostrat aims to become a community resource for the addition, editing, and access of macrostratigraphic, lithological, and environmental data. 
			This site is intended to be for exploratory purposes only, it is <b>not designed to deliver the full scope of the data available</b>.  
			If you would like to use macrostratigraphic data please contact us and we will help you obtain the data you need! Please also cite this source.
		</div>
	<div id='clear'></div><div id='clear'></div>";
		
		
		mysqli_free_result($columns);
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>