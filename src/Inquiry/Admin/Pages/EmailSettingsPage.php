<?php
/**
 * Email Settings。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Email\MailSettings;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * SMTP / 发信身份 / 诊断。
 */
final class EmailSettingsPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-email-settings';

	/**
	 * Nonce。
	 */
	private const NONCE = 'gm_inquiry_email_settings';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Email Settings', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'manage_gm_email_settings';
	}

	/**
	 * 处理。
	 */
	protected function handle(): void {
		if ( ! isset( $_POST['gm_inquiry_email_nonce'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( self::NONCE, 'gm_inquiry_email_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect();

			return;
		}

		$action = sanitize_key( (string) $this->post( 'gm_action' ) );

		if ( 'test_connection' === $action ) {
			$result = MailSettings::test_connection();
			$this->flash( $result['ok'] ? 'success' : 'error', $result['message'] );
		} elseif ( 'send_test' === $action ) {
			$result = MailSettings::send_test_email( sanitize_email( (string) $this->post( 'test_recipient' ) ) );
			$this->flash( $result['ok'] ? 'success' : 'error', $result['message'] );
		} else {
			$result = MailSettings::save(
				array(
					'provider_preset' => sanitize_key( (string) $this->post( 'provider_preset' ) ),
					'mail_method'    => sanitize_key( (string) $this->post( 'mail_method' ) ),
					'host'           => (string) $this->post( 'host' ),
					'port'           => (int) $this->post( 'port' ),
					'encryption'     => sanitize_key( (string) $this->post( 'encryption' ) ),
					'auth'           => ! empty( $this->post( 'auth' ) ),
					'username'       => (string) $this->post( 'username' ),
					'password'       => (string) $this->post( 'password' ),
					'clear_password' => ! empty( $this->post( 'clear_password' ) ),
					'from_name'      => (string) $this->post( 'from_name' ),
					'from_email'     => (string) $this->post( 'from_email' ),
					'reply_to'       => (string) $this->post( 'reply_to' ),
					'brand_name'     => (string) $this->post( 'brand_name' ),
					'website_url'    => (string) $this->post( 'website_url' ),
					'test_recipient' => (string) $this->post( 'test_recipient' ),
					'signature_html' => (string) $this->post( 'signature_html' ),
				)
			);

			$this->flash( $result['ok'] ? 'success' : 'error', $result['ok'] ? __( 'Email settings saved.', 'gm-product-core' ) : implode( ' ', $result['errors'] ) );
		}

		$this->redirect();
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();
		$this->open();
		$this->notices();

		$config = Settings::email();
		$status = MailSettings::status();

		$this->head(
			__( 'Email Settings', 'gm-product-core' ),
			__( 'Sending account for admin alerts and customer confirmations.', 'gm-product-core' ),
			'<span class="tag' . ( 'test_passed' === $status['key'] ? ' ok' : '' ) . '">' . esc_html( $status['label'] ) . '</span>'
		);
		?>
		<div class="gm-inq-note"><?php esc_html_e( 'SMTP is required for reliable transactional email. WordPress Default is available as a fallback only.', 'gm-product-core' ); ?></div>

		<form method="post">
			<?php wp_nonce_field( self::NONCE, 'gm_inquiry_email_nonce' ); ?>
			<input type="hidden" name="gm_action" value="save">

			<div class="panel">
				<h2><?php esc_html_e( 'Mail Method', 'gm-product-core' ); ?></h2>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-smtp-preset"><?php esc_html_e( 'Configuration Preset', 'gm-product-core' ); ?></label>
						<select id="gm-inq-smtp-preset" name="provider_preset" data-gm-inq-smtp-preset>
							<?php foreach ( MailSettings::presets() as $preset_key => $preset ) : ?>
								<option value="<?php echo esc_attr( (string) $preset_key ); ?>" <?php selected( (string) ( $config['provider_preset'] ?? 'custom' ), (string) $preset_key ); ?>>
									<?php echo esc_html( (string) $preset['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<div class="help"><?php esc_html_e( 'Choose a provider to auto-fill Host, Port and Encryption; choose Custom to edit them yourself.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field">
						<label for="gm-inq-mail-method"><?php esc_html_e( 'Mail Method', 'gm-product-core' ); ?></label>
						<select id="gm-inq-mail-method" name="mail_method" data-gm-inq-mail-method>
							<option value="smtp" <?php selected( (string) $config['mail_method'], 'smtp' ); ?>><?php esc_html_e( 'SMTP', 'gm-product-core' ); ?></option>
							<option value="wp_mail" <?php selected( (string) $config['mail_method'], 'wp_mail' ); ?>><?php esc_html_e( 'WordPress Default (wp_mail)', 'gm-product-core' ); ?></option>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-connection-status"><?php esc_html_e( 'Connection Status', 'gm-product-core' ); ?></label>
						<input id="gm-inq-connection-status" type="text" value="<?php echo esc_attr( $status['label'] ); ?>" readonly>
					</div>
				</div>
			</div>

			<div class="panel" data-gm-inq-smtp>
				<h2><?php esc_html_e( 'SMTP Configuration', 'gm-product-core' ); ?></h2>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-smtp-host"><?php esc_html_e( 'SMTP Host *', 'gm-product-core' ); ?></label>
						<input id="gm-inq-smtp-host" type="text" name="host" value="<?php echo esc_attr( (string) $config['host'] ); ?>" placeholder="smtp.provider.com" data-gm-inq-smtp-host>
					</div>
					<div class="field">
						<label for="gm-inq-smtp-port"><?php esc_html_e( 'SMTP Port *', 'gm-product-core' ); ?></label>
						<input id="gm-inq-smtp-port" type="number" name="port" value="<?php echo esc_attr( (string) (int) $config['port'] ); ?>" placeholder="587" data-gm-inq-smtp-port>
					</div>
					<div class="field">
						<label for="gm-inq-smtp-encryption"><?php esc_html_e( 'Encryption', 'gm-product-core' ); ?></label>
						<select id="gm-inq-smtp-encryption" name="encryption" data-gm-inq-smtp-encryption>
							<option value="tls" <?php selected( (string) $config['encryption'], 'tls' ); ?>><?php esc_html_e( 'TLS / STARTTLS', 'gm-product-core' ); ?></option>
							<option value="ssl" <?php selected( (string) $config['encryption'], 'ssl' ); ?>><?php esc_html_e( 'SSL', 'gm-product-core' ); ?></option>
						</select>
						<div class="help"><?php esc_html_e( 'Common: 587 STARTTLS; 465 SSL. Follow provider documentation.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field">
						<label for="gm-inq-smtp-auth"><?php esc_html_e( 'Authentication', 'gm-product-core' ); ?></label>
						<select id="gm-inq-smtp-auth" name="auth">
							<option value="1" <?php selected( (bool) $config['auth'] ); ?>><?php esc_html_e( 'Enabled', 'gm-product-core' ); ?></option>
							<option value="0" <?php selected( ! (bool) $config['auth'] ); ?>><?php esc_html_e( 'Disabled', 'gm-product-core' ); ?></option>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-smtp-username"><?php esc_html_e( 'SMTP Username', 'gm-product-core' ); ?></label>
						<input id="gm-inq-smtp-username" type="text" name="username" value="<?php echo esc_attr( (string) $config['username'] ); ?>" placeholder="mailer@example.com" autocomplete="off">
					</div>
					<div class="field">
						<label for="gm-inq-smtp-password"><?php esc_html_e( 'SMTP Password / App Password', 'gm-product-core' ); ?></label>
						<input id="gm-inq-smtp-password" type="password" name="password" value="" placeholder="<?php echo ! empty( $config['password_set'] ) ? esc_attr__( 'Saved — set a new value to replace', 'gm-product-core' ) : esc_attr__( 'Set or replace password', 'gm-product-core' ); ?>" autocomplete="new-password">
						<div class="help"><?php esc_html_e( 'Secret is never displayed after saving.', 'gm-product-core' ); ?></div>
						<?php if ( ! empty( $config['password_set'] ) ) : ?>
							<label class="check"><input type="checkbox" name="clear_password" value="1"> <?php esc_html_e( 'Clear saved password', 'gm-product-core' ); ?></label>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="panel">
				<h2><?php esc_html_e( 'Sender Identity', 'gm-product-core' ); ?></h2>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-from-name"><?php esc_html_e( 'From Name', 'gm-product-core' ); ?></label>
						<input id="gm-inq-from-name" type="text" name="from_name" value="<?php echo esc_attr( (string) $config['from_name'] ); ?>">
					</div>
					<div class="field">
						<label for="gm-inq-from-email"><?php esc_html_e( 'From Email', 'gm-product-core' ); ?></label>
						<input id="gm-inq-from-email" type="email" name="from_email" value="<?php echo esc_attr( (string) $config['from_email'] ); ?>" placeholder="sales@example.com">
					</div>
					<div class="field">
						<label for="gm-inq-reply-to"><?php esc_html_e( 'Reply-To', 'gm-product-core' ); ?></label>
						<input id="gm-inq-reply-to" type="email" name="reply_to" value="<?php echo esc_attr( (string) $config['reply_to'] ); ?>" placeholder="sales@example.com">
					</div>
					<div class="field">
						<label for="gm-inq-test-recipient"><?php esc_html_e( 'Test Recipient', 'gm-product-core' ); ?></label>
						<input id="gm-inq-test-recipient" type="email" name="test_recipient" value="<?php echo esc_attr( (string) $config['test_recipient'] ); ?>" placeholder="admin@example.com">
					</div>
				</div>
				<div class="gm-inq-note"><?php esc_html_e( 'Use a verified domain sender. Configure SPF, DKIM and DMARC at your DNS/mail provider; this module cannot modify DNS automatically.', 'gm-product-core' ); ?></div>
			</div>

			<div class="panel">
				<h2><?php esc_html_e( 'Email Signature', 'gm-product-core' ); ?></h2>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-brand-name"><?php esc_html_e( 'Email Brand Name', 'gm-product-core' ); ?></label>
						<input id="gm-inq-brand-name" type="text" name="brand_name" value="<?php echo esc_attr( (string) ( $config['brand_name'] ?? 'Your Brand' ) ); ?>">
						<div class="help"><?php esc_html_e( 'Shown in the customer email header; default site brand.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field">
						<label for="gm-inq-website-url"><?php esc_html_e( 'Website URL (email)', 'gm-product-core' ); ?></label>
						<input id="gm-inq-website-url" type="url" name="website_url" value="<?php echo esc_attr( (string) ( $config['website_url'] ?? '' ) ); ?>" placeholder="https://example.com/">
						<div class="help"><?php esc_html_e( 'Used by the “Visit Website” button and the email footer. Leave empty to use the site URL.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field" style="grid-column:1/-1">
						<label for="gm-inq-signature"><?php esc_html_e( 'Signature', 'gm-product-core' ); ?></label>
						<?php
						$gm_signature = (string) ( $config['signature_html'] ?? '' );

						if ( function_exists( 'wp_editor' ) ) {
							wp_editor(
								$gm_signature,
								'gm_inq_signature',
								array(
									'textarea_name' => 'signature_html',
									'textarea_rows' => 5,
									'media_buttons' => false,
									'teeny'         => true,
									'quicktags'     => true,
								)
							);
						} else {
							?>
							<textarea id="gm-inq-signature" name="signature_html" rows="5"><?php echo esc_textarea( $gm_signature ); ?></textarea>
							<?php
						}
						?>
						<div class="help"><?php esc_html_e( 'Shown above the footer of customer confirmation emails. Basic HTML is allowed (for example a link or a logo).', 'gm-product-core' ); ?></div>
					</div>
				</div>
				<div class="actions">
					<button type="submit" name="gm_action" value="save" class="btn primary"><?php esc_html_e( 'Save Settings', 'gm-product-core' ); ?></button>
					<button type="submit" name="gm_action" value="test_connection" class="btn"><?php esc_html_e( 'Test Connection', 'gm-product-core' ); ?></button>
					<button type="submit" name="gm_action" value="send_test" class="btn"><?php esc_html_e( 'Send Test Email', 'gm-product-core' ); ?></button>
				</div>
			</div>
		</form>

		<div class="panel">
			<h2><?php esc_html_e( 'Diagnostics', 'gm-product-core' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: 时间 2: 结果 3: 错误 */
					esc_html__( 'Last Test: %1$s　Result: %2$s　Last Error: %3$s (redacted)', 'gm-product-core' ),
					esc_html( '' !== (string) $config['last_test_at'] ? (string) $config['last_test_at'] : '—' ),
					esc_html( (string) $config['last_test_result'] ),
					esc_html( '' !== (string) $config['last_error'] ? (string) $config['last_error'] : '—' )
				);
				?>
			</p>
			<?php if ( 'wp_mail' === (string) $config['mail_method'] ) : ?>
				<div class="gm-inq-note warn"><?php esc_html_e( 'WordPress Default relies on the host mail configuration. Delivery and spam placement are outside this plugin’s control.', 'gm-product-core' ); ?></div>
			<?php endif; ?>
		</div>
		<?php
		$this->close();
	}
}
