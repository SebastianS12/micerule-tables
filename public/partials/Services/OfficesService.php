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

    public static function isExecutive(int $userID): bool
    {
        return self::holdsExecutiveOffice($userID) || self::hasExecutiveFlag($userID);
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

    //As in the Year Book: "S Smith", "Mrs A Smith"
    public static function getShortName(WP_User $user): string
    {
        $lastName = self::getProfileField($user, 'last_name');
        if($lastName === "") return html_entity_decode($user->display_name, ENT_QUOTES);

        $title = ucfirst(strtolower(self::getProfileField($user, 'title')));
        $firstNames = preg_split('/\s+/u', self::getProfileField($user, 'first_name'), -1, PREG_SPLIT_NO_EMPTY);
        $initials = array_map(fn($name) => mb_strtoupper(mb_substr($name, 0, 1)), $firstNames);

        return html_entity_decode(implode(" ", array_filter(array(($title === "Mr") ? "" : $title, ...$initials, $lastName))), ENT_QUOTES);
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

    public static function holdsExecutiveOffice(int $userID): bool
    {
        foreach(self::getOffices($userID) as $office){
            if($office->isExecutive()) return true;
        }

        return false;
    }

    public static function getOffices(int $userID): array
    {
        return array_values(array_filter(Office::cases(), fn($office) => self::holdsOffice($userID, $office)));
    }

    //Sorted by last name
    public static function getJudges(): array
    {
        return self::sortByLastName(self::getFlaggedUsers(self::JUDGE_KEY));
    }

    //Officers in the order of the enum, then the others sorted by last name
    public static function getExecutives(): array
    {
        $executives = array();
        foreach(Office::cases() as $office){
            if(!$office->isExecutive()) continue;
            foreach(self::sortByLastName(self::getHolders($office)) as $user) $executives[$user->ID] ??= $user;
        }
        foreach(self::sortByLastName(self::getFlaggedUsers(self::EXECUTIVE_KEY)) as $user) $executives[$user->ID] ??= $user;

        return array_values($executives);
    }

    private static function getFlaggedUsers(string $key): array
    {
        return get_users(array('meta_key' => $key, 'meta_value' => "1"));
    }

    private static function sortByLastName(array $users): array
    {
        $getSortName = fn($user) => remove_accents(self::getProfileField($user, 'last_name')." ".self::getProfileField($user, 'first_name'));
        usort($users, fn($a, $b) => strcasecmp($getSortName($a), $getSortName($b)));

        return $users;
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
        OfficeTermsService::open($userID, $office);
        return true;
    }

    public static function unassign(int $userID, Office $office): void
    {
        if(!self::holdsOffice($userID, $office)) return;

        self::storeHolderIDs($office, array_values(array_diff(self::getHolderIDs($office), array($userID))));
        OfficeTermsService::close(get_userdata($userID), $office);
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
