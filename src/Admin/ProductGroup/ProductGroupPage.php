<?php
/**
 * Product Group 管理页（按 readme/GM_Product_Core_Admin_UI/03-product-group.html）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\ProductGroup;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Inquiry\Services\AssociationService;
use GMProductCore\Security\CapabilityManager;
use GMProductCore\Services\ProductGroupValidator;

defined( 'ABSPATH' ) || exit;

/**
 * 自建分组管理页：左树右表单。
 *
 * 为什么不用 WordPress 原生分类页：原生页在"新建一级分类"、层级限制、
 * 状态/排序/图标这些字段上都要靠各种 filter 去拧，行为不稳定；而原型本身就是
 * 独立的双栏工作台。这里直接用 wp_insert_term / wp_update_term 自己管，
 * 父级允许为 0（一级分类），深度与成环交给 ProductGroupValidator。
 */
final class ProductGroupPage implements ModuleInterface {

	/**
	 * 页面 slug。
	 */
	public const SLUG = 'gm-core-product-groups';

	/**
	 * Nonce。
	 */
	public const NONCE_ACTION = 'gm_group_admin';

	/**
	 * Nonce 字段。
	 */
	public const NONCE_NAME = 'gm_group_nonce';

	/**
	 * 注册。
	 */
	public function register(): void {
		add_action( 'gm_core_admin_menu', array( $this, 'add_submenu' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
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
			__( 'Product Groups', 'gm-product-core' ),
			__( 'Product Groups', 'gm-product-core' ),
			'manage_gm_settings',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * 资源。
	 *
	 * @param string $hook 当前页面 hook。
	 */
	public function enqueue( $hook ): void {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'gm-core-admin',
			GM_CORE_URL . 'assets/css/admin.css',
			array(),
			GM_CORE_VERSION
		);

		wp_enqueue_script(
			'gm-core-admin-groups',
			GM_CORE_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			GM_CORE_VERSION,
			true
		);

		wp_localize_script(
			'gm-core-admin-groups',
			'gmCoreAdmin',
			array(
				'strings' => array(
					'attachTitle' => __( 'Select file', 'gm-product-core' ),
				),
			)
		);
	}

	/**
	 * URL。
	 *
	 * @param array<string,string> $args 参数。
	 */
	public function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		if ( ! CapabilityManager::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gm-product-core' ) );
		}

		$notice = $this->handle_post();
		$edit   = isset( $_GET['group'] ) ? absint( wp_unslash( (string) $_GET['group'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap gm-wrap">';

		if ( is_array( $notice ) ) {
			printf(
				'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
				'error' === $notice['type'] ? 'notice-error' : 'notice-success',
				esc_html( (string) $notice['message'] )
			);
		}

		echo '<h1>' . esc_html__( 'Product Group', 'gm-product-core' ) . '</h1>';
		echo '<p class="gm-muted">';
		esc_html_e( 'Manage product groups. Groups are for navigation and archives; they are independent of Product Type specification templates.', 'gm-product-core' );
		echo '</p>';

		echo '<div class="gm-group-layout">';
		$this->render_tree( $edit );
		$this->render_form( $edit );
		echo '</div>';

		echo '</div>';
	}

	/**
	 * 处理提交。
	 *
	 * @return array{type:string,message:string}|null
	 */
	private function handle_post(): ?array {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return null;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return array( 'type' => 'error', 'message' => __( 'Security check failed.', 'gm-product-core' ) );
		}

		if ( ! CapabilityManager::can_manage() ) {
			return array( 'type' => 'error', 'message' => __( 'Permission denied.', 'gm-product-core' ) );
		}

		$action = isset( $_POST['gm_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['gm_action'] ) ) : '';
		$raw    = isset( $_POST['gm_group'] ) && is_array( $_POST['gm_group'] ) ? wp_unslash( $_POST['gm_group'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$name   = isset( $raw['name'] ) ? sanitize_text_field( (string) $raw['name'] ) : '';
		$parent = isset( $raw['parent'] ) ? absint( $raw['parent'] ) : 0;
		$term_id = isset( $raw['term_id'] ) ? absint( $raw['term_id'] ) : 0;

		if ( 'delete' === $action ) {
			$term = get_term( $term_id, 'gm_product_group' );

			if ( ! $term instanceof \WP_Term ) {
				return array( 'type' => 'error', 'message' => __( 'Group not found.', 'gm-product-core' ) );
			}

			if ( $term->count > 0 ) {
				return array(
					'type'    => 'error',
					'message' => sprintf(
						/* translators: %d: 产品数量 */
						__( 'This group has %d product(s). Move or unassign them before deleting.', 'gm-product-core' ),
						(int) $term->count
					),
				);
			}

			$deleted = wp_delete_term( $term_id, 'gm_product_group' );

			return array(
				'type'    => is_wp_error( $deleted ) ? 'error' : 'success',
				'message' => is_wp_error( $deleted ) ? $deleted->get_error_message() : __( 'Group deleted.', 'gm-product-core' ),
			);
		}

		if ( '' === $name ) {
			return array( 'type' => 'error', 'message' => __( 'Group name is required.', 'gm-product-core' ) );
		}

		// 0 表示一级分类，允许。
		$check = ( new ProductGroupValidator() )->validate_parent( $term_id, $parent );

		if ( is_wp_error( $check ) ) {
			return array( 'type' => 'error', 'message' => $check->get_error_message() );
		}

		$args = array(
			'name'        => $name,
			'slug'        => isset( $raw['slug'] ) ? sanitize_title( (string) $raw['slug'] ) : '',
			'parent'      => $parent,
			'description' => isset( $raw['description'] ) ? wp_kses_post( (string) $raw['description'] ) : '',
		);

		if ( 'update' === $action && $term_id > 0 ) {
			$result = wp_update_term( $term_id, 'gm_product_group', $args );
		} else {
			$result = wp_insert_term( $name, 'gm_product_group', $args );
		}

		if ( is_wp_error( $result ) ) {
			return array( 'type' => 'error', 'message' => $result->get_error_message() );
		}

		$saved_id = (int) ( $result['term_id'] ?? $term_id );

		update_term_meta( $saved_id, '_gm_group_status', isset( $raw['status'] ) && 'inactive' === $raw['status'] ? 'inactive' : 'active' );
		update_term_meta( $saved_id, '_gm_group_sort_order', isset( $raw['sort_order'] ) ? (int) $raw['sort_order'] : 0 );
		update_term_meta( $saved_id, '_gm_group_icon_id', isset( $raw['icon_id'] ) ? absint( $raw['icon_id'] ) : 0 );
		update_term_meta( $saved_id, '_gm_group_hero_id', isset( $raw['hero_id'] ) ? absint( $raw['hero_id'] ) : 0 );
		update_term_meta( $saved_id, '_gm_group_intro', isset( $raw['intro'] ) ? sanitize_textarea_field( (string) $raw['intro'] ) : '' );

		// 询盘表单关联（新增字段，不影响既有分组字段/状态逻辑）。
		AssociationService::set_for_term( $saved_id, (int) ( $raw['form_id'] ?? 0 ) );

		$seo = isset( $raw['seo'] ) && is_array( $raw['seo'] ) ? $raw['seo'] : array();

		update_term_meta(
			$saved_id,
			'_gm_group_seo',
			array(
				'title'       => isset( $seo['title'] ) ? sanitize_text_field( (string) $seo['title'] ) : '',
				'description' => isset( $seo['description'] ) ? sanitize_text_field( (string) $seo['description'] ) : '',
				'canonical'   => isset( $seo['canonical'] ) ? esc_url_raw( (string) $seo['canonical'] ) : '',
				'index'       => ! empty( $seo['index'] ),
			)
		);

		return array(
			'type'    => 'success',
			'message' => 'update' === $action
				? __( 'Group saved.', 'gm-product-core' )
				: sprintf(
					/* translators: %s: 分组名称 */
					__( 'Group “%s” created.', 'gm-product-core' ),
					$name
				),
		);
	}

	/**
	 * 左侧：分组树。
	 *
	 * @param int $current 当前编辑的 term。
	 */
	private function render_tree( int $current ): void {
		$terms = get_terms( array( 'taxonomy' => 'gm_product_group', 'hide_empty' => false, 'orderby' => 'name' ) );
		$terms = is_array( $terms ) ? $terms : array();

		// 同级分组按「排序字段」从低到高排（前台楼层顺序与这里一致），同值按名称。
		usort(
			$terms,
			static function ( $a, $b ) {
				$sa = (int) get_term_meta( (int) $a->term_id, '_gm_group_sort_order', true );
				$sb = (int) get_term_meta( (int) $b->term_id, '_gm_group_sort_order', true );

				if ( $sa !== $sb ) {
					return $sa <=> $sb;
				}

				return strcasecmp( (string) $a->name, (string) $b->name );
			}
		);
		$by_parent = array();

		foreach ( $terms as $term ) {
			$by_parent[ (int) $term->parent ][] = $term;
		}

		echo '<section class="gm-panel gm-group-tree">';
		echo '<header class="gm-panel__head"><strong>' . esc_html__( 'Product Group list', 'gm-product-core' ) . '</strong>';
		echo '<a class="button button-small" href="' . esc_url( $this->url() ) . '">' . esc_html__( '+ New group', 'gm-product-core' ) . '</a></header>';
		echo '<div class="gm-panel__body">';

		if ( ! $terms ) {
			echo '<p class="gm-muted">' . esc_html__( 'No groups yet. Create the first one on the right.', 'gm-product-core' ) . '</p>';
		} else {
			$this->render_branch( $by_parent, 0, 0, $current );
		}

		echo '<div class="gm-note" style="margin-top:16px">';
		esc_html_e( 'Rules: up to 3 levels. Parent can be changed, but cycles are rejected. A group that still has products cannot be deleted — move or unassign them first. Products do not inherit their parent group automatically.', 'gm-product-core' );
		echo '</div>';

		echo '</div></section>';
	}

	/**
	 * 递归渲染一层。
	 *
	 * @param array<int,\WP_Term[]> $by_parent 按父级分组。
	 * @param int                   $parent    父级。
	 * @param int                   $depth     深度。
	 * @param int                   $current   当前编辑。
	 */
	private function render_branch( array $by_parent, int $parent, int $depth, int $current ): void {
		if ( empty( $by_parent[ $parent ] ) ) {
			return;
		}

		$level_label = array(
			0 => __( 'Top level', 'gm-product-core' ),
			1 => __( 'Level 2', 'gm-product-core' ),
			2 => __( 'Level 3', 'gm-product-core' ),
		);

		foreach ( $by_parent[ $parent ] as $term ) {
			$status = (string) get_term_meta( (int) $term->term_id, '_gm_group_status', true );
			$icon   = (int) get_term_meta( (int) $term->term_id, '_gm_group_icon_id', true );

			printf(
				'<div class="gm-group-row%1$s" style="padding-left:%2$dpx">',
				$current === (int) $term->term_id ? ' is-selected' : '',
				$depth * 16
			);

			echo '<span class="gm-group-icon">';
			if ( $icon > 0 ) {
				echo wp_kses_post( (string) wp_get_attachment_image( $icon, 'thumbnail' ) );
			} else {
				echo '&#9670;';
			}
			echo '</span>';

			echo '<span class="gm-group-info">';
			printf(
				'<a class="gm-group-name" href="%1$s">%2$s</a>',
				esc_url( $this->url( array( 'group' => (string) $term->term_id ) ) ),
				esc_html( (string) $term->name )
			);
			printf(
				'<span class="gm-group-meta">/%3$s/ · %4$s · %5$s</span>',
				esc_attr( (string) $term->term_id ),
				esc_attr( (string) $term->slug ),
				esc_html( (string) $term->slug ),
				esc_html( $level_label[ $depth ] ?? __( 'Nested', 'gm-product-core' ) ),
				/* translators: %d: 产品数量 */
				esc_html( sprintf( __( '%d products', 'gm-product-core' ), (int) $term->count ) )
			);
			printf(
				'<span class="gm-group-sort" title="%1$s">%2$s %3$d</span>',
				esc_attr__( 'Frontend floor order: smaller numbers first.', 'gm-product-core' ),
				esc_html__( 'Sort', 'gm-product-core' ),
				(int) get_term_meta( (int) $term->term_id, '_gm_group_sort_order', true )
			);
			echo '</span>';

			printf(
				'<span class="gm-group-status%1$s">%2$s</span>',
				'inactive' === $status ? ' is-off' : '',
				'inactive' === $status ? esc_html__( 'Inactive', 'gm-product-core' ) : esc_html__( 'Active', 'gm-product-core' )
			);

			// 每行都给明确的「预览 / 编辑 / 删除」，不用让人猜要点名称。
			printf(
				'<a class="button button-small" href="%1$s" target="_blank" rel="noopener">%2$s</a>',
				esc_url( (string) get_term_link( $term ) ),
				esc_html__( 'Preview', 'gm-product-core' )
			);

			printf(
				'<a class="button button-small" href="%1$s">%2$s</a>',
				esc_url( $this->url( array( 'group' => (string) $term->term_id ) ) ),
				esc_html__( 'Edit', 'gm-product-core' )
			);

			printf(
				'<form method="post" style="margin:0" onsubmit="return confirm(\'%1$s\');">',
				esc_js( __( 'Delete this group? This cannot be undone.', 'gm-product-core' ) )
			);
			wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
			echo '<input type="hidden" name="gm_action" value="delete" />';
			echo '<input type="hidden" name="gm_group[term_id]" value="' . esc_attr( (string) $term->term_id ) . '" />';
			echo '<button type="submit" class="button button-small button-link-delete">' . esc_html__( 'Delete', 'gm-product-core' ) . '</button>';
			echo '</form>';

			echo '</div>';

			$this->render_branch( $by_parent, (int) $term->term_id, $depth + 1, $current );
		}
	}

	/**
	 * 右侧：表单。
	 *
	 * @param int $term_id 编辑的 term。
	 */
	private function render_form( int $term_id ): void {
		$term = $term_id > 0 ? get_term( $term_id, 'gm_product_group' ) : null;
		$term = $term instanceof \WP_Term ? $term : null;

		$status  = $term ? (string) get_term_meta( (int) $term->term_id, '_gm_group_status', true ) : 'active';
		$icon    = $term ? (int) get_term_meta( (int) $term->term_id, '_gm_group_icon_id', true ) : 0;
		$sort    = $term ? (int) get_term_meta( (int) $term->term_id, '_gm_group_sort_order', true ) : 0;
		$seo     = $term ? (array) get_term_meta( (int) $term->term_id, '_gm_group_seo', true ) : array();
		$parents = ( new ProductGroupValidator() )->parent_choices( $term_id );
		?>
		<section class="gm-panel">
			<header class="gm-panel__head">
				<strong><?php echo $term ? esc_html__( 'Edit group', 'gm-product-core' ) : esc_html__( 'New group', 'gm-product-core' ); ?></strong>
			</header>
			<div class="gm-panel__body">
				<form method="post">
					<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
					<input type="hidden" name="gm_action" value="<?php echo $term ? 'update' : 'create'; ?>" />
					<input type="hidden" name="gm_group[term_id]" value="<?php echo esc_attr( (string) $term_id ); ?>" />

					<div class="gm-grid gm-grid--2">
						<div class="gm-field">
							<label class="gm-field__label" for="gm-group-name"><?php esc_html_e( 'Name', 'gm-product-core' ); ?> <span class="gm-required">*</span></label>
							<input type="text" id="gm-group-name" class="gm-input" name="gm_group[name]" required="required" value="<?php echo esc_attr( $term ? (string) $term->name : '' ); ?>" />
						</div>
						<div class="gm-field">
							<label class="gm-field__label" for="gm-group-slug"><?php esc_html_e( 'Slug', 'gm-product-core' ); ?></label>
							<input type="text" id="gm-group-slug" class="gm-input" name="gm_group[slug]" value="<?php echo esc_attr( $term ? (string) $term->slug : '' ); ?>" />
						</div>
						<div class="gm-field">
							<label class="gm-field__label" for="gm-group-parent"><?php esc_html_e( 'Parent group', 'gm-product-core' ); ?></label>
							<select id="gm-group-parent" class="gm-input" name="gm_group[parent]">
								<?php foreach ( $parents as $choice ) : ?>
									<option value="<?php echo esc_attr( (string) $choice['term_id'] ); ?>" <?php selected( (int) ( $term ? $term->parent : 0 ), (int) $choice['term_id'] ); ?>>
										<?php echo esc_html( (string) $choice['name'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="gm-field">
							<label class="gm-field__label" for="gm-group-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label>
							<select id="gm-group-status" class="gm-input" name="gm_group[status]">
								<option value="active" <?php selected( $status, 'active' ); ?>><?php esc_html_e( 'Active', 'gm-product-core' ); ?></option>
								<option value="inactive" <?php selected( $status, 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'gm-product-core' ); ?></option>
							</select>
						</div>
					</div>

					<div class="gm-field">
						<label class="gm-field__label"><?php esc_html_e( 'Hero image (full width)', 'gm-product-core' ); ?></label>
						<?php $gm_hero_id = $term ? (int) get_term_meta( (int) $term->term_id, '_gm_group_hero_id', true ) : 0; ?>
						<div class="gm-attachment" data-gm-attachment data-media-type="image">
							<input type="hidden" name="gm_group[hero_id]" value="<?php echo esc_attr( (string) $gm_hero_id ); ?>" />
							<div class="gm-attachment__preview">
								<?php echo $gm_hero_id > 0 ? wp_kses_post( (string) wp_get_attachment_image( $gm_hero_id, 'medium' ) ) : ''; ?>
							</div>
							<p>
								<button type="button" class="button gm-attachment__select"><?php esc_html_e( 'Select image', 'gm-product-core' ); ?></button>
								<button type="button" class="button-link gm-attachment__clear"><?php esc_html_e( 'Remove', 'gm-product-core' ); ?></button>
							</p>
						</div>
						<div class="gm-field__help"><?php esc_html_e( 'Best size: 1920 × 600 px (wide banner). Shown full width at the top of the group archive page.', 'gm-product-core' ); ?></div>
					</div>

					<div class="gm-field">
						<label class="gm-field__label" for="gm-group-intro"><?php esc_html_e( 'Intro text', 'gm-product-core' ); ?></label>
						<textarea id="gm-group-intro" class="gm-input" rows="3" name="gm_group[intro]"><?php echo esc_textarea( $term ? (string) get_term_meta( (int) $term->term_id, '_gm_group_intro', true ) : '' ); ?></textarea>
						<div class="gm-field__help"><?php esc_html_e( 'Short paragraph shown under the title, above the product list.', 'gm-product-core' ); ?></div>
					</div>

					<div class="gm-note" style="margin-bottom:14px">
						<?php esc_html_e( 'Rich text width: the frontend content area is about 1180 px wide (text column about 900 px). Design inline images at 900 px wide or less.', 'gm-product-core' ); ?>
					</div>

					<div class="gm-field">
						<label class="gm-field__label" for="gm-group-desc"><?php esc_html_e( 'Description', 'gm-product-core' ); ?></label>
						<?php
						// 用富文本编辑器：分组描述要能自定义前台展示（图片、列表、标题等）。
						if ( function_exists( 'wp_editor' ) ) {
							wp_editor(
								$term ? (string) $term->description : '',
								'gmgroupdesc',
								array(
									'textarea_name' => 'gm_group[description]',
									'textarea_rows' => 8,
									'media_buttons' => true,
									'teeny'         => false,
								)
							);
						} else {
							printf(
								'<textarea id="gm-group-desc" class="gm-input" rows="8" name="gm_group[description]">%s</textarea>',
								esc_textarea( $term ? (string) $term->description : '' )
							);
						}
						?>
					</div>

					<div class="gm-grid gm-grid--2">
						<div class="gm-field">
							<label class="gm-field__label" for="gm-group-sort"><?php esc_html_e( 'Sort order', 'gm-product-core' ); ?></label>
							<input type="number" step="1" id="gm-group-sort" class="gm-input" name="gm_group[sort_order]" value="<?php echo esc_attr( (string) $sort ); ?>" />
						</div>
						<div class="gm-field">
							<label class="gm-field__label"><?php esc_html_e( 'Group thumbnail / icon', 'gm-product-core' ); ?></label>
							<div class="gm-attachment" data-gm-attachment data-media-type="image">
								<input type="hidden" name="gm_group[icon_id]" value="<?php echo esc_attr( (string) $icon ); ?>" />
								<div class="gm-attachment__preview">
									<?php echo $icon > 0 ? wp_kses_post( (string) wp_get_attachment_image( $icon, 'thumbnail' ) ) : ''; ?>
								</div>
								<p>
									<button type="button" class="button gm-attachment__select"><?php esc_html_e( 'Select media', 'gm-product-core' ); ?></button>
									<button type="button" class="button-link gm-attachment__clear"><?php esc_html_e( 'Remove', 'gm-product-core' ); ?></button>
								</p>
							</div>
						</div>
					</div>

					<div class="gm-field">
						<label class="gm-field__label" for="gm-group-inquiry-form"><?php esc_html_e( 'Inquiry Form', 'gm-product-core' ); ?></label>
						<select id="gm-group-inquiry-form" class="gm-input" name="gm_group[form_id]">
							<option value="0"><?php esc_html_e( 'Standard inquiry form (auto)', 'gm-product-core' ); ?></option>
							<?php foreach ( AssociationService::form_options() as $gm_form_id => $gm_form_label ) : ?>
								<option value="<?php echo esc_attr( (string) $gm_form_id ); ?>" <?php selected( $term ? AssociationService::get_for_term( (int) $term->term_id ) : 0, (int) $gm_form_id ); ?>>
									<?php echo esc_html( (string) $gm_form_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<div class="gm-field__help"><?php esc_html_e( 'Form shown in the Contact Us block on this group page. Leave as default to use the standard inquiry form.', 'gm-product-core' ); ?></div>
					</div>

					<h3 class="gm-subtitle"><?php esc_html_e( 'SEO', 'gm-product-core' ); ?></h3>

					<div class="gm-grid gm-grid--2">
						<div class="gm-field">
							<label class="gm-field__label" for="gm-group-seo-title"><?php esc_html_e( 'SEO title', 'gm-product-core' ); ?></label>
							<input type="text" id="gm-group-seo-title" class="gm-input" name="gm_group[seo][title]" value="<?php echo esc_attr( (string) ( $seo['title'] ?? '' ) ); ?>" />
						</div>
						<div class="gm-field">
							<label class="gm-field__label" for="gm-group-seo-canonical"><?php esc_html_e( 'Canonical URL', 'gm-product-core' ); ?></label>
							<input type="text" id="gm-group-seo-canonical" class="gm-input" name="gm_group[seo][canonical]" value="<?php echo esc_attr( (string) ( $seo['canonical'] ?? '' ) ); ?>" />
						</div>
					</div>

					<div class="gm-field">
						<label class="gm-field__label" for="gm-group-seo-desc"><?php esc_html_e( 'Meta description', 'gm-product-core' ); ?></label>
						<textarea id="gm-group-seo-desc" class="gm-input" rows="3" name="gm_group[seo][description]"><?php echo esc_textarea( (string) ( $seo['description'] ?? '' ) ); ?></textarea>
					</div>

					<div class="gm-field">
						<label>
							<input type="checkbox" name="gm_group[seo][index]" value="1" <?php checked( ! empty( $seo['index'] ) ); ?> />
							<?php esc_html_e( 'Allow search engines to index this group archive', 'gm-product-core' ); ?>
						</label>
					</div>

					<div class="gm-note">
						<?php esc_html_e( 'Products do not inherit their parent group: a product appears in a group only when it is explicitly assigned. One product can belong to several groups.', 'gm-product-core' ); ?>
					</div>

					<p class="gm-actions">
						<button type="submit" class="button button-primary">
							<?php echo $term ? esc_html__( 'Save group', 'gm-product-core' ) : esc_html__( 'Create group', 'gm-product-core' ); ?>
						</button>
						<a class="button" href="<?php echo esc_url( $this->url() ); ?>"><?php esc_html_e( 'Clear', 'gm-product-core' ); ?></a>
					</p>
				</form>

				<?php if ( $term ) : ?>
					<form method="post" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this group?', 'gm-product-core' ) ); ?>');">
						<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
						<input type="hidden" name="gm_action" value="delete" />
						<input type="hidden" name="gm_group[term_id]" value="<?php echo esc_attr( (string) $term->term_id ); ?>" />
						<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete group', 'gm-product-core' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}
}
