<?php
/**
 * 产品分组后台界面。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\ProductGroup;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Repositories\ProductGroupRepository;
use GMProductCore\Services\ProductGroupService;
use GMProductCore\Services\ProductGroupValidator;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Product Group 的后台表单、列表列与删除保护。
 *
 * 界面沿用了 WordPress 原生分类页（taxonomy 编辑页本身就是列表 + 表单），
 * 只通过「加字段 / 加列 / 加拦截」扩展，不另造一套页面 —— 这样权限、
 * 非ce、搜索、分页、批量操作全部复用核心实现。
 */
final class ProductGroupAdmin implements ModuleInterface {

	/**
	 * 表单字段前缀。
	 */
	public const FORM_KEY = 'gm_group';

	/**
	 * Nonce 动作。
	 */
	public const NONCE_ACTION = 'gm_group_save';

	/**
	 * Nonce 字段。
	 */
	public const NONCE_NAME = 'gm_group_nonce';

	/**
	 * 校验失败提示的 transient 前缀。
	 */
	public const NOTICE_PREFIX = 'gm_group_notice_';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		$taxonomy = ProductGroupRepository::TAXONOMY;

		add_action( $taxonomy . '_add_form_fields', array( $this, 'render_add_fields' ) );
		add_action( $taxonomy . '_edit_form_fields', array( $this, 'render_edit_fields' ), 10, 2 );
		add_action( 'created_' . $taxonomy, array( $this, 'save_term' ) );
		add_action( 'edited_' . $taxonomy, array( $this, 'save_term' ) );

		add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'columns' ) );
		add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'column_content' ), 10, 3 );

		// 新建时拦截非法层级（WordPress 会直接把 WP_Error 显示出来）。
		add_filter( 'pre_insert_term', array( $this, 'guard_insert' ), 10, 2 );

		// 更新时拦截：不合法就把父级改回原值，并提示。
		add_filter( 'wp_update_term_data', array( $this, 'guard_update' ), 10, 3 );

		// 删除保护。
		add_action( 'pre_delete_term', array( $this, 'guard_delete' ), 10, 2 );

		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	// ── 表单 ─────────────────────────────────────────────

	/**
	 * 新建表单的扩展字段。
	 */
	public function render_add_fields(): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="form-field">
			<label for="gm-group-sort"><?php esc_html_e( 'Sort order', 'gm-product-core' ); ?></label>
			<input type="number" step="1" id="gm-group-sort" name="<?php echo esc_attr( self::FORM_KEY ); ?>[sort_order]" value="0" />
			<p><?php esc_html_e( 'Smaller numbers appear first.', 'gm-product-core' ); ?></p>
		</div>
		<div class="form-field">
			<label for="gm-group-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label>
			<select id="gm-group-status" name="<?php echo esc_attr( self::FORM_KEY ); ?>[status]">
				<option value="active"><?php esc_html_e( 'Active', 'gm-product-core' ); ?></option>
				<option value="inactive"><?php esc_html_e( 'Inactive', 'gm-product-core' ); ?></option>
			</select>
			<p><?php esc_html_e( 'Inactive groups keep their data and URLs but are hidden from navigation.', 'gm-product-core' ); ?></p>
		</div>
		<div class="form-field">
			<label for="gm-group-icon"><?php esc_html_e( 'Icon', 'gm-product-core' ); ?></label>
			<?php $this->icon_widget( 0 ); ?>
			<p><?php esc_html_e( 'Optional image used in navigation and archive headers.', 'gm-product-core' ); ?></p>
		</div>
		<?php
	}

	/**
	 * 编辑表单的扩展字段。
	 *
	 * @param \WP_Term $term     分类项。
	 * @param string   $taxonomy taxonomy。
	 */
	public function render_edit_fields( \WP_Term $term, string $taxonomy ): void {
		unset( $taxonomy );

		$service = new ProductGroupService();
		$group   = $service->get( (int) $term->term_id );

		if ( null === $group ) {
			return;
		}

		$validator = new ProductGroupValidator();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<tr class="form-field">
			<th scope="row"><label for="gm-group-sort"><?php esc_html_e( 'Sort order', 'gm-product-core' ); ?></label></th>
			<td>
				<input type="number" step="1" id="gm-group-sort" name="<?php echo esc_attr( self::FORM_KEY ); ?>[sort_order]" value="<?php echo esc_attr( (string) $group['sort_order'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Smaller numbers appear first. Current depth:', 'gm-product-core' ); ?> <strong><?php echo esc_html( (string) $group['depth'] ); ?></strong> / <?php echo esc_html( (string) ProductGroupValidator::MAX_DEPTH ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="gm-group-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label></th>
			<td>
				<select id="gm-group-status" name="<?php echo esc_attr( self::FORM_KEY ); ?>[status]">
					<?php foreach ( ProductGroupService::statuses() as $status ) : ?>
						<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $group['status'], $status ); ?>>
							<?php echo esc_html( 'active' === $status ? __( 'Active', 'gm-product-core' ) : __( 'Inactive', 'gm-product-core' ) ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="gm-group-icon"><?php esc_html_e( 'Icon', 'gm-product-core' ); ?></label></th>
			<td>
				<?php $this->icon_widget( (int) $group['icon_id'] ); ?>
				<p class="description"><?php esc_html_e( 'Optional image used in navigation and archive headers.', 'gm-product-core' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="gm-group-seo-title"><?php esc_html_e( 'SEO title', 'gm-product-core' ); ?></label></th>
			<td>
				<input type="text" id="gm-group-seo-title" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][title]" value="<?php echo esc_attr( (string) $group['seo']['title'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Used only when no SEO plugin takes over.', 'gm-product-core' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="gm-group-seo-description"><?php esc_html_e( 'Meta description', 'gm-product-core' ); ?></label></th>
			<td>
				<textarea id="gm-group-seo-description" rows="3" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][description]"><?php echo esc_textarea( (string) $group['seo']['description'] ); ?></textarea>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Indexable', 'gm-product-core' ); ?></th>
			<td>
				<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][index]" value="0" />
				<label>
					<input type="checkbox" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][index]" value="1" <?php checked( ! empty( $group['seo']['robots']['index'] ) ); ?> />
					<?php esc_html_e( 'Allow search engines to index this group archive', 'gm-product-core' ); ?>
				</label>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="gm-group-parent"><?php esc_html_e( 'Parent', 'gm-product-core' ); ?></label></th>
			<td>
				<select id="gm-group-parent" name="parent">
					<option value="0"><?php esc_html_e( '— None —', 'gm-product-core' ); ?></option>
					<?php foreach ( $validator->parent_choices( (int) $term->term_id ) as $choice ) : ?>
						<option value="<?php echo esc_attr( (string) $choice['term_id'] ); ?>" <?php selected( (int) $term->parent, (int) $choice['term_id'] ); ?>>
							<?php echo esc_html( $choice['name'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Only valid parents are listed: itself, its descendants and groups already at max depth are excluded.', 'gm-product-core' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * 分组图标选择器（真正调媒体库）。
	 *
	 * @param int $value 当前附件 ID。
	 */
	private function icon_widget( int $value ): void {
		$preview = '';

		if ( $value > 0 && function_exists( 'wp_get_attachment_image' ) ) {
			$preview = (string) wp_get_attachment_image( $value, 'thumbnail' );
		}
		?>
		<div class="gm-attachment" data-gm-attachment data-media-type="image">
			<input type="hidden" id="gm-group-icon" name="<?php echo esc_attr( self::FORM_KEY ); ?>[icon_id]" value="<?php echo esc_attr( (string) $value ); ?>" />
			<div class="gm-attachment__preview"><?php echo wp_kses_post( $preview ); ?></div>
			<p>
				<button type="button" class="button gm-attachment__select"><?php esc_html_e( 'Select image', 'gm-product-core' ); ?></button>
				<button type="button" class="button-link gm-attachment__clear"><?php esc_html_e( 'Remove', 'gm-product-core' ); ?></button>
			</p>
		</div>
		<?php
	}

	// ── 保存 ─────────────────────────────────────────────

	/**
	 * 保存扩展字段。
	 *
	 * @param int $term_id 分组 ID。
	 */
	public function save_term( int $term_id ): void {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_gm_settings' ) && ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		$raw = isset( $_POST[ self::FORM_KEY ] ) && is_array( $_POST[ self::FORM_KEY ] )
			? wp_unslash( $_POST[ self::FORM_KEY ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 逐字段清洗在 Service/Sanitizer
			: array();

		( new ProductGroupService() )->save_meta( $term_id, $raw );
	}

	/**
	 * 新建时拦截非法父级。
	 *
	 * @param string|\WP_Error $term     术语名。
	 * @param string           $taxonomy taxonomy。
	 * @return string|\WP_Error
	 */
	public function guard_insert( $term, string $taxonomy ) {
		if ( ProductGroupRepository::TAXONOMY !== $taxonomy ) {
			return $term;
		}

		$parent = isset( $_POST['parent'] ) ? absint( wp_unslash( (string) $_POST['parent'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- 核心已校验

		$check = ( new ProductGroupValidator() )->validate_parent( 0, $parent );

		return is_wp_error( $check ) ? $check : $term;
	}

	/**
	 * 更新时拦截非法父级：不合法就保持原父级并留言。
	 *
	 * @param array<string,mixed> $data    待写入数据。
	 * @param int                 $term_id 分组 ID。
	 * @param string              $taxonomy taxonomy。
	 * @return array<string,mixed>
	 */
	public function guard_update( array $data, int $term_id, string $taxonomy ): array {
		if ( ProductGroupRepository::TAXONOMY !== $taxonomy || ! array_key_exists( 'parent', $data ) ) {
			return $data;
		}

		$parent = (int) $data['parent'];
		$check  = ( new ProductGroupValidator() )->validate_parent( $term_id, $parent );

		if ( ! is_wp_error( $check ) ) {
			return $data;
		}

		$term = get_term( $term_id, ProductGroupRepository::TAXONOMY );

		if ( $term instanceof \WP_Term ) {
			$data['parent'] = (int) $term->parent;
		}

		set_transient(
			self::NOTICE_PREFIX . get_current_user_id(),
			$check->get_error_message(),
			60
		);

		Logger::warning(
			'分组父级变更被拒绝',
			array(
				'term_id' => $term_id,
				'reason'  => $check->get_error_code(),
			)
		);

		return $data;
	}

	/**
	 * 删除保护。
	 *
	 * @param int    $term_id  分组 ID。
	 * @param string $taxonomy taxonomy。
	 */
	public function guard_delete( int $term_id, string $taxonomy ): void {
		if ( ProductGroupRepository::TAXONOMY !== $taxonomy ) {
			return;
		}

		$check = ( new ProductGroupService() )->can_delete( $term_id );

		if ( is_wp_error( $check ) ) {
			wp_die(
				esc_html( $check->get_error_message() ),
				esc_html__( 'Cannot delete this group', 'gm-product-core' ),
				array( 'back_link' => true )
			);
		}
	}

	/**
	 * 展示被拦截的提示。
	 */
	public function render_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || ProductGroupRepository::TAXONOMY !== $screen->taxonomy ) {
			return;
		}

		$key     = self::NOTICE_PREFIX . get_current_user_id();
		$message = get_transient( $key );

		if ( ! $message ) {
			return;
		}

		delete_transient( $key );

		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( (string) $message ) . '</p></div>';
	}

	// ── 列表列 ───────────────────────────────────────────

	/**
	 * 增加列表列。
	 *
	 * @param array<string,string> $columns 原列。
	 * @return array<string,string>
	 */
	public function columns( array $columns ): array {
		$out = array();

		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;

			if ( 'name' === $key ) {
				$out['gm_depth']   = __( 'Level', 'gm-product-core' );
				$out['gm_status']  = __( 'Status', 'gm-product-core' );
				$out['gm_sort']    = __( 'Order', 'gm-product-core' );
			}
		}

		return $out;
	}

	/**
	 * 渲染自定义列。
	 *
	 * @param string $content 内容。
	 * @param string $column  列名。
	 * @param int    $term_id 分组 ID。
	 */
	public function column_content( string $content, string $column, int $term_id ): string {
		$group = ( new ProductGroupService() )->get( $term_id );

		if ( null === $group ) {
			return $content;
		}

		switch ( $column ) {
			case 'gm_depth':
				return esc_html( (string) $group['depth'] );

			case 'gm_status':
				if ( 'active' === $group['status'] ) {
					return '<span class="gm-badge gm-badge--ok">' . esc_html__( 'Active', 'gm-product-core' ) . '</span>';
				}

				return '<span class="gm-badge gm-badge--warn">' . esc_html__( 'Inactive', 'gm-product-core' ) . '</span>';

			case 'gm_sort':
				return esc_html( (string) $group['sort_order'] );
		}

		return $content;
	}
}
