<?php

/**
 * Name of the member who currently holds an office, see the Office enum for the names:
 * [officer secretary], [officer cup_secretary], ...
 *
 * Works in pages and in all emails, OfficesController::insertOfficerNames replaces it before they are sent.
 */
function officerName($atts)
{
  $office = Office::tryFrom(is_array($atts) ? ($atts[0] ?? "") : "");
  if($office === null) return "";

  return esc_html(implode(", ", OfficesService::getHolderNames($office)));
}

add_shortcode('officer', 'officerName');
