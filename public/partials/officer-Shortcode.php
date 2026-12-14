<?php

/**
 * Name and contact details of the member who currently holds an office, see the Office enum for the names:
 * [officer secretary], [officer cup_secretary], ...
 * [officer president with_title] puts the title of the profile in front of the name, "Mr Mike Davis"
 * [officer_email president], [officer_phone president] show the contact details of the profile
 *
 * [officer ...] also works in all emails, OfficesController::insertOfficerNames replaces it before they are sent.
 */
function officerName($atts)
{
  $atts = is_array($atts) ? $atts : array();
  return getOfficerHtml($atts, fn($office) => OfficesService::getHolderNames($office, in_array("with_title", $atts, true)));
}

function officerEmail($atts)
{
  return getOfficerHtml($atts, fn($office) => OfficesService::getHolderEmails($office));
}

function officerPhone($atts)
{
  return getOfficerHtml($atts, fn($office) => OfficesService::getHolderPhones($office), fn($phone) => PhoneNumberService::getHtml($phone));
}

//Vacant and unknown offices show nothing
function getOfficerHtml($atts, callable $getDetails, ?callable $escape = null): string
{
  $office = Office::tryFrom(is_array($atts) ? ($atts[0] ?? "") : "");
  if($office === null) return "";

  return implode(", ", array_map($escape ?? 'esc_html', $getDetails($office)));
}

add_shortcode('officer', 'officerName');
add_shortcode('officer_email', 'officerEmail');
add_shortcode('officer_phone', 'officerPhone');
