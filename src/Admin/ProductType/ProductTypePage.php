<?php
/**
 * Product Type 管理页。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\ProductType;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Fields\FieldDefinitionManager;
use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Inquiry\Services\AssociationService;
use GMProductCore\Security\CapabilityManager;
use GMProductCore\Services\ProductTypeService;

defined( 'ABSPATH' ) || exit;

/**
 * 「Product Management → Product Types」。
 *
 * 产品需求（2026-11-25）：
 * - 新建类型只需填**类型名称**（不可重复），名称下面直接编辑字段；
 * - 字段**只填名称**，不设类型/单位/必填/前端开关；
 * - 产品编辑时字段一律单行文本，值长度 ≤ 220 字符；
 * - 前台按两列表格展示「字段名 / 字段值」，没填值的不显示。
 *
 * 所以这里刻意做成「名称 + 字段名称列表」两步，不再有字段库与属性矩阵。
 */
final class ProductTypePage implements ModuleInterface {

	/**
	 * 页面 slug。
	 */
	public const SLUG = 'gm-core-product-types';

	/**
	 * Nonce 动作。
	 */
	public const NONCE_ACTION = 'gm_pt_admin';

	/**
	 * Nonce 字段。
	 */
	public const NONCE_NAME = 'gm_pt_nonce';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'gm_core_admin_menu', array( $this, 'add_submenu' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * 资源：本页需要媒体库（头图选择）。
	 *
	 * @param string $hook 当前页面 hook。
	 */
	public function enqueue( $hook ): void {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style( 'gm-core-admin', GM_CORE_URL . 'assets/css/admin.css', array(), GM_CORE_VERSION );
		wp_enqueue_script( 'gm-core-admin-types', GM_CORE_URL . 'assets/js/admin.js', array( 'jquery' ), GM_CORE_VERSION, true );
		wp_localize_script(
			'gm-core-admin-types',
			'gmCoreAdmin',
			array( 'strings' => array( 'attachTitle' => __( 'Select file', 'gm-product-core' ) ) )
		);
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
			__( 'Product Types', 'gm-product-core' ),
			__( 'Product Types', 'gm-product-core' ),
			'manage_gm_product_types',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * 视图 URL。
	 *
	 * @param array<string,string> $args 查询参数。
	 */
	public function url( array $args = array() ): string {
		return add_query_arg(
			array_merge( array( 'page' => self::SLUG ), $args ),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		if ( ! CapabilityManager::can_manage() && ! current_user_can( 'manage_gm_product_types' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gm-product-core' ) );
		}

		$notice = $this->handle_post();

		$type_key = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( (string) $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap gm-wrap"><h1>' . esc_html__( 'Product Types', 'gm-product-core' ) . '</h1>';

		if ( is_array( $notice ) ) {
			printf(
				'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
				'error' === $notice['type'] ? 'notice-error' : 'notice-success',
				esc_html( (string) $notice['message'] )
			);
		}

		echo '<p class="gm-muted">';
		esc_html_e( 'A Product Type decides which specification rows a product has. It is not a category — categories live in Product Groups.', 'gm-product-core' );
		echo '</p>';

		$this->render_list();
		$this->render_form( $type_key );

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

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Security check failed. Please try again.', 'gm-product-core' ),
			);
		}

		if ( ! CapabilityManager::can_manage() && ! current_user_can( 'manage_gm_product_types' ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'You do not have permission to do this.', 'gm-product-core' ),
			);
		}

		$action = isset( $_POST['gm_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['gm_action'] ) ) : '';
		$raw    = isset( $_POST['gm'] ) && is_array( $_POST['gm'] ) ? wp_unslash( $_POST['gm'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 逐字段清洗在服务层

		$labels = $this->parse_labels( (string) ( $raw['fields'] ?? '' ) );

		if ( 'create_type' === $action ) {
			$label = trim( (string) ( $raw['label'] ?? '' ) );

			if ( '' === $label ) {
				return array( 'type' => 'error', 'message' => __( 'Type name is required.', 'gm-product-core' ) );
			}

			// 名称不可重复（大小写不敏感）。
			foreach ( ProductTypeRegistry::all() as $existing ) {
				if ( 0 === strcasecmp( trim( (string) $existing['label'] ), $label ) ) {
					return array(
						'type'    => 'error',
						'message' => sprintf(
							/* translators: %s: 类型名称 */
							__( 'A type named “%s” already exists.', 'gm-product-core' ),
							$label
						),
					);
				}
			}

			$key    = sanitize_key( (string) ( $raw['key'] ?? '' ) );
			$key    = '' !== $key ? $key : str_replace( '-', '_', sanitize_title( $label ) );
			$result = ProductTypeRegistry::create( $key, $label, (string) ( $raw['description'] ?? '' ) );

			if ( is_wp_error( $result ) ) {
				return array( 'type' => 'error', 'message' => $result->get_error_message() );
			}

			ProductTypeRegistry::set_fields( $key, $labels );

			// 新建时也一并保存头图与简介（否则首次创建后要再进编辑页保存一次）。
			ProductTypeRegistry::update(
				$key,
				array(
					'hero_image_id'   => (int) ( $raw['hero_image_id'] ?? 0 ),
					'banner_image_id' => (int) ( $raw['banner_image_id'] ?? 0 ),
					'intro'           => (string) ( $raw['intro'] ?? '' ),
					'seo_title'       => (string) ( $raw['seo_title'] ?? '' ),
					'seo_description' => (string) ( $raw['seo_description'] ?? '' ),
					'seo_canonical'   => (string) ( $raw['seo_canonical'] ?? '' ),
					'seo_index'       => ! empty( $raw['seo_index'] ),
				)
			);

			// 询盘表单关联（新增字段，不影响既有类型字段/状态逻辑）。
			AssociationService::set_for_type( $key, (int) ( $raw['form_id'] ?? 0 ) );

			return array(
				'type'    => 'success',
				'message' => sprintf(
					/* translators: %s: 类型名称 */
					__( 'Type “%s” created with its fields.', 'gm-product-core' ),
					$label
				),
			);
		}

		if ( 'update_type' === $action ) {
			$key    = sanitize_key( (string) ( $raw['key'] ?? '' ) );
							$result = ProductTypeRegistry::update(
				$key,
				array(
					'label'         => (string) ( $raw['label'] ?? '' ),
					'description'   => (string) ( $raw['description'] ?? '' ),
					'sort_order'    => (int) ( $raw['sort_order'] ?? 0 ),
					'hero_image_id'   => (int) ( $raw['hero_image_id'] ?? 0 ),
					'banner_image_id' => (int) ( $raw['banner_image_id'] ?? 0 ),
					'intro'           => (string) ( $raw['intro'] ?? '' ),
					'seo_title'       => (string) ( $raw['seo_title'] ?? '' ),
					'seo_description' => (string) ( $raw['seo_description'] ?? '' ),
					'seo_canonical'   => (string) ( $raw['seo_canonical'] ?? '' ),
					'seo_index'       => ! empty( $raw['seo_index'] ),
				)
			);

			if ( is_wp_error( $result ) ) {
				return array( 'type' => 'error', 'message' => $result->get_error_message() );
			}

			ProductTypeRegistry::set_status( $key, (string) ( $raw['status'] ?? 'active' ) );
			ProductTypeRegistry::set_fields( $key, $labels );

			// 询盘表单关联（新增字段，不影响既有类型字段/状态逻辑）。
			AssociationService::set_for_type( $key, (int) ( $raw['form_id'] ?? 0 ) );

			return array( 'type' => 'success', 'message' => __( 'Type and fields saved.', 'gm-product-core' ) );
		}

		if ( 'toggle_type' === $action ) {
			$key    = sanitize_key( (string) ( $raw['key'] ?? '' ) );
			$status = ProductTypeRegistry::is_active( $key ) ? 'inactive' : 'active';

			ProductTypeRegistry::set_status( $key, $status );

			return array(
				'type'    => 'success',
				'message' => 'active' === $status
					? __( 'Type activated.', 'gm-product-core' )
					: __( 'Type deactivated. Existing products keep their data.', 'gm-product-core' ),
			);
		}

		if ( 'delete_type' === $action ) {
			$key   = sanitize_key( (string) ( $raw['key'] ?? '' ) );
			$count = ProductTypeRegistry::product_count( $key );

			if ( $count > 0 ) {
				return array(
					'type'    => 'error',
					'message' => sprintf(
						/* translators: %d: 产品数量 */
						__( 'This type is used by %d product(s). Move them to another type first, or deactivate the type.', 'gm-product-core' ),
						$count
					),
				);
			}

			ProductTypeRegistry::delete( $key );

			return array( 'type' => 'success', 'message' => __( 'Type deleted.', 'gm-product-core' ) );
		}

		return null;
	}

	/**
	 * 把「一行一个字段名」解析成数组。
	 *
	 * @param string $text 文本。
	 * @return string[]
	 */
	private function parse_labels( string $text ): array {
		$lines = preg_split( '/\r\n|\r|\n/', $text ) ?: array();
		$out   = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );

			if ( '' !== $line && ! in_array( $line, $out, true ) ) {
				$out[] = $line;
			}
		}

		return $out;
	}

	/**
	 * 类型列表。
	 */
	private function render_list(): void {
		$types   = ProductTypeRegistry::sort( ProductTypeRegistry::all() );
		$service = new ProductTypeService();
		?>
		<section class="gm-panel">
			<header class="gm-panel__head">
				<strong><?php esc_html_e( 'Existing types', 'gm-product-core' ); ?></strong>
			</header>
			<div class="gm-panel__body">
				<?php if ( ! $types ) : ?>
					<p class="gm-muted"><?php esc_html_e( 'No types yet. Create one below.', 'gm-product-core' ); ?></p>
				<?php else : ?>
					<table class="gm-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Sort', 'gm-product-core' ); ?></th>
								<th><?php esc_html_e( 'Name', 'gm-product-core' ); ?></th>
								<th><?php esc_html_e( 'Key', 'gm-product-core' ); ?></th>
								<th><?php esc_html_e( 'Fields', 'gm-product-core' ); ?></th>
								<th><?php esc_html_e( 'Products', 'gm-product-core' ); ?></th>
								<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'gm-product-core' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $types as $type_key => $type ) : ?>
								<?php $summary = $service->usage_summary( (string) $type_key ); ?>
								<tr>
									<td><code><?php echo esc_html( (string) (int) ( $type['sort_order'] ?? 0 ) ); ?></code></td>
									<td><strong><?php echo esc_html( (string) $type['label'] ); ?></strong></td>
									<td><code><?php echo esc_html( (string) $type_key ); ?></code></td>
									<td>
										<?php
										$labels = array_column( ProductTypeRegistry::fields( (string) $type_key ), 'label' );
										echo esc_html( implode( ' · ', $labels ) );
										?>
									</td>
									<td><?php echo esc_html( (string) $summary['products'] ); ?></td>
									<td>
										<?php if ( 'active' === $type['status'] ) : ?>
											<span class="gm-badge gm-badge--ok"><?php esc_html_e( 'Active', 'gm-product-core' ); ?></span>
										<?php else : ?>
											<span class="gm-badge gm-badge--warn"><?php esc_html_e( 'Inactive', 'gm-product-core' ); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<a class="button button-small" href="<?php echo esc_url( $this->url( array( 'type' => (string) $type_key ) ) ); ?>">
											<?php esc_html_e( 'Edit', 'gm-product-core' ); ?>
										</a>
										<a class="button button-small" href="<?php echo esc_url( \GMProductCore\Services\URLService::product_type_link( (string) $type_key ) ); ?>" target="_blank" rel="noopener">
											<?php esc_html_e( 'Preview', 'gm-product-core' ); ?>
										</a>
										<form method="post" style="display:inline">
											<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
											<input type="hidden" name="gm_action" value="toggle_type" />
											<input type="hidden" name="gm[key]" value="<?php echo esc_attr( (string) $type_key ); ?>" />
											<button type="submit" class="button button-small">
												<?php echo 'active' === $type['status'] ? esc_html__( 'Deactivate', 'gm-product-core' ) : esc_html__( 'Activate', 'gm-product-core' ); ?>
											</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * 新建 / 编辑表单。
	 *
	 * @param string $type_key 类型 Key；空则新建。
	 */
	public function render_form( string $type_key = '' ): void {
		$type   = '' !== $type_key ? ProductTypeRegistry::get( $type_key ) : null;
		$is_new = null === $type;

		$field_text = '';

		if ( ! $is_new ) {
			$field_text = implode( "\n", array_column( ProductTypeRegistry::fields( $type_key ), 'label' ) );
		}
		?>
		<section class="gm-panel">
			<header class="gm-panel__head">
				<strong>
					<?php
					echo $is_new
						? esc_html__( 'Create a type', 'gm-product-core' )
						: esc_html__( 'Edit type', 'gm-product-core' );
					?>
				</strong>
				<?php if ( ! $is_new ) : ?>
					<a class="button button-small" href="<?php echo esc_url( \GMProductCore\Services\URLService::product_type_link( $type_key ) ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Preview', 'gm-product-core' ); ?>
					</a>
					<a class="button button-small" href="<?php echo esc_url( $this->url() ); ?>"><?php esc_html_e( 'New type', 'gm-product-core' ); ?></a>
				<?php endif; ?>
			</header>
			<div class="gm-panel__body">
				<form method="post">
					<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
					<input type="hidden" name="gm_action" value="<?php echo $is_new ? 'create_type' : 'update_type'; ?>" />

					<div class="gm-grid gm-grid--2">
						<div>
							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-label">
									<?php esc_html_e( 'Type name', 'gm-product-core' ); ?>
									<span class="gm-required">*</span>
								</label>
								<input
									type="text"
									id="gm-type-label"
									class="gm-input"
									name="gm[label]"
									value="<?php echo esc_attr( (string) ( $type['label'] ?? '' ) ); ?>"
									placeholder="<?php esc_attr_e( 'e.g. Ni-MH Battery', 'gm-product-core' ); ?>"
									required="required"
								/>
								<div class="gm-field__help"><?php esc_html_e( 'Must be unique. Shown in the product editor.', 'gm-product-core' ); ?></div>
							</div>

							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-key"><?php esc_html_e( 'Type key', 'gm-product-core' ); ?></label>
								<input
									type="text"
									id="gm-type-key"
									class="gm-input"
									name="gm[key]"
									value="<?php echo esc_attr( (string) ( $type['key'] ?? '' ) ); ?>"
									<?php echo $is_new ? 'placeholder="' . esc_attr__( 'auto from name', 'gm-product-core' ) . '"' : 'readonly="readonly"'; ?>
								/>
								<div class="gm-field__help">
									<?php
									echo $is_new
										? esc_html__( 'Optional. Leave empty to generate from the name. Permanent once created.', 'gm-product-core' )
										: esc_html__( 'Permanent: product values are stored against it.', 'gm-product-core' );
									?>
								</div>
							</div>

							<div class="gm-field">
								<label class="gm-field__label"><?php esc_html_e( 'List thumbnail (square)', 'gm-product-core' ); ?></label>
								<div class="gm-attachment" data-gm-attachment data-media-type="image">
									<input type="hidden" name="gm[hero_image_id]" value="<?php echo esc_attr( (string) (int) ( $type['hero_image_id'] ?? 0 ) ); ?>" />
									<div class="gm-attachment__preview">
										<?php
										$gm_hero_id = (int) ( $type['hero_image_id'] ?? 0 );
										echo $gm_hero_id > 0 ? wp_kses_post( (string) wp_get_attachment_image( $gm_hero_id, 'medium' ) ) : '';
										?>
									</div>
									<p>
										<button type="button" class="button gm-attachment__select"><?php esc_html_e( 'Select image', 'gm-product-core' ); ?></button>
										<button type="button" class="button-link gm-attachment__clear"><?php esc_html_e( 'Remove', 'gm-product-core' ); ?></button>
									</p>
								</div>
								<div class="gm-field__help">
									<?php esc_html_e( 'Best size: 400 × 400 px (square). Used in the Product Types list and other card grids.', 'gm-product-core' ); ?>
								</div>
							</div>

							<div class="gm-field">
								<label class="gm-field__label"><?php esc_html_e( 'Detail banner (wide)', 'gm-product-core' ); ?></label>
								<div class="gm-attachment" data-gm-attachment data-media-type="image">
									<input type="hidden" name="gm[banner_image_id]" value="<?php echo esc_attr( (string) (int) ( $type['banner_image_id'] ?? 0 ) ); ?>" />
									<div class="gm-attachment__preview">
										<?php
										$gm_banner_id = (int) ( $type['banner_image_id'] ?? 0 );
										echo $gm_banner_id > 0 ? wp_kses_post( (string) wp_get_attachment_image( $gm_banner_id, 'medium' ) ) : '';
										?>
									</div>
									<p>
										<button type="button" class="button gm-attachment__select"><?php esc_html_e( 'Select image', 'gm-product-core' ); ?></button>
										<button type="button" class="button-link gm-attachment__clear"><?php esc_html_e( 'Remove', 'gm-product-core' ); ?></button>
									</p>
								</div>
								<div class="gm-field__help">
									<?php esc_html_e( 'Best size: 1920 × 600 px (wide banner). Shown full width at the top of the product type detail page. If empty, the list thumbnail is used instead.', 'gm-product-core' ); ?>
								</div>
							</div>

							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-intro"><?php esc_html_e( 'Intro text', 'gm-product-core' ); ?></label>
								<textarea id="gm-type-intro" class="gm-input" rows="3" name="gm[intro]"><?php echo esc_textarea( (string) ( $type['intro'] ?? '' ) ); ?></textarea>
								<div class="gm-field__help"><?php esc_html_e( 'Short paragraph shown under the title, above the product list.', 'gm-product-core' ); ?></div>
							</div>

							<div class="gm-note" style="margin-bottom:14px">
								<?php esc_html_e( 'Rich text width: the frontend content area is about 1180 px wide (text column about 900 px). Design inline images at 900 px wide or less, otherwise they will be scaled down.', 'gm-product-core' ); ?>
							</div>

							<h3 class="gm-subtitle"><?php esc_html_e( 'SEO for this type page', 'gm-product-core' ); ?></h3>
							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-seo-title"><?php esc_html_e( 'SEO title', 'gm-product-core' ); ?></label>
								<input type="text" id="gm-type-seo-title" class="gm-input" name="gm[seo_title]" value="<?php echo esc_attr( (string) ( $type['seo_title'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( (string) ( $type['label'] ?? '' ) ); ?>" />
								<div class="gm-field__help"><?php esc_html_e( 'Leave empty to use the type name. Only shown on the type detail page.', 'gm-product-core' ); ?></div>
							</div>
							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-seo-desc"><?php esc_html_e( 'Meta description', 'gm-product-core' ); ?></label>
								<textarea id="gm-type-seo-desc" class="gm-input" rows="2" name="gm[seo_description]"><?php echo esc_textarea( (string) ( $type['seo_description'] ?? '' ) ); ?></textarea>
								<div class="gm-field__help"><?php esc_html_e( 'Leave empty to use the intro text. 120–155 characters recommended.', 'gm-product-core' ); ?></div>
							</div>
							<div class="gm-grid gm-grid--2">
								<div class="gm-field">
									<label class="gm-field__label" for="gm-type-seo-canonical"><?php esc_html_e( 'Canonical URL', 'gm-product-core' ); ?></label>
									<input type="text" id="gm-type-seo-canonical" class="gm-input" name="gm[seo_canonical]" value="<?php echo esc_attr( (string) ( $type['seo_canonical'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( \GMProductCore\Services\URLService::product_type_link( (string) ( $type['key'] ?? '' ) ) ); ?>" />
									<div class="gm-field__help"><?php esc_html_e( 'Must be an absolute URL. Leave empty to use the automatic link.', 'gm-product-core' ); ?></div>
								</div>
								<div class="gm-field">
									<label class="gm-field__label"><?php esc_html_e( 'Indexable', 'gm-product-core' ); ?></label>
									<input type="hidden" name="gm[seo_index]" value="0" />
									<label>
										<input type="checkbox" name="gm[seo_index]" value="1" <?php checked( ! isset( $type['seo_index'] ) || ! empty( $type['seo_index'] ) ); ?> />
										<?php esc_html_e( 'Allow search engines to index this page', 'gm-product-core' ); ?>
									</label>
								</div>
							</div>

							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-desc"><?php esc_html_e( 'Description', 'gm-product-core' ); ?></label>
								<?php
								// 富文本：类型描述会输出到类型页顶部，需要允许自定义排版。
								if ( function_exists( 'wp_editor' ) ) {
									wp_editor(
										(string) ( $type['description'] ?? '' ),
										'gmtypedesc',
										array(
											'textarea_name' => 'gm[description]',
											'textarea_rows' => 8,
											'media_buttons' => true,
											'teeny'         => false,
										)
									);
								} else {
									printf(
										'<textarea id="gm-type-desc" class="gm-input" rows="8" name="gm[description]">%s</textarea>',
										esc_textarea( (string) ( $type['description'] ?? '' ) )
									);
								}
								?>
							</div>

							<div class="gm-grid gm-grid--3">
								<div class="gm-field">
									<label class="gm-field__label" for="gm-type-sort"><?php esc_html_e( 'Sort', 'gm-product-core' ); ?></label>
									<input type="number" step="1" id="gm-type-sort" class="gm-input" name="gm[sort_order]" value="<?php echo esc_attr( (string) ( $type['sort_order'] ?? ProductTypeRegistry::next_sort_order() ) ); ?>" />
								</div>
								<div class="gm-field">
									<label class="gm-field__label" for="gm-type-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label>
									<select id="gm-type-status" class="gm-input" name="gm[status]" <?php echo $is_new ? 'disabled="disabled"' : ''; ?>>
										<option value="active" <?php selected( 'active', (string) ( $type['status'] ?? 'active' ) ); ?>><?php esc_html_e( 'Active', 'gm-product-core' ); ?></option>
										<option value="inactive" <?php selected( 'inactive', (string) ( $type['status'] ?? 'active' ) ); ?>><?php esc_html_e( 'Inactive', 'gm-product-core' ); ?></option>
									</select>
									<?php if ( $is_new ) : ?>
										<input type="hidden" name="gm[status]" value="active" />
									<?php endif; ?>
								</div>
							</div>

							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-inquiry-form"><?php esc_html_e( 'Inquiry Form', 'gm-product-core' ); ?></label>
								<select id="gm-type-inquiry-form" class="gm-input" name="gm[form_id]">
									<option value="0"><?php esc_html_e( 'Standard inquiry form (auto)', 'gm-product-core' ); ?></option>
									<?php foreach ( AssociationService::form_options() as $gm_form_id => $gm_form_label ) : ?>
										<option value="<?php echo esc_attr( (string) $gm_form_id ); ?>" <?php selected( (int) AssociationService::get_for_type( (string) ( $type['key'] ?? '' ) ), (int) $gm_form_id ); ?>>
											<?php echo esc_html( (string) $gm_form_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<div class="gm-field__help"><?php esc_html_e( 'Form shown in the Contact Us block on this Product Type page. Leave as default to use the standard inquiry form.', 'gm-product-core' ); ?></div>
							</div>
						</div>

						<div>
							<div class="gm-field">
								<label class="gm-field__label" for="gm-type-fields"><?php esc_html_e( 'Specification fields', 'gm-product-core' ); ?></label>
								<textarea
									id="gm-type-fields"
									class="gm-input"
									rows="12"
									name="gm[fields]"
									placeholder="<?php esc_attr_e( "Nominal Voltage\nCapacity\nChemistry", 'gm-product-core' ); ?>"
								><?php echo esc_textarea( $field_text ); ?></textarea>
								<div class="gm-field__help">
									<?php esc_html_e( 'One field name per line. No type, unit or required flag — every field is a single-line text input (max 220 characters) and is shown on the product page only when it has a value.', 'gm-product-core' ); ?>
								</div>
							</div>
						</div>
					</div>

					<p class="gm-actions">
						<button type="submit" class="button button-primary">
							<?php echo $is_new ? esc_html__( 'Create type', 'gm-product-core' ) : esc_html__( 'Save changes', 'gm-product-core' ); ?>
						</button>
					</p>
				</form>

				<?php if ( ! $is_new ) : ?>
					<form method="post" style="margin-top:10px" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this type? Only possible when no product uses it.', 'gm-product-core' ) ); ?>');">
						<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
						<input type="hidden" name="gm_action" value="delete_type" />
						<input type="hidden" name="gm[key]" value="<?php echo esc_attr( $type_key ); ?>" />
						<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete type', 'gm-product-core' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * 兼容旧调用：字段模板视图已并入编辑表单。
	 *
	 * @param string $type_key 类型 Key。
	 */
	public function render_template_form( string $type_key ): void {
		$this->render_form( $type_key );
	}
}
