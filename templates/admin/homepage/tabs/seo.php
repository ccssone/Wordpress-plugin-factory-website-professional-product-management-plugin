<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * SEO Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_seo    = (array) ( $gm_settings['seo'] ?? array() );
$gm_archives = isset( $gm_seo['archives'] ) && is_array( $gm_seo['archives'] ) ? $gm_seo['archives'] : array();
$gm_archive_keys = HomepageData::archive_seo_keys();
$gm_h1     = (string) HomepageData::seo_data( $gm_settings )['h1'];
$gm_apps   = (string) ( $gm_settings['applications']['section_heading'] ?? '' );
$gm_factory = (string) ( $gm_settings['factory']['section_heading'] ?? '' );
$gm_certs  = (string) ( $gm_settings['certifications']['section_heading'] ?? '' );
$gm_index  = ! isset( $gm_seo['robots_index'] ) || ! empty( $gm_seo['robots_index'] );
?>
<section class="tabpane<?php echo 'seo' === $gm_active_tab ? ' active' : ''; ?>" id="seo">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'SEO Settings', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '首页 SEO 元数据与索引控制。', 'gm-product-core' ); ?></p>
		</div>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( 'SEO 注意事项：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '若网站已启用 SEO 插件，应明确唯一输出来源，避免重复 Title、Description、Canonical 或 Schema。默认 Canonical 使用首页规范 URL。首页 Schema 包含 Organization、WebSite、WebPage；不得虚构价格、库存、Offer、评分。', 'gm-product-core' ); ?>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Search Engine Metadata', 'gm-product-core' ); ?></strong>
		</div>
		<div class="panel-body">
			<div class="field-grid">
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'SEO Title', 'gm-product-core' ), 'seo_title', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[seo][title]', (string) ( $gm_seo['title'] ?? '' ), array( 'hint' => __( 'Suggested length: 50–60 characters. Actual SERP truncation varies by device.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Meta Description', 'gm-product-core' ), 'meta_description', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::textarea( 'gm_homepage[seo][description]', (string) ( $gm_seo['description'] ?? '' ), array( 'rows' => 3, 'hint' => __( 'Suggested length: 140–160 characters. Describe the business naturally; do not stuff keywords.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Canonical URL Override', 'gm-product-core' ), 'canonical_url' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[seo][canonical_url]', (string) ( $gm_seo['canonical_url'] ?? '' ), array( 'placeholder' => __( 'Leave blank to use the homepage canonical URL', 'gm-product-core' ), 'hint' => __( 'Usually leave blank. Only enter a complete canonical URL when explicitly required.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Open Graph Image', 'gm-product-core' ), 'og_image_id' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php
					echo HomepageAdminFields::media( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						'gm_homepage[seo][og_image_id]',
						(int) ( $gm_seo['og_image_id'] ?? 0 ),
						__( 'OG Image<br>1200 × 630', 'gm-product-core' ),
						__( 'Recommended 1200 × 630 px. Keep important text away from the edges.', 'gm-product-core' ),
						array( 'title' => __( 'Select Open Graph image', 'gm-product-core' ) )
					);
					?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Robots Index', 'gm-product-core' ), 'robots_index', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php
					echo HomepageAdminFields::select( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						'gm_homepage[seo][robots_index]',
						$gm_index ? '1' : '0',
						array(
							'1' => __( 'Index, Follow', 'gm-product-core' ),
							'0' => __( 'Noindex, Follow', 'gm-product-core' ),
						),
						array( 'hint' => __( 'The live homepage is normally Index, Follow; the Preview page is always forced to Noindex.', 'gm-product-core' ) )
					);
					?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'H1 Heading', 'gm-product-core' ), '', false, 'gm-home-seo-h1' ); ?>
					<input class="input" id="gm-home-seo-h1" type="text" readonly="readonly" value="<?php echo esc_attr( $gm_h1 ); ?>" />
					<div class="hint"><?php esc_html_e( 'Output from the first enabled Banner Heading. Do not add a second H1.', 'gm-product-core' ); ?></div>
				</div>
			</div>
		</div>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'List Page SEO (Product / Application / FAQ / Certificate / Service)', 'gm-product-core' ); ?></strong>
		</div>
		<div class="panel-body">
			<p class="hint"><?php esc_html_e( 'These settings control the title, meta description, canonical and robots tags of the five list pages. Leave a field blank to use the automatic value shown as placeholder.', 'gm-product-core' ); ?></p>
			<?php foreach ( $gm_archive_keys as $gm_key => $gm_meta ) : ?>
				<?php
				$gm_row    = isset( $gm_archives[ $gm_key ] ) && is_array( $gm_archives[ $gm_key ] ) ? $gm_archives[ $gm_key ] : array();
				$gm_index  = ! isset( $gm_row['robots_index'] ) || ! empty( $gm_row['robots_index'] );
				$gm_follow = ! isset( $gm_row['robots_follow'] ) || ! empty( $gm_row['robots_follow'] );
				$gm_robots = ( $gm_index ? 'index' : 'noindex' ) . ',' . ( $gm_follow ? 'follow' : 'nofollow' );
				$gm_name   = 'gm_homepage[seo][archives][' . $gm_key . ']';
				$gm_fallback = (string) HomepageData::archive_seo( $gm_key )['fallback_link'];
				?>
				<h3 class="gm-subtitle"><?php echo esc_html( (string) $gm_meta['label'] ); ?></h3>
				<div class="field-grid">
					<div class="field full">
						<?php echo HomepageAdminFields::label( __( 'SEO Title', 'gm-product-core' ), 'title', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo HomepageAdminFields::text( $gm_name . '[title]', (string) ( $gm_row['title'] ?? '' ), array( 'placeholder' => __( 'Leave blank to use the archive title', 'gm-product-core' ), 'hint' => __( 'Suggested length: 50–60 characters.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<div class="field full">
						<?php echo HomepageAdminFields::label( __( 'Meta Description', 'gm-product-core' ), 'description', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo HomepageAdminFields::textarea( $gm_name . '[description]', (string) ( $gm_row['description'] ?? '' ), array( 'rows' => 2, 'placeholder' => __( 'Leave blank to let the SEO plugin / archive description handle it', 'gm-product-core' ), 'hint' => __( 'Suggested length: 140–160 characters.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<div class="field">
						<?php echo HomepageAdminFields::label( __( 'Canonical URL Override', 'gm-product-core' ), 'canonical_url', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo HomepageAdminFields::text( $gm_name . '[canonical_url]', (string) ( $gm_row['canonical_url'] ?? '' ), array( 'placeholder' => '' !== $gm_fallback ? $gm_fallback : __( 'Leave blank to use the list page URL', 'gm-product-core' ), 'hint' => __( 'Usually leave blank. Only enter a complete https:// URL when required.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<div class="field">
						<?php echo HomepageAdminFields::label( __( 'Robots', 'gm-product-core' ), 'robots', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php
						echo HomepageAdminFields::select( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							$gm_name . '[robots]',
							$gm_robots,
							array(
								'index,follow'    => __( 'Index, Follow', 'gm-product-core' ),
								'noindex,follow'  => __( 'Noindex, Follow', 'gm-product-core' ),
								'index,nofollow'  => __( 'Index, Nofollow', 'gm-product-core' ),
								'noindex,nofollow' => __( 'Noindex, Nofollow', 'gm-product-core' ),
							),
							array( 'hint' => __( 'The five list pages are normally Index, Follow.', 'gm-product-core' ) )
						);
						?>
					</div>
					<?php if ( 'faq' === $gm_key ) : ?>
						<div class="field full">
							<?php echo HomepageAdminFields::label( __( 'FAQ Page (auto-linked archive)', 'gm-product-core' ), 'faq_page', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input class="input" type="text" readonly="readonly" value="<?php echo esc_attr( $gm_fallback ); ?>" />
							<div class="hint"><?php esc_html_e( 'The FAQ list is the /faq/ archive and is linked automatically by post type — no page selection is needed. The fields above apply to that page.', 'gm-product-core' ); ?></div>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Homepage Heading Structure', 'gm-product-core' ); ?></strong>
		</div>
		<div class="panel-body">
			<table class="table">
				<tbody>
					<tr><th>H1</th><td><?php echo esc_html( $gm_h1 ); ?></td><td><span class="tag"><?php esc_html_e( '1 only', 'gm-product-core' ); ?></span></td></tr>
					<tr><th>H2</th><td><?php esc_html_e( 'Wholesale Battery Products', 'gm-product-core' ); ?></td><td><?php esc_html_e( 'Products section', 'gm-product-core' ); ?></td></tr>
					<tr><th>H2</th><td><?php echo esc_html( $gm_apps ); ?></td><td><?php esc_html_e( 'Applications section', 'gm-product-core' ); ?></td></tr>
					<tr><th>H2</th><td><?php esc_html_e( 'OEM Battery Customization', 'gm-product-core' ); ?></td><td><?php esc_html_e( 'Customization section', 'gm-product-core' ); ?></td></tr>
					<tr><th>H2</th><td><?php echo esc_html( $gm_factory ); ?></td><td><?php esc_html_e( 'Factory section', 'gm-product-core' ); ?></td></tr>
					<tr><th>H2</th><td><?php echo esc_html( $gm_certs ); ?></td><td><?php esc_html_e( 'Certificates section', 'gm-product-core' ); ?></td></tr>
				</tbody>
			</table>
		</div>
	</div>
</section>
