<?php
/* ----------------------------------------------------------------------
 * views/pageFormat/pageFooter.php : 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2015-2024 Whirl-i-Gig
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
?>
	</main>
<?php
	if(!in_array(strToLower($this->request->getController()), array("front", "collections"))){
		print "</div> <!-- end container -->";
	}
?>
		<footer id="footer" class="text-center mt-auto bg-dark text-bg-dark">
			<div class="container-fluid">
				<div class="row mt-1 pt-4">
					<div class="col-xl-8 g-0 text-start logo img-fluid">
						<a href="https://www.williamgrant.com" target="_blank"><?= caGetThemeGraphic($this->request, 'wgs_stylish_logo_orange-v3.png', array("alt" => "William Grant & Sons cursive logo", "role" => "banner")); ?></a>
					</div>
				</div>
				<div class="row">
					<div class="col-12 text-center mt-2 pt-4">
						<ul class="list-inline pt-3">
							<li class="list-inline-item fs-4"><?php print caNavLink($this->request, _t("FAQ"), "text-white", "", "About", "FAQ"); ?></li>
							<li class="list-inline-item fs-4"><?php print caNavLink($this->request, _t("Policies"), "text-white", "", "About", "Policies"); ?></li>
						</ul>
					</div>
				</div>
				<div class="row">
					<div class="col-12 text-center pb-4 mb-1 mt-2 pt-4">
						<small> &copy Copyright <?= date("Y"); ?>. All Rights Reserved.</small>
					</div>
				</div>
			</div>
		</footer><!-- end footer -->
		
		<?= $this->render("Cookies/banner_html.php"); ?>
		
		<script>
			window.initApp();
		</script>
	</body>
</html>
