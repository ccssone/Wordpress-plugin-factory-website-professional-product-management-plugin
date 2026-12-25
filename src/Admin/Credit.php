<?php
/**
 * 可选的后台署名（默认开启，可在「设置 → 通用设置」关闭）。
 *
 * 只在插件自己的后台页面输出，不进入前台，不影响 SEO。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 后台页脚署名。
 */
final class Credit implements ModuleInterface {

	/**
	 * 署名链接。
	 */
	public const URL = 'https://www.gmcelltech.com/';

	/**
	 * 署名品牌。
	 */
	public const BRAND = 'GMCELL';

	/**
	 * 注册。
	 */
	public function register(): void {
		add_action( 'admin_footer', array( $this, 'render' ) );
	}

	/**
	 * 输出署名。
	 */
	public function render(): void {
		if ( ! $this->is_plugin_screen() ) {
			return;
		}

		if ( ! (bool) Settings::get( 'credit.enabled', true ) ) {
			return;
		}

		$html = sprintf(
			'<span class="gm-credit">%1$s <a href="%2$s" target="_blank" rel="noopener noreferrer nofollow">%3$s</a></span>',
			esc_html__( 'Powered by', 'gm-product-core' ),
			esc_url( self::URL ),
			esc_html( self::BRAND )
		);

		/**
		 * 过滤后台署名 HTML。
		 *
		 * 返回空字符串即可隐藏署名；也可以替换成自己的署名。
		 *
		 * @param string $html 署名 HTML。
		 */
		$html = apply_filters( 'gm_product_credit_html', $html );

		if ( '' === trim( (string) $html ) ) {
			return;
		}

		echo '<div class="gm-admin-credit" style="padding:12px 20px;text-align:right;font-size:12px;color:#646970;">' . wp_kses_post( $html ) . '</div>';
	}

	/**
	 * 当前是否为本插件的后台页面。
	 */
	private function is_plugin_screen(): bool {
		if ( ! is_admin() ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		$parent = isset( $screen->parent_file ) ? (string) $screen->parent_file : '';

		if ( in_array( $parent, array( 'gm-product-core', 'gm-inquiry' ), true ) ) {
			return true;
		}

		$id      = (string) $screen->id;
		$needles = array(
			'gm-product-core',
			'gm-inquiry',
			'gm-core-',
			'gm-homepage',
			'gm_product',
			'gm_application',
			'gm_certificate',
			'gm_service',
			'gm_faq',
			'gm-product-',
			'gm-inquiry-',
			'gm-form',
			'gm-email',
			'gm-tracking',
			'gm_inquiry',
			'gm_form',
			'gm_email',
			'gm_tracking',
		);

		foreach ( $needles as $needle ) {
			if ( false !== strpos( $id, $needle ) ) {
				return true;
			}
		}

		if ( ! empty( $screen->post_type ) && in_array( (string) $screen->post_type, array( 'gm_product', 'gm_application', 'gm_certificate', 'gm_service', 'gm_faq' ), true ) ) {
			return true;
		}

		if ( ! empty( $screen->taxonomy ) && in_array( (string) $screen->taxonomy, array( 'gm_product_group', 'gm_product_type' ), true ) ) {
			return true;
		}

		return false;
	}
}
