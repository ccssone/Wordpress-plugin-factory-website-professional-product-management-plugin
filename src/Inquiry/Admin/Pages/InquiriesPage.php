<?php
/**
 * Inquiries 列表。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Admin\InquiryMenu;
use GMProductCore\Inquiry\Repositories\EmailLogRepository;
use GMProductCore\Inquiry\Repositories\SubmissionRepository;
use GMProductCore\Inquiry\Services\Countries;
use GMProductCore\Inquiry\Services\ProductCatalog;

defined( 'ABSPATH' ) || exit;

/**
 * 原型 Inquiries 页面。
 */
final class InquiriesPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = InquiryMenu::SLUG;

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Inquiries', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'view_gm_inquiries';
	}

	/**
	 * 导出 CSV / 批量删除。
	 */
	protected function handle(): void {
		$action = isset( $_GET['gm_action'] ) ? sanitize_key( wp_unslash( (string) $_GET['gm_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'export' !== $action ) {
			$this->handle_delete();

			return;
		}

		if ( ! current_user_can( 'export_gm_inquiries' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export inquiries.', 'gm-product-core' ) );
		}

		check_admin_referer( 'gm_inquiry_export' );

		$filters = $this->filters();
		$result  = ( new SubmissionRepository() )->query( $filters, 1, 1000 );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="gm-inquiries-' . gmdate( 'Ymd-His' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );

		if ( false === $out ) {
			exit;
		}

		fputcsv( $out, \GMProductCore\Support\Csv::row( array(  'Inquiry ID', 'Customer', 'Company', 'Email', 'Phone / WhatsApp', 'Product Type', 'Products', 'Quantity', 'Country', 'Postal Code', 'Status', 'Source Page', 'GCLID', 'UTM Source', 'UTM Medium', 'UTM Campaign', 'Landing Page', 'Date'  ) ) );

		foreach ( $result['items'] as $item ) {
			$products = array_map(
				static fn ( $product ) => (string) $product['name'],
				( new SubmissionRepository() )->products( (int) $item['id'] )
			);

			$attribution = (array) ( $item['attribution'] ?? array() );

			fputcsv( $out, \GMProductCore\Support\Csv::row( array( 
					(string) $item['reference'],
					(string) $item['customer_name'],
					(string) ( $item['company_name'] ?? '' ),
					(string) $item['customer_email'],
					(string) ( $item['phone'] ?? '' ),
					(string) $item['product_type'],
					implode( ', ', $products ),
					(string) $item['purchase_quantity'],
					(string) $item['destination_country'],
					(string) $item['postal_code'],
					(string) $item['status'],
					(string) $item['source_page_url'],
					(string) ( $attribution['gclid'] ?? '' ),
					(string) ( $attribution['utm_source'] ?? '' ),
					(string) ( $attribution['utm_medium'] ?? '' ),
					(string) ( $attribution['utm_campaign'] ?? '' ),
					(string) ( $attribution['landing_page'] ?? '' ),
					(string) $item['created_at'],
				 ) ) );
		}

		fclose( $out );
		exit;
	}

	/**
	 * 批量删除勾选的询盘。
	 */
	private function handle_delete(): void {
		if ( ! isset( $_POST['gm_inquiry_bulk_nonce'], $_POST['gm_action'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( 'gm_inquiry_bulk_delete', 'gm_inquiry_bulk_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed. Please try again.', 'gm-product-core' ) );
			$this->redirect();
		}

		if ( 'delete_selected' !== sanitize_key( (string) $this->post( 'gm_action' ) ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_gm_inquiries' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to delete inquiries.', 'gm-product-core' ) );
		}

		$ids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', (array) $this->post( 'ids', array() ) ),
					static fn ( int $id ): bool => $id > 0
				)
			)
		);
		$ids = array_slice( $ids, 0, 200 );

		if ( ! $ids ) {
			$this->flash( 'error', __( 'Select at least one inquiry to delete.', 'gm-product-core' ) );
			$this->redirect();
		}

		$repo    = new SubmissionRepository();
		$deleted = 0;

		foreach ( $ids as $id ) {
			if ( $repo->delete( $id ) ) {
				++$deleted;
			}
		}

		if ( 0 === $deleted ) {
			$this->flash( 'error', __( 'No inquiries were deleted. They may have already been removed.', 'gm-product-core' ) );
		} else {
			$this->flash(
				'success',
				sprintf(
					/* translators: %d: 删除的询盘数量 */
					_n( '%d inquiry deleted.', '%d inquiries deleted.', $deleted, 'gm-product-core' ),
					$deleted
				)
			);
		}

		$this->redirect();
	}

	/**
	 * 过滤条件。
	 *
	 * @return array<string,mixed>
	 */
	private function filters(): array {
		return array(
			'search'       => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'status'       => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'product_type' => isset( $_GET['product_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['product_type'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'country'      => isset( $_GET['country'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['country'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'form_id'      => isset( $_GET['form_id'] ) ? absint( wp_unslash( (string) $_GET['form_id'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();

		$filters = $this->filters();
		$page    = max( 1, isset( $_GET['paged'] ) ? absint( wp_unslash( (string) $_GET['paged'] ) ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$repo    = new SubmissionRepository();
		$result  = $repo->query( $filters, $page, 20 );
		$counts  = $repo->status_counts();
		$failed  = ( new EmailLogRepository() )->count( 'failed' );

		$status_labels = array(
			'new'        => __( 'New', 'gm-product-core' ),
			'processing' => __( 'Processing', 'gm-product-core' ),
			'replied'    => __( 'Replied', 'gm-product-core' ),
			'qualified'  => __( 'Qualified', 'gm-product-core' ),
			'closed'     => __( 'Closed', 'gm-product-core' ),
			'spam'       => __( 'Spam', 'gm-product-core' ),
		);

		$this->open();
		$this->notices();

		$export_url = wp_nonce_url(
			$this->url( array_merge( $filters, array( 'gm_action' => 'export' ) ) ),
			'gm_inquiry_export'
		);

		$this->head(
			__( 'Inquiries', 'gm-product-core' ),
			__( 'Manage customer leads and follow-up.', 'gm-product-core' ),
			sprintf(
				'<a class="btn primary" href="%s">%s</a>',
				esc_url( $export_url ),
				esc_html__( 'Export', 'gm-product-core' )
			)
		);
		?>
		<div class="stats">
			<div class="stat"><?php esc_html_e( 'New', 'gm-product-core' ); ?><b><?php echo esc_html( (string) $counts['new'] ); ?></b></div>
			<div class="stat"><?php esc_html_e( 'Processing', 'gm-product-core' ); ?><b><?php echo esc_html( (string) $counts['processing'] ); ?></b></div>
			<div class="stat"><?php esc_html_e( 'Qualified', 'gm-product-core' ); ?><b><?php echo esc_html( (string) $counts['qualified'] ); ?></b></div>
			<div class="stat"><?php esc_html_e( 'Email Failed', 'gm-product-core' ); ?><b><?php echo esc_html( (string) $failed ); ?></b></div>
		</div>

		<div class="panel">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( $this->slug() ); ?>">
				<div class="grid">
					<div class="field">
						<label for="gm-inq-search"><?php esc_html_e( 'Search', 'gm-product-core' ); ?></label>
						<input id="gm-inq-search" type="search" name="s" value="<?php echo esc_attr( (string) $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Inquiry ID, customer, email, product', 'gm-product-core' ); ?>">
					</div>
					<div class="field">
						<label for="gm-inq-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label>
						<select id="gm-inq-status" name="status">
							<option value=""><?php esc_html_e( 'All', 'gm-product-core' ); ?></option>
							<?php foreach ( $status_labels as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( (string) $filters['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-type"><?php esc_html_e( 'Product Type', 'gm-product-core' ); ?></label>
						<select id="gm-inq-type" name="product_type">
							<option value=""><?php esc_html_e( 'All Product Types', 'gm-product-core' ); ?></option>
							<?php foreach ( ProductCatalog::types() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( (string) $key ); ?>" <?php selected( (string) $filters['product_type'], (string) $key ); ?>><?php echo esc_html( (string) $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-country"><?php esc_html_e( 'Destination Country', 'gm-product-core' ); ?></label>
						<select id="gm-inq-country" name="country">
							<option value=""><?php esc_html_e( 'All Countries', 'gm-product-core' ); ?></option>
							<?php foreach ( Countries::all() as $country ) : ?>
								<option value="<?php echo esc_attr( $country ); ?>" <?php selected( (string) $filters['country'], $country ); ?>><?php echo esc_html( $country ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="actions" style="margin-top:12px">
					<button type="submit" class="btn primary"><?php esc_html_e( 'Filter', 'gm-product-core' ); ?></button>
					<a class="btn" href="<?php echo esc_url( $this->url() ); ?>"><?php esc_html_e( 'Reset', 'gm-product-core' ); ?></a>
				</div>
			</form>
		</div>

		<?php
		$can_delete = current_user_can( 'manage_gm_inquiries' ) || current_user_can( 'manage_options' );
		$columns    = $can_delete ? 8 : 7;
		?>
		<form method="post" id="gm-inq-bulk-form" onsubmit="return confirm('<?php echo esc_js( __( 'Delete the selected inquiries? This cannot be undone.', 'gm-product-core' ) ); ?>');">
			<?php wp_nonce_field( 'gm_inquiry_bulk_delete', 'gm_inquiry_bulk_nonce' ); ?>
			<input type="hidden" name="gm_action" value="delete_selected">
			<div class="panel">
				<?php if ( $can_delete ) : ?>
					<div class="gm-inq-bulk-bar">
						<button type="submit" class="btn danger"><?php esc_html_e( 'Delete selected', 'gm-product-core' ); ?></button>
						<span class="muted" id="gm-inq-bulk-count"><?php esc_html_e( 'No inquiries selected.', 'gm-product-core' ); ?></span>
					</div>
				<?php endif; ?>
				<table class="table">
					<thead>
						<tr>
							<?php if ( $can_delete ) : ?>
								<th style="width:28px"><input type="checkbox" id="gm-inq-check-all" aria-label="<?php esc_attr_e( 'Select all inquiries on this page', 'gm-product-core' ); ?>"></th>
							<?php endif; ?>
							<th><?php esc_html_e( 'Inquiry ID', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Customer', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Products', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Quantity', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Country', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Date', 'gm-product-core' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! $result['items'] ) : ?>
							<tr><td colspan="<?php echo esc_attr( (string) $columns ); ?>" class="muted"><?php esc_html_e( 'No inquiries yet. Submissions from the website will appear here.', 'gm-product-core' ); ?></td></tr>
						<?php endif; ?>
						<?php foreach ( $result['items'] as $item ) : ?>
							<?php
							$detail_url = InquiryMenu::url(
								InquiryDetailPage::SLUG,
								array( 'id' => (int) $item['id'] )
							);
							$products   = ( new SubmissionRepository() )->products( (int) $item['id'] );
							$names      = array_map( static fn ( $product ) => (string) $product['name'], $products );
							?>
							<tr>
								<?php if ( $can_delete ) : ?>
									<td><input type="checkbox" class="gm-inq-check" name="ids[]" value="<?php echo esc_attr( (string) (int) $item['id'] ); ?>" aria-label="<?php esc_attr_e( 'Select this inquiry', 'gm-product-core' ); ?>"></td>
								<?php endif; ?>
								<td><a href="<?php echo esc_url( $detail_url ); ?>"><strong><?php echo esc_html( (string) $item['reference'] ); ?></strong></a></td>
								<td>
									<?php echo esc_html( (string) $item['customer_name'] ); ?><br>
									<span class="muted"><?php echo esc_html( (string) $item['customer_email'] ); ?></span>
								</td>
								<td><?php echo esc_html( $names ? implode( ', ', $names ) : '—' ); ?></td>
								<td><?php echo esc_html( (string) ( $item['purchase_quantity'] ?: '—' ) ); ?></td>
								<td><?php echo esc_html( (string) ( $item['destination_country'] ?: '—' ) ); ?></td>
								<td><span class="tag<?php echo 'closed' === $item['status'] ? '' : ( 'new' === $item['status'] ? '' : ' ok' ); ?>"><?php echo esc_html( $status_labels[ (string) $item['status'] ] ?? (string) $item['status'] ); ?></span></td>
								<td><?php echo esc_html( mysql2date( 'M d', (string) $item['created_at'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</form>
		<?php if ( $can_delete ) : ?>
			<script>
			( function () {
				var all    = document.getElementById( 'gm-inq-check-all' );
				var boxes  = Array.prototype.slice.call( document.querySelectorAll( '.gm-inq-check' ) );
				var count  = document.getElementById( 'gm-inq-bulk-count' );

				if ( ! all || ! boxes.length || ! count ) {
					return;
				}

				function selected() {
					return boxes.filter( function ( box ) { return box.checked; } ).length;
				}

				function refresh() {
					var n = selected();
					count.textContent = n + ' / ' + boxes.length;
					all.checked = n > 0 && n === boxes.length;
					all.indeterminate = n > 0 && n < boxes.length;
				}

				all.addEventListener( 'change', function () {
					boxes.forEach( function ( box ) { box.checked = all.checked; } );
					refresh();
				} );

				boxes.forEach( function ( box ) {
					box.addEventListener( 'change', refresh );
				} );
			}() );
			</script>
		<?php endif; ?>
		<?php
		$this->pagination( $page, (int) $result['pages'], $filters );
		$this->close();
	}
}
