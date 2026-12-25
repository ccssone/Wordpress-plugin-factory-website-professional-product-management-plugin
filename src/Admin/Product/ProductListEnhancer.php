<?php
/**
 * 产品列表增强：按分组/类型筛选 + 单行复制为草稿。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Product;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Fields\ProductTypeRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * 只挂后台产品列表（edit.php?post_type=gm_product）的展示与行操作，
 * 不改动列表原有列、排序或其它内容类型。
 */
final class ProductListEnhancer implements ModuleInterface {

	/**
	 * 复制动作名。
	 */
	public const DUPLICATE_ACTION = 'gm_duplicate_product';

	/**
	 * 分组筛选参数。
	 */
	public const GROUP_PARAM = 'gm_filter_group';

	/**
	 * 类型筛选参数。
	 */
	public const TYPE_PARAM = 'gm_filter_type';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'restrict_manage_posts', array( $this, 'render_filters' ) );
		add_action( 'pre_get_posts', array( $this, 'apply_filters' ) );
		add_filter( 'post_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_action( 'admin_action_' . self::DUPLICATE_ACTION, array( $this, 'handle_duplicate' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * 列表顶部筛选下拉。
	 *
	 * @param string $post_type 当前列表的 post type。
	 */
	public function render_filters( $post_type ): void {
		if ( 'gm_product' !== $post_type ) {
			return;
		}

		$selected_group = isset( $_GET[ self::GROUP_PARAM ] ) ? absint( wp_unslash( $_GET[ self::GROUP_PARAM ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$selected_type  = isset( $_GET[ self::TYPE_PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::TYPE_PARAM ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<label class="screen-reader-text" for="gm-filter-group"><?php esc_html_e( 'Product Group', 'gm-product-core' ); ?></label>
		<?php
		wp_dropdown_categories(
			array(
				'taxonomy'          => 'gm_product_group',
				'name'              => self::GROUP_PARAM,
				'id'                => 'gm-filter-group',
				'show_option_all'   => __( 'All Product Groups', 'gm-product-core' ),
				'hide_empty'        => false,
				'hierarchical'      => true,
				'value_field'       => 'term_id',
				'selected'          => $selected_group,
				'orderby'           => 'name',
				'class'             => '',
			)
		);
		?>
		<label class="screen-reader-text" for="gm-filter-type"><?php esc_html_e( 'Product Type', 'gm-product-core' ); ?></label>
		<select name="<?php echo esc_attr( self::TYPE_PARAM ); ?>" id="gm-filter-type">
			<option value=""><?php esc_html_e( 'All Product Types', 'gm-product-core' ); ?></option>
			<?php foreach ( ProductTypeRegistry::all() as $key => $type ) : ?>
				<option value="<?php echo esc_attr( (string) $key ); ?>" <?php selected( $selected_type, (string) $key ); ?>>
					<?php echo esc_html( (string) ( $type['label'] ?? $key ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * 把筛选参数转成主查询条件。
	 *
	 * @param \WP_Query $query 查询对象。
	 */
	public function apply_filters( $query ): void {
		if ( ! is_admin() || ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return;
		}

		if ( 'gm_product' !== $query->get( 'post_type' ) ) {
			return;
		}

		$group = isset( $_GET[ self::GROUP_PARAM ] ) ? absint( wp_unslash( $_GET[ self::GROUP_PARAM ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$type  = isset( $_GET[ self::TYPE_PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::TYPE_PARAM ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $group > 0 ) {
			$tax_query   = (array) $query->get( 'tax_query' );
			$tax_query[] = array(
				'taxonomy'         => 'gm_product_group',
				'field'            => 'term_id',
				'terms'            => array( $group ),
				'include_children' => true,
			);
			$query->set( 'tax_query', $tax_query );
		}

		if ( '' !== $type ) {
			$meta_query   = (array) $query->get( 'meta_query' );
			$meta_query[] = array(
				'key'     => '_gm_product_type',
				'value'   => $type,
				'compare' => '=',
			);
			$query->set( 'meta_query', $meta_query );
		}
	}

	/**
	 * 行操作：复制。
	 *
	 * @param array<string,string> $actions 现有操作。
	 * @param \WP_Post             $post    当前行。
	 * @return array<string,string>
	 */
	public function add_row_action( $actions, $post ): array {
		$actions = is_array( $actions ) ? $actions : array();

		if ( ! $post instanceof \WP_Post || 'gm_product' !== $post->post_type ) {
			return $actions;
		}

		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			admin_url( 'admin.php?action=' . self::DUPLICATE_ACTION . '&post=' . $post->ID ),
			self::DUPLICATE_ACTION . '_' . $post->ID
		);

		$actions['gm_duplicate'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $url ),
			esc_html__( 'Duplicate', 'gm-product-core' )
		);

		return $actions;
	}

	/**
	 * 处理复制为草稿。
	 */
	public function handle_duplicate(): void {
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;

		check_admin_referer( self::DUPLICATE_ACTION . '_' . $post_id );

		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || 'gm_product' !== $post->post_type ) {
			wp_die( esc_html__( 'The product to duplicate could not be found.', 'gm-product-core' ) );
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission to duplicate this product.', 'gm-product-core' ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'    => 'gm_product',
				'post_status'  => 'draft',
				'post_title'   => sprintf( '%s %s', $post->post_title, __( '(Copy)', 'gm-product-core' ) ),
				'post_content' => $post->post_content,
				'post_excerpt' => $post->post_excerpt,
				'post_author'  => get_current_user_id(),
				'post_parent'  => $post->post_parent,
				'menu_order'   => $post->menu_order,
			),
			true
		);

		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		// 复制全部 GM 自有 Meta（含 Product Type、Product Key、动态参数、SEO 等）。
		$meta = get_post_meta( $post_id );

		if ( is_array( $meta ) ) {
			foreach ( $meta as $key => $values ) {
				if ( 0 !== strpos( (string) $key, '_gm_' ) || ! is_array( $values ) ) {
					continue;
				}

				foreach ( $values as $value ) {
					add_post_meta( (int) $new_id, (string) $key, $value );
				}
			}
		}

		$thumbnail = (int) get_post_thumbnail_id( $post_id );

		if ( $thumbnail > 0 ) {
			set_post_thumbnail( (int) $new_id, $thumbnail );
		}

		$taxonomies = get_object_taxonomies( 'gm_product' );

		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );

			if ( ! is_wp_error( $terms ) ) {
				wp_set_object_terms( (int) $new_id, array_map( 'intval', $terms ), $taxonomy );
			}
		}

		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $new_id . '&action=edit&gm_duplicated=1' ) );
		exit;
	}

	/**
	 * 复制成功提示。
	 */
	public function render_notice(): void {
		if ( empty( $_GET['gm_duplicated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html__( 'Product duplicated as a draft. Review it before publishing.', 'gm-product-core' )
		);
	}
}
