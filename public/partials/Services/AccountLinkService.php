<?php

/**
 * Judges and location secretaries are linked to user accounts, display names can be changed by the users themselves.
 * Judge names are kept for display, results and for judges without an account.
 */
class AccountLinkService{
    private const VERSION_OPTION = "micerule_tables_account_link_version";
    private const VERSION = 1;

    //Links already stored names to accounts. Runs once, only fills missing links, so it can safely be repeated
    public static function migrate(): void
    {
        if(self::isMigrated()) return;
        if(!self::addJudgeUserColumn()) return; //try again on the next request, see showAdminNotice

        $userIDs = self::getUserIDsByUniqueName();
        self::linkJudges($userIDs);
        self::linkLocationSecretaries($userIDs);

        update_option(self::VERSION_OPTION, self::VERSION);
    }

    private static function isMigrated(): bool
    {
        return (int) get_option(self::VERSION_OPTION, 0) >= self::VERSION;
    }

    private static function addJudgeUserColumn(): bool
    {
        global $wpdb;
        $judgesTable = $wpdb->prefix.Table::JUDGES->value;
        $previousSetting = $wpdb->suppress_errors(true);
        if(!self::hasJudgeUserColumn($judgesTable)){
            $wpdb->query("ALTER TABLE ".$judgesTable." ADD COLUMN user_id bigint(20) unsigned NULL");
        }
        $hasColumn = self::hasJudgeUserColumn($judgesTable);
        $wpdb->suppress_errors($previousSetting);

        return $hasColumn;
    }

    private static function hasJudgeUserColumn(string $judgesTable): bool
    {
        global $wpdb;
        return count((array) $wpdb->get_results("SHOW COLUMNS FROM ".$judgesTable." LIKE 'user_id'")) > 0;
    }

    private static function linkJudges(array $userIDs): void
    {
        global $wpdb;
        $judgesTable = $wpdb->prefix.Table::JUDGES->value;
        foreach($wpdb->get_results("SELECT id, judge_name FROM ".$judgesTable." WHERE user_id IS NULL", ARRAY_A) as $row){
            $userID = $userIDs[self::normalizeName($row['judge_name'])] ?? null;
            if($userID !== null){
                $wpdb->update($judgesTable, array('user_id' => $userID), array('id' => $row['id']));
            }
        }
    }

    private static function linkLocationSecretaries(array $userIDs): void
    {
        foreach(self::getLocationIDsWithMeta(LocationSecretariesService::LEGACY_NAMES_KEY) as $locationID){
            if(metadata_exists('post', $locationID, LocationSecretariesService::USER_IDS_KEY)) continue;

            $secretaryIDs = array();
            $unlinkedNames = array();
            foreach(LocationSecretariesService::getLegacyNames($locationID) as $name){
                $name = self::normalizeName($name);
                if(isset($userIDs[$name])) $secretaryIDs[] = $userIDs[$name];
                else if($name !== "") $unlinkedNames[] = $name;
            }
            LocationSecretariesService::store($locationID, $secretaryIDs, $unlinkedNames);
        }
    }

    private static function getLocationIDsWithMeta(string $metaKey): array
    {
        global $wpdb;
        return array_map('intval', $wpdb->get_col("SELECT DISTINCT post_id FROM ".$wpdb->prefix."postmeta WHERE meta_key = '".$metaKey."'"));
    }

    //Names shared by several accounts are left out, there is no way to tell who is meant
    private static function getUserIDsByUniqueName(): array
    {
        $userIDs = array();
        foreach(self::getUsers() as $user){
            $name = self::normalizeName($user->display_name);
            $userIDs[$name] = array_key_exists($name, $userIDs) ? null : (int) $user->ID;
        }

        return $userIDs;
    }

    //Names were stored the way the browser submitted them: entities decoded, judges additionally with slashes
    private static function normalizeName(?string $name): string
    {
        return trim(html_entity_decode(wp_unslash($name ?? ""), ENT_QUOTES));
    }

    private static function getUsers(): array
    {
        global $wpdb;
        return (array) $wpdb->get_results("SELECT ID, user_login, display_name FROM ".$wpdb->users." ORDER BY display_name");
    }

    //The login is added for names that are used by more than one account
    public static function getUserOptionsHtml(?int $selectedUserID): string
    {
        $users = self::getUsers();
        $nameCounts = array_count_values(array_map(fn($user) => self::normalizeName($user->display_name), $users));
        $html = "";
        foreach($users as $user){
            $name = self::normalizeName($user->display_name);
            $label = ($nameCounts[$name] > 1) ? $name." (".$user->user_login.")" : $name;
            $html .= "<option value='".(int) $user->ID."'".(($selectedUserID === (int) $user->ID) ? " selected='selected'" : "").">".esc_html($label)."</option>";
        }

        return $html;
    }

    //Lists the people who can't use their rights because no account could be linked, until they are selected again
    public static function showAdminNotice(): void
    {
        $screen = get_current_screen();
        if(!current_user_can('manage_options') || !in_array($screen->post_type ?? "", array('event', 'location'))) return;

        if(!self::isMigrated()){
            echo "<div class='notice notice-error'><p>Micerule Tables could not update its database, judges and location secretaries can't use their rights.</p></div>";
            return;
        }

        $unlinked = array_merge(self::getUnlinkedSecretaries(), self::getUnlinkedJudges());
        if(count($unlinked) == 0) return;

        echo "<div class='notice notice-warning'><p>Micerule Tables found no matching user account for the following people. Please select them again:</p><ul>";
        foreach($unlinked as $entry){
            echo "<li>".esc_html($entry['role']." ".self::normalizeName($entry['name'])).", <a href='".esc_url(get_edit_post_link($entry['post_id']))."'>".esc_html($entry['title'])."</a></li>";
        }
        echo "</ul></div>";
    }

    private static function getUnlinkedSecretaries(): array
    {
        global $wpdb;
        $unlinked = array();
        foreach(self::getLocationIDsWithMeta(LocationSecretariesService::UNLINKED_NAMES_KEY) as $locationID){
            $names = LocationSecretariesService::getUnlinkedNames($locationID);
            if(count($names) == 0) continue;

            $location = $wpdb->get_row($wpdb->prepare("SELECT post_id, location_name FROM ".$wpdb->prefix."em_locations WHERE location_id = %d", $locationID), ARRAY_A);
            if(!isset($location)) continue;

            foreach($names as $name){
                $unlinked[] = array('role' => "Location secretary", 'name' => $name, 'post_id' => $location['post_id'], 'title' => $location['location_name']);
            }
        }

        return $unlinked;
    }

    //Only shows that aren't over yet
    private static function getUnlinkedJudges(): array
    {
        global $wpdb;
        $query = $wpdb->prepare("SELECT judge_name AS name, Events.post_id, event_name AS title FROM ".$wpdb->prefix.Table::JUDGES->value." Judges
                                 INNER JOIN ".$wpdb->prefix."em_events Events ON Judges.event_post_id = Events.post_id
                                 WHERE Judges.user_id IS NULL AND judge_name != '' AND event_end_date >= %s", current_time('Y-m-d'));
        return array_map(fn($row) => array('role' => "Judge") + $row, (array) $wpdb->get_results($query, ARRAY_A));
    }
}
