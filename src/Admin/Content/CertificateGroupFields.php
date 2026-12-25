<?php
/**
 * 证书分组：后台排序字段。
 *
 * 证书分组是独立于产品类型的归类维度（证书可能只关联某个类型下的单个产品），
 * 分组本身需要一个排序字段，前台 `/certificate/` 的楼层顺序按它从低到高。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Content;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * 在证书分组的「新建 / 编辑」表单里加一个排序字段。
 */
final class CertificateGroupFields implements ModuleInterface {

	/**
	 * 目标 taxonomy。
	 */
	public const TAXONOMY = 'gm_certificate_group';

	/**
	 * 排序字段的 term meta key。
	 */
	public const META_KEY = '_gm_certificate_group_sort_order';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( self::TAXONOMY . '_add_form_fields', array( $this, 'render_add_field' ) );
		add_action( self::TAXONOMY . '_edit_form_fields', array( $this, 'render_edit_field' ) );
		add_action( 'created_' . self::TAXONOMY, array( $this, 'save' ) );
		add_action( 'edited_' . self::TAXONOMY, array( $this, 'save' ) );

		// 列表页显示排序值，方便核对顺序。
		add_filter( 'manage_edit-' . self::TAXONOMY . '_columns', array( $this, 'add_column' ) );
		add_filter( 'manage_' . self::TAXONOMY . '_custom_column', array( $this, 'render_column' ), 10, 3 );
	}

	/**
	 * 新建分组表单。
	 */
	public function render_add_field(): void {
		?>
		<div class="form-field">
			<label for="gm-certificate-group-sort"><?php esc_html_e( 'Sort order', 'gm-product-core' ); ?></label>
			<input type="number" step="1" name="gm_certificate_group_sort_order" id="gm-certificate-group-sort" value="0" />
			<p><?php esc_html_e( 'Lower numbers are shown first on the certificate page. Leave room between values (10, 20, 30).', 'gm-product-core' ); ?></p>
		</div>
		<?php
	}

	/**
	 * 编辑分组表单。
	 *
	 * @param \WP_Term $term 当前分组。
	 */
	public function render_edit_field( $term ): void {
		if ( ! $term instanceof \WP_Term ) {
			return;
		}

		$value = (int) get_term_meta( (int) $term->term_id, self::META_KEY, true );
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="gm-certificate-group-sort"><?php esc_html_e( 'Sort order', 'gm-product-core' ); ?></label>
			</th>
			<td>
				<input type="number" step="1" name="gm_certificate_group_sort_order" id="gm-certificate-group-sort" value="<?php echo esc_attr( (string) $value ); ?>" />
				<p class="description"><?php esc_html_e( 'Lower numbers are shown first on the certificate page.', 'gm-product-core' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * 保存排序字段。
	 *
	 * @param int $term_id 分组 ID。
	 */
	public function save( int $term_id ): void {
		if ( ! isset( $_POST['gm_certificate_group_sort_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- 由 taxonomy 表单自身的 nonce 保护。
			return;
		}

		if ( ! current_user_can( 'manage_gm_settings' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$raw = sanitize_text_field( wp_unslash( (string) $_POST['gm_certificate_group_sort_order'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		update_term_meta( $term_id, self::META_KEY, Sanitizer::int( $raw ) );
	}

	/**
	 * 列表加一列。
	 *
	 * @param array<string,string> $columns 列。
	 * @return array<string,string>
	 */
	public function add_column( $columns ) {
		$out = array();

		foreach ( (array) $columns as $key => $label ) {
			$out[ $key ] = $label;

			if ( 'name' === $key ) {
				$out['gm_cert_group_sort'] = __( 'Sort order', 'gm-product-core' );
			}
		}

		return $out;
	}

	/**
	 * 输出列表列的值。
	 *
	 * @param string $content 单元格内容。
	 * @param string $column  列名。
	 * @param int    $term_id 分组 ID。
	 * @return string
	 */
	public function render_column( $content, $column, $term_id ) {
		if ( 'gm_cert_group_sort' === $column ) {
			return esc_html( (string) (int) get_term_meta( (int) $term_id, self::META_KEY, true ) );
		}

		return $content;
	}
}
