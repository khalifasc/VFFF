<?php

namespace CouponImporter\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class CurationAdmin {

    public function __construct() {
        add_action('wp_ajax_ci7k_approve_coupon', array($this, 'ajax_approve_coupon'));
        add_action('wp_ajax_ci7k_reject_coupon', array($this, 'ajax_reject_coupon'));
        add_action('wp_ajax_ci7k_publish_coupon', array($this, 'ajax_publish_coupon'));
        add_action('wp_ajax_ci7k_bulk_action', array($this, 'ajax_bulk_action'));
        add_action('wp_ajax_ci7k_rewrite_title', array($this, 'ajax_rewrite_title'));
        add_action('wp_ajax_ci7k_rewrite_description', array($this, 'ajax_rewrite_description'));
        add_action('wp_ajax_ci7k_update_coupon', array($this, 'ajax_update_coupon'));
        add_action('wp_ajax_ci7k_delete_coupon', array($this, 'ajax_delete_coupon'));
    }

    public function render() {
        $filter_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'pending';
        $filter_provider = isset($_GET['provider']) ? sanitize_text_field($_GET['provider']) : '';
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

        $per_page = 20;
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;

        $args = array(
            'post_type' => 'imported_coupon',
            'posts_per_page' => $per_page,
            'paged' => $paged,
            'post_status' => 'publish'
        );

        $meta_query = array();

        if ($filter_status) {
            $meta_query[] = array(
                'key' => '_ci7k_status',
                'value' => $filter_status,
                'compare' => '='
            );
        }

        if ($filter_provider) {
            $meta_query[] = array(
                'key' => '_ci7k_provider',
                'value' => $filter_provider,
                'compare' => '='
            );
        }

        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }

        if (!empty($search)) {
            $args['s'] = $search;
        }

        $query = new \WP_Query($args);

        $stats = $this->get_stats();

        require_once CI7K_PLUGIN_DIR . 'admin/views/curation.php';
    }

    private function get_stats() {
        global $wpdb;

        $stats = array(
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'published' => 0,
            'rejected' => 0,
            'ignored' => 0
        );

        $results = $wpdb->get_results(
            "SELECT meta_value as status, COUNT(*) as count
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_ci7k_status'
            AND p.post_type = 'imported_coupon'
            AND p.post_status = 'publish'
            GROUP BY meta_value"
        );

        foreach ($results as $row) {
            if (isset($stats[$row->status])) {
                $stats[$row->status] = intval($row->count);
            }
        }

        $stats['total'] = array_sum($stats);

        return $stats;
    }

    public function ajax_approve_coupon() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $coupon_id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;

        if (!$coupon_id) {
            wp_send_json_error(array('message' => __('ID inválido', '7k-coupons-importer')));
        }

        update_post_meta($coupon_id, '_ci7k_status', 'approved');
        update_post_meta($coupon_id, '_ci7k_approved_at', current_time('mysql'));
        update_post_meta($coupon_id, '_ci7k_approved_by', get_current_user_id());

        wp_send_json_success(array('message' => __('Cupom aprovado!', '7k-coupons-importer')));
    }

    public function ajax_reject_coupon() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $coupon_id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;

        if (!$coupon_id) {
            wp_send_json_error(array('message' => __('ID inválido', '7k-coupons-importer')));
        }

        update_post_meta($coupon_id, '_ci7k_status', 'rejected');
        update_post_meta($coupon_id, '_ci7k_rejected_at', current_time('mysql'));

        wp_send_json_success(array('message' => __('Cupom rejeitado', '7k-coupons-importer')));
    }

    public function ajax_publish_coupon() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $coupon_id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;

        if (!$coupon_id) {
            wp_send_json_error(array('message' => __('ID inválido', '7k-coupons-importer')));
        }

        try {
            $core = \CouponImporter\Core::get_instance();
            $mapper = $core->get_mapper();

            $published_id = $mapper->publish_coupon($coupon_id);

            wp_send_json_success(array(
                'message' => __('Cupom publicado com sucesso!', '7k-coupons-importer'),
                'published_id' => $published_id
            ));

        } catch (\Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    public function ajax_bulk_action() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $action = isset($_POST['action_type']) ? sanitize_text_field($_POST['action_type']) : '';
        $coupon_ids = isset($_POST['coupon_ids']) ? array_map('intval', $_POST['coupon_ids']) : array();

        if (empty($action) || empty($coupon_ids)) {
            wp_send_json_error(array('message' => __('Dados inválidos', '7k-coupons-importer')));
        }

        $success_count = 0;
        $error_count = 0;
        $errors = array();

        foreach ($coupon_ids as $coupon_id) {
            try {
                switch ($action) {
                    case 'approve':
                        update_post_meta($coupon_id, '_ci7k_status', 'approved');
                        $success_count++;
                        break;

                    case 'reject':
                        update_post_meta($coupon_id, '_ci7k_status', 'rejected');
                        $success_count++;
                        break;

                    case 'publish':
                        $core = \CouponImporter\Core::get_instance();
                        $mapper = $core->get_mapper();
                        $mapper->publish_coupon($coupon_id);
                        $success_count++;
                        break;

                    case 'delete':
                        wp_delete_post($coupon_id, true);
                        $success_count++;
                        break;

                    default:
                        $error_count++;
                        break;
                }
            } catch (\Exception $e) {
                $error_count++;
                $errors[] = sprintf(__('ID %d: %s', '7k-coupons-importer'), $coupon_id, $e->getMessage());
            }
        }

        $message = sprintf(__('%d processados com sucesso, %d erros', '7k-coupons-importer'), $success_count, $error_count);

        if (!empty($errors)) {
            $message .= '<br>' . implode('<br>', array_slice($errors, 0, 5));
        }

        wp_send_json_success(array(
            'message' => $message,
            'success_count' => $success_count,
            'error_count' => $error_count
        ));
    }

    public function ajax_rewrite_title() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $coupon_id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;

        if (!$coupon_id) {
            wp_send_json_error(array('message' => __('ID inválido', '7k-coupons-importer')));
        }

        $post = get_post($coupon_id);
        if (!$post) {
            wp_send_json_error(array('message' => __('Cupom não encontrado', '7k-coupons-importer')));
        }

        try {
            $core = \CouponImporter\Core::get_instance();
            $ai = $core->get_ai_rewriter();

            $context = array(
                'advertiser' => get_post_meta($coupon_id, '_ci7k_advertiser', true),
                'discount' => get_post_meta($coupon_id, '_ci7k_discount', true),
                'code' => get_post_meta($coupon_id, '_ci7k_code', true)
            );

            $new_title = $ai->rewrite_title($post->post_title, $context);

            if (!empty($new_title)) {
                wp_update_post(array(
                    'ID' => $coupon_id,
                    'post_title' => $new_title
                ));

                wp_send_json_success(array(
                    'message' => __('Título reescrito com sucesso!', '7k-coupons-importer'),
                    'new_title' => $new_title
                ));
            } else {
                wp_send_json_error(array('message' => __('Não foi possível reescrever o título', '7k-coupons-importer')));
            }

        } catch (\Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    public function ajax_rewrite_description() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $coupon_id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;

        if (!$coupon_id) {
            wp_send_json_error(array('message' => __('ID inválido', '7k-coupons-importer')));
        }

        $post = get_post($coupon_id);
        if (!$post) {
            wp_send_json_error(array('message' => __('Cupom não encontrado', '7k-coupons-importer')));
        }

        try {
            $core = \CouponImporter\Core::get_instance();
            $ai = $core->get_ai_rewriter();

            $context = array(
                'advertiser' => get_post_meta($coupon_id, '_ci7k_advertiser', true),
                'discount' => get_post_meta($coupon_id, '_ci7k_discount', true),
                'code' => get_post_meta($coupon_id, '_ci7k_code', true)
            );

            $new_description = $ai->rewrite_description($post->post_content, $context);

            if (!empty($new_description)) {
                wp_update_post(array(
                    'ID' => $coupon_id,
                    'post_content' => $new_description
                ));

                wp_send_json_success(array(
                    'message' => __('Descrição reescrita com sucesso!', '7k-coupons-importer'),
                    'new_description' => $new_description
                ));
            } else {
                wp_send_json_error(array('message' => __('Não foi possível reescrever a descrição', '7k-coupons-importer')));
            }

        } catch (\Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    public function ajax_update_coupon() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $coupon_id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        $description = isset($_POST['description']) ? wp_kses_post($_POST['description']) : '';

        if (!$coupon_id) {
            wp_send_json_error(array('message' => __('ID inválido', '7k-coupons-importer')));
        }

        wp_update_post(array(
            'ID' => $coupon_id,
            'post_title' => $title,
            'post_content' => $description
        ));

        wp_send_json_success(array('message' => __('Cupom atualizado!', '7k-coupons-importer')));
    }

    public function ajax_delete_coupon() {
        check_ajax_referer('ci7k_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permissão negada', '7k-coupons-importer')));
        }

        $coupon_id = isset($_POST['coupon_id']) ? intval($_POST['coupon_id']) : 0;

        if (!$coupon_id) {
            wp_send_json_error(array('message' => __('ID inválido', '7k-coupons-importer')));
        }

        $result = wp_delete_post($coupon_id, true);

        if ($result) {
            wp_send_json_success(array('message' => __('Cupom removido', '7k-coupons-importer')));
        } else {
            wp_send_json_error(array('message' => __('Erro ao remover cupom', '7k-coupons-importer')));
        }
    }
}
