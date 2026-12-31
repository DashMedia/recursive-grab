<?php
/**
 * @name recursiveGrab
 * @description Get TV values recursively with an optional fallback document/tv combination
 *
 * USAGE
 *
 *  [[recursiveGrab? &id=`[[+id]]` &tv=`myTv` &fallbackId=`[[++site_start]]` &fallbackTv=`fallbackTv`]]
 *
 *
 * Copyright 2015 by Jason Carney <jason@dashmedia.com.au>
 *
 *
 * Variables
 * ---------
 * @var $modx modX
 * @var $scriptProperties array
 *
 * @package recursiveGrab
 */
// Set recursivegrab.core_path to run the code from somewhere else, for example while developing
$core_path = $modx->getOption('recursivegrab.core_path', null, MODX_CORE_PATH.'components/recursivegrab/');
if(!class_exists('RecursiveGrab', false)){
	require_once $core_path.'/lib/RecursiveGrab.php';
}

$tvName = $modx->getOption('tv',$scriptProperties,null);

if(!is_null($tvName)){
	$rGrab = new RecursiveGrab($modx, $scriptProperties);
	return $rGrab->get($tvName);
} else {
	return "";
}