<?php
/**
 * 产品批量导入 / 导出（CSV）。
 *
 * 只处理产品自身数据（标题、正文、类型、动态参数、分组、SEO 等），
 * 不导出/导入证书、应用、服务、FAQ 等关联内容，避免误改关联。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Product;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Fields\ProductTypeRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * 产品工具页：导出筛选结果或全部；导入 CSV 新建/更新产品。
 */
final class ProductImportExport implements ModuleInterface {

	/**
	 * 页面 slug。
	 */
	public const SLUG = 'gm-core-product-tools';

	/**
	 * 导出动作。
	 */
	private const ACTION_EXPORT = 'gm_product_export';

	/**
	 * 导入动作。
	 */
	private const ACTION_IMPORT = 'gm_product_import';

	/**
	 * 示例文件动作。
	 */
	private const ACTION_SAMPLE = 'gm_product_export_sample';

	/**
	 * 导入结果 transient 前缀。
	 */
	private const REPORT_PREFIX = 'gm_product_import_report_';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'gm_core_admin_menu', array( $this, 'add_submenu' ), 10, 2 );
		add_action( 'admin_post_' . self::ACTION_EXPORT, array( $this, 'handle_export' ) );
		add_action( 'admin_post_' . self::ACTION_SAMPLE, array( $this, 'handle_export_sample' ) );
		add_action( 'admin_post_' . self::ACTION_IMPORT, array( $this, 'handle_import' ) );
	}

	/**
	 * 子菜单。
	 *
	 * @param string $parent_slug 父级 slug。
	 * @param string $capability  能力。
	 */
	public function add_submenu( string $parent_slug, string $capability ): void {
		unset( $capability );

		add_submenu_page(
			$parent_slug,
			__( 'Import / Export', 'gm-product-core' ),
			__( 'Import / Export', 'gm-product-core' ),
			'manage_gm_settings',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * 页面 URL。
	 *
	 * @param array<string,string> $args 参数。
	 */
	private function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * 渲染工具页。
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_gm_settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gm-product-core' ) );
		}

		$report = get_transient( self::REPORT_PREFIX . get_current_user_id() );

		if ( false !== $report ) {
			delete_transient( self::REPORT_PREFIX . get_current_user_id() );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Product Import / Export', 'gm-product-core' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Only product data is included. Certificates, applications, services and FAQs are not imported or exported.', 'gm-product-core' ); ?></p>

			<?php if ( is_array( $report ) ) : ?>
				<div class="notice <?php echo empty( $report['errors'] ) ? 'notice-success' : 'notice-warning'; ?>">
					<p>
						<?php
						printf(
							/* translators: 1: created count, 2: updated count, 3: error count */
							esc_html__( 'Import finished: %1$d created, %2$d updated, %3$d skipped.', 'gm-product-core' ),
							(int) ( $report['created'] ?? 0 ),
							(int) ( $report['updated'] ?? 0 ),
							(int) ( $report['skipped'] ?? 0 )
						);
						?>
					</p>
					<?php if ( ! empty( $report['errors'] ) && is_array( $report['errors'] ) ) : ?>
						<ul>
							<?php foreach ( $report['errors'] as $error ) : ?>
								<li><?php echo esc_html( (string) $error ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="card" style="max-width:820px;padding:16px 20px;margin-top:16px;">
				<h2><?php esc_html_e( 'Export', 'gm-product-core' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_EXPORT ); ?>">
					<?php wp_nonce_field( self::ACTION_EXPORT ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gm-export-group"><?php esc_html_e( 'Product Group', 'gm-product-core' ); ?></label></th>
							<td>
								<?php
								wp_dropdown_categories(
									array(
										'taxonomy'        => 'gm_product_group',
										'name'            => 'gm_filter_group',
										'id'              => 'gm-export-group',
										'show_option_all' => __( 'All Product Groups', 'gm-product-core' ),
										'hide_empty'      => false,
										'hierarchical'    => true,
										'value_field'     => 'term_id',
									)
								);
								?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gm-export-type"><?php esc_html_e( 'Product Type', 'gm-product-core' ); ?></label></th>
							<td>
								<select name="gm_filter_type" id="gm-export-type">
									<option value=""><?php esc_html_e( 'All Product Types', 'gm-product-core' ); ?></option>
									<?php foreach ( ProductTypeRegistry::all() as $key => $type ) : ?>
										<option value="<?php echo esc_attr( (string) $key ); ?>"><?php echo esc_html( (string) ( $type['label'] ?? $key ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gm-export-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label></th>
							<td>
								<select name="gm_filter_status" id="gm-export-status">
									<option value=""><?php esc_html_e( 'All statuses', 'gm-product-core' ); ?></option>
									<?php foreach ( array( 'publish', 'draft', 'pending', 'private' ) as $status ) : ?>
										<option value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $status ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					</table>
					<p>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Download CSV', 'gm-product-core' ); ?></button>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION_SAMPLE ), self::ACTION_SAMPLE ) ); ?>"><?php esc_html_e( 'Download sample CSV', 'gm-product-core' ); ?></a>
					</p>
				</form>
			</div>

			<div class="card" style="max-width:820px;padding:16px 20px;margin-top:16px;">
				<h2><?php esc_html_e( 'Import', 'gm-product-core' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Upload a CSV exported from this page (or the sample). Rows with an existing ID are updated; rows without an ID are created as drafts.', 'gm-product-core' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_IMPORT ); ?>">
					<?php wp_nonce_field( self::ACTION_IMPORT ); ?>
					<p><input type="file" name="gm_product_csv" accept=".csv,text/csv" required></p>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Import CSV', 'gm-product-core' ); ?></button></p>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * CSV 表头。
	 *
	 * @return string[]
	 */
	private function headers(): array {
		return array(
			'ID',
			'Title',
			'Slug',
			'Status',
			'Content',
			'Excerpt',
			'Product Group',
			'Product Type',
			'Model',
			'Product Key',
			'Price',
			'Currency',
			'Price Visible',
			'Language',
			'Features',
			'Gallery IDs',
			'Field Values (JSON)',
			'CTA (JSON)',
			'SEO Title',
			'SEO Description',
			'SEO Canonical',
			'SEO Robots (JSON)',
		);
	}

	/**
	 * 导出一行产品数据。
	 *
	 * @param \WP_Post $post 产品。
	 * @return array<int,string>
	 */
	private function export_row( \WP_Post $post ): array {
		$group_path = '';
		$terms      = get_the_terms( $post->ID, 'gm_product_group' );

		if ( is_array( $terms ) && ! empty( $terms ) ) {
			$group_path = (string) $terms[0]->name;

			if ( $terms[0]->parent > 0 ) {
				$ancestors = get_ancestors( (int) $terms[0]->term_id, 'gm_product_group', 'taxonomy' );
				$names     = array();

				foreach ( array_reverse( $ancestors ) as $ancestor_id ) {
					$ancestor = get_term( (int) $ancestor_id, 'gm_product_group' );

					if ( $ancestor instanceof \WP_Term ) {
						$names[] = $ancestor->name;
					}
				}

				$names[]    = $terms[0]->name;
				$group_path = implode( ' > ', $names );
			}
		}
		$features     = get_post_meta( $post->ID, '_gm_product_features', true );
		$gallery_ids  = get_post_meta( $post->ID, '_gm_product_gallery_ids', true );
		$field_values = get_post_meta( $post->ID, '_gm_product_field_values', true );
		$cta          = get_post_meta( $post->ID, '_gm_product_cta_config', true );
		$robots       = get_post_meta( $post->ID, '_gm_seo_robots', true );

		return array(
			(string) $post->ID,
			(string) $post->post_title,
			(string) $post->post_name,
			(string) $post->post_status,
			(string) ( $post->post_content ?? '' ),
			(string) ( $post->post_excerpt ?? '' ),
			$group_path,
			(string) get_post_meta( $post->ID, '_gm_product_type', true ),
			(string) get_post_meta( $post->ID, '_gm_product_model', true ),
			(string) get_post_meta( $post->ID, '_gm_product_key', true ),
			(string) get_post_meta( $post->ID, '_gm_product_price', true ),
			(string) get_post_meta( $post->ID, '_gm_product_currency', true ),
			'1' === (string) get_post_meta( $post->ID, '_gm_product_price_visible', true ) ? '1' : '0',
			(string) get_post_meta( $post->ID, '_gm_language', true ),
			is_array( $features ) ? implode( '|', array_map( 'strval', $features ) ) : '',
			is_array( $gallery_ids ) ? implode( ',', array_map( 'strval', $gallery_ids ) ) : '',
			is_array( $field_values ) ? (string) wp_json_encode( $field_values ) : '',
			is_array( $cta ) ? (string) wp_json_encode( $cta ) : '',
			(string) get_post_meta( $post->ID, '_gm_seo_title', true ),
			(string) get_post_meta( $post->ID, '_gm_seo_description', true ),
			(string) get_post_meta( $post->ID, '_gm_seo_canonical', true ),
			is_array( $robots ) ? (string) wp_json_encode( $robots ) : '',
		);
	}

	/**
	 * 导出 CSV。
	 */
	public function handle_export(): void {
		if ( ! current_user_can( 'manage_gm_settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to export products.', 'gm-product-core' ) );
		}

		check_admin_referer( self::ACTION_EXPORT );

		$group  = isset( $_POST['gm_filter_group'] ) ? absint( wp_unslash( $_POST['gm_filter_group'] ) ) : 0;
		$type   = isset( $_POST['gm_filter_type'] ) ? sanitize_key( wp_unslash( $_POST['gm_filter_type'] ) ) : '';
		$status = isset( $_POST['gm_filter_status'] ) ? sanitize_key( wp_unslash( $_POST['gm_filter_status'] ) ) : '';

		$args = array(
			'post_type'      => 'gm_product',
			'post_status'    => '' !== $status ? $status : array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);

		$tax_query = array();

		if ( $group > 0 ) {
			$tax_query[] = array(
				'taxonomy'         => 'gm_product_group',
				'field'            => 'term_id',
				'terms'            => array( $group ),
				'include_children' => true,
			);
		}

		$meta_query = array();

		if ( '' !== $type ) {
			$meta_query[] = array(
				'key'     => '_gm_product_type',
				'value'   => $type,
				'compare' => '=',
			);
		}

		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$products = get_posts( $args );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="gm-products-' . gmdate( 'Ymd-His' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );

		if ( false === $output ) {
			wp_die( esc_html__( 'Could not create the export file.', 'gm-product-core' ) );
		}

		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, $this->headers(), ',', '"', '\\' );

		foreach ( $products as $product ) {
			fputcsv( $output, \GMProductCore\Support\Csv::row( $this->export_row( $product ) ), ',', '"', '\\' );
		}

		fclose( $output );
		exit;
	}

	/**
	 * 下载示例 CSV。
	 */
	public function handle_export_sample(): void {
		if ( ! current_user_can( 'manage_gm_settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to export products.', 'gm-product-core' ) );
		}

		check_admin_referer( self::ACTION_SAMPLE );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="gm-products-sample.csv"' );

		$output = fopen( 'php://output', 'w' );

		if ( false === $output ) {
			wp_die( esc_html__( 'Could not create the sample file.', 'gm-product-core' ) );
		}

		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, $this->headers(), ',', '"', '\\' );

		$example = array_fill( 0, count( $this->headers() ), '' );
		$example[1] = 'Sample Product';
		$example[3] = 'draft';
		$example[7] = '';
		fputcsv( $output, $example, ',', '"', '\\' );

		fclose( $output );
		exit;
	}

	/**
	 * 导入 CSV。
	 */
	public function handle_import(): void {
		if ( ! current_user_can( 'manage_gm_settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to import products.', 'gm-product-core' ) );
		}

		check_admin_referer( self::ACTION_IMPORT );

		$file = isset( $_FILES['gm_product_csv'] ) && is_array( $_FILES['gm_product_csv'] ) ? $_FILES['gm_product_csv'] : null;

		if ( null === $file || ! isset( $file['tmp_name'] ) || ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
			wp_die( esc_html__( 'Please choose a CSV file to import.', 'gm-product-core' ) );
		}

		$ext = strtolower( (string) pathinfo( (string) ( $file['name'] ?? '' ), PATHINFO_EXTENSION ) );

		if ( ! in_array( $ext, array( 'csv', 'txt' ), true ) ) {
			wp_die( esc_html__( 'Only .csv files can be imported.', 'gm-product-core' ) );
		}

		if ( (int) ( $file['size'] ?? 0 ) > 5 * MB_IN_BYTES ) {
			wp_die( esc_html__( 'The CSV file is too large (maximum 5 MB).', 'gm-product-core' ) );
		}

		$handle = fopen( (string) $file['tmp_name'], 'r' );

		if ( false === $handle ) {
			wp_die( esc_html__( 'Could not read the uploaded file.', 'gm-product-core' ) );
		}

		$bom = fread( $handle, 3 );

		if ( "\xEF\xBB\xBF" !== $bom ) {
			rewind( $handle );
		}

		$header = fgetcsv( $handle, 0, ',', '"', '\\' );

		if ( ! is_array( $header ) ) {
			fclose( $handle );
			wp_die( esc_html__( 'The CSV file has no header row.', 'gm-product-core' ) );
		}

		$map = array();

		foreach ( $header as $index => $name ) {
			$map[ trim( (string) $name ) ] = $index;
		}

		if ( ! isset( $map['Title'] ) ) {
			fclose( $handle );
			wp_die( esc_html__( 'The CSV file must contain a Title column.', 'gm-product-core' ) );
		}

		$created = 0;
		$updated = 0;
		$skipped = 0;
		$errors  = array();
		$line    = 1;

		while ( false !== ( $row = fgetcsv( $handle, 0, ',', '"', '\\' ) ) ) {
			$line++;

			if ( ! is_array( $row ) ) {
				continue;
			}

			$record = array();

			foreach ( $map as $name => $index ) {
				$record[ $name ] = isset( $row[ $index ] ) ? (string) $row[ $index ] : '';
			}

			if ( '' === trim( implode( '', $record ) ) ) {
				continue;
			}

			$title = trim( (string) ( $record['Title'] ?? '' ) );

			if ( '' === $title ) {
				$skipped++;
				$errors[] = sprintf( /* translators: %d: CSV line number */ __( 'Line %d skipped: Title is empty.', 'gm-product-core' ), $line );
				continue;
			}

			$type = sanitize_key( (string) ( $record['Product Type'] ?? '' ) );

			if ( '' !== $type && ! ProductTypeRegistry::exists( $type ) ) {
				$skipped++;
				$errors[] = sprintf( /* translators: 1: line, 2: type key */ __( 'Line %1$d skipped: unknown Product Type "%2$s".', 'gm-product-core' ), $line, $type );
				continue;
			}

			$field_values = array();
			$raw_fields   = trim( (string) ( $record['Field Values (JSON)'] ?? '' ) );

			if ( '' !== $raw_fields ) {
				$decoded = json_decode( $raw_fields, true );

				if ( ! is_array( $decoded ) ) {
					$skipped++;
					$errors[] = sprintf( /* translators: %d: line */ __( 'Line %d skipped: Field Values is not valid JSON.', 'gm-product-core' ), $line );
					continue;
				}

				$field_values = $decoded;
			}

			$id     = absint( (string) ( $record['ID'] ?? '' ) );
			$status = sanitize_key( (string) ( $record['Status'] ?? '' ) );
			$status = in_array( $status, array( 'publish', 'draft', 'pending', 'private' ), true ) ? $status : 'draft';

			$postarr = array(
				'post_type'    => 'gm_product',
				'post_title'   => $title,
				'post_content' => wp_kses_post( (string) ( $record['Content'] ?? '' ) ),
				'post_excerpt' => sanitize_textarea_field( (string) ( $record['Excerpt'] ?? '' ) ),
				'post_status'  => $status,
			);

			$slug = sanitize_title( (string) ( $record['Slug'] ?? '' ) );

			if ( '' !== $slug ) {
				$postarr['post_name'] = $slug;
			}

			$existing = $id > 0 ? get_post( $id ) : null;

			if ( $existing instanceof \WP_Post && 'gm_product' === $existing->post_type ) {
				$postarr['ID'] = $id;
				$result        = wp_update_post( $postarr, true );
				$updated_flag  = true;
			} else {
				$result       = wp_insert_post( $postarr, true );
				$updated_flag = false;
			}

			if ( is_wp_error( $result ) ) {
				$skipped++;
				$errors[] = sprintf( /* translators: 1: line, 2: error message */ __( 'Line %1$d failed: %2$s', 'gm-product-core' ), $line, $result->get_error_message() );
				continue;
			}

			$product_id = (int) $result;

			if ( $updated_flag ) {
				$updated++;
			} else {
				$created++;
			}

			if ( '' !== $type ) {
				update_post_meta( $product_id, '_gm_product_type', $type );
			}

			update_post_meta( $product_id, '_gm_product_model', sanitize_text_field( (string) ( $record['Model'] ?? '' ) ) );
			update_post_meta( $product_id, '_gm_product_key', sanitize_text_field( (string) ( $record['Product Key'] ?? '' ) ) );
			update_post_meta( $product_id, '_gm_product_price', sanitize_text_field( (string) ( $record['Price'] ?? '' ) ) );
			update_post_meta( $product_id, '_gm_product_currency', sanitize_text_field( (string) ( $record['Currency'] ?? '' ) ) );
			update_post_meta( $product_id, '_gm_product_price_visible', in_array( strtolower( (string) ( $record['Price Visible'] ?? '' ) ), array( '1', 'true', 'yes', 'on' ), true ) ? '1' : '0' );
			update_post_meta( $product_id, '_gm_language', sanitize_key( (string) ( $record['Language'] ?? '' ) ) );

			$features = array_filter( array_map( 'trim', explode( '|', (string) ( $record['Features'] ?? '' ) ) ), static fn( $value ) => '' !== $value );
			update_post_meta( $product_id, '_gm_product_features', array_values( $features ) );

			$gallery = array_filter( array_map( 'absint', explode( ',', (string) ( $record['Gallery IDs'] ?? '' ) ) ) );
			update_post_meta( $product_id, '_gm_product_gallery_ids', array_values( $gallery ) );

			if ( '' !== $type && ! empty( $field_values ) ) {
				$allowed = array_map(
					static fn( $field ) => (string) ( $field['key'] ?? '' ),
					ProductTypeRegistry::fields( $type )
				);
				$clean   = array();

				foreach ( $field_values as $field_key => $item ) {
					$field_key = (string) $field_key;

					if ( ! empty( $allowed ) && ! in_array( $field_key, $allowed, true ) ) {
						continue;
					}

					if ( ! is_array( $item ) ) {
						continue;
					}

					$clean[ $field_key ] = array(
						'value' => (string) ( $item['value'] ?? '' ),
						'unit'  => (string) ( $item['unit'] ?? '' ),
					);
				}

				update_post_meta( $product_id, '_gm_product_field_values', $clean );
			}

			$cta = trim( (string) ( $record['CTA (JSON)'] ?? '' ) );

			if ( '' !== $cta ) {
				$decoded = json_decode( $cta, true );

				if ( is_array( $decoded ) ) {
					update_post_meta( $product_id, '_gm_product_cta_config', $decoded );
				}
			}

			update_post_meta( $product_id, '_gm_seo_title', sanitize_text_field( (string) ( $record['SEO Title'] ?? '' ) ) );
			update_post_meta( $product_id, '_gm_seo_description', sanitize_textarea_field( (string) ( $record['SEO Description'] ?? '' ) ) );
			update_post_meta( $product_id, '_gm_seo_canonical', esc_url_raw( (string) ( $record['SEO Canonical'] ?? '' ) ) );

			$robots = trim( (string) ( $record['SEO Robots (JSON)'] ?? '' ) );

			if ( '' !== $robots ) {
				$decoded = json_decode( $robots, true );

				if ( is_array( $decoded ) ) {
					update_post_meta( $product_id, '_gm_seo_robots', $decoded );
				}
			}

			$group_path = trim( (string) ( $record['Product Group'] ?? '' ) );

			if ( '' !== $group_path ) {
				$this->assign_group( $product_id, $group_path );
			}
		}

		fclose( $handle );

		set_transient(
			self::REPORT_PREFIX . get_current_user_id(),
			array(
				'created' => $created,
				'updated' => $updated,
				'skipped' => $skipped,
				'errors'  => array_slice( $errors, 0, 50 ),
			),
			MINUTE_IN_SECONDS * 10
		);

		wp_safe_redirect( $this->url() );
		exit;
	}

	/**
	 * 按「父 > 子」路径把产品归组，找不到则创建。
	 *
	 * @param int    $product_id 产品 ID。
	 * @param string $path       分组路径。
	 */
	private function assign_group( int $product_id, string $path ): void {
		$segments = array_filter( array_map( 'trim', explode( '>', $path ) ), static fn( $name ) => '' !== $name );
		$parent   = 0;

		foreach ( $segments as $name ) {
			$term = get_term_by( 'name', $name, 'gm_product_group' );

			if ( ! $term instanceof \WP_Term ) {
				$created = wp_insert_term( $name, 'gm_product_group', array( 'parent' => $parent ) );

				if ( is_wp_error( $created ) ) {
					return;
				}

				$term = get_term( (int) $created['term_id'], 'gm_product_group' );
			}

			if ( $term instanceof \WP_Term ) {
				$parent = (int) $term->term_id;
			}
		}

		if ( $parent > 0 ) {
			wp_set_object_terms( $product_id, array( $parent ), 'gm_product_group', false );
		}
	}
}
