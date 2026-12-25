<?php
/**
 * 系统状态页。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Pages;

use GMProductCore\Core\Environment;
use GMProductCore\Core\Plugin;
use GMProductCore\Database\SchemaManager;
use GMProductCore\Security\CapabilityManager;
use GMProductCore\Support\Logger;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 后台「系统状态」页：环境、版本、模块、权限、日志。
 *
 * 这也是 B01 阶段唯一可见的后台界面，用来证明骨架跑通。
 */
final class StatusPage {

	/**
	 * 渲染页面。
	 */
	public static function render(): void {
		if ( ! CapabilityManager::can_manage() ) {
			wp_die( esc_html__( '你没有权限访问此页面。', 'gm-product-core' ) );
		}

		$gm_seed_result = null;

		if ( isset( $_POST['gm_seed_nonce'], $_POST['gm_seed'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['gm_seed_nonce'] ) ), 'gm_seed' ) ) {
			$gm_seed_result = \GMProductCore\Demo\SampleData::seed();
		}

		$schema  = SchemaManager::status();
		$modules = Plugin::instance()->get_module_classes();
		$logs    = Logger::recent( 20 );
		?>
		<div class="wrap gm-wrap">
			<h1><?php esc_html_e( 'Product Management · 企业官网概览', 'gm-product-core' ); ?></h1>
			<p class="gm-muted">
				<?php esc_html_e( '企业官网内容管理插件：统一管理产品、分组、应用、证书、服务、FAQ 与 Homepage 首页主体内容；不依赖 WooCommerce、Elementor、任何 SEO 或多语言插件。', 'gm-product-core' ); ?>
			</p>

			<div class="gm-grid gm-grid--2">

				<section class="gm-panel">
					<header class="gm-panel__head">
						<strong><?php esc_html_e( '运行环境', 'gm-product-core' ); ?></strong>
					</header>
					<div class="gm-panel__body">
						<table class="gm-table">
							<tbody>
								<tr>
									<th><?php esc_html_e( 'PHP', 'gm-product-core' ); ?></th>
									<td><?php echo esc_html( PHP_VERSION ); ?></td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'WordPress', 'gm-product-core' ); ?></th>
									<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
								</tr>
								<tr>
									<th><?php esc_html_e( '最低要求', 'gm-product-core' ); ?></th>
									<td><?php echo esc_html( 'PHP ' . GM_CORE_MIN_PHP . ' / WP ' . GM_CORE_MIN_WP ); ?></td>
								</tr>
								<tr>
									<th><?php esc_html_e( '环境检查', 'gm-product-core' ); ?></th>
									<td>
										<?php if ( Environment::satisfied() ) : ?>
											<span class="gm-badge gm-badge--ok"><?php esc_html_e( '通过', 'gm-product-core' ); ?></span>
										<?php else : ?>
											<span class="gm-badge gm-badge--bad"><?php echo esc_html( implode( '; ', Environment::problems() ) ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
								<?php foreach ( Environment::warnings() as $gm_warning ) : ?>
									<tr>
										<th><?php esc_html_e( '提示', 'gm-product-core' ); ?></th>
										<td><span class="gm-badge gm-badge--warn"><?php echo esc_html( $gm_warning ); ?></span></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</section>

				<section class="gm-panel">
					<header class="gm-panel__head">
						<strong><?php esc_html_e( '版本', 'gm-product-core' ); ?></strong>
					</header>
					<div class="gm-panel__body">
						<table class="gm-table">
							<tbody>
								<tr>
									<th><?php esc_html_e( '插件版本', 'gm-product-core' ); ?></th>
									<td><?php echo esc_html( $schema['plugin_version'] ); ?></td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Schema 版本（目标）', 'gm-product-core' ); ?></th>
									<td><?php echo esc_html( $schema['schema_version'] ); ?></td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Schema 版本（已安装）', 'gm-product-core' ); ?></th>
									<td>
										<?php echo esc_html( '' === $schema['installed_schema'] ? '—' : $schema['installed_schema'] ); ?>
										<?php if ( $schema['needs_upgrade'] ) : ?>
											<span class="gm-badge gm-badge--warn"><?php esc_html_e( '待升级', 'gm-product-core' ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
								<tr>
									<th><?php esc_html_e( '安装时间', 'gm-product-core' ); ?></th>
									<td><?php echo esc_html( '' === $schema['installed_at'] ? '—' : $schema['installed_at'] ); ?></td>
								</tr>
								<?php if ( ! empty( $schema['upgrade_error']['message'] ) ) : ?>
									<tr>
										<th><?php esc_html_e( '最近一次升级失败', 'gm-product-core' ); ?></th>
										<td>
											<span class="gm-badge gm-badge--warn">
												<?php
												echo esc_html(
													sprintf(
														/* translators: 1: 从版本 2: 到版本 3: 错误信息 */
														__( '%1$s → %2$s：%3$s', 'gm-product-core' ),
														(string) $schema['upgrade_error']['from'],
														(string) $schema['upgrade_error']['to'],
														(string) $schema['upgrade_error']['message']
													)
												);
												?>
											</span>
											<p class="gm-muted">
												<?php esc_html_e( 'The schema version was not advanced, so the upgrade will be retried on the next admin request. Fix the reported error first.', 'gm-product-core' ); ?>
											</p>
										</td>
									</tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</section>

				<section class="gm-panel">
					<header class="gm-panel__head">
						<strong><?php esc_html_e( '已加载模块', 'gm-product-core' ); ?></strong>
					</header>
					<div class="gm-panel__body">
						<?php if ( empty( $modules ) ) : ?>
							<p class="gm-muted"><?php esc_html_e( '暂无模块。', 'gm-product-core' ); ?></p>
						<?php else : ?>
							<ul class="gm-list">
								<?php foreach ( $modules as $module ) : ?>
									<li><code><?php echo esc_html( $module ); ?></code></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</section>

				<section class="gm-panel">
					<header class="gm-panel__head">
						<strong><?php esc_html_e( '设置快照', 'gm-product-core' ); ?></strong>
					</header>
					<div class="gm-panel__body">
						<table class="gm-table">
							<tbody>
								<tr>
									<th><?php esc_html_e( '产品 URL Base', 'gm-product-core' ); ?></th>
									<td><code>/<?php echo esc_html( Settings::get( 'url.product_base', '' ) ); ?>/</code></td>
								</tr>
								<tr>
									<th><?php esc_html_e( '语言模式', 'gm-product-core' ); ?></th>
									<td><code><?php echo esc_html( Settings::get( 'language.mode', 'native' ) ); ?></code></td>
								</tr>
								<tr>
									<th><?php esc_html_e( '默认语言', 'gm-product-core' ); ?></th>
									<td><code><?php echo esc_html( Settings::get( 'language.default', 'en' ) ); ?></code></td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'SEO 接管', 'gm-product-core' ); ?></th>
									<td><code><?php echo esc_html( Settings::get( 'seo.adapter', 'auto' ) ); ?></code></td>
								</tr>
							</tbody>
						</table>
					</div>
				</section>

				<section class="gm-panel gm-panel--wide">
					<header class="gm-panel__head">
						<strong><?php esc_html_e( '最近日志', 'gm-product-core' ); ?></strong>
						<span class="gm-muted"><?php esc_html_e( '最多保留 200 条', 'gm-product-core' ); ?></span>
					</header>
					<div class="gm-panel__body">
						<?php if ( empty( $logs ) ) : ?>
							<p class="gm-muted"><?php esc_html_e( '暂无日志。', 'gm-product-core' ); ?></p>
						<?php else : ?>
							<table class="gm-table gm-table--log">
								<thead>
									<tr>
										<th><?php esc_html_e( '时间', 'gm-product-core' ); ?></th>
										<th><?php esc_html_e( '级别', 'gm-product-core' ); ?></th>
										<th><?php esc_html_e( '消息', 'gm-product-core' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( array_reverse( $logs ) as $log ) : ?>
										<tr>
											<td><?php echo esc_html( $log['time'] ?? '' ); ?></td>
											<td><code><?php echo esc_html( $log['level'] ?? '' ); ?></code></td>
											<td><?php echo esc_html( $log['message'] ?? '' ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>
				</section>

			</div>

			<section class="gm-panel gm-panel--wide">
				<header class="gm-panel__head">
					<strong><?php esc_html_e( 'Sample content', 'gm-product-core' ); ?></strong>
				</header>
				<div class="gm-panel__body">
					<p class="gm-muted">
						<?php esc_html_e( 'Create one sample of each content type so the frontend templates can be reviewed immediately. Existing samples are skipped, so it is safe to run again.', 'gm-product-core' ); ?>
					</p>

					<?php if ( is_array( $gm_seed_result ) ) : ?>
						<p>
							<span class="gm-badge gm-badge--ok">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: groups 2: products 3: certificates 4: applications 5: services 6: faqs */
										__( 'Created: %1$d groups, %2$d products, %3$d certificates, %4$d applications, %5$d services, %6$d FAQs.', 'gm-product-core' ),
										(int) $gm_seed_result['groups'],
										(int) $gm_seed_result['products'],
										(int) $gm_seed_result['certificates'],
										(int) $gm_seed_result['applications'],
										(int) $gm_seed_result['services'],
										(int) $gm_seed_result['faqs']
									)
								);
								?>
							</span>
						</p>
					<?php endif; ?>

					<form method="post">
						<?php wp_nonce_field( 'gm_seed', 'gm_seed_nonce' ); ?>
						<p class="gm-actions">
							<button type="submit" name="gm_seed" value="1" class="button button-primary">
								<?php esc_html_e( 'Create sample content', 'gm-product-core' ); ?>
							</button>
							<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
								<?php esc_html_e( 'View site', 'gm-product-core' ); ?>
							</a>
						</p>
					</form>
				</div>
			</section>

		</div>
		<?php
	}
}
