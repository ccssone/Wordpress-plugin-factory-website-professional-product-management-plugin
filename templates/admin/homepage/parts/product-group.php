<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Product Group Tab 单项。
 *
 * @var array<string,mixed>       $gm_group
 * @var int|string                $gm_index
 * @var array<int,array<string,mixed>> $gm_groups
 */

defined( 'ABSPATH' ) || exit;

$gm_i        = is_int( $gm_index ) ? $gm_index : '__INDEX__';
$gm_root     = 'gm_homepage[products][groups][' . $gm_i . ']';
$gm_group_id = (int) ( $gm_group['group_id'] ?? 0 );
$gm_label    = (string) ( $gm_group['tab_label'] ?? '' );
$gm_status   = ! isset( $gm_group['status'] ) || ! empty( $gm_group['status'] );
$gm_sort     = (string) ( $gm_group['sort_order'] ?? ( is_int( $gm_index ) ? $gm_index + 1 : '' ) );
$gm_expanded = ! is_int( $gm_index ) || 0 === $gm_index;
$gm_num      = is_int( $gm_index ) ? sprintf( '%02d', $gm_index + 1 ) : 'New';
$gm_selected = HomepageAdmin::selected_products( (array) ( $gm_group['product_ids'] ?? array() ) );

$gm_group_name = '';

foreach ( $gm_groups as $gm_choice ) {
	if ( (int) $gm_choice['term_id'] === $gm_group_id ) {
		$gm_group_name = (string) $gm_choice['name'];
		break;
	}
}

$gm_has_group = '' !== $gm_group_name;
$gm_title     = '' !== $gm_label ? $gm_label : $gm_group_name;
$gm_inactive  = false;

foreach ( $gm_groups as $gm_choice ) {
	if ( (int) $gm_choice['term_id'] === $gm_group_id && 'inactive' === (string) ( $gm_choice['status'] ?? '' ) ) {
		$gm_inactive = true;
		break;
	}
}
?>
<div class="panel<?php echo $gm_expanded ? '' : ' is-collapsed'; ?>" data-gm-repeat-item data-gm-index="<?php echo esc_attr( (string) $gm_i ); ?>" data-gm-collapsible>
	<div class="panel-head">
		<strong><?php esc_html_e( 'Tab', 'gm-product-core' ); ?> <span data-gm-index-label><?php echo esc_html( $gm_num ); ?></span> · <span data-gm-item-title><?php echo esc_html( '' !== $gm_title ? $gm_title : __( 'New product group', 'gm-product-core' ) ); ?></span></strong>
		<div class="panel-head__actions">
			<span class="tag <?php echo $gm_status ? 'good' : ''; ?>" data-gm-status-tag><?php echo $gm_status ? esc_html__( 'Enabled', 'gm-product-core' ) : esc_html__( 'Disabled', 'gm-product-core' ); ?></span>
			<?php if ( $gm_group_id > 0 && ! $gm_has_group ) : ?>
				<span class="tag warn"><?php esc_html_e( 'Group missing', 'gm-product-core' ); ?></span>
			<?php elseif ( $gm_inactive ) : ?>
				<span class="tag warn"><?php esc_html_e( 'Group inactive', 'gm-product-core' ); ?></span>
			<?php endif; ?>
			<button type="button" class="btn small" data-gm-toggle><?php echo $gm_expanded ? esc_html__( 'Collapse', 'gm-product-core' ) : esc_html__( 'Expand', 'gm-product-core' ); ?></button>
			<button type="button" class="btn small button-link-delete" data-gm-remove><?php esc_html_e( 'Delete', 'gm-product-core' ); ?></button>
		</div>
	</div>
	<div class="panel-body">
		<input type="hidden" name="<?php echo esc_attr( $gm_root ); ?>[id]" value="<?php echo esc_attr( (string) ( $gm_group['id'] ?? '' ) ); ?>" />
		<div class="field-grid">
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Product Group', 'gm-product-core' ), 'product_group_id', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<select class="input" name="<?php echo esc_attr( $gm_root ); ?>[group_id]" data-gm-group-select>
					<option value="0"><?php esc_html_e( '— Select Product Group —', 'gm-product-core' ); ?></option>
					<?php foreach ( $gm_groups as $gm_choice ) : ?>
						<option value="<?php echo esc_attr( (string) $gm_choice['term_id'] ); ?>" <?php selected( $gm_group_id, (int) $gm_choice['term_id'] ); ?>>
							<?php
							echo esc_html(
								str_repeat( '— ', max( 0, (int) ( $gm_choice['depth'] ?? 1 ) - 1 ) )
								. (string) $gm_choice['name']
								. ( 'inactive' === (string) ( $gm_choice['status'] ?? '' ) ? ' (' . __( 'inactive', 'gm-product-core' ) . ')' : '' )
							);
							?>
						</option>
					<?php endforeach; ?>
					<?php if ( $gm_group_id > 0 && ! $gm_has_group ) : ?>
						<option value="<?php echo esc_attr( (string) $gm_group_id ); ?>" selected="selected">
							<?php
							/* translators: %d: group ID */
							echo esc_html( sprintf( __( 'Missing group #%d', 'gm-product-core' ), $gm_group_id ) );
							?>
						</option>
					<?php endif; ?>
				</select>
				<div class="hint"><?php esc_html_e( 'Only existing Product Groups. Products are shown only when explicitly linked to this group (parent groups are not inherited).', 'gm-product-core' ); ?></div>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Tab Label', 'gm-product-core' ), 'tab_label', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[tab_label]', $gm_label, array( 'placeholder' => __( 'Defaults to the Product Group name', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'View All Text', 'gm-product-core' ), 'view_all_text', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[view_all_text]', (string) ( $gm_group['view_all_text'] ?? '' ), array( 'placeholder' => __( 'View All Products', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Sort Order', 'gm-product-core' ), 'sort_order', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input class="input" type="number" step="1" min="0" name="<?php echo esc_attr( $gm_root ); ?>[sort_order]" value="<?php echo esc_attr( $gm_sort ); ?>" data-gm-sort-order />
			</div>
		</div>

		<h3 class="gm-home-subtitle"><?php esc_html_e( 'Selected Products', 'gm-product-core' ); ?> <span class="key">product_ids[]</span></h3>
		<table class="table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Order', 'gm-product-core' ); ?></th>
					<th><?php esc_html_e( 'Product', 'gm-product-core' ); ?></th>
					<th><?php esc_html_e( 'Relation', 'gm-product-core' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'gm-product-core' ); ?></th>
				</tr>
			</thead>
			<tbody data-gm-sortable="products">
				<?php if ( ! $gm_selected ) : ?>
					<tr class="gm-home-empty-row"><td colspan="4"><?php esc_html_e( 'No products selected yet. Choose a Product Group, then click “Select Products”.', 'gm-product-core' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $gm_selected as $gm_position => $gm_product ) : ?>
						<?php
						$gm_linked = $gm_group_id > 0 && function_exists( 'has_term' ) && has_term( $gm_group_id, 'gm_product_group', (int) $gm_product['id'] );
						$gm_published = 'publish' === (string) $gm_product['status'];
						?>
						<tr data-gm-selected-row data-id="<?php echo esc_attr( (string) $gm_product['id'] ); ?>">
							<td>
								<span class="gm-drag" aria-hidden="true">⠿</span>
								<span data-gm-position><?php echo esc_html( (string) ( $gm_position + 1 ) ); ?></span>
							</td>
							<td>
								<strong><?php echo esc_html( (string) $gm_product['title'] ); ?></strong>
								<?php if ( '' !== (string) $gm_product['model'] ) : ?>
									<div class="muted-small"><?php echo esc_html( (string) $gm_product['model'] ); ?></div>
								<?php endif; ?>
								<input type="hidden" name="<?php echo esc_attr( $gm_root ); ?>[product_ids][]" value="<?php echo esc_attr( (string) $gm_product['id'] ); ?>" />
							</td>
							<td>
								<span class="tag <?php echo $gm_linked && $gm_published ? 'good' : 'warn'; ?>">
									<?php echo esc_html( (string) $gm_product['statusLabel'] ); ?> · <?php echo $gm_linked ? esc_html__( 'Linked', 'gm-product-core' ) : esc_html__( 'Not linked', 'gm-product-core' ); ?>
								</span>
							</td>
							<td class="gm-home-row-actions">
								<button type="button" class="button button-small" data-gm-move="up" aria-label="<?php esc_attr_e( 'Move up', 'gm-product-core' ); ?>">↑</button>
								<button type="button" class="button button-small" data-gm-move="down" aria-label="<?php esc_attr_e( 'Move down', 'gm-product-core' ); ?>">↓</button>
								<button type="button" class="button button-small button-link-delete" data-gm-remove-selected><?php esc_html_e( 'Remove', 'gm-product-core' ); ?></button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<button type="button" class="btn small gm-home-select-products" data-gm-pick="products"><?php esc_html_e( '＋ Select Products', 'gm-product-core' ); ?></button>
		<div class="hint"><?php esc_html_e( 'Search and select published products explicitly linked to this group. Up to 4 per tab. Drag rows or use ↑ / ↓ to reorder.', 'gm-product-core' ); ?></div>

		<div class="field" style="margin-top:14px">
			<?php echo HomepageAdminFields::label( __( 'View All URL', 'gm-product-core' ), 'view_all_url', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( $gm_root . '[view_all_url]', (string) ( $gm_group['view_all_url'] ?? '' ), array( 'placeholder' => '/gm-product-group/alkaline-batteries/', 'hint' => __( 'Leave empty to use the selected Product Group archive link automatically.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<div class="field" style="margin-top:14px;max-width:360px">
			<?php echo HomepageAdminFields::label( __( 'Status', 'gm-product-core' ), 'status', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::status_select( $gm_root . '[status]', $gm_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
</div>
