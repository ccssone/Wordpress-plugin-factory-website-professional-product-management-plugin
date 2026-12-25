<?php
/**
 * 前台常规设置：品牌名、Contact us 链接。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Settings;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Security\CapabilityManager;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 「Product Management → 前台设置」。
 */
final class GeneralSettingsPage implements ModuleInterface {

	/**
	 * 页面 slug。
	 */
	public const SLUG = 'gm-core-general';

	/**
	 * Nonce。
	 */
	public const NONCE_ACTION = 'gm_general_settings';

	/**
	 * Nonce 字段。
	 */
	public const NONCE_NAME = 'gm_general_nonce';

	/**
	 * 注册。
	 */
	public function register(): void {
		add_action( 'gm_core_admin_menu', array( $this, 'add_submenu' ), 10, 2 );
	}

	/**
	 * 子菜单。
	 *
	 * @param string $parent_slug 父级 slug。
	 * @param string $capability  能力。
	 */
	public function add_submenu( string $parent_slug, string $capability ): void {
		add_submenu_page(
			$parent_slug,
			__( 'Frontend Settings', 'gm-product-core' ),
			__( 'Frontend Settings', 'gm-product-core' ),
			'manage_gm_settings',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		if ( ! CapabilityManager::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gm-product-core' ) );
		}

		$notice = null;

		if ( isset( $_POST[ self::NONCE_NAME ] ) ) {
			$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

			if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
				$notice = array( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			} else {
				$raw = isset( $_POST['gm'] ) && is_array( $_POST['gm'] ) ? wp_unslash( $_POST['gm'] ) : array();

				Settings::set( 'frontend.brand_name', sanitize_text_field( (string) ( $raw['brand_name'] ?? '' ) ) );
				Settings::set( 'frontend.contact_url', esc_url_raw( (string) ( $raw['contact_url'] ?? '' ) ) );
				Settings::set( 'frontend.mobile_sticky_actions', ! empty( $raw['mobile_sticky_actions'] ) ? '1' : '0' );
				Settings::set( 'credit.enabled', ! empty( $raw['credit_enabled'] ) ? '1' : '0' );

				$notice = array( 'success', __( 'Settings saved.', 'gm-product-core' ) );
			}
		}

		$brand   = (string) Settings::get( 'frontend.brand_name', '' );
		$contact = (string) Settings::get( 'frontend.contact_url', '' );
		$sticky  = '0' !== (string) Settings::get( 'frontend.mobile_sticky_actions', '1' );
		$credit  = '0' !== (string) Settings::get( 'credit.enabled', '1' );

		echo '<div class="wrap gm-wrap"><h1>' . esc_html__( 'Frontend Settings', 'gm-product-core' ) . '</h1>';

		if ( is_array( $notice ) ) {
			printf(
				'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
				'error' === $notice[0] ? 'notice-error' : 'notice-success',
				esc_html( (string) $notice[1] )
			);
		}
		?>
		<form method="post">
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

			<section class="gm-panel">
				<header class="gm-panel__head"><strong><?php esc_html_e( 'Brand', 'gm-product-core' ); ?></strong></header>
				<div class="gm-panel__body">
					<div class="gm-field">
						<label class="gm-field__label" for="gm-brand"><?php esc_html_e( 'Brand name', 'gm-product-core' ); ?></label>
						<input type="text" id="gm-brand" class="gm-input" name="gm[brand_name]" value="<?php echo esc_attr( $brand ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
						<div class="gm-field__help">
							<?php esc_html_e( 'Fallback prefix for product section titles when a product has no Product Key: brand + product type + model, e.g. “Your Brand Alkaline Battery AA-LR6 Technical Specifications”. Leave empty to use the site title.', 'gm-product-core' ); ?>
						</div>
					</div>
				</div>
			</section>

			<section class="gm-panel">
				<header class="gm-panel__head"><strong><?php esc_html_e( 'Contact link', 'gm-product-core' ); ?></strong></header>
				<div class="gm-panel__body">
					<div class="gm-field">
						<label class="gm-field__label" for="gm-contact"><?php esc_html_e( 'Contact us button URL', 'gm-product-core' ); ?></label>
						<input type="text" id="gm-contact" class="gm-input" name="gm[contact_url]" value="<?php echo esc_attr( $contact ); ?>" placeholder="https://example.com/contact-us/" />
						<div class="gm-field__help">
							<?php esc_html_e( 'Used by the Contact Us button in the bottom CTA band on every GM page and as the no-JS fallback of every inquiry trigger. Accepts a full URL or a site-relative path. Leave empty to link to /contact-us/.', 'gm-product-core' ); ?>
						</div>
					</div>
				</div>
			</section>

			<section class="gm-panel">
				<header class="gm-panel__head"><strong><?php esc_html_e( 'Product page', 'gm-product-core' ); ?></strong></header>
				<div class="gm-panel__body">
					<label class="gm-switch-row">
						<span>
							<b><?php esc_html_e( 'Sticky buttons on mobile', 'gm-product-core' ); ?></b>
							<span class="gm-field__help"><?php esc_html_e( 'Show “Request Discounts” and “Download Datasheet” side by side, fixed at the bottom of the screen on phones.', 'gm-product-core' ); ?></span>
						</span>
						<input type="hidden" name="gm[mobile_sticky_actions]" value="0" />
						<input type="checkbox" name="gm[mobile_sticky_actions]" value="1" <?php checked( $sticky ); ?> />
					</label>
				</div>
			</section>

			<section class="gm-panel">
				<header class="gm-panel__head"><strong><?php esc_html_e( 'Credit', 'gm-product-core' ); ?></strong></header>
				<div class="gm-panel__body">
					<label class="gm-switch-row">
						<span>
							<b><?php esc_html_e( 'Show "Powered by GMCELL" in the admin footer', 'gm-product-core' ); ?></b>
							<span class="gm-field__help"><?php esc_html_e( 'Optional. The credit link appears only on this plugin\'s admin screens and can be turned off at any time. It is never shown on the front end.', 'gm-product-core' ); ?></span>
						</span>
						<input type="hidden" name="gm[credit_enabled]" value="0" />
						<input type="checkbox" name="gm[credit_enabled]" value="1" <?php checked( $credit ); ?> />
					</label>
				</div>
			</section>

			<p class="gm-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'gm-product-core' ); ?></button>
			</p>
		</form>
		<?php

		echo '</div>';
	}
}
