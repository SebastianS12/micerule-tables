<?php

//Remembers who held an office and when, called by OfficesService when an office changes hands
class OfficeTermsService{
    //office => list of terms: user, name, from, to, opened, closed. Terms without "to" are still running
    private const OPTION = "micerule_office_terms";
    //Offices that are given back sooner were assigned by mistake
    private const MIN_DAYS = 7;

    public static function open(int $userID, Office $office): void
    {
        $terms = self::getTerms($office);
        $last = array_key_last($terms);
        //Taken away and given back in the same year: the term continues
        if($last !== null && $terms[$last]['user'] === $userID && $terms[$last]['to'] === self::getYear()){
            $terms[$last]['to'] = null;
            $terms[$last]['closed'] = null;
        }else{
            $terms[] = array('user' => $userID, 'name' => "", 'from' => self::getYear(), 'to' => null, 'opened' => time(), 'closed' => null);
        }

        self::storeTerms($office, $terms);
    }

    //The name is stored, the list has to survive the account
    public static function close(WP_User $user, Office $office): void
    {
        $terms = self::getTerms($office);
        $index = self::findRunningTerm($terms, (int) $user->ID);
        if($index === null){
            //The office was assigned before terms were recorded
            $terms[] = array('user' => (int) $user->ID, 'from' => null, 'opened' => null);
            $index = array_key_last($terms);
        }

        $term = $terms[$index];
        unset($terms[$index]);
        if($term['opened'] === null || time() - $term['opened'] >= self::MIN_DAYS * DAY_IN_SECONDS){
            $terms[] = array_merge($term, array('name' => OfficesService::getShortName($user), 'to' => self::getYear(), 'closed' => time()));
        }

        self::storeTerms($office, array_values($terms));
    }

    //Finished terms, then the members in office. $since: start of the term that began before terms were recorded
    public static function getList(Office $office, string $since): array
    {
        $terms = self::getTerms($office);
        $list = array();
        foreach($terms as $term){
            if($term['to'] !== null) $list[] = array('from' => $term['from'] ?? $since, 'to' => $term['to'], 'name' => $term['name']);
        }
        foreach(OfficesService::getHolders($office) as $holder){
            $index = self::findRunningTerm($terms, (int) $holder->ID);
            $from = ($index === null) ? null : $terms[$index]['from'];
            $list[] = array('from' => $from ?? $since, 'to' => "", 'name' => OfficesService::getShortName($holder));
        }

        return $list;
    }

    private static function findRunningTerm(array $terms, int $userID): ?int
    {
        foreach($terms as $index => $term){
            if($term['user'] === $userID && $term['to'] === null) return $index;
        }

        return null;
    }

    private static function getYear(): string
    {
        return wp_date('Y');
    }

    private static function getTerms(Office $office): array
    {
        return get_option(self::OPTION, array())[$office->value] ?? array();
    }

    private static function storeTerms(Office $office, array $terms): void
    {
        $allTerms = get_option(self::OPTION, array());
        $allTerms[$office->value] = $terms;
        update_option(self::OPTION, $allTerms);
    }
}
