<?php
/**
 * Plugin Name: Blue Bird Media Member Market
 * Description: Membership plans, gated access, and Stripe-powered member commerce tools for Blue Bird Media.
 * Version: 1.4.0
 * Author: Blue Bird Media
 * Text Domain: blue-bird-media-member-market
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/class-bluebird-member-market-utils.php';

final class Blue_Bird_Media_Member_Market {
    const PLAN_POST_TYPE = 'bluebird_mm_plan';
    const PRODUCT_POST_TYPE = 'bluebird_mm_product';
    const DOCUMENTATION_POST_TYPE = 'project_doc';
    const DOCUMENTATION_TAXONOMY = 'project_doc_category';
    const ADMIN_MENU_SLUG = 'bluebird-member-market';
    const ADMIN_PAYMENT_SETTINGS_SLUG = 'bluebird-member-market-payment-settings';
    const ADMIN_DIAGNOSTICS_SLUG = 'bluebird-member-market-diagnostics';
    const ADMIN_MEMBERS_SLUG = 'bluebird-member-market-members';
    const PLAN_META_TYPE = '_bluebird_member_market_plan_type';
    const USER_META_PLAN_ID = '_bluebird_member_market_membership_plan_id';
    const USER_META_PURCHASED_PRODUCTS = '_bluebird_member_market_purchased_products';
    const USER_META_EXPIRES_AT = '_bluebird_member_market_membership_expires_at';
    const USER_META_TRIAL_USED = '_bluebird_member_market_membership_trial_used';
    const USER_META_CANCEL_AT_PERIOD_END = '_bluebird_member_market_membership_cancel_at_period_end';
    const USER_META_GRACE_UNTIL = '_bluebird_member_market_membership_grace_until';
    const USER_META_STRIPE_CUSTOMER_ID = '_bluebird_member_market_membership_stripe_customer_id';
    const USER_META_STRIPE_SUBSCRIPTION_ID = '_bluebird_member_market_membership_stripe_subscription_id';
    const PLAN_TYPE_FREE_TRIAL = 'free_trial';
    const PLAN_TYPE_MONTHLY = 'monthly';
    const PLAN_TYPE_YEARLY = 'yearly';
    const PLAN_TYPE_TEST_DAY = 'test_day';
    const PLAN_TYPE_STANDARD = 'standard';

    const OPTION_STRIPE_PUBLISHABLE_KEY = 'bluebird_member_market_stripe_publishable_key';
    const OPTION_STRIPE_SECRET_KEY = 'bluebird_member_market_stripe_secret_key';
    const OPTION_STRIPE_WEBHOOK_SECRET = 'bluebird_member_market_stripe_webhook_secret';
    const OPTION_MEMBERSHIP_GRACE_HOURS = 'bluebird_member_market_grace_hours';
    const OPTION_STRIPE_WEBHOOK_LAST_EVENT = 'bluebird_member_market_stripe_webhook_last_event';
    const PLAN_META_STRIPE_PRICE_ID = '_bluebird_member_market_plan_stripe_price_id';
    const PLAN_META_STRIPE_BUTTON_LABEL = '_bluebird_member_market_plan_stripe_button_label';
    const PRODUCT_META_PRICE_LABEL = '_bluebird_member_market_product_price_label';
    const PRODUCT_META_STRIPE_PRICE_ID = '_bluebird_member_market_product_stripe_price_id';
    const PRODUCT_META_STRIPE_BUTTON_LABEL = '_bluebird_member_market_product_stripe_button_label';
    const PRODUCT_META_DEMO_URL = '_bluebird_member_market_product_demo_url';
    const PRODUCT_META_DEMO_BEHAVIOR = '_bluebird_member_market_product_demo_behavior';
    const PRODUCT_META_DOWNLOAD_URL = '_bluebird_member_market_product_download_url';
    const PRODUCT_META_DOWNLOAD_ATTACHMENT_ID = '_bluebird_member_market_product_download_attachment_id';
    const PRODUCT_META_PRIVATE_FILE = '_bluebird_member_market_product_private_file';
    const PRODUCT_META_PRIVATE_FILENAME = '_bluebird_member_market_product_private_filename';
    const PRODUCT_META_INCLUDED_WITH_MEMBERSHIP = '_bluebird_member_market_product_included_with_membership';
    const DOCUMENTATION_META_PREFIX = '_bluebird_doc_';
    const DOCUMENTATION_META_RELATED_PRODUCT_ID = '_bluebird_doc_related_product_id';
    const OPTION_PAGE_SETUP_VERSION = 'bluebird_member_market_page_setup_version';
    const PAGE_SETUP_VERSION = '5';
    const OPTION_WEBHOOK_EVENT_LOG = 'bluebird_member_market_webhook_event_log';
    const OPTION_WEBHOOK_PROCESSED_EVENTS = 'bluebird_member_market_processed_events';
    const OPTION_AUDIT_LOG = 'bluebird_member_market_audit_log';
    const OPTION_LAST_MAINTENANCE_RUN = 'bluebird_member_market_last_maintenance_run';
    const OPTION_EMAIL_RENEWAL_SUBJECT = 'bluebird_member_market_email_renewal_subject';
    const OPTION_EMAIL_RENEWAL_BODY = 'bluebird_member_market_email_renewal_body';
    const OPTION_EMAIL_DUNNING_SUBJECT = 'bluebird_member_market_email_dunning_subject';
    const OPTION_EMAIL_DUNNING_BODY = 'bluebird_member_market_email_dunning_body';
    const ADMIN_NOTICE_TRANSIENT_PREFIX = 'bluebird_member_market_admin_notice_';
    const FRIENDLY_CAPTCHA_SETTINGS_OPTION = 'bluebird_friendly_captcha_settings';
    const FRIENDLY_CAPTCHA_SCRIPT_VERSION = '0.2.0';
    const CONTENT_META_ACCESS = '_bluebird_member_market_content_access';
    const CONTENT_ACCESS_FREE = 'free';
    const CONTENT_ACCESS_MEMBERSHIP = 'membership';
    const PRODUCT_DEMO_BEHAVIOR_MODAL = 'modal';
    const PRODUCT_DEMO_BEHAVIOR_NEW_TAB = 'new_tab';
    const USER_META_LAST_RENEWAL_REMINDER = '_bluebird_member_market_membership_last_renewal_reminder';
    const USER_META_LAST_DUNNING_NOTICE = '_bluebird_member_market_membership_last_dunning_notice';
    const CRON_MAINTENANCE_HOOK = 'bluebird_member_market_daily_maintenance';
    private static $should_render_demo_modal = false;
    private static $rendered_single_product_demo_ids = array();
    private static $friendly_captcha_requested = false;

    private static function sanitize_css_class_list($class_names) {
        if (! is_string($class_names) || '' === trim($class_names)) {
            return '';
        }

        $classes = preg_split('/\s+/', trim($class_names));
        $classes = array_filter(array_map('sanitize_html_class', $classes));

        return implode(' ', array_unique($classes));
    }

    private static function normalize_demo_url($url) {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        if (! preg_match('#^[a-z][a-z0-9+\-.]*://#i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        return esc_url_raw($url);
    }

    private static function normalize_demo_behavior($behavior) {
        $behavior = sanitize_key((string) $behavior);

        if ($behavior === self::PRODUCT_DEMO_BEHAVIOR_NEW_TAB) {
            return self::PRODUCT_DEMO_BEHAVIOR_NEW_TAB;
        }

        return self::PRODUCT_DEMO_BEHAVIOR_MODAL;
    }

    private static function get_product_demo_behavior($product_id) {
        return self::normalize_demo_behavior(
            get_post_meta((int) $product_id, self::PRODUCT_META_DEMO_BEHAVIOR, true)
        );
    }

    public static function init() {
        if (!wp_next_scheduled(self::CRON_MAINTENANCE_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON_MAINTENANCE_HOOK);
        }

        add_action('init', array(__CLASS__, 'register_plan_post_type'));
        add_action('init', array(__CLASS__, 'register_product_post_type'));
        add_action('init', array(__CLASS__, 'register_documentation_post_type'));
        add_action('init', array(__CLASS__, 'register_documentation_taxonomy'));

        add_action('add_meta_boxes', array(__CLASS__, 'add_plan_meta_boxes'));
        add_action('add_meta_boxes', array(__CLASS__, 'add_product_meta_boxes'));
        add_action('add_meta_boxes', array(__CLASS__, 'add_documentation_meta_boxes'));
        add_action('add_meta_boxes', array(__CLASS__, 'add_content_access_meta_boxes'));
        add_action('save_post_' . self::PLAN_POST_TYPE, array(__CLASS__, 'save_plan_meta'));
        add_action('save_post_' . self::PRODUCT_POST_TYPE, array(__CLASS__, 'save_product_meta'));
        add_action('save_post_' . self::DOCUMENTATION_POST_TYPE, array(__CLASS__, 'save_documentation_meta'));
        add_action('save_post', array(__CLASS__, 'save_content_access_meta'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_documentation_admin_editor'));
        add_action('admin_notices', array(__CLASS__, 'render_admin_notices'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_frontend_assets'));
        add_action('wp_footer', array(__CLASS__, 'render_demo_modal'));
        add_action('wp_footer', array(__CLASS__, 'render_friendly_captcha_scripts'), 30);
        add_action('login_init', array(__CLASS__, 'maybe_redirect_default_auth_pages'));

        add_action('show_user_profile', array(__CLASS__, 'render_user_membership_fields'));
        add_action('edit_user_profile', array(__CLASS__, 'render_user_membership_fields'));
        add_action('personal_options_update', array(__CLASS__, 'save_user_membership_fields'));
        add_action('edit_user_profile_update', array(__CLASS__, 'save_user_membership_fields'));

        add_action('admin_menu', array(__CLASS__, 'register_admin_menu'));
        add_action('admin_init', array(__CLASS__, 'maybe_seed_plugin_pages'));
        add_action('admin_init', array(__CLASS__, 'maybe_seed_current_product_content'));
        add_action('admin_init', array(__CLASS__, 'maybe_redirect_customer_admin_access'));
        add_action('admin_post_bluebird_member_market_save_payment_settings', array(__CLASS__, 'save_payment_settings'));
        add_action('admin_post_bluebird_member_market_clear_webhook_logs', array(__CLASS__, 'clear_webhook_logs'));
        add_action('admin_post_bluebird_member_market_export_webhook_logs', array(__CLASS__, 'export_webhook_logs'));
        add_action('admin_post_bluebird_member_market_membership_member_action', array(__CLASS__, 'handle_member_action'));
        add_action('admin_post_bluebird_member_market_membership_export_members', array(__CLASS__, 'export_members_csv'));
        add_action('admin_post_bluebird_member_market_download_product', array(__CLASS__, 'handle_product_download'));
        add_action('admin_post_nopriv_bluebird_member_market_download_product', array(__CLASS__, 'handle_guest_product_download'));
        add_action('admin_post_bluebird_member_market_login', array(__CLASS__, 'handle_login_request'));
        add_action('admin_post_nopriv_bluebird_member_market_login', array(__CLASS__, 'handle_login_request'));
        add_action('admin_post_bluebird_member_market_register', array(__CLASS__, 'handle_registration_request'));
        add_action('admin_post_nopriv_bluebird_member_market_register', array(__CLASS__, 'handle_registration_request'));
        add_action('admin_post_bluebird_member_market_lost_password', array(__CLASS__, 'handle_lost_password_request'));
        add_action('admin_post_nopriv_bluebird_member_market_lost_password', array(__CLASS__, 'handle_lost_password_request'));
        add_action('admin_post_bluebird_member_market_reset_password', array(__CLASS__, 'handle_reset_password_request'));
        add_action('admin_post_nopriv_bluebird_member_market_reset_password', array(__CLASS__, 'handle_reset_password_request'));
        add_action('rest_api_init', array(__CLASS__, 'register_rest_routes'));
        add_action(self::CRON_MAINTENANCE_HOOK, array(__CLASS__, 'run_membership_maintenance'));

        add_action('template_redirect', array(__CLASS__, 'maybe_handle_checkout_start'));
        add_action('template_redirect', array(__CLASS__, 'maybe_handle_checkout_result'));
        add_action('template_redirect', array(__CLASS__, 'maybe_enforce_content_access'));
        add_filter('show_admin_bar', array(__CLASS__, 'maybe_hide_customer_admin_bar'));
        add_filter('login_redirect', array(__CLASS__, 'maybe_redirect_customer_login'), 10, 3);
        add_filter('login_url', array(__CLASS__, 'filter_login_url'), 10, 3);
        add_filter('register_url', array(__CLASS__, 'filter_register_url'));
        add_filter('lostpassword_url', array(__CLASS__, 'filter_lostpassword_url'), 10, 2);
        add_filter('pre_option_image_default_size', array(__CLASS__, 'filter_documentation_default_image_size'));

        add_action('init', array(__CLASS__, 'register_blocks'));
        add_action('init', array(__CLASS__, 'register_block_patterns'));
        add_shortcode('bluebird_member_market_membership_status', array(__CLASS__, 'membership_status_shortcode'));
        add_shortcode('bluebird_member_market_membership_billing_portal', array(__CLASS__, 'billing_portal_shortcode'));
        add_shortcode('bluebird_member_market_account', array(__CLASS__, 'account_shortcode'));
        add_shortcode('bluebird_member_market_plan_action', array(__CLASS__, 'plan_action_shortcode'));
        add_shortcode('bluebird_member_market_product_action', array(__CLASS__, 'product_action_shortcode'));
        add_shortcode('bluebird_member_market_product_button', array(__CLASS__, 'product_action_shortcode'));
        add_shortcode('bluebird_member_market_buy_now', array(__CLASS__, 'product_action_shortcode'));
        add_shortcode('bluebird_member_market_product_demo', array(__CLASS__, 'product_demo_shortcode'));
        add_shortcode('bluebird_member_market_product_price_badge', array(__CLASS__, 'product_price_badge_shortcode'));
        add_shortcode('bluebird_member_market_documentation_index', array(__CLASS__, 'documentation_index_shortcode'));
        add_shortcode('bluebird_member_market_product_catalog', array(__CLASS__, 'product_catalog_shortcode'));
        add_shortcode('bluebird_member_market_login_form', array(__CLASS__, 'login_form_shortcode'));
        add_shortcode('bluebird_member_market_register_form', array(__CLASS__, 'register_form_shortcode'));
        add_shortcode('bluebird_member_market_password_form', array(__CLASS__, 'password_form_shortcode'));
    }

    public static function activate() {
        add_role('bluebird_member_market_member', __('Member', 'blue-bird-media-member-market'), array('read' => true));
        self::register_plan_post_type();
        self::register_product_post_type();
        self::register_documentation_post_type();
        self::register_documentation_taxonomy();
        self::ensure_plugin_pages(false);
        if (!wp_next_scheduled(self::CRON_MAINTENANCE_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON_MAINTENANCE_HOOK);
        }
        flush_rewrite_rules();
    }

    public static function deactivate() {
        wp_clear_scheduled_hook(self::CRON_MAINTENANCE_HOOK);
        flush_rewrite_rules();
    }

    private static function user_is_customer_account($user = null) {
        if ($user === null) {
            $user = wp_get_current_user();
        }

        if (!$user instanceof WP_User || !$user->exists()) {
            return false;
        }

        if (user_can($user, 'edit_posts') || user_can($user, 'manage_options')) {
            return false;
        }

        $roles = (array) $user->roles;

        return in_array('bluebird_member_market_member', $roles, true) || in_array('subscriber', $roles, true);
    }

    private static function is_documentation_editor_request() {
        if (!is_admin()) {
            return false;
        }

        global $pagenow;

        if (!in_array((string) $pagenow, array('post.php', 'post-new.php'), true)) {
            return false;
        }

        $post_type = isset($_REQUEST['post_type']) ? sanitize_key((string) wp_unslash($_REQUEST['post_type'])) : '';
        if ($post_type === self::DOCUMENTATION_POST_TYPE) {
            return true;
        }

        $post_id = isset($_REQUEST['post']) ? (int) wp_unslash($_REQUEST['post']) : 0;

        return $post_id > 0 && get_post_type($post_id) === self::DOCUMENTATION_POST_TYPE;
    }

    public static function filter_documentation_default_image_size($pre) {
        if (!self::is_documentation_editor_request()) {
            return $pre;
        }

        return 'full';
    }

    public static function maybe_redirect_customer_admin_access() {
        if (!is_user_logged_in() || wp_doing_ajax() || wp_doing_cron()) {
            return;
        }

        if ((defined('REST_REQUEST') && REST_REQUEST) || (function_exists('wp_is_json_request') && wp_is_json_request())) {
            return;
        }

        $user = wp_get_current_user();
        if (!self::user_is_customer_account($user)) {
            return;
        }

        global $pagenow;

        $allowed_admin_files = array(
            'admin-ajax.php',
            'admin-post.php',
            'async-upload.php',
        );

        if (in_array((string) $pagenow, $allowed_admin_files, true)) {
            return;
        }

        wp_safe_redirect(self::get_account_page_url());
        exit;
    }

    public static function maybe_hide_customer_admin_bar($show_admin_bar) {
        if (is_admin()) {
            return $show_admin_bar;
        }

        if (!is_user_logged_in()) {
            return $show_admin_bar;
        }

        return self::user_is_customer_account() ? false : $show_admin_bar;
    }

    public static function maybe_redirect_default_auth_pages() {
        if ((defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        $action = isset($_REQUEST['action']) ? sanitize_key((string) wp_unslash($_REQUEST['action'])) : 'login';
        $redirect_to = isset($_REQUEST['redirect_to']) ? (string) wp_unslash($_REQUEST['redirect_to']) : '';

        if (in_array($action, array('lostpassword', 'retrievepassword'), true)) {
            wp_safe_redirect(self::get_password_page_url($redirect_to));
            exit;
        }

        if (in_array($action, array('rp', 'resetpass'), true)) {
            $extra_args = array();
            $login = isset($_REQUEST['login']) ? sanitize_text_field((string) wp_unslash($_REQUEST['login'])) : '';
            $key = isset($_REQUEST['key']) ? sanitize_text_field((string) wp_unslash($_REQUEST['key'])) : '';

            if ($login !== '') {
                $extra_args['login'] = $login;
            }

            if ($key !== '') {
                $extra_args['key'] = $key;
            }

            wp_safe_redirect(self::get_password_page_url($redirect_to, $extra_args));
            exit;
        }

        $allowed_actions = array(
            'logout',
            'postpass',
            'confirmaction',
            'confirm_admin_email',
            'interim-login',
        );

        if (in_array($action, $allowed_actions, true)) {
            return;
        }

        $target = 'register' === $action
            ? self::get_register_page_url($redirect_to)
            : self::get_login_page_url($redirect_to);

        wp_safe_redirect($target);
        exit;
    }

    public static function maybe_redirect_customer_login($redirect_to, $requested_redirect_to, $user) {
        if (!$user instanceof WP_User || !self::user_is_customer_account($user)) {
            return $redirect_to;
        }

        $target = is_string($redirect_to) ? $redirect_to : '';
        $requested = is_string($requested_redirect_to) ? $requested_redirect_to : '';

        if ('' !== $requested && false === strpos($requested, wp_login_url())) {
            return self::sanitize_redirect($requested, self::get_account_page_url());
        }

        if ('' === $target || false !== strpos($target, '/wp-admin')) {
            return self::get_account_page_url();
        }

        return self::sanitize_redirect($target, self::get_account_page_url());
    }

    public static function filter_login_url($login_url, $redirect, $force_reauth) {
        unset($force_reauth);

        $redirect_to = is_string($redirect) ? $redirect : '';

        return self::get_login_page_url($redirect_to);
    }

    public static function filter_register_url($register_url) {
        unset($register_url);

        return self::get_register_page_url();
    }

    public static function filter_lostpassword_url($lostpassword_url, $redirect) {
        unset($lostpassword_url);

        $redirect_to = is_string($redirect) ? $redirect : '';

        return self::get_password_page_url($redirect_to);
    }

    public static function maybe_seed_plugin_pages() {
        if (get_option(self::OPTION_PAGE_SETUP_VERSION) === self::PAGE_SETUP_VERSION) {
            return;
        }

        self::ensure_plugin_pages(false);
    }

    private static function ensure_plugin_pages($force) {
        self::upsert_plugin_page(
            'documentation',
            __('Documentation', 'blue-bird-media-member-market'),
            "[bluebird_member_market_documentation_index]\n",
            (bool) $force
        );

        self::upsert_plugin_page(
            'products',
            __('Products', 'blue-bird-media-member-market'),
            "[bluebird_member_market_product_catalog]\n",
            (bool) $force
        );

        self::upsert_plugin_page(
            'account',
            __('Account', 'blue-bird-media-member-market'),
            "[bluebird_member_market_account]\n",
            (bool) $force
        );

        self::upsert_plugin_page(
            'login',
            __('Login', 'blue-bird-media-member-market'),
            "[bluebird_member_market_login_form]\n",
            (bool) $force
        );

        self::upsert_plugin_page(
            'register',
            __('Register', 'blue-bird-media-member-market'),
            "[bluebird_member_market_register_form]\n",
            (bool) $force
        );

        self::upsert_plugin_page(
            'forgot-password',
            __('Forgot Password', 'blue-bird-media-member-market'),
            "[bluebird_member_market_password_form]\n",
            (bool) $force
        );

        update_option(self::OPTION_PAGE_SETUP_VERSION, self::PAGE_SETUP_VERSION);
        flush_rewrite_rules(false);
    }

    public static function maybe_seed_current_product_content() {
        if (!is_admin()) {
            return;
        }

        global $pagenow;

        if ($pagenow !== 'post.php') {
            return;
        }

        $product_id = isset($_GET['post']) ? (int) wp_unslash($_GET['post']) : 0;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return;
        }

        $product = get_post($product_id);
        if (!$product instanceof WP_Post || trim((string) $product->post_content) !== '') {
            return;
        }

        remove_action('admin_init', array(__CLASS__, 'maybe_seed_current_product_content'));

        wp_update_post(
            array(
                'ID' => $product_id,
                'post_content' => self::get_default_product_page_block_content($product),
            )
        );
    }

    private static function upsert_plugin_page($slug, $title, $content, $force_content = false) {
        $page = get_page_by_path($slug);
        $page_id = $page instanceof WP_Post ? (int) $page->ID : 0;

        if (!$page_id) {
            $page_id = wp_insert_post(
                array(
                    'post_title' => $title,
                    'post_name' => $slug,
                    'post_status' => 'publish',
                    'post_type' => 'page',
                    'post_content' => $content,
                )
            );

            return is_wp_error($page_id) ? 0 : (int) $page_id;
        }

        $existing_content = (string) get_post_field('post_content', $page_id);
        $should_update_content = $force_content || trim($existing_content) === '' || self::page_uses_plugin_seed_shortcode($existing_content);

        if ($should_update_content) {
            wp_update_post(
                array(
                    'ID' => $page_id,
                    'post_content' => $content,
                )
            );
        }

        return $page_id;
    }

    private static function page_uses_plugin_seed_shortcode($content) {
        $content = (string) $content;

        return str_contains($content, '[bluebird_member_market_documentation_index]')
            || str_contains($content, '[bluebird_member_market_product_catalog]')
            || str_contains($content, '[bluebird_member_market_account]')
            || str_contains($content, '[bluebird_member_market_login_form]')
            || str_contains($content, '[bluebird_member_market_register_form]')
            || str_contains($content, '[bluebird_member_market_password_form]');
    }

    public static function register_plan_post_type() {
        register_post_type(
            self::PLAN_POST_TYPE,
            array(
                'labels' => array(
                    'name' => __('Member Market Plans', 'blue-bird-media-member-market'),
                    'singular_name' => __('Member Market Plan', 'blue-bird-media-member-market'),
                    'menu_name' => __('Member Market', 'blue-bird-media-member-market'),
                    'all_items' => __('All Plans', 'blue-bird-media-member-market'),
                    'add_new' => __('Add Plan', 'blue-bird-media-member-market'),
                    'add_new_item' => __('Add New Plan', 'blue-bird-media-member-market'),
                    'edit_item' => __('Edit Plan', 'blue-bird-media-member-market'),
                    'new_item' => __('New Plan', 'blue-bird-media-member-market'),
                    'view_item' => __('View Plan', 'blue-bird-media-member-market'),
                    'view_items' => __('View Plans', 'blue-bird-media-member-market'),
                    'search_items' => __('Search Plans', 'blue-bird-media-member-market'),
                    'not_found' => __('No plans found.', 'blue-bird-media-member-market'),
                    'not_found_in_trash' => __('No plans found in Trash.', 'blue-bird-media-member-market'),
                    'archives' => __('Plan Archives', 'blue-bird-media-member-market'),
                ),
                'public' => false,
                'show_ui' => true,
                'show_in_menu' => 'bluebird-member-market',
                'menu_icon' => 'dashicons-groups',
                'supports' => array('title', 'editor'),
                'has_archive' => false,
                'rewrite' => false,
                'capability_type' => 'post',
                'show_in_rest' => true,
            )
        );
    }

    public static function register_product_post_type() {
        register_post_type(
            self::PRODUCT_POST_TYPE,
            array(
                'labels' => array(
                    'name' => __('Digital Products', 'blue-bird-media-member-market'),
                    'singular_name' => __('Digital Product', 'blue-bird-media-member-market'),
                    'menu_name' => __('Products', 'blue-bird-media-member-market'),
                    'all_items' => __('All Products', 'blue-bird-media-member-market'),
                    'add_new' => __('Add Product', 'blue-bird-media-member-market'),
                    'add_new_item' => __('Add New Product', 'blue-bird-media-member-market'),
                    'edit_item' => __('Edit Product', 'blue-bird-media-member-market'),
                    'new_item' => __('New Product', 'blue-bird-media-member-market'),
                    'view_item' => __('View Product', 'blue-bird-media-member-market'),
                    'view_items' => __('View Products', 'blue-bird-media-member-market'),
                    'search_items' => __('Search Products', 'blue-bird-media-member-market'),
                    'not_found' => __('No products found.', 'blue-bird-media-member-market'),
                    'not_found_in_trash' => __('No products found in Trash.', 'blue-bird-media-member-market'),
                    'archives' => __('Product Archives', 'blue-bird-media-member-market'),
                ),
                'public' => true,
                'show_ui' => true,
                'show_in_menu' => 'bluebird-member-market',
                'menu_icon' => 'dashicons-download',
                'supports' => array('title', 'editor', 'excerpt', 'thumbnail'),
                'has_archive' => false,
                'rewrite' => array(
                    'slug' => 'product',
                    'with_front' => false,
                ),
                'capability_type' => 'post',
                'show_in_rest' => true,
            )
        );
    }

    public static function register_documentation_post_type() {
        register_post_type(
            self::DOCUMENTATION_POST_TYPE,
            array(
                'labels' => array(
                    'name' => __('Documentation', 'blue-bird-media-member-market'),
                    'singular_name' => __('Documentation Entry', 'blue-bird-media-member-market'),
                    'menu_name' => __('Documentation', 'blue-bird-media-member-market'),
                    'add_new_item' => __('Add Documentation Entry', 'blue-bird-media-member-market'),
                    'edit_item' => __('Edit Documentation Entry', 'blue-bird-media-member-market'),
                    'new_item' => __('New Documentation Entry', 'blue-bird-media-member-market'),
                    'view_item' => __('View Documentation Entry', 'blue-bird-media-member-market'),
                    'view_items' => __('View Documentation', 'blue-bird-media-member-market'),
                    'search_items' => __('Search Documentation', 'blue-bird-media-member-market'),
                    'all_items' => __('All Documentation', 'blue-bird-media-member-market'),
                ),
                'public' => true,
                'show_ui' => true,
                'show_in_menu' => self::ADMIN_MENU_SLUG,
                'menu_icon' => 'dashicons-media-document',
                'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions'),
                'taxonomies' => array(self::DOCUMENTATION_TAXONOMY),
                'has_archive' => false,
                'show_in_rest' => true,
                'rewrite' => array(
                    'slug' => 'docs',
                    'with_front' => false,
                ),
            )
        );
    }

    public static function register_documentation_taxonomy() {
        register_taxonomy(
            self::DOCUMENTATION_TAXONOMY,
            array(self::DOCUMENTATION_POST_TYPE),
            array(
                'labels' => array(
                    'name' => __('Documentation Categories', 'blue-bird-media-member-market'),
                    'singular_name' => __('Documentation Category', 'blue-bird-media-member-market'),
                    'search_items' => __('Search Documentation Categories', 'blue-bird-media-member-market'),
                    'all_items' => __('All Documentation Categories', 'blue-bird-media-member-market'),
                    'edit_item' => __('Edit Documentation Category', 'blue-bird-media-member-market'),
                    'update_item' => __('Update Documentation Category', 'blue-bird-media-member-market'),
                    'add_new_item' => __('Add New Documentation Category', 'blue-bird-media-member-market'),
                    'new_item_name' => __('New Documentation Category Name', 'blue-bird-media-member-market'),
                    'menu_name' => __('Categories', 'blue-bird-media-member-market'),
                ),
                'public' => true,
                'hierarchical' => true,
                'show_in_rest' => true,
                'show_admin_column' => true,
                'rewrite' => array(
                    'slug' => 'documentation-category',
                    'with_front' => false,
                ),
            )
        );
    }

    public static function register_blocks() {
        if (!function_exists('register_block_type')) {
            return;
        }

        $plan_button_script_path = plugin_dir_path(__FILE__) . 'assets/plan-button-block.js';
        $plan_button_script_version = file_exists($plan_button_script_path) ? (string) filemtime($plan_button_script_path) : '1.0.0';

        wp_register_script(
            'bluebird-member-market-plan-button-block',
            plugins_url('assets/plan-button-block.js', __FILE__),
            array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data'),
            $plan_button_script_version,
            true
        );

        $documentation_cards_script_path = plugin_dir_path(__FILE__) . 'assets/documentation-cards-block.js';
        if (file_exists($documentation_cards_script_path)) {
            wp_register_script(
                'bluebird-member-market-documentation-cards-block',
                plugins_url('assets/documentation-cards-block.js', __FILE__),
                array(
                    'wp-block-editor',
                    'wp-blocks',
                    'wp-components',
                    'wp-data',
                    'wp-element',
                    'wp-i18n',
                    'wp-server-side-render',
                ),
                (string) filemtime($documentation_cards_script_path),
                true
            );
        }

        register_block_type(
            'bluebird-member-market/plan-button',
            array(
                'api_version' => 2,
                'editor_script' => 'bluebird-member-market-plan-button-block',
                'render_callback' => array(__CLASS__, 'render_plan_button_block'),
                'supports' => array(
                    'color' => array(
                        'background' => true,
                        'text' => false,
                    ),
                ),
                'attributes' => array(
                    'planId' => array(
                        'type' => 'number',
                        'default' => 0,
                    ),
                    'planSlug' => array(
                        'type' => 'string',
                        'default' => '',
                    ),
                    'label' => array(
                        'type' => 'string',
                        'default' => '',
                    ),
                    'fallbackLabel' => array(
                        'type' => 'string',
                        'default' => '',
                    ),
                    'fallbackUrl' => array(
                        'type' => 'string',
                        'default' => '',
                    ),
                    'buttonStyle' => array(
                        'type' => 'string',
                        'default' => 'cta-secondary',
                    ),
                    'redirectTo' => array(
                        'type' => 'string',
                        'default' => '',
                    ),
                    'backgroundColor' => array(
                        'type' => 'string',
                        'default' => '',
                    ),
                    'style' => array(
                        'type' => 'object',
                    ),
                ),
            )
        );

        register_block_type(
            'bluebird/documentation-cards',
            array(
                'api_version' => 2,
                'editor_script' => 'bluebird-member-market-documentation-cards-block',
                'render_callback' => array(__CLASS__, 'render_documentation_cards_block'),
                'supports' => array(
                    'color' => array(
                        'background' => true,
                        'text' => false,
                    ),
                ),
                'attributes' => array(
                    'count' => array(
                        'type' => 'number',
                        'default' => 4,
                    ),
                    'columns' => array(
                        'type' => 'number',
                        'default' => 2,
                    ),
                'categorySlug' => array(
                    'type' => 'string',
                    'default' => '',
                ),
                'enablePagination' => array(
                    'type' => 'boolean',
                    'default' => true,
                ),
                'backgroundColor' => array(
                    'type' => 'string',
                    'default' => '',
                ),
                    'style' => array(
                        'type' => 'object',
                    ),
                ),
            )
        );
    }

    public static function register_block_patterns() {
        if (!function_exists('register_block_pattern')) {
            return;
        }

        if (function_exists('register_block_pattern_category')) {
            register_block_pattern_category(
                'bluebird-member-market',
                array(
                    'label' => __('Blue Bird Member Market', 'blue-bird-media-member-market'),
                )
            );
        }

        register_block_pattern(
            'bluebird-member-market/product-page-layout',
            array(
                'title' => __('Product Page Layout', 'blue-bird-media-member-market'),
                'categories' => array('bluebird-member-market'),
                'content' => self::get_default_product_page_block_content(),
            )
        );

        register_block_pattern(
            'bluebird-member-market/product-audience-section',
            array(
                'title' => __('Product Audience Section', 'blue-bird-media-member-market'),
                'categories' => array('bluebird-member-market'),
                'content' => self::get_product_audience_pattern_content(),
            )
        );

        register_block_pattern(
            'bluebird-member-market/product-features-section',
            array(
                'title' => __('Product Features Section', 'blue-bird-media-member-market'),
                'categories' => array('bluebird-member-market'),
                'content' => self::get_product_features_pattern_content(),
            )
        );

        register_block_pattern(
            'bluebird-member-market/product-cta-section',
            array(
                'title' => __('Product CTA Section', 'blue-bird-media-member-market'),
                'categories' => array('bluebird-member-market'),
                'content' => self::get_product_cta_pattern_content(),
            )
        );
    }

    public static function add_plan_meta_boxes() {
        add_meta_box(
            'bluebird_member_market_membership_plan_details',
            __('Plan Details', 'blue-bird-media-member-market'),
            array(__CLASS__, 'render_plan_meta_box'),
            self::PLAN_POST_TYPE,
            'normal',
            'default'
        );
    }

    public static function add_product_meta_boxes() {
        add_meta_box(
            'bluebird_member_market_product_details',
            __('Product Details', 'blue-bird-media-member-market'),
            array(__CLASS__, 'render_product_meta_box'),
            self::PRODUCT_POST_TYPE,
            'normal',
            'default'
        );
    }

    public static function add_documentation_meta_boxes() {
        add_meta_box(
            'bluebird_member_market_documentation_details',
            __('Documentation Details', 'blue-bird-media-member-market'),
            array(__CLASS__, 'render_documentation_meta_box'),
            self::DOCUMENTATION_POST_TYPE,
            'normal',
            'high'
        );
    }

    public static function enqueue_documentation_admin_editor($hook_suffix) {
        if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
            return;
        }

        $screen = get_current_screen();
        if (!$screen) {
            return;
        }

        if (self::DOCUMENTATION_POST_TYPE === $screen->post_type) {
            wp_enqueue_editor();
            wp_enqueue_media();
            return;
        }

        if (self::PRODUCT_POST_TYPE !== $screen->post_type) {
            return;
        }

        wp_enqueue_media();

        $script_path = plugin_dir_path(__FILE__) . 'assets/product-download-admin.js';
        if (!file_exists($script_path)) {
            return;
        }

        wp_enqueue_script(
            'bluebird-member-market-product-download-admin',
            plugins_url('assets/product-download-admin.js', __FILE__),
            array('jquery'),
            (string) filemtime($script_path),
            true
        );
    }

    public static function enqueue_frontend_assets() {
        $style_path = plugin_dir_path(__FILE__) . 'assets/member-market.css';
        if (file_exists($style_path)) {
            wp_enqueue_style(
                'bluebird-member-market-frontend',
                plugins_url('assets/member-market.css', __FILE__),
                array(),
                (string) filemtime($style_path)
            );
        }

        if (!self::should_enqueue_demo_modal_assets()) {
            return;
        }

        $script_path = plugin_dir_path(__FILE__) . 'assets/product-demo-modal.js';
        if (!file_exists($script_path)) {
            return;
        }

        wp_enqueue_script(
            'bluebird-member-market-product-demo-modal',
            plugins_url('assets/product-demo-modal.js', __FILE__),
            array(),
            (string) filemtime($script_path),
            true
        );
    }

    private static function should_enqueue_demo_modal_assets() {
        if (is_singular(self::PRODUCT_POST_TYPE)) {
            $product_id = (int) get_queried_object_id();

            if ($product_id <= 0) {
                return false;
            }

            $demo_url = self::normalize_demo_url((string) get_post_meta($product_id, self::PRODUCT_META_DEMO_URL, true));
            if ($demo_url === '') {
                return false;
            }

            return self::get_product_demo_behavior($product_id) === self::PRODUCT_DEMO_BEHAVIOR_MODAL;
        }

        $post = get_post();
        if (!$post instanceof WP_Post) {
            return false;
        }

        return has_shortcode((string) $post->post_content, 'bluebird_member_market_product_demo');
    }

    public static function render_plan_meta_box($post) {
        $price_label = get_post_meta($post->ID, '_bluebird_member_market_plan_price_label', true);
        $duration_days = (int) get_post_meta($post->ID, '_bluebird_member_market_plan_duration_days', true);
        $stripe_price_id = get_post_meta($post->ID, self::PLAN_META_STRIPE_PRICE_ID, true);
        $stripe_button_label = get_post_meta($post->ID, self::PLAN_META_STRIPE_BUTTON_LABEL, true);
        $plan_type = self::get_plan_type($post->ID);

        wp_nonce_field('bluebird_member_market_membership_plan_meta', 'bluebird_member_market_membership_plan_meta_nonce');
        ?>
        <p>
            <label for="bluebird_member_market_plan_price_label"><strong><?php esc_html_e('Price Label', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_plan_price_label"
                name="bluebird_member_market_plan_price_label"
                class="regular-text"
                value="<?php echo esc_attr((string) $price_label); ?>"
                placeholder="<?php esc_attr_e('e.g. $19/month', 'blue-bird-media-member-market'); ?>"
            />
        </p>
        <p>
            <label for="bluebird_member_market_plan_duration_days"><strong><?php esc_html_e('Duration (days)', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="number"
                min="0"
                id="bluebird_member_market_plan_duration_days"
                name="bluebird_member_market_plan_duration_days"
                value="<?php echo esc_attr((string) $duration_days); ?>"
            />
            <span class="description"><?php esc_html_e('Use 0 for no expiration.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <p>
            <label for="bluebird_member_market_plan_type"><strong><?php esc_html_e('Plan Type', 'blue-bird-media-member-market'); ?></strong></label><br />
            <select id="bluebird_member_market_plan_type" name="bluebird_member_market_plan_type">
                <option value="<?php echo esc_attr(self::PLAN_TYPE_STANDARD); ?>" <?php selected($plan_type, self::PLAN_TYPE_STANDARD); ?>><?php esc_html_e('Standard', 'blue-bird-media-member-market'); ?></option>
                <option value="<?php echo esc_attr(self::PLAN_TYPE_FREE_TRIAL); ?>" <?php selected($plan_type, self::PLAN_TYPE_FREE_TRIAL); ?>><?php esc_html_e('Free Trial', 'blue-bird-media-member-market'); ?></option>
                <option value="<?php echo esc_attr(self::PLAN_TYPE_MONTHLY); ?>" <?php selected($plan_type, self::PLAN_TYPE_MONTHLY); ?>><?php esc_html_e('Monthly', 'blue-bird-media-member-market'); ?></option>
                <option value="<?php echo esc_attr(self::PLAN_TYPE_YEARLY); ?>" <?php selected($plan_type, self::PLAN_TYPE_YEARLY); ?>><?php esc_html_e('Yearly', 'blue-bird-media-member-market'); ?></option>
                <option value="<?php echo esc_attr(self::PLAN_TYPE_TEST_DAY); ?>" <?php selected($plan_type, self::PLAN_TYPE_TEST_DAY); ?>><?php esc_html_e('Test (1 Day)', 'blue-bird-media-member-market'); ?></option>
            </select>
            <span class="description"><?php esc_html_e('Used for trial restrictions and subscription policy.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <hr />
        <p>
            <label for="bluebird_member_market_plan_stripe_price_id"><strong><?php esc_html_e('Stripe Price ID', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_plan_stripe_price_id"
                name="bluebird_member_market_plan_stripe_price_id"
                class="regular-text"
                value="<?php echo esc_attr((string) $stripe_price_id); ?>"
                placeholder="price_... or prod_..."
            />
            <span class="description"><?php esc_html_e('Use a recurring Stripe Price ID (price_...). Product IDs (prod_...) are supported only if the product has a default recurring price.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <p>
            <label for="bluebird_member_market_plan_stripe_button_label"><strong><?php esc_html_e('Stripe Button Label', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_plan_stripe_button_label"
                name="bluebird_member_market_plan_stripe_button_label"
                class="regular-text"
                value="<?php echo esc_attr((string) $stripe_button_label); ?>"
                placeholder="<?php esc_attr_e('Pay with Stripe', 'blue-bird-media-member-market'); ?>"
            />
        </p>
        <p class="description"><?php esc_html_e('Add the Stripe price details for this specific plan. API keys stay in Member Market > Payment Settings.', 'blue-bird-media-member-market'); ?></p>
        <?php
    }

    public static function render_product_meta_box($post) {
        $price_label = get_post_meta($post->ID, self::PRODUCT_META_PRICE_LABEL, true);
        $stripe_price_id = get_post_meta($post->ID, self::PRODUCT_META_STRIPE_PRICE_ID, true);
        $stripe_button_label = get_post_meta($post->ID, self::PRODUCT_META_STRIPE_BUTTON_LABEL, true);
        $demo_url = (string) get_post_meta($post->ID, self::PRODUCT_META_DEMO_URL, true);
        $demo_behavior = self::get_product_demo_behavior($post->ID);
        $product_image_id = (int) get_post_thumbnail_id($post->ID);
        $product_image_url = $product_image_id > 0 ? wp_get_attachment_image_url($product_image_id, 'large') : '';
        $private_relative_path = (string) get_post_meta($post->ID, self::PRODUCT_META_PRIVATE_FILE, true);
        $private_filename = (string) get_post_meta($post->ID, self::PRODUCT_META_PRIVATE_FILENAME, true);
        $included_with_membership = (bool) get_post_meta($post->ID, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, true);
        $selected_file_label = __('No file selected yet.', 'blue-bird-media-member-market');
        $product_slug = $post instanceof WP_Post ? $post->post_name : '';
        $product_shortcode = $product_slug !== ''
            ? sprintf('[bluebird_member_market_product_action product_slug="%s"]', $product_slug)
            : '';
        $demo_shortcode = $product_slug !== ''
            ? sprintf('[bluebird_member_market_product_demo product_slug="%s"]', $product_slug)
            : '';
        $protection_status = $private_relative_path !== ''
            ? __('Protected copy is active for customer downloads.', 'blue-bird-media-member-market')
            : __('Save this product after selecting a file so Member Market can create a protected copy for buyers.', 'blue-bird-media-member-market');

        if ($private_filename !== '') {
            $selected_file_label = $private_filename;
        } elseif ($private_relative_path !== '') {
            $selected_file_label = basename($private_relative_path);
        }

        wp_nonce_field('bluebird_member_market_product_meta', 'bluebird_member_market_product_meta_nonce');
        ?>
        <p>
            <label for="bluebird_member_market_product_price_label"><strong><?php esc_html_e('Price Label', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_product_price_label"
                name="bluebird_member_market_product_price_label"
                class="regular-text"
                value="<?php echo esc_attr((string) $price_label); ?>"
                placeholder="<?php esc_attr_e('e.g. $49 one-time', 'blue-bird-media-member-market'); ?>"
            />
        </p>
        <p>
            <label for="bluebird_member_market_product_stripe_price_id"><strong><?php esc_html_e('Stripe Price ID', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_product_stripe_price_id"
                name="bluebird_member_market_product_stripe_price_id"
                class="regular-text"
                value="<?php echo esc_attr((string) $stripe_price_id); ?>"
                placeholder="price_... or prod_..."
            />
            <span class="description"><?php esc_html_e('Use a one-time Stripe Price ID (price_...) or a Product ID (prod_...) with a default one-time price.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <p>
            <label for="bluebird_member_market_product_stripe_button_label"><strong><?php esc_html_e('Purchase Button Label', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_product_stripe_button_label"
                name="bluebird_member_market_product_stripe_button_label"
                class="regular-text"
                value="<?php echo esc_attr((string) $stripe_button_label); ?>"
                placeholder="<?php esc_attr_e('Buy now', 'blue-bird-media-member-market'); ?>"
            />
        </p>
        <p>
            <label for="bluebird_member_market_product_shortcode"><strong><?php esc_html_e('Product Button Shortcode', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_product_shortcode"
                class="widefat"
                value="<?php echo esc_attr($product_shortcode); ?>"
                readonly
                onclick="this.select();"
            />
            <span class="description"><?php esc_html_e('Copy this shortcode into a Shortcode block. It will show Buy now before purchase and Download product after purchase.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <p>
            <label for="bluebird_member_market_product_demo_url"><strong><?php esc_html_e('Demo URL', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="url"
                id="bluebird_member_market_product_demo_url"
                name="bluebird_member_market_product_demo_url"
                class="widefat"
                value="<?php echo esc_attr($demo_url); ?>"
                placeholder="https://"
            />
            <span class="description"><?php esc_html_e('Optional live demo link for this product. When present, the Demo button will appear under the hero bullet list.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <p>
            <label for="bluebird_member_market_product_demo_behavior"><strong><?php esc_html_e('Demo Button Behavior', 'blue-bird-media-member-market'); ?></strong></label><br />
            <select id="bluebird_member_market_product_demo_behavior" name="bluebird_member_market_product_demo_behavior">
                <option value="<?php echo esc_attr(self::PRODUCT_DEMO_BEHAVIOR_MODAL); ?>" <?php selected($demo_behavior, self::PRODUCT_DEMO_BEHAVIOR_MODAL); ?>><?php esc_html_e('Open in modal', 'blue-bird-media-member-market'); ?></option>
                <option value="<?php echo esc_attr(self::PRODUCT_DEMO_BEHAVIOR_NEW_TAB); ?>" <?php selected($demo_behavior, self::PRODUCT_DEMO_BEHAVIOR_NEW_TAB); ?>><?php esc_html_e('Open in new tab', 'blue-bird-media-member-market'); ?></option>
            </select>
            <span class="description"><?php esc_html_e('Use "Open in new tab" for demo sites that block iframe embedding.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <p>
            <label for="bluebird_member_market_product_demo_shortcode"><strong><?php esc_html_e('Demo Button Shortcode', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="text"
                id="bluebird_member_market_product_demo_shortcode"
                class="widefat"
                value="<?php echo esc_attr($demo_shortcode); ?>"
                readonly
                onclick="this.select();"
            />
            <span class="description"><?php esc_html_e('Copy this shortcode into a Shortcode block. It will render a blue Demo button when this product has a Demo URL.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <div class="bluebird-member-market-product-image-field" style="display:grid;gap:12px;margin:18px 0;">
            <label for="bluebird_member_market_product_image_id"><strong><?php esc_html_e('Product Image', 'blue-bird-media-member-market'); ?></strong></label>
            <input
                type="hidden"
                id="bluebird_member_market_product_image_id"
                name="bluebird_member_market_product_image_id"
                value="<?php echo esc_attr((string) $product_image_id); ?>"
            />
            <div
                class="bluebird-member-market-product-image-preview"
                data-bluebird-member-market-product-image-preview
                style="<?php echo $product_image_url !== '' ? '' : 'display:none;'; ?>"
            >
                <?php if ($product_image_url !== '') : ?>
                    <img
                        src="<?php echo esc_url($product_image_url); ?>"
                        alt="<?php esc_attr_e('Product image preview', 'blue-bird-media-member-market'); ?>"
                        style="display:block;max-width:220px;height:auto;border-radius:18px;border:1px solid rgba(45,140,255,0.15);"
                    />
                <?php endif; ?>
            </div>
            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                <button
                    type="button"
                    class="button button-secondary"
                    data-bluebird-member-market-select-image
                ><?php echo $product_image_id > 0 ? esc_html__('Replace Image', 'blue-bird-media-member-market') : esc_html__('Select Image', 'blue-bird-media-member-market'); ?></button>
                <button
                    type="button"
                    class="button-link-delete"
                    data-bluebird-member-market-clear-image
                    style="<?php echo $product_image_id > 0 ? '' : 'display:none;'; ?>"
                ><?php esc_html_e('Remove Image', 'blue-bird-media-member-market'); ?></button>
            </div>
            <span class="description"><?php esc_html_e('Choose the main product image used on the single product page and product cards.', 'blue-bird-media-member-market'); ?></span>
        </div>
        <p>
            <label for="bluebird_member_market_product_private_upload"><strong><?php esc_html_e('Private Download File', 'blue-bird-media-member-market'); ?></strong></label><br />
            <input
                type="file"
                id="bluebird_member_market_product_private_upload"
                name="bluebird_member_market_product_private_upload"
            />
            <span class="description"><?php esc_html_e('Upload the actual customer download here. It will be copied into protected storage and served only through the purchase-gated download link.', 'blue-bird-media-member-market'); ?></span>
        </p>
        <p>
            <input
                type="hidden"
                id="bluebird_member_market_product_clear_private_file"
                name="bluebird_member_market_product_clear_private_file"
                value="0"
            />
            <button
                type="button"
                class="button-link-delete"
                data-bluebird-member-market-clear-download
            ><?php esc_html_e('Remove File', 'blue-bird-media-member-market'); ?></button>
            <br />
            <span class="description" data-bluebird-member-market-download-label>
                <?php echo esc_html(sprintf(__('Selected file: %s', 'blue-bird-media-member-market'), $selected_file_label)); ?>
            </span>
            <br />
            <span class="description">
                <?php echo esc_html($protection_status); ?>
            </span>
        </p>
        <p>
            <label>
                <input
                    type="checkbox"
                    name="bluebird_member_market_product_included_with_membership"
                    value="1"
                    <?php checked($included_with_membership); ?>
                />
                <?php esc_html_e('Include this product with active membership', 'blue-bird-media-member-market'); ?>
            </label>
        </p>
        <?php
    }

    public static function render_admin_notices() {
        if (!is_admin()) {
            return;
        }

        self::render_password_schema_admin_notice();

        $user_id = (int) get_current_user_id();
        if ($user_id <= 0) {
            return;
        }

        $notice = get_transient(self::ADMIN_NOTICE_TRANSIENT_PREFIX . $user_id);
        if (!is_array($notice) || empty($notice['message'])) {
            return;
        }

        delete_transient(self::ADMIN_NOTICE_TRANSIENT_PREFIX . $user_id);

        $type = isset($notice['type']) ? sanitize_html_class((string) $notice['type']) : 'notice-info';
        if ($type === '') {
            $type = 'notice-info';
        }

        echo '<div class="notice ' . esc_attr($type) . ' is-dismissible"><p>' . esc_html((string) $notice['message']) . '</p></div>';
    }

    private static function render_password_schema_admin_notice() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $column_length = self::get_user_password_column_length();
        if ($column_length <= 0 || $column_length >= 255) {
            return;
        }

        global $wpdb;

        $table_name = isset($wpdb->users) ? (string) $wpdb->users : 'wp_users';
        $alter_sql = sprintf(
            'ALTER TABLE `%s` MODIFY `user_pass` varchar(255) NOT NULL default \'\';',
            str_replace('`', '``', $table_name)
        );

        echo '<div class="notice notice-error">';
        echo '<p><strong>' . esc_html__('Blue Bird Member Market warning:', 'blue-bird-media-member-market') . '</strong> ';
        echo esc_html(
            sprintf(
                /* translators: 1: current column length, 2: recommended column length */
                __('Your WordPress users password column is only %1$d characters long. Modern WordPress password hashes need %2$d characters, so new account logins can fail until this database column is updated.', 'blue-bird-media-member-market'),
                $column_length,
                255
            )
        );
        echo '</p>';
        echo '<p>' . esc_html__('Recommended SQL:', 'blue-bird-media-member-market') . ' <code>' . esc_html($alter_sql) . '</code></p>';
        echo '</div>';
    }

    public static function render_documentation_meta_box($post) {
        wp_nonce_field('bluebird_save_doc_meta', 'bluebird_doc_meta_nonce');
        $nav_links = self::get_documentation_nav_links($post->ID);
        $custom_sections = self::get_documentation_custom_sections($post->ID);
        $related_product_id = (int) get_post_meta($post->ID, self::DOCUMENTATION_META_RELATED_PRODUCT_ID, true);
        $product_choices = self::get_product_choices();

        $fields = array(
            'subtitle' => __('Section Heading', 'blue-bird-media-member-market'),
            'summary' => __('Summary', 'blue-bird-media-member-market'),
            'tags' => __('Tags', 'blue-bird-media-member-market'),
        );

        echo '<div class="bluebird-doc-fields" style="display:grid;gap:16px;">';

        foreach ($fields as $key => $label) {
            $value = self::get_documentation_meta($post->ID, $key);
            $is_textarea = in_array($key, array('summary'), true);
            echo '<label style="display:grid;gap:6px;">';
            echo '<strong>' . esc_html($label) . '</strong>';

            if ($is_textarea) {
                printf(
                    '<textarea name="bluebird_doc_%1$s" rows="4" style="width:100%%;">%2$s</textarea>',
                    esc_attr($key),
                    esc_textarea($value)
                );
            } else {
                printf(
                    '<input type="text" name="bluebird_doc_%1$s" value="%2$s" style="width:100%%;" />',
                    esc_attr($key),
                    esc_attr($value)
                );
            }

            if ('tags' === $key) {
                echo '<span style="color:#64748b;">' . esc_html__('Comma-separated tag pills.', 'blue-bird-media-member-market') . '</span>';
            }

            echo '</label>';
        }

        echo '<label style="display:grid;gap:6px;">';
        echo '<strong>' . esc_html__('Related Product', 'blue-bird-media-member-market') . '</strong>';
        echo '<select name="bluebird_doc_related_product_id" style="width:100%;">';
        echo '<option value="0">' . esc_html__('No linked product', 'blue-bird-media-member-market') . '</option>';

        foreach ($product_choices as $product_choice) {
            printf(
                '<option value="%1$d" %2$s>%3$s</option>',
                (int) $product_choice['id'],
                selected($related_product_id, (int) $product_choice['id'], false),
                esc_html($product_choice['title'])
            );
        }

        echo '</select>';
        echo '<span style="color:#64748b;">' . esc_html__('Documentation cards can use this product for their secondary call to action.', 'blue-bird-media-member-market') . '</span>';
        echo '</label>';

        echo '<div id="bluebird-doc-builder" style="margin-top:8px;padding:16px;border:1px solid #dbeafe;border-radius:16px;background:#f8fbff;display:grid;gap:20px;">';
        echo '<div>';
        echo '<strong>' . esc_html__('Custom sidebar links', 'blue-bird-media-member-market') . '</strong>';
        echo '<p style="margin:6px 0 0;color:#64748b;">' . esc_html__('Create the links you want to show in the single documentation sidebar. Then add sections below and connect them to one of these links.', 'blue-bird-media-member-market') . '</p>';
        echo '</div>';
        echo '<input type="hidden" name="bluebird_doc_nav_links_json" id="bluebird-doc-nav-links-json" value="" />';
        echo '<input type="hidden" name="bluebird_doc_custom_sections_json" id="bluebird-doc-custom-sections-json" value="" />';

        echo '<div data-nav-links-list style="display:grid;gap:12px;">';

        foreach ($nav_links as $nav_link) {
            echo '<div data-nav-link-row style="display:grid;gap:10px;padding:12px;border:1px solid #dbeafe;border-radius:14px;background:#fff;">';
            echo '<label style="display:grid;gap:6px;">';
            echo '<span>' . esc_html__('Link label', 'blue-bird-media-member-market') . '</span>';
            printf(
                '<input type="text" data-nav-link-label value="%1$s" style="width:100%%;" />',
                esc_attr($nav_link['label'])
            );
            echo '</label>';
            printf(
                '<input type="hidden" data-nav-link-id value="%1$s" />',
                esc_attr($nav_link['id'])
            );
            echo '<button type="button" class="button-link-delete" data-remove-nav-link>' . esc_html__('Remove link', 'blue-bird-media-member-market') . '</button>';
            echo '</div>';
        }

        echo '</div>';
        echo '<p><button type="button" class="button" data-add-nav-link>' . esc_html__('Add link', 'blue-bird-media-member-market') . '</button></p>';

        echo '<div>';
        echo '<strong>' . esc_html__('Linked sections', 'blue-bird-media-member-market') . '</strong>';
        echo '<p style="margin:6px 0 0;color:#64748b;">' . esc_html__('Add a section, choose one of your sidebar links from the dropdown, then write the heading and content for that section.', 'blue-bird-media-member-market') . '</p>';
        echo '<p style="margin:6px 0 0;color:#64748b;">' . esc_html__('Images inserted here now default to Full Size so you can scale them down or align them more cleanly. If an uploaded image is small to begin with, stretching it larger can still look soft.', 'blue-bird-media-member-market') . '</p>';
        echo '</div>';

        echo '<div data-custom-sections-list style="display:grid;gap:12px;">';

        foreach ($custom_sections as $custom_section) {
            $editor_id = wp_unique_id('bluebird-doc-section-editor-');
            echo '<div data-custom-section-row style="display:grid;gap:10px;padding:12px;border:1px solid #dbeafe;border-radius:14px;background:#fff;">';
            echo '<label style="display:grid;gap:6px;">';
            echo '<span>' . esc_html__('Sidebar link', 'blue-bird-media-member-market') . '</span>';
            echo '<select data-custom-section-nav style="width:100%;"></select>';
            echo '</label>';
            echo '<label style="display:grid;gap:6px;">';
            echo '<span>' . esc_html__('Section heading', 'blue-bird-media-member-market') . '</span>';
            printf(
                '<input type="text" data-custom-section-heading value="%1$s" style="width:100%%;" />',
                esc_attr($custom_section['heading'])
            );
            echo '</label>';
            echo '<label style="display:grid;gap:6px;">';
            echo '<span>' . esc_html__('Section content', 'blue-bird-media-member-market') . '</span>';
            ob_start();
            wp_editor(
                (string) $custom_section['content'],
                $editor_id,
                array(
                    'textarea_name' => $editor_id,
                    'textarea_rows' => 8,
                    'media_buttons' => true,
                    'teeny' => false,
                    'quicktags' => true,
                    'tinymce' => array(
                        'wpautop' => true,
                        'branding' => false,
                        'wp_adv' => true,
                        'resize' => true,
                        'object_resizing' => 'img',
                        'image_advtab' => true,
                    ),
                )
            );
            $editor_markup = ob_get_clean();
            $editor_markup = preg_replace(
                '/<textarea\b/',
                '<textarea data-custom-section-content data-editor-id="' . esc_attr($editor_id) . '"',
                $editor_markup,
                1
            );
            echo $editor_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</label>';
            printf(
                '<input type="hidden" data-custom-section-nav-value value="%1$s" />',
                esc_attr($custom_section['nav_id'])
            );
            echo '<button type="button" class="button-link-delete" data-remove-custom-section>' . esc_html__('Remove section', 'blue-bird-media-member-market') . '</button>';
            echo '</div>';
        }

        echo '</div>';
        echo '<p><button type="button" class="button button-primary" data-add-custom-section>' . esc_html__('Add section', 'blue-bird-media-member-market') . '</button></p>';
        ?>
        <template id="bluebird-nav-link-template">
            <div data-nav-link-row style="display:grid;gap:10px;padding:12px;border:1px solid #dbeafe;border-radius:14px;background:#fff;">
                <label style="display:grid;gap:6px;">
                    <span><?php esc_html_e('Link label', 'blue-bird-media-member-market'); ?></span>
                    <input type="text" data-nav-link-label value="" style="width:100%;" />
                </label>
                <input type="hidden" data-nav-link-id value="" />
                <button type="button" class="button-link-delete" data-remove-nav-link><?php esc_html_e('Remove link', 'blue-bird-media-member-market'); ?></button>
            </div>
        </template>
        <template id="bluebird-custom-section-template">
            <div data-custom-section-row style="display:grid;gap:10px;padding:12px;border:1px solid #dbeafe;border-radius:14px;background:#fff;">
                <label style="display:grid;gap:6px;">
                    <span><?php esc_html_e('Sidebar link', 'blue-bird-media-member-market'); ?></span>
                    <select data-custom-section-nav style="width:100%;"></select>
                </label>
                <label style="display:grid;gap:6px;">
                    <span><?php esc_html_e('Section heading', 'blue-bird-media-member-market'); ?></span>
                    <input type="text" data-custom-section-heading value="" style="width:100%;" />
                </label>
                <label style="display:grid;gap:6px;">
                    <span><?php esc_html_e('Section content', 'blue-bird-media-member-market'); ?></span>
                    <textarea data-custom-section-content data-editor-id="" rows="5" style="width:100%;"></textarea>
                </label>
                <input type="hidden" data-custom-section-nav-value value="" />
                <button type="button" class="button-link-delete" data-remove-custom-section><?php esc_html_e('Remove section', 'blue-bird-media-member-market'); ?></button>
            </div>
        </template>
        <script>
            (function() {
                const builder = document.getElementById('bluebird-doc-builder');
                if (!builder) {
                    return;
                }

                const navList = builder.querySelector('[data-nav-links-list]');
                const sectionList = builder.querySelector('[data-custom-sections-list]');
                const navTemplate = document.getElementById('bluebird-nav-link-template');
                const sectionTemplate = document.getElementById('bluebird-custom-section-template');
                const navInput = document.getElementById('bluebird-doc-nav-links-json');
                const sectionInput = document.getElementById('bluebird-doc-custom-sections-json');
                const isRichEditorReady = () => Boolean(window.wp && wp.editor && typeof wp.editor.initialize === 'function');

                const makeId = (label) => {
                    const base = (label || 'section')
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-+|-+$/g, '') || 'section';
                    return base + '-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
                };

                const getNavRows = () => Array.from(navList.querySelectorAll('[data-nav-link-row]'));
                const getSectionRows = () => Array.from(sectionList.querySelectorAll('[data-custom-section-row]'));

                const ensureEditorId = (textarea) => {
                    if (!textarea.dataset.editorId) {
                        textarea.dataset.editorId = makeId('editor');
                    }

                    if (!textarea.id) {
                        textarea.id = textarea.dataset.editorId;
                    }

                    return textarea.id;
                };

                const initializeSectionEditor = (row) => {
                    const textarea = row.querySelector('[data-custom-section-content]');

                    if (!textarea) {
                        return;
                    }

                    const editorId = ensureEditorId(textarea);

                    if (!isRichEditorReady()) {
                        return;
                    }

                    if (row.querySelector('.wp-editor-wrap')) {
                        return;
                    }

                    if (window.tinymce && tinymce.get(editorId)) {
                        return;
                    }

                    wp.editor.initialize(editorId, {
                        tinymce: {
                            wpautop: true,
                            branding: false,
                            wp_adv: true,
                            resize: true,
                            object_resizing: 'img',
                            image_advtab: true
                        },
                        quicktags: true,
                        mediaButtons: true
                    });
                };

                const removeSectionEditor = (row) => {
                    const textarea = row.querySelector('[data-custom-section-content]');

                    if (!textarea || !isRichEditorReady()) {
                        return;
                    }

                    const editorId = textarea.id || textarea.dataset.editorId;

                    if (!editorId) {
                        return;
                    }

                    if (typeof wp.editor.remove === 'function') {
                        wp.editor.remove(editorId);
                        return;
                    }

                    if (window.tinymce && tinymce.get(editorId)) {
                        tinymce.get(editorId).remove();
                    }
                };

                const getSectionContent = (row) => {
                    const textarea = row.querySelector('[data-custom-section-content]');

                    if (!textarea) {
                        return '';
                    }

                    const editorId = ensureEditorId(textarea);

                    if (isRichEditorReady() && window.tinymce && tinymce.get(editorId)) {
                        return tinymce.get(editorId).getContent();
                    }

                    return textarea.value;
                };

                const bindTinyMceSync = (editorId) => {
                    if (!window.tinymce) {
                        return;
                    }

                    const editor = tinymce.get(editorId);
                    if (!editor || editor.__bluebirdSyncBound) {
                        return;
                    }

                    editor.on('change keyup SetContent input NodeChange ExecCommand', syncHiddenInputs);
                    editor.__bluebirdSyncBound = true;
                };

                const bindSectionEditorSync = (row) => {
                    const textarea = row.querySelector('[data-custom-section-content]');

                    if (!textarea) {
                        return;
                    }

                    const editorId = ensureEditorId(textarea);

                    if (!textarea.dataset.syncBound) {
                        textarea.addEventListener('input', syncHiddenInputs);
                        textarea.addEventListener('change', syncHiddenInputs);
                        textarea.dataset.syncBound = '1';
                    }

                    if (isRichEditorReady()) {
                        bindTinyMceSync(editorId);
                        window.setTimeout(() => bindTinyMceSync(editorId), 150);
                    }
                };

                const initializeAllSectionEditors = () => {
                    getSectionRows().forEach((row) => {
                        initializeSectionEditor(row);
                        bindSectionEditorSync(row);
                    });
                };

                const getNavItems = () => getNavRows().map((row) => {
                    const labelInput = row.querySelector('[data-nav-link-label]');
                    const idInput = row.querySelector('[data-nav-link-id]');
                    const label = (labelInput.value || '').trim();
                    if (!idInput.value) {
                        idInput.value = makeId(label);
                    }
                    return {
                        id: idInput.value,
                        label: label
                    };
                }).filter((item) => item.label);

                const refreshSectionOptions = () => {
                    const navItems = getNavItems();
                    getSectionRows().forEach((row) => {
                        const select = row.querySelector('[data-custom-section-nav]');
                        const hiddenValue = row.querySelector('[data-custom-section-nav-value]');
                        const currentValue = select.value || hiddenValue.value;
                        select.innerHTML = '';

                        const placeholder = document.createElement('option');
                        placeholder.value = '';
                        placeholder.textContent = '<?php echo esc_js(__('Choose a sidebar link', 'blue-bird-media-member-market')); ?>';
                        select.appendChild(placeholder);

                        navItems.forEach((item) => {
                            const option = document.createElement('option');
                            option.value = item.id;
                            option.textContent = item.label;
                            if (item.id === currentValue) {
                                option.selected = true;
                            }
                            select.appendChild(option);
                        });

                        hiddenValue.value = select.value;
                    });
                };

                const syncHiddenInputs = () => {
                    navInput.value = JSON.stringify(getNavItems());
                    sectionInput.value = JSON.stringify(getSectionRows().map((row) => ({
                        nav_id: row.querySelector('[data-custom-section-nav]').value,
                        heading: row.querySelector('[data-custom-section-heading]').value.trim(),
                        content: getSectionContent(row)
                    })).filter((item) => item.nav_id && (item.heading || item.content.trim())));
                };

                builder.addEventListener('click', (event) => {
                    const addNavButton = event.target.closest('[data-add-nav-link]');
                    const addSectionButton = event.target.closest('[data-add-custom-section]');
                    const removeNavButton = event.target.closest('[data-remove-nav-link]');
                    const removeSectionButton = event.target.closest('[data-remove-custom-section]');

                    if (addNavButton) {
                        navList.appendChild(navTemplate.content.firstElementChild.cloneNode(true));
                        refreshSectionOptions();
                        syncHiddenInputs();
                        return;
                    }

                    if (addSectionButton) {
                        const clone = sectionTemplate.content.firstElementChild.cloneNode(true);
                        const textarea = clone.querySelector('[data-custom-section-content]');
                        if (textarea) {
                            textarea.dataset.editorId = makeId('editor');
                            textarea.id = textarea.dataset.editorId;
                        }
                        sectionList.appendChild(clone);
                        refreshSectionOptions();
                        initializeSectionEditor(clone);
                        bindSectionEditorSync(clone);
                        syncHiddenInputs();
                        return;
                    }

                    if (removeNavButton) {
                        removeNavButton.closest('[data-nav-link-row]').remove();
                        refreshSectionOptions();
                        syncHiddenInputs();
                        return;
                    }

                    if (removeSectionButton) {
                        const row = removeSectionButton.closest('[data-custom-section-row]');
                        removeSectionEditor(row);
                        row.remove();
                        syncHiddenInputs();
                    }
                });

                builder.addEventListener('input', () => {
                    refreshSectionOptions();
                    syncHiddenInputs();
                });

                builder.addEventListener('change', (event) => {
                    if (event.target.matches('[data-custom-section-nav]')) {
                        const hiddenValue = event.target.closest('[data-custom-section-row]').querySelector('[data-custom-section-nav-value]');
                        hiddenValue.value = event.target.value;
                    }
                    syncHiddenInputs();
                });

                initializeAllSectionEditors();
                refreshSectionOptions();
                syncHiddenInputs();

                if (!isRichEditorReady()) {
                    window.addEventListener('load', initializeAllSectionEditors, { once: true });
                }

                if (window.tinymce && typeof tinymce.on === 'function' && !builder.dataset.tinymceSyncBound) {
                    tinymce.on('AddEditor', (event) => {
                        if (!event.editor || !builder.querySelector('#' + event.editor.id)) {
                            return;
                        }

                        bindTinyMceSync(event.editor.id);
                    });
                    builder.dataset.tinymceSyncBound = '1';
                }

                const form = builder.closest('form');
                if (form) {
                    form.addEventListener('submit', syncHiddenInputs);
                }
            })();
        </script>
        <?php
        echo '</div>';
    }

    public static function save_documentation_meta($post_id) {
        if (!isset($_POST['bluebird_doc_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bluebird_doc_meta_nonce'])), 'bluebird_save_doc_meta')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (self::DOCUMENTATION_POST_TYPE !== get_post_type($post_id) || !current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = array('subtitle', 'summary', 'tags');

        foreach ($fields as $field) {
            $value = isset($_POST['bluebird_doc_' . $field]) ? wp_unslash($_POST['bluebird_doc_' . $field]) : '';
            update_post_meta($post_id, self::DOCUMENTATION_META_PREFIX . $field, sanitize_textarea_field($value));
        }

        $related_product_id = isset($_POST['bluebird_doc_related_product_id']) ? (int) wp_unslash($_POST['bluebird_doc_related_product_id']) : 0;
        if ($related_product_id > 0 && get_post_type($related_product_id) === self::PRODUCT_POST_TYPE) {
            update_post_meta($post_id, self::DOCUMENTATION_META_RELATED_PRODUCT_ID, $related_product_id);
        } else {
            delete_post_meta($post_id, self::DOCUMENTATION_META_RELATED_PRODUCT_ID);
        }

        $nav_links_json = isset($_POST['bluebird_doc_nav_links_json']) ? wp_unslash($_POST['bluebird_doc_nav_links_json']) : '[]';
        $nav_links = json_decode($nav_links_json, true);
        $nav_links = is_array($nav_links) ? $nav_links : array();
        $sanitized_nav_links = array();
        $seen_ids = array();

        foreach ($nav_links as $item) {
            if (!is_array($item)) {
                continue;
            }

            $label = sanitize_text_field($item['label'] ?? '');
            $id = sanitize_title($item['id'] ?? '');

            if ($label === '') {
                continue;
            }

            if ($id === '') {
                $id = sanitize_title($label);
            }

            if ($id === '' || in_array($id, $seen_ids, true)) {
                continue;
            }

            $seen_ids[] = $id;
            $sanitized_nav_links[] = array(
                'id' => $id,
                'label' => $label,
            );
        }

        update_post_meta($post_id, self::DOCUMENTATION_META_PREFIX . 'nav_links', $sanitized_nav_links);

        $sections_json = isset($_POST['bluebird_doc_custom_sections_json']) ? wp_unslash($_POST['bluebird_doc_custom_sections_json']) : '[]';
        $sections = json_decode($sections_json, true);
        $sections = is_array($sections) ? $sections : array();
        $allowed_nav_ids = wp_list_pluck($sanitized_nav_links, 'id');
        $sanitized_sections = array();

        foreach ($sections as $section) {
            if (!is_array($section)) {
                continue;
            }

            $nav_id = sanitize_title($section['nav_id'] ?? '');
            $heading = sanitize_text_field($section['heading'] ?? '');
            $content = isset($section['content']) ? wp_kses_post($section['content']) : '';

            if ($nav_id === '' || !in_array($nav_id, $allowed_nav_ids, true)) {
                continue;
            }

            if ($heading === '' && trim(wp_strip_all_tags($content)) === '') {
                continue;
            }

            $sanitized_sections[] = array(
                'nav_id' => $nav_id,
                'heading' => $heading,
                'content' => $content,
            );
        }

        update_post_meta($post_id, self::DOCUMENTATION_META_PREFIX . 'custom_sections', $sanitized_sections);

        foreach (array('goals', 'core_pages', 'feature_notes', 'delivery_guidance') as $legacy_field) {
            delete_post_meta($post_id, self::DOCUMENTATION_META_PREFIX . $legacy_field);
        }
    }

    private static function get_documentation_meta($post_id, $key, $default = '') {
        $value = get_post_meta($post_id, self::DOCUMENTATION_META_PREFIX . $key, true);

        if ($value === '' || $value === null) {
            return $default;
        }

        return is_string($value) ? trim($value) : $value;
    }

    private static function get_documentation_nav_links($post_id) {
        $value = get_post_meta($post_id, self::DOCUMENTATION_META_PREFIX . 'nav_links', true);

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : array();
        }

        if (!is_array($value)) {
            return array();
        }

        $items = array();

        foreach ($value as $item) {
            if (!is_array($item)) {
                continue;
            }

            $id = sanitize_title($item['id'] ?? '');
            $label = sanitize_text_field($item['label'] ?? '');

            if ($id === '' || $label === '') {
                continue;
            }

            $items[] = array(
                'id' => $id,
                'label' => $label,
            );
        }

        return $items;
    }

    private static function get_documentation_custom_sections($post_id) {
        $value = get_post_meta($post_id, self::DOCUMENTATION_META_PREFIX . 'custom_sections', true);

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : array();
        }

        if (!is_array($value)) {
            return array();
        }

        $items = array();

        foreach ($value as $item) {
            if (!is_array($item)) {
                continue;
            }

            $nav_id = sanitize_title($item['nav_id'] ?? '');
            $heading = sanitize_text_field($item['heading'] ?? '');
            $content = isset($item['content']) ? wp_kses_post($item['content']) : '';

            if ($nav_id === '' || ($heading === '' && trim(wp_strip_all_tags($content)) === '')) {
                continue;
            }

            $items[] = array(
                'nav_id' => $nav_id,
                'heading' => $heading,
                'content' => $content,
            );
        }

        return $items;
    }

    public static function save_plan_meta($post_id) {
        if (!isset($_POST['bluebird_member_market_membership_plan_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bluebird_member_market_membership_plan_meta_nonce'])), 'bluebird_member_market_membership_plan_meta')) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        $price_label = isset($_POST['bluebird_member_market_plan_price_label']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_plan_price_label'])) : '';
        $duration_days = isset($_POST['bluebird_member_market_plan_duration_days']) ? max(0, (int) $_POST['bluebird_member_market_plan_duration_days']) : 0;
        $stripe_price_id = isset($_POST['bluebird_member_market_plan_stripe_price_id']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_plan_stripe_price_id'])) : '';
        $stripe_button_label = isset($_POST['bluebird_member_market_plan_stripe_button_label']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_plan_stripe_button_label'])) : '';
        $plan_type = isset($_POST['bluebird_member_market_plan_type']) ? sanitize_key(wp_unslash($_POST['bluebird_member_market_plan_type'])) : self::PLAN_TYPE_STANDARD;
        $allowed_plan_types = self::get_allowed_plan_types();
        if (!isset($allowed_plan_types[$plan_type])) {
            $plan_type = self::PLAN_TYPE_STANDARD;
        }
        if ($plan_type === self::PLAN_TYPE_TEST_DAY) {
            $duration_days = 1;
        }

        update_post_meta($post_id, '_bluebird_member_market_plan_price_label', $price_label);
        update_post_meta($post_id, '_bluebird_member_market_plan_duration_days', $duration_days);
        update_post_meta($post_id, self::PLAN_META_STRIPE_PRICE_ID, $stripe_price_id);
        update_post_meta($post_id, self::PLAN_META_STRIPE_BUTTON_LABEL, $stripe_button_label);
        update_post_meta($post_id, self::PLAN_META_TYPE, $plan_type);
    }

    public static function save_product_meta($post_id) {
        if (!isset($_POST['bluebird_member_market_product_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bluebird_member_market_product_meta_nonce'])), 'bluebird_member_market_product_meta')) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        $price_label = isset($_POST['bluebird_member_market_product_price_label']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_product_price_label'])) : '';
        $stripe_price_id = isset($_POST['bluebird_member_market_product_stripe_price_id']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_product_stripe_price_id'])) : '';
        $stripe_button_label = isset($_POST['bluebird_member_market_product_stripe_button_label']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_product_stripe_button_label'])) : '';
        $demo_url = isset($_POST['bluebird_member_market_product_demo_url']) ? self::normalize_demo_url(wp_unslash($_POST['bluebird_member_market_product_demo_url'])) : '';
        $demo_behavior = isset($_POST['bluebird_member_market_product_demo_behavior']) ? self::normalize_demo_behavior(wp_unslash($_POST['bluebird_member_market_product_demo_behavior'])) : self::PRODUCT_DEMO_BEHAVIOR_MODAL;
        $product_image_id = isset($_POST['bluebird_member_market_product_image_id']) ? (int) wp_unslash($_POST['bluebird_member_market_product_image_id']) : 0;
        $clear_private_file = !empty($_POST['bluebird_member_market_product_clear_private_file']);
        $included_with_membership = !empty($_POST['bluebird_member_market_product_included_with_membership']) ? '1' : '';
        $has_private_upload = self::store_uploaded_private_product_file($post_id);

        if ($clear_private_file && !$has_private_upload) {
            self::delete_private_product_download_file($post_id);
            delete_post_meta($post_id, self::PRODUCT_META_DOWNLOAD_URL);
            delete_post_meta($post_id, self::PRODUCT_META_DOWNLOAD_ATTACHMENT_ID);
        }

        update_post_meta($post_id, self::PRODUCT_META_PRICE_LABEL, $price_label);
        update_post_meta($post_id, self::PRODUCT_META_STRIPE_PRICE_ID, $stripe_price_id);
        update_post_meta($post_id, self::PRODUCT_META_STRIPE_BUTTON_LABEL, $stripe_button_label);
        if ($demo_url !== '') {
            update_post_meta($post_id, self::PRODUCT_META_DEMO_URL, $demo_url);
            update_post_meta($post_id, self::PRODUCT_META_DEMO_BEHAVIOR, $demo_behavior);
        } else {
            delete_post_meta($post_id, self::PRODUCT_META_DEMO_URL);
            delete_post_meta($post_id, self::PRODUCT_META_DEMO_BEHAVIOR);
        }

        if ($has_private_upload) {
            delete_post_meta($post_id, self::PRODUCT_META_DOWNLOAD_URL);
            delete_post_meta($post_id, self::PRODUCT_META_DOWNLOAD_ATTACHMENT_ID);
        }

        if ($included_with_membership !== '') {
            update_post_meta($post_id, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, $included_with_membership);
        } else {
            delete_post_meta($post_id, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP);
        }

        if ($product_image_id > 0) {
            set_post_thumbnail($post_id, $product_image_id);
        } else {
            delete_post_thumbnail($post_id);
        }
    }

    private static function store_uploaded_private_product_file($product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0 || empty($_FILES['bluebird_member_market_product_private_upload']) || !is_array($_FILES['bluebird_member_market_product_private_upload'])) {
            return false;
        }

        $file = $_FILES['bluebird_member_market_product_private_upload'];
        $error_code = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($error_code === UPLOAD_ERR_NO_FILE) {
            return false;
        }

        if ($error_code !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            self::set_admin_notice(__('The private product file could not be uploaded. Please try again.', 'blue-bird-media-member-market'));
            return false;
        }

        $validation = self::validate_private_product_upload($file);
        if (empty($validation['ok'])) {
            self::set_admin_notice(
                isset($validation['message']) ? (string) $validation['message'] : __('The private product file could not be uploaded.', 'blue-bird-media-member-market')
            );
            return false;
        }

        $private_dir = self::get_private_product_download_dir($product_id);
        if ($private_dir === '') {
            self::set_admin_notice(__('Protected storage is not available for this product right now.', 'blue-bird-media-member-market'));
            return false;
        }

        wp_mkdir_p($private_dir);
        self::ensure_private_download_directory_rules($private_dir);
        self::delete_private_product_download_file($product_id);

        $filename = wp_unique_filename($private_dir, self::generate_private_download_storage_filename((string) $validation['filename']));
        $destination_path = trailingslashit($private_dir) . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination_path)) {
            self::set_admin_notice(__('The protected copy could not be saved. Please try uploading the file again.', 'blue-bird-media-member-market'));
            return false;
        }

        update_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILE, 'product-' . $product_id . '/' . $filename);
        update_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILENAME, (string) $validation['filename']);

        return true;
    }

    private static function sync_product_private_download_file($product_id, $attachment_id, $download_url) {
        $product_id = (int) $product_id;
        $attachment_id = (int) $attachment_id;
        $download_url = trim((string) $download_url);

        if ($product_id <= 0) {
            return;
        }

        if ($attachment_id <= 0 && $download_url === '') {
            self::delete_private_product_download_file($product_id);
            return;
        }

        $source_path = '';
        if ($attachment_id > 0) {
            $source_path = (string) get_attached_file($attachment_id);
        }

        if ($source_path === '' && $download_url !== '') {
            $source_path = self::resolve_local_product_file_path($download_url);
        }

        if ($source_path === '' || !file_exists($source_path) || !is_readable($source_path)) {
            self::delete_private_product_download_file($product_id);
            return;
        }

        $private_dir = self::get_private_product_download_dir($product_id);
        if ($private_dir === '') {
            self::delete_private_product_download_file($product_id);
            return;
        }

        wp_mkdir_p($private_dir);
        self::ensure_private_download_directory_rules($private_dir);

        $filename = wp_unique_filename($private_dir, self::generate_private_download_storage_filename(basename($source_path)));
        $destination_path = trailingslashit($private_dir) . $filename;

        self::delete_private_product_download_file($product_id);

        if (!copy($source_path, $destination_path)) {
            delete_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILE);
            delete_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILENAME);
            return;
        }

        update_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILE, 'product-' . $product_id . '/' . $filename);
        update_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILENAME, basename($source_path));
    }

    private static function set_admin_notice($message, $type = 'notice-error', $user_id = 0) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            $user_id = (int) get_current_user_id();
        }

        if ($user_id <= 0 || trim((string) $message) === '') {
            return;
        }

        set_transient(
            self::ADMIN_NOTICE_TRANSIENT_PREFIX . $user_id,
            array(
                'message' => (string) $message,
                'type' => (string) $type,
            ),
            5 * MINUTE_IN_SECONDS
        );
    }

    private static function get_user_password_column_length() {
        global $wpdb;

        if (!isset($wpdb->users) || !is_string($wpdb->users) || $wpdb->users === '') {
            return 0;
        }

        $table_name = str_replace('`', '``', $wpdb->users);
        $column = $wpdb->get_row("SHOW COLUMNS FROM `{$table_name}` LIKE 'user_pass'", ARRAY_A);
        if (!is_array($column) || empty($column['Type'])) {
            return 0;
        }

        $type = strtolower((string) $column['Type']);
        if (preg_match('/(?:var)?char\((\d+)\)/', $type, $matches)) {
            return isset($matches[1]) ? (int) $matches[1] : 0;
        }

        return 0;
    }

    private static function get_private_download_allowed_mime_types() {
        $default_mimes = array(
            'zip' => 'application/zip',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain',
            'csv' => 'text/csv',
            'json' => 'application/json',
            'jpg|jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'm4a' => 'audio/mp4',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'webm' => 'video/webm',
        );

        $mimes = apply_filters('bluebird_member_market_private_download_mimes', $default_mimes);

        return is_array($mimes) ? $mimes : $default_mimes;
    }

    private static function get_max_private_download_size_bytes() {
        $default_max_size = 256 * MB_IN_BYTES;
        $max_size = apply_filters('bluebird_member_market_max_private_download_size', $default_max_size);
        $max_size = is_numeric($max_size) ? (int) $max_size : $default_max_size;

        return $max_size > 0 ? $max_size : $default_max_size;
    }

    private static function validate_private_product_upload($file) {
        if (!is_array($file)) {
            return array(
                'ok' => false,
                'message' => __('Invalid upload payload.', 'blue-bird-media-member-market'),
            );
        }

        $filename = isset($file['name']) ? sanitize_file_name((string) $file['name']) : '';
        $tmp_name = isset($file['tmp_name']) ? (string) $file['tmp_name'] : '';
        $file_size = isset($file['size']) ? (int) $file['size'] : 0;
        $allowed_mimes = self::get_private_download_allowed_mime_types();
        $filetype = wp_check_filetype_and_ext($tmp_name, $filename, $allowed_mimes);
        $extension = isset($filetype['ext']) ? (string) $filetype['ext'] : '';
        $mime_type = isset($filetype['type']) ? (string) $filetype['type'] : '';

        if ($filename === '' || $extension === '' || $mime_type === '') {
            return array(
                'ok' => false,
                'message' => __('That file type is not allowed for protected product downloads.', 'blue-bird-media-member-market'),
            );
        }

        $max_size = self::get_max_private_download_size_bytes();
        if ($file_size <= 0 || $file_size > $max_size) {
            return array(
                'ok' => false,
                'message' => sprintf(
                    /* translators: %s: maximum file size in MB */
                    __('That file is too large. Protected downloads currently support files up to %s MB.', 'blue-bird-media-member-market'),
                    number_format_i18n($max_size / MB_IN_BYTES)
                ),
            );
        }

        return array(
            'ok' => true,
            'filename' => $filename,
            'extension' => strtolower($extension),
        );
    }

    private static function generate_private_download_storage_filename($original_filename) {
        $original_filename = sanitize_file_name((string) $original_filename);
        $extension = strtolower((string) pathinfo($original_filename, PATHINFO_EXTENSION));
        $random_suffix = wp_generate_password(18, false, false);
        $generated = 'download-' . strtolower($random_suffix);

        if ($extension !== '') {
            $generated .= '.' . $extension;
        }

        return $generated;
    }

    private static function get_legacy_private_downloads_base_dir() {
        return trailingslashit(WP_CONTENT_DIR) . 'bluebird-member-market-private';
    }

    private static function get_default_outside_web_root_private_downloads_base_dir() {
        $document_root = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) wp_unslash($_SERVER['DOCUMENT_ROOT'])) : false;
        if (!is_string($document_root) || $document_root === '' || !is_dir($document_root)) {
            return '';
        }

        $abspath = realpath(ABSPATH);
        if (!is_string($abspath) || $abspath === '') {
            return '';
        }

        $normalized_document_root = trailingslashit(wp_normalize_path($document_root));
        $normalized_abspath = trailingslashit(wp_normalize_path($abspath));
        if (strpos($normalized_abspath, $normalized_document_root) !== 0) {
            return '';
        }

        $parent_directory = dirname($document_root);
        if ($parent_directory === '' || $parent_directory === $document_root || !is_dir($parent_directory)) {
            return '';
        }

        $site_host = (string) wp_parse_url(home_url('/'), PHP_URL_HOST);
        $site_port = (string) wp_parse_url(home_url('/'), PHP_URL_PORT);
        $site_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
        $site_key = sanitize_file_name(trim($site_host . ($site_port !== '' ? '-' . $site_port : '') . str_replace('/', '-', $site_path), '-'));
        if ($site_key === '') {
            $site_key = 'default-site';
        }

        return trailingslashit($parent_directory) . 'bluebird-member-market-private/' . $site_key;
    }

    private static function can_use_private_downloads_directory($directory) {
        $directory = untrailingslashit((string) $directory);
        if ($directory === '') {
            return false;
        }

        if (is_dir($directory)) {
            return is_writable($directory);
        }

        $parent = dirname($directory);
        while ($parent !== '' && $parent !== '.' && !is_dir($parent)) {
            $next_parent = dirname($parent);
            if ($next_parent === $parent) {
                break;
            }
            $parent = $next_parent;
        }

        return $parent !== '' && is_dir($parent) && is_writable($parent);
    }

    private static function get_private_downloads_base_dir() {
        $configured_directory = '';
        if (defined('BLUEBIRD_MEMBER_MARKET_PRIVATE_DOWNLOADS_DIR')) {
            $configured_directory = (string) constant('BLUEBIRD_MEMBER_MARKET_PRIVATE_DOWNLOADS_DIR');
        }

        $configured_directory = (string) apply_filters('bluebird_member_market_private_downloads_dir', $configured_directory);
        $configured_directory = untrailingslashit(trim($configured_directory));
        if ($configured_directory !== '') {
            return $configured_directory;
        }

        $preferred_directory = self::get_default_outside_web_root_private_downloads_base_dir();
        if ($preferred_directory !== '' && self::can_use_private_downloads_directory($preferred_directory)) {
            return untrailingslashit($preferred_directory);
        }

        return untrailingslashit(self::get_legacy_private_downloads_base_dir());
    }

    private static function get_private_product_download_dir($product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0) {
            return '';
        }

        return trailingslashit(self::get_private_downloads_base_dir()) . 'product-' . $product_id;
    }

    private static function ensure_private_download_directory_rules($directory) {
        $directory = untrailingslashit((string) $directory);
        if ($directory === '' || !is_dir($directory)) {
            return;
        }

        $index_file = $directory . '/index.html';
        if (!file_exists($index_file)) {
            file_put_contents($index_file, '');
        }

        $htaccess_file = $directory . '/.htaccess';
        if (!file_exists($htaccess_file)) {
            file_put_contents($htaccess_file, "Deny from all\n");
        }

        $web_config_file = $directory . '/web.config';
        if (!file_exists($web_config_file)) {
            file_put_contents(
                $web_config_file,
                "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n  <system.webServer>\n    <authorization>\n      <remove users=\"*\" roles=\"\" verbs=\"\" />\n      <add accessType=\"Deny\" users=\"*\" />\n    </authorization>\n  </system.webServer>\n</configuration>\n"
            );
        }
    }

    private static function delete_private_product_download_file($product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0) {
            return;
        }

        $existing_relative_path = (string) get_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILE, true);
        if ($existing_relative_path !== '') {
            foreach (self::get_private_download_file_path_candidates_from_relative($existing_relative_path) as $existing_path) {
                if ($existing_path !== '' && file_exists($existing_path)) {
                    @unlink($existing_path);
                }
            }
        }

        delete_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILE);
        delete_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILENAME);
    }

    private static function get_private_download_file_path_candidates_from_relative($relative_path) {
        $relative_path = ltrim(str_replace(array('../', '..\\'), '', (string) $relative_path), '/\\');
        if ($relative_path === '') {
            return array();
        }

        $candidates = array(
            trailingslashit(self::get_private_downloads_base_dir()) . $relative_path,
            trailingslashit(self::get_legacy_private_downloads_base_dir()) . $relative_path,
        );

        return array_values(array_unique(array_filter($candidates)));
    }

    private static function maybe_migrate_private_download_file($relative_path) {
        $candidates = self::get_private_download_file_path_candidates_from_relative($relative_path);
        if (empty($candidates)) {
            return '';
        }

        $preferred_path = (string) reset($candidates);
        if ($preferred_path !== '' && file_exists($preferred_path) && is_readable($preferred_path)) {
            return $preferred_path;
        }

        $legacy_path = isset($candidates[1]) ? (string) $candidates[1] : '';
        if ($legacy_path === '' || !file_exists($legacy_path) || !is_readable($legacy_path)) {
            return '';
        }

        $preferred_directory = dirname($preferred_path);
        if ($preferred_directory === '' || !self::can_use_private_downloads_directory($preferred_directory)) {
            return $legacy_path;
        }

        wp_mkdir_p($preferred_directory);
        self::ensure_private_download_directory_rules($preferred_directory);

        if (@rename($legacy_path, $preferred_path) || @copy($legacy_path, $preferred_path)) {
            if (file_exists($preferred_path) && is_readable($preferred_path)) {
                if (file_exists($legacy_path) && $legacy_path !== $preferred_path) {
                    @unlink($legacy_path);
                }
                return $preferred_path;
            }
        }

        return $legacy_path;
    }

    private static function get_private_download_file_path_from_relative($relative_path) {
        return self::maybe_migrate_private_download_file($relative_path);
    }

    public static function add_content_access_meta_boxes() {
        foreach (self::get_content_access_post_types() as $post_type) {
            if (!post_type_exists($post_type)) {
                continue;
            }

            add_meta_box(
                'bluebird_member_market_membership_content_access',
                __('Membership Access', 'blue-bird-media-member-market'),
                array(__CLASS__, 'render_content_access_meta_box'),
                $post_type,
                'side',
                'default'
            );
        }
    }

    public static function render_content_access_meta_box($post) {
        $access = self::get_content_access($post->ID);
        $choices = self::get_content_access_choices();

        wp_nonce_field('bluebird_member_market_content_access_meta', 'bluebird_member_market_content_access_meta_nonce');
        ?>
        <p>
            <label for="bluebird_member_market_content_access"><strong><?php esc_html_e('Access Rule', 'blue-bird-media-member-market'); ?></strong></label><br />
            <select id="bluebird_member_market_content_access" name="bluebird_member_market_content_access" class="widefat">
                <?php foreach ($choices as $value => $label) : ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($access, $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p class="description"><?php esc_html_e('Choose whether this content is free or requires an active membership.', 'blue-bird-media-member-market'); ?></p>
        <?php
    }

    public static function save_content_access_meta($post_id) {
        if (!isset($_POST['bluebird_member_market_content_access_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bluebird_member_market_content_access_meta_nonce'])), 'bluebird_member_market_content_access_meta')) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        $post_type = get_post_type($post_id);
        if (!in_array($post_type, self::get_content_access_post_types(), true)) {
            return;
        }

        $access = isset($_POST['bluebird_member_market_content_access']) ? sanitize_key(wp_unslash($_POST['bluebird_member_market_content_access'])) : '';
        $choices = self::get_content_access_choices();
        if (!isset($choices[$access])) {
            $access = self::get_content_access_default($post_type);
        }

        update_post_meta($post_id, self::CONTENT_META_ACCESS, $access);
    }

    public static function register_admin_menu() {
        add_menu_page(
            __('Member Market', 'blue-bird-media-member-market'),
            __('Member Market', 'blue-bird-media-member-market'),
            'edit_posts',
            self::ADMIN_MENU_SLUG,
            array(__CLASS__, 'render_member_market_overview_page'),
            'dashicons-groups',
            58
        );

        add_submenu_page(
            self::ADMIN_MENU_SLUG,
            __('Payment Settings', 'blue-bird-media-member-market'),
            __('Payment Settings', 'blue-bird-media-member-market'),
            'manage_options',
            self::ADMIN_PAYMENT_SETTINGS_SLUG,
            array(__CLASS__, 'render_payment_settings_page')
        );

        add_submenu_page(
            self::ADMIN_MENU_SLUG,
            __('Diagnostics', 'blue-bird-media-member-market'),
            __('Diagnostics', 'blue-bird-media-member-market'),
            'manage_options',
            self::ADMIN_DIAGNOSTICS_SLUG,
            array(__CLASS__, 'render_diagnostics_page')
        );

        add_submenu_page(
            self::ADMIN_MENU_SLUG,
            __('Members', 'blue-bird-media-member-market'),
            __('Members', 'blue-bird-media-member-market'),
            'manage_options',
            self::ADMIN_MEMBERS_SLUG,
            array(__CLASS__, 'render_members_page')
        );

        add_submenu_page(
            self::ADMIN_MENU_SLUG,
            __('Documentation Categories', 'blue-bird-media-member-market'),
            __('Documentation Categories', 'blue-bird-media-member-market'),
            'manage_categories',
            'edit-tags.php?taxonomy=' . self::DOCUMENTATION_TAXONOMY . '&post_type=' . self::DOCUMENTATION_POST_TYPE
        );
    }

    public static function render_member_market_overview_page() {
        if (!current_user_can('edit_posts')) {
            return;
        }

        $plans_url = admin_url('edit.php?post_type=' . self::PLAN_POST_TYPE);
        $new_plan_url = admin_url('post-new.php?post_type=' . self::PLAN_POST_TYPE);
        $products_url = admin_url('edit.php?post_type=' . self::PRODUCT_POST_TYPE);
        $new_product_url = admin_url('post-new.php?post_type=' . self::PRODUCT_POST_TYPE);
        $documentation_url = admin_url('edit.php?post_type=' . self::DOCUMENTATION_POST_TYPE);
        $new_documentation_url = admin_url('post-new.php?post_type=' . self::DOCUMENTATION_POST_TYPE);
        $documentation_categories_url = admin_url(
            'edit-tags.php?taxonomy=' . self::DOCUMENTATION_TAXONOMY . '&post_type=' . self::DOCUMENTATION_POST_TYPE
        );
        $members_url = admin_url('admin.php?page=' . self::ADMIN_MEMBERS_SLUG);
        $settings_url = admin_url('admin.php?page=' . self::ADMIN_PAYMENT_SETTINGS_SLUG);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Member Market', 'blue-bird-media-member-market'); ?></h1>
            <p><?php esc_html_e('Manage membership plans, digital products, billing settings, and members from one place.', 'blue-bird-media-member-market'); ?></p>
            <p>
                <a class="button button-primary" href="<?php echo esc_url($plans_url); ?>"><?php esc_html_e('View Plans', 'blue-bird-media-member-market'); ?></a>
                <a class="button" href="<?php echo esc_url($new_plan_url); ?>"><?php esc_html_e('Add New Plan', 'blue-bird-media-member-market'); ?></a>
                <a class="button" href="<?php echo esc_url($products_url); ?>"><?php esc_html_e('View Products', 'blue-bird-media-member-market'); ?></a>
                <a class="button" href="<?php echo esc_url($new_product_url); ?>"><?php esc_html_e('Add New Product', 'blue-bird-media-member-market'); ?></a>
                <a class="button" href="<?php echo esc_url($documentation_url); ?>"><?php esc_html_e('View Documentation', 'blue-bird-media-member-market'); ?></a>
                <a class="button" href="<?php echo esc_url($new_documentation_url); ?>"><?php esc_html_e('Add Documentation Entry', 'blue-bird-media-member-market'); ?></a>
                <a class="button" href="<?php echo esc_url($documentation_categories_url); ?>"><?php esc_html_e('Documentation Categories', 'blue-bird-media-member-market'); ?></a>
                <a class="button" href="<?php echo esc_url($members_url); ?>"><?php esc_html_e('View Members', 'blue-bird-media-member-market'); ?></a>
                <?php if (current_user_can('manage_options')) : ?>
                    <a class="button" href="<?php echo esc_url($settings_url); ?>"><?php esc_html_e('Payment Settings', 'blue-bird-media-member-market'); ?></a>
                <?php endif; ?>
            </p>
        </div>
        <?php
    }

    public static function render_payment_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $stripe_publishable = self::get_payment_setting(self::OPTION_STRIPE_PUBLISHABLE_KEY);
        $stripe_secret = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY);
        $stripe_webhook_secret = self::get_payment_setting(self::OPTION_STRIPE_WEBHOOK_SECRET);
        $last_stripe_webhook_event = self::get_last_stripe_webhook_event();
        $webhook_events = self::get_webhook_event_log();
        $grace_hours = (int) self::get_payment_setting(self::OPTION_MEMBERSHIP_GRACE_HOURS, '48');
        $renewal_subject = self::get_payment_setting(self::OPTION_EMAIL_RENEWAL_SUBJECT, self::default_renewal_email_subject());
        $renewal_body = self::get_payment_setting(self::OPTION_EMAIL_RENEWAL_BODY, self::default_renewal_email_body());
        $dunning_subject = self::get_payment_setting(self::OPTION_EMAIL_DUNNING_SUBJECT, self::default_dunning_email_subject());
        $dunning_body = self::get_payment_setting(self::OPTION_EMAIL_DUNNING_BODY, self::default_dunning_email_body());
        if ($grace_hours < 0) {
            $grace_hours = 0;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Blue Bird Media Member Market Payment Settings', 'blue-bird-media-member-market'); ?></h1>
            <?php if (isset($_GET['settings-updated']) && (string) wp_unslash($_GET['settings-updated']) === '1') : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Payment settings saved.', 'blue-bird-media-member-market'); ?></p></div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('bluebird_member_market_membership_payment_settings'); ?>
                <input type="hidden" name="action" value="bluebird_member_market_save_payment_settings" />

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_stripe_publishable_key"><?php esc_html_e('Stripe Publishable Key', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <input type="text" class="large-text" id="bluebird_member_market_stripe_publishable_key" name="bluebird_member_market_stripe_publishable_key" value="<?php echo esc_attr($stripe_publishable); ?>" autocomplete="off" />
                            <p class="description"><?php esc_html_e('Optional for now, but saved here so your Stripe setup matches the familiar publishable + secret key workflow.', 'blue-bird-media-member-market'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_stripe_secret_key"><?php esc_html_e('Stripe Secret Key', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <input type="password" class="large-text" id="bluebird_member_market_stripe_secret_key" name="bluebird_member_market_stripe_secret_key" value="<?php echo esc_attr($stripe_secret); ?>" autocomplete="off" />
                            <p class="description"><?php esc_html_e('Required for server-side Checkout Session creation. Example: sk_test_... or sk_live_...', 'blue-bird-media-member-market'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_stripe_webhook_secret"><?php esc_html_e('Stripe Webhook Secret', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <input type="password" class="large-text" id="bluebird_member_market_stripe_webhook_secret" name="bluebird_member_market_stripe_webhook_secret" value="<?php echo esc_attr($stripe_webhook_secret); ?>" autocomplete="off" />
                            <p class="description"><?php esc_html_e('Signing secret from Stripe webhook endpoint (starts with whsec_...).', 'blue-bird-media-member-market'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_membership_grace_hours"><?php esc_html_e('Grace Period (hours)', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <input type="number" min="0" class="small-text" id="bluebird_member_market_membership_grace_hours" name="bluebird_member_market_membership_grace_hours" value="<?php echo esc_attr((string) $grace_hours); ?>" />
                            <p class="description"><?php esc_html_e('Temporary access window after failed renewal payments (0 disables grace).', 'blue-bird-media-member-market'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_email_renewal_subject"><?php esc_html_e('Renewal Email Subject', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <input type="text" class="large-text" id="bluebird_member_market_email_renewal_subject" name="bluebird_member_market_email_renewal_subject" value="<?php echo esc_attr($renewal_subject); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_email_renewal_body"><?php esc_html_e('Renewal Email Body', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <textarea class="large-text" rows="6" id="bluebird_member_market_email_renewal_body" name="bluebird_member_market_email_renewal_body"><?php echo esc_textarea($renewal_body); ?></textarea>
                            <p class="description"><?php esc_html_e('Placeholders: {name}, {plan_name}, {expires_at}, {plan_url}', 'blue-bird-media-member-market'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_email_dunning_subject"><?php esc_html_e('Dunning Email Subject', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <input type="text" class="large-text" id="bluebird_member_market_email_dunning_subject" name="bluebird_member_market_email_dunning_subject" value="<?php echo esc_attr($dunning_subject); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bluebird_member_market_email_dunning_body"><?php esc_html_e('Dunning Email Body', 'blue-bird-media-member-market'); ?></label></th>
                        <td>
                            <textarea class="large-text" rows="6" id="bluebird_member_market_email_dunning_body" name="bluebird_member_market_email_dunning_body"><?php echo esc_textarea($dunning_body); ?></textarea>
                            <p class="description"><?php esc_html_e('Placeholders: {name}, {plan_name}, {plan_url}', 'blue-bird-media-member-market'); ?></p>
                        </td>
                    </tr>
                </table>
                <p class="description"><?php esc_html_e('Blue Bird Media Member Market currently uses server-side Stripe Checkout, so the secret key and webhook secret are still required even if you save the publishable key here too.', 'blue-bird-media-member-market'); ?></p>

                <h2><?php esc_html_e('Webhook Endpoints', 'blue-bird-media-member-market'); ?></h2>
                <p><strong><?php esc_html_e('Stripe', 'blue-bird-media-member-market'); ?>:</strong> <code><?php echo esc_html(rest_url('blue-bird-media-member-market/v1/webhooks/stripe')); ?></code></p>
                <p class="description">
                    <?php
                    if (!empty($last_stripe_webhook_event['received_at'])) {
                        echo esc_html(
                            sprintf(
                                /* translators: 1: date/time, 2: event type, 3: status */
                                __('Last Stripe event: %1$s | %2$s | %3$s', 'blue-bird-media-member-market'),
                                wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($last_stripe_webhook_event['received_at'] . ' UTC')),
                                (string) $last_stripe_webhook_event['event_type'],
                                (string) $last_stripe_webhook_event['status']
                            )
                        );
                    } else {
                        esc_html_e('No Stripe webhook events received yet.', 'blue-bird-media-member-market');
                    }
                    ?>
                </p>
                <h2><?php esc_html_e('Recent Webhook Events', 'blue-bird-media-member-market'); ?></h2>
                <?php if (!empty($webhook_events)) : ?>
                    <table class="widefat striped" role="presentation">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Time (UTC)', 'blue-bird-media-member-market'); ?></th>
                                <th><?php esc_html_e('Provider', 'blue-bird-media-member-market'); ?></th>
                                <th><?php esc_html_e('Event', 'blue-bird-media-member-market'); ?></th>
                                <th><?php esc_html_e('Status', 'blue-bird-media-member-market'); ?></th>
                                <th><?php esc_html_e('Details', 'blue-bird-media-member-market'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($webhook_events as $entry) : ?>
                                <tr>
                                    <td><?php echo esc_html(isset($entry['received_at']) ? (string) $entry['received_at'] : ''); ?></td>
                                    <td><?php echo esc_html(isset($entry['provider']) ? (string) $entry['provider'] : ''); ?></td>
                                    <td><?php echo esc_html(isset($entry['event_type']) ? (string) $entry['event_type'] : ''); ?></td>
                                    <td><?php echo esc_html(isset($entry['status']) ? (string) $entry['status'] : ''); ?></td>
                                    <td><?php echo esc_html(isset($entry['error_code']) ? (string) $entry['error_code'] : ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p class="description"><?php esc_html_e('No webhook events logged yet.', 'blue-bird-media-member-market'); ?></p>
                <?php endif; ?>

                <?php submit_button(__('Save Payment Settings', 'blue-bird-media-member-market')); ?>
            </form>
        </div>
        <?php
    }

    public static function save_payment_settings() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to edit these settings.', 'blue-bird-media-member-market'));
        }

        check_admin_referer('bluebird_member_market_membership_payment_settings');

        $stripe_publishable = isset($_POST['bluebird_member_market_stripe_publishable_key']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_stripe_publishable_key'])) : '';
        $stripe_secret = isset($_POST['bluebird_member_market_stripe_secret_key']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_stripe_secret_key'])) : '';
        $stripe_webhook_secret = isset($_POST['bluebird_member_market_stripe_webhook_secret']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_stripe_webhook_secret'])) : '';
        $grace_hours = isset($_POST['bluebird_member_market_membership_grace_hours']) ? max(0, (int) $_POST['bluebird_member_market_membership_grace_hours']) : 48;
        $renewal_subject = isset($_POST['bluebird_member_market_email_renewal_subject']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_email_renewal_subject'])) : self::default_renewal_email_subject();
        $renewal_body = isset($_POST['bluebird_member_market_email_renewal_body']) ? sanitize_textarea_field(wp_unslash($_POST['bluebird_member_market_email_renewal_body'])) : self::default_renewal_email_body();
        $dunning_subject = isset($_POST['bluebird_member_market_email_dunning_subject']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_email_dunning_subject'])) : self::default_dunning_email_subject();
        $dunning_body = isset($_POST['bluebird_member_market_email_dunning_body']) ? sanitize_textarea_field(wp_unslash($_POST['bluebird_member_market_email_dunning_body'])) : self::default_dunning_email_body();

        update_option(self::OPTION_STRIPE_PUBLISHABLE_KEY, $stripe_publishable);
        update_option(self::OPTION_STRIPE_SECRET_KEY, $stripe_secret);
        update_option(self::OPTION_STRIPE_WEBHOOK_SECRET, $stripe_webhook_secret);
        update_option(self::OPTION_MEMBERSHIP_GRACE_HOURS, (string) $grace_hours);
        update_option(self::OPTION_EMAIL_RENEWAL_SUBJECT, $renewal_subject);
        update_option(self::OPTION_EMAIL_RENEWAL_BODY, $renewal_body);
        update_option(self::OPTION_EMAIL_DUNNING_SUBJECT, $dunning_subject);
        update_option(self::OPTION_EMAIL_DUNNING_BODY, $dunning_body);

        $redirect = add_query_arg(
            array(
                'page' => self::ADMIN_PAYMENT_SETTINGS_SLUG,
                'settings-updated' => '1',
            ),
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect);
        exit;
    }

    public static function render_diagnostics_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $events = self::get_webhook_event_log();
        $audit_log = self::get_audit_log();
        $last_maintenance_run = (string) get_option(self::OPTION_LAST_MAINTENANCE_RUN, '');
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Membership Diagnostics', 'blue-bird-media-member-market'); ?></h1>
            <?php if (isset($_GET['diag-updated']) && (string) wp_unslash($_GET['diag-updated']) === '1') : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Diagnostics action completed.', 'blue-bird-media-member-market'); ?></p></div>
            <?php endif; ?>

            <p><?php esc_html_e('Use this screen to inspect webhook processing health and export logs for support.', 'blue-bird-media-member-market'); ?></p>
            <p>
                <strong><?php esc_html_e('Last Maintenance Run (UTC):', 'blue-bird-media-member-market'); ?></strong>
                <?php echo esc_html($last_maintenance_run !== '' ? $last_maintenance_run : __('Not run yet', 'blue-bird-media-member-market')); ?>
            </p>

            <p>
                <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=bluebird_member_market_export_webhook_logs'), 'bluebird_member_market_export_webhook_logs')); ?>" class="button button-primary">
                    <?php esc_html_e('Export Webhook Logs (CSV)', 'blue-bird-media-member-market'); ?>
                </a>
                <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=bluebird_member_market_clear_webhook_logs'), 'bluebird_member_market_clear_webhook_logs')); ?>" class="button button-secondary" onclick="return confirm('<?php echo esc_js(__('Clear all webhook logs and processed-event IDs?', 'blue-bird-media-member-market')); ?>');">
                    <?php esc_html_e('Clear Logs', 'blue-bird-media-member-market'); ?>
                </a>
            </p>

            <?php if (!empty($events)) : ?>
                <table class="widefat striped" role="presentation">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Time (UTC)', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Provider', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Event', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Status', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Details', 'blue-bird-media-member-market'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $entry) : ?>
                            <tr>
                                <td><?php echo esc_html(isset($entry['received_at']) ? (string) $entry['received_at'] : ''); ?></td>
                                <td><?php echo esc_html(isset($entry['provider']) ? (string) $entry['provider'] : ''); ?></td>
                                <td><?php echo esc_html(isset($entry['event_type']) ? (string) $entry['event_type'] : ''); ?></td>
                                <td><?php echo esc_html(isset($entry['status']) ? (string) $entry['status'] : ''); ?></td>
                                <td><?php echo esc_html(isset($entry['error_code']) ? (string) $entry['error_code'] : ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><?php esc_html_e('No webhook events logged yet.', 'blue-bird-media-member-market'); ?></p>
            <?php endif; ?>

            <h2><?php esc_html_e('Audit Log', 'blue-bird-media-member-market'); ?></h2>
            <?php if (!empty($audit_log)) : ?>
                <table class="widefat striped" role="presentation">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Time (UTC)', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Action', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('User ID', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Actor', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Details', 'blue-bird-media-member-market'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($audit_log as $item) : ?>
                            <tr>
                                <td><?php echo esc_html(isset($item['recorded_at']) ? (string) $item['recorded_at'] : ''); ?></td>
                                <td><?php echo esc_html(isset($item['action']) ? (string) $item['action'] : ''); ?></td>
                                <td><?php echo esc_html(isset($item['user_id']) ? (string) $item['user_id'] : ''); ?></td>
                                <td><?php echo esc_html(isset($item['actor_user_id']) ? (string) $item['actor_user_id'] : ''); ?></td>
                                <td><code><?php echo esc_html(isset($item['details_json']) ? (string) $item['details_json'] : ''); ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><?php esc_html_e('No audit entries yet.', 'blue-bird-media-member-market'); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function clear_webhook_logs() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'blue-bird-media-member-market'));
        }

        check_admin_referer('bluebird_member_market_clear_webhook_logs');

        delete_option(self::OPTION_WEBHOOK_EVENT_LOG);
        delete_option(self::OPTION_WEBHOOK_PROCESSED_EVENTS);
        delete_option(self::OPTION_STRIPE_WEBHOOK_LAST_EVENT);

        $redirect = add_query_arg(
            array(
                'page' => self::ADMIN_DIAGNOSTICS_SLUG,
                'diag-updated' => '1',
            ),
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect);
        exit;
    }

    public static function export_webhook_logs() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'blue-bird-media-member-market'));
        }

        check_admin_referer('bluebird_member_market_export_webhook_logs');

        $events = self::get_webhook_event_log();
        $filename = 'blue-bird-member-market-webhook-logs-' . gmdate('Ymd-His') . '.csv';

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');
        if ($output === false) {
            wp_die(esc_html__('Unable to export webhook logs.', 'blue-bird-media-member-market'));
        }

        fputcsv($output, array('received_at_utc', 'provider', 'event_type', 'status', 'error_code'));
        foreach ($events as $entry) {
            fputcsv(
                $output,
                array(
                    isset($entry['received_at']) ? (string) $entry['received_at'] : '',
                    isset($entry['provider']) ? (string) $entry['provider'] : '',
                    isset($entry['event_type']) ? (string) $entry['event_type'] : '',
                    isset($entry['status']) ? (string) $entry['status'] : '',
                    isset($entry['error_code']) ? (string) $entry['error_code'] : '',
                )
            );
        }
        fclose($output);
        exit;
    }

    public static function render_members_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $members = self::find_members($search, 200);
        $plans = get_posts(array(
            'post_type' => self::PLAN_POST_TYPE,
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Membership Members', 'blue-bird-media-member-market'); ?></h1>
            <?php if (isset($_GET['members-updated']) && (string) wp_unslash($_GET['members-updated']) === '1') : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Member action completed.', 'blue-bird-media-member-market'); ?></p></div>
            <?php endif; ?>

            <form method="get" style="margin: 10px 0;">
                <input type="hidden" name="post_type" value="<?php echo esc_attr(self::PLAN_POST_TYPE); ?>" />
                                        <input type="hidden" name="page" value="<?php echo esc_attr(self::ADMIN_MEMBERS_SLUG); ?>" />
                <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search by name or email', 'blue-bird-media-member-market'); ?>" class="regular-text" />
                <button type="submit" class="button button-secondary"><?php esc_html_e('Search', 'blue-bird-media-member-market'); ?></button>
                <a href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('action' => 'bluebird_member_market_membership_export_members', 's' => $search), admin_url('admin-post.php')), 'bluebird_member_market_membership_export_members')); ?>" class="button button-primary"><?php esc_html_e('Export Members CSV', 'blue-bird-media-member-market'); ?></a>
            </form>

            <?php if (empty($members)) : ?>
                <p><?php esc_html_e('No members found.', 'blue-bird-media-member-market'); ?></p>
            <?php else : ?>
                <table class="widefat striped" role="presentation">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('User', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Email', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Plan', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Status', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Expires', 'blue-bird-media-member-market'); ?></th>
                            <th><?php esc_html_e('Actions', 'blue-bird-media-member-market'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member) : ?>
                            <?php
                            $user_id = isset($member['user_id']) ? (int) $member['user_id'] : 0;
                            $membership = self::get_user_membership($user_id);
                            ?>
                            <tr>
                                <td><?php echo esc_html(isset($member['display_name']) ? (string) $member['display_name'] : ''); ?></td>
                                <td><?php echo esc_html(isset($member['user_email']) ? (string) $member['user_email'] : ''); ?></td>
                                <td><?php echo esc_html(isset($membership['plan_name']) ? (string) $membership['plan_name'] : ''); ?></td>
                                <td>
                                    <?php
                                    $status = !empty($membership['is_active']) ? __('Active', 'blue-bird-media-member-market') : __('Expired', 'blue-bird-media-member-market');
                                    if (!empty($membership['is_in_grace'])) {
                                        $status = __('In Grace', 'blue-bird-media-member-market');
                                    }
                                    echo esc_html($status);
                                    ?>
                                </td>
                                <td><?php echo esc_html(isset($membership['expires_at']) ? (string) $membership['expires_at'] : ''); ?></td>
                                <td>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:grid; gap:6px;">
                                        <?php wp_nonce_field('bluebird_member_market_membership_member_action'); ?>
                                        <input type="hidden" name="action" value="bluebird_member_market_membership_member_action" />
                                        <input type="hidden" name="user_id" value="<?php echo esc_attr((string) $user_id); ?>" />
                                        <input type="text" name="reason" class="regular-text" placeholder="<?php esc_attr_e('Reason (audit note)', 'blue-bird-media-member-market'); ?>" />
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            <button type="submit" class="button button-secondary" name="member_action_type" value="extend_30"><?php esc_html_e('Extend +30d', 'blue-bird-media-member-market'); ?></button>
                                            <button type="submit" class="button button-secondary" name="member_action_type" value="clear_grace"><?php esc_html_e('Clear Grace', 'blue-bird-media-member-market'); ?></button>
                                            <button type="submit" class="button button-secondary" name="member_action_type" value="cancel"><?php esc_html_e('Cancel', 'blue-bird-media-member-market'); ?></button>
                                        </div>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <select name="assign_plan_id">
                                                <option value="0"><?php esc_html_e('Assign plan...', 'blue-bird-media-member-market'); ?></option>
                                                <?php foreach ($plans as $plan) : ?>
                                                    <option value="<?php echo esc_attr((string) $plan->ID); ?>"><?php echo esc_html((string) $plan->post_title); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="button button-primary" name="member_action_type" value="assign_plan"><?php esc_html_e('Assign', 'blue-bird-media-member-market'); ?></button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function handle_member_action() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'blue-bird-media-member-market'));
        }

        check_admin_referer('bluebird_member_market_membership_member_action');

        $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
        $action_type = isset($_POST['member_action_type']) ? sanitize_key(wp_unslash($_POST['member_action_type'])) : '';
        $assign_plan_id = isset($_POST['assign_plan_id']) ? (int) $_POST['assign_plan_id'] : 0;
        $reason = isset($_POST['reason']) ? sanitize_text_field(wp_unslash($_POST['reason'])) : '';

        if ($user_id <= 0 || !get_user_by('id', $user_id)) {
            wp_die(esc_html__('Invalid user.', 'blue-bird-media-member-market'));
        }

        if ($action_type === 'cancel') {
            self::cancel_user_membership($user_id);
            self::add_audit_log('admin_cancel_membership', $user_id, array('reason' => $reason));
        } elseif ($action_type === 'clear_grace') {
            delete_user_meta($user_id, self::USER_META_GRACE_UNTIL);
            self::add_audit_log('admin_clear_grace', $user_id, array('reason' => $reason));
        } elseif ($action_type === 'extend_30') {
            $expires_at = (string) get_user_meta($user_id, self::USER_META_EXPIRES_AT, true);
            $base = $expires_at !== '' ? strtotime($expires_at . ' UTC') : time();
            if (!$base || $base < time()) {
                $base = time();
            }
            update_user_meta($user_id, self::USER_META_EXPIRES_AT, gmdate('Y-m-d H:i:s', $base + (30 * DAY_IN_SECONDS)));
            self::add_audit_log('admin_extend_membership_30_days', $user_id, array('reason' => $reason));
        } elseif ($action_type === 'assign_plan') {
            if ($assign_plan_id > 0 && get_post_type($assign_plan_id) === self::PLAN_POST_TYPE) {
                self::grant_membership_to_user($user_id, $assign_plan_id);
                self::add_audit_log('admin_assign_plan', $user_id, array('plan_id' => $assign_plan_id, 'reason' => $reason));
            }
        }

        self::clear_user_membership_cache($user_id);

        $redirect = add_query_arg(
            array(
                'page' => self::ADMIN_MEMBERS_SLUG,
                'members-updated' => '1',
            ),
            admin_url('admin.php')
        );
        wp_safe_redirect($redirect);
        exit;
    }

    public static function export_members_csv() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'blue-bird-media-member-market'));
        }

        check_admin_referer('bluebird_member_market_membership_export_members');
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $members = self::find_members($search, 2000);

        $filename = 'blue-bird-member-market-members-' . gmdate('Ymd-His') . '.csv';
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        $output = fopen('php://output', 'w');
        if ($output === false) {
            wp_die(esc_html__('Unable to export members.', 'blue-bird-media-member-market'));
        }

        fputcsv($output, array('user_id', 'name', 'email', 'plan_id', 'plan_name', 'status', 'expires_at_utc', 'grace_until_utc'));
        foreach ($members as $member) {
            $user_id = isset($member['user_id']) ? (int) $member['user_id'] : 0;
            $membership = self::get_user_membership($user_id);
            $status = !empty($membership['is_active']) ? 'active' : 'expired';
            if (!empty($membership['is_in_grace'])) {
                $status = 'grace';
            }
            fputcsv($output, array(
                $user_id,
                isset($member['display_name']) ? (string) $member['display_name'] : '',
                isset($member['user_email']) ? (string) $member['user_email'] : '',
                isset($membership['plan_id']) ? (int) $membership['plan_id'] : 0,
                isset($membership['plan_name']) ? (string) $membership['plan_name'] : '',
                $status,
                isset($membership['expires_at']) ? (string) $membership['expires_at'] : '',
                isset($membership['grace_until']) ? (string) $membership['grace_until'] : '',
            ));
        }

        fclose($output);
        exit;
    }

    public static function register_rest_routes() {
        register_rest_route(
            'blue-bird-media-member-market/v1',
            '/webhooks/stripe',
            array(
                'methods' => 'POST',
                'callback' => array(__CLASS__, 'handle_stripe_webhook'),
                'permission_callback' => '__return_true',
            )
        );
    }

    public static function handle_stripe_webhook(WP_REST_Request $request) {
        $secret = self::get_payment_setting(self::OPTION_STRIPE_WEBHOOK_SECRET);
        if ($secret === '') {
            self::record_stripe_webhook_event('', 'failed', 'webhook_secret_missing');
            return new WP_REST_Response(array('ok' => false, 'error' => 'Stripe webhook secret is not configured.'), 400);
        }

        $payload = (string) $request->get_body();
        $signature = isset($_SERVER['HTTP_STRIPE_SIGNATURE']) ? (string) wp_unslash($_SERVER['HTTP_STRIPE_SIGNATURE']) : '';
        if (!self::verify_stripe_webhook_signature($payload, $signature, $secret)) {
            self::record_stripe_webhook_event('', 'failed', 'invalid_signature');
            return new WP_REST_Response(array('ok' => false, 'error' => 'Invalid Stripe signature.'), 400);
        }

        $event = json_decode($payload, true);
        if (!is_array($event) || empty($event['type']) || empty($event['data']['object']) || !is_array($event['data']['object'])) {
            self::record_stripe_webhook_event('', 'failed', 'malformed_payload');
            return new WP_REST_Response(array('ok' => false, 'error' => 'Malformed Stripe payload.'), 400);
        }

        $event_id = isset($event['id']) ? (string) $event['id'] : '';
        if (self::is_duplicate_webhook_event('stripe', $event_id)) {
            self::record_stripe_webhook_event((string) $event['type'], 'duplicate', 'duplicate_event');
            return new WP_REST_Response(array('ok' => true, 'duplicate' => true), 200);
        }

        try {
            self::process_stripe_webhook_event($event);
            self::mark_webhook_event_processed('stripe', $event_id);
            self::record_stripe_webhook_event((string) $event['type'], 'processed', '');
        } catch (Throwable $exception) {
            self::record_stripe_webhook_event((string) $event['type'], 'failed', 'processing_error');
            return new WP_REST_Response(array('ok' => false, 'error' => 'Stripe event processing failed.'), 500);
        }

        return new WP_REST_Response(array('ok' => true), 200);
    }

    public static function maybe_handle_checkout_start() {
        if (isset($_GET['bluebird_member_market_product_checkout']) && (string) wp_unslash($_GET['bluebird_member_market_product_checkout']) === '1') {
            $provider = isset($_GET['provider']) ? sanitize_key(wp_unslash($_GET['provider'])) : '';
            $product_id = isset($_GET['product']) ? (int) $_GET['product'] : 0;
            $redirect_to = isset($_GET['redirect_to'])
                ? self::sanitize_redirect((string) wp_unslash($_GET['redirect_to']), self::get_product_page_url($product_id))
                : self::get_product_page_url($product_id);

            if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE || get_post_status($product_id) !== 'publish') {
                self::redirect_with_error($redirect_to, __('Invalid product selected.', 'blue-bird-media-member-market'));
            }

            if (!is_user_logged_in()) {
                $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
                $checkout_url = $request_uri !== '' ? home_url($request_uri) : self::get_product_page_url($product_id);
                wp_safe_redirect(self::get_login_page_url($checkout_url));
                exit;
            }

            if ($provider === 'stripe') {
                self::start_stripe_product_checkout($product_id, $redirect_to);
            }

            self::redirect_with_error($redirect_to, __('Unsupported payment provider.', 'blue-bird-media-member-market'));
        }

        if (!isset($_GET['bluebird_member_market_checkout']) || (string) wp_unslash($_GET['bluebird_member_market_checkout']) !== '1') {
            return;
        }

        $provider = isset($_GET['provider']) ? sanitize_key(wp_unslash($_GET['provider'])) : '';
        $plan_id = isset($_GET['plan']) ? (int) $_GET['plan'] : 0;
        $redirect_to = isset($_GET['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_GET['redirect_to']), self::get_plan_page_url())
            : self::get_plan_page_url();

        if ($plan_id <= 0 || get_post_type($plan_id) !== self::PLAN_POST_TYPE || get_post_status($plan_id) !== 'publish') {
            self::redirect_with_error($redirect_to, __('Invalid plan selected.', 'blue-bird-media-member-market'));
        }

        if (!is_user_logged_in()) {
            $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
            $checkout_url = $request_uri !== '' ? home_url($request_uri) : self::get_plan_page_url();
            $login_url = self::get_login_page_url($checkout_url);
            wp_safe_redirect($login_url);
            exit;
        }

        if (!self::is_paid_subscription_plan($plan_id)) {
            $user_id = (int) get_current_user_id();
            if (self::user_has_used_free_trial($user_id)) {
                self::redirect_with_error($redirect_to, __('Free trial is already used on this account. Purchase a monthly or yearly subscription to continue.', 'blue-bird-media-member-market'));
            }
        }

        if ($provider === 'stripe') {
            self::start_stripe_checkout($plan_id, $redirect_to);
        }

        self::redirect_with_error($redirect_to, __('Unsupported payment provider.', 'blue-bird-media-member-market'));
    }

    public static function maybe_handle_checkout_result() {
        if (isset($_GET['product_checkout'])) {
            $status = sanitize_key((string) wp_unslash($_GET['product_checkout']));
            $provider = isset($_GET['provider']) ? sanitize_key(wp_unslash($_GET['provider'])) : '';
            $product_id = isset($_GET['product']) ? (int) $_GET['product'] : 0;
            $redirect_to = isset($_GET['redirect_to'])
                ? self::sanitize_redirect((string) wp_unslash($_GET['redirect_to']), self::get_product_page_url($product_id))
                : self::get_product_page_url($product_id);

            if ($status === 'success' && $provider === 'stripe') {
                self::finalize_stripe_product_checkout($product_id, $redirect_to);
                return;
            }
        }

        if (!isset($_GET['membership_checkout'])) {
            return;
        }

        $status = sanitize_key((string) wp_unslash($_GET['membership_checkout']));
        $provider = isset($_GET['provider']) ? sanitize_key(wp_unslash($_GET['provider'])) : '';
        $plan_id = isset($_GET['plan']) ? (int) $_GET['plan'] : 0;
        $redirect_to = isset($_GET['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_GET['redirect_to']), self::get_plan_page_url())
            : self::get_plan_page_url();

        if ($status !== 'success') {
            return;
        }

        if ($provider === 'stripe') {
            self::finalize_stripe_checkout($plan_id, $redirect_to);
            return;
        }

    }

    public static function maybe_enforce_content_access() {
        if (is_admin() || wp_doing_ajax()) {
            return;
        }

        $post_types = self::get_content_access_post_types();
        if (empty($post_types) || !is_singular($post_types)) {
            return;
        }

        $post_id = (int) get_queried_object_id();
        if ($post_id <= 0 || !self::content_requires_membership($post_id)) {
            return;
        }

        $redirect_to = get_permalink($post_id);
        if (!$redirect_to) {
            $redirect_to = home_url('/');
        }

        if (!is_user_logged_in()) {
            wp_safe_redirect(self::get_login_page_url($redirect_to));
            exit;
        }

        if (!self::can_user_access_content((int) get_current_user_id(), $post_id)) {
            $target = self::get_plan_page_url();
            $target = add_query_arg('membership_required', '1', $target);
            $target = add_query_arg('redirect_to', $redirect_to, $target);
            wp_safe_redirect($target);
            exit;
        }
    }

    private static function start_stripe_checkout($plan_id, $redirect_to) {
        $secret_key = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY);
        $price_identifier = (string) get_post_meta($plan_id, self::PLAN_META_STRIPE_PRICE_ID, true);
        $user_id = (int) get_current_user_id();

        if ($secret_key === '' || $price_identifier === '') {
            self::redirect_with_error($redirect_to, __('Stripe is not configured for this plan. Add a Stripe Price ID to the plan and keys in Payment Settings.', 'blue-bird-media-member-market'));
        }

        $resolved_price = self::resolve_stripe_price_id($secret_key, $price_identifier);
        if (!empty($resolved_price['error'])) {
            self::redirect_with_error($redirect_to, (string) $resolved_price['error']);
        }

        $price_id = isset($resolved_price['price_id']) ? (string) $resolved_price['price_id'] : '';
        if ($price_id === '') {
            self::redirect_with_error($redirect_to, __('Stripe price could not be resolved for this plan.', 'blue-bird-media-member-market'));
        }

        $success_url = add_query_arg(array(
            'membership_checkout' => 'success',
            'provider' => 'stripe',
            'plan' => $plan_id,
            'session_id' => '{CHECKOUT_SESSION_ID}',
            'redirect_to' => $redirect_to,
        ), home_url('/'));
        $cancel_url = add_query_arg(array(
            'membership_checkout' => 'cancel',
            'provider' => 'stripe',
            'plan' => $plan_id,
            'redirect_to' => $redirect_to,
        ), home_url('/'));

        $response = wp_remote_post('https://api.stripe.com/v1/checkout/sessions', array(
            'timeout' => 20,
            'headers' => array(
                'Authorization' => 'Bearer ' . $secret_key,
            ),
            'body' => array(
                'mode' => 'subscription',
                'success_url' => $success_url,
                'cancel_url' => $cancel_url,
                'line_items[0][price]' => $price_id,
                'line_items[0][quantity]' => 1,
                'client_reference_id' => (string) $user_id,
                'metadata[plan_id]' => (string) $plan_id,
                'metadata[user_id]' => (string) $user_id,
                'subscription_data[metadata][plan_id]' => (string) $plan_id,
                'subscription_data[metadata][user_id]' => (string) $user_id,
            ),
        ));

        if (is_wp_error($response)) {
            self::redirect_with_error($redirect_to, __('Unable to connect to Stripe.', 'blue-bird-media-member-market'));
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($body) || empty($body['url'])) {
            $stripe_error = '';
            if (is_array($body) && isset($body['error']) && is_array($body['error']) && !empty($body['error']['message'])) {
                $stripe_error = (string) $body['error']['message'];
            }

            $message = __('Stripe checkout session could not be created.', 'blue-bird-media-member-market');
            if ($stripe_error !== '') {
                $message .= ' ' . sprintf(
                    /* translators: %s: Stripe API error message */
                    __('Details: %s', 'blue-bird-media-member-market'),
                    $stripe_error
                );
            }

            self::redirect_with_error($redirect_to, $message);
        }

        wp_redirect((string) $body['url']);
        exit;
    }

    private static function start_stripe_product_checkout($product_id, $redirect_to) {
        $secret_key = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY);
        $price_identifier = (string) get_post_meta($product_id, self::PRODUCT_META_STRIPE_PRICE_ID, true);
        $user_id = (int) get_current_user_id();

        if ($secret_key === '' || $price_identifier === '') {
            self::redirect_with_error($redirect_to, __('Stripe is not configured for this product. Add a Stripe Price ID to the product and save your Stripe keys in Payment Settings.', 'blue-bird-media-member-market'));
        }

        $resolved_price = self::resolve_stripe_one_time_price_id($secret_key, $price_identifier);
        if (!empty($resolved_price['error'])) {
            self::redirect_with_error($redirect_to, (string) $resolved_price['error']);
        }

        $price_id = isset($resolved_price['price_id']) ? (string) $resolved_price['price_id'] : '';
        if ($price_id === '') {
            self::redirect_with_error($redirect_to, __('Stripe price could not be resolved for this product.', 'blue-bird-media-member-market'));
        }

        $success_url = add_query_arg(
            array(
                'product_checkout' => 'success',
                'provider' => 'stripe',
                'product' => $product_id,
                'session_id' => '{CHECKOUT_SESSION_ID}',
                'redirect_to' => $redirect_to,
            ),
            home_url('/')
        );
        $cancel_url = add_query_arg(
            array(
                'product_checkout' => 'cancel',
                'provider' => 'stripe',
                'product' => $product_id,
                'redirect_to' => $redirect_to,
            ),
            home_url('/')
        );

        $response = wp_remote_post(
            'https://api.stripe.com/v1/checkout/sessions',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $secret_key,
                ),
                'body' => array(
                    'mode' => 'payment',
                    'success_url' => $success_url,
                    'cancel_url' => $cancel_url,
                    'line_items[0][price]' => $price_id,
                    'line_items[0][quantity]' => 1,
                    'client_reference_id' => (string) $user_id,
                    'metadata[item_type]' => 'product',
                    'metadata[product_id]' => (string) $product_id,
                    'metadata[user_id]' => (string) $user_id,
                ),
            )
        );

        if (is_wp_error($response)) {
            self::redirect_with_error($redirect_to, __('Unable to connect to Stripe.', 'blue-bird-media-member-market'));
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($body) || empty($body['url'])) {
            $stripe_error = '';
            if (is_array($body) && isset($body['error']) && is_array($body['error']) && !empty($body['error']['message'])) {
                $stripe_error = (string) $body['error']['message'];
            }

            $message = __('Stripe checkout session could not be created for this product.', 'blue-bird-media-member-market');
            if ($stripe_error !== '') {
                $message .= ' ' . sprintf(
                    /* translators: %s: Stripe API error message */
                    __('Details: %s', 'blue-bird-media-member-market'),
                    $stripe_error
                );
            }

            self::redirect_with_error($redirect_to, $message);
        }

        wp_redirect((string) $body['url']);
        exit;
    }

    private static function resolve_stripe_price_id($secret_key, $identifier) {
        $identifier = trim((string) $identifier);
        if ($identifier === '') {
            return array(
                'price_id' => '',
                'error' => __('Stripe Price ID is required.', 'blue-bird-media-member-market'),
            );
        }

        if (strpos($identifier, 'price_') === 0) {
            return array(
                'price_id' => $identifier,
                'error' => '',
            );
        }

        if (strpos($identifier, 'prod_') !== 0) {
            return array(
                'price_id' => '',
                'error' => __('Stripe identifier must be a Price ID (price_...) or Product ID (prod_...).', 'blue-bird-media-member-market'),
            );
        }

        $response = wp_remote_get(
            'https://api.stripe.com/v1/products/' . rawurlencode($identifier) . '?expand[]=default_price',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $secret_key,
                ),
            )
        );

        if (is_wp_error($response)) {
            return array(
                'price_id' => '',
                'error' => __('Unable to load Stripe product details.', 'blue-bird-media-member-market'),
            );
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($body)) {
            $stripe_error = '';
            if (isset($body['error']) && is_array($body['error']) && !empty($body['error']['message'])) {
                $stripe_error = (string) $body['error']['message'];
            }

            $message = __('Unable to resolve Stripe product to a price.', 'blue-bird-media-member-market');
            if ($stripe_error !== '') {
                $message .= ' ' . sprintf(
                    /* translators: %s: Stripe API error message */
                    __('Details: %s', 'blue-bird-media-member-market'),
                    $stripe_error
                );
            }

            return array(
                'price_id' => '',
                'error' => $message,
            );
        }

        $default_price = isset($body['default_price']) ? $body['default_price'] : '';
        if (is_array($default_price)) {
            $resolved_id = isset($default_price['id']) ? (string) $default_price['id'] : '';
            $is_recurring = !empty($default_price['recurring']);
            if ($resolved_id === '' || !$is_recurring) {
                return array(
                    'price_id' => '',
                    'error' => __('Stripe product default price must be a recurring subscription price.', 'blue-bird-media-member-market'),
                );
            }

            return array(
                'price_id' => $resolved_id,
                'error' => '',
            );
        }

        if (is_string($default_price) && strpos($default_price, 'price_') === 0) {
            return array(
                'price_id' => $default_price,
                'error' => '',
            );
        }

        return array(
            'price_id' => '',
            'error' => __('Stripe product does not have a default recurring price. Use a Price ID (price_...) instead.', 'blue-bird-media-member-market'),
        );
    }

    private static function resolve_stripe_one_time_price_id($secret_key, $identifier) {
        $identifier = trim((string) $identifier);
        if ($identifier === '') {
            return array(
                'price_id' => '',
                'error' => __('Stripe Price ID is required.', 'blue-bird-media-member-market'),
            );
        }

        if (strpos($identifier, 'price_') === 0) {
            return array(
                'price_id' => $identifier,
                'error' => '',
            );
        }

        if (strpos($identifier, 'prod_') !== 0) {
            return array(
                'price_id' => '',
                'error' => __('Stripe identifier must be a Price ID (price_...) or Product ID (prod_...).', 'blue-bird-media-member-market'),
            );
        }

        $response = wp_remote_get(
            'https://api.stripe.com/v1/products/' . rawurlencode($identifier) . '?expand[]=default_price',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $secret_key,
                ),
            )
        );

        if (is_wp_error($response)) {
            return array(
                'price_id' => '',
                'error' => __('Unable to load Stripe product details.', 'blue-bird-media-member-market'),
            );
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($body)) {
            $stripe_error = '';
            if (isset($body['error']) && is_array($body['error']) && !empty($body['error']['message'])) {
                $stripe_error = (string) $body['error']['message'];
            }

            $message = __('Unable to resolve Stripe product to a price.', 'blue-bird-media-member-market');
            if ($stripe_error !== '') {
                $message .= ' ' . sprintf(
                    /* translators: %s: Stripe API error message */
                    __('Details: %s', 'blue-bird-media-member-market'),
                    $stripe_error
                );
            }

            return array(
                'price_id' => '',
                'error' => $message,
            );
        }

        $default_price = isset($body['default_price']) ? $body['default_price'] : '';
        if (is_array($default_price)) {
            $resolved_id = isset($default_price['id']) ? (string) $default_price['id'] : '';
            $is_recurring = !empty($default_price['recurring']);
            if ($resolved_id === '') {
                return array(
                    'price_id' => '',
                    'error' => __('Stripe product does not have a default one-time price. Use a Price ID (price_...) instead.', 'blue-bird-media-member-market'),
                );
            }

            if ($is_recurring) {
                return array(
                    'price_id' => '',
                    'error' => __('Stripe product default price must be a one-time price for digital products.', 'blue-bird-media-member-market'),
                );
            }

            return array(
                'price_id' => $resolved_id,
                'error' => '',
            );
        }

        if (is_string($default_price) && strpos($default_price, 'price_') === 0) {
            return array(
                'price_id' => $default_price,
                'error' => '',
            );
        }

        return array(
            'price_id' => '',
            'error' => __('Stripe product does not have a default one-time price. Use a Price ID (price_...) instead.', 'blue-bird-media-member-market'),
        );
    }

    private static function finalize_stripe_checkout($plan_id, $redirect_to) {
        if (!is_user_logged_in()) {
            self::redirect_with_error($redirect_to, __('Log in to complete your membership purchase.', 'blue-bird-media-member-market'));
        }

        $plan_id = (int) $plan_id;
        if ($plan_id <= 0 || get_post_type($plan_id) !== self::PLAN_POST_TYPE) {
            self::redirect_with_error($redirect_to, __('Invalid plan selected.', 'blue-bird-media-member-market'));
        }

        $session_id = isset($_GET['session_id']) ? sanitize_text_field(wp_unslash($_GET['session_id'])) : '';
        if ($session_id === '') {
            self::redirect_with_error($redirect_to, __('Stripe checkout session is missing.', 'blue-bird-media-member-market'));
        }

        $secret_key = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY);
        if ($secret_key === '') {
            self::redirect_with_error($redirect_to, __('Stripe is not configured.', 'blue-bird-media-member-market'));
        }

        $response = wp_remote_get(add_query_arg(array('expand[0]' => 'subscription'), 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($session_id)), array(
            'timeout' => 20,
            'headers' => array(
                'Authorization' => 'Bearer ' . $secret_key,
            ),
        ));

        if (is_wp_error($response)) {
            self::redirect_with_error($redirect_to, __('Unable to validate Stripe checkout session.', 'blue-bird-media-member-market'));
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status_code < 200 || $status_code >= 300 || !is_array($body)) {
            $stripe_error = '';
            if (is_array($body) && isset($body['error']) && is_array($body['error']) && !empty($body['error']['message'])) {
                $stripe_error = (string) $body['error']['message'];
            }

            $message = __('Stripe checkout validation failed.', 'blue-bird-media-member-market');
            if ($stripe_error !== '') {
                $message .= ' ' . sprintf(
                    /* translators: %s: Stripe API error message */
                    __('Details: %s', 'blue-bird-media-member-market'),
                    $stripe_error
                );
            }

            self::redirect_with_error($redirect_to, $message);
        }

        $checkout_status = isset($body['status']) ? (string) $body['status'] : '';
        $payment_status = isset($body['payment_status']) ? (string) $body['payment_status'] : '';
        if ($checkout_status !== 'complete' || ($payment_status !== 'paid' && $payment_status !== 'no_payment_required')) {
            self::redirect_with_error($redirect_to, __('Stripe checkout is not completed yet.', 'blue-bird-media-member-market'));
        }

        $current_user_id = (int) get_current_user_id();
        $session_user_id = isset($body['client_reference_id']) ? (int) $body['client_reference_id'] : 0;
        if ($session_user_id > 0 && $session_user_id !== $current_user_id) {
            self::redirect_with_error($redirect_to, __('This checkout session does not belong to your account.', 'blue-bird-media-member-market'));
        }

        if (!self::is_paid_subscription_plan($plan_id) && self::user_has_used_free_trial($current_user_id)) {
            self::redirect_with_error($redirect_to, __('Free trial is already used on this account. Purchase a monthly or yearly subscription to continue.', 'blue-bird-media-member-market'));
        }

        $stripe_customer_id = isset($body['customer']) ? (string) $body['customer'] : '';
        if ($stripe_customer_id !== '') {
            update_user_meta($current_user_id, self::USER_META_STRIPE_CUSTOMER_ID, $stripe_customer_id);
        }

        $subscription = isset($body['subscription']) ? $body['subscription'] : null;
        if (is_array($subscription) && !empty($subscription['id'])) {
            self::sync_membership_from_stripe_subscription($current_user_id, $plan_id, $subscription, $stripe_customer_id);
        } else {
            self::grant_membership_to_user($current_user_id, $plan_id);
        }

        $target = self::sanitize_redirect($redirect_to, self::get_courses_page_url());
        $target = add_query_arg('membership_success', '1', $target);
        wp_safe_redirect($target);
        exit;
    }

    private static function finalize_stripe_product_checkout($product_id, $redirect_to) {
        if (!is_user_logged_in()) {
            self::redirect_with_error($redirect_to, __('Log in to complete your product purchase.', 'blue-bird-media-member-market'));
        }

        $product_id = (int) $product_id;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            self::redirect_with_error($redirect_to, __('Invalid product selected.', 'blue-bird-media-member-market'));
        }

        $session_id = isset($_GET['session_id']) ? sanitize_text_field(wp_unslash($_GET['session_id'])) : '';
        if ($session_id === '') {
            self::redirect_with_error($redirect_to, __('Stripe checkout session is missing.', 'blue-bird-media-member-market'));
        }

        $secret_key = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY);
        if ($secret_key === '') {
            self::redirect_with_error($redirect_to, __('Stripe is not configured.', 'blue-bird-media-member-market'));
        }

        $response = wp_remote_get(
            'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($session_id),
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $secret_key,
                ),
            )
        );

        if (is_wp_error($response)) {
            self::redirect_with_error($redirect_to, __('Unable to validate Stripe checkout session.', 'blue-bird-media-member-market'));
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status_code < 200 || $status_code >= 300 || !is_array($body)) {
            $stripe_error = '';
            if (is_array($body) && isset($body['error']) && is_array($body['error']) && !empty($body['error']['message'])) {
                $stripe_error = (string) $body['error']['message'];
            }

            $message = __('Stripe checkout validation failed.', 'blue-bird-media-member-market');
            if ($stripe_error !== '') {
                $message .= ' ' . sprintf(
                    /* translators: %s: Stripe API error message */
                    __('Details: %s', 'blue-bird-media-member-market'),
                    $stripe_error
                );
            }

            self::redirect_with_error($redirect_to, $message);
        }

        $checkout_status = isset($body['status']) ? (string) $body['status'] : '';
        $payment_status = isset($body['payment_status']) ? (string) $body['payment_status'] : '';
        if ($checkout_status !== 'complete' || ($payment_status !== 'paid' && $payment_status !== 'no_payment_required')) {
            self::redirect_with_error($redirect_to, __('Stripe checkout is not completed yet.', 'blue-bird-media-member-market'));
        }

        $current_user_id = (int) get_current_user_id();
        $session_user_id = isset($body['client_reference_id']) ? (int) $body['client_reference_id'] : 0;
        if ($session_user_id > 0 && $session_user_id !== $current_user_id) {
            self::redirect_with_error($redirect_to, __('This checkout session does not belong to your account.', 'blue-bird-media-member-market'));
        }

        $stripe_customer_id = isset($body['customer']) ? (string) $body['customer'] : '';
        if ($stripe_customer_id !== '') {
            update_user_meta($current_user_id, self::USER_META_STRIPE_CUSTOMER_ID, $stripe_customer_id);
        }

        self::grant_product_purchase_to_user($current_user_id, $product_id, $body);

        $target = self::sanitize_redirect($redirect_to, self::get_account_page_url($product_id));
        $target = add_query_arg('product_purchase', '1', $target);
        wp_safe_redirect($target);
        exit;
    }

    private static function redirect_with_error($redirect_to, $message) {
        $fallback = self::get_plan_page_url();
        $target = self::sanitize_redirect($redirect_to, $fallback);
        $target = add_query_arg('membership_error', rawurlencode((string) $message), $target);
        wp_safe_redirect($target);
        exit;
    }

    public static function get_plan_checkout_url($plan_id, $provider, $redirect_to = '') {
        $plan_id = (int) $plan_id;
        $provider = sanitize_key((string) $provider);
        if ($plan_id <= 0 || $provider !== 'stripe') {
            return '';
        }

        $base = home_url('/');
        $args = array(
            'bluebird_member_market_checkout' => '1',
            'provider' => $provider,
            'plan' => $plan_id,
        );

        if ($redirect_to !== '') {
            $args['redirect_to'] = self::sanitize_redirect($redirect_to, self::get_plan_page_url());
        }

        return add_query_arg($args, $base);
    }

    public static function get_product_checkout_url($product_id, $provider, $redirect_to = '') {
        $product_id = (int) $product_id;
        $provider = sanitize_key((string) $provider);
        if ($product_id <= 0 || $provider !== 'stripe') {
            return '';
        }

        $base = home_url('/');
        $args = array(
            'bluebird_member_market_product_checkout' => '1',
            'provider' => $provider,
            'product' => $product_id,
        );

        if ($redirect_to !== '') {
            $args['redirect_to'] = self::sanitize_redirect($redirect_to, self::get_product_page_url($product_id));
        }

        return add_query_arg($args, $base);
    }

    public static function get_plan_gateway_status($plan_id) {
        $plan_id = (int) $plan_id;
        if ($plan_id <= 0 || get_post_type($plan_id) !== self::PLAN_POST_TYPE) {
            return array(
                'stripe_enabled' => false,
            );
        }

        $stripe_price_id = (string) get_post_meta($plan_id, self::PLAN_META_STRIPE_PRICE_ID, true);

        $stripe_enabled = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY) !== ''
            && $stripe_price_id !== '';

        return array(
            'stripe_enabled' => $stripe_enabled,
        );
    }

    public static function get_product_gateway_status($product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return array(
                'stripe_enabled' => false,
            );
        }

        $stripe_price_id = (string) get_post_meta($product_id, self::PRODUCT_META_STRIPE_PRICE_ID, true);
        $stripe_enabled = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY) !== ''
            && $stripe_price_id !== '';

        return array(
            'stripe_enabled' => $stripe_enabled,
        );
    }

    public static function get_billing_portal_url_for_user($user_id, $return_url = '') {
        $return_url = $return_url !== '' ? $return_url : self::get_plan_page_url();
        return self::create_stripe_billing_portal_url((int) $user_id, $return_url);
    }

    public static function render_user_membership_fields($user) {
        if (!current_user_can('promote_users')) {
            return;
        }

        $assigned_plan_id = (int) get_user_meta($user->ID, self::USER_META_PLAN_ID, true);
        $expires_at = (string) get_user_meta($user->ID, self::USER_META_EXPIRES_AT, true);
        $plans = get_posts(array(
            'post_type' => self::PLAN_POST_TYPE,
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));

        wp_nonce_field('bluebird_member_market_user_membership_update_' . $user->ID, 'bluebird_member_market_user_membership_nonce');
        ?>
        <h2><?php esc_html_e('Membership', 'blue-bird-media-member-market'); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th><label for="bluebird_member_market_membership_plan_id"><?php esc_html_e('Plan', 'blue-bird-media-member-market'); ?></label></th>
                <td>
                    <select name="bluebird_member_market_membership_plan_id" id="bluebird_member_market_membership_plan_id">
                        <option value="0"><?php esc_html_e('No active plan', 'blue-bird-media-member-market'); ?></option>
                        <?php foreach ($plans as $plan) : ?>
                            <option value="<?php echo esc_attr((string) $plan->ID); ?>" <?php selected($assigned_plan_id, (int) $plan->ID); ?>>
                                <?php echo esc_html($plan->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e('Assign a membership plan to this user.', 'blue-bird-media-member-market'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="bluebird_member_market_membership_expires_at"><?php esc_html_e('Expires At', 'blue-bird-media-member-market'); ?></label></th>
                <td>
                    <input
                        type="datetime-local"
                        id="bluebird_member_market_membership_expires_at"
                        name="bluebird_member_market_membership_expires_at"
                        value="<?php echo esc_attr(self::format_datetime_local_value($expires_at)); ?>"
                    />
                    <p class="description"><?php esc_html_e('Leave empty for no expiration.', 'blue-bird-media-member-market'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    public static function save_user_membership_fields($user_id) {
        if (!current_user_can('promote_users')) {
            return;
        }

        if (!isset($_POST['bluebird_member_market_user_membership_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bluebird_member_market_user_membership_nonce'])), 'bluebird_member_market_user_membership_update_' . $user_id)) {
            return;
        }

        $plan_id = isset($_POST['bluebird_member_market_membership_plan_id']) ? (int) $_POST['bluebird_member_market_membership_plan_id'] : 0;
        if ($plan_id > 0 && get_post_type($plan_id) !== self::PLAN_POST_TYPE) {
            $plan_id = 0;
        }

        $expires_input = isset($_POST['bluebird_member_market_membership_expires_at']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_membership_expires_at'])) : '';
        $expires_at_gmt = self::normalize_datetime_to_gmt($expires_input);

        update_user_meta($user_id, self::USER_META_PLAN_ID, $plan_id);
        delete_user_meta($user_id, self::USER_META_CANCEL_AT_PERIOD_END);

        if ($plan_id > 0 && !self::is_paid_subscription_plan($plan_id)) {
            self::mark_user_free_trial_used($user_id);
        }

        if ($expires_at_gmt === '') {
            delete_user_meta($user_id, self::USER_META_EXPIRES_AT);
        } else {
            update_user_meta($user_id, self::USER_META_EXPIRES_AT, $expires_at_gmt);
        }

        self::clear_user_membership_cache($user_id);
        self::add_audit_log('admin_update_user_membership_fields', $user_id, array('plan_id' => $plan_id));
    }

    public static function membership_status_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . esc_html__('Log in to see your membership status.', 'blue-bird-media-member-market') . '</p>';
        }

        $user_id = get_current_user_id();
        $membership = self::get_user_membership($user_id);

        if (!$membership['plan_id']) {
            return '<p>' . esc_html__('No membership plan is assigned to your account.', 'blue-bird-media-member-market') . '</p>';
        }

        $status_label = $membership['is_active']
            ? esc_html__('Active', 'blue-bird-media-member-market')
            : esc_html__('Expired', 'blue-bird-media-member-market');
        if (!empty($membership['is_in_grace'])) {
            $status_label = esc_html__('In Grace Period', 'blue-bird-media-member-market');
        }

        $expires_label = $membership['expires_at'] !== ''
            ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($membership['expires_at'] . ' UTC'))
            : esc_html__('Never', 'blue-bird-media-member-market');

        return sprintf(
            '<div class="bluebird-member-market-status"><p><strong>%s:</strong> %s</p><p><strong>%s:</strong> %s</p><p><strong>%s:</strong> %s</p></div>',
            esc_html__('Plan', 'blue-bird-media-member-market'),
            esc_html($membership['plan_name']),
            esc_html__('Status', 'blue-bird-media-member-market'),
            esc_html($status_label),
            esc_html__('Expires', 'blue-bird-media-member-market'),
            esc_html($expires_label)
        );
    }

    public static function plan_action_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'plan_id' => 0,
                'plan_slug' => '',
                'label' => '',
                'fallback_label' => '',
                'fallback_url' => '',
                'class_name' => 'cta-secondary',
                'redirect_to' => '',
            ),
            $atts,
            'bluebird_member_market_plan_action'
        );

        $plan_id = self::resolve_plan_id_from_shortcode_atts($atts);
        if ($plan_id <= 0 || get_post_type($plan_id) !== self::PLAN_POST_TYPE || get_post_status($plan_id) !== 'publish') {
            $fallback_markup = self::render_plan_action_fallback_button($atts);

            return $fallback_markup !== ''
                ? $fallback_markup
                : '<p>' . esc_html__('Select a valid membership plan for this button.', 'blue-bird-media-member-market') . '</p>';
        }

        $gateway_status = self::get_plan_gateway_status($plan_id);
        if (empty($gateway_status['stripe_enabled'])) {
            $fallback_markup = self::render_plan_action_fallback_button($atts);

            return $fallback_markup !== ''
                ? $fallback_markup
                : '<p>' . esc_html__('This plan is not available for checkout yet.', 'blue-bird-media-member-market') . '</p>';
        }

        $label = trim((string) $atts['label']);
        if ($label === '') {
            $label = (string) get_post_meta($plan_id, self::PLAN_META_STRIPE_BUTTON_LABEL, true);
        }
        if ($label === '') {
            $label = __('Choose plan', 'blue-bird-media-member-market');
        }

        $redirect_to = trim((string) $atts['redirect_to']);
        if ($redirect_to === '' && function_exists('get_permalink')) {
            $queried_object_id = (int) get_queried_object_id();
            if ($queried_object_id > 0) {
                $redirect_to = (string) get_permalink($queried_object_id);
            }
        }

        $checkout_url = self::get_plan_checkout_url($plan_id, 'stripe', $redirect_to);
        if ($checkout_url === '') {
            $fallback_markup = self::render_plan_action_fallback_button($atts, $label);

            return $fallback_markup !== ''
                ? $fallback_markup
                : '<p>' . esc_html__('This plan checkout button could not be generated.', 'blue-bird-media-member-market') . '</p>';
        }

        $class_name = sanitize_html_class((string) $atts['class_name']);
        if ($class_name === '') {
            $class_name = 'cta-secondary';
        }

        return sprintf(
            '<div class="wp-block-button %1$s"><a class="wp-block-button__link wp-element-button" href="%2$s">%3$s</a></div>',
            esc_attr($class_name),
            esc_url($checkout_url),
            esc_html($label)
        );
    }

    private static function render_plan_action_fallback_button($atts, $default_label = '') {
        $fallback_url = isset($atts['fallback_url']) ? trim((string) $atts['fallback_url']) : '';
        if ($fallback_url === '') {
            return '';
        }

        $fallback_label = isset($atts['fallback_label']) ? trim((string) $atts['fallback_label']) : '';
        if ($fallback_label === '') {
            $fallback_label = isset($atts['label']) ? trim((string) $atts['label']) : '';
        }
        if ($fallback_label === '') {
            $fallback_label = trim((string) $default_label);
        }
        if ($fallback_label === '') {
            $fallback_label = __('Choose plan', 'blue-bird-media-member-market');
        }

        $class_name = sanitize_html_class((string) ($atts['class_name'] ?? ''));
        if ($class_name === '') {
            $class_name = 'cta-secondary';
        }

        return sprintf(
            '<div class="wp-block-button %1$s"><a class="wp-block-button__link wp-element-button" href="%2$s">%3$s</a></div>',
            esc_attr($class_name),
            esc_url($fallback_url),
            esc_html($fallback_label)
        );
    }

    public static function render_plan_button_block($attributes) {
        $atts = array(
            'plan_id' => isset($attributes['planId']) ? (int) $attributes['planId'] : 0,
            'plan_slug' => isset($attributes['planSlug']) ? (string) $attributes['planSlug'] : '',
            'label' => isset($attributes['label']) ? (string) $attributes['label'] : '',
            'fallback_label' => isset($attributes['fallbackLabel']) ? (string) $attributes['fallbackLabel'] : '',
            'fallback_url' => isset($attributes['fallbackUrl']) ? (string) $attributes['fallbackUrl'] : '',
            'class_name' => isset($attributes['buttonStyle']) ? (string) $attributes['buttonStyle'] : 'cta-secondary',
            'redirect_to' => isset($attributes['redirectTo']) ? (string) $attributes['redirectTo'] : '',
        );

        $markup = self::plan_action_shortcode($atts);

        if ($markup === '') {
            return '';
        }

        $wrapper_classes = array();
        $wrapper_style = '';
        $background_color = isset($attributes['backgroundColor']) ? sanitize_key((string) $attributes['backgroundColor']) : '';
        $additional_class = isset($attributes['className']) ? self::sanitize_css_class_list((string) $attributes['className']) : '';

        if ('' !== $additional_class) {
            $wrapper_classes[] = $additional_class;
        }

        if ('white' === $background_color) {
            $wrapper_classes[] = 'has-white-background-color';
            $wrapper_classes[] = 'has-background';
        } elseif ('transparent' === $background_color) {
            $wrapper_classes[] = 'has-transparent-background-color';
            $wrapper_classes[] = 'has-background';
        }

        if (isset($attributes['style']['color']['background']) && is_string($attributes['style']['color']['background'])) {
            $wrapper_style = 'background-color:' . trim($attributes['style']['color']['background']) . ';';
        }

        if (empty($wrapper_classes) && '' === $wrapper_style) {
            return $markup;
        }

        return sprintf(
            '<div class="%1$s" %2$s>%3$s</div>',
            esc_attr(trim(implode(' ', $wrapper_classes))),
            '' !== $wrapper_style ? 'style="' . esc_attr($wrapper_style) . '"' : '',
            $markup
        );
    }

    public static function render_documentation_cards_block($attributes = array()) {
        $attributes = is_array($attributes) ? $attributes : array();
        $count = isset($attributes['count']) ? (int) $attributes['count'] : 4;
        $columns = isset($attributes['columns']) ? (int) $attributes['columns'] : 2;
        $category_slug = isset($attributes['categorySlug']) ? sanitize_title((string) $attributes['categorySlug']) : '';
        $enable_pagination = !isset($attributes['enablePagination']) || (bool) $attributes['enablePagination'];
        $additional_class = isset($attributes['className']) ? self::sanitize_css_class_list((string) $attributes['className']) : '';
        $wrapper_background = self::get_documentation_cards_wrapper_background($attributes, $additional_class);
        $additional_class = $wrapper_background['wrapper_class'];

        $current_page = $enable_pagination ? self::get_documentation_cards_current_page() : 1;
        $query_result = self::query_documentation_posts($count, $category_slug, $current_page);
        $documentation_posts = isset($query_result['posts']) && is_array($query_result['posts']) ? $query_result['posts'] : array();
        $total_pages = $enable_pagination && isset($query_result['total_pages']) ? (int) $query_result['total_pages'] : 1;

        if (empty($documentation_posts)) {
            return '<div class="documentation-card-grid-empty"><p>' . esc_html__('No documentation cards found for this block yet.', 'blue-bird-media-member-market') . '</p></div>';
        }

        return self::render_documentation_cards_fallback($documentation_posts, $columns, $additional_class, $wrapper_background['wrapper_style'])
            . ($enable_pagination ? self::render_documentation_cards_pagination($current_page, $total_pages) : '');
    }

    private static function get_documentation_cards_wrapper_background($attributes, $wrapper_class = '') {
        $attributes = is_array($attributes) ? $attributes : array();
        $wrapper_class = self::sanitize_css_class_list((string) $wrapper_class);
        $background_color = isset($attributes['backgroundColor']) ? sanitize_key((string) $attributes['backgroundColor']) : '';
        $background_value = '';

        if (isset($attributes['style']['color']['background']) && is_string($attributes['style']['color']['background'])) {
            $background_value = trim($attributes['style']['color']['background']);
        } elseif ('white' === $background_color) {
            $background_value = '#ffffff';
        } elseif ('transparent' === $background_color) {
            $background_value = 'transparent';
        }

        if ('' !== $background_value) {
            if (false === strpos(' ' . $wrapper_class . ' ', ' bluebird-full-bleed-bg ')) {
                $wrapper_class = trim($wrapper_class . ' bluebird-full-bleed-bg');
            }

            if (false === strpos(' ' . $wrapper_class . ' ', ' has-background ')) {
                $wrapper_class = trim($wrapper_class . ' has-background');
            }
        }

        if ('white' === $background_color && false === strpos(' ' . $wrapper_class . ' ', ' has-white-background-color ')) {
            $wrapper_class = trim($wrapper_class . ' has-white-background-color');
        } elseif (
            'transparent' === $background_color
            && false === strpos(' ' . $wrapper_class . ' ', ' has-transparent-background-color ')
        ) {
            $wrapper_class = trim($wrapper_class . ' has-transparent-background-color');
        }

        $style_parts = array();

        if ('' !== $background_value) {
            $style_parts[] = '--bluebird-section-background:' . $background_value;
            $style_parts[] = 'background-color:transparent';
        }

        if (
            isset($attributes['style']['spacing']) &&
            is_array($attributes['style']['spacing'])
        ) {
            foreach (array('margin', 'padding') as $spacing_type) {
                if (
                    ! isset($attributes['style']['spacing'][$spacing_type]) ||
                    ! is_array($attributes['style']['spacing'][$spacing_type])
                ) {
                    continue;
                }

                foreach (array('top', 'bottom') as $spacing_side) {
                    if (
                        empty($attributes['style']['spacing'][$spacing_type][$spacing_side]) ||
                        ! is_string($attributes['style']['spacing'][$spacing_type][$spacing_side])
                    ) {
                        continue;
                    }

                    $style_parts[] = sprintf(
                        '%1$s-%2$s:%3$s',
                        $spacing_type,
                        $spacing_side,
                        trim($attributes['style']['spacing'][$spacing_type][$spacing_side])
                    );
                }
            }
        }

        return array(
            'wrapper_class' => trim($wrapper_class),
            'wrapper_style' => ! empty($style_parts) ? implode('; ', $style_parts) . ';' : '',
        );
    }

    private static function query_documentation_posts($count = -1, $category_slug = '', $page = 1) {
        $count = (int) $count;
        if ($count === 0) {
            $count = -1;
        }
        $page = max(1, (int) $page);

        $query_args = array(
            'post_type' => self::DOCUMENTATION_POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => $count > 0 ? $count : -1,
            'paged' => $count > 0 ? $page : 1,
            'orderby' => array(
                'menu_order' => 'ASC',
                'title' => 'ASC',
                'date' => 'DESC',
            ),
            'order' => 'ASC',
        );

        if ($category_slug !== '') {
            $query_args['tax_query'] = array(
                array(
                    'taxonomy' => self::DOCUMENTATION_TAXONOMY,
                    'field' => 'slug',
                    'terms' => $category_slug,
                ),
            );
        }

        $query = new WP_Query($query_args);

        return array(
            'posts' => $query->posts,
            'current_page' => $count > 0 ? $page : 1,
            'total_pages' => $count > 0 ? max(1, (int) $query->max_num_pages) : 1,
        );
    }

    private static function render_documentation_cards_fallback($documentation_posts, $columns = 2, $additional_class = '', $background_style = '') {
        $columns = max(1, min(4, (int) $columns));
        $wrapper_classes = trim('documentation-card-grid-block documentation-card-grid-cols-' . $columns . ' ' . $additional_class);
        $cards = array();

        foreach ($documentation_posts as $post) {
            if (!$post instanceof WP_Post) {
                continue;
            }

            $category_labels = self::get_documentation_category_labels($post->ID);
            $summary = (string) self::get_documentation_meta($post->ID, 'summary');
            $summary = wp_trim_words(wp_strip_all_tags($summary), 28, '...');
            $thumbnail = get_the_post_thumbnail(
                $post->ID,
                'large',
                array(
                    'class' => 'catalog-card-image',
                    'loading' => 'lazy',
                )
            );
            $related_product_id = self::get_documentation_related_product($post->ID);
            $secondary_url = $related_product_id > 0 ? self::get_product_card_url($related_product_id) : self::get_site_page_url('contact');
            $secondary_label = $related_product_id > 0 ? __('View product', 'blue-bird-media-member-market') : __('Start a similar project', 'blue-bird-media-member-market');

            $stats = array();
            foreach (array_slice($category_labels, 1, 2) as $category_label) {
                $stats[] = '<span class="section-chip">' . esc_html($category_label) . '</span>';
            }

            $cards[] = sprintf(
                '<article class="catalog-card glass-card bbmm-doc-card">%1$s%2$s<h3 class="bbmm-doc-card-title"><a href="%3$s">%4$s</a></h3><p class="bbmm-doc-card-summary">%5$s</p><div class="bbmm-doc-card-actions"><div class="wp-block-button cta-primary"><a class="wp-block-button__link wp-element-button" href="%3$s">%6$s</a></div><div class="wp-block-button cta-secondary"><a class="wp-block-button__link wp-element-button" href="%7$s">%8$s</a></div></div></article>',
                $thumbnail ? '<div class="catalog-card-media">' . $thumbnail . '</div>' : '',
                !empty($category_labels)
                    ? '<div class="bbmm-doc-card-badges"><span class="section-chip">' . esc_html($category_labels[0]) . '</span>' . implode('', $stats) . '</div>'
                    : '',
                esc_url(get_permalink($post)),
                esc_html(get_the_title($post)),
                esc_html($summary),
                esc_html__('View documentation', 'blue-bird-media-member-market'),
                esc_url($secondary_url),
                esc_html($secondary_label)
            );
        }

        if (empty($cards)) {
            return '';
        }

        $style_attribute = trim((string) $background_style) !== '' ? ' style="' . esc_attr(trim((string) $background_style)) . '"' : '';

        return '<section class="' . esc_attr($wrapper_classes) . '"' . $style_attribute . '>' . implode('', $cards) . '</section>';
    }

    private static function get_documentation_tag_list($post_id) {
        $tags = (string) self::get_documentation_meta($post_id, 'tags');
        if ($tags === '') {
            return array();
        }

        return array_values(array_filter(array_map('trim', explode(',', $tags))));
    }

    private static function get_documentation_category_labels($post_id) {
        $terms = get_the_terms((int) $post_id, self::DOCUMENTATION_TAXONOMY);

        if (is_wp_error($terms) || empty($terms)) {
            return array();
        }

        $labels = array();

        foreach ($terms as $term) {
            if (!$term instanceof WP_Term) {
                continue;
            }

            $labels[] = $term->name;
        }

        return array_values(array_unique(array_filter($labels)));
    }

    private static function get_documentation_cards_current_page($query_arg = 'bbmm_doc_page') {
        $query_arg = sanitize_key((string) $query_arg);
        if ($query_arg === '') {
            $query_arg = 'bbmm_doc_page';
        }

        $page = isset($_GET[$query_arg]) ? (int) wp_unslash($_GET[$query_arg]) : 1;

        return max(1, $page);
    }

    private static function get_current_request_url() {
        $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        $http_host = isset($_SERVER['HTTP_HOST']) ? (string) wp_unslash($_SERVER['HTTP_HOST']) : '';

        if ($request_uri === '' || $http_host === '') {
            return home_url('/');
        }

        return (is_ssl() ? 'https://' : 'http://') . $http_host . $request_uri;
    }

    private static function render_documentation_cards_pagination($current_page, $total_pages, $query_arg = 'bbmm_doc_page') {
        $current_page = max(1, (int) $current_page);
        $total_pages = max(1, (int) $total_pages);
        if ($total_pages <= 1) {
            return '';
        }

        $query_arg = sanitize_key((string) $query_arg);
        if ($query_arg === '') {
            $query_arg = 'bbmm_doc_page';
        }

        $base_url = remove_query_arg($query_arg, self::get_current_request_url());
        $links = paginate_links(
            array(
                'base' => add_query_arg($query_arg, '%#%', $base_url),
                'format' => '',
                'current' => $current_page,
                'total' => $total_pages,
                'type' => 'array',
                'prev_text' => __('Previous', 'blue-bird-media-member-market'),
                'next_text' => __('Next', 'blue-bird-media-member-market'),
            )
        );

        if (empty($links) || !is_array($links)) {
            return '';
        }

        return '<nav class="documentation-card-pagination" aria-label="' . esc_attr__('Documentation pagination', 'blue-bird-media-member-market') . '">' . implode('', $links) . '</nav>';
    }

    public static function get_plan_choices() {
        $plans = get_posts(
            array(
                'post_type' => self::PLAN_POST_TYPE,
                'post_status' => 'publish',
                'numberposts' => -1,
                'orderby' => 'title',
                'order' => 'ASC',
            )
        );

        $choices = array();
        foreach ($plans as $plan) {
            $choices[] = array(
                'id' => (int) $plan->ID,
                'title' => (string) $plan->post_title,
            );
        }

        return $choices;
    }

    public static function get_product_choices() {
        $products = get_posts(
            array(
                'post_type' => self::PRODUCT_POST_TYPE,
                'post_status' => 'publish',
                'numberposts' => -1,
                'orderby' => 'title',
                'order' => 'ASC',
            )
        );

        $choices = array();
        foreach ($products as $product) {
            $choices[] = array(
                'id' => (int) $product->ID,
                'title' => (string) $product->post_title,
            );
        }

        return $choices;
    }

    public static function get_documentation_related_product($documentation_id) {
        $documentation_id = (int) $documentation_id;
        if ($documentation_id <= 0) {
            return 0;
        }

        $product_id = (int) get_post_meta($documentation_id, self::DOCUMENTATION_META_RELATED_PRODUCT_ID, true);
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE || get_post_status($product_id) !== 'publish') {
            return 0;
        }

        return $product_id;
    }

    public static function get_product_card_url($product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE || get_post_status($product_id) !== 'publish') {
            return '';
        }

        $shortlink = wp_get_shortlink($product_id, 'post');
        if (is_string($shortlink) && $shortlink !== '') {
            return $shortlink;
        }

        $permalink = get_permalink($product_id);
        if (is_string($permalink) && $permalink !== '') {
            return $permalink;
        }

        return add_query_arg('p', $product_id, home_url('/'));
    }

    public static function product_action_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'product_id' => 0,
                'product_slug' => '',
                'redirect_to' => '',
                'label' => '',
                'download_label' => '',
                'class_name' => '',
                'download_class_name' => '',
            ),
            $atts,
            'bluebird_member_market_product_action'
        );

        $product_id = self::resolve_product_id_from_shortcode_atts($atts);
        if ($product_id <= 0 && is_singular(self::PRODUCT_POST_TYPE)) {
            $product_id = (int) get_queried_object_id();
        }

        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return '';
        }

        $redirect_to = $atts['redirect_to'] !== '' ? (string) $atts['redirect_to'] : self::get_account_page_url($product_id);

        return self::get_product_action_markup(
            $product_id,
            $redirect_to,
            array(
                'purchase_label' => (string) $atts['label'],
                'download_label' => (string) $atts['download_label'],
                'button_class' => (string) $atts['class_name'],
                'download_button_class' => (string) $atts['download_class_name'],
            )
        );
    }

    public static function product_demo_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'product_id' => 0,
                'product_slug' => '',
                'label' => __('Demo', 'blue-bird-media-member-market'),
                'class_name' => 'cta-primary',
            ),
            $atts,
            'bluebird_member_market_product_demo'
        );

        $product_id = self::resolve_product_id_from_shortcode_atts($atts);
        if ($product_id <= 0 && is_singular(self::PRODUCT_POST_TYPE)) {
            $product_id = (int) get_queried_object_id();
        }

        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return '';
        }

        return self::get_product_demo_markup(
            $product_id,
            array(
                'label' => (string) $atts['label'],
                'button_class' => (string) $atts['class_name'],
            )
        );
    }

    public static function product_price_badge_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'product_id' => 0,
                'product_slug' => '',
                'fallback' => __('Digital product', 'blue-bird-media-member-market'),
                'tag' => 'p',
                'class_name' => 'product-price-badge',
            ),
            $atts,
            'bluebird_member_market_product_price_badge'
        );

        $product_id = self::resolve_product_id_from_shortcode_atts($atts);
        if ($product_id <= 0 && is_singular(self::PRODUCT_POST_TYPE)) {
            $product_id = (int) get_queried_object_id();
        }

        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return '';
        }

        return self::get_product_price_badge_markup(
            $product_id,
            array(
                'fallback' => (string) $atts['fallback'],
                'tag' => (string) $atts['tag'],
                'class_name' => (string) $atts['class_name'],
            )
        );
    }

    public static function get_product_price_badge_markup($product_id, $options = array()) {
        $product_id = (int) $product_id;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return '';
        }

        $options = is_array($options) ? $options : array();
        $fallback = isset($options['fallback']) ? (string) $options['fallback'] : __('Digital product', 'blue-bird-media-member-market');
        $tag = isset($options['tag']) ? strtolower((string) $options['tag']) : 'p';
        $class_name = isset($options['class_name']) ? self::sanitize_css_class_list((string) $options['class_name']) : 'product-price-badge';

        $price_label = (string) get_post_meta($product_id, self::PRODUCT_META_PRICE_LABEL, true);
        if ($price_label === '') {
            $price_label = $fallback;
        }

        $price_label = self::format_product_price_badge_label($price_label);
        if ($price_label === '') {
            return '';
        }

        if (!in_array($tag, array('p', 'span', 'div'), true)) {
            $tag = 'p';
        }

        $class_attribute = $class_name !== '' ? ' class="' . esc_attr($class_name) . '"' : '';

        return sprintf(
            '<%1$s%2$s>%3$s</%1$s>',
            esc_html($tag),
            $class_attribute,
            esc_html($price_label)
        );
    }

    private static function format_product_price_badge_label($label) {
        $label = trim((string) $label);
        if ($label === '') {
            return '';
        }

        if (preg_match('/^\d/', $label) && !preg_match('/[$€£¥]/u', $label)) {
            return '$' . $label;
        }

        return $label;
    }

    private static function resolve_product_id_from_shortcode_atts($atts) {
        $product_id = isset($atts['product_id']) ? (int) $atts['product_id'] : 0;
        if ($product_id > 0 && get_post_type($product_id) === self::PRODUCT_POST_TYPE) {
            return $product_id;
        }

        $product_slug = isset($atts['product_slug']) ? sanitize_title((string) $atts['product_slug']) : '';
        if ($product_slug === '') {
            return 0;
        }

        $product = get_page_by_path($product_slug, OBJECT, self::PRODUCT_POST_TYPE);

        return $product instanceof WP_Post ? (int) $product->ID : 0;
    }

    public static function documentation_index_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'count' => 6,
            ),
            $atts,
            'bluebird_member_market_documentation_index'
        );

        $count = (int) $atts['count'];
        if ($count === 0) {
            $count = 6;
        }

        $current_page = self::get_documentation_cards_current_page();
        $query_result = self::query_documentation_posts($count, '', $current_page);
        $posts = isset($query_result['posts']) && is_array($query_result['posts']) ? $query_result['posts'] : array();
        $total_pages = isset($query_result['total_pages']) ? (int) $query_result['total_pages'] : 1;

        if (empty($posts)) {
            return '<p>' . esc_html__('No documentation entries are available yet.', 'blue-bird-media-member-market') . '</p>';
        }

        $cards = array();

        foreach ($posts as $post) {
            $category_labels = self::get_documentation_category_labels($post->ID);
            $summary = (string) self::get_documentation_meta($post->ID, 'summary');
            $summary = wp_trim_words(wp_strip_all_tags($summary), 28, '...');
            $permalink = get_permalink($post);
            $thumbnail = get_the_post_thumbnail(
                $post->ID,
                'large',
                array(
                    'class' => 'catalog-card-image',
                    'loading' => 'lazy',
                )
            );
            $badges = array();

            foreach (array_slice($category_labels, 0, 3) as $category_label) {
                $badges[] = sprintf(
                    '<span class="section-chip">%1$s</span>',
                    esc_html($category_label)
                );
            }

            $cards[] = sprintf(
                '<article class="glass-card bbmm-doc-card">%1$s%2$s<h2 class="bbmm-doc-card-title"><a href="%3$s">%4$s</a></h2>%5$s<p class="bbmm-doc-card-summary">%6$s</p><div class="bbmm-doc-card-actions"><div class="wp-block-button cta-secondary"><a class="wp-block-button__link wp-element-button" href="%3$s">%7$s</a></div></div></article>',
                $thumbnail ? '<div class="bbmm-doc-card-thumb catalog-card-media">' . $thumbnail . '</div>' : '',
                !empty($badges)
                    ? '<div class="bbmm-doc-card-badges">' . implode('', $badges) . '</div>'
                    : '',
                esc_url($permalink),
                esc_html(get_the_title($post)),
                '',
                esc_html($summary),
                esc_html__('View documentation', 'blue-bird-media-member-market')
            );
        }

        return '<div class="documentation-card-grid-block" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.5rem;">' . implode('', $cards) . '</div>'
            . self::render_documentation_cards_pagination($current_page, $total_pages);
    }

    public static function product_catalog_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'count' => -1,
            ),
            $atts,
            'bluebird_member_market_product_catalog'
        );

        $count = (int) $atts['count'];
        if ($count === 0) {
            $count = -1;
        }

        $products = get_posts(
            array(
                'post_type' => self::PRODUCT_POST_TYPE,
                'post_status' => 'publish',
                'posts_per_page' => $count,
                'orderby' => 'menu_order date',
                'order' => 'ASC',
            )
        );

        if (empty($products)) {
            return '<p>' . esc_html__('No digital products are available yet.', 'blue-bird-media-member-market') . '</p>';
        }

        return self::render_product_catalog_page($products);
    }

    private static function render_single_product_catalog_page($product) {
        if (!$product instanceof WP_Post) {
            return '';
        }

        $price_label = (string) get_post_meta($product->ID, self::PRODUCT_META_PRICE_LABEL, true);
        $included = (bool) get_post_meta($product->ID, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, true);
        $summary = has_excerpt($product) ? $product->post_excerpt : wp_trim_words(wp_strip_all_tags($product->post_content), 32, '...');
        $content = trim((string) $product->post_content);
        $rendered_content = $content !== '' ? apply_filters('the_content', $content) : '';
        $thumbnail = get_the_post_thumbnail($product->ID, 'large', array('class' => 'bbmm-products-showcase-image'));

        if ($thumbnail === '') {
            $thumbnail = '<div class="bbmm-products-showcase-placeholder"></div>';
        }

        $detail_items = array(
            $price_label !== '' ? $price_label : __('One-time purchase', 'blue-bird-media-member-market'),
            $included ? __('Included with membership', 'blue-bird-media-member-market') : __('Standalone digital product', 'blue-bird-media-member-market'),
            __('Instant access after checkout', 'blue-bird-media-member-market'),
        );

        $detail_markup = '';
        foreach ($detail_items as $item) {
            $detail_markup .= '<li>' . esc_html($item) . '</li>';
        }

        $demo_markup = self::get_product_demo_markup($product->ID);
        if ($demo_markup !== '') {
            $demo_markup = '<div class="bbmm-products-showcase-actions">' . $demo_markup . '</div>';
        }

        $price_badge_markup = self::get_product_price_badge_markup(
            $product->ID,
            array(
                'tag' => 'p',
                'class_name' => 'product-price-badge',
            )
        );

        $content_section = '';
        if ($rendered_content !== '') {
            $content_section = '<section class="bbmm-product-detail-copy glass-card"><p class="section-chip">' . esc_html__('Inside the product', 'blue-bird-media-member-market') . '</p><div class="bbmm-product-detail-content">' . $rendered_content . '</div></section>';
        }

        return sprintf(
            '<div class="bbmm-products-page bbmm-products-page-single"><section class="bbmm-products-hero"><p class="section-chip">%1$s</p><h1>%2$s</h1><p class="bbmm-products-hero-copy">%3$s</p></section><section class="bbmm-products-showcase bbmm-products-showcase-single"><div class="bbmm-products-showcase-copy"><p class="section-chip">%4$s</p><h2>%2$s</h2><p>%5$s</p><ul class="bbmm-products-showcase-list">%6$s</ul>%11$s</div><article class="bbmm-products-showcase-preview glass-card"><div class="bbmm-products-showcase-media">%8$s</div><div class="bbmm-products-showcase-meta"><div class="bbmm-products-showcase-topbar"><div class="bbmm-products-showcase-badges">%9$s%10$s</div>%7$s</div></div></article></section>%12$s%13$s</div>',
            esc_html__('Product', 'blue-bird-media-member-market'),
            esc_html(get_the_title($product)),
            esc_html($summary),
            esc_html($price_label !== '' ? $price_label : __('Digital product', 'blue-bird-media-member-market')),
            esc_html__('This page now works like a focused product detail page, so a single offer can have more room for context, positioning, and purchase flow.', 'blue-bird-media-member-market'),
            $detail_markup,
            self::get_product_action_markup($product->ID, self::get_product_page_url($product->ID)),
            $thumbnail,
            $included ? '<span class="stat-chip">' . esc_html__('Included with membership', 'blue-bird-media-member-market') . '</span>' : '',
            $price_badge_markup,
            $demo_markup,
            $content_section,
            self::render_product_catalog_cta_section()
        );
    }

    public static function render_single_product_page($product = null) {
        if ($product === null) {
            $product = get_post();
        }

        if (!$product instanceof WP_Post) {
            return '';
        }

        if (get_post_type($product) !== self::PRODUCT_POST_TYPE) {
            return '';
        }

        return self::render_product_catalog_page(array($product));
    }

    public static function get_default_product_page_block_content($product = null) {
        $product_title = __('Product title', 'blue-bird-media-member-market');
        $summary = __('Use this section to introduce the product, explain the offer, and give the page a stronger product-story lead-in.', 'blue-bird-media-member-market');
        $price_label = __('Featured download', 'blue-bird-media-member-market');

        if ($product instanceof WP_Post) {
            $product_title = get_the_title($product);

            $product_summary = has_excerpt($product) ? (string) $product->post_excerpt : '';
            if ($product_summary === '') {
                $product_summary = wp_trim_words(wp_strip_all_tags((string) $product->post_content), 30, '...');
            }

            if ($product_summary !== '') {
                $summary = $product_summary;
            }

            $saved_price_label = (string) get_post_meta($product->ID, self::PRODUCT_META_PRICE_LABEL, true);
            if ($saved_price_label !== '') {
                $price_label = $saved_price_label;
            }
        }

        return sprintf(
            <<<'HTML'
<!-- wp:group {"tagName":"section","className":"bbmm-products-showcase","layout":{"type":"default"}} -->
<section class="wp-block-group bbmm-products-showcase">
<!-- wp:group {"className":"bbmm-products-showcase-copy","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-showcase-copy">
<!-- wp:paragraph {"className":"section-chip"} -->
<p class="section-chip">%1$s</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">%2$s</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>%3$s</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"bbmm-products-showcase-list"} -->
<ul class="bbmm-products-showcase-list"><li>%4$s</li><li>%5$s</li><li>%6$s</li></ul>
<!-- /wp:list -->

<!-- wp:group {"className":"bbmm-products-showcase-actions","layout":{"type":"flex","justifyContent":"left","flexWrap":"wrap"}} -->
<div class="wp-block-group bbmm-products-showcase-actions">
<!-- wp:shortcode -->
[bluebird_member_market_product_demo]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"bbmm-products-showcase-preview glass-card","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-showcase-preview glass-card">
<!-- wp:group {"className":"bbmm-products-showcase-media","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-showcase-media">
<!-- wp:group {"className":"bbmm-products-showcase-placeholder","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-showcase-placeholder"></div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"bbmm-products-showcase-meta","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-showcase-meta">
<!-- wp:paragraph {"className":"product-price-badge"} -->
<p class="product-price-badge">%11$s</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"bbmm-products-showcase-titlebar","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group bbmm-products-showcase-titlebar">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">%2$s</h3>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[bluebird_member_market_product_action]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->

<!-- wp:paragraph -->
<p>%7$s</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

%8$s

%9$s

%10$s
HTML,
            esc_html__('Featured product', 'blue-bird-media-member-market'),
            esc_html($product_title),
            esc_html($summary),
            esc_html__('One-time purchase', 'blue-bird-media-member-market'),
            esc_html__('Standalone digital product', 'blue-bird-media-member-market'),
            esc_html__('Instant access after checkout', 'blue-bird-media-member-market'),
            esc_html__('Add a short supporting line here, or leave it empty if the page reads better without one.', 'blue-bird-media-member-market'),
            self::get_product_audience_pattern_content(),
            self::get_product_features_pattern_content(),
            self::get_product_cta_pattern_content(),
            esc_html(self::format_product_price_badge_label($price_label))
        );
    }

    private static function get_product_audience_pattern_content() {
        return <<<'HTML'
<!-- wp:group {"tagName":"section","className":"bbmm-products-audience","layout":{"type":"default"}} -->
<section class="wp-block-group bbmm-products-audience">
<!-- wp:group {"className":"bbmm-products-section-intro","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-section-intro">
<!-- wp:paragraph {"className":"section-chip"} -->
<p class="section-chip">Built for</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Designed for shops that still want personality.</h2>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->

<!-- wp:columns {"className":"bbmm-products-audience-grid"} -->
<div class="wp-block-columns bbmm-products-audience-grid">
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:group {"className":"bbmm-products-audience-card glass-card","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-audience-card glass-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Creators</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Use this card to explain who the product is for and what kind of outcome it supports.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:group {"className":"bbmm-products-audience-card glass-card","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-audience-card glass-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Member sites</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Use a second card to talk about a different buyer type, use case, or implementation path.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:group {"className":"bbmm-products-audience-card glass-card","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-audience-card glass-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Client work</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Use the third card for a final audience, benefit angle, or product application.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->
HTML;
    }

    private static function get_product_features_pattern_content() {
        return <<<'HTML'
<!-- wp:group {"tagName":"section","className":"bbmm-products-features","layout":{"type":"default"}} -->
<section class="wp-block-group bbmm-products-features">
<!-- wp:group {"className":"bbmm-products-section-intro","layout":{"type":"default"}} -->
<div class="wp-block-group bbmm-products-section-intro">
<!-- wp:paragraph {"className":"section-chip"} -->
<p class="section-chip">Why it works</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">A product page that supports both one-time sales and membership access.</h2>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->

<!-- wp:list {"className":"bbmm-products-feature-list"} -->
<ul class="bbmm-products-feature-list"><li class="bbmm-products-feature-item glass-card">Add your first feature or product benefit here.</li><li class="bbmm-products-feature-item glass-card">Use each item to explain value, delivery, or access.</li><li class="bbmm-products-feature-item glass-card">These list items can be rewritten, removed, or duplicated in Gutenberg.</li><li class="bbmm-products-feature-item glass-card">Keep the copy tight so the section scans quickly.</li></ul>
<!-- /wp:list -->
</section>
<!-- /wp:group -->
HTML;
    }

    private static function get_product_cta_pattern_content() {
        $contact_url = self::get_site_page_url('contact');

        return sprintf(
            <<<'HTML'
<!-- wp:group {"tagName":"section","className":"bbmm-products-cta glass-card","layout":{"type":"default"}} -->
<section class="wp-block-group bbmm-products-cta glass-card">
<!-- wp:paragraph {"className":"section-chip"} -->
<p class="section-chip">%1$s</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">%2$s</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>%3$s</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"bbmm-products-hero-actions","layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons bbmm-products-hero-actions">
<!-- wp:button {"className":"cta-primary"} -->
<div class="wp-block-button cta-primary"><a class="wp-block-button__link wp-element-button" href="%4$s">%5$s</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->
HTML,
            esc_html__('Need a custom product setup?', 'blue-bird-media-member-market'),
            esc_html__('Use the same system for memberships, product drops, and client-ready downloads.', 'blue-bird-media-member-market'),
            esc_html__('If you want the shop styled around a brand, campaign, or member offer, shape this section however you need in Gutenberg.', 'blue-bird-media-member-market'),
            esc_url($contact_url),
            esc_html__('Start a conversation', 'blue-bird-media-member-market')
        );
    }

    private static function render_product_catalog_page($products) {
        $hero = self::render_product_catalog_hero($products);
        $showcase = self::render_product_catalog_showcase($products);
        $audience = self::render_product_catalog_audience_section();
        $features = self::render_product_catalog_features_section($products);
        $cta = self::render_product_catalog_cta_section();

        return '<div class="bbmm-products-page">' . $hero . $showcase . $audience . $features . $cta . '</div>';
    }

    private static function render_product_catalog_hero($products) {
        $product_count = count($products);
        $member_included_count = 0;

        foreach ($products as $product) {
            if ((bool) get_post_meta($product->ID, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, true)) {
                $member_included_count++;
            }
        }

        $contact_url = self::get_site_page_url('contact');

        return sprintf(
            '<section class="bbmm-products-hero"><p class="section-chip">%1$s</p><h1>%2$s</h1><p class="bbmm-products-hero-copy">%3$s</p><div class="bbmm-products-hero-actions"><a class="cta-primary" href="#member-market-products-grid">%4$s</a><a class="cta-secondary" href="%5$s">%6$s</a></div><div class="bbmm-products-stat-list"><div class="bbmm-products-stat glass-card"><strong>%7$s</strong><span>%8$s</span></div><div class="bbmm-products-stat glass-card"><strong>%9$s</strong><span>%10$s</span></div><div class="bbmm-products-stat glass-card"><strong>%11$s</strong><span>%12$s</span></div></div></section>',
            esc_html__('Products', 'blue-bird-media-member-market'),
            esc_html__('Digital products for polished launches.', 'blue-bird-media-member-market'),
            esc_html__('Blue Bird Media products are built for clean storefronts, membership libraries, and brand-forward sites that want premium resources without a bloated shop experience.', 'blue-bird-media-member-market'),
            esc_html__('Browse products', 'blue-bird-media-member-market'),
            esc_url($contact_url),
            esc_html__('Need something custom?', 'blue-bird-media-member-market'),
            esc_html((string) $product_count),
            esc_html__('Products ready to buy', 'blue-bird-media-member-market'),
            esc_html((string) $member_included_count),
            esc_html__('Included with membership', 'blue-bird-media-member-market'),
            esc_html__('Stripe', 'blue-bird-media-member-market'),
            esc_html__('Fast hosted checkout', 'blue-bird-media-member-market')
        );
    }

    private static function render_product_catalog_showcase($products) {
        $featured = $products[0] ?? null;
        if (!$featured instanceof WP_Post) {
            return '';
        }

        $featured_media = get_the_post_thumbnail($featured->ID, 'large', array('class' => 'bbmm-products-showcase-image'));
        if ($featured_media === '') {
            $featured_media = '<div class="bbmm-products-showcase-placeholder"></div>';
        }

        $price_label = (string) get_post_meta($featured->ID, self::PRODUCT_META_PRICE_LABEL, true);
        $summary = has_excerpt($featured) ? $featured->post_excerpt : wp_trim_words(wp_strip_all_tags($featured->post_content), 30, '...');
        $included = (bool) get_post_meta($featured->ID, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, true);
        $detail_items = array(
            $price_label !== '' ? $price_label : __('One-time purchase', 'blue-bird-media-member-market'),
            $included ? __('Included with membership', 'blue-bird-media-member-market') : __('Standalone digital product', 'blue-bird-media-member-market'),
            __('Designed for flexible implementation', 'blue-bird-media-member-market'),
        );

        $detail_markup = '';
        foreach ($detail_items as $item) {
            $detail_markup .= '<li>' . esc_html($item) . '</li>';
        }

        return sprintf(
            '<section class="bbmm-products-showcase"><div class="bbmm-products-showcase-copy"><p class="section-chip">%1$s</p><h2>%2$s</h2><p>%3$s</p><ul class="bbmm-products-showcase-list">%4$s</ul></div><article class="bbmm-products-showcase-preview glass-card"><div class="bbmm-products-showcase-media">%5$s</div><div class="bbmm-products-showcase-meta"><p class="section-chip">%6$s</p><div class="bbmm-products-showcase-titlebar"><h3><a href="%7$s">%8$s</a></h3>%10$s</div><p>%9$s</p></div></article></section>',
            esc_html__('Featured product', 'blue-bird-media-member-market'),
            esc_html__('A cleaner product page that balances storytelling and checkout.', 'blue-bird-media-member-market'),
            esc_html__('This layout borrows the long-form rhythm of the Unwind theme page: a spacious hero, supporting sections, and product cards that feel editorial instead of cramped.', 'blue-bird-media-member-market'),
            $detail_markup,
            $featured_media,
            esc_html($price_label !== '' ? $price_label : __('Featured download', 'blue-bird-media-member-market')),
            esc_url(get_permalink($featured)),
            esc_html(get_the_title($featured)),
            esc_html($summary),
            self::get_product_action_markup($featured->ID, self::get_product_page_url($featured->ID))
        );
    }

    private static function render_product_catalog_audience_section() {
        $cards = array(
            array(
                'title' => __('Creators', 'blue-bird-media-member-market'),
                'copy' => __('Use digital kits, templates, and launch assets that are easy to brand and easy to publish.', 'blue-bird-media-member-market'),
            ),
            array(
                'title' => __('Member sites', 'blue-bird-media-member-market'),
                'copy' => __('Bundle premium resources into a membership offer without rebuilding the product experience from scratch.', 'blue-bird-media-member-market'),
            ),
            array(
                'title' => __('Client work', 'blue-bird-media-member-market'),
                'copy' => __('Sell polished deliverables that feel aligned with your service business instead of a generic marketplace.', 'blue-bird-media-member-market'),
            ),
        );

        $markup = '';
        foreach ($cards as $card) {
            $markup .= sprintf(
                '<article class="bbmm-products-audience-card glass-card"><h3>%1$s</h3><p>%2$s</p></article>',
                esc_html($card['title']),
                esc_html($card['copy'])
            );
        }

        return '<section class="bbmm-products-audience"><div class="bbmm-products-section-intro"><p class="section-chip">' . esc_html__('Built for', 'blue-bird-media-member-market') . '</p><h2>' . esc_html__('Designed for shops that still want personality.', 'blue-bird-media-member-market') . '</h2></div><div class="bbmm-products-audience-grid">' . $markup . '</div></section>';
    }

    private static function render_product_catalog_grid($products) {
        $cards = array();

        foreach ($products as $product) {
            if (!$product instanceof WP_Post) {
                continue;
            }

            $price_label = (string) get_post_meta($product->ID, self::PRODUCT_META_PRICE_LABEL, true);
            $summary = has_excerpt($product) ? $product->post_excerpt : wp_trim_words(wp_strip_all_tags($product->post_content), 28, '...');
            $thumbnail = get_the_post_thumbnail($product->ID, 'large', array('class' => 'bbmm-product-card-image'));
            $included = (bool) get_post_meta($product->ID, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, true);
            $chips = '';

            if ($price_label !== '') {
                $chips .= '<span class="section-chip">' . esc_html($price_label) . '</span>';
            }

            if ($included) {
                $chips .= '<span class="stat-chip">' . esc_html__('Included with membership', 'blue-bird-media-member-market') . '</span>';
            }

            $cards[] = sprintf(
                '<article class="bbmm-product-card glass-card">%1$s<div class="bbmm-product-card-body">%2$s<h3><a href="%3$s">%4$s</a></h3><p>%5$s</p><div class="bbmm-product-card-actions">%6$s</div></div></article>',
                $thumbnail ? '<div class="bbmm-product-card-media">' . $thumbnail . '</div>' : '',
                $chips !== '' ? '<div class="bbmm-product-card-chips">' . $chips . '</div>' : '',
                esc_url(get_permalink($product)),
                esc_html(get_the_title($product)),
                esc_html(wp_strip_all_tags($summary)),
                self::get_product_action_markup($product->ID, self::get_product_page_url($product->ID))
            );
        }

        return '<section id="member-market-products-grid" class="bbmm-product-grid-section"><div class="bbmm-products-section-intro"><p class="section-chip">' . esc_html__('Shop', 'blue-bird-media-member-market') . '</p><h2>' . esc_html__('Browse the full product lineup.', 'blue-bird-media-member-market') . '</h2><p>' . esc_html__('Every product card stays lightweight and readable, with space for a clear offer, a short summary, and a direct action.', 'blue-bird-media-member-market') . '</p></div><div class="bbmm-product-grid">' . implode('', $cards) . '</div></section>';
    }

    private static function render_product_catalog_features_section($products) {
        $member_included_count = 0;
        foreach ($products as $product) {
            if ((bool) get_post_meta($product->ID, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, true)) {
                $member_included_count++;
            }
        }

        $items = array(
            __('Stripe checkout for direct purchases', 'blue-bird-media-member-market'),
            __('Protected downloads for approved buyers', 'blue-bird-media-member-market'),
            sprintf(
                _n('%d resource available with membership', '%d resources available with membership', $member_included_count, 'blue-bird-media-member-market'),
                $member_included_count
            ),
            __('Product pages that match the Blue Bird theme style', 'blue-bird-media-member-market'),
        );

        $markup = '';
        foreach ($items as $item) {
            $markup .= '<li class="bbmm-products-feature-item glass-card">' . esc_html($item) . '</li>';
        }

        return '<section class="bbmm-products-features"><div class="bbmm-products-section-intro"><p class="section-chip">' . esc_html__('Why it works', 'blue-bird-media-member-market') . '</p><h2>' . esc_html__('A product page that supports both one-time sales and membership access.', 'blue-bird-media-member-market') . '</h2></div><ul class="bbmm-products-feature-list">' . $markup . '</ul></section>';
    }

    private static function render_product_catalog_cta_section() {
        $contact_url = self::get_site_page_url('contact');

        return sprintf(
            '<section class="bbmm-products-cta glass-card"><p class="section-chip">%1$s</p><h2>%2$s</h2><p>%3$s</p><div class="bbmm-products-hero-actions"><a class="cta-primary" href="%4$s">%5$s</a></div></section>',
            esc_html__('Need a custom product setup?', 'blue-bird-media-member-market'),
            esc_html__('Use the same system for memberships, product drops, and client-ready downloads.', 'blue-bird-media-member-market'),
            esc_html__('If you want the shop styled around a brand, campaign, or member offer, Blue Bird Media can shape the structure and the front-end experience around it.', 'blue-bird-media-member-market'),
            esc_url($contact_url),
            esc_html__('Start a conversation', 'blue-bird-media-member-market')
        );
    }

    private static function get_product_action_markup($product_id, $redirect_to = '', $options = array()) {
        $product_id = (int) $product_id;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return '';
        }

        $options = is_array($options) ? $options : array();
        $purchase_label_override = isset($options['purchase_label']) ? trim((string) $options['purchase_label']) : '';
        $download_label_override = isset($options['download_label']) ? trim((string) $options['download_label']) : '';
        $button_class_override = isset($options['button_class']) ? sanitize_html_class((string) $options['button_class']) : '';
        $download_button_class_override = isset($options['download_button_class']) ? sanitize_html_class((string) $options['download_button_class']) : '';

        $download_url = self::get_product_download_url($product_id);
        if (is_user_logged_in()) {
            $user_id = (int) get_current_user_id();
            if (self::user_can_access_product($user_id, $product_id) && $download_url !== '') {
                $download_label = $download_label_override !== '' ? $download_label_override : __('Download product', 'blue-bird-media-member-market');
                $download_button_class = $download_button_class_override !== '' ? $download_button_class_override : 'cta-secondary';

                return '<div class="wp-block-button ' . esc_attr($download_button_class) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url($download_url) . '">' . esc_html($download_label) . '</a></div>';
            }
        }

        $gateway_status = self::get_product_gateway_status($product_id);
        if (!empty($gateway_status['stripe_enabled'])) {
            $button_label = $purchase_label_override !== '' ? $purchase_label_override : (string) get_post_meta($product_id, self::PRODUCT_META_STRIPE_BUTTON_LABEL, true);
            if ($button_label === '') {
                $button_label = __('Buy now', 'blue-bird-media-member-market');
            }

            $checkout_url = self::get_product_checkout_url($product_id, 'stripe', $redirect_to);
            if ($checkout_url !== '') {
                $button_class = $button_class_override !== '' ? $button_class_override : 'cta-danger';

                return '<div class="wp-block-button ' . esc_attr($button_class) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url($checkout_url) . '">' . esc_html($button_label) . '</a></div>';
            }
        }

        $disabled_label = $purchase_label_override !== '' ? $purchase_label_override : __('Buy now', 'blue-bird-media-member-market');
        $disabled_button_class = $button_class_override !== '' ? $button_class_override : 'cta-danger';

        return '<div class="bbmm-product-action-stack"><div class="wp-block-button ' . esc_attr($disabled_button_class) . ' is-disabled"><span class="wp-block-button__link wp-element-button" aria-disabled="true">' . esc_html($disabled_label) . '</span></div></div>';
    }

    private static function get_product_demo_markup($product_id, $options = array()) {
        $product_id = (int) $product_id;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return '';
        }

        $demo_url = self::normalize_demo_url((string) get_post_meta($product_id, self::PRODUCT_META_DEMO_URL, true));
        if ($demo_url === '') {
            return '';
        }

        $demo_behavior = self::get_product_demo_behavior($product_id);

        if (is_singular(self::PRODUCT_POST_TYPE) && (int) get_queried_object_id() === $product_id) {
            if (isset(self::$rendered_single_product_demo_ids[$product_id])) {
                return '';
            }

            self::$rendered_single_product_demo_ids[$product_id] = true;
        }

        $options = is_array($options) ? $options : array();
        $button_label = isset($options['label']) ? trim((string) $options['label']) : '';
        $button_class = isset($options['button_class']) ? self::sanitize_css_class_list((string) $options['button_class']) : '';

        if ($button_label === '') {
            $button_label = __('Demo', 'blue-bird-media-member-market');
        }

        if ($button_class === '') {
            $button_class = 'cta-primary';
        }

        if ($demo_behavior === self::PRODUCT_DEMO_BEHAVIOR_NEW_TAB) {
            return '<div class="wp-block-button ' . esc_attr($button_class) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url($demo_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($button_label) . '</a></div>';
        }

        self::$should_render_demo_modal = true;

        return '<div class="wp-block-button ' . esc_attr($button_class) . '"><a class="wp-block-button__link wp-element-button bbmm-demo-trigger" href="' . esc_url($demo_url) . '" data-bbmm-demo-url="' . esc_attr($demo_url) . '" data-bbmm-demo-title="' . esc_attr(get_the_title($product_id)) . '">' . esc_html($button_label) . '</a></div>';
    }

    public static function render_demo_modal() {
        if (!self::$should_render_demo_modal) {
            return;
        }
        ?>
        <div class="bbmm-demo-modal" data-bbmm-demo-modal hidden>
            <div class="bbmm-demo-modal__backdrop" data-bbmm-demo-close></div>
            <div class="bbmm-demo-modal__dialog glass-card" role="dialog" aria-modal="true" aria-labelledby="bbmm-demo-modal-title">
                <button type="button" class="bbmm-demo-modal__close" data-bbmm-demo-close aria-label="<?php esc_attr_e('Close demo', 'blue-bird-media-member-market'); ?>">×</button>
                <div class="bbmm-demo-modal__header">
                    <p class="section-chip"><?php esc_html_e('Live demo', 'blue-bird-media-member-market'); ?></p>
                    <div class="bbmm-demo-modal__header-row">
                        <h2 id="bbmm-demo-modal-title"><?php esc_html_e('Product demo', 'blue-bird-media-member-market'); ?></h2>
                        <div class="bbmm-demo-modal__view-toggle" role="group" aria-label="<?php esc_attr_e('Demo viewport', 'blue-bird-media-member-market'); ?>">
                            <button type="button" class="bbmm-demo-modal__view-button is-active" data-bbmm-demo-view="desktop"><?php esc_html_e('Desktop', 'blue-bird-media-member-market'); ?></button>
                            <button type="button" class="bbmm-demo-modal__view-button" data-bbmm-demo-view="mobile"><?php esc_html_e('Mobile', 'blue-bird-media-member-market'); ?></button>
                        </div>
                    </div>
                </div>
                <div class="bbmm-demo-modal__frame-wrap">
                    <iframe class="bbmm-demo-modal__frame" src="" title="<?php esc_attr_e('Product demo', 'blue-bird-media-member-market'); ?>" loading="lazy" allowfullscreen data-bbmm-demo-frame></iframe>
                </div>
            </div>
        </div>
        <?php
    }

    public static function render_friendly_captcha_scripts() {
        if (!self::$friendly_captcha_requested || !self::is_friendly_captcha_enabled()) {
            return;
        }

        $version = self::FRIENDLY_CAPTCHA_SCRIPT_VERSION;

        printf(
            '<script type="module" src="%1$s" async defer></script>' . "\n" . '<script nomodule src="%2$s" async defer></script>' . "\n",
            esc_url('https://cdn.jsdelivr.net/npm/@friendlycaptcha/sdk@' . $version . '/site.min.js'),
            esc_url('https://cdn.jsdelivr.net/npm/@friendlycaptcha/sdk@' . $version . '/site.compat.min.js')
        );
        ?>
        <script>
        (() => {
          const forms = Array.from(document.querySelectorAll('.bluebird-member-market-auth-form'));
          if (!forms.length) {
            return;
          }

          const getCaptchaResponse = (form) => {
            const input = form.querySelector('input[name="frc-captcha-response"]');
            return input && input.value ? input.value.trim() : '';
          };

          const hasUsableCaptchaResponse = (form) => {
            const response = getCaptchaResponse(form);
            return response !== '' && !response.startsWith('.');
          };

          const setCaptchaState = (form) => {
            const shell = form.querySelector('.bluebird-captcha-shell');
            if (!shell) {
              return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            const hasResponse = hasUsableCaptchaResponse(form);
            const nextState = hasResponse ? 'ready' : 'pending';
            const previousState = form.dataset.bbmmCaptchaReady || '';

            if (previousState === nextState) {
              return;
            }

            form.dataset.bbmmCaptchaReady = nextState;

            if (submitButton) {
              submitButton.disabled = !hasResponse;
              submitButton.setAttribute('aria-disabled', hasResponse ? 'false' : 'true');
              submitButton.classList.toggle('opacity-60', !hasResponse);
              submitButton.classList.toggle('cursor-not-allowed', !hasResponse);
            }

            let notice = form.querySelector('[data-bbmm-captcha-pending]');
            if (!hasResponse) {
              if (!notice) {
                notice = document.createElement('div');
                notice.className = 'bluebird-member-market-auth-notice is-error';
                notice.dataset.bbmmCaptchaPending = '1';
                notice.innerHTML = '<p><?php echo esc_js(__('Please wait for the captcha check to finish before submitting.', 'blue-bird-media-member-market')); ?></p>';
                shell.insertAdjacentElement('afterend', notice);
              }
            } else if (notice) {
              notice.remove();
            }
          };

          forms.forEach((form) => {
            if (!form.querySelector('.frc-captcha')) {
              return;
            }

            form.dataset.bbmmCaptchaReady = '';
            setCaptchaState(form);

            form.addEventListener('submit', (event) => {
              if (hasUsableCaptchaResponse(form)) {
                return;
              }

              event.preventDefault();
              form.dataset.bbmmCaptchaReady = '';
              setCaptchaState(form);
            });
          });

          window.setInterval(() => {
            forms.forEach((form) => {
              if (!form.querySelector('.frc-captcha')) {
                return;
              }

              setCaptchaState(form);
            });
          }, 800);
        })();
        </script>
        <?php
    }

    public static function get_user_membership($user_id, $force_refresh = false) {
        $user_id = (int) $user_id;
        $force_refresh = (bool) $force_refresh;
        if ($user_id <= 0) {
            return array(
                'plan_id' => 0,
                'plan_name' => '',
                'plan_type' => self::PLAN_TYPE_STANDARD,
                'plan_type_label' => __('Standard', 'blue-bird-media-member-market'),
                'expires_at' => '',
                'grace_until' => '',
                'is_in_grace' => false,
                'is_active' => false,
                'cancel_at_period_end' => false,
            );
        }

        $cache_key = 'membership_' . $user_id;
        $cached = wp_cache_get($cache_key, 'bluebird_member_market');
        if (!$force_refresh && is_array($cached) && isset($cached['plan_id'])) {
            return $cached;
        }

        $plan_id = (int) get_user_meta($user_id, self::USER_META_PLAN_ID, true);
        $expires_at = (string) get_user_meta($user_id, self::USER_META_EXPIRES_AT, true);
        $grace_until = (string) get_user_meta($user_id, self::USER_META_GRACE_UNTIL, true);

        $plan_name = '';
        if ($plan_id > 0) {
            $post = get_post($plan_id);
            $plan_name = $post ? (string) $post->post_title : '';
        }

        $is_active = false;
        $is_in_grace = false;
        if ($plan_id > 0) {
            if ($expires_at === '') {
                $is_active = true;
            } else {
                $expires_timestamp = strtotime($expires_at . ' UTC');
                $is_active = ($expires_timestamp > time());
            }

            if (!$is_active && $grace_until !== '') {
                $grace_timestamp = strtotime($grace_until . ' UTC');
                $is_in_grace = ($grace_timestamp > time());
                if ($is_in_grace) {
                    $is_active = true;
                }
            }
        }

        $result = array(
            'plan_id' => $plan_id,
            'plan_name' => $plan_name,
            'plan_type' => $plan_id > 0 ? self::get_plan_type($plan_id) : self::PLAN_TYPE_STANDARD,
            'plan_type_label' => $plan_id > 0 ? self::get_plan_type_label($plan_id) : __('Standard', 'blue-bird-media-member-market'),
            'expires_at' => $expires_at,
            'grace_until' => $grace_until,
            'is_in_grace' => $is_in_grace,
            'is_active' => $is_active,
            'cancel_at_period_end' => (bool) get_user_meta($user_id, self::USER_META_CANCEL_AT_PERIOD_END, true),
        );

        wp_cache_set($cache_key, $result, 'bluebird_member_market', MINUTE_IN_SECONDS);
        return $result;
    }

    public static function user_has_active_membership($user_id) {
        $membership = self::get_user_membership($user_id, true);
        return (bool) $membership['is_active'];
    }

    public static function user_has_purchased_product($user_id, $product_id) {
        $user_id = (int) $user_id;
        $product_id = (int) $product_id;
        if ($user_id <= 0 || $product_id <= 0) {
            return false;
        }

        $purchases = get_user_meta($user_id, self::USER_META_PURCHASED_PRODUCTS, true);
        if (!is_array($purchases)) {
            return false;
        }

        return !empty($purchases[$product_id]);
    }

    public static function user_can_access_product($user_id, $product_id) {
        $user_id = (int) $user_id;
        $product_id = (int) $product_id;
        if ($user_id <= 0 || $product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return false;
        }

        if (self::user_has_purchased_product($user_id, $product_id)) {
            return true;
        }

        $included_with_membership = (bool) get_post_meta($product_id, self::PRODUCT_META_INCLUDED_WITH_MEMBERSHIP, true);
        if ($included_with_membership && self::user_has_active_membership($user_id)) {
            return true;
        }

        return false;
    }

    private static function resolve_plan_id_from_shortcode_atts($atts) {
        $plan_id = isset($atts['plan_id']) ? (int) $atts['plan_id'] : 0;
        if ($plan_id > 0) {
            return $plan_id;
        }

        $plan_slug = isset($atts['plan_slug']) ? sanitize_title((string) $atts['plan_slug']) : '';
        if ($plan_slug === '') {
            return 0;
        }

        $plan = get_page_by_path($plan_slug, OBJECT, self::PLAN_POST_TYPE);
        if ($plan instanceof WP_Post) {
            return (int) $plan->ID;
        }

        return 0;
    }

    public static function can_user_access_content($user_id, $post_id) {
        $post_id = (int) $post_id;
        if ($post_id <= 0 || !self::content_requires_membership($post_id)) {
            return true;
        }

        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return false;
        }

        // Access checks are a critical path; force fresh membership state.
        return self::get_user_membership($user_id, true)['is_active'];
    }

    public static function get_content_access($post_id) {
        $post_id = (int) $post_id;
        if ($post_id <= 0) {
            return self::CONTENT_ACCESS_FREE;
        }

        $post_type = get_post_type($post_id);
        if (!$post_type || !in_array($post_type, self::get_content_access_post_types(), true)) {
            return self::CONTENT_ACCESS_FREE;
        }

        $access = sanitize_key((string) get_post_meta($post_id, self::CONTENT_META_ACCESS, true));
        $choices = self::get_content_access_choices();
        if (isset($choices[$access])) {
            return $access;
        }

        return self::get_content_access_default($post_type);
    }

    public static function content_requires_membership($post_id) {
        return self::get_content_access($post_id) === self::CONTENT_ACCESS_MEMBERSHIP;
    }

    public static function get_plan_type_label($plan_id) {
        $plan_type = self::get_plan_type($plan_id);
        $allowed = self::get_allowed_plan_types();

        if (isset($allowed[$plan_type])) {
            return (string) $allowed[$plan_type];
        }

        return (string) $allowed[self::PLAN_TYPE_STANDARD];
    }

    public static function cancel_user_membership($user_id) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return false;
        }

        $plan_id = (int) get_user_meta($user_id, self::USER_META_PLAN_ID, true);
        $expires_at = (string) get_user_meta($user_id, self::USER_META_EXPIRES_AT, true);
        $expires_timestamp = $expires_at !== '' ? strtotime($expires_at . ' UTC') : 0;
        $is_paid_with_remaining_time = $plan_id > 0
            && self::is_paid_subscription_plan($plan_id)
            && $expires_timestamp > time();

        if ($is_paid_with_remaining_time) {
            update_user_meta($user_id, self::USER_META_CANCEL_AT_PERIOD_END, 1);
            self::clear_user_membership_cache($user_id);
            self::add_audit_log('cancel_scheduled_period_end', $user_id, array('plan_id' => $plan_id));

            return array(
                'status' => 'scheduled',
                'message' => __('Membership cancellation is scheduled for period end.', 'blue-bird-media-member-market'),
            );
        }

        delete_user_meta($user_id, self::USER_META_PLAN_ID);
        delete_user_meta($user_id, self::USER_META_EXPIRES_AT);
        delete_user_meta($user_id, self::USER_META_CANCEL_AT_PERIOD_END);
        delete_user_meta($user_id, self::USER_META_GRACE_UNTIL);
        delete_user_meta($user_id, self::USER_META_STRIPE_SUBSCRIPTION_ID);
        delete_user_meta($user_id, self::USER_META_STRIPE_CUSTOMER_ID);

        $user = get_user_by('id', $user_id);
        if ($user instanceof WP_User && in_array('bluebird_member_market_member', (array) $user->roles, true)) {
            $user->remove_role('bluebird_member_market_member');
        }

        self::clear_user_membership_cache($user_id);
        self::add_audit_log('membership_canceled', $user_id, array('plan_id' => $plan_id));

        return array(
            'status' => 'canceled',
            'message' => __('Membership canceled.', 'blue-bird-media-member-market'),
        );
    }

    private static function get_allowed_plan_types() {
        return array(
            self::PLAN_TYPE_STANDARD => __('Standard', 'blue-bird-media-member-market'),
            self::PLAN_TYPE_FREE_TRIAL => __('Free Trial', 'blue-bird-media-member-market'),
            self::PLAN_TYPE_MONTHLY => __('Monthly', 'blue-bird-media-member-market'),
            self::PLAN_TYPE_YEARLY => __('Yearly', 'blue-bird-media-member-market'),
            self::PLAN_TYPE_TEST_DAY => __('Test (1 Day)', 'blue-bird-media-member-market'),
        );
    }

    private static function get_content_access_choices() {
        return array(
            self::CONTENT_ACCESS_FREE => __('Free', 'blue-bird-media-member-market'),
            self::CONTENT_ACCESS_MEMBERSHIP => __('Membership Required', 'blue-bird-media-member-market'),
        );
    }

    private static function get_content_access_post_types() {
        return array('post', 'course');
    }

    private static function get_content_access_default($post_type) {
        return $post_type === 'course' ? self::CONTENT_ACCESS_MEMBERSHIP : self::CONTENT_ACCESS_FREE;
    }

    private static function infer_plan_type_from_title($title) {
        $normalized = strtolower(trim((string) $title));

        if ($normalized !== '') {
            if (strpos($normalized, 'trial') !== false) {
                return self::PLAN_TYPE_FREE_TRIAL;
            }
            if (strpos($normalized, 'yearly') !== false || strpos($normalized, 'annual') !== false) {
                return self::PLAN_TYPE_YEARLY;
            }
            if (strpos($normalized, 'monthly') !== false || strpos($normalized, 'month') !== false) {
                return self::PLAN_TYPE_MONTHLY;
            }
        }

        return self::PLAN_TYPE_STANDARD;
    }

    private static function get_plan_type($plan_id) {
        $plan_id = (int) $plan_id;
        if ($plan_id <= 0 || get_post_type($plan_id) !== self::PLAN_POST_TYPE) {
            return self::PLAN_TYPE_STANDARD;
        }

        $stored = sanitize_key((string) get_post_meta($plan_id, self::PLAN_META_TYPE, true));
        $allowed = self::get_allowed_plan_types();
        if ($stored !== '' && isset($allowed[$stored])) {
            return $stored;
        }

        $post = get_post($plan_id);
        $title = $post ? (string) $post->post_title : '';
        return self::infer_plan_type_from_title($title);
    }

    private static function is_trial_plan($plan_id) {
        return self::get_plan_type($plan_id) === self::PLAN_TYPE_FREE_TRIAL;
    }

    private static function is_paid_subscription_plan($plan_id) {
        $plan_type = self::get_plan_type($plan_id);
        return $plan_type === self::PLAN_TYPE_MONTHLY || $plan_type === self::PLAN_TYPE_YEARLY || $plan_type === self::PLAN_TYPE_TEST_DAY;
    }

    private static function is_trial_restricted_plan($plan_id) {
        $plan_id = (int) $plan_id;
        if ($plan_id <= 0 || get_post_type($plan_id) !== self::PLAN_POST_TYPE) {
            return false;
        }

        if (self::is_trial_plan($plan_id)) {
            return true;
        }

        $post = get_post($plan_id);
        $title = $post ? strtolower((string) $post->post_title) : '';
        $price_label = strtolower((string) get_post_meta($plan_id, '_bluebird_member_market_plan_price_label', true));

        // Backward-compatible safety net: legacy "free" plans should behave like one-time trials.
        if (
            strpos($title, 'trial') !== false
            || strpos($title, 'free') !== false
            || strpos($price_label, 'trial') !== false
            || strpos($price_label, 'free') !== false
            || strpos($price_label, '$0') !== false
            || strpos($price_label, '0$') !== false
        ) {
            return true;
        }

        return false;
    }

    private static function user_has_used_free_trial($user_id) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return false;
        }

        return (bool) get_user_meta($user_id, self::USER_META_TRIAL_USED, true);
    }

    private static function mark_user_free_trial_used($user_id) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return;
        }

        update_user_meta($user_id, self::USER_META_TRIAL_USED, 1);
    }

    private static function grant_membership_to_user($user_id, $plan_id, $expires_at_override = '') {
        $user_id = (int) $user_id;
        $plan_id = (int) $plan_id;

        if ($user_id <= 0 || $plan_id <= 0 || get_post_type($plan_id) !== self::PLAN_POST_TYPE) {
            return;
        }

        $duration_days = (int) get_post_meta($plan_id, '_bluebird_member_market_plan_duration_days', true);
        $expires_at_override = is_string($expires_at_override) ? trim($expires_at_override) : '';
        update_user_meta($user_id, self::USER_META_PLAN_ID, $plan_id);

        if ($expires_at_override !== '') {
            update_user_meta($user_id, self::USER_META_EXPIRES_AT, $expires_at_override);
        } elseif ($duration_days > 0) {
            $expires_at = gmdate('Y-m-d H:i:s', strtotime('+' . $duration_days . ' days'));
            update_user_meta($user_id, self::USER_META_EXPIRES_AT, $expires_at);
        } else {
            delete_user_meta($user_id, self::USER_META_EXPIRES_AT);
        }
        delete_user_meta($user_id, self::USER_META_CANCEL_AT_PERIOD_END);
        delete_user_meta($user_id, self::USER_META_GRACE_UNTIL);

        if (!self::is_paid_subscription_plan($plan_id)) {
            self::mark_user_free_trial_used($user_id);
        }

        $user = get_user_by('id', $user_id);
        if ($user instanceof WP_User && !in_array('bluebird_member_market_member', (array) $user->roles, true)) {
            $user->add_role('bluebird_member_market_member');
        }

        self::clear_user_membership_cache($user_id);
        self::add_audit_log('membership_granted', $user_id, array('plan_id' => $plan_id, 'expires_at' => $expires_at_override));
    }

    private static function verify_stripe_webhook_signature($payload, $signature_header, $secret) {
        $payload = (string) $payload;
        $signature_header = (string) $signature_header;
        $secret = (string) $secret;
        if ($payload === '' || $signature_header === '' || $secret === '') {
            return false;
        }

        $parts = Blue_Bird_Media_Member_Market_Utils::parse_stripe_signature_header($signature_header);

        $timestamp = isset($parts['t']) ? (int) $parts['t'] : 0;
        $signature = isset($parts['v1']) ? (string) $parts['v1'] : '';
        if ($timestamp <= 0 || $signature === '') {
            return false;
        }

        if (abs(time() - $timestamp) > 300) {
            return false;
        }

        $signed_payload = $timestamp . '.' . $payload;
        $expected = hash_hmac('sha256', $signed_payload, $secret);
        return hash_equals($expected, $signature);
    }

    private static function process_stripe_webhook_event($event) {
        $type = isset($event['type']) ? (string) $event['type'] : '';
        $object = isset($event['data']['object']) && is_array($event['data']['object']) ? $event['data']['object'] : array();
        if ($type === '' || empty($object)) {
            return;
        }

        if ($type === 'checkout.session.completed') {
            $mode = isset($object['mode']) ? (string) $object['mode'] : '';
            if ($mode === 'payment') {
                $metadata = isset($object['metadata']) && is_array($object['metadata']) ? $object['metadata'] : array();
                $item_type = isset($metadata['item_type']) ? sanitize_key((string) $metadata['item_type']) : '';
                $user_id = self::resolve_stripe_user_id($object);
                $product_id = isset($metadata['product_id']) ? (int) $metadata['product_id'] : 0;
                $customer_id = isset($object['customer']) ? (string) $object['customer'] : '';

                if ($user_id > 0 && $customer_id !== '') {
                    update_user_meta($user_id, self::USER_META_STRIPE_CUSTOMER_ID, $customer_id);
                }

                if (($item_type === '' || $item_type === 'product') && $user_id > 0 && $product_id > 0 && get_post_type($product_id) === self::PRODUCT_POST_TYPE) {
                    self::grant_product_purchase_to_user($user_id, $product_id, $object);
                }
                return;
            }

            if ($mode !== 'subscription') {
                return;
            }

            $user_id = self::resolve_stripe_user_id($object);
            $plan_id = self::resolve_stripe_plan_id($object, $user_id);
            $subscription = isset($object['subscription']) && is_array($object['subscription']) ? $object['subscription'] : array();
            if (empty($subscription) && isset($object['subscription']) && is_string($object['subscription'])) {
                $subscription = self::fetch_stripe_subscription((string) $object['subscription']);
            }
            $customer_id = isset($object['customer']) ? (string) $object['customer'] : '';
            if ($user_id > 0 && $plan_id > 0 && !empty($subscription)) {
                self::sync_membership_from_stripe_subscription($user_id, $plan_id, $subscription, $customer_id);
            }
            return;
        }

        if ($type === 'customer.subscription.created' || $type === 'customer.subscription.updated' || $type === 'customer.subscription.deleted') {
            $user_id = self::resolve_stripe_user_id($object);
            $plan_id = self::resolve_stripe_plan_id($object, $user_id);
            $customer_id = isset($object['customer']) ? (string) $object['customer'] : '';
            if ($user_id > 0 && $plan_id > 0) {
                self::sync_membership_from_stripe_subscription($user_id, $plan_id, $object, $customer_id);
            }
            return;
        }

        if ($type === 'invoice.payment_failed') {
            $user_id = self::resolve_stripe_user_id($object);
            if ($user_id > 0) {
                self::set_user_grace_window($user_id);
            }
            return;
        }

        if ($type === 'invoice.payment_succeeded') {
            $user_id = self::resolve_stripe_user_id($object);
            if ($user_id > 0) {
                delete_user_meta($user_id, self::USER_META_GRACE_UNTIL);
                self::clear_user_membership_cache($user_id);
                self::add_audit_log('invoice_payment_succeeded', $user_id, array('provider' => 'stripe'));
            }
        }
    }

    private static function resolve_stripe_user_id($object) {
        $metadata = isset($object['metadata']) && is_array($object['metadata']) ? $object['metadata'] : array();
        $meta_user_id = isset($metadata['user_id']) ? (int) $metadata['user_id'] : 0;
        if ($meta_user_id > 0) {
            return $meta_user_id;
        }

        $client_reference_id = isset($object['client_reference_id']) ? (int) $object['client_reference_id'] : 0;
        if ($client_reference_id > 0) {
            return $client_reference_id;
        }

        $subscription_id = isset($object['id']) && (isset($object['object']) && (string) $object['object'] === 'subscription')
            ? (string) $object['id']
            : (isset($object['subscription']) && is_string($object['subscription']) ? (string) $object['subscription'] : '');
        if ($subscription_id !== '') {
            $users = get_users(array(
                'number' => 1,
                'fields' => 'ids',
                'meta_key' => self::USER_META_STRIPE_SUBSCRIPTION_ID,
                'meta_value' => $subscription_id,
            ));
            if (!empty($users)) {
                return (int) $users[0];
            }
        }

        $customer_id = isset($object['customer']) ? (string) $object['customer'] : '';
        if ($customer_id !== '') {
            $users = get_users(array(
                'number' => 1,
                'fields' => 'ids',
                'meta_key' => self::USER_META_STRIPE_CUSTOMER_ID,
                'meta_value' => $customer_id,
            ));
            if (!empty($users)) {
                return (int) $users[0];
            }
        }

        return 0;
    }

    private static function resolve_stripe_plan_id($object, $user_id) {
        $metadata = isset($object['metadata']) && is_array($object['metadata']) ? $object['metadata'] : array();
        $plan_id = isset($metadata['plan_id']) ? (int) $metadata['plan_id'] : 0;
        if ($plan_id > 0 && get_post_type($plan_id) === self::PLAN_POST_TYPE) {
            return $plan_id;
        }

        if ($user_id > 0) {
            $user_plan_id = (int) get_user_meta($user_id, self::USER_META_PLAN_ID, true);
            if ($user_plan_id > 0 && get_post_type($user_plan_id) === self::PLAN_POST_TYPE) {
                return $user_plan_id;
            }
        }

        return 0;
    }

    private static function sync_membership_from_stripe_subscription($user_id, $plan_id, $subscription, $customer_id = '') {
        $user_id = (int) $user_id;
        $plan_id = (int) $plan_id;
        if ($user_id <= 0 || $plan_id <= 0 || !is_array($subscription)) {
            return;
        }

        $subscription_id = isset($subscription['id']) ? (string) $subscription['id'] : '';
        $status = isset($subscription['status']) ? (string) $subscription['status'] : '';
        $current_period_end = isset($subscription['current_period_end']) ? (int) $subscription['current_period_end'] : 0;
        $expires_at = $current_period_end > 0 ? gmdate('Y-m-d H:i:s', $current_period_end) : '';

        if ($subscription_id !== '') {
            update_user_meta($user_id, self::USER_META_STRIPE_SUBSCRIPTION_ID, $subscription_id);
        }
        if ($customer_id !== '') {
            update_user_meta($user_id, self::USER_META_STRIPE_CUSTOMER_ID, $customer_id);
        }

        if ($status === 'canceled' && $current_period_end > 0 && $current_period_end <= time()) {
            self::cancel_user_membership($user_id);
            return;
        }

        if ($status === 'incomplete_expired') {
            self::cancel_user_membership($user_id);
            return;
        }

        self::grant_membership_to_user($user_id, $plan_id, $expires_at);

        if ($status === 'past_due' || $status === 'unpaid' || $status === 'incomplete' || $status === 'paused') {
            self::set_user_grace_window($user_id);
        } else {
            delete_user_meta($user_id, self::USER_META_GRACE_UNTIL);
            self::clear_user_membership_cache($user_id);
        }

        if ($status === 'canceled' && $current_period_end > time()) {
            update_user_meta($user_id, self::USER_META_CANCEL_AT_PERIOD_END, 1);
            self::clear_user_membership_cache($user_id);
        }
    }

    private static function fetch_stripe_subscription($subscription_id) {
        $subscription_id = trim((string) $subscription_id);
        $secret_key = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY);
        if ($subscription_id === '' || $secret_key === '') {
            return array();
        }

        $response = wp_remote_get(
            'https://api.stripe.com/v1/subscriptions/' . rawurlencode($subscription_id),
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $secret_key,
                ),
            )
        );
        if (is_wp_error($response)) {
            return array();
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status_code < 200 || $status_code >= 300 || !is_array($body)) {
            return array();
        }

        return $body;
    }

    private static function set_user_grace_window($user_id) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return;
        }

        $hours = max(0, (int) self::get_payment_setting(self::OPTION_MEMBERSHIP_GRACE_HOURS, '48'));
        if ($hours <= 0) {
            delete_user_meta($user_id, self::USER_META_GRACE_UNTIL);
            self::clear_user_membership_cache($user_id);
            return;
        }

        $grace_until = gmdate('Y-m-d H:i:s', time() + ($hours * HOUR_IN_SECONDS));
        update_user_meta($user_id, self::USER_META_GRACE_UNTIL, $grace_until);
        self::clear_user_membership_cache($user_id);
        self::add_audit_log('grace_window_set', $user_id, array('grace_until' => $grace_until));
    }

    private static function record_stripe_webhook_event($event_type, $status, $error_code) {
        self::record_gateway_webhook_event('stripe', $event_type, $status, $error_code);
    }

    private static function record_gateway_webhook_event($provider, $event_type, $status, $error_code) {
        $provider = sanitize_key((string) $provider);
        $event_type = sanitize_text_field((string) $event_type);
        $status = sanitize_key((string) $status);
        $error_code = sanitize_key((string) $error_code);

        $last_event_payload = array(
            'received_at' => gmdate('Y-m-d H:i:s'),
            'event_type' => $event_type !== '' ? $event_type : 'unknown',
            'status' => $status !== '' ? $status : 'processed',
            'error_code' => $error_code,
        );
        update_option(self::OPTION_STRIPE_WEBHOOK_LAST_EVENT, $last_event_payload);

        $log = self::get_webhook_event_log();
        array_unshift(
            $log,
            array(
                'received_at' => gmdate('Y-m-d H:i:s'),
                'provider' => $provider !== '' ? $provider : 'unknown',
                'event_type' => $event_type !== '' ? $event_type : 'unknown',
                'status' => $status !== '' ? $status : 'processed',
                'error_code' => $error_code,
            )
        );
        if (count($log) > 50) {
            $log = array_slice($log, 0, 50);
        }
        update_option(self::OPTION_WEBHOOK_EVENT_LOG, $log);
    }

    private static function is_duplicate_webhook_event($provider, $event_id) {
        $provider = sanitize_key((string) $provider);
        $event_id = sanitize_text_field((string) $event_id);
        if ($provider === '' || $event_id === '') {
            return false;
        }

        $key = $provider . ':' . $event_id;
        $processed = get_option(self::OPTION_WEBHOOK_PROCESSED_EVENTS, array());
        if (!is_array($processed)) {
            return false;
        }

        return !empty($processed[$key]);
    }

    private static function mark_webhook_event_processed($provider, $event_id) {
        $provider = sanitize_key((string) $provider);
        $event_id = sanitize_text_field((string) $event_id);
        if ($provider === '' || $event_id === '') {
            return;
        }

        $processed = get_option(self::OPTION_WEBHOOK_PROCESSED_EVENTS, array());
        if (!is_array($processed)) {
            $processed = array();
        }

        $now = time();
        foreach ($processed as $key => $timestamp) {
            if (!is_numeric($timestamp) || ((int) $timestamp) < ($now - WEEK_IN_SECONDS)) {
                unset($processed[$key]);
            }
        }

        $processed[$provider . ':' . $event_id] = $now;
        update_option(self::OPTION_WEBHOOK_PROCESSED_EVENTS, $processed);
    }

    private static function get_webhook_event_log() {
        $log = get_option(self::OPTION_WEBHOOK_EVENT_LOG, array());
        if (!is_array($log)) {
            return array();
        }

        $normalized = array();
        foreach ($log as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $normalized[] = Blue_Bird_Media_Member_Market_Utils::normalize_webhook_log_entry($entry);
        }

        return $normalized;
    }

    private static function get_last_stripe_webhook_event() {
        $stored = get_option(self::OPTION_STRIPE_WEBHOOK_LAST_EVENT, array());
        return self::normalize_last_webhook_event($stored);
    }

    private static function normalize_last_webhook_event($stored) {
        if (!is_array($stored)) {
            return array(
                'received_at' => '',
                'event_type' => '',
                'status' => '',
                'error_code' => '',
            );
        }

        return array(
            'received_at' => isset($stored['received_at']) ? (string) $stored['received_at'] : '',
            'event_type' => isset($stored['event_type']) ? (string) $stored['event_type'] : '',
            'status' => isset($stored['status']) ? (string) $stored['status'] : '',
            'error_code' => isset($stored['error_code']) ? (string) $stored['error_code'] : '',
        );
    }

    private static function find_members($search = '', $limit = 200) {
        global $wpdb;

        $limit = (int) $limit;
        if ($limit <= 0) {
            $limit = 200;
        } elseif ($limit > 2000) {
            $limit = 2000;
        }

        $plan_key = self::USER_META_PLAN_ID;
        $search = sanitize_text_field((string) $search);
        $where = "pm.meta_key = %s AND pm.meta_value <> '' AND pm.meta_value <> '0'";
        $args = array($plan_key);

        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where .= ' AND (u.user_email LIKE %s OR u.display_name LIKE %s)';
            $args[] = $like;
            $args[] = $like;
        }

        $sql = "SELECT DISTINCT u.ID AS user_id, u.display_name, u.user_email
                FROM {$wpdb->users} u
                INNER JOIN {$wpdb->usermeta} pm ON pm.user_id = u.ID
                WHERE {$where}
                ORDER BY u.display_name ASC
                LIMIT %d";
        $args[] = $limit;

        $query = $wpdb->prepare($sql, $args);
        $rows = $wpdb->get_results($query, ARRAY_A);
        return is_array($rows) ? $rows : array();
    }

    private static function add_audit_log($action, $user_id, $details = array()) {
        $action = sanitize_key((string) $action);
        $user_id = (int) $user_id;
        if ($action === '') {
            return;
        }

        $log = self::get_audit_log();
        $entry = array(
            'recorded_at' => gmdate('Y-m-d H:i:s'),
            'action' => $action,
            'user_id' => $user_id,
            'actor_user_id' => (int) get_current_user_id(),
            'details_json' => wp_json_encode(is_array($details) ? $details : array()),
        );
        array_unshift($log, $entry);
        if (count($log) > 200) {
            $log = array_slice($log, 0, 200);
        }
        update_option(self::OPTION_AUDIT_LOG, $log);
    }

    private static function get_audit_log() {
        $stored = get_option(self::OPTION_AUDIT_LOG, array());
        if (!is_array($stored)) {
            return array();
        }

        $normalized = array();
        foreach ($stored as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $normalized[] = array(
                'recorded_at' => isset($entry['recorded_at']) ? (string) $entry['recorded_at'] : '',
                'action' => isset($entry['action']) ? (string) $entry['action'] : '',
                'user_id' => isset($entry['user_id']) ? (int) $entry['user_id'] : 0,
                'actor_user_id' => isset($entry['actor_user_id']) ? (int) $entry['actor_user_id'] : 0,
                'details_json' => isset($entry['details_json']) ? (string) $entry['details_json'] : '',
            );
        }

        return $normalized;
    }

    public static function run_membership_maintenance() {
        update_option(self::OPTION_LAST_MAINTENANCE_RUN, gmdate('Y-m-d H:i:s'));

        $members = self::find_members('', 2000);
        $today_key = gmdate('Y-m-d');
        $now = time();

        foreach ($members as $member) {
            $user_id = isset($member['user_id']) ? (int) $member['user_id'] : 0;
            if ($user_id <= 0) {
                continue;
            }

            $membership = self::get_user_membership($user_id);
            if (empty($membership['plan_id'])) {
                continue;
            }

            $expires_at = isset($membership['expires_at']) ? (string) $membership['expires_at'] : '';
            $expires_ts = $expires_at !== '' ? strtotime($expires_at . ' UTC') : 0;

            if (!empty($membership['cancel_at_period_end']) && $expires_ts > 0 && $expires_ts <= $now) {
                self::cancel_user_membership($user_id);
                self::add_audit_log('auto_cancel_at_period_end', $user_id, array('expires_at' => $expires_at));
                continue;
            }

            if (!empty($membership['is_active']) && !$membership['is_in_grace'] && $expires_ts > $now && $expires_ts <= ($now + (3 * DAY_IN_SECONDS))) {
                $last_sent = (string) get_user_meta($user_id, self::USER_META_LAST_RENEWAL_REMINDER, true);
                if ($last_sent !== $today_key) {
                    $email = isset($member['user_email']) ? (string) $member['user_email'] : '';
                    $name = isset($member['display_name']) ? (string) $member['display_name'] : '';
                    if (is_email($email)) {
                        $subject_template = self::get_payment_setting(self::OPTION_EMAIL_RENEWAL_SUBJECT, self::default_renewal_email_subject());
                        $body_template = self::get_payment_setting(self::OPTION_EMAIL_RENEWAL_BODY, self::default_renewal_email_body());
                        $subject = self::render_email_template($subject_template, array(
                            'name' => $name !== '' ? $name : __('there', 'blue-bird-media-member-market'),
                            'plan_name' => isset($membership['plan_name']) ? (string) $membership['plan_name'] : '',
                            'expires_at' => $expires_at,
                            'plan_url' => self::get_plan_page_url(),
                        ));
                        $message = self::render_email_template($body_template, array(
                            'name' => $name !== '' ? $name : __('there', 'blue-bird-media-member-market'),
                            'plan_name' => isset($membership['plan_name']) ? (string) $membership['plan_name'] : '',
                            'expires_at' => $expires_at,
                            'plan_url' => self::get_plan_page_url(),
                        ));
                        wp_mail($email, $subject, $message);
                        update_user_meta($user_id, self::USER_META_LAST_RENEWAL_REMINDER, $today_key);
                        self::add_audit_log('email_renewal_reminder_sent', $user_id, array('email' => $email));
                    }
                }
            }

            if (!empty($membership['is_in_grace'])) {
                $last_dunning = (string) get_user_meta($user_id, self::USER_META_LAST_DUNNING_NOTICE, true);
                if ($last_dunning !== $today_key) {
                    $email = isset($member['user_email']) ? (string) $member['user_email'] : '';
                    $name = isset($member['display_name']) ? (string) $member['display_name'] : '';
                    if (is_email($email)) {
                        $subject_template = self::get_payment_setting(self::OPTION_EMAIL_DUNNING_SUBJECT, self::default_dunning_email_subject());
                        $body_template = self::get_payment_setting(self::OPTION_EMAIL_DUNNING_BODY, self::default_dunning_email_body());
                        $subject = self::render_email_template($subject_template, array(
                            'name' => $name !== '' ? $name : __('there', 'blue-bird-media-member-market'),
                            'plan_name' => isset($membership['plan_name']) ? (string) $membership['plan_name'] : '',
                            'plan_url' => self::get_plan_page_url(),
                        ));
                        $message = self::render_email_template($body_template, array(
                            'name' => $name !== '' ? $name : __('there', 'blue-bird-media-member-market'),
                            'plan_name' => isset($membership['plan_name']) ? (string) $membership['plan_name'] : '',
                            'plan_url' => self::get_plan_page_url(),
                        ));
                        wp_mail($email, $subject, $message);
                        update_user_meta($user_id, self::USER_META_LAST_DUNNING_NOTICE, $today_key);
                        self::add_audit_log('email_dunning_sent', $user_id, array('email' => $email));
                    }
                }
            }
        }
    }

    public static function billing_portal_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . esc_html__('Log in to manage billing.', 'blue-bird-media-member-market') . '</p>';
        }

        $user_id = (int) get_current_user_id();
        $return_url = self::get_plan_page_url();
        $url = self::create_stripe_billing_portal_url($user_id, $return_url);
        if ($url === '') {
            return '<p>' . esc_html__('Billing portal is not available for your account yet.', 'blue-bird-media-member-market') . '</p>';
        }

        return '<p><a class="button button-secondary" href="' . esc_url($url) . '">' . esc_html__('Manage Billing', 'blue-bird-media-member-market') . '</a></p>';
    }

    public static function login_form_shortcode($atts) {
        $redirect_to = isset($_GET['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_GET['redirect_to']), self::get_account_page_url())
            : self::get_account_page_url();
        $error_message = isset($_GET['bbmm_login_error']) ? sanitize_text_field(wp_unslash($_GET['bbmm_login_error'])) : '';
        $success_message = isset($_GET['bbmm_login_success']) ? sanitize_text_field(wp_unslash($_GET['bbmm_login_success'])) : '';
        $register_url = self::get_register_page_url($redirect_to);
        $lost_password_url = self::get_password_page_url($redirect_to);

        if (is_user_logged_in()) {
            return sprintf(
                '<div class="bluebird-member-market-auth"><div class="bluebird-member-market-auth-card glass-card"><span class="section-chip">%1$s</span><h2>%2$s</h2><p>%3$s</p><div class="bluebird-member-market-auth-actions"><a class="cta-primary" href="%4$s">%5$s</a></div></div></div>',
                esc_html__('Member login', 'blue-bird-media-member-market'),
                esc_html__('You are already signed in.', 'blue-bird-media-member-market'),
                esc_html__('Head back to your account to manage your membership and purchases.', 'blue-bird-media-member-market'),
                esc_url(self::get_account_page_url()),
                esc_html__('View account', 'blue-bird-media-member-market')
            );
        }

        $output = '<div class="bluebird-member-market-auth">';
        $output .= '<div class="bluebird-member-market-auth-card glass-card">';
        $output .= '<span class="section-chip">' . esc_html__('Member login', 'blue-bird-media-member-market') . '</span>';
        $output .= '<h2>' . esc_html__('Sign in to your account.', 'blue-bird-media-member-market') . '</h2>';
        $output .= '<p>' . esc_html__('Use your Blue Bird Member Market account to access purchases, memberships, and protected downloads.', 'blue-bird-media-member-market') . '</p>';
        $output .= self::render_auth_notice($error_message, 'error');
        $output .= self::render_auth_notice($success_message, 'success');
        $output .= '<form class="bluebird-member-market-auth-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        $output .= '<input type="hidden" name="action" value="bluebird_member_market_login" />';
        $output .= '<input type="hidden" name="redirect_to" value="' . esc_attr($redirect_to) . '" />';
        $output .= '<input type="hidden" name="bluebird_member_market_started_at" value="' . esc_attr((string) time()) . '" />';
        $output .= '<div class="bluebird-member-market-honeypot" aria-hidden="true"><label>' . esc_html__('Leave this field empty', 'blue-bird-media-member-market') . '<input type="text" name="bluebird_member_market_website" value="" tabindex="-1" autocomplete="off" /></label></div>';
        $output .= wp_nonce_field('bluebird_member_market_login', 'bluebird_member_market_login_nonce', true, false);
        $output .= '<label><span>' . esc_html__('Email or username', 'blue-bird-media-member-market') . '</span><input type="text" name="bluebird_member_market_identity" autocomplete="username" required /></label>';
        $output .= '<label><span>' . esc_html__('Password', 'blue-bird-media-member-market') . '</span><input type="password" name="bluebird_member_market_password" autocomplete="current-password" required /></label>';
        $output .= '<label class="bluebird-member-market-auth-checkbox"><input type="checkbox" name="bluebird_member_market_remember" value="1" /> <span>' . esc_html__('Keep me signed in', 'blue-bird-media-member-market') . '</span></label>';
        $output .= '<div class="bluebird-member-market-auth-actions"><button type="submit" class="cta-primary">' . esc_html__('Log in', 'blue-bird-media-member-market') . '</button><a class="cta-secondary" href="' . esc_url($register_url) . '">' . esc_html__('Create account', 'blue-bird-media-member-market') . '</a></div>';
        $output .= '<p class="bluebird-member-market-auth-meta"><a href="' . esc_url($lost_password_url) . '">' . esc_html__('Forgot your password?', 'blue-bird-media-member-market') . '</a></p>';
        $output .= '</form>';
        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    public static function register_form_shortcode($atts) {
        $redirect_to = isset($_GET['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_GET['redirect_to']), self::get_account_page_url())
            : self::get_account_page_url();
        $error_message = isset($_GET['bbmm_register_error']) ? sanitize_text_field(wp_unslash($_GET['bbmm_register_error'])) : '';
        $login_url = self::get_login_page_url($redirect_to);

        if (is_user_logged_in()) {
            return sprintf(
                '<div class="bluebird-member-market-auth"><div class="bluebird-member-market-auth-card glass-card"><span class="section-chip">%1$s</span><h2>%2$s</h2><p>%3$s</p><div class="bluebird-member-market-auth-actions"><a class="cta-primary" href="%4$s">%5$s</a></div></div></div>',
                esc_html__('Create account', 'blue-bird-media-member-market'),
                esc_html__('Your account is already ready to go.', 'blue-bird-media-member-market'),
                esc_html__('You can manage purchases, memberships, and downloads from your account page.', 'blue-bird-media-member-market'),
                esc_url(self::get_account_page_url()),
                esc_html__('View account', 'blue-bird-media-member-market')
            );
        }

        $output = '<div class="bluebird-member-market-auth">';
        $output .= '<div class="bluebird-member-market-auth-card glass-card">';
        $output .= '<span class="section-chip">' . esc_html__('Create account', 'blue-bird-media-member-market') . '</span>';
        $output .= '<h2>' . esc_html__('Set up your customer account.', 'blue-bird-media-member-market') . '</h2>';
        $output .= '<p>' . esc_html__('Create a secure login so purchases, memberships, and downloads stay attached to your profile.', 'blue-bird-media-member-market') . '</p>';
        $output .= self::render_auth_notice($error_message, 'error');
        $output .= '<form class="bluebird-member-market-auth-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        $output .= '<input type="hidden" name="action" value="bluebird_member_market_register" />';
        $output .= '<input type="hidden" name="redirect_to" value="' . esc_attr($redirect_to) . '" />';
        $output .= '<input type="hidden" name="bluebird_member_market_started_at" value="' . esc_attr((string) time()) . '" />';
        $output .= '<div class="bluebird-member-market-honeypot" aria-hidden="true"><label>' . esc_html__('Leave this field empty', 'blue-bird-media-member-market') . '<input type="text" name="bluebird_member_market_website" value="" tabindex="-1" autocomplete="off" /></label></div>';
        $output .= wp_nonce_field('bluebird_member_market_register', 'bluebird_member_market_register_nonce', true, false);
        $output .= '<label><span>' . esc_html__('Full name', 'blue-bird-media-member-market') . '</span><input type="text" name="bluebird_member_market_name" autocomplete="name" required /></label>';
        $output .= '<label><span>' . esc_html__('Email address', 'blue-bird-media-member-market') . '</span><input type="email" name="bluebird_member_market_email" autocomplete="email" required /></label>';
        $output .= '<label><span>' . esc_html__('Password', 'blue-bird-media-member-market') . '</span><input type="password" name="bluebird_member_market_password" autocomplete="new-password" minlength="10" required /></label>';
        $output .= '<label><span>' . esc_html__('Confirm password', 'blue-bird-media-member-market') . '</span><input type="password" name="bluebird_member_market_password_confirm" autocomplete="new-password" minlength="10" required /></label>';
        $output .= '<div class="bluebird-member-market-auth-actions"><button type="submit" class="cta-primary">' . esc_html__('Create account', 'blue-bird-media-member-market') . '</button><a class="cta-secondary" href="' . esc_url($login_url) . '">' . esc_html__('Already have an account?', 'blue-bird-media-member-market') . '</a></div>';
        $output .= '</form>';
        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    public static function password_form_shortcode($atts) {
        $redirect_to = isset($_GET['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_GET['redirect_to']), self::get_account_page_url())
            : self::get_account_page_url();
        $error_message = isset($_GET['bbmm_password_error']) ? sanitize_text_field(wp_unslash($_GET['bbmm_password_error'])) : '';
        $success_message = isset($_GET['bbmm_password_success']) ? sanitize_text_field(wp_unslash($_GET['bbmm_password_success'])) : '';
        $login_url = self::get_login_page_url($redirect_to);
        $register_url = self::get_register_page_url($redirect_to);
        $reset_login = isset($_GET['login']) ? sanitize_text_field((string) wp_unslash($_GET['login'])) : '';
        $reset_key = isset($_GET['key']) ? sanitize_text_field((string) wp_unslash($_GET['key'])) : '';
        $reset_user = null;

        if ($reset_login !== '' && $reset_key !== '') {
            $reset_candidate = check_password_reset_key($reset_key, $reset_login);
            if ($reset_candidate instanceof WP_User) {
                $reset_user = $reset_candidate;
            } else {
                $error_message = __('That password reset link is invalid or has expired. Request a new one below.', 'blue-bird-media-member-market');
            }
        }

        if (is_user_logged_in() && !($reset_user instanceof WP_User)) {
            return sprintf(
                '<div class="bluebird-member-market-auth"><div class="bluebird-member-market-auth-card glass-card"><span class="section-chip">%1$s</span><h2>%2$s</h2><p>%3$s</p><div class="bluebird-member-market-auth-actions"><a class="cta-primary" href="%4$s">%5$s</a></div></div></div>',
                esc_html__('Password help', 'blue-bird-media-member-market'),
                esc_html__('You are already signed in.', 'blue-bird-media-member-market'),
                esc_html__('You can head back to your account now. If you still need a reset link, sign out first and request one from this page.', 'blue-bird-media-member-market'),
                esc_url(self::get_account_page_url()),
                esc_html__('View account', 'blue-bird-media-member-market')
            );
        }

        $output = '<div class="bluebird-member-market-auth">';
        $output .= '<div class="bluebird-member-market-auth-card glass-card">';

        if ($reset_user instanceof WP_User) {
            $output .= '<span class="section-chip">' . esc_html__('Reset password', 'blue-bird-media-member-market') . '</span>';
            $output .= '<h2>' . esc_html__('Choose a new password.', 'blue-bird-media-member-market') . '</h2>';
            $output .= '<p>' . esc_html__('Set a new password for your account, then head back to the login page.', 'blue-bird-media-member-market') . '</p>';
            $output .= self::render_auth_notice($error_message, 'error');
            $output .= self::render_auth_notice($success_message, 'success');
            $output .= '<form class="bluebird-member-market-auth-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            $output .= '<input type="hidden" name="action" value="bluebird_member_market_reset_password" />';
            $output .= '<input type="hidden" name="redirect_to" value="' . esc_attr($redirect_to) . '" />';
            $output .= '<input type="hidden" name="bluebird_member_market_started_at" value="' . esc_attr((string) time()) . '" />';
            $output .= '<input type="hidden" name="bluebird_member_market_reset_login" value="' . esc_attr($reset_login) . '" />';
            $output .= '<input type="hidden" name="bluebird_member_market_reset_key" value="' . esc_attr($reset_key) . '" />';
            $output .= '<div class="bluebird-member-market-honeypot" aria-hidden="true"><label>' . esc_html__('Leave this field empty', 'blue-bird-media-member-market') . '<input type="text" name="bluebird_member_market_website" value="" tabindex="-1" autocomplete="off" /></label></div>';
            $output .= wp_nonce_field('bluebird_member_market_reset_password', 'bluebird_member_market_reset_password_nonce', true, false);
            $output .= '<label><span>' . esc_html__('New password', 'blue-bird-media-member-market') . '</span><input type="password" name="bluebird_member_market_password" autocomplete="new-password" minlength="10" required /></label>';
            $output .= '<label><span>' . esc_html__('Confirm new password', 'blue-bird-media-member-market') . '</span><input type="password" name="bluebird_member_market_password_confirm" autocomplete="new-password" minlength="10" required /></label>';
            $output .= '<div class="bluebird-member-market-auth-actions"><button type="submit" class="cta-primary">' . esc_html__('Save new password', 'blue-bird-media-member-market') . '</button><a class="cta-secondary" href="' . esc_url($login_url) . '">' . esc_html__('Back to login', 'blue-bird-media-member-market') . '</a></div>';
            $output .= '</form>';
        } else {
            $output .= '<span class="section-chip">' . esc_html__('Forgot password', 'blue-bird-media-member-market') . '</span>';
            $output .= '<h2>' . esc_html__('Reset your password.', 'blue-bird-media-member-market') . '</h2>';
            $output .= '<p>' . esc_html__('Enter the email address or username attached to your account and we will send a reset link if we find a match.', 'blue-bird-media-member-market') . '</p>';
            $output .= self::render_auth_notice($error_message, 'error');
            $output .= self::render_auth_notice($success_message, 'success');
            $output .= '<form class="bluebird-member-market-auth-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            $output .= '<input type="hidden" name="action" value="bluebird_member_market_lost_password" />';
            $output .= '<input type="hidden" name="redirect_to" value="' . esc_attr($redirect_to) . '" />';
            $output .= '<input type="hidden" name="bluebird_member_market_started_at" value="' . esc_attr((string) time()) . '" />';
            $output .= '<div class="bluebird-member-market-honeypot" aria-hidden="true"><label>' . esc_html__('Leave this field empty', 'blue-bird-media-member-market') . '<input type="text" name="bluebird_member_market_website" value="" tabindex="-1" autocomplete="off" /></label></div>';
            $output .= wp_nonce_field('bluebird_member_market_lost_password', 'bluebird_member_market_lost_password_nonce', true, false);
            $output .= '<label><span>' . esc_html__('Email or username', 'blue-bird-media-member-market') . '</span><input type="text" name="bluebird_member_market_identity" autocomplete="username" required /></label>';
            $output .= self::render_friendly_captcha_widget();
            $output .= '<div class="bluebird-member-market-auth-actions"><button type="submit" class="cta-primary">' . esc_html__('Send reset link', 'blue-bird-media-member-market') . '</button><a class="cta-secondary" href="' . esc_url($login_url) . '">' . esc_html__('Back to login', 'blue-bird-media-member-market') . '</a></div>';
            $output .= '<p class="bluebird-member-market-auth-meta"><a href="' . esc_url($register_url) . '">' . esc_html__('Need an account? Create one here.', 'blue-bird-media-member-market') . '</a></p>';
            $output .= '</form>';
        }

        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    public static function account_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'show_membership' => 'yes',
                'show_purchases' => 'yes',
            ),
            $atts,
            'bluebird_member_market_account'
        );

        if (!is_user_logged_in()) {
            $redirect_to = self::get_current_url();
            $login_url = self::get_login_page_url($redirect_to);
            $register_url = self::get_register_page_url($redirect_to);

            return sprintf(
                '<div class="bluebird-member-market-account"><div class="bluebird-member-market-account-card glass-card"><p>%1$s</p><div class="bluebird-member-market-auth-actions"><a class="cta-primary" href="%2$s">%3$s</a><a class="cta-secondary" href="%4$s">%5$s</a></div></div></div>',
                esc_html__('Log in to view your profile, membership, and purchases.', 'blue-bird-media-member-market'),
                esc_url($login_url),
                esc_html__('Log in', 'blue-bird-media-member-market')
                ,
                esc_url($register_url),
                esc_html__('Create account', 'blue-bird-media-member-market')
            );
        }

        $user_id = (int) get_current_user_id();
        $user = wp_get_current_user();
        $membership = self::get_user_membership($user_id, true);
        $purchases = self::get_user_purchase_records($user_id);
        $billing_url = self::get_billing_portal_url_for_user($user_id, self::get_current_url());
        $show_membership = strtolower((string) $atts['show_membership']) !== 'no';
        $show_purchases = strtolower((string) $atts['show_purchases']) !== 'no';
        $display_name = $user instanceof WP_User ? $user->display_name : '';
        $email = $user instanceof WP_User ? $user->user_email : '';
        $registered = $user instanceof WP_User ? $user->user_registered : '';
        $registered_label = $registered !== '' ? wp_date(get_option('date_format'), strtotime($registered . ' UTC')) : '';
        $product_purchase_success = isset($_GET['product_purchase']) && sanitize_key((string) wp_unslash($_GET['product_purchase'])) === '1';
        $logout_url = wp_logout_url(self::get_login_page_url());

        $status_label = __('No active plan', 'blue-bird-media-member-market');
        if (!empty($membership['plan_id'])) {
            if (!empty($membership['is_in_grace'])) {
                $status_label = __('In Grace Period', 'blue-bird-media-member-market');
            } elseif (!empty($membership['is_active'])) {
                $status_label = __('Active', 'blue-bird-media-member-market');
            } else {
                $status_label = __('Expired', 'blue-bird-media-member-market');
            }
        }

        $expires_label = !empty($membership['expires_at'])
            ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($membership['expires_at'] . ' UTC'))
            : __('Never', 'blue-bird-media-member-market');

        $output = '<div class="bluebird-member-market-account space-y-8">';
        if ($product_purchase_success) {
            $output .= '<div class="bluebird-member-market-account-card glass-card"><p><strong>' . esc_html__('Purchase complete.', 'blue-bird-media-member-market') . '</strong> ' . esc_html__('Your product is now attached to this account and ready to download below.', 'blue-bird-media-member-market') . '</p></div>';
        }
        $output .= '<div class="bluebird-member-market-account-card glass-card">';
        $output .= '<h2>' . esc_html__('Your account', 'blue-bird-media-member-market') . '</h2>';
        $output .= '<p><strong>' . esc_html($display_name !== '' ? $display_name : __('Member', 'blue-bird-media-member-market')) . '</strong></p>';
        if ($email !== '') {
            $output .= '<p>' . esc_html($email) . '</p>';
        }
        if ($registered_label !== '') {
            $output .= '<p>' . sprintf(
                /* translators: %s: formatted registration date */
                esc_html__('Member since %s', 'blue-bird-media-member-market'),
                esc_html($registered_label)
            ) . '</p>';
        }
        $output .= '<div class="bluebird-member-market-auth-actions"><a class="cta-secondary" href="' . esc_url($logout_url) . '">' . esc_html__('Log out', 'blue-bird-media-member-market') . '</a></div>';
        $output .= '</div>';

        if ($show_membership) {
            $output .= '<div class="bluebird-member-market-account-card glass-card">';
            $output .= '<h3>' . esc_html__('Membership', 'blue-bird-media-member-market') . '</h3>';
            if (!empty($membership['plan_id'])) {
                $output .= '<p><strong>' . esc_html__('Plan', 'blue-bird-media-member-market') . ':</strong> ' . esc_html($membership['plan_name']) . '</p>';
                $output .= '<p><strong>' . esc_html__('Status', 'blue-bird-media-member-market') . ':</strong> <span class="bluebird-member-market-status-pill">' . esc_html($status_label) . '</span></p>';
                $output .= '<p><strong>' . esc_html__('Expires', 'blue-bird-media-member-market') . ':</strong> ' . esc_html($expires_label) . '</p>';
                if (!empty($membership['cancel_at_period_end'])) {
                    $output .= '<p>' . esc_html__('Your membership is set to cancel at the end of the current period.', 'blue-bird-media-member-market') . '</p>';
                }
            } else {
                $output .= '<p>' . esc_html__('No membership plan is assigned to your account yet.', 'blue-bird-media-member-market') . '</p>';
            }

            if ($billing_url !== '') {
                $output .= '<div class="wp-block-buttons"><div class="wp-block-button cta-secondary"><a class="wp-block-button__link wp-element-button" href="' . esc_url($billing_url) . '">' . esc_html__('Manage billing', 'blue-bird-media-member-market') . '</a></div></div>';
            }
            $output .= '</div>';
        }

        if ($show_purchases) {
            $output .= '<div class="bluebird-member-market-account-card glass-card">';
            $output .= '<h3>' . esc_html__('Your purchases', 'blue-bird-media-member-market') . '</h3>';

            if (empty($purchases)) {
                $output .= '<p>' . esc_html__('No purchased products are attached to this account yet.', 'blue-bird-media-member-market') . '</p>';
            } else {
                $output .= '<div class="bluebird-member-market-purchase-list">';
                foreach ($purchases as $purchase) {
                    $output .= '<article class="bluebird-member-market-purchase-item">';
                    $output .= '<h4>' . esc_html($purchase['title']) . '</h4>';
                    $output .= '<p><strong>' . esc_html__('Purchased', 'blue-bird-media-member-market') . ':</strong> ' . esc_html($purchase['purchased_at_label']) . '</p>';
                    if ($purchase['price_label'] !== '') {
                        $output .= '<p><strong>' . esc_html__('Price', 'blue-bird-media-member-market') . ':</strong> ' . esc_html($purchase['price_label']) . '</p>';
                    }
                    if ($purchase['permalink'] !== '') {
                        $output .= '<p><a href="' . esc_url($purchase['permalink']) . '">' . esc_html__('View product', 'blue-bird-media-member-market') . '</a></p>';
                    }
                    if ($purchase['download_url'] !== '') {
                        $output .= '<div class="wp-block-buttons"><div class="wp-block-button cta-primary"><a class="wp-block-button__link wp-element-button" href="' . esc_url($purchase['download_url']) . '">' . esc_html__('Download product', 'blue-bird-media-member-market') . '</a></div></div>';
                    }
                    $output .= '</article>';
                }
                $output .= '</div>';
            }

            $output .= '</div>';
        }

        $output .= '</div>';

        return $output;
    }

    public static function handle_login_request() {
        $redirect_to = isset($_POST['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_POST['redirect_to']), self::get_account_page_url())
            : self::get_account_page_url();

        if (is_user_logged_in()) {
            wp_safe_redirect($redirect_to);
            exit;
        }

        $validation = self::validate_auth_submission(
            'login',
            'bluebird_member_market_login_nonce',
            'bluebird_member_market_login'
        );
        if (is_wp_error($validation)) {
            self::redirect_to_auth_page('login', $validation->get_error_message(), $redirect_to);
        }

        $identity = isset($_POST['bluebird_member_market_identity']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_identity'])) : '';
        $password = isset($_POST['bluebird_member_market_password']) ? (string) wp_unslash($_POST['bluebird_member_market_password']) : '';
        $remember = !empty($_POST['bluebird_member_market_remember']);

        if ($identity === '' || $password === '') {
            self::register_auth_rate_limit_attempt('login');
            self::redirect_to_auth_page('login', __('Enter both your email or username and your password.', 'blue-bird-media-member-market'), $redirect_to);
        }

        $login_name = $identity;
        if (is_email($identity)) {
            $user = get_user_by('email', $identity);
            $login_name = $user instanceof WP_User ? $user->user_login : $identity;
        }

        $signed_in_user = wp_signon(
            array(
                'user_login' => $login_name,
                'user_password' => $password,
                'remember' => $remember,
            ),
            is_ssl()
        );

        if (is_wp_error($signed_in_user)) {
            self::register_auth_rate_limit_attempt('login');
            self::add_audit_log('login_failed', 0, array('identity' => $identity, 'ip' => self::get_request_ip()));
            self::redirect_to_auth_page('login', __('We could not log you in with those credentials.', 'blue-bird-media-member-market'), $redirect_to);
        }

        self::clear_auth_rate_limit('login');
        self::add_audit_log('login_succeeded', (int) $signed_in_user->ID, array('ip' => self::get_request_ip()));

        wp_safe_redirect($redirect_to);
        exit;
    }

    public static function handle_lost_password_request() {
        $redirect_to = isset($_POST['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_POST['redirect_to']), self::get_account_page_url())
            : self::get_account_page_url();

        $validation = self::validate_auth_submission(
            'lost-password',
            'bluebird_member_market_lost_password_nonce',
            'bluebird_member_market_lost_password'
        );
        if (is_wp_error($validation)) {
            self::redirect_to_password_page($validation->get_error_message(), 'error', $redirect_to);
        }

        $identity = isset($_POST['bluebird_member_market_identity']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_identity'])) : '';
        if ($identity === '') {
            self::register_auth_rate_limit_attempt('lost-password');
            self::redirect_to_password_page(__('Enter the email address or username attached to your account.', 'blue-bird-media-member-market'), 'error', $redirect_to);
        }

        $captcha_result = self::verify_friendly_captcha();
        if (is_wp_error($captcha_result)) {
            self::register_auth_rate_limit_attempt('lost-password');
            self::redirect_to_password_page(__('Please complete the captcha check and try again.', 'blue-bird-media-member-market'), 'error', $redirect_to);
        }

        $result = retrieve_password($identity);
        if (!is_wp_error($result)) {
            self::clear_auth_rate_limit('lost-password');
            self::add_audit_log('password_reset_requested', 0, array('identity' => $identity, 'ip' => self::get_request_ip()));
        }

        self::redirect_to_password_page(
            __('If we found an account that matches, we just sent a password reset link.', 'blue-bird-media-member-market'),
            'success',
            $redirect_to
        );
    }

    public static function handle_registration_request() {
        $redirect_to = isset($_POST['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_POST['redirect_to']), self::get_account_page_url())
            : self::get_account_page_url();

        if (is_user_logged_in()) {
            wp_safe_redirect($redirect_to);
            exit;
        }

        $validation = self::validate_auth_submission(
            'register',
            'bluebird_member_market_register_nonce',
            'bluebird_member_market_register'
        );
        if (is_wp_error($validation)) {
            self::redirect_to_auth_page('register', $validation->get_error_message(), $redirect_to);
        }

        $name = isset($_POST['bluebird_member_market_name']) ? sanitize_text_field(wp_unslash($_POST['bluebird_member_market_name'])) : '';
        $email = isset($_POST['bluebird_member_market_email']) ? sanitize_email(wp_unslash($_POST['bluebird_member_market_email'])) : '';
        $password = isset($_POST['bluebird_member_market_password']) ? (string) wp_unslash($_POST['bluebird_member_market_password']) : '';
        $password_confirm = isset($_POST['bluebird_member_market_password_confirm']) ? (string) wp_unslash($_POST['bluebird_member_market_password_confirm']) : '';

        if ($name === '' || $email === '' || $password === '' || $password_confirm === '') {
            self::register_auth_rate_limit_attempt('register');
            self::redirect_to_auth_page('register', __('Complete every field before creating your account.', 'blue-bird-media-member-market'), $redirect_to);
        }

        if (!is_email($email)) {
            self::register_auth_rate_limit_attempt('register');
            self::redirect_to_auth_page('register', __('Enter a valid email address.', 'blue-bird-media-member-market'), $redirect_to);
        }

        if (email_exists($email)) {
            self::register_auth_rate_limit_attempt('register');
            self::add_audit_log('registration_duplicate_email', 0, array('email' => $email, 'ip' => self::get_request_ip()));
            self::redirect_to_auth_page('register', __('We could not create that account right now. If you already have an account, try logging in instead.', 'blue-bird-media-member-market'), $redirect_to);
        }

        if (strlen($password) < 10) {
            self::register_auth_rate_limit_attempt('register');
            self::redirect_to_auth_page('register', __('Use a password with at least 10 characters.', 'blue-bird-media-member-market'), $redirect_to);
        }

        if (!hash_equals($password, $password_confirm)) {
            self::register_auth_rate_limit_attempt('register');
            self::redirect_to_auth_page('register', __('Your password confirmation did not match.', 'blue-bird-media-member-market'), $redirect_to);
        }

        $user_login = self::generate_unique_username_from_email($email);
        $user_id = wp_insert_user(
            array(
                'user_login' => $user_login,
                'user_pass' => $password,
                'user_email' => $email,
                'display_name' => $name,
                'first_name' => $name,
                'role' => get_role('bluebird_member_market_member') ? 'bluebird_member_market_member' : 'subscriber',
            )
        );

        if (is_wp_error($user_id)) {
            self::register_auth_rate_limit_attempt('register');
            self::redirect_to_auth_page('register', __('We could not create that account right now. Please try again.', 'blue-bird-media-member-market'), $redirect_to);
        }

        if (function_exists('wp_new_user_notification')) {
            wp_new_user_notification((int) $user_id, null, 'both');
        }

        // Force the final stored password hash to match the submitted password,
        // then verify it through the same wp_signon() path used by the login form.
        wp_set_password($password, (int) $user_id);

        $user = get_user_by('id', (int) $user_id);
        if (!$user instanceof WP_User) {
            self::register_auth_rate_limit_attempt('register');
            self::redirect_to_auth_page('register', __('Your account was created, but we could not finish signing you in.', 'blue-bird-media-member-market'), $redirect_to);
        }

        self::clear_auth_rate_limit('register');
        self::add_audit_log('registration_succeeded', (int) $user_id, array('ip' => self::get_request_ip()));

        $signed_in_user = wp_signon(
            array(
                'user_login' => (string) $user->user_login,
                'user_password' => $password,
                'remember' => true,
            ),
            is_ssl()
        );

        if (is_wp_error($signed_in_user)) {
            self::add_audit_log(
                'registration_auto_login_failed',
                (int) $user_id,
                array(
                    'ip' => self::get_request_ip(),
                    'error_code' => $signed_in_user->get_error_code(),
                )
            );
            self::redirect_to_auth_page('login', __('Your account was created, but we could not finish signing you in. Try the login form again or reset your password once.', 'blue-bird-media-member-market'), $redirect_to);
        }

        $target = add_query_arg('bbmm_login_success', __('Account created successfully. You are now signed in.', 'blue-bird-media-member-market'), $redirect_to);
        wp_safe_redirect($target);
        exit;
    }

    public static function handle_reset_password_request() {
        $redirect_to = isset($_POST['redirect_to'])
            ? self::sanitize_redirect((string) wp_unslash($_POST['redirect_to']), self::get_account_page_url())
            : self::get_account_page_url();
        $reset_login = isset($_POST['bluebird_member_market_reset_login']) ? sanitize_text_field((string) wp_unslash($_POST['bluebird_member_market_reset_login'])) : '';
        $reset_key = isset($_POST['bluebird_member_market_reset_key']) ? sanitize_text_field((string) wp_unslash($_POST['bluebird_member_market_reset_key'])) : '';
        $password = isset($_POST['bluebird_member_market_password']) ? (string) wp_unslash($_POST['bluebird_member_market_password']) : '';
        $password_confirm = isset($_POST['bluebird_member_market_password_confirm']) ? (string) wp_unslash($_POST['bluebird_member_market_password_confirm']) : '';
        $extra_args = array(
            'login' => $reset_login,
            'key' => $reset_key,
        );

        $validation = self::validate_auth_submission(
            'reset-password',
            'bluebird_member_market_reset_password_nonce',
            'bluebird_member_market_reset_password'
        );
        if (is_wp_error($validation)) {
            self::redirect_to_password_page($validation->get_error_message(), 'error', $redirect_to, $extra_args);
        }

        if ($reset_login === '' || $reset_key === '') {
            self::register_auth_rate_limit_attempt('reset-password');
            self::redirect_to_password_page(__('That password reset link is missing something important. Request a new one below.', 'blue-bird-media-member-market'), 'error', $redirect_to);
        }

        if ($password === '' || $password_confirm === '') {
            self::register_auth_rate_limit_attempt('reset-password');
            self::redirect_to_password_page(__('Enter and confirm your new password.', 'blue-bird-media-member-market'), 'error', $redirect_to, $extra_args);
        }

        if (strlen($password) < 10) {
            self::register_auth_rate_limit_attempt('reset-password');
            self::redirect_to_password_page(__('Use a password with at least 10 characters.', 'blue-bird-media-member-market'), 'error', $redirect_to, $extra_args);
        }

        if (!hash_equals($password, $password_confirm)) {
            self::register_auth_rate_limit_attempt('reset-password');
            self::redirect_to_password_page(__('Your password confirmation did not match.', 'blue-bird-media-member-market'), 'error', $redirect_to, $extra_args);
        }

        $user = check_password_reset_key($reset_key, $reset_login);
        if (!$user instanceof WP_User) {
            self::register_auth_rate_limit_attempt('reset-password');
            self::redirect_to_password_page(__('That password reset link is invalid or has expired. Request a new one below.', 'blue-bird-media-member-market'), 'error', $redirect_to);
        }

        reset_password($user, $password);
        self::clear_auth_rate_limit('reset-password');
        self::add_audit_log('password_reset_completed', (int) $user->ID, array('ip' => self::get_request_ip()));

        $target = add_query_arg('bbmm_login_success', __('Password updated successfully. You can log in now.', 'blue-bird-media-member-market'), self::get_login_page_url($redirect_to));
        wp_safe_redirect($target);
        exit;
    }

    private static function validate_auth_submission($action, $nonce_field, $nonce_action) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return new WP_Error('invalid_method', __('That request could not be processed.', 'blue-bird-media-member-market'));
        }

        if (!isset($_POST[$nonce_field]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce_field])), $nonce_action)) {
            return new WP_Error('invalid_nonce', __('Your session expired. Please try again.', 'blue-bird-media-member-market'));
        }

        if (self::is_auth_rate_limited($action)) {
            return new WP_Error('rate_limited', __('Too many attempts from this connection. Please wait a few minutes and try again.', 'blue-bird-media-member-market'));
        }

        $honeypot = isset($_POST['bluebird_member_market_website']) ? trim((string) wp_unslash($_POST['bluebird_member_market_website'])) : '';
        if ($honeypot !== '') {
            self::register_auth_rate_limit_attempt($action);
            return new WP_Error('spam_detected', __('That request could not be completed.', 'blue-bird-media-member-market'));
        }

        $started_at = isset($_POST['bluebird_member_market_started_at']) ? (int) wp_unslash($_POST['bluebird_member_market_started_at']) : 0;
        if ($started_at <= 0 || (time() - $started_at) < 3) {
            self::register_auth_rate_limit_attempt($action);
            return new WP_Error('time_trap', __('Please wait a moment and try submitting again.', 'blue-bird-media-member-market'));
        }

        return true;
    }

    private static function is_auth_rate_limited($action) {
        $state = get_transient(self::get_auth_rate_limit_key($action));
        if (!is_array($state)) {
            return false;
        }

        $attempts = isset($state['attempts']) ? (int) $state['attempts'] : 0;
        $limit = $action === 'register' ? 3 : 5;

        return $attempts >= $limit;
    }

    private static function register_auth_rate_limit_attempt($action) {
        $key = self::get_auth_rate_limit_key($action);
        $state = get_transient($key);
        if (!is_array($state)) {
            $state = array('attempts' => 0);
        }

        $state['attempts'] = isset($state['attempts']) ? ((int) $state['attempts'] + 1) : 1;

        set_transient($key, $state, 15 * MINUTE_IN_SECONDS);
    }

    private static function clear_auth_rate_limit($action) {
        delete_transient(self::get_auth_rate_limit_key($action));
    }

    private static function get_auth_rate_limit_key($action) {
        return 'bbmm_auth_rate_limit_' . md5(sanitize_key((string) $action) . '|' . self::get_request_ip());
    }

    private static function get_request_ip() {
        $remote_addr = isset($_SERVER['REMOTE_ADDR']) ? trim((string) wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

        if ($remote_addr !== '' && filter_var($remote_addr, FILTER_VALIDATE_IP)) {
            $should_check_forwarded_headers = self::is_private_or_loopback_ip($remote_addr);

            if ($should_check_forwarded_headers) {
                $forwarded_ip = self::get_forwarded_request_ip();
                if ($forwarded_ip !== '') {
                    return $forwarded_ip;
                }
            }

            return $remote_addr;
        }

        return '0.0.0.0';
    }

    private static function get_forwarded_request_ip() {
        $server_keys = array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR');

        foreach ($server_keys as $server_key) {
            if (empty($_SERVER[$server_key])) {
                continue;
            }

            $value = (string) wp_unslash($_SERVER[$server_key]);
            $candidates = $server_key === 'HTTP_X_FORWARDED_FOR' ? explode(',', $value) : array($value);

            foreach ($candidates as $candidate) {
                $candidate = trim($candidate);
                if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP) && ! self::is_private_or_loopback_ip($candidate)) {
                    return $candidate;
                }
            }
        }

        return '';
    }

    private static function is_private_or_loopback_ip($ip_address) {
        $ip_address = trim((string) $ip_address);
        if ($ip_address === '' || ! filter_var($ip_address, FILTER_VALIDATE_IP)) {
            return false;
        }

        return ! (bool) filter_var(
            $ip_address,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    private static function generate_unique_username_from_email($email) {
        $email = (string) $email;
        $parts = explode('@', $email);
        $base = isset($parts[0]) ? sanitize_user(substr((string) $parts[0], 0, 40), true) : '';
        if ($base === '') {
            $base = 'member';
        }

        $candidate = $base;
        $suffix = 2;
        while (username_exists($candidate)) {
            $candidate = substr($base, 0, 34) . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    private static function redirect_to_auth_page($page, $message, $redirect_to = '', $extra_args = array()) {
        $page = $page === 'register' ? 'register' : 'login';
        $base_url = $page === 'register'
            ? self::get_register_page_url($redirect_to)
            : self::get_login_page_url($redirect_to);

        $query_args = is_array($extra_args) ? $extra_args : array();
        if ($message !== '') {
            $query_args[$page === 'register' ? 'bbmm_register_error' : 'bbmm_login_error'] = $message;
        }

        wp_safe_redirect(add_query_arg($query_args, $base_url));
        exit;
    }

    private static function redirect_to_password_page($message, $type = 'error', $redirect_to = '', $extra_args = array()) {
        $base_url = self::get_password_page_url($redirect_to, is_array($extra_args) ? $extra_args : array());
        $query_args = array();

        if ($message !== '') {
            $query_args[$type === 'success' ? 'bbmm_password_success' : 'bbmm_password_error'] = $message;
        }

        wp_safe_redirect(add_query_arg($query_args, $base_url));
        exit;
    }

    private static function render_auth_notice($message, $type = 'error') {
        $message = trim((string) $message);
        if ($message === '') {
            return '';
        }

        $class_name = $type === 'success'
            ? 'bluebird-member-market-auth-notice is-success'
            : 'bluebird-member-market-auth-notice is-error';

        return '<div class="' . esc_attr($class_name) . '"><p>' . esc_html($message) . '</p></div>';
    }

    private static function render_friendly_captcha_widget() {
        if (!self::is_friendly_captcha_enabled()) {
            return '';
        }

        $settings = self::get_friendly_captcha_settings();
        self::$friendly_captcha_requested = true;
        $region_attr = $settings['region'] === 'eu' ? ' data-api-endpoint="eu"' : '';

        return sprintf(
            '<div class="bluebird-captcha-shell"><div class="frc-captcha" data-sitekey="%1$s" data-start="auto"%2$s></div></div>',
            esc_attr($settings['sitekey']),
            $region_attr
        );
    }

    private static function verify_friendly_captcha() {
        if (!self::is_friendly_captcha_enabled()) {
            return true;
        }

        $response = isset($_POST['frc-captcha-response']) ? sanitize_text_field(wp_unslash($_POST['frc-captcha-response'])) : '';
        if ($response === '' || str_starts_with($response, '.')) {
            return new WP_Error('bluebird_captcha_missing', __('The captcha response was missing.', 'blue-bird-media-member-market'));
        }

        $settings = self::get_friendly_captcha_settings();
        $request = wp_remote_post(
            self::get_friendly_captcha_verify_url($settings['region']),
            array(
                'timeout' => 10,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'X-API-Key' => $settings['api_key'],
                ),
                'body' => wp_json_encode(
                    array(
                        'response' => $response,
                        'sitekey' => $settings['sitekey'],
                    )
                ),
            )
        );

        if (is_wp_error($request)) {
            return new WP_Error('bluebird_captcha_request_failed', $request->get_error_message());
        }

        if ((int) wp_remote_retrieve_response_code($request) !== 200) {
            return new WP_Error('bluebird_captcha_http_error', __('Captcha verification returned an unexpected response.', 'blue-bird-media-member-market'));
        }

        $body = json_decode((string) wp_remote_retrieve_body($request), true);
        if (empty($body['success'])) {
            $message = !empty($body['error']['message'])
                ? (string) $body['error']['message']
                : __('Captcha verification failed.', 'blue-bird-media-member-market');

            return new WP_Error('bluebird_captcha_failed', $message);
        }

        return true;
    }

    private static function is_friendly_captcha_enabled() {
        $settings = self::get_friendly_captcha_settings();

        return !empty($settings['enabled']) && $settings['sitekey'] !== '' && $settings['api_key'] !== '';
    }

    private static function get_friendly_captcha_settings() {
        return wp_parse_args(
            (array) get_option(self::FRIENDLY_CAPTCHA_SETTINGS_OPTION, array()),
            array(
                'enabled' => 0,
                'sitekey' => '',
                'api_key' => '',
                'region' => 'global',
            )
        );
    }

    private static function get_friendly_captcha_verify_url($region) {
        if ($region === 'eu') {
            return 'https://eu.frcapi.com/api/v2/captcha/siteverify';
        }

        return 'https://global.frcapi.com/api/v2/captcha/siteverify';
    }

    private static function create_stripe_billing_portal_url($user_id, $return_url) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return '';
        }

        $customer_id = (string) get_user_meta($user_id, self::USER_META_STRIPE_CUSTOMER_ID, true);
        $secret_key = self::get_payment_setting(self::OPTION_STRIPE_SECRET_KEY);
        if ($customer_id === '' || $secret_key === '') {
            return '';
        }

        $response = wp_remote_post(
            'https://api.stripe.com/v1/billing_portal/sessions',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $secret_key,
                ),
                'body' => array(
                    'customer' => $customer_id,
                    'return_url' => self::sanitize_redirect($return_url, self::get_plan_page_url()),
                ),
            )
        );
        if (is_wp_error($response)) {
            return '';
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($body) || empty($body['url'])) {
            return '';
        }

        return (string) $body['url'];
    }

    private static function grant_product_purchase_to_user($user_id, $product_id, $checkout_session = array()) {
        $user_id = (int) $user_id;
        $product_id = (int) $product_id;
        if ($user_id <= 0 || $product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            return;
        }

        $purchases = get_user_meta($user_id, self::USER_META_PURCHASED_PRODUCTS, true);
        if (!is_array($purchases)) {
            $purchases = array();
        }

        $purchases[$product_id] = array(
            'product_id' => $product_id,
            'purchased_at' => gmdate('Y-m-d H:i:s'),
            'session_id' => is_array($checkout_session) && !empty($checkout_session['id']) ? (string) $checkout_session['id'] : '',
            'payment_intent' => is_array($checkout_session) && !empty($checkout_session['payment_intent']) ? (string) $checkout_session['payment_intent'] : '',
        );

        update_user_meta($user_id, self::USER_META_PURCHASED_PRODUCTS, $purchases);
        self::add_audit_log(
            'product_purchase_recorded',
            $user_id,
            array(
                'product_id' => $product_id,
                'session_id' => isset($purchases[$product_id]['session_id']) ? $purchases[$product_id]['session_id'] : '',
            )
        );
    }

    public static function handle_guest_product_download() {
        $product_id = isset($_REQUEST['product']) ? (int) $_REQUEST['product'] : 0;
        wp_safe_redirect(self::get_login_page_url(self::get_product_download_url($product_id)));
        exit;
    }

    public static function handle_product_download() {
        if (!is_user_logged_in()) {
            self::handle_guest_product_download();
        }

        $product_id = isset($_REQUEST['product']) ? (int) $_REQUEST['product'] : 0;
        if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
            wp_die(esc_html__('Invalid product download.', 'blue-bird-media-member-market'));
        }

        $user_id = (int) get_current_user_id();
        if (!self::user_can_access_product($user_id, $product_id)) {
            wp_die(esc_html__('You do not have access to this product download.', 'blue-bird-media-member-market'));
        }

        $file_path = self::get_product_download_file_path($product_id);
        if ($file_path === '' || !file_exists($file_path) || !is_readable($file_path)) {
            wp_die(esc_html__('The product file could not be found.', 'blue-bird-media-member-market'));
        }

        $mime_type = function_exists('mime_content_type') ? (string) mime_content_type($file_path) : 'application/octet-stream';
        $filename = self::get_product_download_filename($product_id, $file_path);

        nocache_headers();
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime_type);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($file_path));
        header('X-Robots-Tag: noindex, nofollow', true);

        readfile($file_path);
        exit;
    }

    private static function get_product_download_file_path($product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0) {
            return '';
        }

        $private_relative_path = (string) get_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILE, true);
        if ($private_relative_path !== '') {
            $private_path = self::get_private_download_file_path_from_relative($private_relative_path);
            if ($private_path !== '' && file_exists($private_path) && is_readable($private_path)) {
                return $private_path;
            }
        }

        return '';
    }

    private static function get_product_download_filename($product_id, $file_path) {
        $stored_filename = trim((string) get_post_meta($product_id, self::PRODUCT_META_PRIVATE_FILENAME, true));
        if ($stored_filename !== '') {
            return $stored_filename;
        }

        return basename((string) $file_path);
    }

    private static function resolve_local_product_file_path($download_url) {
        $download_url = trim((string) $download_url);
        if ($download_url === '') {
            return '';
        }

        $uploads = wp_get_upload_dir();
        $baseurl = isset($uploads['baseurl']) ? (string) $uploads['baseurl'] : '';
        $basedir = isset($uploads['basedir']) ? (string) $uploads['basedir'] : '';

        if ($baseurl !== '' && $basedir !== '' && strpos($download_url, $baseurl) === 0) {
            $relative_path = ltrim(substr($download_url, strlen($baseurl)), '/');
            return trailingslashit($basedir) . $relative_path;
        }

        $site_url = home_url('/');
        if ($site_url !== '' && strpos($download_url, $site_url) === 0) {
            $parsed = wp_parse_url($download_url);
            if (!empty($parsed['path'])) {
                $abspath = untrailingslashit(ABSPATH);
                return $abspath . $parsed['path'];
            }
        }

        return '';
    }

    private static function clear_user_membership_cache($user_id) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return;
        }

        wp_cache_delete('membership_' . $user_id, 'bluebird_member_market');
    }

    private static function render_email_template($template, $tokens) {
        $template = (string) $template;
        if (!is_array($tokens)) {
            return $template;
        }

        foreach ($tokens as $key => $value) {
            $template = str_replace('{' . sanitize_key((string) $key) . '}', (string) $value, $template);
        }

        return $template;
    }

    private static function default_renewal_email_subject() {
        return __('Your membership renews soon', 'blue-bird-media-member-market');
    }

    private static function default_renewal_email_body() {
        return __("Hi {name},\n\nYour membership ({plan_name}) is set to renew/expire on {expires_at}.\nPlease verify your billing method so access continues without interruption.\n\nManage plans: {plan_url}", 'blue-bird-media-member-market');
    }

    private static function default_dunning_email_subject() {
        return __('Action required: payment issue on your membership', 'blue-bird-media-member-market');
    }

    private static function default_dunning_email_body() {
        return __("Hi {name},\n\nWe could not process your recent membership renewal payment. Your account is currently in grace period.\nPlease update payment details to avoid losing access.\n\nManage plans: {plan_url}", 'blue-bird-media-member-market');
    }

    private static function get_payment_setting($key, $default = '') {
        $value = get_option($key, $default);
        return is_string($value) ? $value : $default;
    }

    private static function sanitize_redirect($url, $default) {
        $candidate = esc_url_raw((string) $url);
        return wp_validate_redirect($candidate, $default);
    }

    private static function get_site_page_url($slug, $fallback = '') {
        $slug = trim((string) $slug, '/');
        $page = get_page_by_path($slug);
        if ($page instanceof WP_Post) {
            return get_permalink($page);
        }

        if ($fallback !== '') {
            return $fallback;
        }

        return home_url('/' . $slug . '/');
    }

    private static function get_plan_page_url() {
        $page = get_page_by_path('plan');
        if ($page instanceof WP_Post) {
            return get_permalink($page);
        }

        return home_url('/');
    }

    private static function get_product_page_url($product_id = 0) {
        $product_id = (int) $product_id;
        if ($product_id > 0) {
            $permalink = get_permalink($product_id);
            if ($permalink) {
                return $permalink;
            }
        }

        $archive_url = get_post_type_archive_link(self::PRODUCT_POST_TYPE);
        if ($archive_url) {
            return $archive_url;
        }

        $products_page = get_page_by_path('products');
        if ($products_page instanceof WP_Post) {
            $permalink = get_permalink($products_page);
            if ($permalink) {
                return $permalink;
            }
        }

        return home_url('/');
    }

    private static function get_account_page_url($fallback_product_id = 0) {
        $fallback_product_id = (int) $fallback_product_id;
        $fallback = $fallback_product_id > 0 ? self::get_product_page_url($fallback_product_id) : home_url('/');

        return self::get_site_page_url('account', $fallback);
    }

    private static function get_login_page_url($redirect_to = '') {
        $fallback = self::get_account_page_url();
        $url = self::get_site_page_url('login', $fallback);

        if ($redirect_to !== '') {
            $url = add_query_arg('redirect_to', self::sanitize_redirect($redirect_to, $fallback), $url);
        }

        return $url;
    }

    private static function get_register_page_url($redirect_to = '') {
        $fallback = self::get_account_page_url();
        $url = self::get_site_page_url('register', $fallback);

        if ($redirect_to !== '') {
            $url = add_query_arg('redirect_to', self::sanitize_redirect($redirect_to, $fallback), $url);
        }

        return $url;
    }

    private static function get_password_page_url($redirect_to = '', $extra_args = array()) {
        $fallback = self::get_account_page_url();
        $url = self::get_site_page_url('forgot-password', self::get_login_page_url($redirect_to));
        $query_args = is_array($extra_args) ? $extra_args : array();

        if ($redirect_to !== '') {
            $query_args['redirect_to'] = self::sanitize_redirect($redirect_to, $fallback);
        }

        if (!empty($query_args)) {
            $url = add_query_arg($query_args, $url);
        }

        return $url;
    }

    public static function get_product_download_url($product_id) {
        $product_id = (int) $product_id;
        if ($product_id <= 0) {
            return '';
        }

        return add_query_arg(
            array(
                'action' => 'bluebird_member_market_download_product',
                'product' => $product_id,
            ),
            admin_url('admin-post.php')
        );
    }

    private static function get_user_purchase_records($user_id) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return array();
        }

        $purchases = get_user_meta($user_id, self::USER_META_PURCHASED_PRODUCTS, true);
        if (!is_array($purchases) || empty($purchases)) {
            return array();
        }

        $records = array();
        foreach ($purchases as $product_id => $purchase) {
            $product_id = (int) $product_id;
            if ($product_id <= 0 || get_post_type($product_id) !== self::PRODUCT_POST_TYPE) {
                continue;
            }

            $product = get_post($product_id);
            if (!$product instanceof WP_Post || $product->post_status !== 'publish') {
                continue;
            }

            $purchased_at = is_array($purchase) && !empty($purchase['purchased_at']) ? (string) $purchase['purchased_at'] : '';
            $records[] = array(
                'product_id' => $product_id,
                'title' => (string) get_the_title($product_id),
                'permalink' => (string) get_permalink($product_id),
                'price_label' => self::format_product_price_badge_label((string) get_post_meta($product_id, self::PRODUCT_META_PRICE_LABEL, true)),
                'purchased_at' => $purchased_at,
                'purchased_at_label' => $purchased_at !== ''
                    ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($purchased_at . ' UTC'))
                    : __('Saved to your account', 'blue-bird-media-member-market'),
                'download_url' => self::user_can_access_product($user_id, $product_id) ? self::get_product_download_url($product_id) : '',
            );
        }

        usort(
            $records,
            function ($left, $right) {
                $left_ts = !empty($left['purchased_at']) ? strtotime((string) $left['purchased_at'] . ' UTC') : 0;
                $right_ts = !empty($right['purchased_at']) ? strtotime((string) $right['purchased_at'] . ' UTC') : 0;

                if ($left_ts === $right_ts) {
                    return 0;
                }

                return ($left_ts > $right_ts) ? -1 : 1;
            }
        );

        return $records;
    }

    private static function get_courses_page_url() {
        $page = get_page_by_path('courses');
        if ($page instanceof WP_Post) {
            return get_permalink($page);
        }

        return home_url('/');
    }

    private static function get_current_url() {
        $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        if ($request_uri === '') {
            return home_url('/');
        }

        return home_url($request_uri);
    }

    private static function normalize_datetime_to_gmt($datetime_local) {
        if ($datetime_local === '') {
            return '';
        }

        $timezone = wp_timezone();
        $date = date_create($datetime_local, $timezone);
        if (!$date) {
            return '';
        }

        $date->setTimezone(new DateTimeZone('UTC'));
        return $date->format('Y-m-d H:i:s');
    }

    private static function format_datetime_local_value($gmt_datetime) {
        if ($gmt_datetime === '') {
            return '';
        }

        $timestamp = strtotime($gmt_datetime . ' UTC');
        if (!$timestamp) {
            return '';
        }

        return wp_date('Y-m-d\\TH:i', $timestamp, wp_timezone());
    }
}

Blue_Bird_Media_Member_Market::init();
register_activation_hook(__FILE__, array('Blue_Bird_Media_Member_Market', 'activate'));
register_deactivation_hook(__FILE__, array('Blue_Bird_Media_Member_Market', 'deactivate'));

if (!function_exists('bluebird_member_market_get_user_membership')) {
    function bluebird_member_market_get_user_membership($user_id) {
        return Blue_Bird_Media_Member_Market::get_user_membership($user_id);
    }
}

if (!function_exists('bluebird_member_market_user_has_active_membership')) {
    function bluebird_member_market_user_has_active_membership($user_id) {
        return Blue_Bird_Media_Member_Market::user_has_active_membership($user_id);
    }
}

if (!function_exists('bluebird_member_market_content_requires_membership')) {
    function bluebird_member_market_content_requires_membership($post_id) {
        return Blue_Bird_Media_Member_Market::content_requires_membership($post_id);
    }
}

if (!function_exists('bluebird_member_market_can_user_access_content')) {
    function bluebird_member_market_can_user_access_content($user_id, $post_id) {
        return Blue_Bird_Media_Member_Market::can_user_access_content($user_id, $post_id);
    }
}

if (!function_exists('bluebird_member_market_get_membership_plan_type_label')) {
    function bluebird_member_market_get_membership_plan_type_label($plan_id) {
        return Blue_Bird_Media_Member_Market::get_plan_type_label($plan_id);
    }
}

if (!function_exists('bluebird_member_market_cancel_user_membership')) {
    function bluebird_member_market_cancel_user_membership($user_id) {
        return Blue_Bird_Media_Member_Market::cancel_user_membership($user_id);
    }
}

if (!function_exists('bluebird_member_market_get_plan_checkout_url')) {
    function bluebird_member_market_get_plan_checkout_url($plan_id, $provider, $redirect_to = '') {
        return Blue_Bird_Media_Member_Market::get_plan_checkout_url($plan_id, $provider, $redirect_to);
    }
}

if (!function_exists('bluebird_member_market_render_plan_action')) {
    function bluebird_member_market_render_plan_action($args = array()) {
        $defaults = array(
            'plan_id' => 0,
            'plan_slug' => '',
            'label' => '',
            'fallback_label' => '',
            'fallback_url' => '',
            'class_name' => 'cta-secondary',
            'redirect_to' => '',
        );

        return Blue_Bird_Media_Member_Market::plan_action_shortcode(wp_parse_args($args, $defaults));
    }
}

if (!function_exists('bluebird_member_market_get_plan_gateway_status')) {
    function bluebird_member_market_get_plan_gateway_status($plan_id) {
        return Blue_Bird_Media_Member_Market::get_plan_gateway_status($plan_id);
    }
}

if (!function_exists('bluebird_member_market_get_product_checkout_url')) {
    function bluebird_member_market_get_product_checkout_url($product_id, $provider, $redirect_to = '') {
        return Blue_Bird_Media_Member_Market::get_product_checkout_url($product_id, $provider, $redirect_to);
    }
}

if (!function_exists('bluebird_member_market_get_product_gateway_status')) {
    function bluebird_member_market_get_product_gateway_status($product_id) {
        return Blue_Bird_Media_Member_Market::get_product_gateway_status($product_id);
    }
}

if (!function_exists('bluebird_member_market_user_has_purchased_product')) {
    function bluebird_member_market_user_has_purchased_product($user_id, $product_id) {
        return Blue_Bird_Media_Member_Market::user_has_purchased_product($user_id, $product_id);
    }
}

if (!function_exists('bluebird_member_market_user_can_access_product')) {
    function bluebird_member_market_user_can_access_product($user_id, $product_id) {
        return Blue_Bird_Media_Member_Market::user_can_access_product($user_id, $product_id);
    }
}

if (!function_exists('bluebird_member_market_get_product_download_url')) {
    function bluebird_member_market_get_product_download_url($product_id) {
        return Blue_Bird_Media_Member_Market::get_product_download_url($product_id);
    }
}

if (!function_exists('bluebird_member_market_get_billing_portal_url')) {
    function bluebird_member_market_get_billing_portal_url($user_id, $return_url = '') {
        return Blue_Bird_Media_Member_Market::get_billing_portal_url_for_user($user_id, $return_url);
    }
}

if (!function_exists('bluebird_member_market_render_account')) {
    function bluebird_member_market_render_account($args = array()) {
        $defaults = array(
            'show_membership' => 'yes',
            'show_purchases' => 'yes',
        );

        return Blue_Bird_Media_Member_Market::account_shortcode(wp_parse_args($args, $defaults));
    }
}
