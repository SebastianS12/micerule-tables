<?php

//Additions to the user listings of Profile Builder
class UserListingController{
    //Can be selected as "Default Sorting Criteria" of a listing
    private const LIFE_MEMBERS_FIRST = "micerule_life_members_first";

    //hook: wppb_default_sorting_criteria
    public static function addSortingCriteria($criteria)
    {
        $criteria[] = "%Life members first, then last name%".self::LIFE_MEMBERS_FIRST;

        return $criteria;
    }

    //hook: wppb_userlisting_user_query_args, Profile Builder passes the criteria as meta key
    public static function setQueryArgs($args)
    {
        if(($args['meta_key'] ?? "") !== self::LIFE_MEMBERS_FIRST) return $args;

        $args['meta_key'] = 'last_name';
        $args['orderby'] = 'meta_value';
        $args[self::LIFE_MEMBERS_FIRST] = true;

        return $args;
    }

    //hook: pre_user_query, WP_User_Query can't sort by role
    public static function sortLifeMembersFirst($query): void
    {
        if(!$query->get(self::LIFE_MEMBERS_FIRST)) return;

        global $wpdb;
        $roleConditions = array_map(
            fn($role) => $wpdb->prepare("life.meta_value LIKE %s", '%'.$wpdb->esc_like('"'.$role.'"').'%'),
            EventUser::lifeMemberShipRoles
        );
        $isLifeMember = $wpdb->prepare(
            "EXISTS (SELECT 1 FROM {$wpdb->usermeta} life WHERE life.user_id = {$wpdb->users}.ID AND life.meta_key = %s",
            $wpdb->get_blog_prefix().'capabilities'
        )." AND (".implode(" OR ", $roleConditions)."))";
        $firstName = "(SELECT first.meta_value FROM {$wpdb->usermeta} first WHERE first.user_id = {$wpdb->users}.ID AND first.meta_key = 'first_name' LIMIT 1)";

        $lastName = preg_replace('/^\s*ORDER BY\s+/i', "", $query->query_orderby);
        $query->query_orderby = "ORDER BY ".$isLifeMember." DESC, ".$lastName.", ".$firstName." ASC";
    }

    //hook: wppb_userlisting_get_merge_tags, {{member_since}}
    public static function addMergeTags($mergeTags, $type = "")
    {
        if($type !== 'sort') $mergeTags[] = array('name' => 'member_since', 'type' => 'member_since', 'label' => 'Member Since (Year)');

        return $mergeTags;
    }

    //hook: mustache_variable_member_since
    public static function getMemberSince($value, $name, $children, $extraInfo)
    {
        $user = get_userdata((int) ($extraInfo['user_id'] ?? 0));

        return $user ? substr($user->user_registered, 0, 4) : $value;
    }
}
