<?php

//Uses the markup of the Profile Builder checkbox fields
class OfficesView{
    public static function render(int $userID, array $takenOffices): string
    {
        $html = "<li class='wppb-form-field wppb-checkbox micerule-offices'>";
        $html .= "<input type='hidden' name='micerule_offices_user' value='".$userID."' data-executive-flag='".(OfficesService::hasExecutiveFlag($userID) ? "1" : "0")."'>";
        $html .= "<ul class='wppb-checkboxes'>";
        $html .= self::getCheckboxHtml("micerule_is_judge", "1", "Is judge", OfficesService::isJudge($userID));
        $html .= self::getCheckboxHtml("micerule_is_executive", "1", "Is on the Executive Committee", OfficesService::isExecutive($userID), OfficesService::holdsAnyOffice($userID));
        $html .= "</ul></li>";

        $html .= "<li class='wppb-form-field wppb-heading'><h4 class='extra_field_heading'>Offices</h4></li>";
        $html .= "<li class='wppb-form-field wppb-checkbox micerule-offices'>";
        foreach($takenOffices as $office){
            $html .= "<span class='wppb-form-error'>".esc_html($office->getDisplayString())." is already assigned to ".esc_html(self::getHolderNames($office)).".</span>";
        }
        $html .= "<ul class='wppb-checkboxes'>";
        foreach(Office::cases() as $office){
            $html .= self::getOfficeHtml($office, $userID);
        }
        $html .= "</ul></li>";

        return $html;
    }

    private static function getOfficeHtml(Office $office, int $userID): string
    {
        $isHolder = OfficesService::holdsOffice($userID, $office);
        $holdersHtml = "";
        foreach(OfficesService::getHolders($office) as $holder){
            if((int) $holder->ID === $userID) continue;

            $holdersHtml .= "<span class='office-holder'>".self::getName($holder);
            $holdersHtml .= " <button type='button' class='unassign-office' data-office='".$office->value."' data-user-id='".(int) $holder->ID."'>Unassign</button></span>";
        }

        return self::getCheckboxHtml("micerule_offices[]", $office->value, $office->getDisplayString(), $isHolder, !$isHolder && !OfficesService::hasFreeSeat($office), $holdersHtml);
    }

    private static function getCheckboxHtml(string $name, string $value, string $label, bool $checked, bool $disabled = false, string $suffixHtml = ""): string
    {
        $id = "micerule-".sanitize_html_class($name)."-".$value;
        $html = "<li><input type='checkbox' class='custom_field_checkbox' id='".$id."' name='".$name."' value='".$value."'".($checked ? " checked" : "").($disabled ? " disabled" : "").">";
        $html .= "<label for='".$id."' class='wppb-rc-value'>".esc_html($label)."</label>".$suffixHtml."</li>";

        return $html;
    }

    private static function getHolderNames(Office $office): string
    {
        return implode(", ", array_map(fn($holder) => html_entity_decode($holder->display_name, ENT_QUOTES), OfficesService::getHolders($office)));
    }

    private static function getName(WP_User $user): string
    {
        return esc_html(html_entity_decode($user->display_name, ENT_QUOTES));
    }
}
