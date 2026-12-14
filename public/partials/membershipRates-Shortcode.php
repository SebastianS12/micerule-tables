<?php

/**
 * Table with the active subscription plans of Paid Member Subscriptions and their prices: [membership_rates]
 * Free plans (Life Membership) can't be bought and are left out.
 */
function membershipRates()
{
  if(!function_exists('pms_get_subscription_plans')) return "";

  $plans = array_filter(pms_get_subscription_plans(), fn($plan) => (float) $plan->price > 0);
  usort($plans, fn($a, $b) => strnatcasecmp($a->name, $b->name));

  $html = "<table style='border: 3px solid white;' class='info2'><tbody>";
  $html .= "<tr><th style='width: 77%;'><span style='color: #ffffff;'>MEMBERSHIP GRADE</span></th><th><span style='color: #ffffff;'>COST</span></th></tr>";
  foreach($plans as $plan){
    $html .= "<tr><td>".esc_html($plan->name)."</td><td>".wp_kses_post(pms_format_price($plan->price, pms_get_active_currency()))."</td></tr>";
  }
  $html .= "</tbody></table>";

  return $html;
}

add_shortcode('membership_rates', 'membershipRates');
