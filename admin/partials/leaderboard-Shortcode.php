<?php

/*
*	creates html for the leaderboard page,
*
*	shows the current season, lbTables.js replaces the parts if another season is selected
*/

function leaderBoard_results(){
	//every leaderboard page has the season select
	wp_enqueue_script('lbTables');
	addChartData();
	$html = LeaderboardView::getSeasonSelectHtml();
	$html .= "<div id='spinner-div' style='display:none'><div class='spinner-wrapper'>".LeaderboardView::getLoaderHtml()."</div></div>";
	return $html;

}

function getCurrentSeasonParts(){
	static $parts = null;
	if($parts === null){
		$currentSeason = LeaderboardController::getSeasonDates()[0];
		$parts = LeaderboardView::getSeasonParts($currentSeason['seasonStartDate'], $currentSeason['seasonEndDate']);
		$parts['seasonStartDate'] = (string) $currentSeason['seasonStartDate'];
	}

	return $parts;
}

function addChartData(){
	static $isAdded = false;
	if($isAdded) return;
	$isAdded = true;

	$data = array_intersect_key(getCurrentSeasonParts(), array_flip(array('seasonStartDate', 'chart', 'chartLegend')));
	wp_add_inline_script('lbTables', 'var miceruleCurrentSeason = '.wp_json_encode($data, JSON_HEX_TAG).';', 'before');
}

function leaderBoard_results_topTwenty(){
	return getCurrentSeasonParts()['topTwenty'];
}

function leaderBoard_results_bis(){
	return getCurrentSeasonParts()['bis'];
}

//The loader is replaced by the chart
function leaderBoard_results_chart(){
	return '<div id="chart" class="lbTables" style="width:100%;"><div class="chart-loader">'.LeaderboardView::getLoaderHtml().'</div></div>';
}

function leaderBoard_results_varieties(){
	return getCurrentSeasonParts()['varieties'];
}

function leaderBoard_results_section_leaders(){
	return getCurrentSeasonParts()['sectionLeaders'];
}

function leaderBoard_results_cups(){
	return getCurrentSeasonParts()['cups'];
}

add_shortcode('leaderBoard_results','leaderBoard_results');
add_shortcode('leaderBoard_results_topTwenty','leaderBoard_results_topTwenty');
add_shortcode('leaderBoard_results_bis','leaderBoard_results_bis');
add_shortcode('leaderBoard_results_chart','leaderBoard_results_chart');
add_shortcode('leaderBoard_results_varieties','leaderBoard_results_varieties');
add_shortcode('leaderBoard_results_section_leaders', 'leaderBoard_results_section_leaders');
add_shortcode('leaderBoard_results_cups', 'leaderBoard_results_cups');

?>
