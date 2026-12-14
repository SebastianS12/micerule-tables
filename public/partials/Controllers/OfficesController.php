<?php

//Adds the judge, Executive and office fields to the "admin" edit profile form of Profile Builder
class OfficesController{
    private const FORM_NAME = "admin";

    private static ?string $currentFormName = null;
    //Offices that couldn't be assigned when the form was saved
    private static array $takenOffices = array();

    private static function canEdit(?string $formName): bool
    {
        return $formName === self::FORM_NAME && current_user_can('administrator');
    }

    //hook: wppb_form_args_before_output, wppb_after_form_fields doesn't get the name of the form
    public static function rememberForm($formArgs): void
    {
        self::$currentFormName = $formArgs['form_name'] ?? null;
    }

    //hook: wppb_after_form_fields
    public static function appendFields($closingTag)
    {
        if(!self::canEdit(self::$currentFormName)) return $closingTag;

        wp_enqueue_script('editOffices');
        wp_enqueue_style('micerule-offices');

        return OfficesView::render(self::getEditedUserID(), self::$takenOffices).$closingTag;
    }

    //hook: wppb_edit_profile_success, Profile Builder has verified the nonce and the right to edit the user
    public static function saveFields($request, $formName, $userID): void
    {
        $userID = (int) $userID;
        if(!self::canEdit($formName) || (int) ($request['micerule_offices_user'] ?? 0) !== $userID || $userID === 0) return;

        OfficesService::setJudge($userID, isset($request['micerule_is_judge']));

        $selectedOffices = (array) ($request['micerule_offices'] ?? array());
        //The checkbox is disabled and not submitted if an office of the Executive is selected
        $selectedExecutiveOffices = array_filter(Office::cases(), fn($office) => $office->isExecutive() && in_array($office->value, $selectedOffices, true));
        if(count($selectedExecutiveOffices) === 0) OfficesService::setExecutiveFlag($userID, isset($request['micerule_is_executive']));

        foreach(Office::cases() as $office){
            if(!in_array($office->value, $selectedOffices, true)){
                OfficesService::unassign($userID, $office);
            }else if(!OfficesService::assign($userID, $office)){
                self::$takenOffices[] = $office;
            }
        }
    }

    //hook: delete_user, the account still exists
    public static function releaseOffices($userID): void
    {
        foreach(OfficesService::getOffices((int) $userID) as $office) OfficesService::unassign((int) $userID, $office);
    }

    //hook: wppb_edit_other_users_dropdown_query_args, administrators can hold an office as well
    public static function includeAdministrators($queryArgs, $formName)
    {
        if(self::canEdit($formName)) unset($queryArgs['role__not_in']);

        return $queryArgs;
    }

    //hook: wp_mail, the templates of other plugins don't process shortcodes
    public static function insertOfficerNames($mail)
    {
        foreach(array('subject', 'message') as $part){
            if(!isset($mail[$part]) || !is_string($mail[$part])) continue;

            $mail[$part] = preg_replace_callback('/\[officer [a-z_]+(?: with_title)?\]/', function($match) use ($part){
                $name = do_shortcode($match[0]);
                return ($part === 'subject') ? html_entity_decode($name, ENT_QUOTES) : $name; //subjects are plain text
            }, $mail[$part]);
        }

        return $mail;
    }

    //REST route
    public function unassign(string $office, int $userID): WP_REST_Response
    {
        $office = Office::tryFrom($office);
        if($office === null) return new WP_REST_Response("", 400);

        OfficesService::unassign($userID, $office);
        return new WP_REST_Response(array('hasFreeSeat' => OfficesService::hasFreeSeat($office)));
    }

    //Same user as Profile Builder edits
    private static function getEditedUserID(): int
    {
        $userID = absint($_GET['edit_user'] ?? 0);
        return ($userID > 0 && current_user_can('edit_user', $userID)) ? $userID : get_current_user_id();
    }
}
