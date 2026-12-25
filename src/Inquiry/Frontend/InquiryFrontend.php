<?php
/**
 * 前台接入：短代码、资源、提交端点。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Frontend;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Inquiry\InquiryModule;
use GMProductCore\Inquiry\Services\AssociationService;
use GMProductCore\Inquiry\Services\FormService;
use GMProductCore\Inquiry\Services\Renderer;
use GMProductCore\Inquiry\Services\SubmissionService;
use GMProductCore\Inquiry\Settings;
use GMProductCore\Services\URLService;

defined( 'ABSPATH' ) || exit;

/**
 * 前台渲染与提交。
 */
final class InquiryFrontend implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_gm_inquiry_submit', array( $this, 'ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_gm_inquiry_submit', array( $this, 'ajax_submit' ) );
		add_action( 'wp_ajax_gm_inquiry_captcha', array( $this, 'ajax_captcha' ) );
		add_action( 'wp_ajax_nopriv_gm_inquiry_captcha', array( $this, 'ajax_captcha' ) );
		add_action( 'admin_post_gm_inquiry_submit', array( $this, 'post_submit' ) );
		add_action( 'admin_post_nopriv_gm_inquiry_submit', array( $this, 'post_submit' ) );
		add_action( 'wp_footer', array( $this, 'render_fallback_notice' ) );
	}

	/**
	 * 短代码。
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'gm_inquiry_form', array( $this, 'shortcode_form' ) );
		add_shortcode( 'gm_inquiry_popup', array( $this, 'shortcode_popup' ) );
	}

	/**
	 * [gm_inquiry_form id="123"]。
	 *
	 * @param array<string,mixed> $atts 属性。
	 */
	public function shortcode_form( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'    => '0',
				'title' => '',
			),
			$atts,
			'gm_inquiry_form'
		);

		$form_id = (int) $atts['id'];

		if ( $form_id <= 0 ) {
			$form_id = AssociationService::resolve_current_effective();
		}

		$form = ( new FormService() )->find_published( $form_id );

		if ( ! is_array( $form ) ) {
			return '';
		}

		$this->enqueue_assets();

		return Renderer::form_html( $form );
	}

	/**
	 * [gm_inquiry_popup id="123" button="Request a Quote"]。
	 *
	 * @param array<string,mixed> $atts 属性。
	 */
	public function shortcode_popup( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'     => '0',
				'button' => __( 'Request a Quote', 'gm-product-core' ),
				'class'  => 'btn',
			),
			$atts,
			'gm_inquiry_popup'
		);

		$form_id = (int) $atts['id'];

		if ( $form_id <= 0 ) {
			$form_id = AssociationService::resolve_current_effective();
		}

		$form = ( new FormService() )->find_published( $form_id );

		if ( ! is_array( $form ) ) {
			return '';
		}

		$this->enqueue_assets();

		return sprintf(
			'<button type="button" class="%1$s" data-gm-inquiry-open="%2$s">%3$s</button>%4$s',
			esc_attr( (string) $atts['class'] ),
			esc_attr( (string) $form_id ),
			esc_html( (string) $atts['button'] ),
			Renderer::popup_html( $form )
		);
	}

	/**
	 * 资源。
	 */
	public function enqueue(): void {
		if ( ! $this->should_load() ) {
			return;
		}

		$this->enqueue_assets();
	}

	/**
	 * 是否需要加载。
	 */
	private function should_load(): bool {
		if ( is_front_page() || is_home() ) {
			return true;
		}

		if ( is_singular( array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' ) ) ) {
			return true;
		}

		if ( is_tax( 'gm_product_group' ) ) {
			return true;
		}

		if ( is_post_type_archive( array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' ) ) ) {
			return true;
		}

		if ( '' !== (string) get_query_var( 'gm_product_type' ) || '' !== (string) get_query_var( 'gm_product_types' ) ) {
			return true;
		}

		return (bool) has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'gm_inquiry_form' );
	}

	/**
	 * 入队 CSS/JS。
	 */
	public function enqueue_assets(): void {
		static $done = false;

		if ( $done ) {
			return;
		}

		$done = true;

		wp_enqueue_style(
			'gm-inquiry-front',
			GM_CORE_URL . 'assets/inquiry/css/frontend-inquiry.css',
			array(),
			InquiryModule::VERSION
		);

		wp_enqueue_script(
			'gm-inquiry-front',
			GM_CORE_URL . 'assets/inquiry/js/frontend-inquiry.js',
			array(),
			InquiryModule::VERSION,
			true
		);

		wp_localize_script(
			'gm-inquiry-front',
			'gmInquiryFront',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'privacyUrl' => (string) ( Settings::get( 'submission.privacy_url', '' ) ?: get_privacy_policy_url() ),
				'contactUrl' => URLService::contact_link(),
				'restUrl'  => esc_url_raw( rest_url( 'gm-inquiry/v1/' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'captchaNonce' => wp_create_nonce( 'gm_inquiry_captcha' ),
				'strings'  => array(
					'submitting' => __( 'Sending…', 'gm-product-core' ),
					'submit'     => __( 'Submit Inquiry', 'gm-product-core' ),
					'error'      => __( 'Something went wrong. Please try again.', 'gm-product-core' ),
					'required'   => __( 'Please fill in the required fields.', 'gm-product-core' ),
				),
				'tracking' => array(
					'consentProvider'          => (string) Settings::get( 'tracking.consent_provider', 'auto' ),
					'consentMode'              => (string) Settings::get( 'tracking.consent_mode', 'builtin' ),
					'bannerText'               => (string) ( Settings::get( 'tracking.banner_text', '' ) ?: __( 'We use analytics cookies to understand how visitors use this site. You can accept or decline.', 'gm-product-core' ) ),
					'unknownMeansNo'           => (bool) Settings::get( 'tracking.unknown_means_no', true ),
					'eventsOnlyAfterConsent'   => (bool) Settings::get( 'tracking.events_only_after_consent', true ),
					'stopOnWithdrawal'         => (bool) Settings::get( 'tracking.stop_on_withdrawal', true ),
					'eventRetentionDays'       => (int) Settings::get( 'tracking.event_retention_days', 90 ),
				),
			)
		);
	}

	/**
	 * AJAX 提交。
	 */
	public function ajax_submit(): void {
		$input = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce 在 Service 内按 form_id 校验
		$files = wp_unslash( $_FILES );

		$result = ( new SubmissionService() )->submit( is_array( $input ) ? $input : array(), is_array( $files ) ? $files : array() );

		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success( $result );
		}

		wp_send_json_error( $result, 400 );
	}

	/**
	 * 刷新数学验证码。
	 */
	public function ajax_captcha(): void {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'gm_inquiry_captcha' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'gm-product-core' ) ), 403 );
		}

		$form_id = isset( $_POST['form_id'] ) ? absint( wp_unslash( (string) $_POST['form_id'] ) ) : 0;

		wp_send_json_success( \GMProductCore\Inquiry\Services\MathCaptcha::challenge( $form_id ) );
	}

	/**
	 * 无 JS 提交回退后，在页面底部显示一条提示。
	 */
	public function render_fallback_notice(): void {
		$state = isset( $_GET['gm_inquiry'] ) ? sanitize_key( wp_unslash( (string) $_GET['gm_inquiry'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $state, array( 'success', 'error' ), true ) ) {
			return;
		}

		$reference = isset( $_GET['ref'] ) ? sanitize_text_field( rawurldecode( wp_unslash( (string) $_GET['ref'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$message = 'success' === $state
			? __( 'Thank you — your inquiry has been received.', 'gm-product-core' )
			: __( 'The inquiry could not be submitted. Please check the required fields and try again.', 'gm-product-core' );

		if ( 'success' === $state && '' !== $reference ) {
			$message .= ' ' . __( 'Reference:', 'gm-product-core' ) . ' ' . $reference;
		}

		printf(
			'<div class="gm-inq-form__notice is-visible %1$s" style="position:fixed;left:16px;right:16px;bottom:16px;z-index:99997;max-width:640px;margin:0 auto;">%2$s</div>',
			'success' === $state ? 'is-success' : 'is-error',
			esc_html( $message )
		);
	}

	/**
	 * 无 JS 表单提交回退。
	 */
	public function post_submit(): void {
		$input = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$files = wp_unslash( $_FILES );

		$result = ( new SubmissionService() )->submit( is_array( $input ) ? $input : array(), is_array( $files ) ? $files : array() );

		$redirect = isset( $input['display_page_url'] ) ? wp_validate_redirect( (string) $input['display_page_url'], home_url( '/' ) ) : home_url( '/' );

		$redirect = add_query_arg(
			! empty( $result['ok'] )
				? array( 'gm_inquiry' => 'success', 'ref' => rawurlencode( (string) $result['reference'] ) )
				: array( 'gm_inquiry' => 'error' ),
			$redirect
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * 便捷：渲染当前页面关联表单区块。
	 *
	 * @param array<string,mixed> $args 参数。
	 */
	public static function section( array $args = array() ): void {
		echo Renderer::section( 0, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
