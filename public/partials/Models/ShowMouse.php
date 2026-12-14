<?php

//An entry of an online show with everything it won
class ShowMouse{
    public const BIS = "BIS";
    public const BOA = "BOA";

    //Places are null if the mouse wasn't placed
    public function __construct(
        public readonly string $fancierName,
        public readonly string $varietyName,
        public readonly string $className,
        public readonly string $section,
        public readonly string $age,
        public readonly int $classIndexID,
        public readonly ?int $classPlace = null,
        public readonly ?int $sectionPlace = null,
        public readonly ?int $grandPlace = null,
        public readonly ?string $sectionAward = null,
        public readonly ?string $grandAward = null
    ){}

    public function withAward(string $name, string $award): ShowMouse
    {
        return new self(...array_merge(get_object_vars($this), array($name => $award)));
    }

    public function isPlaced(): bool
    {
        return $this->classPlace !== null || $this->sectionPlace !== null || $this->grandPlace !== null;
    }
}
