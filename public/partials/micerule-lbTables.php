<?php

/*
* ajax action
*
* creates html for leaderboard page
*
*/

global $post;
global $wpdb;


//Get dateTo and dateFrom
//Integers, the models put them into their queries. Visitors can call this action as well
$time = array_map('intval', explode("/", is_string($_POST['time'] ?? null) ? $_POST['time'] : "")) + array(0, 0);

$html = LeaderboardView::getTopTwentyHtml($time[0], $time[1]);
$html .= LeaderboardView::getSeasonBISWinnerHtml($time[0], $time[1]);
$html .= LeaderboardView::getVarietyPopularityHtml($time[0], $time[1]);
$bisVarietyChartData = LeaderboardController::getBISVarietyChartData($time[0], $time[1]);

echo $html;
echo '||';
echo json_encode($bisVarietyChartData);
echo '||';
echo (LeaderboardView::getMobileChartLegendHtml($time[0], $time[1]));
echo '||';
echo(LeaderboardView::getSeasonSectionLeaderHtml($time[0], $time[1]));
echo '||';
echo(LeaderboardView::getSeasonCupWinnersHtml($time[0], $time[1]));

wp_die();
