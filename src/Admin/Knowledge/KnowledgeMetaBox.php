<?php
/**
 * 「知识科普关联」Metabox：在 WordPress 自带文章编辑页，勾选本文要关联的
 * 产品类型 / 产品分组，供类型页、分类页底部的知识科普区块自动展示。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Knowledge;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * 文章 meta 框。
 *
 * 关联数据存两个 post meta：
 * - `_gm_knowledge_type_targets`：类型 key 字符串数组；
 * - `_gm_knowledge_group_targets`：产品分组 term_id 字符串数组。
 * 两个都存成字符串数组，前台用 LIKE `"值"` 精确匹配，避免 id 12 命中 123。
 */
final class KnowledgeMetaBox implements ModuleInterface {

	/**
	 * 类型关联 meta key。
	 */
	public const TYPE_META = '_gm_knowledge_type_targets';

	/**
	 * 分组关联 meta key。
	 */
	public const GROUP_META = '_gm_knowledge_group_targets';

	/**
	 * 排序权重 meta key（越大越靠前）。
	 */
	public const WEIGHT_META = '_gm_knowledge_weight';

	/**
	 * Nonce 字段名。
	 */
	public const NONCE = 'gm_knowledge_links_nonce';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'add_meta_boxes_post', array( $this, 'add_box' ) );
		add_action( 'save_post_post', array( $this, 'save' ), 20, 2 );
	}

	/**
	 * 注册 metabox（普通文章 post，侧栏）。
	 */
	public function add_box(): void {
		add_meta_box(
			'gm_knowledge_links',
			__( '知识科普关联（GM）', 'gm-product-core' ),
			array( $this, 'render' ),
			'post',
			'side',
			'default'
		);
	}

	/**
	 * 渲染 metabox。
	 *
	 * @param \WP_Post $post 当前文章。
	 */
	public function render( \WP_Post $post ): void {
		$types          = ProductTypeRegistry::sort( ProductTypeRegistry::all() );
		$selected_types = array_map( 'strval', (array) get_post_meta( (int) $post->ID, self::TYPE_META, true ) );
		$selected_groups = array_map( 'intval', (array) get_post_meta( (int) $post->ID, self::GROUP_META, true ) );
		$groups         = get_terms(
			array(
				'taxonomy'   => 'gm_product_group',
				'hide_empty' => false,
			)
		);

		wp_nonce_field( 'gm_knowledge_links', self::NONCE );
		?>
		<p class="description"><?php esc_html_e( '勾选本文关联的产品类型 / 产品分组。被关联的文章会自动出现在对应「类型页」「分类页」底部的知识科普区块。', 'gm-product-core' ); ?></p>

		<div class="gm-field">
			<label class="gm-field__label" for="gm-knowledge-types"><?php esc_html_e( '关联产品类型', 'gm-product-core' ); ?></label>
			<?php if ( ! is_array( $types ) || ! $types ) : ?>
				<p class="gm-muted"><?php esc_html_e( '还没有产品类型。', 'gm-product-core' ); ?></p>
			<?php else : ?>
				<select id="gm-knowledge-types" class="gm-input" multiple size="<?php echo esc_attr( (string) min( 6, max( 3, count( $types ) ) ) ); ?>" name="gm_knowledge_links[type_targets][]">
					<?php foreach ( $types as $type_key => $type ) : ?>
						<option value="<?php echo esc_attr( (string) $type_key ); ?>" <?php echo in_array( (string) $type_key, $selected_types, true ) ? 'selected="selected"' : ''; ?>>
							<?php echo esc_html( (string) $type['label'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
		</div>

		<div class="gm-field">
			<label class="gm-field__label" for="gm-knowledge-groups"><?php esc_html_e( '关联产品分组', 'gm-product-core' ); ?></label>
			<?php if ( ! is_array( $groups ) || ! $groups ) : ?>
				<p class="gm-muted"><?php esc_html_e( '还没有产品分组。', 'gm-product-core' ); ?></p>
			<?php else : ?>
				<select id="gm-knowledge-groups" class="gm-input" multiple size="<?php echo esc_attr( (string) min( 8, max( 3, count( $groups ) ) ) ); ?>" name="gm_knowledge_links[group_targets][]">
					<?php foreach ( $groups as $group ) : ?>
						<?php if ( ! $group instanceof \WP_Term ) : ?>
							<?php continue; ?>
						<?php endif; ?>
						<option value="<?php echo esc_attr( (string) $group->term_id ); ?>" <?php echo in_array( (int) $group->term_id, $selected_groups, true ) ? 'selected="selected"' : ''; ?>>
							<?php echo esc_html( (string) $group->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
		</div>

		<?php $weight = (int) get_post_meta( (int) $post->ID, self::WEIGHT_META, true ); ?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-knowledge-weight"><?php esc_html_e( '排序权重', 'gm-product-core' ); ?></label>
			<input type="number" id="gm-knowledge-weight" class="gm-input" name="gm_knowledge_links[weight]" value="<?php echo esc_attr( (string) $weight ); ?>" step="1" />
			<p class="gm-muted"><?php esc_html_e( '数值越大越靠前（可填负数压到后面）；相同权重按发布时间从新到旧。默认 0。', 'gm-product-core' ); ?></p>
		</div>
		<?php
	}

	/**
	 * 保存关联。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章对象。
	 */
	public function save( int $post_id, \WP_Post $post ): void {
		unset( $post );

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE ] ) );

		if ( ! wp_verify_nonce( $nonce, 'gm_knowledge_links' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['gm_knowledge_links'] ) && is_array( $_POST['gm_knowledge_links'] )
			? wp_unslash( $_POST['gm_knowledge_links'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 下面逐项清洗
			: array();

		$type_keys = Sanitizer::type_key_list( $raw['type_targets'] ?? array() );
		$group_ids = Sanitizer::id_list( $raw['group_targets'] ?? array() );

		if ( $type_keys ) {
			update_post_meta( $post_id, self::TYPE_META, array_values( array_map( 'strval', $type_keys ) ) );
		} else {
			delete_post_meta( $post_id, self::TYPE_META );
		}

		if ( $group_ids ) {
			update_post_meta( $post_id, self::GROUP_META, array_values( array_map( 'strval', $group_ids ) ) );
		} else {
			delete_post_meta( $post_id, self::GROUP_META );
		}

		// 排序权重：仅在该文章有关联时保存；取消关联则一并清除。
		if ( $type_keys || $group_ids ) {
			update_post_meta( $post_id, self::WEIGHT_META, (int) ( $raw['weight'] ?? 0 ) );
		} else {
			delete_post_meta( $post_id, self::WEIGHT_META );
		}
	}
}
