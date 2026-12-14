<?php
/**
 * Plugin Name: Vua Lốp CRM
 * Description: CRM sản phẩm, đơn hàng, khách hàng, bảng giá, tồn kho và đồng bộ WooCommerce.
 * Version: 1.4.8
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Vua Lốp
 * License: GPL-2.0-or-later
 * Text Domain: vualop-crm
 */
if (!defined('ABSPATH')) { exit; }
define('VLCRM_VERSION', '1.4.8');
define('VLCRM_ASSET_VERSION', '1.4.8.20261214-navy');
// Internal migrations are independent of the public preview release number.
define('VLCRM_SCHEMA_VERSION', '20261117.128');
define('VLCRM_DIR', plugin_dir_path(__FILE__));
require_once VLCRM_DIR . 'includes/domain.php';
require_once VLCRM_DIR . 'includes/foundation.php';
require_once VLCRM_DIR . 'includes/integration.php';
require_once VLCRM_DIR . 'includes/catalog-sources.php';
require_once VLCRM_DIR . 'includes/woocommerce.php';
require_once VLCRM_DIR . 'includes/viettel-post.php';
require_once VLCRM_DIR . 'includes/shipments.php';
require_once VLCRM_DIR . 'includes/product-proposals.php';
require_once VLCRM_DIR . 'includes/orders-domain.php';
require_once VLCRM_DIR . 'includes/orders.php';
require_once VLCRM_DIR . 'includes/customers.php';
require_once VLCRM_DIR . 'includes/order-master.php';
require_once VLCRM_DIR . 'includes/sales.php';
require_once VLCRM_DIR . 'includes/team.php';
require_once VLCRM_DIR . 'includes/accounts.php';
require_once VLCRM_DIR . 'includes/workspace147.php';
require_once VLCRM_DIR . 'includes/plugin.php';
register_activation_hook(__FILE__, ['VLCRM_Plugin', 'install']);
add_action('plugins_loaded', ['VLCRM_Plugin', 'boot']);
