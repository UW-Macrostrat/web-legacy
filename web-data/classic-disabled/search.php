<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	if(isset($_SESSION)==FALSE) {
		session_start();
	}	
	// if no search has been done, redirect to home page
	if(isset($_POST['header_search'])==FALSE && isset($_POST['name_select'])==FALSE && isset($_POST['form_submit'])==FALSE && (isset($_GET['interval'])==FALSE || isset($_GET['scale'])==FALSE)) {
		page_top();		
		redirect_page($d=0, $page='search_form', '');
		page_bottom();
		exit;
	}
?>

<?php
	//error_reporting(E_ALL);

	// original search
	if(isset($_POST['header_search'])) {  // search from quick search in header
		if(isset($_SESSION['project'])) unset($_SESSION['project']);		
		// if search form submitted but empty
		if (strip_tags($_POST['header_search'])=='')  { 
			redirect_page($d=0, $page='search_form', ''); exit;
		}
		
		$my_taxon_search = 1;
		$my_taxon_plot = 1;
		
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
			$my_name = mysqli_real_escape_string($connect_macrostrat, $selected_units[0]);
		}
		
		// SEP added 2011.01.21 to allow for unset $_SESSION[project_list]
		if(isset($_SESSION['project'])===FALSE) {
			$q = "SELECT id, project FROM projects ORDER BY field(project, 'Deep Sea','Australia','New Zealand','Caribbean','North America') DESC";
			$proj = mysqli_query($connect_macrostrat, $q);
			while($row=mysqli_fetch_assoc($proj)) {
				$my_project[] = "'".$row['project']."'";
			}
			mysqli_free_result($proj);
			$_SESSION['project'] = $my_project;
		} 
		$my_project = implode(",",$_SESSION['project']);	
		make_proj_map($_SESSION['project']);
		
		//search strat_names for matches to string
		$q = "SELECT id, strat_name, rank FROM strat_names WHERE strat_name LIKE '%$my_name%'";
		$result = mysqli_query($connect_macrostrat, $q);
		$parent_names = array();
		$children_names = array();
		while($row=mysqli_fetch_assoc($result)) {
			$parent_names['id'][] = $row['id'];
			$parent_names['name'][] = $row['strat_name']." ".$row['rank'];
			$children_names[] = implode(",", strat_hierarchy_down($row['id']));
		}
		mysqli_free_result($result);
		$n_names = count($parent_names['id']);

		// if there is more than one matched unit name, ask which is sought (if searched on unit name rather than id)
		$q = "SELECT strat_names.strat_name, rank, strat_names.id, project, count(distinct unit_strat_names.unit_id) n_units FROM units 
		INNER JOIN cols ON cols.id=units.col_id
		INNER JOIN projects ON projects.id=project_id
		INNER JOIN unit_strat_names ON units.id=unit_id
		INNER JOIN strat_names ON strat_names.id=strat_name_id
		WHERE strat_names.id IN (".implode(",",$children_names).") AND project IN (".$my_project.") AND status_code LIKE 'active'
		GROUP BY strat_names.id
		ORDER BY count(distinct unit_strat_names.unit_id) DESC, strat_names.strat_name"; //echo $q."<br>";
		$names = mysqli_query($connect_macrostrat, $q);
		$n_named_units = mysqli_num_rows($names);
		mysqli_free_result($names);

		if($n_names==0 || $n_named_units==0) { // no matches
			// load header
			$_SESSION['error'] = "There are no units that match '".$my_name."' in $my_project";
			page_top();
			redirect_page($d=0, $page='error', '');
			page_bottom();
			exit;
		} else if($n_names==1) { // exactly one name match
			$name_id = $parent_names['id'][0];
			page_top();
			redirect_page($d=0, $page='unit_info', 'name_id='.$name_id);
			page_bottom();
			exit;
		} else {// multiple matches
			$final_names = strat_hierarchy_up($parent_names['id'][0]);
			$temp_id = strat_hierarchy_down($parent_names['id'][0]);
			for($i=1; $i<$n_names; ++$i) {
				$final_names = $final_names + strat_hierarchy_up($parent_names['id'][$i]);
				$temp_id = array_merge($temp_id, strat_hierarchy_down($parent_names['id'][$i]));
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
			AVG(b.age_bottom-t.age_top) duration, MAX(b.age_bottom) bottom, MIN(t.age_top) top FROM units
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

			if($n_names>1) $name_form = 1;
		}
		
	} else if(isset($_POST['form_submit'])) {  // search from advanced search form
		// set projects
		if(isset($_POST['project'])) {
			for($i=0; $i<count($_POST['project']); ++$i) {
				$temp = (string) strip_tags($_POST['project'][$i]);
				$my_project[] = "'".mysqli_real_escape_string($connect_macrostrat, $temp)."'";
			}
		} else {
			$my_project = array("'North America'");
		}
		//print_r($my_porject); echo "<br>";
		$_SESSION['project'] = $my_project;
		make_proj_map($_SESSION['project']);
		$my_project = implode(",", $my_project);
		
		// set geomaps project
		$_SESSION['geomaps_proj'] = $_POST['plot_geomaps'];
		
		// get and clean form variables
		$my_name = (string) strip_tags($_POST['unit_name']); $my_name = mysqli_real_escape_string($connect_macrostrat, $my_name); 
		$my_min = strip_tags($_POST['min_age']); $my_min = mysqli_real_escape_string($connect_macrostrat, $my_min);
		$my_max = strip_tags($_POST['max_age']); $my_max = mysqli_real_escape_string($connect_macrostrat, $my_max);
		$my_env = (string) strip_tags($_POST['environment']); $my_env = mysqli_real_escape_string($connect_macrostrat, $my_env);
		$my_econ = (string) strip_tags($_POST['economic']); $my_econ = mysqli_real_escape_string($connect_macrostrat, $my_econ);
		$my_outcrop = (string) strip_tags($_POST['outcrop']); $my_outcrop = mysqli_real_escape_string($connect_macrostrat, $my_outcrop);
		
		$my_taxon = (string) strip_tags($_POST['taxon_name']); $my_taxon = mysqli_real_escape_string($connect_pbdb, $my_taxon);
		if($my_taxon!="" && isset($_POST['search_collections'])==FALSE) {
			$_SESSION['error'] = "If you search a taxon name, you must also search through the fossil collections";
			page_top();
			redirect_page($d=0, $page='error', '');page_bottom();
			exit;
		}
		
		if(isset($_POST['search_collections'])) $my_taxon_search = $_SESSION['search_collections'] = 1;
		else $my_taxon_search = 0;
		if(isset($_POST['plot_collections'])) $my_taxon_plot = $_SESSION['plot_collections'] = 1;
		else $my_taxon_plot = 0;
	
		$my_dom_lith = (string) strip_tags($_POST['dom_lithology']); $my_dom_lith = mysqli_real_escape_string($connect_macrostrat, $my_dom_lith);
		$my_sub_lith = (string) strip_tags($_POST['sub_lithology']); $my_sub_lith = mysqli_real_escape_string($connect_macrostrat, $my_sub_lith);
				
		if(isset($_POST['dom_att'])) {
			for($i=0; $i<count($_POST['dom_att']); ++$i) {
				$temp = (string) strip_tags($_POST['dom_att'][$i]);
				$my_dom_att[] = mysqli_real_escape_string($connect_macrostrat, $temp);
			}
			$my_dom_att = "'".implode("','", $my_dom_att)."'";
		} else {
			$my_dom_att = '';
		}
		if(isset($_POST['sub_att'])) {
			for($i=0; $i<count($_POST['sub_att']); ++$i) {
				$temp = (string) strip_tags($_POST['sub_att'][$i]);
				$my_sub_att[] = mysqli_real_escape_string($connect_macrostrat, $temp);
			}
			$my_sub_att = "'".implode("','", $my_sub_att)."'";
		} else {
			$my_sub_att = '';
		}
				
		if($my_project =='' && $my_name =='' && $my_min=='' && $my_max=='' && $my_dom_lith=='' && $my_dom_att=='' && $my_sub_lith=='' && $my_sub_att=='' && $my_env=='' && $my_econ=='' && $my_taxon=='') {
			redirect_page($d=0, $page='search_form', ''); exit;
		}
		
		$print_search_results = "project: ".str_replace("'","",$my_project);
		
		$joins = " INNER JOIN cols ON cols.id=col_id
		INNER JOIN projects ON projects.id=project_id ";
		$where = " WHERE project IN (".implode(",",$_SESSION['project']).") AND status_code LIKE 'active' ";

		if($my_outcrop=='surface') $where = $where." AND outcrop NOT IN ('both','subsurface') ";
		else if($my_outcrop=='subsurface') $where = $where." AND outcrop LIKE 'subsurface' ";
		else if($my_outcrop=='both') $where = $where." AND outcrop LIKE 'both' ";
		if($my_outcrop != 'all') $print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;outcrop:&nbsp;".$my_outcrop;
		
		if($my_name!="") {
			$q = "SELECT id, strat_name, rank FROM strat_names WHERE strat_name LIKE '%$my_name%'";
			$result = mysqli_query($connect_macrostrat, $q);
			$parent_names = array();
			$children_names = array();
			while($row=mysqli_fetch_assoc($result)) {
				$parent_names['id'][] = $row['id'];
				$parent_names['name'][] = $row['strat_name']." ".$row['rank'];
				$children_names[] = implode(",", strat_hierarchy_down($row['id']));
			}
			mysqli_free_result($result);
			$n_names = count($parent_names['id']);
			
			// if there is more than one matched unit name, ask which is sought (if searched on unit name rather than id)
			$q = "SELECT strat_names.strat_name, rank, strat_names.id, project, count(distinct unit_strat_names.unit_id) n_units FROM units 
			INNER JOIN cols ON cols.id=units.col_id
			INNER JOIN projects ON projects.id=project_id
			INNER JOIN unit_strat_names ON units.id=unit_id
			INNER JOIN strat_names ON strat_names.id=strat_name_id
			WHERE strat_names.id IN (".implode(",",$children_names).") AND project IN (".implode(",",$_SESSION['project']).") AND status_code LIKE 'active'
			GROUP BY strat_names.id
			ORDER BY count(distinct unit_strat_names.unit_id) DESC, strat_names.strat_name"; //echo $q."<br>";
			$names = mysqli_query($connect_macrostrat, $q);
			$n_named_units = mysqli_num_rows($names); 
			mysqli_free_result($names);
			
			if($n_names==0 || $n_named_units==0) { // no matches
				// load header
				$_SESSION['error'] = "There are no units that match '".$my_name;
				page_top();
				redirect_page($d=0, $page='error', '');page_bottom();
				exit;
			} else {
				$joins = $joins." INNER JOIN unit_strat_names ON units.id=unit_strat_names.unit_id
					INNER JOIN strat_names ON strat_names.id=strat_name_id";
								
				$final_names = strat_hierarchy_up($parent_names['id'][0]);
				$temp_id = strat_hierarchy_down($parent_names['id'][0]);
				for($i=1; $i<$n_names; ++$i) {
					$final_names = $final_names + strat_hierarchy_up($parent_names['id'][$i]);
					$temp_id = array_merge($temp_id, strat_hierarchy_down($parent_names['id'][$i]));
				}
				$where = $where." AND strat_names.id IN (".implode(",",$temp_id).") ";
				
				if($n_names>1) {$name_form = 1;}
			}
			
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;unit name:&nbsp;".$my_name;
		}
		// both max and min age are set
		if($my_max!="" && $my_min!="") {
			//set max age
			if(is_numeric($my_max)) {
				if($my_max>4000 || $my_max<0) {
					$_SESSION['error'] = "Age must be less than 4000 Ma and greater than 0 Ma";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_boottom();
					exit;
				}
				$max_age = array($my_max);
			} else {
				$q = "SELECT age_bottom, age_top FROM intervals WHERE interval_name LIKE '".$my_max."'";
				$temp = mysqli_query($connect_macrostrat, $q);
				if(mysqli_num_rows($temp)==0) {
					$_SESSION['error'] = "'$my_max' is not a valid interval name";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_bottom();
					exit;
				}
				$result = mysqli_fetch_assoc($temp);
				$max_age = array($result['age_bottom'],$result['age_top']);
				mysqli_free_result($temp);
			}

			// set min age
			if(is_numeric($my_min)) {
				if($my_min>4000 || $my_min<0) {
					$_SESSION['error'] = "Age must be less than 4000 Ma and greater than 0 Ma";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_bottom();
					exit;
				}
				$min_age = array($my_min);
			} else {
				$q = "SELECT age_bottom, age_top FROM intervals WHERE interval_name LIKE '".$my_min."'";
				$temp = mysqli_query($connect_macrostrat, $q);
				if(mysqli_num_rows($temp)==0) {
					$_SESSION['error'] = "'$my_min' is not a valid interval name";
					page_top();
					redirect_page($d=0, $page='error', '');
					page_bottom();
					exit;
				}
				$result = mysqli_fetch_assoc($temp);
				$min_age = array($result['age_bottom'], $result['age_top']);
				mysqli_free_result($temp);
			}
			
			$my_ages = array_merge($min_age, $max_age);
			$min_age = min($my_ages);
			$max_age = max($my_ages);

			// set query strings
			$joins = $joins." INNER JOIN intervals b ON FO=b.id INNER JOIN intervals t ON LO=t.id";
			$where = $where." AND t.age_top<$max_age AND b.age_bottom>$min_age";
			
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."age:&nbsp;".$my_max."&nbsp;to&nbsp;&nbsp;".$my_min;
			
		// only one of max or min set
		} else if($my_max!="" || $my_min!="") {
			if($my_max!="") {
				$age = $my_max;
			} else {
				$age = $my_min;
			}
			if(is_numeric($age)) {
				$min_age = $age;
				$max_age = $age;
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

		if($my_dom_lith!="" && $my_dom_att=="") {
			$joins = $joins." INNER JOIN unit_liths uld ON uld.unit_id=units.id
			INNER JOIN liths d_lith ON d_lith.id=uld.lith_id";
			$where = $where." AND (d_lith.lith LIKE '".$my_dom_lith."' OR d_lith.lith_type LIKE '".$my_dom_lith."' OR d_lith.lith_class LIKE '".$my_dom_lith."') AND uld.dom NOT LIKE 'sub' ";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."dominant lithology:&nbsp;".$my_dom_lith;
		} else if($my_dom_lith!="" && $my_dom_att!="") {
			$joins = $joins." INNER JOIN unit_liths uld ON uld.unit_id=units.id
			INNER JOIN liths d_lith ON d_lith.id=uld.lith_id
			INNER JOIN unit_liths_atts dula ON dula.unit_lith_id=uld.id
			INNER JOIN lith_atts d_lith_att ON d_lith_att.id=lith_att_id ";
			$where = $where." AND (d_lith.lith LIKE '".$my_dom_lith."' OR d_lith.lith_type LIKE '".$my_dom_lith."' OR d_lith.lith_class LIKE '".$my_dom_lith."') AND 
			d_lith_att.lith_att IN ($my_dom_att) AND uld.dom NOT LIKE 'sub' ";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."dominant lithology:&nbsp;".str_replace("'","",$my_dom_att)."&nbsp;".$my_dom_lith;
		} else if($my_dom_lith=="" && $my_dom_att!="") {
			$joins = $joins." INNER JOIN unit_liths uld ON uld.unit_id=units.id
			INNER JOIN liths d_lith ON d_lith.id=uld.lith_id
			INNER JOIN unit_liths_atts dula ON dula.unit_lith_id=uld.id
			INNER JOIN lith_atts d_lith_att ON d_lith_att.id=lith_att_id ";
			$where = $where." AND d_lith_att.lith_att IN ($my_dom_att) AND uld.dom NOT LIKE 'sub' ";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."dominant lithology:&nbsp;".str_replace("'","",$my_dom_att);
		}

		if($my_sub_lith!="" && $my_sub_att=="") {
			$joins = $joins." INNER JOIN unit_liths uls ON uls.unit_id=units.id
			INNER JOIN liths s_lith ON s_lith.id=uls.lith_id";
			$where = $where." AND (s_lith.lith LIKE '".$my_sub_lith."' OR s_lith.lith_type LIKE '".$my_sub_lith."' OR s_lith.lith_class LIKE '".$my_sub_lith."') AND uls.dom LIKE 'sub' ";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."subordinate lithology:&nbsp;".$my_sub_lith;
		} else if($my_sub_lith!="" && $my_sub_att!="") {
			$joins = $joins." INNER JOIN unit_liths uls ON uls.unit_id=units.id
			INNER JOIN liths s_lith ON s_lith.id=uls.lith_id
			INNER JOIN unit_liths_atts sula ON sula.unit_lith_id=uls.id
			INNER JOIN lith_atts s_lith_att ON s_lith_att.id=lith_att_id ";
			$where = $where." AND (s_lith.lith LIKE '".$my_sub_lith."' OR s_lith.lith_type LIKE '".$my_sub_lith."' OR s_lith.lith_class LIKE '".$my_sub_lith."') AND 
			s_lith_att.lith_att IN ($my_sub_att) AND uls.dom LIKE 'sub' ";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."subordinate lithology:&nbsp;".str_replace("'","",$my_sub_att)."&nbsp;".$my_sub_lith;
		}  else if($my_sub_lith=="" && $my_sub_att!="") {
			$joins = $joins." INNER JOIN unit_liths uls ON uls.unit_id=units.id
			INNER JOIN liths s_lith ON s_lith.id=uls.lith_id
			INNER JOIN unit_liths_atts sula ON sula.unit_lith_id=uls.id
			INNER JOIN lith_atts s_lith_att ON s_lith_att.id=lith_att_id ";
			$where = $where." AND s_lith_att.lith_att IN ($my_sub_att) AND uls.dom LIKE 'sub' ";
			$print_search_results = $print_search_results."&nbsp;&#8212;&nbsp;"."subordinate lithology:&nbsp;".str_replace("'","",$my_sub_att);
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
		if(isset($temp)) unset($temp);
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
			redirect_page(0, 'unit_info', 'unit_id='.$unit_id['id']);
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
		
			$q_info = "SELECT COUNT(distinct units.id) n_units, COUNT(distinct col_id) n_col, SUM(col_area) col_area, 
			AVG(b.age_bottom-t.age_top) duration, MAX(b.age_bottom) bottom, MIN(t.age_top) top FROM units
			INNER JOIN 	cols ON cols.id=col_id
			INNER JOIN intervals b ON FO=b.id
			INNER JOIN intervals t ON LO=t.id
			WHERE units.id IN ($unit_no)";
			
			$q_matches = "SELECT count(distinct pbdb_matches.unit_id) n_units, count(distinct pbdb_matches.collection_no) n_collections, count(distinct occurrence_no) n_occurrences, count(distinct taxon_no) n_taxa FROM pbdb_matches 
			INNER JOIN pbdb.collections ON collections.collection_no = pbdb_matches.collection_no
			INNER JOIN pbdb.occurrences ON occurrences.collection_no = pbdb_matches.collection_no
			WHERE pbdb_matches.release_date <= now() AND pbdb_matches.unit_id IN ($unit_no)";

		}
	} else if (isset($_POST['name_select'])) {  // search from unit name checkbox menu
		if(isset($_SESSION['search_collections'])) $my_taxon_search = 1;
		else $my_taxon_search = 0;
		if(isset($_SESSION['plot_collections'])) $my_taxon_plot = 1;
		else $my_taxon_plot = 0;
		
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
			ORDER BY col_id, age_bottom, FO_h, age_top"; //echo $q_units."<br>";
			
			$q_info = "SELECT COUNT(distinct units.id) n_units, COUNT(distinct col_id) n_col, SUM(col_area) col_area, 
			AVG(b.age_bottom-t.age_top) duration, MAX(b.age_bottom) bottom, MIN(t.age_top) top FROM units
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
	} else if (isset($_GET['interval']) && isset($_GET['scale'])) {  // search posted from time scale page
		$my_interval = (string) strip_tags($_GET['interval']); $my_interval = mysqli_real_escape_string($connect_macrostrat, $my_interval);
		$my_scale = (string) strip_tags($_GET['scale']); $my_scale = mysqli_real_escape_string($connect_macrostrat, $my_scale);
		
		$my_interval = str_replace("_"," ",$my_interval);
		$my_scale = str_replace("_"," ",$my_scale);
		
		$my_taxon_search = 1;
		$my_taxon_plot = 1;
		
		// get age range for time interval
		$q = "SELECT age_bottom, age_top FROM intervals
		INNER JOIN timescales_intervals ON intervals.id=interval_id
		INNER JOIN timescales ON timescales.id=timescale_id
		WHERE interval_name LIKE '$my_interval' AND timescale LIKE '$my_scale'";
		$result = mysqli_query($connect_macrostrat, $q);
		if(mysqli_num_rows($result)!=1) {
			$_SESSION['error'] = "Time Scale link failure - ".mysqli_num_rows($result)." intervals returned";
			mysqli_free_result($result);
			page_top();		
			redirect_page($d=0, $page='error', '');
			page_bottom();
			exit;
		}
		$range = mysqli_fetch_assoc($result);
		$my_bottom = $range['age_bottom'];
		$my_top = $range['age_top'];
		mysqli_free_result($result);
		
		// get all units of selected age and using selected time scale
		$q = "SELECT  units.id, project FROM units
		INNER JOIN cols ON cols.id=col_id
		INNER JOIN projects ON projects.id=project_id
		INNER JOIN intervals t ON t.id=LO
		INNER JOIN intervals b ON b.id=FO
		INNER JOIN timescales ON timescales.id=timescale_id
		WHERE timescale LIKE '$my_scale' AND b.age_bottom>$my_top AND t.age_top<$my_bottom AND status_code LIKE 'active'
		GROUP BY units.id"; 
		$result = mysqli_query($connect_macrostrat, $q);
		if(mysqli_num_rows($result)==0) {
			$_SESSION['error'] = "There are no units assigned to the <em>$my_interval</em> using the <em>$my_scale</em> time scale";
			mysqli_free_result($result);
			page_top();		
			redirect_page($d=0, $page='error', '');
			page_bottom();
			exit;
		}
		while($row = mysqli_fetch_assoc($result)) {
			$unit_no[] = $row['id'];
			$my_project[] = "'".$row['project']."'";
		}
		$unit_no = implode(",",$unit_no);
		$my_project = array_unique($my_project);
		mysqli_free_result($result);
		
		$_SESSION['project'] = $my_project;
		make_proj_map($_SESSION['project']);
		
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
				
		$q_info = "SELECT COUNT(distinct units.id) n_units, COUNT(distinct col_id) n_col, SUM(col_area) col_area, 
		AVG(b.age_bottom-t.age_top) duration, MAX(b.age_bottom) bottom, MIN(t.age_top) top FROM units
		INNER JOIN 	cols ON cols.id=col_id
		INNER JOIN intervals b ON FO=b.id
		INNER JOIN intervals t ON LO=t.id
		WHERE units.id IN ($unit_no)";
		
		$q_matches = "SELECT count(distinct pbdb_matches.unit_id) n_units, count(distinct pbdb_matches.collection_no) n_collections, count(distinct occurrence_no) n_occurrences, count(distinct taxon_no) n_taxa FROM pbdb_matches 
		INNER JOIN pbdb.collections ON collections.collection_no = pbdb_matches.collection_no
		INNER JOIN pbdb.occurrences ON occurrences.collection_no = pbdb_matches.collection_no
		WHERE pbdb_matches.release_date <= now() AND pbdb_matches.unit_id IN ($unit_no)";
		
		$print_search = 1;
		$print_names = $my_scale.": ".$my_interval;
						
	} else { // nothing to search
		page_top();		
		redirect_page($d=0, $page='search_form', '');
		page_bottom();
		exit;
	}
	
	// get all units
	$units = mysqli_query($connect_macrostrat, $q_units); //echo $q."<br>";
	$n_units = mysqli_num_rows($units);
	while($row=mysqli_fetch_assoc($units)) {
		$cols[] = $row['col_id'];
		$unit_id[] = $row['unit_id'];
	}
	mysqli_data_seek($units,0);
	$unit_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q_info)); //echo $q_info."<br>";
	
	if((isset($my_name) && $my_name!="") || isset($_POST['name_select'])) {
		if(isset($_SESSION['geomaps_proj'])===FALSE) $_SESSION['geomaps_proj'] = '2005 Geologic Map of North America';
		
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
			$map_polygon = NULL;
#		}
#		mysqli_free_result($map_info);
	} else {
		$map_polygon = NULL;
	}

	// column info
	$q = "SELECT col_area FROM cols WHERE id IN (".implode(",", array_unique($cols)).")";
	$col_info = mysqli_query($connect_macrostrat, $q);
	while($row = mysqli_fetch_assoc($col_info)) {
		$col_area[] = $row['col_area'];
	}
	mysqli_free_result($col_info);
	
	// pbdb info & get polygon for unit
	if($my_taxon_search==1) {
		$pbdb_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q_matches));
		list($polygons, $center, $matched_collections, $pbdb_limited) = draw_poly(array_unique($unit_id), 'u', $show_pbdb=TRUE, $col_id=NULL, $map_zoom=NULL, $adjacent=TRUE, $outcrop=$map_polygon);
	} else {
		list($polygons, $center, $matched_collections, $pbdb_limited) = draw_poly(array_unique($unit_id), 'u', $show_pbdb=FALSE, $col_id=NULL, $map_zoom=NULL, $adjacent=TRUE, $outcrop=$map_polygon);
	}
	$_SESSION['polygons'] = $polygons;
	$_SESSION['center'] = $center;
	if($my_taxon_plot==1) $_SESSION['matched_collections'] = $matched_collections;
	else $_SESSION['matched_collections'] = NULL;
		
	$max_name_options = 40;
	
	// load header
	require_once('macro_header_map.html');
	
	echo "
	<div class=main>";
	
	if(isset($_SESSION['project'])) {
		echo "<div class=col_header>";
			if(isset($print_search)) {
				echo "<h1>There are ".number_format($n_units)." matching units from ".number_format($unit_info['n_col'])." columns.</h1>";
				echo "<h3 id=center style='margin-left: 10px;'>$print_names</h3>";
			} else {
				echo "<h1>There are ".number_format($n_units)." matching units from ".number_format($unit_info['n_col'])." columns.</h1>";
			}
			if(is_null($pbdb_limited)==FALSE && $my_taxon_plot==1) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
		echo "</div>
		
		<div class=proj_icon>
			<img src='images/proj_icon.png'>
		</div>";
		echo "<div id=clear></div>";
	} else {	
		echo "<h1>There are ".number_format($n_units)." matching units from ".number_format($unit_info['n_col'])." columns.</h1>";
		if(is_null($pbdb_limited)==FALSE && $my_taxon_plot==1) echo "<h4 id=center style='margin: 0px;'>$pbdb_limited</h4>";
	}

	if(isset($name_form)) {
		echo "<div style='margin-left: 10px;'>		
			<form action='search.php' method='post' name='unit_names'>
			<strong>Limit Search:</strong>
			<table>";
				$col_count = 1;
				for ($i=0; $i<min($n_names, $max_name_options); ++$i) {
					$q = "SELECT count(distinct unit_strat_names.unit_id) n_units FROM units 
					INNER JOIN cols ON cols.id=units.col_id
					INNER JOIN projects ON projects.id=project_id
					INNER JOIN unit_strat_names ON units.id=unit_id
					INNER JOIN strat_names ON strat_names.id=strat_name_id
					WHERE strat_names.id IN (".$children_names[$i].") AND project IN (".$my_project.") AND status_code LIKE 'active'"; //echo $q."<br><br>";
					$names = mysqli_query($connect_macrostrat, $q);
					$result = mysqli_fetch_assoc($names);
					$menu_name = $parent_names['name'][$i];
					if($col_count==1) echo "<tr>";
					echo "<td id=name_select><input type=checkbox name=".$parent_names['id'][$i]." value=".$parent_names['id'][$i].">".$menu_name." (".$result['n_units'].")</td>";
					$temp[] = $parent_names['id'][$i];
					if($col_count==4) {
						echo "</tr>";
						$col_count = 1;
					} else {
						++$col_count;
					}
					mysqli_free_result($names);
				}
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
		if(isset($print_search_results)) echo "<div id=search_string><strong>Your search:&nbsp;&nbsp;</strong>".$print_search_results."</div>";
		echo "<div id=map style='width: 700px; height: 450px;'></div>";			
		
		// unit info bar codes
		echo "<div class=bar_code>";
			if($my_taxon_search==1) bar_codes($unit_id, 'u');
			else bar_codes($unit_id, 'u', FALSE);
		echo "</div>";

		// unit stats
		echo "<div class=col_stat>
			<h3>Summary Statistics</h3>
			<table>
				<tr><td id=stat_left>".number_format($n_units)."</td><td id=stat_right>Rock Units</td></tr>
				<tr><td id=stat_left>".number_format($unit_info['n_col'])."</td><td id=stat_right>Columns</td></tr>
				<tr><td id=stat_left>".number_format(array_sum($col_area))."</td><td id=stat_right>Total Area (km<sup>2</sup>)</td></tr>";
				if(is_null($map_polygon)===FALSE) echo "<tr><td id=stat_left>".number_format(array_sum($map_area))."</td><td id=stat_right>Outcrop Area (km<sup>2</sup>)</td></tr>";
				if($my_taxon_search==1) {
					echo "<tr><td id=stat_left>".number_format($pbdb_info['n_units'])."</td><td id=stat_right>Fossiliferous Units</td></tr>
					<tr><td id=stat_left>".number_format($pbdb_info['n_collections'])."</td><td id=stat_right>Fossil Collections<td></td></tr>
					<tr><td id=stat_left>".number_format($pbdb_info['n_occurrences'])."</td><td id=stat_right>Fossil Occurrences<td></td></tr>
					<tr><td id=stat_left>".number_format($pbdb_info['n_taxa'])."</td><td id=stat_right>Fossil Taxa<td></td></tr>";
				}
			echo "</table>
		</div>
	</div>";		
	
	info_time_scale($unit_id);
	
	// strat hierarchy table
	if(isset($n_names)) {
		if($n_names==1) {
			$result = mysqli_fetch_assoc($names);
			strat_hierarchy_table($result['id']);
		}
	}

	mysqli_free_result($units);			
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>