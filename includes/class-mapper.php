<?php

namespace CouponImporter;

if (!defined('ABSPATH')) {
    exit;
}

class Mapper {

    private $logger;

    public function __construct() {
        $this->logger = new Logger();
    }

    public function publish_coupon($imported_coupon_id) {
        $imported_post = get_post($imported_coupon_id);

        if (!$imported_post || $imported_post->post_type !== 'imported_coupon') {
            throw new \Exception(__('Cupom importado não encontrado', '7k-coupons-importer'));
        }

        $status = get_post_meta($imported_coupon_id, '_ci7k_status', true);
        if ($status !== 'approved') {
            throw new \Exception(__('Apenas cupons aprovados podem ser publicados', '7k-coupons-importer'));
        }

        $external_id = get_post_meta($imported_coupon_id, '_ci7k_external_id', true);

        if (empty($external_id)) {
            throw new \Exception(__('ID externo não encontrado', '7k-coupons-importer'));
        }

        $existing_published = $this->find_published_coupon($external_id);
        if ($existing_published) {
            throw new \Exception(sprintf(__('Cupom já publicado (ID: %d)', '7k-coupons-importer'), $existing_published));
        }

        $coupon_type = get_post_meta($imported_coupon_id, '_ci7k_coupon_type', true);
        $coupon_type = $coupon_type ? intval($coupon_type) : 3;

        $advertiser_name = get_post_meta($imported_coupon_id, '_ci7k_advertiser', true);
        $store_term = $this->get_or_create_store($advertiser_name);

        $categories = get_post_meta($imported_coupon_id, '_ci7k_categories', true);
        $category_terms = array();
        if (is_array($categories)) {
            foreach ($categories as $cat_name) {
                $cat_term = $this->get_or_create_category($cat_name);
                if ($cat_term) {
                    $category_terms[] = $cat_term;
                }
            }
        }

        $coupon_data = array(
            'post_type' => 'coupon',
            'post_title' => $imported_post->post_title,
            'post_content' => $imported_post->post_content,
            'post_status' => 'publish',
            'post_author' => get_current_user_id() ? get_current_user_id() : 1
        );

        $coupon_id = wp_insert_post($coupon_data);

        if (is_wp_error($coupon_id)) {
            throw new \Exception($coupon_id->get_error_message());
        }

        $code = get_post_meta($imported_coupon_id, '_ci7k_code', true);
        $expiration = get_post_meta($imported_coupon_id, '_ci7k_expiration', true);
        $deeplink = get_post_meta($imported_coupon_id, '_ci7k_deeplink', true);
        $is_exclusive = get_post_meta($imported_coupon_id, '_ci7k_is_exclusive', true);

        if ($coupon_type == 1 && !empty($code)) {
            update_post_meta($coupon_id, 'coupon_code', sanitize_text_field($code));
        }

        if ($coupon_type == 3) {
            $link = get_post_meta($imported_coupon_id, '_ci7k_link', true);
            if (!empty($link)) {
                update_post_meta($coupon_id, 'coupon_url', esc_url_raw($link));
            }
        }

        if (!empty($expiration)) {
            $expire_timestamp = strtotime($expiration);
            if ($expire_timestamp) {
                update_post_meta($coupon_id, 'expire', date('m/d/Y', $expire_timestamp));
            }
        }

        if (!empty($deeplink)) {
            update_post_meta($coupon_id, 'coupon_affiliate', esc_url_raw($deeplink));
            update_post_meta($coupon_id, 'coupon_spec_link', esc_url_raw($deeplink));
        }

        update_post_meta($coupon_id, 'ctype', $coupon_type);
        update_post_meta($coupon_id, 'exclusive', $is_exclusive ? 1 : 0);

        update_post_meta($coupon_id, '_ci7k_external_id', $external_id);
        update_post_meta($coupon_id, '_ci7k_source', 'imported');
        update_post_meta($coupon_id, '_ci7k_published_at', current_time('mysql'));

        if ($store_term) {
            wp_set_object_terms($coupon_id, $store_term, 'coupon-store', false);
        }

        if (!empty($category_terms)) {
            wp_set_object_terms($coupon_id, $category_terms, 'coupon-category', false);
        }

        $this->save_to_couponis_table($coupon_id, array(
            'expire' => $expiration,
            'ctype' => $coupon_type,
            'exclusive' => $is_exclusive ? 1 : 0
        ));

        update_post_meta($imported_coupon_id, '_ci7k_status', 'published');
        update_post_meta($imported_coupon_id, '_ci7k_published_coupon_id', $coupon_id);
        update_post_meta($imported_coupon_id, '_ci7k_published_at', current_time('mysql'));

        $this->logger->log('publish', sprintf(__('Cupom publicado: %s (imported_id: %d, coupon_id: %d)', '7k-coupons-importer'), $imported_post->post_title, $imported_coupon_id, $coupon_id));

        return $coupon_id;
    }

    private function find_published_coupon($external_id) {
        $args = array(
            'post_type' => 'coupon',
            'meta_key' => '_ci7k_external_id',
            'meta_value' => $external_id,
            'posts_per_page' => 1,
            'post_status' => 'any',
            'fields' => 'ids'
        );

        $posts = get_posts($args);

        return !empty($posts) ? $posts[0] : false;
    }

    private function get_or_create_store($store_name) {
        if (empty($store_name)) {
            return null;
        }

        $term = term_exists($store_name, 'coupon-store');

        if ($term) {
            return intval($term['term_id']);
        }

        $new_term = wp_insert_term($store_name, 'coupon-store');

        if (is_wp_error($new_term)) {
            $this->logger->log('error', sprintf(__('Erro ao criar loja: %s', '7k-coupons-importer'), $new_term->get_error_message()));
            return null;
        }

        return $new_term['term_id'];
    }

    private function get_or_create_category($category_name) {
        if (empty($category_name)) {
            return null;
        }

        $term = term_exists($category_name, 'coupon-category');

        if ($term) {
            return intval($term['term_id']);
        }

        $new_term = wp_insert_term($category_name, 'coupon-category');

        if (is_wp_error($new_term)) {
            $this->logger->log('error', sprintf(__('Erro ao criar categoria: %s', '7k-coupons-importer'), $new_term->get_error_message()));
            return null;
        }

        return $new_term['term_id'];
    }

    private function save_to_couponis_table($coupon_id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'couponis_coupon_data';

        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'");

        if (!$table_exists) {
            $this->logger->log('warning', __('Tabela wp_couponis_coupon_data não existe', '7k-coupons-importer'));
            return false;
        }

        $expire_formatted = '';
        if (!empty($data['expire'])) {
            $timestamp = strtotime($data['expire']);
            if ($timestamp) {
                $expire_formatted = date('m/d/Y', $timestamp);
            }
        }

        $existing = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE post_id = %d", $coupon_id)
        );

        if ($existing) {
            $wpdb->update(
                $table,
                array(
                    'expire' => $expire_formatted,
                    'ctype' => $data['ctype'],
                    'exclusive' => $data['exclusive']
                ),
                array('post_id' => $coupon_id),
                array('%s', '%d', '%d'),
                array('%d')
            );
        } else {
            $wpdb->insert(
                $table,
                array(
                    'post_id' => $coupon_id,
                    'expire' => $expire_formatted,
                    'ctype' => $data['ctype'],
                    'exclusive' => $data['exclusive']
                ),
                array('%d', '%s', '%d', '%d')
            );
        }

        return true;
    }

    public function fix_published_coupon($coupon_id) {
        $post = get_post($coupon_id);

        if (!$post || $post->post_type !== 'coupon') {
            return false;
        }

        $external_id = get_post_meta($coupon_id, '_ci7k_external_id', true);

        if (empty($external_id)) {
            return false;
        }

        $imported = get_posts(array(
            'post_type' => 'imported_coupon',
            'meta_key' => '_ci7k_external_id',
            'meta_value' => $external_id,
            'posts_per_page' => 1,
            'post_status' => 'any'
        ));

        if (empty($imported)) {
            return false;
        }

        $imported_id = $imported[0]->ID;

        $code = get_post_meta($imported_id, '_ci7k_code', true);
        $expiration = get_post_meta($imported_id, '_ci7k_expiration', true);
        $deeplink = get_post_meta($imported_id, '_ci7k_deeplink', true);
        $coupon_type = get_post_meta($imported_id, '_ci7k_coupon_type', true);
        $is_exclusive = get_post_meta($imported_id, '_ci7k_is_exclusive', true);

        $updated = false;

        if ($coupon_type == 1 && !empty($code)) {
            $current_code = get_post_meta($coupon_id, 'coupon_code', true);
            if (empty($current_code)) {
                update_post_meta($coupon_id, 'coupon_code', sanitize_text_field($code));
                $updated = true;
            }
        }

        if (!empty($expiration)) {
            $current_expire = get_post_meta($coupon_id, 'expire', true);
            if (empty($current_expire)) {
                $expire_timestamp = strtotime($expiration);
                if ($expire_timestamp) {
                    update_post_meta($coupon_id, 'expire', date('m/d/Y', $expire_timestamp));
                    $updated = true;
                }
            }
        }

        if (!empty($deeplink)) {
            $current_affiliate = get_post_meta($coupon_id, 'coupon_affiliate', true);
            if (empty($current_affiliate)) {
                update_post_meta($coupon_id, 'coupon_affiliate', esc_url_raw($deeplink));
                update_post_meta($coupon_id, 'coupon_spec_link', esc_url_raw($deeplink));
                $updated = true;
            }
        }

        $current_ctype = get_post_meta($coupon_id, 'ctype', true);
        if (empty($current_ctype) && !empty($coupon_type)) {
            update_post_meta($coupon_id, 'ctype', intval($coupon_type));
            $updated = true;
        }

        if ($updated) {
            $this->save_to_couponis_table($coupon_id, array(
                'expire' => $expiration,
                'ctype' => $coupon_type ? intval($coupon_type) : 3,
                'exclusive' => $is_exclusive ? 1 : 0
            ));

            $this->logger->log('fix', sprintf(__('Cupom corrigido: ID %d', '7k-coupons-importer'), $coupon_id));
        }

        return $updated;
    }
}
