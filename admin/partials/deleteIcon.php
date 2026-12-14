<?php
/*
*	deletes given icon file, if it isn't used by a breed
*
*/

$fileName = basename(wp_unslash($_POST['path'] ?? ""));
if(!BreedIcons::delete($fileName))
	wp_die("The icon could not be deleted. Icons that are used by a breed can't be deleted.", 409);

wp_die();
