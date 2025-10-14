<?php
if (!defined('ABSPATH')) exit;

$core = \\CouponImporter\\Core::get_instance();
$logger = $core->get_logger();
$logs = $logger->get_logs(array('limit' => 100));
?>

<div class="wrap couponis7k-wrap">
    <h1><?php _e('Logs', '7k-coupons-importer'); ?></h1>

    <?php if (!empty($logs)): ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e('Data', '7k-coupons-importer'); ?></th>
                    <th><?php _e('Tipo', '7k-coupons-importer'); ?></th>
                    <th><?php _e('Provedor', '7k-coupons-importer'); ?></th>
                    <th><?php _e('Mensagem', '7k-coupons-importer'); ?></th>
                    <th><?php _e('Severidade', '7k-coupons-importer'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo esc_html(ci7k_format_date_for_display($log->created_at)); ?></td>
                        <td><?php echo esc_html($log->log_type); ?></td>
                        <td><?php echo esc_html($log->provider ?? '-'); ?></td>
                        <td><?php echo esc_html($log->message); ?></td>
                        <td><span class="couponis7k-badge couponis7k-badge-<?php echo esc_attr($log->severity); ?>"><?php echo esc_html($log->severity); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p><?php _e('Nenhum log disponível.', '7k-coupons-importer'); ?></p>
    <?php endif; ?>
</div>
