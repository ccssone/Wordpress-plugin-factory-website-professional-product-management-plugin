<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Customization 图文项。
 *
 * @var array<string,mixed> $gm_item
 * @var int|string          $gm_index
 */

defined( 'ABSPATH' ) || exit;

$gm_i        = is_int( $gm_index ) ? $gm_index : '__INDEX__';
$gm_root     = 'gm_homepage[customization][items][' . $gm_i . ']';
$gm_heading  = (string) ( $gm_item['heading'] ?? '' );
$gm_status   = ! isset( $gm_item['status'] ) || ! empty( $gm_item['status'] );
$gm_sort     = (string) ( $gm_item['sort_order'] ?? ( is_int( $gm_index ) ? $gm_index + 1 : '' ) );
$gm_expanded = ! is_int( $gm_index ) || 0 === $gm_index;
$gm_label    = is_int( $gm_index ) ? sprintf( '%02d', $gm_index + 1 ) : 'New';
?>
<div class="panel<?php echo $gm_expanded ? '' : ' is-collapsed'; ?>" data-gm-repeat-item data-gm-index="<?php echo esc_attr( (string) $gm_i ); ?>" data-gm-collapsible>
	<div class="panel-head">
		<strong><?php esc_html_e( 'Customization Item', 'gm-product-core' ); ?> <span data-gm-index-label><?php echo esc_html( $gm_label ); ?></span> · <span data-gm-item-title><?php echo esc_html( '' !== $gm_heading ? $gm_heading : __( 'New item', 'gm-product-core' ) ); ?></span></strong>
		<div class="panel-head__actions">
			<span class="tag <?php echo $gm_status ? 'good' : ''; ?>" data-gm-status-tag><?php echo $gm_status ? esc_html__( 'Enabled', 'gm-product-core' ) : esc_html__( 'Disabled', 'gm-product-core' ); ?></span>
			<button type="button" class="btn small" data-gm-toggle><?php echo $gm_expanded ? esc_html__( 'Collapse', 'gm-product-core' ) : esc_html__( 'Expand', 'gm-product-core' ); ?></button>
			<button type="button" class="btn small button-link-delete" data-gm-remove><?php esc_html_e( 'Delete', 'gm-product-core' ); ?></button>
		</div>
	</div>
	<div class="panel-body">
		<input type="hidden" name="<?php echo esc_attr( $gm_root ); ?>[id]" value="<?php echo esc_attr( (string) ( $gm_item['id'] ?? '' ) ); ?>" />
		<div class="field-grid">
			<div class="field full">
				<?php echo HomepageAdminFields::label( __( 'Image', 'gm-product-core' ), 'image_id', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php
				echo HomepageAdminFields::media( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					$gm_root . '[image_id]',
					(int) ( $gm_item['image_id'] ?? 0 ),
					__( '4:3<br>1200 × 900', 'gm-product-core' ),
					__( 'Media library Attachment ID; WebP recommended. If empty, the built-in placeholder is used.', 'gm-product-core' ),
					array( 'title' => __( 'Select customization image', 'gm-product-core' ) )
				);
				?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Image Alt', 'gm-product-core' ), 'image_alt', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[image_alt]', (string) ( $gm_item['image_alt'] ?? '' ), array( 'placeholder' => __( 'Custom battery pack assembly', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Category Label', 'gm-product-core' ), 'category_label' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[category_label]', (string) ( $gm_item['category_label'] ?? '' ), array( 'placeholder' => '01 / PACK SOLUTIONS' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field full">
				<?php echo HomepageAdminFields::label( __( 'Heading', 'gm-product-core' ), 'heading', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[heading]', $gm_heading ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field full">
				<?php echo HomepageAdminFields::label( __( 'Description', 'gm-product-core' ), 'description', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::textarea( $gm_root . '[description]', (string) ( $gm_item['description'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Button Text', 'gm-product-core' ), 'button_text', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[button_text]', (string) ( $gm_item['button_text'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Button URL', 'gm-product-core' ), 'button_url', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[button_url]', (string) ( $gm_item['button_url'] ?? '' ), array( 'placeholder' => '/contact/' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Sort Order', 'gm-product-core' ), 'sort_order', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input class="input" type="number" step="1" min="0" name="<?php echo esc_attr( $gm_root ); ?>[sort_order]" value="<?php echo esc_attr( $gm_sort ); ?>" data-gm-sort-order />
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Status', 'gm-product-core' ), 'status', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::status_select( $gm_root . '[status]', $gm_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
	</div>
</div>
