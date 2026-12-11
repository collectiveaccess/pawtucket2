<?php
	$action_extra = $this->request->getActionExtra();
	$o_collections_config = $this->getVar("collections_config");
	$qr_collections = $this->getVar("collection_results");
	$va_access_values = $this->getVar("access_values");
	$vs_image_format = ($o_collections_config->get("landing_page_item_image_format")) ? $o_collections_config->get("landing_page_item_image_format"): "cover";
	$vs_image_class = "";
	switch($vs_image_format){
		case "contain":
			$vs_image_class = "card-img-top object-fit-contain px-3 pt-3 rounded-0";
		break;
		# --------------------
		case "cover":
			$vs_image_class = "card-img-top object-fit-cover rounded-0";
		break;
		# --------------------
	}

	$vs_item_display_template = ($o_collections_config->get("landing_page_item_display_template")) ? $o_collections_config->get("landing_page_item_display_template") : "<div class='card-title'><div class='fw-medium lh-sm fs-5'><l>^ca_collections.preferred_labels</l></div></div>";

	$t_set = null;
	$brand_collection_ids = [];
	if($set_code = $o_collections_config->get("brand_collections")){
		$t_set = new ca_sets();
		$t_set->load(['set_code' => $set_code]);
		$brand_collections_id = $t_set->get("ca_sets.set_id");
		$brand_collection_ids = array_keys(is_array($tmp = $t_set->getItemRowIDs(['checkAccess' => $va_access_values])) ? $tmp : []);
		$qr_brand_collections = caMakeSearchResult('ca_collections', $brand_collection_ids);
	}
	$vs_brand_collection_display_template = $o_collections_config->get("landing_brand_collections_set_display_template");
	switch($action_extra){
		case "brands":
?>
<div class="container-fluid pt-5">
	<div class="row justify-content-center">
		<div class='col-12 col-lg-8 col-md-10 lh-lg'>
			<h1><?php print $o_collections_config->get("collections_section_name_brands"); ?></h1>
<?php
	if($vs_intro_global_value = $o_collections_config->get("landing_page_brands_intro_text_global_value")){
		if($vs_tmp = $this->getVar($vs_intro_global_value)){
			print "<div class='pt-4 pb-5 text-center'>".$vs_tmp."</div>";
		
		}
	}
?>
		</div>
	</div>
<?php

			if($brand_collection_ids && $qr_brand_collections->numHits()){
?>
		<div class="row brands mb-5">
<?php
		while($qr_brand_collections->nextHit()) { 
			$vs_thumbnail = $qr_brand_collections->get("ca_object_representations.media.large", array("checkAccess" => $va_access_values, "class" => "card-img-top object-fit-contain px-3 rounded-0"));	
			
			print "<div class='col-sm-6 col-lg-3 g-0 border'>";
			$vs_tmp = "<div class='card w-100 rounded-0 border-0 px-5 py-2 text-center'>".$vs_thumbnail."</div>";
			print caDetailLink($this->request, $vs_tmp, "text-decoration-none d-flex w-100", "ca_collections",  $qr_brand_collections->get("ca_collections.collection_id"));
			print "</div>";
		}
?>
		</div>
<?php
			}
		break;
		# ----------------------------------
		default:
?>
<div class="container-fluid pt-5">
	<div class="row justify-content-center">
		<div class='col-12 col-lg-8 col-md-10 lh-lg'>
			<h1><?php print $this->getVar("section_name"); ?></h1>
<?php
	if($vs_intro_global_value = $o_collections_config->get("landing_page_intro_text_global_value")){
		if($vs_tmp = $this->getVar($vs_intro_global_value)){
			print "<div class='pt-4 pb-5 text-center'>".$vs_tmp."</div>";
		
		}
	}
?>
		</div>
	</div>
<?php
	if($qr_collections && $qr_collections->numHits()) {
?>
		<div class="row">
<?php
	if($brand_collections_id){
?>
		<div class='col-sm-6 col-lg-4 d-flex g-0'>
<?php
		$vs_tmp = "<div class='card flex-grow-1 w-100 rounded-0 border-0 mb-4'>".caGetThemeGraphic($this->request, "Glenfiddich_Distillery_2026_-064.jpg", array("alt" => "Collections image", "class" => $vs_image_class))."
							<div class='card-body px-5 mx-3 py-5 my-4'>".$t_set->getWithTemplate($vs_brand_collection_display_template)."</div>
						</div>";
		print caNavLink($this->request, $vs_tmp, "text-decoration-none d-flex w-100", "collections", "Index", "brands");
		print "</div>";

	}
	while($qr_collections->nextHit()) { 
		if(!in_array($qr_collections->get("ca_collections.collection_id"), $brand_collection_ids)){
			# --- image on collection record or related object?
			if($vs_image_class){
				if(!($vs_thumbnail = $qr_collections->get("ca_object_representations.media.large", array("checkAccess" => $va_access_values, "class" => $vs_image_class)))){
					$vs_thumbnail = $qr_collections->getWithTemplate("<unit relativeTo='ca_objects' length='1'><ifdef code='ca_object_representations.media.large'>^ca_object_representations.media.medium</ifdef></unit>", array("checkAccess" => $va_access_values, "class" => $vs_image_class));
				}
			}		
			
			print "<div class='col-sm-6 col-lg-4 d-flex g-0'>";
			$vs_tmp = "<div class='card flex-grow-1 w-100 rounded-0 border-0 mb-4'>".$vs_thumbnail."
							<div class='card-body px-5 mx-3 py-5 my-4'>".$qr_collections->getWithTemplate($vs_item_display_template)."</div>
						</div>";
			print caDetailLink($this->request, $vs_tmp, "text-decoration-none d-flex w-100", "ca_collections",  $qr_collections->get("ca_collections.collection_id"));
			print "</div>";
		}
	}
?>
		</div>
<?php
	} else {
		print "<div class='my-3 fs-4'>"._t('No collections available')."</div>";
	}
?>
</div>
<?php
	}
?>