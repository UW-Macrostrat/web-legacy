<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	require_once('macro_header.html');
	if (session_id()=="") session_start();
?>


<?php
	//error_reporting(E_ALL);

	// SET UP PROJECT MENU
	// pre-check projects in session
	$q = "SELECT id, project FROM projects ORDER BY field(project, 'Deep Sea','Australia','New Zealand','Caribbean','North America') DESC";
	$proj = mysqli_query($connect_macrostrat, $q);
	while($row=mysqli_fetch_assoc($proj)) {
		$temp_proj[] = $row['project'];
	}
	$n_proj = mysqli_num_rows($proj);
	mysqli_free_result($proj);
	$_SESSION['project_list'] = $temp_proj;
	$_SESSION['n_proj'] = $n_proj;
	
	if(isset($_SESSION['project'])) make_proj_map($_SESSION['project']);
	else make_proj_map(array("'North America'"));
	
	// query to get used lithologies
	$q = "SELECT lith, lith_type, lith_class FROM liths 
	INNER JOIN unit_liths ON liths.id=lith_id 
	GROUP BY lith 
	ORDER BY field(lith_class, 'sedimentary','igneous','metamorphic'), field(lith_type,'siliciclastic','carbonate','evaporite','organic','chemical','volcanic','plutonic'), lith";
	$lith = mysqli_query($connect_macrostrat, $q);
	$n_lith = mysqli_num_rows($lith);
	
	// query to get used attribute types
	$q = "SELECT att_type FROM lith_atts
	INNER JOIN unit_liths_atts ON lith_atts.id=lith_att_id 
	GROUP BY att_type 
	ORDER BY field(att_type,'color','sed structure','bedform','grains','lithology') DESC";
	$lith_att = mysqli_query($connect_macrostrat, $q);
	$n_lith_att = mysqli_num_rows($lith_att);
	
	// query to get used environments
	$q = "SELECT environ, environ_type, environ_class FROM environs 
	INNER JOIN unit_environs ON environs.id=environ_id 
	GROUP BY environ 
	ORDER BY environ_class, field(environ_type,'siliciclastic','carbonate','fluvial','lacustrine','eolian','glacial','landscape'), environ";
	$environ = mysqli_query($connect_macrostrat, $q);
	$n_environ = mysqli_num_rows($environ);
	
	// query to get used econments
	$q = "SELECT econ, econ_type, econ_class FROM econs 
	INNER JOIN unit_econs ON econs.id=econ_id 
	GROUP BY econ 
	ORDER BY field(econ_class,'energy','precious commodity'), field(econ_type,'coal','hydrocarbon','nuclear','mineral'), econ";
	$econ = mysqli_query($connect_macrostrat, $q);
	$n_econ = mysqli_num_rows($econ);
	
	//get total number of macrostrat units
	$q = "SELECT count(units.id) n_units FROM units
	INNER JOIN cols ON cols.id=col_id
	WHERE status_code LIKE 'active'";
	$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	$database_size = $result['n_units'];
	
	// get number units with dom lith atts
	$q = "SELECT count(distinct units.id) n_att FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN unit_liths ON units.id=unit_id
	INNER JOIN unit_liths_atts ON unit_liths.id=unit_lith_id
	WHERE status_code LIKE 'active' AND dom LIKE 'dom'";
	$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	$n_dom_atts = round($result['n_att']/$database_size*100);
	
	// get number units with sub liths
	$q = "SELECT count(distinct units.id) n_lith FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN unit_liths ON units.id=unit_id
	WHERE status_code LIKE 'active' AND dom LIKE 'sub'";
	$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	$n_sub_liths = round($result['n_lith']/$database_size*100);
	
	// get number units with sub lith atts
	$q = "SELECT count(distinct units.id) n_att FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN unit_liths ON units.id=unit_id
	INNER JOIN unit_liths_atts ON unit_liths.id=unit_lith_id
	WHERE status_code LIKE 'active' AND dom LIKE 'sub'";
	$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	$n_sub_atts = round($result['n_att']/$database_size*100);
	
	//get number of sedimentary units
	$q = "SELECT count(distinct units.id) n_units FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN unit_liths ON units.id=unit_id
	INNER JOIN liths ON liths.id=lith_id
	WHERE status_code LIKE 'active' AND dom LIKE 'dom' AND lith_class LIKE 'sedimentary'";
	$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	$n_sed_units = $result['n_units'];
	
	//get number of sedimentary units with environments
	$q = "SELECT count(distinct units.id) n_units FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN unit_environs ON units.id=unit_id
	WHERE status_code LIKE 'active'";
	$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	$pct_env_units = round($result['n_units']/$n_sed_units*100);
	
	//get number of units with econs
	$q = "SELECT count(distinct units.id) n_units FROM units
	INNER JOIN cols ON cols.id=col_id
	INNER JOIN unit_econs ON units.id=unit_id
	WHERE status_code LIKE 'active'";
	$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
	$pct_econ_units = round($result['n_units']/$database_size*100);
	
	// get geomap projects with polygons
	$q = "SELECT project FROM geomaps.geopolys
	INNER JOIN geomaps.projects ON projects.id=project_id
	WHERE project NOT LIKE 'USGS KML State Maps' 
	GROUP BY project";
	$map_proj = mysqli_query($connect_macrostrat, $q);
	$n_map_proj = mysqli_num_rows($map_proj);
	
	echo "
	<div class=short_bg>
		<h1>Search the Macrostrat Database</h1>
		<!-- searh form -->
		<form action='search.php' method='post' name='main_search_form' class=search_form>
			<fieldset>
				<div>
					Macrostrat Project:<br>
					<table class=search_form><tr>";
						for($i=0; $i<$n_proj; ++$i) {
							if(isset($_SESSION['project'])===FALSE) {
								if($temp_proj[$i]=='North America') {
									echo "<td><input type=checkbox checked name='project[]' value='".$temp_proj[$i]."'>".$temp_proj[$i]."</td>";
								} else {
									echo "<td><input type=checkbox name='project[]' value='".$temp_proj[$i]."'>".$temp_proj[$i]."</td>";
								}
							} else {
								if(stripos(implode(",",$_SESSION['project']), $temp_proj[$i])!==FALSE) {
									echo "<td><input type=checkbox checked name='project[]' value='$temp_proj[$i]'>".$temp_proj[$i]."</td>";
								} else {
									echo "<td><input type=checkbox name='project[]' value='$temp_proj[$i]'>".$temp_proj[$i]."</td>";
								}
							}
						}
					echo "</tr></table>
				</div>
				
				<div class=proj_icon style='position: absolute; top: 100px; left: 740px;'><img src='images/proj_icon.png'></div>
				
				<div>
					Unit Name: <input type='text' name='unit_name' size=35 /> See a <a href='unit_list.php'>complete list</a> of unit names.
				</div>
				
				<div>
					<div>Plot Geologic Map Intersection (<em>only with unit names seaerch</em>):</div>";
						for($i=0; $i<$n_map_proj; ++$i) {
							$temp_map_proj = mysqli_fetch_assoc($map_proj);
							if(isset($_SESSION['geomaps_proj']) && $_SESSION['geomaps_proj']==$temp_map_proj['project']) $map_proj_check = 'checked';
							else $map_proj_check = '';
							echo "<div><input type='radio' name='plot_geomaps' value='".$temp_map_proj['project']."' ".$map_proj_check."/>".$temp_map_proj['project']."</div>";
						}
						if(isset($_SESSION['geomaps_proj']) && $_SESSION['geomaps_proj']!='none') $map_proj_check = '';
						else $map_proj_check = 'checked';
						echo "<div><input type='radio' name='plot_geomaps' value='none' ".$map_proj_check."/>None</div>";				
				echo "
				</div>
				
				<div>
					Time interval (or age in Ma): <input type='text' name='max_age' size=35 /> \tto\t <input type='text' name='min_age' size=35 />
				</div>
				
				<div class=form_info>
					<a title='$pct_env_units% of units have an environment entered'>Environment: 
					<select name='environment'>";
						echo "<option></option>";
						$row = mysqli_fetch_assoc($environ); #print_r($environ);
						echo "<option value='$row[environ_class]'>---".$row['environ_class']."---</option>";echo "<option></option>";
						echo "<option value='$row[environ]'>".$row['environ']."</option>";
						$environ_class=$row['environ_class'];
						$environ_type=$row['environ_type'];
						for ($i=1; $i<$n_environ; ++$i) {
							$row = mysqli_fetch_assoc($environ); #print_r($environ);
							if($environ_class==$row['environ_class']) {
								if($environ_type==$row['environ_type']) {
									echo "<option value='$row[environ]'>".$row['environ']."</option>";
									$environ_type=$row['environ_type'];
								} else {
									echo "<option></option><option value='$row[environ_type]'>-".$row['environ_type']."</option>";echo "<option></option>";
									echo "<option value='$row[environ]'>".$row['environ']."</option>";
									$environ_type=$row['environ_type'];
								}
								$environ_class=$row['environ_class'];
							} else {
								echo "<option></option><option value='$row[environ_class]'>---".$row['environ_class']."---</option>";echo "<option></option>";
								echo "<option value='$row[environ]'>".$row['environ']."</option>";
								$environ_class=$row['environ_class'];
								$environ_type=$row['environ_type'];
							}
						}
					echo "</select></a>
				
					<a title='$pct_econ_units% of units have an economic resource entered'>Economic: 
					<select name='economic'>";
						echo "<option></option>";
						$row = mysqli_fetch_assoc($econ); #print_r($econ);
						echo "<option value='$row[econ_class]'>---".$row['econ_class']."---</option>";echo "<option></option>";
						echo "<option value='$row[econ_type]'>-".$row['econ_type']."</option>";echo "<option></option>";
						echo "<option value='$row[econ]'>".$row['econ']."</option>";
						$econ_class=$row['econ_class'];
						$econ_type=$row['econ_type'];
						for ($i=1; $i<$n_econ; ++$i) {
							$row = mysqli_fetch_assoc($econ); #print_r($econ);
							if($econ_class==$row['econ_class']) {
								if($econ_type==$row['econ_type']) {
									echo "<option value='$row[econ]'>".$row['econ']."</option>";
									$econ_type=$row['econ_type'];
								} else {
									echo "<option></option><option value='$row[econ_type]'>-".$row['econ_type']."</option>";echo "<option></option>";
									echo "<option value='$row[econ]'>$row[econ]</option>";
									$econ_type=$row['econ_type'];
								}
								$econ_class=$row['econ_class'];
							} else {
								echo "<option></option><option value='$row[econ_class]'>---".$row['econ_class']."---</option>";echo "<option></option>";
								echo "<option value='$row[econ]'>$row[econ]</option>";
								$econ_class=$row['econ_class'];
								$econ_type=$row['econ_type'];
							}
						}
					echo "</select></a>
				</div>
				
				<div>
					Surface/Subsurface: 
					<select name='outcrop'>";
						echo "<option value='all'>all</option>";
						echo "<option value='surface'>surface outcrop</option>";
						echo "<option value='subsurface'>subsurface</option>";
						echo "<option value='both'>both</option>";
					echo "</select>
				</div>
				
				<div>
					<input type=checkbox name='search_collections' checked> Search Fossil Collections (may be slow)<br>
					Taxon Name (may be slow): <input type='text' name='taxon_name' size=35 /><br>
					<input type=checkbox name='plot_collections' checked> Plot Fossil Collections
				</div>
				<div><input type='submit' name='form_submit' value='Search Macrostrat Units'></div>
				<div>
					<div id=clear></div>
					<div class=lith_form style='float:left;'>
					<table>
						<tr><td colspan=2 class=form_info>
							<a title='All units have at least 1 dominant lithology'><strong>Dominant Lithology:</strong>
							<select name='dom_lithology'>";
								echo "<option></option>";
								$row = mysqli_fetch_assoc($lith); #print_r($lith);
								echo "<option value='".$row['lith_class']."'>---".$row['lith_class']."---</option>";echo "<option></option>";
								echo "<option value='".$row['lith_type']."'>-".$row['lith_type']."</option>";echo "<option></option>";
								echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
								$lith_class=$row['lith_class'];
								$lith_type=$row['lith_type'];
								for ($i=1; $i<$n_lith; ++$i) {
									$row = mysqli_fetch_assoc($lith); #print_r($lith);
									if($lith_class==$row['lith_class']) {
										if($lith_type==$row['lith_type'] & $row['lith_class']!='metamorphic') {
											echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
											$lith_type=$row['lith_type'];
										} else if ($row['lith_class']!='metamorphic') {
											echo "<option></option><option value='".$row['lith_type']."'>-".$row['lith_type']."</option>";echo "<option></option>";
											echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
											$lith_type=$row['lith_type'];
										} else {
											echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
											$lith_type=$row['lith_type'];
										}
										$lith_class=$row['lith_class'];
									} else {
										echo "<option></option><option value='".$row['lith_class']."'>---".$row['lith_class']."---</option>";echo "<option></option>";
										echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
										$lith_class=$row['lith_class'];
									}
								}
							echo "</select>
						</a></td></tr>

						<tr><td colspan=2 class=form_info><a title='$n_dom_atts% of units have a dominant lithology attribute entered'><br>Lithology Attributes:</a></td></tr>

						<tr><td>";
							while($row=mysqli_fetch_assoc($lith_att)) {								
								echo "<tr class=att_header><td colspan=2><em>$row[att_type]</em></td></tr>";
								$q = "SELECT distinct lith_att FROM lith_atts
								INNER JOIN unit_liths_atts ON lith_atts.id=lith_att_id 
								WHERE att_type LIKE '$row[att_type]'";
								$result = mysqli_query($connect_macrostrat, $q);
								
								for($i=0; $i<mysqli_num_rows($result); ++$i) {
									$temp_att = mysqli_fetch_assoc($result);
									if ($i % 2 == 0) {  // if $i is even
										echo "<tr><td><input type=checkbox name='dom_att[]' value='".$temp_att['lith_att']."'>".$temp_att['lith_att']."</td>";
									} else {
										echo "<td><input type=checkbox name='dom_att[]' value='".$temp_att['lith_att']."'>".$temp_att['lith_att']."</td></tr>";
									}
								}
								mysqli_free_result($result);
								echo "</tr>";
							}
						echo "</tr></table>
					</div>";
					
					mysqli_data_seek($lith, 0);
					mysqli_data_seek($lith_att, 0);
					
					echo "<div class=lith_form style='float:right;'>
						<table>
							<tr><td colspan=2 class=form_info><a title='$n_sub_liths% of units have a subordinate lithology entered'>Subordinate Lithology:
							<select name='sub_lithology'>";
								echo "<option></option>";
								$row = mysqli_fetch_assoc($lith); #print_r($lith);
								echo "<option value='".$row['lith_class']."'>---".$row['lith_class']."---</option>";echo "<option></option>";
								echo "<option value='".$row['lith_type']."'>-".$row['lith_type']."</option>";echo "<option></option>";
								echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
								$lith_class=$row['lith_class'];
								$lith_type=$row['lith_type'];
								for ($i=1; $i<$n_lith; ++$i) {
									$row = mysqli_fetch_assoc($lith); #print_r($lith);
									if($lith_class==$row['lith_class']) {
										if($lith_type==$row['lith_type'] & $row['lith_class']!='metamorphic') {
											echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
											$lith_type=$row['lith_type'];
										} else if ($row['lith_class']!='metamorphic') {
											echo "<option></option><option value='".$row['lith_type']."'>-".$row['lith_type']."</option>";echo "<option></option>";
											echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
											$lith_type=$row['lith_type'];
										} else {
											echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
											$lith_type=$row['lith_type'];
										}
										$lith_class=$row['lith_class'];
									} else {
										echo "<option></option><option value='".$row['lith_class']."'>---".$row['lith_class']."---</option>";echo "<option></option>";
										echo "<option value='".$row['lith']."'>".$row['lith']."</option>";
										$lith_class=$row['lith_class'];
									}
								}
							echo "</select></a></td></tr>
							
							<tr><td colspan=2 class=form_info><a title='$n_sub_atts% of units have a subordinate lithology attribute entered'><br>Lithology Attributes:</a></td></tr>
							
							<tr><td>";
							while($row=mysqli_fetch_assoc($lith_att)) {								
								echo "<tr class=att_header><td colspan=2><em>$row[att_type]</em></td></tr>";
								$q = "SELECT distinct lith_att FROM lith_atts
								INNER JOIN unit_liths_atts ON lith_atts.id=lith_att_id 
								WHERE att_type LIKE '$row[att_type]'";
								$result = mysqli_query($connect_macrostrat, $q);
								
								for($i=0; $i<mysqli_num_rows($result); ++$i) {
									$temp_att = mysqli_fetch_assoc($result);
									if ($i % 2 == 0) {  // if $i is even
										echo "<tr><td><input type=checkbox name='sub_att[]' value='".$temp_att['lith_att']."'>".$temp_att['lith_att']."</td>";
									} else {
										echo "<td><input type=checkbox name='sub_att[]' value='".$temp_att['lith_att']."'>".$temp_att['lith_att']."</td></tr>";
									}
								}
								mysqli_free_result($result);
								echo "</tr>";
							}
						echo "</td></tr></table>
					</div>
				</div>
			</fieldset>
			<div><input type='submit' name='form_submit' value='Search Macrostrat Units'></div>
		</form>
	</div>";
	
	mysqli_free_result($lith);
	mysqli_free_result($lith_att);
	mysqli_free_result($environ);
	mysqli_free_result($econ);
	mysqli_free_result($map_proj);
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>