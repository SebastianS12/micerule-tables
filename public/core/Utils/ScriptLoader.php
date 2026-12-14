<?php

class ScriptLoader{
    private static array $showScripts = array();

    //Scripts are registered for every page, but only loaded by the shortcodes that need them
    public function register(bool $createNonce, Script $script): void
    {
        $path = "public/js/".$script->fileName.".js";
        $version = $script->version ?: filemtime(plugin_dir_path(dirname(__FILE__, 3)).$path);
        wp_register_script($script->handle, plugin_dir_url("")."micerule-tables/".$path, $script->deps, $version, $script->args);
        self::$showScripts[] = $script->handle;

        if($createNonce){
            wp_localize_script($script->handle,'miceruleApi', array(
                'eventPostID' => get_the_ID(),
                'nonce'    => wp_create_nonce('wp_rest'),
            ));
        }
    }

    public function registerScripts(): void
    {
        Libraries::register();
        require_once plugin_dir_path(dirname(__FILE__)).'Utils/scripts.php';
        //The scripts use $, which WordPress doesn't define
        wp_add_inline_script('route', "window.$ = window.$ || jQuery;", 'before');
    }

    //Used by the event and location pages
    public static function enqueueShowScripts(): void
    {
        foreach(self::$showScripts as $handle){
            wp_enqueue_script($handle);
        }
        wp_enqueue_style('micerule-select2');
        wp_enqueue_style('micerule-modal');
    }
}
