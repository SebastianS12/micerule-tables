<?php

/*
* bulk icon upload  
*
*/

$failed = array();
foreach ($_FILES as $file) { //go through selected files
  if (BreedIcons::upload($file) === null) $failed[] = sanitize_file_name(wp_unslash($file["name"]));
}

if (count($failed) > 0)
  wp_die(esc_html("These icons could not be uploaded: ".implode(", ", $failed).". Only svg and png files are allowed."), 400);

wp_die();
