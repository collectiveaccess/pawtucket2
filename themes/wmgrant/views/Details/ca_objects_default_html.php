<?php
/* ----------------------------------------------------------------------
 * themes/default/views/bundles/ca_objects_default_html.php : 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2013-2024 Whirl-i-Gig
 *
 * For more information visit http://www.CollectiveAccess.org
 *
 * This program is free software; you may redistribute it and/or modify it under
 * the terms of the provided license as published by Whirl-i-Gig
 *
 * CollectiveAccess is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTIES whatsoever, including any implied warranty of 
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
 *
 * This source code is free and modifiable under the terms of 
 * GNU General Public License. (http://www.gnu.org/copyleft/gpl.html). See
 * the "license.txt" file for details, or visit the CollectiveAccess web site at
 * http://www.CollectiveAccess.org
 *
 * ----------------------------------------------------------------------
 */
$t_object = 		$this->getVar("item");
$access_values = 	$this->getVar("access_values");
$options = 			$this->getVar("config_options");
$comments = 		$this->getVar("comments");
$tags = 			$this->getVar("tags_array");
$comments_enabled = $this->getVar("commentsEnabled");
$pdf_enabled = 		$this->getVar("pdfEnabled");
$inquire_enabled = 	$this->getVar("inquireEnabled");
$copy_link_enabled = 	$this->getVar("copyLinkEnabled");
$id =				$t_object->getPrimaryKey();
$show_nav = 		($this->getVar("previousLink") || $this->getVar("resultsLink") || $this->getVar("nextLink")) ? true : false;
$map_options = $this->getVar('mapOptions') ?? [];
$media_options = $this->getVar('media_options') ?? [];

$lightboxes = $this->getVar('lightboxes') ?? [];
$in_lightboxes = $this->getVar('inLightboxes') ?? [];

$media_options = array_merge($media_options, [
	'id' => 'mediaviewer'
]);
?>
<script>
	pawtucketUIApps['geoMapper'] = <?= json_encode($map_options); ?>;
	pawtucketUIApps['mediaViewerManager'] = <?= json_encode($media_options); ?>;
</script>
<?php
if($show_nav){
?>
	<div class="row mt-n3">
		<div class="col text-center text-md-end">
			<nav aria-label="result">{{{previousLink}}}{{{resultsLink}}}{{{nextLink}}}</nav>
		</div>
	</div>
<?php
}
?>
	<div class="row">
		<div class="col-md-12">
			<H1>{{{^ca_objects.preferred_labels.name}}}</H1>
			{{{<ifdef code="ca_objects.idno"><div class="fw-medium pb-1 text-capitalize text-center">^ca_objects.idno</div></ifdef>}}}
		</div>
	</div>
<?php
	if(caDisplayLightbox($this->request) || $inquire_enabled || $pdf_enabled || $copy_link_enabled){
?>
	<div class="row mb-4">
		<div class="col text-center">
			<div class="btn-group" role="group" aria-label="Detail Controls">
<?php
				if($inquire_enabled) {
					print caNavLink($this->request, "<i class='bi bi-envelope me-1'></i> "._t("Inquire"), "btn btn-sm btn-white ps-3 pe-0 fw-medium", "", "Contact", "Form", array("inquire_type" => "item_inquiry", "table" => "ca_objects", "id" => $id));
				}
				if($pdf_enabled) {
					print caDetailLink($this->request, "<i class='bi bi-download me-1'></i> "._t('Download as PDF'), "btn btn-sm btn-white ps-3 pe-0 fw-medium", "ca_objects", $id, array('view' => 'pdf', 'export_format' => '_pdf_ca_objects_summary'));
				}
				if($copy_link_enabled){
					print $this->render('Details/snippets/copy_link_html.php');
				}
?>				
			</div>
			<?= $this->render('Details/snippets/lightbox_list_html.php'); ?>
		</div>
	</div>
<?php
	}
?>

	<div class="row mb-5">
		<div class="col-md-6">
			{{{media_viewer}}}
		</div>
		<div class="col-md-6">
			<div class="bg-light py-3 px-4 mb-3 h-100"><!-- height is to make the gray background of box same height as the containing row -->			
				{{{<dl class="mb-0">
					<ifdef code="ca_objects.scopecontent">
						<dt><?= _t('Description'); ?></dt>
						<dd>
							^ca_objects.scopecontent
						</dd>
					</ifdef>
					<ifcount code="ca_collections" min="1">
						<dt><ifcount code="ca_collections" min="1" restrictToRelationshipTypes="part_of"><?= _t('Part of'); ?></ifcount></dt>
						<unit relativeTo="ca_collections" delimiter="" restrictToRelationshipTypes="part_of"><dd><unit relativeTo="ca_collections.hierarchy" delimiter=" ➔ "><l>^ca_collections.preferred_labels.name</l></unit></dd></unit>
					</ifcount>
					<ifdef code="ca_objects.object_date">
						<dt><?= _t('Date'); ?></dt>
						<dd>
							^ca_objects.object_date
						</dd>
					</ifdef>
					<ifcount code="ca_entities" min="1" restrictToRelationshipTypes="creator">
						<dt><ifcount code="ca_entities" min="1" max="1" restrictToRelationshipTypes="creator"><?= _t('Creator'); ?></ifcount><ifcount code="ca_entities" min="2" restrictToRelationshipTypes="creator"><?= _t('Creators'); ?></ifcount></dt>
						<unit relativeTo="ca_entities" delimiter="" restrictToRelationshipTypes="creator"><dd><l>^ca_entities.preferred_labels</l></dd></unit>
					</ifcount>
					<ifdef code="ca_objects.product_name">
						<dt><?= _t('Product Name'); ?></dt>
						<dd>
							^ca_objects.product_name
						</dd>
					</ifdef>
					<ifdef code="ca_objects.product_category">
						<dt><?= _t('Product Category'); ?></dt>
						<dd>
							^ca_objects.product_category
						</dd>
					</ifdef>
					<ifdef code="ca_objects.isadg_extent">
						<dt><?= _t('Extent'); ?></dt>
						<dd>
							^ca_objects.isadg_extent
						</dd>
					</ifdef>
					<ifdef code="ca_objects.dimensions">
						<dt><?= _t('Dimensions'); ?></dt>
						<dd>
							<ifdef code="ca_objects.dimensions.dimensions_height">
								^ca_objects.dimensions.dimensions_height <ifdef code="ca_objects.dimensions.dimensions_width|ca_objects.dimensions.dimensions_depth"> X </ifdef>
							</ifdef>
							<ifdef code="ca_objects.dimensions.dimensions_width">
								^ca_objects.dimensions.dimensions_width <ifdef code="ca_objects.dimensions.dimensions_depth"> X </ifdef>
							</ifdef>
							<ifdef code="ca_objects.dimensions.dimensions_depth">^ca_objects.dimensions.dimensions_depth</ifdef>
							<ifdef code="ca_objects.dimensions.dimensions_notes"><br/>^ca_objects.dimensions.dimensions_notes</ifdef>
						</dd>
					</ifdef>
					<ifdef code="ca_objects.medium">
						<dt><?= _t('Medium'); ?></dt>
						<dd>
							^ca_objects.medium
						</dd>
					</ifdef>
					<ifdef code="ca_objects.accessrestrict">
						<dt><?= _t('Conditions Governing Access'); ?></dt>
						<dd>
							^ca_objects.accessrestrict
						</dd>
					</ifdef>
					<ifdef code="ca_collections.langmaterial.language">
						<dt><?= _t('Languages and Scripts of Material'); ?></dt>
						<dd>
							^ca_collections.langmaterial.language<ifdef code="ca_collections.langmaterial.material"><br/>^ca_collections.langmaterial.material</ifdef>
						</dd>
					</ifdef>
					<ifcount code="ca_collections" min="1" excludeRelationshipTypes="part_of">
						<dt><ifcount code="ca_collections" min="1" max="1" excludeRelationshipTypes="part_of"><?= _t('Related Collection'); ?></ifcount><ifcount code="ca_collections" min="2" excludeRelationshipTypes="part_of"><?= _t('Related Collections'); ?></ifcount></dt>
						<unit relativeTo="ca_collections" delimiter="" excludeRelationshipTypes="part_of"><dd><unit relativeTo="ca_collections.hierarchy" delimiter=" ➔ "><l>^ca_collections.preferred_labels.name</l></unit></dd></unit>
					</ifcount>
					<ifcount code="ca_objects.related" min="1">
						<dt><ifcount code="ca_objects.related" min="1" max="1"><?= _t('Related Item'); ?></ifcount><ifcount code="ca_objects.related" min="2"><?= _t('Related Items'); ?></ifcount></dt>
						<unit relativeTo="ca_objects.related" delimiter=""><dd><l>^ca_objects.preferred_labels.name<ifdef code="ca_objects.object_date">, ^ca_objects.object_date</ifdef></l></dd></unit>
					</ifcount>
					<ifcount code="ca_entities" min="1" excludeRelationshipTypes="creator,copyright">
						<dt><ifcount code="ca_entities" min="1" max="1" excludeRelationshipTypes="creator,copyright"><?= _t('Related Person'); ?></ifcount><ifcount code="ca_entities" min="2" excludeRelationshipTypes="creator,copyright"><?= _t('Related People'); ?></ifcount></dt>
						<unit relativeTo="ca_entities" delimiter="" excludeRelationshipTypes="creator,copyright"><dd><l>^ca_entities.preferred_labels</l> (^relationship_typename)</dd></unit>
					</ifcount>
					<ifcount code="ca_places" min="1">
						<dt><ifcount code="ca_places" min="1" max="1"><?= _t('Related Place'); ?></ifcount><ifcount code="ca_places" min="2"><?= _t('Related Places'); ?></ifcount></dt>
						<unit relativeTo="ca_places" delimiter=""><dd><l>^ca_places.preferred_labels</l> (^relationship_typename)</dd></unit>
					</ifcount>
					<ifcount code="ca_occurrences" min="1" restrictToRelationshipTypes="event">
						<dt><ifcount code="ca_occurrences" min="1" max="1" restrictToRelationshipTypes="event"><?= _t('Related Event'); ?></ifcount><ifcount code="ca_occurrences" min="2" restrictToRelationshipTypes="event"><?= _t('Related Events'); ?></ifcount></dt>
						<unit relativeTo="ca_occurrences" delimiter="" restrictToRelationshipTypes="event"><dd><l>^ca_occurrences.preferred_labels</l> (^relationship_typename)</dd></unit>
					</ifcount>
				</dl>}}}
				<div><div id="map" class="map">{{{map}}}</div></div>
			</div>
			
		</div>
	</div>