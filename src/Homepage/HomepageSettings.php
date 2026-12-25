<?php
/**
 * Homepage 配置服务。
 *
 * 唯一读写入口。所有设置都保存在一个 Option 中，autoload=false；
 * Schema 版本与插件版本相互独立（规格 H01）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * `gm_homepage_settings` 的结构化访问器。
 */
final class HomepageSettings {

	/**
	 * 主配置 Option。
	 */
	public const OPTION = 'gm_homepage_settings';

	/**
	 * Homepage Schema 版本 Option。
	 */
	public const SCHEMA_OPTION = 'gm_homepage_schema_version';

	/**
	 * 最后保存时间 Option。
	 */
	public const UPDATED_OPTION = 'gm_homepage_updated_at';

	/**
	 * 当前 Homepage Schema 版本。
	 */
	public const SCHEMA_VERSION = '1.0.0';

	/**
	 * 默认值缓存。
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $defaults = null;

	/**
	 * 首次初始化：只在 Option 不存在时写默认值，绝不覆盖已有配置。
	 */
	public static function init(): void {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults(), '', false );
		}

		if ( false === get_option( self::SCHEMA_OPTION, false ) ) {
			add_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION, '', false );
		}
	}

	/**
	 * 安装（激活时调用）：初始化配置并确保 Schema 版本存在。
	 */
	public static function install(): void {
		self::init();

		if ( false === get_option( self::UPDATED_OPTION, false ) ) {
			add_option( self::UPDATED_OPTION, '', '', false );
		}
	}

	/**
	 * 默认配置。
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		if ( null === self::$defaults ) {
			self::$defaults = require GM_CORE_PATH . 'config/homepage-defaults.php';
		}

		return self::$defaults;
	}

	/**
	 * 读取全部配置（与默认值合并，保证旧配置也有新字段）。
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return self::merge_with_defaults( $stored );
	}

	/**
	 * 读取某个模块。
	 *
	 * @param string $section 模块键：hero / advantages / products / applications / customization / factory / certifications / cta / seo。
	 * @return array<string,mixed>
	 */
	public static function section( string $section ): array {
		$all = self::all();

		return isset( $all[ $section ] ) && is_array( $all[ $section ] ) ? $all[ $section ] : array();
	}

	/**
	 * 保存配置（先清理，再整体校验，最后一次性写入）。
	 *
	 * @param array<string,mixed> $raw 原始提交。
	 * @return true|\WP_Error
	 */
	public static function save( array $raw ) {
		$clean = HomepageSanitizer::sanitize_settings( $raw );
		$valid = self::validate_settings( $clean );

		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$existing = get_option( self::OPTION, null );
		$updated  = update_option( self::OPTION, $clean, false );

		/*
		 * update_option() 在值没有变化时返回 false，这不是失败。
		 * 只有值确实不同却仍然写入失败时，才报告数据库错误。
		 */
		if ( ! $updated && $existing !== $clean ) {
			return new \WP_Error(
				'homepage_database_update_failed',
				__( 'The homepage settings could not be saved. Please try again.', 'gm-product-core' )
			);
		}

		update_option( self::UPDATED_OPTION, current_time( 'mysql' ), false );

		HomepageCache::flush();

		/**
		 * Homepage 配置保存完成。
		 *
		 * @param array<string,mixed> $clean 已清理并通过校验的配置。
		 * @param array<string,mixed> $raw   原始提交。
		 */
		do_action( 'gm_homepage_saved', $clean, $raw );

		return true;
	}

	/**
	 * 校验已清理的配置。
	 *
	 * @param array<string,mixed> $settings 配置。
	 * @return true|\WP_Error
	 */
	public static function validate_settings( array $settings ) {
		return HomepageValidator::validate( $settings );
	}

	/**
	 * 清理原始提交。
	 *
	 * @param array<string,mixed> $raw 原始提交。
	 * @return array<string,mixed>
	 */
	public static function sanitize_settings( array $raw ): array {
		return HomepageSanitizer::sanitize_settings( $raw );
	}

	/**
	 * 最后保存时间。
	 */
	public static function updated_at(): string {
		return (string) get_option( self::UPDATED_OPTION, '' );
	}

	/**
	 * 已安装的 Homepage Schema 版本。
	 */
	public static function get_schema_version(): string {
		return (string) get_option( self::SCHEMA_OPTION, '' );
	}

	/**
	 * 把旧配置与默认值合并。
	 *
	 * 列表型模块（banner / advantage / item / capability / group）整体替换，
	 * 不能按数字下标与默认值合并 —— 那样用户删掉的默认项会“复活”。
	 *
	 * @param array<string,mixed> $stored 已存配置。
	 * @return array<string,mixed>
	 */
	public static function merge_with_defaults( array $stored ): array {
		$defaults = self::defaults();
		$out      = $defaults;

		if ( isset( $stored['hero'] ) && is_array( $stored['hero'] ) ) {
			$out['hero'] = array_merge( $defaults['hero'], $stored['hero'] );

			if ( isset( $stored['hero']['banners'] ) && is_array( $stored['hero']['banners'] ) ) {
				$out['hero']['banners'] = $stored['hero']['banners'];
			}
		}

		if ( isset( $stored['advantages'] ) && is_array( $stored['advantages'] ) ) {
			$out['advantages'] = $stored['advantages'];
		}

		if ( isset( $stored['products'] ) && is_array( $stored['products'] ) ) {
			$out['products'] = array_merge( $defaults['products'], $stored['products'] );

			if ( isset( $stored['products']['groups'] ) && is_array( $stored['products']['groups'] ) ) {
				$out['products']['groups'] = $stored['products']['groups'];
			}
		}

		foreach ( array( 'applications', 'certifications', 'cta', 'seo' ) as $section ) {
			if ( isset( $stored[ $section ] ) && is_array( $stored[ $section ] ) ) {
				$out[ $section ] = array_merge( $defaults[ $section ], $stored[ $section ] );

				if ( 'seo' === $section && isset( $stored['seo']['archives'] ) && is_array( $stored['seo']['archives'] ) ) {
					$out['seo']['archives'] = array_merge( $defaults['seo']['archives'], $stored['seo']['archives'] );
				}
			}
		}

		if ( isset( $stored['other'] ) && is_array( $stored['other'] ) ) {
			$out['other'] = (array) ( $defaults['other'] ?? array() );

			foreach ( $out['other'] as $key => $row ) {
				if ( isset( $stored['other'][ $key ] ) && is_array( $stored['other'][ $key ] ) ) {
					$out['other'][ $key ] = array_merge( (array) $row, $stored['other'][ $key ] );
				}
			}
		}

		if ( isset( $stored['customization'] ) && is_array( $stored['customization'] ) ) {
			$out['customization'] = array_merge( $defaults['customization'], $stored['customization'] );

			if ( isset( $stored['customization']['items'] ) && is_array( $stored['customization']['items'] ) ) {
				$out['customization']['items'] = $stored['customization']['items'];
			}
		}

		if ( isset( $stored['factory'] ) && is_array( $stored['factory'] ) ) {
			$out['factory'] = array_merge( $defaults['factory'], $stored['factory'] );

			if ( isset( $stored['factory']['capabilities'] ) && is_array( $stored['factory']['capabilities'] ) ) {
				$out['factory']['capabilities'] = $stored['factory']['capabilities'];
			}
		}

		return $out;
	}

	/**
	 * 配置中引用的全部媒体附件 ID（用于缓存失效判断与预览预热）。
	 *
	 * @param array<string,mixed>|null $settings 配置；null 表示当前配置。
	 * @return int[]
	 */
	public static function referenced_attachment_ids( ?array $settings = null ): array {
		$settings = null !== $settings ? $settings : self::all();
		$ids      = array();

		foreach ( (array) ( $settings['hero']['banners'] ?? array() ) as $banner ) {
			$ids[] = (int) ( $banner['desktop_image_id'] ?? 0 );
			$ids[] = (int) ( $banner['mobile_image_id'] ?? 0 );
		}

		foreach ( (array) ( $settings['customization']['items'] ?? array() ) as $item ) {
			$ids[] = (int) ( $item['image_id'] ?? 0 );
		}

		foreach ( (array) ( $settings['other'] ?? array() ) as $row ) {
			$ids[] = (int) ( $row['banner_id'] ?? 0 );
		}

		$ids[] = (int) ( $settings['factory']['image_id'] ?? 0 );
		$ids[] = (int) ( $settings['seo']['og_image_id'] ?? 0 );

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * 配置中引用的业务对象 ID。
	 *
	 * @param array<string,mixed>|null $settings 配置；null 表示当前配置。
	 * @return array<int,int>
	 */
	public static function referenced_post_ids( ?array $settings = null ): array {
		$settings = null !== $settings ? $settings : self::all();
		$ids      = array();

		foreach ( (array) ( $settings['products']['groups'] ?? array() ) as $group ) {
			foreach ( (array) ( $group['product_ids'] ?? array() ) as $id ) {
				$ids[] = (int) $id;
			}
		}

		foreach ( (array) ( $settings['applications']['featured_ids'] ?? array() ) as $id ) {
			$ids[] = (int) $id;
		}

		foreach ( (array) ( $settings['certifications']['featured_ids'] ?? array() ) as $id ) {
			$ids[] = (int) $id;
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}
}
