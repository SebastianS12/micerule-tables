<?php

/**
 * Lists of the members who are marked in the "admin" profile form, see OfficesController:
 * [executive_committee] officers in the order of the Office enum, then the other members of the committee
 * [judging_panel] all judges
 *
 * Only names and offices, the lists can be used on public pages.
 */
function executiveCommittee()
{
  $html = "";
  foreach(OfficesService::getExecutives() as $user){
    $offices = array_map(fn($office) => $office->getDisplayString(), OfficesService::getOffices((int) $user->ID));
    $html .= "<tr><td>".getMemberNameHtml($user)."</td><td>".esc_html(implode(", ", $offices))."</td></tr>";
  }

  return ($html === "") ? "" : "<table style='border: 3px solid white;' class='info2'><tbody>".$html."</tbody></table>";
}

function judgingPanel()
{
  $judges = OfficesService::getJudges();
  if(count($judges) === 0) return "";

  wp_enqueue_style('micerule-committee');

  $html = "<ul class='judging-panel'>";
  foreach($judges as $user){
    $html .= "<li>".getMemberNameHtml($user)."</li>";
  }
  $html .= "</ul>";

  return $html;
}

function getMemberNameHtml($user): string
{
  return esc_html(html_entity_decode($user->display_name, ENT_QUOTES));
}

add_shortcode('executive_committee', 'executiveCommittee');
add_shortcode('judging_panel', 'judgingPanel');
