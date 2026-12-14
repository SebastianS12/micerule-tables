<?php

/*
* shows or hides a season table on the leaderboard
*
*/

$id = isset($_POST['id']) && is_scalar($_POST['id']) ? absint($_POST['id']) : 0;
$checked = isset($_POST['checked']) && is_scalar($_POST['checked']) ? wp_unslash($_POST['checked']) : null;
if($id === 0 || !in_array($checked, array('0', '1'), true)){
    wp_send_json_error(array('message' => 'Invalid season table update.'), 400);
}

if(!SeasonResultsController::updateSeasonTableVisibility($id, $checked === '1')){
    wp_send_json_error(array('message' => 'The season table could not be updated.'), 500);
}

wp_send_json_success();
