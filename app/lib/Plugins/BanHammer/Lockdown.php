<?php
/* ----------------------------------------------------------------------
 * app/lib/Plugins/Lockdown.php : 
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
require_once(__CA_LIB_DIR__."/Plugins/BanHammer/BaseBanHammerPlugin.php");

class WLPlugBanHammerLockdown Extends BaseBanHammerPlugin  {
	# ------------------------------------------------------
	/**
	 *
	 */
	static $priority = 1;
	
	/**
	 *
	 */
	static $lockdown = false;
	
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function evaluate($request, $options=null) {
		self::init($request, $options);
		$config = self::$config->get('plugins.Lockdown');
		if(!($config['enabled'] ?? false)) { return 0; }
		if ((($frequency_threshold = (float)($config['frequency_threshold'] ?? 0)) < 0.1) || ($frequency_threshold > 999)) {
			$frequency_threshold = 5;
		}
		
		
		if (!($ip = RequestHTTP::ip())) { return 0; }
		
		$total_request_count = ExternalCache::fetch('_total_', 'BanHammer_RequestCounts');
		if(!is_array($total_request_count)) {
			$total_request_count = ['s' => time(), 'c' => 1];
		} elseif ((time() - $total_request_count['s']) <= 60){
			$total_request_count['c']++;
		}
		
		$interval = time() - $total_request_count['s'];
		$tr = $total_request_count['c'];
		if($interval >= 2) {
			if((($r = ($tr / $interval)) > $frequency_threshold)) {
				//error_log("LOCKDOWN: $r request/sec");
				self::$lockdown = true;
			}
		}
		if($interval >= 60) {
			$total_request_count = ['s' => time(), 'c' => 1];
		}
		
		ExternalCache::save('_total_', $total_request_count, 'BanHammer_RequestCounts');
		
		return 0;
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function shouldBanIP() {
		return true;
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function lockdown() {
		return self::$lockdown;
	}
	# -
	# ------------------------------------------------------
	/**
	 *
	 */
	static public function banTTL() {
		$config = self::$config ? self::$config->get('plugins.Lockdown') : [];
		return self::getTTLFromConfig($config);
	}
	# ------------------------------------------------------
}
