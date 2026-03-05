<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	session_start();
?>

<?php
	//error_reporting(E_ALL);	
	if(isset($_SESSION['geomaps_proj'])===FALSE) $_SESSION['geomaps_proj'] = '2005 Geologic Map of North America';

	// page to display if unit_id is set
	if(isset($_GET['unit_id'])) {
		$unit_id = (int) strip_tags($_GET['unit_id']);
		$unit_id = mysqli_escape_string($connect_macrostrat,$unit_id);
		
		// check if unit_id is in units table
		$q = "SELECT id FROM units WHERE id=$unit_id";
		if(mysqli_num_rows(mysqli_query($connect_macrostrat, $q))==0) {
			$_SESSION['error'] = "Unit id not found";
			page_top();
			redirect_page(0, 'error', '');
			page_bottom();
			exit;
		}
		
		// get unit info
		$q = "SELECT units.id, section_id, col_id, units.strat_name orig_name, strat_names.id strat_id, strat_names.strat_name, rank, col_id, col_name, 
		col, col_group, col_area, project, timescale, max.interval_name max_int, max.age_bottom, min.interval_name min_int, min.age_top, 
		count(distinct collections.collection_no) n_pbdb FROM units 
		INNER JOIN intervals max ON FO=max.id
		INNER JOIN intervals min ON LO=min.id
		INNER JOIN cols ON cols.id=col_id
		INNER JOIN col_groups ON col_groups.id=col_group_id
		INNER JOIN projects ON project_id=projects.id
		INNER JOIN timescales ON timescales.id=timescale_id
		LEFT OUTER JOIN pbdb_matches ON pbdb_matches.unit_id=units.id 
		LEFT OUTER JOIN pbdb.collections ON pbdb_matches.collection_no=collections.collection_no AND pbdb_matches.release_date <= now()
		LEFT OUTER JOIN unit_strat_names ON unit_strat_names.unit_id=units.id
		LEFT OUTER JOIN strat_names ON strat_names.id=strat_name_id
		WHERE units.id = ".$unit_id." AND status_code LIKE 'active'
		GROUP BY units.id";
		$unit_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		if(is_null($unit_info['strat_name'])) {
			$unit_name = $unit_info['orig_name'];
		} else {
			$strat_name_id = $unit_info['strat_id'];
			$name_temp = strat_hierarchy_up($strat_name_id);
			$unit_name = implode(" - ",array_reverse(explode(" - ",$name_temp[$strat_name_id])));
		}
		if(isset($_SESSION['project'])===FALSE) $_SESSION['project'] = array("'".$unit_info['project']."'");
		make_proj_map($_SESSION['project']);
		$unit_scaler = 1.5;
		
		$unit_name=preg_replace('/Fm/','Formation',$unit_name);
		$unit_name=preg_replace('/Gp/','Group',$unit_name);
		$unit_name=preg_replace('/Mbr/','Member',$unit_name);
		
		// get map polygons		
#		$q = "SELECT geopolys.id, geopoly_area FROM units
#		INNER JOIN cols ON cols.id=units.col_id
#		INNER JOIN col_areas ON cols.id=col_areas.col_id
#		INNER JOIN unit_liths ON units.id=unit_liths.unit_id
#		INNER JOIN liths ulith ON ulith.id=unit_liths.lith_id
#		INNER JOIN intervals ub ON ub.id=FO
#		INNER JOIN intervals ut ON ut.id=LO
#		INNER JOIN geomaps.geopolys ON MBRIntersects(col_areas.col_area, geopoly)
#		INNER JOIN geomaps.geometa ON geopolys.geometa_id=geometa.id
#		INNER JOIN geomaps.geometa_intervals ON geometa_intervals.geometa_id=geometa.id
#		INNER JOIN geomaps.projects ON projects.id = geopolys.project_id
#		INNER JOIN geomaps.geopoly_liths ON geopoly_liths.geometa_id=geometa.id
#		INNER JOIN liths ON liths.id=geopoly_liths.lith_id
#		INNER JOIN intervals ON intervals.id=interval_id
#		WHERE units.id LIKE ".$unit_id." AND intervals.age_bottom > ut.age_top AND intervals.age_top < ub.age_bottom 
#		AND ulith.lith_class LIKE liths.lith_class AND project LIKE '".$_SESSION['geomaps_proj']."' 
#		GROUP BY geopolys.id
#		ORDER BY geopoly_area DESC
#		LIMIT ".$map_limit; //echo $q."<br>";
#		$map_info = mysqli_query($connect_macrostrat, $q);
#		if(mysqli_num_rows($map_info)>0) {
#			while($row = mysqli_fetch_assoc($map_info)) {
#				$map_polygon[] = $row['id'];
#				$map_area[] = $row['geopoly_area'];
#			}
#		} else {
#			$map_polygon = NULL;
#		}
#		mysqli_free_result($map_info);

		list($polygons, $center, $matched_collections, $pbdb_limited) = draw_poly($unit_id, 'u', $show_pbdb=TRUE, $col_id=NULL, $map_zoom=NULL, $adjacent=TRUE, $outcrop=$map_polygon);
		$_SESSION['polygons'] = $polygons;
		$_SESSION['center'] = $center;
		$_SESSION['matched_collections'] = $matched_collections;
		
		// load header
		require_once('macro_header_map.html');		
		
		echo "<!-- Main body  -->
		<div class=main>";
			if(isset($_SESSION['project'])) {
				echo "<div class=col_header>
				<h2>$unit_name</h2>
				<h3 id=center><a href='column_info.php?col_id=$unit_info[col_id]'>$unit_info[col_name]: $unit_info[col_group] column ".number_format($unit_info['col'])."</a></h3>";
				if(is_null($pbdb_limited)==FALSE) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
				echo "</div>";
				
				echo "<div class=proj_icon>
					<img src='images/proj_icon.png'>
				</div>";
			} else {
				echo "<h2>$unit_name</h2>
				<h3 id=center><a href='column_info.php?col_id=$unit_info[col_id]'>$unit_info[col_name]: $unit_info[col_group] column ".number_format($unit_info['col'])."</a></h3>";				
				if(is_null($pbdb_limited)==FALSE) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
			}
			echo "<div id=info_wrapper>
			<div id=map style='width: 700px; height: 450px;'></div>";			
			
			// unit info bar codes
			echo "<div class=bar_code>";
				bar_codes($unit_id, 'u');
			echo "</div>";
			
			// unit stats
			echo "<div class=col_stat>
				<h3>Summary Statistics</h3>
				<table>
					<tr><td id=stat_left>".number_format($unit_info['col_area'])."</td><td id=stat_right>Total Area (km<sup>2</sup>)</td></tr>";
					if(is_null($map_polygon)===FALSE) echo "<tr><td id=stat_left>".number_format(array_sum($map_area))."</td><td id=stat_right>Outcrop Area (km<sup>2</sup>)</td></tr>";
					echo "<tr><td id=stat_left>".number_format($unit_info['age_bottom']-$unit_info['age_top'],2)."</td><td id=stat_right>Duration (Ma)</td></tr>
					<tr><td id=stat_left>".$unit_info['n_pbdb']."</td><td id=stat_right>Fossil Collections</td></tr>
				</table>
			</div>
		</div>";
		
		info_time_scale($unit_id);
		echo "<div id=clear></div>";
		
		if(is_null($unit_info['strat_id'])==FALSE) {
			// strat hierarchy table
			strat_hierarchy_table($unit_info['strat_id']);
		}
			
	
	// if name id is set
	} else if(isset($_GET['name_id'])) {
		$name_id = (int) strip_tags($_GET['name_id']);
		$name_id = mysqli_escape_string($connect_macrostrat,$name_id);
		
		// check if name_id is in units table
		$q = "SELECT id FROM strat_names WHERE id=$name_id";
		if(mysqli_num_rows(mysqli_query($connect_macrostrat, $q))==0) {
			$_SESSION['error'] = "Stratigraphic name id not found";
			page_top();
			redirect_page(0, 'error', '');
			page_bottom();
			exit;
		}
		
		$name_temp = strat_hierarchy_up($name_id);
		$unit_name = implode(" - ",array_reverse(explode(" - ",$name_temp[$name_id])));
		
		$children = implode(",", strat_hierarchy_down($name_id)); 
		
		// name info
		$q = "SELECT * FROM strat_names WHERE id IN ($children)";
		$name_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		
		// get unit info
		$q = "SELECT units.id, section_id, col_id, units.strat_name orig_name, strat_names.id strat_id, strat_names.strat_name, rank, col_id, 
		project, timescale, max.interval_name max_int, max.age_bottom, min.interval_name min_int, min.age_top FROM units 
		INNER JOIN intervals max ON FO=max.id
		INNER JOIN intervals min ON LO=min.id
		INNER JOIN cols ON cols.id=col_id
		INNER JOIN col_groups ON col_groups.id=col_group_id
		INNER JOIN projects ON project_id=projects.id
		INNER JOIN timescales ON timescales.id=timescale_id
		INNER JOIN unit_strat_names ON unit_strat_names.unit_id=units.id
		INNER JOIN strat_names ON strat_names.id=strat_name_id
		WHERE strat_names.id IN (".$children.") AND status_code LIKE 'active'
		GROUP BY units.id";
		$units = mysqli_query($connect_macrostrat, $q);
		$n_units = mysqli_num_rows($units);
		
		$unit_info['age_bottom'] = 0;
		$unit_info['age_top'] = 4000;
		while($row = mysqli_fetch_assoc($units)) {
			$unit_id[] = $row['id'];
			$col_id[] = $row['col_id'];
			$duration[] = $row['age_bottom'] - $row['age_top'];
			if($row['age_top'] < $unit_info['age_top']) $unit_info['age_top'] = $row['age_top'];
			if($row['age_bottom'] > $unit_info['age_bottom']) $unit_info['age_bottom'] = $row['age_bottom'];
		}
		$col_id = implode(",", array_unique($col_id));
		
		// column information
		$q = "SELECT * FROM cols WHERE id IN ($col_id)";
		$columns = mysqli_query($connect_macrostrat, $q);
		$n_col = mysqli_num_rows($columns);
		while($row = mysqli_fetch_assoc($columns)) {
			$col_area[] = $row['col_area'];
		}
		
		// pbdb information
		$q = "SELECT count(distinct taxon_no) n_taxa, count(distinct pbdb_matches.collection_no) n_collections FROM pbdb_matches
		INNER JOIN units ON units.id=unit_id
		INNER JOIN pbdb.collections ON collections.collection_no=pbdb_matches.collection_no
		INNER JOIN pbdb.occurrences ON pbdb_matches.collection_no=occurrences.collection_no
		WHERE units.id IN (".implode(",",$unit_id).") AND pbdb_matches.release_date <= now()";
		$pbdb_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q)); 
		
		
		// get map polygons		
#		$q = "SELECT geopolys.id, geopoly_area FROM units
#		INNER JOIN cols ON cols.id=units.col_id
#		INNER JOIN col_areas ON cols.id=col_areas.col_id
#		INNER JOIN unit_liths ON units.id=unit_liths.unit_id
#		INNER JOIN liths ulith ON ulith.id=unit_liths.lith_id
#		INNER JOIN intervals ub ON ub.id=FO
#		INNER JOIN intervals ut ON ut.id=LO
#		INNER JOIN geomaps.geopolys ON MBRIntersects(col_areas.col_area, geopoly)
#		INNER JOIN geomaps.geometa ON geopolys.geometa_id=geometa.id
#		INNER JOIN geomaps.geometa_intervals ON geometa_intervals.geometa_id=geometa.id
#		INNER JOIN geomaps.projects ON projects.id = geopolys.project_id
#		INNER JOIN geomaps.geopoly_liths ON geopoly_liths.geometa_id=geometa.id
#		INNER JOIN liths ON liths.id=geopoly_liths.lith_id
#		INNER JOIN intervals ON intervals.id=interval_id
#		WHERE units.id IN (".implode(",",$unit_id).") AND intervals.age_bottom > ut.age_top AND intervals.age_top < ub.age_bottom 
#		AND ulith.lith_class LIKE liths.lith_class AND project LIKE '".$_SESSION['geomaps_proj']."' 
#		GROUP BY geopolys.id
#		ORDER BY geopoly_area DESC
#		LIMIT ".$map_limit; //echo $q."<br>";
#		$map_info = mysqli_query($connect_macrostrat, $q);
#		if(mysqli_num_rows($map_info)>0) {
#			while($row = mysqli_fetch_assoc($map_info)) {
#				$map_polygon[] = $row['id'];
#				$map_area[] = $row['geopoly_area'];
#			}
#		} else {
#			$map_polygon = NULL;
#		}
#		mysqli_free_result($map_info);
		
		list($polygons, $center, $matched_collections, $pbdb_limited) = draw_poly($unit_id, 'u', $show_pbdb=TRUE, $col_id=NULL, $map_zoom=NULL, $adjacent=TRUE, $outcrop=$map_polygon);
		$_SESSION['polygons'] = $polygons;
		$_SESSION['center'] = $center;
		$_SESSION['matched_collections'] = $matched_collections;
		
		// load header
		require_once('macro_header_map.html');
		
		$unit_name=preg_replace('/Fm/','Formation',$unit_name);
		$unit_name=preg_replace('/Gp/','Group',$unit_name);
		$unit_name=preg_replace('/Mbr/','Member',$unit_name);
				
		echo "<!-- Main body  -->
		<div class=main>";
			if(isset($_SESSION['project'])) {
				echo "<div class=col_header>
				<h2>$unit_name</h2>";
				if(is_null($pbdb_limited)==FALSE) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
				echo "</div>
				
				<div class=proj_icon>
					<img src='images/proj_icon.png'>
				</div>";
			} else {
				echo "<h2>$unit_name</h2>";
				if(is_null($pbdb_limited)==FALSE) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
			}
			echo "<div id=info_wrapper>
			<div id=map style='width: 700px; height: 450px;'></div>";			
			
			// unit info bar codes
			echo "<div class=bar_code>";
				bar_codes($unit_id, 'u');
			echo "</div>";
			
			// unit stats
			echo "<div class=col_stat>
				<h3>Summary Statistics</h3>
				<table>
					<tr><td id=stat_left>$n_units</td><td>Rock Units</td></tr>
					<tr><td id=stat_left>$n_col</td><td>Columns</td></tr>
					<tr><td id=stat_left>".number_format(array_sum($col_area))."</td><td id=stat_right>Total Area (km<sup>2</sup>)</td></tr>";
					if(is_null($map_polygon)===FALSE) echo "<tr><td id=stat_left>".number_format(array_sum($map_area))."</td><td id=stat_right>Outcrop Area (km<sup>2</sup>)</td></tr>";
					echo "<tr><td id=stat_left>".number_format(array_sum($duration)/$n_units,2)."</td><td id=stat_right>Mean Duration (Ma)</td></tr>
					<tr><td id=stat_left>$pbdb_info[n_collections]</td><td id=stat_right>Fossil Collections</td></tr>
					<tr><td id=stat_left>$pbdb_info[n_taxa]</td><td id=stat_right>Fossil Taxa<td></td></tr>
				</table>
			</div>
		</div>";
		
		info_time_scale($unit_id);

		// strat hierarchy table
		strat_hierarchy_table($name_id);

		mysqli_free_result($units);
		mysqli_free_result($columns);
	
	// no unit or strat names set
	} else {
		$_SESSION['error'] = "There are no units that matched your query";
		page_top();
		redirect_page(0, 'error', '');
		page_bottom();
		exit;
	}
		
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>