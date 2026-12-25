<?php
/**
 * Inquiry Settings。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 提交、防垃圾与权限说明。
 */
final class SettingsPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-settings';

	/**
	 * Nonce。
	 */
	private const NONCE = 'gm_inquiry_settings';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Settings', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'manage_gm_inquiry_settings';
	}

	/**
	 * 保存。
	 */
	protected function handle(): void {
		if ( ! isset( $_POST['gm_inquiry_settings_nonce'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( self::NONCE, 'gm_inquiry_settings_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect();

			return;
		}

		Settings::save(
			array(
				'submission' => array(
					'success_behavior' => sanitize_key( (string) $this->post( 'success_behavior' ) ),
					'rate_limit'       => max( 1, absint( (string) $this->post( 'rate_limit' ) ) ),
					'daily_limit'      => max( 1, absint( (string) $this->post( 'daily_limit' ) ) ),
					'honeypot'         => ! empty( $this->post( 'honeypot' ) ),
					'captcha'          => sanitize_key( (string) $this->post( 'captcha' ) ),
				),
			)
		);

		$this->flash( 'success', __( 'Settings saved.', 'gm-product-core' ) );
		$this->redirect();
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();
		$this->open();
		$this->notices();

		$submission = (array) Settings::get( 'submission', array() );

		$this->head(
			__( 'Settings', 'gm-product-core' ),
			__( 'General submission, spam and access settings.', 'gm-product-core' ),
			'<button type="submit" form="gm-inquiry-settings-form" class="btn primary">' . esc_html__( 'Save Settings', 'gm-product-core' ) . '</button>'
		);
		?>
		<form id="gm-inquiry-settings-form" method="post">
			<?php wp_nonce_field( self::NONCE, 'gm_inquiry_settings_nonce' ); ?>

			<div class="panel">
				<h2><?php esc_html_e( 'Submission & Spam', 'gm-product-core' ); ?></h2>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-success-behavior"><?php esc_html_e( 'Success Behavior', 'gm-product-core' ); ?></label>
						<select id="gm-inq-success-behavior" name="success_behavior">
							<option value="success_message" <?php selected( (string) $submission['success_behavior'], 'success_message' ); ?>><?php esc_html_e( 'Success Message', 'gm-product-core' ); ?></option>
							<option value="redirect" <?php selected( (string) $submission['success_behavior'], 'redirect' ); ?>><?php esc_html_e( 'Redirect URL', 'gm-product-core' ); ?></option>
							<option value="thank_you" <?php selected( (string) $submission['success_behavior'], 'thank_you' ); ?>><?php esc_html_e( 'Thank You Page', 'gm-product-core' ); ?></option>
						</select>
						<div class="help"><?php esc_html_e( 'Default for new forms. Each form can override it in Form Builder.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field">
						<label for="gm-inq-rate-limit"><?php esc_html_e( 'Rate Limit', 'gm-product-core' ); ?></label>
						<input id="gm-inq-rate-limit" type="number" min="1" name="rate_limit" value="<?php echo esc_attr( (string) (int) $submission['rate_limit'] ); ?>">
						<div class="help">
							<?php
							printf(
								/* translators: %d: 时间窗口分钟 */
								esc_html__( 'Submissions allowed per IP in %d minutes.', 'gm-product-core' ),
								(int) Settings::get( 'submission.rate_window', 10 )
							);
							?>
						</div>
					</div>
					<div class="field">
						<label for="gm-inq-honeypot"><?php esc_html_e( 'Honeypot', 'gm-product-core' ); ?></label>
						<select id="gm-inq-honeypot" name="honeypot">
							<option value="1" <?php selected( ! empty( $submission['honeypot'] ) ); ?>><?php esc_html_e( 'Enabled', 'gm-product-core' ); ?></option>
							<option value="0" <?php selected( empty( $submission['honeypot'] ) ); ?>><?php esc_html_e( 'Disabled', 'gm-product-core' ); ?></option>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-daily-limit"><?php esc_html_e( 'Daily Limit per Visitor', 'gm-product-core' ); ?></label>
						<input id="gm-inq-daily-limit" type="number" min="1" name="daily_limit" value="<?php echo esc_attr( (string) (int) $submission['daily_limit'] ); ?>">
						<div class="help"><?php esc_html_e( 'Maximum inquiries from the same visitor (or IP when no visitor ID exists) per calendar day.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field">
						<label for="gm-inq-captcha"><?php esc_html_e( 'CAPTCHA', 'gm-product-core' ); ?></label>
						<select id="gm-inq-captcha" name="captcha">
							<option value="math" <?php selected( (string) $submission['captcha'], 'math' ); ?>><?php esc_html_e( 'Simple math question (recommended)', 'gm-product-core' ); ?></option>
							<option value="disabled" <?php selected( (string) $submission['captcha'], 'disabled' ); ?>><?php esc_html_e( 'Disabled', 'gm-product-core' ); ?></option>
						</select>
						<div class="help"><?php esc_html_e( 'A lightweight addition/subtraction question helps block basic spam bots without a third-party service.', 'gm-product-core' ); ?></div>
					</div>
				</div>
			</div>
		</form>

		<div class="panel">
			<h2><?php esc_html_e( 'Capabilities', 'gm-product-core' ); ?></h2>
			<p class="muted">manage_gm_forms · view_gm_inquiries · manage_gm_inquiries · export_gm_inquiries · manage_gm_inquiry_settings · manage_gm_email_settings · view_gm_email_logs · retry_gm_email</p>
			<p class="muted"><?php esc_html_e( 'Administrators receive all capabilities. Assign them to custom roles as needed; every backend action re-checks the capability and a nonce.', 'gm-product-core' ); ?></p>
		</div>
		<?php
		$this->close();
	}
}
