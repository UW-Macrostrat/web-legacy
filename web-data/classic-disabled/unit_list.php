<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
	session_start();
?>

<?php
	require_once('macro_header.html'); 
	$query="SELECT strat_names.id as id, rank, strat_names.strat_name
		FROM strat_names, unit_strat_names, units, cols
		WHERE strat_names.id=strat_name_id and unit_id=units.id and col_id=cols.id and project_id=1 AND status_code LIKE 'active'
		GROUP BY strat_names.id ORDER BY strat_name";
	$result=mysqli_query($connect_macrostrat,$query);
	$n=mysqli_num_rows($result);
	echo "<h2>$n Distinct Stratigraphic Names in Macrostrat</h2>";
	while ($row=mysqli_fetch_assoc($result)) {
		$parent=get_value_where('strat_names,strat_tree',"concat_ws(' ',strat_name, rank)","that_name=$row[id] and this_name=strat_names.id and rel='parent'");
		if ($parent) {
			$parent_id=get_value_where('strat_tree',"this_name","that_name=$row[id] and rel='parent'");
			$parent="of <a href='unit_info.php?name_id=$parent_id'>$parent</a>";}
			
			$unit_name="$row[strat_name] $row[rank]";
			$unit_name=preg_replace('/Fm/','Formation',$unit_name);
			$unit_name=preg_replace('/SGp/','Supergroup',$unit_name);
			$unit_name=preg_replace('/Gp/','Group',$unit_name);
			$unit_name=preg_replace('/Mbr/','Member',$unit_name);
			
			$parent=preg_replace('/Fm/','Formation',$parent);
			$parent=preg_replace('/SGp/','Supergroup',$parent);
			$parent=preg_replace('/Gp/','Group',$parent);
			$parent=preg_replace('/Mbr/','Member',$parent);
		
		echo "<a href='unit_info.php?name_id=$row[id]'>$unit_name</a> $parent<br>";
	}
	mysqli_free_result($result);
?>			

<?php 
	require_once('macro_footer.html');
	exit();
?>