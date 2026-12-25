<?php
/**
 * 运行环境检查。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * 插件最低运行环境判定与提示。
 *
 * 设计原则（本插件要能装在任意 WordPress 站点上）：
 * - **硬要求尽量少**：只要求 PHP / WP 版本 + json 扩展（PHP 8 起内置，必然存在）。
 * - mbstring / fileinfo / intl / gd 一律**不阻断**，只在系统状态页作为「建议」提示；
 *   需要多字节或 MIME 判断的地方必须有退化路径（见 Support\Str、Security\UploadGuard）。
 * - 不判断 WooCommerce / Elementor / Polylang / SEO 插件——它们全部属于可选适配层。
 */
final class Environment {

	/**
	 * 硬性要求：缺失即拒绝启动。
	 *
	 * @return string[]
	 */
	public static function required_extensions(): array {
		return array( 'json' );
	}

	/**
	 * 建议具备：缺失只提示，不影响运行。
	 *
	 * @return string[]
	 */
	public static function recommended_extensions(): array {
		return array( 'mbstring', 'fileinfo', 'intl' );
	}

	/**
	 * PHP 版本是否达标。
	 */
	public static function php_ok(): bool {
		return version_compare( PHP_VERSION, GM_CORE_MIN_PHP, '>=' );
	}

	/**
	 * WordPress 版本是否达标。
	 */
	public static function wp_ok(): bool {
		return version_compare( get_bloginfo( 'version' ), GM_CORE_MIN_WP, '>=' );
	}

	/**
	 * 缺失的硬性扩展。
	 *
	 * @return string[]
	 */
	public static function missing_extensions(): array {
		$missing = array();

		foreach ( self::required_extensions() as $ext ) {
			if ( ! extension_loaded( $ext ) ) {
				$missing[] = $ext;
			}
		}

		return $missing;
	}

	/**
	 * 缺失的建议扩展（不阻断）。
	 *
	 * @return string[]
	 */
	public static function missing_recommended(): array {
		$missing = array();

		foreach ( self::recommended_extensions() as $ext ) {
			if ( ! extension_loaded( $ext ) ) {
				$missing[] = $ext;
			}
		}

		return $missing;
	}

	/**
	 * 环境是否满足最低要求。
	 */
	public static function satisfied(): bool {
		return self::php_ok() && self::wp_ok() && ! self::missing_extensions();
	}

	/**
	 * 阻断性问题清单。
	 *
	 * @return string[]
	 */
	public static function problems(): array {
		$problems = array();

		if ( ! self::php_ok() ) {
			$problems[] = sprintf(
				/* translators: 1: 当前 PHP 版本，2: 最低要求版本 */
				__( 'PHP 版本过低：当前 %1$s，最低要求 %2$s。', 'gm-product-core' ),
				PHP_VERSION,
				GM_CORE_MIN_PHP
			);
		}

		if ( ! self::wp_ok() ) {
			$problems[] = sprintf(
				/* translators: 1: 当前 WordPress 版本，2: 最低要求版本 */
				__( 'WordPress 版本过低：当前 %1$s，最低要求 %2$s。', 'gm-product-core' ),
				get_bloginfo( 'version' ),
				GM_CORE_MIN_WP
			);
		}

		$missing = self::missing_extensions();

		if ( $missing ) {
			$problems[] = sprintf(
				/* translators: %s: 扩展名列表 */
				__( '缺少必需的 PHP 扩展：%s。', 'gm-product-core' ),
				implode( ', ', $missing )
			);
		}

		return $problems;
	}

	/**
	 * 非阻断的提示清单。
	 *
	 * @return string[]
	 */
	public static function warnings(): array {
		$warnings = array();
		$missing  = self::missing_recommended();

		if ( $missing ) {
			$warnings[] = sprintf(
				/* translators: %s: 扩展名列表 */
				__( '建议安装 PHP 扩展以启用全部能力：%s（缺失时功能会退化，但不影响运行）。', 'gm-product-core' ),
				implode( ', ', $missing )
			);
		}

		return $warnings;
	}

	/**
	 * 在后台输出环境提示。
	 */
	public static function render_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$problems = self::problems();

		if ( ! $problems ) {
			return;
		}

		echo '<div class="notice notice-error"><p><strong>';
		esc_html_e( 'Product Management 未启动：运行环境不满足要求。', 'gm-product-core' );
		echo '</strong></p><ul style="list-style:disc;margin-left:1.5em;">';

		foreach ( $problems as $problem ) {
			echo '<li>' . esc_html( $problem ) . '</li>';
		}

		echo '</ul></div>';
	}
}
