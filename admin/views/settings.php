<?php if (!defined('ABSPATH')) exit; ?>

<div class="wrap couponis7k-wrap">
    <h1><?php _e('Configurações', '7k-coupons-importer'); ?></h1>

    <form method="post" action="">
        <?php wp_nonce_field('ci7k_settings_nonce'); ?>

        <table class="form-table">
            <tr>
                <th><?php _e('Provedor de IA', '7k-coupons-importer'); ?></th>
                <td>
                    <select name="ai_provider">
                        <option value="openai" <?php selected($settings['ai_provider'] ?? '', 'openai'); ?>>OpenAI (GPT)</option>
                        <option value="gemini" <?php selected($settings['ai_provider'] ?? '', 'gemini'); ?>>Google Gemini</option>
                    </select>
                </td>
            </tr>

            <tr>
                <th><?php _e('OpenAI API Key', '7k-coupons-importer'); ?></th>
                <td>
                    <input type="password" name="openai_api_key" value="<?php echo esc_attr($settings['openai_api_key'] ?? ''); ?>" class="regular-text">
                    <p class="description"><?php _e('Obtenha sua chave em https://platform.openai.com/api-keys', '7k-coupons-importer'); ?></p>
                </td>
            </tr>

            <tr>
                <th><?php _e('OpenAI Model', '7k-coupons-importer'); ?></th>
                <td>
                    <input type="text" name="openai_model" value="<?php echo esc_attr($settings['openai_model'] ?? 'gpt-3.5-turbo'); ?>" class="regular-text">
                </td>
            </tr>

            <tr>
                <th><?php _e('Gemini API Key', '7k-coupons-importer'); ?></th>
                <td>
                    <input type="password" name="gemini_api_key" value="<?php echo esc_attr($settings['gemini_api_key'] ?? ''); ?>" class="regular-text">
                    <p class="description"><?php _e('Obtenha sua chave em https://makersuite.google.com/app/apikey', '7k-coupons-importer'); ?></p>
                </td>
            </tr>

            <tr>
                <th><?php _e('Gemini Model', '7k-coupons-importer'); ?></th>
                <td>
                    <input type="text" name="gemini_model" value="<?php echo esc_attr($settings['gemini_model'] ?? 'gemini-pro'); ?>" class="regular-text">
                </td>
            </tr>

            <tr>
                <th><?php _e('Opções', '7k-coupons-importer'); ?></th>
                <td>
                    <label><input type="checkbox" name="ai_rewrite_enabled" value="1" <?php checked($settings['ai_rewrite_enabled'] ?? 0, 1); ?>> <?php _e('Habilitar reescrita com IA', '7k-coupons-importer'); ?></label><br>
                    <label><input type="checkbox" name="auto_publish" value="1" <?php checked($settings['auto_publish'] ?? 0, 1); ?>> <?php _e('Publicar automaticamente cupons aprovados', '7k-coupons-importer'); ?></label><br>
                    <label><input type="checkbox" name="require_approval" value="1" <?php checked($settings['require_approval'] ?? 1, 1); ?>> <?php _e('Requer aprovação manual', '7k-coupons-importer'); ?></label><br>
                    <label><input type="checkbox" name="delete_on_publish" value="1" <?php checked($settings['delete_on_publish'] ?? 0, 1); ?>> <?php _e('Remover cupom importado após publicação', '7k-coupons-importer'); ?></label>
                </td>
            </tr>
        </table>

        <p class="submit">
            <input type="submit" name="ci7k_settings_submit" class="button-primary" value="<?php _e('Salvar Configurações', '7k-coupons-importer'); ?>">
        </p>
    </form>
</div>
