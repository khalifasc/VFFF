<?php if (!defined('ABSPATH')) exit; ?>

<div class="wrap couponis7k-wrap">
    <h1><?php _e('Importar Cupons', '7k-coupons-importer'); ?></h1>
    <p><?php _e('Selecione um provedor e configure os parâmetros de importação.', '7k-coupons-importer'); ?></p>

    <div class="couponis7k-import-providers">
        <a href="<?php echo admin_url('admin.php?page=ci7k-providers&provider=rakuten'); ?>" class="couponis7k-provider-card">
            <h3>Rakuten Advertising</h3>
            <p><?php _e('Importar cupons do Rakuten', '7k-coupons-importer'); ?></p>
        </a>
        <a href="<?php echo admin_url('admin.php?page=ci7k-providers&provider=awin'); ?>" class="couponis7k-provider-card">
            <h3>Awin</h3>
            <p><?php _e('Importar cupons do Awin', '7k-coupons-importer'); ?></p>
        </a>
    </div>
</div>
