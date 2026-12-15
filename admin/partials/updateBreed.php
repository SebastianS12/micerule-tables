<?php

/*
* updates breed and path option 
*
*/

global $wpdb;
global $post;

$id = $_POST['id'];
$name = $_POST['name'];
$colour = $_POST['colour'];
$iconURL = $_POST['iconURL'] ?? null;
$cssClass = "";
$section = $_POST['section'];
//css_Class based on upload path
if (!isset($iconURL)) {
  $iconURL = BreedIcons::upload($_FILES["file"] ?? array());
  if ($iconURL === null)
    wp_die("The icon could not be uploaded. Only svg and png files are allowed.", 400);
}
$cssClass = basename($iconURL,".".pathinfo($iconURL)['extension']);

$table_name = $wpdb->prefix . "micerule_breeds";
$data = array(
  "name" => $name,
  "colour" => $colour,
  "css_class" => $cssClass,
  "section" => $section,
  "icon_url" => $iconURL,
);
$where = array(
  "id" => $id,
);
$wpdb->update($table_name, $data, $where);

wp_die();
