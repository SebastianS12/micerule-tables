<?php

class LocationSecretariesService{
    //Leading underscore: can't be changed through the custom fields of a post
    public const USER_IDS_KEY = "_micerule_location_secretary_ids";
    //Secretaries without an account, only shown to administrators, they don't have any rights
    public const UNLINKED_NAMES_KEY = "_micerule_location_unlinked_secretaries";
    //Names as stored before secretaries were linked to accounts, only read by AccountLinkService::migrate
    public const LEGACY_NAMES_KEY = "micerule_location_secretaries";
    //Submitted in front of the name of a secretary without an account to keep it
    public const KEEP_PREFIX = "keep:";

    public static function saveLocationSecretaries(int $locationPostID, array $submittedSecretaries): void
    {
        $locationID = LocationHelper::getIDFromLocationPostID($locationPostID);
        $previousUnlinkedNames = self::getUnlinkedNames($locationID);
        $userIDs = array();
        $unlinkedNames = array();
        foreach(wp_unslash($submittedSecretaries) as $secretary){
            $name = str_starts_with($secretary, self::KEEP_PREFIX) ? substr($secretary, strlen(self::KEEP_PREFIX)) : null;
            if($name !== null){
                if(in_array($name, $previousUnlinkedNames, true)) $unlinkedNames[] = $name;
            }else if(get_userdata((int) $secretary) !== false){
                $userIDs[] = (int) $secretary;
            }
        }

        self::store($locationID, array_values(array_unique($userIDs)), $unlinkedNames);
    }

    public static function store(int $locationID, array $userIDs, array $unlinkedNames): void
    {
        update_post_meta($locationID, self::USER_IDS_KEY, $userIDs);
        update_post_meta($locationID, self::UNLINKED_NAMES_KEY, wp_slash($unlinkedNames));
    }

    public static function getUserIDs(int $locationID): array
    {
        return self::getArrayMeta($locationID, self::USER_IDS_KEY);
    }

    public static function getUnlinkedNames(int $locationID): array
    {
        return self::getArrayMeta($locationID, self::UNLINKED_NAMES_KEY);
    }

    public static function getLegacyNames(int $locationID): array
    {
        return self::getArrayMeta($locationID, self::LEGACY_NAMES_KEY);
    }

    public static function getNames(int $locationID): array
    {
        $users = array_filter(array_map('get_userdata', self::getUserIDs($locationID)));
        return array_values(array_map(fn($user) => html_entity_decode($user->display_name, ENT_QUOTES), $users));
    }

    private static function getArrayMeta(int $locationID, string $key): array
    {
        $value = get_post_meta($locationID, $key, true);
        return is_array($value) ? $value : array();
    }
}
