<?php

//Icon files for the breeds. The plug-in brings its own icons, icons that are uploaded on the site are
//saved in the uploads folder, because WordPress replaces the plug-in folder with every update
class BreedIcons{
    const EXTENSIONS = array('svg', 'png');
    const UPLOADS_FOLDER = 'micerule-tables/breed-icons/';

    public static function getAll(): array
    {
        $fileNames = array_unique(array_merge(self::getFileNames(self::getUploadsDir()), self::getFileNames(BREED_ICONS_DIR)));
        natcasesort($fileNames);

        return array_values($fileNames);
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

    //Returns the url of the icon, or null if the file could not be saved.
    //Like before, a file name that already exists is not uploaded again
    public static function upload(array $file): ?string
    {
        $fileName = sanitize_file_name(wp_unslash($file['name'] ?? ""));
        if(!self::isIcon($fileName)) return null;

        if(!in_array($fileName, self::getAll(), true)){
            $uploadsDir = self::getUploadsDir();
            if(!wp_mkdir_p($uploadsDir) || !move_uploaded_file($file['tmp_name'] ?? "", $uploadsDir.$fileName)) return null;
        }

        return self::getUrl($fileName);
    }

    //Checks the folder that the url points to
    public static function exists(string $iconURL): bool
    {
        $dir = str_contains($iconURL, '/'.self::UPLOADS_FOLDER) ? self::getUploadsDir() : BREED_ICONS_DIR;
        return is_file($dir.basename($iconURL));
    }

    //Icons that are used by a breed can't be deleted
    public static function delete(string $fileName): bool
    {
        if(!in_array($fileName, self::getUnused(), true)) return false;

        foreach(array(self::getUploadsDir(), BREED_ICONS_DIR) as $dir){
            if(is_file($dir.$fileName)) wp_delete_file($dir.$fileName);
        }
        return !in_array($fileName, self::getAll(), true);
    }

    public static function getOptionsHtml(array $fileNames): string
    {
        $html = "";
        foreach($fileNames as $fileName){
            $html .= "<option value='".esc_attr(self::getUrl($fileName))."'>".esc_html(pathinfo($fileName, PATHINFO_FILENAME))."</option>";
        }

        return $html;
    }

    private static function getUrl(string $fileName): string
    {
        if(is_file(self::getUploadsDir().$fileName)) return wp_upload_dir(null, false)['baseurl'].'/'.self::UPLOADS_FOLDER.$fileName;
        return BREED_ICONS_DIR_URL.$fileName;
    }

    private static function getUploadsDir(): string
    {
        return wp_upload_dir(null, false)['basedir'].'/'.self::UPLOADS_FOLDER;
    }

    private static function getFileNames(string $dir): array
    {
        if(!is_dir($dir)) return array();
        return array_filter((array) scandir($dir), fn($fileName) => self::isIcon((string) $fileName));
    }

    private static function isIcon(string $fileName): bool
    {
        return in_array(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }
}
