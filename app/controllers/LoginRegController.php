<?php
/* ----------------------------------------------------------------------
 * controllers/LoginRegController.php
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2013-2026 Whirl-i-Gig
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
require_once(__CA_LIB_DIR__."/ApplicationError.php");
require_once(__CA_APP_DIR__.'/helpers/accessHelpers.php');
require_once(__CA_LIB_DIR__.'/pawtucket/BasePawtucketController.php');

class LoginRegController extends BasePawtucketController {
	# -------------------------------------------------------
	/**
	 *
	 */
	public function __construct(&$request, &$response, $view_paths=null) {
		parent::__construct($request, $response, $view_paths);

		if ($request->getAppConfig()->get(['dontAllowRegistrationAndLogin', 'dont_allow_registration_and_login'])) {
			throw new ApplicationException('Login/registration not allowed');
		}
		
		if (AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_USE_ADAPTER_LOGIN_FORM__)) {
		    $auth_success = $request->doAuthentication(array('dont_redirect' => true, 'noPublicUsers' => false, 'allow_external_auth' => ($request->getController() == 'LoginReg')));
		}
		
		caSetPageCSSClasses(array("loginreg"));
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	function loginForm() {
		if(!$this->_loginIsEnabled()) { return; }
		if (AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_USE_ADAPTER_LOGIN_FORM__)) {
			if($this->request->isLoggedIn()) {
				$this->notification->addNotification(_t("You have been logged in"), __NOTIFICATION_TYPE_INFO__);
			}
			$this->redirect(caNavUrl($this->request, '', 'Front', 'Index'));
			return;
		}
		MetaTagManager::setWindowTitle($this->request->config->get("app_display_name").$this->request->config->get("page_title_delimiter")._t("Login"));
		$this->render("LoginReg/form_login_html.php");
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	public function registerForm($t_user = "") {
		if(!$this->_registrationIsEnabled()) { return; }
		MetaTagManager::setWindowTitle($this->request->config->get("app_display_name").$this->request->config->get("page_title_delimiter")._t("Register"));
		if(!is_object($t_user)){
			$t_user = new ca_users();
		}
		$this->view->setVar("t_user", $t_user);

		$profile_prefs = $t_user->getValidPreferences('profile');
		if (is_array($profile_prefs) && sizeof($profile_prefs)) {
			$elements = [];
			foreach($profile_prefs as $pref) {
				$pref_info = $t_user->getPreferenceInfo($pref);
				$elements[$pref] = array('element' => $t_user->preferenceHtmlFormElement($pref), 'formatted_element' => $t_user->preferenceHtmlFormElement($pref, "<div><b>".$pref_info['label']."</b><br/>^ELEMENT</div>"), 'bs_formatted_element' => $t_user->preferenceHtmlFormElement($pref, "<label for='pref_{$pref}' class='col-sm-4 control-label'>".$pref_info['label']."</label><div class='col-sm-7'>^ELEMENT</div><!-- end col-sm-7 -->\n", array("classname" => "form-control")), 'info' => $pref_info, 'label' => $pref_info['label']);
			}

			$this->view->setVar("profile_settings", $elements);
		}

		$this->render("LoginReg/form_register_html.php");
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	function profileForm(?ca_users $t_user=null) {
		if(!$this->_loginIsEnabled()) { return; }
		if(!$this->request->isLoggedIn()){
			$this->notification->addNotification(_t("User is not logged in"), __NOTIFICATION_TYPE_ERROR__);
			$this->redirect(caNavUrl($this->request, '', 'Front', 'Index'));
			return;
		}
		MetaTagManager::setWindowTitle(_t("User Profile"));
		if(!is_object($t_user)){
			$t_user = $this->request->user;
		}
		if((int)$t_user->get('userclass') !== 1) { 
			$this->notification->addNotification(_t("User cannot set profile"), __NOTIFICATION_TYPE_ERROR__);
			$this->redirect(caNavUrl($this->request, '', 'Front', 'Index'));
			return;
		}
		$this->view->setVar("t_user", $t_user);
	
		$profile_prefs = $t_user->getValidPreferences('profile');
		if (is_array($profile_prefs) && sizeof($profile_prefs)) {
			$elements = [];
			foreach($profile_prefs as $pref) {
				$pref_info = $t_user->getPreferenceInfo($pref);
				$elements[$pref] = array('element' => $t_user->preferenceHtmlFormElement($pref), 'formatted_element' => $t_user->preferenceHtmlFormElement($pref, "<div><b>".$pref_info['label']."</b><br/>^ELEMENT</div>"), 'bs_formatted_element' => $t_user->preferenceHtmlFormElement($pref, "<label for='".$pref."' class='col-sm-4 control-label'>".$pref_info['label']."</label><div class='col-sm-7'>^ELEMENT</div><!-- end col-sm-7 -->\n", array("classname" => "form-control")), 'info' => $pref_info, 'label' => $pref_info['label']);
			}

			$this->view->setVar("profile_settings", $elements);
		}

		$this->render("LoginReg/form_profile_html.php");
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	public function profileSave() {
		if(!$this->_loginIsEnabled()) { return; }
		if (caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			if(!$this->request->isLoggedIn()){
				$this->notification->addNotification(_t("User is not logged in"), __NOTIFICATION_TYPE_ERROR__);
				$this->redirect(caNavUrl($this->request, '', 'Front', 'Index'));
				return;
			}
			MetaTagManager::setWindowTitle(_t("User Profile"));
			$t_user = $this->request->user;
			
			if((int)$t_user->get('userclass') === 1) { 
				$t_user->purify(true);
		
				$email = html_entity_decode(strip_tags($this->request->getParameter("email", pString)));
				$fname = strip_tags($this->request->getParameter("fname", pString));
				$lname = strip_tags($this->request->getParameter("lname", pString));
				$password = html_entity_decode(strip_tags($this->request->getParameter("password", pString)));
				$password2 = html_entity_decode(strip_tags($this->request->getParameter("password2", pString)));
	  
				$security = strip_tags($this->request->getParameter("security", pString));
				$group_code = strip_tags($this->request->getParameter("group_code", pString));
	
				$errors = [];
	
				if (!caCheckEmailAddress($email)) {
					$errors["email"] = _t("E-mail address is not valid.");
				} else {
					# --- if the username is changing, make sure there isn't an account uwith the same user name already
					if($email != $t_user->get("user_name")){
						# --- does user login record for this email already exist?
						if ($t_user_check = ca_users::find(['email' => $email], ['returnAs' => 'firstModelInstance'])) {
							$errors["email"] = _t("A user has already registered with this email address");
						}
					}
					if(!$errors["email"]) {
						if($t_user->get('userclass') == 1) { 
							$t_user->set("user_name", $email); 	// only set for public users
							$t_user->set("email", $email);
						} else {
							$errors["email"] = _t("Cannot set email address");
						}
					}
				}
				if(!$fname) {
					$errors["fname"] = _t("Please enter your first name");
				} else {
					$t_user->set("fname", $fname);
				}
				if (!$lname) {
					$errors["lname"] = _t("Please enter your last name");
				} else {
					$t_user->set("lname", $lname);
				}
				if ($password) {
					if($password != $password2){
						$errors["password"] = _t("Passwords do not match");
					} elseif (!ca_users::applyPasswordPolicy($password)) {
						$errors["password"] = _t("Password must %1", ca_users::getPasswordPolicyAsText());
					} elseif (!ca_users::checkPasswordComplexity($password)) {
						$errors["password"] = _t("Password is too easy to guess and was not set");
					}
					if(!$errors["password"]){
						$t_user->set("password", $password);
					}
				}
				
				$t_group_to_join = null;
				if (strlen($group_code) && !($t_group_to_join = $this->_validateGroup($group_code))){
					$errors["group_code"] = _t("Group code %1 is not valid", $group_code);
				}
				
				// Check user profile responses
				$profile_prefs = $t_user->getValidPreferences('profile');
				if (is_array($profile_prefs) && sizeof($profile_prefs)) {
					foreach($profile_prefs as $pref) {
						$pref_value = $this->request->getParameter('pref_'.$pref, pString);
						if (!$t_user->isValidPreferenceValue($pref, $pref_value)) {
							$errors[$pref] = join("; ", $t_user->getErrors());
	
							$t_user->clearErrors();
						}else{
							$t_user->setPreference($pref, $this->request->getParameter('pref_'.$pref, pString));
						}
					}
				}		
		
				if(sizeof($errors) == 0){
					# --- there are no errors so update new user record
					$t_user->update();
					if($t_user->numErrors()) {
						$errors["general"] = join("; ", $t_user->getErrors());
					} else {
						#success
						
						# User has provided a group code
						if ($t_group_to_join && ($group_id = $t_group_to_join->getPrimaryKey())) {
							if(!$t_user->inGroup($group_id)){
								$t_user->addToGroups($group_id);
								$group_message = _t("You were added to group <em>%1</em>", $t_group_to_join->get('name'));
							}else{
								$group_message = _t("You are already a member of group <em>%1</em>", $t_group_to_join->get('name'));
							}
						}
	
						$this->notification->addNotification(_t("Updated profile").($group_message ? "<br/>{$group_message}" : ""), __NOTIFICATION_TYPE_INFO__);
						// If we are editing the user record of the currently logged in user
						// we have a problem: the request object flushes out changes to its own user object
						// for the logged-in user at the end of the request overwriting any changes we've made.
						//
						// To avoid this we check here to see if we're editing the currently logged-in
						// user and reload the request's copy if needed.
						$this->request->user->load($t_user->getPrimaryKey());
					}
				}
			} else {
				$errors["general"] = _t('Cannot change profile');
			}
			if(sizeof($errors)){
				$this->notification->addNotification(_t("There were errors, your profile could not be updated"), __NOTIFICATION_TYPE_ERROR__);
				$this->view->setVar("errors", $errors);
			}
		}
		$this->profileForm();
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	public function login() {
		if(!$this->_loginIsEnabled()) { return; }
		$group_id = Session::getVar("join_user_group_id");
		if (!$this->request->doAuthentication(array('dont_redirect' => true, 'user_name' => html_entity_decode($this->request->getParameter('username', pString)), 'password' => html_entity_decode($this->request->getParameter('password', pString))))) {
			$this->view->setVar("message", _t("Login failed"));
			$this->loginForm();
		} else {
			# --- user is joining a user group from a supplied link
			if($group_id && $this->_validateGroup($group_id)){
				if(!$this->request->user->inGroup($group_id)){
					$this->request->user->addToGroups($group_id);
					$group_message = _t(" and added to the group");
				}
				Session::setVar('join_user_group_id', '');
			}
			if($this->request->isAjax()){
				$this->view->setVar("message", _t("You are now logged in"));
				$this->render("Form/reload_html.php");
			}else{
				$controller = $module_path = '';
				if ($default_action = $this->request->config->get('default_action')) {
					$tmp = explode('/', $default_action);
					$action = array_pop($tmp);
					if (sizeof($tmp)) { $controller = array_pop($tmp); }
					if (sizeof($tmp)) { $module_path = join('/', $tmp); }
				} else {
					$controller = 'Front';
					$action = 'Index';
				}
				$url = caNavUrl($this->request, $module_path, $controller, $action);
				$this->notification->addNotification(_t("You have been logged in").($group_message ? "<br/>{$group_message}" : ""), __NOTIFICATION_TYPE_INFO__);
				
				ca_ip_whitelist::whitelist($this->request, 24*60*60, 'Login');
				
				$this->response->setRedirect($url);
			}
		}
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function logout() {
		if(!$this->_loginIsEnabled()) { return; }
		if ($default_action = $this->request->config->get('default_action')) {
			$tmp = explode('/', $default_action);
			$action = array_pop($tmp);
			if (sizeof($tmp)) { $controller = array_pop($tmp); }
			if (sizeof($tmp)) { $module_path = join('/', $tmp); }
		} else {
			$controller = 'Front';
			$action = 'Index';
		}
		$url = caNavUrl($this->request, $module_path, $controller, $action);

		$this->request->deauthenticate();
		$this->notification->addNotification(_t("You have been logged out"), __NOTIFICATION_TYPE_INFO__);
		$this->response->setRedirect($url);

		$this->loginForm();
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function register() {
		if(!$this->_registrationIsEnabled()) { return; }
		if (!caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$this->registerForm();
			return;
		}
		MetaTagManager::setWindowTitle($this->request->config->get("app_display_name").$this->request->config->get("page_title_delimiter")._t("Register"));
		# logout user in case is already logged in
		$this->request->deauthenticate();

		$t_user = new ca_users();
		$t_user->purify(true);

		# --- process incoming registration attempt
		$email = html_entity_decode(strip_tags($this->request->getParameter("email", pString)));
		$fname = strip_tags($this->request->getParameter("fname", pString));
		$lname = strip_tags($this->request->getParameter("lname", pString));
		$password = html_entity_decode(strip_tags($this->request->getParameter("password", pString)));
		$password2 = html_entity_decode(strip_tags($this->request->getParameter("password2", pString)));
		$security = strip_tags($this->request->getParameter("security", pString));
		$captcha = strip_tags($this->request->getParameter("g-recaptcha-response", pString));
		$group_code = strip_tags($this->request->getParameter("group_code", pString));

		$errors = [];

		if (!caCheckEmailAddress($email)) {
			$errors["email"] = _t("E-mail address is not valid.");
		}else{
			$t_user->set("email", $email);
		}
		if (!$fname) {
			$errors["fname"] = _t("Please enter your first name");
		}else{
			$t_user->set("fname", $fname);
		}
		if (!$lname) {
			$errors["lname"] = _t("Please enter your last name");
		}else{
			$t_user->set("lname", $lname);
		}
		if ((!$password) || (!$password2)) {
			$errors["password"] = _t("Please enter and re-type your password.");
		}else{
			if($password != $password2){
				$errors["password"] = _t("Passwords do not match");
			}
			if(strlen($password) < 4){
				$errors["password"] = _t("Password must be at least 4 characters long");
			}
			if(!$errors["password"]){
				$t_user->set("password", $password);
			}
		}
		$co_security = $this->request->config->get('registration_security');
		if($co_security == 'captcha'){
			if(!(defined("__CA_GOOGLE_RECAPTCHA_SECRET_KEY__") && __CA_GOOGLE_RECAPTCHA_SECRET_KEY__) || !(defined("__CA_GOOGLE_RECAPTCHA_KEY__") && __CA_GOOGLE_RECAPTCHA_KEY__)){
				//Then the captcha will not work and should not be implemenented.
				$co_security = 'equation_sum';
			}
		}
		if($co_security == 'captcha'){
			if(!$captcha){
					$errors["recaptcha"] = _t("Please complete the captcha");
			} else {
				$request = curl_init();
				curl_setopt($request, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify');
				curl_setopt($request, CURLOPT_HEADER, 0);
				curl_setopt($request, CURLOPT_RETURNTRANSFER, 1);
				curl_setopt($request, CURLOPT_POST, 1);
				$request_params = ['secret'=>__CA_GOOGLE_RECAPTCHA_SECRET_KEY__, 'response'=>$captcha];
				curl_setopt($request, CURLOPT_POSTFIELDS, $request_params);
				$captcha_resp = curl_exec($request);
				$captcha_json = json_decode($captcha_resp, true);
				if(!$captcha_json['success']){
						$errors["recaptcha"] = _t("Your Captcha was rejected, please try again");
				}
			}
		} else {
			if ((!$security)) {
				$errors["security"] = _t("Please answer the security question.");
			}else{
				if($security != $_REQUEST["sum"]){
					$errors["security"] = _t("Your answer was incorrect, please try again");
				}
			}
		}
		
		// check that group code exists if specified
		$t_group_to_join = null;
		if (strlen($group_code) && !($t_group_to_join = $this->_validateGroup($group_code))) {
			$errors["group_code"] = _t("Group code %1 is not valid", $group_code);
		}
		
		// Check user profile responses
		$profile_prefs = $t_user->getValidPreferences('profile');
		if (is_array($profile_prefs) && sizeof($profile_prefs)) {
			foreach($profile_prefs as $pref) {
				$pref_value = $this->request->getParameter('pref_'.$pref, pString);
				if (!$t_user->isValidPreferenceValue($pref, $pref_value)) {
					$errors[$pref] = join("; ", $t_user->getErrors());

					$t_user->clearErrors();
				}
			}
		}

		# --- does user login record for this address already exist?
		if ($t_user = ca_users::find(['email' => $email], ['returnAs' => 'firstModelInstance'])) { 
			$errors["email"] = _t("A user has already registered with this email address");
		} else {
			$t_user = new ca_users();
		}
		if (!sizeof($errors)) {
			$t_user->set("user_name", $email);
			if ($t_user->numErrors() > 0) {
				$errors[$f] = join("; ", $t_user->getErrors());
			}
		}
		if (!sizeof($errors)) {
			$t_user->set("active", $this->request->config->get('dont_approve_logins_on_registration') ? 0 : 1);
			$t_user->set("entity_id", null);
			$t_user->set("userclass", 1);		// 1=public-only
	
			# loop through fields
			foreach(['fname', 'lname', 'email', 'password'] as $f) {
				if(!($errors[$f] ?? null)) { 
					$t_user->set($f, $_REQUEST[$f] ?? null); # set field values
					if ($t_user->numErrors() > 0) {
						$errors[$f] = join("; ", $t_user->getErrors());
					}
				}
			}
		}
		if (!sizeof($errors)) {
			$t_user->set("registered_on", _t('now'));
	
			// Save user profile responses
			if (is_array($profile_prefs) && sizeof($profile_prefs)) {
				foreach($profile_prefs as $pref) {
					$t_user->setPreference($pref, $this->request->getParameter('pref_'.$pref, pString));
				}
			}
		}
		if(sizeof($errors) == 0){
			# --- there are no errors so make new user record
			$t_user->insert();
			$pn_user_id = $t_user->get("user_id");
			if($t_user->numErrors()) {
				$errors["register"] = join("; ", $t_user->getErrors());
			}else{
				# --- add default roles
				if (($default_roles = $this->request->config->getList('registration_default_roles')) && sizeof($default_roles)) {
					$t_user->addRoles($default_roles);
				}
				# --- user is joining a user group from a supplied link
				if(Session::getVar("join_user_group_id") && $this->_validateGroup(Session::getVar("join_user_group_id"))) {
					if(!$t_user->inGroup(Session::getVar("join_user_group_id"))){
						$t_user->addToGroups(Session::getVar("join_user_group_id"));
						Session::setVar('join_user_group_id', '');
						$group_message = _t(" You were added to the group");
					}else{
						Session::setVar('join_user_group_id', '');
						$group_message = _t(" You are already a member of the group");
					}
				}
				
				# User has provided a group code
				if ($t_group_to_join && ($group_id = $t_group_to_join->getPrimaryKey())) {
					if(!$t_user->inGroup($group_id)){
						$t_user->addToGroups($group_id);
						$group_message = _t("You were added to group <em>%1</em>", $t_group_to_join->get('name'));
					}else{
						$group_message = _t("You are already a member of group <em>%1</em>", $t_group_to_join->get('name'));
					}
				}

				# --- send email confirmation
				$o_view = new View($this->request, array($this->request->getViewsDirectoryPath()));
				$o_view->setVar("t_user", $t_user);
				
				# -- generate email subject line from template
				$subject_line = $o_view->render("mailTemplates/reg_conf_subject.tpl");

				# -- generate mail text from template - get both the text and the html versions
				$mail_message_text = $o_view->render("mailTemplates/reg_conf.tpl");
				$mail_message_html = $o_view->render("mailTemplates/reg_conf_html.tpl");
				caSendmail($t_user->get('email'), $this->request->config->get("ca_admin_email"), $subject_line, $mail_message_text, $mail_message_html);

				if($this->request->config->get("email_notification_for_new_registrations")){
					# --- send email to admin
					$o_view = new View($this->request, array($this->request->getViewsDirectoryPath()));

					$o_view->setVar("t_user", $t_user);
					# -- generate email subject line from template
					$subject_line = $o_view->render("mailTemplates/reg_admin_notification_subject.tpl");

					# -- generate mail text from template - get both the text and the html versions
					$mail_message_text = $o_view->render("mailTemplates/reg_admin_notification.tpl");
					$mail_message_html = $o_view->render("mailTemplates/reg_admin_notification_html.tpl");
				
					caSendmail($this->request->config->get("ca_admin_email"), $this->request->config->get("ca_admin_email"), $subject_line, $mail_message_text, $mail_message_html);
				}

				$action = $controller = $module_path = '';
				if ($default_action = $this->request->config->get('default_action')) {
					$tmp = explode('/', $default_action);
					$action = array_pop($tmp);
					if (sizeof($tmp)) { $controller = array_pop($tmp); }
					if (sizeof($tmp)) { $module_path = join('/', $tmp); }
				} else {
					$controller = 'Front';
					$action = 'Index';
				}
				$url = caNavUrl($this->request, $module_path, $controller, $action);
				if($t_user->get("active")){
					# log in the new user
					$this->request->doAuthentication(array('dont_redirect' => true, 'user_name' => $email, 'password' => $password));

					if($this->request->isLoggedIn()){
						if($this->request->isAjax()){
							$this->view->setVar("message", _t('Thank you for registering!  You are now logged in.').$group_message);
							$this->render("Form/reload_html.php");
							return;
						}else{
							$this->notification->addNotification(_t('Thank you for registering!  You are now logged in.').$group_message, __NOTIFICATION_TYPE_INFO__);
							$this->response->setRedirect($url);
						}
					}else{
						$errors["register"] = _t("Login failed.");
					}
				}else{
					# --- registration needs approval
					if($this->request->isAjax()){
						$this->view->setVar("message", _t('Thank you for registering!  Your account will be activated after review.').$group_message);
						$this->render("Form/reload_html.php");
						return;
					}else{
						$this->notification->addNotification(_t('Thank you for registering!  Your account will be activated after review.').$group_message, __NOTIFICATION_TYPE_INFO__);
						$this->response->setRedirect($url);
					}
				}
			}
		}

		if(sizeof($errors) > 0) {
			$this->view->setVar('errors', $errors);
			$this->registerForm($t_user);
		}
	}
	# ------------------------------------------------------
	/**
	 *
	 */
	public function resetForm() {
		if(!$this->_loginIsEnabled()) { return; }
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->loginForm(); return; }
		
		MetaTagManager::setWindowTitle($this->request->config->get("app_display_name").$this->request->config->get("page_title_delimiter")._t("Reset Password"));
		$this->render("LoginReg/form_reset_html.php");
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function resetSend() {
		if(!$this->_loginIsEnabled()) { return; }
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->loginForm(); return; }
		if (caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$email = $this->request->getParameter('reset_email', pString);
			
			$t_user = ca_users::find(['email' => $email, 'userclass' => 1, 'active' => 1], ['returnAs' => 'firstModelInstance']);
			sleep(2);
			if($t_user && ($t_user->getPrimaryKey() > 0)) {
				$t_user->requestPasswordReset();
			}
		}
		
		$this->view->setVar('action', 'send');
		$this->view->setVar('email', __CA_ADMIN_EMAIL__);
					
		// render the same static view no matter if something was actually done.
		// otherwise you could figure out which user names exist and which don't
		$this->render('LoginReg/form_reset_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function initReset() {
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->Login(); return; }

		$token = $this->getRequest()->getParameter('token',pString);
		$username = $this->getRequest()->getParameter('username', pString);
		$t_user = new ca_users();

		$render_form = false;
		if($t_user->load($username)) {
			if($t_user->isValidToken($token)) {
				$render_form = true;
			}
		}

		$this->view->setVar('renderForm', $render_form);
		$this->view->setVar('token', $token);
		$this->view->setVar('username', $username);
		
		$this->view->setVar('email', __CA_ADMIN_EMAIL__);
		
		$this->view->setVar('action', 'reset');

		$this->render('LoginReg/form_reset_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function DoReset() {
		if(!$this->_loginIsEnabled()) { return; }
		if(!AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { $this->Login(); return; }
		if (!caValidateCSRFToken($this->request, null, ['notifications' => $this->notification])) {
			$this->loginForm();
			return;
		}
		$token = $this->getRequest()->getParameter('token', pString);
		$username = $this->getRequest()->getParameter('username', pString);
		$t_user = new ca_users();

		$pw = $this->getRequest()->getParameter('password', pString);
		$pw_check = $this->getRequest()->getParameter('password2', pString);
		
		$this->view->setVar('email', __CA_ADMIN_EMAIL__);

		if($t_user = ca_users::find(['email' => $username, 'userclass' => 1, 'active' => 1], ['returnAs' => 'firstModelInstance'])) { // only allow resets for front-end users
			if($t_user->isValidToken($token)) {
				if($pw !== $pw_check) {
					$this->view->setVar('token', $token);
					$this->view->setVar('username', $username);
					
					$this->view->setVar('action', 'password_mismatch');
				} else {
					$password_errors = [];
					if (!ca_users::applyPasswordPolicy($pw)) {
						$password_errors[] = _t("Password must %1", ca_users::getPasswordPolicyAsText());
					}					
					if (!ca_users::checkPasswordComplexity($pw)) {
						$password_errors[] = _t("Password is too easy to guess and was not set");
					}
					if(sizeof($password_errors) > 0) {
						$this->view->setVar('action', 'password_failure');
						$this->view->setVar('password_errors', $password_errors);
					} else {
						$t_user->set('password', $pw);
						$t_user->update();
						$this->notification->addNotification(_t("Password was successfully changed. You can now log in with your new password."), __NOTIFICATION_TYPE_INFO__);
						$this->view->setVar('notifications', $this->notification->getNotifications());
	
						$this->view->setVar('action', 'reset_success');
					}
				}
			} else {
				$this->view->setVar('token', $token);
				$this->view->setVar('username', $username);
				
				$this->view->setVar('action', 'reset_failure');
			}
		} else {
			$this->view->setVar('action', 'reset_failure');
		}
		$this->render('LoginReg/form_reset_html.php');
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	public function joinGroup() {
		if(!$this->_registrationIsEnabled()) { return; }
		$t_user_group = $this->_validateGroup($group_code = $this->request->getParameter("group_code", pString));
	
		if (!$t_user_group) {
			$this->view->setVar("message", _t("Group code %1 is not valid", $group_code));
			$this->notification->addNotification($this->view->getVar('message'), __NOTIFICATION_TYPE_ERROR__);
			$this->response->setRedirect(caNavUrl($this->request, '', 'Front', 'Index'));
			return;
		}
		if($t_user_group){
			$group_id = $t_user_group->getPrimaryKey();
			
			if($this->request->isLoggedIn()){
				if(!$this->request->user->inGroup($group_id)){
					$this->request->user->addToGroups($group_id);
					$group_message = _t("You were added to the group");
				}else{
					$group_message = _t("You are already a member of the group");
				}
				Session::setVar('join_user_group_id', '');
				$this->notification->addNotification($group_message, __NOTIFICATION_TYPE_INFO__);
				if(!$controller = $this->request->getParameter("section", pString)){
					$controller = "Lightbox";
				}
				$this->response->setRedirect(caNavUrl($this->request, "", $controller, "Index"));
				return;
			} else {
				Session::setVar('join_user_group_id', $group_id);
				$this->view->setVar("message", _t("Login/Register to join \"%1\"", $t_user_group->get("name")));
				$this->loginForm();
				return;
			}
		}else{
			$this->view->setVar("message", _t("Invalid user group"));
		}
		$this->notification->addNotification($this->view->getVar('message'), __NOTIFICATION_TYPE_ERROR__);
		$this->response->setRedirect(caNavUrl($this->request, '', 'Front', 'Index'));
		return;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	private function _validateGroup(string $group) {
		$group = preg_replace('![^A-Za-z0-9_]+!u', '', $group);
		if(!strlen($group)) {
			$this->view->setVar("message", _t("Group code is empty"));
			return false;
		}
		$t_user_group = null;
		if(is_numeric($group)) {
			$t_user_group = ca_user_groups::find(['group_id' => (int)$group, 'for_public_use' => 1], ['returnAs' => 'firstModelInstance']);
		} else {
			$t_user_group = ca_user_groups::find(['code' => (string)$group, 'for_public_use' => 1], ['returnAs' => 'firstModelInstance']);
		}
		if (!$t_user_group) {
			$this->view->setVar("message", _t("Group %1 is not valid", $group));
			return false;
		}
		return $t_user_group;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	private function _loginIsEnabled() {
		if (
			(bool)$this->request->config->get('dontAllowRegistrationAndLogin')
			||
			(bool)$this->request->config->get('dont_allow_registration_and_login')
		) {
			$this->notification->addNotification(_t("Login is not enabled"), __NOTIFICATION_TYPE_ERROR__);
			$this->redirect(caNavUrl($this->request, '', 'Front', 'Index'));
			return false;
		}
		return true;
	}
	# -------------------------------------------------------
	/**
	 *
	 */
	private function _registrationIsEnabled() {
		if (
			(bool)$this->request->config->get('dontAllowRegistrationAndLogin')
			||
			(bool)$this->request->config->get('dont_allow_registration_and_login')
			||
			(bool)$this->request->config->get('dontAllowRegistration')
		) {
			$this->notification->addNotification(_t("Login/registration is not enabled"), __NOTIFICATION_TYPE_ERROR__);
			$this->redirect(caNavUrl($this->request, '', 'Front', 'Index'));
			return false;
		}
		return true;
	}
	# -------------------------------------------------------
}
