<?php

//Icon files in the breed icons folder
class BreedIcons{
    const EXTENSIONS = array('svg', 'png');

    public static function getAll(): array
    {
        $fileNames = array();
        foreach((array) scandir(BREED_ICONS_DIR) as $fileName){
            if(self::isIcon($fileName)) $fileNames[] = $fileName;
        }

        return $fileNames;
    }

    public static function getUnused(): array
    {
        return array_values(array_diff(self::getAll(), self::getUsed()));
    }

    //Compares file names, the stored urls can belong to another domain (staging/live)
    private static function getUsed(): array
    {
        global $wpdb;
        $iconURLs = $wpdb->get_col("SELECT DISTINCT icon_url FROM ".$wpdb->prefix."micerule_breeds");
        return array_map(fn($iconURL) => rawurldecode(basename($iconURL ?? "")), $iconURLs);
    }

    //Icons that are used by a breed can't be deleted
    public static function delete(string $fileName): bool
    {
        if(!in_array($fileName, self::getUnused(), true)) return false;

        wp_delete_file(BREED_ICONS_DIR.$fileName);
        return !file_exists(BREED_ICONS_DIR.$fileName);
    }

    public static function getOptionsHtml(array $fileNames): string
    {
        $html = "";
        foreach($fileNames as $fileName){
            $html .= "<option value='".esc_attr(BREED_ICONS_DIR_URL.$fileName)."'>".esc_html(pathinfo($fileName, PATHINFO_FILENAME))."</option>";
        }

        return $html;
    }

    private static function isIcon(string $fileName): bool
    {
        return in_array(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }
}
