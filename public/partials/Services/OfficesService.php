<?php

class OfficesService{
    //office => user ids
    private const OPTION = "micerule_offices";
    //Leading underscore: can't be changed through custom fields or profile forms
    private const JUDGE_KEY = "_micerule_is_judge";
    private const EXECUTIVE_KEY = "_micerule_is_executive";

    public static function isJudge(int $userID): bool
    {
        return get_user_meta($userID, self::JUDGE_KEY, true) === "1";
    }

    //Everyone who holds an office is on the Executive Committee
    public static function isExecutive(int $userID): bool
    {
        return self::holdsAnyOffice($userID) || self::hasExecutiveFlag($userID);
    }

    public static function hasExecutiveFlag(int $userID): bool
    {
        return get_user_meta($userID, self::EXECUTIVE_KEY, true) === "1";
    }

    public static function setJudge(int $userID, bool $isJudge): void
    {
        self::setFlag($userID, self::JUDGE_KEY, $isJudge);
    }

    public static function setExecutiveFlag(int $userID, bool $isExecutive): void
    {
        self::setFlag($userID, self::EXECUTIVE_KEY, $isExecutive);
    }

    private static function setFlag(int $userID, string $key, bool $value): void
    {
        if($value) update_user_meta($userID, $key, "1");
        else delete_user_meta($userID, $key);
    }

    //Accounts that don't exist anymore free up their office
    public static function getHolders(Office $office): array
    {
        $userIDs = get_option(self::OPTION, array())[$office->value] ?? array();
        return array_values(array_filter(array_map('get_userdata', $userIDs)));
    }

    public static function getHolderNames(Office $office, bool $withTitle = false): array
    {
        return array_map(function($holder) use ($withTitle){
            $name = html_entity_decode($holder->display_name, ENT_QUOTES);
            //Profile Builder stores the title in capital letters
            $title = $withTitle ? ucfirst(strtolower(self::getProfileField($holder, 'title'))) : "";
            return trim($title." ".$name);
        }, self::getHolders($office));
    }

    public static function getHolderEmails(Office $office): array
    {
        return array_values(array_filter(array_map(fn($holder) => $holder->user_email, self::getHolders($office))));
    }

    //The mobile number is used if there is no phone number
    public static function getHolderPhones(Office $office): array
    {
        return array_values(array_filter(array_map(
            fn($holder) => self::getProfileField($holder, 'phone') ?: self::getProfileField($holder, 'mobile'),
            self::getHolders($office)
        )));
    }

    //Fields of the Profile Builder form "contact-info"
    private static function getProfileField($user, string $key): string
    {
        return trim((string) get_user_meta((int) $user->ID, $key, true));
    }

    public static function holdsOffice(int $userID, Office $office): bool
    {
        return in_array($userID, self::getHolderIDs($office), true);
    }

    public static function holdsAnyOffice(int $userID): bool
    {
        foreach(Office::cases() as $office){
            if(self::holdsOffice($userID, $office)) return true;
        }

        return false;
    }

    public static function hasFreeSeat(Office $office): bool
    {
        return count(self::getHolders($office)) < $office->getSeats();
    }

    //Returns false if the office is already taken
    public static function assign(int $userID, Office $office): bool
    {
        if(self::holdsOffice($userID, $office)) return true;
        if(!self::hasFreeSeat($office)) return false;

        self::storeHolderIDs($office, array_merge(self::getHolderIDs($office), array($userID)));
        return true;
    }

    public static function unassign(int $userID, Office $office): void
    {
        if(!self::holdsOffice($userID, $office)) return;

        self::storeHolderIDs($office, array_values(array_diff(self::getHolderIDs($office), array($userID))));
    }

    private static function getHolderIDs(Office $office): array
    {
        return array_map(fn($user) => (int) $user->ID, self::getHolders($office));
    }

    private static function storeHolderIDs(Office $office, array $userIDs): void
    {
        $offices = get_option(self::OPTION, array());
        $offices[$office->value] = $userIDs;
        update_option(self::OPTION, $offices);
    }
}
