<?php
	require('../../Includes/macro_incl/directoryinfo.php');
?>

<?php
	#error_reporting(E_ALL);
	
	// connect to PBDB
	$connect_pbdb = @mysqli_connect (DB_HOST, DB_USER, DB_PASSWORD, DB_NAME_PBDB) 
		OR die ('Could not connect to PBDB via MySQL: ' . mysqli_connect_error() );
	
	// connect to Macrostrat
	$connect_macrostrat = @mysqli_connect (DB_HOST, DB_USER, DB_PASSWORD, DB_NAME_MACROSTRAT) 
		OR die ('Could not connect to Macrostrat via MySQL: ' . mysqli_connect_error() );
	
	$track_page=1;
	
	$q = "SELECT count(distinct units.id) n_units, count(distinct section_id) n_packages, count(distinct col_id) n_cols FROM units
	INNER JOIN cols ON cols.id=col_id
	WHERE status_code LIKE 'active'";
	$proj_info = mysqli_query($connect_macrostrat, $q);
	$row = mysqli_fetch_assoc($proj_info);

	$q = "SELECT count(unit_dates.id) c from unit_dates";
	$temp = mysqli_query($connect_macrostrat, $q);
	$row2 = mysqli_fetch_assoc($temp);
	
	require_once('macro_header.html');
	
	echo "<!-- Main body  -->
	<div class=main>
		<div id=about>
			<img id=f_right src='images/macrostrat.gif'>
			<h1 id=left>Macrostrat Beta 0.3</h1>
			<h3 style='color: #414141;'>As the first publicly accessible version of Macrostrat, functionality is still very limited.  
			But there’s a lot that you can do right now.  Here are some tips and caveats that will help you use 
			Macrostrat to explore the rock record of $row[n_cols] geographic regions.
			<br><br>Stay tuned! $row2[c] radioisotopic ages are already included, but more will be added, along with geochemical 
			and measured section data.</h3>
			<br>
		
			<h3>What is Macrostrat Beta?</h3>
			<p>Macrostrat Beta 0.3 is the initial public, graphical interface for a comprehensive relational database currently containing $row[n_units] stratigraphic units 
			and more than 90,000 attributes (radioisotopic ages, lithologies, economic uses, etc.).   
			Macrostrat is intended to become a community-driven platform for <a href='http://strata.geology.wisc.edu/Home/Macrostrat.html' target='_blank'>macrostratigraphy</a>, which facilitates the rigorous testing of hypotheses related to the spatial and temporal 
			distribution of sedimentary, igneous, and metamorphic rocks and proxy data extracted from them.  It is also meant to facilitate teaching in the earth sciences.</p>
			
			<h3>Updates in Version 0.3</h3>
			<ul>
				<li>integration of <a href='http://pubs.usgs.gov/ds/424/' target='_blank'>2005 geological map of North America</a></li>
			</ul>
			</div><div id=clear></div>
						
		<div id=about>
			<img id=f_left src='images/polygon_example2.gif' width='240'>
			<h3>Designed for quick and easy navigation and exploration.</h3>
			<p>The fundamental architecture of Macrostrat allows new quantitative analyses of the rock record, particularly those that 
			are based on the principles of macrostratigraphy. Although we are working hard to bring you this capability, the web tools necessary to 
			conduct quantitative analyses aren't yet finished. Instead, for this version, we have emphasized a visual navigation 
			and data exploration experience that is useful for both teaching and research.  Stay tuned for more analytical functionality and even more
			useful search and navigation tools.</p>
			<p>As part of Version 0.3, we have integrated the 2005 Geologic Map of North America, which is stored in Macrostrat as fully indexed spatial objects.  
			39,827 polygons and 12,424 faults and fold axes are included.  This makes it possible to calcuate outcrop and subsurface area for stratigraphic units 
			among other things.  Stay tuned!  We are working hard to bring many greatly enhanced features that will put geologic maps to whole new uses.</p>
		</div><div id=clear></div>
		
		<div id=about>
			<img id=f_right src='images/strat_colum_example.gif'>
			<h3>Lithostratigraphic units are the basics.</h3>
			<p>Lithostratigraphic units from individual geographic locations (columns) constitute the fundamental currency of Macrostrat.  Units 
			(typically formations, but also members and groups) serve as the hub for linking fossil collections, environments, lithologies, and economic 
			uses together.  In the case of Macrostrat, the same named lithostratigraphic unit might occur separately in many columns.  This isn’t redudant
			it's an accurate reflection of spatial coverage.<br><br>Naturally, many of the lithostratigraphic units in Macrostrat have little correlation or 
			sequence stratigraphic utility. They do, however, capture some degree of temporal and spatial variability in the rock record.  This version
			of Macrostrat is just the starting point for building a more complete picture of rocks in time and space.  More refined data are being compiled
			and will be available soon. See a complete list of lithostratigraphic names currently in the database by following this link: <a href='unit_list.php'>Stratigraphic Names</a>.</p>
		</div><div id=clear></div>
		
		<div id=about>
			<img id=f_left src='images/time_scale_example.gif'>
			<h3>Easy-to-scan geologic time scales.</h3>
			<p>Geologic time scales are provided on all unit and column pages.  These highlight all time intervals that are represented by the currently viewable units, such
			as those that might be retrieved by a search or by navigation in map view. When a complete stratigraphic column is examined, the information pages provide a
			summary of the rock record for that column. The graphical renderings of rock units within columns and within gap-bound packages are schematic and do not yet accurately
			show lateral relationships. We are working to make the rendering of stratigraphic columns more accurate.</p>
		</div><div id=clear></div>
		
		<div id=about>
			<a href='https://paleobiodb.org' target=blank><img id=f_right src='images/pbdb_logo_large.gif'></a>
			<h3>Reintegrating the fossil and rock records.</h3>
			<p>Macrostrat is synced with the Paleobiology Database (PaleoDB) daily through the official PaleoDB mirror site hosted at the University of 
			Wisconsin-Madison. Using a combination of stratigraphic nomenclature and geography we have matched greater than 91% of all North America 
			PaleoDB collections to lithostratigraphic units.  For each fossiliferous unit, the number of PaleoDB collections, occurrences and unique taxa 
			(as entered into the PaleoDB, typically genera or species) are tabulated and links to the PaleoDB are plotted on the map. This integration of 
			the rock and fossil records will allow the quantitative analysis of the of covariation, or lack there of, between these two records.  
			Stay tuned for online analytical tools.<br><br>Due to performance issues in many browsers, maps do not currently display more than 500 fossil collections.
			The displayed collections are randomly chosen from the available collections to provide a sense of geographic coverage.  We are working on ways to keep
			Macrostrat forward looking while also maintaining good performance on older browsers and systems.</p>
		</div><div id=clear></div>
		
		<div id=about>
			<h3 style='padding-top:20px;'>Explicit stratigraphic hierarchy.</h3>
			<p style='padding-bottom:10px;'>Stratigraphic nomenclatural heirarchies are stored explicitly in Macrostrat.  This makes it possible to easily navigate up and down 
			the hierarchy to see where lithostratigraphic names occur in time and in space.  Click on a cell in the hierarchy table and instantly 
			see all of the locations where that unit occurs, along with all of their attributes and fossil collections. A list of all <a href='unit_list.php'>stratigraphic names</a> is available.</p>
			<div id=center><img style='margin: 0px auto;' src='images/hierarchy_example.gif'></div>
		</div>
		
		<div id=about>
			<h3 style='padding-top:20px;'>Visual barcodes for data summaries.</h3>
			<p style='padding-bottom:10px;'>We all spend too much time reading text on our computer screens. To speed up your information retrevial, we have developed a barcode 
			module that displays the proportion of various unit data categories as colored bars.  The four caetgories shown are Lithology, Environment, 
			Economic and Paleontology.  Note that a unit may have more than one attribute within each category. Currently, every unit in Macrostrat has
			at least one dominant lithology attribute, but not all units have secondary lithologies.  The paleoenvironmental 
			data are also in a state of flux and many sedimentary units do not yet have any environmental data.  The paleontology data are updated daily 
			from the <a href='https://paleobiodb.org' target=blank>Paleobiology Database</a>.<br><br>Because not all rock units have been assigned complete or partial 
			environmental, economic, and/or lithological data, your search may return an incomplete subset of data.  We are working hard to fill in these gaps, but do be
			aware of this important limitation.</p>
			<div id=center><img src='images/bar_code_example.gif'></div>
		</div>
		
	</div>"
?>		

<?php 
	require_once('macro_footer.html');
	exit();
?>