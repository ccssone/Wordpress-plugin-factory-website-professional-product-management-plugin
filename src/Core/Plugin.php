<?php
/**
 * 插件内核：单例 + 模块注册表。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Core;

use GMProductCore\Admin\Assets;
use GMProductCore\Admin\Menu;
use GMProductCore\Database\SchemaManager;
use GMProductCore\Support\Logger;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 插件启动入口。
 *
 * 职责边界：只做「按顺序启动模块」，不实现任何产品/认证/FAQ 业务逻辑。
 */
final class Plugin {

	/**
	 * 单例。
	 */
	private static ?self $instance = null;

	/**
	 * 是否已经启动。
	 */
	private bool $booted = false;

	/**
	 * 已注册模块类名。
	 *
	 * @var string[]
	 */
	private array $module_classes = array();

	/**
	 * 取单例。
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * 私有构造：禁止外部 new。
	 */
	private function __construct() {}

	/**
	 * 启动插件。
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		$this->load_textdomain();
		Settings::init();
		$this->maybe_upgrade();
		$this->register_modules();

		/**
		 * 内核启动完成。
		 *
		 * 扩展插件（未来的 GM WooCommerce Integration / Inquiry 等）
		 * 应挂在这个 hook 上，而不是直接依赖内核内部类。
		 *
		 * @param Plugin $plugin 内核实例。
		 */
		do_action( 'gm_core_loaded', $this );
	}

	/**
	 * 载入翻译文件。
	 */
	private function load_textdomain(): void {
		add_action(
			'init',
			static function (): void {
				load_plugin_textdomain( 'gm-product-core', false, dirname( GM_CORE_BASENAME ) . '/languages' );
			}
		);
	}

	/**
	 * 按需执行 Schema 升级与权限兜底。
	 *
	 * 只在后台触发，避免前台请求承担迁移成本。
	 */
	private function maybe_upgrade(): void {
		add_action(
			'admin_init',
			static function (): void {
				// 只有管理员需要触发迁移与权限兜底；避免任意登录用户访问后台就触发。
				if ( ! current_user_can( 'manage_options' ) ) {
					return;
				}

				\GMProductCore\Security\CapabilityManager::maybe_grant();
				SchemaManager::maybe_upgrade();
			}
		);
	}

	/**
	 * 注册默认模块。
	 */
	private function register_modules(): void {
		$modules = array(
			// 内容模型（init:5 / 6 / 20）
			\GMProductCore\Content\PostTypes::class,
			\GMProductCore\Content\Taxonomies::class,
			\GMProductCore\Content\MetaRegistry::class,

			// 服务（init:10）
			\GMProductCore\Services\URLService::class,

			// 后台
			Menu::class,
			Assets::class,
			\GMProductCore\Admin\Credit::class,
			\GMProductCore\Admin\ProductType\ProductTypePage::class,
			\GMProductCore\Admin\Product\ProductMetaBoxes::class,
			\GMProductCore\Admin\Product\ProductSaveHandler::class,
			\GMProductCore\Admin\Product\ProductListEnhancer::class,
			\GMProductCore\Admin\Product\ProductImportExport::class,
			\GMProductCore\Admin\ProductGroup\ProductGroupAdmin::class,
			\GMProductCore\Admin\ProductGroup\ProductGroupPage::class,
			\GMProductCore\Admin\Content\ContentMetaBoxes::class,
			\GMProductCore\Admin\Content\ContentSaveHandler::class,
			\GMProductCore\Admin\Content\CertificateGroupFields::class,
			\GMProductCore\Admin\Content\EditorMode::class,
			\GMProductCore\Admin\Knowledge\KnowledgeMetaBox::class,
			\GMProductCore\Admin\Settings\UrlSettingsPage::class,
			\GMProductCore\Admin\Settings\GeneralSettingsPage::class,

			// 企业官网首页（H01–H09）
			\GMProductCore\Homepage\HomepageAdmin::class,
			\GMProductCore\Homepage\HomepageSEO::class,

			// SEO
			\GMProductCore\SEO\SEOManager::class,
			\GMProductCore\SEO\Schema::class,

			// 前端
			\GMProductCore\Frontend\Frontend::class,
			\GMProductCore\Frontend\Shortcodes::class,
			\GMProductCore\Homepage\Homepage::class,

			// 可选集成（内部自行判断是否存在目标插件）
			\GMProductCore\Integrations\Elementor\ElementorIntegration::class,

			// 询盘与表单（I01–I10）：增量模块，不改变上述模块的业务逻辑。
			\GMProductCore\Inquiry\InquiryModule::class,
		);

		/**
		 * 过滤模块列表。
		 *
		 * @param string[] $modules 实现 ModuleInterface 的类名数组。
		 */
		$modules = apply_filters( 'gm_core_modules', $modules );

		foreach ( $modules as $class ) {
			$this->module_classes[] = $class;

			if ( ! class_exists( $class ) || ! is_subclass_of( $class, ModuleInterface::class ) ) {
				Logger::warning(
					'模块未加载：类不存在或未实现 ModuleInterface',
					array( 'module' => $class )
				);
				continue;
			}

			( new $class() )->register();
		}
	}

	/**
	 * 已注册模块清单（供系统状态页展示）。
	 *
	 * @return string[]
	 */
	public function get_module_classes(): array {
		return $this->module_classes;
	}
}
