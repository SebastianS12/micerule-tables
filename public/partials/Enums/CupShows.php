<?php

//The cup shows of a season as defined in the club rules, with the cups and trophies of the Year Book
enum CupShow: string{
    case LONDON = "london";
    case BRADFORD = "bradford";
    case SPRING = "spring";
    case SUMMER = "summer";
    case ANNUAL = "annual";

    public function getDisplayString(): string
    {
        return match($this) {
            self::LONDON => 'London Championship Show',
            self::BRADFORD => 'Bradford Championship Show',
            self::SPRING => 'Spring Cup Show',
            self::SUMMER => 'Summer Cup Show',
            self::ANNUAL => 'Annual Cup Show',
        };
    }

    //Club rules: spring is March to May, summer June to August, the Annual is in September
    public static function fromMonth(int $month): CupShow
    {
        return match(true) {
            $month <= 2 => self::BRADFORD,
            $month <= 5 => self::SPRING,
            $month <= 8 => self::SUMMER,
            $month === 9 => self::ANNUAL,
            default => self::LONDON,
        };
    }

    /** @return Cup[] cups of the show in this year */
    public function getCups(int $year): array
    {
        return array_values(array_filter($this->getAllCups(), fn($cup) => $cup->isAwardedIn($year)));
    }

    private function getAllCups(): array
    {
        $siamese = array("SP Siamese", "BP Siamese");
        $fox = array("Black Fox", "Blue Fox", "Chocolate Fox", "Lilac Fox");

        return match($this) {
            self::LONDON => array(
                new Cup("joe_wood_appreciation", "Joe Wood Appreciation Cup", "Best Tan", new CupCriteria(section: Section::TAN), from: 2023),
                new Cup("taro", "Taro Rose Bowl", "Best Satin", new CupCriteria(section: Section::SATIN), until: 2023),
                new Cup("hertfordshire", "Hertfordshire Cup", "Best Pink-Eyed White", new CupCriteria(section: Section::SELF, varieties: array("White (pink eye)")), until: 2023),
                //A Longhaired can be shown as satin as well
                new Cup("capstick", "Capstick Trophy", "Best Longhair", new CupCriteria(varieties: array("Longhaired", "Longhair Satin"))),
                new Cup("withington", "Withington Cup", "Best Black Self", new CupCriteria(section: Section::SELF, varieties: array("Black"))),
                new Cup("team", "Team Cup", "Team of Three"),
            ),
            self::BRADFORD => array(
                new Cup("aov_points", "AOV Points Cup", "Most Points Non-Self", isMostPoints: true),
                new Cup("argente", "Argente Shield No. 2", "Best Argente", new CupCriteria(section: Section::AOVS, varieties: array("Argente")), until: 2024),
                new Cup("argente", "Argente Shield No. 1", "Best Argente", new CupCriteria(section: Section::AOVS, varieties: array("Argente")), from: 2025),
                new Cup("siamese", "Siamese Shield", "Best Siamese", new CupCriteria(section: Section::AOVS, varieties: $siamese), until: 2024),
                new Cup("tuck", "Tuck Cup", "Best Other Variety to Best in Show", new CupCriteria(otherVarietyThanBIS: true)),
                new Cup("geo_barber", "Geo Barber Cup", "Best U/8 Weeks", new CupCriteria(age: "U8")),
                new Cup("roxby", "Roxby Rose Bowl", "Best Marked", new CupCriteria(section: Section::MARKED)),
                new Cup("stockport", "Stockport Cup", "Best Pink-Eyed White", new CupCriteria(section: Section::SELF, varieties: array("White (pink eye)"))),
                new Cup("mason", "T B Mason Memorial Cup", "Best in Show", new CupCriteria()),
                new Cup("zwaan", "T D Zwaan Cup", "Best in Show", new CupCriteria()),
                new Cup("val_brown", "Val Brown Tankard", "Best Silver Fox", new CupCriteria(section: Section::AOVS, varieties: $fox)),
                new Cup("war_memorial", "War Memorial Cup", "Best Opposite Age", new CupCriteria(oppositeAge: true)),
                new Cup("winifred_ward", "Winifred Ward Trophy", "Best Ladies’ Exhibit", new CupCriteria(byLady: true)),
            ),
            self::SPRING => array(
                new Cup("american", "American Cup", "Best AOV", new CupCriteria(section: Section::AOVS)),
                new Cup("dick_espley", "Dick Espley Shield", "Best Tan Exhibited by a Junior", new CupCriteria(section: Section::TAN, byJunior: true)),
                new Cup("jack_wormald", "Jack Wormald Memorial Shield", "Best Champagne", new CupCriteria(section: Section::SELF, varieties: array("Champagne"))),
                new Cup("self_blue", "Self Blue Shield", "Best Self Blue", new CupCriteria(section: Section::SELF, varieties: array("Blue"))),
                new Cup("self_longhair", "Self Longhair Cup", "Best Self Longhair", new CupCriteria(varieties: array("Longhaired", "Longhair Satin"), isDescribed: false)),
                new Cup("warkworth", "Warkworth Bowl", "Best Cream", new CupCriteria(section: Section::SELF, varieties: array("Cream"))),
            ),
            self::SUMMER => array(
                new Cup("charlie_beckett", "Charlie Beckett Memorial Shield", "Best Pink-Eyed Silver", new CupCriteria(section: Section::SELF, varieties: array("Silver"), pinkEyed: true)),
                new Cup("crystal", "Crystal Cup", "Best Dutch", new CupCriteria(section: Section::MARKED, varieties: array("Dutch"))),
                new Cup("douglas", "Douglas Cup No. 1", "Best U/8", new CupCriteria(age: "U8")),
                new Cup("joe_wood_memorial", "Joe Wood Memorial", "Best Chocolate or Champagne Tan", new CupCriteria(section: Section::TAN, varieties: array("Chocolate Tan", "Champagne Tan"))),
                new Cup("jubilee", "Jubilee Cup", "Best in Show", new CupCriteria()),
                new Cup("john_mackerill", "John Mackerill Trophy", "Best Himalayan", new CupCriteria(section: Section::AOVS, varieties: array("Himalayan"))),
                new Cup("non_self_longhair", "Non-Self Longhair Cup", "Best Non-Self Longhair", new CupCriteria(varieties: array("Longhaired", "Longhair Satin"), isDescribed: false)),
                new Cup("sable", "Sable Cup", "Best Sable", new CupCriteria(section: Section::AOVS, varieties: array("Sable"))),
                new Cup("taylor", "Taylor Trophy", "Best Chinchilla or Silver Fox", new CupCriteria(section: Section::AOVS, varieties: array_merge($fox, array("Chinchilla"))), until: 2024),
                new Cup("taylor", "Taylor Trophy", "Best Fox", new CupCriteria(section: Section::AOVS, varieties: $fox), from: 2025),
                new Cup("wrose_brow", "Wrose Brow Cup", "Best Blue", new CupCriteria(section: Section::SELF, varieties: array("Blue"))),
            ),
            self::ANNUAL => array(
                new Cup("coronation", "Coronation Cup", "Best Opposite Age in Show", new CupCriteria(oppositeAge: true)),
                new Cup("mendel", "Mendel Cup", "Best Type"),
                new Cup("woodiwiss", "Woodiwiss Bowl", "Best in Show", new CupCriteria()),
                new Cup("middleton", "Middleton Cup", "Best Red", new CupCriteria(section: Section::SELF, varieties: array("Red"))),
            ),
        };
    }
}
