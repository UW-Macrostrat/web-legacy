// A function to create the marker and set up the event window
			// Dont try to unroll this function. It has to be here for the function closure
			// Each instance of the function preserves the contends of a different instance
			// of the "marker" and "html" variables which will be needed later when the event triggers.    
			function createMarker(point,markerHTML) {
				var icon = new GIcon();
				icon.copy = false;
				icon.image = 'images/icon_pbdb_map.png';
				icon.iconSize = new GSize(13, 13);
				icon.iconAnchor = new GPoint(7, 7);
				icon.infoWindowAnchor = new GPoint(7, 7);
				icon.printImage = 'images/icon_pbdb_map.gif';
				var marker = new GMarker(point, icon);
				GEvent.addListener(marker, "click", function() {
					marker.openInfoWindowHtml(markerHTML);
				});
				return marker;
			}
			
			function initialize() {
				var map = new GMap2(document.getElementById("map"));
				
				<?php echo $center;?>
				
				map.addControl(new GLargeMapControl()); // adds directin controller
				map.addControl(new GMapTypeControl()); // adds menu bar at top left with 'map', 'sattelite', etc.
				map.addMapType(G_NORMAL_MAP); // adds map option
				map.addMapType(G_SATELLITE_MAP); // adds satellite photo option
				map.addMapType(G_PHYSICAL_MAP); // adds physical map option
				//map.addMapType(G_SATELLITE_3D_MAP);  // adds googel earth option
				//map.removeMapType(G_HYBRID_MAP); // removes hybridoption
				
				<?php echo $polygons;?>

				<?php echo $matched_collections;?>
			}

			google.setOnLoadCallback(initialize);