<?php

class JudgesService{
    private JudgesRepository $judgesRepository;
    private JudgesSectionsRepository $judgesSectionsRepository;

    public function __construct(JudgesRepository $judgesRepository, JudgesSectionsRepository $judgesSectionsRepository)
    {
        $this->judgesRepository = $judgesRepository;
        $this->judgesSectionsRepository = $judgesSectionsRepository;
    }

    public function saveEventJudges(int $eventPostID, ?array $eventJudgesData): void
    {
        if(!isset($eventJudgesData)) return;

        $judgeCollection = $this->judgesRepository->getAll()->with([JudgeSectionModel::class], ['id'], ['judge_id'], [$this->judgesSectionsRepository])->groupByUniqueKey("judge_no");

        foreach ($eventJudgesData as $judgeNo => $judgeData) {
            if(!isset($judgeData['user_id'])) continue;

            $judgeModel = $judgeCollection[$judgeNo];
            if($judgeData['user_id'] === ""){
                if(isset($judgeModel)){
                    $this->judgesRepository->remove($judgeModel);
                }
                continue;
            }

            //"keep" is submitted for a judge without an account
            if($judgeData['user_id'] !== "keep"){
                $user = get_userdata((int) $judgeData['user_id']);
                if($user === false) continue;

                $judgeName = html_entity_decode($user->display_name, ENT_QUOTES);
                if(!isset($judgeModel)){
                    $judgeModel = JudgeModel::create($eventPostID, $judgeNo, $judgeName, $user->ID);
                }else if($judgeModel->user_id !== $user->ID){
                    $judgeModel->judge_name = $judgeName;
                    $judgeModel->user_id = $user->ID;
                }
            }

            if(isset($judgeModel)){
                $this->saveJudgeData($judgeModel, $judgeData);
            }
        }
    }

    private function saveJudgeData(JudgeModel $judgeModel, array $judgeData)
    {
            $judgeId = $this->judgesRepository->save($judgeModel);

            $judgeSections = $judgeModel->sections()->groupByUniqueKey("section");
            foreach(EventProperties::SECTIONNAMES as $sectionName){
                $judgeSectionModel = $judgeSections[strtolower($sectionName)];
                if(isset($judgeData['sections'][strtolower($sectionName)]) && $judgeData['sections'][strtolower($sectionName)] == "on"){
                    if(!isset($judgeSectionModel)){
                        $judgeSectionModel = JudgeSectionModel::create($judgeId, strtolower($sectionName));
                    }
                    $this->judgesSectionsRepository->save($judgeSectionModel);
                }else{
                    if(isset($judgeSectionModel)){
                        $this->judgesSectionsRepository->remove($judgeSectionModel);
                    }
                }
            }
        
            // if (isset($judgeData['partnership']) && $judgeData['partnership'] != "")
            //     self::saveJudgePartner($eventPostID, $judgeNo, $judgeData['partnership']);
            // else
            //     self::deleteJudgePartner($eventPostID, $judgeNo);
    }

    public function getJudgesString(Collection $judgeCollection): string
    {
        $judgesString = "";

        foreach($judgeCollection as $judgeModel){
            $judgesString .= $judgeModel->judge_name.", ";
        }
        rtrim($judgesString, ", ");

        return $judgesString;
    }
}