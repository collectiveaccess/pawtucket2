<?php
/** ---------------------------------------------------------------------
 * app/helpers/lightboxHelpers.php : utility functions lightbox interface
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2024-2026 Whirl-i-Gig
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
 * @package CollectiveAccess
 * @subpackage utils
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License version 3
 *
 * ----------------------------------------------------------------------
 */
 
# ---------------------------------------
/**
 *
 */
function caGetLightboxPreviewImage(int $id, SearchResult $qr_res, ?array $options=null) {
	global $g_request;
	
	$access_values = caGetOption('checkAccess', $options, null);
	$class = caGetOption('class', $options, null);
	
	$table = Datamodel::getTableName($qr_res->get('table_num'));
	
	$o_icons_conf = caGetIconsConfig();
	if(!($default_placeholder = $o_icons_conf->get("placeholder_media_icon"))){
		$default_placeholder = "<div class='display-1 text-center d-flex bg-light ca-placeholder' aria-label='media placeholder image' aria-role='img'><i class='bi bi-card-image align-self-center w-100'></i></div>";
	}
	#if ($table == 'ca_objects') {
		$t_set = $qr_res->getInstance();
		$set_items = caExtractValuesByUserLocale($t_set->getItems(["user_id" => $g_request->user->get("user_id"), "thumbnailVersions" => ["iconlarge", "icon", "small", "large"], "class" => $class,  "limit" => 5])); // "checkAccess" => $access_values,
	
		$images = array_filter(array_map(function($v) {
			return $v['representation_tag_large'];
		}, $set_items), 'strlen');
	
		if(!($thumbnail = array_shift($images))) {
			$typecode = caGetListItemIdno($qr_res->get("type_id"));
			if($type_placeholder = caGetPlaceholder($typecode, "placeholder_media_icon")){
				$thumbnail = $type_placeholder;
			} else {
				$thumbnail = $default_placeholder;
			}
		}
		$rep_detail_link = caNavLink($g_request, $thumbnail, '', '*', '*', 'Detail/'.$id);				
	#} else {
	#	// TODO: get reps for non-objects
	#	$thumbnail = $default_placeholder;
	#	$rep_detail_link = caNavLink($g_request, $thumbnail, '', '*', '*', 'Detail/'.$id);			
	#}
	return $rep_detail_link;
}
# ---------------------------------------
/**
 *
 */
function caGetLightboxesForUser(?int $user_id, ?array $check_access, ?array $options=null) {
	if(!$user_id) { return null; }
	$t_sets = new ca_sets();
	
	$sort = caGetOption('sort', $options, null);
	$sort_direction = caGetOption('sortDirection', $options, 'ASC');
	$access = caGetOption('access', $options, 1);
	$configured_tables = caGetOption('tables', $options, null);
	if(!is_array($configured_tables)) { $configured_tables = ['ca_objects']; }
	
	$sets = $t_sets->getSetsForUser([
		'tables' => $configured_tables, 
		'restrictToTypesByTable' => $options['restrictToTypesByTable'] ?? null,
		"user_id" => $user_id, 
		"checkAccess" => $check_access, 
		"parents_only" => true
	]);

	if(caGetOption('idsOnly', $options, false)) {
		return array_keys($sets);
	}
	
	$lightboxes = caMakeSearchResult('ca_sets', array_keys($sets), ['sort' => 'ca_sets.preferred_labels', 'sortDirection' => 'ASC']);
	return $lightboxes;
}
# ---------------------------------------
/**
 *
 */
function caGetLightboxesForItem(BaseModel $t_subject) {
	$t_set = new ca_sets();
	$sets = $t_set->getSetsForItem($t_subject->tableName(), $t_subject->getPrimaryKey(), []);
	$sets = caExtractValuesByUserLocale($sets);
	return $sets;
}
# ---------------------------------------
/**
 *
 */
function caItemIsInUserLightbox(BaseModel|SearchResult $t_subject, ?int $user_id, ?array $options=null) {
	if(!caDisplayLightbox()) { return false; }
	$t_set = new ca_sets();
	$item_set_ids = $t_set->getSetIDsForItem($t_subject->tableName(), $t_subject->getPrimaryKey(), []);
	
	if($user_id) {
		$user_set_ids = caGetLightboxesForUser($user_id, null, ['idsOnly' => true]);
		if(!is_array($user_set_ids))  { return false; }
		if(sizeof(array_intersect($item_set_ids, $user_set_ids)) > 0) {
			return true;
		}
	}
	$anonymous_sets = Session::getVar('anonymous_sets') ?? [];
	if(is_array($anonymous_sets) && sizeof($anonymous_sets) && sizeof($set_ids = array_intersect($item_set_ids, array_keys($anonymous_sets))) > 0) {
		$set_id = array_shift($set_ids);
		$guid = $anonymous_sets[$set_id] ?? null;
		$d = caGetEffectiveDateForAnonymousAccessToken($guid);
		return !strlen($d) || caDateIsCurrent($d);
	}
	return false;
}
# ---------------------------------------
/**
 *
 */
function caItemAccessIsAnonymous($t_subject, ?array $options=null) {
	return caItemIsInUserLightbox($t_subject, null, $options);	
}
# ---------------------------------------
/**
 *
 */
function caGetEffectiveDateForAnonymousAccessToken(string $guid, ?array $options=null) {
	if(caIsGuid($guid) && ($t_token = ca_sets_x_anonymous_access::findAsInstance(['guid' => $guid]))) {
		return $t_token->get('ca_sets_x_anonymous_access.effective_date');
	}
	return false;
}
# ---------------------------------------
/**
 *
 */
function caAccessToLightboxIsAnonymous($set_id, ?array $options=null) {
	$anonymous_sets = Session::getVar('anonymous_sets') ?? [];
	if(is_array($anonymous_sets) && sizeof($anonymous_sets) && isset($anonymous_sets[$set_id])) {
		return !strlen($anonymous_sets[$set_id]) || caDateIsCurrent($anonymous_sets[$set_id]);
	}
	return false;
}
# ---------------------------------------
/**
 *
 */
function caGetLightboxDisplayName($o_lightbox_config = null){
	if(!$o_lightbox_config){ $o_lightbox_config = caGetLightboxConfig(); }
	$lightbox_displayname_singular = $o_lightbox_config->get(["lightbox_displayname_singular", "lightboxDisplayName"]);
	if(!$lightbox_displayname_singular){
		$lightbox_displayname_singular = _t("lightbox");
	}
	$lightbox_displayname_plural = $o_lightbox_config->get(["lightbox_displayname_plural", "lightboxDisplayNamePlural"]);
	if(!$lightbox_displayname_plural){
		$lightbox_displayname_plural = _t("lightboxes");
	}
	$lightbox_section_heading = $o_lightbox_config->get(["lightbox_section_heading", "lightboxSectionHeading"]);
	if(!$lightbox_section_heading){
		$lightbox_section_heading = _t("my lightboxes");
	}
	return ["singular" => $lightbox_displayname_singular, "plural" => $lightbox_displayname_plural, "section_heading" => $lightbox_section_heading];
}
# ---------------------------------------
/** 
 *
 */
function caDisplayLightbox(mixed $t_item=null) : bool {
	global $g_request;
	$disable_lightbox = $g_request->config->get("disable_lightbox");
	if($g_request->isLoggedIn() && !$disable_lightbox) {
		if($t_item) {
			if(!(caGetLightboxTypeForTable($t_item->tableName(), ['restrictToTypes' => [$t_item->getTypeID()]]))) {
				return false;
			}
		}
		return true;
	}
	if(!$t_item && !$disable_lightbox) { return true; } // anonymous access
	return false;
}
# ---------------------------------------
/** 
 *
 */
function caLightboxTypeListAsHTML(?array $options=null) : ?string {
	global $g_request;
	if(!caDisplayLightbox()) { return null; }
	
	$types = caLightboxGetConfiguredTypes();
	
	$opts = [];
	foreach($types as $type => $tinfo) {
		if($tinfo['table'] === 'ca_sets') { continue; }
		$opts[$tinfo['label_plural']] = $type;
	}
	
	$html = caHTMLSelect('ltype', $opts, ['id' => caGetOption('id', $options, 'ltype'), 'class' => caGetOption('class', $options, null)]);
	
	return $html;
}
# ---------------------------------------
/** 
 *
 */
function caLightboxGetConfiguredTypes() : ?array {
	global $g_request;
	if(!caDisplayLightbox()) { return null; }
	
	$lconfig = caGetLightboxConfig();	
	$loptions = $lconfig->getAssoc('lightbox_options');
	
	$types = [];
	foreach($loptions as $type => $tinfo) {
		if(Datamodel::tableExists($type) && !($tinfo['table'] ?? null)) {
			$tinfo['table'] = $type;
		}
		if(!($tinfo['table'] ?? null)) { continue; }
		if(!($tinfo['name'])) { $tinfo['name'] = Datamodel::getTableProperty($tinfo['table'], 'NAME_PLURAL'); }
		if(!($tinfo['label_singular'])) { $tinfo['label_singular'] = Datamodel::getTableProperty($tinfo['table'], 'NAME_SINGULAR'); }
		if(!($tinfo['label_plural'])) { $tinfo['label_plural'] = Datamodel::getTableProperty($tinfo['table'], 'NAME_PLURAL'); }
		$types[$type] = $tinfo;
	}
	
	return $types;
}
# ---------------------------------------
/** 
 *
 */
function caGetLightboxTypeForTable(string $table, ?array $options=null) : mixed {
	global $g_request;
	if(!caDisplayLightbox()) { return null; }
	
	$return_first = caGetOption('returnFirstMatch', $options, false);
	
	$lconfig = caLightboxGetConfiguredTypes();	
	$restrict_to_types = caMakeTypeIDList($table, caGetOption('restrictToTypes', $options, []), ['dontIncludeSubtypesInTypeRestriction' => true]);
	if($restrict_to_types && !is_array($restrict_to_types)) { $restrict_to_types = [$restrict_to_types]; }
	$potential_matches = [];
	foreach($lconfig as $type => $tinfo) {
		if($tinfo['table'] === $table) {
			$trestrict_to_types = caMakeTypeIDList($table, caGetOption('restrict_to_types', $tinfo, []), ['dontIncludeSubtypesInTypeRestriction' => true]);
			if(is_array($trestrict_to_types) && sizeof($trestrict_to_types) && is_array($restrict_to_types) && sizeof($restrict_to_types)) {
				$t = array_intersect($restrict_to_types, $trestrict_to_types);
				if(sizeof($t) === sizeof($restrict_to_types)) { 
					return $return_first ? $type : [$type];
				} elseif(sizeof($t) > 0) {
					$potential_matches[] = $type;
				}
				continue;
			}
			return $return_first ? $type : [$type];
		}
	}
	if(sizeof($potential_matches)) {
		return $return_first ? array_shift($potential_matches) : array_unique($potential_matches);
	}
	return null;
}
# ---------------------------------------
/**
 *
 */
function caIsValidLightboxType(?string $ltype=null, ?array $options=null) : ?array {
	global $g_request;
	//print "[1]ltype=$ltype";
	//print_R($_REQUEST);
	if(is_null($ltype)) { $ltype = $g_request->getParameter('ltype', pString); }
	//print "[2]ltype=$ltype";
	$lconfig = caLightboxGetConfiguredTypes();	
	if(!$ltype && caGetOption('useFirstAvailableType', $options, true)) { 
		$ltype = array_key_first($lconfig);
	}
	if(!$ltype && caGetOption('throw', $options, true)) { throw new ApplicationException(_t('No lightbox types are configured')); }

	return isset($lconfig[$ltype]) ? ['type' => $ltype, 'typeinfo' => $lconfig[$ltype], 'table' => $lconfig[$ltype]['table'], 'restrictToTypes' => $lconfig[$ltype]['restrict_to_types'] ?? null] : null;
}
# -------------------------------------------------------
/**
 *
 */
function caAutoHideAlert(string $id, ?int $timeout=3000, ?array $options=null) : string {
	$js = "
		setTimeout(() => {
			const e = document.getElementById('{$id}');
			if (e) {
				const a = window.bootstrap.Alert.getOrCreateInstance(e);
				a.close();
			}
		}, {$timeout});\n";
	if(caGetOption('wrap', $options, false)) { $js = "<script>{$js}</script>"; }
	return $js;
}
# -------------------------------------------------------
