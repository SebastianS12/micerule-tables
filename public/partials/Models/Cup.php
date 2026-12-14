<?php

//A cup or trophy of a cup show
class Cup{
    /**
     * @param ?CupCriteria $criteria the best mouse that meets them wins the cup. Null if the results don't show the winner
     * @param ?int $from year of the first show the cup was awarded at
     * @param ?int $until year of the last show the cup was awarded at
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $represents,
        public readonly ?CupCriteria $criteria = null,
        public readonly bool $isMostPoints = false,
        public readonly ?int $from = null,
        public readonly ?int $until = null
    ){}

    public function isAwardedIn(int $year): bool
    {
        return ($this->from === null || $year >= $this->from) && ($this->until === null || $year <= $this->until);
    }
}

//All given criteria have to be met, without any every mouse competes
class CupCriteria{
    /**
     * @param array $varieties names of the breed table, all of them belong to the same section
     * @param ?bool $pinkEyed for varieties that exist with both eye colours
     * @param bool $isDescribed false if the breed table doesn't tell the mice of this cup apart
     */
    public function __construct(
        public readonly ?Section $section = null,
        public readonly array $varieties = array(),
        public readonly ?string $age = null,
        public readonly ?bool $pinkEyed = null,
        public readonly bool $byJunior = false,
        public readonly bool $byLady = false,
        public readonly bool $oppositeAge = false,
        public readonly bool $otherVarietyThanBIS = false,
        public readonly bool $isDescribed = true
    ){}
}
