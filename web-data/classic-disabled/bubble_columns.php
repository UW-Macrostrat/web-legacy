<?php
	require('../../Includes/macro_incl/directoryinfo.php');
	require('connect.php');
	include('macro_functions.php');
?>


<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html>

	<head>
		<LINK REL="stylesheet" TYPE="text/css" HREF="macrostrat.css" Title="Default">
		<meta http-equiv="content-type" content="text/html; charset=UTF-8"/>
		<title></title>
		<style>
			BODY {font-size: 1em;}
		</style>
	</head>
	
	<body>
	
<?php
		// get unit id
		$column_id = (int) strip_tags($_GET['col_id']);
		$column_id = mysqli_escape_string($connect_macrostrat,$column_id);
		$unit_scaler = 1.5;
		
		// get column information
		$q = "SELECT cols.id, col, col_name, col_area, col_group, count(distinct collection_no) n_pbdb FROM cols 
		INNER JOIN col_groups ON col_group_id=col_groups.id
		INNER JOIN units ON units.col_id=cols.id
		LEFT OUTER JOIN pbdb_matches ON units.id=unit_id AND status_code LIKE 'active'
		WHERE cols.id=".$column_id;
		$col_info = mysqli_fetch_assoc(mysqli_query($connect_macrostrat, $q));
		
		echo "<div id=bubble>
			
			<div id=column_view>";
				render_column($column_id, $unit_scaler, TRUE);
			echo "</div>
		</div>";

?>

	</body>
</html>
