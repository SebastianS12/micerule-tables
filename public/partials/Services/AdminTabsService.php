<?php

class AdminTabsService{
    public function prepareViewModel(int $eventPostID, ShowOptionsService $showOptionsService, JudgeDataLoader $judgeDataLoader, ): AdminTabsViewModel
    {
        $locationID = LocationHelper::getIDFromEventPostID($eventPostID);
        $showOptions = $showOptionsService->getShowOptions(new ShowOptionsRepository(), $locationID);
        $judgeDataLoader->load(new JudgesRepository($eventPostID));

        $canViewAllTabs = PermissionHelper::isLocSecOrAdmin($locationID);
        //The tabs need the classes, new locations don't have any
        $hasClasses = count((new ChallengeIndexRepository($locationID))->getAll()) > 0;
        $canViewShowReportTab = $hasClasses && $showOptions->allow_online_registrations && is_user_logged_in() && ($canViewAllTabs || PermissionHelper::canViewShowReport($judgeDataLoader->getCollection()));
        $viewModel = new AdminTabsViewModel($eventPostID, $canViewShowReportTab, $canViewAllTabs);
        
        return $viewModel;
    }
}