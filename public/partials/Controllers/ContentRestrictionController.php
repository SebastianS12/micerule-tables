<?php

/**
 * Paid Member Subscriptions cleans the messages of restricted pages before it removes the slashes WordPress adds to
 * all form data. Every time the page is saved class="login-box" becomes class="&quot;login-box&quot;".
 */
class ContentRestrictionController{
    private const META_KEYS = array('pms-content-restrict-message-logged_out', 'pms-content-restrict-message-non_members');

    public static function getSanitizeHooks(): array
    {
        return array_map(fn($key) => "sanitize_post_meta_".$key, self::META_KEYS);
    }

    //hook: sanitize_post_meta_..., the same cleaning applied to the submitted message without slashes
    public static function restoreMessage($value, $metaKey)
    {
        if(!in_array($metaKey, self::META_KEYS, true) || !isset($_POST[$metaKey]) || !is_string($_POST[$metaKey])) return $value;

        return wp_kses_post(wp_unslash($_POST[$metaKey]));
    }
}
