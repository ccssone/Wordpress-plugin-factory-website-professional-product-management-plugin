<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Hero Banner 单项。
 *
 * @var array<string,mixed> $gm_banner
 * @var int|string          $gm_index
 * @var array<string,mixed> $gm_settings
 */

defined( 'ABSPATH' ) || exit;

$gm_i        = is_int( $gm_index ) ? $gm_index : '__INDEX__';
$gm_root     = 'gm_homepage[hero][banners][' . $gm_i . ']';
$gm_name     = (string) ( $gm_banner['name'] ?? '' );
$gm_heading  = (string) ( $gm_banner['heading'] ?? '' );
$gm_status   = ! isset( $gm_banner['status'] ) || ! empty( $gm_banner['status'] );
$gm_sort     = (string) ( $gm_banner['sort_order'] ?? ( is_int( $gm_index ) ? $gm_index + 1 : '' ) );
$gm_expanded = ! is_int( $gm_index ) || 0 === $gm_index;
$gm_label    = is_int( $gm_index ) ? sprintf( '%02d', $gm_index + 1 ) : 'New';
?>
<div class="panel<?php echo $gm_expanded ? '' : ' is-collapsed'; ?>" data-gm-repeat-item data-gm-index="<?php echo esc_attr( (string) $gm_i ); ?>" data-gm-collapsible>
	<div class="panel-head">
		<strong>Banner <span data-gm-index-label><?php echo esc_html( $gm_label ); ?></span> · <span data-gm-item-title><?php echo esc_html( '' !== $gm_name ? $gm_name : __( 'New banner', 'gm-product-core' ) ); ?></span></strong>
		<div class="panel-head__actions">
			<span class="tag <?php echo $gm_status ? 'good' : ''; ?>" data-gm-status-tag><?php echo $gm_status ? esc_html__( 'Enabled', 'gm-product-core' ) : esc_html__( 'Disabled', 'gm-product-core' ); ?> · <?php esc_html_e( 'Sort', 'gm-product-core' ); ?> <?php echo esc_html( $gm_sort ); ?></span>
			<button type="button" class="btn small" data-gm-toggle><?php echo $gm_expanded ? esc_html__( 'Collapse', 'gm-product-core' ) : esc_html__( 'Expand Banner Fields', 'gm-product-core' ); ?></button>
			<button type="button" class="btn small button-link-delete" data-gm-remove><?php esc_html_e( 'Delete', 'gm-product-core' ); ?></button>
		</div>
	</div>
	<div class="panel-body">
		<input type="hidden" name="<?php echo esc_attr( $gm_root ); ?>[id]" value="<?php echo esc_attr( (string) ( $gm_banner['id'] ?? '' ) ); ?>" />
		<div class="field-grid">
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Banner Name', 'gm-product-core' ), 'name', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[name]', $gm_name, array( 'id' => 'gm-home-banner-' . $gm_i . '-name' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Status', 'gm-product-core' ), 'status', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::status_select( $gm_root . '[status]', $gm_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field full">
				<?php echo HomepageAdminFields::label( __( 'Desktop Image', 'gm-product-core' ), 'desktop_image_id', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php
				echo HomepageAdminFields::media( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					$gm_root . '[desktop_image_id]',
					(int) ( $gm_banner['desktop_image_id'] ?? 0 ),
					__( 'Desktop<br>1920 × 720', 'gm-product-core' ),
					__( 'Recommended 1920 × 720 px, at least 1600 px wide. Stores the media library Attachment ID. If empty, the built-in placeholder is used until a real photo is selected.', 'gm-product-core' ),
					array( 'title' => __( 'Select desktop banner image', 'gm-product-core' ) )
				);
				?>
			</div>
			<div class="field full">
				<?php echo HomepageAdminFields::label( __( 'Mobile Image', 'gm-product-core' ), 'mobile_image_id' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php
				echo HomepageAdminFields::media( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					$gm_root . '[mobile_image_id]',
					(int) ( $gm_banner['mobile_image_id'] ?? 0 ),
					__( 'Mobile<br>750 × 900', 'gm-product-core' ),
					__( 'Recommended 750 × 900 px. Falls back to the Desktop Image when empty.', 'gm-product-core' ),
					array( 'title' => __( 'Select mobile banner image', 'gm-product-core' ) )
				);
				?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Image Alt Text', 'gm-product-core' ), 'image_alt', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[image_alt]', (string) ( $gm_banner['image_alt'] ?? '' ), array( 'placeholder' => __( 'Describe the factory / battery scene', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Sort Order', 'gm-product-core' ), 'sort_order', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input class="input" type="number" step="1" min="0" name="<?php echo esc_attr( $gm_root ); ?>[sort_order]" value="<?php echo esc_attr( $gm_sort ); ?>" data-gm-sort-order />
			</div>
			<div class="field full">
				<?php echo HomepageAdminFields::label( __( 'Main Heading', 'gm-product-core' ), 'heading', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[heading]', $gm_heading, array( 'hint' => __( 'The first enabled Banner Heading is the only H1 on the homepage. Other banners do not create extra H1 tags.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field full">
				<?php echo HomepageAdminFields::label( __( 'Subheading', 'gm-product-core' ), 'subheading', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::textarea( $gm_root . '[subheading]', (string) ( $gm_banner['subheading'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Button Text', 'gm-product-core' ), 'button_text', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[button_text]', (string) ( $gm_banner['button_text'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="field">
				<?php echo HomepageAdminFields::label( __( 'Button URL', 'gm-product-core' ), 'button_url', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo HomepageAdminFields::text( $gm_root . '[button_url]', (string) ( $gm_banner['button_url'] ?? '' ), array( 'placeholder' => '/gm-product-group/' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
		<?php echo HomepageAdminFields::sync_checkbox( $gm_status, __( 'Enable this banner', 'gm-product-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</div>
