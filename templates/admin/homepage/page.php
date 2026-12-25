<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Homepage 后台页面。
 *
 * @var array<string,mixed>            $gm_settings
 * @var string[]                       $gm_errors
 * @var string[]                       $gm_warnings
 * @var bool                           $gm_saved
 * @var string                         $gm_last_saved
 * @var string                         $gm_preview_url
 * @var string                         $gm_active_tab
 * @var array<int,array<string,mixed>> $gm_groups
 * @var string                         $gm_page_url
 * @var HomepageAdmin                  $gm_admin
 */

defined( 'ABSPATH' ) || exit;

$gm_tabs = array(
	'hero'         => array(
		'label' => __( '1. Hero Banners', 'gm-product-core' ),
		'file'  => 'hero.php',
	),
	'advantages'   => array(
		'label' => __( '2. Advantages', 'gm-product-core' ),
		'file'  => 'advantages.php',
	),
	'products'     => array(
		'label' => __( '3. Products', 'gm-product-core' ),
		'file'  => 'products.php',
	),
	'applications' => array(
		'label' => __( '4. Applications', 'gm-product-core' ),
		'file'  => 'applications.php',
	),
	'custom'       => array(
		'label' => __( '5. Customization', 'gm-product-core' ),
		'file'  => 'customization.php',
	),
	'factory'      => array(
		'label' => __( '6. Factory', 'gm-product-core' ),
		'file'  => 'factory.php',
	),
	'certs'        => array(
		'label' => __( '7. Certifications', 'gm-product-core' ),
		'file'  => 'certifications.php',
	),
	'cta'          => array(
		'label' => __( '8. CTA & Footer', 'gm-product-core' ),
		'file'  => 'cta.php',
	),
	'seo'          => array(
		'label' => __( '9. SEO Settings', 'gm-product-core' ),
		'file'  => 'seo.php',
	),
	'other'        => array(
		'label' => __( '10. Other Control', 'gm-product-core' ),
		'file'  => 'other.php',
	),
);

if ( ! isset( $gm_tabs[ $gm_active_tab ] ) ) {
	$gm_active_tab = 'hero';
}
?>
<div class="wrap gm-home-admin" data-gm-home-admin>
	<div class="topline">
		<div>
			<h1 class="page-title"><?php esc_html_e( 'Homepage Settings', 'gm-product-core' ); ?></h1>
			<div class="subtle"><?php esc_html_e( 'Homepage Backend V1.0 · 首页主体内容管理', 'gm-product-core' ); ?></div>
			<div class="gm-home-dirty" data-gm-home-dirty hidden><?php esc_html_e( 'Unsaved changes', 'gm-product-core' ); ?></div>
		</div>
		<div class="actions">
			<button type="button" class="btn" data-gm-home-preview><?php esc_html_e( 'Preview', 'gm-product-core' ); ?></button>
			<button type="submit" form="gm-home-form" class="btn primary" data-gm-home-save><?php esc_html_e( 'Save Changes', 'gm-product-core' ); ?></button>
		</div>
	</div>

	<div class="gm-home-notice">
		<b><?php esc_html_e( '统一保存机制：', 'gm-product-core' ); ?></b>
		<?php
		echo wp_kses_post(
			__( '所有 Tab 共用同一份配置。切换 Tab 不会自动保存；请在编辑完成后点击页面顶部或底部的 <b>Save Changes</b>。Preview 将提示选择预览已保存版本或先保存再预览。', 'gm-product-core' )
		);
		?>
	</div>

	<?php if ( $gm_saved ) : ?>
		<div class="gm-home-notice is-success">
			<b><?php esc_html_e( 'Saved Successfully.', 'gm-product-core' ); ?></b>
			<?php if ( '' !== $gm_last_saved ) : ?>
				<span><?php esc_html_e( 'Last saved:', 'gm-product-core' ); ?> <?php echo esc_html( $gm_last_saved ); ?></span>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $gm_errors ) : ?>
		<div class="gm-home-notice is-error">
			<b><?php esc_html_e( 'The homepage settings were not saved.', 'gm-product-core' ); ?></b>
			<ul>
				<?php foreach ( $gm_errors as $gm_error ) : ?>
					<li><?php echo esc_html( (string) $gm_error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ( $gm_saved && $gm_warnings ) : ?>
		<div class="gm-home-notice warn">
			<b><?php esc_html_e( 'Saved with warnings', 'gm-product-core' ); ?></b>
			<ul>
				<?php foreach ( $gm_warnings as $gm_warning ) : ?>
					<li><?php echo esc_html( (string) $gm_warning ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="tabs" role="tablist">
		<?php foreach ( $gm_tabs as $gm_tab_key => $gm_tab ) : ?>
			<button type="button" class="tab<?php echo $gm_tab_key === $gm_active_tab ? ' active' : ''; ?>" data-tab="<?php echo esc_attr( $gm_tab_key ); ?>" role="tab" aria-selected="<?php echo $gm_tab_key === $gm_active_tab ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $gm_tab_key ); ?>">
				<?php echo esc_html( (string) $gm_tab['label'] ); ?>
			</button>
		<?php endforeach; ?>
	</div>

	<form id="gm-home-form" method="post" action="<?php echo esc_url( $gm_page_url ); ?>" data-gm-home-form autocomplete="off" novalidate="novalidate">
		<?php wp_nonce_field( HomepageAdmin::NONCE_ACTION, HomepageAdmin::NONCE_NAME ); ?>
		<input type="hidden" name="gm_homepage_active_tab" value="<?php echo esc_attr( $gm_active_tab ); ?>" data-gm-active-tab />
		<input type="hidden" name="gm_home_preview" value="0" data-gm-preview-flag />

		<div class="content">
			<?php foreach ( $gm_tabs as $gm_tab_key => $gm_tab ) : ?>
				<?php
				$gm_tab_file = GM_CORE_PATH . 'templates/admin/homepage/tabs/' . $gm_tab['file'];

				if ( is_readable( $gm_tab_file ) ) {
					include $gm_tab_file;
				}
				?>
			<?php endforeach; ?>

			<div class="bottom-actions">
				<span class="muted-small">
					<?php esc_html_e( 'All tabs are saved together · Last saved:', 'gm-product-core' ); ?>
					<?php echo '' !== $gm_last_saved ? esc_html( $gm_last_saved ) : '—'; ?>
				</span>
				<div class="actions">
					<button type="button" class="btn" data-gm-home-preview><?php esc_html_e( 'Preview', 'gm-product-core' ); ?></button>
					<button type="submit" class="btn primary" data-gm-home-save><?php esc_html_e( 'Save Changes', 'gm-product-core' ); ?></button>
				</div>
			</div>
		</div>
	</form>

	<div class="footer-note">
		<?php esc_html_e( 'Homepage CSS/JS loads only on the homepage and its preview. Header and footer are rendered by the active WordPress theme.', 'gm-product-core' ); ?>
	</div>

	<div class="gm-home-modal" data-gm-home-preview-modal hidden>
		<div class="gm-home-modal__box" role="dialog" aria-modal="true" aria-labelledby="gm-home-preview-title">
			<h2 id="gm-home-preview-title"><?php esc_html_e( 'Preview Homepage', 'gm-product-core' ); ?></h2>
			<p data-gm-home-preview-text><?php esc_html_e( 'You have unsaved changes. Preview the saved version, or save first and then preview.', 'gm-product-core' ); ?></p>
			<div class="gm-home-modal__actions">
				<button type="button" class="btn primary" data-gm-preview-save><?php esc_html_e( 'Save & Preview', 'gm-product-core' ); ?></button>
				<button type="button" class="btn" data-gm-preview-saved><?php esc_html_e( 'Preview Saved Version', 'gm-product-core' ); ?></button>
				<button type="button" class="btn dark" data-gm-preview-cancel><?php esc_html_e( 'Cancel', 'gm-product-core' ); ?></button>
			</div>
		</div>
	</div>

	<div class="gm-home-icon-picker" data-gm-icon-picker hidden>
		<div class="gm-home-picker__box gm-home-icon-picker__box" role="dialog" aria-modal="true" aria-labelledby="gm-home-icon-picker-title">
			<div class="gm-home-picker__head">
				<strong id="gm-home-icon-picker-title"><?php esc_html_e( 'Choose an Icon', 'gm-product-core' ); ?></strong>
				<button type="button" class="gm-home-picker__close" data-gm-icon-picker-close aria-label="<?php esc_attr_e( 'Close', 'gm-product-core' ); ?>">×</button>
			</div>
			<div class="gm-home-icon-picker__groups" data-gm-icon-picker-grid>
				<?php foreach ( HomepageIcons::groups() as $gm_icon_group_key => $gm_icon_group ) : ?>
					<div class="gm-home-icon-picker__group" data-gm-icon-group="<?php echo esc_attr( $gm_icon_group_key ); ?>">
						<div class="gm-home-icon-picker__group-title">
							<?php echo esc_html( (string) ( $gm_icon_group['label'] ?? '' ) ); ?>
							<span><?php echo esc_html( (string) count( (array) ( $gm_icon_group['icons'] ?? array() ) ) ); ?></span>
						</div>
						<div class="gm-home-icon-picker__grid">
							<?php foreach ( (array) ( $gm_icon_group['icons'] ?? array() ) as $gm_icon_key => $gm_icon_label ) : ?>
								<button type="button" class="gm-home-icon-picker__option" data-gm-icon-option="<?php echo esc_attr( $gm_icon_key ); ?>" title="<?php echo esc_attr( $gm_icon_key ); ?>">
									<span class="gm-home-icon-picker__svg"><?php echo HomepageIcons::svg( $gm_icon_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="gm-home-icon-picker__label"><?php echo esc_html( $gm_icon_label ); ?></span>
									<span class="gm-home-icon-picker__code"><?php echo esc_html( $gm_icon_key ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="gm-home-picker__foot">
				<span class="muted-small"><?php esc_html_e( 'Click an icon to apply it to the current item.', 'gm-product-core' ); ?></span>
				<button type="button" class="btn" data-gm-icon-picker-cancel><?php esc_html_e( 'Cancel', 'gm-product-core' ); ?></button>
			</div>
		</div>
	</div>

	<div class="gm-home-picker" data-gm-picker hidden>
		<div class="gm-home-picker__box" role="dialog" aria-modal="true" aria-labelledby="gm-home-picker-title">
			<div class="gm-home-picker__head">
				<strong id="gm-home-picker-title" data-gm-picker-title><?php esc_html_e( 'Select items', 'gm-product-core' ); ?></strong>
				<button type="button" class="gm-home-picker__close" data-gm-picker-close aria-label="<?php esc_attr_e( 'Close', 'gm-product-core' ); ?>">×</button>
			</div>
			<div class="gm-home-picker__search">
				<input type="search" class="input" data-gm-picker-search placeholder="<?php esc_attr_e( 'Search…', 'gm-product-core' ); ?>" />
			</div>
			<div class="gm-home-picker__list" data-gm-picker-list></div>
			<div class="gm-home-picker__foot">
				<span class="muted-small" data-gm-picker-count></span>
				<span class="gm-home-picker__foot-actions">
					<button type="button" class="btn" data-gm-picker-cancel><?php esc_html_e( 'Cancel', 'gm-product-core' ); ?></button>
					<button type="button" class="btn primary" data-gm-picker-apply><?php esc_html_e( 'Add Selected', 'gm-product-core' ); ?></button>
				</span>
			</div>
		</div>
	</div>
</div>
<script type="application/json" data-gm-home-config>
	<?php
	echo wp_json_encode(
		array(
			'previewUrl' => $gm_preview_url,
			'limits'     => array(
				'banners'  => 6,
				'products' => 4,
				'objects'  => 8,
			),
		),
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
	);
	?>
</script>
