<?php

/**
 * Search box that hides all rows of a table that don't match: [table_search table="list-of-members"]
 * table: class of the table, label: for screen readers, placeholder and empty: text if nothing is found are optional
 *
 * Icons: Lucide (lucide.dev, ISC License), search and x
 */
function tableSearch($atts)
{
  $atts = shortcode_atts(array(
    'table' => '',
    'label' => 'Search',
    'placeholder' => 'Search',
    'empty' => 'Nothing found.',
  ), $atts, 'table_search');
  if($atts['table'] === '') return "";

  wp_enqueue_script('micerule-table-search');
  wp_enqueue_style('micerule-table-search');

  $icon = "<svg class='%s' xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true' focusable='false'>%s</svg>";

  //hidden: the script shows it, without script it wouldn't work
  $html = "<div class='table-search' data-table='".esc_attr($atts['table'])."' hidden>";
  $html .= "<div class='table-search-box'>";
  $html .= sprintf($icon, "table-search-icon", "<path d='m21 21-4.34-4.34'/><circle cx='11' cy='11' r='8'/>");
  $html .= "<input type='search' class='table-search-input' aria-label='".esc_attr($atts['label'])."' placeholder='".esc_attr($atts['placeholder'])."' autocomplete='off' autocapitalize='none' spellcheck='false' enterkeyhint='search'>";
  $html .= "<button type='button' class='table-search-clear' aria-label='Clear search' hidden>".sprintf($icon, "", "<path d='M18 6 6 18'/><path d='m6 6 12 12'/>")."</button>";
  $html .= "</div>";
  $html .= "<p class='table-search-empty' hidden>".esc_html($atts['empty'])."</p>";
  $html .= "<p class='table-search-status' role='status'></p>";
  $html .= "</div>";

  return $html;
}

add_shortcode('table_search', 'tableSearch');
