<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Applications Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_section    = (array) ( $gm_settings['applications'] ?? array() );
$gm_ids        = array_values( array_unique( array_map( 'intval', (array) ( $gm_section['featured_ids'] ?? array() ) ) ) );
$gm_selected   = HomepageAdmin::selected_applications( $gm_ids );
$gm_status     = ! isset( $gm_section['status'] ) || ! empty( $gm_section['status'] );
$gm_heading    = (string) ( $gm_section['section_heading'] ?? '' );
$gm_description = (string) ( $gm_section['section_description'] ?? '' );
?>
<section class="tabpane<?php echo 'applications' === $gm_active_tab ? ' active' : ''; ?>" id="applications">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Battery Application Solutions', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '从 Product Management → Applications 中选择已发布应用。', 'gm-product-core' ); ?></p>
		</div>
		<button type="button" class="btn" data-gm-pick="applications"><?php esc_html_e( '＋ Select Applications', 'gm-product-core' ); ?></button>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( '选择限制：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '最多建议 8 项。这里只保存 Application ID 与排序，不复制应用内容。前端自动读取图标、标题、短描述和 Permalink；对象被删除、草稿或停用时自动跳过。', 'gm-product-core' ); ?>
	</div>
	<div class="field-grid">
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Section Eyebrow', 'gm-product-core' ), 'section_eyebrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( 'gm_homepage[applications][section_eyebrow]', (string) ( $gm_section['section_eyebrow'] ?? '' ), array( 'hint' => __( 'Small text above the heading. Leave empty to hide it.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Section Heading', 'gm-product-core' ), 'section_heading', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( 'gm_homepage[applications][section_heading]', $gm_heading ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Section Description', 'gm-product-core' ), 'section_description' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::textarea( 'gm_homepage[applications][section_description]', $gm_description, array( 'rows' => 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Status', 'gm-product-core' ), 'status', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::status_select( 'gm_homepage[applications][status]', $gm_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Selected Applications', 'gm-product-core' ); ?></strong>
			<span class="tag"><span data-gm-count><?php echo esc_html( (string) count( $gm_selected ) ); ?></span> / 8 <?php esc_html_e( 'selected', 'gm-product-core' ); ?></span>
		</div>
		<div class="panel-body">
			<table class="table" data-gm-selected-objects="applications">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Order', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Icon', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Application', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'gm-product-core' ); ?></th>
					</tr>
				</thead>
				<tbody data-gm-sortable="objects">
					<?php if ( ! $gm_selected ) : ?>
						<tr class="gm-home-empty-row"><td colspan="5"><?php esc_html_e( 'No applications selected yet.', 'gm-product-core' ); ?></td></tr>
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
										<span class="gm-home-object-icon gm-home-object-icon--svg"><?php echo HomepageIcons::svg( (string) $gm_item['iconKey'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<?php endif; ?>
								</td>
								<td>
									<strong><?php echo esc_html( (string) $gm_item['title'] ); ?></strong>
									<input type="hidden" name="gm_homepage[applications][featured_ids][]" value="<?php echo esc_attr( (string) $gm_item['id'] ); ?>" />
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
			<div class="hint"><?php esc_html_e( 'Drag rows or use ↑ / ↓ to reorder. Duplicate IDs are removed when saved.', 'gm-product-core' ); ?></div>
		</div>
	</div>
</section>
