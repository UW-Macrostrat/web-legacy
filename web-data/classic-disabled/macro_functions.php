<?php
	//make page tops and bottoms
	function page_top() {
		echo "<!DOCTYPE html PUBLIC '-//W3C//DTD XHTML 1.0 Strict//EN' 'http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd'>
		<html><head></head>";
	}
	function page_bottom() {
		echo "<body></body></html>";
	}

	# redirect to another page
	# 2003.11.10 written
	# takes redirect page name, and $_GET statement ($get="var1=value&var2=value")
	#########################################################################
	function redirect_page($d, $page, $gets) {
//		$domain='http://'.$_SERVER['HTTP_HOST'].dirname($_SERVER['PHP_SELF']).'/'.$page.'.php?'.$gets.'';
//		$source='http://'.$_SERVER['HTTP_HOST'].dirname($_SERVER['PHP_SELF']).'/scripts/javascripts.js';
		$domain='https://'.$_SERVER['HTTP_HOST'].dirname($_SERVER['PHP_SELF']).'/'.$page.'.php?'.$gets.'';
		$source='https://'.$_SERVER['HTTP_HOST'].'/classic/scripts/javascripts.js';

		echo "
				<script type='text/javascript' src='$source'>	</script>
				<script type='text/javascript'>
			<!--
				var redirect=new Redirect('$domain');
				redirect.delay($d);
				redirect.go();
			//  End -->
			</script> ";
	}


	//returns an array with the detected browser as the key, and the version as the value, and also sets 'browser' and 'version' keys
	function browser_info($agent=null) {
		// Declare known browsers to look for
		$known = array('msie', 'firefox', 'safari', 'webkit', 'opera', 'netscape','konqueror', 'gecko');

		// Clean up agent and build regex that matches phrases for known browsers
		// (e.g. "Firefox/2.0" or "MSIE 6.0" (This only matches the major and minor
		// version numbers.  E.g. "2.0.0.6" is parsed as simply "2.0"
		$agent = strtolower($agent ? $agent : $_SERVER['HTTP_USER_AGENT']);
		$pattern = '#(?<browser>' . join('|', $known) . ')[/ ]+(?<version>[0-9]+(?:\.[0-9]+)?)#';

		// Find all phrases (or return empty array if none found)
		if (!preg_match_all($pattern, $agent, $matches)) return array();

		// Since some UAs have more than one phrase (e.g Firefox has a Gecko phrase,
		// Opera 7,8 have a MSIE phrase), use the last one found (the right-most one
		// in the UA).  That's usually the most correct.
		$i = count($matches['browser'])-1;
		return array($matches['browser'][$i] => $matches['version'][$i]);
	}


	////// functions recreated through inference from Shanan's scrips

	// select single value from mysql
	function get_value_where($table, $column, $where_statement) {
		include('connect.php');

		$q = "SELECT $column FROM $table WHERE $where_statement";
		$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		return($result[$column]);
	}

	// get single row from mysql table
	function get_record($table, $column, $where_value) {
		include('connect.php');

		$q = "SELECT * FROM $table WHERE $column=$where_value";
		$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		return($result);
	}

	// 	get sheet names for a strat_name
	function get_sheets($strat_name_id) {
		include('connect.php');

		$q = "SELECT col_group FROM strat_names
		INNER JOIN unit_strat_names ON strat_names.id=strat_name_id
		INNER JOIN units ON units.id=unit_id
		INNER JOIN cols ON cols.id=col_id
		INNER JOIN col_groups ON col_groups.id=col_group_id
		WHERE strat_names.id = $strat_name_id";
		$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		return($result['col_group']);
	}

	// count rows of mysql querry
	function get_row_count($table, $where_statement) {
		include('connect.php');

		$q = "SELECT count(*) FROM $table WHERE $where_statement";
		$result = mysqli_fetch_row(mysqli_query($connect_macrostrat, $q));
		return($result[0]);
	}

	// get unit count from table with unit_id column
	function get_count($table, $column, $where_value) {
		include('connect.php');

		$q = "SELECT count(unit_id) FROM $table
		WHERE $column=$where_value";
		$result = mysqli_fetch_row(mysqli_query($connect_macrostrat, $q));
		return($result[0]);
	}
	//////


	// function for running mysql queries
	function db_connect($db, $q) {
		include('connect.php');
		if($db=='macrostrat') {
			$result = mysqli_query($connect_macrostrat, $q);
		} else if ($db == 'pbdb') {
			$result = mysqli_query($connect_pbdb, $q);
		}
		return($result);
	}


	// generate time scale for a section
	function section_ts($section_id) {
		include('connect.php');

		// get section age for selected section
		$q = "SELECT MAX(max.age_bottom) max_age, MIN(min.age_top) min_age FROM units
		INNER JOIN units_sections ON units.id=unit_id
		INNER JOIN intervals max ON FO=max.id
		INNER JOIN intervals min ON LO=min.id
		WHERE min.age_top>=0.0117 AND units_sections.section_id=".$section_id; //echo $q."<br>";
		$ts_range = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));

		// get time_scale
		$q = "SELECT project, timescale FROM units
		INNER JOIN units_sections ON units.id=unit_id
		INNER JOIN cols ON cols.id=units.col_id
		INNER JOIN projects ON projects.id=project_id
		INNER JOIN timescales ON timescales.id=timescale_id
		WHERE units_sections.section_id=".$section_id."
		GROUP BY units_sections.section_id";
		$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		if($result['project'] == 'North America') $time_scale = 'custom COSUNA';
		else $time_scale = $result['timescale'];

		if($ts_range['max_age']>542 & $ts_range['min_age']>=542) {
			$q = "SELECT interval_name, age_bottom, age_top, interval_name period FROM intervals WHERE interval_name LIKE 'Precambrian'";
		} else {
			if($ts_range['max_age']>542 & $ts_range['min_age']<542) {
				$where = "(timescale LIKE '$time_scale' AND intervals.age_bottom <= 542 AND intervals.age_top < ".$ts_range['max_age'].") OR intervals.interval_name LIKE 'Precambrian'";
			} else {
				$where = "timescale LIKE '$time_scale' AND intervals.age_bottom > ".$ts_range['min_age']." AND intervals.age_top < ".$ts_range['max_age'];
			}
			// generate time scale
			$q = "SELECT intervals.interval_name, intervals.age_bottom, intervals.age_top, periods.interval_name period FROM intervals
			INNER JOIN timescales_intervals ON interval_id=intervals.id
			INNER JOIN timescales ON timescales.id=timescale_id
			INNER JOIN (SELECT interval_name, age_bottom, age_top FROM intervals
				LEFT OUTER JOIN timescales_intervals ON interval_id=intervals.id
				WHERE (timescale_id=3 AND age_bottom<=542) OR interval_name LIKE 'Precambrian'
				GROUP BY intervals.id) periods ON periods.age_bottom > intervals.age_top AND periods.age_top < intervals.age_bottom
			WHERE ".$where."
			ORDER BY age_bottom";
		}
		return(mysqli_query($connect_macrostrat, $q));
	}

	// generate time scale for a column
	function column_ts($column_id) {
		include('connect.php');

		// get section age for selected section
		$q = "SELECT MAX(max.age_bottom) max_age, MIN(min.age_top) min_age FROM units
		INNER JOIN intervals max ON FO=max.id
		INNER JOIN intervals min ON LO=min.id
		WHERE min.age_top>=0.0117 AND col_id=".$column_id;
		$ts_range = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));

		// get time_scale
		$q = "SELECT project, timescale FROM units
		INNER JOIN units_sections ON units.id=unit_id
		INNER JOIN cols ON cols.id=units.col_id
		INNER JOIN projects ON projects.id=project_id
		INNER JOIN timescales ON timescales.id=timescale_id
		WHERE units_sections.section_id=".$section_id."
		GROUP BY units_sections.section_id";
		$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		if($result['project'] == 'North America') $time_scale = 'custom COSUNA';
		else $time_scale = $result['timescale'];

		if($ts_range['max_age']>542 & $ts_range['min_age']>=542) {
			$q = "SELECT interval_name, age_bottom, age_top, interval_name period FROM intervals WHERE interval_name LIKE 'Precambrian'";
		} else {
			if($ts_range['max_age']>542 & $ts_range['min_age']<542) {
				$where = "(timescale LIKE '$time_scale' AND intervals.age_bottom <= 542 AND intervals.age_top < ".$ts_range['max_age'].") OR intervals.interval_name LIKE 'Precambrian'";
			} else {
				$where = "timescale LIKE '$time_scale' AND intervals.age_bottom > ".$ts_range['min_age']." AND intervals.age_top < ".$ts_range['max_age'];
			}
			// generate time scale
			$q = "SELECT intervals.interval_name, intervals.age_bottom, intervals.age_top, periods.interval_name period FROM intervals
			INNER JOIN timescales_intervals ON interval_id=intervals.id
			INNER JOIN timescales ON timescales.id=timescale_id
			INNER JOIN (SELECT interval_name, age_bottom, age_top FROM intervals
				LEFT OUTER JOIN timescales_intervals ON interval_id=intervals.id
				WHERE (timescale_id=3 AND age_bottom<=542) OR interval_name LIKE 'Precambrian'
				GROUP BY intervals.id) periods ON periods.age_bottom > intervals.age_top AND periods.age_top < intervals.age_bottom
			WHERE ".$where."
			ORDER BY age_bottom";
		}
		return(mysqli_query($connect_macrostrat, $q));
	}

	// function to create google earth api polygons
	// generate ploygon text
	function draw_poly($id, $type, $show_pbdb=TRUE, $col_id=NULL, $map_zoom=NULL, $adjacent=TRUE, $outcrop=NULL) {
		include('connect.php');

		$browser = browser_info();
		$bubble_width = 400;
		$max_pbdb = 500;
		$pbdb_limited = NULL;

		if(is_array($id)) {$id = implode(",",array_unique($id));}

		if($type == 'u') {
			$select_type = 'units.id';
			$adjacent=FALSE;
		} else if ($type == 's') {
			$select_type = 'units_sections.section_id';
			$adjacent=FALSE;
		} else if ($type == 'c') {
			$select_type = 'cols.id';
		} else if ($type == 'g') {
			$select_type = 'col_group_id';
			$adjacent=FALSE;
		}
		// get list of items to plot - units, columns, sections or col_group
		$q = "SELECT distinct cols.id FROM units
		INNER JOIN units_sections ON units.id=unit_id
		INNER JOIN cols ON cols.id=units.col_id
		WHERE $select_type IN ($id) AND status_code LIKE 'active'";
		$col_temp = mysqli_query($connect_macrostrat, $q);
		while($row=mysqli_fetch_assoc($col_temp)) {
			$column_id[] = $row['id'];
		}
		$column_id = implode(",",$column_id);

		// get pbdb matches info
		if($show_pbdb==TRUE) {
			$q = "SELECT pbdb_matches.collection_no, pbdb_matches.lat, pbdb_matches.lng FROM pbdb_matches
			INNER JOIN units ON units.id=pbdb_matches.unit_id
			INNER JOIN units_sections ON units.id=units_sections.unit_id
			INNER JOIN cols ON cols.id=units.col_id
			INNER JOIN pbdb.collections ON collections.collection_no=pbdb_matches.collection_no
			WHERE pbdb_matches.release_date <= now() AND $select_type IN ($id) AND status_code LIKE 'active'
			GROUP BY pbdb_matches.collection_no
			ORDER BY rand()";
			$matches = mysqli_query($connect_macrostrat, $q);
			$n_match = mysqli_num_rows($matches);
			// if too many PaleoDB collections, generat a printed statement to inform user
			if($n_match>$max_pbdb) $pbdb_limited = number_format($n_match)."&nbsp;fossil collections found, only $max_pbdb plotted (<a href='about.php#pbdb'>Why?</a>)";
		} else {
			$n_match = 0;
		}

		// get polygon coordinates FOR non-deep sea
		$q= "SELECT cols.id, GMap poly_coords, cols.lat, cols.lng, col_name, count(distinct units_sections.section_id) n_sections,
		count(distinct units.id) n_units, col, cols.col_area, count(distinct collection_no) n_pbdb, col_group, col_group_id FROM col_areas
		INNER JOIN cols ON cols.id=col_areas.col_id
		INNER JOIN col_groups ON col_group_id=col_groups.id
		INNER JOIN units ON units.col_id=cols.id
		INNER JOIN units_sections ON units.id=units_sections.unit_id
		INNER JOIN projects ON projects.id=project_id
		LEFT OUTER JOIN pbdb_matches ON units.id=pbdb_matches.unit_id
		WHERE cols.id IN ($column_id) AND status_code LIKE 'active' AND project NOT IN ('Deep Sea')
		GROUP BY cols.id"; //echo $q."<br>";
		$poly=mysqli_query($connect_macrostrat, $q);
		$polygons = "";
		$poly_coord = "";
		while($row=mysqli_fetch_assoc($poly)) {
			// set polygon color to red or blue if focal column on index.php or red otherwise
			if(is_null($col_id)==FALSE && $row['id']==$col_id) {
				$opacity = 0.8;
				$poly_color = '#0000FF';
			} else {
				$opacity = 0.2;
				$poly_color = '#FF0000';
			}
			$coordinates=$row['poly_coords'];
			$coord_temp = str_replace(" ",";", $coordinates);
			$poly_coord = $poly_coord.";".$coord_temp;
			$coordinates=str_replace(" ",'), new GLatLng(',$coordinates); // replace space seperateing coordinate parins with '), new GLatLng('

			// draw polygon in GMaps
			$polygons=$polygons.'var polygon = new GPolygon([new GLatLng('.$coordinates.')], "#f33f00", 0.5, 0.5, "'.$poly_color.'",'.$opacity.'); map.addOverlay(polygon);
				GEvent.addListener(polygon, "click", function(latlng) {
					var bubbleHTML = \'<h3><a href="column_info.php?col_id='.$row['id'].'">'.$row['col_name'].'</a><br><small>(<a href="column_group_info.php?col_group_id='.$row['col_group_id'].'">'.$row['col_group'].'</a> '.number_format($row['col']).')</small></h3><div><iframe frameborder=0 src="bubble_columns.php?col_id='.$row['id'].'" height=320px width='.$bubble_width.'px"></iframe>\';
					map.openInfoWindow(latlng, bubbleHTML);
				});';
		}
		mysqli_free_result($poly);

		// get ADJACENT polygon coordinates FOR non-deep sea
		if($adjacent==TRUE) {
			if(count(explode(",",$column_id))>1) {
				echo  "Error: You can select only one column at a time<br>";
				return(0);
			}

			// get polygon coordinates for focal polygon
			$q= "SELECT project, AsText(col_areas.col_area) focal_coords FROM cols
			INNER JOIN projects ON projects.id=project_id
			INNER JOIN col_areas on cols.id=col_id
			WHERE col_id IN ($column_id) AND status_code LIKE 'active'";
			$focal=mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));

			if($focal['project'] != 'Deep Sea') {
				// get all other columns
				$q= "SELECT cols.id, AsText(col_areas.col_area) test_coords FROM cols
				INNER JOIN projects ON projects.id=project_id
				INNER JOIN col_areas ON cols.id=col_id
				WHERE cols.id NOT IN ($column_id) AND project NOT IN ('Deep Sea')";
				$test = mysqli_query($connect_macrostrat, $q);

				// identify those columns that are adjacent to the focal column
				while($row=mysqli_fetch_assoc($test)) {
					$q = "SELECT MBRTouches(GeomFromText('".$focal['focal_coords']."'), GeomFromText('".$row['test_coords']."')) touch,
					Overlaps(GeomFromText('".$focal['focal_coords']."'), GeomFromText('".$row['test_coords']."')) overlap,
					Intersects(GeomFromText('".$focal['focal_coords']."'), GeomFromText('".$row['test_coords']."')) intersect,
					Disjoint(GeomFromText('".$focal['focal_coords']."'), GeomFromText('".$row['test_coords']."')) disjoint"; //echo $q."<br>";
					$temp=mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));

					if($temp['touch']+$temp['overlap']+$temp['intersect'] > 0 || $temp['disjoint']==0) $my_adjacent[] = $row['id'];
				}
				mysqli_free_result($test);

				// if adjacent polygons exist, get the polygon coordinates
				if(isset($my_adjacent)) {
					if(count($my_adjacent)==1) $ajd_col_id = $my_adjacent;
					else $ajd_col_id = implode(",",$my_adjacent);

					$q= "SELECT cols.id, GMap poly_coords, cols.lat, cols.lng, col_name, count(distinct units_sections.section_id) n_sections,
					count(distinct units.id) n_units, col, cols.col_area, count(distinct collection_no) n_pbdb, col_group, col_group_id FROM col_areas
					INNER JOIN cols ON cols.id=col_areas.col_id
					INNER JOIN col_groups ON col_group_id=col_groups.id
					INNER JOIN units ON units.col_id=cols.id
					INNER JOIN units_sections ON units.id=units_sections.unit_id
					INNER JOIN projects ON projects.id=project_id
					LEFT OUTER JOIN pbdb_matches ON units.id=pbdb_matches.unit_id
					WHERE status_code LIKE 'active' AND cols.id IN (".$ajd_col_id.") AND project NOT IN ('Deep Sea')
					GROUP BY cols.id"; //echo $q."<br>";
					$poly=mysqli_query($connect_macrostrat, $q);

					while($row=mysqli_fetch_assoc($poly)) {
						// set gray color
						$opacity = 0.2;
						$poly_color = '#000000';

						$coordinates=$row['poly_coords'];
						$coord_temp = str_replace(" ",";", $coordinates);
						$poly_coord = $poly_coord.";".$coord_temp;
						$coordinates=str_replace(" ",'), new GLatLng(',$coordinates); // replace space seperateing coordinate parins with '), new GLatLng('

						// plot in GMaps
						$polygons=$polygons.'var polygon = new GPolygon([new GLatLng('.$coordinates.')], "#f33f00", 0.5, 0.5, "'.$poly_color.'",'.$opacity.'); map.addOverlay(polygon);
							GEvent.addListener(polygon, "click", function(latlng) {
								var bubbleHTML = \'<h3><a href="column_info.php?col_id='.$row['id'].'">'.$row['col_name'].'</a><br><small>(<a href="column_group_info.php?col_group_id='.$row['col_group_id'].'">'.$row['col_group'].'</a> '.number_format($row['col']).')</small></h3><div><iframe frameborder=0 src="bubble_columns.php?col_id='.$row['id'].'" height=320px width='.$bubble_width.'px"></iframe></div>\';
								map.openInfoWindow(latlng, bubbleHTML);
							});';
					}
					mysqli_free_result($poly);
				}
			}
		}


		// get polygon coordinates FOR DEEP SEA
		$q= "SELECT cols.id, cols.lat, cols.lng, col_name, count(distinct units_sections.section_id) n_sections, count(distinct units.id) n_units, col, cols.col_area, count(distinct collection_no) n_pbdb, col_group FROM cols
		INNER JOIN col_groups ON col_group_id=col_groups.id
		INNER JOIN units ON units.col_id=cols.id
		INNER JOIN units_sections ON units.id=units_sections.unit_id
		INNER JOIN projects ON projects.id=project_id
		LEFT OUTER JOIN pbdb_matches ON units.id=pbdb_matches.unit_id
		WHERE cols.id IN ($column_id) AND project IN ('Deep Sea')
		GROUP BY cols.id"; //echo $q."<br>";
		$poly=mysqli_query($connect_macrostrat, $q);
		while($row=mysqli_fetch_assoc($poly)) {
			if(is_null($col_id)==FALSE && $row['id']==$col_id) {
				$opacity = 0.8;
				$poly_color = '#0000FF';
			} else {
				$opacity = 0.2;
				$poly_color = '#FF0000';
			}
			$coordinates=$row['lat'].",".$row['lng'];
			$poly_coord = $poly_coord.";".$coordinates;

			$polygons=$polygons.' var point = new GLatLng('.$coordinates.');
				var markerHTML = \'<h3><a href="column_info.php?col_id='.$row['id'].'">'.$row['col_name'].'</a></h3><div><iframe frameborder=0 src="bubble_columns.php?col_id='.$row['id'].'" height=320px width='.$bubble_width.'px"></iframe></div>\';
				map.addOverlay(createMarkerDS(point, markerHTML));';
		}
		mysqli_free_result($poly);

		// get geologic map polygon coordinates
#		if(is_null($outcrop)===FALSE) {
#			$opacity = 0.4;
#			$poly_color = '#0000FF';
#			$q = "SELECT GMap, geo_name, geo_descrip, project FROM geomaps.geopolys
#			INNER JOIN geomaps.geometa ON geometa.id=geometa_id
#			INNER JOIN geomaps.projects ON projects.id=project_id
#			WHERE geopolys.id IN (".implode(",",$outcrop).")"; //echo $q."<br>";
#			$map_poly = mysqli_query($connect_macrostrat, $q);
#			while($row=mysqli_fetch_assoc($map_poly)) {
#				$coordinates=str_replace(" ",'), new GLatLng(',$row['GMap']); // replace space seperateing coordinate parins with '), new GLatLng('
#				$polygons=$polygons.'var polygon = new GPolygon([new GLatLng('.$coordinates.')], "#f33f00", 0, 1, "'.$poly_color.'",'.$opacity.'); map.addOverlay(polygon);
#					GEvent.addListener(polygon, "click", function(latlng) {
#					var bubbleHTML = \'<strong>'.$row['project'].'</strong><br>'.$row['geo_name'].'<br>'.$row['geo_descrip'].'\';
#						map.openInfoWindow(latlng, bubbleHTML);
#					});';
#			}
#			mysqli_free_result($map_poly);
#		}

		// get map center
		//print_r($poly_coord);echo "<br>";
		$poly_coord = explode(";",$poly_coord);
		for($i=1; $i<count($poly_coord); ++$i) {
			$pt = explode(",",$poly_coord[$i]);
			$map_lat[] = $pt[0];
			$map_lng[] = $pt[1];
		}

		if(abs(max($map_lat))<60) {
			$sw_lng= min($map_lng)-2;
			$sw_lat = min($map_lat)-2;
			$ne_lng = max($map_lng)+2;
			$ne_lat = max($map_lat)+2;
		} else {
			$sw_lng= min($map_lng)-3.75;
			$sw_lat = max(-90, min($map_lat)-3.75);
			$ne_lng = max($map_lng)+3.75;
			$ne_lat = min(90,max($map_lat)+3.75);
		}

		$ctr_lat = ($ne_lat+$sw_lat)/2;
		$ctr_lng = ($ne_lng+$sw_lng)/2;

		// set zoom level
		if(abs($ne_lat-$sw_lat)>80) {
			$myZoom = 2;
		} else if(abs($ne_lat-$sw_lat)>27) {
			$myZoom = 3;
		} else {
			$myZoom = 'map.getBoundsZoomLevel(bounds)';
		}


		if($map_zoom=='front') {  // zoom on index.php
			$center = 'map.setCenter(new google.maps.LatLng(25,-105), 2, G_PHYSICAL_MAP);';
		} else if ($map_zoom == 'deep sea') {  // zoom level for deep sea project
			$center = 'map.setCenter(new google.maps.LatLng(25,-41), 2, G_PHYSICAL_MAP);';
		} else if ($sw_lng<0 && $ne_lng>0) {
			$f1 = $ctr_lng;
			if($ctr_lng>0) $f2 = $ctr_lng-180;
			else $f2 = $ctr_lng+180;
			for($i=0; $i<count($map_lng); ++$i) {
				$f1_dist[] = abs($f1 - $map_lng[$i]);
				$f2_dist[] = abs($f2 - $map_lng[$i]);
			}
			if(array_sum($f1_dist) <= array_sum($f2_dist)) $ctr_lng = $f1;
			else $ctr_lng = $f2;

			if(abs($ne_lat-$sw_lat)>110) {
				$myZoom = 1;
			} else if(abs($ne_lat-$sw_lat)>70) {
				$myZoom = 2;
			}
			$center = 'map.setCenter(new google.maps.LatLng('.$ctr_lat.','.$ctr_lng.'), '.$myZoom.', G_PHYSICAL_MAP);';
		} else {
			$center = 'var sw = new GLatLng('.$sw_lat.','.$sw_lng.');
				var ne = new  GLatLng('.$ne_lat.','.$ne_lng.');
				var bounds = new GLatLngBounds(sw, ne);
				var myZoom = '.$myZoom.';
				map.setCenter(new google.maps.LatLng('.$ctr_lat.', '.$ctr_lng.'), myZoom, G_PHYSICAL_MAP);';
		}


		// get matched collections and draw GMaps points
		if($n_match>0) {
			$matched_collections = "";
			for($i=0; $i<min($max_pbdb, $n_match); ++$i) {
				$result = mysqli_fetch_assoc($matches);
				$matched_collections = $matched_collections.'var point = new GLatLng('.$result['lat'].','.$result['lng'].');
					var markerHTML = \'<a target=blank href="https://paleobiodb.org/cgi-bin/bridge.pl?action=displayCollectionDetails&collection_no='.$result['collection_no'].'"><div id=center><img src="images/pbdb_logo.gif"><br>Collection '.$result['collection_no'].'</div></a>\';
					map.addOverlay(createMarker(point, markerHTML));';
			}
		} else {
			$matched_collections = NULL;
		}
		return array($polygons, $center, $matched_collections, $pbdb_limited);
	}

	// function to make small google maps for projects page
	function draw_project_google($id) {
		include('connect.php');

		if(is_array($id)) {$id = implode(",",array_unique($id));}

		// get column id and coordinates
		$q = "SELECT cols.id, cols.lat, cols.lng, col_name, project FROM cols
		INNER JOIN projects ON project_id=projects.id
		WHERE cols.id IN ($id) AND status_code LIKE 'active'";
		$col_temp = mysqli_query($connect_macrostrat, $q);
		while($row=mysqli_fetch_assoc($col_temp)) {
			$column_id[] = $row['id'];
			$column_name[] = $row['col_name'];
			$column_proj[] = $row['project'];
			$map_lat[] = $row['lat'];
			$map_lng[] = $row['lng'];
		}
		$n_col = mysqli_num_rows($col_temp);
		mysqli_free_result($col_temp);

		// get map center
		if(abs(max($map_lat))<60) {
			$sw_lng= min($map_lng)-2;
			$sw_lat = min($map_lat)-2;
			$ne_lng = max($map_lng)+2;
			$ne_lat = max($map_lat)+2;
		} else {
			$sw_lng= min($map_lng)-3.75;
			$sw_lat = max(-90, min($map_lat)-3.75);
			$ne_lng = max($map_lng)+3.75;
			$ne_lat = min(90,max($map_lat)+3.75);
		}

		$ctr_lat = ($ne_lat+$sw_lat)/2;
		$ctr_lng = ($ne_lng+$sw_lng)/2;

		if($column_proj[0]=='North America') {
			$myZoom = 2;
			$map_no = 'map_na';
		} else if($column_proj[0]=='New Zealand') {
			$myZoom = 4;
			$map_no = 'map_nz';
		} else if($column_proj[0]=='Deep Sea') {
			$myZoom = 1;
			$map_no = 'map_ds';
			$ctr_lat = 0;
			$ctr_lng = -30;
		} else if($column_proj[0]=='Caribbean') {
			$myZoom = 3;
			$map_no = 'map_cb';
		} else if($column_proj[0]=='Australia') {
			$myZoom = 3;
			$map_no = 'map_au';
			$ctr_lat = -27;
			$ctr_lng = 133;
		}

		$center = 'var myZoom = '.$myZoom.';
				'.$map_no.'.setCenter(new google.maps.LatLng('.$ctr_lat.', '.$ctr_lng.'), myZoom, G_SATELLITE_MAP);';

		// write column markers
		$column_marker = '';
		for($i=0; $i<$n_col; ++$i) {
			$column_marker = $column_marker.'var point = new GLatLng('.$map_lat[$i].','.$map_lng[$i].');
				var icon = new GIcon();
				icon.copy = false;
				icon.image = "images/red_marker.png";
				icon.iconAnchor = new GPoint(4, 8);
				icon.infoWindowAnchor = new GPoint(4, 8);
				var marker = new GMarker(point, icon);
				'.$map_no.'.addOverlay(marker); ';
			}
		return array($column_marker, $center);
	}


	// function to render strat sections
	// takes mysql time scale - mysql section - scale factor for min div height
	// retruns: column height - unit heights - interval heights - unit tops - interval tops
	function render_section($section_id, $column_scaler, $full_size = TRUE, $plot = TRUE) {
		include('connect.php');

		// if plotting on full page use stage-level time scale
		// otherwise use only periods in information windows
		// this uses a function to retrieve MySQL query for a time scale
		if($full_size==TRUE) {
			$time_scale = section_ts($section_id);
		} else {
			$time_scale = section_ts($section_id, 'international periods');
		}
		$n_int = mysqli_num_rows($time_scale);

		// get period durations
		for($i=0; $i<$n_int; ++$i) {
			$row=mysqli_fetch_assoc($time_scale);
			$period_temp[$i] = $row['period'];
		}
		$periods = array_count_values($period_temp);
		$period_names = array_keys($periods);
		$n_periods = count($periods);
		mysqli_data_seek($time_scale,0);

		// loop through time intervals and get interval bottoms and tops
		for($i=0; $i<$n_int; ++$i) {
			$row = mysqli_fetch_assoc($time_scale);
			$int_top[$i] = $row['age_top'];
			$int_bottom[$i] = $row['age_bottom'];
		}
		mysqli_data_seek($time_scale, 0); // reset mysql pointer


		// get units for section
		$q = "SELECT units.id, strat_names.strat_name, units.strat_name orig_name, rank,
		max.age_bottom, max.interval_name max_name, min.age_top, min.interval_name min_name, FO_h, LO_h,
		col_name, unit_hex, text_hex,
		bot.with_unit on_bottom,
		lat.with_unit on_lat,
		lat_top.with_unit on_lat_top,
		lat_bot.with_unit on_lat_bot,
		win.with_unit on_within
		FROM units
		INNER JOIN units_sections ON units.id=units_sections.unit_id
		INNER JOIN cols ON cols.id=units.col_id
		INNER JOIN intervals max ON FO=max.id
		INNER JOIN intervals min ON LO=min.id
		INNER JOIN colors ON colors.color=units.color
		LEFT OUTER JOIN unit_contacts bot ON bot.unit_id=units.id AND bot.contact='below'
		LEFT OUTER JOIN unit_contacts lat ON lat.unit_id=units.id AND lat.contact='lateral'
		LEFT OUTER JOIN unit_contacts lat_top ON lat_top.unit_id=units.id AND lat_top.contact='lateral-top'
		LEFT OUTER JOIN unit_contacts lat_bot ON lat_bot.unit_id=units.id AND lat_bot.contact='lateral-bottom'
		LEFT OUTER JOIN unit_contacts win ON win.unit_id=units.id AND win.contact='within'
		LEFT OUTER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
		LEFT OUTER JOIN strat_names ON strat_names.id=strat_name_id
		WHERE min.age_bottom > 0.0117 AND units_sections.section_id=".$section_id."
		GROUP BY units.id
		ORDER BY max.age_bottom, FO_h DESC, age_top, field(LO_h, 0,5,4,3,2,1)";
		$section = mysqli_query($connect_macrostrat, $q);
		$section_len  = mysqli_num_rows($section);
		$n_units = mysqli_num_rows($section);

		// if plotting in main page, not info windows
		if($full_size==TRUE) {
			// count number of units in each interval
			$unit_position = array_fill(0,$n_units,0);
			for($i=0; $i<$n_units; ++$i) {
				$row = mysqli_fetch_assoc($section);
				$unit_key[$i] = $row['id'];
				if(is_null($row['on_lat'])==FALSE | is_null($row['on_lat_top'])==FALSE | is_null($row['on_lat_bot'])==FALSE) {
					$unit_position[$i] = 1;
				}
				for($j=0; $j<$n_int; ++$j) {
					if($row['age_bottom']>$int_top[$j] && $row['age_top']<$int_bottom[$j]) {
						$unit_count[] = $j;
					}
				}
			}
			mysqli_data_seek($section, 0); // reset mysql pointer
			$n_in_bin = array_count_values($unit_count); // the number of units within time intervals

			// loop through units and get column height
			$n_cross = 0; // the proportion of the previous interval a boundary crossing unit occupies
			$counter = 0;
			$int_top[0] = 0;
			for($i=0; $i<$n_int; ++$i) { // loop through each time interval
				$int_dur[$i] = $n_in_bin[$i]*$column_scaler;
				if($i>0) {$int_top[$i] = $int_top[$i-1] + $int_dur[$i-1];}
				//get proportion of interval length each unit will occupy
				$unit_length = 1;
				for($j=0; $j<$n_in_bin[$i]-1; ++$j) {  // loop through all but the last unit in current time interval
					$row=mysqli_fetch_assoc($section);
					$unit_dur[$counter]=($unit_length+$n_cross)*$column_scaler;
					$n_cross = 0;
					++$counter;
				}
				// deal with last unit in interval
				$row=mysqli_fetch_assoc($section);
				if ($row['age_bottom']==$int_bottom[$i]) {  // if unit bottom = interval bottom plot
					$unit_dur[$counter]=($unit_length+$n_cross)*$column_scaler;
					$n_cross = 0;
					++$counter;
				} else {  // else keep track of interval height and move on to next
					$n_cross = $n_cross + $unit_length;
					mysqli_data_seek($section, $counter);  // reset counter to previous unit
				}
			}
			mysqli_data_seek($section, 0);

			$unit_top[0] = 0;
			for($i=1; $i<$n_units; ++$i) {
				$unit_top[$i] = $unit_top[$i-1] + $unit_dur[$i-1];
			}
			$section_height = array_sum($n_in_bin)*$column_scaler;

			$counter = $dur_temp = 0;
			for($i=0; $i<$n_periods; ++$i) {
				for($j=0; $j<$periods[$period_names[$i]]; ++$j) {
					$dur_temp = $dur_temp + $int_dur[$counter];
					++$counter;
				}
				$period_dur[$i] = $dur_temp;
				$dur_temp = 0;
			}
		} else {  // if just plotting periods

			// count number of units in each interval
			for($i=0; $i<$n_units; ++$i) {
				$row = mysqli_fetch_assoc($section);
				$unit_key[$i] = $row['id'];
				for($j=0; $j<$n_int; ++$j) {
					if($row['age_bottom']>$int_top[$j] && $row['age_bottom']<=$int_bottom[$j]) {
						$unit_count[] = $j;
					}
				}
			}
			mysqli_data_seek($section, 0); // reset mysql pointer
			$n_in_bin = array_count_values($unit_count); // the number of unit bottoms within time intervals
			foreach($n_in_bin as $i => $key) {$period_dur[$i] = $n_in_bin[$i]*$column_scaler;}
			$unit_dur = array_fill(0, $n_units, $column_scaler);
			$unit_top = range(0, $n_units*$column_scaler-$column_scaler, $column_scaler);
			$section_height = $n_units*$column_scaler;
		}

		if ($plot == TRUE) {
			// plot section
			echo "<div id=strat_column style='height:".$section_height."'>";
				// plot period time scale
				$period_top = 0;
				foreach($period_dur as $i => $key) {
					echo "<div id=period_column style='height:".$period_dur[$i]."em; line-height:".$period_dur[$i]."em; top:".$period_top."em;'>".$period[$period_names[$i]]."</div>";
					$period_top = $period_top + $period_dur[$i];
				}

				if($full_size == TRUE) {
				// plot time scale
					for($i=0; $i<$n_int; ++$i) {
						$row = mysqli_fetch_assoc($time_scale);
						echo "<div id=ts_column style='height:".$int_dur[$i]."em;line-height:".$int_dur[$i]."em; top:".$int_top[$i]."em;'>".$row['interval_name']."</div>";
					}

					// plot units
					for($i=0; $i<$section_len; ++$i) {
						$row = mysqli_fetch_assoc($section);
						if(is_null($row['strat_name'])) {
							$print_name = $row['orig_name'];
						} else {
							$print_name = $row['strat_name']." ".$row['rank'];
						}
						echo "<a href='unit_info.php?unit_id=".$row['id']."'><div id=unit_column style='background-color: ".$row['unit_hex']."; color: ".$row['text_hex']."; height:".$unit_dur[$i]."em;line-height:".$unit_dur[$i]."em; top:".$unit_top[$i]."em;'>".$print_name."</div></a>";
					}
				} else {
					// plot units
					for($i=0; $i<$section_len; ++$i) {
						$row = mysqli_fetch_assoc($section);
						if(is_null($row['strat_name'])) {
							$print_name = $row['orig_name'];
						} else {
							$print_name = $row['strat_name']." ".$row['rank'];
						}
						echo "<a href='unit_info.php?unit_id=".$row['id']."'><div id=unit_column style='left: 10%; background-color: ".$row['unit_hex']."; color: ".$row['text_hex']."; height:".$unit_dur[$i]."em;line-height:".$unit_dur[$i]."em; top:".$unit_top[$i]."em;'>".$print_name."</div></a>";
					}
				}
			echo "</div>";
		}
		return($section_height);
	}



	// function to render strat columns
	// takes mysql time scale - column id - scale factor for min div height
	// retruns: column height - unit heights - interval heights - unit tops - interval tops
	function render_column($col_id, $unit_scaler, $bubble=FALSE) {
		include('connect.php');

		// get all sections in column
		$q = "SELECT units_sections.section_id FROM units
		INNER JOIN units_sections ON units.id=unit_id
		INNER JOIN intervals t ON t.id=LO
		INNER JOIN intervals b ON b.id=FO
		WHERE units.col_id = ".$col_id."
		GROUP BY units_sections.section_id
		ORDER BY max(b.age_bottom), min(b.age_top)"; //echo $q."<br>";
		$sections = mysqli_query($connect_macrostrat, $q);
		$n_sections = mysqli_num_rows($sections);
		while($row=mysqli_fetch_assoc($sections)) {
			$section_id[] = $row['section_id'];
		}
		mysqli_free_result($sections);

		// loop through each section
		for($i=0; $i<$n_sections; ++$i) {
			// get section age range (based on unit bottoms only)
			$q = "SELECT units_sections.section_id, max(intervals.age_bottom) max_age, min(intervals.age_bottom) min_age FROM units
			INNER JOIN units_sections ON units.id=unit_id
			INNER JOIN intervals ON FO=intervals.id
			WHERE units_sections.section_id = ".$section_id[$i]."
			GROUP BY units_sections.section_id";
			$section_range = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));

			// get the period in which each section starts
			if($section_range['max_age']>542) {
				$section_periods[] = 'Precambrian';
			} else {
				$q = "SELECT interval_name FROM intervals
				INNER JOIN timescales_intervals ON intervals.id=interval_id
				INNER JOIN timescales ON timescales.id=timescale_id
				WHERE ".$section_range['max_age']." <= age_bottom AND ".$section_range['max_age']." > age_top AND timescale LIKE 'international periods'";
				$p_temp = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
				$section_periods[] = $p_temp['interval_name'];
			}

			// get a time scale for section based on section duration
			if($section_range['max_age']>542 & $section_range['min_age']>=542) {
				$q = "SELECT interval_name, age_bottom, age_top, interval_name period FROM intervals WHERE interval_name LIKE 'Precambrian'";
			} else {
				if($section_range['max_age']>542 & $section_range['min_age']<542) {
					$where = "(timescale LIKE 'international periods' AND intervals.age_bottom <= 542 AND intervals.age_top < ".$section_range['max_age'].") OR intervals.interval_name LIKE 'Precambrian'";
				} else {
					$where = "timescale LIKE 'international periods' AND intervals.age_bottom >= ".$section_range['min_age']." AND intervals.age_top < ".$section_range['max_age'];
				}
				// generate time scale
				$q = "SELECT intervals.interval_name, intervals.age_bottom, intervals.age_top, periods.interval_name period FROM intervals
				INNER JOIN timescales_intervals ON interval_id=intervals.id
				INNER JOIN timescales ON timescales.id=timescale_id
				INNER JOIN (SELECT interval_name, age_bottom, age_top FROM intervals
					LEFT OUTER JOIN timescales_intervals ON interval_id=intervals.id
					LEFT OUTER JOIN timescales ON timescales.id=timescale_id
					WHERE (timescale LIKE 'international periods' AND age_bottom<=542) OR interval_name LIKE 'Precambrian'
					GROUP BY intervals.id ORDER BY age_bottom) periods ON periods.age_bottom > intervals.age_top AND periods.age_top < intervals.age_bottom
				WHERE ".$where."
				ORDER BY age_bottom"; //echo $q."<br><br>";
			}
			$time_scale = mysqli_query($connect_macrostrat, $q);
			$n_int = mysqli_num_rows($time_scale);

			// loop through time intervals and get interval bottoms and tops
			$int_name = array();
			$int_top = array();
			$int_bottom = array();
			for($j=0; $j<$n_int; ++$j) {
				$row = mysqli_fetch_assoc($time_scale);
				$int_name[$j] = $row['period'];
				$int_top[$j] = $row['age_top'];
				$int_bottom[$j] = $row['age_bottom'];
			}
			mysqli_data_seek($time_scale, 0); // reset mysql pointer

			// get units for section
			$q = "SELECT units.id, max.age_bottom, min.age_top FROM units
			INNER JOIN units_sections ON units.id=unit_id
			INNER JOIN intervals max ON FO=max.id
			INNER JOIN intervals min ON LO=min.id
			WHERE min.age_bottom > 0.0117 AND units_sections.section_id=".$section_id[$i]."
			GROUP BY units.id
			ORDER BY max.age_bottom, FO_h DESC, age_top, field(LO_h, 0,5,4,3,2,1)"; //echo $q."<br>";
			$section = mysqli_query($connect_macrostrat, $q);
			$n_units = mysqli_num_rows($section);

			// count number of units in each interval
			for($j=0; $j<$n_units; ++$j) {
				$row = mysqli_fetch_assoc($section);
				$unit_count = array();
				for($k=0; $k<$n_int; ++$k) {
					if($row['age_bottom']>$int_top[$k] && $row['age_bottom']<=$int_bottom[$k]) {
						$unit_count[] = $k;
						$unit_periods[] = $int_name[$k];
					}
				}
			}
			mysqli_free_result($section);
			mysqli_free_result($time_scale);
		}

		// get full time scale (periods) for drawing to left of units
		$q = "SELECT interval_name, age_bottom, age_top FROM intervals
		LEFT OUTER JOIN timescales_intervals ON intervals.id=interval_id
		LEFT OUTER JOIN timescales on timescales.id=timescale_id
		WHERE (timescale LIKE 'international periods' AND age_bottom <=542) OR interval_name LIKE 'Precambrian'
		GROUP BY intervals.id
		ORDER BY age_bottom";
		$p_scale = mysqli_query($connect_macrostrat, $q);
		$n_periods = mysqli_num_rows($p_scale);
		// set heights of time scale intervals to the number of contained units
		while($row = mysqli_fetch_assoc($p_scale)) {
			if(in_array($row['interval_name'], $unit_periods)) {
				$period_height[$row['interval_name']] = count(array_keys($section_periods, $row['interval_name'])) + count(array_keys($unit_periods, $row['interval_name']));
			} else {
				$period_height[$row['interval_name']] = 1;
			}
		}
		mysqli_free_result($p_scale);
		$column_height = array_sum($period_height);
		$unit_counts = array_count_values($unit_periods);  // this gets the number of periods spanned by each unit, with unit_id as array key


		// set column heights - if there are more than 30 units divided total Macrostrat column into 3 equal-height rendered columns
		if($column_height>30) {
			$col_height = ($column_height - ($column_height % 3))/3 + 1;
		} else {
			$col_height = 15;
		}
		$left_option = array(5,30,55);

		// plot base time scale to left of units
		$period_top = 0;
		$build_height = 0;
		$col_number = 0;
		foreach($period_height as $value => $key) {
			$build_height  = $build_height + $period_height[$value];
			if($build_height < $col_height) {
				echo "<div id=period_column style='width: 3%; height:".($period_height[$value]*$unit_scaler)."em; line-height:".($period_height[$value]*$unit_scaler)."em; top:".$period_top."em; left:".$left_option[$col_number]."%;'>".$period[$value]."</div>";
				$period_top = $period_top + $period_height[$value]*$unit_scaler;
			} else if($build_height == $col_height) {
				echo "<div id=period_column style='width: 3%; height:".($period_height[$value]*$unit_scaler)."em; line-height:".($period_height[$value]*$unit_scaler)."em; top:".$period_top."em; left:".$left_option[$col_number]."%;'>".$period[$value]."</div>";
				$period_top = 0;
				$build_height = 0;
				++$col_number;
			} else {
				$h2 = $build_height - $col_height;
				$h1 = $period_height[$value] - $h2;

				// finish this column
				echo "<div id=period_column style='width: 3%; height:".($h1*$unit_scaler)."em; line-height:".($h1*$unit_scaler)."em; top:".$period_top."em; left:".$left_option[$col_number]."%;'>".$period[$value]."</div>";
				$period_top = 0;
				$build_height = 0;
				++$col_number;
				// start next column
				echo "<div id=period_column style='width: 3%; height:".($h2*$unit_scaler)."em; line-height:".($h2*$unit_scaler)."em; top:".$period_top."em; left:".$left_option[$col_number]."%;'>".$period[$value]."</div>";
				$period_top = $period_top + $h2*$unit_scaler;
				$build_height = $build_height + $h2;
			}
		}

		// plot units
		// all units in column in stratigraphi order
		$q = "SELECT units.id, strat_names.strat_name, units.strat_name orig_name, rank, unit_hex, text_hex, units_sections.section_id, collections.collection_no pbdb FROM units
		INNER JOIN units_sections ON units.id=units_sections.unit_id
		INNER JOIN cols ON cols.id=units.col_id
		INNER JOIN intervals max ON FO=max.id
		INNER JOIN intervals min ON LO=min.id
		INNER JOIN colors ON colors.color=units.color
		LEFT OUTER JOIN pbdb_matches ON pbdb_matches.unit_id=units.id
		LEFT OUTER JOIN pbdb.collections ON collections.collection_no = pbdb_matches.collection_no AND pbdb_matches.release_date <= now()
		LEFT OUTER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
		LEFT OUTER JOIN strat_names ON strat_names.id=strat_name_id
		WHERE min.age_bottom > 0.0117 AND units_sections.section_id IN (".implode(",",$section_id).")
		GROUP BY units.id
		ORDER BY field(units_sections.section_id, ".implode(",",$section_id)."), max.age_bottom, FO_h DESC, min.age_top, field(LO_h, 0,5,4,3,2,1)";
		$units = mysqli_query($connect_macrostrat, $q);
		$left_option = array(8,33,58,83);

		$unit_top = 0;
		$unit_counter = 1;
		$col_number = 0;
		$section_counter = 0;
		foreach($period_height as $value => $key) {
			if(isset($unit_counts[$value])) {
				for($i=0; $i<$unit_counts[$value]; ++$i) {
					$row = mysqli_fetch_assoc($units);
					// make drawn unit boxes links to unit_info.php if not in info window
					if($bubble==FALSE) $link = "<a href='unit_info.php?unit_id=".$row['id']."'>";
					else $link = "<a>";
					// set unit name to be printed
					if(is_null($row['strat_name'])) {$print_name = $row['orig_name'];}
					else {$print_name = $row['strat_name']." ".$row['rank'];}

					// advance plotting by 1 if a new secton
					if($row['section_id']!=$section_id[$section_counter]) {
						$unit_top = $unit_top + $unit_scaler;
						++$section_counter;
						++$unit_counter;
					}

					// advance plotting to new secton if full
					if($unit_counter>$col_height) {
						$unit_counter = 1;
						$unit_top = 0;
						++$col_number;
					}

					// do the drawing
					if(is_null($row['pbdb'])) {
						echo $link."<div id=unit_column style='width: 20%; background-color: ".$row['unit_hex']."; color: ".$row['text_hex']."; height:".$unit_scaler."em; line-height:".$unit_scaler."em; top:".$unit_top."em; left: ".$left_option[$col_number]."%;'>".$print_name."</div></a>";
					} else {
						echo $link."<div id=unit_column style='width: 20%; background-color: ".$row['unit_hex']."; color: ".$row['text_hex']."; height:".$unit_scaler."em;line-height:".$unit_scaler."em; top:".$unit_top."em; left: ".$left_option[$col_number]."%;'>".$print_name."
							<div id=pbdb_indicator><img src='images/pbdb_logo_white.gif' /></div></div></a>";
					}
					$unit_top = $unit_top + $unit_scaler;
					++$unit_counter;
				}
			} else {
				$unit_top = $unit_top + $period_height[$value]*$unit_scaler;
				$unit_counter = $unit_counter + $period_height[$value];
			}
		}
		mysqli_free_result($units);
		return($col_height);
	}





	// function gets unit names downstream (inclusive) of a given name
	function strat_hierarchy_down($unit_strat_name_id) {
		include('connect.php');

		$parent_id = $unit_strat_name_id;

		# get name rank
		$parent=get_record('strat_names','id',$parent_id);

		#set the counters for cascading down the hierarchy given parent rank
		if ($parent['rank']=='SGp') $n=5;
		else if ($parent['rank']=='Gp') $n=4;
		else if ($parent['rank']=='Fm') $n=3;
		else if ($parent['rank']=='Mbr') $n=2;
		else if ($parent['rank']=='Bed') $n=1;
		else $n=0;

		// loop through each level of the hierarchy and get all children from starting parent
		$children[] = $parent_id;
		for ($i=1; $i < $n; $i++) {
			//get the children of a parent
			$q = "SELECT that_name FROM strat_tree
			WHERE this_name IN (".implode(",",$children).")";
			$child_temp = mysqli_query($connect_macrostrat, $q);
			while($row=mysqli_fetch_assoc($child_temp)) {
				$children[] = $row['that_name'];
			}
		}
		return($children);
	}



	// returns downstream and upstream strat unit hierarchy and plots table
	function strat_hierarchy_table($unit_strat_name_id) {
		include('connect.php');

		#find the highest parent
		$a=$unit_strat_name_id;
		$parent_id=$a;
		while($a){
			$a=get_value_where('strat_tree','this_name',"that_name=$parent_id and rel='parent'");
			if ($a) $parent_id=$a;
		}
		$parent=get_record('strat_names','id',$parent_id);

		#set the counters for cascading down the hierarchy given highest parent rank
		if ($parent['rank']=='SGp') $n=4;
		else if ($parent['rank']=='Gp') $n=3;
		else if ($parent['rank']=='Fm') $n=2;
		else if ($parent['rank']=='Mbr') $n=1;
		else $n=0;

		#initialize 2d arrays for the highest parent
		$child_count[0][0]=get_row_count('strat_tree',"this_name=$parent[id]");

		#debugging echo "<br>$parent[id]<br>";
		$parent_id_array[0][0]=$parent['id'];
		$parent_name_array[0][0]=$parent['strat_name'];
		$parent_rank_array[0][0]=$parent['rank'];
		$new_parent=implode(',',$parent_id_array[0]);
		$hits[0]=1;

		#debugging echo "strat_name_id=$unit_strat_name_id<br><table><tr><th>$parent[id] $parent[strat_name] $parent[rank] (".$child_count[0][0]." Childern)</th><tr>";
		#loop through each level of the hierarchy, from top to bottom (rows in table output)
		for ($i=1; $i < $n; $i++) {
			$query="SELECT strat_names.id, strat_names.strat_name,rank FROM strat_names
			INNER JOIN strat_tree ON strat_names.id=that_name
			WHERE this_name IN ($new_parent)
			ORDER BY this_name,id";
			#debugging  echo "$query<br>";
			$result=mysqli_query($connect_macrostrat, $query);
			$hits[$i]=mysqli_num_rows($result);
			#debugging  echo "<tr>";
			for ($k=0; $k < $hits[$i]; $k++) {
				$row=mysqli_fetch_assoc($result);
				$parent_id_array[$i][$k]=$row['id'];
				$parent_name_array[$i][$k]=$row['strat_name'];
				$parent_rank_array[$i][$k]=$row['rank'];
				$child_count[$i][$k]=get_row_count('strat_tree',"this_name=$row[id]");
				$sheets[$i][$k]=get_sheets($row['id']);
				$unit_count[$i][$k]=get_count('unit_strat_names','strat_name_id',$row['id']);
				$temp=$parent_id_array[$i][$k];
				$temp2=$child_count[$i][$k];
				#debugging  echo "<td>ID:$temp $row[strat_name] $row[rank] ($temp2 Children)</td>";
			}
			#debugging  echo "</tr>";
			if (isset($parent_id_array[$i])) $new_parent=implode(',',$parent_id_array[$i]);
			mysqli_free_result($result);
		}
		#debugging	echo "</table><br>";

		#determine colspan for the highest parent
		$max_hits=max($hits);
		$col_span_array[0]=1;
		for ($i=1; $i<$n; ++$i){
			if ($hits[$i]){
				$col_span_array[$i]=0;
				foreach($child_count[$i] as $child){
					if ($child==0) $col_span_array[$i]++;
					else $col_span_array[$i]=$col_span_array[$i]+$child;
				}
			}
		}

		if ($parent_id_array[0][0]==$unit_strat_name_id) $col="style='background:#FF7272'";
		else $col='';
		$temp2=max($col_span_array);

		echo "<div class=strat_hierarchy>
				<h2>Hierarchy of Stratigraphic Nomenclature</h2>";
		echo "<table>
				<tr><th colspan='$temp2' $col><a href='unit_info.php?name_id=".$parent['id']."'>$parent[strat_name] $parent[rank]<br><small>(".get_count('unit_strat_names','strat_name_id',$parent['id'])." units)</small></a></th></tr>";

		//print_r($child_count); echo "<br>";
		for ($i=1; $i < $n; $i++) {
			echo "<tr>";
			$k=0; $cc=0; $ccc=0; $total_cols=0; //$max hits: number of lowest level names; $k: ??; $cc: counter for $last_child_count; $ccc: counter for $parent_id_array
			while ($k<count($child_count[$i-1]) && $cc<$max_hits) {
				//echo ($i-1)." - ".$k." -- ".$child_count[$i-1][$k]."<br>";
				$last_child_count=$child_count[$i-1][$k]; // number of children in the ith level
				$cc=0;
				while ($cc<$last_child_count) {
					// set colspan based on the no children
					//echo $child_count[$i][$cc]."<br>";
					if ($child_count[$i][$cc]==0) $colspan=1;
					else $colspan=$child_count[$i][$cc];
					$total_cols=$total_cols+$colspan;
					// draw table element
					if ($parent_id_array[$i][$ccc]==$unit_strat_name_id) $col="style='background:#FF7272'"; // set bg color if selected strat name
					else $col='';
					echo "<th colspan='$colspan' $col><a href='unit_info.php?name_id=".$parent_id_array[$i][$ccc]."'>".$parent_name_array[$i][$ccc]." ".$parent_rank_array[$i][$ccc]."<br><small>(".$unit_count[$i][$ccc]." units)</small></a></th>";
					++$ccc;
					++$cc;
				}
				if ($last_child_count==0 && $total_cols<$temp2) {
					$total_cols=$total_cols+1;
					echo "<td>&nbsp</td>";
				}
				++$k;
			}
			echo "</tr>";
			}
		echo "</table>
		</div>";
	}


	// returns upstream strat unit hierarchy
	function strat_hierarchy_up($unit_strat_name_id) {
		include('connect.php');

		$parent_id = $unit_strat_name_id;

		# get name rank
		$parent=get_record('strat_names','id',$parent_id);

		#set the counters for cascading down the hierarchy given parent rank
		if ($parent['rank']=='SGp') $n=5;
		else if ($parent['rank']=='Gp') $n=4;
		else if ($parent['rank']=='Fm') $n=3;
		else if ($parent['rank']=='Mbr') $n=2;
		else if ($parent['rank']=='Bed') $n=1;
		else $n=0;

		#initialize 2d arrays for the highest parent
		$child_count[0][0]=get_row_count('strat_tree',"this_name=$parent[id]"); //the number of child names for parent

		#debugging echo "<br>$parent[id]<br>";
		$parent_id_array[0][0]=$parent['id'];
		$parent_name_array[0][0]=$parent['strat_name'];
		$parent_rank_array[0][0]=$parent['rank'];
		$new_parent=implode(',',$parent_id_array[0]);
		$hits[0]=1;

		$whole_family = $new_parent;

		#debugging echo "strat_name_id=$unit_strat_name_id<br><table><tr><th>$parent[id] $parent[strat_name] $parent[rank] (".$child_count[0][0]." Childern)</th><tr>";
		#loop through each level of the hierarchy, from top to bottom (rows in table output)
		for ($i=1; $i < $n; $i++) {
			$query="SELECT strat_names.id, strat_names.strat_name, rank FROM strat_names
			INNER JOIN strat_tree ON strat_names.id=that_name
			WHERE this_name IN ($new_parent)
			ORDER BY this_name,id";
			#debugging  echo "$query<br>";
			$result=mysqli_query($connect_macrostrat, $query);
			$hits[$i]=mysqli_num_rows($result);
			#debugging  echo "<tr>";
			for ($k=0; $k < $hits[$i]; $k++) {
				$row=mysqli_fetch_assoc($result);
				$parent_id_array[$i][$k]=$row['id'];
				$parent_name_array[$i][$k]=$row['strat_name'];
				$parent_rank_array[$i][$k]=$row['rank'];

				#debugging  echo "<td>ID:$temp $row[strat_name] $row[rank] ($temp2 Children)</td>";
			}
			#debugging  echo "</tr>";
			if (isset($parent_id_array[$i])) {
				$new_parent=implode(',',$parent_id_array[$i]);  // all children that will be parents for next iteration
				$whole_family = $whole_family.",".$new_parent;
			}
			mysqli_free_result($result);
		}

		$whole_family_id = explode(",",$whole_family);
		$n_names = count($whole_family_id);
		for($i=0; $i<$n_names; ++$i) {
			$now_name = get_record('strat_names','id',$whole_family_id[$i]);
			$print_temp = $now_name['strat_name']." ".$now_name['rank'];
			// get parent
			$q = "SELECT strat_name, rank, this_name FROM strat_names
			INNER JOIN strat_tree ON this_name=strat_names.id
			WHERE that_name = $whole_family_id[$i]";
			$result = mysqli_query($connect_macrostrat, $q);
			$n_temp = mysqli_num_rows($result);
			while($n_temp>0) {
				$temp = mysqli_fetch_assoc($result);
				$print_temp = $temp['strat_name']." ".$temp['rank']." - ".$print_temp;
				$q = "SELECT strat_name, rank, this_name FROM strat_names
				INNER JOIN strat_tree ON this_name=strat_names.id
				WHERE that_name = ".$temp['this_name'];
				mysqli_free_result($result);
				$result = mysqli_query($connect_macrostrat, $q);
				$n_temp = mysqli_num_rows($result);
			}
			mysqli_free_result($result);
			$print_name[$whole_family_id[$i]] = $print_temp;
		}
		asort($print_name);
		return($print_name);
	}

	// graphi representation of unit attributes
	function bar_codes ($id, $type, $plot_pbdb=TRUE, $div_width = 435) {
		include('connect.php');

		$div_width = $div_width - 25;

		if (is_array($id)) {$id = implode(",", $id);}

		if($type == 'u') {
			$search_type = 'units.id';
		} else if ($type == 's') {
			$search_type = 'units_sections.section_id';
		} else if ($type == 'c') {
			$search_type = 'units.col_id';
		} else if ($type == 'g') {
			$search_type = 'cols.col_group_id';
		}

		// get total unit count
		$q = "SELECT COUNT(units.id) n_units FROM units
		INNER JOIN units_sections ON units.id=unit_id
		INNER JOIN cols ON cols.id=units.col_id
		WHERE status_code LIKE 'active' AND ".$search_type." IN (".$id.")"; //echo $q."<br>";
		$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		$n_units = $result['n_units'];

		// make outer div
		echo "<div style='float:none; margin: 0em auto;'>";

		if($n_units>0) {
			// lith
			$q = "SELECT lith_type, lith_class, COUNT(distinct units.id) n_units FROM units
			INNER JOIN units_sections ON units.id=units_sections.unit_id
			INNER JOIN cols ON cols.id=units.col_id
			INNER JOIN unit_liths ON units.id=unit_liths.unit_id
			INNER JOIN liths ON liths.id=lith_id
			WHERE status_code LIKE 'active' AND ".$search_type." IN (".$id.")
			GROUP BY lith_type, lith_class
			ORDER BY field(lith_class, 'sedimentary','igneous','metamorphic')";
			$lith = mysqli_query($connect_macrostrat, $q);
			$n_lith = mysqli_num_rows($lith);
			if($n_lith>0) {
				// total number of unit lithologies
				$width = 0;
				while($row = mysqli_fetch_assoc($lith)) {
					$width = $width + $row['n_units'];
					$unit_counts[] = $row['n_units'];
				}
				mysqli_data_seek($lith,0);

				echo "<h3>Unit Attributes</h3>
				<h4 id=center style='margin-bottom: 0.1em;'>Lithology (n = ".number_format(array_sum($unit_counts)).")</h4>";
				for($i=0; $i<$n_lith; ++$i) {
					$row = mysqli_fetch_assoc($lith);
					$bar_width = round($row['n_units']/$width*$div_width, 2);
					if($row['lith_type']=="") {
						$lith_name = $row['lith_class'];
					} else {
						$lith_name = $row['lith_class'].": ".$row['lith_type'];
					}
					$bar_color = $lith_color[$lith_name];
					echo "<a title='".$lith_name."'><div id=bar_code style='background-color:".$bar_color."; width:".$bar_width."px;'></div></a>";
				}
				echo "<div id=clear></div>";
			}

			// env - note that there are environs with no environ_type
			$q = "SELECT environ_type, COUNT(distinct units.id) n_units, environ_class FROM units
			INNER JOIN units_sections ON units.id=units_sections.unit_id
			INNER JOIN cols ON cols.id=units.col_id
			INNER JOIN unit_environs ON unit_environs.unit_id=units.id
			INNER JOIN environs ON environs.id=environ_id
			WHERE status_code LIKE 'active' AND ".$search_type." IN (".$id.")
			GROUP BY environ_type, environ_class
			ORDER BY field(environ_class, 'marine','non-marine')";
			$environ = mysqli_query($connect_macrostrat, $q);
			$n_environ = mysqli_num_rows($environ);
			if($n_environ>0) {
				// total number of unit environologies
				$width = 0;
				while($row = mysqli_fetch_assoc($environ)) {
					$width = $width + $row['n_units'];
					$unit_counts[] = $row['n_units'];
				}
				mysqli_data_seek($environ,0);

				echo "<h4 id=center style='margin-bottom: 0.1em;'>Environment (n = ".number_format(array_sum($unit_counts)).")</h4>";

				for($i=0; $i<$n_environ; ++$i) {
					$row = mysqli_fetch_assoc($environ);
					$bar_width = round($row['n_units']/$width*$div_width, 2);
					if($row['environ_type']=="") {
						$environ_name = $row['environ_class'].": indet.";
					} else {
						$environ_name = $row['environ_class'].": ".$row['environ_type'];
					}
					$bar_color = $environ_color[$environ_name];
					echo "<a title='".$environ_name."'><div id=bar_code style='background-color:".$bar_color."; width:".$bar_width."px;'></div></a>";
				}
				echo "<div id=clear></div>";
			}

			// econ
			$q = "SELECT econ, COUNT(distinct units.id) n_units, econ_type, econ_class FROM units
			INNER JOIN units_sections ON units.id=units_sections.unit_id
			INNER JOIN cols ON cols.id=units.col_id
			INNER JOIN unit_econs ON unit_econs.unit_id=units.id
			INNER JOIN econs ON econs.id=econ_id
			WHERE status_code LIKE 'active' AND ".$search_type." IN (".$id.")
			GROUP BY econ
			ORDER BY econ_class, field(econ_type, 'coal','hydrocarbon','nuclear','mineral'), econ";
			$econ = mysqli_query($connect_macrostrat, $q);
			$n_econ = mysqli_num_rows($econ);
			if($n_econ>0) {
				// total number of unit econologies
				$width = 0;
				while($row = mysqli_fetch_assoc($econ)) {
					$width = $width + $row['n_units'];
					$unit_counts[] = $row['n_units'];
				}
				mysqli_data_seek($econ,0);

				echo "<h4 id=center style='margin-bottom: 0.1em;'>Economic (n = ".number_format(array_sum($unit_counts)).")</h4>";

				for($i=0; $i<$n_econ; ++$i) {
					$row = mysqli_fetch_assoc($econ);
					$bar_width = round($row['n_units']/$width*$div_width, 2);
					$econ_name = $row['econ'];
					$bar_color = $econ_color[$econ_name];
					echo "<a title='".$econ_name."'><div id=bar_code style='background-color:".$bar_color."; width:".$bar_width."px;'></div></a>";
				}
				echo "<div id=clear></div>";
			}

			// taxa
			// get all occurrences
			if($plot_pbdb==TRUE) {
				$q = "SELECT occurrences.taxon_no, CONCAT_WS(' ',genus_reso,genus_name,species_reso,species_name) occur_name, taxon_name, taxon_rank FROM units
				INNER JOIN units_sections ON units.id=units_sections.unit_id
				INNER JOIN cols ON cols.id=units.col_id
				INNER JOIN pbdb_matches ON pbdb_matches.unit_id=units.id
				INNER JOIN pbdb.occurrences ON occurrences.collection_no=pbdb_matches.collection_no
				LEFT OUTER JOIN pbdb.authorities ON authorities.taxon_no=occurrences.taxon_no
				WHERE status_code LIKE 'active' AND ".$search_type." IN (".$id.")
				GROUP BY occurrence_no"; //echo $q."<br>";
				$taxa = mysqli_query($connect_macrostrat, $q);
				$n_taxa = mysqli_num_rows($taxa);

				if($n_taxa>0) {
					echo "<h4 id=center style='margin-bottom: 0.1em;'>Paleontology  (".number_format($n_taxa)." occurrences)</h4>";
					// get the class (or special unranked taxon) for each occurrence
					$special = explode(",", "'reptilia','mammalia','amphibia','osteichthyes'");
					while($row=mysqli_fetch_assoc($taxa)) {
						if($row['taxon_rank'] == 'class' || in_array($row['taxon_name'], $special)) {
							$classes[] = $row['taxon_name'];
						} else if ($row['taxon_no']!=0) {
							$q = "SELECT parents.taxon_no, parents.taxon_name, parents.taxon_rank FROM authorities
							INNER JOIN taxa_list_cache ON authorities.taxon_no=child_no
							INNER JOIN authorities parents ON parent_no=parents.taxon_no
							WHERE authorities.taxon_no = ".$row['taxon_no']." AND (parents.taxon_rank LIKE 'class' OR parents.taxon_name IN (".implode(",",$special)."))"; //echo $q."<br>";
							$pbdb = mysqli_query($connect_pbdb, $q);
							$n_class =  mysqli_num_rows($pbdb);
							if($n_class>0) {
								$result = mysqli_fetch_assoc($pbdb);
								$classes[] = $result['taxon_name'];
							} else {
								$unclass[] = 'unclassified';
							}
							mysqli_free_result($pbdb);
						} else {
							$unclass[] = 'unclassified';
						}
					}
					if(isset($classes) && count($classes)>0) {
						$class_counts = array_count_values($classes);
					} else if(isset($classes)==FALSE) {
						$class_counts = array_count_values($unclass);
						unset($unclass);
					}
					$width = array_sum($class_counts);

					// get widths and lump any that form less than 10px
					$other = 0;
					foreach($class_counts as $a_taxon => $key) {
						if(round($class_counts[$a_taxon]/$width*$div_width, 2)<15) {
							$other = $other + $class_counts[$a_taxon];
						} else {
							$final_classes[$a_taxon] = $class_counts[$a_taxon];
						}
					}
					$n_colors = count($final_classes);
					if(isset($unclass)) $final_classes['unclassified'] = count($unclass);
					if($other>0) {$final_classes['other']  = $other;}
					unset($key);
					$width = array_sum($final_classes);
					$color_counter = (1000-(1000 % $n_colors))/$n_colors;
					$this_color = 0;
					foreach($final_classes as $a_taxon => $key) {
						$bar_width = $final_classes[$a_taxon]/$width*$div_width;
						if($a_taxon=='other') {
							echo "<a title='other taxa'><div id=bar_code style='background-color:#FFFFFF; width:".$bar_width."px;'></div></a>";
						} else if($a_taxon=='unclassified') {
							echo "<a title='unclassified taxa'><div id=bar_code style='background-color:#000000; width:".$bar_width."px;'></div></a>";
						} else {
							$bar_color = $taxon_color[$this_color];
							$this_color = $this_color+$color_counter;
							echo "<a title='".$a_taxon."'><div id=bar_code style='background-color:".$bar_color."; width:".$bar_width."px;'></div></a>";
						}
					}
					echo "<div id=clear></div>";
				}
				mysqli_free_result($taxa);
			}
			echo "</div>";
			mysqli_free_result($lith);
			mysqli_free_result($environ);
			mysqli_free_result($econ);

			return(NULL);
		} else {
			return(NULL);
		}
	}

	// draws time scale for unit view with unit's ages highlighted
	function info_time_scale($unit_id) {
		include ('connect.php');
		if(is_array($unit_id)) $unit_id = implode(",",$unit_id);

		// get time_scale
		$q = "SELECT project, timescale FROM units
		INNER JOIN cols ON cols.id=col_id
		INNER JOIN projects ON projects.id=project_id
		INNER JOIN timescales ON timescales.id=timescale_id
		WHERE units.id IN ($unit_id)
		GROUP BY timescales.id";
		$result = mysqli_query($connect_macrostrat, $q);
		if(mysqli_num_rows($result)>1) $time_scale = 'international ages';
		else {
			$row = mysqli_fetch_assoc($result);
			if($row['project'] == 'North America') $time_scale = 'custom COSUNA';
			else $time_scale = $row['timescale'];
		}
		mysqli_free_result($result);

		// get unit info with ranges
		$q = "SELECT b.age_bottom, t.age_top, b.id bottom_interval, t.id top_interval, timescale FROM units
		INNER JOIN intervals b ON b.id=FO
		INNER JOIN intervals t ON t.id=LO
		LEFT OUTER JOIN timescales_intervals ON b.id=interval_id
		LEFT OUTER JOIN timescales ON timescales.id=timescale_id
		WHERE units.id IN ($unit_id)
		GROUP BY units.id";
		$units = mysqli_query($connect_macrostrat, $q);
		$n_units = 	mysqli_num_rows($units);

		while($row = mysqli_fetch_assoc($units)) {
			$unit_max[] = $row['age_bottom'];
			$unit_min[] = $row['age_top'];
		}
		$interval_max = max($unit_max);
		$interval_min = min($unit_min);

		// get max and min periods +/- one on either side
		$q = "SELECT intervals.id, interval_name, age_bottom, age_top FROM intervals
		LEFT OUTER JOIN timescales_intervals ON interval_id=intervals.id
		LEFT OUTER JOIN timescales ON timescales.id=timescale_id
		WHERE (timescale LIKE 'international periods' AND age_bottom<=542) OR interval_name LIKE 'Precambrian'
		GROUP BY intervals.id
		ORDER BY age_bottom";
		$periods = mysqli_query($connect_macrostrat, $q);
		$n_periods = mysqli_num_rows($periods);

		$counter = 0;
		while($row = mysqli_fetch_assoc($periods)) {
			$period_id[] = $row['id'];
			if($interval_max<=$row['age_bottom'] && $interval_max>$row['age_top']) {
				$max_period = $counter;
			}
			if($interval_min<$row['age_bottom'] && $interval_min>=$row['age_top']) {
				$min_period = $counter;
			}
			++$counter;
			$max_name = $row['interval_name'];
		}
		if($max_name == 'Precambrian') $n = $n_periods-1;
		else $n = $n_periods;
		$period_range = range(max(0, $min_period-1), min($n, $max_period+1));
		mysqli_data_seek($periods, $period_range[0]);
		for($i=0; $i<count($period_range); ++$i) {
			$row = mysqli_fetch_assoc($periods);
			$period_id[] = $row['id'];
			$period_max[] = $row['age_bottom'];
			$period_min[] = $row['age_top'];
		}
		$period_max = max($period_max);
		$period_min = min($period_min);
		if($time_scale!='international periods') {
			// get time scale intervals with period names
			$q = "SELECT intervals.id, intervals.age_bottom, intervals.age_top, intervals.interval_name,
			periods.interval_name period_name, periods.id period_id FROM intervals
			INNER JOIN timescales_intervals ON interval_id=id
			INNER JOIN timescales ON timescales.id=timescale_id
			INNER JOIN (SELECT intervals.id, interval_name, age_bottom, age_top FROM intervals
				LEFT OUTER JOIN timescales_intervals ON interval_id=intervals.id
				WHERE (timescale_id=3 AND age_bottom<=542) OR interval_name LIKE 'Precambrian'
				GROUP BY intervals.id) periods ON periods.age_bottom > intervals.age_top AND periods.age_top < intervals.age_bottom
			WHERE timescale LIKE '$time_scale' AND intervals.age_bottom<=$period_max AND intervals.age_top>=$period_min
			ORDER BY intervals.age_bottom";
			$ts = mysqli_query($connect_macrostrat, $q);

			$scaler = 1.2;

			echo "<div style='float: right; margin-bottom: 10px;'>";

			while($row=mysqli_fetch_assoc($ts)) $period_height[] = $row['period_name'];
			$period_height = array_count_values($period_height);
			mysqli_data_seek($ts, 0);

			echo "<div id=col_view style='height:".(array_sum($period_height)*$scaler*0.75)."em'>";

			$top = 0;
			foreach($period_height as $i => $key) {
				echo "<div id=ts_period style='height:".($period_height[$i]*$scaler)."em; line-height:".($period_height[$i]*$scaler)."em; top:".$top."em'>$period[$i]</div>";
				$top = $top + $period_height[$i]*$scaler;
			}

			$top = 0;
			while($row=mysqli_fetch_assoc($ts)) {
				$unit_ht = $scaler;
				$bg_color = '#FFFFFF';
				for($i=0; $i<$n_units; ++$i) {
					if($row['age_bottom']>$unit_min[$i] && $row['age_top']<$unit_max[$i]) {
						$bg_color = '#FF7272';
						break;
					}
				}
				echo "<div id=ts_info style='top:".$top."em; height: ".$unit_ht."em; line-height: ".$unit_ht."em; background-color:$bg_color;'>$row[interval_name]</div>";
				$top = $top + $unit_ht;
			}
			echo "</div></div>";
		}
		echo "<div id=clear></div>";
		return(NULL);
	}

	// makes global map with project areas highlighted
	function make_proj_map($session_proj) {
		//print_r($session_proj);
		$temp_project = array();
		$fill_continents = 1;

		$my_ds = array_search("'Deep Sea'", $session_proj);
		if($my_ds === FALSE) {
			$ds_color = 'rgb(1,1,1,1)';
		} else {
			$ds_color = 'rgb(0,0,1,0.75)';
			if(count($session_proj)==1) $fill_continents = 0;
		}

		$my_na = array_search("'North America'", $session_proj);
		if($my_na !== FALSE) {
			$temp_project[] = "'USA','USA:Alaska','Canada'";
		}

		$my_nz = array_search("'New Zealand'", $session_proj);
		if($my_nz !== FALSE) {
			$temp_project[] = "'New Zealand:North Island','New Zealand:South Island'";
			$nz_rect = "rect(160, -53, 180, -30, border=rgb(1,0,0,0.7), lwd=1);";
		} else {
			$nz_rect = '';
		}

		$my_au = array_search("'Australia'", $session_proj);
		if($my_au !== FALSE) {
			$temp_project[] = "'Australia','Australia:Tasmania'";
		}

		$my_carib = array_search("'Caribbean'", $session_proj);
		if($my_carib !== FALSE) {
			$temp_project[] = "'Venezuela','Colombia', 'Belize', 'Guatemala', 'Honduras', 'Nicaragua', 'El Salvador', 'Panama', 'Costa Rica',
			'Puerto Rico','Cayman Islands:Grand Cayman','Cayman Islands:Little Cayman',
			'Virgin Islands:Saint Thomas','Virgin Islands:Tortola','Virgin Islands:Anegada','Virgin Islands:Saint John','Virgin Islands:Saint Croix',
			'Antigua', 'Barbuda','Saint-Martin','Saint Kitts','Saint Eustatius','Montserrat',
			'Dominica','Saint Lucia' ,'Saint Vincent', 'Grenada', 'Barbados','Trinidad' ,'Tobago',
			'Aruba','Curacao','Bonaire','Guadeloupe:Grande-Terre','Guadeloupe:Basse-Terre','Martinique',
			'Cuba','Jamaica','Haiti','Dominican Republic'";
		}
		//print_r( $temp_project); echo"<br><br>";

		// name file and set write permissions
		$icon_file = "'proj_icon.png'";
		$img_dir = getcwd().'/images';

		$r_code = "
			library(maps);
			setwd('$img_dir');
			fill_continents <- $fill_continents;
			png(filename=$icon_file, height=78, width=190, bg='transparent');
			par(mar=c(0,0,1,0), xaxs='i', yaxs='i');
			plot(1:10, xlim=c(-180,180), ylim=c(-90,90), type='n', axes=FALSE, frame.plot=TRUE, xlab='', ylab='', main='Selected Projects', cex.main=0.75);
			rect(-180, -90, 180, 90, col=$ds_color, border=$ds_color);
			map('world', add=TRUE, interior=FALSE, fill=TRUE, col='white', mar=c(0,0,0,0), border=0.00, lty=0);
			map('world', add=TRUE, col='white', mar=c(0,0,0,0), border=0.00, lwd=1.5);
			map('world', add=TRUE, col='black', interior=FALSE, mar=c(0,0,0,0), border=0.00, lwd=1.5);
			if(fill_continents==1) {
				map('world',c(".implode(",",$temp_project)."), add=TRUE, fill=TRUE, col=rgb(1,0,0,0.7), mar=c(0,0,0,0), border=0.00, lty=0, exact=TRUE);
				map('world',c(".implode(",",$temp_project)."), add=TRUE, col=rgb(1,0,0,0.7), mar=c(0,0,0,0), border=0.00, lwd=1.25, exact=TRUE);
			}
			$nz_rect
			dev.off();";
		//echo $r_code."<br><br>";

		$file_name_r = "temp.r";
		$fh = fopen($file_name_r, 'w');
		chmod($file_name_r, 0666);
		fwrite($fh, $r_code);
		fclose($fh);
		$cmd = "echo 'rscript <- \"$file_name_r\"; source(rscript)' | " . "/usr/bin/R --slave 2>&1";
		exec($cmd, $r_ran);
/*		if(count($r_ran)>0) {
			echo "R ran: "; print_r($r_ran); echo "<br>";
		}
*/		unlink($file_name_r);
	}
?>
