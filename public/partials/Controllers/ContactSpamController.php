<?php

/**
 * Additional spam check for the contact form (WPForms). Spam bots use services that solve captchas, but they don't know
 * that the form has separate fields for first and last name.
 *
 * Spam is stored in the spam folder of WPForms and doesn't send a notification, like spam found by its keyword filter.
 */
class ContactSpamController{
    private const SPAM_REASON = "Micerule Tables";

    //hook: wpforms_process_bypass_captcha, the fields have been processed and the checks of WPForms follow
    public static function checkEntry($isBypassed, $entry, $formData)
    {
        //Setting "Store spam entries in the database", without it the message would be rejected and lost
        if($isBypassed || is_user_logged_in() || empty($formData['settings']['store_spam_entries'])) return $isBypassed;

        $process = function_exists('wpforms') ? wpforms()->obj('process') : null;
        if(!is_object($process) || !property_exists($process, 'spam_reason') || !is_array($process->fields ?? null) || !empty($process->spam_reason)) return $isBypassed;

        if(self::isSpam($process->fields)){
            $process->spam_reason = self::SPAM_REASON;
            $process->spam_errors[$formData['id']]['footer'] = "Your message looks like spam.";
        }

        return $isBypassed;
    }

    public static function isSpam(array $fields): bool
    {
        foreach($fields as $field){
            $type = $field['type'] ?? "";
            if($type === 'name' && self::isSpamName((string) ($field['first'] ?? ""), (string) ($field['last'] ?? ""))) return true;
            if($type === 'textarea' && self::hasForumCode((string) ($field['value'] ?? ""))) return true;
        }

        return false;
    }

    private static function isSpamName(string $firstName, string $lastName): bool
    {
        $firstName = trim(html_entity_decode($firstName, ENT_QUOTES));
        $lastName = trim(html_entity_decode($lastName, ENT_QUOTES));
        if($firstName === "" || $lastName === "") return false;

        return mb_strtolower($firstName) === mb_strtolower($lastName) //JimmyAnaroUE JimmyAnaroUE
            || (preg_match('/\s/u', $firstName) && preg_match('/\s/u', $lastName)) //"Mia King" "Mia Nelson"
            || preg_match('/[\d_]/', $firstName.$lastName) //r_ocEl r_noEl
            || self::haveSameMarker($firstName, $lastName); //ArtembexGC VadimbexGC
    }

    //Two capital letters at the end of both names
    private static function haveSameMarker(string $firstName, string $lastName): bool
    {
        $pattern = '/\p{Ll}(\p{Lu}{2})$/u';

        return preg_match($pattern, $firstName, $firstMatch) && preg_match($pattern, $lastName, $lastMatch) && $firstMatch[1] === $lastMatch[1];
    }

    //[url=...] and #if[html]
    private static function hasForumCode(string $message): bool
    {
        return (bool) preg_match('/\[\/?(url|link)\b|#(end)?if\[/i', $message);
    }
}
