<?php
/**
 * 内容编辑页的「询盘表单」关联。
 *
 * 以 add_meta_box 扩展方式挂在既有编辑页上：
 * - 不改变产品 / 证书 / 应用 / 服务 / FAQ 的保存逻辑；
 * - 空值 = 继承标准表单，因此存量内容无需迁移。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\MetaBoxes;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Inquiry\Services\AssociationService;

defined( 'ABSPATH' ) || exit;

/**
 * Meta Box 注册与保存。
 */
final class FormAssociationMetaBox implements ModuleInterface {

	/**
	 * Nonce action。
	 */
	private const NONCE_ACTION = 'gm_inquiry_form_assoc';

	/**
	 * Nonce 字段。
	 */
	private const NONCE_NAME = 'gm_inquiry_form_assoc_nonce';

	/**
	 * 支持的内容类型。
	 *
	 * @return string[]
	 */
	private function post_types(): array {
		return array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' );
	}

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_post' ), 10, 2 );
	}

	/**
	 * 添加 Meta Box。
	 */
	public function add_meta_box(): void {
		foreach ( $this->post_types() as $post_type ) {
			add_meta_box(
				'gm-inquiry-form-assoc',
				__( 'Inquiry Form', 'gm-product-core' ),
				array( $this, 'render' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * 渲染。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render( \WP_Post $post ): void {
		$current = AssociationService::get_for_post( (int) $post->ID );
		$forms   = AssociationService::form_options();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<p>
			<label for="gm-inquiry-form-id" class="screen-reader-text"><?php esc_html_e( 'Inquiry Form', 'gm-product-core' ); ?></label>
			<select name="gm_inquiry_form_id" id="gm-inquiry-form-id" style="width:100%">
				<option value="0"><?php esc_html_e( 'Standard inquiry form (auto)', 'gm-product-core' ); ?></option>
				<?php foreach ( $forms as $form_id => $label ) : ?>
					<option value="<?php echo esc_attr( (string) $form_id ); ?>" <?php selected( $current, (int) $form_id ); ?>>
						<?php echo esc_html( (string) $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="description">
			<?php esc_html_e( 'Form used by the inquiry / Contact Us block on this page. Leave as default to use the standard inquiry form.', 'gm-product-core' ); ?>
		</p>
		<p class="description">
			<?php
			printf(
				/* translators: %s: 短代码 */
				esc_html__( 'Shortcode: %s', 'gm-product-core' ),
				'<code>[gm_inquiry_form id="' . esc_html( (string) ( $current > 0 ? $current : 0 ) ) . '"]</code>'
			);
			?>
		</p>
		<?php
	}

	/**
	 * 保存。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章。
	 */
	public function save_post( int $post_id, \WP_Post $post ): void {
		if ( ! in_array( $post->post_type, $this->post_types(), true ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$form_id = isset( $_POST['gm_inquiry_form_id'] ) ? absint( wp_unslash( (string) $_POST['gm_inquiry_form_id'] ) ) : 0;

		AssociationService::set_for_post( $post_id, $form_id );
	}
}
