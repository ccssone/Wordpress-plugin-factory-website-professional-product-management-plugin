<?php
/**
 * Plugin Name:       Professional Industrial Product Management
 * Plugin URI:        https://github.com/your-org/professional-industrial-product-manager
 * Description:       Professional Industrial Product Management: a WordPress plugin for industrial and manufacturing companies to manage products, certificates, applications, services, FAQ, homepage modules and inquiry forms. No dependency on WooCommerce, Elementor, SEO or multilingual plugins. / 专业工业产品管理插件：面向工业与制造企业的 WordPress 产品内容与官网运营管理插件（产品、认证、应用、服务、FAQ、首页模块、询盘表单）。不依赖 WooCommerce / Elementor / 任何 SEO 或多语言插件。
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Professional Industrial Product Management Contributors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gm-product-core
 * Domain Path:       /languages
 * Network:           false
 * Update URI:        false
 *
 * @package GMProductCore
 */

/*
 * `Update URI: false` 说明：
 * 本插件以 ZIP 分发，不在 WordPress.org 插件目录上架。
 * 若不写这一行，站上只要存在一个同名（gm-product-core）的 wp.org 插件，
 * WordPress 就会把它当成"外部插件"并尝试用 wp.org 的版本覆盖我们 —— 那是灾难。
 * 因此显式声明"更新不归 wp.org 管"，升级由本站自行上传 ZIP 完成。
 */

defined( 'ABSPATH' ) || exit;

define( 'GM_CORE_VERSION', '1.1.0' );
define( 'GM_CORE_SCHEMA_VERSION', '1.1.1' );
define( 'GM_CORE_FILE', __FILE__ );
define( 'GM_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'GM_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'GM_CORE_BASENAME', plugin_basename( __FILE__ ) );
define( 'GM_CORE_MIN_PHP', '8.1' );
define( 'GM_CORE_MIN_WP', '6.5' );

require_once GM_CORE_PATH . 'src/Core/Autoloader.php';
\GMProductCore\Core\Autoloader::register();

/*
 * 环境不满足时：只挂后台提示，不启动任何业务模块。
 * 这样即使 PHP 版本过低，也不会在站点上产生致命错误。
 */
if ( ! \GMProductCore\Core\Environment::satisfied() ) {
	add_action( 'admin_notices', array( \GMProductCore\Core\Environment::class, 'render_notice' ) );
	add_action( 'network_admin_notices', array( \GMProductCore\Core\Environment::class, 'render_notice' ) );
	return;
}

register_activation_hook( __FILE__, array( \GMProductCore\Core\Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \GMProductCore\Core\Deactivator::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		\GMProductCore\Core\Plugin::instance()->boot();
	},
	5
);
