<?php

function classEditLink($atts){
  global $post;
  global $wpdb;

  $locationID = LocationHelper::getIDFromEventPostID($post->ID);
  $classEditLink = EventProperties::getClassEditLink($post->ID);

  $locationSecretaryNameString = "";
  foreach(LocationSecretariesService::getNames($locationID) as $locationSecretaryName){
      $locationSecretaryNameString .= esc_html($locationSecretaryName).", ";
  }

  $html = "";
  if(PermissionHelper::canEditShowClasses($locationID)){
    $html .= "<div id = 'show-sec-message'>";
    $html .= "<p>".$locationSecretaryNameString." you can edit your classes <a href='".$classEditLink."'>here</a>. Only you can see this message</p>";
    $html .= "</div>";
  }

  return $html;
}

add_shortcode('classEditLink','classEditLink');
