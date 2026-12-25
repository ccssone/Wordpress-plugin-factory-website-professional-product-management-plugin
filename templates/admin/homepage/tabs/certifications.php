<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Certifications Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_section     = (array) ( $gm_settings['certifications'] ?? array() );
$gm_ids         = array_values( array_unique( array_map( 'intval', (array) ( $gm_section['featured_ids'] ?? array() ) ) ) );
$gm_selected    = HomepageAdmin::selected_certificates( $gm_ids );
$gm_status      = ! isset( $gm_section['status'] ) || ! empty( $gm_section['status'] );
$gm_heading     = (string) ( $gm_section['section_heading'] ?? '' );
$gm_description = (string) ( $gm_section['section_description'] ?? '' );
$gm_view_all    = (string) ( $gm_section['view_all_text'] ?? '' );
?>
<section class="tabpane<?php echo 'certs' === $gm_active_tab ? ' active' : ''; ?>" id="certs">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Certifications', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '从 Product Management → Certificates 中选择首页精选证书。', 'gm-product-core' ); ?></p>
		</div>
		<button type="button" class="btn" data-gm-pick="certificates"><?php esc_html_e( '＋ Select Certificates', 'gm-product-core' ); ?></button>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( '重要：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '仅展示真实持有、已发布且启用的证书，并确认其适用产品/范围。最多建议 8 项。首页读取 Certificate Icon、Name、Permalink；不复制证书字段。证书图标建议透明 PNG / SVG，视觉尺寸约 96 × 96 px。', 'gm-product-core' ); ?>
	</div>
	<div class="field-grid">
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Section Eyebrow', 'gm-product-core' ), 'section_eyebrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( 'gm_homepage[certifications][section_eyebrow]', (string) ( $gm_section['section_eyebrow'] ?? '' ), array( 'hint' => __( 'Small text above the heading. Leave empty to hide it.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Section Heading', 'gm-product-core' ), 'section_heading', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( 'gm_homepage[certifications][section_heading]', $gm_heading ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Section Description', 'gm-product-core' ), 'section_description' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::textarea( 'gm_homepage[certifications][section_description]', $gm_description, array( 'rows' => 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Status', 'gm-product-core' ), 'status', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::status_select( 'gm_homepage[certifications][status]', $gm_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Selected Certificates', 'gm-product-core' ); ?></strong>
			<span class="tag"><span data-gm-count><?php echo esc_html( (string) count( $gm_selected ) ); ?></span> / 8 <?php esc_html_e( 'selected', 'gm-product-core' ); ?></span>
		</div>
		<div class="panel-body">
			<table class="table" data-gm-selected-objects="certificates">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Order', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Certificate Icon', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Certificate Name', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'gm-product-core' ); ?></th>
					</tr>
				</thead>
				<tbody data-gm-sortable="objects">
					<?php if ( ! $gm_selected ) : ?>
						<tr class="gm-home-empty-row"><td colspan="5"><?php esc_html_e( 'No certificates selected yet.', 'gm-product-core' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $gm_selected as $gm_position => $gm_item ) : ?>
							<tr data-gm-selected-row data-id="<?php echo esc_attr( (string) $gm_item['id'] ); ?>">
								<td>
									<span class="gm-drag" aria-hidden="true">⠿</span>
									<span data-gm-position><?php echo esc_html( (string) ( $gm_position + 1 ) ); ?></span>
								</td>
								<td>
									<?php if ( ! empty( $gm_item['iconUrl'] ) ) : ?>
										<img class="gm-home-object-icon" src="<?php echo esc_url( (string) $gm_item['iconUrl'] ); ?>" alt="" />
									<?php else : ?>
										<span class="cert-seal"><?php echo esc_html( (string) $gm_item['seal'] ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<strong><?php echo esc_html( (string) $gm_item['title'] ); ?></strong>
									<input type="hidden" name="gm_homepage[certifications][featured_ids][]" value="<?php echo esc_attr( (string) $gm_item['id'] ); ?>" />
								</td>
								<td><span class="tag <?php echo 'publish' === $gm_item['status'] ? 'good' : 'warn'; ?>"><?php echo esc_html( (string) $gm_item['statusLabel'] ); ?></span></td>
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
			<div class="hint"><?php esc_html_e( 'Drag rows or use ↑ / ↓ to reorder. Certificates that are deleted, drafted or disabled are hidden on the frontend, but their IDs stay in the configuration.', 'gm-product-core' ); ?></div>
		</div>
	</div>
	<div class="field" style="max-width:420px">
		<?php echo HomepageAdminFields::label( __( 'View All Text', 'gm-product-core' ), 'view_all_text', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo HomepageAdminFields::text( 'gm_homepage[certifications][view_all_text]', $gm_view_all, array( 'placeholder' => __( 'View All Certifications', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</section>
