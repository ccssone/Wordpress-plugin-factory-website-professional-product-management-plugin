<?php
/**
 * URL 设置页。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Settings;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Security\CapabilityManager;
use GMProductCore\Services\URLService;
use GMProductCore\Support\Logger;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 「Product Management → URL 设置」。
 *
 * 允许管理员改每个内容类型的 URL Base，并在保存前做冲突检测：
 * 撞上保留路径、撞上现有页面、或两个 插件内容用了同一个 base —— **直接拒绝保存**，
 * 而不是先存下去再说。因为 URL 一改，站内链接与外部索引全部跟着变。
 */
final class UrlSettingsPage implements ModuleInterface {

	/**
	 * 页面 slug。
	 */
	public const SLUG = 'gm-core-url-settings';

	/**
	 * Nonce 动作。
	 */
	public const NONCE_ACTION = 'gm_core_url_settings';

	/**
	 * Nonce 字段。
	 */
	public const NONCE_NAME = 'gm_core_url_nonce';

	/**
	 * 字段前缀。
	 */
	public const FORM_KEY = 'gm_url';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'gm_core_admin_menu', array( $this, 'add_submenu' ), 10, 2 );
	}

	/**
	 * 添加子菜单。
	 *
	 * @param string $parent_slug 父级 slug。
	 * @param string $capability  能力。
	 */
	public function add_submenu( string $parent_slug, string $capability ): void {
		add_submenu_page(
			$parent_slug,
			__( 'URL Settings', 'gm-product-core' ),
			__( 'URL Settings', 'gm-product-core' ),
			$capability,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * 渲染页面。
	 */
	public function render(): void {
		if ( ! CapabilityManager::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gm-product-core' ) );
		}

		$notice  = '';
		$is_error = false;

		if ( isset( $_POST[ self::NONCE_NAME ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- 下面立即校验
			$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

			if ( wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
				$submitted = isset( $_POST[ self::FORM_KEY ] ) && is_array( $_POST[ self::FORM_KEY ] )
					? wp_unslash( $_POST[ self::FORM_KEY ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 逐项清洗
					: array();

				$result = $this->save_bases( $submitted );

				if ( is_wp_error( $result ) ) {
					$notice   = $result->get_error_message();
					$is_error = true;
				} else {
					$notice = __( 'URL settings saved. Rewrite rules will be refreshed automatically.', 'gm-product-core' );
				}
			}
		}

		$bases     = URLService::all_bases();
		$conflicts = URLService::conflicts();
		$labels    = array(
			'product_base'       => __( 'Products', 'gm-product-core' ),
			'product_group_base' => __( 'Product Groups', 'gm-product-core' ),
			'certificate_base'   => __( 'Certificates', 'gm-product-core' ),
			'application_base'   => __( 'Applications', 'gm-product-core' ),
			'service_base'       => __( 'Services', 'gm-product-core' ),
			'faq_base'           => __( 'FAQ', 'gm-product-core' ),
		);
		?>
		<div class="wrap gm-wrap">
			<h1><?php esc_html_e( 'URL Settings', 'gm-product-core' ); ?></h1>

			<?php if ( '' !== $notice ) : ?>
				<div class="notice <?php echo $is_error ? 'notice-error' : 'notice-success'; ?> is-dismissible">
					<p><?php echo esc_html( $notice ); ?></p>
				</div>
			<?php endif; ?>

			<p class="gm-muted">
				<?php esc_html_e( 'Each content type gets its own URL base. These never change the WordPress permalink setting and never touch WooCommerce paths.', 'gm-product-core' ); ?>
			</p>

			<form method="post">
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

				<section class="gm-panel">
					<header class="gm-panel__head">
						<strong><?php esc_html_e( 'URL bases', 'gm-product-core' ); ?></strong>
						<span class="gm-muted"><?php esc_html_e( 'lowercase letters, numbers, hyphens', 'gm-product-core' ); ?></span>
					</header>
					<div class="gm-panel__body">
						<table class="gm-table">
							<tbody>
								<?php foreach ( $labels as $key => $label ) : ?>
									<tr>
										<th><?php echo esc_html( $label ); ?></th>
										<td>
											<input
												type="text"
												class="gm-input"
												name="<?php echo esc_attr( self::FORM_KEY ); ?>[<?php echo esc_attr( $key ); ?>]"
												value="<?php echo esc_attr( (string) ( $bases[ $key ] ?? '' ) ); ?>"
											/>
											<div class="gm-field__help">
												<code><?php echo esc_html( home_url( '/' . ( $bases[ $key ] ?? '' ) . '/' ) ); ?></code>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</section>

				<section class="gm-panel">
					<header class="gm-panel__head">
						<strong><?php esc_html_e( 'Conflict check', 'gm-product-core' ); ?></strong>
					</header>
					<div class="gm-panel__body">
						<?php if ( ! $conflicts ) : ?>
							<p><span class="gm-badge gm-badge--ok"><?php esc_html_e( 'No conflicts detected', 'gm-product-core' ); ?></span></p>
						<?php else : ?>
							<table class="gm-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Base', 'gm-product-core' ); ?></th>
										<th><?php esc_html_e( 'Problem', 'gm-product-core' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $conflicts as $conflict ) : ?>
										<tr>
											<td><code><?php echo esc_html( (string) $conflict['base'] ); ?></code></td>
											<td><span class="gm-badge gm-badge--warn"><?php echo esc_html( (string) $conflict['detail'] ); ?></span></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>
				</section>

				<p class="gm-actions">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save URL settings', 'gm-product-core' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * 保存 URL Base（含冲突拦截）。
	 *
	 * @param array<string,mixed> $input 提交值。
	 * @return true|\WP_Error
	 */
	public function save_bases( array $input ) {
		$current  = URLService::all_bases();
		$candidate = array();

		foreach ( $current as $key => $base ) {
			$raw = isset( $input[ $key ] ) ? (string) $input[ $key ] : $base;

			$candidate[ $key ] = URLService::sanitize_base( $raw, $base );
		}

		$conflicts = URLService::conflicts( $candidate );

		if ( $conflicts ) {
			$messages = array_map(
				static fn( $conflict ) => $conflict['detail'],
				$conflicts
			);

			Logger::warning( 'URL 设置保存被拒绝：存在冲突', array( 'candidate' => $candidate ) );

			return new \WP_Error(
				'url_conflict',
				sprintf(
					/* translators: %s: 冲突说明 */
					__( 'Cannot save: %s', 'gm-product-core' ),
					implode( ' / ', $messages )
				),
				$conflicts
			);
		}

		$changed = false;

		foreach ( $candidate as $key => $base ) {
			if ( $base !== ( $current[ $key ] ?? '' ) ) {
				Settings::set( 'url.' . $key, $base );
				$changed = true;
			}
		}

		if ( $changed ) {
			URLService::mark_flush_needed();
		}

		/**
		 * URL 设置已保存。
		 *
		 * @param array $candidate 新的 base 集合。
		 */
		do_action( 'gm_core_url_settings_saved', $candidate );

		return true;
	}
}
