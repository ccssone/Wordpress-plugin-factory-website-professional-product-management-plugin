<?php
/**
 * Certificate / Application / Service / FAQ 的 Metabox。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Content;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Services\ApplicationService;
use GMProductCore\Services\CertificateService;
use GMProductCore\Services\FaqService;
use GMProductCore\Services\ServiceService;

defined( 'ABSPATH' ) || exit;

/**
 * 四个内容对象的编辑面板。
 *
 * 合并在一个类里而不是拆四个：它们的 Nonce、能力检查、字段渲染、
 * 关联产品选择器完全一致，拆开只会让同一处 bug 要改四遍。
 * 差异集中在 `add_boxes()` 与 `render_*` 的分支里。
 */
final class ContentMetaBoxes implements ModuleInterface {

	/**
	 * Nonce 动作。
	 */
	public const NONCE_ACTION = 'gm_content_save';

	/**
	 * Nonce 字段。
	 */
	public const NONCE_NAME = 'gm_content_nonce';

	/**
	 * 表单字段前缀。
	 */
	public const FORM_KEY = 'gm_content';

	/**
	 * 支持的内容类型。
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		return array( 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' );
	}

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		foreach ( self::post_types() as $post_type ) {
			add_action( 'add_meta_boxes_' . $post_type, array( $this, 'add_boxes' ) );
		}

		add_action( 'add_meta_boxes_gm_faq', array( $this, 'add_faq_category_box' ) );
		add_action( 'save_post_gm_faq', array( $this, 'save_faq_category' ), 20, 2 );
	}

	/**
	 * FAQ 分类选择框（侧栏）。
	 */
	public function add_faq_category_box(): void {
		if ( ! taxonomy_exists( 'gm_faq_category' ) ) {
			return;
		}

		add_meta_box(
			'gm_core_faq_category',
			__( 'FAQ Category', 'gm-product-core' ),
			array( $this, 'render_faq_category_box' ),
			'gm_faq',
			'side',
			'default'
		);
	}

	/**
	 * 渲染 FAQ 分类选择框。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_faq_category_box( \WP_Post $post ): void {
		$terms   = get_terms( array( 'taxonomy' => 'gm_faq_category', 'hide_empty' => false ) );
		$current = wp_get_object_terms( (int) $post->ID, 'gm_faq_category', array( 'fields' => 'ids' ) );
		$current = is_array( $current ) ? array_map( 'intval', $current ) : array();

		wp_nonce_field( 'gm_core_faq_category', 'gm_faq_category_nonce' );

		if ( ! $terms || is_wp_error( $terms ) ) {
			echo '<p class="gm-muted">' . esc_html__( 'No FAQ categories yet. Create one under FAQ → FAQ Categories.', 'gm-product-core' ) . '</p>';

			return;
		}

		echo '<ul style="margin:0">';

		foreach ( $terms as $term ) {
			printf(
				'<li><label><input type="checkbox" name="gm_faq_category[]" value="%1$d" %2$s /> %3$s</label></li>',
				(int) $term->term_id,
				checked( in_array( (int) $term->term_id, $current, true ), true, false ),
				esc_html( (string) $term->name )
			);
		}

		echo '</ul>';
		echo '<p class="description">' . esc_html__( 'Used to group questions on the FAQ archive page.', 'gm-product-core' ) . '</p>';
	}

	/**
	 * 保存 FAQ 分类。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章。
	 */
	public function save_faq_category( int $post_id, \WP_Post $post ): void {
		unset( $post );

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST['gm_faq_category_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['gm_faq_category_nonce'] ) ), 'gm_core_faq_category' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$ids = isset( $_POST['gm_faq_category'] ) && is_array( $_POST['gm_faq_category'] )
			? array_map( 'absint', wp_unslash( $_POST['gm_faq_category'] ) )
			: array();

		wp_set_object_terms( $post_id, $ids, 'gm_faq_category' );
	}

	/**
	 * 注册当前内容类型的 Metabox。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function add_boxes( \WP_Post $post ): void {
		$type = $post->post_type;

		add_meta_box(
			'gm-content-main',
			__( 'Details', 'gm-product-core' ),
			array( $this, 'render_main' ),
			$type,
			'normal',
			'high'
		);

		if ( 'gm_application' === $type ) {
			add_meta_box(
				'gm-content-voltage',
				__( 'Recommended battery voltages', 'gm-product-core' ),
				array( $this, 'render_voltages' ),
				$type,
				'normal',
				'default'
			);
		}

		if ( 'gm_service' === $type ) {
			add_meta_box(
				'gm-content-items',
				__( 'Service items', 'gm-product-core' ),
				array( $this, 'render_service_items' ),
				$type,
				'normal',
				'default'
			);
		}

		add_meta_box(
			'gm-content-relations',
			__( 'Related products', 'gm-product-core' ),
			array( $this, 'render_relations' ),
			$type,
			'normal',
			'default'
		);

		// FAQ 没有独立详情页，因此不提供 SEO 字段。
		if ( 'gm_faq' !== $type ) {
			add_meta_box(
				'gm-content-seo',
				__( 'SEO', 'gm-product-core' ),
				array( $this, 'render_seo' ),
				$type,
				'normal',
				'default'
			);
		}
	}

	// ── 面板 ─────────────────────────────────────────────

	/**
	 * 主面板（按类型分支）。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_main( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$form = $this->get_form_data( $post );

		switch ( $post->post_type ) {
			case 'gm_certificate':
				$this->render_certificate_main( $form );
				break;

			case 'gm_application':
				$this->render_application_main( $form );
				break;

			case 'gm_service':
				$this->render_service_main( $form );
				break;

			case 'gm_faq':
				$this->render_faq_main( $form );
				break;
		}

		// 四类内容共用：前台排序字段（从低到高）。
		$this->number_row(
			'sort_order',
			__( 'Sort order', 'gm-product-core' ),
			(string) (int) ( $form['sort_order'] ?? 0 ),
			__( 'Lower numbers come first on the frontend. 0 falls back to the default order (newest first). Leave room between values (10, 20, 30) if you may insert items later.', 'gm-product-core' )
		);
	}

	/**
	 * 认证主面板。
	 *
	 * @param array<string,mixed> $form 表单数据。
	 */
	private function render_certificate_main( array $form ): void {
		?>
		<div class="gm-grid gm-grid--2">
			<div>
				<?php
				$this->text_row( 'number', __( 'Certificate number', 'gm-product-core' ), (string) $form['number'], '' );
				$this->text_row( 'issuer', __( 'Issuing body', 'gm-product-core' ), (string) $form['issuer'], '' );
				$this->text_row( 'issue_date', __( 'Issue date', 'gm-product-core' ), (string) $form['issue_date'], __( 'YYYY-MM-DD', 'gm-product-core' ) );
				$this->text_row( 'expiry_date', __( 'Expiry date', 'gm-product-core' ), (string) $form['expiry_date'], __( 'Internal only, never shown on the frontend.', 'gm-product-core' ) );
				?>
			</div>
			<div>
				<?php
				$this->media_row( 'icon_id', __( 'Certificate icon', 'gm-product-core' ), (int) $form['icon_id'], __( 'Best size: 200 × 200 px (square). Shown in certificate cards.', 'gm-product-core' ) );
				$this->media_row( 'image_id', __( 'Certificate image', 'gm-product-core' ), (int) $form['image_id'], __( 'Best size: 800 × 1130 px (A4 portrait). Shown on the certificate detail page.', 'gm-product-core' ) );
				$this->media_row( 'pdf_id', __( 'Certificate PDF', 'gm-product-core' ), (int) $form['pdf_id'], __( 'Optional PDF for preview / download. Keep under 10 MB.', 'gm-product-core' ), 'application/pdf' );
				?>
			</div>
		</div>
		<?php
		$this->type_targets_row( (array) $form['type_targets'] );
	}

	/**
	 * 应用主面板。
	 *
	 * @param array<string,mixed> $form 表单数据。
	 */
	private function render_application_main( array $form ): void {
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-content-application-summary"><?php esc_html_e( 'Summary (short description)', 'gm-product-core' ); ?></label>
			<textarea id="gm-content-application-summary" class="gm-input" rows="3" name="<?php echo esc_attr( self::FORM_KEY ); ?>[summary]"><?php echo esc_textarea( (string) ( $form['summary'] ?? '' ) ); ?></textarea>
			<div class="gm-field__help"><?php esc_html_e( 'Shown on the homepage “Battery Application Solutions” cards, the application list and the application page intro. Keep it to one or two sentences (about 120 characters). Leave empty to fall back to the WordPress excerpt, then the start of the content.', 'gm-product-core' ); ?></div>
		</div>
		<?php
		$this->media_row( 'icon_id', __( 'Application icon', 'gm-product-core' ), (int) $form['icon_id'], __( 'Applications are shown as icon + name.', 'gm-product-core' ) );
		?>
		<div class="gm-field">
			<label class="gm-field__label"><?php esc_html_e( 'Recommended battery types', 'gm-product-core' ); ?></label>
			<div class="gm-repeater" data-gm-repeater="<?php echo esc_attr( self::FORM_KEY ); ?>_types">
				<?php
				$types = $form['battery_types'];

				if ( ! $types ) {
					$types = array( '' );
				}

				foreach ( $types as $type ) :
					?>
					<div class="gm-repeater__row">
						<input type="text" class="gm-input" name="<?php echo esc_attr( self::FORM_KEY ); ?>[battery_types][]" value="<?php echo esc_attr( (string) $type ); ?>" />
						<button type="button" class="button gm-repeater__remove" aria-label="<?php esc_attr_e( 'Remove', 'gm-product-core' ); ?>">&times;</button>
					</div>
				<?php endforeach; ?>
			</div>
			<p>
				<button type="button" class="button gm-repeater__add" data-target="<?php echo esc_attr( self::FORM_KEY ); ?>_types">
					<?php esc_html_e( '+ Add type', 'gm-product-core' ); ?>
				</button>
			</p>
			<div class="gm-field__help"><?php esc_html_e( 'Free text. No fixed option list — type anything (e.g. Alkaline coin cell, Li-Mn pouch).', 'gm-product-core' ); ?></div>
		</div>
		<?php
	}

	/**
	 * 应用电压面板。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_voltages( \WP_Post $post ): void {
		$form    = $this->get_form_data( $post );
		$voltages = $form['voltages'];

		if ( ! $voltages ) {
			$voltages = array( '' );
		}
		?>
		<div class="gm-repeater" data-gm-repeater="<?php echo esc_attr( self::FORM_KEY ); ?>_voltages">
			<?php foreach ( $voltages as $voltage ) : ?>
				<div class="gm-repeater__row">
					<input type="text" class="gm-input" name="<?php echo esc_attr( self::FORM_KEY ); ?>[voltages][]" value="<?php echo esc_attr( (string) $voltage ); ?>" />
					<button type="button" class="button gm-repeater__remove" aria-label="<?php esc_attr_e( 'Remove', 'gm-product-core' ); ?>">&times;</button>
				</div>
			<?php endforeach; ?>
		</div>
		<p>
			<button type="button" class="button gm-repeater__add" data-target="<?php echo esc_attr( self::FORM_KEY ); ?>_voltages">
				<?php esc_html_e( '+ Add voltage', 'gm-product-core' ); ?>
			</button>
		</p>
		<p class="gm-field__help"><?php esc_html_e( 'Free text (e.g. 1.5V, 3.0V). Independent from the battery types list — no pairing is expressed.', 'gm-product-core' ); ?></p>
		<?php
	}

	/**
	 * 服务主面板。
	 *
	 * @param array<string,mixed> $form 表单数据。
	 */
	private function render_service_main( array $form ): void {
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-content-service-summary"><?php esc_html_e( 'Summary (short description)', 'gm-product-core' ); ?></label>
			<textarea id="gm-content-service-summary" class="gm-input" rows="3" name="<?php echo esc_attr( self::FORM_KEY ); ?>[summary]"><?php echo esc_textarea( (string) ( $form['summary'] ?? '' ) ); ?></textarea>
			<div class="gm-field__help"><?php esc_html_e( 'Shown on the customization/service cards and the service page intro. Keep it to one or two sentences (about 120 characters). Leave empty to fall back to the WordPress excerpt, then the start of the content.', 'gm-product-core' ); ?></div>
		</div>
		<?php
		$this->media_row( 'icon_id', __( 'Service icon', 'gm-product-core' ), (int) $form['icon_id'], __( 'Shown as icon + name + short description.', 'gm-product-core' ) );
	}

	/**
	 * 服务内容面板。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_service_items( \WP_Post $post ): void {
		$form  = $this->get_form_data( $post );
		$items = $form['items'];

		if ( ! $items ) {
			$items = array( array( 'label' => '' ) );
		}
		?>
		<div class="gm-repeater" data-gm-repeater="<?php echo esc_attr( self::FORM_KEY ); ?>_items">
			<?php foreach ( $items as $item ) : ?>
				<div class="gm-repeater__row">
					<input type="text" class="gm-input" name="<?php echo esc_attr( self::FORM_KEY ); ?>[items][]" value="<?php echo esc_attr( (string) ( $item['label'] ?? '' ) ); ?>" />
					<button type="button" class="button gm-repeater__remove" aria-label="<?php esc_attr_e( 'Remove', 'gm-product-core' ); ?>">&times;</button>
				</div>
			<?php endforeach; ?>
		</div>
		<p>
			<button type="button" class="button gm-repeater__add" data-target="<?php echo esc_attr( self::FORM_KEY ); ?>_items">
				<?php esc_html_e( '+ Add item', 'gm-product-core' ); ?>
			</button>
		</p>
		<p class="gm-field__help"><?php esc_html_e( 'Free text, ordered. The order here is the order on the frontend.', 'gm-product-core' ); ?></p>
		<?php
	}

	/**
	 * FAQ 主面板。
	 *
	 * @param array<string,mixed> $form 表单数据。
	 */
	private function render_faq_main( array $form ): void {
		echo '<p class="gm-field__help">';
		esc_html_e( '题 = 标题，答案 = 正文或摘要。Answer: use the title for the question, and either the content editor or the excerpt field for the answer. Only the question and answer are shown on the frontend — FAQ has no detail page.', 'gm-product-core' );
		echo '</p>';

		$this->type_targets_row( (array) $form['type_targets'] );

		// 关联产品分组。
		$groups = get_terms(
			array(
				'taxonomy'   => 'gm_product_group',
				'hide_empty' => false,
			)
		);

		$selected = array_map( 'intval', (array) ( $form['group_targets'] ?? array() ) );
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-faq-groups"><?php esc_html_e( 'Related product groups', 'gm-product-core' ); ?></label>
			<?php if ( ! is_array( $groups ) || ! $groups ) : ?>
				<p class="gm-muted"><?php esc_html_e( 'No product groups yet.', 'gm-product-core' ); ?></p>
			<?php else : ?>
				<select id="gm-faq-groups" class="gm-input" multiple size="<?php echo esc_attr( (string) min( 8, max( 3, count( $groups ) ) ) ); ?>" name="<?php echo esc_attr( self::FORM_KEY ); ?>[group_targets][]">
					<?php foreach ( $groups as $group ) : ?>
						<option value="<?php echo esc_attr( (string) $group->term_id ); ?>" <?php echo in_array( (int) $group->term_id, $selected, true ) ? 'selected="selected"' : ''; ?>>
							<?php echo esc_html( (string) $group->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
		</div>
		<?php

		if ( ! empty( $form['is_generic'] ) ) {
			echo '<p class="gm-badge gm-badge--ok">' . esc_html__( 'Generic FAQ: not linked to any product, shown on the FAQ page only.', 'gm-product-core' ) . '</p>';
		}
	}

	/**
	 * 关联产品面板。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_relations( \WP_Post $post ): void {
		$form     = $this->get_form_data( $post );
		$products = get_posts(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$selected = array_map( 'intval', (array) $form['product_targets'] );
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-content-products"><?php esc_html_e( 'Manually linked products', 'gm-product-core' ); ?></label>
			<select id="gm-content-products" class="gm-input" multiple size="<?php echo esc_attr( (string) min( 8, max( 3, count( $products ) ) ) ); ?>" name="<?php echo esc_attr( self::FORM_KEY ); ?>[product_targets][]">
				<?php foreach ( (array) $products as $product ) : ?>
					<option value="<?php echo esc_attr( (string) $product->ID ); ?>" <?php echo in_array( (int) $product->ID, $selected, true ) ? 'selected="selected"' : ''; ?>>
						<?php echo esc_html( $product->post_title ); ?>
						<?php echo 'publish' === $product->post_status ? '' : ' — ' . esc_html__( '(draft)', 'gm-product-core' ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<div class="gm-field__help"><?php esc_html_e( 'These become manual relations on the product side. Removing one here also removes it from the product.', 'gm-product-core' ); ?></div>
		</div>
		<?php
		$affected = (array) ( $form['affected'] ?? array() );

		if ( ! $affected ) {
			return;
		}
		?>
		<div class="gm-field">
			<label class="gm-field__label"><?php esc_html_e( 'Also matched automatically', 'gm-product-core' ); ?></label>
			<table class="gm-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Product', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Source', 'gm-product-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $affected as $row ) : ?>
						<?php
						$product = get_post( (int) $row['product_id'] );

						if ( ! $product instanceof \WP_Post ) {
							continue;
						}

						$sources = array();

						if ( in_array( 'manual', $row['sources'], true ) ) {
							$sources[] = __( 'Manual', 'gm-product-core' );
						}

						if ( in_array( 'product_type', $row['sources'], true ) ) {
							$type = '' !== $row['type_key'] ? ProductTypeRegistry::get( $row['type_key'] ) : null;

							$sources[] = sprintf(
								/* translators: %s: 类型名称 */
								__( 'Product Type: %s', 'gm-product-core' ),
								$type ? (string) $type['label'] : $row['type_key']
							);
						}
						?>
						<tr>
							<td><?php echo esc_html( $product->post_title ); ?></td>
							<td><?php echo esc_html( implode( ' + ', $sources ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="gm-field__help"><?php esc_html_e( 'Product Type matches cannot be removed here — change the type targets or the product type instead.', 'gm-product-core' ); ?></div>
		</div>
		<?php
	}

	/**
	 * SEO 面板。
	 *
	 * @param \WP_Post $post 文章。
	 */
	public function render_seo( \WP_Post $post ): void {
		$form = $this->get_form_data( $post );
		$seo  = $form['seo'];
		?>
		<?php $this->text_row( 'seo[title]', __( 'SEO title', 'gm-product-core' ), (string) $seo['title'], '' ); ?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-content-seo-desc"><?php esc_html_e( 'Meta description', 'gm-product-core' ); ?></label>
			<textarea id="gm-content-seo-desc" class="gm-input" rows="3" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][description]"><?php echo esc_textarea( (string) $seo['description'] ); ?></textarea>
		</div>
		<?php $this->text_row( 'seo[canonical]', __( 'Canonical URL', 'gm-product-core' ), (string) $seo['canonical'], '' ); ?>
		<div class="gm-field">
			<label class="gm-switch-row">
				<span><b><?php esc_html_e( 'Allow search engines to index', 'gm-product-core' ); ?></b></span>
				<input type="hidden" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][index]" value="0" />
				<input type="checkbox" name="<?php echo esc_attr( self::FORM_KEY ); ?>[seo][robots][index]" value="1" <?php checked( (bool) $seo['robots']['index'] ); ?> />
			</label>
		</div>
		<?php
		$this->text_row( 'language', __( 'Language', 'gm-product-core' ), (string) $form['language'], __( 'e.g. en, zh-CN', 'gm-product-core' ) );
	}

	// ── 小工具 ───────────────────────────────────────────

	/**
	 * 取表单数据。
	 *
	 * @param \WP_Post $post 文章。
	 * @return array<string,mixed>
	 */
	private function get_form_data( \WP_Post $post ): array {
		$service = match ( $post->post_type ) {
			'gm_certificate' => new CertificateService(),
			'gm_application' => new ApplicationService(),
			'gm_service'     => new ServiceService(),
			'gm_faq'         => new FaqService(),
			default          => null,
		};

		return $service ? $service->get_form_data( $post->ID ) : array();
	}

	/**
	 * 单行文本。
	 *
	 * @param string $name  字段名（支持嵌套）。
	 * @param string $label 标签。
	 * @param string $value 值。
	 * @param string $help  说明。
	 */
	private function text_row( string $name, string $label, string $value, string $help ): void {
		$nested     = str_replace( '[', '][', $name );
		$field_name = self::FORM_KEY . '[' . $nested . ']';
		$field_id   = 'gm-content-' . str_replace( array( '[', ']', '_' ), '-', $name );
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

	/**
	 * 数字输入行（排序字段用）。
	 *
	 * @param string $name  字段名。
	 * @param string $label 标签。
	 * @param string $value 值。
	 * @param string $help  说明。
	 */
	private function number_row( string $name, string $label, string $value, string $help ): void {
		$field_name = self::FORM_KEY . '[' . $name . ']';
		$field_id   = 'gm-content-' . str_replace( array( '[', ']', '_' ), '-', $name );
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="number" step="1" id="<?php echo esc_attr( $field_id ); ?>" class="gm-input" name="<?php echo esc_attr( $field_name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
			<?php if ( '' !== $help ) : ?>
				<div class="gm-field__help"><?php echo esc_html( $help ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * 附件选择行（真正调媒体库，不是手填 ID）。
	 *
	 * @param string $name     字段名。
	 * @param string $label    标签。
	 * @param int    $value    附件 ID。
	 * @param string $help     说明。
	 * @param string $media_type 媒体类型：image|application/pdf。
	 */
	private function media_row( string $name, string $label, int $value, string $help, string $media_type = 'image' ): void {
		$field_name = self::FORM_KEY . '[' . $name . ']';
		$field_id   = 'gm-content-' . $name;

		$preview = '';

		if ( $value > 0 ) {
			if ( 'image' === $media_type && function_exists( 'wp_get_attachment_image' ) ) {
				$preview = (string) wp_get_attachment_image( $value, 'thumbnail' );
			} elseif ( function_exists( 'get_the_title' ) ) {
				$preview = '<code>' . esc_html( (string) get_the_title( $value ) ) . '</code>';
			}
		}
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="gm-attachment" data-gm-attachment data-media-type="<?php echo esc_attr( $media_type ); ?>">
				<input type="hidden" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field_name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" />
				<div class="gm-attachment__preview"><?php echo wp_kses_post( $preview ); ?></div>
				<p>
					<button type="button" class="button gm-attachment__select">
						<?php echo $value > 0 ? esc_html__( 'Replace', 'gm-product-core' ) : esc_html__( 'Select from media library', 'gm-product-core' ); ?>
					</button>
					<button type="button" class="button-link gm-attachment__clear"><?php esc_html_e( 'Remove', 'gm-product-core' ); ?></button>
				</p>
			</div>
			<?php if ( '' !== $help ) : ?>
				<div class="gm-field__help"><?php echo esc_html( $help ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Product Type 多选。
	 *
	 * @param string[] $selected 已选类型。
	 */
	private function type_targets_row( array $selected ): void {
		$types = ProductTypeRegistry::sort( ProductTypeRegistry::all() );
		?>
		<div class="gm-field">
			<label class="gm-field__label" for="gm-content-type-targets"><?php esc_html_e( 'Matched Product Types', 'gm-product-core' ); ?></label>
			<select id="gm-content-type-targets" class="gm-input" multiple size="<?php echo esc_attr( (string) min( 6, max( 3, count( $types ) ) ) ); ?>" name="<?php echo esc_attr( self::FORM_KEY ); ?>[type_targets][]">
				<?php foreach ( $types as $type_key => $type ) : ?>
					<option value="<?php echo esc_attr( (string) $type_key ); ?>" <?php echo in_array( (string) $type_key, array_map( 'strval', $selected ), true ) ? 'selected="selected"' : ''; ?>>
						<?php echo esc_html( (string) $type['label'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<div class="gm-field__help"><?php esc_html_e( 'Every product of these types matches automatically, including future ones. This is a rule, not a copied list.', 'gm-product-core' ); ?></div>
		</div>
		<?php
	}
}
