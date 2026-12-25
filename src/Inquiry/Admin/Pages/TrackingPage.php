<?php
/**
 * Tracking & Privacy。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Consent 与保留策略。
 */
final class TrackingPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-tracking';

	/**
	 * Nonce。
	 */
	private const NONCE = 'gm_inquiry_tracking';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Tracking & Privacy', 'gm-product-core' );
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
		if ( ! isset( $_POST['gm_inquiry_tracking_nonce'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( self::NONCE, 'gm_inquiry_tracking_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect();

			return;
		}

		Settings::save(
			array(
				'tracking' => array(
					'consent_provider'          => sanitize_key( (string) $this->post( 'consent_provider' ) ),
					'consent_mode'              => in_array( sanitize_key( (string) $this->post( 'consent_mode' ) ), array( 'builtin', 'off' ), true ) ? sanitize_key( (string) $this->post( 'consent_mode' ) ) : 'builtin',
					'banner_text'               => sanitize_textarea_field( (string) $this->post( 'banner_text' ) ),
					'unknown_means_no'          => ! empty( $this->post( 'unknown_means_no' ) ),
					'stop_on_withdrawal'        => ! empty( $this->post( 'stop_on_withdrawal' ) ),
					'events_only_after_consent' => ! empty( $this->post( 'events_only_after_consent' ) ),
					'store_raw_ua'              => ! empty( $this->post( 'store_raw_ua' ) ),
					'geoip_country_only'        => ! empty( $this->post( 'geoip_country_only' ) ),
					'disable_fingerprint'       => ! empty( $this->post( 'disable_fingerprint' ) ),
					'event_retention_days'      => max( 7, absint( (string) $this->post( 'event_retention_days' ) ) ),
					'ip_retention_days'         => max( 1, absint( (string) $this->post( 'ip_retention_days' ) ) ),
				),
			)
		);

		$this->flash( 'success', __( 'Privacy settings saved.', 'gm-product-core' ) );
		$this->redirect();
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();
		$this->open();
		$this->notices();

		$tracking = (array) Settings::get( 'tracking', array() );

		$this->head(
			__( 'Tracking & Privacy', 'gm-product-core' ),
			__( 'Honor the website’s existing Cookie Consent platform.', 'gm-product-core' ),
			'<button type="submit" form="gm-inquiry-tracking-form" class="btn primary">' . esc_html__( 'Save Privacy Settings', 'gm-product-core' ) . '</button>'
		);
		?>
		<form id="gm-inquiry-tracking-form" method="post">
			<?php wp_nonce_field( self::NONCE, 'gm_inquiry_tracking_nonce' ); ?>

			<div class="panel">
				<h2><?php esc_html_e( 'Consent Integration', 'gm-product-core' ); ?></h2>
				<div class="field">
					<label for="gm-inq-consent-provider"><?php esc_html_e( 'Provider', 'gm-product-core' ); ?></label>
					<select id="gm-inq-consent-provider" name="consent_provider">
						<option value="auto" <?php selected( (string) $tracking['consent_provider'], 'auto' ); ?>><?php esc_html_e( 'Existing website Cookie Consent integration', 'gm-product-core' ); ?></option>
						<option value="none" <?php selected( (string) $tracking['consent_provider'], 'none' ); ?>><?php esc_html_e( 'Not detected — tracking disabled', 'gm-product-core' ); ?></option>
					</select>
					<div class="help"><?php esc_html_e( 'Detected automatically: CookieYes, Complianz, Cookiebot / CookieConsent, or a site event gm_inquiry_consent with detail {analytics:true}.', 'gm-product-core' ); ?></div>
				</div>
				<div class="field">
					<label for="gm-inq-consent-mode"><?php esc_html_e( 'Fallback Consent Banner', 'gm-product-core' ); ?></label>
					<select id="gm-inq-consent-mode" name="consent_mode">
						<option value="builtin" <?php selected( (string) ( $tracking['consent_mode'] ?? 'builtin' ), 'builtin' ); ?>><?php esc_html_e( 'Built-in banner when no CMP is detected', 'gm-product-core' ); ?></option>
						<option value="off" <?php selected( (string) ( $tracking['consent_mode'] ?? 'builtin' ), 'off' ); ?>><?php esc_html_e( 'Do not show a fallback banner', 'gm-product-core' ); ?></option>
					</select>
					<div class="help"><?php esc_html_e( 'The built-in banner appears only when no known CMP is present. Accept / Decline is stored in a first-party cookie; unknown consent is never treated as granted.', 'gm-product-core' ); ?></div>
				</div>
				<div class="field">
					<label for="gm-inq-banner-text"><?php esc_html_e( 'Banner Text', 'gm-product-core' ); ?></label>
					<textarea id="gm-inq-banner-text" name="banner_text" rows="2" placeholder="<?php esc_attr_e( 'We use analytics cookies to understand how visitors use this site. You can accept or decline.', 'gm-product-core' ); ?>"><?php echo esc_textarea( (string) ( $tracking['banner_text'] ?? '' ) ); ?></textarea>
				</div>
				<label class="check"><input type="checkbox" name="unknown_means_no" value="1" <?php checked( ! empty( $tracking['unknown_means_no'] ) ); ?>> <?php esc_html_e( 'Unknown consent means no consent', 'gm-product-core' ); ?></label>
				<label class="check"><input type="checkbox" name="stop_on_withdrawal" value="1" <?php checked( ! empty( $tracking['stop_on_withdrawal'] ) ); ?>> <?php esc_html_e( 'Stop tracking immediately after withdrawal', 'gm-product-core' ); ?></label>
			</div>

			<div class="panel">
				<h2><?php esc_html_e( 'Tracking & Retention', 'gm-product-core' ); ?></h2>
				<label class="check"><input type="checkbox" name="events_only_after_consent" value="1" <?php checked( ! empty( $tracking['events_only_after_consent'] ) ); ?>> <?php esc_html_e( 'Page views and form events only after consent', 'gm-product-core' ); ?></label>
				<label class="check"><input type="checkbox" name="store_raw_ua" value="1" <?php checked( ! empty( $tracking['store_raw_ua'] ) ); ?>> <?php esc_html_e( 'Store raw User-Agent', 'gm-product-core' ); ?></label>
				<label class="check"><input type="checkbox" name="geoip_country_only" value="1" <?php checked( ! empty( $tracking['geoip_country_only'] ) ); ?>> <?php esc_html_e( 'Country-level GeoIP only', 'gm-product-core' ); ?></label>
				<label class="check"><input type="checkbox" name="disable_fingerprint" value="1" <?php checked( ! empty( $tracking['disable_fingerprint'] ) ); ?>> <?php esc_html_e( 'Disable browser fingerprinting', 'gm-product-core' ); ?></label>
				<div class="grid">
					<div class="field">
						<label for="gm-inq-event-retention"><?php esc_html_e( 'Event Retention (days)', 'gm-product-core' ); ?></label>
						<input id="gm-inq-event-retention" type="number" min="7" name="event_retention_days" value="<?php echo esc_attr( (string) (int) $tracking['event_retention_days'] ); ?>">
					</div>
					<div class="field">
						<label for="gm-inq-ip-retention"><?php esc_html_e( 'IP Retention (days)', 'gm-product-core' ); ?></label>
						<input id="gm-inq-ip-retention" type="number" min="1" name="ip_retention_days" value="<?php echo esc_attr( (string) (int) $tracking['ip_retention_days'] ); ?>">
					</div>
				</div>
				<div class="gm-inq-note"><?php esc_html_e( 'IP Retention applies to visitor tracking and inquiry submission IP addresses. Suggested defaults only; final periods require your privacy policy and legal review.', 'gm-product-core' ); ?></div>
			</div>

			<div class="panel">
				<h2><?php esc_html_e( 'Google Ads / GA4 Preparation', 'gm-product-core' ); ?></h2>
				<ul style="margin:0 0 10px;padding-left:18px;font-size:13px;line-height:1.8;">
					<li><?php esc_html_e( 'Inquiries now capture GCLID / GBRAID / WBRAID, UTM source / medium / campaign / term / content, landing page and referrer.', 'gm-product-core' ); ?></li>
					<li><?php esc_html_e( 'A successful submission pushes a browser dataLayer event named gm_inquiry_submitted with inquiry_reference, form_id, product_type and click IDs.', 'gm-product-core' ); ?></li>
					<li><?php esc_html_e( 'Use Google Tag Manager or gtag with Consent Mode v2; map gm_inquiry_submitted to a Google Ads conversion action and a GA4 lead event.', 'gm-product-core' ); ?></li>
					<li><?php esc_html_e( 'Export Email Logs / Inquiries CSV to reconcile leads with Google Ads and CRM reporting.', 'gm-product-core' ); ?></li>
				</ul>
				<p class="muted"><?php esc_html_e( 'No Google script or cookie is loaded by this plugin. Google tags remain under your Consent Mode / CMP control.', 'gm-product-core' ); ?></p>
			</div>
		</form>
		<?php
		$this->close();
	}
}
