<?php
/**
 * URL 与路由。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Support\Logger;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * URL Base 管理、重写规则、链接生成、冲突检测。
 *
 * 核心约束（可移植性）：
 * 1. **不改** WordPress 全局固定链接设置；
 * 2. **不覆盖** 其他插件（尤其 WooCommerce 的 /product/、/product-category/）的路径；
 * 3. 固定链接为「朴素」模式（`?p=123`）时必须照常可用 —— 此时不依赖 rewrite，
 *    直接用 `?p=ID` / `?{query_var}=slug` 生成链接。
 */
final class URLService implements ModuleInterface {

	/**
	 * 需要刷新重写规则的标记 Option。
	 */
	public const FLUSH_FLAG = 'gm_core_flush_rewrite_needed';

	/**
	 * 已生成规则的"指纹"。
	 *
	 * 用「插件版本 + 全部 URL Base」做指纹：任一项变化就说明规则可能过期，
	 * 需要重新生成一次。这样插件升级、改 URL Base、或规则被别的插件冲掉时都能自愈。
	 */
	public const STAMP_OPTION = 'gm_core_rewrite_stamp';

	/**
	 * 系统保留路径，禁止作为 URL Base。
	 *
	 * @var string[]
	 */
	private const RESERVED = array(
		'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'wp-signup',
		'feed', 'search', 'author', 'page', 'paged', 'attachment', 'embed',
		'comments', 'trackback', 'xmlrpc', 'robots', 'sitemap', 'favicon',
	);

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_rewrites' ), 10 );
		add_action( 'init', array( $this, 'maybe_flush' ), 99 );

		add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
		add_filter( 'post_type_link', array( $this, 'filter_post_type_link' ), 10, 2 );
		add_filter( 'term_link', array( $this, 'filter_term_link' ), 10, 3 );
	}

	/**
	 * 注册 Product Type 路由用的查询变量。
	 *
	 * Product Type 是 Option 注册表，不是 taxonomy，所以归档/详情必须自己登记查询变量。
	 *
	 * @param string[] $vars 现有变量。
	 * @return string[]
	 */
	public function register_query_vars( $vars ) {
		$vars[] = 'gm_product_type';
		$vars[] = 'gm_product_types';

		return $vars;
	}

	/**
	 * 把配置里的链接解析成可直接输出的 URL。
	 *
	 * 支持：完整 URL（http/https）、协议相对（//）、站内相对路径。
	 * 同时修复历史脏数据里「冒号丢失」的写法（例如 `http//www.example.com/x`、
	 * `http//contact-us/`），避免再被 `home_url()` 二次拼接成畸形链接。
	 *
	 * @param string $url      配置值。
	 * @param string $fallback 留空时的回落路径。
	 */
	public static function resolve_link( string $url, string $fallback = '/' ): string {
		$url = trim( $url );

		if ( '' === $url ) {
			return home_url( $fallback );
		}

		if ( preg_match( '#^(https?)\s*/{1,2}#i', $url, $m ) ) {
			$rest = (string) preg_replace( '#^(https?)\s*/{1,2}#i', '', $url );

			// 后面跟的是域名 ⇒ 还原成完整 URL；否则只是相对路径被误加了前缀。
			$url = preg_match( '#^[a-z0-9.\-]+\.[a-z]{2,}#i', $rest )
				? strtolower( $m[1] ) . '://' . $rest
				: $rest;
		}

		if ( preg_match( '#^https?://#i', $url ) ) {
			return $url;
		}

		if ( str_starts_with( $url, '//' ) ) {
			return ( function_exists( 'is_ssl' ) && is_ssl() ? 'https:' : 'http:' ) . $url;
		}

		return home_url( '/' . ltrim( $url, '/' ) );
	}

	/**
	 * 站点统一的“联系我们”链接。
	 *
	 * 所有 CTA 的 no-JS 回退都指向这里：优先用前台设置里的 Contact URL；
	 * 未填写（或误填成 mailto/tel）时回退到站内 /contact-us/。
	 */
	public static function contact_link(): string {
		$url = trim( (string) Settings::get( 'frontend.contact_url', '' ) );

		if ( '' === $url || 0 === stripos( $url, 'mailto:' ) || 0 === stripos( $url, 'tel:' ) ) {
			return home_url( '/contact-us/' );
		}

		return self::resolve_link( $url );
	}

	/**
	 * Product Type 列表页链接。
	 */
	public static function product_types_link(): string {
		return home_url( user_trailingslashit( self::base( 'product_types_base' ) ) );
	}

	/**
	 * 某个 Product Type 的详情页链接。
	 *
	 * @param string $type_key 类型 Key。
	 */
	public static function product_type_link( string $type_key ): string {
		if ( '' === $type_key ) {
			return self::product_types_link();
		}

		return home_url( user_trailingslashit( self::base( 'product_type_base' ) . '/' . $type_key ) );
	}

	/**
	 * 取某个 URL Base 配置值。
	 *
	 * @param string $setting_key settings 里的键名，如 product_base。
	 */
	public static function base( string $setting_key ): string {
		$defaults = Settings::defaults();
		$fallback = (string) ( $defaults['url'][ $setting_key ] ?? 'gm-' . str_replace( '_base', '', $setting_key ) );
		$value    = (string) Settings::get( 'url.' . $setting_key, $fallback );

		return self::sanitize_base( $value, $fallback );
	}

	/**
	 * 清洗 URL Base：小写，空格/下划线转连字符，只保留字母数字与分层斜杠。
	 *
	 * @param string $value    原始值。
	 * @param string $fallback 兜底值。
	 */
	public static function sanitize_base( string $value, string $fallback = '' ): string {
		$value = strtolower( trim( $value ) );
		$value = trim( $value, '/' );
		// 空格与下划线按 URL 习惯转成连字符，避免 "product name" 变成 "productname"。
		$value = preg_replace( '/[\s_]+/', '-', $value ) ?? '';
		$value = preg_replace( '#[^a-z0-9/-]#', '', $value ) ?? '';
		$value = preg_replace( '#-+#', '-', $value ) ?? '';
		$value = preg_replace( '#/+#', '/', $value ) ?? '';
		$value = trim( $value, '/-' );

		if ( '' === $value ) {
			$value = $fallback;
		}

		return $value;
	}

	/**
	 * 是否为朴素固定链接模式。
	 */
	public static function is_plain(): bool {
		return '' === (string) get_option( 'permalink_structure', '' );
	}

	/**
	 * 全部 GM URL Base。
	 *
	 * @return array<string,string> setting_key => base
	 */
	public static function all_bases(): array {
		$keys = array(
			'product_base',
			'product_group_base',
			'product_types_base',
			'product_type_base',
			'certificate_base',
			'application_base',
			'service_base',
			'faq_base',
		);

		$out = array();

		foreach ( $keys as $key ) {
			$out[ $key ] = self::base( $key );
		}

		return $out;
	}

	// ── 链接生成 ─────────────────────────────────────────

	/**
	 * 内容对象详情页链接。
	 *
	 * @param \WP_Post $post 文章对象。
	 */
	public static function link( \WP_Post $post ): string {
		$post_type = $post->post_type;
		$specs     = \GMProductCore\Content\ContentSchema::post_types();

		if ( ! isset( $specs[ $post_type ] ) ) {
			return (string) get_permalink( $post );
		}

		if ( self::is_plain() ) {
			// 朴素模式：WordPress 原生支持 ?p=ID 解析任意 post type。
			return add_query_arg( 'p', $post->ID, home_url( '/' ) );
		}

		$base = self::base( $specs[ $post_type ]['url_key'] );

		return home_url( user_trailingslashit( $base . '/' . $post->post_name ) );
	}

	/**
	 * 归档页链接。
	 *
	 * @param string $post_type post type。
	 */
	public static function archive_link( string $post_type ): string {
		$specs = \GMProductCore\Content\ContentSchema::post_types();

		if ( ! isset( $specs[ $post_type ] ) ) {
			return '';
		}

		if ( self::is_plain() ) {
			return add_query_arg( 'post_type', $post_type, home_url( '/' ) );
		}

		$base = self::base( $specs[ $post_type ]['url_key'] );

		return home_url( user_trailingslashit( $base ) );
	}

	/**
	 * 分类归档链接。
	 *
	 * @param \WP_Term $term     分类项。
	 * @param string   $taxonomy taxonomy。
	 */
	public static function term_link( \WP_Term $term, string $taxonomy = 'gm_product_group' ): string {
		if ( self::is_plain() ) {
			return add_query_arg( $taxonomy, $term->slug, home_url( '/' ) );
		}

		$base = self::base( 'product_group_base' );

		return home_url( user_trailingslashit( $base . '/' . $term->slug ) );
	}

	/**
	 * 过滤 post_type_link，保证 URL 与 rewrite 是否生效无关。
	 *
	 * @param string        $url  原始链接。
	 * @param \WP_Post|null $post 文章对象。
	 */
	public function filter_post_type_link( $url, $post ) {
		if ( ! $post instanceof \WP_Post ) {
			return $url;
		}

		if ( ! array_key_exists( $post->post_type, \GMProductCore\Content\ContentSchema::post_types() ) ) {
			return $url;
		}

		return self::link( $post );
	}

	/**
	 * 过滤 term_link。
	 *
	 * @param string        $url      原始链接。
	 * @param \WP_Term|null $term     分类项。
	 * @param string        $taxonomy taxonomy。
	 */
	public function filter_term_link( $url, $term, $taxonomy ) {
		if ( 'gm_product_group' !== $taxonomy || ! $term instanceof \WP_Term ) {
			return $url;
		}

		return self::term_link( $term, $taxonomy );
	}

	// ── 重写规则 ─────────────────────────────────────────

	/**
	 * 注册重写规则。朴素固定链接模式下无需注册。
	 */
	public function register_rewrites(): void {
		if ( self::is_plain() ) {
			return;
		}

		foreach ( \GMProductCore\Content\ContentSchema::post_types() as $post_type => $spec ) {
			$base = self::base( $spec['url_key'] );

			if ( '' === $base ) {
				continue;
			}

			add_rewrite_rule(
				'^' . preg_quote( $base, '#' ) . '/([^/]+)/?$',
				'index.php?post_type=' . $post_type . '&name=$matches[1]',
				'top'
			);
		}

		$group_base = self::base( 'product_group_base' );

		if ( '' !== $group_base ) {
			// 支持三级：/base/parent/child/leaf/
			add_rewrite_rule(
				'^' . preg_quote( $group_base, '#' ) . '/(.+?)/?$',
				'index.php?gm_product_group=$matches[1]',
				'bottom'
			);
		}

		// Product Type：注册表驱动，不是 taxonomy 归档，所以单独登记规则。
		$types_base = self::base( 'product_types_base' );
		$type_base  = self::base( 'product_type_base' );

		if ( '' !== $types_base ) {
			add_rewrite_rule(
				'^' . preg_quote( $types_base, '#' ) . '/?$',
				'index.php?gm_product_types=1',
				'top'
			);
		}

		if ( '' !== $type_base ) {
			add_rewrite_rule(
				'^' . preg_quote( $type_base, '#' ) . '/([a-z0-9_\-]+)/?$',
				'index.php?gm_product_type=$matches[1]',
				'top'
			);
		}
	}

	/**
	 * 标记需要刷新重写规则。
	 */
	public static function mark_flush_needed(): void {
		update_option( self::FLUSH_FLAG, 1, false );
		delete_option( self::STAMP_OPTION );
	}

	/**
	 * 当前期望的规则指纹。
	 */
	public static function stamp(): string {
		return GM_CORE_VERSION . '|' . md5( (string) wp_json_encode( self::all_bases() ) );
	}

	/**
	 * 规则指纹与期望不一致时重新生成。
	 *
	 * **为什么必须有这一步**：`flush_rewrite_rules()` 只有在 CPT 已注册时才会把
	 * 它们的规则写进去。插件**激活的那一刻**，`init` 早已跑完（当时插件还没启用，
	 * 所以 插件的 CPT 根本没注册），此时 flush 生成出来的规则里**一条 插件规则都没有**，
	 * 结果就是激活成功、页面全部 404。
	 *
	 * 所以正确做法是：激活时只"打标记"，等下一次请求 `init`（CPT 已注册）再真正刷新。
	 */
	public function ensure_rules(): void {
		$expected = self::stamp();
		$stamp_ok = ( get_option( self::STAMP_OPTION ) === $expected ) && ! get_option( self::FLUSH_FLAG );

		// 与规则本身无关、但会让 pretty URL 全 404 的情况：缺 .htaccess。
		// 单独检查、只尝试一次，避免每次请求都硬刷新。
		$this->maybe_create_htaccess();

		// 指纹对得上还不够：规则可能被"删插件目录再装回""别的插件重建规则"等方式清掉，
		// 这种情况下指纹不变但规则已经没了，页面会全 404。所以再看一眼规则里有没有我们的前缀。
		if ( $stamp_ok && self::rules_have_base() ) {
			return;
		}

		/*
		 * 全新站点有一个坑：固定链接被程序设置（而不是在后台点"保存"）时，
		 * WordPress **不会**写 .htaccess。没有 .htaccess 的 Apache 站上，
		 * 所有 pretty URL 都会 404 —— 首页却正常，很容易误判成"插件没装好"。
		 */
		flush_rewrite_rules( $this->needs_hard_flush() );

		update_option( self::STAMP_OPTION, $expected, false );
		delete_option( self::FLUSH_FLAG );

		Logger::info(
			'重写规则已重建',
			array(
				'version' => GM_CORE_VERSION,
				'bases'   => self::all_bases(),
				'plain'   => self::is_plain(),
			)
		);
	}

	/**
	 * 缺 .htaccess 时尝试写一次（每个安装只试一次，避免反复硬刷新）。
	 */
	private function maybe_create_htaccess(): void {
		if ( self::is_plain() ) {
			return;
		}

		if ( file_exists( ABSPATH . '.htaccess' ) ) {
			return;
		}

		if ( get_option( 'gm_core_htaccess_attempted' ) ) {
			return;
		}

		update_option( 'gm_core_htaccess_attempted', 1, false );

		flush_rewrite_rules( true );

		if ( ! file_exists( ABSPATH . '.htaccess' ) ) {
			Logger::warning(
				'无法写入 .htaccess（站点根目录不可写）。请到「设置 → 固定链接」点一次保存，否则产品等页面会 404。'
			);
		}
	}

	/**
	 * 是否需要硬刷新（硬刷新才会写 .htaccess）。
	 */
	private function needs_hard_flush(): bool {
		if ( self::is_plain() ) {
			return false;
		}

		return ! file_exists( ABSPATH . '.htaccess' );
	}

	/**
	 * 当前规则里是否包含 插件的前缀。
	 */
	private static function rules_have_base(): bool {		// 朴素固定链接不需要重写规则。
		if ( self::is_plain() ) {
			return true;
		}

		$rules = get_option( 'rewrite_rules' );

		if ( ! is_array( $rules ) || ! $rules ) {
			return false;
		}

		$needle = self::base( 'product_base' );

		foreach ( array_keys( $rules ) as $pattern ) {
			if ( str_contains( (string) $pattern, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * 真正刷新（每次配置变更只刷一次）。
	 *
	 * 保留旧入口，内部统一走 ensure_rules()。
	 */
	public function maybe_flush(): void {
		$this->ensure_rules();
	}

	// ── 冲突检测 ─────────────────────────────────────────

	/**
	 * 检测 GM URL Base 的冲突。
	 *
	 * 返回结构化结果，供后台提示与系统状态页展示；不自动改任何东西。
	 *
	 * @param array<string,string>|null $bases 待检测的 base 集合；null 表示用当前设置。
	 * @return array<int,array{key:string,base:string,type:string,detail:string}>
	 */
	public static function conflicts( ?array $bases = null ): array {
		$results = array();
		$bases   = null !== $bases ? $bases : self::all_bases();

		// 1) 保留路径。
		foreach ( $bases as $key => $base ) {
			$first = explode( '/', $base )[0];

			if ( in_array( $first, self::RESERVED, true ) ) {
				$results[] = array(
					'key'    => $key,
					'base'   => $base,
					'type'   => 'reserved',
					'detail' => sprintf(
						/* translators: %s: 路径 */
						__( '「%s」是 WordPress 保留路径。', 'gm-product-core' ),
						$first
					),
				);
			}
		}

		// 2) GM 内部重名。
		$seen = array();

		foreach ( $bases as $key => $base ) {
			if ( isset( $seen[ $base ] ) ) {
				$results[] = array(
					'key'    => $key,
					'base'   => $base,
					'type'   => 'duplicate',
					'detail' => sprintf(
						/* translators: 1: 另一个配置项 2: 路径 */
						__( '与 %1$s 使用了同一路径「%2$s」。', 'gm-product-core' ),
						$seen[ $base ],
						$base
					),
				);
				continue;
			}

			$seen[ $base ] = $key;
		}

		// 3) 已有页面 / 文章占用同一 slug。
		foreach ( $bases as $key => $base ) {
			if ( ! function_exists( 'get_page_by_path' ) || '' === $base ) {
				continue;
			}

			$existing = get_page_by_path( $base, OBJECT, array( 'page', 'post' ) );

			if ( $existing instanceof \WP_Post ) {
				$results[] = array(
					'key'    => $key,
					'base'   => $base,
					'type'   => 'content',
					'detail' => sprintf(
						/* translators: 1: 路径 2: 已有内容 ID */
						__( '路径「%1$s」已被现有内容（ID %2$d）占用。', 'gm-product-core' ),
						$base,
						$existing->ID
					),
				);
			}
		}

		// 4) 其他 post type / taxonomy 的重写前缀。
		$gm_types = \GMProductCore\Content\ContentSchema::post_type_names();

		foreach ( get_post_types( array(), 'objects' ) as $post_type => $object ) {
			if ( in_array( $post_type, $gm_types, true ) || 'product' === $post_type ) {
				continue;
			}

			$slug = isset( $object->rewrite['slug'] ) && is_string( $object->rewrite['slug'] ) ? trim( $object->rewrite['slug'], '/' ) : '';

			if ( '' !== $slug && in_array( $slug, $bases, true ) ) {
				$results[] = array(
					'key'    => self::key_of( $bases, $slug ),
					'base'   => $slug,
					'type'   => 'post_type',
					'detail' => sprintf(
						/* translators: 1: 路径 2: 其他插件的内容类型 */
						__( '路径「%1$s」已被内容类型 %2$s 使用。', 'gm-product-core' ),
						$slug,
						$post_type
					),
				);
			}
		}

		foreach ( get_taxonomies( array(), 'objects' ) as $taxonomy => $object ) {
			if ( 'gm_product_group' === $taxonomy || 'product_cat' === $taxonomy || 'product_tag' === $taxonomy ) {
				continue;
			}

			$slug = isset( $object->rewrite['slug'] ) && is_string( $object->rewrite['slug'] ) ? trim( $object->rewrite['slug'], '/' ) : '';

			if ( '' !== $slug && in_array( $slug, $bases, true ) ) {
				$results[] = array(
					'key'    => self::key_of( $bases, $slug ),
					'base'   => $slug,
					'type'   => 'taxonomy',
					'detail' => sprintf(
						/* translators: 1: 路径 2: 其他插件的分类法 */
						__( '路径「%1$s」已被分类法 %2$s 使用。', 'gm-product-core' ),
						$slug,
						$taxonomy
					),
				);
			}
		}

		// 5) 已生效的重写规则。
		$rules = get_option( 'rewrite_rules', array() );

		if ( is_array( $rules ) ) {
			foreach ( $bases as $key => $base ) {
				if ( '' === $base ) {
					continue;
				}

				$needle = '^' . $base . '/';

				foreach ( array_keys( $rules ) as $pattern ) {
					if ( str_starts_with( (string) $pattern, $needle ) ) {
						// 我们自己的规则命中时跳过：规则体里带 post_type=gm_ 或 gm_product_group。
						$target = (string) $rules[ $pattern ];

						if ( str_contains( $target, 'post_type=gm_' ) || str_contains( $target, 'gm_product_group=' ) ) {
							continue;
						}

						$results[] = array(
							'key'    => $key,
							'base'   => $base,
							'type'   => 'rewrite',
							'detail' => sprintf(
								/* translators: %s: 重写规则 */
								__( '已存在指向「%s」的重写规则，可能来自其他插件。', 'gm-product-core' ),
								$target
							),
						);
						break;
					}
				}
			}
		}

		/**
		 * 过滤冲突检测结果。
		 *
		 * @param array $results 冲突列表。
		 */
		return apply_filters( 'gm_core_url_conflicts', $results );
	}

	/**
	 * 冲突是否为空。
	 */
	public static function has_conflicts(): bool {
		return ! empty( self::conflicts() );
	}

	/**
	 * 反查某个 base 对应的配置项。
	 *
	 * @param array<string,string> $bases base 映射。
	 * @param string               $base  目标 base。
	 */
	private static function key_of( array $bases, string $base ): string {
		$key = array_search( $base, $bases, true );

		return false === $key ? '' : (string) $key;
	}

	/**
	 * 把冲突写进日志（供激活与设置保存时调用）。
	 */
	public static function log_conflicts(): void {
		$conflicts = self::conflicts();

		if ( ! $conflicts ) {
			return;
		}

		Logger::warning(
			'URL Base 存在冲突',
			array(
				'conflicts' => array_map(
					static fn( $c ) => $c['type'] . ':' . $c['base'],
					$conflicts
				),
			)
		);
	}
}
