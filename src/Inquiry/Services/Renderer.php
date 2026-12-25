<?php
/**
 * 前台表单渲染器。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Services;

use GMProductCore\Inquiry\Settings;
use GMProductCore\Inquiry\Tracking\Tracker;

defined( 'ABSPATH' ) || exit;

/**
 * 统一渲染入口：GM_Inquiry_Forms::render_form / render_popup 的 PHP 实现。
 */
final class Renderer {

	/**
	 * 当前页已渲染过的弹窗表单 ID。
	 *
	 * @var int[]
	 */
	private static array $popups = array();

	/**
	 * 渲染内联表单。
	 *
	 * @param array<string,mixed> $form 表单。
	 * @param array<string,mixed> $args 参数。
	 */
	public static function form_html( array $form, array $args = array() ): string {
		$args = wp_parse_args(
			$args,
			array(
				'preselect_product' => 0,
				'preselect_type'    => '',
				'source_url'        => '',
				'source_title'      => '',
				'title'             => '',
				'intro'             => '',
			)
		);

		$form_id  = (int) $form['id'];
		$instance = 'i' . substr( md5( $form_id . '|' . $args['source_url'] . '|' . wp_rand() ), 0, 10 );
		$settings = (array) $form['settings'];
		$fields   = (array) $form['fields'];
		$types    = ProductCatalog::types();
		$products = ProductCatalog::all_products();

		$source_url   = self::normalize_url( (string) ( $args['source_url'] ?: self::current_url() ) );
		$source_title = mb_substr( (string) ( $args['source_title'] ?: wp_get_document_title() ), 0, 255 );
		$referrer     = self::normalize_url( (string) ( $_SERVER['HTTP_REFERER'] ?? '' ) );

		$visitor_id = self::cookie_id( Tracker::VISITOR_COOKIE );
		$session_id = self::cookie_id( Tracker::SESSION_COOKIE );

		$attribution = array(
			'gm_gclid'        => self::query_value( 'gclid' ),
			'gm_gbraid'       => self::query_value( 'gbraid' ),
			'gm_wbraid'       => self::query_value( 'wbraid' ),
			'gm_utm_source'   => self::query_value( 'utm_source' ),
			'gm_utm_medium'   => self::query_value( 'utm_medium' ),
			'gm_utm_campaign' => self::query_value( 'utm_campaign' ),
			'gm_utm_term'     => self::query_value( 'utm_term' ),
			'gm_utm_content'  => self::query_value( 'utm_content' ),
			'gm_landing_page' => $source_url,
		);

		$title = trim( (string) ( $args['title'] ?? '' ) );

		if ( '' === $title ) {
			$title = __( 'Request a Quote', 'gm-product-core' );
		}

		$intro = trim( (string) ( $args['intro'] ?? '' ) );

		if ( '' === $intro ) {
			$intro = __( 'Tell us what you need and our team will reply within one business day.', 'gm-product-core' );
		}

		$brand_name = (string) \GMProductCore\Support\Settings::get( 'frontend.brand_name', '' );

		if ( '' === $brand_name ) {
			$brand_name = (string) get_bloginfo( 'name' );
		}

		$brand_word = trim( (string) strtok( $brand_name, ' ' ) );
		$brand_mark = '' !== $brand_word ? strtoupper( $brand_word ) . ' INQUIRY' : 'INQUIRY';

		ob_start();
		?>
		<form class="gm-inq-form" method="post" enctype="multipart/form-data" data-gm-inquiry-form="<?php echo esc_attr( (string) $form_id ); ?>" data-gm-inquiry-instance="<?php echo esc_attr( $instance ); ?>" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
			<input type="hidden" name="action" value="gm_inquiry_submit">
			<input type="hidden" name="form_id" value="<?php echo esc_attr( (string) $form_id ); ?>">
			<input type="hidden" name="form_version" value="<?php echo esc_attr( (string) $form['form_version'] ); ?>">
			<input type="hidden" name="gm_nonce" value="<?php echo esc_attr( wp_create_nonce( 'gm_inquiry_submit_' . $form_id ) ); ?>">
			<input type="hidden" name="form_instance_id" value="<?php echo esc_attr( $instance ); ?>">
			<input type="hidden" name="display_page_url" value="<?php echo esc_url( $source_url ); ?>">
			<input type="hidden" name="display_page_title" value="<?php echo esc_attr( $source_title ); ?>">
			<input type="hidden" name="inquiry_page_url" value="<?php echo esc_url( $source_url ); ?>">
			<input type="hidden" name="inquiry_page_title" value="<?php echo esc_attr( $source_title ); ?>">
			<input type="hidden" name="referrer_url" value="<?php echo esc_url( $referrer ); ?>">
			<input type="hidden" name="visitor_id" value="<?php echo esc_attr( $visitor_id ); ?>" data-gm-inquiry-visitor>
			<input type="hidden" name="session_id" value="<?php echo esc_attr( $session_id ); ?>" data-gm-inquiry-session>
			<?php foreach ( $attribution as $name => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" data-gm-attribution="<?php echo esc_attr( str_replace( 'gm_', '', $name ) ); ?>">
			<?php endforeach; ?>

			<div class="gm-inq-form__hp" aria-hidden="true">
				<label for="<?php echo esc_attr( $instance . '-hp' ); ?>">Website</label>
				<input type="text" id="<?php echo esc_attr( $instance . '-hp' ); ?>" name="gm_hp" value="" tabindex="-1" autocomplete="off">
			</div>

			<div class="gm-inq-form__head">
				<div class="gm-inq-form__heading">
					<h2 class="gm-inq-form__title"><?php echo esc_html( $title ); ?></h2>
					<?php if ( '' !== $intro ) : ?>
						<p class="gm-inq-form__intro"><?php echo esc_html( $intro ); ?></p>
					<?php endif; ?>
				</div>
				<span class="gm-inq-form__mark"><?php echo esc_html( $brand_mark ); ?></span>
			</div>

			<div class="gm-inq-form__body">
				<div class="gm-inq-form__notice" role="status" aria-live="polite" hidden></div>

				<div class="gm-inq-form__fields">
					<?php
					foreach ( $fields as $field ) {
						echo self::field_html( (array) $field, (array) $args, $instance, $types, $products, $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>

				<?php if ( MathCaptcha::enabled() ) : ?>
					<?php $challenge = MathCaptcha::challenge( $form_id ); ?>
					<div class="gm-inq-field gm-inq-field--full gm-inq-captcha" data-gm-inquiry-captcha data-form-id="<?php echo esc_attr( (string) $form_id ); ?>">
						<label for="<?php echo esc_attr( $instance . '-captcha' ); ?>"><?php esc_html_e( 'Verification', 'gm-product-core' ); ?> <span class="gm-inq-req">*</span></label>
						<div class="gm-inq-captcha__row">
							<span class="gm-inq-captcha__question" data-gm-captcha-question><?php echo esc_html( $challenge['question'] ); ?></span>
							<input type="number" inputmode="numeric" id="<?php echo esc_attr( $instance . '-captcha' ); ?>" name="gm_captcha_answer" value="" required autocomplete="off">
							<button type="button" class="gm-inq-captcha__refresh" data-gm-captcha-refresh><?php esc_html_e( 'New question', 'gm-product-core' ); ?></button>
						</div>
						<input type="hidden" name="gm_captcha_token" value="<?php echo esc_attr( $challenge['token'] ); ?>" data-gm-captcha-token>
						<div class="gm-inq-help"><?php esc_html_e( 'Please solve this simple sum to prove you are human.', 'gm-product-core' ); ?></div>
					</div>
				<?php endif; ?>

				<?php if ( '' !== trim( (string) ( $settings['consent_text'] ?? '' ) ) ) : ?>
					<label class="gm-inq-check gm-inq-consent">
						<input type="checkbox" name="consent_agree" value="1" required>
						<span><?php echo esc_html( (string) $settings['consent_text'] ); ?></span>
					</label>
				<?php endif; ?>

				<?php
				$privacy = (string) ( $settings['privacy_url'] ?? Settings::get( 'submission.privacy_url', '' ) );

				if ( '' === $privacy ) {
					$privacy = (string) get_privacy_policy_url();
				}
				?>
				<div class="gm-inq-form__privacy">
					<?php if ( '' !== $privacy ) : ?>
						<a class="gm-inq-form__privacy-link" href="<?php echo esc_url( $privacy ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy Policy', 'gm-product-core' ); ?></a>
					<?php endif; ?>
					<span class="gm-inq-form__privacy-note">
						<span class="gm-inq-form__foot-icon" aria-hidden="true">&#10003;</span>
						<?php esc_html_e( 'Your information is only used to respond to this inquiry.', 'gm-product-core' ); ?>
					</span>
				</div>

				<div class="gm-inq-form__actions">
					<button type="submit" class="btn gm-inq-submit">
						<span class="gm-inq-submit__label"><?php echo esc_html( (string) ( $settings['submit_text'] ?? __( 'Submit Inquiry', 'gm-product-core' ) ) ); ?></span>
					</button>
				</div>
			</div>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * 单个字段。
	 *
	 * @param array<string,mixed> $field    字段定义。
	 * @param array<string,mixed> $args     参数。
	 * @param string              $instance 实例 ID。
	 * @param array<string,string> $types   产品类型。
	 * @param array<int,array<string,mixed>> $products 产品。
	 * @param array<string,mixed> $form     表单。
	 */
	private static function field_html( array $field, array $args, string $instance, array $types, array $products, array $form ): string {
		$key         = (string) $field['key'];
		$type        = (string) $field['type'];
		$label       = (string) $field['label'];
		$id          = 'gm-inq-' . $instance . '-' . $key;
		$name        = $key;
		$required    = ! empty( $field['required'] );
		$placeholder = (string) $field['placeholder'];
		$help        = (string) $field['help'];
		$width       = 'half' === (string) ( $field['width'] ?? 'full' ) ? 'half' : 'full';

		if ( 'hidden' === $type ) {
			return sprintf(
				'<input type="hidden" name="%s" value="%s">',
				esc_attr( $name ),
				esc_attr( (string) $field['default'] )
			);
		}

		if ( 'product_multi' === $type ) {
			$name  = $key . '[]';
			$width = 'full';
		}

		$attrs = array(
			'id'          => $id,
			'name'        => $name,
			'placeholder' => $placeholder,
			'required'    => $required,
		);

		$preselect_product = (int) ( $args['preselect_product'] ?? 0 );
		$preselect_type    = (string) ( $args['preselect_type'] ?? '' );

		ob_start();
		?>
		<div class="gm-inq-field gm-inq-field--<?php echo esc_attr( $width ); ?>" data-field-key="<?php echo esc_attr( $key ); ?>">
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?><?php echo $required ? ' <span class="gm-inq-req">*</span>' : ''; ?>
			</label>
			<?php
			switch ( $type ) {
				case 'email':
					?>
					<input type="email" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $field['default'] ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" <?php echo $required ? 'required' : ''; ?> autocomplete="email">
					<?php
					break;

				case 'number':
					?>
					<input type="number" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $field['default'] ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" <?php echo $required ? 'required' : ''; ?>>
					<?php
					break;

				case 'textarea':
					?>
					<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="5" placeholder="<?php echo esc_attr( $placeholder ); ?>" <?php echo $required ? 'required' : ''; ?>><?php echo esc_textarea( (string) $field['default'] ); ?></textarea>
					<?php
					break;

				case 'select':
					?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php echo $required ? 'required' : ''; ?>>
						<option value=""><?php esc_html_e( 'Please select', 'gm-product-core' ); ?></option>
						<?php foreach ( (array) $field['options'] as $option ) : ?>
							<option value="<?php echo esc_attr( (string) $option ); ?>" <?php selected( (string) $field['default'], (string) $option ); ?>><?php echo esc_html( (string) $option ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
					break;

				case 'radio':
					?>
					<div class="gm-inq-options">
						<?php foreach ( (array) $field['options'] as $option ) : ?>
							<label class="gm-inq-check">
								<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $option ); ?>" <?php checked( (string) $field['default'], (string) $option ); ?> <?php echo $required ? 'required' : ''; ?>>
								<span><?php echo esc_html( (string) $option ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<?php
					break;

				case 'checkbox':
					?>
					<div class="gm-inq-options">
						<?php foreach ( (array) $field['options'] as $option ) : ?>
							<label class="gm-inq-check">
								<input type="checkbox" name="<?php echo esc_attr( $key ); ?>[]" value="<?php echo esc_attr( (string) $option ); ?>">
								<span><?php echo esc_html( (string) $option ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<?php
					break;

				case 'country':
					?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php echo $required ? 'required' : ''; ?>>
						<option value=""><?php esc_html_e( 'Please select a country', 'gm-product-core' ); ?></option>
						<?php foreach ( Countries::all() as $country ) : ?>
							<option value="<?php echo esc_attr( $country ); ?>" <?php selected( (string) $field['default'], $country ); ?>><?php echo esc_html( $country ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
					break;

				case 'product_type':
					$selected_type = '' !== $preselect_type ? $preselect_type : (string) $field['default'];
					?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php echo $required ? 'required' : ''; ?> data-gm-inquiry-type>
						<option value=""><?php esc_html_e( 'Please select a Product Type', 'gm-product-core' ); ?></option>
						<?php foreach ( $types as $type_key => $type_label ) : ?>
							<option value="<?php echo esc_attr( (string) $type_key ); ?>" <?php selected( $selected_type, (string) $type_key ); ?>><?php echo esc_html( (string) $type_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
					break;

				case 'product_multi':
					?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" multiple size="7" <?php echo $required ? 'required' : ''; ?> data-gm-inquiry-products>
						<?php foreach ( $products as $product ) : ?>
							<option value="<?php echo esc_attr( (string) $product['id'] ); ?>" data-type="<?php echo esc_attr( (string) $product['type'] ); ?>" <?php selected( (int) $product['id'], $preselect_product ); ?>>
								<?php echo esc_html( (string) $product['name'] . ( $product['model'] ? ' — ' . $product['model'] : '' ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="gm-inq-help" data-gm-inquiry-product-help>
						<?php esc_html_e( 'Product options are queried from Product Management only. Selecting a Product Type filters this list.', 'gm-product-core' ); ?>
					</div>
					<?php
					break;

				case 'file':
					?>
					<input type="file" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php echo $required ? 'required' : ''; ?> accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx">
					<?php
					break;

				default:
					?>
					<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $field['default'] ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" <?php echo $required ? 'required' : ''; ?>>
					<?php
					break;
			}

			if ( '' !== $help ) :
				?>
				<div class="gm-inq-help"><?php echo esc_html( $help ); ?></div>
				<?php
			endif;
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * 弹窗 HTML。
	 *
	 * @param array<string,mixed> $form 表单。
	 * @param array<string,mixed> $args 参数。
	 */
	public static function popup_html( array $form, array $args = array() ): string {
		$form_id = (int) $form['id'];

		if ( isset( self::$popups[ $form_id ] ) ) {
			return '';
		}

		self::$popups[ $form_id ] = $form_id;

		ob_start();
		?>
		<div class="gm-inq-modal" data-gm-inquiry-modal="<?php echo esc_attr( (string) $form_id ); ?>" hidden>
			<div class="gm-inq-modal__backdrop" data-gm-inquiry-close></div>
			<div class="gm-inq-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="gm-inq-modal-title-<?php echo esc_attr( (string) $form_id ); ?>">
				<button type="button" class="gm-inq-modal__close" data-gm-inquiry-close aria-label="<?php esc_attr_e( 'Close', 'gm-product-core' ); ?>">&times;</button>
				<h2 class="gm-inq-modal__title" id="gm-inq-modal-title-<?php echo esc_attr( (string) $form_id ); ?>"><?php echo esc_html( (string) ( $args['title'] ?? '' ) ?: (string) $form['name'] ); ?></h2>
				<?php echo self::form_html( $form, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * 页面底部区块：标题 + 表单（+ 弹窗）。
	 *
	 * @param int                 $form_id 表单 ID（0 = 按当前页面关联解析）。
	 * @param array<string,mixed> $args    参数：title / intro / context / preselect_product / preselect_type / trigger。
	 */
	public static function section( int $form_id, array $args = array() ): string {
		$args = wp_parse_args(
			$args,
			array(
				'title'             => __( 'Request a Quote', 'gm-product-core' ),
				'intro'             => '',
				'context'           => 'inline',
				'preselect_product' => 0,
				'preselect_type'    => '',
				'trigger'           => '',
				'source_url'        => '',
				'source_title'      => '',
			)
		);

		if ( $form_id <= 0 ) {
			$form_id = AssociationService::resolve_current_effective();
		} else {
			$form_id = AssociationService::effective( $form_id );
		}

		$form = ( new FormService() )->find_published( $form_id );

		if ( ! is_array( $form ) ) {
			return '';
		}

		$mode = (string) $form['display_mode'];

		if ( 'popup' === $mode ) {
			return self::popup_html( $form, $args );
		}

		ob_start();
		?>
		<section class="gm-inq-section" id="inquiry">
			<div class="container">
				<?php echo self::redirect_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 内部已转义 ?>
				<?php echo self::form_html( $form, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</section>
		<?php
		echo self::popup_html( $form, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		return (string) ob_get_clean();
	}

	/**
	 * 只输出当前表单的弹窗容器（不输出任何可见区块）。
	 *
	 * 用于既有 CTA 按钮：按钮负责唤起，页面底部只保留隐藏弹窗。
	 *
	 * @param int                 $form_id 表单 ID；0 = 按当前页面解析。
	 * @param array<string,mixed> $args    参数：title。
	 */
	public static function modal( int $form_id = 0, array $args = array() ): string {
		$args = wp_parse_args(
			$args,
			array(
				'title'             => __( 'Request a Quote', 'gm-product-core' ),
				'preselect_product' => 0,
				'preselect_type'    => '',
				'source_url'        => '',
				'source_title'      => '',
			)
		);

		if ( $form_id <= 0 ) {
			$form_id = AssociationService::resolve_current_effective();
		} else {
			$form_id = AssociationService::effective( $form_id );
		}

		$form = ( new FormService() )->find_published( $form_id );

		if ( ! is_array( $form ) ) {
			return '';
		}

		return self::popup_html( $form, $args );
	}

	/**
	 * 无 JS 提交回退后的提示（?gm_inquiry=success|error）。
	 */
	private static function redirect_notice(): string {
		$state = isset( $_GET['gm_inquiry'] ) ? sanitize_key( wp_unslash( (string) $_GET['gm_inquiry'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'success' === $state ) {
			$reference = isset( $_GET['ref'] ) ? sanitize_text_field( rawurldecode( wp_unslash( (string) $_GET['ref'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			return '<div class="gm-inq-form__notice is-visible is-success">'
				. esc_html__( 'Thank you — your inquiry has been received.', 'gm-product-core' )
				. ( '' !== $reference ? ' ' . esc_html__( 'Reference:', 'gm-product-core' ) . ' <strong>' . esc_html( $reference ) . '</strong>' : '' )
				. '</div>';
		}

		if ( 'error' === $state ) {
			return '<div class="gm-inq-form__notice is-visible is-error">'
				. esc_html__( 'The inquiry could not be submitted. Please check the required fields and try again.', 'gm-product-core' )
				. '</div>';
		}

		return '';
	}

	/**
	 * 弹窗触发器属性（供既有 CTA 按钮复用）。
	 *
	 * CTA 按钮始终以弹窗方式打开表单，因此不再受表单 display_mode 限制；
	 * display_mode 只影响短代码/显式内联调用。
	 *
	 * @param int $form_id 表单 ID；0 表示自动解析。
	 */
	public static function trigger_attr( int $form_id = 0 ): string {
		if ( $form_id <= 0 ) {
			$form_id = AssociationService::resolve_current_effective();
		}

		$form = ( new FormService() )->find_published( $form_id );

		if ( ! is_array( $form ) ) {
			return '';
		}

		return ' data-gm-inquiry-open="' . esc_attr( (string) $form_id ) . '"';
	}

	/**
	 * CTA 按钮的 href：保持原有链接作为无 JS 回退，由弹窗脚本接管点击。
	 *
	 * @param string $fallback 原有链接。
	 */
	public static function cta_href( string $fallback ): string {
		return $fallback;
	}

	/**
	 * 媒体查询：当前页是否应输出弹窗容器。
	 */
	public static function has_popup(): bool {
		return (bool) self::$popups;
	}

	/**
	 * 读取合法 Cookie ID（32 位十六进制）。
	 *
	 * @param string $name Cookie 名。
	 */
	private static function cookie_id( string $name ): string {
		$value = isset( $_COOKIE[ $name ] ) ? sanitize_text_field( wp_unslash( (string) $_COOKIE[ $name ] ) ) : '';

		return preg_match( '/^[a-f0-9]{32}$/', $value ) ? $value : '';
	}

	/**
	 * 读取当前 URL query 中的归因参数。
	 *
	 * @param string $key 参数名。
	 */
	private static function query_value( string $key ): string {
		$value = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return mb_substr( $value, 0, 255 );
	}

	/**
	 * 当前请求 URL（含 query）；敏感参数由 normalize_url() 去掉。
	 */
	public static function current_url(): string {
		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_HOST'] ) ) : '';
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '/';

		if ( '' === $host ) {
			return home_url( '/' );
		}

		return ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri;
	}

	/**
	 * URL 规范化：去掉敏感参数、限长，避免把 token / 邮箱等写进询盘。
	 *
	 * @param string $url 原始 URL。
	 */
	private static function normalize_url( string $url ): string {
		$url = trim( $url );

		if ( '' === $url ) {
			return '';
		}

		$url = remove_query_arg(
			array( 'token', 'key', 'password', 'pass', 'pwd', 'auth', 'nonce', '_wpnonce', 'email', 'signature', 'expires', 'secret', 'session' ),
			$url
		);

		$url = preg_replace( '/#[^\s]*$/', '', (string) $url );
		$url = esc_url_raw( (string) $url );

		return mb_substr( (string) $url, 0, 500 );
	}
}
