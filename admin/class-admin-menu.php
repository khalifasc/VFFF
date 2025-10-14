<?php

namespace CouponImporter\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class AdminMenu {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function add_menu() {
        add_menu_page(
            __('7K Cupons', '7k-coupons-importer'),
            __('7K Cupons', '7k-coupons-importer'),
            'manage_options',
            'ci7k-coupons',
            array($this, 'render_dashboard'),
            'dashicons-tickets-alt',
            30
        );

        add_submenu_page(
            'ci7k-coupons',
            __('Dashboard', '7k-coupons-importer'),
            __('Dashboard', '7k-coupons-importer'),
            'manage_options',
            'ci7k-coupons',
            array($this, 'render_dashboard')
        );

        add_submenu_page(
            'ci7k-coupons',
            __('Curadoria', '7k-coupons-importer'),
            __('Curadoria', '7k-coupons-importer'),
            'manage_options',
            'ci7k-curation',
            array($this, 'render_curation')
        );

        add_submenu_page(
            'ci7k-coupons',
            __('Importar', '7k-coupons-importer'),
            __('Importar', '7k-coupons-importer'),
            'manage_options',
            'ci7k-import',
            array($this, 'render_import')
        );

        add_submenu_page(
            'ci7k-coupons',
            __('Provedores', '7k-coupons-importer'),
            __('Provedores', '7k-coupons-importer'),
            'manage_options',
            'ci7k-providers',
            array($this, 'render_providers')
        );

        add_submenu_page(
            'ci7k-coupons',
            __('Configurações', '7k-coupons-importer'),
            __('Configurações', '7k-coupons-importer'),
            'manage_options',
            'ci7k-settings',
            array($this, 'render_settings')
        );

        add_submenu_page(
            'ci7k-coupons',
            __('Logs', '7k-coupons-importer'),
            __('Logs', '7k-coupons-importer'),
            'manage_options',
            'ci7k-logs',
            array($this, 'render_logs')
        );
    }

    public function enqueue_assets($hook) {
        if (strpos($hook, 'ci7k-') === false) {
            return;
        }

        wp_enqueue_style('ci7k-admin', CI7K_PLUGIN_URL . 'assets/css/admin.css', array(), CI7K_VERSION);
        wp_enqueue_script('ci7k-admin', CI7K_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), CI7K_VERSION, true);

        wp_localize_script('ci7k-admin', 'ci7k_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ci7k_admin_nonce'),
            'strings' => array(
                'confirm_delete' => __('Tem certeza que deseja remover este cupom?', '7k-coupons-importer'),
                'confirm_bulk' => __('Tem certeza que deseja executar esta ação em massa?', '7k-coupons-importer'),
                'processing' => __('Processando...', '7k-coupons-importer'),
                'error' => __('Erro ao processar requisição', '7k-coupons-importer'),
                'success' => __('Operação concluída com sucesso', '7k-coupons-importer')
            )
        ));
    }

    public function render_dashboard() {
        require_once CI7K_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public function render_curation() {
        $curation = new CurationAdmin();
        $curation->render();
    }

    public function render_import() {
        require_once CI7K_PLUGIN_DIR . 'admin/views/import.php';
    }

    public function render_providers() {
        require_once CI7K_PLUGIN_DIR . 'admin/views/providers.php';
    }

    public function render_settings() {
        $settings = new Settings();
        $settings->render();
    }

    public function render_logs() {
        require_once CI7K_PLUGIN_DIR . 'admin/views/logs.php';
    }
}
