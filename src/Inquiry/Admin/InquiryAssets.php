<?php
/**
 * 询盘后台资源。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 只在 Inquiry 后台页面加载样式与脚本。
 */
final class InquiryAssets implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * 入队。
	 *
	 * @param string $hook_suffix 当前页面 hook。
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( ! $this->is_inquiry_screen( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_style(
			'gm-inquiry-admin',
			GM_CORE_URL . 'assets/inquiry/css/admin-inquiry.css',
			array(),
			\GMProductCore\Inquiry\InquiryModule::VERSION
		);

		wp_enqueue_script(
			'gm-inquiry-admin',
			GM_CORE_URL . 'assets/inquiry/js/admin-inquiry.js',
			array( 'jquery' ),
			\GMProductCore\Inquiry\InquiryModule::VERSION,
			true
		);

		wp_localize_script(
			'gm-inquiry-admin',
			'gmInquiryAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gm_inquiry_admin' ),
				'smtpPresets' => \GMProductCore\Inquiry\Email\MailSettings::presets(),
				'strings' => array(
					'confirmDelete'   => __( 'Delete this item? This cannot be undone.', 'gm-product-core' ),
					'confirmDisable'  => __( 'Disable this form? Published pages will stop accepting submissions.', 'gm-product-core' ),
					'confirmResend'   => __( 'Resend this email? The action will be recorded.', 'gm-product-core' ),
					'copied'          => __( 'Copied', 'gm-product-core' ),
					'addField'        => __( 'Add Field', 'gm-product-core' ),
					'fieldRequired'   => __( 'This field is required.', 'gm-product-core' ),
					'fieldKeyInvalid' => __( 'Field key may only contain lowercase letters, numbers and underscores.', 'gm-product-core' ),
					'noProducts'      => __( 'No products available for this Product Type.', 'gm-product-core' ),
				),
			)
		);
	}

	/**
	 * 判断是否询盘后台页面。
	 *
	 * @param string $hook_suffix 页面 hook。
	 */
	private function is_inquiry_screen( string $hook_suffix ): bool {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' !== $page && str_starts_with( $page, 'gm-inquiry' ) ) {
			return true;
		}

		return str_contains( $hook_suffix, 'gm-inquiry' );
	}
}
