# 7K Coupons Importer

Plugin WordPress profissional para importação e curadoria de cupons de múltiplos provedores de afiliados.

## Características

### ✅ Módulos Principais

- **Importação Multi-Provedores**: Suporte para Rakuten Advertising e Awin
- **Sistema de Curadoria**: Painel administrativo completo para aprovar, rejeitar e gerenciar cupons
- **Integração IA**: Reescrita automática de títulos e descrições usando OpenAI GPT ou Google Gemini
- **Sistema de Fila**: Processamento assíncrono de tarefas
- **Logs Detalhados**: Sistema completo de logging para auditoria
- **Mapeamento Inteligente**: Publicação automática de cupons do staging para o CPT oficial

### 🎯 Fluxo de Trabalho

1. **Importação**: Cupons são importados via API e salvos no CPT `imported_coupon`
2. **Curadoria**: Admin visualiza, aprova ou rejeita cupons
3. **Reescrita IA**: Títulos e descrições podem ser melhorados com IA (opcional)
4. **Publicação**: Cupons aprovados são publicados no CPT `coupon` do tema Couponis
5. **Sincronização**: Dados são salvos na tabela `wp_couponis_coupon_data`

## Instalação

1. Faça upload da pasta `7k-coupons-importer` para `/wp-content/plugins/`
2. Ative o plugin no menu 'Plugins' do WordPress
3. Configure as credenciais dos provedores em **7K Cupons → Provedores**
4. Configure a IA em **7K Cupons → Configurações**

## Configuração

### Provedores de Afiliados

#### Rakuten Advertising
- Bearer Token (obrigatório)
- Filtros opcionais: categorias, tipos de promoção, redes, anunciantes

#### Awin
- API Token (obrigatório)
- Publisher ID (obrigatório)

### Integração IA

#### OpenAI
- API Key
- Model (padrão: gpt-3.5-turbo)

#### Google Gemini
- API Key
- Model (padrão: gemini-pro)

## Estrutura do Plugin

```
7k-coupons-importer/
├── 7k-coupons-importer.php          # Arquivo principal
├── includes/
│   ├── class-core.php                # Core do plugin
│   ├── class-cpt.php                 # Custom Post Types
│   ├── class-logger.php              # Sistema de logs
│   ├── class-queue.php               # Fila de processamento
│   ├── class-mapper.php              # Mapeamento CPT → CPT
│   ├── class-ai-rewriter.php        # Integração IA
│   ├── class-installer.php           # Instalação/ativação
│   ├── functions.php                 # Funções auxiliares
│   └── providers/
│       ├── class-provider-interface.php
│       ├── class-rakuten.php
│       └── class-awin.php
├── admin/
│   ├── class-admin-menu.php
│   ├── class-settings.php
│   ├── class-curation-admin.php
│   └── views/
│       ├── dashboard.php
│       ├── curation.php
│       ├── settings.php
│       ├── import.php
│       ├── providers.php
│       └── logs.php
└── assets/
    ├── css/
    │   └── admin.css
    └── js/
        └── admin.js
```

## Tabelas do Banco de Dados

### wp_ci7k_queue
Fila de processamento assíncrono

### wp_ci7k_logs
Logs de sistema

### wp_ci7k_api_logs
Logs de requisições API

### wp_ci7k_import_history
Histórico de importações

## Meta Fields

### CPT: imported_coupon
- `_ci7k_provider`: Nome do provedor
- `_ci7k_external_id`: ID único externo
- `_ci7k_status`: pending|approved|rejected|published|ignored
- `_ci7k_code`: Código do cupom
- `_ci7k_link`: Link de afiliado
- `_ci7k_deeplink`: Deeplink
- `_ci7k_expiration`: Data de validade
- `_ci7k_advertiser`: Nome da loja
- `_ci7k_advertiser_id`: ID da loja
- `_ci7k_coupon_type`: 1=cupom, 3=oferta
- `_ci7k_is_exclusive`: 0|1
- `_ci7k_discount`: Informação de desconto
- `_ci7k_tags`: Array de tags
- `_ci7k_categories`: Array de categorias
- `_ci7k_imported_at`: Data de importação

### CPT: coupon (Couponis)
- `coupon_code`: Código do cupom (ctype=1)
- `coupon_url`: URL da oferta (ctype=3)
- `expire`: Data de validade (formato m/d/Y)
- `coupon_affiliate`: Link de afiliado
- `coupon_spec_link`: Link específico
- `ctype`: 1=cupom, 3=oferta
- `exclusive`: 0|1
- `_ci7k_external_id`: ID externo (controle)
- `_ci7k_source`: imported (identificador)

## Taxonomies

- `coupon-store`: Lojas
- `coupon-category`: Categorias

## Hooks e Filtros

### Actions
- `ci7k_import_cron`: Importação automática via cron
- `ci7k_process_queue`: Processamento da fila

### AJAX Actions
- `ci7k_approve_coupon`
- `ci7k_reject_coupon`
- `ci7k_publish_coupon`
- `ci7k_bulk_action`
- `ci7k_rewrite_title`
- `ci7k_rewrite_description`
- `ci7k_update_coupon`
- `ci7k_delete_coupon`

## Segurança

- Todos os inputs são sanitizados
- Nonces em todas as requisições AJAX
- Capability checks (`manage_options`)
- Escaping de outputs
- Validação de dados antes de salvar
- NUNCA modifica cupons já publicados

## Boas Práticas

1. **Separação de Responsabilidades**: Cada classe tem uma função específica
2. **Código Modular**: Provedores podem ser adicionados facilmente
3. **Extensibilidade**: Sistema de hooks e filtros
4. **Logging Completo**: Auditoria de todas as operações
5. **Fila de Processamento**: Operações pesadas em background
6. **Segurança em Primeiro Lugar**: Dados nunca são perdidos

## Suporte

Para suporte, entre em contato com a equipe 7K.

## Licença

Proprietário - 7K Team

## Changelog

### 1.0.0
- Lançamento inicial
- Suporte Rakuten e Awin
- Integração OpenAI e Gemini
- Sistema completo de curadoria
- Mapeamento automático para Couponis
