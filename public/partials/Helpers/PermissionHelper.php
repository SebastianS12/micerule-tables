<?php

class PermissionHelper{
    public static function canEditShowClasses(int $locationID): bool
    {
        return ((is_user_logged_in() && (self::isLocSecOrAdmin($locationID))));
    }

    public static function isLocSecOrAdmin(int $locationID): bool
    {
        return self::isLocationSecretary($locationID) || current_user_can('administrator');
    }

    public static function isLocationSecretary(int $locationID): bool
    {
        return is_user_logged_in() && in_array(get_current_user_id(), LocationSecretariesService::getUserIDs($locationID), true);
    }

    public static function isCurrentUser(?int $userID): bool
    {
        return is_user_logged_in() && $userID === get_current_user_id();
    }

    public static function canViewShowReport(Collection $judges): bool
    {
        return !empty(array_filter($judges->items, fn(JudgeModel $judge) => self::isCurrentUser($judge->user_id)));
    }
}