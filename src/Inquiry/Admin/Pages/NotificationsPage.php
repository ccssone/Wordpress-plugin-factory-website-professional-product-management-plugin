<?php
/**
 * Email Notifications。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Email\EmailTemplateRenderer;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 管理员 / 客户双通知规则。
 */
final class NotificationsPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-notifications';

	/**
	 * Nonce。
	 */
	private const NONCE = 'gm_inquiry_notifications';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Email Notifications', 'gm-product-core' );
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
		if ( ! isset( $_POST['gm_inquiry_notifications_nonce'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( self::NONCE, 'gm_inquiry_notifications_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect();

			return;
		}

		Settings::save_notifications(
			array(
				'admin'    => array(
					'enabled'         => ! empty( $this->post( 'admin_enabled' ) ),
					'recipients'      => sanitize_text_field( (string) $this->post( 'admin_recipients' ) ),
					'cc'              => sanitize_text_field( (string) $this->post( 'admin_cc' ) ),
					'bcc'             => sanitize_text_field( (string) $this->post( 'admin_bcc' ) ),
					'subject'         => sanitize_text_field( (string) $this->post( 'admin_subject' ) ),
					'body'            => sanitize_textarea_field( (string) $this->post( 'admin_body' ) ),
					'include_details' => ! empty( $this->post( 'include_details' ) ),
					'include_source'  => ! empty( $this->post( 'include_source' ) ),
					'include_visitor' => ! empty( $this->post( 'include_visitor' ) ),
				),
				'customer' => array(
					'enabled' => ! empty( $this->post( 'customer_enabled' ) ),
					'subject' => sanitize_text_field( (string) $this->post( 'customer_subject' ) ),
					'body'    => sanitize_textarea_field( (string) $this->post( 'customer_body' ) ),
				),
			)
		);

		$this->flash( 'success', __( 'Notification rules saved.', 'gm-product-core' ) );
		$this->redirect();
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();
		$this->open();
		$this->notices();

		$rules = Settings::notifications();

		$this->head(
			__( 'Email Notifications', 'gm-product-core' ),
			__( 'Separate rules for the internal team and the customer.', 'gm-product-core' ),
			'<button type="submit" form="gm-inquiry-notifications-form" class="btn primary">' . esc_html__( 'Save Rules', 'gm-product-core' ) . '</button>'
		);
		?>
		<form id="gm-inquiry-notifications-form" method="post">
			<?php wp_nonce_field( self::NONCE, 'gm_inquiry_notifications_nonce' ); ?>

			<div class="panel">
				<h2><?php esc_html_e( 'Admin Notification', 'gm-product-core' ); ?></h2>
				<label class="check"><input type="checkbox" name="admin_enabled" value="1" <?php checked( ! empty( $rules['admin']['enabled'] ) ); ?>> <?php esc_html_e( 'Enable admin notification', 'gm-product-core' ); ?></label>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-admin-recipients"><?php esc_html_e( 'Recipients *', 'gm-product-core' ); ?></label>
						<input id="gm-inq-admin-recipients" type="text" name="admin_recipients" value="<?php echo esc_attr( (string) $rules['admin']['recipients'] ); ?>" placeholder="sales@example.com, team@example.com">
						<div class="help"><?php esc_html_e( 'Comma-separated. Leave empty to use the WordPress admin email.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field">
						<label for="gm-inq-admin-cc"><?php esc_html_e( 'CC', 'gm-product-core' ); ?></label>
						<input id="gm-inq-admin-cc" type="text" name="admin_cc" value="<?php echo esc_attr( (string) $rules['admin']['cc'] ); ?>">
					</div>
					<div class="field">
						<label for="gm-inq-admin-bcc"><?php esc_html_e( 'BCC', 'gm-product-core' ); ?></label>
						<input id="gm-inq-admin-bcc" type="text" name="admin_bcc" value="<?php echo esc_attr( (string) $rules['admin']['bcc'] ); ?>">
					</div>
					<div class="field">
						<label for="gm-inq-admin-subject"><?php esc_html_e( 'Subject Template', 'gm-product-core' ); ?></label>
						<input id="gm-inq-admin-subject" type="text" name="admin_subject" value="<?php echo esc_attr( (string) $rules['admin']['subject'] ); ?>">
					</div>
					<div class="field" style="grid-column:1/-1">
						<label for="gm-inq-admin-body"><?php esc_html_e( 'Body Template', 'gm-product-core' ); ?></label>
						<textarea id="gm-inq-admin-body" name="admin_body" rows="5"><?php echo esc_textarea( (string) $rules['admin']['body'] ); ?></textarea>
					</div>
				</div>
				<label class="check"><input type="checkbox" name="include_details" value="1" <?php checked( ! empty( $rules['admin']['include_details'] ) ); ?>> <?php esc_html_e( 'Include inquiry details', 'gm-product-core' ); ?></label>
				<label class="check"><input type="checkbox" name="include_source" value="1" <?php checked( ! empty( $rules['admin']['include_source'] ) ); ?>> <?php esc_html_e( 'Include source page', 'gm-product-core' ); ?></label>
				<label class="check"><input type="checkbox" name="include_visitor" value="1" <?php checked( ! empty( $rules['admin']['include_visitor'] ) ); ?>> <?php esc_html_e( 'Include consent-permitted visitor summary', 'gm-product-core' ); ?></label>
			</div>

			<div class="panel">
				<h2><?php esc_html_e( 'Customer Confirmation', 'gm-product-core' ); ?></h2>
				<label class="check"><input type="checkbox" name="customer_enabled" value="1" <?php checked( ! empty( $rules['customer']['enabled'] ) ); ?>> <?php esc_html_e( 'Enable customer confirmation', 'gm-product-core' ); ?></label>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-customer-recipient"><?php esc_html_e( 'Recipient', 'gm-product-core' ); ?></label>
						<input id="gm-inq-customer-recipient" type="text" value="customer_email (automatic)" readonly>
					</div>
					<div class="field">
						<label for="gm-inq-customer-subject"><?php esc_html_e( 'Subject Template', 'gm-product-core' ); ?></label>
						<input id="gm-inq-customer-subject" type="text" name="customer_subject" value="<?php echo esc_attr( (string) $rules['customer']['subject'] ); ?>">
					</div>
					<div class="field" style="grid-column:1/-1">
						<label for="gm-inq-customer-body"><?php esc_html_e( 'Body Template', 'gm-product-core' ); ?></label>
						<textarea id="gm-inq-customer-body" name="customer_body" rows="5"><?php echo esc_textarea( (string) $rules['customer']['body'] ); ?></textarea>
					</div>
				</div>
				<div class="gm-inq-note warn"><?php esc_html_e( 'Never include internal notes, assignee, IP or internal visitor journey. Customer email is Reply-To only, not From.', 'gm-product-core' ); ?></div>
			</div>
		</form>

		<div class="panel">
			<h2><?php esc_html_e( 'Available Variables', 'gm-product-core' ); ?></h2>
			<p class="muted"><?php echo esc_html( implode( ' · ', array_keys( EmailTemplateRenderer::variable_help() ) ) ); ?></p>
			<p class="muted"><?php esc_html_e( 'Variables are whitelisted and escaped on output. Customer emails never include internal notes, assignee, IP or the internal visitor journey.', 'gm-product-core' ); ?></p>
		</div>
		<?php
		$this->close();
	}
}
