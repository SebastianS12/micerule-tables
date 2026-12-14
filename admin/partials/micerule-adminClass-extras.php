<?php

//pagination on top, show results
function event_pagination($output){
  $paginationTag = '<span class="em-pagination"';
  $parts = explode($paginationTag, $output);
  //short lists have no pagination
  if(count($parts) < 2) return $output;

  return "<span class = 'em-paginationTop'>".$paginationTag.$parts[1]."</span>".$output;
}
add_filter('em_events_output','event_pagination');

//html callback for Season Results Menu
function mr_tables_menu_html($post){
  require_once plugin_dir_path(__FILE__) . 'templates/micerule-tables-menu-1-display.php';
}

//html callbck for Seson Results Icon Submenu
function mr_tables_sub_menu_icons_html(){
  require_once plugin_dir_path(__FILE__) . 'templates/micerule-tables-sub-menu-1-display.php';
}

//html callbck for Seson Results Colour Table Submenu
function mr_tables_sub_menu_cTable_html(){
  require_once plugin_dir_path(__FILE__) . 'templates/micerule-tables-sub-menu-cTable-display.php';
}


//html callback for Meta Box (Events Manager)
function micerule_meta_box_html_callback( $post ) {
  require_once plugin_dir_path( __FILE__ ) . 'templates/micerule-tables-post-meta-1-display.php';
}

//html callback for deadline select meta box
function micerule_deadline_meta_box_html_callback(){
  require_once plugin_dir_path( __FILE__ ) . 'templates/micerule-tables-event-deadline-select.php';
}


//html callback for cup show meta box
function micerule_cup_show_meta_box_html_callback($post){
  echo CupShowsView::getMetaBoxHtml((int) $post->ID);
}

//html callback for Meta Box Event Breeds
function micerule_event_breed_meta_box_html_callback(){
  require_once plugin_dir_path( __FILE__ ) . 'templates/micerule-tables-event-breeds-display.php';
}

//remove admin footer
function remove_footer_admin ()
{
  echo '<span ></span>';
}
add_filter('admin_footer_text', 'remove_footer_admin');

function my_footer_shh() {
  remove_filter( 'update_footer', 'core_update_footer' );
}

add_action( 'admin_menu', 'my_footer_shh' );

//add Shortcodes
require_once plugin_dir_path( __FILE__ ) . 'seasonResults-Shortcode.php';
require_once plugin_dir_path( __FILE__ ) . 'currentResult-Shortcode.php';
require_once plugin_dir_path( __FILE__ ) . 'micerule-eventTables-shortcode.php';
require_once plugin_dir_path( __FILE__ ) . 'micerule-judges-Shortcode.php';
require_once plugin_dir_path( __FILE__ ) . 'leaderboard-Shortcode.php';
require_once plugin_dir_path( __FILE__ ) . 'svg-Shortcode.php';
require_once plugin_dir_path(__FILE__).'sectionTables-Shortcode.php';
