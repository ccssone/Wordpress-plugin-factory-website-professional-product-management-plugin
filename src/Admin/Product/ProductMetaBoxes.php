<?php
/**
 * 产品编辑页 Metabox。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Product;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Services\ProductService;

defined( 'ABSPATH' ) || exit;

/**
 * 产品编辑页的各个内容面板。
 *
 * 原则（D2）：外壳是 WordPress 原生后台，内容区用 gm- 前缀组件复刻 UI 原型。
 * 本类**只负责画界面与收集输入**，所有业务规则在 ProductService 里。
 */
final class ProductMetaBoxes implements ModuleInterface {

	/**
	 * Nonce 动作。
	 */
	public const NONCE_ACTION = 'gm_product_save';

	/**
	 * Nonce 字段名。
	 */
	public const NONCE_NAME = 'gm_product_nonce';

	/**
	 * 表单字段前缀。
	 */
	public const FORM_KEY = 'gm_product';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'add_meta_boxes_gm_product', array( $this, 'add_boxes' ) );
		add_action( 'edit_form_after_title', array( $this, 'render_editor_hint' ) );
	}

	/**
	 * 内容编辑框宽度提示：方便运营按前台实际宽度设计详情图。
	 *
	 * @param \WP_Post $post 当前文章。
	 */
	public function render_editor_hint( \WP_Post $post ): void {
		if ( 'gm_product' !== $post->post_type ) {
			return;
		}

		echo '<p class="gm-field__help" style="margin:6px 0 8px">';
		esc_html_e( 'Rich text width: the frontend content area is about 1180 px wide (text column about 900 px). Design inline images at 900 px wide or less — larger images will be scaled down.', 'gm-product-core' );
		echo '</p>';
	}

	/**
	 * 注册全部 Metabox。
	 */
	public function add_boxes(): void {
		add_meta_box(
			'gm-product-core',
			__( 'Product Setup', 'gm-product-core' ),
			array( $this, 'render_core' ),
			'gm_product',
			'normal',
			'high'
		);

		add_meta_box(
			'gm-product-specs',
			__( 'Technical Specifications', 'gm-product-core' ),
			array( $this, 'render_specs' ),
			'gm_product',
			'normal',
			'high'
		);

		add_meta_box(
			'gm-product-features',
			__( 'Key Features', 'gm-product-core' ),
			array( $this, 'render_features' ),
			'gm_product',
			'normal',
			'default'
		);

		add_meta_box(
			'gm-product-media',
			__( 'Product Gallery', 'gm-product-core' ),
			array( $this, 'render_gallery' ),
			'gm_product',
			'normal',
			'default'
		);

		add_meta_box(
			'gm-product-datasheets',
			__( 'Datasheets', 'gm-product-core' ),
			array( $this, 'render_datasheets' ),
			'gm_product',
			'normal',
			'default'
		);

		add_meta_box(
			'gm-product-relations',
			__( 'Related Content', 'gm-product-core' ),
			array( $this, 'render_relations' ),
			'gm_product',
			'normal',
			'default'
		);

		add_meta_box(
			'gm-product-seo',
			__( 'SEO', 'gm-product-core' ),
			array( $this, 'render_seo' ),
			'gm_product',
			'normal',
			'default'
		);

		add_meta_box(
			'gm-product-key',
			__( 'Product Key', 'gm-product-core' ),
			array( $this, 'render_product_key' ),
			'gm_product',
			'side',
			'high'
		);

		add_meta_box(
			'gm-product-cta',
			__( 'Page Buttons', 'gm-product-core' ),
			array( $this, 'render_cta' ),
			'gm_product',
			'side',
			'default'
		);
	}

	// ── 面板 ─────────────────────────────────────────────

	/**
	 * 基本信息与价格。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_core( \WP_Post $post ): void {
		$service = new ProductService();
		$form    = $service->get_form_data( $post->ID );
		$choices = $service->get_type_choices( $form['type'] );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="gm-grid gm-grid--2">
			<div>
				<?php
				$this->text_row(
					'model',
					__( 'Model', 'gm-product-core' ),
					$form['model'],
					__( 'Shown next to the product title.', 'gm-product-core' )
				);
				?>
				<div class="gm-field">
					<label class="gm-field__label" for="gm-product-type">
						<?php esc_html_e( 'Product Type', 'gm-product-core' ); ?>
						<span class="gm-required">*</span>
					</label>
					<select id="gm-product-type" name="<?php echo esc_attr( self::FORM_KEY ); ?>[type]" class="gm-input">
						<?php foreach ( $choices as $type_key => $type ) : ?>
							<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( $form['type'], $type_key ); ?>>
								<?php echo esc_html( (string) $type['label'] ); ?>
								<?php echo 'active' === $type['status'] ? '' : ' ' . esc_html__( '(inactive)', 'gm-product-core' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="gm-field__help">
						<?php esc_html_e( 'The type decides which specification fields are available.', 'gm-product-core' ); ?>
					</div>
				</div>
				<div class="gm-field">
					<label class="gm-switch-row">
						<span>
							<b><?php esc_html_e( 'Show price on frontend', 'gm-product-core' ); ?></b>
							<span class="gm-field__help"><?php esc_html_e( 'Reference price only. No cart, no stock, no checkout.', 'gm-product-core' ); ?></span>
						</span>
						<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[price_visible]" value="0" />
						<input type="checkbox" name="<?php echo esc_attr( self::FORM_KEY ); ?>[price_visible]" value="1" <?php checked( (bool) $form['price']['visible'] ); ?> />
					</label>
				</div>
			</div>
			<div>
				<?php
				$this->text_row( 'language', __( 'Language', 'gm-product-core' ), (string) $form['language'], __( 'e.g. en, zh-CN. Managed by this plugin.', 'gm-product-core' ) );
				?>
				<div class="gm-grid gm-grid--2">
					<?php
					$this->text_row( 'price', __( 'Reference Price', 'gm-product-core' ), (string) $form['price']['value'], '' );
					$this->text_row( 'currency', __( 'Currency', 'gm-product-core' ), (string) $form['price']['currency'], __( 'ISO 4217, e.g. USD', 'gm-product-core' ) );
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * 动态技术参数。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_specs( \WP_Post $post ): void {
		/*
		 * 字段名必须带上 Product Type Key：`gm_product[field_values_by_type][<type>][<field>]`。
		 *
		 * 这里会把**所有类型**的字段组都渲染出来（切换类型时由 JS 显示/隐藏，不再请求服务器），
		 * 而不同模板会引用同一个字段（如 nominal_voltage、capacity 同时属于 cell 与 battery_pack）。
		 * 如果按 `gm_product[field_values][<field>]` 命名，同一字段名在表单里会出现多次；
		 * PHP 解析 POST 时**后面的覆盖前面的**，隐藏类型里的空输入会把当前类型填好的值冲成空，
		 * 表现为「参数填了、发布后没进数据库」。所以按类型分组命名，保存时只取当前类型那一组。
		 *
		 * 见 ProductSaveHandler::submitted_field_values()。
		 */
		$service = new ProductService();
		$form    = $service->get_form_data( $post->ID );
		$types   = $service->get_type_choices( $form['type'] );

		if ( ! $types ) {
			echo '<p class="gm-muted">' . esc_html__( 'Create a Product Type first.', 'gm-product-core' ) . '</p>';

			return;
		}

		$current = '' !== $form['type'] ? $form['type'] : (string) array_key_first( $types );
		?>
		<p class="gm-field__help">
			<?php esc_html_e( 'Fields belong to the selected Product Type. Every field is a single-line text input (max 220 characters). Empty fields are not shown on the frontend.', 'gm-product-core' ); ?>
		</p>

		<div class="gm-spec-groups" data-gm-spec-groups>
			<?php foreach ( $types as $type_key => $type ) : ?>
				<?php
				$fields = \GMProductCore\Fields\ProductTypeRegistry::fields( (string) $type_key );

				if ( ! $fields ) {
					continue;
				}
				?>
				<div class="gm-spec-group" data-gm-type="<?php echo esc_attr( (string) $type_key ); ?>"<?php echo (string) $type_key === $current ? '' : ' hidden="hidden"'; ?>>
					<table class="gm-table gm-spec-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Field', 'gm-product-core' ); ?></th>
								<th><?php esc_html_e( 'Value', 'gm-product-core' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $fields as $field ) : ?>
								<tr>
									<td>
										<strong><?php echo esc_html( $field['label'] ); ?></strong>
										<div class="gm-field__help"><code><?php echo esc_html( $field['key'] ); ?></code></div>
									</td>
									<td>
										<input
											type="text"
											class="gm-input"
											maxlength="220"
											name="<?php echo esc_attr( self::FORM_KEY ); ?>[field_values_by_type][<?php echo esc_attr( (string) $type_key ); ?>][<?php echo esc_attr( $field['key'] ); ?>]"
											value="<?php echo esc_attr( (string) ( $form['field_values'][ $field['key'] ]['value'] ?? '' ) ); ?>"
										/>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * 卖点列表。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_features( \WP_Post $post ): void {
		$form     = ( new ProductService() )->get_form_data( $post->ID );
		$features = $form['features'];

		if ( ! $features ) {
			$features = array( '' );
		}
		?>
		<div class="gm-repeater" data-gm-repeater="features">
			<?php foreach ( $features as $feature ) : ?>
				<div class="gm-repeater__row">
					<input type="text" class="gm-input" name="<?php echo esc_attr( self::FORM_KEY ); ?>[features][]" value="<?php echo esc_attr( (string) $feature ); ?>" />
					<button type="button" class="button gm-repeater__remove" aria-label="<?php esc_attr_e( 'Remove', 'gm-product-core' ); ?>">&times;</button>
				</div>
			<?php endforeach; ?>
		</div>
		<p>
			<button type="button" class="button gm-repeater__add" data-target="features">
				<?php esc_html_e( '+ Add feature', 'gm-product-core' ); ?>
			</button>
		</p>
		<?php
	}

	/**
	 * 产品图库。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_gallery( \WP_Post $post ): void {
		$form = ( new ProductService() )->get_form_data( $post->ID );
		$ids  = $form['gallery_ids'];
		?>
		<div class="gm-media" data-gm-media="gallery">
			<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[gallery_ids]" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
			<div class="gm-media__preview">
				<?php foreach ( $ids as $attachment_id ) : ?>
					<figure class="gm-media__item" data-id="<?php echo esc_attr( (string) $attachment_id ); ?>">
						<?php
						$thumb = function_exists( 'wp_get_attachment_image' )
							? wp_get_attachment_image( $attachment_id, 'thumbnail' )
							: '';
						echo $thumb ? wp_kses_post( $thumb ) : '<span class="gm-media__placeholder">#' . esc_html( (string) $attachment_id ) . '</span>';
						?>
						<button type="button" class="gm-media__remove" aria-label="<?php esc_attr_e( 'Remove', 'gm-product-core' ); ?>">&times;</button>
					</figure>
				<?php endforeach; ?>
			</div>
			<p>
				<button type="button" class="button gm-media__select"><?php esc_html_e( 'Select images', 'gm-product-core' ); ?></button>
				<button type="button" class="button-link gm-media__clear"><?php esc_html_e( 'Clear all', 'gm-product-core' ); ?></button>
			</p>
		</div>
		<p class="gm-field__help"><?php esc_html_e( 'Best size: 800 × 800 px (square). Order is preserved; the first image is used as the gallery cover and as the card thumbnail.', 'gm-product-core' ); ?></p>
		<?php
	}

	/**
	 * 规格书列表。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_datasheets( \WP_Post $post ): void {
		$form = ( new ProductService() )->get_form_data( $post->ID );
		$rows = $form['datasheets'];
		?>
		<table class="gm-table gm-datasheet-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'File', 'gm-product-core' ); ?></th>
					<th><?php esc_html_e( 'Display title', 'gm-product-core' ); ?></th>
					<th><?php esc_html_e( 'Version', 'gm-product-core' ); ?></th>
					<th><?php esc_html_e( 'Language', 'gm-product-core' ); ?></th>
					<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody class="gm-datasheet-rows">
				<?php foreach ( $rows as $row ) : ?>
					<tr class="gm-datasheet-row">
						<td>
							<code class="gm-datasheet-filename"><?php echo esc_html( (string) $row['filename'] ); ?></code>
							<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[datasheets][attachment_id][]" value="<?php echo esc_attr( (string) $row['attachment_id'] ); ?>" />
							<button type="button" class="button-link gm-datasheet-pick"><?php esc_html_e( 'Replace', 'gm-product-core' ); ?></button>
						</td>
						<td><input type="text" class="gm-input" name="<?php echo esc_attr( self::FORM_KEY ); ?>[datasheets][title][]" value="<?php echo esc_attr( (string) $row['title'] ); ?>" /></td>
						<td><input type="text" class="gm-input" size="6" name="<?php echo esc_attr( self::FORM_KEY ); ?>[datasheets][version][]" value="<?php echo esc_attr( (string) $row['version'] ); ?>" /></td>
						<td><input type="text" class="gm-input" size="6" name="<?php echo esc_attr( self::FORM_KEY ); ?>[datasheets][language][]" value="<?php echo esc_attr( (string) $row['language'] ); ?>" /></td>
						<td>
							<select class="gm-input" name="<?php echo esc_attr( self::FORM_KEY ); ?>[datasheets][status][]">
								<option value="active" <?php selected( 'active', (string) $row['status'] ); ?>><?php esc_html_e( 'Active', 'gm-product-core' ); ?></option>
								<option value="archived" <?php selected( 'archived', (string) $row['status'] ); ?>><?php esc_html_e( 'Archived', 'gm-product-core' ); ?></option>
							</select>
						</td>
						<td><button type="button" class="button-link gm-datasheet-remove" aria-label="<?php esc_attr_e( 'Remove', 'gm-product-core' ); ?>">&times;</button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			<button type="button" class="button gm-datasheet-add"><?php esc_html_e( '+ Add datasheet (PDF)', 'gm-product-core' ); ?></button>
		</p>
		<p class="gm-field__help">
			<?php esc_html_e( 'Files live in the Media Library. Multiple versions and languages are allowed; only active ones are shown on the frontend.', 'gm-product-core' ); ?>
		</p>
		<?php
	}

	/**
	 * 关联内容。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_relations( \WP_Post $post ): void {
		$form = ( new ProductService() )->get_form_data( $post->ID );

		$map = array(
			'certificate' => array( 'gm_certificate', __( 'Certificates', 'gm-product-core' ) ),
			'application' => array( 'gm_application', __( 'Applications', 'gm-product-core' ) ),
			'service'     => array( 'gm_service', __( 'Services', 'gm-product-core' ) ),
			'faq'         => array( 'gm_faq', __( 'FAQs', 'gm-product-core' ) ),
		);

		echo '<p class="gm-field__help">' . esc_html__( 'Certificates and FAQs can also match automatically by Product Type; those are not stored here and cannot be removed.', 'gm-product-core' ) . '</p>';

		foreach ( $map as $relation_type => $config ) {
			list( $post_type, $label ) = $config;

			$options = get_posts(
				array(
					'post_type'      => $post_type,
					'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
					'posts_per_page' => 200,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);

			$selected = array_map( 'intval', (array) ( $form['relations'][ $relation_type ] ?? array() ) );
			?>
			<div class="gm-field">
				<label class="gm-field__label" for="gm-rel-<?php echo esc_attr( $relation_type ); ?>"><?php echo esc_html( $label ); ?></label>
				<select
					id="gm-rel-<?php echo esc_attr( $relation_type ); ?>"
					name="<?php echo esc_attr( self::FORM_KEY ); ?>[relations][<?php echo esc_attr( $relation_type ); ?>][]"
					multiple
					size="<?php echo esc_attr( (string) min( 6, max( 3, count( $options ) ) ) ); ?>"
					class="gm-input"
				>
					<?php foreach ( (array) $options as $option ) : ?>
						<option value="<?php echo esc_attr( (string) $option->ID ); ?>" <?php echo in_array( (int) $option->ID, $selected, true ) ? 'selected="selected"' : ''; ?>>
							<?php echo esc_html( $option->post_title ); ?>
							<?php echo 'publish' === $option->post_status ? '' : ' — ' . esc_html__( '(draft)', 'gm-product-core' ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<?php
		}
	}

	/**
	 * SEO。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_seo( \WP_Post $post ): void {
		$form = ( new ProductService() )->get_form_data( $post->ID );
		$seo  = $form['seo'];
		?>
		<?php $this->text_row( 'seo[title]', __( 'SEO Title', 'gm-product-core' ), (string) $seo['title'], '' ); ?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-seo-description"><?php esc_html_e( 'Meta Description', 'gm-product-core' ); ?></label>
			<textarea id="gm-seo-description" class="gm-input" rows="3" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][description]"><?php echo esc_textarea( (string) $seo['description'] ); ?></textarea>
		</div>
		<?php $this->text_row( 'seo[canonical]', __( 'Canonical URL', 'gm-product-core' ), (string) $seo['canonical'], '' ); ?>
		<div class="gm-field">
			<label class="gm-switch-row">
				<span><b><?php esc_html_e( 'Allow search engines to index', 'gm-product-core' ); ?></b></span>
				<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][index]" value="0" />
				<input type="checkbox" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][index]" value="1" <?php checked( (bool) $seo['robots']['index'] ); ?> />
			</label>
			<label class="gm-switch-row">
				<span><b><?php esc_html_e( 'Follow links', 'gm-product-core' ); ?></b></span>
				<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][follow]" value="0" />
				<input type="checkbox" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][follow]" value="1" <?php checked( (bool) $seo['robots']['follow'] ); ?> />
			</label>
		</div>
		<p class="gm-field__help"><?php esc_html_e( 'If a supported SEO plugin is active, these values are handed to it instead of being printed twice.', 'gm-product-core' ); ?></p>
		<?php
	}

	/**
	 * Product Key：产品信息模块标题前缀。
	 *
	 * 为空时回退到「品牌 + 产品类型 + 型号」。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_product_key( \WP_Post $post ): void {
		$form = ( new ProductService() )->get_form_data( $post->ID );
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-product-key"><?php esc_html_e( 'Product Key', 'gm-product-core' ); ?></label>
			<input
				type="text"
				id="gm-product-key"
				class="gm-input"
				maxlength="120"
				name="<?php echo esc_attr( self::FORM_KEY ); ?>[product_key]"
				value="<?php echo esc_attr( (string) $form['product_key'] ); ?>"
				placeholder="<?php esc_attr_e( 'e.g. 9V Alkaline Battery', 'gm-product-core' ); ?>"
			/>
			<div class="gm-field__help">
				<?php esc_html_e( 'Used as the prefix of the five product information modules. Example: 9V Alkaline Battery → “9V Alkaline Battery Technical Specifications”. Leave empty to use brand + product type + model.', 'gm-product-core' ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * 页面按钮。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_cta( \WP_Post $post ): void {
		$form = ( new ProductService() )->get_form_data( $post->ID );
		$cta  = $form['cta'];

		$labels = array(
			'datasheet'              => __( 'Datasheet button', 'gm-product-core' ),
			'technical_consultation' => __( 'Technical support button', 'gm-product-core' ),
		);
		?>
		<div class="gm-note" style="margin-bottom:14px">
			<?php esc_html_e( 'The inquiry button is always shown: “Request a Quote”, or “Request Discounts” when the sample price is visible. It opens the inquiry form configured for this product.', 'gm-product-core' ); ?>
		</div>
		<?php foreach ( $labels as $key => $label ) : ?>
			<div class="gm-field">
				<label class="gm-field__label"><?php echo esc_html( $label ); ?></label>
				<input type="text" class="gm-input" name="<?php echo esc_attr( self::FORM_KEY ); ?>[cta][<?php echo esc_attr( $key ); ?>][label]" value="<?php echo esc_attr( (string) ( $cta[ $key ]['label'] ?? '' ) ); ?>" />
				<?php if ( 'datasheet' !== $key ) : ?>
					<input type="text" class="gm-input" placeholder="<?php esc_attr_e( 'URL', 'gm-product-core' ); ?>" name="<?php echo esc_attr( self::FORM_KEY ); ?>[cta][<?php echo esc_attr( $key ); ?>][url]" value="<?php echo esc_attr( (string) ( $cta[ $key ]['url'] ?? '' ) ); ?>" />
					<div class="gm-field__help"><?php esc_html_e( 'Leave empty to hide this button.', 'gm-product-core' ); ?></div>
				<?php endif; ?>
				<label class="gm-switch-row">
					<span><?php esc_html_e( 'Enabled', 'gm-product-core' ); ?></span>
					<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[cta][<?php echo esc_attr( $key ); ?>][enabled]" value="0" />
					<input type="checkbox" name="<?php echo esc_attr( self::FORM_KEY ); ?>[cta][<?php echo esc_attr( $key ); ?>][enabled]" value="1" <?php checked( ! empty( $cta[ $key ]['enabled'] ) ); ?> />
				</label>
			</div>
		<?php endforeach; ?>
		<?php
	}

	// ── 小工具 ───────────────────────────────────────────

	/**
	 * 单行文本控件。
	 *
	 * @param string $name  字段名（不含表单前缀）。
	 * @param string $label 标签。
	 * @param string $value 值。
	 * @param string $help  说明。
	 */
	private function text_row( string $name, string $label, string $value, string $help ): void {
		// 支持嵌套键：'seo[title]' => 'gm_product[seo][title]'
		$nested     = str_replace( '[', '][', $name );
		$field_name = self::FORM_KEY . '[' . $nested . ']';
		$field_id   = 'gm-' . str_replace( array( '[', ']', '_' ), '-', $name );
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="text" id="<?php echo esc_attr( $field_id ); ?>" class="gm-input" name="<?php echo esc_attr( $field_name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
			<?php if ( '' !== $help ) : ?>
				<div class="gm-field__help"><?php echo esc_html( $help ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}
}
