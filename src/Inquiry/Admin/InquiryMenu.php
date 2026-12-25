<?php
/**
 * 询盘后台一级菜单。
 *
 * 侧边栏结构严格对应原型：
 * Inquiry & Forms（Inquiries / Forms / Form Builder / Form Templates）
 * Email Management（Email Settings / Email Notifications / Email Logs）
 * Privacy & System（Tracking & Privacy / Settings）
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 菜单注册与页面装配。
 */
final class InquiryMenu implements ModuleInterface {

	/**
	 * 一级菜单 slug。
	 */
	public const SLUG = 'gm-inquiry';

	/**
	 * 询盘详情（隐藏页面）。
	 */
	public const DETAIL_SLUG = 'gm-inquiry-detail';

	/**
	 * 页面实例。
	 *
	 * @var array<string,PageInterface>|null
	 */
	private ?array $pages = null;

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 30 );
	}

	/**
	 * 页面实例。
	 *
	 * @return array<string,PageInterface>
	 */
	private function pages(): array {
		if ( null !== $this->pages ) {
			return $this->pages;
		}

		$classes = array(
			\GMProductCore\Inquiry\Admin\Pages\InquiriesPage::class,
			\GMProductCore\Inquiry\Admin\Pages\FormsPage::class,
			\GMProductCore\Inquiry\Admin\Pages\BuilderPage::class,
			\GMProductCore\Inquiry\Admin\Pages\TemplatesPage::class,
			\GMProductCore\Inquiry\Admin\Pages\EmailSettingsPage::class,
			\GMProductCore\Inquiry\Admin\Pages\NotificationsPage::class,
			\GMProductCore\Inquiry\Admin\Pages\EmailLogsPage::class,
			\GMProductCore\Inquiry\Admin\Pages\TrackingPage::class,
			\GMProductCore\Inquiry\Admin\Pages\SettingsPage::class,
			\GMProductCore\Inquiry\Admin\Pages\InquiryDetailPage::class,
		);

		$this->pages = array();

		foreach ( $classes as $class ) {
			if ( ! class_exists( $class ) ) {
				continue;
			}

			$page = new $class();

			if ( $page instanceof PageInterface ) {
				$this->pages[ $page->slug() ] = $page;
			}
		}

		return $this->pages;
	}

	/**
	 * 注册菜单。
	 */
	public function register_menu(): void {
		$pages = $this->pages();

		$inquiries = $pages[ \GMProductCore\Inquiry\Admin\Pages\InquiriesPage::SLUG ] ?? null;

		if ( ! $inquiries instanceof PageInterface ) {
			return;
		}

		$hook = add_menu_page(
			__( 'Inquiry & Forms', 'gm-product-core' ),
			__( 'Inquiry & Forms', 'gm-product-core' ),
			'view_gm_inquiries',
			self::SLUG,
			array( $inquiries, 'render' ),
			'dashicons-email-alt',
			27
		);

		if ( is_string( $hook ) && '' !== $hook ) {
			add_action( 'load-' . $hook, array( $inquiries, 'on_load' ) );
		}

		// 与父级同 slug 的首个子菜单：Inquiries。
		$sub = add_submenu_page(
			self::SLUG,
			$inquiries->title(),
			$inquiries->title(),
			$inquiries->capability(),
			$inquiries->slug(),
			array( $inquiries, 'render' )
		);

		if ( is_string( $sub ) && '' !== $sub ) {
			add_action( 'load-' . $sub, array( $inquiries, 'on_load' ) );
		}

		$ordered = array(
			\GMProductCore\Inquiry\Admin\Pages\FormsPage::SLUG,
			\GMProductCore\Inquiry\Admin\Pages\BuilderPage::SLUG,
			\GMProductCore\Inquiry\Admin\Pages\TemplatesPage::SLUG,
			\GMProductCore\Inquiry\Admin\Pages\EmailSettingsPage::SLUG,
			\GMProductCore\Inquiry\Admin\Pages\NotificationsPage::SLUG,
			\GMProductCore\Inquiry\Admin\Pages\EmailLogsPage::SLUG,
			\GMProductCore\Inquiry\Admin\Pages\TrackingPage::SLUG,
			\GMProductCore\Inquiry\Admin\Pages\SettingsPage::SLUG,
		);

		foreach ( $ordered as $slug ) {
			$page = $pages[ $slug ] ?? null;

			if ( ! $page instanceof PageInterface ) {
				continue;
			}

			$page_hook = add_submenu_page(
				self::SLUG,
				$page->title(),
				$page->title(),
				$page->capability(),
				$page->slug(),
				array( $page, 'render' )
			);

			if ( is_string( $page_hook ) && '' !== $page_hook ) {
				add_action( 'load-' . $page_hook, array( $page, 'on_load' ) );
			}
		}

		// 详情页不出现在菜单里。
		$detail = $pages[ self::DETAIL_SLUG ] ?? null;

		if ( $detail instanceof PageInterface ) {
			$detail_hook = add_submenu_page(
				'',
				$detail->title(),
				$detail->title(),
				$detail->capability(),
				$detail->slug(),
				array( $detail, 'render' )
			);

			if ( is_string( $detail_hook ) && '' !== $detail_hook ) {
				add_action( 'load-' . $detail_hook, array( $detail, 'on_load' ) );
			}
		}
	}

	/**
	 * 页面 URL。
	 *
	 * @param string                $slug 页面 slug。
	 * @param array<string,scalar>  $args 查询参数。
	 */
	public static function url( string $slug, array $args = array() ): string {
		return add_query_arg(
			array_merge( array( 'page' => $slug ), $args ),
			admin_url( 'admin.php' )
		);
	}
}
