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
	
	require_once('macro_header.html');
	
	echo "<!-- Main body  -->
	<div class=main>
		<h1>Publications that have used Macrostrat</h1>

		<div id=pub_page>
			28. Peters, S.E., D.C. Kelly, and A. Fraass. 2013. Oceanographic controls on the diversity and extinction of planktonic foraminifera. <em>Nature</em>. 493:398-401.<a href='http://www.nature.com/nature/journal/v493/n7432/full/nature11815.html' target=blank>[link]</a>.
		</div>

		<div id=pub_page>
			27. Benson, R.B.J., P.D. Mannion, R.J. Butler, P. Upchurch, A. Goswami, and S.E. Evans. 2012. Cretaceous tetrapod fossil record sampling and faunal turnover: implications for biogeography and the rise of modern clades. <em>Palaeogeogrpahy, Palaeoclimatology, Palaeoecology</em>. <a href='http://www.sciencedirect.com/science/article/pii/S0031018212006116' target=blank>[link]</a>.
		</div>

		<div id=pub_page>
			26. Rook, D.L., N.A. Heim, and J. Marcot. 2012.Contrasting patterns and connections of rock and biotic diversity in the marine and non-marine fossil records of North America.<em>Palaeogeogrpahy, Palaeoclimatology, Palaeoecology</em>. <a href='http://www.sciencedirect.com/science/article/pii/S0031018212005718' target=blank>[link]</a>.
		</div>

		<div id=pub_page>
			25. Halevy, I, S.E. Peters, and W.W. Fischer. 2012. Sulfate burial constraints on the Phanerozoic sulfur cycle. <em>Science</em> 337:331-334. doi:10.1126/science.1220224.<a href='http://www.sciencemag.org/content/337/6092/331.abstract' target=blank>[link]</a>.
		</div>

		<div id=pub_page>
			24. Peters, S.E. and R.R. Gaines. 2012. Formation of the ‘Great Unconformity’ as a trigger for the Cambrian explosion. <em>Nature</em> 484:363-366. doi:10.1038/nature10969. <a href='http://www.nature.com/nature/journal/v484/n7394/full/nature10969.html' target=blank>[link]</a>.
		</div>


		<div id=pub_page>
			23. Finnegan, S., N.A. Heim, S.E. Peters and W.W. Fischer. 2012. Climate change and the selective signature of the late Ordovician mass extinction. <em>PNAS</em> doi:10.1073/pnas.1117039109. <a href='http://www.pnas.org/content/early/2012/04/16/1117039109.abstract' target=blank>[link]</a>.
		</div>

		<div id=pub_page>
			22. Hannisdal, B. and S.E. Peters. 2011. Phanerozoic Earth system evolution and marine biodiversity. <em>Science</em> 334:1121-1124. <a href='http://www.sciencemag.org/content/334/6059/1121.short' target=blank>[link]</a>.
		</div>


		<div id=pub_page>
			21. Butler, R.J. et al. 2011. Sea level, dinosaur diversity and sampling biases: investigating the ‘common cause’ hypothesis in the terrestrial realm. <em>Proc. Roy. Soc. London B</em> 278:1165-1170. <a href='http://rspb.royalsocietypublishing.org/content/278/1709/1165.abstract' target=blank>[link]</a>.
		</div>

		<div id=pub_page>
			20. Melott, A.L. and R.K. Bambach 2011. A ubquitous ~62-Myr periodic fluctuation superimposed on general trends in fossil biodiversity II. Evolutionary dynamics associated with period fluctuation in marine diversity. <em>Paleobiology</em> 37:369-382. <a href='http://paleobiol.geoscienceworld.org/cgi/content/abstract/37/3/383' target=blank>[link]</a>.
		</div>

		<div id=pub_page>
			19. Heim, N.A. and S.E. Peters. 2011. Regional environmental breadth predicts geographic range and longevity in fossil marine genera. <em>PLoS One</em> 6:(5) e18946; doi:10.1371/journal.pone.0018946 <a href='http://www.plosone.org/article/fetchObjectAttachment.action?uri=info%3Adoi%2F10.1371%2Fjournal.pone.0018946&representation=PDF' target=blank>[PDF]</a>.
		</div>
		
		<div id=pub_page>
			18. Peters, S.E. and N.A. Heim. 2011. Macrostratigraphy and macroevolution in marine environments: testing the common-cause hypothesis. In, Smith, A.B., and A. McGowan, eds. Comparing the rock and fossil records: implications for biodiversity. 
			<em>Special Publication of the Geological Society of London</em> 358:95-104. doi: 10.1144/SP358.7. <a href='http://sp.lyellcollection.org/content/358/1/95.abstract' target=blank>[link]</a>
		</div>
		
		<div id=pub_page>
			17. Crampton, J.S., M. Foote, R.A. Cooper, A.G. Beu, and S.E. Peters. 2011. The fossil record and spatial structuring of environments and biodiversity in the Cenozoic of New Zealand. In, Smith, A.B., and A. McGowan (eds.). Comparing the rock and fossil records: implications for biodiversity.
			<em>Special Publication of the Geological Society of London</em> 358:105-122. doi: 10.1144/SP358.8. <a href='http://sp.lyellcollection.org/cgi/content/abstract/358/1/105' target=blank>[link]</a>
		</div>

		<div id=pub_page>
			16. Peters, S.E. and N.A. Heim. 2011. The stratigraphic distribution of marine fossils in North America. <em>Geology</em> 39:259-262; doi: 10.1130/G31442.1. <a href='http://geology.geoscienceworld.org/cgi/content/full/39/3/259?ijkey=ziaWozfgcb82w&keytype=ref&siteid=gsgeology' target=blank>[PDF]</a>
		</div>

		<div id=pub_page>
			15. Finnegan, S., S.E. Peters, and W.W. Fischer. 2011. Late Ordovician-Early Silurian selective extinction patterns in Laurentia and their relationship to climate change. In J.C. Gutiérrez-Marco, I. Rábano, and D. Garcia-Bellido, eds. <em>Ordovician of the World.</em> Cuadernos del Museo Geominera 14: 155-159.
		</div>

		<div id=pub_page>
			14. Meyers, S.R. and S.E. Peters. 2011. A 56 million year rhythm in North American sedimentation during the Phanerozoic. <em>EPSL</em> doi:10.1016/j.epsl.2010.12.044.  <a href='http://dx.doi.org/10.1016/j.epsl.2010.12.044' target=blank>[PDF]</a>
		</div>
		
		<div id=pub_page>
			13. Heim, N.A. and S.E. Peters. 2011. Covariation in macrostratigraphic and macroevolutionary patterns in the marine record of North America. <em>GSA Bulletin</em> 123:620-630.
			<a href='http://bulletin.geoscienceworld.org/cgi/content/full/123/3-4/620?ijkey=PALfAKR8a3Yio&keytype=ref&siteid=gsabull' target=blank>[PDF]</a>
		</div>
						
		<div id=pub_page>
			12. Peters, S.E. and N.A. Heim. 2010. The geological completeness of paleontological sampling in North America. <em>Paleobiology</em> 36:61-79. <a href='http://strata.geology.wisc.edu/vita/reprints/PetersHeim2010.pdf' target=blank>[PDF]</a>.
		</div>
		
		<div id=pub_page>
			11. Marx, F.G. 2009. Marine mammals through time: when less is more in studying palaeodiversity. <em>Proceedings of the Royal Society of London B</em> 138:183-196. <a href='http://rspb.royalsocietypublishing.org/content/276/1658/887.abstract' target=blank>[link]</a>
		</div>
		
		<div id=pub_page>
			10. McGowan, A.J., and A. Smith. 2008. Are global Phanerozoic marine diversity curves truly global? A study of the relationship between regional rock records and global Phanerozoic marine diversity. <em>Paleobiology</em> 34:80-103. <a href='http://paleobiol.geoscienceworld.org/cgi/content/abstract/34/1/80' target=blank>[link]</a>
		</div>
		
		<div id=pub_page>
			9. Mayhew, P.J., G.B. Jenkins, and T.G. Benton. 2008. Long-term association between global temperature and biodiversity, origination and extinction in the fossil record. <em>Proceedings of the Royal Society of London B</em> 275:47-53. <a href='http://rspb.royalsocietypublishing.org/content/275/1630/47' target=blank>[link]</a>
		</div>	
		
		<div id=pub_page>
			8. Peters, S.E. 2008. Environmental determinants of extinction selectivity in the fossil record. <em>Nature</em> 454:626-629. 
			<a href='http://strata.geology.wisc.edu/vita/reprints/Peters2008.pdf' target=blank>[PDF]</a> <a href='http://strata.geology.wisc.edu/vita/reprints/Peters2008sup.pdf' target=blank>[supplement]</a>
		</div>
		
		<div id=pub_page>
			7. Peters, S.E. 2008. Macrostratigraphy and its promise for paleobiology. Pp. 205-232 <em>In</em> P.H. Kelley and R.K. Bambach, eds. From evolution to geobiology: research questions driving paleontology at the start of a new century. The Paleontological Society Papers, Vol. 14. 9.
			<a href='http://strata.geology.wisc.edu/vita/reprints/Peters2008b.pdf' target=blank>[PDF]</a>
		</div>
		
		<div id=pub_page>
			6. Peters, S.E. and W.I. Ausich. 2008. A sampling-standardized macroevolutionary history for Ordovician-Early Silurian crinoids. <em>Paleobiology</em> 34:104-116. <a href='http://strata.geology.wisc.edu/vita/reprints/Peters&Ausich2008.pdf' target=blank>[PDF]</a>
		</div>
		
		<div id=pub_page>
			5. Smith, A.B. 2007. Marine diversity through the Phanerozoic: problems and prospects. <em>Journal of the Geological Society, London</em> 164:731-745.
			<a href='http://jgs.geoscienceworld.org/cgi/content/abstract/164/4/731' target=blank>[link]</a>
		</div>

		<div id=pub_page>
			4. Peters, S.E. 2007. The problem with the Paleozoic. <em>Paleobiology</em> 33:165-181.
			<a href='http://strata.geology.wisc.edu/vita/reprints/Peters2007.pdf' target=blank>[PDF]</a>
		</div>

		<div id=pub_page>
			3. Peters, S.E. 2006.  Genus extinction, origination, and the durations of sedimentary hiatuses. <em>Paleobiology</em> 32:387-407.
			<a href='http://strata.geology.wisc.edu/vita/reprints/Peters2006b.pdf' target=blank>[PDF]</a>
		</div>

		<div id=pub_page>
			2. Peters, S.E. 2006. Macrostratigraphy of North America. <em>Journal of Geology</em> 114:391-412.
			<a href='http://strata.geology.wisc.edu/vita/reprints/Peters2006.pdf' target=blank>[PDF]</a>
		</div>

		<div id=pub_page>
			1. Peters, S.E. 2005. Geologic constraints on the macroevolutionary history of marine animals. <em>Proceedings of the National Academy of Sciences U.S.A.</em> 102:12326-12331.
			<a href='http://strata.geology.wisc.edu/vita/reprints/Peters2005.pdf' target=blank>[PDF]</a>
		</div>
	</div>"
?>		

<?php 
	require_once('macro_footer.html');
	exit();
?>