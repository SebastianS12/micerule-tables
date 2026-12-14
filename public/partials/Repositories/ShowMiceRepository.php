<?php

class ShowMiceRepository{
    private int $eventPostID;

    public function __construct(int $eventPostID)
    {
        $this->eventPostID = $eventPostID;
    }

    //All mice that were shown. Optional classes are not part of the competition for the cups
    public function getAll(): array
    {
        $query = QueryBuilder::create()
                                ->select([Table::ENTRIES->getAlias().".id", "user_name", "variety_name", "class_name", "section", "age", Table::CLASS_INDICES->getAlias().".id AS class_index_id"])
                                ->from(Table::ENTRIES)
                                ->join("INNER", Table::REGISTRATIONS_ORDER, [Table::ENTRIES], ["id"], ["registration_order_id"])
                                ->join("INNER", Table::REGISTRATIONS, [Table::REGISTRATIONS_ORDER], ["id"], ["registration_id"])
                                ->join("INNER", Table::CLASS_INDICES, [Table::REGISTRATIONS], ["id"], ["class_index_id"])
                                ->join("INNER", Table::CLASSES, [Table::CLASS_INDICES], ["id"], ["class_id"])
                                ->where(Table::REGISTRATIONS->getAlias(), "event_post_id", "=", $this->eventPostID)
                                ->where(Table::ENTRIES->getAlias(), "absent", "=", 0)
                                ->where(Table::CLASSES->getAlias(), "section", "!=", Section::OPTIONAL->value)
                                ->build();

        global $wpdb;
        $places = $this->getPlaces();
        return array_map(fn($row) => new ShowMouse(
            wp_unslash($row['user_name']),
            $row['variety_name'],
            $row['class_name'],
            $row['section'],
            $row['age'],
            (int) $row['class_index_id'],
            ...($places[$row['id']] ?? array())
        ), $wpdb->get_results($query, ARRAY_A) ?? array());
    }

    //Everyone who entered a mouse in the junior class
    public function getJuniorNames(): array
    {
        $query = QueryBuilder::create()
                                ->select(["DISTINCT user_name"])
                                ->from(Table::REGISTRATIONS_JUNIOR)
                                ->join("INNER", Table::REGISTRATIONS, [Table::REGISTRATIONS_JUNIOR], ["id"], ["registration_id"])
                                ->where(Table::REGISTRATIONS->getAlias(), "event_post_id", "=", $this->eventPostID)
                                ->build();

        global $wpdb;
        return array_map('wp_unslash', $wpdb->get_col($query));
    }

    //entry id => named arguments of ShowMouse
    private function getPlaces(): array
    {
        $places = array();
        $challengePlacements = array();
        foreach(array(new ClassPlacementDAO(), new ChallengePlacementDAO()) as $placementDAO){
            foreach($placementDAO->getAll($this->eventPostID) ?? array() as $row){
                $name = match(Prize::from((int) $row['prize'])){
                    Prize::STANDARD => "classPlace",
                    Prize::SECTION => "sectionPlace",
                    Prize::GRANDCHALLENGE => "grandPlace",
                    default => null,
                };
                if($name === null) continue;

                $places[$row['entry_id']][$name] = (int) $row['placement'];
                if($placementDAO instanceof ChallengePlacementDAO) $challengePlacements[$row['id']] = $row['entry_id'];
            }
        }

        foreach((new AwardsRepository($this->eventPostID))->getAll() as $award){
            $entryID = $challengePlacements[$award->challenge_placement_id] ?? null;
            if($entryID === null) continue;

            $places[$entryID][($award->prize === Prize::GC_AWARD) ? "grandAward" : "sectionAward"] = $award->award->value;
        }

        return $places;
    }
}
