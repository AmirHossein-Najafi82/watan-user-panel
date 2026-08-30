<?php
/**
 * Plugin Name: Watan User Panel
 * Plugin URI: https://najaficode.ir
 * Update URI: https://najaficode.ir/watan-user-panel
 * Description: A Persian RTL user dashboard with subscriptions, movie requests, support, notifications, personalization, and referral income tools.
 * Version: 2.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Amir Hossein Najafi
 * Author URI: https://najaficode.ir
 * Text Domain: watan-user-panel
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Watan_User_Panel {
    const VERSION = '2.0.1';
    const OPTION_SETTINGS = 'wup_settings';
    const OPTION_PAGES = 'wup_pages';
    const DB_VERSION_OPTION = 'wup_db_version';
    const NONCE = 'wup_nonce';
    const REF_COOKIE = 'wup_movie_ref';
    const ACTIVE_SUBSCRIBER_ROLE = 'watan_active_subscriber';

    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'frontend_assets'));
        add_filter('script_loader_tag', array($this, 'admin_script_integrity'), 10, 3);
        add_action('wp_head', array($this, 'panel_viewport_meta'), 1);
        add_action('admin_enqueue_scripts', array($this, 'admin_assets'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('admin_init', array($this, 'maybe_run_upgrades'));
        add_action('wup_hourly_subscription_role_sync', array($this, 'cron_sync_subscription_roles'));
        add_action('user_register', array($this, 'on_user_register'), 10, 1);
        add_action('template_redirect', array($this, 'capture_movie_ref'));
        add_filter('get_avatar_url', array($this, 'custom_avatar_url'), 10, 3);
        add_action('wp_footer', array($this, 'maybe_ref_register_modal'));
        add_action('admin_init', array($this, 'restrict_wp_admin_for_non_managers'), 1);
        add_filter('manage_users_columns', array($this, 'admin_user_phone_column'));
        add_filter('manage_users_custom_column', array($this, 'admin_user_phone_column_value'), 10, 3);
        add_filter('show_admin_bar', array($this, 'maybe_hide_admin_bar'));
        add_filter('body_class', array($this, 'fullpage_body_class'));
        add_action('template_redirect', array($this, 'nocache_plugin_pages'), 0);
        add_action('transition_comment_status', array($this, 'on_comment_status_transition'), 10, 3);
        add_action('comment_post', array($this, 'on_comment_post'), 10, 3);

        add_shortcode('watan_auth', array($this, 'shortcode_auth'));
        add_shortcode('watan_user_panel', array($this, 'shortcode_panel'));
        add_shortcode('watan_favorite_button', array($this, 'shortcode_favorite_button'));
        add_shortcode('watan_subscription_plans', array($this, 'shortcode_subscription_plans'));

        add_action('wp_ajax_wup_toggle_favorite', array($this, 'ajax_toggle_favorite'));
        add_action('wp_ajax_wup_upload_avatar', array($this, 'ajax_upload_avatar'));
        add_action('wp_ajax_wup_upload_panel_background', array($this, 'ajax_upload_panel_background'));
        add_action('wp_ajax_wup_remove_panel_background', array($this, 'ajax_remove_panel_background'));
        add_action('wp_ajax_wup_save_personalization_ajax', array($this, 'ajax_save_personalization'));
        add_action('wp_ajax_wup_get_personalization', array($this, 'ajax_get_personalization'));
        add_action('wp_ajax_wup_mark_complete', array($this, 'ajax_mark_complete'));
        add_action('wp_ajax_wup_track_download', array($this, 'ajax_track_download'));
        add_action('wp_ajax_wup_search_movies', array($this, 'ajax_search_movies'));

        add_action('admin_post_nopriv_wup_login', array($this, 'handle_login'));
        add_action('admin_post_nopriv_wup_register', array($this, 'handle_register'));
        add_action('admin_post_wup_logout', array($this, 'handle_logout'));
        add_action('admin_post_wup_notification_open', array($this, 'handle_notification_open'));
        add_action('admin_post_wup_submit_request', array($this, 'handle_submit_request'));
        add_action('admin_post_wup_edit_request', array($this, 'handle_edit_request'));
        add_action('admin_post_wup_update_profile', array($this, 'handle_update_profile'));
        add_action('admin_post_wup_ticket_create', array($this, 'handle_ticket_create'));
        add_action('admin_post_wup_ticket_reply', array($this, 'handle_ticket_reply'));
        add_action('admin_post_wup_apply_referral', array($this, 'handle_apply_referral'));
        add_action('admin_post_wup_buy_plan', array($this, 'handle_buy_plan'));
        add_action('admin_post_wup_buy_custom_plan', array($this, 'handle_buy_custom_plan'));
        add_action('admin_post_wup_generate_income_link', array($this, 'handle_generate_income_link'));
        add_action('admin_post_wup_cashout', array($this, 'handle_cashout'));
        add_action('admin_post_wup_save_personalization', array($this, 'handle_save_personalization'));
        add_action('admin_post_wup_zibal_callback', array($this, 'handle_zibal_callback'));
        add_action('admin_post_nopriv_wup_zibal_callback', array($this, 'handle_zibal_callback'));
        add_action('admin_post_wup_zarinpal_callback', array($this, 'handle_zarinpal_callback'));
        add_action('admin_post_nopriv_wup_zarinpal_callback', array($this, 'handle_zarinpal_callback'));

        add_action('admin_post_wup_admin_save_settings', array($this, 'admin_save_settings'));
        add_action('admin_post_wup_admin_send_announcement', array($this, 'admin_send_announcement'));
        add_action('admin_post_wup_admin_update_announcement', array($this, 'admin_update_announcement'));
        add_action('admin_post_wup_admin_delete_announcement', array($this, 'admin_delete_announcement'));
        add_action('admin_post_wup_admin_save_plan', array($this, 'admin_save_plan'));
        add_action('admin_post_wup_admin_delete_plan', array($this, 'admin_delete_plan'));
        add_action('admin_post_wup_admin_grant_subscription', array($this, 'admin_grant_subscription'));
        add_action('admin_post_wup_admin_freeze_subscription', array($this, 'admin_freeze_subscription'));
        add_action('admin_post_wup_admin_unfreeze_subscription', array($this, 'admin_unfreeze_subscription'));
        add_action('admin_post_wup_admin_cancel_subscription', array($this, 'admin_cancel_subscription'));
        add_action('admin_post_wup_admin_edit_subscription', array($this, 'admin_edit_subscription'));
        add_action('admin_post_wup_admin_update_request', array($this, 'admin_update_request'));
        add_action('admin_post_wup_admin_reply_ticket', array($this, 'admin_reply_ticket'));
        add_action('admin_post_wup_admin_ticket_status', array($this, 'admin_ticket_status'));
        add_action('admin_post_wup_admin_income_event', array($this, 'admin_income_event'));

    }

    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $tables = array();

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_requests (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            director VARCHAR(190) NULL,
            release_year INT UNSIGNED NULL,
            status VARCHAR(40) NOT NULL DEFAULT 'pending',
            post_id BIGINT UNSIGNED NULL,
            movie_link TEXT NULL,
            admin_note TEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY status (status),
            KEY updated_at (updated_at)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_favorites (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            post_id BIGINT UNSIGNED NOT NULL,
            fav_type VARCHAR(30) NOT NULL DEFAULT 'movie',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY user_post_type (user_id, post_id, fav_type),
            KEY post_id (post_id),
            KEY fav_type (fav_type)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_tickets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            subject VARCHAR(255) NOT NULL,
            department VARCHAR(60) NOT NULL DEFAULT 'general',
            status VARCHAR(30) NOT NULL DEFAULT 'open',
            priority VARCHAR(30) NOT NULL DEFAULT 'normal',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY status (status)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_ticket_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            is_admin TINYINT(1) NOT NULL DEFAULT 0,
            message LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY ticket_id (ticket_id),
            KEY user_id (user_id)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_notifications (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            type VARCHAR(50) NOT NULL DEFAULT 'general',
            title VARCHAR(255) NOT NULL,
            message TEXT NULL,
            url TEXT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY is_read (is_read),
            KEY type (type),
            KEY created_at (created_at)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_plans (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(180) NOT NULL,
            price_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
            months INT UNSIGNED NOT NULL DEFAULT 1,
            movie_request_quota INT UNSIGNED NOT NULL DEFAULT 0,
            referral_code_quota INT UNSIGNED NOT NULL DEFAULT 0,
            discount_percent INT UNSIGNED NOT NULL DEFAULT 0,
            volume_gb DECIMAL(10,2) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY is_active (is_active)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_payments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            plan_id BIGINT UNSIGNED NOT NULL,
            amount_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
            amount_rial BIGINT UNSIGNED NOT NULL DEFAULT 0,
            gateway VARCHAR(20) NOT NULL DEFAULT 'zibal',
            status VARCHAR(30) NOT NULL DEFAULT 'pending',
            track_id VARCHAR(90) NULL,
            zibal_result VARCHAR(50) NULL,
            meta LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            paid_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY plan_id (plan_id),
            KEY track_id (track_id),
            KEY status (status),
            KEY gateway (gateway)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_subscriptions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            plan_id BIGINT UNSIGNED NULL,
            source VARCHAR(40) NOT NULL DEFAULT 'manual',
            payment_id BIGINT UNSIGNED NULL,
            start_at DATETIME NOT NULL,
            end_at DATETIME NOT NULL,
            volume_gb DECIMAL(10,2) NOT NULL DEFAULT 0,
            used_mb BIGINT UNSIGNED NOT NULL DEFAULT 0,
            movie_request_quota INT UNSIGNED NOT NULL DEFAULT 0,
            movie_request_used INT UNSIGNED NOT NULL DEFAULT 0,
            referral_code_quota INT UNSIGNED NOT NULL DEFAULT 0,
            referral_code_used INT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            frozen_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY payment_id (payment_id),
            KEY user_id (user_id),
            KEY status (status),
            KEY end_at (end_at)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_referrals (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            referrer_id BIGINT UNSIGNED NOT NULL,
            referred_id BIGINT UNSIGNED NOT NULL,
            referral_code VARCHAR(80) NOT NULL,
            reward_days INT UNSIGNED NOT NULL DEFAULT 0,
            reward_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'registered',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY referred_once (referred_id),
            KEY referrer_id (referrer_id),
            KEY referral_code (referral_code)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_income_links (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            post_id BIGINT UNSIGNED NOT NULL,
            code VARCHAR(90) NOT NULL,
            clicks BIGINT UNSIGNED NOT NULL DEFAULT 0,
            registered_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
            completed_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
            earning_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY code (code),
            UNIQUE KEY user_post (user_id, post_id),
            KEY user_id (user_id),
            KEY post_id (post_id)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_income_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            link_id BIGINT UNSIGNED NULL,
            referrer_id BIGINT UNSIGNED NOT NULL,
            viewer_id BIGINT UNSIGNED NULL,
            post_id BIGINT UNSIGNED NULL,
            event_type VARCHAR(40) NOT NULL,
            amount_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'approved',
            meta LONGTEXT NULL,
            ip_hash VARCHAR(80) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY referrer_id (referrer_id),
            KEY viewer_id (viewer_id),
            KEY event_type (event_type),
            KEY link_id (link_id),
            UNIQUE KEY unique_link_view_event (link_id, viewer_id, event_type)
        ) $charset;";

        $tables[] = "CREATE TABLE {$wpdb->prefix}wup_user_income (
            user_id BIGINT UNSIGNED NOT NULL,
            balance_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
            points BIGINT UNSIGNED NOT NULL DEFAULT 0,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (user_id)
        ) $charset;";

        foreach ($tables as $sql) {
            dbDelta($sql);
        }

        $defaults = self::default_settings();
        $saved = get_option(self::OPTION_SETTINGS, array());
        update_option(self::OPTION_SETTINGS, wp_parse_args($saved, $defaults));

        self::ensure_roles();
        self::schedule_subscription_cron();
        self::ensure_required_pages();
        update_option(self::DB_VERSION_OPTION, self::VERSION);
        flush_rewrite_rules(false);

        $has_plan = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}wup_plans");
        if ($has_plan === 0) {
            $now = current_time('mysql');
            $wpdb->insert($wpdb->prefix . 'wup_plans', array(
                'title' => 'اشتراک یک ماهه',
                'price_toman' => 99000,
                'months' => 1,
                'movie_request_quota' => 0,
                'referral_code_quota' => 0,
                'discount_percent' => 0,
                'volume_gb' => 0,
                'is_active' => 1,
                'sort_order' => 1,
                'created_at' => $now,
            ));
            $wpdb->insert($wpdb->prefix . 'wup_plans', array(
                'title' => 'اشتراک سه ماهه',
                'price_toman' => 249000,
                'months' => 3,
                'movie_request_quota' => 0,
                'referral_code_quota' => 0,
                'discount_percent' => 10,
                'volume_gb' => 0,
                'is_active' => 1,
                'sort_order' => 2,
                'created_at' => $now,
            ));
        }

        $users = get_users(array('fields' => 'ID', 'number' => 500));
        foreach ($users as $uid) {
            self::ensure_referral_code($uid);
        }
    }

    private static function default_pages() {
        return array(
            'panel' => array(
                'title' => 'پنل کاربری وطن',
                'slug' => 'panel',
                'content' => '[watan_user_panel]',
                'template' => 'default',
            ),
            'auth' => array(
                'title' => 'ورود و ثبت نام وطن',
                'slug' => 'watan-login',
                'content' => '[watan_auth]',
                'template' => 'elementor_canvas',
            ),
            'subscription' => array(
                'title' => 'خرید اشتراک وطن',
                'slug' => 'watan-subscription',
                'content' => '[watan_subscription_plans]',
                'template' => 'elementor_canvas',
            ),
        );
    }

    public static function ensure_required_pages() {
        if (!function_exists('wp_insert_post')) {
            require_once ABSPATH . 'wp-admin/includes/post.php';
        }

        $pages = get_option(self::OPTION_PAGES, array());
        if (!is_array($pages)) {
            $pages = array();
        }

        foreach (self::default_pages() as $key => $spec) {
            $page_id = !empty($pages[$key]) ? absint($pages[$key]) : 0;
            $page = $page_id ? get_post($page_id) : null;
            $created_page = false;

            if (!$page || $page->post_type !== 'page' || $page->post_status === 'trash') {
                $existing = get_page_by_path($spec['slug'], OBJECT, 'page');
                if ($existing && $existing->post_status !== 'trash') {
                    $page_id = (int) $existing->ID;
                    $page = $existing;
                } else {
                    $page_id = wp_insert_post(array(
                        'post_title' => $spec['title'],
                        'post_name' => $spec['slug'],
                        'post_content' => $spec['content'],
                        'post_status' => 'publish',
                        'post_type' => 'page',
                        'post_author' => get_current_user_id() ?: 1,
                        'comment_status' => 'closed',
                        'ping_status' => 'closed',
                    ), true);

                    if (is_wp_error($page_id)) {
                        continue;
                    }

                    $created_page = true;
                    update_post_meta($page_id, '_wup_auto_created_page', $key);
                    $page = get_post($page_id);
                }
            }

            if ($page && $page_id) {
                $content = (string) $page->post_content;
                if (!$content) {
                    wp_update_post(array(
                        'ID' => $page_id,
                        'post_content' => $spec['content'],
                    ));
                }

                if ($created_page) {
                    update_post_meta($page_id, '_wup_full_page', 'yes');
                    if (!empty($spec['template'])) {
                        update_post_meta($page_id, '_wp_page_template', sanitize_text_field($spec['template']));
                    }
                }

                $pages[$key] = $page_id;
            }
        }

        update_option(self::OPTION_PAGES, $pages);
        return $pages;
    }

    public function maybe_run_upgrades() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $stored_version = get_option(self::DB_VERSION_OPTION, '');
        $pages = get_option(self::OPTION_PAGES, array());

        if ($stored_version !== self::VERSION || empty($pages) || !is_array($pages)) {
            $this->maybe_upgrade_database();
            self::ensure_roles();
            self::schedule_subscription_cron();
            self::ensure_required_pages();
            update_option(self::DB_VERSION_OPTION, self::VERSION);
        }
    }


    private function maybe_upgrade_database() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Re-run the full schema sync (idempotent via dbDelta) so any column/table
        // added in a newer plugin version reaches sites that were updated by simply
        // replacing the files, without deactivating/reactivating the plugin.
        self::activate();

        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$wpdb->prefix}wup_notifications (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            type VARCHAR(50) NOT NULL DEFAULT 'general',
            title VARCHAR(255) NOT NULL,
            message TEXT NULL,
            url TEXT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY is_read (is_read),
            KEY type (type),
            KEY created_at (created_at)
        ) $charset;");

        $tickets = $this->table('tickets');
        $columns = $wpdb->get_col("SHOW COLUMNS FROM {$tickets}", 0);

        if (is_array($columns) && !in_array('department', $columns, true)) {
            $wpdb->query("ALTER TABLE {$tickets} ADD department VARCHAR(60) NOT NULL DEFAULT 'general' AFTER subject");
        }

        $indexes = $wpdb->get_col("SHOW INDEX FROM {$tickets}", 2);
        $indexes = is_array($indexes) ? $indexes : array();

        if (!in_array('priority', $indexes, true)) {
            $wpdb->query("ALTER TABLE {$tickets} ADD INDEX priority (priority)");
        }
        if (!in_array('department', $indexes, true)) {
            $wpdb->query("ALTER TABLE {$tickets} ADD INDEX department (department)");
        }
        if (!in_array('updated_at', $indexes, true)) {
            $wpdb->query("ALTER TABLE {$tickets} ADD INDEX updated_at (updated_at)");
        }

        $income_events = $this->table('income_events');
        $income_columns = $wpdb->get_col("SHOW COLUMNS FROM {$income_events}", 0);
        if (is_array($income_columns) && !in_array('meta', $income_columns, true)) {
            $wpdb->query("ALTER TABLE {$income_events} ADD meta LONGTEXT NULL AFTER status");
        }


        $plans = $this->table('plans');
        $plan_columns = $wpdb->get_col("SHOW COLUMNS FROM {$plans}", 0);
        if (is_array($plan_columns)) {
            if (!in_array('movie_request_quota', $plan_columns, true)) {
                $wpdb->query("ALTER TABLE {$plans} ADD movie_request_quota INT UNSIGNED NOT NULL DEFAULT 0 AFTER months");
            }
            if (!in_array('referral_code_quota', $plan_columns, true)) {
                $wpdb->query("ALTER TABLE {$plans} ADD referral_code_quota INT UNSIGNED NOT NULL DEFAULT 0 AFTER movie_request_quota");
            }
        }

        $subscriptions = $this->table('subscriptions');
        $sub_columns = $wpdb->get_col("SHOW COLUMNS FROM {$subscriptions}", 0);
        if (is_array($sub_columns)) {
            if (!in_array('movie_request_quota', $sub_columns, true)) {
                $wpdb->query("ALTER TABLE {$subscriptions} ADD movie_request_quota INT UNSIGNED NOT NULL DEFAULT 0 AFTER used_mb");
            }
            if (!in_array('movie_request_used', $sub_columns, true)) {
                $wpdb->query("ALTER TABLE {$subscriptions} ADD movie_request_used INT UNSIGNED NOT NULL DEFAULT 0 AFTER movie_request_quota");
            }
            if (!in_array('referral_code_quota', $sub_columns, true)) {
                $wpdb->query("ALTER TABLE {$subscriptions} ADD referral_code_quota INT UNSIGNED NOT NULL DEFAULT 0 AFTER movie_request_used");
            }
            if (!in_array('referral_code_used', $sub_columns, true)) {
                $wpdb->query("ALTER TABLE {$subscriptions} ADD referral_code_used INT UNSIGNED NOT NULL DEFAULT 0 AFTER referral_code_quota");
            }
        }

        $requests = $this->table('requests');
        $request_columns = $wpdb->get_col("SHOW COLUMNS FROM {$requests}", 0);
        if (is_array($request_columns)) {
            if (!in_array('director', $request_columns, true)) {
                $wpdb->query("ALTER TABLE {$requests} ADD director VARCHAR(190) NULL AFTER description");
            }
            if (!in_array('release_year', $request_columns, true)) {
                $wpdb->query("ALTER TABLE {$requests} ADD release_year INT UNSIGNED NULL AFTER director");
            }
        }
    }

    private function is_manager_user($user_id = 0) {
        $user_id = $user_id ? absint($user_id) : get_current_user_id();
        if (!$user_id) {
            return false;
        }

        return user_can($user_id, 'manage_options') || user_can($user_id, 'edit_others_posts') || user_can($user_id, 'manage_woocommerce');
    }

    public function restrict_wp_admin_for_non_managers() {
        if (!is_user_logged_in() || $this->is_manager_user()) {
            return;
        }

        if ((defined('DOING_AJAX') && DOING_AJAX) || (defined('DOING_CRON') && DOING_CRON)) {
            return;
        }

        global $pagenow;
        $allowed_admin_pages = array('admin-post.php', 'admin-ajax.php', 'async-upload.php');
        if (in_array((string) $pagenow, $allowed_admin_pages, true)) {
            return;
        }

        $pages = get_option(self::OPTION_PAGES, array());
        $panel_id = is_array($pages) && !empty($pages['panel']) ? absint($pages['panel']) : 0;
        $redirect = $panel_id ? get_permalink($panel_id) : home_url('/');
        wp_safe_redirect($redirect ? $redirect : home_url('/'));
        exit;
    }

    public function maybe_hide_admin_bar($show) {
        if (is_user_logged_in() && !$this->is_manager_user()) {
            return false;
        }
        return $show;
    }

    public function fullpage_body_class($classes) {
        if (!is_page()) {
            return $classes;
        }

        $pages = get_option(self::OPTION_PAGES, array());
        if (!is_array($pages) || empty($pages)) {
            return $classes;
        }

        $current_id = get_queried_object_id();
        $plugin_pages = array_filter(array_map('absint', $pages));

        if ($current_id && in_array((int) $current_id, $plugin_pages, true)) {
            $page_key = false;
            foreach ($pages as $key => $page_id) {
                if ((int) $page_id === (int) $current_id) {
                    $page_key = sanitize_key((string) $key);
                    break;
                }
            }
            $classes[] = 'wup-fullpage';
            if ($page_key !== false && $page_key !== '') {
                $classes[] = 'wup-fullpage-' . $page_key;
                if ($page_key === 'panel') {
                    $classes[] = 'wup-fullpage-panel';
                }
                if ($page_key === 'auth') {
                    $classes[] = 'wup-fullpage-auth';
                    $classes[] = 'wup-auth-page';
                }
            }
        }

        return $classes;
    }

    public function nocache_plugin_pages() {
        if (!is_page()) {
            return;
        }
        $pages = get_option(self::OPTION_PAGES, array());
        if (!is_array($pages) || empty($pages)) {
            return;
        }
        $current_id = get_queried_object_id();
        $plugin_pages = array_filter(array_map('absint', $pages));
        if ($current_id && in_array((int) $current_id, $plugin_pages, true)) {
            nocache_headers();
        }
    }

    public static function ensure_roles() {
        $base = get_role('subscriber');
        $caps = $base ? $base->capabilities : array('read' => true);

        if (!get_role(self::ACTIVE_SUBSCRIBER_ROLE)) {
            add_role(self::ACTIVE_SUBSCRIBER_ROLE, 'مشترک فعال وطن', $caps);
        }
    }

    public static function schedule_subscription_cron() {
        if (!wp_next_scheduled('wup_hourly_subscription_role_sync')) {
            wp_schedule_event(time() + 300, 'hourly', 'wup_hourly_subscription_role_sync');
        }
    }

    public static function deactivate() {
        wp_clear_scheduled_hook('wup_hourly_subscription_role_sync');
    }

    private static function default_settings() {
        return array(
            'active_gateway' => 'zibal',
            'zibal_merchant' => '',
            'zibal_sandbox' => 'yes',
            'zarinpal_merchant' => '',
            'zarinpal_sandbox' => 'no',
            'free_referral_days' => 3,
            'free_referral_plan_id' => 0,
            'referrer_signup_reward' => 0,
            'income_complete_reward' => 1000,
            'income_cookie_days' => 30,
            'auto_favorite_button' => 'no',
            'require_login_to_watch' => 'yes',
            'custom_month_price_toman' => 69000,
            'custom_movie_request_price_toman' => 15000,
            'custom_referral_code_price_toman' => 10000,
            'custom_max_months' => 12,
            'custom_max_movie_requests' => 50,
            'custom_max_referral_codes' => 50,
            'panel_bg' => '#11131b',
            'panel_accent' => '#CB8435',
            'panel_text' => '#ffffff',
        );
    }

    public function init() {
        if (is_user_logged_in()) {
            self::ensure_referral_code(get_current_user_id());
            $this->maybe_sync_current_user_subscription_role();
        }
    }

    private function maybe_sync_current_user_subscription_role() {
        $uid = get_current_user_id();
        if (!$uid) {
            return;
        }

        $last = (int) get_user_meta($uid, 'wup_role_sync_at', true);
        if ($last && $last > (time() - HOUR_IN_SECONDS)) {
            return;
        }

        update_user_meta($uid, 'wup_role_sync_at', time());
        $this->sync_subscription_role($uid, true);
    }

    public function cron_sync_subscription_roles() {
        global $wpdb;
        self::ensure_roles();

        $now = current_time('mysql');
        $table = $this->table('subscriptions');

        $expired_users = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT user_id FROM {$table} WHERE status='active' AND end_at < %s LIMIT 500", $now));
        $wpdb->query($wpdb->prepare("UPDATE {$table} SET status='expired' WHERE status='active' AND end_at < %s", $now));

        foreach ($expired_users as $uid) {
            $this->sync_subscription_role((int) $uid, false);
        }

        $active_users = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT user_id FROM {$table} WHERE status='active' AND end_at >= %s LIMIT 500", $now));
        foreach ($active_users as $uid) {
            $this->sync_subscription_role((int) $uid, false);
        }
    }

    private function sync_subscription_role($uid, $mark_checked = false) {
        global $wpdb;
        $uid = absint($uid);
        if (!$uid) {
            return;
        }

        $user = get_userdata($uid);
        if (!$user || user_can($uid, 'manage_options')) {
            return;
        }

        $now = current_time('mysql');
        $table = $this->table('subscriptions');

        $wpdb->query($wpdb->prepare("UPDATE {$table} SET status='expired' WHERE user_id=%d AND status='active' AND end_at < %s", $uid, $now));

        $has_active = (bool) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE user_id=%d AND status='active' AND end_at >= %s LIMIT 1", $uid, $now));

        $user = new WP_User($uid);
        $roles = (array) $user->roles;

        if ($has_active) {
            if (!in_array(self::ACTIVE_SUBSCRIBER_ROLE, $roles, true)) {
                $user->add_role(self::ACTIVE_SUBSCRIBER_ROLE);
            }
            update_user_meta($uid, 'wup_has_active_subscription', 'yes');
        } else {
            if (in_array(self::ACTIVE_SUBSCRIBER_ROLE, $roles, true)) {
                $user->remove_role(self::ACTIVE_SUBSCRIBER_ROLE);
            }

            $user = new WP_User($uid);
            if (empty($user->roles)) {
                $user->add_role('subscriber');
            }
            update_user_meta($uid, 'wup_has_active_subscription', 'no');
        }

        if ($mark_checked) {
            update_user_meta($uid, 'wup_role_sync_at', time());
        }
    }

    private function settings() {
        return wp_parse_args(get_option(self::OPTION_SETTINGS, array()), self::default_settings());
    }

    private function table($name) {
        global $wpdb;
        return $wpdb->prefix . 'wup_' . $name;
    }

    public function panel_viewport_meta() {
        if (!is_page()) {
            return;
        }
        $pages = get_option(self::OPTION_PAGES, array());
        if (!is_array($pages) || empty($pages)) {
            return;
        }
        $current_id = get_queried_object_id();
        $plugin_pages = array_filter(array_map('absint', $pages));
        if ($current_id && in_array((int) $current_id, $plugin_pages, true)) {
            echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">' . "\n";
        }
    }

    private function asset_version($rel_path) {
        $file = plugin_dir_path(__FILE__) . $rel_path;
        $mtime = file_exists($file) ? filemtime($file) : false;
        return self::VERSION . ($mtime ? '.' . $mtime : '');
    }

    public function frontend_assets() {
        wp_register_style('wup-front', plugin_dir_url(__FILE__) . 'assets/css/frontend.css', array(), $this->asset_version('assets/css/frontend.css'));
        wp_register_script('wup-front', plugin_dir_url(__FILE__) . 'assets/js/frontend.js', array('jquery'), $this->asset_version('assets/js/frontend.js'), true);
        wp_enqueue_style('wup-front');
        wp_enqueue_script('wup-front');
        wp_localize_script('wup-front', 'WUP', array(
            'ajax' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wup_ajax'),
            'loginUrl' => wp_login_url(),
            'isLoggedIn' => is_user_logged_in() ? 1 : 0,
            'movieRef' => isset($_COOKIE[self::REF_COOKIE]) ? sanitize_text_field(wp_unslash($_COOKIE[self::REF_COOKIE])) : '',
            'postId' => is_singular() ? get_the_ID() : 0,
            'requireLoginToWatch' => $this->settings()['require_login_to_watch'] === 'yes' ? 1 : 0,
            'i18n' => array(
                'login_required' => 'برای استفاده از این بخش باید وارد حساب کاربری شوید.',
                'done' => 'انجام شد',
                'error' => 'خطا رخ داد',
            ),
        ));
    }

    public function admin_assets($hook) {
        if (strpos((string) $hook, 'watan-user-panel') === false) {
            return;
        }
        wp_enqueue_style('wup-admin', plugin_dir_url(__FILE__) . 'assets/css/admin.css', array(), $this->asset_version('assets/css/admin.css'));
        wp_enqueue_script('wup-admin', plugin_dir_url(__FILE__) . 'assets/js/admin.js', array('jquery'), $this->asset_version('assets/js/admin.js'), true);
        if (strpos((string) $hook, 'watan-user-panel-orders') !== false) {
            wp_enqueue_script('wup-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js', array(), '4.4.4', true);
        }
    }

    public function admin_script_integrity($tag, $handle, $src) {
        unset($src);
        if ($handle !== 'wup-chartjs') {
            return $tag;
        }
        return str_replace(
            '<script ',
            '<script integrity="sha384-NrKB+u6Ts6AtkIhwPixiKTzgSKNblyhlk0Sohlgar9UHUBzai/sgnNNWWd291xqt" crossorigin="anonymous" ', // pragma: allowlist secret
            $tag
        );
    }

    public function admin_menu() {
        global $wpdb;
        $pending_requests = 0;
        $open_tickets = 0;
        if (current_user_can('manage_options')) {
            $pending_requests = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('requests')} WHERE status IN ('pending','review')");
            $open_tickets = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('tickets')} WHERE status!='closed'");
        }
        $request_label = 'درخواست فیلم' . ($pending_requests ? ' <span class="awaiting-mod">' . esc_html(number_format_i18n($pending_requests)) . '</span>' : '');
        $ticket_label = 'تیکت‌ها' . ($open_tickets ? ' <span class="awaiting-mod">' . esc_html(number_format_i18n($open_tickets)) . '</span>' : '');

        add_menu_page('پنل کاربری وطن', 'پنل کاربری وطن', 'manage_options', 'watan-user-panel', array($this, 'admin_page'), 'dashicons-admin-users', 25);
        add_submenu_page('watan-user-panel', 'درخواست فیلم', $request_label, 'manage_options', 'watan-user-panel-requests', array($this, 'admin_requests_page'));
        add_submenu_page('watan-user-panel', 'اشتراک‌ها', 'اشتراک‌ها', 'manage_options', 'watan-user-panel-plans', array($this, 'admin_plans_page'));
        add_submenu_page('watan-user-panel', 'مشترک‌ها', 'مشترک‌ها', 'manage_options', 'watan-user-panel-subscribers', array($this, 'admin_subscribers_page'));
        add_submenu_page('watan-user-panel', 'سفارشات', 'سفارشات', 'manage_options', 'watan-user-panel-orders', array($this, 'admin_orders_page'));
        add_submenu_page('watan-user-panel', 'تیکت‌ها', $ticket_label, 'manage_options', 'watan-user-panel-tickets', array($this, 'admin_tickets_page'));
        add_submenu_page('watan-user-panel', 'صندوق درآمد', 'صندوق درآمد', 'manage_options', 'watan-user-panel-income', array($this, 'admin_income_page'));
        add_submenu_page('watan-user-panel', 'اعلان‌ها', 'اعلان‌ها', 'manage_options', 'watan-user-panel-announcements', array($this, 'admin_announcements_page'));
        add_submenu_page('watan-user-panel', 'تنظیمات', 'تنظیمات', 'manage_options', 'watan-user-panel-settings', array($this, 'admin_settings_page'));
    }

    private static function ensure_referral_code($user_id) {
        $code = get_user_meta($user_id, 'wup_ref_code', true);
        if ($code) {
            return $code;
        }
        $user = get_userdata($user_id);
        $base = $user ? sanitize_title($user->user_login) : 'user';
        $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $base), 0, 8));
        if (!$code) {
            $code = 'WUP';
        }
        $code .= '-' . wp_rand(1000, 9999) . '-' . $user_id;
        update_user_meta($user_id, 'wup_ref_code', $code);
        return $code;
    }

    public function on_user_register($user_id) {
        self::ensure_referral_code($user_id);
        $ref = '';
        if (!empty($_POST['wup_referral_code'])) {
            $ref = sanitize_text_field(wp_unslash($_POST['wup_referral_code']));
        } elseif (!empty($_COOKIE['wup_referral_code'])) {
            $ref = sanitize_text_field(wp_unslash($_COOKIE['wup_referral_code']));
        }
        if ($ref) {
            $this->apply_referral_code($user_id, $ref, true);
        }
    }

    private function redirect_back($args = array()) {
        $url = wp_get_referer() ? wp_get_referer() : home_url('/');
        wp_safe_redirect(add_query_arg($args, $url));
        exit;
    }

    private function auth_rate_key($action, $identity = '') {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $identity = strtolower(trim((string) $identity));
        return 'wup_auth_' . hash('sha256', sanitize_key($action) . '|' . $ip . '|' . $identity . '|' . wp_salt('auth'));
    }

    private function auth_rate_limited($key, $limit) {
        return (int) get_transient($key) >= max(1, absint($limit));
    }

    private function auth_record_failure($key) {
        $attempts = (int) get_transient($key);
        set_transient($key, $attempts + 1, 15 * MINUTE_IN_SECONDS);
    }

    private function auth_reject($key, $message) {
        $this->auth_record_failure($key);
        $this->redirect_back(array('wup_msg' => sanitize_key($message)));
    }

    private function password_is_strong($password) {
        $password = (string) $password;
        return strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password);
    }


    public function custom_avatar_url($url, $id_or_email, $args) {
        $user = false;
        if (is_numeric($id_or_email)) {
            $user = get_userdata((int) $id_or_email);
        } elseif ($id_or_email instanceof WP_User) {
            $user = $id_or_email;
        } elseif ($id_or_email instanceof WP_Comment) {
            $user = get_userdata((int) $id_or_email->user_id);
        }
        if (!$user) {
            return $url;
        }
        $custom = $this->get_user_avatar_url($user->ID, 'thumbnail');
        return $custom ?: $url;
    }

    private function get_user_avatar_url($uid, $size = 'thumbnail') {
        $custom_url = esc_url_raw((string) get_user_meta($uid, 'wup_avatar_url', true));
        if ($custom_url) {
            return $custom_url;
        }
        $avatar_id = absint(get_user_meta($uid, 'wup_avatar_id', true));
        if ($avatar_id) {
            $url = wp_get_attachment_image_url($avatar_id, $size);
            if ($url) {
                return $url;
            }
        }
        return '';
    }

    private function user_avatar_markup($uid, $size = 74) {
        $user = get_userdata($uid);
        $url = $this->get_user_avatar_url($uid, 'thumbnail');
        $name = $user ? ($user->display_name ?: $user->user_login) : '';
        $initial = $name ? (function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1)) : 'و';
        $size = absint($size) ?: 74;
        if ($url) {
            return '<span class="wup-user-avatar" style="--wup-avatar-size:' . esc_attr($size) . 'px"><img src="' . esc_url($url) . '" alt="' . esc_attr($name) . '"></span>';
        }
        return '<span class="wup-user-avatar is-initial" style="--wup-avatar-size:' . esc_attr($size) . 'px">' . esc_html($initial) . '</span>';
    }

    private function validate_uploaded_image($file, $allowed, $max_bytes, $max_pixels = 25000000) {
        if (!is_array($file) || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return new WP_Error('wup_no_file', 'فایلی برای آپلود پیدا نشد.');
        }
        if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('wup_upload_error', 'آپلود فایل کامل نشد.');
        }

        $actual_size = filesize($file['tmp_name']);
        if ($actual_size === false || $actual_size <= 0 || $actual_size > absint($max_bytes)) {
            return new WP_Error('wup_big_file', 'حجم تصویر خارج از محدوده مجاز است.');
        }

        $name = isset($file['name']) ? sanitize_file_name(wp_unslash($file['name'])) : 'upload';
        $check = wp_check_filetype_and_ext($file['tmp_name'], $name, $allowed);
        if (empty($check['ext']) || empty($check['type']) || !in_array($check['type'], array_values($allowed), true)) {
            return new WP_Error('wup_bad_type', 'فرمت تصویر مجاز نیست.');
        }

        $image = @getimagesize($file['tmp_name']);
        $width = is_array($image) && !empty($image[0]) ? (int) $image[0] : 0;
        $height = is_array($image) && !empty($image[1]) ? (int) $image[1] : 0;
        $mime = is_array($image) && !empty($image['mime']) ? strtolower((string) $image['mime']) : '';
        if (!$width || !$height || !in_array($mime, array_values($allowed), true)) {
            return new WP_Error('wup_bad_image', 'محتوای فایل، تصویر معتبر نیست.');
        }
        if ($height > 0 && $width > (int) floor(max(1, absint($max_pixels)) / $height)) {
            return new WP_Error('wup_image_dimensions', 'ابعاد تصویر بیش از حد مجاز است.');
        }

        $check['size'] = (int) $actual_size;
        return $check;
    }

    private function prepare_public_upload_dir($dir) {
        if (!wp_mkdir_p($dir)) {
            return false;
        }
        $index = trailingslashit($dir) . 'index.php';
        if (!file_exists($index)) {
            file_put_contents($index, "<?php\n// Silence is golden.\n", LOCK_EX);
        }
        return true;
    }

    private function delete_managed_upload($path, $scope) {
        $upload = wp_upload_dir();
        $base = trailingslashit($upload['basedir']) . trim((string) $scope, '/\\');
        $real_base = realpath($base);
        $real_path = $path ? realpath($path) : false;
        if (!$real_base || !$real_path || !is_file($real_path)) {
            return false;
        }
        if (strpos($real_path, trailingslashit($real_base)) !== 0) {
            return false;
        }
        return unlink($real_path);
    }

    private function handle_custom_avatar_file($file, $uid) {
        $allowed = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif');
        $check = $this->validate_uploaded_image($file, $allowed, (int) (2.5 * MB_IN_BYTES), 12000000);
        if (is_wp_error($check)) {
            return $check;
        }
        $upload = wp_upload_dir();
        if (!empty($upload['error'])) {
            return new WP_Error('wup_upload_dir', $upload['error']);
        }
        $dir = trailingslashit($upload['basedir']) . 'watan-user-avatars/' . absint($uid);
        $url_base = trailingslashit($upload['baseurl']) . 'watan-user-avatars/' . absint($uid);
        if (!$this->prepare_public_upload_dir($dir)) {
            return new WP_Error('wup_mkdir', 'پوشه آپلود ساخته نشد.');
        }
        $ext = sanitize_key($check['ext']);
        $filename = 'avatar-' . wp_generate_password(20, false, false) . '.' . $ext;
        $path = trailingslashit($dir) . $filename;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            return new WP_Error('wup_move', 'آپلود تصویر ناموفق بود.');
        }
        chmod($path, 0644);
        $old = (string) get_user_meta($uid, 'wup_avatar_path', true);
        $this->delete_managed_upload($old, 'watan-user-avatars');
        $url = trailingslashit($url_base) . $filename;
        update_user_meta($uid, 'wup_avatar_url', esc_url_raw($url));
        update_user_meta($uid, 'wup_avatar_path', $path);
        delete_user_meta($uid, 'wup_avatar_id');
        return array('url' => $url, 'path' => $path);
    }

    private function handle_panel_background_file($file, $uid) {
        $allowed = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp');
        $check = $this->validate_uploaded_image($file, $allowed, 20 * MB_IN_BYTES, 25000000);
        if (is_wp_error($check)) {
            return $check;
        }
        $original_size = (int) $check['size'];

        $upload = wp_upload_dir();
        if (!empty($upload['error'])) {
            return new WP_Error('wup_upload_dir', $upload['error']);
        }
        $dir = trailingslashit($upload['basedir']) . 'watan-panel-backgrounds/' . absint($uid);
        $url_base = trailingslashit($upload['baseurl']) . 'watan-panel-backgrounds/' . absint($uid);
        if (!$this->prepare_public_upload_dir($dir)) {
            return new WP_Error('wup_mkdir', 'پوشه آپلود ساخته نشد.');
        }
        $ext = sanitize_key($check['ext']);
        $filename = 'bg-' . wp_generate_password(20, false, false) . '.' . $ext;
        $path = trailingslashit($dir) . $filename;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            return new WP_Error('wup_move', 'آپلود تصویر ناموفق بود.');
        }
        chmod($path, 0644);

        $compression = $this->compress_panel_background_file($path, $check['type'], $original_size);

        $this->delete_panel_background_file($uid);
        $url = trailingslashit($url_base) . $filename;
        update_user_meta($uid, 'wup_panel_bg_image', esc_url_raw($url));
        update_user_meta($uid, 'wup_panel_bg_image_path', $path);
        return array(
            'url' => $url,
            'path' => $path,
            'original_size' => $original_size,
            'final_size' => file_exists($path) ? (int) filesize($path) : 0,
            'compression_percent' => $compression,
        );
    }

    private function panel_background_compression_percent($bytes) {
        $bytes = absint($bytes);
        if ($bytes > (10 * MB_IN_BYTES)) {
            return 70;
        }
        if ($bytes < (5 * MB_IN_BYTES)) {
            return 50;
        }
        return 60;
    }

    private function compress_panel_background_file($path, $mime_type, $original_size) {
        if (!$path || !file_exists($path)) {
            return 0;
        }

        $compression_percent = $this->panel_background_compression_percent($original_size);
        $quality = max(10, min(90, 100 - $compression_percent));

        if (!function_exists('wp_get_image_editor')) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        $editor = wp_get_image_editor($path);
        if (is_wp_error($editor)) {
            return 0;
        }

        $size = $editor->get_size();
        if (!is_wp_error($size) && !empty($size['width']) && !empty($size['height'])) {
            $max_width = 1920;
            $max_height = 1080;
            if ((int) $size['width'] > $max_width || (int) $size['height'] > $max_height) {
                $editor->resize($max_width, $max_height, false);
            }
        }

        $editor->set_quality($quality);
        $info = pathinfo($path);
        $tmp_path = trailingslashit($info['dirname']) . $info['filename'] . '-compressed.' . $info['extension'];
        $saved = $editor->save($tmp_path, $mime_type);

        if (is_wp_error($saved) || empty($saved['path']) || !file_exists($saved['path'])) {
            if (file_exists($tmp_path)) {
                @unlink($tmp_path);
            }
            return 0;
        }

        $new_path = $saved['path'];
        $old_size = file_exists($path) ? (int) filesize($path) : 0;
        $new_size = file_exists($new_path) ? (int) filesize($new_path) : 0;

        if ($old_size && $new_size && $new_size < $old_size) {
            @unlink($path);
            @rename($new_path, $path);
            @chmod($path, 0644);
            return $compression_percent;
        }

        if ($new_path !== $path && file_exists($new_path)) {
            @unlink($new_path);
        }
        return 0;
    }

    private function delete_panel_background_file($uid) {
        $old = (string) get_user_meta($uid, 'wup_panel_bg_image_path', true);
        $this->delete_managed_upload($old, 'watan-panel-backgrounds');
        delete_user_meta($uid, 'wup_panel_bg_image');
        delete_user_meta($uid, 'wup_panel_bg_image_path');
    }


    public function maybe_ref_register_modal() {
        if (is_user_logged_in() || !is_singular(array('movie', 'series', 'seasons'))) {
            return;
        }

        $has_income_ref = !empty($_COOKIE[self::REF_COOKIE]);
        $settings = $this->settings();
        $require_login = !empty($settings['require_login_to_watch']) && $settings['require_login_to_watch'] === 'yes';

        if (!$has_income_ref && !$require_login) {
            return;
        }

        echo '<div class="wup-ref-register-modal is-open"><div class="wup-ref-modal-inner">' . do_shortcode('[watan_auth]') . '</div></div>';
    }

    public function shortcode_auth($atts) {
        if (is_user_logged_in()) {
            return '<section class="wup-auth-wrap wup-auth-pro" dir="rtl"><div class="wup-auth-logged"><div class="wup-auth-mark">' . $this->icon('user') . '</div><h2>شما وارد شده‌اید</h2><p>برای ادامه وارد پنل کاربری وطن شوید.</p><a class="wup-btn wup-auth-submit" href="' . esc_url($this->panel_url()) . '">ورود به پنل کاربری</a></div></section>';
        }

        $atts = shortcode_atts(array('mode' => 'login'), $atts, 'watan_auth');
        $mode = $atts['mode'] === 'register' ? 'register' : 'login';
        $ref_value = isset($_GET['ref']) ? sanitize_text_field(wp_unslash($_GET['ref'])) : '';

        ob_start();
        ?>
        <section class="wup-auth-wrap wup-auth-pro" dir="rtl">
            <div class="wup-auth-orb wup-auth-orb-one"></div>
            <div class="wup-auth-orb wup-auth-orb-two"></div>

            <?php echo $this->auth_notice(); ?>
            <div class="wup-auth-shell wup-auth-minimal">
                <div class="wup-auth-card">
                    <div class="wup-auth-tabs" aria-label="ورود و ثبت نام">
                        <button type="button" class="wup-auth-tab <?php echo $mode === 'login' ? 'is-active' : ''; ?>" data-wup-auth="login">ورود</button>
                        <button type="button" class="wup-auth-tab <?php echo $mode === 'register' ? 'is-active' : ''; ?>" data-wup-auth="register">ثبت نام</button>
                    </div>

                    <form class="wup-auth-form <?php echo $mode === 'login' ? 'is-active' : ''; ?>" data-wup-auth-panel="login" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="wup_login">
                        <?php wp_nonce_field('wup_login', self::NONCE); ?>

                        <label class="wup-auth-field">
                            <span class="wup-label-text">نام کاربری یا شماره موبایل</span>
                            <span class="wup-input-wrap">
                                <input type="text" name="login" required autocomplete="username" placeholder="نام کاربری یا شماره موبایل">
                            </span>
                        </label>

                        <label class="wup-auth-field">
                            <span class="wup-label-text">رمز عبور</span>
                            <span class="wup-input-wrap">
                                <input type="password" name="password" required autocomplete="current-password" placeholder="رمز عبور">
                            </span>
                        </label>

                        <button class="wup-btn wup-auth-submit" type="submit">ورود به وطن فیلم</button>
                    </form>

                    <form class="wup-auth-form <?php echo $mode === 'register' ? 'is-active' : ''; ?>" data-wup-auth-panel="register" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="wup_register">
                        <?php wp_nonce_field('wup_register', self::NONCE); ?>

                        <label class="wup-auth-field">
                            <span class="wup-label-text">نام کاربری</span>
                            <span class="wup-input-wrap">
                                <input type="text" name="username" required autocomplete="username" placeholder="نام کاربری">
                            </span>
                        </label>

                        <label class="wup-auth-field">
                            <span class="wup-label-text">شماره تلفن</span>
                            <span class="wup-input-wrap">
                                <input type="tel" name="phone" required autocomplete="tel" placeholder="09123456789">
                            </span>
                        </label>

                        <label class="wup-auth-field">
                            <span class="wup-label-text">رمز عبور</span>
                            <span class="wup-input-wrap">
                                <input type="password" name="password" required autocomplete="new-password" placeholder="رمز عبور">
                            </span>
                        </label>

                        <label class="wup-auth-field">
                            <span class="wup-label-text">کد معرف، اختیاری</span>
                            <span class="wup-input-wrap">
                                <input type="text" name="wup_referral_code" value="<?php echo esc_attr($ref_value); ?>" placeholder="کد معرف">
                            </span>
                        </label>

                        <button class="wup-btn wup-auth-submit" type="submit">ساخت حساب کاربری</button>
                    </form>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    private function auth_notice() {
        if (empty($_GET['wup_msg'])) {
            return '';
        }
        $msg = sanitize_key(wp_unslash($_GET['wup_msg']));
        $map = array(
            'auth_empty' => array('error', 'لطفاً همه فیلدهای ضروری را کامل کنید.'),
            'login_error' => array('error', 'نام کاربری یا شماره موبایل معتبر نیست.'),
            'login_phone_missing' => array('error', 'اطلاعات ورود معتبر نیست.'),
            'password_wrong' => array('error', 'اطلاعات ورود معتبر نیست.'),
            'username_exists' => array('error', 'این نام کاربری قبلاً ثبت شده است.'),
            'username_latin' => array('error', 'نام کاربری باید فقط با حروف لاتین، عدد، خط تیره یا آندرلاین وارد شود.'),
            'referral_invalid' => array('error', 'کد معرف معتبر نیست یا شرایط دریافت اشتراک رایگان را ندارد. کد را اصلاح کنید یا فیلد را خالی بگذارید.'),
            'phone_exists' => array('error', 'این شماره موبایل قبلاً ثبت شده است.'),
            'password_short' => array('error', 'رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.'),
            'password_weak' => array('error', 'رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.'),
            'phone_invalid' => array('error', 'شماره موبایل باید با 09 شروع شود و ۱۱ رقم داشته باشد.'),
            'rate_limited' => array('error', 'تعداد تلاش‌ها بیش از حد مجاز است. ۱۵ دقیقه دیگر دوباره امتحان کنید.'),
            'register_error' => array('error', 'ثبت‌نام انجام نشد. دوباره امتحان کنید.'),
            'nonce' => array('error', 'اعتبار فرم تمام شده است. دوباره تلاش کنید.'),
            'register_ok' => array('ok', 'ثبت‌نام با موفقیت انجام شد.'),
            'login_ok' => array('ok', 'ورود موفق بود.'),
        );
        if (empty($map[$msg])) {
            return '';
        }
        return '<div class="wup-auth-notice is-' . esc_attr($map[$msg][0]) . '">' . esc_html($map[$msg][1]) . '</div>';
    }

    public function handle_login() {
        if (empty($_POST[self::NONCE]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), 'wup_login')) {
            $this->redirect_back(array('wup_msg' => 'nonce'));
        }
        $login = isset($_POST['login']) ? sanitize_text_field(wp_unslash($_POST['login'])) : '';
        $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
        $rate_key = $this->auth_rate_key('login', $login);
        if ($this->auth_rate_limited($rate_key, 10)) {
            $this->redirect_back(array('wup_msg' => 'rate_limited'));
        }
        if ($login === '' || $password === '') {
            $this->auth_reject($rate_key, 'auth_empty');
        }
        $user_login = $login;
        if (preg_match('/^09\d{9}$/', $login)) {
            $users = get_users(array('meta_key' => 'wup_phone', 'meta_value' => $login, 'number' => 1, 'fields' => array('user_login')));
            if (!empty($users[0])) {
                $user_login = $users[0]->user_login;
            } else {
                $this->auth_reject($rate_key, 'login_error');
            }
        }
        $user = wp_signon(array('user_login' => $user_login, 'user_password' => $password, 'remember' => true), is_ssl());
        if (is_wp_error($user)) {
            $this->auth_reject($rate_key, 'login_error');
        }
        delete_transient($rate_key);
        $this->redirect_back(array('wup_msg' => 'login_ok'));
    }

    public function handle_register() {
        if (empty($_POST[self::NONCE]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), 'wup_register')) {
            $this->redirect_back(array('wup_msg' => 'nonce'));
        }
        $username_raw = isset($_POST['username']) ? trim((string) wp_unslash($_POST['username'])) : '';
        $username = sanitize_user($username_raw, true);
        $phone = isset($_POST['phone']) ? preg_replace('/\D+/', '', sanitize_text_field(wp_unslash($_POST['phone']))) : '';
        $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
        $ref_code = isset($_POST['wup_referral_code']) ? trim(sanitize_text_field(wp_unslash($_POST['wup_referral_code']))) : '';
        $rate_key = $this->auth_rate_key('register');
        if ($this->auth_rate_limited($rate_key, 5)) {
            $this->redirect_back(array('wup_msg' => 'rate_limited'));
        }
        if (!$username_raw || !$phone || !$password) {
            $this->auth_reject($rate_key, 'auth_empty');
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username_raw) || $username !== $username_raw) {
            $this->auth_reject($rate_key, 'username_latin');
        }
        if (!preg_match('/^09\d{9}$/', $phone)) {
            $this->auth_reject($rate_key, 'phone_invalid');
        }
        if ($ref_code !== '' && !$this->validate_referral_code_for_signup($ref_code)) {
            $this->auth_reject($rate_key, 'referral_invalid');
        }
        if (username_exists($username)) {
            $this->auth_reject($rate_key, 'username_exists');
        }
        if (!$this->password_is_strong($password)) {
            $this->auth_reject($rate_key, 'password_weak');
        }
        $phone_users = get_users(array('meta_key' => 'wup_phone', 'meta_value' => $phone, 'number' => 1, 'fields' => 'ID'));
        if (!empty($phone_users)) {
            $this->auth_reject($rate_key, 'phone_exists');
        }
        $email = $username . '@watan.local';
        $uid = wp_create_user($username, $password, $email);
        if (is_wp_error($uid)) {
            $this->auth_reject($rate_key, 'register_error');
        }
        update_user_meta($uid, 'wup_phone', $phone);
        update_user_meta($uid, 'billing_phone', $phone);
        wp_set_current_user($uid);
        wp_set_auth_cookie($uid, true);
        do_action('wp_login', $username, get_userdata($uid));
        delete_transient($rate_key);
        $this->redirect_back(array('wup_msg' => 'register_ok'));
    }

    public function handle_logout() {
        check_admin_referer('wup_logout', self::NONCE);
        wp_logout();
        wp_safe_redirect(home_url('/'));
        exit;
    }

    private function page_url($key, $fallback_path = '/') {
        $pages = get_option(self::OPTION_PAGES, array());
        if (is_array($pages) && !empty($pages[$key])) {
            $link = get_permalink(absint($pages[$key]));
            if ($link) {
                return $link;
            }
        }
        return home_url($fallback_path);
    }

    private function panel_url() {
        return $this->page_url('panel', '/panel/');
    }

    private function auth_url() {
        return $this->page_url('auth', '/watan-login/');
    }

    private function subscription_url() {
        return $this->page_url('subscription', '/watan-subscription/');
    }

    public function shortcode_panel($atts) {
        if (!is_user_logged_in()) {
            return '<div class="wup-login-required">' . do_shortcode('[watan_auth]') . '</div>';
        }
        $tab = isset($_GET['wup_tab']) ? sanitize_key(wp_unslash($_GET['wup_tab'])) : 'dashboard';
        $allowed = array('dashboard','requests','published_requests','profile','favorites','comments','articles','subscription','tickets','latest','income','customize');
        if (!in_array($tab, $allowed, true)) {
            $tab = 'dashboard';
        }
        $uid = get_current_user_id();
        $style = $this->user_panel_style($uid);
        $bg_image = get_user_meta($uid, 'wup_panel_bg_image', true);
        $font_key = get_user_meta($uid, 'wup_panel_font', true) ?: 'default';
        $font_family = $this->panel_font_family($font_key);
        $panel_id = 'wup-panel-' . absint($uid);
        $panel_classes = array('wup-panel');
        if ($bg_image) {
            $panel_classes[] = 'wup-has-custom-bg';
        }
        ob_start();
        ?>
        <style id="wup-panel-user-font-<?php echo esc_attr(absint($uid)); ?>">
            #<?php echo esc_attr($panel_id); ?>,
            #<?php echo esc_attr($panel_id); ?> *,
            #<?php echo esc_attr($panel_id); ?> input,
            #<?php echo esc_attr($panel_id); ?> textarea,
            #<?php echo esc_attr($panel_id); ?> select,
            #<?php echo esc_attr($panel_id); ?> button {
                font-family: <?php echo $font_family; ?> !important;
            }
        </style>
        <section id="<?php echo esc_attr($panel_id); ?>" class="<?php echo esc_attr(implode(' ', $panel_classes)); ?>" dir="rtl" style="<?php echo esc_attr($style); ?>">
            <?php if ($bg_image) : ?>
                <div class="wup-panel-bg-image" style="background-image:url('<?php echo esc_url($bg_image); ?>');" aria-hidden="true"></div>
            <?php endif; ?>
            <button type="button" class="wup-mobile-menu-toggle" aria-label="باز کردن منوی پنل"><span></span><b>منوی پنل</b></button>
            <div class="wup-mobile-menu-backdrop" aria-hidden="true"></div>
            <aside class="wup-sidebar">
                <div class="wup-user-mini">
                    <?php echo $this->user_avatar_markup($uid, 74); ?>
                    <strong><?php echo esc_html(wp_get_current_user()->display_name ?: wp_get_current_user()->user_login); ?></strong>
                    <span><?php echo esc_html(get_user_meta($uid, 'wup_ref_code', true)); ?></span>
                </div>
                <nav class="wup-nav">
                    <?php
                    $items = array(
                        'dashboard' => array('پیشخوان', 'dashboard'),
                        'requests' => array('فیلم‌های درخواستی', 'request'),
                        'published_requests' => array('درخواست‌های اضافه شده', 'movie'),
                        'profile' => array('ویرایش مشخصات', 'user'),
                        'favorites' => array('علاقه‌مندی فیلم', 'heart'),
                        'comments' => array('نظرات من', 'comment'),
                        'articles' => array('مقاله‌های مورد علاقه', 'article'),
                        'subscription' => array('اشتراک', 'subscription'),
                        'tickets' => array('تیکت پشتیبانی', 'ticket'),
                        'latest' => array('آخرین فیلم‌ها', 'movie'),
                        'income' => array('صندوق درآمد', 'income'),
                        'customize' => array('شخصی‌سازی پنل', 'settings'),
                    );
                    foreach ($items as $key => $item) {
                        $url = remove_query_arg(array('wup_msg','ticket_id','wup_notice'), add_query_arg('wup_tab', $key));
                        echo '<a class="' . esc_attr($tab === $key ? 'is-active' : '') . '" href="' . esc_url($url) . '">' . $this->icon($item[1]) . '<span>' . esc_html($item[0]) . '</span></a>';
                    }
                    ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="wup_logout">
                        <?php wp_nonce_field('wup_logout', self::NONCE); ?>
                        <button class="wup-logout" type="submit"><?php echo $this->icon('logout'); ?> خروج</button>
                    </form>
                </nav>
            </aside>
            <main class="wup-main">
                <?php
                echo $this->panel_notice();
                echo $this->panel_tab_with_summary_header($tab, $uid);
                ?>
            </main>
        </section>
        <?php
        return ob_get_clean();
    }

    private function panel_font_family($font_key) {
        $font_key = sanitize_key((string) $font_key);
        $font_families = array(
            'default' => 'inherit',
            'system'  => "-apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, Arial, sans-serif",
            'tahoma'   => "Tahoma, Arial, sans-serif",
            'segoe'    => "'Segoe UI', Tahoma, Arial, sans-serif",
            'serif'    => "Georgia, 'Times New Roman', serif",
        );
        return $font_families[$font_key] ?? 'inherit';
    }

    private function user_panel_style($uid) {
        $settings = $this->settings();
        $bg = $settings['panel_bg'];
        $accent = $settings['panel_accent'];
        $text = get_user_meta($uid, 'wup_panel_text', true) ?: $settings['panel_text'];
        $font_key = get_user_meta($uid, 'wup_panel_font', true) ?: 'default';
        $font_family = $this->panel_font_family($font_key);
        return '--wup-bg:' . esc_attr($bg) . ';--wup-accent:' . esc_attr($accent) . ';--wup-text:' . esc_attr($text) . ';--wup-panel-font:' . esc_attr($font_family) . ';font-family:' . esc_attr($font_family) . '!important;';
    }

    private function panel_notice() {
        if (empty($_GET['wup_msg'])) {
            return '';
        }
        $msg = sanitize_key(wp_unslash($_GET['wup_msg']));
        $map = array(
            'saved' => 'ذخیره شد.',
            'request_ok' => 'درخواست ثبت شد.',
            'request_required' => 'لطفاً نام، سال ساخت و توضیحات درخواست فیلم را کامل و درست وارد کنید.',
            'movie_request_quota_bad' => 'سهمیه درخواست فیلم شما کافی نیست. از بخش اشتراک، درخواست فیلم تهیه کنید.',
            'referral_code_quota_bad' => 'سهمیه درخواست کد معرفی شما کافی نیست. از بخش اشتراک، کد معرفی تهیه کنید.',
            'ticket_ok' => 'تیکت ثبت شد.',
            'ticket_bad' => 'عنوان یا متن تیکت معتبر نیست و چیزی ثبت نشد.',
            'reply_ok' => 'پاسخ ارسال شد.',
            'fav_ok' => 'انجام شد.',
            'ref_ok' => 'کد معرف ثبت شد و اشتراک رایگان فعال شد.',
            'ref_bad' => 'کد معرف معتبر نیست یا شرایط دریافت اشتراک رایگان را ندارد.',
            'payment_bad' => 'اتصال به درگاه پرداخت ناموفق بود.',
            'payment_ok' => 'پرداخت با موفقیت تایید شد و اشتراک فعال شد.',
            'payment_fail' => 'پرداخت ناموفق بود یا تایید نشد.',
            'income_ok' => 'لینک معرفی ساخته شد.',
            'cashout_ok' => 'درخواست برداشت ثبت شد.',
            'cashout_bad' => 'مبلغ برداشت معتبر نیست یا موجودی کافی ندارید.',
            'auth_empty' => 'لطفاً همه فیلدهای ضروری را کامل کنید.',
            'login_error' => 'نام کاربری یا شماره موبایل معتبر نیست.',
            'login_phone_missing' => 'اطلاعات ورود معتبر نیست.',
            'password_wrong' => 'اطلاعات ورود معتبر نیست.',
            'username_exists' => 'این نام کاربری قبلاً ثبت شده است.',
            'phone_exists' => 'این شماره موبایل قبلاً ثبت شده است.',
            'email_exists' => 'این ایمیل قبلاً برای حساب دیگری ثبت شده است.',
            'password_short' => 'رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.',
            'password_weak' => 'رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.',
            'phone_invalid' => 'شماره موبایل باید با 09 شروع شود و ۱۱ رقم داشته باشد.',
            'profile_error' => 'اطلاعات پروفایل ذخیره نشد. ورودی‌ها را بررسی کنید.',
            'avatar_upload_failed' => 'آپلود تصویر پروفایل انجام نشد.',
            'rate_limited' => 'تعداد تلاش‌ها بیش از حد مجاز است. ۱۵ دقیقه دیگر دوباره امتحان کنید.',
        );
        if (empty($map[$msg])) {
            return '';
        }
        $text = $map[$msg];
        return '<div class="wup-notice">' . esc_html($text) . '</div>';
    }

    private function render_panel_tab($tab, $uid) {
        switch ($tab) {
            case 'requests': return $this->tab_requests($uid);
            case 'published_requests': return $this->tab_published_requests($uid);
            case 'profile': return $this->tab_profile($uid);
            case 'favorites': return $this->tab_favorites($uid, 'movie');
            case 'comments': return $this->tab_comments($uid);
            case 'articles': return $this->tab_favorites($uid, 'article');
            case 'subscription': return $this->tab_subscription($uid);
            case 'tickets': return $this->tab_tickets($uid);
            case 'latest': return $this->tab_latest($uid);
            case 'income': return $this->tab_income($uid);
            case 'customize': return $this->tab_customize($uid);
            default: return $this->tab_dashboard($uid);
        }
    }


    private function subscription_fill_percent($sub) {
        if (!$sub) {
            return 0;
        }
        $start = !empty($sub->start_at) ? strtotime($sub->start_at) : 0;
        $end = !empty($sub->end_at) ? strtotime($sub->end_at) : 0;
        $now = current_time('timestamp');
        if (!$start || !$end || $end <= $start) {
            return 0;
        }
        $total = max(1, $end - $start);
        $remaining = max(0, $end - $now);
        return max(0, min(100, round(($remaining / $total) * 100)));
    }

    private function subscription_total_days($sub) {
        if (!$sub || empty($sub->start_at) || empty($sub->end_at)) {
            return 0;
        }
        $start = strtotime($sub->start_at);
        $end = strtotime($sub->end_at);
        if (!$start || !$end || $end <= $start) {
            return 0;
        }
        return max(1, (int) ceil(($end - $start) / DAY_IN_SECONDS));
    }

    private function panel_tab_with_summary_header($tab, $uid) {
        $html = $this->render_panel_tab($tab, $uid);
        if ($tab === 'subscription') {
            return $html;
        }
        $header = $this->panel_summary_header_html($uid, $tab);
        if (preg_match('/<h1[^>]*>.*?<\/h1>/su', $html, $m, PREG_OFFSET_CAPTURE)) {
            $h1 = $m[0][0];
            $pos = $m[0][1] + strlen($h1);
            return substr($html, 0, $pos) . $header . substr($html, $pos);
        }
        return $header . $html;
    }

    private function panel_summary_header_html($uid, $tab = 'dashboard') {
        global $wpdb;
        $uid = absint($uid);
        $tab = sanitize_key($tab);

        $sub = $this->get_active_subscription($uid);
        $income = $this->get_income($uid);
        $days = $sub ? max(0, ceil((strtotime($sub->end_at) - current_time('timestamp')) / DAY_IN_SECONDS)) : 0;
        $total_days = $this->subscription_total_days($sub);
        $fill = $this->subscription_fill_percent($sub);
        $sub_status = $sub ? 'فعال' : 'غیرفعال';
        $referral_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table('referrals')} WHERE referrer_id=%d", $uid));
        $favorites_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table('favorites')} WHERE user_id=%d AND fav_type='movie'", $uid));
        $article_favorites_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table('favorites')} WHERE user_id=%d AND fav_type='article'", $uid));
        $requests_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table('requests')} WHERE user_id=%d", $uid));
        $published_requests_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table('requests')} WHERE user_id=%d AND status='published'", $uid));
        $tickets_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table('tickets')} WHERE user_id=%d AND status!='closed'", $uid));
        $comments_count = (int) get_comments(array('user_id' => $uid, 'count' => true, 'status' => 'approve'));
        $latest_movies_count = (int) wp_count_posts('movie')->publish;

        $income_url = add_query_arg('wup_tab', 'income', $this->panel_url());
        $favorites_url = add_query_arg('wup_tab', 'favorites', $this->panel_url());
        $subscription_url = add_query_arg('wup_tab', 'subscription', $this->panel_url());
        $requests_url = add_query_arg('wup_tab', 'requests', $this->panel_url());
        $published_requests_url = add_query_arg('wup_tab', 'published_requests', $this->panel_url());
        $tickets_url = add_query_arg('wup_tab', 'tickets', $this->panel_url());
        $articles_url = add_query_arg('wup_tab', 'articles', $this->panel_url());
        $comments_url = add_query_arg('wup_tab', 'comments', $this->panel_url());
        $latest_url = add_query_arg('wup_tab', 'latest', $this->panel_url());

        $context = array(
            'value' => number_format_i18n($days),
            'unit' => 'روز',
            'title' => $sub_status,
            'subtitle' => 'وضعیت و روزهای باقی‌مانده اشتراک',
            'foot' => $total_days ? ('از ' . number_format_i18n($total_days) . ' روز') : 'بدون محدودیت',
            'url' => $subscription_url,
            'fill' => $fill,
            'active_metric' => '',
        );

        switch ($tab) {
            case 'income':
                $context = array(
                    'value' => number_format_i18n((int) $income->balance_toman),
                    'unit' => 'تومان',
                    'title' => 'صندوق درآمد',
                    'subtitle' => 'موجودی فعلی و قابل برداشت شما',
                    'foot' => 'درآمد ثبت‌شده در پنل',
                    'url' => $income_url,
                    'fill' => min(100, $income->balance_toman > 0 ? 100 : 8),
                    'active_metric' => 'income',
                );
                break;
            case 'favorites':
                $context = array(
                    'value' => number_format_i18n($favorites_count),
                    'unit' => 'فیلم',
                    'title' => 'علاقه‌مندی فیلم',
                    'subtitle' => 'تعداد فیلم‌های مورد علاقه شما',
                    'foot' => 'فیلم ذخیره‌شده',
                    'url' => $favorites_url,
                    'fill' => min(100, max(10, $favorites_count * 10)),
                    'active_metric' => 'favorites',
                );
                break;
            case 'articles':
                $context = array(
                    'value' => number_format_i18n($article_favorites_count),
                    'unit' => 'مقاله',
                    'title' => 'مقاله‌های مورد علاقه',
                    'subtitle' => 'تعداد مقاله‌های ذخیره‌شده شما',
                    'foot' => 'مقاله ذخیره‌شده',
                    'url' => $articles_url,
                    'fill' => min(100, max(10, $article_favorites_count * 12)),
                    'active_metric' => '',
                );
                break;
            case 'requests':
                $context = array(
                    'value' => number_format_i18n($requests_count),
                    'unit' => 'درخواست',
                    'title' => 'درخواست‌های شما',
                    'subtitle' => 'تعداد درخواست‌های ثبت‌شده شما',
                    'foot' => 'درخواست ثبت شده',
                    'url' => $requests_url,
                    'fill' => min(100, max(10, $requests_count * 10)),
                    'active_metric' => '',
                );
                break;
            case 'published_requests':
                $context = array(
                    'value' => number_format_i18n($published_requests_count),
                    'unit' => 'مورد',
                    'title' => 'درخواست‌های اضافه‌شده',
                    'subtitle' => 'فیلم‌هایی که از درخواست شما منتشر شده‌اند',
                    'foot' => 'منتشرشده',
                    'url' => $published_requests_url,
                    'fill' => min(100, max(10, $published_requests_count * 15)),
                    'active_metric' => '',
                );
                break;
            case 'tickets':
                $context = array(
                    'value' => number_format_i18n($tickets_count),
                    'unit' => 'تیکت',
                    'title' => 'تیکت‌های فعال',
                    'subtitle' => 'تعداد تیکت‌های باز شما',
                    'foot' => 'نیازمند پیگیری',
                    'url' => $tickets_url,
                    'fill' => min(100, max(10, $tickets_count * 20)),
                    'active_metric' => '',
                );
                break;
            case 'comments':
                $context = array(
                    'value' => number_format_i18n($comments_count),
                    'unit' => 'نظر',
                    'title' => 'نظرات من',
                    'subtitle' => 'تعداد دیدگاه‌های ثبت‌شده شما',
                    'foot' => 'دیدگاه ثبت شده',
                    'url' => $comments_url,
                    'fill' => min(100, max(10, $comments_count * 12)),
                    'active_metric' => '',
                );
                break;
            case 'latest':
                $context = array(
                    'value' => number_format_i18n($latest_movies_count),
                    'unit' => 'فیلم',
                    'title' => 'آخرین فیلم‌های سایت',
                    'subtitle' => 'تعداد فیلم‌های منتشرشده در سایت',
                    'foot' => 'فیلم فعال',
                    'url' => $latest_url,
                    'fill' => min(100, max(12, $latest_movies_count > 0 ? 100 : 10)),
                    'active_metric' => '',
                );
                break;
            case 'subscription':
                $context['active_metric'] = '';
                break;
        }

        $metric_items = array(
            array(
                'key' => 'income',
                'url' => $income_url,
                'icon' => 'income',
                'value' => number_format_i18n((int) $income->balance_toman),
                'label' => 'درآمد',
                'title' => 'موجودی صندوق درآمد',
            ),
            array(
                'key' => 'referrals',
                'url' => $income_url,
                'icon' => 'gift',
                'value' => number_format_i18n($referral_count),
                'label' => 'معرفی',
                'title' => 'تعداد معرفی‌های موفق',
            ),
            array(
                'key' => 'favorites',
                'url' => $favorites_url,
                'icon' => 'heart',
                'value' => number_format_i18n($favorites_count),
                'label' => 'علاقه‌مندی',
                'title' => 'فیلم‌های مورد علاقه',
            ),
        );

        ob_start();
        ?>
        <div class="wup-panel-global-hero" aria-label="خلاصه وضعیت پنل">
            <div class="wup-panel-summary-card">
                <a class="wup-panel-summary-subscription" href="<?php echo esc_url($context['url']); ?>">
                    <div class="wup-liquid-meter" data-fill="<?php echo esc_attr($context['fill']); ?>" style="--wup-fill:0%;">
                        <span><?php echo esc_html($context['value']); ?></span>
                        <em><?php echo esc_html($context['unit']); ?></em>
                    </div>
                    <strong><?php echo esc_html($context['title']); ?></strong>
                    <span><?php echo esc_html($context['subtitle']); ?></span>
                    <small><?php echo esc_html($context['foot']); ?></small>
                </a>
                <div class="wup-panel-summary-metrics">
                    <?php foreach ($metric_items as $metric) : ?>
                        <a class="wup-panel-summary-metric <?php echo !empty($context['active_metric']) && $context['active_metric'] === $metric['key'] ? 'is-active' : ''; ?>" href="<?php echo esc_url($metric['url']); ?>" title="<?php echo esc_attr($metric['title']); ?>">
                            <?php echo $this->icon($metric['icon']); ?>
                            <b><?php echo esc_html($metric['value']); ?></b>
                            <span><?php echo esc_html($metric['label']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function tab_dashboard($uid) {
        global $wpdb;
        $recent_requests = $wpdb->get_results($wpdb->prepare("SELECT title,status FROM {$this->table('requests')} WHERE user_id=%d ORDER BY id DESC LIMIT 4", $uid));
        $recent_movie_favorites = $wpdb->get_results($wpdb->prepare("SELECT post_id FROM {$this->table('favorites')} WHERE user_id=%d AND fav_type='movie' ORDER BY id DESC LIMIT 4", $uid));

        ob_start();
        ?>
        <h1>پیشخوان کاربری</h1>

        <div class="wup-quick-actions">
            <a class="wup-quick-action" href="<?php echo esc_url(add_query_arg('wup_tab', 'requests')); ?>"><?php echo $this->icon('request'); ?><span>درخواست فیلم جدید</span></a>
            <a class="wup-quick-action" href="<?php echo esc_url(add_query_arg('wup_tab', 'tickets')); ?>"><?php echo $this->icon('ticket'); ?><span>تیکت پشتیبانی</span></a>
            <a class="wup-quick-action" href="<?php echo esc_url(add_query_arg('wup_tab', 'subscription')); ?>"><?php echo $this->icon('subscription'); ?><span>تمدید اشتراک</span></a>
            <a class="wup-quick-action" href="<?php echo esc_url(add_query_arg('wup_tab', 'income')); ?>"><?php echo $this->icon('income'); ?><span>صندوق درآمد</span></a>
        </div>

        <?php echo $this->notifications_html($uid); ?>

        <div class="wup-card wup-dashboard-announcements-card">
            <?php echo $this->dashboard_announcements_html($uid); ?>
        </div>

        <div class="wup-dash-grid">
            <div class="wup-card wup-dash-mini">
                <h2>آخرین درخواست‌های شما</h2>
                <?php if (!$recent_requests) : ?>
                    <p class="wup-muted">هنوز درخواستی ثبت نکرده‌اید.</p>
                <?php else : ?>
                    <div class="wup-dash-list">
                        <?php foreach ($recent_requests as $r) : ?>
                            <div class="wup-dash-list-row">
                                <span class="wup-dash-list-title"><?php echo esc_html($r->title); ?></span>
                                <span class="wup-dash-status wup-dash-status-<?php echo esc_attr($r->status); ?>"><?php echo esc_html($this->request_status_label($r->status)); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <a class="wup-dash-more" href="<?php echo esc_url(add_query_arg('wup_tab', 'requests')); ?>">مشاهده همه ←</a>
            </div>
            <div class="wup-card wup-dash-mini">
                <h2>علاقه‌مندی‌های اخیر</h2>
                <?php if (!$recent_movie_favorites) : ?>
                    <p class="wup-muted">هنوز فیلمی به علاقه‌مندی‌ها اضافه نکرده‌اید.</p>
                <?php else : ?>
                    <div class="wup-movie-grid wup-dash-fav-grid">
                        <?php foreach ($recent_movie_favorites as $row) :
                            $post = get_post($row->post_id);
                            if (!$post) continue;
                            echo $this->movie_card($post->ID);
                        endforeach; ?>
                    </div>
                <?php endif; ?>
                <a class="wup-dash-more" href="<?php echo esc_url(add_query_arg('wup_tab', 'favorites')); ?>">مشاهده همه ←</a>
            </div>
        </div>

        <div class="wup-card"><h2>آخرین فیلم‌های سایت</h2><?php echo $this->latest_movies_grid(6); ?></div>
        <?php
        return ob_get_clean();
    }

    private function dashboard_announcements_html($uid, $limit = 5) {
        global $wpdb;
        $uid = absint($uid);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('notifications')} WHERE user_id=%d AND type='announcement' ORDER BY id DESC LIMIT %d", $uid, max(1, absint($limit))));
        ob_start();
        ?>
        <div class="wup-dashboard-card-head">
            <h2>اعلان‌ها</h2>
        </div>
        <?php if (!$rows) : ?>
            <p class="wup-muted">فعلاً اعلانی برای شما ثبت نشده است.</p>
        <?php else : ?>
            <div class="wup-announcement-list">
                <?php foreach ($rows as $row) : ?>
                    <button
                        type="button"
                        class="wup-announcement-item"
                        data-title="<?php echo esc_attr($row->title); ?>"
                        data-message="<?php echo esc_attr($row->message); ?>"
                        data-date="<?php echo esc_attr(mysql2date('Y/m/d H:i', $row->created_at)); ?>"
                    >
                        <span class="wup-announcement-item-head">
                            <strong><?php echo esc_html($row->title); ?></strong>
                            <em><?php echo esc_html(mysql2date('Y/m/d H:i', $row->created_at)); ?></em>
                        </span>
                        <p><?php echo esc_html(wp_trim_words($row->message, 18)); ?></p>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="wup-announcement-modal" data-wup-announcement-modal hidden>
                <div class="wup-announcement-modal-backdrop" data-wup-announcement-close></div>
                <div class="wup-announcement-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="wup-announcement-modal-title">
                    <button type="button" class="wup-announcement-modal-close" data-wup-announcement-close aria-label="بستن">×</button>
                    <strong id="wup-announcement-modal-title" class="wup-announcement-modal-title"></strong>
                    <span class="wup-announcement-modal-date"></span>
                    <div class="wup-announcement-modal-body"></div>
                </div>
            </div>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }

    private function create_notification($user_id, $type, $title, $message = '', $url = '') {
        $user_id = absint($user_id);
        if (!$user_id) {
            return false;
        }
        global $wpdb;
        return $wpdb->insert($this->table('notifications'), array(
            'user_id' => $user_id,
            'type' => sanitize_key($type ?: 'general'),
            'title' => sanitize_text_field($title),
            'message' => sanitize_textarea_field($message),
            'url' => esc_url_raw($url),
            'is_read' => 0,
            'created_at' => current_time('mysql'),
        ));
    }

    private function notifications_html($uid, $limit = 6) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('notifications')} WHERE user_id=%d AND is_read=0 AND type!='announcement' ORDER BY id DESC LIMIT %d", $uid, max(1, absint($limit))));
        if (!$rows) {
            return '';
        }
        $out = '<div class="wup-card wup-notifications"><h2>اعلان‌های جدید</h2><div class="wup-notification-list">';
        foreach ($rows as $n) {
            $target = $n->url ? esc_url_raw($n->url) : $this->panel_url();
            $open_url = wp_nonce_url(
                add_query_arg(array('action' => 'wup_notification_open', 'id' => absint($n->id), 'redirect' => rawurlencode($target)), admin_url('admin-post.php')),
                'wup_notification_open_' . absint($n->id),
                self::NONCE
            );
            $tag = '<span class="wup-notification-item is-new"><strong>' . esc_html($n->title) . '</strong><em>' . esc_html(mysql2date('Y/m/d H:i', $n->created_at)) . '</em>' . ($n->message ? '<p>' . esc_html(wp_trim_words($n->message, 18)) . '</p>' : '') . '</span>';
            $out .= '<a class="wup-notification-link" href="' . esc_url($open_url) . '">' . $tag . '</a>';
        }
        return $out . '</div></div>';
    }

    public function handle_notification_open() {
        if (!is_user_logged_in()) {
            wp_safe_redirect($this->auth_url());
            exit;
        }
        $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
        if (!$id || empty($_GET[self::NONCE]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET[self::NONCE])), 'wup_notification_open_' . $id)) {
            wp_safe_redirect($this->panel_url());
            exit;
        }
        global $wpdb;
        $uid = get_current_user_id();
        $wpdb->update($this->table('notifications'), array('is_read' => 1), array('id' => $id, 'user_id' => $uid), array('%d'), array('%d','%d'));
        $redirect = isset($_GET['redirect']) ? esc_url_raw(rawurldecode(wp_unslash($_GET['redirect']))) : $this->panel_url();
        if (!$redirect || strpos($redirect, home_url()) !== 0) {
            $redirect = $this->panel_url();
        }
        wp_safe_redirect($redirect);
        exit;
    }

    private function tab_requests($uid) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('requests')} WHERE user_id=%d ORDER BY id DESC LIMIT 80", $uid));
        ob_start();
        ?>
        <h1>فیلم‌های درخواستی</h1>
        <?php echo $this->quota_cards_html($uid); ?>
        <div class="wup-card">
            <h2>ثبت درخواست فیلم</h2>
            <form class="wup-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wup_submit_request">
                <?php wp_nonce_field('wup_submit_request', self::NONCE); ?>
                <label>نام فیلم یا سریال <input type="text" name="title" required></label>
                <label>سال ساخت <input type="number" name="release_year" min="1888" max="2100" required></label>
                <label>کارگردان <input type="text" name="director" placeholder="اختیاری"></label>
                <label>توضیحات <textarea name="description" rows="4" required></textarea></label>
                <button class="wup-btn" type="submit">ارسال درخواست</button>
            </form>
        </div>
        <div class="wup-card"><h2>پیگیری و ویرایش درخواست‌ها</h2><?php echo $this->requests_table($rows, true); ?></div>
        <?php
        return ob_get_clean();
    }

    private function tab_published_requests($uid) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('requests')} WHERE user_id=%d AND status IN ('published','added') ORDER BY updated_at DESC LIMIT 80", $uid));
        return '<h1>فیلم‌های درخواست شده و اضافه شده</h1><div class="wup-published-request-grid">' . $this->published_requests_cards($rows) . '</div>';
    }

    private function requests_table($rows, $editable) {
        if (!$rows) return '<p class="wup-muted">موردی وجود ندارد.</p>';
        ob_start();
        echo '<div class="wup-table"><table><thead><tr><th>عنوان</th><th>وضعیت</th><th>لینک</th><th>تاریخ</th><th>توضیحات</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $title_meta = '';
            if (!empty($r->release_year)) $title_meta .= '<small>سال ساخت: ' . esc_html($r->release_year) . '</small>';
            if (!empty($r->director)) $title_meta .= '<small>کارگردان: ' . esc_html($r->director) . '</small>';
            echo '<tr><td><strong>' . esc_html($r->title) . '</strong>' . $title_meta . '</td><td>' . esc_html($this->request_status_label($r->status)) . '</td><td>' . ($r->movie_link ? '<a href="' . esc_url($r->movie_link) . '">مشاهده</a>' : '-') . '</td><td>' . esc_html(mysql2date('Y/m/d', $r->created_at)) . '</td><td>' . esc_html(wp_trim_words($r->description, 12)) . '</td></tr>';
            if ($editable && in_array($r->status, array('pending','review'), true)) {
                echo '<tr class="wup-edit-row"><td colspan="5"><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_edit_request"><input type="hidden" name="id" value="' . esc_attr($r->id) . '">';
                wp_nonce_field('wup_edit_request', self::NONCE);
                echo '<input type="text" name="title" value="' . esc_attr($r->title) . '"><button class="wup-small-btn">ویرایش عنوان</button></form></td></tr>';
            }
        }
        echo '</tbody></table></div>';
        return ob_get_clean();
    }

    private function published_requests_cards($rows) {
        if (!$rows) {
            return '<div class="wup-card"><p class="wup-muted">هنوز درخواست منتشرشده‌ای وجود ندارد.</p></div>';
        }

        $out = '';
        foreach ($rows as $r) {
            $post_id = $this->request_movie_post_id($r->movie_link);
            $poster = $post_id ? get_the_post_thumbnail_url($post_id, 'medium_large') : '';
            if (!$poster) {
                $poster = plugin_dir_url(__FILE__) . 'assets/icons/movie.svg';
            }
            $title = $post_id ? get_the_title($post_id) : $r->title;
            $link = $r->movie_link ? esc_url($r->movie_link) : ($post_id ? get_permalink($post_id) : '#');
            $status = $this->request_status_label($r->status);

            $out .= '<article class="wup-published-card">';
            $out .= '<a class="wup-published-poster" href="' . esc_url($link) . '">';
            $out .= '<img src="' . esc_url($poster) . '" alt="' . esc_attr($title) . '" loading="lazy">';
            $out .= '<span class="wup-published-stamp">' . esc_html($status ?: 'منتشر شد') . '</span>';
            $out .= '</a>';
            $out .= '<div class="wup-published-info"><h3>' . esc_html($title) . '</h3>';
            $out .= '<span>' . esc_html(mysql2date('Y/m/d', $r->updated_at ?: $r->created_at)) . '</span>';
            if (!empty($r->description)) {
                $out .= '<p>' . esc_html(wp_trim_words($r->description, 10)) . '</p>';
            }
            if ($r->movie_link) {
                $out .= '<a class="wup-small-btn" href="' . esc_url($r->movie_link) . '">مشاهده</a>';
            }
            $out .= '</div></article>';
        }
        return $out;
    }

    private function request_movie_post_id($movie_link) {
        $movie_link = trim((string) $movie_link);
        if (!$movie_link) {
            return 0;
        }
        $post_id = url_to_postid($movie_link);
        if ($post_id) {
            return absint($post_id);
        }
        $path = wp_parse_url($movie_link, PHP_URL_PATH);
        if (!$path) {
            return 0;
        }
        $slug = basename(untrailingslashit($path));
        if (!$slug) {
            return 0;
        }
        $post = get_page_by_path(sanitize_title($slug), OBJECT, 'movie');
        return $post ? absint($post->ID) : 0;
    }

    private function request_status_label($status) {
        $map = array('pending' => 'در انتظار بررسی', 'review' => 'در حال بررسی', 'published' => 'منتشر شده', 'added' => 'اضافه شده', 'rejected' => 'رد شده');
        return isset($map[$status]) ? $map[$status] : $status;
    }

    private function tab_profile($uid) {
        $u = get_userdata($uid);
        $avatar_url = $this->get_user_avatar_url($uid, 'thumbnail') ?: get_avatar_url($uid, array('size' => 120));
        ob_start();
        ?>
        <h1>ویرایش مشخصات</h1>
        <div class="wup-card wup-profile-card">
            <form class="wup-form wup-profile-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wup_update_profile">
                <?php wp_nonce_field('wup_update_profile', self::NONCE); ?>

                <div class="wup-profile-avatar-box">
                    <div class="wup-profile-avatar-preview">
                        <img src="<?php echo esc_url($avatar_url); ?>" alt="<?php echo esc_attr($u->display_name ?: $u->user_login); ?>" data-wup-avatar-preview>
                    </div>
                    <div class="wup-profile-avatar-info">
                        <strong>تصویر پروفایل</strong>
                        <span>تصویر جدید را انتخاب کن؛ بعد از آپلود، خودکار روی پروفایل ست می‌شود.</span>
                        <label class="wup-avatar-upload-btn">
                            انتخاب تصویر
                            <input type="file" name="avatar" accept="image/*" data-wup-avatar-upload>
                        </label>
                        <div class="wup-upload-progress" data-wup-upload-progress><span></span></div>
                        <small data-wup-upload-status></small>
                    </div>
                </div>

                <div class="wup-profile-grid">
                    <label>نام نمایشی <input type="text" name="display_name" value="<?php echo esc_attr($u->display_name); ?>"></label>
                    <label>یوزرنیم نمایشی <input type="text" name="wup_username" value="<?php echo esc_attr(get_user_meta($uid, 'wup_username', true) ?: $u->user_login); ?>"></label>
                    <label>ایمیل <input type="email" name="email" value="<?php echo esc_attr($u->user_email); ?>"></label>
                    <label>شماره تلفن <input type="tel" name="phone" value="<?php echo esc_attr(get_user_meta($uid, 'wup_phone', true)); ?>"></label>
                    <label>سن <input type="number" name="age" value="<?php echo esc_attr(get_user_meta($uid, 'wup_age', true)); ?>"></label>
                    <label>تاریخ تولد <input type="date" name="birthdate" value="<?php echo esc_attr(get_user_meta($uid, 'wup_birthdate', true)); ?>"></label>
                    <label class="wup-profile-wide">رمز عبور جدید <input type="password" name="password" autocomplete="new-password"></label>
                </div>
                <button class="wup-btn" type="submit">ذخیره مشخصات</button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    private function tab_favorites($uid, $type) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT post_id FROM {$this->table('favorites')} WHERE user_id=%d AND fav_type=%s ORDER BY id DESC LIMIT 120", $uid, $type));
        $title = $type === 'article' ? 'مقاله‌های مورد علاقه' : ($type === 'playlist' ? 'لیست پخش مورد علاقه' : 'لیست فیلم‌های مورد علاقه');
        ob_start();
        echo '<h1>' . esc_html($title) . '</h1><div class="wup-card">';
        if (!$rows) {
            echo '<p class="wup-muted">هنوز موردی اضافه نشده است.</p>';
        } else {
            echo '<div class="wup-movie-grid">';
            foreach ($rows as $row) {
                $post = get_post($row->post_id);
                if (!$post) continue;
                echo $this->movie_card($post->ID);
            }
            echo '</div>';
        }
        echo '</div>';
        return ob_get_clean();
    }

    private function tab_comments($uid) {
        $comments = get_comments(array('user_id' => $uid, 'number' => 50, 'status' => 'all', 'orderby' => 'comment_date_gmt', 'order' => 'DESC'));
        ob_start();
        echo '<h1>نظرات من</h1><div class="wup-card">';
        if (!$comments) {
            echo '<p class="wup-muted">نظری ثبت نشده است.</p>';
        }
        foreach ($comments as $c) {
            $approved = (string) $c->comment_approved === '1';
            echo '<div class="wup-comment"><strong>' . esc_html(get_the_title($c->comment_post_ID)) . '</strong><p>' . esc_html(wp_trim_words($c->comment_content, 24)) . '</p><span>' . esc_html($approved ? 'تایید شده' : 'در انتظار تایید') . '</span>';
            if ($approved) {
                $replies = get_comments(array('post_id' => $c->comment_post_ID, 'parent' => $c->comment_ID, 'status' => 'approve', 'number' => 5, 'orderby' => 'comment_date_gmt', 'order' => 'ASC'));
                if ($replies) {
                    echo '<div class="wup-comment-replies"><b>پاسخ مدیر:</b>';
                    foreach ($replies as $reply) {
                        echo '<div class="wup-comment-reply"><p>' . esc_html(wp_trim_words($reply->comment_content, 30)) . '</p><small>' . esc_html(mysql2date('Y/m/d H:i', $reply->comment_date)) . '</small></div>';
                    }
                    echo '</div>';
                }
            }
            echo '</div>';
        }
        echo '</div>';
        return ob_get_clean();
    }

    private function tab_subscription($uid) {
        $sub = $this->get_active_subscription($uid);
        $days = $sub ? max(0, ceil((strtotime($sub->end_at) - current_time('timestamp')) / DAY_IN_SECONDS)) : 0;
        $total_days = $this->subscription_total_days($sub);
        $fill = $this->subscription_fill_percent($sub);
        $sub_role = $sub ? 'مشترک فعال وطن' : 'مشترک عادی';
        ob_start();
        ?>
        <h1>اشتراک</h1>
        <div class="wup-sub-hero wup-sub-app-hero wup-sub-hero-solo">
            <div class="wup-sub-liquid-card">
                <div class="wup-liquid-meter is-large" data-fill="<?php echo esc_attr($fill); ?>" style="--wup-fill:0%;">
                    <span><?php echo esc_html($days); ?></span>
                    <em>روز</em>
                </div>
                <strong><?php echo $sub ? 'فعال' : 'بدون اشتراک'; ?></strong>
                <span>روزهای باقی‌مانده اشتراک — <?php echo esc_html($sub_role); ?></span>
                <?php if ($total_days) : ?><small>از <?php echo esc_html($total_days); ?> روز اشتراک</small><?php endif; ?>
            </div>
        </div>
        <?php echo $this->quota_cards_html($uid); ?>
        <div class="wup-card"><h2>ثبت کد معرف و دریافت اشتراک رایگان</h2>
            <form class="wup-inline-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wup_apply_referral">
                <?php wp_nonce_field('wup_apply_referral', self::NONCE); ?>
                <input type="text" name="referral_code" placeholder="کد معرف">
                <button class="wup-btn">ثبت کد معرف</button>
            </form>
            <?php echo $this->referrals_list($uid); ?>
        </div>
        <div class="wup-card"><h2>لیست اشتراک‌ها و قیمت‌ها</h2><?php echo $this->plans_html(); ?></div>
        <?php
        return ob_get_clean();
    }

    private function referrals_list($uid) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('referrals')} WHERE referrer_id=%d ORDER BY id DESC LIMIT 50", $uid));
        if (!$rows) return '<p class="wup-muted">هنوز کاربری با کد شما ثبت نام نکرده است.</p>';
        $out = '<h3>افرادی که با کد شما ثبت نام کرده‌اند</h3><div class="wup-table"><table><tr><th>کاربر</th><th>پاداش</th><th>تاریخ</th></tr>';
        foreach ($rows as $r) {
            $u = get_userdata($r->referred_id);
            $out .= '<tr><td>' . esc_html($u ? $u->display_name : $r->referred_id) . '</td><td>' . esc_html($r->reward_days) . ' روز / ' . esc_html(number_format_i18n($r->reward_amount)) . ' تومان</td><td>' . esc_html(mysql2date('Y/m/d', $r->created_at)) . '</td></tr>';
        }
        return $out . '</table></div>';
    }

    public function shortcode_subscription_plans() {
        return '<div class="wup-wrap" dir="rtl">' . $this->plans_html() . '</div>';
    }

    private function subscription_quota_state($uid) {
        $sub = $this->get_active_subscription($uid);
        $state = array(
            'movie_request_quota' => 0,
            'movie_request_used' => 0,
            'movie_request_remaining' => 0,
            'referral_code_quota' => 0,
            'referral_code_used' => 0,
            'referral_code_remaining' => 0,
        );
        if (!$sub) {
            return $state;
        }
        $movie_quota = isset($sub->movie_request_quota) ? max(0, (int) $sub->movie_request_quota) : 0;
        $movie_used = isset($sub->movie_request_used) ? max(0, (int) $sub->movie_request_used) : 0;
        $ref_quota = isset($sub->referral_code_quota) ? max(0, (int) $sub->referral_code_quota) : 0;
        $ref_used = isset($sub->referral_code_used) ? max(0, (int) $sub->referral_code_used) : 0;
        return array(
            'movie_request_quota' => $movie_quota,
            'movie_request_used' => $movie_used,
            'movie_request_remaining' => max(0, $movie_quota - $movie_used),
            'referral_code_quota' => $ref_quota,
            'referral_code_used' => $ref_used,
            'referral_code_remaining' => max(0, $ref_quota - $ref_used),
        );
    }

    private function has_subscription_quota($uid, $type) {
        $q = $this->subscription_quota_state($uid);
        if ($type === 'movie_request') {
            return $q['movie_request_remaining'] > 0;
        }
        if ($type === 'referral_code') {
            return $q['referral_code_remaining'] > 0;
        }
        return false;
    }

    private function consume_subscription_quota($uid, $type) {
        $sub = $this->get_active_subscription($uid);
        if (!$sub) {
            return false;
        }
        global $wpdb;
        if ($type === 'movie_request') {
            $done = $wpdb->query($wpdb->prepare("UPDATE {$this->table('subscriptions')} SET movie_request_used=movie_request_used+1 WHERE id=%d AND movie_request_used < movie_request_quota", (int) $sub->id));
            return $done !== false && $done > 0 ? (int) $sub->id : 0;
        }
        if ($type === 'referral_code') {
            $done = $wpdb->query($wpdb->prepare("UPDATE {$this->table('subscriptions')} SET referral_code_used=referral_code_used+1 WHERE id=%d AND referral_code_used < referral_code_quota", (int) $sub->id));
            return $done !== false && $done > 0 ? (int) $sub->id : 0;
        }
        return 0;
    }

    private function restore_subscription_quota($subscription_id, $type) {
        global $wpdb;
        $subscription_id = absint($subscription_id);
        if (!$subscription_id) {
            return false;
        }
        if ($type === 'movie_request') {
            return false !== $wpdb->query($wpdb->prepare("UPDATE {$this->table('subscriptions')} SET movie_request_used=movie_request_used-1 WHERE id=%d AND movie_request_used > 0", $subscription_id));
        }
        if ($type === 'referral_code') {
            return false !== $wpdb->query($wpdb->prepare("UPDATE {$this->table('subscriptions')} SET referral_code_used=referral_code_used-1 WHERE id=%d AND referral_code_used > 0", $subscription_id));
        }
        return false;
    }

    private function quota_cards_html($uid) {
        $q = $this->subscription_quota_state($uid);
        return '<div class="wup-quota-cards"><div class="wup-quota-card"><strong>' . esc_html(number_format_i18n($q['movie_request_remaining'])) . '</strong><span>درخواست فیلم باقی‌مانده</span><small>مصرف شده: ' . esc_html(number_format_i18n($q['movie_request_used'])) . ' از ' . esc_html(number_format_i18n($q['movie_request_quota'])) . '</small></div><div class="wup-quota-card"><strong>' . esc_html(number_format_i18n($q['referral_code_remaining'])) . '</strong><span>کد معرفی باقی‌مانده</span><small>مصرف شده: ' . esc_html(number_format_i18n($q['referral_code_used'])) . ' از ' . esc_html(number_format_i18n($q['referral_code_quota'])) . '</small></div></div>';
    }

    private function custom_plan_price($months, $movie_requests, $referral_codes) {
        $s = $this->settings();
        $months = max(1, absint($months));
        $movie_requests = max(0, absint($movie_requests));
        $referral_codes = max(0, absint($referral_codes));
        return (int) (($months * absint($s['custom_month_price_toman'])) + ($movie_requests * absint($s['custom_movie_request_price_toman'])) + ($referral_codes * absint($s['custom_referral_code_price_toman'])));
    }

    private function custom_subscription_builder_html() {
        $s = $this->settings();
        $max_months = max(1, absint($s['custom_max_months']));
        $max_movies = max(0, absint($s['custom_max_movie_requests']));
        $max_refs = max(0, absint($s['custom_max_referral_codes']));
        $month_price = absint($s['custom_month_price_toman']);
        $movie_price = absint($s['custom_movie_request_price_toman']);
        $ref_price = absint($s['custom_referral_code_price_toman']);
        ob_start();
        ?>
        <div class="wup-custom-plan" data-month-price="<?php echo esc_attr($month_price); ?>" data-movie-price="<?php echo esc_attr($movie_price); ?>" data-ref-price="<?php echo esc_attr($ref_price); ?>">
            <div class="wup-custom-plan-head">
                <h3>اشتراک دلخواه</h3>
                <p>مدت اشتراک، تعداد درخواست فیلم و تعداد کد معرفی را خودتان انتخاب کنید.</p>
            </div>
            <div class="wup-custom-plan-grid">
                <label class="wup-custom-plan-row">
                    <span>مدت اشتراک</span>
                    <input type="range" min="1" max="<?php echo esc_attr($max_months); ?>" value="1" data-wup-custom-months>
                    <input type="number" min="1" max="<?php echo esc_attr($max_months); ?>" value="1" data-wup-custom-months-number>
                    <small><b data-wup-custom-months-out>1</b> ماه</small>
                </label>
                <label class="wup-custom-plan-row">
                    <span>درخواست فیلم</span>
                    <input type="range" min="0" max="<?php echo esc_attr($max_movies); ?>" value="0" data-wup-custom-movies>
                    <input type="number" min="0" max="<?php echo esc_attr($max_movies); ?>" value="0" data-wup-custom-movies-number>
                    <small><b data-wup-custom-movies-out>0</b> درخواست</small>
                </label>
                <label class="wup-custom-plan-row">
                    <span>درخواست کد معرفی فیلم یا سریال</span>
                    <input type="range" min="0" max="<?php echo esc_attr($max_refs); ?>" value="0" data-wup-custom-refs>
                    <input type="number" min="0" max="<?php echo esc_attr($max_refs); ?>" value="0" data-wup-custom-refs-number>
                    <small><b data-wup-custom-refs-out>0</b> کد</small>
                </label>
            </div>
            <div class="wup-custom-plan-foot">
                <span>جمع کل:</span>
                <strong><b data-wup-custom-total><?php echo esc_html(number_format_i18n($month_price)); ?></b> تومان</strong>
                <?php if (is_user_logged_in()) : ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="wup_buy_custom_plan">
                        <?php wp_nonce_field('wup_buy_custom_plan', self::NONCE); ?>
                        <input type="hidden" name="months" value="1" data-wup-custom-months-field>
                        <input type="hidden" name="movie_requests" value="0" data-wup-custom-movies-field>
                        <input type="hidden" name="referral_codes" value="0" data-wup-custom-refs-field>
                        <button class="wup-btn">خرید اشتراک دلخواه</button>
                    </form>
                <?php else : ?>
                    <a class="wup-btn" href="<?php echo esc_url(wp_login_url()); ?>">ورود و خرید</a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function plans_html() {
        global $wpdb;
        $plans = $wpdb->get_results("SELECT * FROM {$this->table('plans')} WHERE is_active=1 ORDER BY sort_order ASC, id ASC");
        ob_start();
        if ($plans) {
            echo '<div class="wup-plans">';
            foreach ($plans as $pl) {
                $final = $this->plan_final_price($pl);
                $plan_classes = 'wup-plan';
                if ((int) $pl->discount_percent > 0) {
                    $plan_classes .= ' has-discount';
                }
                echo '<div class="' . esc_attr($plan_classes) . '"><h3>' . esc_html($pl->title) . '</h3><strong>' . esc_html(number_format_i18n($final)) . ' تومان</strong><span>' . esc_html($pl->months) . ' ماه</span>';
                echo '<ul class="wup-plan-features"><li>' . esc_html(number_format_i18n((int) ($pl->movie_request_quota ?? 0))) . ' درخواست فیلم</li><li>' . esc_html(number_format_i18n((int) ($pl->referral_code_quota ?? 0))) . ' درخواست کد معرفی</li></ul>';
                if ((int) $pl->discount_percent > 0) echo '<em>' . esc_html($pl->discount_percent) . '% تخفیف</em>';
                if (is_user_logged_in()) {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_buy_plan"><input type="hidden" name="plan_id" value="' . esc_attr($pl->id) . '">';
                    wp_nonce_field('wup_buy_plan', self::NONCE);
                    echo '<button class="wup-btn">خرید اشتراک</button></form>';
                } else {
                    echo '<a class="wup-btn" href="' . esc_url(wp_login_url()) . '">ورود و خرید</a>';
                }
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo '<p class="wup-muted">اشتراک آماده‌ای تعریف نشده است.</p>';
        }
        echo $this->custom_subscription_builder_html();
        return ob_get_clean();
    }

    private function tab_tickets($uid) {
        global $wpdb;
        $tickets = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('tickets')} WHERE user_id=%d ORDER BY updated_at DESC LIMIT 60", $uid));
        $open_id = isset($_GET['ticket_id']) ? absint($_GET['ticket_id']) : 0;
        ob_start();
        ?>
        <h1>تیکت پشتیبانی</h1>
        <div class="wup-card">
            <h2>ارسال تیکت</h2>
            <form class="wup-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wup_ticket_create">
                <?php wp_nonce_field('wup_ticket_create', self::NONCE); ?>
                <label>موضوع <input type="text" name="subject" required></label>
                <label>دپارتمان <select name="department"><option value="general">عمومی</option><option value="technical">فنی</option><option value="subscription">اشتراک و پرداخت</option><option value="content">فیلم و محتوا</option><option value="income">صندوق درآمد</option></select></label>
                <label>اولویت <select name="priority"><option value="normal">معمولی</option><option value="high">مهم</option><option value="urgent">فوری</option></select></label>
                <label>متن پیام <textarea name="message" rows="5" required></textarea></label>
                <button class="wup-btn">ارسال تیکت</button>
            </form>
        </div>
        <div class="wup-card"><h2>لیست تیکت‌ها</h2>
        <?php
        if (!$tickets) echo '<p class="wup-muted">تیکتی وجود ندارد.</p>';
        foreach ($tickets as $t) {
            echo '<div class="wup-ticket-row"><a href="' . esc_url(add_query_arg(array('wup_tab' => 'tickets', 'ticket_id' => $t->id))) . '"><strong>' . esc_html($t->subject) . '</strong><span>' . esc_html($this->ticket_department_label($t->department ?? 'general')) . '</span><span>' . esc_html($this->ticket_priority_label($t->priority)) . '</span><span>' . esc_html($this->ticket_status_label($t->status)) . '</span></a></div>';
        }
        echo '</div>';
        if ($open_id) echo $this->ticket_thread($uid, $open_id);
        return ob_get_clean();
    }

    private function ticket_thread($uid, $ticket_id) {
        global $wpdb;
        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('tickets')} WHERE id=%d AND user_id=%d", $ticket_id, $uid));
        if (!$ticket) return '';
        $messages = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('ticket_messages')} WHERE ticket_id=%d ORDER BY id ASC", $ticket_id));
        ob_start();
        echo '<div class="wup-card"><h2>' . esc_html($ticket->subject) . '</h2><div class="wup-thread">';
        foreach ($messages as $m) {
            echo '<div class="wup-msg ' . ($m->is_admin ? 'is-admin' : 'is-user') . '"><p>' . nl2br(esc_html($m->message)) . '</p><span>' . esc_html(mysql2date('Y/m/d H:i', $m->created_at)) . '</span></div>';
        }
        echo '</div><form class="wup-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_ticket_reply"><input type="hidden" name="ticket_id" value="' . esc_attr($ticket_id) . '">';
        wp_nonce_field('wup_ticket_reply', self::NONCE);
        echo '<label>پاسخ<textarea name="message" rows="4" required></textarea></label><button class="wup-btn">ارسال پاسخ</button></form></div>';
        return ob_get_clean();
    }

    private function tab_latest($uid) {
        return '<h1>آخرین فیلم‌های ارسال شده</h1><div class="wup-card">' . $this->latest_movies_grid(18) . '</div>';
    }

    private function latest_movies_grid($limit) {
        $q = new WP_Query(array('post_type' => 'movie', 'post_status' => 'publish', 'posts_per_page' => $limit, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true));
        if (!$q->have_posts()) return '<p class="wup-muted">فیلمی پیدا نشد.</p>';
        $out = '<div class="wup-movie-grid">';
        while ($q->have_posts()) { $q->the_post(); $out .= $this->movie_card(get_the_ID()); }
        wp_reset_postdata();
        return $out . '</div>';
    }

    private function movie_card($post_id) {
        $img = get_the_post_thumbnail_url($post_id, 'medium_large');
        if (!$img) $img = plugin_dir_url(__FILE__) . 'assets/icons/movie.svg';
        return '<a class="wup-movie-card" href="' . esc_url(get_permalink($post_id)) . '"><img src="' . esc_url($img) . '" alt=""><strong>' . esc_html(get_the_title($post_id)) . '</strong></a>';
    }

    private function tab_income($uid) {
        global $wpdb;

        $uid = absint($uid);
        $income = $this->get_income($uid);
        $ref_code = get_user_meta($uid, 'wup_ref_code', true);

        $links = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table('income_links')} WHERE user_id=%d ORDER BY id DESC LIMIT 40",
            $uid
        ));

        $withdrawals = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table('income_events')} WHERE referrer_id=%d AND event_type='cashout_request' ORDER BY id DESC LIMIT 20",
            $uid
        ));

        ob_start();
        ?>
        <h1>صندوق درآمد</h1>

        <div class="wup-stats wup-income-stats">
            <div>
                <strong><?php echo esc_html(number_format_i18n((int) $income->balance_toman)); ?></strong>
                <span>موجودی قابل برداشت / تومان</span>
            </div>
        </div>

        <div class="wup-card wup-income-card">
            <h2>کد معرف شما</h2>
            <p class="wup-muted">این کد یا لینک را برای دوستانتان بفرستید؛ با ثبت‌نام آن‌ها از طریق آن، اشتراک رایگان می‌گیرند و شما پاداش دریافت می‌کنید.</p>
            <div class="wup-inline-form">
                <input class="wup-copy-input" readonly value="<?php echo esc_attr($ref_code); ?>">
                <input class="wup-copy-input" readonly value="<?php echo esc_url(add_query_arg('ref', $ref_code, $this->auth_url())); ?>">
            </div>
            <?php echo $this->referrals_list($uid); ?>
        </div>

        <div class="wup-card wup-income-card">
            <h2>درخواست برداشت</h2>
            <form class="wup-inline-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wup_cashout">
                <?php wp_nonce_field('wup_cashout', self::NONCE); ?>
                <input type="number" name="amount" min="1" max="<?php echo esc_attr((int) $income->balance_toman); ?>" placeholder="مبلغ برداشت به تومان" required>
                <input type="text" name="payout_account" minlength="16" maxlength="34" inputmode="text" dir="ltr" placeholder="شماره کارت یا شبا" required>
                <button class="wup-btn" type="submit">ثبت درخواست برداشت</button>
            </form>
            <p class="wup-muted">درخواست‌های برداشت بعد از بررسی مدیر پرداخت می‌شوند.</p>
        </div>

        <?php echo $this->quota_cards_html($uid); ?>
        <div class="wup-card wup-income-card">
            <h2>درخواست کد معرفی فیلم یا سریال</h2>
            <form class="wup-inline-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wup_generate_income_link">
                <?php wp_nonce_field('wup_generate_income_link', self::NONCE); ?>
                <div class="wup-movie-search-wrap">
                    <input type="text" class="wup-movie-search-input" autocomplete="off" placeholder="نام فیلم یا سریال را تایپ کنید…">
                    <input type="hidden" name="post_id" class="wup-movie-search-id" required>
                    <div class="wup-movie-search-results"></div>
                </div>
                <button class="wup-btn" type="submit">ساخت لینک</button>
            </form>
        </div>

        <div class="wup-card wup-income-card">
            <h2>لیست فیلم‌های معرفی شده</h2>
            <?php echo $this->income_links_table($links); ?>
        </div>

        <div class="wup-card wup-income-card">
            <h2>درخواست‌های برداشت من</h2>
            <?php echo $this->income_withdrawals_table($withdrawals); ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function income_links_table($links) {
        if (!$links) return '<p class="wup-muted">لینکی ساخته نشده است.</p>';
        $out = '<div class="wup-table"><table><tr><th>فیلم</th><th>لینک</th><th>کلیک</th><th>ثبت‌نام/ورود</th><th>تماشای کامل تایید شده</th><th>درآمد</th></tr>';
        foreach ($links as $l) {
            $url = add_query_arg('wup_refmovie', rawurlencode($l->code), get_permalink($l->post_id));
            $out .= '<tr><td>' . esc_html(get_the_title($l->post_id)) . '</td><td><input class="wup-copy-input" readonly value="' . esc_attr($url) . '"></td><td>' . esc_html($l->clicks) . '</td><td>' . esc_html($l->registered_views) . '</td><td>' . esc_html($l->completed_views) . '</td><td>' . esc_html(number_format_i18n($l->earning_toman)) . '</td></tr>';
        }
        return $out . '</table></div>';
    }

    private function income_withdrawals_table($withdrawals) {
        if (empty($withdrawals)) {
            return '<p class="wup-muted">هنوز درخواست برداشتی ثبت نکرده‌اید.</p>';
        }

        $status_labels = array(
            'pending'  => 'در انتظار بررسی',
            'paid'     => 'پرداخت شد',
            'rejected' => 'رد شد',
            'approved' => 'تایید شده',
        );

        $out = '<div class="wup-table wup-withdrawals-table"><table><tr><th>مبلغ</th><th>شماره کارت / شبا</th><th>وضعیت</th><th>تاریخ</th></tr>';
        foreach ($withdrawals as $w) {
            $meta = $this->income_event_meta($w);
            $account = !empty($meta['payout_account']) ? $meta['payout_account'] : '—';
            $status = isset($status_labels[$w->status]) ? $status_labels[$w->status] : $w->status;
            $out .= '<tr><td>' . esc_html(number_format_i18n((int) $w->amount_toman)) . ' تومان</td><td dir="ltr">' . esc_html($account) . '</td><td>' . esc_html($status) . '</td><td>' . esc_html(mysql2date('Y/m/d H:i', $w->created_at)) . '</td></tr>';
        }
        return $out . '</table></div>';
    }

    private function panel_fonts() {
        return array(
            'default' => 'پیش‌فرض قالب',
            'system'  => 'فونت سیستمی',
            'tahoma'  => 'Tahoma',
            'segoe'   => 'Segoe UI',
            'serif'   => 'Serif',
        );
    }

    private function panel_icon_styles() {
        return array(
            'default' => 'پیش‌فرض فعلی',
            'sty1'    => 'استایل ۱',
            'sty2'    => 'استایل ۲',
            'sty3'    => 'استایل ۳',
            'sty4'    => 'استایل ۴',
            'sty5'    => 'استایل ۵',
            'sty6'    => 'استایل ۶',
        );
    }

    private function valid_panel_icon_style($style) {
        $style = sanitize_key((string) $style);
        return array_key_exists($style, $this->panel_icon_styles()) ? $style : 'default';
    }

    private function user_panel_icon_style($uid = 0) {
        $uid = $uid ? absint($uid) : (is_user_logged_in() ? get_current_user_id() : 0);
        if (!$uid) {
            return 'default';
        }
        return $this->valid_panel_icon_style(get_user_meta($uid, 'wup_panel_icon_style', true) ?: 'default');
    }

    private function panel_icon_names() {
        return array('article','comment','dashboard','gift','heart-filled','heart','income','login','logout','movie','play','request','search','settings','subscription','ticket','user');
    }

    private function panel_icon_payload($style = 'default') {
        $style = $this->valid_panel_icon_style($style);
        $icons = array();
        foreach ($this->panel_icon_names() as $icon_name) {
            $icons[$icon_name] = $this->icon($icon_name, 0, $style);
        }
        return $icons;
    }

    private function tab_customize($uid) {
        $bg_image = get_user_meta($uid, 'wup_panel_bg_image', true);
        $font = get_user_meta($uid, 'wup_panel_font', true) ?: 'default';
        $text_color = get_user_meta($uid, 'wup_panel_text', true) ?: '#ffffff';
        $icon_style = get_user_meta($uid, 'wup_panel_icon_style', true) ?: 'default';
        if (!array_key_exists($icon_style, $this->panel_icon_styles())) {
            $icon_style = 'default';
        }
        ob_start();
        ?>
        <h1>شخصی‌سازی پنل کاربری</h1>

        <div class="wup-card wup-customize-card">
            <h2>ظاهر نوشته‌ها</h2>
            <p class="wup-muted">در این بخش رنگ نوشته‌ها، فونت و استایل آیکون‌های پنل را تنظیم می‌کنید.</p>
            <form class="wup-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wup_save_personalization">
                <?php wp_nonce_field('wup_save_personalization', self::NONCE); ?>

                <div class="wup-personalize-colors is-single">
                    <label class="wup-color-field">
                        <span>رنگ فونت پنل</span>
                        <input type="color" name="text" value="<?php echo esc_attr($text_color); ?>">
                    </label>
                </div>

                <label>فونت پنل کاربری
                    <select name="font">
                        <?php foreach ($this->panel_fonts() as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($font, $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <input type="hidden" name="icon_style" data-wup-icon-style-select value="<?php echo esc_attr($icon_style); ?>">

                <div class="wup-icon-style-grid" data-wup-icon-style-grid>
                    <?php foreach ($this->panel_icon_styles() as $key => $label) : ?>
                        <button type="button" class="wup-icon-style-option <?php echo $icon_style === $key ? 'is-active' : ''; ?>" data-wup-icon-style-option="<?php echo esc_attr($key); ?>">
                            <span class="wup-icon-style-title"><?php echo esc_html($label); ?></span>
                            <span class="wup-icon-style-preview">
                                <?php echo $this->icon('dashboard', $uid, $key); ?>
                                <?php echo $this->icon('movie', $uid, $key); ?>
                                <?php echo $this->icon('heart', $uid, $key); ?>
                                <?php echo $this->icon('ticket', $uid, $key); ?>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <button class="wup-btn" type="submit">ذخیره تغییرات</button>
            </form>
        </div>

        <div class="wup-card wup-customize-card" data-wup-bg-box>
            <h2>تصویر پس‌زمینه پنل</h2>
            <p class="wup-muted">تصویری آپلود کنید تا به‌صورت محوشده پشت پنل نمایش داده شود. آپلود به‌صورت زنده انجام می‌شود.</p>

            <div class="wup-bg-preview <?php echo $bg_image ? 'has-image' : 'is-empty'; ?>" data-wup-bg-preview>
                <?php if ($bg_image) : ?>
                    <img src="<?php echo esc_url($bg_image); ?>" alt="">
                <?php else : ?>
                    <span>هنوز تصویری انتخاب نشده است</span>
                <?php endif; ?>
            </div>

            <div class="wup-bg-actions">
                <label class="wup-bg-upload-btn">
                    انتخاب و آپلود تصویر
                    <input type="file" data-wup-bg-upload accept="image/png,image/jpeg,image/webp">
                </label>

                <button
                    type="button"
                    class="wup-bg-remove-btn <?php echo $bg_image ? '' : 'is-hidden'; ?>"
                    data-wup-remove-bg
                >
                    حذف تصویر پس‌زمینه
                </button>
            </div>

            <div class="wup-upload-progress wup-bg-upload-progress" data-wup-bg-upload-progress>
                <span></span>
            </div>
            <small class="wup-upload-status" data-wup-bg-upload-status></small>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_submit_request() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_submit_request', self::NONCE);
        $uid = get_current_user_id();
        $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $description = sanitize_textarea_field(wp_unslash($_POST['description'] ?? ''));
        $director = sanitize_text_field(wp_unslash($_POST['director'] ?? ''));
        $release_year = absint($_POST['release_year'] ?? 0);
        $current_year = (int) gmdate('Y') + 2;
        if ($title === '' || $description === '' || $release_year < 1888 || $release_year > $current_year) {
            $this->redirect_back(array('wup_msg' => 'request_required'));
        }
        $subscription_id = $this->consume_subscription_quota($uid, 'movie_request');
        if (!$subscription_id) {
            $this->redirect_back(array('wup_msg' => 'movie_request_quota_bad'));
        }
        global $wpdb;
        $now = current_time('mysql');
        $ok = $wpdb->insert($this->table('requests'), array(
            'user_id' => $uid,
            'title' => $title,
            'description' => $description,
            'director' => $director,
            'release_year' => $release_year,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if (!$ok) {
            $this->restore_subscription_quota($subscription_id, 'movie_request');
        }
        $this->redirect_back(array('wup_msg' => $ok ? 'request_ok' : 'bad'));
    }

    public function handle_edit_request() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_edit_request', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $wpdb->update($this->table('requests'), array('title' => sanitize_text_field(wp_unslash($_POST['title'] ?? '')), 'updated_at' => current_time('mysql')), array('id' => $id, 'user_id' => get_current_user_id()), array('%s','%s'), array('%d','%d'));
        $this->redirect_back(array('wup_msg' => 'saved'));
    }

    public function ajax_upload_avatar() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'ابتدا وارد شوید.'), 403);
        }
        check_ajax_referer('wup_ajax', 'nonce');

        if (empty($_FILES['avatar']) || empty($_FILES['avatar']['name'])) {
            wp_send_json_error(array('message' => 'فایلی انتخاب نشده است.'), 400);
        }

        $uid = get_current_user_id();
        $uploaded = $this->handle_custom_avatar_file($_FILES['avatar'], $uid);
        if (is_wp_error($uploaded)) {
            wp_send_json_error(array('message' => $uploaded->get_error_message()), 400);
        }

        wp_send_json_success(array(
            'url' => esc_url_raw($uploaded['url']),
            'message' => 'تصویر پروفایل با موفقیت آپلود شد.',
        ));
    }

    public function handle_update_profile() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_update_profile', self::NONCE);
        $uid = get_current_user_id();
        $data = array('ID' => $uid);
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $phone = isset($_POST['phone']) ? preg_replace('/\D+/', '', sanitize_text_field(wp_unslash($_POST['phone']))) : '';
        $password = !empty($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';

        if ($phone !== '' && !preg_match('/^09\d{9}$/', $phone)) {
            $this->redirect_back(array('wup_msg' => 'phone_invalid'));
        }
        if ($phone !== '') {
            $phone_users = get_users(array('meta_key' => 'wup_phone', 'meta_value' => $phone, 'number' => 2, 'fields' => 'ID'));
            foreach ($phone_users as $phone_user_id) {
                if ((int) $phone_user_id !== $uid) {
                    $this->redirect_back(array('wup_msg' => 'phone_exists'));
                }
            }
        }
        if ($email !== '') {
            if (!is_email($email)) {
                $this->redirect_back(array('wup_msg' => 'profile_error'));
            }
            $email_user_id = email_exists($email);
            if ($email_user_id && (int) $email_user_id !== $uid) {
                $this->redirect_back(array('wup_msg' => 'email_exists'));
            }
            $data['user_email'] = $email;
        }
        if ($password !== '') {
            if (!$this->password_is_strong($password)) {
                $this->redirect_back(array('wup_msg' => 'password_weak'));
            }
            $data['user_pass'] = $password;
        }
        if (isset($_POST['display_name'])) {
            $data['display_name'] = sanitize_text_field(wp_unslash($_POST['display_name']));
        }

        $updated = wp_update_user($data);
        if (is_wp_error($updated)) {
            $this->redirect_back(array('wup_msg' => 'profile_error'));
        }
        update_user_meta($uid, 'wup_username', sanitize_text_field(wp_unslash($_POST['wup_username'] ?? '')));
        update_user_meta($uid, 'wup_phone', $phone);
        update_user_meta($uid, 'billing_phone', $phone);
        update_user_meta($uid, 'wup_age', absint($_POST['age'] ?? 0));
        update_user_meta($uid, 'wup_birthdate', sanitize_text_field(wp_unslash($_POST['birthdate'] ?? '')));
        if (!empty($_FILES['avatar']['name'])) {
            $avatar = $this->handle_custom_avatar_file($_FILES['avatar'], $uid);
            if (is_wp_error($avatar)) {
                $this->redirect_back(array('wup_msg' => 'avatar_upload_failed'));
            }
        }
        $this->redirect_back(array('wup_msg' => 'saved'));
    }

    public function handle_ticket_create() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_ticket_create', self::NONCE);
        global $wpdb;
        $now = current_time('mysql');
        $uid = get_current_user_id();
        $subject = sanitize_text_field(wp_unslash($_POST['subject'] ?? ''));
        $message = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        if ($subject === '' || $message === '') {
            $this->redirect_back(array('wup_msg' => 'ticket_bad'));
        }
        $created = $wpdb->insert($this->table('tickets'), array('user_id' => $uid, 'subject' => $subject, 'department' => $this->sanitize_ticket_department($_POST['department'] ?? 'general'), 'priority' => $this->sanitize_ticket_priority($_POST['priority'] ?? 'normal'), 'status' => 'open', 'created_at' => $now, 'updated_at' => $now));
        $ticket_id = $wpdb->insert_id;
        if (!$created || !$ticket_id) {
            $this->redirect_back(array('wup_msg' => 'ticket_bad'));
        }
        $message_created = $wpdb->insert($this->table('ticket_messages'), array('ticket_id' => $ticket_id, 'user_id' => $uid, 'message' => $message, 'is_admin' => 0, 'created_at' => $now));
        if (!$message_created) {
            $wpdb->delete($this->table('tickets'), array('id' => $ticket_id, 'user_id' => $uid), array('%d', '%d'));
            $this->redirect_back(array('wup_msg' => 'ticket_bad'));
        }
        wp_safe_redirect(add_query_arg(array('wup_tab' => 'tickets', 'wup_msg' => 'ticket_ok', 'ticket_id' => $ticket_id), $this->panel_url())); exit;
    }

    public function handle_ticket_reply() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_ticket_reply', self::NONCE);
        global $wpdb;
        $ticket_id = absint($_POST['ticket_id'] ?? 0);
        $message = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        $own = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table('tickets')} WHERE id=%d AND user_id=%d AND status!='closed'", $ticket_id, get_current_user_id()));
        if (!$own || $message === '') wp_die('Forbidden');
        $now = current_time('mysql');
        $reply_created = $wpdb->insert($this->table('ticket_messages'), array('ticket_id' => $ticket_id, 'user_id' => get_current_user_id(), 'message' => $message, 'is_admin' => 0, 'created_at' => $now));
        if (!$reply_created) {
            $this->redirect_back(array('wup_msg' => 'ticket_bad'));
        }
        $wpdb->update($this->table('tickets'), array('status' => 'open', 'updated_at' => $now), array('id' => $ticket_id));
        wp_safe_redirect(add_query_arg(array('wup_tab' => 'tickets', 'wup_msg' => 'reply_ok', 'ticket_id' => $ticket_id), $this->panel_url())); exit;
    }

    public function handle_apply_referral() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_apply_referral', self::NONCE);
        $ok = $this->apply_referral_code(get_current_user_id(), sanitize_text_field(wp_unslash($_POST['referral_code'] ?? '')), true);
        $this->redirect_back(array('wup_msg' => $ok ? 'ref_ok' : 'ref_bad'));
    }

    private function validate_referral_code_for_signup($code) {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return true;
        }
        $users = get_users(array(
            'meta_key'   => 'wup_ref_code',
            'meta_value' => $code,
            'number'     => 1,
            'fields'     => 'ID',
        ));
        if (empty($users[0])) {
            return false;
        }
        return $this->referrer_can_reward((int) $users[0]);
    }

    private function apply_referral_code($user_id, $code, $give_free) {
        global $wpdb;
        $code = strtoupper(trim((string) $code));
        if (!$code || get_user_meta($user_id, 'wup_ref_applied', true)) return false;
        $users = get_users(array('meta_key' => 'wup_ref_code', 'meta_value' => $code, 'number' => 1, 'fields' => 'ID'));
        if (empty($users[0]) || (int) $users[0] === (int) $user_id) return false;
        $referrer_id = (int) $users[0];
        if (!$this->referrer_can_reward($referrer_id)) return false;
        $settings = $this->settings();
        $days = max(0, absint($settings['free_referral_days']));
        $amount = max(0, absint($settings['referrer_signup_reward']));
        $inserted = $wpdb->insert($this->table('referrals'), array('referrer_id' => $referrer_id, 'referred_id' => $user_id, 'referral_code' => $code, 'reward_days' => $days, 'reward_amount' => $amount, 'status' => 'registered', 'created_at' => current_time('mysql')));
        if (!$inserted) {
            return false;
        }
        update_user_meta($user_id, 'wup_ref_applied', $code);
        if ($give_free && $days > 0) {
            $this->grant_subscription($user_id, 0, $days, 0, 'referral_free', null);
        }
        if ($amount > 0) {
            $this->add_income($referrer_id, $amount, 'referral_signup', null, $user_id, null);
        }
        return true;
    }

    private function referrer_can_reward($uid) {
        $settings = $this->settings();
        $required = absint($settings['free_referral_plan_id']);
        $sub = $this->get_active_subscription($uid);
        if (!$sub) return false;
        if ($required && (int) $sub->plan_id !== $required) return false;
        return true;
    }

    private function plan_final_price($plan) {
        $price = (int) $plan->price_toman;
        $discount = min(100, max(0, (int) $plan->discount_percent));
        return (int) round($price - ($price * $discount / 100));
    }

    public function handle_buy_plan() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_buy_plan', self::NONCE);
        global $wpdb;
        $plan_id = absint($_POST['plan_id'] ?? 0);
        $plan = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('plans')} WHERE id=%d AND is_active=1", $plan_id));
        if (!$plan) $this->redirect_back(array('wup_msg' => 'payment_bad'));
        $amount_toman = $this->plan_final_price($plan);
        if ($amount_toman <= 0) {
            $this->redirect_back(array('wup_msg' => 'payment_bad'));
        }
        $meta = array(
            'package_type' => 'fixed_plan',
            'months' => (int) $plan->months,
            'movie_request_quota' => (int) ($plan->movie_request_quota ?? 0),
            'referral_code_quota' => (int) ($plan->referral_code_quota ?? 0),
        );
        $this->create_payment_and_redirect($plan_id, $amount_toman, 'خرید اشتراک وطن فیلم', $meta);
    }

    public function handle_buy_custom_plan() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_buy_custom_plan', self::NONCE);
        $s = $this->settings();
        $months = min(max(1, absint($_POST['months'] ?? 1)), max(1, absint($s['custom_max_months'])));
        $movie_requests = min(max(0, absint($_POST['movie_requests'] ?? 0)), max(0, absint($s['custom_max_movie_requests'])));
        $referral_codes = min(max(0, absint($_POST['referral_codes'] ?? 0)), max(0, absint($s['custom_max_referral_codes'])));
        $amount_toman = $this->custom_plan_price($months, $movie_requests, $referral_codes);
        if ($amount_toman <= 0) {
            $this->redirect_back(array('wup_msg' => 'payment_bad'));
        }
        $meta = array(
            'package_type' => 'custom_plan',
            'months' => $months,
            'movie_request_quota' => $movie_requests,
            'referral_code_quota' => $referral_codes,
            'month_price_toman' => absint($s['custom_month_price_toman']),
            'movie_request_price_toman' => absint($s['custom_movie_request_price_toman']),
            'referral_code_price_toman' => absint($s['custom_referral_code_price_toman']),
        );
        $this->create_payment_and_redirect(0, $amount_toman, 'خرید اشتراک دلخواه وطن فیلم', $meta);
    }

    private function create_payment_and_redirect($plan_id, $amount_toman, $description, $meta = array()) {
        global $wpdb;
        $amount_toman = max(0, absint($amount_toman));
        $amount_rial = $amount_toman * 10;
        $settings = $this->settings();
        $gateway = in_array($settings['active_gateway'], array('zibal', 'zarinpal'), true) ? $settings['active_gateway'] : 'zibal';
        $payment_created = $wpdb->insert($this->table('payments'), array(
            'user_id' => get_current_user_id(),
            'plan_id' => absint($plan_id),
            'amount_toman' => $amount_toman,
            'amount_rial' => $amount_rial,
            'gateway' => $gateway,
            'status' => 'pending',
            'meta' => wp_json_encode($meta),
            'created_at' => current_time('mysql'),
        ));
        $payment_id = $wpdb->insert_id;
        if (!$payment_created || !$payment_id) {
            $this->redirect_back(array('wup_msg' => 'payment_bad'));
        }

        if ($gateway === 'zarinpal') {
            $callback = add_query_arg(array('action' => 'wup_zarinpal_callback', 'pid' => $payment_id), admin_url('admin-post.php'));
            $authority = $this->zarinpal_request($amount_rial, $callback, $description);
            if (!$authority) {
                $wpdb->update($this->table('payments'), array('status' => 'failed'), array('id' => $payment_id));
                $this->redirect_back(array('wup_msg' => 'payment_bad'));
            }
            $track_saved = $wpdb->update($this->table('payments'), array('track_id' => $authority), array('id' => $payment_id));
            if ($track_saved !== 1) {
                $wpdb->update($this->table('payments'), array('status' => 'failed'), array('id' => $payment_id));
                $this->redirect_back(array('wup_msg' => 'payment_bad'));
            }
            wp_safe_redirect($this->zarinpal_redirect_url($authority));
            exit;
        }

        $callback = add_query_arg(array('action' => 'wup_zibal_callback', 'pid' => $payment_id), admin_url('admin-post.php'));
        $res = $this->zibal_request($payment_id, $amount_rial, $callback);
        if (!$res || empty($res['trackId'])) {
            $wpdb->update($this->table('payments'), array('status' => 'failed', 'meta' => wp_json_encode(array('package' => $meta, 'gateway_response' => $res))), array('id' => $payment_id));
            $this->redirect_back(array('wup_msg' => 'payment_bad'));
        }
        $track = sanitize_text_field($res['trackId']);
        $track_saved = $wpdb->update($this->table('payments'), array('track_id' => $track, 'zibal_result' => $res['result'], 'meta' => wp_json_encode(array('package' => $meta, 'gateway_response' => $res))), array('id' => $payment_id));
        if ($track_saved !== 1) {
            $wpdb->update($this->table('payments'), array('status' => 'failed'), array('id' => $payment_id));
            $this->redirect_back(array('wup_msg' => 'payment_bad'));
        }
        wp_safe_redirect('https://gateway.zibal.ir/start/' . rawurlencode($track));
        exit;
    }

    private function payment_package_meta($payment) {
        $meta = array();
        if (!empty($payment->meta)) {
            $decoded = json_decode($payment->meta, true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }
        if (isset($meta['package']) && is_array($meta['package'])) {
            return $meta['package'];
        }
        return $meta;
    }

    private function grant_payment_package($payment, $plan) {
        if (!$payment) {
            return false;
        }
        $meta = $this->payment_package_meta($payment);
        if (!empty($meta['package_type']) && $meta['package_type'] === 'fixed_plan') {
            $months = max(1, absint($meta['months'] ?? 1));
            $movie_requests = max(0, absint($meta['movie_request_quota'] ?? 0));
            $referral_codes = max(0, absint($meta['referral_code_quota'] ?? 0));
            return $this->grant_subscription($payment->user_id, absint($payment->plan_id), $months * 30, 0, 'purchase', $payment->id, $movie_requests, $referral_codes);
        }
        if (!empty($meta['package_type']) && $meta['package_type'] === 'custom_plan') {
            $months = max(1, absint($meta['months'] ?? 1));
            $movie_requests = max(0, absint($meta['movie_request_quota'] ?? 0));
            $referral_codes = max(0, absint($meta['referral_code_quota'] ?? 0));
            return $this->grant_subscription($payment->user_id, 0, $months * 30, 0, 'custom_purchase', $payment->id, $movie_requests, $referral_codes);
        }
        if ($plan) {
            return $this->grant_subscription($payment->user_id, $plan->id, (int) $plan->months * 30, 0, 'purchase', $payment->id, (int) ($plan->movie_request_quota ?? 0), (int) ($plan->referral_code_quota ?? 0));
        }
        return false;
    }

    private function finalize_verified_payment($payment, $verification, $reference, $result_code) {
        global $wpdb;
        if (!$payment || empty($payment->id)) {
            return false;
        }

        $claimed = $wpdb->query($wpdb->prepare(
            "UPDATE {$this->table('payments')} SET status='processing' WHERE id=%d AND status='pending'",
            (int) $payment->id
        ));

        if ($claimed !== 1) {
            $current_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM {$this->table('payments')} WHERE id=%d", (int) $payment->id));
            return $current_status === 'paid';
        }

        $plan = $payment->plan_id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('plans')} WHERE id=%d", (int) $payment->plan_id)) : null;
        $granted = $this->grant_payment_package($payment, $plan);
        $audit_meta = array(
            'package' => $this->payment_package_meta($payment),
            'gateway_response' => is_array($verification) ? $verification : array(),
        );

        if ($granted) {
            $wpdb->update(
                $this->table('payments'),
                array(
                    'status' => 'paid',
                    'track_id' => sanitize_text_field((string) $reference),
                    'zibal_result' => sanitize_text_field((string) $result_code),
                    'meta' => wp_json_encode($audit_meta),
                    'paid_at' => current_time('mysql'),
                ),
                array('id' => (int) $payment->id, 'status' => 'processing')
            );
            return true;
        }

        $wpdb->update(
            $this->table('payments'),
            array('status' => 'failed', 'meta' => wp_json_encode($audit_meta)),
            array('id' => (int) $payment->id, 'status' => 'processing')
        );
        return false;
    }

    private function zibal_request($order_id, $amount_rial, $callback) {
        $settings = $this->settings();
        $merchant = $settings['zibal_sandbox'] === 'yes' ? 'zibal' : trim($settings['zibal_merchant']);
        if (!$merchant) return false;
        $body = array('merchant' => $merchant, 'amount' => (int) $amount_rial, 'callbackUrl' => $callback, 'orderId' => (string) $order_id, 'description' => 'خرید اشتراک وطن فیلم');
        return $this->zibal_post(array('https://gateway.zibal.ir/v1/request', 'https://gateway.zibal.io/v1/request'), $body);
    }

    private function zibal_verify($track_id) {
        $settings = $this->settings();
        $merchant = $settings['zibal_sandbox'] === 'yes' ? 'zibal' : trim($settings['zibal_merchant']);
        if (!$merchant) return false;
        return $this->zibal_post(array('https://gateway.zibal.ir/v1/verify', 'https://gateway.zibal.io/v1/verify'), array('merchant' => $merchant, 'trackId' => $track_id));
    }

    private function zibal_post($urls, $body) {
        foreach ($urls as $url) {
            $response = wp_safe_remote_post($url, array('timeout' => 20, 'redirection' => 0, 'sslverify' => true, 'headers' => array('Content-Type' => 'application/json'), 'body' => wp_json_encode($body)));
            if (!is_wp_error($response)) {
                $code = wp_remote_retrieve_response_code($response);
                $raw = wp_remote_retrieve_body($response);
                $json = json_decode($raw, true);
                if ($code >= 200 && $code < 300 && is_array($json)) return $json;
            }
        }
        return false;
    }

    public function handle_zibal_callback() {
        global $wpdb;
        $pid = absint($_GET['pid'] ?? 0);
        $success = sanitize_text_field(wp_unslash($_GET['success'] ?? ''));
        $track_id = sanitize_text_field(wp_unslash($_GET['trackId'] ?? ''));
        $payment = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('payments')} WHERE id=%d", $pid));
        if (!$payment || $payment->gateway !== 'zibal') {
            wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
        }
        if ($payment->status === 'paid') {
            wp_safe_redirect(add_query_arg(array('wup_msg' => 'payment_ok', 'wup_tab' => 'subscription'), $this->panel_url())); exit;
        }
        if (!$track_id || empty($payment->track_id) || !hash_equals((string) $payment->track_id, $track_id)) {
            wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
        }
        if ($success !== '1') {
            $wpdb->update($this->table('payments'), array('status' => 'failed'), array('id' => $pid, 'status' => 'pending'));
            wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
        }
        $verify = $this->zibal_verify($track_id);
        if ($verify && isset($verify['result']) && (string) $verify['result'] === '100' && (int) $verify['amount'] === (int) $payment->amount_rial) {
            if ($this->finalize_verified_payment($payment, $verify, $track_id, '100')) {
                wp_safe_redirect(add_query_arg(array('wup_msg' => 'payment_ok', 'wup_tab' => 'subscription'), $this->panel_url())); exit;
            }
        }
        $wpdb->update($this->table('payments'), array('status' => 'failed', 'meta' => wp_json_encode(array('package' => $this->payment_package_meta($payment), 'gateway_response' => $verify))), array('id' => $pid, 'status' => 'pending'));
        wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
    }

    private function zarinpal_base_url() {
        $settings = $this->settings();
        return $settings['zarinpal_sandbox'] === 'yes' ? 'https://sandbox.zarinpal.com/pg/v4/payment/' : 'https://payment.zarinpal.com/pg/v4/payment/';
    }

    private function zarinpal_redirect_url($authority) {
        $settings = $this->settings();
        $base = $settings['zarinpal_sandbox'] === 'yes' ? 'https://sandbox.zarinpal.com/pg/StartPay/' : 'https://payment.zarinpal.com/pg/StartPay/';
        return $base . rawurlencode($authority);
    }

    private function zarinpal_request($amount_rial, $callback, $description) {
        $settings = $this->settings();
        $merchant = trim($settings['zarinpal_merchant']);
        if (!$merchant) return false;
        $body = array('merchant_id' => $merchant, 'amount' => (int) $amount_rial, 'callback_url' => $callback, 'description' => $description);
        $res = $this->zarinpal_post('request.json', $body);
        if ($res && isset($res['data']['code']) && (int) $res['data']['code'] === 100 && !empty($res['data']['authority'])) {
            return sanitize_text_field($res['data']['authority']);
        }
        return false;
    }

    private function zarinpal_verify($authority, $amount_rial) {
        $settings = $this->settings();
        $merchant = trim($settings['zarinpal_merchant']);
        if (!$merchant) return false;
        return $this->zarinpal_post('verify.json', array('merchant_id' => $merchant, 'authority' => $authority, 'amount' => (int) $amount_rial));
    }

    private function zarinpal_post($endpoint, $body) {
        $response = wp_safe_remote_post($this->zarinpal_base_url() . $endpoint, array(
            'timeout' => 20,
            'redirection' => 0,
            'sslverify' => true,
            'headers' => array('Content-Type' => 'application/json'),
            'body' => wp_json_encode($body),
        ));
        if (is_wp_error($response)) return false;
        $code = wp_remote_retrieve_response_code($response);
        $json = json_decode(wp_remote_retrieve_body($response), true);
        if ($code >= 200 && $code < 300 && is_array($json)) return $json;
        return false;
    }

    public function handle_zarinpal_callback() {
        global $wpdb;
        $pid = absint($_GET['pid'] ?? 0);
        $status = sanitize_text_field(wp_unslash($_GET['Status'] ?? ''));
        $authority = sanitize_text_field(wp_unslash($_GET['Authority'] ?? ''));
        $payment = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('payments')} WHERE id=%d", $pid));
        if (!$payment || $payment->gateway !== 'zarinpal') {
            wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
        }
        if ($payment->status === 'paid') {
            wp_safe_redirect(add_query_arg(array('wup_msg' => 'payment_ok', 'wup_tab' => 'subscription'), $this->panel_url())); exit;
        }
        if (!$authority || empty($payment->track_id) || !hash_equals((string) $payment->track_id, $authority)) {
            wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
        }
        if ($status !== 'OK') {
            $wpdb->update($this->table('payments'), array('status' => 'failed'), array('id' => $pid, 'status' => 'pending'));
            wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
        }
        $verify = $this->zarinpal_verify($authority, (int) $payment->amount_rial);
        $code = isset($verify['data']['code']) ? (int) $verify['data']['code'] : 0;
        if ($verify && ($code === 100 || $code === 101)) {
            $ref_id = isset($verify['data']['ref_id']) ? sanitize_text_field((string) $verify['data']['ref_id']) : '';
            $verify['ref_id'] = $ref_id;
            if ($this->finalize_verified_payment($payment, $verify, $authority, (string) $code)) {
                wp_safe_redirect(add_query_arg(array('wup_msg' => 'payment_ok', 'wup_tab' => 'subscription'), $this->panel_url())); exit;
            }
        }
        $wpdb->update($this->table('payments'), array('status' => 'failed', 'meta' => wp_json_encode(array('package' => $this->payment_package_meta($payment), 'gateway_response' => $verify))), array('id' => $pid, 'status' => 'pending'));
        wp_safe_redirect(add_query_arg('wup_msg', 'payment_fail', $this->panel_url())); exit;
    }

    private function grant_subscription($uid, $plan_id, $days, $volume_gb, $source, $payment_id, $movie_request_quota = 0, $referral_code_quota = 0) {
        global $wpdb;
        $payment_id = $payment_id ? absint($payment_id) : null;
        if ($payment_id) {
            $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('subscriptions')} WHERE payment_id=%d LIMIT 1", $payment_id));
            if ($existing) {
                return true;
            }
        }
        $start_ts = current_time('timestamp');
        $current = $this->get_active_subscription($uid);
        if ($current && strtotime($current->end_at) > $start_ts) {
            $start_ts = strtotime($current->end_at);
        }
        $end_ts = $start_ts + (max(1, (int) $days) * DAY_IN_SECONDS);
        $movie_request_quota = max(0, absint($movie_request_quota));
        $referral_code_quota = max(0, absint($referral_code_quota));
        if ($plan_id && $movie_request_quota === 0 && $referral_code_quota === 0) {
            $plan = $wpdb->get_row($wpdb->prepare("SELECT movie_request_quota, referral_code_quota FROM {$this->table('plans')} WHERE id=%d", absint($plan_id)));
            if ($plan) {
                $movie_request_quota = max(0, (int) ($plan->movie_request_quota ?? 0));
                $referral_code_quota = max(0, (int) ($plan->referral_code_quota ?? 0));
            }
        }
        $inserted = $wpdb->insert($this->table('subscriptions'), array(
            'user_id' => $uid,
            'plan_id' => $plan_id ?: null,
            'source' => $source,
            'payment_id' => $payment_id,
            'start_at' => date('Y-m-d H:i:s', $start_ts),
            'end_at' => date('Y-m-d H:i:s', $end_ts),
            'volume_gb' => 0,
            'used_mb' => 0,
            'movie_request_quota' => $movie_request_quota,
            'movie_request_used' => 0,
            'referral_code_quota' => $referral_code_quota,
            'referral_code_used' => 0,
            'status' => 'active',
            'created_at' => current_time('mysql'),
        ));

        if (!$inserted) {
            if ($payment_id) {
                $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('subscriptions')} WHERE payment_id=%d LIMIT 1", $payment_id));
                if ($existing) {
                    return true;
                }
            }
            return false;
        }

        $this->sync_subscription_role($uid, true);
        return true;
    }

    private function get_active_subscription($uid) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('subscriptions')} WHERE user_id=%d AND status='active' AND end_at >= %s ORDER BY end_at DESC LIMIT 1", $uid, current_time('mysql')));
    }

    public function on_comment_status_transition($new_status, $old_status, $comment) {
        if ($new_status !== 'approved' || $old_status === 'approved' || empty($comment->user_id)) {
            return;
        }
        $url = add_query_arg('wup_tab', 'comments', $this->panel_url());
        $this->create_notification((int) $comment->user_id, 'comment_approved', 'نظر شما تایید شد', get_the_title($comment->comment_post_ID), $url);
    }

    public function on_comment_post($comment_id, $comment_approved, $commentdata) {
        $comment = get_comment($comment_id);
        if (!$comment || empty($comment->comment_parent) || (string) $comment_approved !== '1') {
            return;
        }
        $parent = get_comment($comment->comment_parent);
        if (!$parent || empty($parent->user_id) || (int) $parent->user_id === (int) $comment->user_id) {
            return;
        }
        $url = add_query_arg('wup_tab', 'comments', $this->panel_url());
        $this->create_notification((int) $parent->user_id, 'comment_reply', 'پاسخ جدید به نظر شما', get_the_title($parent->comment_post_ID), $url);
    }

    public function shortcode_favorite_button($atts) {
        $atts = shortcode_atts(array('post_id' => get_the_ID(), 'type' => '', 'label' => ''), $atts, 'watan_favorite_button');
        $type = sanitize_key($atts['type'] ?: (get_post_type($atts['post_id']) === 'post' ? 'article' : 'movie'));
        $type = in_array($type, array('movie', 'article'), true) ? $type : 'movie';
        return $this->favorite_button((int) $atts['post_id'], $type, $atts['label']);
    }

    public function echo_movie_favorite_button() {
        return;
    }

    public function inject_favorite_buttons($content) {
        return $content;
    }

    private function favorite_button($post_id, $type, $label = '') {
        if (!$post_id) return '';
        $active = is_user_logged_in() ? $this->is_favorite(get_current_user_id(), $post_id, $type) : false;
        $classes = 'wup-fav-btn' . ($active ? ' is-active' : '');
        return '<button type="button" class="' . esc_attr($classes) . '" data-post-id="' . esc_attr($post_id) . '" data-type="' . esc_attr($type) . '" aria-label="افزودن به علاقه‌مندی">' . $this->icon($active ? 'heart-filled' : 'heart') . ($label ? '<span>' . esc_html($label) . '</span>' : '') . '</button>';
    }

    private function is_favorite($uid, $post_id, $type) {
        global $wpdb;
        return (bool) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('favorites')} WHERE user_id=%d AND post_id=%d AND fav_type=%s", $uid, $post_id, $type));
    }

    public function ajax_toggle_favorite() {
        check_ajax_referer('wup_ajax', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'login_required'), 401);
        global $wpdb;
        $uid = get_current_user_id();
        $post_id = absint($_POST['post_id'] ?? 0);
        $type = sanitize_key(wp_unslash($_POST['type'] ?? 'movie'));
        $type = in_array($type, array('movie', 'article'), true) ? $type : 'movie';
        if (!$post_id || !get_post($post_id)) wp_send_json_error(array('message' => 'bad_post'));
        $exists = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('favorites')} WHERE user_id=%d AND post_id=%d AND fav_type=%s", $uid, $post_id, $type));
        if ($exists) {
            $wpdb->delete($this->table('favorites'), array('id' => $exists->id));
            wp_send_json_success(array('active' => false, 'icon' => $this->icon('heart')));
        }
        $wpdb->insert($this->table('favorites'), array('user_id' => $uid, 'post_id' => $post_id, 'fav_type' => $type, 'created_at' => current_time('mysql')));
        wp_send_json_success(array('active' => true, 'icon' => $this->icon('heart-filled')));
    }

    public function capture_movie_ref() {
        if (!empty($_GET['wup_refmovie'])) {
            $code = sanitize_text_field(wp_unslash($_GET['wup_refmovie']));
            if (preg_match('/^MV-\d+-\d+-[A-Za-z0-9]{6}$/', $code)) {
                global $wpdb;
                $link_id = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('income_links')} WHERE code=%s AND status='active'", $code));
                if ($link_id) {
                    setcookie(self::REF_COOKIE, $code, array(
                        'expires' => time() + (DAY_IN_SECONDS * max(1, absint($this->settings()['income_cookie_days']))),
                        'path' => COOKIEPATH ?: '/',
                        'domain' => COOKIE_DOMAIN,
                        'secure' => is_ssl(),
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ));
                    $_COOKIE[self::REF_COOKIE] = $code;
                    $wpdb->query($wpdb->prepare("UPDATE {$this->table('income_links')} SET clicks=clicks+1 WHERE id=%d", $link_id));
                }
            }
        }
        if (is_user_logged_in() && !empty($_COOKIE[self::REF_COOKIE]) && is_singular('movie')) {
            $this->record_registered_view(sanitize_text_field(wp_unslash($_COOKIE[self::REF_COOKIE])), get_current_user_id(), get_the_ID());
        }
    }

    private function record_registered_view($code, $viewer_id, $post_id) {
        global $wpdb;
        $link = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('income_links')} WHERE code=%s AND post_id=%d AND status='active'", $code, $post_id));
        if (!$link || (int) $link->user_id === (int) $viewer_id) return false;
        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('income_events')} WHERE link_id=%d AND viewer_id=%d AND event_type='registered_view'", $link->id, $viewer_id));
        if ($exists) return false;
        $inserted = $wpdb->insert($this->table('income_events'), array('link_id' => $link->id, 'referrer_id' => $link->user_id, 'viewer_id' => $viewer_id, 'post_id' => $post_id, 'event_type' => 'registered_view', 'amount_toman' => 0, 'status' => 'approved', 'ip_hash' => $this->ip_hash(), 'created_at' => current_time('mysql')));
        if (!$inserted) return false;
        $wpdb->query($wpdb->prepare("UPDATE {$this->table('income_links')} SET registered_views=registered_views+1 WHERE id=%d", $link->id));
        return true;
    }

    public function ajax_mark_complete() {
        check_ajax_referer('wup_ajax', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'login_required'), 401);
        $code = !empty($_COOKIE[self::REF_COOKIE]) ? sanitize_text_field(wp_unslash($_COOKIE[self::REF_COOKIE])) : sanitize_text_field(wp_unslash($_POST['code'] ?? ''));
        $post_id = absint($_POST['post_id'] ?? 0);
        if (!$code || !$post_id) wp_send_json_error();
        $source = isset($_POST['source']) ? sanitize_key(wp_unslash($_POST['source'])) : 'watch_15min';
        if (!in_array($source, array('watch_15min', 'video_complete', 'download'), true)) {
            $source = 'watch_15min';
        }
        $ok = $this->record_complete_view($code, get_current_user_id(), $post_id, $source);
        wp_send_json_success(array('recorded' => $ok));
    }

    private function record_complete_view($code, $viewer_id, $post_id, $source = 'watch_15min') {
        global $wpdb;
        $link = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('income_links')} WHERE code=%s AND post_id=%d AND status='active'", $code, $post_id));
        if (!$link || (int) $link->user_id === (int) $viewer_id) return false;
        $registered = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('income_events')} WHERE link_id=%d AND viewer_id=%d AND post_id=%d AND event_type='registered_view' LIMIT 1", $link->id, $viewer_id, $post_id));
        if (!$registered) return false;
        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('income_events')} WHERE link_id=%d AND viewer_id=%d AND event_type='complete_view'", $link->id, $viewer_id));
        if ($exists) return false;
        $amount = absint($this->settings()['income_complete_reward']);
        $inserted = $wpdb->insert($this->table('income_events'), array('link_id' => $link->id, 'referrer_id' => $link->user_id, 'viewer_id' => $viewer_id, 'post_id' => $post_id, 'event_type' => 'complete_view', 'amount_toman' => $amount, 'status' => 'approved', 'ip_hash' => $this->ip_hash(), 'meta' => wp_json_encode(array('source' => sanitize_key($source))), 'created_at' => current_time('mysql')));
        if (!$inserted) return false;
        $wpdb->query($wpdb->prepare("UPDATE {$this->table('income_links')} SET completed_views=completed_views+1, earning_toman=earning_toman+%d WHERE id=%d", $amount, $link->id));
        $this->increase_income_balance($link->user_id, $amount, 1);
        return true;
    }

    private function ip_hash() {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        return hash('sha256', $ip . wp_salt('auth'));
    }

    public function ajax_track_download() {
        check_ajax_referer('wup_ajax', 'nonce');
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'login_required'), 401);
        }
        $code = !empty($_COOKIE[self::REF_COOKIE]) ? sanitize_text_field(wp_unslash($_COOKIE[self::REF_COOKIE])) : sanitize_text_field(wp_unslash($_POST['code'] ?? ''));
        $post_id = absint($_POST['post_id'] ?? 0);
        if (!$code || !$post_id) {
            wp_send_json_error(array('message' => 'bad_request'), 400);
        }
        $ok = $this->record_complete_view($code, get_current_user_id(), $post_id, 'download');
        wp_send_json_success(array('recorded' => $ok));
    }

    public function ajax_search_movies() {
        check_ajax_referer('wup_ajax', 'nonce');
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'login_required'), 401);
        }
        $term = isset($_GET['term']) ? sanitize_text_field(wp_unslash($_GET['term'])) : '';
        if (mb_strlen($term) < 2) {
            wp_send_json_success(array('items' => array()));
        }
        $q = new WP_Query(array(
            'post_type'              => array('movie', 'series'),
            'post_status'            => 'publish',
            's'                      => $term,
            'posts_per_page'         => 20,
            'orderby'                => 'relevance',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'ignore_sticky_posts'    => true,
        ));
        $items = array();
        foreach ($q->posts as $p) {
            $items[] = array(
                'id'    => $p->ID,
                'title' => get_the_title($p),
                'type'  => get_post_type($p) === 'series' ? 'سریال' : 'فیلم',
            );
        }
        wp_send_json_success(array('items' => $items));
    }

    public function handle_generate_income_link() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_generate_income_link', self::NONCE);
        global $wpdb;
        $uid = get_current_user_id();
        $post_id = absint($_POST['post_id'] ?? 0);
        if (!$post_id || !in_array(get_post_type($post_id), array('movie', 'series'), true)) $this->redirect_back(array('wup_msg' => 'bad'));
        $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('income_links')} WHERE user_id=%d AND post_id=%d", $uid, $post_id));
        if (!$existing) {
            $subscription_id = $this->consume_subscription_quota($uid, 'referral_code');
            if (!$subscription_id) {
                $this->redirect_back(array('wup_msg' => 'referral_code_quota_bad'));
            }
            $code = 'MV-' . $uid . '-' . $post_id . '-' . wp_generate_password(6, false, false);
            $ok = $wpdb->insert($this->table('income_links'), array('user_id' => $uid, 'post_id' => $post_id, 'code' => $code, 'created_at' => current_time('mysql')));
            if (!$ok) {
                $this->restore_subscription_quota($subscription_id, 'referral_code');
                $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table('income_links')} WHERE user_id=%d AND post_id=%d", $uid, $post_id));
                if (!$existing) {
                    $this->redirect_back(array('wup_msg' => 'bad'));
                }
            }
        }
        $this->redirect_back(array('wup_msg' => 'income_ok'));
    }

    public function handle_cashout() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_cashout', self::NONCE);
        $uid = get_current_user_id();
        $this->get_income($uid);
        $amount = isset($_POST['amount']) ? absint($_POST['amount']) : 0;
        $payout_account = isset($_POST['payout_account']) ? $this->normalize_payout_account(wp_unslash($_POST['payout_account'])) : '';
        if ($amount <= 0 || !$this->valid_payout_account($payout_account)) {
            $this->redirect_back(array('wup_msg' => 'cashout_bad'));
        }
        global $wpdb;
        $legacy_pending = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(amount_toman),0) FROM {$this->table('income_events')} WHERE referrer_id=%d AND event_type='cashout_request' AND status IN ('pending','processing') AND (meta IS NULL OR meta NOT LIKE %s)",
            $uid,
            '%\"balance_reserved\":1%'
        ));
        $required_balance = $amount + $legacy_pending;
        $reserved = $wpdb->query($wpdb->prepare(
            "UPDATE {$this->table('user_income')} SET balance_toman=balance_toman-%d, updated_at=%s WHERE user_id=%d AND balance_toman >= %d",
            $amount,
            current_time('mysql'),
            $uid,
            $required_balance
        ));
        if ($reserved !== 1) {
            $this->redirect_back(array('wup_msg' => 'cashout_bad'));
        }
        $event_id = $this->add_income($uid, $amount, 'cashout_request', null, $uid, null, 'pending', array('payout_account' => $payout_account, 'balance_reserved' => 1));
        if (!$event_id) {
            $this->increase_income_balance($uid, $amount);
            $this->redirect_back(array('wup_msg' => 'cashout_bad'));
        }
        $this->redirect_back(array('wup_msg' => 'cashout_ok'));
    }

    private function get_income($uid) {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('user_income')} WHERE user_id=%d", $uid));
        if (!$row) {
            $wpdb->insert($this->table('user_income'), array('user_id' => $uid, 'balance_toman' => 0, 'updated_at' => current_time('mysql')));
            $row = (object) array('user_id' => $uid, 'balance_toman' => 0, 'updated_at' => current_time('mysql'));
        }
        return $row;
    }

    private function increase_income_balance($uid, $amount) {
        global $wpdb;
        $this->get_income($uid);
        $wpdb->query($wpdb->prepare("UPDATE {$this->table('user_income')} SET balance_toman=balance_toman+%d, updated_at=%s WHERE user_id=%d", $amount, current_time('mysql'), $uid));
    }

    private function normalize_payout_account($value) {
        $value = strtoupper(sanitize_text_field((string) $value));
        $value = preg_replace('/\s+|-/u', '', $value);
        if (strpos($value, 'IR') === 0) {
            return preg_replace('/[^A-Z0-9]/', '', $value);
        }
        return preg_replace('/[^0-9]/', '', $value);
    }

    private function valid_payout_account($value) {
        $value = (string) $value;
        if (preg_match('/^IR[0-9]{24}$/', $value)) {
            return true;
        }
        return (bool) preg_match('/^[0-9]{16}$/', $value);
    }

    private function income_event_meta($event) {
        if (!$event || !isset($event->meta) || empty($event->meta)) {
            return array();
        }
        $meta = json_decode((string) $event->meta, true);
        return is_array($meta) ? $meta : array();
    }

    private function add_income($referrer_id, $amount, $type, $link_id = null, $viewer_id = null, $post_id = null, $status = 'approved', $meta = array()) {
        global $wpdb;
        $data = array('link_id' => $link_id, 'referrer_id' => $referrer_id, 'viewer_id' => $viewer_id, 'post_id' => $post_id, 'event_type' => $type, 'amount_toman' => $amount, 'status' => $status, 'ip_hash' => $this->ip_hash(), 'created_at' => current_time('mysql'));
        if (!empty($meta) && is_array($meta)) {
            $data['meta'] = wp_json_encode($meta);
        }
        $inserted = $wpdb->insert($this->table('income_events'), $data);
        if ($inserted && $amount > 0 && $status === 'approved') {
            $this->increase_income_balance($referrer_id, $amount);
        }
        return $inserted ? (int) $wpdb->insert_id : 0;
    }

    public function handle_save_personalization() {
        if (!is_user_logged_in()) wp_die('Forbidden');
        check_admin_referer('wup_save_personalization', self::NONCE);
        $uid = get_current_user_id();

        if (isset($_POST['text']) || isset($_POST['font']) || isset($_POST['icon_style'])) {
            update_user_meta($uid, 'wup_panel_text', sanitize_hex_color(wp_unslash($_POST['text'] ?? '#ffffff')) ?: '#ffffff');
            $font = sanitize_key(wp_unslash($_POST['font'] ?? 'default'));
            update_user_meta($uid, 'wup_panel_font', array_key_exists($font, $this->panel_fonts()) ? $font : 'default');
            $icon_style = sanitize_key(wp_unslash($_POST['icon_style'] ?? 'default'));
            update_user_meta($uid, 'wup_panel_icon_style', $this->valid_panel_icon_style($icon_style));
        }

        if (!empty($_POST['remove_bg_image'])) {
            $this->delete_panel_background_file($uid);
        } elseif (!empty($_FILES['bg_image']['name'])) {
            $uploaded = $this->handle_panel_background_file($_FILES['bg_image'], $uid);
            if (is_wp_error($uploaded)) {
                $this->redirect_back(array('wup_msg' => 'bg_upload_failed'));
            }
        }

        $this->redirect_back(array('wup_msg' => 'saved'));
    }

    private function personalization_payload($uid, $include_icons = false) {
        $uid = absint($uid);
        $settings = $this->settings();
        $text = get_user_meta($uid, 'wup_panel_text', true) ?: $settings['panel_text'];
        $font = get_user_meta($uid, 'wup_panel_font', true) ?: 'default';
        $icon_style = $this->user_panel_icon_style($uid);
        $bg_url = get_user_meta($uid, 'wup_panel_bg_image', true);
        $payload = array(
            'text'       => sanitize_hex_color($text) ?: '#ffffff',
            'font'       => array_key_exists($font, $this->panel_fonts()) ? $font : 'default',
            'fontFamily' => $this->panel_font_family($font),
            'iconStyle'  => $icon_style,
            'bgUrl'      => $bg_url ? esc_url_raw(add_query_arg('wupv', current_time('timestamp'), $bg_url)) : '',
        );
        if ($include_icons) {
            $payload['icons'] = $this->panel_icon_payload($icon_style);
        }
        return $payload;
    }

    public function ajax_get_personalization() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'ابتدا وارد شوید.'), 403);
        }
        check_ajax_referer('wup_ajax', 'nonce');
        wp_send_json_success($this->personalization_payload(get_current_user_id()));
    }

    public function ajax_save_personalization() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'ابتدا وارد شوید.'), 403);
        }
        check_ajax_referer('wup_ajax', 'nonce');
        $uid = get_current_user_id();
        $text = sanitize_hex_color(wp_unslash($_POST['text'] ?? '#ffffff')) ?: '#ffffff';
        $font = sanitize_key(wp_unslash($_POST['font'] ?? 'default'));
        $icon_style = sanitize_key(wp_unslash($_POST['icon_style'] ?? 'default'));
        update_user_meta($uid, 'wup_panel_text', $text);
        update_user_meta($uid, 'wup_panel_font', array_key_exists($font, $this->panel_fonts()) ? $font : 'default');
        update_user_meta($uid, 'wup_panel_icon_style', $this->valid_panel_icon_style($icon_style));
        $payload = $this->personalization_payload($uid, true);
        $payload['message'] = 'تغییرات ظاهر و آیکون‌ها ذخیره و اعمال شد.';
        wp_send_json_success($payload);
    }

    public function ajax_upload_panel_background() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'ابتدا وارد شوید.'), 403);
        }
        check_ajax_referer('wup_ajax', 'nonce');

        if (empty($_FILES['bg_image']) || empty($_FILES['bg_image']['name'])) {
            wp_send_json_error(array('message' => 'فایلی انتخاب نشده است.'), 400);
        }

        $uid = get_current_user_id();
        $uploaded = $this->handle_panel_background_file($_FILES['bg_image'], $uid);
        if (is_wp_error($uploaded)) {
            wp_send_json_error(array('message' => $uploaded->get_error_message()), 400);
        }

        $message = !empty($uploaded['compression_percent'])
            ? 'تصویر پس‌زمینه با موفقیت آپلود و فشرده شد.'
            : 'تصویر پس‌زمینه با موفقیت آپلود شد.';

        wp_send_json_success(array(
            'message' => $message,
            'url'     => esc_url_raw(add_query_arg('wupv', current_time('timestamp'), $uploaded['url'])),
            'original_size' => !empty($uploaded['original_size']) ? absint($uploaded['original_size']) : 0,
            'final_size' => !empty($uploaded['final_size']) ? absint($uploaded['final_size']) : 0,
            'compression_percent' => !empty($uploaded['compression_percent']) ? absint($uploaded['compression_percent']) : 0,
        ));
    }

    public function ajax_remove_panel_background() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'ابتدا وارد شوید.'), 403);
        }
        check_ajax_referer('wup_ajax', 'nonce');

        $this->delete_panel_background_file(get_current_user_id());

        wp_send_json_success(array(
            'message' => 'تصویر پس‌زمینه حذف شد.',
        ));
    }

    private function icon($name, $uid = 0, $style = null) {
        $name = sanitize_file_name((string) $name);
        $style = $style === null ? $this->user_panel_icon_style($uid) : $this->valid_panel_icon_style($style);
        $base_dir = plugin_dir_path(__FILE__) . 'assets/icons/';
        $path = $base_dir . $name . '.svg';
        if ($style !== 'default') {
            $styled_path = $base_dir . 'styles/' . $style . '/' . $name . '.svg';
            if (file_exists($styled_path)) {
                $path = $styled_path;
            }
        }
        if (file_exists($path)) {
            return '<span class="wup-icon" aria-hidden="true" data-wup-icon-name="' . esc_attr($name) . '" data-wup-icon-style="' . esc_attr($style) . '">' . file_get_contents($path) . '</span>';
        }
        return '<span class="wup-icon" data-wup-icon-name="' . esc_attr($name) . '"></span>';
    }

    /* ---------------- Admin pages ---------------- */
    public function admin_page() {
        global $wpdb;
        $counts = array(
            'requests' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('requests')}"),
            'tickets' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('tickets')} WHERE status!='closed'"),
            'payments' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('payments')} WHERE status='paid'"),
            'income' => (int) $wpdb->get_var("SELECT SUM(balance_toman) FROM {$this->table('user_income')}")
        );
        $labels = array('requests' => 'کل درخواست‌ها', 'tickets' => 'تیکت‌های باز', 'payments' => 'پرداخت موفق', 'income' => 'مجموع صندوق درآمد');
        $pending_requests = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('requests')} WHERE status IN ('pending','review')");
        $urgent_tickets = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('tickets')} WHERE status!='closed' AND priority IN ('urgent','high')");
        echo '<div class="wrap wup-admin"><h1>پنل کاربری وطن</h1><div class="wup-admin-alerts"><a href="' . esc_url(admin_url('admin.php?page=watan-user-panel-requests')) . '"><strong>' . esc_html(number_format_i18n($pending_requests)) . '</strong><span>درخواست فیلم در انتظار بررسی</span></a><a href="' . esc_url(admin_url('admin.php?page=watan-user-panel-tickets')) . '"><strong>' . esc_html(number_format_i18n($urgent_tickets)) . '</strong><span>تیکت مهم یا فوری باز</span></a></div><div class="wup-admin-grid">';
        foreach ($counts as $k=>$v) echo '<div class="wup-admin-card"><strong>' . esc_html(number_format_i18n($v)) . '</strong><span>' . esc_html($labels[$k] ?? $k) . '</span></div>';
        $pages = get_option(self::OPTION_PAGES, array());
        echo '</div><div class="wup-admin-card" style="margin-top:18px"><h2>صفحه‌های خودکار افزونه</h2><p>این صفحه‌ها هنگام نصب/آپدیت افزونه ساخته می‌شوند.</p><ul>';
        $page_labels = array('panel' => 'پنل کاربری', 'auth' => 'ورود و ثبت نام', 'subscription' => 'خرید اشتراک');
        foreach ($page_labels as $key => $label) {
            $pid = is_array($pages) && !empty($pages[$key]) ? absint($pages[$key]) : 0;
            $link = $pid ? get_permalink($pid) : '';
            echo '<li><strong>' . esc_html($label) . ':</strong> ' . ($link ? '<a href="' . esc_url($link) . '" target="_blank">مشاهده صفحه</a> <code>' . esc_html(get_post_field('post_name', $pid)) . '</code>' : 'ساخته نشده') . '</li>';
        }
        echo '</ul></div><p>شورتکد ورود/ثبت‌نام: <code>[watan_auth]</code> | شورتکد پنل: <code>[watan_user_panel]</code> | شورتکد خرید اشتراک: <code>[watan_subscription_plans]</code> | دکمه علاقه‌مندی: <code>[watan_favorite_button]</code></p></div>';
    }

    public function admin_requests_page() {
        global $wpdb;
        $status_f = isset($_GET['wup_status']) ? sanitize_key(wp_unslash($_GET['wup_status'])) : '';
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $paged = isset($_GET['wup_paged']) ? max(1, absint($_GET['wup_paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        $base_url = admin_url('admin.php?page=watan-user-panel-requests');

        $where = array('1=1');
        $args = array();
        if (in_array($status_f, array('pending','review','published','rejected'), true)) {
            $where[] = 'status=%s';
            $args[] = $status_f;
        }
        if ($search !== '') {
            $where[] = '(title LIKE %s OR description LIKE %s OR movie_link LIKE %s OR director LIKE %s OR release_year LIKE %s)';
            $like = '%' . $wpdb->esc_like($search) . '%';
            array_push($args, $like, $like, $like, $like, $like);
        }
        $where_sql = implode(' AND ', $where);

        $total_all = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('requests')}");
        $pending_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('requests')} WHERE status='pending'");
        $review_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('requests')} WHERE status='review'");
        $published_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('requests')} WHERE status='published'");

        $count_sql = "SELECT COUNT(*) FROM {$this->table('requests')} WHERE {$where_sql}";
        $total = $args ? (int) $wpdb->get_var($wpdb->prepare($count_sql, $args)) : (int) $wpdb->get_var($count_sql);
        $list_sql = "SELECT * FROM {$this->table('requests')} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
        $rows = $wpdb->get_results($wpdb->prepare($list_sql, array_merge($args, array($per_page, $offset))));

        echo '<div class="wrap wup-admin wup-admin-v2"><div class="wup-admin-page-head"><div><h1>مدیریت درخواست فیلم</h1><p>بررسی، انتشار و مدیریت درخواست‌های کاربران با نمایش استاندارد و صفحه‌بندی ۲۰تایی.</p></div><span class="wup-admin-version">v' . esc_html(self::VERSION) . '</span></div>';
        echo '<div class="wup-admin-grid wup-admin-grid-compact">';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n($total_all)) . '</strong><span>کل درخواست‌ها</span></div>';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n($pending_count)) . '</strong><span>در انتظار</span></div>';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n($review_count)) . '</strong><span>در حال بررسی</span></div>';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n($published_count)) . '</strong><span>منتشر شده</span></div>';
        echo '</div>';

        echo '<div class="wup-admin-card wup-admin-filter-card"><form method="get" class="wup-admin-filter"><input type="hidden" name="page" value="watan-user-panel-requests">';
        echo '<input type="search" name="s" placeholder="جستجو در عنوان، توضیح، کارگردان یا لینک" value="' . esc_attr($search) . '">';
        echo '<select name="wup_status"><option value="">همه وضعیت‌ها</option><option value="pending" ' . selected($status_f, 'pending', false) . '>در انتظار</option><option value="review" ' . selected($status_f, 'review', false) . '>در حال بررسی</option><option value="published" ' . selected($status_f, 'published', false) . '>منتشر شده</option><option value="rejected" ' . selected($status_f, 'rejected', false) . '>رد شده</option></select>';
        echo '<button class="button button-primary">اعمال فیلتر</button><a class="button" href="' . esc_url($base_url) . '">حذف فیلتر</a></form></div>';

        echo '<div class="wup-admin-table"><div class="wup-admin-table-head"><h2>لیست درخواست‌ها</h2><span>' . esc_html(number_format_i18n($total)) . ' مورد</span></div><table><thead><tr><th>ID</th><th>کاربر</th><th>عنوان</th><th>سال / کارگردان</th><th>وضعیت و لینک</th><th>توضیح</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $u = get_userdata($r->user_id);
            $status_map = array('pending' => 'در انتظار', 'review' => 'در حال بررسی', 'published' => 'منتشر شده', 'rejected' => 'رد شده');
            echo '<tr><td><span class="wup-admin-id">#' . esc_html($r->id) . '</span></td><td><strong>' . esc_html($u ? $u->user_login : $r->user_id) . '</strong></td><td><strong>' . esc_html($r->title) . '</strong></td><td>' . esc_html(!empty($r->release_year) ? $r->release_year : '-') . '<br><small>' . esc_html(!empty($r->director) ? $r->director : '—') . '</small></td><td><form class="wup-inline-admin-form wup-admin-row-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_update_request"><input type="hidden" name="id" value="' . esc_attr($r->id) . '">';
            wp_nonce_field('wup_admin_update_request', self::NONCE);
            echo '<select name="status"><option value="pending"' . selected($r->status,'pending',false) . '>در انتظار</option><option value="review"' . selected($r->status,'review',false) . '>در حال بررسی</option><option value="published"' . selected($r->status,'published',false) . '>منتشر شده</option><option value="rejected"' . selected($r->status,'rejected',false) . '>رد شده</option></select><input type="url" name="movie_link" value="' . esc_attr($r->movie_link) . '" placeholder="لینک فیلم"><button class="button button-primary button-small">ذخیره</button></form><small class="wup-admin-muted">' . esc_html($status_map[$r->status] ?? $r->status) . '</small></td><td>' . esc_html(wp_trim_words($r->description, 22)) . '</td></tr>';
        }
        if (!$rows) {
            echo '<tr><td colspan="6">درخواستی با این فیلتر پیدا نشد.</td></tr>';
        }
        echo '</tbody></table></div>';
        echo $this->admin_list_pagination($total, $per_page, $paged, $base_url, array('wup_status' => $status_f, 's' => $search));
        echo '</div>';
    }

    public function admin_update_request() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_update_request', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $old = $id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('requests')} WHERE id=%d", $id)) : null;
        $status = sanitize_key(wp_unslash($_POST['status'] ?? 'pending'));
        if (!in_array($status, array('pending', 'review', 'published', 'rejected'), true)) {
            $status = 'pending';
        }
        $movie_link = esc_url_raw(wp_unslash($_POST['movie_link'] ?? ''));
        $wpdb->update($this->table('requests'), array('status' => $status, 'movie_link' => $movie_link, 'updated_at' => current_time('mysql')), array('id' => $id));
        if ($old && in_array($status, array('published','added'), true) && $old->status !== $status) {
            $url = add_query_arg('wup_tab', 'published_requests', $this->panel_url());
            $this->create_notification($old->user_id, 'request_published', 'درخواست فیلم شما منتشر شد', $old->title, $url);
        }
        wp_safe_redirect(wp_get_referer()); exit;
    }

    public function admin_plans_page() {
        global $wpdb;
        $edit_id = absint($_GET['edit'] ?? 0);
        $editing = $edit_id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('plans')} WHERE id=%d", $edit_id)) : null;
        $paged = isset($_GET['wup_paged']) ? max(1, absint($_GET['wup_paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        $base_url = admin_url('admin.php?page=watan-user-panel-plans');
        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('plans')}");
        $plans = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('plans')} ORDER BY sort_order ASC,id DESC LIMIT %d OFFSET %d", $per_page, $offset));
        $settings = $this->settings();

        echo '<div class="wrap wup-admin wup-admin-v2"><div class="wup-admin-page-head"><div><h1>اشتراک‌ها</h1><p>مدیریت پلن‌ها، سهمیه‌ها و قیمت‌گذاری اشتراک دلخواه.</p></div><span class="wup-admin-version">v' . esc_html(self::VERSION) . '</span></div>';
        echo '<div class="wup-admin-layout-2">';
        echo '<div class="wup-admin-card"><h2>قیمت‌گذاری اشتراک دلخواه</h2><p>این قیمت‌ها برای محاسبه اشتراک دلخواه کاربران استفاده می‌شود.</p><form class="wup-admin-modern-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_save_settings">';
        wp_nonce_field('wup_admin_save_settings', self::NONCE);
        echo '<input type="hidden" name="settings_context" value="pricing">';
        echo '<label>قیمت هر ماه<input name="custom_month_price_toman" type="number" min="0" value="' . esc_attr($settings['custom_month_price_toman']) . '"></label>';
        echo '<label>قیمت هر درخواست فیلم<input name="custom_movie_request_price_toman" type="number" min="0" value="' . esc_attr($settings['custom_movie_request_price_toman']) . '"></label>';
        echo '<label>قیمت هر کد معرفی<input name="custom_referral_code_price_toman" type="number" min="0" value="' . esc_attr($settings['custom_referral_code_price_toman']) . '"></label>';
        echo '<label>حداکثر ماه<input name="custom_max_months" type="number" min="1" value="' . esc_attr($settings['custom_max_months']) . '"></label>';
        echo '<label>حداکثر درخواست فیلم<input name="custom_max_movie_requests" type="number" min="0" value="' . esc_attr($settings['custom_max_movie_requests']) . '"></label>';
        echo '<label>حداکثر کد معرفی<input name="custom_max_referral_codes" type="number" min="0" value="' . esc_attr($settings['custom_max_referral_codes']) . '"></label>';
        echo '<p><button class="button button-primary button-large">ذخیره قیمت‌ها</button></p></form></div>';

        echo '<div class="wup-admin-card"><h2>' . ($editing ? 'ویرایش اشتراک' : 'افزودن اشتراک') . '</h2><form class="wup-admin-modern-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_save_plan">';
        wp_nonce_field('wup_admin_save_plan', self::NONCE);
        echo '<input type="hidden" name="id" value="' . esc_attr($editing ? $editing->id : 0) . '">';
        echo '<label>عنوان<input name="title" value="' . esc_attr($editing ? $editing->title : '') . '" required></label>';
        echo '<label>قیمت تومان<input name="price_toman" type="number" min="0" value="' . esc_attr($editing ? $editing->price_toman : '') . '" required></label>';
        echo '<label>مدت / ماه<input name="months" type="number" min="1" value="' . esc_attr($editing ? $editing->months : 1) . '" required></label>';
        echo '<label>درخواست فیلم<input name="movie_request_quota" type="number" min="0" value="' . esc_attr($editing ? (int) ($editing->movie_request_quota ?? 0) : 0) . '"></label>';
        echo '<label>کد معرفی<input name="referral_code_quota" type="number" min="0" value="' . esc_attr($editing ? (int) ($editing->referral_code_quota ?? 0) : 0) . '"></label>';
        echo '<label>تخفیف %<input name="discount_percent" type="number" min="0" max="100" value="' . esc_attr($editing ? $editing->discount_percent : 0) . '"></label>';
        echo '<label>ترتیب نمایش<input name="sort_order" type="number" value="' . esc_attr($editing ? $editing->sort_order : 0) . '"></label>';
        echo '<label class="wup-check"><input type="checkbox" name="is_active" value="1" ' . checked($editing ? $editing->is_active : 1, 1, false) . '> فعال</label>';
        echo '<p><button class="button button-primary button-large">' . ($editing ? 'ذخیره تغییرات' : 'افزودن') . '</button>';
        if ($editing) echo ' <a class="button" href="' . esc_url(remove_query_arg('edit')) . '">انصراف</a>';
        echo '</p></form></div></div>';

        echo '<div class="wup-admin-table"><div class="wup-admin-table-head"><h2>پلن‌های تعریف‌شده</h2><span>' . esc_html(number_format_i18n($total)) . ' پلن</span></div><table><thead><tr><th>عنوان</th><th>قیمت</th><th>مدت</th><th>درخواست فیلم</th><th>کد معرفی</th><th>تخفیف</th><th>وضعیت</th><th>اقدام</th></tr></thead><tbody>';
        foreach ($plans as $pl) {
            $edit_url = add_query_arg('edit', $pl->id, $base_url);
            echo '<tr><td><strong>' . esc_html($pl->title) . '</strong></td><td>' . esc_html(number_format_i18n($pl->price_toman)) . ' تومان</td><td>' . esc_html($pl->months) . ' ماه</td><td>' . esc_html(number_format_i18n((int) ($pl->movie_request_quota ?? 0))) . '</td><td>' . esc_html(number_format_i18n((int) ($pl->referral_code_quota ?? 0))) . '</td><td>' . esc_html($pl->discount_percent) . '%</td><td><span class="wup-badge is-status-' . esc_attr($pl->is_active ? 'answered' : 'closed') . '">' . esc_html($pl->is_active ? 'فعال' : 'غیرفعال') . '</span></td><td>';
            echo '<a class="button button-small" href="' . esc_url($edit_url) . '">ویرایش</a> ';
            echo '<form class="wup-inline-admin-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" onsubmit="return confirm(\'این اشتراک برای همیشه حذف می‌شود. ادامه می‌دهید؟\');"><input type="hidden" name="action" value="wup_admin_delete_plan"><input type="hidden" name="id" value="' . esc_attr($pl->id) . '">';
            wp_nonce_field('wup_admin_delete_plan', self::NONCE);
            echo '<button class="button button-small button-link-delete">حذف</button></form>';
            echo '</td></tr>';
        }
        if (!$plans) {
            echo '<tr><td colspan="8">هنوز اشتراکی تعریف نشده است.</td></tr>';
        }
        echo '</tbody></table></div>';
        echo $this->admin_list_pagination($total, $per_page, $paged, $base_url);
        echo '</div>';
    }

    public function admin_save_plan() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_save_plan', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $data = array(
            'title' => sanitize_text_field(wp_unslash($_POST['title'] ?? '')),
            'price_toman' => absint($_POST['price_toman'] ?? 0),
            'months' => max(1, absint($_POST['months'] ?? 1)),
            'movie_request_quota' => absint($_POST['movie_request_quota'] ?? 0),
            'referral_code_quota' => absint($_POST['referral_code_quota'] ?? 0),
            'volume_gb' => 0,
            'discount_percent' => min(100, absint($_POST['discount_percent'] ?? 0)),
            'is_active' => !empty($_POST['is_active']) ? 1 : 0,
            'sort_order' => absint($_POST['sort_order'] ?? 0),
        );
        if ($data['title'] === '') {
            wp_safe_redirect(add_query_arg('wup_msg', 'plan_title_required', remove_query_arg('edit', wp_get_referer() ?: admin_url('admin.php?page=watan-user-panel-plans'))));
            exit;
        }
        if ($id) {
            $wpdb->update($this->table('plans'), $data, array('id' => $id));
        } else {
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($this->table('plans'), $data);
        }
        wp_safe_redirect(remove_query_arg('edit', wp_get_referer())); exit;
    }

    public function admin_delete_plan() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_delete_plan', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        if ($id) {
            $wpdb->delete($this->table('plans'), array('id' => $id));
        }
        wp_safe_redirect(remove_query_arg('edit', wp_get_referer())); exit;
    }

    private function find_user_by_identifier($identifier) {
        $identifier = trim((string) $identifier);
        if ($identifier === '') return null;
        if (ctype_digit($identifier)) {
            $u = get_user_by('id', (int) $identifier);
            if ($u) return $u;
        }
        $u = get_user_by('login', $identifier);
        if ($u) return $u;
        $u = get_user_by('email', $identifier);
        if ($u) return $u;
        $users = get_users(array('meta_key' => 'wup_phone', 'meta_value' => $identifier, 'number' => 1));
        return $users ? $users[0] : null;
    }

    public function admin_subscribers_page() {
        global $wpdb;
        $status_f = isset($_GET['wup_status']) ? sanitize_key(wp_unslash($_GET['wup_status'])) : '';
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $paged = isset($_GET['wup_paged']) ? max(1, absint($_GET['wup_paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        $base_url = admin_url('admin.php?page=watan-user-panel-subscribers');
        $plans = $wpdb->get_results("SELECT id,title FROM {$this->table('plans')} ORDER BY sort_order ASC");

        echo '<div class="wrap wup-admin"><h1>مشترک‌ها</h1>';
        if (!empty($_GET['wup_msg'])) {
            $msg_key = sanitize_key(wp_unslash($_GET['wup_msg']));
            $messages = array(
                'sub_granted'      => array('success', 'اشتراک با موفقیت اعطا شد.'),
                'sub_frozen'       => array('success', 'اشتراک فریز شد.'),
                'sub_unfrozen'     => array('success', 'فریز اشتراک برداشته شد.'),
                'sub_cancelled'    => array('success', 'اشتراک لغو شد.'),
                'sub_updated'      => array('success', 'تاریخ پایان اشتراک بروزرسانی شد.'),
                'user_not_found'   => array('error', 'کاربری با این مشخصات پیدا نشد.'),
                'sub_bad_input'    => array('error', 'اشتراک یا تعداد روز معتبر وارد نشده بود.'),
                'sub_action_failed'=> array('error', 'این عملیات روی اشتراک انجام نشد (شاید وضعیت فعلی آن اجازه نمی‌دهد).'),
            );
            if (isset($messages[$msg_key])) {
                list($type, $text) = $messages[$msg_key];
                echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible" style="padding:10px 14px;"><p>' . esc_html($text) . '</p></div>';
            }
        }

        echo '<div class="wup-admin-card"><h2>افزودن اشتراک دستی</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_grant_subscription">';
        wp_nonce_field('wup_admin_grant_subscription', self::NONCE);
        echo '<input name="identifier" placeholder="نام کاربری، ایمیل یا شناسه کاربر" required>';
        echo '<select name="plan_id"><option value="0">— بدون اشتراک تعریف‌شده (روز دستی) —</option>';
        foreach ($plans as $p) echo '<option value="' . esc_attr($p->id) . '">' . esc_html($p->title) . '</option>';
        echo '</select>';
        echo '<input name="days" type="number" min="1" placeholder="تعداد روز (در صورت انتخاب نکردن اشتراک)">';
        echo '<button class="button button-primary">اعطای اشتراک</button></form></div>';

        $where = array('1=1');
        $args = array();
        if (in_array($status_f, array('active', 'frozen', 'expired', 'cancelled'), true)) {
            $where[] = 's.status=%s';
            $args[] = $status_f;
        }
        if ($search !== '') {
            $u = get_user_by('login', $search) ?: get_user_by('email', $search);
            if ($u) {
                $where[] = 's.user_id=%d';
                $args[] = $u->ID;
            } else {
                $where[] = '1=0';
            }
        }
        $where_sql = implode(' AND ', $where);

        $count_sql = "SELECT COUNT(*) FROM {$this->table('subscriptions')} s WHERE {$where_sql}";
        $total = $args ? (int) $wpdb->get_var($wpdb->prepare($count_sql, $args)) : (int) $wpdb->get_var($count_sql);
        $list_sql = "SELECT s.*, pl.title AS plan_title FROM {$this->table('subscriptions')} s LEFT JOIN {$this->table('plans')} pl ON pl.id=s.plan_id WHERE {$where_sql} ORDER BY s.id DESC LIMIT %d OFFSET %d";
        $rows = $wpdb->get_results($wpdb->prepare($list_sql, array_merge($args, array($per_page, $offset))));

        echo '<form method="get" class="wup-ticket-filter" style="margin:16px 0"><input type="hidden" name="page" value="watan-user-panel-subscribers">';
        echo '<input type="search" name="s" placeholder="جستجوی نام کاربری یا ایمیل" value="' . esc_attr($search) . '">';
        echo '<select name="wup_status"><option value="">همه وضعیت‌ها</option><option value="active" ' . selected($status_f, 'active', false) . '>فعال</option><option value="frozen" ' . selected($status_f, 'frozen', false) . '>فریز شده</option><option value="expired" ' . selected($status_f, 'expired', false) . '>منقضی</option><option value="cancelled" ' . selected($status_f, 'cancelled', false) . '>لغو شده</option></select>';
        echo '<button class="button">اعمال فیلتر</button></form>';

        $status_labels = array('active' => 'فعال', 'frozen' => 'فریز شده', 'expired' => 'منقضی', 'cancelled' => 'لغو شده');
        echo '<div class="wup-admin-table"><table><tr><th>کاربر</th><th>اشتراک</th><th>شروع</th><th>پایان</th><th>وضعیت</th><th>اقدام</th></tr>';
        foreach ($rows as $s) {
            echo '<tr><td>' . esc_html($this->admin_user_label($s->user_id)) . '</td><td>' . esc_html($s->plan_title ?: ($s->source === 'manual' ? 'دستی' : $s->source)) . '</td><td>' . esc_html(mysql2date('Y/m/d H:i', $s->start_at)) . '</td><td>' . esc_html(mysql2date('Y/m/d H:i', $s->end_at)) . '</td><td><span class="wup-badge is-status-' . esc_attr($s->status === 'frozen' ? 'pending' : ($s->status === 'active' ? 'answered' : ($s->status === 'cancelled' ? 'failed' : 'closed'))) . '">' . esc_html($status_labels[$s->status] ?? $s->status) . '</span></td><td>';

            echo '<div class="wup-inline-admin-form" style="flex-wrap:wrap">';
            if ($s->status === 'active') {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline"><input type="hidden" name="action" value="wup_admin_freeze_subscription"><input type="hidden" name="id" value="' . esc_attr($s->id) . '">';
                wp_nonce_field('wup_admin_freeze_subscription', self::NONCE);
                echo '<button class="button button-small">فریز</button></form> ';
            } elseif ($s->status === 'frozen') {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline"><input type="hidden" name="action" value="wup_admin_unfreeze_subscription"><input type="hidden" name="id" value="' . esc_attr($s->id) . '">';
                wp_nonce_field('wup_admin_unfreeze_subscription', self::NONCE);
                echo '<button class="button button-small">رفع فریز</button></form> ';
            }
            if (in_array($s->status, array('active', 'frozen'), true)) {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline"><input type="hidden" name="action" value="wup_admin_edit_subscription"><input type="hidden" name="id" value="' . esc_attr($s->id) . '">';
                wp_nonce_field('wup_admin_edit_subscription', self::NONCE);
                echo '<input type="date" name="end_date" value="' . esc_attr(mysql2date('Y-m-d', $s->end_at)) . '" style="width:135px"> <button class="button button-small">ثبت تاریخ پایان</button></form> ';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline" onsubmit="return confirm(\'این اشتراک لغو می‌شود. ادامه می‌دهید؟\');"><input type="hidden" name="action" value="wup_admin_cancel_subscription"><input type="hidden" name="id" value="' . esc_attr($s->id) . '">';
                wp_nonce_field('wup_admin_cancel_subscription', self::NONCE);
                echo '<button class="button button-small" style="color:#b91c1c">لغو</button></form>';
            }
            echo '</div></td></tr>';
        }
        if (!$rows) {
            echo '<tr><td colspan="6">مشترکی یافت نشد.</td></tr>';
        }
        echo '</table></div>';

        $max_page = max(1, (int) ceil($total / $per_page));
        if ($max_page > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            for ($i = 1; $i <= $max_page; $i++) {
                $url = add_query_arg(array('wup_status' => $status_f, 's' => $search, 'wup_paged' => $i), $base_url);
                echo '<a class="button ' . esc_attr($i === $paged ? 'button-primary' : '') . '" href="' . esc_url($url) . '">' . esc_html($i) . '</a> ';
            }
            echo '</div></div>';
        }
        echo '</div>';
    }

    private function subscribers_admin_url($extra = array()) {
        return add_query_arg($extra, admin_url('admin.php?page=watan-user-panel-subscribers'));
    }

    public function admin_grant_subscription() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_grant_subscription', self::NONCE);
        global $wpdb;
        $user = $this->find_user_by_identifier($_POST['identifier'] ?? '');
        if (!$user) {
            wp_safe_redirect($this->subscribers_admin_url(array('wup_msg' => 'user_not_found'))); exit;
        }
        $plan_id = absint($_POST['plan_id'] ?? 0);
        $days = absint($_POST['days'] ?? 0);
        $done = false;
        if ($plan_id) {
            $plan = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('plans')} WHERE id=%d", $plan_id));
            if ($plan) {
                $this->grant_subscription($user->ID, $plan->id, (int) $plan->months * 30, 0, 'manual', null);
                $done = true;
            }
        } elseif ($days > 0) {
            $this->grant_subscription($user->ID, 0, $days, 0, 'manual', null);
            $done = true;
        }
        wp_safe_redirect($this->subscribers_admin_url(array('wup_msg' => $done ? 'sub_granted' : 'sub_bad_input'))); exit;
    }

    public function admin_freeze_subscription() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_freeze_subscription', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $sub = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('subscriptions')} WHERE id=%d AND status='active'", $id));
        $done = false;
        if ($sub) {
            $updated = $wpdb->update($this->table('subscriptions'), array('status' => 'frozen', 'frozen_at' => current_time('mysql')), array('id' => $id));
            $done = $updated !== false;
            $this->sync_subscription_role((int) $sub->user_id, true);
        }
        wp_safe_redirect($this->subscribers_admin_url(array('wup_msg' => $done ? 'sub_frozen' : 'sub_action_failed'))); exit;
    }

    public function admin_unfreeze_subscription() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_unfreeze_subscription', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $sub = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('subscriptions')} WHERE id=%d AND status='frozen'", $id));
        $done = false;
        if ($sub && $sub->frozen_at) {
            $frozen_seconds = max(0, current_time('timestamp') - strtotime($sub->frozen_at));
            $new_end = date('Y-m-d H:i:s', strtotime($sub->end_at) + $frozen_seconds);
            $updated = $wpdb->update($this->table('subscriptions'), array('status' => 'active', 'frozen_at' => null, 'end_at' => $new_end), array('id' => $id));
            $done = $updated !== false;
            $this->sync_subscription_role((int) $sub->user_id, true);
        }
        wp_safe_redirect($this->subscribers_admin_url(array('wup_msg' => $done ? 'sub_unfrozen' : 'sub_action_failed'))); exit;
    }

    public function admin_cancel_subscription() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_cancel_subscription', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $sub = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('subscriptions')} WHERE id=%d", $id));
        $done = false;
        if ($sub) {
            $updated = $wpdb->update($this->table('subscriptions'), array('status' => 'cancelled', 'frozen_at' => null), array('id' => $id));
            $done = $updated !== false;
            $this->sync_subscription_role((int) $sub->user_id, true);
        }
        wp_safe_redirect($this->subscribers_admin_url(array('wup_msg' => $done ? 'sub_cancelled' : 'sub_action_failed'))); exit;
    }

    public function admin_edit_subscription() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_edit_subscription', self::NONCE);
        global $wpdb;
        $id = absint($_POST['id'] ?? 0);
        $end_date = sanitize_text_field(wp_unslash($_POST['end_date'] ?? ''));
        $sub = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('subscriptions')} WHERE id=%d", $id));
        $done = false;
        $parsed_date = DateTime::createFromFormat('!Y-m-d', $end_date);
        $valid_date = $parsed_date && $parsed_date->format('Y-m-d') === $end_date;
        if ($sub && $valid_date) {
            $updated = $wpdb->update($this->table('subscriptions'), array('end_at' => $end_date . ' 23:59:59'), array('id' => $id));
            $done = $updated !== false;
            $this->sync_subscription_role((int) $sub->user_id, true);
        }
        wp_safe_redirect($this->subscribers_admin_url(array('wup_msg' => $done ? 'sub_updated' : 'sub_action_failed'))); exit;
    }

    public function admin_tickets_page() {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden');
        }

        $ticket_id = isset($_GET['ticket_id']) ? absint($_GET['ticket_id']) : 0;
        if ($ticket_id) {
            $this->admin_ticket_single_page($ticket_id);
            return;
        }

        global $wpdb;
        $table = $this->table('tickets');

        $status = isset($_GET['ticket_status']) ? $this->sanitize_ticket_status($_GET['ticket_status']) : '';
        $priority = isset($_GET['ticket_priority']) ? $this->sanitize_ticket_priority($_GET['ticket_priority']) : '';
        $department = isset($_GET['ticket_department']) ? $this->sanitize_ticket_department($_GET['ticket_department']) : '';
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $paged = isset($_GET['wup_paged']) ? max(1, absint($_GET['wup_paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        $base_url = admin_url('admin.php?page=watan-user-panel-tickets');

        $where = array('1=1');
        $params = array();
        if ($status) {
            $where[] = 'status=%s';
            $params[] = $status;
        }
        if ($priority) {
            $where[] = 'priority=%s';
            $params[] = $priority;
        }
        if ($department) {
            $where[] = 'department=%s';
            $params[] = $department;
        }
        if ($search !== '') {
            $ticket_number = absint(preg_replace('/[^0-9]/', '', $search));
            if ($ticket_number > 0) {
                $where[] = 'id=%d';
                $params[] = $ticket_number;
            } else {
                $where[] = '1=0';
            }
        }

        $where_sql = implode(' AND ', $where);
        $count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
        $total = $params ? (int) $wpdb->get_var($wpdb->prepare($count_sql, $params)) : (int) $wpdb->get_var($count_sql);
        $sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY FIELD(priority,'urgent','high','normal','low'), updated_at DESC LIMIT %d OFFSET %d";
        $tickets = $wpdb->get_results($wpdb->prepare($sql, array_merge($params, array($per_page, $offset))));

        $status_counts = $wpdb->get_results("SELECT status, COUNT(*) as c FROM {$table} GROUP BY status", OBJECT_K);
        $priority_counts = $wpdb->get_results("SELECT priority, COUNT(*) as c FROM {$table} WHERE status!='closed' GROUP BY priority", OBJECT_K);
        $total_open = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status!='closed'");

        $users_map = array();
        if ($tickets) {
            $user_ids = array_values(array_unique(array_map('intval', wp_list_pluck($tickets, 'user_id'))));
            if ($user_ids) {
                foreach (get_users(array('include' => $user_ids, 'fields' => array('ID', 'user_login', 'display_name', 'user_email'))) as $u) {
                    $users_map[(int) $u->ID] = $u;
                }
            }
        }

        echo '<div class="wrap wup-admin wup-admin-v2 wup-ticket-admin"><div class="wup-admin-page-head"><div><h1>مرکز تیکت‌های پنل کاربری وطن</h1><p>مدیریت تیکت‌ها با فیلتر، اولویت‌بندی و صفحه‌بندی استاندارد ۲۰تایی.</p></div><span class="wup-admin-version">v' . esc_html(self::VERSION) . '</span></div>';
        echo '<div class="wup-admin-grid wup-ticket-stats wup-admin-grid-compact">';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n($total_open)) . '</strong><span>تیکت باز</span></div>';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n(isset($priority_counts['urgent']) ? $priority_counts['urgent']->c : 0)) . '</strong><span>فوری</span></div>';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n(isset($priority_counts['high']) ? $priority_counts['high']->c : 0)) . '</strong><span>مهم</span></div>';
        echo '<div class="wup-admin-card wup-stat-card"><strong>' . esc_html(number_format_i18n(isset($status_counts['answered']) ? $status_counts['answered']->c : 0)) . '</strong><span>پاسخ داده شده</span></div>';
        echo '</div>';

        echo '<div class="wup-admin-card wup-ticket-filter wup-admin-filter-card"><form method="get" class="wup-admin-filter"><input type="hidden" name="page" value="watan-user-panel-tickets">';
        echo '<input type="search" name="s" value="' . esc_attr($search) . '" placeholder="جستجو با شماره تیکت؛ مثلا 243">';
        echo '<select name="ticket_status"><option value="">همه وضعیت‌ها</option>';
        foreach ($this->ticket_statuses() as $k => $label) echo '<option value="' . esc_attr($k) . '" ' . selected($status, $k, false) . '>' . esc_html($label) . '</option>';
        echo '</select><select name="ticket_priority"><option value="">همه اولویت‌ها</option>';
        foreach ($this->ticket_priorities() as $k => $label) echo '<option value="' . esc_attr($k) . '" ' . selected($priority, $k, false) . '>' . esc_html($label) . '</option>';
        echo '</select><select name="ticket_department"><option value="">همه دپارتمان‌ها</option>';
        foreach ($this->ticket_departments() as $k => $label) echo '<option value="' . esc_attr($k) . '" ' . selected($department, $k, false) . '>' . esc_html($label) . '</option>';
        echo '</select><button class="button button-primary">فیلتر</button><a class="button" href="' . esc_url($base_url) . '">حذف فیلتر</a></form></div>';

        echo '<div class="wup-admin-table wup-ticket-table"><div class="wup-admin-table-head"><h2>لیست تیکت‌ها</h2><span>' . esc_html(number_format_i18n($total)) . ' مورد</span></div><table><thead><tr><th>عنوان</th><th>کاربر</th><th>دپارتمان</th><th>وضعیت</th><th>اولویت</th><th>آخرین بروزرسانی</th><th>عملیات</th></tr></thead><tbody>';
        if (!$tickets) {
            echo '<tr><td colspan="7">تیکتی پیدا نشد.</td></tr>';
        }
        foreach ($tickets as $t) {
            $u = isset($users_map[(int) $t->user_id]) ? $users_map[(int) $t->user_id] : null;
            $user_label = $u ? ($u->display_name ?: $u->user_login) : '#' . $t->user_id;
            $single_url = admin_url('admin.php?page=watan-user-panel-tickets&ticket_id=' . absint($t->id));
            echo '<tr>';
            echo '<td><a class="wup-ticket-title" href="' . esc_url($single_url) . '"><strong>#' . esc_html($t->id) . ' - ' . esc_html($t->subject) . '</strong></a><small>ایجاد: ' . esc_html(mysql2date('Y/m/d H:i', $t->created_at)) . '</small></td>';
            echo '<td><strong>' . esc_html($user_label) . '</strong>' . ($u ? '<small>' . esc_html($u->user_email) . '</small>' : '') . '</td>';
            echo '<td><span class="wup-badge is-department">' . esc_html($this->ticket_department_label($t->department ?? 'general')) . '</span></td>';
            echo '<td><span class="wup-badge is-status-' . esc_attr($t->status) . '">' . esc_html($this->ticket_status_label($t->status)) . '</span></td>';
            echo '<td><span class="wup-badge is-priority-' . esc_attr($t->priority) . '">' . esc_html($this->ticket_priority_label($t->priority)) . '</span></td>';
            echo '<td>' . esc_html(mysql2date('Y/m/d H:i', $t->updated_at)) . '</td>';
            echo '<td><a class="button button-primary" href="' . esc_url($single_url) . '">باز کردن</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
        echo $this->admin_list_pagination($total, $per_page, $paged, $base_url, array('ticket_status' => $status, 'ticket_priority' => $priority, 'ticket_department' => $department, 's' => $search));
        echo '</div>';
    }

    private function admin_ticket_single_page($ticket_id) {
        global $wpdb;
        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('tickets')} WHERE id=%d", $ticket_id));
        if (!$ticket) {
            echo '<div class="wrap wup-admin"><h1>تیکت پیدا نشد</h1></div>';
            return;
        }

        $user = get_userdata($ticket->user_id);
        $messages = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('ticket_messages')} WHERE ticket_id=%d ORDER BY id ASC", $ticket_id));
        $back = admin_url('admin.php?page=watan-user-panel-tickets');

        echo '<div class="wrap wup-admin wup-ticket-single"><h1><a href="' . esc_url($back) . '" class="button">بازگشت به لیست</a> تیکت #' . esc_html($ticket->id) . ' - ' . esc_html($ticket->subject) . '</h1>';
        echo '<div class="wup-ticket-layout"><main class="wup-ticket-main">';
        echo '<div class="wup-admin-card"><div class="wup-ticket-thread">';
        foreach ($messages as $m) {
            $sender = $m->is_admin ? 'پشتیبانی وطن' : ($user ? ($user->display_name ?: $user->user_login) : 'کاربر');
            echo '<div class="wup-ticket-message ' . ($m->is_admin ? 'is-admin' : 'is-user') . '"><div class="wup-ticket-avatar">' . esc_html(function_exists('mb_substr') ? mb_substr($sender, 0, 1) : substr($sender, 0, 1)) . '</div><div class="wup-ticket-bubble"><strong>' . esc_html($sender) . '</strong><p>' . nl2br(esc_html($m->message)) . '</p><time>' . esc_html(mysql2date('Y/m/d H:i', $m->created_at)) . '</time></div></div>';
        }
        echo '</div></div>';

        echo '<div class="wup-admin-card"><h2>ارسال پاسخ</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_reply_ticket"><input type="hidden" name="ticket_id" value="' . esc_attr($ticket->id) . '">';
        wp_nonce_field('wup_admin_reply_ticket', self::NONCE);
        echo '<textarea class="wup-ticket-reply" name="message" rows="7" placeholder="پاسخ خود را برای کاربر بنویسید..." required></textarea><p><label>بعد از ارسال، وضعیت: <select name="status_after"><option value="answered">پاسخ داده شده</option><option value="open">باز</option><option value="closed">بسته</option></select></label> <button class="button button-primary button-large">ارسال پاسخ</button></p></form></div>';
        echo '</main><aside class="wup-ticket-side">';

        echo '<div class="wup-admin-card"><h2>مشخصات تیکت</h2>';
        echo '<p><strong>کاربر:</strong> ' . esc_html($user ? ($user->display_name ?: $user->user_login) : $ticket->user_id) . '</p>';
        echo '<p><strong>ایمیل:</strong> ' . esc_html($user ? $user->user_email : '-') . '</p>';
        echo '<p><strong>ایجاد:</strong> ' . esc_html(mysql2date('Y/m/d H:i', $ticket->created_at)) . '</p>';
        echo '<p><strong>آخرین بروزرسانی:</strong> ' . esc_html(mysql2date('Y/m/d H:i', $ticket->updated_at)) . '</p>';
        echo '<hr><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_ticket_status"><input type="hidden" name="ticket_id" value="' . esc_attr($ticket->id) . '">';
        wp_nonce_field('wup_admin_ticket_status', self::NONCE);
        echo '<label>وضعیت<select name="status">';
        foreach ($this->ticket_statuses() as $k => $label) echo '<option value="' . esc_attr($k) . '" ' . selected($ticket->status, $k, false) . '>' . esc_html($label) . '</option>';
        echo '</select></label><label>اولویت<select name="priority">';
        foreach ($this->ticket_priorities() as $k => $label) echo '<option value="' . esc_attr($k) . '" ' . selected($ticket->priority, $k, false) . '>' . esc_html($label) . '</option>';
        echo '</select></label><label>دپارتمان<select name="department">';
        foreach ($this->ticket_departments() as $k => $label) echo '<option value="' . esc_attr($k) . '" ' . selected(($ticket->department ?? 'general'), $k, false) . '>' . esc_html($label) . '</option>';
        echo '</select></label><button class="button button-primary">ذخیره وضعیت</button></form></div>';
        echo '</aside></div></div>';
    }

    public function admin_reply_ticket() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_reply_ticket', self::NONCE);
        global $wpdb;
        $tid = absint($_POST['ticket_id'] ?? 0);
        $message = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        if (!$tid || $message === '') {
            wp_safe_redirect(wp_get_referer()); exit;
        }
        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('tickets')} WHERE id=%d", $tid));
        $now = current_time('mysql');
        $status = $this->sanitize_ticket_status($_POST['status_after'] ?? 'answered');
        $wpdb->insert($this->table('ticket_messages'), array('ticket_id' => $tid, 'user_id' => get_current_user_id(), 'is_admin' => 1, 'message' => $message, 'created_at' => $now));
        $wpdb->update($this->table('tickets'), array('status' => $status ?: 'answered', 'updated_at' => $now), array('id' => $tid));
        if ($ticket) {
            $url = add_query_arg(array('wup_tab' => 'tickets', 'ticket_id' => $tid), $this->panel_url());
            $this->create_notification($ticket->user_id, 'ticket_answered', 'پاسخ جدید به تیکت شما', $ticket->subject, $url);
        }
        wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-tickets&ticket_id=' . $tid)); exit;
    }

    public function admin_ticket_status() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_ticket_status', self::NONCE);
        global $wpdb;
        $tid = absint($_POST['ticket_id'] ?? 0);
        if (!$tid) {
            wp_safe_redirect(wp_get_referer()); exit;
        }
        $wpdb->update($this->table('tickets'), array(
            'status' => $this->sanitize_ticket_status($_POST['status'] ?? 'open') ?: 'open',
            'priority' => $this->sanitize_ticket_priority($_POST['priority'] ?? 'normal'),
            'department' => $this->sanitize_ticket_department($_POST['department'] ?? 'general'),
            'updated_at' => current_time('mysql'),
        ), array('id' => $tid));
        wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-tickets&ticket_id=' . $tid)); exit;
    }

    private function ticket_statuses() {
        return array('open' => 'باز', 'answered' => 'پاسخ داده شده', 'pending' => 'در انتظار کاربر', 'closed' => 'بسته');
    }

    private function ticket_priorities() {
        return array('low' => 'کم', 'normal' => 'معمولی', 'high' => 'مهم', 'urgent' => 'فوری');
    }

    private function ticket_departments() {
        return array('general' => 'عمومی', 'technical' => 'فنی', 'subscription' => 'اشتراک و پرداخت', 'content' => 'فیلم و محتوا', 'income' => 'صندوق درآمد');
    }

    private function sanitize_ticket_status($value) {
        $value = sanitize_key(wp_unslash($value));
        return array_key_exists($value, $this->ticket_statuses()) ? $value : '';
    }

    private function sanitize_ticket_priority($value) {
        $value = sanitize_key(wp_unslash($value));
        return array_key_exists($value, $this->ticket_priorities()) ? $value : 'normal';
    }

    private function sanitize_ticket_department($value) {
        $value = sanitize_key(wp_unslash($value));
        return array_key_exists($value, $this->ticket_departments()) ? $value : 'general';
    }

    private function ticket_status_label($value) {
        $items = $this->ticket_statuses();
        return isset($items[$value]) ? $items[$value] : $value;
    }

    private function ticket_priority_label($value) {
        $items = $this->ticket_priorities();
        return isset($items[$value]) ? $items[$value] : $value;
    }

    private function ticket_department_label($value) {
        $items = $this->ticket_departments();
        return isset($items[$value]) ? $items[$value] : $value;
    }

    public function admin_user_phone_column($columns) {
        $columns['wup_phone'] = 'شماره موبایل';
        return $columns;
    }

    public function admin_user_phone_column_value($value, $column_name, $user_id) {
        if ($column_name !== 'wup_phone') {
            return $value;
        }
        $phone = get_user_meta($user_id, 'wup_phone', true);
        if (!$phone) {
            $phone = get_user_meta($user_id, 'billing_phone', true);
        }
        return $phone ? esc_html($phone) : '—';
    }

    public function admin_income_page() {
        global $wpdb;
        $tab = isset($_GET['wup_income_tab']) ? sanitize_key(wp_unslash($_GET['wup_income_tab'])) : 'links';
        $allowed_tabs = array('links', 'events', 'users', 'withdrawals');
        if (!in_array($tab, $allowed_tabs, true)) {
            $tab = 'links';
        }
        $paged = isset($_GET['wup_paged']) ? max(1, absint($_GET['wup_paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        $base_url = admin_url('admin.php?page=watan-user-panel-income');
        $tabs = array('links' => 'لینک‌ها', 'events' => 'رویدادها', 'users' => 'کاربران', 'withdrawals' => 'درخواست‌های برداشت');

        echo '<div class="wrap wup-admin"><h1>صندوق درآمد</h1><nav class="nav-tab-wrapper wup-admin-tabs">';
        foreach ($tabs as $key => $label) {
            $url = add_query_arg(array('wup_income_tab' => $key, 'wup_paged' => 1), $base_url);
            echo '<a class="nav-tab ' . esc_attr($tab === $key ? 'nav-tab-active' : '') . '" href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
        }
        echo '</nav><div class="wup-admin-table">';

        if ($tab === 'links') {
            $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('income_links')}");
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('income_links')} ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset));
            echo '<h2>لینک‌های معرفی فیلم</h2><table><tr><th>کاربر</th><th>موبایل</th><th>فیلم</th><th>کلیک</th><th>ثبت‌نام/ورود</th><th>کامل</th><th>درآمد</th></tr>';
            foreach ($rows as $l) {
                $u = get_userdata($l->user_id);
                $phone = get_user_meta($l->user_id, 'wup_phone', true) ?: get_user_meta($l->user_id, 'billing_phone', true);
                echo '<tr><td>' . esc_html($u ? $u->user_login : $l->user_id) . '</td><td>' . esc_html($phone ?: '—') . '</td><td>' . esc_html(get_the_title($l->post_id)) . '</td><td>' . esc_html($l->clicks) . '</td><td>' . esc_html($l->registered_views) . '</td><td>' . esc_html($l->completed_views) . '</td><td>' . esc_html(number_format_i18n($l->earning_toman)) . '</td></tr>';
            }
            echo '</table>' . $this->admin_pagination($total, $per_page, $paged, $tab, $base_url);
        } elseif ($tab === 'events') {
            $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('income_events')} WHERE event_type<>'cashout_request'");
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('income_events')} WHERE event_type<>'cashout_request' ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset));
            echo '<h2>رویدادهای صندوق درآمد</h2><table><tr><th>نوع</th><th>معرف</th><th>بیننده/کاربر</th><th>فیلم</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th></tr>';
            foreach ($rows as $e) {
                echo '<tr><td>' . esc_html($e->event_type) . '</td><td>' . esc_html($this->admin_user_label($e->referrer_id)) . '</td><td>' . esc_html($this->admin_user_label($e->viewer_id)) . '</td><td>' . esc_html($e->post_id ? get_the_title($e->post_id) : '—') . '</td><td>' . esc_html(number_format_i18n($e->amount_toman)) . '</td><td>' . esc_html($e->status) . '</td><td>' . esc_html(mysql2date('Y/m/d H:i', $e->created_at)) . '</td></tr>';
            }
            echo '</table>' . $this->admin_pagination($total, $per_page, $paged, $tab, $base_url);
        } elseif ($tab === 'users') {
            $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('user_income')}");
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('user_income')} ORDER BY balance_toman DESC, updated_at DESC LIMIT %d OFFSET %d", $per_page, $offset));
            echo '<h2>موجودی کاربران</h2><table><tr><th>کاربر</th><th>نام نمایشی</th><th>موبایل</th><th>موجودی</th><th>آخرین بروزرسانی</th></tr>';
            foreach ($rows as $r) {
                $u = get_userdata($r->user_id);
                $phone = get_user_meta($r->user_id, 'wup_phone', true) ?: get_user_meta($r->user_id, 'billing_phone', true);
                echo '<tr><td>' . esc_html($u ? $u->user_login : $r->user_id) . '</td><td>' . esc_html($u ? $u->display_name : '—') . '</td><td>' . esc_html($phone ?: '—') . '</td><td>' . esc_html(number_format_i18n($r->balance_toman)) . ' تومان</td><td>' . esc_html(mysql2date('Y/m/d H:i', $r->updated_at)) . '</td></tr>';
            }
            echo '</table>' . $this->admin_pagination($total, $per_page, $paged, $tab, $base_url);
        } else {
            $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('income_events')} WHERE event_type='cashout_request'");
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->table('income_events')} WHERE event_type='cashout_request' ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset));
            echo '<h2>درخواست‌های برداشت</h2><table><tr><th>کاربر</th><th>موبایل</th><th>مبلغ</th><th>شماره کارت / شبا</th><th>وضعیت</th><th>تاریخ</th><th>اقدام</th></tr>';
            foreach ($rows as $e) {
                $phone = get_user_meta($e->referrer_id, 'wup_phone', true) ?: get_user_meta($e->referrer_id, 'billing_phone', true);
                $meta = $this->income_event_meta($e);
                $payout_account = !empty($meta['payout_account']) ? $meta['payout_account'] : '—';
                echo '<tr><td>' . esc_html($this->admin_user_label($e->referrer_id)) . '</td><td>' . esc_html($phone ?: '—') . '</td><td>' . esc_html(number_format_i18n($e->amount_toman)) . ' تومان</td><td dir="ltr">' . esc_html($payout_account) . '</td><td>' . esc_html($e->status) . '</td><td>' . esc_html(mysql2date('Y/m/d H:i', $e->created_at)) . '</td><td>';
                if ($e->status === 'pending') {
                    echo '<form class="wup-inline-admin-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_income_event"><input type="hidden" name="event_id" value="' . esc_attr($e->id) . '">';
                    wp_nonce_field('wup_admin_income_event', self::NONCE);
                    echo '<button class="button button-primary" name="event_status" value="paid">پرداخت شد</button> <button class="button" name="event_status" value="rejected">رد شد</button></form>';
                } else {
                    echo '—';
                }
                echo '</td></tr>';
            }
            echo '</table>' . $this->admin_pagination($total, $per_page, $paged, $tab, $base_url);
        }

        echo '</div></div>';
    }

    public function admin_orders_page() {
        global $wpdb;
        $status_f = isset($_GET['wup_status']) ? sanitize_key(wp_unslash($_GET['wup_status'])) : '';
        $gateway_f = isset($_GET['wup_gateway']) ? sanitize_key(wp_unslash($_GET['wup_gateway'])) : '';
        $paged = isset($_GET['wup_paged']) ? max(1, absint($_GET['wup_paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        $base_url = admin_url('admin.php?page=watan-user-panel-orders');

        $where = array('1=1');
        $args = array();
        if (in_array($status_f, array('paid', 'pending', 'failed'), true)) {
            $where[] = 'p.status=%s';
            $args[] = $status_f;
        }
        if (in_array($gateway_f, array('zibal', 'zarinpal'), true)) {
            $where[] = 'p.gateway=%s';
            $args[] = $gateway_f;
        }
        $where_sql = implode(' AND ', $where);

        $total_revenue = (int) $wpdb->get_var("SELECT COALESCE(SUM(amount_toman),0) FROM {$this->table('payments')} WHERE status='paid'");
        $count_paid = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('payments')} WHERE status='paid'");
        $count_pending = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('payments')} WHERE status='pending'");
        $count_failed = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->table('payments')} WHERE status='failed'");

        $chart_days = 30;
        $chart_rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(paid_at) d, SUM(amount_toman) total FROM {$this->table('payments')} WHERE status='paid' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL %d DAY) GROUP BY DATE(paid_at)",
            $chart_days
        ));
        $by_day = array();
        foreach ($chart_rows as $r) {
            $by_day[$r->d] = (int) $r->total;
        }
        $labels = array();
        $values = array();
        for ($i = $chart_days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date_i18n('m/d', strtotime($d));
            $values[] = $by_day[$d] ?? 0;
        }

        $count_sql = "SELECT COUNT(*) FROM {$this->table('payments')} p WHERE {$where_sql}";
        $total = $args ? (int) $wpdb->get_var($wpdb->prepare($count_sql, $args)) : (int) $wpdb->get_var($count_sql);
        $list_sql = "SELECT p.*, pl.title AS plan_title FROM {$this->table('payments')} p LEFT JOIN {$this->table('plans')} pl ON pl.id=p.plan_id WHERE {$where_sql} ORDER BY p.id DESC LIMIT %d OFFSET %d";
        $rows = $wpdb->get_results($wpdb->prepare($list_sql, array_merge($args, array($per_page, $offset))));

        echo '<div class="wrap wup-admin"><h1>سفارشات</h1>';
        echo '<div class="wup-admin-grid">';
        echo '<div class="wup-admin-card"><strong>' . esc_html(number_format_i18n($total_revenue)) . '</strong><span>درآمد کل (تومان)</span></div>';
        echo '<div class="wup-admin-card"><strong>' . esc_html(number_format_i18n($count_paid)) . '</strong><span>سفارش موفق</span></div>';
        echo '<div class="wup-admin-card"><strong>' . esc_html(number_format_i18n($count_pending)) . '</strong><span>در انتظار پرداخت</span></div>';
        echo '<div class="wup-admin-card"><strong>' . esc_html(number_format_i18n($count_failed)) . '</strong><span>ناموفق</span></div>';
        echo '</div>';

        echo '<div class="wup-admin-card" style="margin-bottom:20px"><h2>روند درآمد ۳۰ روز اخیر</h2><canvas id="wup-orders-chart" height="90"></canvas></div>';
        echo '<script>document.addEventListener("DOMContentLoaded",function(){if(typeof Chart==="undefined")return;var ctx=document.getElementById("wup-orders-chart");if(!ctx)return;new Chart(ctx,{type:"line",data:{labels:' . wp_json_encode($labels) . ',datasets:[{label:"درآمد (تومان)",data:' . wp_json_encode($values) . ',borderColor:"#8b5cf6",backgroundColor:"rgba(139,92,246,.12)",fill:true,tension:.3,pointRadius:2}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});});</script>';

        echo '<form method="get" class="wup-ticket-filter" style="margin:16px 0"><input type="hidden" name="page" value="watan-user-panel-orders">';
        echo '<select name="wup_status"><option value="">همه وضعیت‌ها</option><option value="paid" ' . selected($status_f, 'paid', false) . '>موفق</option><option value="pending" ' . selected($status_f, 'pending', false) . '>در انتظار</option><option value="failed" ' . selected($status_f, 'failed', false) . '>ناموفق</option></select>';
        echo '<select name="wup_gateway"><option value="">همه درگاه‌ها</option><option value="zibal" ' . selected($gateway_f, 'zibal', false) . '>زیبال</option><option value="zarinpal" ' . selected($gateway_f, 'zarinpal', false) . '>زرین‌پال</option></select>';
        echo '<button class="button">اعمال فیلتر</button></form>';

        echo '<div class="wup-admin-table"><table><tr><th>#</th><th>کاربر</th><th>اشتراک</th><th>مبلغ</th><th>درگاه</th><th>وضعیت</th><th>کد پیگیری</th><th>تاریخ ثبت</th><th>تاریخ پرداخت</th></tr>';
        foreach ($rows as $o) {
            $status_labels = array('paid' => 'موفق', 'pending' => 'در انتظار', 'failed' => 'ناموفق');
            $gateway_labels = array('zibal' => 'زیبال', 'zarinpal' => 'زرین‌پال');
            echo '<tr><td>' . esc_html($o->id) . '</td><td>' . esc_html($this->admin_user_label($o->user_id)) . '</td><td>' . esc_html($o->plan_title ?: '—') . '</td><td>' . esc_html(number_format_i18n($o->amount_toman)) . ' تومان</td><td>' . esc_html($gateway_labels[$o->gateway] ?? $o->gateway) . '</td><td><span class="wup-badge is-status-' . esc_attr($o->status) . '">' . esc_html($status_labels[$o->status] ?? $o->status) . '</span></td><td dir="ltr">' . esc_html($o->track_id ?: '—') . '</td><td>' . esc_html(mysql2date('Y/m/d H:i', $o->created_at)) . '</td><td>' . esc_html($o->paid_at ? mysql2date('Y/m/d H:i', $o->paid_at) : '—') . '</td></tr>';
        }
        if (!$rows) {
            echo '<tr><td colspan="9">سفارشی یافت نشد.</td></tr>';
        }
        echo '</table></div>';

        $max_page = max(1, (int) ceil($total / $per_page));
        if ($max_page > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            for ($i = 1; $i <= $max_page; $i++) {
                $url = add_query_arg(array('wup_status' => $status_f, 'wup_gateway' => $gateway_f, 'wup_paged' => $i), $base_url);
                echo '<a class="button ' . esc_attr($i === $paged ? 'button-primary' : '') . '" href="' . esc_url($url) . '">' . esc_html($i) . '</a> ';
            }
            echo '</div></div>';
        }
        echo '</div>';
    }


    private function admin_list_pagination($total, $per_page, $current, $base_url, $query_args = array()) {
        $total = max(0, (int) $total);
        $per_page = max(1, (int) $per_page);
        $current = max(1, (int) $current);
        $max = max(1, (int) ceil($total / $per_page));
        if ($max <= 1) return '';
        $query_args = array_filter((array) $query_args, function($v) { return $v !== '' && $v !== null; });
        $out = '<div class="wup-admin-pagination"><span>صفحه ' . esc_html(number_format_i18n($current)) . ' از ' . esc_html(number_format_i18n($max)) . '</span><div>';
        $dots = false;
        for ($i = 1; $i <= $max; $i++) {
            if ($i === 1 || $i === $max || abs($i - $current) <= 2) {
                $url = add_query_arg(array_merge($query_args, array('wup_paged' => $i)), $base_url);
                $out .= '<a class="button ' . esc_attr($i === $current ? 'button-primary' : '') . '" href="' . esc_url($url) . '">' . esc_html(number_format_i18n($i)) . '</a> ';
                $dots = false;
            } elseif (!$dots) {
                $out .= '<span class="wup-pagination-dots">…</span> ';
                $dots = true;
            }
        }
        return $out . '</div></div>';
    }

    private function admin_pagination($total, $per_page, $current, $tab, $base_url) {
        $max = max(1, (int) ceil($total / $per_page));
        if ($max <= 1) return '';
        $out = '<div class="tablenav"><div class="tablenav-pages">';
        for ($i = 1; $i <= $max; $i++) {
            $url = add_query_arg(array('wup_income_tab' => $tab, 'wup_paged' => $i), $base_url);
            $out .= '<a class="button ' . esc_attr($i === (int) $current ? 'button-primary' : '') . '" href="' . esc_url($url) . '">' . esc_html($i) . '</a> ';
        }
        return $out . '</div></div>';
    }

    private function admin_user_label($user_id) {
        $user_id = absint($user_id);
        if (!$user_id) return '—';
        $u = get_userdata($user_id);
        return $u ? $u->user_login : (string) $user_id;
    }

    public function admin_income_event() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_income_event', self::NONCE);
        global $wpdb;
        $event_id = absint($_POST['event_id'] ?? 0);
        $status = isset($_POST['event_status']) ? sanitize_key(wp_unslash($_POST['event_status'])) : '';
        if (!$event_id || !in_array($status, array('paid','rejected'), true)) {
            wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-income&wup_income_tab=withdrawals'));
            exit;
        }
        $event = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('income_events')} WHERE id=%d AND event_type='cashout_request'", $event_id));
        if ($event && $event->status === 'pending') {
            $event_meta = $this->income_event_meta($event);
            $balance_reserved = !empty($event_meta['balance_reserved']);
            $claimed = $wpdb->query($wpdb->prepare(
                "UPDATE {$this->table('income_events')} SET status='processing' WHERE id=%d AND status='pending' AND event_type='cashout_request'",
                $event_id
            ));
            if ($claimed !== 1) {
                wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-income&wup_income_tab=withdrawals'));
                exit;
            }
            if ($status === 'paid') {
                $deducted = 1;
                if (!$balance_reserved) {
                    $deducted = $wpdb->query($wpdb->prepare(
                        "UPDATE {$this->table('user_income')} SET balance_toman=balance_toman-%d, updated_at=%s WHERE user_id=%d AND balance_toman >= %d",
                        (int) $event->amount_toman,
                        current_time('mysql'),
                        (int) $event->referrer_id,
                        (int) $event->amount_toman
                    ));
                }
                if ($deducted === 1) {
                    $paid = $wpdb->update($this->table('income_events'), array('status' => 'paid'), array('id' => $event_id, 'status' => 'processing'), array('%s'), array('%d', '%s'));
                    if ($paid === 1) {
                        $this->create_notification((int) $event->referrer_id, 'cashout_paid', 'درخواست برداشت شما پرداخت شد', number_format_i18n($event->amount_toman) . ' تومان', add_query_arg('wup_tab', 'income', $this->panel_url()));
                    }
                } else {
                    $wpdb->update($this->table('income_events'), array('status' => 'pending'), array('id' => $event_id, 'status' => 'processing'));
                }
            } else {
                $rejected = $wpdb->update($this->table('income_events'), array('status' => 'rejected'), array('id' => $event_id, 'status' => 'processing'), array('%s'), array('%d', '%s'));
                if ($rejected === 1) {
                    if ($balance_reserved) {
                        $this->increase_income_balance((int) $event->referrer_id, (int) $event->amount_toman);
                    }
                    $this->create_notification((int) $event->referrer_id, 'cashout_rejected', 'درخواست برداشت شما رد شد', number_format_i18n($event->amount_toman) . ' تومان', add_query_arg('wup_tab', 'income', $this->panel_url()));
                }
            }
        }
        wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-income&wup_income_tab=withdrawals'));
        exit;
    }

    private function announcement_group_from_id($id) {
        global $wpdb;
        $id = absint($id);
        if (!$id) return null;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table('notifications')} WHERE id=%d AND type='announcement'", $id));
    }

    public function admin_announcements_page() {
        global $wpdb;
        $notice = isset($_GET['wup_notice']) ? sanitize_key(wp_unslash($_GET['wup_notice'])) : '';
        $edit_id = isset($_GET['edit_announcement']) ? absint($_GET['edit_announcement']) : 0;
        $edit_item = $edit_id ? $this->announcement_group_from_id($edit_id) : null;
        $paged = isset($_GET['wup_paged']) ? max(1, absint($_GET['wup_paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;
        $base_url = admin_url('admin.php?page=watan-user-panel-announcements');
        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM (SELECT MIN(id) FROM {$this->table('notifications')} WHERE type='announcement' GROUP BY title, message, created_at) x");
        $items = $wpdb->get_results($wpdb->prepare("SELECT MIN(id) AS group_id, title, message, created_at, COUNT(*) AS recipient_count FROM {$this->table('notifications')} WHERE type='announcement' GROUP BY title, message, created_at ORDER BY created_at DESC LIMIT %d OFFSET %d", $per_page, $offset));

        echo '<div class="wrap wup-admin wup-admin-v2"><div class="wup-admin-page-head"><div><h1>اعلان‌های کاربران</h1><p>ساخت، ویرایش و مدیریت اعلان‌ها با لیست صفحه‌بندی‌شده.</p></div><span class="wup-admin-version">v' . esc_html(self::VERSION) . '</span></div>';
        if ($notice === 'announcement_sent') {
            echo '<div class="notice notice-success is-dismissible"><p>اعلان با موفقیت ثبت و ارسال شد.</p></div>';
        } elseif ($notice === 'announcement_updated') {
            echo '<div class="notice notice-success is-dismissible"><p>اعلان با موفقیت ویرایش شد.</p></div>';
        } elseif ($notice === 'announcement_deleted') {
            echo '<div class="notice notice-success is-dismissible"><p>اعلان حذف شد.</p></div>';
        }

        echo '<div class="wup-admin-layout-2">';
        echo '<div class="wup-admin-card">';
        echo '<h2>' . esc_html($edit_item ? 'ویرایش اعلان' : 'ثبت اعلان جدید') . '</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="wup-form wup-admin-modern-form">';
        if ($edit_item) {
            echo '<input type="hidden" name="action" value="wup_admin_update_announcement">';
            echo '<input type="hidden" name="announcement_id" value="' . esc_attr($edit_item->id) . '">';
            wp_nonce_field('wup_admin_update_announcement_' . absint($edit_item->id), self::NONCE);
        } else {
            echo '<input type="hidden" name="action" value="wup_admin_send_announcement">';
            wp_nonce_field('wup_admin_send_announcement', self::NONCE);
        }
        echo '<label>عنوان اعلان<input type="text" name="title" class="regular-text" value="' . esc_attr($edit_item ? $edit_item->title : '') . '" required></label>';
        echo '<label>متن اعلان<textarea name="message" rows="7" required>' . esc_textarea($edit_item ? $edit_item->message : '') . '</textarea></label>';
        if (!$edit_item) {
            echo '<label>ارسال برای<select name="target_type"><option value="all">همه کاربران</option><option value="single">یک کاربر مشخص</option></select></label>';
            echo '<label>شناسه کاربر <small>فقط برای حالت تک کاربر</small><input type="number" min="1" name="target_user_id" class="small-text"></label>';
            echo '<p><button class="button button-primary button-large">ارسال اعلان</button></p>';
        } else {
            echo '<p><button class="button button-primary button-large">ذخیره ویرایش</button> <a class="button" href="' . esc_url($base_url) . '">انصراف</a></p>';
            echo '<p class="description">ویرایش روی همه دریافت‌کننده‌های همین اعلان اعمال می‌شود.</p>';
        }
        echo '</form></div>';

        echo '<div class="wup-admin-table"><div class="wup-admin-table-head"><h2>آخرین اعلان‌ها</h2><span>' . esc_html(number_format_i18n($total)) . ' اعلان</span></div>';
        if (!$items) {
            echo '<p class="wup-admin-empty">هنوز اعلانی ثبت نشده است.</p>';
        } else {
            echo '<table><thead><tr><th>عنوان</th><th>خلاصه متن</th><th>دریافت‌کننده</th><th>تاریخ</th><th>عملیات</th></tr></thead><tbody>';
            foreach ($items as $item) {
                $edit_url = add_query_arg(array('page' => 'watan-user-panel-announcements', 'edit_announcement' => absint($item->group_id)), admin_url('admin.php'));
                echo '<tr>';
                echo '<td><strong>' . esc_html($item->title) . '</strong></td>';
                echo '<td>' . esc_html(wp_trim_words($item->message, 20)) . '</td>';
                echo '<td><span class="wup-badge is-department">' . esc_html(number_format_i18n((int) $item->recipient_count)) . '</span></td>';
                echo '<td>' . esc_html(mysql2date('Y/m/d H:i', $item->created_at)) . '</td>';
                echo '<td style="white-space:nowrap"><a class="button button-small" href="' . esc_url($edit_url) . '">ویرایش</a> ';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline" onsubmit="return confirm(\'این اعلان حذف شود؟\');">';
                echo '<input type="hidden" name="action" value="wup_admin_delete_announcement"><input type="hidden" name="announcement_id" value="' . esc_attr($item->group_id) . '">';
                wp_nonce_field('wup_admin_delete_announcement_' . absint($item->group_id), self::NONCE);
                echo '<button class="button button-small button-link-delete">حذف</button></form></td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';
        echo $this->admin_list_pagination($total, $per_page, $paged, $base_url);
        echo '</div>';
    }

    public function admin_send_announcement() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        check_admin_referer('wup_admin_send_announcement', self::NONCE);
        global $wpdb;
        $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $message = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        $target_type = sanitize_key(wp_unslash($_POST['target_type'] ?? 'all'));
        $target_user_id = absint($_POST['target_user_id'] ?? 0);
        if ($title === '' || $message === '') {
            wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-announcements')); exit;
        }
        $user_ids = array();
        if ($target_type === 'single' && $target_user_id) {
            $user = get_userdata($target_user_id);
            if ($user) {
                $user_ids[] = (int) $user->ID;
            }
        } else {
            $user_ids = get_users(array('fields' => 'ID'));
        }
        $user_ids = array_values(array_unique(array_filter(array_map('absint', $user_ids))));
        $now = current_time('mysql');
        foreach ($user_ids as $user_id) {
            $wpdb->insert($this->table('notifications'), array(
                'user_id' => $user_id,
                'type' => 'announcement',
                'title' => $title,
                'message' => $message,
                'url' => '',
                'is_read' => 0,
                'created_at' => $now,
            ), array('%d','%s','%s','%s','%s','%d','%s'));
        }
        wp_safe_redirect(add_query_arg(array('page' => 'watan-user-panel-announcements', 'wup_notice' => 'announcement_sent'), admin_url('admin.php'))); exit;
    }

    public function admin_update_announcement() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        $id = absint($_POST['announcement_id'] ?? 0);
        check_admin_referer('wup_admin_update_announcement_' . $id, self::NONCE);
        global $wpdb;
        $row = $this->announcement_group_from_id($id);
        if (!$row) {
            wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-announcements')); exit;
        }
        $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $message = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        if ($title === '' || $message === '') {
            wp_safe_redirect(admin_url('admin.php?page=watan-user-panel-announcements&edit_announcement=' . $id)); exit;
        }
        $wpdb->update(
            $this->table('notifications'),
            array('title' => $title, 'message' => $message),
            array('type' => 'announcement', 'title' => $row->title, 'message' => $row->message, 'created_at' => $row->created_at),
            array('%s','%s'),
            array('%s','%s','%s','%s')
        );
        wp_safe_redirect(add_query_arg(array('page' => 'watan-user-panel-announcements', 'wup_notice' => 'announcement_updated'), admin_url('admin.php'))); exit;
    }

    public function admin_delete_announcement() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        $id = absint($_POST['announcement_id'] ?? 0);
        check_admin_referer('wup_admin_delete_announcement_' . $id, self::NONCE);
        global $wpdb;
        $row = $this->announcement_group_from_id($id);
        if ($row) {
            $wpdb->delete(
                $this->table('notifications'),
                array('type' => 'announcement', 'title' => $row->title, 'message' => $row->message, 'created_at' => $row->created_at),
                array('%s','%s','%s','%s')
            );
        }
        wp_safe_redirect(add_query_arg(array('page' => 'watan-user-panel-announcements', 'wup_notice' => 'announcement_deleted'), admin_url('admin.php'))); exit;
    }

    public function admin_settings_page() {
        $s = $this->settings();
        echo '<div class="wrap wup-admin"><h1>تنظیمات پنل کاربری وطن</h1><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wup_admin_save_settings">';
        wp_nonce_field('wup_admin_save_settings', self::NONCE);
        echo '<input type="hidden" name="settings_context" value="full">';
        echo '<table class="form-table">';
        echo '<tr><th>درگاه پرداخت فعال</th><td><select name="active_gateway"><option value="zibal" ' . selected($s['active_gateway'], 'zibal', false) . '>زیبال</option><option value="zarinpal" ' . selected($s['active_gateway'], 'zarinpal', false) . '>زرین‌پال</option></select><p class="description">درگاهی که برای خرید اشتراک کاربران استفاده می‌شود.</p></td></tr>';
        echo '<tr><th>مرچنت زیبال</th><td><input class="regular-text" name="zibal_merchant" value="' . esc_attr($s['zibal_merchant']) . '"></td></tr><tr><th>Sandbox زیبال</th><td><label><input type="checkbox" name="zibal_sandbox" value="yes" ' . checked($s['zibal_sandbox'],'yes',false) . '> فعال</label></td></tr>';
        echo '<tr><th>مرچنت آی‌دی زرین‌پال</th><td><input class="regular-text" dir="ltr" name="zarinpal_merchant" value="' . esc_attr($s['zarinpal_merchant']) . '" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></td></tr><tr><th>Sandbox زرین‌پال</th><td><label><input type="checkbox" name="zarinpal_sandbox" value="yes" ' . checked($s['zarinpal_sandbox'],'yes',false) . '> فعال</label></td></tr>';
        echo '<tr><th>روز اشتراک رایگان معرف</th><td><input type="number" name="free_referral_days" value="' . esc_attr($s['free_referral_days']) . '"></td></tr><tr><th>پاداش ثبت‌نام معرف / تومان</th><td><input type="number" name="referrer_signup_reward" value="' . esc_attr($s['referrer_signup_reward']) . '"></td></tr><tr><th>پاداش تماشای کامل / تومان</th><td><input type="number" name="income_complete_reward" value="' . esc_attr($s['income_complete_reward']) . '"></td></tr>';
        echo '<tr><th>قیمت هر ماه در اشتراک دلخواه</th><td><input type="number" min="0" name="custom_month_price_toman" value="' . esc_attr($s['custom_month_price_toman']) . '"> تومان</td></tr>';
        echo '<tr><th>قیمت هر درخواست فیلم</th><td><input type="number" min="0" name="custom_movie_request_price_toman" value="' . esc_attr($s['custom_movie_request_price_toman']) . '"> تومان</td></tr>';
        echo '<tr><th>قیمت هر درخواست کد معرفی</th><td><input type="number" min="0" name="custom_referral_code_price_toman" value="' . esc_attr($s['custom_referral_code_price_toman']) . '"> تومان</td></tr>';
        echo '<tr><th>حداکثرهای اشتراک دلخواه</th><td><input type="number" min="1" name="custom_max_months" value="' . esc_attr($s['custom_max_months']) . '" placeholder="حداکثر ماه"> <input type="number" min="0" name="custom_max_movie_requests" value="' . esc_attr($s['custom_max_movie_requests']) . '" placeholder="حداکثر درخواست فیلم"> <input type="number" min="0" name="custom_max_referral_codes" value="' . esc_attr($s['custom_max_referral_codes']) . '" placeholder="حداکثر کد معرفی"></td></tr>';
        echo '<tr><th>دکمه علاقه‌مندی خودکار</th><td><label><input type="checkbox" name="auto_favorite_button" value="yes" ' . checked($s['auto_favorite_button'],'yes',false) . '> فعال</label></td></tr><tr><th>ثبت‌نام الزامی برای تماشا</th><td><label><input type="checkbox" name="require_login_to_watch" value="yes" ' . checked($s['require_login_to_watch'],'yes',false) . '> کاربران برای تماشای فیلم و سریال باید وارد شوند</label><p class="description">اگر خاموش باشد تماشای عادی آزاد است؛ اما لینک‌های دعوت فیلم همچنان ثبت‌نام الزامی دارند.</p></td></tr></table><button class="button button-primary">ذخیره تنظیمات</button></form></div>';
    }

    public function admin_save_settings() {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wup_admin_save_settings', self::NONCE);
        $s = $this->settings();
        $context = sanitize_key(wp_unslash($_POST['settings_context'] ?? 'full'));
        if ($context === 'full') {
            $active_gateway = sanitize_key(wp_unslash($_POST['active_gateway'] ?? ''));
            $s['active_gateway'] = in_array($active_gateway, array('zibal', 'zarinpal'), true) ? $active_gateway : 'zibal';
            $s['zibal_merchant'] = sanitize_text_field(wp_unslash($_POST['zibal_merchant'] ?? ''));
            $s['zibal_sandbox'] = !empty($_POST['zibal_sandbox']) ? 'yes' : 'no';
            $s['zarinpal_merchant'] = sanitize_text_field(wp_unslash($_POST['zarinpal_merchant'] ?? ''));
            $s['zarinpal_sandbox'] = !empty($_POST['zarinpal_sandbox']) ? 'yes' : 'no';
            $s['free_referral_days'] = absint($_POST['free_referral_days'] ?? 0);
            $s['referrer_signup_reward'] = absint($_POST['referrer_signup_reward'] ?? 0);
            $s['income_complete_reward'] = absint($_POST['income_complete_reward'] ?? 0);
            $s['auto_favorite_button'] = !empty($_POST['auto_favorite_button']) ? 'yes' : 'no';
            $s['require_login_to_watch'] = !empty($_POST['require_login_to_watch']) ? 'yes' : 'no';
        } elseif ($context !== 'pricing') {
            wp_die('Invalid settings context.');
        }

        $price_fields = array(
            'custom_month_price_toman',
            'custom_movie_request_price_toman',
            'custom_referral_code_price_toman',
            'custom_max_movie_requests',
            'custom_max_referral_codes',
        );
        foreach ($price_fields as $field) {
            if (array_key_exists($field, $_POST)) {
                $s[$field] = absint($_POST[$field]);
            }
        }
        if (array_key_exists('custom_max_months', $_POST)) {
            $s['custom_max_months'] = max(1, absint($_POST['custom_max_months']));
        }
        update_option(self::OPTION_SETTINGS, $s);
        wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=watan-user-panel-settings')); exit;
    }
}

register_activation_hook(__FILE__, array('Watan_User_Panel', 'activate'));
register_deactivation_hook(__FILE__, array('Watan_User_Panel', 'deactivate'));
Watan_User_Panel::instance();
