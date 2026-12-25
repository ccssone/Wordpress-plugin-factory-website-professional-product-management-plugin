<?php
/**
 * Applications / Services 编辑器切换。
 *
 * 默认保持经典编辑器；运营人员可以在编辑页一键切换到古腾堡，
 * 切换结果按文章记住，不影响其它 内容类型。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Content;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 按文章切换经典编辑器 / 古腾堡。
 */
final class EditorMode implements ModuleInterface {

	/**
	 * 文章编辑器模式 meta。
	 */
	public const META_KEY = '_gm_editor_mode';

	/**
	 * 切换动作。
	 */
	public const ACTION = 'gm_switch_editor';

	/**
	 * 支持切换的内容类型。
	 *
	 * @return string[]
	 */
	public static function supported_types(): array {
		// Applications 已实测通过，现同时开放 Service。
		return array( 'gm_application', 'gm_service' );
	}

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_filter( 'use_block_editor_for_post', array( $this, 'filter_use_block_editor' ), 20, 2 );
		add_action( 'admin_notices', array( $this, 'render_switch_notice' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_switch' ) );

		foreach ( self::supported_types() as $type ) {
			add_action( 'rest_after_insert_' . $type, array( $this, 'mark_block_editor' ), 10, 3 );
			add_action( 'save_post_' . $type, array( $this, 'mark_classic_editor' ), 10, 3 );
		}
	}

	/**
	 * 读取当前文章应使用的编辑器模式。
	 *
	 * @param \WP_Post $post 文章。
	 * @return string classic|block
	 */
	private function current_mode( \WP_Post $post ): string {
		if ( isset( $_GET['gm_editor'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$requested = sanitize_key( wp_unslash( $_GET['gm_editor'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( in_array( $requested, array( 'classic', 'block' ), true ) ) {
				return $requested;
			}
		}

		$saved = (string) get_post_meta( (int) $post->ID, self::META_KEY, true );

		return in_array( $saved, array( 'classic', 'block' ), true ) ? $saved : 'classic';
	}

	/**
	 * 让支持的内容类型按文章模式使用区块编辑器。
	 *
	 * @param bool     $use  是否使用区块编辑器。
	 * @param \WP_Post $post 文章。
	 * @return bool
	 */
	public function filter_use_block_editor( $use, $post ) {
		if ( ! $post instanceof \WP_Post || ! in_array( (string) $post->post_type, self::supported_types(), true ) ) {
			return $use;
		}

		return 'block' === $this->current_mode( $post );
	}

	/**
	 * 在编辑页显示切换按钮。
	 */
	public function render_switch_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'post' !== $screen->base || ! in_array( (string) $screen->post_type, self::supported_types(), true ) ) {
			return;
		}

		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );

			if ( ! $post instanceof \WP_Post || ! in_array( (string) $post->post_type, self::supported_types(), true ) ) {
				return;
			}

			$mode   = $this->current_mode( $post );
			$target = 'block' === $mode ? 'classic' : 'block';
			$label  = 'block' === $target
				? __( 'Switch to Block editor', 'gm-product-core' )
				: __( 'Switch to Classic editor', 'gm-product-core' );
			$url    = wp_nonce_url(
				admin_url( 'admin-post.php?action=' . self::ACTION . '&post=' . $post_id . '&mode=' . $target ),
				self::ACTION . '_' . $post_id . '_' . $target
			);
			$now    = 'block' === $mode
				? __( 'Currently using the Block editor.', 'gm-product-core' )
				: __( 'Currently using the Classic editor.', 'gm-product-core' );

			printf(
				'<div class="notice notice-info"><p>%1$s <a class="button button-secondary" href="%2$s">%3$s</a></p></div>',
				esc_html( $now ),
				esc_url( $url ),
				esc_html( $label )
			);

			return;
		}

		// 新建页还没有文章 ID：提供两种进入方式，首次保存后模式会被记住。
		$mode       = isset( $_GET['gm_editor'] ) ? sanitize_key( wp_unslash( $_GET['gm_editor'] ) ) : 'classic'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$other_mode = 'block' === $mode ? 'classic' : 'block';
		$other_label = 'block' === $other_mode
			? __( 'Switch to Block editor', 'gm-product-core' )
			: __( 'Switch to Classic editor', 'gm-product-core' );
		$other_url   = add_query_arg(
			array(
				'post_type' => $screen->post_type,
				'gm_editor' => $other_mode,
			),
			admin_url( 'post-new.php' )
		);
		$now = 'block' === $mode
			? __( 'Currently using the Block editor for this new item.', 'gm-product-core' )
			: __( 'Currently using the Classic editor for this new item.', 'gm-product-core' );

		printf(
			'<div class="notice notice-info"><p>%1$s <a class="button button-secondary" href="%2$s">%3$s</a></p></div>',
			esc_html( $now ),
			esc_url( $other_url ),
			esc_html( $other_label )
		);
	}

	/**
	 * 处理切换请求。
	 */
	public function handle_switch(): void {
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		$mode    = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : '';

		if ( $post_id <= 0 || ! in_array( $mode, array( 'classic', 'block' ), true ) ) {
			wp_die( esc_html__( 'Invalid editor switch request.', 'gm-product-core' ) );
		}

		check_admin_referer( self::ACTION . '_' . $post_id . '_' . $mode );

		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || ! in_array( (string) $post->post_type, self::supported_types(), true ) ) {
			wp_die( esc_html__( 'The content item could not be found.', 'gm-product-core' ) );
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission to change this editor.', 'gm-product-core' ) );
		}

		update_post_meta( $post_id, self::META_KEY, $mode );

		$redirect = get_edit_post_link( $post_id, 'url' );

		if ( '' === (string) $redirect ) {
			$redirect = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
		}

		wp_safe_redirect( add_query_arg( 'gm_editor', $mode, $redirect ) );
		exit;
	}

	/**
	 * 区块编辑器保存后记住 block 模式。
	 *
	 * @param \WP_Post $post     文章。
	 * @param mixed    $request  请求对象。
	 * @param bool     $creating 是否新建。
	 */
	public function mark_block_editor( $post, $request, $creating ): void {
		unset( $request, $creating );

		if ( $post instanceof \WP_Post && in_array( (string) $post->post_type, self::supported_types(), true ) ) {
			update_post_meta( (int) $post->ID, self::META_KEY, 'block' );
		}
	}

	/**
	 * 经典编辑器保存时记录 classic；区块编辑器的 REST 保存由 mark_block_editor 处理。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章。
	 * @param bool     $update  是否更新。
	 */
	public function mark_classic_editor( $post_id, $post, $update ): void {
		unset( $post, $update );

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$requested = isset( $_REQUEST['gm_editor'] ) ? sanitize_key( wp_unslash( $_REQUEST['gm_editor'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved     = (string) get_post_meta( (int) $post_id, self::META_KEY, true );

		if ( 'classic' === $requested || '' === $saved ) {
			update_post_meta( (int) $post_id, self::META_KEY, 'classic' );
		}
	}
}
