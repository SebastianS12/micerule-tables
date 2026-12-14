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

echo implode("||", LeaderboardView::getSeasonParts($time[0], $time[1]));

wp_die();
