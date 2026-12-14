<?php
require_once plugin_dir_path(__FILE__) . 'partials/ResultTable.php';
require_once plugin_dir_path(__FILE__) . 'partials/EventJudges.php';
require_once plugin_dir_path(__FILE__) . 'partials/LocationSecretaries.php';
require_once plugin_dir_path(__FILE__) . 'partials/Breed.php';
require_once plugin_dir_path(__FILE__) . 'partials/BreedIcons.php';
require_once plugin_dir_path(__FILE__) . 'partials/SeasonResults/SeasonResultsController.php';
require_once plugin_dir_path(__FILE__) . 'partials/SeasonResults/SeasonResultsModel.php';
require_once plugin_dir_path(__FILE__) . 'partials/SeasonResults/SeasonResultsView.php';

class Micerule_Tables_Admin{

  private $plugin_name;

  private $version;


  public function __construct($plugin_name, $version){
    $this->plugin_name = $plugin_name;
    $this->version = $version;
  }

  public function enqueue_styles($hook) {

    global $menu_page;

    if(is_admin()){
      if($hook == $menu_page||get_current_screen()->id==="season-results_page_mr_tables_breedSettings"){  //if Breed Settings page, enqueue admin and popover css
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/style.css', array(), $this->version, 'all' );
        wp_enqueue_style( $this->plugin_name."popover", plugin_dir_url( __FILE__ ) . 'css/popoverStyle.css', array(), $this->version, 'all' );
      }

      if(get_current_screen()->post_type==="event"){  //if editing an Event enqueue show css
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/show.css', array(), $this->version, 'all' );

      }

    }
  }



  //Scripts are only needed on the Season Results and Breed Settings pages and when editing an event
  private function needsScripts($hook){
    global $menu_page;

    $screen = get_current_screen();
    return $hook == $menu_page || $screen->id === "season-results_page_mr_tables_breedSettings" || ($screen->base === "post" && $screen->post_type === "event");
  }

  public function enqueue_scripts($hook) {
    if(!$this->needsScripts($hook)) return;

    Libraries::register();
    foreach(array('micerule-select2', 'micerule-flatpickr', 'micerule-jquery-ui') as $style){
      wp_enqueue_style($style);
    }
    wp_enqueue_script('jquery-ui-dialog');

    //-----------datePicker-----------------------
    wp_enqueue_script('datePicker',plugin_dir_url( __FILE__ ) . 'js/datePicker.js',array('jquery', 'jquery-ui-datepicker', 'micerule-flatpickr'),$this->version, true);
    //--------------------------------------------

    //------------Colour Picker---------------------------
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script( 'wp-color-picker' );
    //----------------------------------------------------


    //------------Create Table----------------------------
    wp_enqueue_script('tableCreate',plugin_dir_url( __FILE__ ) . 'js/tableCreate.js',array('jquery'),$this->version, true);

    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('tableCreate','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,

    ));
    //--------------------------------------------

    //------------------deleteTable----------------
    wp_enqueue_script('deleteTable',plugin_dir_url( __FILE__ ) . 'js/deleteTable.js',array('jquery'),$this->version, true);

    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('deleteTable','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,

    ));
    //---------------------------------------------

    //---------------------breedPopover----------------------------
    wp_enqueue_script('breedPopover',plugin_dir_url( __FILE__ ) . 'js/breedPopover.js',array('jquery', 'micerule-select2'),$this->version, true);
    //--------------------------------------------------------------+
    //---------------------updateBreed----------------------------
    wp_enqueue_script('updateBreed',plugin_dir_url( __FILE__ ) . 'js/updateBreed.js',array('jquery', 'micerule-select2'),$this->version, true);

    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('updateBreed','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,
    ));

    //--------------------------------------------------------------

    //------------------deleteBreed----------------
    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('deleteTable','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,

    ));
    //---------------------------------------------

    //-------------------addBreed------------------
    wp_enqueue_script('addBreed',plugin_dir_url( __FILE__ ) . 'js/addBreed.js',array('jquery', 'micerule-select2'),$this->version, true);

    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('addBreed','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,
    ));
    //---------------------------------------------

    //--------------------manageIcons-----------------------------
    wp_enqueue_script('manageIcons',plugin_dir_url( __FILE__ ) . 'js/manageIcons.js',array('jquery', 'micerule-select2'),$this->version, true);

    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('deleteIcon','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,
    ));

    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('uploadFiles','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,
    ));
    //---------------------------------------------

    wp_enqueue_script('toggleTable',plugin_dir_url( __FILE__ ) . 'js/toggleTable.js',array('jquery'),$this->version, true);

    wp_enqueue_script('addRow',plugin_dir_url( __FILE__ ) . 'js/addRow.js',array('jquery'),$this->version, true);

    wp_enqueue_script('addBreedRow',plugin_dir_url( __FILE__ ) . 'js/addBreedRow.js',array('jquery'),$this->version, true);

    wp_enqueue_script('changeAge',plugin_dir_url( __FILE__ ) . 'js/changeAge.js',array('jquery', 'micerule-select2'),$this->version, true);

    wp_enqueue_script('cupShow',plugin_dir_url( __FILE__ ) . 'js/cupShow.js',array('jquery', 'micerule-select2'),$this->version, true);

    wp_enqueue_script('showPSelect',plugin_dir_url( __FILE__ ) . 'js/showPSelect.js',array('jquery'),$this->version, true);

    wp_enqueue_script('addShortcode',plugin_dir_url( __FILE__ ) . 'js/addShortcode.js',array('jquery'),$this->version, true);

    wp_enqueue_script('popover',plugin_dir_url( __FILE__ ) . 'js/bootstrap-popover.js',array('jquery'),$this->version, true);

    //-----------------------checkUpdate-----------------------
    wp_enqueue_script('checkUpdate',plugin_dir_url( __FILE__ ) . 'js/checkUpdate.js',array('jquery'),$this->version, true);

    $title_nonce = wp_create_nonce('micerule_admin');
    wp_localize_script('checkUpdate','my_ajax_obj',array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => $title_nonce,

    ));
    //------------------------------------------------------------


  }



  //ajax call functions

  //All of these belong to the Season Results and Breed Settings pages, so require the same capability as those menus
  private function verifyAdminRequest(){
    check_ajax_referer('micerule_admin');
    if(!current_user_can('manage_options'))
      wp_die(-1, 403);
  }

  public function deleteIcon(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/deleteIcon.php';
  }

  public function uploadFiles(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/uploadFiles.php';
  }

  public function getUploads(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/getUploads.php';
  }

  public function addBreed(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/addBreed.php';
  }

  public function updateBreed(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/updateBreed.php';
  }

  public function deleteBreed(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/deleteBreed.php';
  }

  public function tableCreate(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/micerule-tableCreate.php';
  }

  public function updateTable(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/micerule-updateTable.php';
  }

  public function deleteTable(){
    $this->verifyAdminRequest();
    require_once plugin_dir_path(__FILE__) . 'partials/micerule-deleteTable.php';
  }

  //-------------------------end ajax call functions--------------------------

  //Add Season Results Menu
  public function mr_tables_menu(){

    global $menu_page;

    $menu_page= add_menu_page(
      'Micerule Tables',
      'Season Results',
      'manage_options',
      'mr_tables',
      'mr_tables_menu_html',
      'data:image/svg+xml;base64,' . base64_encode('<svg width="20" height="20" viewBox="0 0 1792 1792" xmlns="http://www.w3.org/2000/svg"><path fill="gray" d="M522 883q-74-162-74-371h-256v96q0 78 94.5 162t235.5 113zm1078-275v-96h-256q0 209-74 371 141-29 235.5-113t94.5-162zm128-128v128q0 71-41.5 143t-112 130-173 97.5-215.5 44.5q-42 54-95 95-38 34-52.5 72.5t-14.5 89.5q0 54 30.5 91t97.5 37q75 0 133.5 45.5t58.5 114.5v64q0 14-9 23t-23 9h-832q-14 0-23-9t-9-23v-64q0-69 58.5-114.5t133.5-45.5q67 0 97.5-37t30.5-91q0-51-14.5-89.5t-52.5-72.5q-53-41-95-95-113-5-215.5-44.5t-173-97.5-112-130-41.5-143v-128q0-40 28-68t68-28h288v-96q0-66 47-113t113-47h576q66 0 113 47t47 113v96h288q40 0 68 28t28 68z"/></svg>'),

    );


  }

  //Add sub-menu for Icons and table with Fills
  public function mr_tables_sub_menu(){
    add_submenu_page(
      'mr_tables',
      'Breed Settings',
      'Breed Settings',
      'manage_options',
      'mr_tables_breedSettings',
      'mr_tables_sub_menu_icons_html',);
    }

    //Add Meta Box in Events Manager Post
    public function micerule_add_meta_box(){
      add_meta_box('em-event-micerule-table',
      'Judges and Show Results',
      'micerule_meta_box_html_callback',
      EM_POST_TYPE_EVENT,
      'normal',
      'high');

      add_meta_box('em-event-micerule-cup-show',
      'Cup Show',
      'micerule_cup_show_meta_box_html_callback',
      EM_POST_TYPE_EVENT,
      'normal',
      'high');

      add_meta_box('em-event-micerule-table-deadline',
      'Deadline Select',
      'micerule_deadline_meta_box_html_callback',
      EM_POST_TYPE_EVENT,
      'normal',
      'high');
    }


    //Add Breeds Meta Box in Events Manager Post
    public function micerule_add_breeds_meta_box(){
      add_meta_box('em-event-micerule-table-breeds',
        'Breeds',
        'micerule_event_breed_meta_box_html_callback',
        EM_POST_TYPE_LOCATION,
        'normal',
        'high',);
    }

    function micerule_save_metabox_data($post_id){
      //save_post also fires for revisions and for posts saved from code, only handle the post submitted from the edit screen
      if(!isset($_POST['post_ID']) || (int) $_POST['post_ID'] !== (int) $post_id) return;
      if(!defined('EM_POST_TYPE_EVENT')) return; //Events Manager is not active
      if(!in_array(get_post_type($post_id), array(EM_POST_TYPE_EVENT, EM_POST_TYPE_LOCATION), true)) return;
      if(!current_user_can('edit_post', $post_id)) return;

      if(isset($_POST['micerule_table_data']))
        ResultTable::saveTableData($post_id, $_POST['micerule_table_data']);

      if(isset($_POST['micerule_table_data_optional']))
        ResultTable::saveOptionalTableData($post_id, $_POST['micerule_table_data_optional']);

      if(isset($_POST['judge_data'])){
        $judgesService = new JudgesService(new JudgesRepository($post_id), new JudgesSectionsRepository($post_id));
        $judgesService->saveEventJudges($post_id, $_POST['judge_data']);
      }

      // ResultTable::convertPostmeta();
      // EventJudgesHelper::convertPostMeta();

      if(isset($_POST['micerule_table_location_secretaries']))
        LocationSecretariesService::saveLocationSecretaries($post_id, $_POST['micerule_table_location_secretaries']);

      if(isset($_POST['micerule_table_data_deadline']))
        EventDeadlineService::saveEventDeadline($post_id, $_POST['micerule_table_data_deadline']);

      if(isset($_POST['micerule_cup_show_box'])){
        $cupShow = isset($_POST['micerule_is_cup_show']) ? CupShow::tryFrom((string) ($_POST['micerule_cup_show'] ?? '')) : null;
        CupShowsService::save($post_id, $cupShow, wp_unslash((array) ($_POST['micerule_cup_winners'] ?? array())));
      }
    }
  }

  require_once plugin_dir_path(__FILE__) . 'partials/micerule-adminClass-extras.php';


  //Order metaboxes to display same regardless of user
  add_filter( 'get_user_option_meta-box-order_event', 'wpse25793_one_column_for_all' );
  function wpse25793_one_column_for_all( $order )
  {
    return array(
      'normal'   => join( ",", array(
        'em-event-where',
        'em-event-when',
        'acf-group_5c63295147efb',
        'em-event-micerule-table-deadline',
        'em-event-micerule-table',
        'em-event-micerule-cup-show',
        'micerule_tables',
        'submitdiv',
      ) ),
      'side'     => '',
      'advanced' => '',
    );
  }


  ?>
