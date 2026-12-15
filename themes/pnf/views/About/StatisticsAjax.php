<?php
if(CompositeCache::contains('counts', 'stats')) {
	$counts = CompositeCache::fetch('counts', 'stats'); 
} else{
	require_once(__CA_APP_DIR__."/helpers/browseHelpers.php");
	$va_public_access = array(1);
	$va_restricted_access = array(2);
	//Timer::start("s");
	$o_browse = caGetBrowseInstance("ca_objects");
	$va_types = caMakeTypeIDList("ca_objects", array("book"), array('dontIncludeSubtypesInTypeRestriction' => true));
	$o_browse->setTypeRestrictions($va_types, array('dontExpandHierarchically' => true));
	$o_browse->execute(array('checkAccess' => $va_public_access));
	//Timer::p("s", "[1] %time<br>\n");
	//$va_titles = $o_browse->getFacet("label_facet", array('checkAccess' => $va_public_access, 'request' => $this->request));
	//Timer::p("s", "[2] %time<br>\n");
	$o_db = new Db();
	$q_institutions_public = $o_db->query("SELECT count(*) c FROM ca_collections c where c.deleted = 0 AND c.access IN (".join(", ", $va_public_access).") AND c.parent_id IS NULL");
	$q_institutions_public->nextRow();
	//$q_institutions_protected = $o_db->query("SELECT distinct c.collection_id FROM ca_collections c where c.deleted = 0 AND  c.access IN (".join(", ", $va_restricted_access).") AND c.parent_id IS NULL");
	$q_sueltas_public = $o_db->query("SELECT count(*) c FROM ca_objects o where o.type_id IN (".join(",", $va_types).") AND o.deleted = 0 AND o.access IN (".join(", ", $va_public_access).")");
	$q_sueltas_public->nextRow();
	//Timer::p("s", "[3] %time<br>\n");
	$va_playwrights = $o_browse->getFacet("playwrights_facet", array('checkAccess' => $va_public_access, 'request' => $this->request));
	$va_printer_seller = $o_browse->getFacet("printer_seller_facet", array('checkAccess' => $va_public_access, 'request' => $this->request));
	//Timer::p("s", "[4] %time<br>\n");
	$o_browse_printers = caGetBrowseInstance("ca_entities");
	$va_relationship_types = array("ca_objects" =>  array("bookseller", "printer", "printers", "publisher"));
	foreach($va_relationship_types as $vs_x => $va_rel_types) {
		if (!is_array($va_rel_types)) { continue; }
		$o_browse_printers->addCriteria("_reltypes", "{$vs_x}:".join(",", $va_rel_types));
	}
	//Timer::p("s", "[5] %time<br>\n");
	$o_browse_printers->execute(array('checkAccess' => $va_public_access));
	//Timer::p("s", "[6] %time<br>\n");
	$qr_printers = $o_browse_printers->getResults();
	//Timer::p("s", "[7] %time<br>\n");
	$o_browse_authors = caGetBrowseInstance("ca_entities");
	$va_relationship_types = array("ca_objects" =>  array("attributedname", "author", "added_author", "contributor", "dubiousauthor", "translator"));
	foreach($va_relationship_types as $vs_x => $va_rel_types) {
		if (!is_array($va_rel_types)) { continue; }
		$o_browse_authors->addCriteria("_reltypes", "{$vs_x}:".join(",", $va_rel_types));
	}
	//Timer::p("s", "[8] %time<br>\n");
	$va_types = caMakeTypeIDList("ca_entities", array("ind"), array('dontIncludeSubtypesInTypeRestriction' => true));
	$o_browse_authors->setTypeRestrictions($va_types, array('dontExpandHierarchically' => true));
	//Timer::p("s", "[9] %time<br>\n");
	$o_browse_authors->execute(array('checkAccess' => $va_public_access));
	//Timer::p("s", "[10] %time<br>\n");
	$qr_authors = $o_browse_authors->getResults();
	//Timer::p("s", "[11] %time<br>\n");
	
	$institutions = $q_institutions_public->get('c');
	$sueltas = $q_sueltas_public->get('c');
	$authors = $qr_authors->numHits();
	$printers = $qr_printers->numHits();
	
	CompositeCache::save('counts', $counts = ['institutions' => $institutions, 'sueltas' => $sueltas, 'authors' => $authors, 'printers' => $printers], 'stats', 86400);
}
?>
		
			<div>
				<b>INSTITUTIONS</b> <?= $counts['institutions']; ?>
				<br/><b>NUMBER OF SUELTAS</b> <?= $counts['sueltas']; ?>
				<br/><b>AUTHORS</b> <?= $counts['authors']; ?>
				<br/><b>PRINTERS</b> <?= $counts['printers']; ?>
			</div>			
			<div class="hpStatsButton"><?php print caNavLink($this->request, "Browse the Database", "", "", "",""); ?></div>		
