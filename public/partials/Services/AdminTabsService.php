<?php

class AdminTabsService{
    public function prepareViewModel(int $eventPostID, ShowOptionsService $showOptionsService, JudgeDataLoader $judgeDataLoader, ): AdminTabsViewModel
    {
        $locationID = LocationHelper::getIDFromEventPostID($eventPostID);
        $showOptions = $showOptionsService->getShowOptions(new ShowOptionsRepository(), $locationID);
        $judgeDataLoader->load(new JudgesRepository($eventPostID));

        $canViewAllTabs = PermissionHelper::isLocSecOrAdmin($locationID);
        $canViewShowReportTab = self::hasAllChallenges((new ChallengeIndexRepository($locationID))->getAll()) && $showOptions->allow_online_registrations && is_user_logged_in() && ($canViewAllTabs || PermissionHelper::canViewShowReport($judgeDataLoader->getCollection()));
        $viewModel = new AdminTabsViewModel($eventPostID, $canViewShowReportTab, $canViewAllTabs);
        
        return $viewModel;
    }

    //The tabs need the challenges of all sections. New locations don't have any or only the Grand Challenge until classes are added
    public static function hasAllChallenges(Collection $challengeIndices): bool
    {
        $sections = array();
        foreach($challengeIndices as $challengeIndex){
            $sections[] = ($challengeIndex->challenge_name === EventProperties::GRANDCHALLENGE) ? Section::GRAND_CHALLENGE->value : $challengeIndex->section;
        }
        $requiredSections = array_map(fn($section) => $section->value, array(...Section::standardClasses(), Section::GRAND_CHALLENGE));

        return count(array_diff($requiredSections, $sections)) === 0;
    }
}