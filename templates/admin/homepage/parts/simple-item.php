<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Advantages / Factory Capability 通用单项。
 *
 * @var array<string,mixed> $gm_item
 * @var int|string          $gm_index
 * @var string              $gm_root  例如 gm_homepage[advantages]
 * @var string              $gm_label Advantage|Capability
 * @var bool                $gm_mini
 */

defined( 'ABSPATH' ) || exit;

$gm_i      = is_int( $gm_index ) ? $gm_index : '__INDEX__';
$gm_title  = (string) ( $gm_item['title'] ?? '' );
$gm_status = ! isset( $gm_item['status'] ) || ! empty( $gm_item['status'] );
$gm_sort   = (string) ( $gm_item['sort_order'] ?? ( is_int( $gm_index ) ? $gm_index + 1 : '' ) );
$gm_num    = is_int( $gm_index ) ? sprintf( '%02d', $gm_index + 1 ) : 'New';
?>
<div class="repeat-card" data-gm-repeat-item data-gm-index="<?php echo esc_attr( (string) $gm_i ); ?>">
	<div class="repeat-title">
		<span><span data-gm-index-label><?php echo esc_html( $gm_num ); ?></span> · <span data-gm-item-title><?php echo esc_html( '' !== $gm_title ? $gm_title : __( 'New item', 'gm-product-core' ) ); ?></span></span>
		<span class="repeat-title__actions">
			<span class="tag <?php echo $gm_status ? 'good' : ''; ?>" data-gm-status-tag><?php echo $gm_status ? esc_html__( 'Enabled', 'gm-product-core' ) : esc_html__( 'Disabled', 'gm-product-core' ); ?></span>
			<button type="button" class="btn small button-link-delete" data-gm-remove><?php esc_html_e( 'Delete', 'gm-product-core' ); ?></button>
		</span>
	</div>
	<input type="hidden" name="<?php echo esc_attr( $gm_root ); ?>[<?php echo esc_attr( (string) $gm_i ); ?>][id]" value="<?php echo esc_attr( (string) ( $gm_item['id'] ?? '' ) ); ?>" />
	<div class="field-grid">
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Icon', 'gm-product-core' ), 'icon', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::icon_picker( $gm_root . '[' . $gm_i . '][icon]', (string) ( $gm_item['icon'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Title', 'gm-product-core' ), 'title', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( $gm_root . '[' . $gm_i . '][title]', $gm_title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field full">
			<?php echo HomepageAdminFields::label( __( 'Description', 'gm-product-core' ), 'description', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::textarea( $gm_root . '[' . $gm_i . '][description]', (string) ( $gm_item['description'] ?? '' ), array( 'rows' => 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Link URL', 'gm-product-core' ), 'link_url' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( $gm_root . '[' . $gm_i . '][link_url]', (string) ( $gm_item['link_url'] ?? '' ), array( 'placeholder' => __( 'Optional', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Sort Order', 'gm-product-core' ), 'sort_order' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input class="input" type="number" step="1" min="0" name="<?php echo esc_attr( $gm_root ); ?>[<?php echo esc_attr( (string) $gm_i ); ?>][sort_order]" value="<?php echo esc_attr( $gm_sort ); ?>" data-gm-sort-order />
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Status', 'gm-product-core' ), 'status', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::status_select( $gm_root . '[' . $gm_i . '][status]', $gm_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
</div>
