<?php
	$o_gallery_config = caGetGalleryConfig();

	$t_set = new ca_sets();
	$va_access_values = caGetUserAccessValues($this->request);
 	$vs_image_format = ($o_gallery_config->get("landing_page_item_image_format")) ? $o_gallery_config->get("landing_page_item_image_format"): "cover";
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
	$vs_description_element_code = $o_gallery_config->get("gallery_set_description_element_code");
 	$vb_landing_page_show_featured_gallery = ($o_gallery_config->get("landing_page_dont_show_featured_gallery") > 0) ? ($vb_landing_page_show_featured_gallery = false) : ($vb_landing_page_show_featured_gallery = true);
 	$va_sets = $this->getVar("sets");
 	$va_first_items_from_set = $this->getVar("first_items_from_sets");
?>

<div class="container-fluid pt-5">
	<div class="row justify-content-center">
		<div class='col-12 col-lg-8 col-md-10 lh-lg'>
			<h1>Features</h1>
			<div class='pt-4 pb-5 text-center'>{{{features_intro_text}}}</div>
		</div>
	</div>
	<div class="row pb-5">
		<div class='col-12 g-0 img-fluid'>
			<?php print caGetThemeGraphic($this->request, "bottles_signature_cropped.jpg", array("alt" => "Images of all brand bottles")); ?>	
		</div>
	</div>
	<div class="row justify-content-center">
		<div class='col-12 col-lg-8 col-md-10 lh-lg'>
			<h2 class="text-center"><?php print $this->getVar("section_name"); ?></h2>
			<div class='pt-4 pb-5 text-center'>{{{gallery_intro_text}}}</div>
		</div>
	</div>
	<div class="row">
		<div class='col-12'>
<?php
		if(is_array($va_sets) && sizeof($va_sets)){
			if($vb_landing_page_show_featured_gallery){
?>
			<div id="galleryLandingFeatured" class="row mb-5 d-flex align-content-center">
<?php
						$vn_featured_set_id = array_rand($va_sets);
						$va_set = $va_sets[$vn_featured_set_id];
						$t_set = new ca_sets();
						$va_first_item = array_shift($va_first_items_from_set[$vn_featured_set_id]);
						$t_set->load($vn_featured_set_id);
						print "<div class='col-sm-6 img-fluid g-0 bg-dark'>".caNavLink($this->request, "<img src='".$va_first_item["representation_url"]."' alt='Image from ".$va_set["name"]."' class='object-fit-cover w-100'>", "", "", "Gallery", $vn_featured_set_id)."</div>";
						
						print "<div class='col-sm-6 g-0 bg-dark'><div class='px-5 pb-5 pt-4'>".caNavLink($this->request, $va_set["name"], "display-5 orange text-decoration-none", "", "Gallery", $vn_featured_set_id);
						if($vs_desc = strip_tags($t_set->get("ca_sets.".$vs_description_element_code))){
							if(mb_strlen($vs_desc) > 400){
								$vs_desc = mb_substr($vs_desc, 0, 400)."...";						
							}
							print "<div class='pt-4 fs-4 text-white'>".$vs_desc."</div>";
						}
						print "</div></div>";
						
?>
			</div>
	<?php
			}
	?>
			<div class="row pt-5 mt-5">
	<?php
			foreach($va_sets as $vn_set_id => $va_set){
				if($vn_set_id == $vn_featured_set_id){
					continue;
				}
				$va_first_item = array_shift($va_first_items_from_set[$vn_set_id]);
				print "<div class='col-sm-6 col-lg-4 d-flex g-0'>";
				$vs_tmp = "<div class='card flex-grow-1 width-100 rounded-0 border-0 mb-4'><img src='".$va_first_item["representation_url"]."' class='".$vs_image_class."' alt=''>
								<div class='card-body px-5 mx-3 py-5 my-4'>
									<div class='card-title fw-medium lh-sm display-6 mb-4'>".$va_set["name"]."</div>
									<p class='card-text'>".$va_set["item_count"]." ".(($va_set["item_count"] == 1) ? _t("item") : _t("items"))."</p>
								</div>
							</div>";
				print caNavLink($this->request, $vs_tmp, "text-decoration-none d-flex w-100", "", "gallery", $vn_set_id);
				print "</div>";

			}
	?>
			</div>
	<?php
		}
		
		$t_set = null;
		$news_post_ids = [];
		if($set_code = $o_gallery_config->get("news_posts_set")){
			$t_set = new ca_sets();
			$t_set->load(['set_code' => $set_code]);
			$news_post_id = $t_set->get("ca_sets.set_id");
			$news_post_ids = array_keys(is_array($tmp = $t_set->getItemRowIDs(['checkAccess' => $va_access_values])) ? $tmp : []);
			if(is_array($news_post_ids) && sizeof($news_post_ids)){
				$qr_news_posts = caMakeSearchResult('ca_occurrences', $news_post_ids);
			
				if($qr_news_posts->numHits()){		
	?>
					<div class="row justify-content-center">
						<div class='col-12 col-lg-8 col-md-10 lh-lg border-top pt-5'>
							<h2 class="text-center">News</h2>
							<div class='pt-4 pb-5 text-center'>{{{news_intro_text}}}</div>
						</div>
					</div>
					<div class="row pt-5 mt-5">
	<?php			
				
					while($qr_news_posts->nextHit()) { 
						if(!($vs_thumbnail = $qr_news_posts->get("ca_object_representations.media.large", array("checkAccess" => $va_access_values, "class" => $vs_image_class)))){
							$vs_thumbnail = $qr_news_posts->getWithTemplate("<unit relativeTo='ca_objects' length='1'><ifdef code='ca_object_representations.media.large'>^ca_object_representations.media.medium</ifdef></unit>", array("checkAccess" => $va_access_values, "class" => $vs_image_class));
						}
						print "<div class='col-sm-6 col-lg-4 d-flex g-0'>";
						$vs_tmp = "<div class='card flex-grow-1 width-100 rounded-0 border-0 mb-4'>".$vs_thumbnail."
										<div class='card-body px-5 mx-3 py-5 my-4'>
											<div class='card-title fw-medium lh-sm display-6 mb-4'>".$qr_news_posts->get("ca_occurrences.preferred_labels")."</div>
											<p class='card-text'>".$qr_news_posts->get("ca_occurrences.occurrence_date")."</p>
										</div>
									</div>";
						print caDetailLink($this->request, $vs_tmp, "text-decoration-none d-flex w-100", "ca_occurrences",  $qr_news_posts->get("ca_occurrences.occurrence_id"));
						print "</div>";
					}
	?>
					</div>
					<div class='col-sm-12 text-center mb-5'><?php print caNavLink($this->request, _t("All News"), "btn btn-primary", "", "Browse", "posts"); ?></div>

<?php
				}
			}
		}
?>
		</div><!-- end col -->
	</div><!-- end row -->
</div>