<?php

/**
 * Who may call which data changing REST route.
 * Every rule mirrors the condition under which the matching control is rendered (see PermissionHelper and the Views),
 * and checks that the passed ids belong to the event or location the user has rights for.
 */
class RoutePermission{
    public static function administrator(WP_REST_Request $request): bool
    {
        return current_user_can('administrator');
    }

    public static function eventSecretary(WP_REST_Request $request): bool
    {
        return self::isEventSecretary(self::intParam($request, "eventPostID"));
    }

    public static function locationSecretary(WP_REST_Request $request): bool
    {
        return PermissionHelper::canEditShowClasses(self::intParam($request, "locationID"));
    }

    public static function editLocationSettings(WP_REST_Request $request): bool
    {
        if(!self::locationSecretary($request)) return false;

        $optionsID = self::intParam($request, "id");
        $showOptionsRepository = new ShowOptionsRepository();
        return $optionsID === 0 || $optionsID === ($showOptionsRepository->getShowOptions(self::intParam($request, "locationID"))->id ?? null);
    }

    public static function editClass(WP_REST_Request $request): bool
    {
        return self::locationSecretary($request) && self::classesInLocation($request, ["classID"]);
    }

    public static function swapClasses(WP_REST_Request $request): bool
    {
        return self::locationSecretary($request) && self::classesInLocation($request, ["firstClassID", "secondClassID"]);
    }

    public static function editEntry(WP_REST_Request $request): bool
    {
        return self::eventSecretary($request) && self::entryInEvent($request);
    }

    //only gets passed the entry
    public static function editAbsent(WP_REST_Request $request): bool
    {
        return self::isEventSecretary(self::getEventPostID(Table::ENTRIES, self::intParam($request, "entryID")));
    }

    public static function editPlacement(WP_REST_Request $request): bool
    {
        if(!self::editEntry($request)) return false;

        $locationID = LocationHelper::getIDFromEventPostID(self::intParam($request, "eventPostID"));
        $isChallenge = in_array(Prize::tryFrom(self::intParam($request, "prizeID")), [Prize::SECTION, Prize::GRANDCHALLENGE], true);
        $indexRepository = $isChallenge ? new ChallengeIndexRepository($locationID) : new ClassIndexRepository($locationID);
        return $indexRepository->getAll()->get("id", self::intParam($request, "indexID")) !== null;
    }

    public static function moveToUnprinted(WP_REST_Request $request): bool
    {
        return self::canEditPrizeCard(self::intParam($request, "placementID"), self::intParam($request, "prizeID"));
    }

    public static function printPrizeCards(WP_REST_Request $request): bool
    {
        $prizeCards = $request->get_param("prizeCardsData");
        if(!is_user_logged_in() || !is_array($prizeCards)) return false;

        foreach($prizeCards as $prizeCard){
            if(!isset($prizeCard['placementID'], $prizeCard['prize'])) return false;
            if(!self::canEditPrizeCard((int) $prizeCard['placementID'], (int) $prizeCard['prize'])) return false;
        }

        return true;
    }

    //Available in the entry book for secretaries and in the judge's report for the judges of the section
    public static function editVarietyName(WP_REST_Request $request): bool
    {
        if(!is_user_logged_in() || !self::entryInEvent($request)) return false;
        if(self::eventSecretary($request)) return true;

        $eventPostID = self::intParam($request, "eventPostID");
        $entryRepository = new EntryRepository($eventPostID);
        $showClass = $entryRepository->getByID(self::intParam($request, "entryID"))->showClass();
        return $showClass !== null && self::isSectionJudge($eventPostID, $showClass->section);
    }

    //Judges only see their own general comments, administrators see all
    public static function submitGeneralComment(WP_REST_Request $request): bool
    {
        if(!is_user_logged_in()) return false;

        $eventPostID = self::intParam($request, "eventPostID");
        $judgesRepository = new JudgesRepository($eventPostID);
        $judge = $judgesRepository->getAll()->get("id", self::intParam($request, "judgeID"));
        if($judge === null) return false;
        if(!PermissionHelper::isCurrentUser($judge->user_id) && !current_user_can('administrator')) return false;

        $commentID = self::intParam($request, "commentID");
        if($commentID === 0) return true;

        $generalCommentRepository = new GeneralCommentRepository($eventPostID);
        return $generalCommentRepository->getAll()->get("id", $commentID)?->judge_id === $judge->id;
    }

    //Judges see the classes of their sections, everyone with access to the report tab sees the optional classes
    public static function submitClassReport(WP_REST_Request $request): bool
    {
        if(!is_user_logged_in()) return false;

        $eventPostID = self::intParam($request, "eventPostID");
        $indexID = self::intParam($request, "indexID");
        $classIndexRepository = new ClassIndexRepository(LocationHelper::getIDFromEventPostID($eventPostID));
        $section = $classIndexRepository->getAll()->get("id", $indexID)?->showClass()?->section;
        if($section === null) return false;

        $canEdit = current_user_can('administrator')
            || self::isSectionJudge($eventPostID, $section)
            || ($section === Section::OPTIONAL->value && (self::isEventSecretary($eventPostID) || self::isJudge($eventPostID)));

        return $canEdit && self::classReportInEvent($request, $eventPostID, $indexID);
    }

    //Members can register their own entries until the deadline, secretaries can register for everyone
    public static function register(WP_REST_Request $request): bool
    {
        if(!is_user_logged_in()) return false;
        if(self::eventSecretary($request)) return true;

        $eventPostID = self::intParam($request, "eventPostID");
        $user = wp_get_current_user();
        //EventUser::isMember looks up the name, which could be someone else's
        $isMember = count(array_intersect(EventUser::memberShipRoles, $user->roles)) > 0;
        return $isMember
            && $request->get_param("userName") === html_entity_decode($user->display_name)
            && time() < EventDeadlineService::getEventDeadline($eventPostID)
            && RegistrationTablesController::getAllowOnlineRegistrations(LocationHelper::getIDFromEventPostID($eventPostID));
    }

    private static function intParam(WP_REST_Request $request, string $name): int
    {
        return (int) $request->get_param($name);
    }

    private static function isEventSecretary(int $eventPostID): bool
    {
        return is_user_logged_in() && PermissionHelper::isLocSecOrAdmin(LocationHelper::getIDFromEventPostID($eventPostID));
    }

    private static function getUserJudges(int $eventPostID): array
    {
        $judgesRepository = new JudgesRepository($eventPostID);
        return array_filter($judgesRepository->getAll()->items, fn(JudgeModel $judge) => PermissionHelper::isCurrentUser($judge->user_id));
    }

    private static function isJudge(int $eventPostID): bool
    {
        return count(self::getUserJudges($eventPostID)) > 0;
    }

    private static function isSectionJudge(int $eventPostID, string $section): bool
    {
        foreach(self::getUserJudges($eventPostID) as $judge){
            if($judge->sections()->get("section", $section) !== null) return true;
        }

        return false;
    }

    private static function classesInLocation(WP_REST_Request $request, array $classIDParams): bool
    {
        $locationID = self::intParam($request, "locationID");
        $showClassesRepository = new ShowClassesRepository($locationID);
        $showClasses = $showClassesRepository->getAll();
        foreach($classIDParams as $classIDParam){
            if($showClasses->get("id", self::intParam($request, $classIDParam)) === null) return false;
        }

        return true;
    }

    private static function entryInEvent(WP_REST_Request $request): bool
    {
        $eventPostID = self::intParam($request, "eventPostID");
        return $eventPostID !== 0 && self::getEventPostID(Table::ENTRIES, self::intParam($request, "entryID")) === $eventPostID;
    }

    private static function classReportInEvent(WP_REST_Request $request, int $eventPostID, int $indexID): bool
    {
        $commentID = self::intParam($request, "commentID");
        $classCommentsRepository = new ClassCommentsRepository($eventPostID);
        if($commentID !== 0 && $classCommentsRepository->getAll()->get("id", $commentID)?->class_index_id !== $indexID) return false;

        $placementReports = $request->get_param("placementReports");
        if(!is_array($placementReports)) return false;

        $placementsRepository = new PlacementsRepository($eventPostID, new ClassPlacementDAO());
        $placements = $placementsRepository->getAll();
        $placementReportsRepository = new PlacementReportsRepository($eventPostID);
        $existingReports = $placementReportsRepository->getAll();
        foreach($placementReports as $placementReport){
            $placementID = (int) ($placementReport['placementID'] ?? 0);
            if($placements->get("id", $placementID)?->index_id !== $indexID) return false;
            if(isset($placementReport['id']) && $existingReports->get("id", (int) $placementReport['id'])?->placement_id !== $placementID) return false;
        }

        return true;
    }

    private static function canEditPrizeCard(int $placementID, int $prizeID): bool
    {
        //same tables as PrintDAOFactory
        $table = match(Prize::tryFrom($prizeID)){
            null => null,
            Prize::SECTION, Prize::GRANDCHALLENGE => Table::CHALLENGE_PLACEMENTS,
            Prize::SECTION_AWARD, Prize::GC_AWARD => Table::AWARDS,
            default => Table::CLASS_PLACEMENTS
        };

        return $table !== null && self::isEventSecretary(self::getEventPostID($table, $placementID));
    }

    //Event an entry, placement or award belongs to, 0 if it doesn't exist
    private static function getEventPostID(Table $table, int $id): int
    {
        global $wpdb;
        $query = QueryBuilder::create()->select([Table::REGISTRATIONS->getAlias().".event_post_id"])->from($table);

        $placementsTable = $table;
        if($table === Table::AWARDS){
            $placementsTable = Table::CHALLENGE_PLACEMENTS;
            $query->join("INNER", $placementsTable, [$table], ["id"], ["challenge_placement_id"]);
        }
        if($table !== Table::ENTRIES){
            $query->join("INNER", Table::ENTRIES, [$placementsTable], ["id"], ["entry_id"]);
        }

        $query->join("INNER", Table::REGISTRATIONS_ORDER, [Table::ENTRIES], ["id"], ["registration_order_id"])
              ->join("INNER", Table::REGISTRATIONS, [Table::REGISTRATIONS_ORDER], ["id"], ["registration_id"])
              ->where($table->getAlias(), "id", "=", $id);

        return (int) $wpdb->get_var($query->build());
    }
}
