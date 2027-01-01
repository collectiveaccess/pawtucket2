<?php
/* ----------------------------------------------------------------------
 * themes/default/views/LoginReg/form_reset_html.php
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
 ?>
<H1><?= _t("Reset Your Password"); ?></H1>
<?php
if($this->getVar("message")){
	print "<div class='alert alert-danger'>".$this->getVar("message")."</div>";
}

$action = $this->getVar("action");
switch($action) {
	case 'send':
?>
		<div class="my-3 fs-4 fw-medium">
			<?= _t("Instructions have been sent to the e-mail address you provided."); ?>
		</div>
		<div class="mb-3 fs-4">
			<?= _t("You should receive the instructions within the hour. If you do not, contact us for assistance at "); ?>
			 <a href="mailto:<?= $this->getVar("email"); ?>"><?= $this->getVar("email"); ?></a>.
		</div>
<?php
		break;
	
	# ---------------------------------------------------------------------------------------------
	case 'reset_success':
?>
		<div class='alert alert-success'><?= _t("Your password has been reset!"); ?></div>
		<div class="my-3 fs-4">
			<?= _t("You may now"); ?> <?= caNavLink($this->request, _t("login"), "", "", "LoginReg", "loginForm"); ?>.
		</div>
<?php
		break;
	
	# ---------------------------------------------------------------------------------------------
	case 'reset_failure':
?>
		<div class="my-3 fs-4">
			<?= _t("Please confirm you have copied the provided link properly.  If you continue to have difficulty, contact us for assistance,"); ?> <a href="mailto:<?= $this->getVar("email"); ?>"><?= $this->getVar("email"); ?></a>.
		</div>
<?php
		break;
	
	# ---------------------------------------------------------------------------------------------	
	case 'reset':
	case 'password_mismatch':
	case 'password_failure':
		$username = $this->getVar("username");
		$token = $this->getVar("token");
		
		if($action === 'password_mismatch') {				
?>
		<h2><?= _t('Passwords did not match. Please try again.'); ?></h2>
<?php
	} elseif($action === 'password_failure') {
?>
		<h2><?= _t('New password is not valid'); ?></h2>
<?php
		print join('; ', $this->getVar('password_errors'));
	}
?>
		<div class="my-3 fs-4"><?= _t("Please enter your new password."); ?></div>
		<form id="ResetForm" action="<?= caNavUrl($this->request, '', 'LoginReg', 'doReset'); ?>" method="post" class="form-horizontal" method="POST">
			<input type="hidden" name="csrfToken" value="<?= caGenerateCSRFToken($this->request); ?>"/>
			<div class="row">
				<div class="col-md-12 col-lg-6">
					<div class="bg-light px-4 pt-4 pb-2 mb-4">
						<div class="row">
							<div class="col mb-4">
								<label for="password" class="form-label"><?= _t("New password"); ?></label>
								<input type="password" name="password" class="form-control" id="password" autocomplete="off" />
							</div>
						</div>
						<div class="row">
							<div class="col mb-4">
								<label for="password" class="form-label"><?= _t("Confirm new password"); ?></label>
								<input type="password" name="password2" class="form-control" id="password_confirm" autocomplete="off" />
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-12 mb-4">
					<button type="submit" class="btn btn-primary"><?= _t("Save"); ?></button>
				</div>
			</div>
			<input type="hidden" name="token" value="<?= $token; ?>">
			<input type="hidden" name="username" value="<?= $username; ?>"/>
			<input type="hidden" name="action" value="reset_save">
		</form>
<?php
		break;
	
	# ---------------------------------------------------------------------------------------------	
	default:
?>
		<div class="my-3 fs-4"><?= _t("To reset your password enter the e-mail address you used to register below. A message will be sent to the address with instructions on how to reset your password."); ?></div>
		<form id="ResetForm" action="<?= caNavUrl($this->request, '', 'LoginReg', 'resetSend'); ?>" method="post" class="form-horizontal">
			<input type="hidden" name="csrfToken" value="<?= caGenerateCSRFToken($this->request); ?>"/>
			<div class="row">
				<div class="col-md-12 col-lg-6">			
					<div class="bg-light px-4 pt-4 pb-2 mb-4">
						<div class="row">
							<div class="col mb-4">
								<label for="reset_email" class="form-label"><?= _t("E-mail"); ?></label>
								<input type="test" name="reset_email" class="form-control" id="reset_email" autocomplete="off" />
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col mb-4">
					<button type="submit" class="btn btn-primary"><?= _t("Send"); ?></button>
				</div>
			</div>
		</form>
<?php				
		break;
	# ---------------------------------------------------------------------------------------------
}
