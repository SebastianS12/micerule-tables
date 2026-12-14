<?php

/**
 * "User to edit" select of Profile Builder on the tabs of Paid Member Subscriptions.
 * Both tabs already show the user of the parameter edit_user, there is only no way to select one.
 */
class AccountTabsController{
    private const TABS = array('subscriptions', 'payments');

    //hook: pms_member_account_before_subscriptions_tab, pms_member_account_before_payments_tab
    public static function showUserSelect($activeTab): void
    {
        if(!current_user_can('edit_users') || !self::loadFormCreator()) return;

        wp_enqueue_script('wppb_select_user_to_edit_js', WPPB_PLUGIN_URL.'assets/js/select-user-to-edit.js', array('jquery'), PROFILE_BUILDER_VERSION, true);
        wp_enqueue_style('micerule-account-tabs');

        Profile_Builder_Form_Creator::wppb_edit_profile_select_user_to_edit($activeTab, 0, 'edit_profile', false);
    }

    //hook: wppb_edit_other_users_dropdown_query_args, otherwise the select would show "Select User" next to the data of an administrator
    public static function includeAdministrators($queryArgs, $formName)
    {
        if(in_array($formName, self::TABS, true)) unset($queryArgs['role__not_in']);

        return $queryArgs;
    }

    //hook: pms_output_subscription_plan_action_..., the links lose edit_user and would be applied to the own account
    public static function hideActionOfOtherUser($actionHtml)
    {
        return self::isOtherUser() ? "" : $actionHtml;
    }

    //hook: pms_output_subscription_plan_action_abandon, the only action every subscription has
    public static function replaceActionOfOtherUser($actionHtml, $subscriptionPlan, $subscription)
    {
        if(!self::isOtherUser()) return $actionHtml;
        if(!current_user_can('manage_options') || empty($subscription['id'])) return "";

        $url = add_query_arg(array('page' => 'pms-members-page', 'subpage' => 'edit_subscription', 'subscription_id' => (int) $subscription['id']), admin_url('admin.php'));
        return "<a class='pms-account-subscription-action-link' href='".esc_url($url)."'>Edit</a>";
    }

    private static function isOtherUser(): bool
    {
        return (int) pms_get_current_user_id() !== get_current_user_id();
    }

    //Profile Builder only loads the class on pages with one of its forms
    private static function loadFormCreator(): bool
    {
        if(!defined('WPPB_PLUGIN_DIR')) return false;

        $file = WPPB_PLUGIN_DIR.'/front-end/class-formbuilder.php';
        if(!class_exists('Profile_Builder_Form_Creator') && file_exists($file)) include_once $file;

        return is_callable(array('Profile_Builder_Form_Creator', 'wppb_edit_profile_select_user_to_edit'));
    }
}
