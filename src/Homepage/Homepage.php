<?php
/**
 * Homepage 模块入口。
 *
 * 只负责挂 hook：配置初始化、模板接管、资源加载、缓存失效。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 首页模块。
 */
final class Homepage implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		// 首次初始化：只在 Option 不存在时写默认值。
		HomepageSettings::init();

		add_action( 'admin_init', array( HomepageMigrations::class, 'maybe_migrate' ), 5 );

		// 前端模板接管（优先级 30：在既有 GM 模板解析之后）。
		add_filter( 'template_include', array( HomepageRenderer::class, 'template_include' ), 30 );
		add_action( 'wp_enqueue_scripts', array( HomepageRenderer::class, 'enqueue' ), 20 );
		add_filter( 'body_class', array( HomepageRenderer::class, 'body_class' ) );
		add_action( 'wp_head', array( HomepageRenderer::class, 'preload_hero' ), 2 );
		add_action( 'wp_body_open', array( HomepageRenderer::class, 'preview_badge' ), 1 );

		HomepagePreview::register();

		// 缓存失效：只提升 Homepage 缓存版本，不清理全站缓存。
		add_action( 'save_post', array( $this, 'invalidate_on_post' ), 20, 3 );
		add_action( 'deleted_post', array( $this, 'invalidate_on_deleted_post' ), 20, 1 );
		add_action( 'set_object_terms', array( $this, 'invalidate_on_set_terms' ), 20, 6 );
		add_action( 'edited_term', array( $this, 'invalidate_on_term' ), 20, 3 );
		add_action( 'delete_term', array( $this, 'invalidate_on_term' ), 20, 3 );
		add_action( 'edit_attachment', array( $this, 'invalidate_on_attachment' ), 20, 1 );
		add_action( 'delete_attachment', array( $this, 'invalidate_on_attachment' ), 20, 1 );
		add_action( 'update_option_' . HomepageSettings::OPTION, array( $this, 'invalidate_on_settings' ), 20, 0 );
		add_action( 'add_option_' . HomepageSettings::OPTION, array( $this, 'invalidate_on_settings' ), 20, 0 );
	}

	/**
	 * 内容保存：只处理 插件内容与附件。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章。
	 * @param bool     $update  是否更新。
	 */
	public function invalidate_on_post( int $post_id, $post, bool $update ): void {
		unset( $post_id, $update );

		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}

		if ( in_array( $post->post_type, array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq', 'attachment' ), true ) ) {
			HomepageCache::flush();
		}
	}

	/**
	 * 内容删除。
	 *
	 * @param int $post_id 文章 ID。
	 */
	public function invalidate_on_deleted_post( int $post_id ): void {
		unset( $post_id );

		HomepageCache::flush();
	}

	/**
	 * 产品分组关系变化。
	 *
	 * @param int    $object_id 对象 ID。
	 * @param array  $terms     分类项。
	 * @param array  $tt_ids    term_taxonomy_id。
	 * @param string $taxonomy  分类法。
	 * @param bool   $append    是否追加。
	 * @param array  $old_tt_ids 旧值。
	 */
	public function invalidate_on_set_terms( int $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ): void {
		unset( $object_id, $terms, $tt_ids, $append, $old_tt_ids );

		if ( 'gm_product_group' === $taxonomy ) {
			HomepageCache::flush();
		}
	}

	/**
	 * 分组编辑 / 删除。
	 *
	 * @param int    $term_id  term ID。
	 * @param int    $tt_id    term_taxonomy_id。
	 * @param string $taxonomy 分类法。
	 */
	public function invalidate_on_term( int $term_id, int $tt_id, string $taxonomy ): void {
		unset( $term_id, $tt_id );

		if ( 'gm_product_group' === $taxonomy ) {
			HomepageCache::flush();
		}
	}

	/**
	 * 媒体变更。
	 *
	 * @param int $attachment_id 附件 ID。
	 */
	public function invalidate_on_attachment( int $attachment_id ): void {
		unset( $attachment_id );

		HomepageCache::flush();
	}

	/**
	 * 配置被其他入口修改。
	 */
	public function invalidate_on_settings(): void {
		HomepageCache::flush();
	}
}
