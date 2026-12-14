<?php

class CupShowsService{
    //CupShow value, only set if the event is a cup show
    private const SHOW_KEY = "micerule_cup_show";
    //cup key => fancier name or CupSuggestion::NOBODY
    private const WINNERS_KEY = "micerule_cup_winners";

    public static function getCupShow(int $eventPostID): ?CupShow
    {
        return CupShow::tryFrom((string) get_post_meta($eventPostID, self::SHOW_KEY, true));
    }

    public static function guessCupShow(int $eventPostID): CupShow
    {
        return CupShow::fromMonth((int) substr(self::getStartDate($eventPostID), 5, 2));
    }

    //The cups depend on the year of the show
    public static function getYear(int $eventPostID): int
    {
        return (int) substr(self::getStartDate($eventPostID), 0, 4);
    }

    //Today for new events
    private static function getStartDate(int $eventPostID): string
    {
        return get_post_meta($eventPostID, '_event_start_date', true) ?: wp_date('Y-m-d');
    }

    //Winners are kept if an event isn't a cup show anymore, the flag can be set again
    public static function save(int $eventPostID, ?CupShow $cupShow, array $winners): void
    {
        if($cupShow === null){
            delete_post_meta($eventPostID, self::SHOW_KEY);
            return;
        }

        update_post_meta($eventPostID, self::SHOW_KEY, $cupShow->value);

        $savedWinners = array();
        foreach($cupShow->getCups(self::getYear($eventPostID)) as $cup){
            $winner = is_string($winners[$cup->key] ?? null) ? sanitize_text_field($winners[$cup->key]) : "";
            if($winner !== "") $savedWinners[$cup->key] = $winner;
        }
        update_post_meta($eventPostID, self::WINNERS_KEY, wp_slash($savedWinners));
    }

    public static function getSavedWinners(int $eventPostID): array
    {
        $winners = get_post_meta($eventPostID, self::WINNERS_KEY, true);
        return is_array($winners) ? $winners : array();
    }

    //Null if the show has no online results
    public static function getRanking(int $eventPostID): ?CupRankingService
    {
        $showMiceRepository = new ShowMiceRepository($eventPostID);
        $mice = $showMiceRepository->getAll();
        if(count($mice) === 0) return null;

        $breedSections = array();
        foreach((new BreedsRepository())->getAll() as $breed) $breedSections[$breed->name] = $breed->section;

        $titles = array();
        $juniors = $showMiceRepository->getJuniorNames();
        foreach(self::getAccounts(array_unique(array_map(fn($mouse) => $mouse->fancierName, $mice))) as $user){
            $titles[$user->display_name] = strtoupper(trim((string) get_user_meta($user->ID, 'title', true)));
            if(count(array_intersect(EventUser::juniorMemberShipRoles, $user->roles)) > 0) $juniors[] = $user->display_name;
        }

        $ranking = new CupRankingService(self::addAwards($mice, self::getResults($eventPostID)), $breedSections, $juniors, $titles);
        return $ranking->hasResults() ? $ranking : null;
    }

    private static function getAccounts(array $fancierNames): array
    {
        global $wpdb;
        $placeholders = implode(",", array_fill(0, count($fancierNames), "%s"));
        $userIDs = $wpdb->get_col($wpdb->prepare("SELECT ID FROM ".$wpdb->users." WHERE display_name IN (".$placeholders.")", array_values($fancierNames)));

        return array_filter(array_map('get_userdata', $userIDs));
    }

    private static function getResults(int $eventPostID): array
    {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare("SELECT award, section, fancier_name, variety_name, age FROM ".$wpdb->prefix."micerule_event_results WHERE event_post_id = %d AND fancier_name != ''", $eventPostID), ARRAY_A) ?? array();
    }

    //Awards that weren't ticked in the entry book are taken from the results that were entered for the event
    private static function addAwards(array $mice, array $results): array
    {
        foreach($results as $result){
            $isGrandAward = $result['section'] === Section::GRAND_CHALLENGE->value;
            $name = $isGrandAward ? "grandAward" : "sectionAward";
            $award = in_array($result['award'], array(GrandChallengeAward::BIS->value, SectionAward::BIS->value), true) ? ShowMouse::BIS : ShowMouse::BOA;

            $competing = array_filter($mice, fn($mouse) => $isGrandAward || $mouse->section === $result['section']);
            if(count(array_filter($competing, fn($mouse) => $mouse->$name === $award)) > 0) continue;

            $winners = array_filter($competing, fn($mouse) => $mouse->fancierName === wp_unslash($result['fancier_name']) && $mouse->varietyName === $result['variety_name'] && $mouse->age === $result['age']);
            $winners = array_filter($winners, fn($mouse) => ($isGrandAward ? $mouse->grandPlace : $mouse->sectionPlace) === 1) ?: $winners;
            if(count($winners) !== 1) continue;

            $index = array_key_first($winners);
            $mice[$index] = $mice[$index]->withAward($name, $award);
        }

        return $mice;
    }

    //Published cup shows of a season that have winners, in the order they were held: event, cups, cupShow and winners (cup key => fancier name, NOBODY or null)
    public static function getSeasonCupShows(int $seasonStartDate, int $seasonEndDate): array
    {
        global $wpdb;
        $events = $wpdb->get_results($wpdb->prepare("SELECT EVENTS.post_id, event_name, event_start_date FROM ".$wpdb->prefix."em_events EVENTS INNER JOIN ".$wpdb->postmeta." META ON META.post_id = EVENTS.post_id INNER JOIN ".$wpdb->posts." POSTS ON POSTS.ID = EVENTS.post_id WHERE META.meta_key = %s AND POSTS.post_status = 'publish' AND UNIX_TIMESTAMP(event_start_date) >= %d AND UNIX_TIMESTAMP(event_end_date) <= %d ORDER BY event_start_date", self::SHOW_KEY, $seasonStartDate, $seasonEndDate), ARRAY_A) ?? array();

        $cupShows = array();
        foreach($events as $event){
            $eventPostID = (int) $event['post_id'];
            $cupShow = self::getCupShow($eventPostID);
            if($cupShow === null) continue;

            $savedWinners = self::getSavedWinners($eventPostID);
            $ranking = self::getRanking($eventPostID);
            $cups = $cupShow->getCups(self::getYear($eventPostID));
            $winners = array();
            foreach($cups as $cup) $winners[$cup->key] = $savedWinners[$cup->key] ?? $ranking?->suggest($cup)->winner;
            if(count(array_filter($winners)) === 0) continue;

            $cupShows[] = array('event' => $event, 'cupShow' => $cupShow, 'cups' => $cups, 'winners' => $winners);
        }

        return $cupShows;
    }
}
