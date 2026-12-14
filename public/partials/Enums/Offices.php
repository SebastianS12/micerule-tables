<?php

//Officers as defined in the club rules, in the order they are listed
enum Office: string{
    case PRESIDENT = "president";
    case CHAIRMAN = "chairman";
    case VICE_PRESIDENT = "vice_president";
    case SECRETARY = "secretary";
    case TREASURER = "treasurer";
    case CUP_SECRETARY = "cup_secretary";
    case SCRUTINEER = "scrutineer";
    case WEBMASTER = "webmaster";
    case SOCIAL_MEDIA_OFFICER = "social_media_officer";

    public function getDisplayString(): string
    {
        return match($this) {
            self::PRESIDENT => 'President',
            self::CHAIRMAN => 'Chairman',
            self::VICE_PRESIDENT => 'Vice-President',
            self::SECRETARY => 'Secretary',
            self::TREASURER => 'Treasurer',
            self::CUP_SECRETARY => 'Cup Secretary',
            self::SCRUTINEER => 'Scrutineer',
            self::WEBMASTER => 'Webmaster',
            self::SOCIAL_MEDIA_OFFICER => 'Social Media Officer',
        };
    }

    //Everyone who holds one of these offices is on the Executive Committee
    public function isExecutive(): bool
    {
        return $this !== self::SCRUTINEER;
    }

    //How many members can hold the office at the same time
    public function getSeats(): int
    {
        return ($this === self::VICE_PRESIDENT) ? 2 : 1;
    }
}
