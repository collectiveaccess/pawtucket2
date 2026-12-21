<?php
/* ----------------------------------------------------------------------
 * app/lib/Plugins/GoogleRecaptcha.php : 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2026 Whirl-i-Gig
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
require_once(__CA_LIB_DIR__."/Plugins/UserVerification/BaseUserVerificationPlugin.php");

class WLPlugUserVerificationGoogleRecaptcha Extends BaseUserVerificationPlugin  {
	# ------------------------------------------------------
	/**
	 *
	 */
	static $priority = 100;
	
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function evaluate($request, $options=null) {
		self::init($request, $options);
		
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function canVerify($request, $options=null) : bool {
		if(defined('__CA_GOOGLE_RECAPTCHA_KEY__') && strlen(__CA_GOOGLE_RECAPTCHA_KEY__)) { return true; }
		return false;
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function getVerificationHTML($request, $options=null) : ?string {
		$o_view = new View($request, $request->getViewsDirectoryPath());
		$o_view->setVar('errors', caGetOption('errors', $options, null));
		return $o_view->render("Ban/UserVerification/GoogleRecaptcha_html.php");
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function verify($request, $options=null) : bool {
		try {
			return caVerifyCaptcha($request->getParameter("g-recaptcha-response", pString));
		} catch (CaptchaException $e) {
			throw new UserVerificationException($e->getMessage());
		}
	}
	# ------------------------------------------------------
}
