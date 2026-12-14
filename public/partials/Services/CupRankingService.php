<?php

/**
 * Works out the cup winners from the results of an online show.
 * Judges only compare some of the mice directly, so there isn't a ranking of the whole show. A cup only gets a winner
 * if the results leave one fancier, the others are returned as candidates.
 */
class CupRankingService{
    private array $mice;
    private ?ShowMouse $bestInShow;
    private array $breedSections;
    private array $juniors;
    private array $titles;
    //index of a mouse => indices of all mice that are known to be worse
    private array $beaten;

    /**
     * @param ShowMouse[] $mice
     * @param array $breedSections name of a variety => section. Mice whose variety wasn't entered have the name of their class
     * @param array $juniors fancier names
     * @param array $titles fancier name => title in capital letters
     */
    public function __construct(array $mice, array $breedSections, array $juniors, array $titles)
    {
        $this->mice = array_values($mice);
        $this->breedSections = $breedSections;
        $this->juniors = $juniors;
        $this->titles = $titles;
        $this->bestInShow = null;
        foreach($this->mice as $mouse){
            if($mouse->grandAward === ShowMouse::BIS) $this->bestInShow = $mouse;
        }
        $this->compareMice();
    }

    public function hasResults(): bool
    {
        return $this->bestInShow !== null;
    }

    public function suggest(Cup $cup): CupSuggestion
    {
        if(!$this->hasResults()) return new CupSuggestion();
        if($cup->isMostPoints) return $this->getMostPoints();
        if($cup->criteria === null) return new CupSuggestion();

        $competing = array();
        $possible = array();
        foreach($this->mice as $index => $mouse){
            $meetsCriteria = $this->meetsCriteria($mouse, $cup->criteria);
            if($meetsCriteria === true) $competing[] = $index;
            if($meetsCriteria === null) $possible[] = $index;
        }

        if(count($competing) === 0 && count($possible) === 0) return new CupSuggestion(CupSuggestion::NOBODY);

        $best = $this->getBest($competing);
        //The winner of the other age is the best other variety, the runner-up of the Best in Show wasn't compared with it
        if($cup->criteria->otherVarietyThanBIS){
            $bestOppositeAge = array_filter($best, fn($index) => $this->mice[$index]->grandAward === ShowMouse::BOA);
            if(count($bestOppositeAge) > 0) $best = array_values($bestOppositeAge);
        }
        //Mice that might compete as well, unless they are worse anyway. Varieties are often only entered for placed mice
        foreach($possible as $index){
            if(count($best) > 0 && !$this->mice[$index]->isPlaced()) continue;
            if(!$this->isBeatenByOneOf($index, $best)) $best[] = $index;
        }

        $fancierNames = array_unique(array_map(fn($index) => $this->mice[$index]->fancierName, $best));
        if(count($fancierNames) === 1 && count($competing) > 0) return new CupSuggestion($fancierNames[0]);

        return new CupSuggestion(null, array_map(fn($index) => $this->describe($this->mice[$index]), array_values(array_filter($best, fn($index) => $this->mice[$index]->isPlaced() || in_array($index, $competing, true)))));
    }

    //Null if the results don't tell
    private function meetsCriteria(ShowMouse $mouse, CupCriteria $criteria): ?bool
    {
        $results = array(true);
        if($criteria->section !== null) $results[] = $mouse->section === $criteria->section->value;
        if($criteria->age !== null) $results[] = $mouse->age === $criteria->age;
        if($criteria->oppositeAge) $results[] = $mouse->age !== $this->bestInShow->age;
        if($criteria->otherVarietyThanBIS) $results[] = $mouse->varietyName !== $this->bestInShow->varietyName;
        if($criteria->byJunior) $results[] = in_array($mouse->fancierName, $this->juniors, true);
        if($criteria->byLady) $results[] = match($this->titles[$mouse->fancierName] ?? ""){
            "MRS", "MISS", "MS" => true,
            "MR" => false,
            default => null,
        };
        if(count($criteria->varieties) > 0){
            $isVariety = $this->isOneOfVarieties($mouse, $criteria);
            $results[] = $isVariety;
            if($isVariety !== false && !$criteria->isDescribed) $results[] = null;
        }
        if($criteria->pinkEyed !== null) $results[] = $this->isPinkEyed($mouse, $criteria->pinkEyed);

        if(in_array(false, $results, true)) return false;
        return in_array(null, $results, true) ? null : true;
    }

    private function isOneOfVarieties(ShowMouse $mouse, CupCriteria $criteria): ?bool
    {
        if(in_array($mouse->varietyName, $criteria->varieties, true)) return true;
        if(isset($this->breedSections[$mouse->varietyName])) return false;

        //The variety wasn't entered, the class has to tell
        foreach($criteria->varieties as $variety){
            if(($this->breedSections[$variety] ?? null) !== $mouse->section) continue;

            if(self::isClassOfVariety($mouse->className, $variety)) return null;
            //"BE Self Satin" is for the colours of the selfs
            if($mouse->section === Section::SATIN->value && preg_match('/\bself\b/i', $mouse->className)) continue;
            $hasOwnClass = count(array_filter($this->getClassNames($mouse->section), fn($className) => self::isClassOfVariety($className, $variety))) > 0;
            if(!$hasOwnClass && !$this->isClassOfVarieties($mouse->className, $mouse->section)) return null;
        }

        return false;
    }

    private function isClassOfVarieties(string $className, string $section): bool
    {
        return count(array_filter(array_keys($this->breedSections, $section, true), fn($variety) => self::isClassOfVariety($className, $variety))) > 0;
    }

    //"Fox / Chinchilla" and "Cham / Fawn" are classes of a Black Fox and a Champagne. "AOC Black Eyed Tan" is for any other tan
    private static function isClassOfVariety(string $className, string $variety): bool
    {
        if(preg_match('/^(AOC|AOV|PE|BE)\b|\beyed\b/i', $className)) return false;

        $getWords = fn($name) => preg_split('/[^A-Za-z]+/', preg_replace('/\(.*\)/', '', $name), -1, PREG_SPLIT_NO_EMPTY);
        $varietyWords = array_diff($getWords($variety), array("Tan", "Satin", "Marked"));
        foreach($getWords($className) as $word){
            if(strlen($word) > 2 && stripos(end($varietyWords), $word) === 0) return true;
        }

        return false;
    }

    private function getClassNames(string $section): array
    {
        return array_unique(array_map(fn($mouse) => $mouse->className, array_filter($this->mice, fn($mouse) => $mouse->section === $section)));
    }

    private function isPinkEyed(ShowMouse $mouse, bool $pinkEyed): ?bool
    {
        if(preg_match('/\bPE\b|\bpink/i', $mouse->className)) return $pinkEyed;
        if(preg_match('/\bBE\b|\bblack eye/i', $mouse->className)) return !$pinkEyed;
        return null;
    }

    private function getMostPoints(): CupSuggestion
    {
        $points = array();
        foreach($this->mice as $mouse){
            if($mouse->section === Section::SELF->value || ($mouse->grandAward === null && $mouse->sectionAward === null)) continue;

            $points[$mouse->fancierName] ??= 0;
            $points[$mouse->fancierName] += match($mouse->grandAward){ShowMouse::BIS => 4, ShowMouse::BOA => 3, default => 0};
            $points[$mouse->fancierName] += match($mouse->sectionAward){ShowMouse::BIS => 2, ShowMouse::BOA => 1, default => 0};
        }
        if(count($points) === 0) return new CupSuggestion();

        $winners = array_keys($points, max($points), true);
        if(count($winners) === 1) return new CupSuggestion($winners[0]);
        return new CupSuggestion(null, array_map(fn($name) => $name." (".max($points)." points)", $winners));
    }

    //Indices of the mice that aren't known to be worse than another one of them
    private function getBest(array $indices): array
    {
        $best = array_values(array_filter($indices, fn($index) => !$this->isBeatenByOneOf($index, $indices)));
        if(count($best) < 2) return $best;

        //The judges didn't compare the rest, the mouse that came further is the better one
        $rounds = array_map(fn($index) => self::getRound($this->mice[$index]), $best);
        return array_values(array_filter($best, fn($index) => self::getRound($this->mice[$index]) === max($rounds)));
    }

    private static function getRound(ShowMouse $mouse): int
    {
        return match(true){
            $mouse->grandPlace !== null => 3,
            $mouse->sectionPlace !== null => 2,
            $mouse->classPlace === 1 => 1,
            default => 0,
        };
    }

    private function isBeatenByOneOf(int $index, array $others): bool
    {
        foreach($others as $other){
            if(isset($this->beaten[$other][$index])) return true;
        }

        return false;
    }

    private function compareMice(): void
    {
        $this->beaten = array();
        foreach($this->mice as $index => $mouse){
            $this->beaten[$index] = array();
            foreach($this->mice as $otherIndex => $other){
                if($index !== $otherIndex && self::isBetter($mouse, $other)) $this->beaten[$index][$otherIndex] = true;
            }
        }

        //A mouse also beats the mice that were beaten by a mouse it has beaten
        foreach(array_keys($this->mice) as $via){
            foreach(array_keys($this->mice) as $index){
                if(isset($this->beaten[$index][$via])) $this->beaten[$index] += $this->beaten[$via];
            }
        }
    }

    //Only if both took part in the same competition
    private static function isBetter(ShowMouse $mouse, ShowMouse $other): bool
    {
        if($mouse->grandAward === ShowMouse::BIS) return true;
        if($other->grandAward === ShowMouse::BIS) return false;

        $sameSection = $mouse->section === $other->section;
        if($sameSection && $mouse->sectionAward === ShowMouse::BIS) return true;
        if($sameSection && $other->sectionAward === ShowMouse::BIS) return false;
        if($mouse->age !== $other->age) return false;

        if($mouse->grandPlace !== $other->grandPlace) return self::isHigherPlace($mouse->grandPlace, $other->grandPlace);
        if($sameSection && $mouse->sectionPlace !== $other->sectionPlace) return self::isHigherPlace($mouse->sectionPlace, $other->sectionPlace);
        return $mouse->classIndexID === $other->classIndexID && self::isHigherPlace($mouse->classPlace, $other->classPlace);
    }

    private static function isHigherPlace(?int $place, ?int $otherPlace): bool
    {
        return $place !== null && ($otherPlace === null || $place < $otherPlace);
    }

    private function describe(ShowMouse $mouse): string
    {
        return $mouse->fancierName." (".$mouse->varietyName.", ".$mouse->age.")";
    }
}

class CupSuggestion{
    //Nobody showed a mouse for the cup
    public const NOBODY = "none";

    /**
     * @param ?string $winner fancier name, NOBODY or null if the results don't show the winner
     * @param string[] $candidates description of the mice that could have won
     */
    public function __construct(
        public readonly ?string $winner = null,
        public readonly array $candidates = array()
    ){}
}
