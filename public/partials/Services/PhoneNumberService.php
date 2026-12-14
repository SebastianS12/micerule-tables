<?php

//Phone numbers are stored the way members typed them, this only changes how they are displayed
class PhoneNumberService{
    private const PROFILE_FIELDS = array('phone', 'mobile');

    //07123456789 and 07123 456789 => 07123-456789
    public static function format(string $number): string
    {
        $number = trim($number);
        //Two numbers in one field, remarks etc.
        if(!preg_match('/^\+?[\d\s()\-]+$/', $number)) return $number;

        $digits = preg_replace('/\D/', '', $number);
        $isComplete = strlen($digits) === 11 || (strlen($digits) === 10 && str_starts_with($digits, "01"));
        if(!str_starts_with($number, "+") && str_starts_with($digits, "0") && !str_starts_with($digits, "00") && $isComplete){
            if(str_starts_with($digits, "02")) return preg_replace('/^(\d{3})(\d{4})(\d+)$/', '$1-$2-$3', $digits); //020-7946-0000
            if(preg_match('/^01(1|\d1)/', $digits)) return preg_replace('/^(\d{4})(\d{3})(\d+)$/', '$1-$2-$3', $digits); //0121-496-0000
            return preg_replace('/^(\d{5})(\d+)$/', '$1-$2', $digits);
        }

        return preg_replace('/[\s\-]+/', '-', $number);
    }

    //Not every browser breaks a line after a dash between two digits
    public static function getHtml(string $number): string
    {
        return str_replace("-", "-<wbr>", esc_html(self::format($number)));
    }

    //hook: wppb_userlisting_user_meta_value, member listings and map of Profile Builder
    public static function formatUserListingValue($value, $fieldName)
    {
        return (in_array($fieldName, self::PROFILE_FIELDS, true) && is_string($value)) ? self::format($value) : $value;
    }
}
