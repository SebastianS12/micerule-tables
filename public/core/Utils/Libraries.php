<?php

/**
 * Third party libraries. Only registered here, pages load them as dependency of the scripts that use them.
 */
class Libraries{
    public static function register(): void
    {
        $cdnjs = "https://cdnjs.cloudflare.com/ajax/libs/";
        $jsdelivr = "https://cdn.jsdelivr.net/npm/";

        self::registerLibrary('micerule-select2', $jsdelivr."select2@4.1.0-beta.1/dist/js/select2.min.js", $jsdelivr."select2@4.1.0-beta.1/dist/css/select2.min.css");
        self::registerLibrary('micerule-flatpickr', $jsdelivr."flatpickr@4.6.13/dist/flatpickr.min.js", $jsdelivr."flatpickr@4.6.13/dist/flatpickr.min.css");
        self::registerLibrary('micerule-modal', $cdnjs."jquery-modal/0.9.1/jquery.modal.min.js", $cdnjs."jquery-modal/0.9.1/jquery.modal.min.css");
        self::registerLibrary('micerule-google-charts', "https://www.gstatic.com/charts/loader.js");
        //The widgets itself are part of WordPress, only the theme is missing
        wp_register_style('micerule-jquery-ui', "https://ajax.googleapis.com/ajax/libs/jqueryui/1.13.2/themes/smoothness/jquery-ui.css", array(), null);
    }

    private static function registerLibrary(string $handle, string $scriptURL, ?string $styleURL = null): void
    {
        wp_register_script($handle, $scriptURL, array('jquery'), null);
        if($styleURL !== null) wp_register_style($handle, $styleURL, array(), null);
    }
}
