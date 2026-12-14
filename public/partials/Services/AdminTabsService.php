<?php

class AdminTabsService{
    public function prepareViewModel(int $eventPostID, ShowOptionsService $showOptionsService, JudgeDataLoader $judgeDataLoader, ): AdminTabsViewModel
    {
        $showOptions = $showOptionsService->getShowOptions(new ShowOptionsRepository(), LocationHelper::getIDFromEventPostID($eventPostID));
        $judgeDataLoader->load(new JudgesRepository($eventPostID));

        $canViewAllTabs = PermissionHelper::isLocSecOrAdmin(LocationHelper::getIDFromEventPostID($eventPostID));
        $canViewShowReportTab = $showOptions->allow_online_registrations && is_user_logged_in() && ($canViewAllTabs || PermissionHelper::canViewShowReport($judgeDataLoader->getCollection()));
        $viewModel = new AdminTabsViewModel($eventPostID, $canViewShowReportTab, $canViewAllTabs);
        
        return $viewModel;
    }
}