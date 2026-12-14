<?php

/**
 * Everyone who held an office, see the Office enum for the names. Former officers are written on the page, one per line.
 * The members who hold the office now and everyone who leaves it from now on are added automatically:
 * [officer_history president since="2026"]
 * 1952–1954 R Ward
 * 1955–1956 C H Johnson
 * [/officer_history]
 * "since" is the year in which the current term began, it's only used if the office was assigned before terms were recorded
 */
function officerHistory($atts, $content = "")
{
  $atts = is_array($atts) ? $atts : array();
  $office = Office::tryFrom($atts[0] ?? "");
  if($office === null) return "";

  wp_enqueue_style('micerule-officer-history');

  $html = "";
  //The editor separates the lines with <br> or <p>
  $lines = preg_split('/\R|<br[^>]*>|<\/p>/u', html_entity_decode((string) $content, ENT_QUOTES));
  foreach($lines as $line){
    $line = trim(wp_strip_all_tags($line));
    if($line === "") continue;

    $isTerm = preg_match('/^(\d{4})\s*[-–—]\s*(\d{4})?\s+(.+)$/u', $line, $matches);
    $html .= $isTerm ? getOfficerTermHtml($matches[1], $matches[2], $matches[3]) : getOfficerTermHtml("", "", $line);
  }
  foreach(OfficeTermsService::getList($office, (string) ($atts['since'] ?? "")) as $term){
    $html .= getOfficerTermHtml($term['from'], $term['to'], $term['name']);
  }

  return ($html === "") ? "" : "<table class='officer-history'><tbody>".$html."</tbody></table>";
}

function getOfficerTermHtml(string $from, string $to, string $name): string
{
  $years = ($from === "" && $to === "") ? "" : $from."–".$to;
  return "<tr><td>".esc_html($years)."</td><td>".esc_html($name)."</td></tr>";
}

add_shortcode('officer_history', 'officerHistory');
