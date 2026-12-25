<?php
/**
 * 产品关联内容：规格书 / 认证 / 应用 / 定制服务 / FAQ。
 *
 * @package GMProductCore
 *
 * @var array $gm 模板上下文。
 */

defined( 'ABSPATH' ) || exit;

$gm_has_any = $gm['datasheets'] || $gm['certificates'] || $gm['applications'] || $gm['services'] || $gm['faqs'];

if ( ! $gm_has_any ) {
	return;
}
?>

<?php if ( $gm['datasheets'] ) : ?>
	<section class="gm-section" id="datasheets">
		<h2 class="gm-section__title"><?php esc_html_e( 'Datasheets', 'gm-product-core' ); ?></h2>
		<ul class="gm-datasheet-list">
			<?php foreach ( $gm['datasheets'] as $gm_sheet ) : ?>
				<li>
					<a class="gm-btn" href="<?php echo esc_url( (string) $gm_sheet['url'] ); ?>" target="_blank" rel="noopener">
						<?php echo esc_html( (string) $gm_sheet['title'] ); ?>
					</a>
					<span class="gm-datasheet-list__meta">
						<?php
						$gm_meta = array_filter(
							array(
								(string) $gm_sheet['version'],
								(string) $gm_sheet['language'],
							)
						);

						echo esc_html( implode( ' · ', $gm_meta ) );
						?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<?php if ( $gm['certificates'] ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title"><?php esc_html_e( 'Certifications', 'gm-product-core' ); ?></h2>
		<div class="gm-cards gm-cards--three">
			<?php foreach ( $gm['certificates'] as $gm_item ) : ?>
				<a class="gm-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
					<?php if ( '' !== (string) $gm_item['icon_url'] ) : ?>
						<img class="gm-card__icon" src="<?php echo esc_url( (string) $gm_item['icon_url'] ); ?>" alt="" loading="lazy" />
					<?php endif; ?>
					<h3 class="gm-card__title"><?php echo esc_html( (string) $gm_item['title'] ); ?></h3>
					<?php if ( '' !== (string) $gm_item['excerpt'] ) : ?>
						<p class="gm-card__desc"><?php echo esc_html( (string) $gm_item['excerpt'] ); ?></p>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $gm['applications'] ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title"><?php esc_html_e( 'Applications', 'gm-product-core' ); ?></h2>
		<div class="gm-cards gm-cards--three">
			<?php foreach ( $gm['applications'] as $gm_item ) : ?>
				<a class="gm-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
					<?php if ( '' !== (string) $gm_item['icon_url'] ) : ?>
						<img class="gm-card__icon" src="<?php echo esc_url( (string) $gm_item['icon_url'] ); ?>" alt="" loading="lazy" />
					<?php endif; ?>
					<h3 class="gm-card__title"><?php echo esc_html( (string) $gm_item['title'] ); ?></h3>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $gm['services'] ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title"><?php esc_html_e( 'Customization services', 'gm-product-core' ); ?></h2>
		<div class="gm-cards gm-cards--three">
			<?php foreach ( $gm['services'] as $gm_item ) : ?>
				<a class="gm-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
					<?php if ( '' !== (string) $gm_item['icon_url'] ) : ?>
						<img class="gm-card__icon" src="<?php echo esc_url( (string) $gm_item['icon_url'] ); ?>" alt="" loading="lazy" />
					<?php endif; ?>
					<h3 class="gm-card__title"><?php echo esc_html( (string) $gm_item['title'] ); ?></h3>
					<?php if ( '' !== (string) $gm_item['excerpt'] ) : ?>
						<p class="gm-card__desc"><?php echo esc_html( (string) $gm_item['excerpt'] ); ?></p>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $gm['faqs'] ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title"><?php esc_html_e( 'FAQ', 'gm-product-core' ); ?></h2>
		<?php foreach ( $gm['faqs'] as $gm_item ) : ?>
			<div class="gm-faq">
				<h3 class="gm-faq__q"><?php echo esc_html( (string) $gm_item['title'] ); ?></h3>
				<?php if ( '' !== (string) $gm_item['excerpt'] ) : ?>
					<p class="gm-faq__a"><?php echo esc_html( (string) $gm_item['excerpt'] ); ?></p>
				<?php endif; ?>
				<a class="gm-btn" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
					<?php esc_html_e( 'Read more', 'gm-product-core' ); ?>
				</a>
			</div>
		<?php endforeach; ?>
	</section>
<?php endif; ?>
