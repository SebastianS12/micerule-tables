<?php

class CupShowsView{
    //Box of the event editor, cupShow.js shows the cups of the selected show
    public static function getMetaBoxHtml(int $eventPostID): string
    {
        $cupShow = CupShowsService::getCupShow($eventPostID);
        $selectedShow = $cupShow ?? CupShowsService::guessCupShow($eventPostID);
        $savedWinners = CupShowsService::getSavedWinners($eventPostID);
        $ranking = CupShowsService::getRanking($eventPostID);

        $html = "<input type='hidden' name='micerule_cup_show_box' value='1'>";
        $html .= "<p><input type='checkbox' id='isCupShow' name='micerule_is_cup_show' value='1'".(($cupShow !== null) ? " checked" : "").">";
        $html .= "<label for='isCupShow'><strong>This is a cup show</strong></label> ";
        $html .= "<select id='cupShowSelect' name='micerule_cup_show' aria-label='Cup Show' autocomplete='off' data-saved='".(($cupShow !== null) ? "1" : "0")."'>";
        foreach(CupShow::cases() as $show){
            $html .= "<option value='".$show->value."' data-months='".implode(",", array_filter(range(1, 12), fn($month) => CupShow::fromMonth($month) === $show))."'".(($show === $selectedShow) ? " selected" : "").">".esc_html($show->getDisplayString())."</option>";
        }
        $html .= "</select></p>";

        $html .= "<div id='cupWinners'>";
        $html .= "<p>".(($ranking !== null) ? "Winners are filled in if the online results show them. Check them, choose the others and update the event." : "There are no online results for this show. Choose the winners and update the event.")."</p>";
        foreach(CupShow::cases() as $show){
            $html .= self::getCupsTableHtml($show, CupShowsService::getYear($eventPostID), $savedWinners, $ranking);
        }
        $html .= "</div>";

        //Filled into the menus when they are shown, they are too long to repeat them for every cup
        $html .= "<template id='cupFancierOptions'>";
        foreach(self::getFancierNames() as $name) $html .= "<option value='".esc_attr($name)."'>".esc_html($name)."</option>";
        $html .= "</template>";

        return $html;
    }

    private static function getCupsTableHtml(CupShow $cupShow, int $year, array $savedWinners, ?CupRankingService $ranking): string
    {
        $html = "<table class='cup-show-cups' data-show='".$cupShow->value."' style='display:none'>";
        $html .= "<thead><tr><th>Cup/Trophy</th><th>Represents</th><th>Winner</th><th></th></tr></thead><tbody>";
        foreach($cupShow->getCups($year) as $cup){
            $suggestion = $ranking?->suggest($cup);
            $savedWinner = $savedWinners[$cup->key] ?? null;
            $winner = $savedWinner ?? $suggestion?->winner;

            $html .= "<tr><td>".esc_html($cup->name)."</td><td>".esc_html($cup->represents)."</td>";
            $html .= "<td><select class='cup-winner-select' name='micerule_cup_winners[".$cup->key."]' aria-label='".esc_attr($cup->name)."' autocomplete='off' disabled>";
            $html .= "<option value=''>Please Select</option>";
            $html .= "<option value='".CupSuggestion::NOBODY."'".(($winner === CupSuggestion::NOBODY) ? " selected" : "").">None</option>";
            if($winner !== null && $winner !== CupSuggestion::NOBODY) $html .= "<option value='".esc_attr($winner)."' selected>".esc_html($winner)."</option>";
            $html .= "</select></td>";
            $html .= "<td class='description'>".esc_html(($suggestion === null) ? "" : self::getHint($cup, $suggestion, $savedWinner))."</td></tr>";
        }
        $html .= "</tbody></table>";

        return $html;
    }

    private static function getHint(Cup $cup, CupSuggestion $suggestion, ?string $savedWinner): string
    {
        if($suggestion->winner !== null){
            $name = ($suggestion->winner === CupSuggestion::NOBODY) ? "None" : $suggestion->winner;
            if($savedWinner === null) return "From the results, not saved yet";
            return ($savedWinner === $suggestion->winner) ? "From the results" : "The results show: ".$name;
        }
        if(count($suggestion->candidates) > 0) return "Not clear from the results: ".implode(", ", $suggestion->candidates);
        return "The results don’t show the winner";
    }

    private static function getFancierNames(): array
    {
        global $wpdb;
        return $wpdb->get_col("SELECT DISTINCT display_name FROM ".$wpdb->users." ORDER BY display_name");
    }

    //Event name without the cup show: "Swinford (Spring Cup Show)" and "Spring Cup Show, Swinford" are "Swinford", "London Championship Show" is empty
    public static function getPlace(string $eventName, CupShow $cupShow): string
    {
        $showName = preg_quote(preg_replace('/ Show$/', '', $cupShow->getDisplayString()), '/');
        return trim(preg_replace('/\(.*?\)|(NMC )?'.$showName.'( Show)?/i', '', $eventName), " ,");
    }

    //Part of the leader board. $getNameHtml hides the names from visitors
    public static function getSeasonHtml(int $seasonStartDate, int $seasonEndDate, bool $isCurrentSeason, callable $getNameHtml): string
    {
        $html = "<div id='lbCups' class='lbTables'>";
        $cupShows = CupShowsService::getSeasonCupShows($seasonStartDate, $seasonEndDate);
        if(count($cupShows) === 0) $html .= "<p class='cup-message'>".($isCurrentSeason ? "There haven’t been any cup winners this season yet. <a href='#' class='previous-season'>See previous season’s winners</a>" : "No cup winners have been recorded for this season.")."</p>";

        foreach($cupShows as $season){
            $html .= "<div class='cup-card'>";
            $html .= "<p class='sectionTitle'>".esc_html($season['cupShow']->getDisplayString())."</p>";
            $place = self::getPlace(wp_unslash($season['event']['event_name']), $season['cupShow']);
            $html .= "<p class='cup-event'>".esc_html(($place !== "" ? $place.", " : "").date_i18n("j F Y", strtotime($season['event']['event_start_date'])))."</p>";
            $html .= "<table class='cup-table'><thead><tr><th>Cup/Trophy</th><th>Represents</th><th>Winner</th></tr></thead><tbody>";
            foreach($season['cups'] as $cup){
                $winner = $season['winners'][$cup->key];
                $winnerHtml = match($winner){null => "–", CupSuggestion::NOBODY => "None", default => $getNameHtml($winner)};
                $html .= "<tr><td>".esc_html($cup->name)."</td><td>".esc_html($cup->represents)."</td><td>".$winnerHtml."</td></tr>";
            }
            $html .= "</tbody></table></div>";
        }
        $html .= "</div>";

        return $html;
    }
}
