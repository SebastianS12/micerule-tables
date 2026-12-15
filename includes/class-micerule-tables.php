<?php
class Micerule_Tables{

  protected $loader;

  protected $plugin_name;

  protected $version;

  public function __construct(){
    $this->plugin_name = 'micerule_tables';
    $this->version = '2.22';
    $this->define_constants();
    $this->load_dependencies();
    $this->define_admin_hooks();
    $this->define_public_hooks();
  }

  private function define_constants(){
    define("BREED_ICONS_DIR", ABSPATH."wp-content/plugins/micerule-tables/res/breed-icons/");
    define("BREED_ICONS_DIR_URL", plugin_dir_url("")."micerule-tables/res/breed-icons/");
    define("RES_DIR", ABSPATH."wp-content/plugins/micerule-tables/res/");
    define("RES_DIR_URL", plugin_dir_url("")."micerule-tables/res/");
    define("SCRIPT_DIR", plugin_dir_url("")."micerule-tables/public/js/");
  }

  private function load_dependencies(){
    require_once plugin_dir_path(dirname(__FILE__)).'includes/class-micerule-tables-loader.php';
    require_once plugin_dir_path(dirname(__FILE__)).'admin/micerule-tables-admin.php';
    require_once plugin_dir_path(dirname(__FILE__)).'public/class-micerule-tables-public.php';

    $this->loader = new Micerule_Tables_Loader();
  }

  private function define_admin_hooks(){
    $plugin_admin = new Micerule_Tables_Admin($this->get_plugin_name(), $this->get_version());

    $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
    $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );

    //add ajax actions
    $this->loader->add_action('wp_ajax_tableCreate',$plugin_admin,'tableCreate');

    $this->loader->add_action('wp_ajax_deleteIcon',$plugin_admin,'deleteIcon');

    $this->loader->add_action('wp_ajax_uploadFiles',$plugin_admin,'uploadFiles');

    $this->loader->add_action('wp_ajax_updateTable',$plugin_admin,'updateTable');

    $this->loader->add_action('wp_ajax_deleteTable',$plugin_admin,'deleteTable');

    $this->loader->add_action('wp_ajax_updateBreed',$plugin_admin,'updateBreed');

    $this->loader->add_action('wp_ajax_deleteBreed',$plugin_admin,'deleteBreed');

    $this->loader->add_action('wp_ajax_addBreed',$plugin_admin,'addBreed');

    $this->loader->add_action('wp_ajax_getUploads',$plugin_admin,'getUploads');

    $this->loader->add_action('admin_menu',$plugin_admin,'mr_tables_menu');

    $this->loader->add_action('admin_menu',$plugin_admin,'mr_tables_sub_menu');

    $this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'micerule_add_meta_box' );
    //$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'micerule_add_deadline_meta_box' );
    $this->loader->add_action('add_meta_boxes', $plugin_admin, 'micerule_add_breeds_meta_box');

    $this->loader->add_action('init', AccountLinkService::class, 'migrate');
    $this->loader->add_action('admin_notices', AccountLinkService::class, 'showAdminNotice');

    $this->loader->add_action('save_post',$plugin_admin,'micerule_save_metabox_data');
  }

  private function define_public_hooks() {
    $plugin_public = new Micerule_Tables_Public( $this->get_plugin_name(), $this->get_version() );

    $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
    $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
    $this->loader->add_action('wp_ajax_lbTables',$plugin_public,'lbTables');
    $this->loader->add_action('wp_ajax_nopriv_lbTables',$plugin_public,'lbTables');

    //judge, Executive and office fields in the profile form
    $this->loader->add_action('wppb_form_args_before_output', OfficesController::class, 'rememberForm');
    $this->loader->add_filter('wppb_after_form_fields', OfficesController::class, 'appendFields');
    $this->loader->add_action('wppb_edit_profile_success', OfficesController::class, 'saveFields', 10, 3);
    $this->loader->add_filter('wppb_edit_other_users_dropdown_query_args', OfficesController::class, 'includeAdministrators', 10, 2);

    //select the user on the Membership and Payments tabs of the account page
    $this->loader->add_action('pms_member_account_before_subscriptions_tab', AccountTabsController::class, 'showUserSelect');
    $this->loader->add_action('pms_member_account_before_payments_tab', AccountTabsController::class, 'showUserSelect');
    $this->loader->add_filter('wppb_edit_other_users_dropdown_query_args', AccountTabsController::class, 'includeAdministrators', 10, 2);
    foreach(array('action_renewal', 'action_change', 'action_cancel', 'action_pause', 'action_resume', 'action_update_payment_method', 'pending_retry_payment') as $action){
      $this->loader->add_filter('pms_output_subscription_plan_'.$action, AccountTabsController::class, 'hideActionOfOtherUser', 100);
    }
    $this->loader->add_filter('pms_output_subscription_plan_action_abandon', AccountTabsController::class, 'replaceActionOfOtherUser', 100, 3);

    //sorting and tags for the user listings of Profile Builder
    $this->loader->add_filter('wppb_default_sorting_criteria', UserListingController::class, 'addSortingCriteria');
    $this->loader->add_filter('wppb_userlisting_user_query_args', UserListingController::class, 'setQueryArgs');
    $this->loader->add_action('pre_user_query', UserListingController::class, 'sortLifeMembersFirst');
    $this->loader->add_filter('wppb_userlisting_get_merge_tags', UserListingController::class, 'addMergeTags', 10, 2);
    $this->loader->add_filter('mustache_variable_member_since', UserListingController::class, 'getMemberSince', 10, 4);

    //messages of restricted pages
    foreach(ContentRestrictionController::getSanitizeHooks() as $hook){
      $this->loader->add_filter($hook, ContentRestrictionController::class, 'restoreMessage', 10, 2);
    }

    //spam in the contact form
    $this->loader->add_filter('wpforms_process_bypass_captcha', ContactSpamController::class, 'checkEntry', 10, 3);

    //before other plugins log or change the email
    $this->loader->add_filter('wp_mail', OfficesController::class, 'insertOfficerNames', 1);
    $this->loader->add_action('delete_user', OfficesController::class, 'releaseOffices');
    $this->loader->add_filter('wppb_userlisting_user_meta_value', PhoneNumberService::class, 'formatUserListingValue', 10, 2);
  }

  public function initRouter(): void
  {
    require_once plugin_dir_path(dirname(__FILE__)).'public/core/Router/web.php';
  }

  private function registerRoutes():void
  {
    add_action('rest_api_init', [$this, 'initRouter']);
  }

  public function run() {
    $this->registerRoutes();
    $this->loader->run();
  }


  public function get_plugin_name() {
    return $this->plugin_name;
  }

  /**
  * The reference to the class that orchestrates the hooks with the plugin.
  *
  * @since     1.0.0
  * @return    Jtrt_Responsive_Tables_Loader    Orchestrates the hooks of the plugin.
  */
  public function get_loader() {
    return $this->loader;
  }

  /**
  * Retrieve the version number of the plugin.
  *
  * @since     1.0.0
  * @return    string    The version number of the plugin.
  */
  public function get_version() {
    return $this->version;
  }
}
