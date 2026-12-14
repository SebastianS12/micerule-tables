<?php

function sectionTables(){
  global $post;

  ScriptLoader::enqueueShowScripts();
  $locationID = LocationHelper::getIDFromLocationPostID($post->ID);
  return ShowOptionsView::getSectionTablesHtml($locationID);
}

add_shortcode('sectionTables','sectionTables');
