<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	session_start();
?>

<?php
	#error_reporting(E_ALL);
	
	if(isset($_GET['col_group_id'])) {
		// get unit id
		$column_group_id = (int) strip_tags($_GET['col_group_id']);
		$column_group_id = mysqli_escape_string($connect_macrostrat,$column_group_id);
		
		// check if column_group_id is in units table
		$q = "SELECT id FROM col_groups WHERE id=$column_group_id";
		if(mysqli_num_rows(mysqli_query($connect_macrostrat, $q))==0) {
			$_SESSION['error'] = "Column group not found";
			page_top();
			redirect_page(0, 'error', ''); 
			page_bottom();
			exit;
		}
		
		list($polygons, $center, $matched_collections) = draw_poly($column_group_id, 'g');
		$_SESSION['polygons'] = $polygons;
		$_SESSION['center'] = $center;
		$_SESSION['matched_collections'] = $matched_collections;
			
		// get column information
		$q = "SELECT count(distinct cols.id) n_col, col_group, count(distinct occurrences.collection_no) n_collections, count(distinct units.id) n_units,
		count(distinct section_id) n_sections, count(distinct taxon_no) n_taxa, count(distinct occurrence_no) n_occur, project FROM units
		INNER JOIN cols ON cols.id=units.col_id
		INNER JOIN col_groups ON col_group_id=col_groups.id
		INNER JOIN projects ON projects.id=project_id
		LEFT OUTER JOIN pbdb_matches ON units.id=unit_id AND pbdb_matches.release_date<=now()
		LEFT OUTER JOIN pbdb.occurrences ON pbdb_matches.collection_no=occurrences.collection_no
		WHERE col_groups.id=".$column_group_id." AND status_code LIKE 'active'
		GROUP BY col_groups.id";
		$group_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		$n_units = $group_info['n_units'];
		
		$q = "SELECT sum(col_area) group_area FROM cols
		WHERE status_code LIKE 'active' AND col_group_id=$column_group_id";
		$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		$group_info['group_area'] = $result['group_area'];
		
		$_SESSION['project'] = array("'".$group_info['project']."'");
		make_proj_map($_SESSION['project']);
		
		// get unit ids for column
		$q = "SELECT units.id FROM units 
		INNER JOIN cols ON cols.id=col_id
		INNER JOIN col_groups ON col_groups.id=col_group_id
		WHERE col_groups.id=$column_group_id AND status_code LIKE 'active'";
		$units = mysqli_query($connect_macrostrat, $q);
		while($result=mysqli_fetch_assoc($units)) $unit_id[] = $result['id'];
		mysqli_free_result($units);
		
		// load header
		require_once('macro_header_map.html');
		echo "<div class=main>";
			if(isset($_SESSION['project'])) {
				echo "<div class=col_header>
					<h2>".$group_info['col_group']."</h2>
				</div>
				
				<div class=proj_icon>
					<img src='images/proj_icon.png'>
				</div>";
			} else {
				echo "<h2>".$group_info['col_name']."</h2><h3 id=center>".$group_info['col_group']." column ".number_format($group_info['col'])."</h3>";
			}
				echo "<div id=info_wrapper>
				<div id=map style='width: 700px; height: 450px;'></div>";			
				
				// unit info bar codes
				echo "<div class=bar_code>";
					bar_codes($column_group_id, 'g');
				echo "</div>";
				
				// unit stats
				echo "<div class=col_stat>
					<h3>Summary Statistics</h3>
					<table>
						<tr><td id=stat_left>".number_format($group_info['n_col'])."</td><td id=stat_right>Columns</td></tr>
						<tr><td id=stat_left>".number_format($group_info['group_area'])."</td><td id=stat_right>Area (km<sup>2</sup>)</td></tr>
						<tr><td id=stat_left>".number_format($group_info['n_units'])."</td><td id=stat_right>Units</td></tr>
						<tr><td id=stat_left>".number_format($group_info['n_sections'])."</td><td id=stat_right>Gap-Bound Packages</td></tr>
						<tr><td id=stat_left>".number_format($group_info['n_collections'])."</td><td id=stat_right>Fossil Collections</td></tr>
						<tr><td id=stat_left>".number_format($group_info['n_occur'])."</td><td id=stat_right>Fossil Occurrences</td></tr>
						<tr><td id=stat_left>".number_format($group_info['n_taxa'])."</td><td id=stat_right>Fossil Taxa</td></tr>
					</table>
				</div>
			</div>";
				
			info_time_scale($unit_id);
				
			echo "<div id=clear></div>";
	} else {
		redirect_page(0, 'search_form', ''); 
		page_bottom();
		exit;
	}
?>

<?php 
	require_once('macro_footer.html');
	exit();
?>
