<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	session_start();
	
	// if no search has been done, redirect to home page
	if(isset($_POST['header_search'])==FALSE && isset($_POST['name_select'])==FALSE && isset($_POST['form_submit'])==FALSE) {
		page_top();		
		redirect_page($d=0, $page='search_form', '');
		page_bottom();
		exit;
	}
?>

<?php
	//error_reporting(E_ALL);
		 
	$track_page=1;
	
	// original search
	if(isset($_POST['header_search'])) {  // search from quick search in header
		// if search form submitted but empty
		if (strip_tags($_POST['header_search'])=='')  { 
			redirect_page($d=0, $page='search_form', ''); exit;
		}
		// get unit ids or names
		$selected_units = explode(",",strip_tags($_POST['header_search']));
		$n_selected = count($selected_units);
		if($n_selected!=1) {
			$_SESSION['error'] = "Please only enter one unit name";
			page_top();
			redirect_page($d=0, $page='error', '');page_bottom();
			exit;
		} else if(is_numeric($selected_units)) {
			$_SESSION['error'] = "Please do not enter numeric unit names";
			page_top();
			redirect_page($d=0, $page='error', '');
			page_bottom();
			exit;
		} else if ($n_selected==0) {
			page_top();
			redirect_page($d=0, $page='search_form', '');
			page_bottom();
			exit;
		} else {
			$my_name = mysqli_escape_string($connect_macrostrat, $selected_units[0]);
		}
		
		$my_project = array("'North America'","'Caribbean'","'New Zealand'","'Australia'");
		$_SESSION['project'] = $my_project;
		make_proj_map($_SESSION['project']);
		
		// if there is more than one matched unit name, ask which is sought (if searched on unit name rather than id)
		$q = "SELECT strat_names.strat_name, rank, strat_names.id, project, count(distinct unit_strat_names.unit_id) n_units FROM units 
		INNER JOIN cols ON cols.id=units.col_id
		INNER JOIN projects ON projects.id=project_id
		INNER JOIN unit_strat_names ON units.id=unit_id
		INNER JOIN strat_names ON strat_names.id=strat_name_id
		WHERE strat_names.strat_name LIKE '%$my_name%' AND project IN (".implode(",",$_SESSION['project']).")
		GROUP BY strat_names.id
		ORDER BY count(distinct unit_strat_names.unit_id) DESC, strat_names.strat_name"; 
		$names = mysqli_query($connect_macrostrat, $q);
		$n_names = mysqli_num_rows($names);
		
		if($n_names==0) { // no matches
			// load header
			$_SESSION['error'] = "There are no units that match '".$my_name."'";
			page_top();
			redirect_page($d=0, $page='error', '');
			page_bottom();
			exit;
		} else if($n_names==1) { // exactly one name match
			$result = mysqli_fetch_assoc($names);
			$name_id = $result['id'];
			
			$q = "SELECT units.id FROM units INNER JOIN unit_strat_names ON unit_id=units.id WHERE strat_name_id=$name_id";
			$units = mysqli_query($connect_macrostrat, $q);
			$n_units = mysqli_num_rows($units);
			if($n_units > 1) {
				mysqli_free_result($units);
				page_top();
				redirect_page($d=0, $page='unit_info', 'name_id='.$name_id);
				page_bottom();
				exit;
			} else {
				$temp = mysqli_fetch_assoc($units);
				$unit_id = $temp['id'];
				mysqli_free_result($units);
				page_top();
				redirect_page($d=0, $page='unit_info', 'unit_id='.$unit_id);
				page_bottom();
				exit;
			}
		} else {// multiple matches
			$result = mysqli_fetch_assoc($names);
			$final_names = strat_hierarchy_up($result['id']);
			$temp_id = strat_hierarchy_down($result['id']);
			for($i=1; $i<$n_names; ++$i) {
				$result = mysqli_fetch_assoc($names);
				$final_names = $final_names + strat_hierarchy_up($result['id']);
				$temp_id = array_merge($temp_id, strat_hierarchy_down($result['id']));
			}
			
			$q_units = "SELECT units.id unit_id, units.strat_name orig_name, strat_names.id strat_id, strat_names.strat_name, rank, section_id, 
			col_id, col_area, col_name, b.age_bottom, t.age_top, units.color, unit_hex, text_hex FROM units
			INNER JOIN colors ON units.color = colors.color
			INNER JOIN 	cols ON cols.id=col_id
			INNER JOIN intervals b ON FO=b.id
			INNER JOIN intervals t ON LO=t.id
			INNER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id 
			WHERE strat_names.id IN (".implode(",",$temp_id).") 
			GROUP BY units.id 
			ORDER BY col_id, age_bottom, FO_h, age_top";
			
			$q_info = "SELECT COUNT(distinct units.id) n_units, COUNT(distinct col_id) n_col, SUM(col_area) col_area, 
			AVG(b.age_bottom-t.age_top) duration FROM units
			INNER JOIN 	cols ON cols.id=col_id
			INNER JOIN intervals b ON FO=b.id
			INNER JOIN intervals t ON LO=t.id
			INNER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id 
			WHERE strat_names.id IN (".implode(",",$temp_id).")";
			
			$q_matches = "SELECT count(distinct pbdb_matches.unit_id) n_units, count(distinct pbdb_matches.collection_no) n_collections, count(distinct occurrence_no) n_occurrences, count(distinct taxon_no) n_taxa FROM pbdb_matches 
			INNER JOIN pbdb.collections ON collections.collection_no = pbdb_matches.collection_no
			INNER JOIN pbdb.occurrences ON occurrences.collection_no = pbdb_matches.collection_no
			INNER JOIN unit_strat_names ON pbdb_matches.unit_id=unit_strat_names.unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id 
			WHERE pbdb_matches.release_date <= now() AND strat_names.id IN (".implode(",",$temp_id).")";
			
			if($n_names>1) {$name_form = 1;}
			mysqli_data_seek($names, 0);			
		}
		
	} else if(isset($_POST['form_submit'])) {  // search from advanced search form
		// set projects
		for($i=0; $i<$_SESSION['n_proj']; ++$i) {
			$proj_temp = str_replace(" ","_",$_SESSION['project_list'][$i]);
			if(isset($_POST[$proj_temp])) $my_project[] = "'".$_SESSION['project_list'][$i]."'";
		}
		if(isset($my_project)==FALSE) $my_project = "'North America'";
		else if(count($my_project)>1) $my_project = implode(",",$my_project);
		else $my_project = $my_project[0];
		$_SESSION['project'] = $my_project;
		make_proj_map($_SESSION['project']);
		
		// get and clean form variables
		$my_name = (string) strip_tags($_POST['unit_name']); $my_name = mysqli_escape_string($connect_macrostrat, $my_name);
		$my_min = strip_tags($_POST['min_age']); $my_min = mysqli_escape_string($connect_macrostrat, $my_min);
		$my_max = strip_tags($_POST['max_age']); $my_max = mysqli_escape_string($connect_macrostrat, $my_max);
		$my_lith = (string) strip_tags($_POST['lithology']); $my_lith = mysqli_escape_string($connect_macrostrat, $my_lith);
		$my_env = (string) strip_tags($_POST['environment']); $my_env = mysqli_escape_string($connect_macrostrat, $my_env);
		$my_econ = (string) strip_tags($_POST['economic']); $my_econ = mysqli_escape_string($connect_macrostrat, $my_econ);
		$my_taxon = (string) strip_tags($_POST['taxon_name']); $my_taxon = mysqli_escape_string($connect_pbdb, $my_taxon);
		
		$my_search="$my_name $my_min $my_max $my_lith $my_env $my_econ $my_taxon";
		$mys_search=trim($my_search);
		
		if($my_name =='' && $my_min=='' && $my_max=='' && $my_lith=='' && $my_env=='' && $my_econ=='' && $my_taxon=='') {
			redirect_page($d=0, $page='search_form', ''); exit;
		}
		
		$print_search_results = "";
		
		$joins = " INNER JOIN cols ON cols.id=col_id
		INNER JOIN projects ON projects.id=project_id ";
		$where = " WHERE project IN (".$_SESSION['project'].")";
		if($my_name!="") {
			// if there is more than one matched unit name, ask which is sought (if searched on unit name rather than id)
			$q = "SELECT strat_names.strat_name, rank, strat_names.id, project, count(distinct unit_strat_names.unit_id) n_units FROM units 
			INNER JOIN cols ON cols.id=units.col_id
			INNER JOIN projects ON projects.id=project_id
			INNER JOIN unit_strat_names ON units.id=unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id
			WHERE strat_names.strat_name LIKE '%".$my_name."%' AND project IN (".$_SESSION['project'].")
			GROUP BY strat_names.id
			ORDER BY count(distinct unit_strat_names.unit_id) DESC, strat_names.strat_name"; //echo $q."<br>";
			$names = mysqli_query($connect_macrostrat, $q);
			$n_names = mysqli_num_rows($names);
			
			if($n_names==0) { // no matches
				// load header
				$_SESSION['error'] = "There are no units that match '".$my_name;
				page_top();
				redirect_page($d=0, $page='error', '');page_bottom();
				exit;
			} else {
				$joins = $joins." INNER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
					INNER JOIN strat_names ON strat_names.id=strat_name_id";
								
				$result = mysqli_fetch_assoc($names);
				$final_names = strat_hierarchy_up($result['id']);
				$temp_id = strat_hierarchy_down($result['id']);
				for($i=1; $i<$n_names; ++$i) {
					$result = mysqli_fetch_assoc($names);
					$final_names = $final_names + strat_hierarchy_up($result['id']);
					$temp_id = array_merge($temp_id, strat_hierarchy_down($result['id']));
				}
				$where = $where." AND strat_names.id IN (".implode(",",$temp_id).") ";
				
				if($n_names>1) {$name_form = 1;}
				mysqli_data_seek($names, 0);
			}
			
			$print_search_results = "unit name:&nbsp;".$my_name;
		}
		// both max and min age are set
		if($my_max!="" && $my_min!="") {
			//set max age
			if(is_numeric($my_max)) {
				if($my_max>4000) {
					$_SESSION['error'] = "Maximum age must be less than 4000 Ma";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_boottom();
					exit;
				}
				$max_age = $my_max;
			} else {
				$q = "SELECT age_bottom FROM intervals WHERE interval_name LIKE '".$my_max."'";
				$temp = mysqli_query($connect_macrostrat, $q);
				if(mysqli_num_rows($temp)==0) {
					$_SESSION['error'] = "'$my_max' is not a valid interval name";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_bottom();
					exit;
				}
				$result = mysqli_fetch_assoc($temp);
				$max_age = $result['age_bottom'];
				mysqli_free_result($temp);
			}

			// set min age
			if(is_numeric($my_min)) {
				if($my_min<0) {
					$_SESSION['error'] = "Minimum age must be a positive number (we can't predict the future)";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_bottom();
					exit;
				}
				$min_age = $my_min;
			} else {
				$q = "SELECT age_top FROM intervals WHERE interval_name LIKE '".$my_min."'";
				$temp = mysqli_query($connect_macrostrat, $q);
				if(mysqli_num_rows($temp)==0) {
					$_SESSION['error'] = "'$my_min' is not a valid interval name";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_bottom();
					exit;
				}
				$result = mysqli_fetch_assoc($temp);
				$min_age = $result['age_top'];
				mysqli_free_result($temp);
			}
			
			if($max_age<$min_age) {
				$_SESSION['error'] = "Maximum age must be greater than the minimum age";
				page_top();
				redirect_page($d=0, $page='error', '');
				page_bottom();
				exit;
			}
			// set query strings
			$joins = $joins." INNER JOIN intervals b ON FO=b.id INNER JOIN intervals t ON LO=t.id";
			$where = $where." AND t.age_top<$max_age AND b.age_bottom>$min_age";
			
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."max age:&nbsp;".$my_max."&nbsp;&#8212;&nbsp;min age:&nbsp;".$my_min;
			
		// only one of max or min set
		} else if($my_max!="" || $my_min!=""){
			if($my_max!="") {
				$age = $my_max;
			} else {
				$age = $my_min;
			}
			if(is_numeric($age)) {
				$_SESSION['error'] = "If numeric ages are provided, max and min must both be entered";
				page_top();
				redirect_page($d=0, $page='error', '');
				page_bottom();
				exit;
			} else {
				$q = "SELECT age_bottom, age_top FROM intervals WHERE interval_name LIKE '".$age."'";
				$result = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
				$min_age = $result['age_top'];
				$max_age = $result['age_bottom'];
			}
			$joins = $joins." INNER JOIN intervals b ON FO=b.id INNER JOIN intervals t ON LO=t.id";
			$where = $where." AND t.age_top<$max_age AND b.age_bottom>$min_age";
			
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;age:&nbsp;".$age;
		}
		
		if($my_lith!="") {
			$joins = $joins." INNER JOIN unit_liths ON unit_liths.unit_id=units.id
			INNER JOIN liths ON liths.id=lith_id";
			$where = $where." AND (lith LIKE '".$my_lith."' OR lith_type LIKE '".$my_lith."' OR lith_class LIKE '".$my_lith."')";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."lithology:&nbsp;".$my_lith;
		}
		if($my_econ!="") {
			$joins = $joins." INNER JOIN unit_econs ON unit_econs.unit_id=units.id
			INNER JOIN econs ON econs.id=econ_id";
			$where = $where." AND (econ LIKE '".$my_econ."' OR econ_type LIKE '".$my_econ."' OR econ_class LIKE '".$my_econ."')";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."economic:&nbsp;".$my_econ;
		}
		if($my_taxon!="") {
			// make sure name exists
			$q = "SELECT taxon_no FROM authorities WHERE taxon_name LIKE '$my_taxon' GROUP BY taxon_no";
			$auth_no = mysqli_query($connect_pbdb, $q);
			$n_auth = mysqli_num_rows($auth_no);
			if ($n_auth>0) {
				while($auth_temp = mysqli_fetch_assoc($auth_no)) $my_taxon_no[] = $auth_temp['taxon_no'];
			} else {
				$q = "SELECT taxon_no FROM occurrences WHERE CONCAT_WS(' ',genus_name,species_name) LIKE '$my_taxon' GROUP BY taxon_no";
				$occur_no = mysqli_query($connect_pbdb, $q);
				$n_occur = mysqli_num_rows($occur_no);
				if($n_occur>0) {
					while($occur_temp = mysqli_fetch_assoc($occur_no)) $my_taxon_no[] = $occur_no['taxon_no'];
				} else {
					mysqli_free_result($occur_no);
					$_SESSION['error'] = "'$my_taxon' does not exist in the PaleoDB";
					page_top();
					redirect_page(0, 'error','');
					page_bottom();
					exit;
				}
				mysqli_free_result($occur_no);
			};
			mysqli_free_result($auth_no);
			
			$my_taxon_no = array_unique($my_taxon_no);
			
			// the input name exists, now find all the children of this taxon
			// get left and right values
			foreach($my_taxon_no as $value) {
				$q = "SELECT lft, rgt FROM taxa_tree_cache WHERE taxon_no = $value";
				$temp = mysqli_fetch_assoc(mysqli_query($connect_pbdb, $q));
				$lft = $temp['lft'];
				$rgt = $temp['rgt'];
				// get all daughter taxa
				$q = "SELECT taxon_no FROM taxa_tree_cache WHERE lft>=$lft AND rgt<=$rgt";
				$all_taxa = mysqli_query($connect_pbdb, $q);
				while($row=mysqli_fetch_assoc($all_taxa)) $taxon_no[] = $row['taxon_no'];
				mysqli_free_result($all_taxa);
			}
			unset($value);
			$taxon_no = implode(",",array_unique($taxon_no));
			
			$joins = $joins." INNER JOIN pbdb_matches ON pbdb_matches.unit_id=units.id";
			
			$q = "SELECT occurrences.collection_no FROM macrostrat.pbdb_matches
			INNER JOIN collections ON pbdb_matches.collection_no=collections.collection_no
			INNER JOIN occurrences ON pbdb_matches.collection_no=occurrences.collection_no
			WHERE pbdb_matches.release_date <= now() AND occurrences.taxon_no IN ($taxon_no)
			GROUP BY collections.collection_no";
			$collections = mysqli_query($connect_pbdb, $q);
			$n_collections = mysqli_num_rows($collections);
			
			if($n_collections>0) {
				while($row=mysqli_fetch_assoc($collections)) {
					$coll_no[] = $row['collection_no'];
				}
				$where = $where." AND collection_no IN (".implode(",",$coll_no).")";
			} else {
				$where = $where." AND collection_no IN (0)";
			}				
			mysqli_free_result($collections);
			
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."taxon:&nbsp;".$my_taxon;
		}
		if($my_env!="") {
			if($my_env=='marine' || $my_env=='marine indet.') {
				$joins = $joins." LEFT OUTER JOIN unit_environs ON unit_environs.unit_id=units.id
				LEFT OUTER JOIN environs ON environs.id=environ_id
				LEFT OUTER JOIN unit_liths env_unit_lith ON env_unit_lith.unit_id=units.id
				LEFT OUTER JOIN liths env_lith ON env_lith.id=env_unit_lith.lith_id";
				$where = $where." AND (environ_class LIKE 'marine' OR environ_class IS NULL) AND env_lith.lith_class LIKE 'sedimentary'";
			} else {
				$joins = $joins." INNER JOIN unit_environs ON unit_environs.unit_id=units.id
				INNER JOIN environs ON environs.id=environ_id";
				$where = $where." AND (environ LIKE '".$my_env."' OR environ_type LIKE '".$my_env."' OR environ_class LIKE '".$my_env."')";
			}
			
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."environment:&nbsp;".$my_env;
		}
				
		// if non unit name search criteria eliminate multiple strat names, don't print form
		if($my_name!="" && isset($name_form)) {
			$q = "SELECT units.id, strat_name_id FROM units".$joins.$where." GROUP BY units.id";
			$units = mysqli_query($connect_macrostrat, $q);
			$n_units = mysqli_num_rows($units);
			if($n_units>0) {
				while($result=mysqli_fetch_assoc($units)) {
					$temp[] = $result['strat_name_id'];
				}
				if(count(array_unique($temp))==1) {unset($name_form);}
			}
			mysqli_data_seek($units,0);
		} else {
			$q = "SELECT units.id FROM units".$joins.$where." GROUP BY units.id";
			$units = mysqli_query($connect_macrostrat, $q);
			$n_units = mysqli_num_rows($units);
		}

		if($n_units==0) {
			mysqli_free_result($units);
			$_SESSION['error'] = "There are no units that matched your query";
			page_top();
			redirect_page($d=0, $page='error', '');
			page_bottom();
			exit;
		} else if ($n_units==1) {
			$unit_id = mysqli_fetch_assoc($units);
			mysqli_free_result($units);
			page_top();
			redirect_page(0, 'unit_info', 'unit_id'.$unit_id['id']);
			page_bottom();
			exit;
		} else {
			while($row=mysqli_fetch_assoc($units)) {
				$unit_no_tmp[] = $row['id'];
			}
			$unit_no = implode(",",$unit_no_tmp);
			mysqli_free_result($units);
			
			$q_units = "SELECT units.id unit_id, units.strat_name orig_name, strat_names.id strat_id, strat_names.strat_name, rank, section_id, 
			col_id, col_area, col_name, b.age_bottom, t.age_top, units.color, unit_hex, text_hex FROM units
			INNER JOIN colors ON units.color = colors.color
			INNER JOIN 	cols ON cols.id=col_id
			INNER JOIN intervals b ON FO=b.id
			INNER JOIN intervals t ON LO=t.id
			LEFT OUTER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
			LEFT OUTER JOIN strat_names ON strat_names.id=strat_name_id 
			WHERE units.id IN ($unit_no) 
			GROUP BY units.id
			ORDER BY col_id, age_bottom, FO_h, age_top";
		
			$q_info = "SELECT COUNT(distinct units.id) n_units, COUNT(distinct col_id) n_col, SUM(col_area) col_area, AVG(b.age_bottom-t.age_top) duration FROM units
			INNER JOIN 	cols ON cols.id=col_id
			INNER JOIN intervals b ON FO=b.id
			INNER JOIN intervals t ON LO=t.id
			WHERE units.id IN ($unit_no)";
			
			$q_matches = "SELECT count(distinct pbdb_matches.unit_id) n_units, count(distinct pbdb_matches.collection_no) n_collections, count(distinct occurrence_no) n_occurrences, count(distinct taxon_no) n_taxa FROM pbdb_matches 
			INNER JOIN pbdb.collections ON collections.collection_no = pbdb_matches.collection_no
			INNER JOIN pbdb.occurrences ON occurrences.collection_no = pbdb_matches.collection_no
			WHERE pbdb_matches.release_date <= now() AND pbdb_matches.unit_id IN ($unit_no)";

		}
	} else {  // search from unit name checkbox menu
		$name_id = $_POST['name_select'];
		$temp_names = $_SESSION['form_names'];
		$n_names = count($temp_names);
		for($i=0; $i<$n_names; ++$i) {
			if(isset($_POST[$temp_names[$i]])) $my_names[] = $temp_names[$i];
		}
		if(count($my_names)==1) {
			page_top();
			redirect_page($d=0, $page='unit_info', 'name_id='.$my_names[0]);
			page_bottom();
			exit;
		} else {
			$temp_id = strat_hierarchy_down($my_names[0]);
			for($i=1; $i<count($my_names); ++$i) {
				$temp_id = array_merge($temp_id, strat_hierarchy_down($my_names[$i]));
			}
			
			$q_units = "SELECT units.id unit_id, units.strat_name orig_name, strat_names.id strat_id, strat_names.strat_name, rank, section_id, 
			col_id, col_area, col_name, b.age_bottom, t.age_top, units.color, unit_hex, text_hex FROM units
			INNER JOIN colors ON units.color = colors.color
			INNER JOIN 	cols ON cols.id=col_id
			INNER JOIN intervals b ON FO=b.id
			INNER JOIN intervals t ON LO=t.id
			INNER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id 
			WHERE strat_names.id IN (".implode(",",$temp_id).") 
			GROUP BY units.id 
			ORDER BY col_id, age_bottom, FO_h, age_top";
			
			$q_info = "SELECT COUNT(distinct units.id) n_units, COUNT(distinct col_id) n_col, SUM(col_area) col_area, AVG(b.age_bottom-t.age_top) duration FROM units
			INNER JOIN 	cols ON cols.id=col_id
			INNER JOIN intervals b ON FO=b.id
			INNER JOIN intervals t ON LO=t.id
			INNER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id 
			WHERE strat_names.id IN (".implode(",",$temp_id).")";
			
			$q_matches = "SELECT count(distinct pbdb_matches.unit_id) n_units, count(distinct pbdb_matches.collection_no) n_collections, count(distinct occurrence_no) n_occurrences, count(distinct taxon_no) n_taxa FROM pbdb_matches 
			INNER JOIN pbdb.collections ON collections.collection_no = pbdb_matches.collection_no
			INNER JOIN pbdb.occurrences ON occurrences.collection_no = pbdb_matches.collection_no
			INNER JOIN unit_strat_names ON pbdb_matches.unit_id=unit_strat_names.unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id 
			WHERE pbdb_matches.release_date <= now() AND strat_names.id IN (".implode(",",$temp_id).")";
			
			$print_search = 1;
			
			$q = "SELECT strat_name, rank FROM strat_names WHERE id IN (".implode(",", $my_names).")";
			$search_names = mysqli_query($connect_macrostrat, $q);
			while($row=mysqli_fetch_assoc($search_names)) {
				$print_names[] = $row['strat_name']." ".$row['rank'];
			}
			$print_names = implode(" &amp; ",$print_names);
		}
	}
	
	// get all units
	$units = mysqli_query($connect_macrostrat, $q_units);
	$n_units = mysqli_num_rows($units);
	while($row=mysqli_fetch_assoc($units)) {
		$cols[] = $row['col_id'];
		$unit_id[] = $row['unit_id'];
	}
	mysqli_data_seek($units,0);
	$unit_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q_info));
	
	// column info
	$q = "SELECT col_area FROM cols WHERE id IN (".implode(",", array_unique($cols)).")";
	$col_info = mysqli_query($connect_macrostrat, $q);
	while($row = mysqli_fetch_assoc($col_info)) {
		$col_area[] = $row['col_area'];
	}
	
	// pbdb info
	$pbdb_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q_matches)); 
	
	// get polygon for unit
	list($polygons, $center, $matched_collections, $pbdb_limited) = draw_poly(array_unique($unit_id), 'u');
	$_SESSION['polygons'] = $polygons;
	$_SESSION['center'] = $center;
	$_SESSION['matched_collections'] = $matched_collections;
	
	$max_name_options = 40;
	
	// load header
	require_once('macro_header_map.html');
	
	echo "
	<div class=main>";
	
	if(isset($_SESSION['project'])) {
		echo "<div class=col_header>";
			if(isset($print_search)) {
				echo "<h1>There are ".number_format($n_units)." units in ".$unit_info['n_col']." columns that match.</h1>";
				echo "<h3 id=center style='margin-left: 10px;'>$print_names</h3>";
			} else {
				echo "<h1>There are ".number_format($n_units)." units in ".$unit_info['n_col']." columns that match '$my_search'.</h1>";
			}
			if(is_null($pbdb_limited)==FALSE) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
		echo "</div>
		
		<div class=proj_icon>
			<img src='images/proj_icon.png'>
		</div>";
		echo "<div id=clear></div>";
	} else {	
		echo "<h1>There are ".number_format($n_units)." units in ".$unit_info['n_col']." columns that match '$my_search'.</h1>";
		if(is_null($pbdb_limited)==FALSE) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
	}
	if(isset($name_form)) {
		echo "<div style='margin-left: 10px;'>		
			<form action='search.php' method='post' name='unit_names'>
			<strong>Limit Search:</strong>
			<table>";
				$col_count = 1;
				for ($i=0; $i<min($n_names, $max_name_options); ++$i) {
					$result = mysqli_fetch_assoc($names);
					$menu_name = $result['strat_name']." ".$result['rank'];
					if($col_count==1) echo "<tr>";
					echo "<td id=name_select><input type=checkbox name=".$result['id']." value=".$result['id'].">".$menu_name." (".$result['n_units'].")</td>";
					$temp[] = $result['id'];
					if($col_count==4) {
						echo "</tr>";
						$col_count = 1;
					} else {
						++$col_count;
					}
				}
				mysqli_data_seek($names, 0);
				$_SESSION['form_names'] = $temp;
				if($col_count!=1) echo "</tr>";
				echo "</table>
				<input type='hidden' name='name_select' value='1' />
				<input type='submit' name='name_form_submit' value='Submit'>
			</form>
		</div>";
		unset($name_form);
	}
	
	echo "<div id=info_wrapper>";
		if(isset($print_search_results)) echo "<div id=search_string><strong>Your search:&nbsp;&nbsp;</strong>".ltrim($print_search_results, '&nbsp;&#8212;&nbsp;')."</div>";
		echo "<div id=map style='width: 700px; height: 450px;'></div>";			
		
		// unit info bar codes
		echo "<div class=bar_code>";
			bar_codes($unit_id, 'u');
		echo "</div>";
		
		// unit stats
		echo "<div class=col_stat>
			<h3>Summary Statistics</h3>
			<table>
				<tr><td id=stat_left>".number_format($n_units)."</td><td id=stat_right>Rock Units</td></tr>
				<tr><td id=stat_left>".number_format($unit_info['n_col'])."</td><td id=stat_right>Columns</td></tr>
				<tr><td id=stat_left>".number_format(array_sum($col_area))."</td><td id=stat_right>Total Area (km<sup>2</sup>)</td></tr>
				<tr><td id=stat_left>".number_format($pbdb_info['n_units'])."</td><td id=stat_right>Fossiliferous Units</td></tr>
				<tr><td id=stat_left>".number_format($pbdb_info['n_collections'])."</td><td id=stat_right>Fossil Collections<td></td></tr>
				<tr><td id=stat_left>".number_format($pbdb_info['n_occurrences'])."</td><td id=stat_right>Fossil Occurrences<td></td></tr>
				<tr><td id=stat_left>".number_format($pbdb_info['n_taxa'])."</td><td id=stat_right>Fossil Taxa<td></td></tr>
			</table>
		</div>
	</div>";		
	
	info_time_scale($unit_id);
	
	// strat hierarchy table
	if(isset($names)) {
		$n_names = mysqli_num_rows($names);
		if($n_names==1) {
			$result = mysqli_fetch_assoc($names);
			strat_hierarchy_table($result['id']);
		}
		mysqli_free_result($names);
	}

	mysqli_free_result($units);			

?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>