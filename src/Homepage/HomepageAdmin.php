<?php
/**
 * Homepage 后台管理。
 *
 * 控制器职责：权限 / Nonce / 统一保存 / 对象选择器 AJAX / 预览入口。
 * 页面 HTML 在 templates/admin/homepage/ 下。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Repositories\ApplicationRepository;
use GMProductCore\Repositories\CertificateRepository;
use GMProductCore\Repositories\ProductRepository;
use GMProductCore\Security\CapabilityManager;
use GMProductCore\Services\ProductGroupService;

defined( 'ABSPATH' ) || exit;

/**
 * 后台页面与 AJAX。
 */
final class HomepageAdmin implements ModuleInterface {

	/**
	 * 页面 slug。
	 */
	public const SLUG = 'gm-homepage';

	/**
	 * 保存 Nonce action。
	 */
	public const NONCE_ACTION = 'gm_homepage_save';

	/**
	 * 保存 Nonce 字段。
	 */
	public const NONCE_NAME = 'gm_homepage_nonce';

	/**
	 * AJAX action。
	 */
	public const AJAX_ACTION = 'gm_homepage_objects';

	/**
	 * AJAX Nonce action。
	 */
	public const AJAX_NONCE = 'gm_homepage_ajax';

	/**
	 * 当前页面 hook。
	 */
	private string $page_hook = '';

	/**
	 * load-{hook} 阶段的保存结果（错误时保留表单输入）。
	 *
	 * @var array<string,mixed>
	 */
	private array $post_result = array();

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'gm_core_admin_menu', array( $this, 'add_submenu' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_objects' ) );
	}

	/**
	 * 子菜单。
	 *
	 * @param string $parent_slug 父级 slug。
	 * @param string $capability  父级能力。
	 */
	public function add_submenu( string $parent_slug, string $capability ): void {
		unset( $capability );

		$hook = add_submenu_page(
			$parent_slug,
			__( 'Homepage', 'gm-product-core' ),
			__( 'Homepage', 'gm-product-core' ),
			'manage_gm_homepage',
			self::SLUG,
			array( $this, 'render' )
		);

		if ( is_string( $hook ) && '' !== $hook ) {
			$this->page_hook = $hook;

			/*
			 * 必须在这里处理 POST：admin.php 会先输出 admin-header，再调用页面回调；
			 * 在 render() 里 wp_safe_redirect() 时头已经发出，重定向一定会失败。
			 */
			add_action( 'load-' . $hook, array( $this, 'handle_save_request' ) );
		}
	}

	/**
	 * 在 admin header 输出前处理统一保存。
	 */
	public function handle_save_request(): void {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$this->post_result = $this->handle_post();
	}

	/**
	 * 后台资源。
	 *
	 * @param string $hook_suffix 当前页面。
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, self::SLUG ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'gm-home-admin',
			GM_CORE_URL . 'assets/homepage/css/admin-homepage.css',
			array(),
			GM_CORE_VERSION
		);

		wp_enqueue_script(
			'gm-home-admin',
			GM_CORE_URL . 'assets/homepage/js/admin-homepage.js',
			array( 'jquery' ),
			GM_CORE_VERSION,
			true
		);

		wp_localize_script(
			'gm-home-admin',
			'gmHomeAdmin',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'ajaxAction' => self::AJAX_ACTION,
				'ajaxNonce'  => wp_create_nonce( self::AJAX_NONCE ),
				'previewUrl' => HomepagePreview::create_url( get_current_user_id() ),
				'limits'     => array(
					'banners'  => 6,
					'products' => 4,
					'objects'  => 8,
				),
				'strings'    => array(
					'confirmDelete'   => __( 'Delete this item? This cannot be undone.', 'gm-product-core' ),
					'confirmGroup'    => __( 'Changing the Product Group will clear the selected products. Continue?', 'gm-product-core' ),
					'noGroup'         => __( 'Please select a Product Group first.', 'gm-product-core' ),
					'maxProducts'     => __( 'At most 4 products can be selected for one tab.', 'gm-product-core' ),
					'maxObjects'      => __( 'At most 8 items can be selected.', 'gm-product-core' ),
					'loading'         => __( 'Loading…', 'gm-product-core' ),
					'noResults'       => __( 'No matching items found.', 'gm-product-core' ),
					'selectProducts'  => __( 'Select Products', 'gm-product-core' ),
					'selectApplications' => __( 'Select Applications', 'gm-product-core' ),
					'selectCertificates' => __( 'Select Certificates', 'gm-product-core' ),
					'unsaved'         => __( 'Unsaved changes', 'gm-product-core' ),
					'previewTitle'    => __( 'Preview Homepage', 'gm-product-core' ),
					'previewSaved'    => __( 'Preview Saved Version', 'gm-product-core' ),
					'previewSave'     => __( 'Save & Preview', 'gm-product-core' ),
					'previewCancel'   => __( 'Cancel', 'gm-product-core' ),
					'previewDirty'    => __( 'You have unsaved changes. Preview the saved version, or save first and then preview.', 'gm-product-core' ),
					'remove'          => __( 'Remove', 'gm-product-core' ),
					'moveUp'          => __( 'Move up', 'gm-product-core' ),
					'moveDown'        => __( 'Move down', 'gm-product-core' ),
					'linkStatus'      => __( 'Linked', 'gm-product-core' ),
					'notLinked'       => __( 'Not linked', 'gm-product-core' ),
				),
			)
		);
	}

	/**
	 * 页面 URL。
	 *
	 * @param array<string,string> $args 查询参数。
	 */
	public function page_url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * 渲染页面。
	 */
	public function render(): void {
		if ( ! CapabilityManager::can_manage_homepage() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gm-product-core' ) );
		}

		$result = $this->post_result;
		$saved  = isset( $_GET['gm_saved'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$settings = $result['settings'] ?? HomepageSettings::all();
		$errors   = isset( $result['errors'] ) && is_array( $result['errors'] ) ? $result['errors'] : array();
		$warnings = HomepageValidator::warnings( $settings );

		$active_tab = 'hero';

		if ( isset( $_POST['gm_homepage_active_tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$active_tab = sanitize_key( wp_unslash( (string) $_POST['gm_homepage_active_tab'] ) );
		} elseif ( isset( $_GET['gm_tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$active_tab = sanitize_key( wp_unslash( (string) $_GET['gm_tab'] ) );
		}

		$gm_settings    = $settings;
		$gm_errors      = $errors;
		$gm_warnings    = $warnings;
		$gm_saved       = $saved;
		$gm_last_saved  = HomepageSettings::updated_at();
		$gm_preview_url = HomepagePreview::create_url( get_current_user_id() );
		$gm_active_tab  = $active_tab;
		$gm_groups      = ( new ProductGroupService() )->flat();
		$gm_page_url    = $this->page_url();
		$gm_admin       = $this;

		$template = GM_CORE_PATH . 'templates/admin/homepage/page.php';

		if ( ! is_readable( $template ) ) {
			wp_die( esc_html__( 'Homepage admin template is missing.', 'gm-product-core' ) );
		}

		include $template;
	}

	/**
	 * 处理保存。
	 *
	 * @return array<string,mixed>
	 */
	private function handle_post(): array {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return array();
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return array( 'errors' => array( __( 'Security check failed. Please reload the page and try again.', 'gm-product-core' ) ) );
		}

		if ( ! CapabilityManager::can_manage_homepage() ) {
			return array( 'errors' => array( __( 'Permission denied.', 'gm-product-core' ) ) );
		}

		$raw = isset( $_POST['gm_homepage'] ) && is_array( $_POST['gm_homepage'] ) ? wp_unslash( $_POST['gm_homepage'] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( ! is_array( $raw ) ) {
			return array( 'errors' => array( __( 'Invalid payload: the homepage settings object is missing.', 'gm-product-core' ) ) );
		}

		$result = HomepageSettings::save( $raw );

		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$errors = is_array( $data ) && isset( $data['errors'] ) && is_array( $data['errors'] )
				? array_map( 'strval', $data['errors'] )
				: array( $result->get_error_message() );

			return array(
				'errors'   => $errors,
				'settings' => HomepageSanitizer::sanitize_settings( $raw ),
			);
		}

		$tab = isset( $_POST['gm_homepage_active_tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['gm_homepage_active_tab'] ) ) : 'hero';

		if ( ! empty( $_POST['gm_home_preview'] ) ) {
			wp_safe_redirect( HomepagePreview::create_url( get_current_user_id() ) );
			exit;
		}

		wp_safe_redirect(
			$this->page_url(
				array(
					'gm_saved' => '1',
					'gm_tab'   => $tab,
				)
			)
		);
		exit;
	}

	/**
	 * 对象选择器 AJAX。
	 */
	public function ajax_objects(): void {
		check_ajax_referer( self::AJAX_NONCE, 'nonce' );

		if ( ! CapabilityManager::can_manage_homepage() ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'gm-product-core' ) ), 403 );
		}

		$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( (string) $_POST['type'] ) ) : '';
		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['search'] ) ) : '';
		$items  = array();

		if ( 'products' === $type ) {
			$group_id = isset( $_POST['group_id'] ) ? absint( $_POST['group_id'] ) : 0;

			if ( $group_id <= 0 || ! get_term( $group_id, 'gm_product_group' ) instanceof \WP_Term ) {
				wp_send_json_error( array( 'message' => __( 'Invalid Product Group.', 'gm-product-core' ) ), 400 );
			}

			$query = new \WP_Query(
				array(
					'post_type'      => 'gm_product',
					'post_status'    => 'publish',
					'posts_per_page' => 40,
					'orderby'        => 'title',
					'order'          => 'ASC',
					's'              => $search,
					'no_found_rows'  => true,
					'tax_query'      => array(
						array(
							'taxonomy'         => 'gm_product_group',
							'field'            => 'term_id',
							'terms'            => array( $group_id ),
							'include_children' => false,
						),
					),
				)
			);

			$products = new ProductRepository();

			foreach ( (array) $query->posts as $post ) {
				if ( ! $post instanceof \WP_Post ) {
					continue;
				}

				$items[] = array(
					'id'          => (int) $post->ID,
					'title'       => (string) $post->post_title,
					'model'       => $products->model( (int) $post->ID ),
					'status'      => (string) $post->post_status,
					'statusLabel' => self::status_label( (string) $post->post_status ),
					'thumbUrl'    => \GMProductCore\Frontend\TemplateContext::thumbnail_url( $post ),
				);
			}
		} elseif ( in_array( $type, array( 'applications', 'certificates' ), true ) ) {
			$post_type = 'applications' === $type ? 'gm_application' : 'gm_certificate';

			$query = new \WP_Query(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'publish',
					'posts_per_page' => 60,
					'orderby'        => 'title',
					'order'          => 'ASC',
					's'              => $search,
					'no_found_rows'  => true,
				)
			);

			$repo = 'applications' === $type ? new ApplicationRepository() : new CertificateRepository();
			$meta_key = 'applications' === $type ? '_gm_application_icon_id' : '_gm_certificate_icon_id';

			foreach ( (array) $query->posts as $post ) {
				if ( ! $post instanceof \WP_Post ) {
					continue;
				}

				$icon_id = (int) $repo->get_meta( (int) $post->ID, $meta_key, 0 );

				$items[] = array(
					'id'          => (int) $post->ID,
					'title'       => (string) $post->post_title,
					'status'      => (string) $post->post_status,
					'statusLabel' => self::status_label( (string) $post->post_status ),
					'iconUrl'     => HomepageMedia::url( $icon_id, 'thumbnail' ),
					'iconKey'     => 'applications' === $type ? HomepageIcons::for_application( (string) $post->post_title ) : '',
					'seal'        => 'certificates' === $type ? HomepageIcons::abbreviation( (string) $post->post_title ) : '',
				);
			}
		} else {
			wp_send_json_error( array( 'message' => __( 'Invalid object type.', 'gm-product-core' ) ), 400 );
		}

		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * 后台已选产品（保留配置顺序）。
	 *
	 * @param int[] $ids 产品 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public static function selected_products( array $ids ): array {
		$repo    = new ProductRepository();
		$out     = array();
		$indexed = array();

		foreach ( $repo->find_many( $ids ) as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$indexed[ (int) $post->ID ] = array(
				'id'          => (int) $post->ID,
				'title'       => (string) $post->post_title,
				'model'       => $repo->model( (int) $post->ID ),
				'status'      => (string) $post->post_status,
				'statusLabel' => self::status_label( (string) $post->post_status ),
			);
		}

		foreach ( array_values( array_unique( array_map( 'intval', $ids ) ) ) as $id ) {
			if ( isset( $indexed[ $id ] ) ) {
				$out[] = $indexed[ $id ];
			}
		}

		return $out;
	}

	/**
	 * 后台已选 Application。
	 *
	 * @param int[] $ids ID。
	 * @return array<int,array<string,mixed>>
	 */
	public static function selected_applications( array $ids ): array {
		$repo = new ApplicationRepository();
		$out  = array();

		foreach ( $repo->find_many( $ids ) as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$icon_id = (int) $repo->get_meta( (int) $post->ID, '_gm_application_icon_id', 0 );

			$out[] = array(
				'id'          => (int) $post->ID,
				'title'       => (string) $post->post_title,
				'status'      => (string) $post->post_status,
				'statusLabel' => self::status_label( (string) $post->post_status ),
				'iconUrl'     => HomepageMedia::url( $icon_id, 'thumbnail' ),
				'iconKey'     => HomepageIcons::for_application( (string) $post->post_title ),
			);
		}

		return $out;
	}

	/**
	 * 后台已选 Certificate。
	 *
	 * @param int[] $ids ID。
	 * @return array<int,array<string,mixed>>
	 */
	public static function selected_certificates( array $ids ): array {
		$repo = new CertificateRepository();
		$out  = array();

		foreach ( $repo->find_many( $ids ) as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$icon_id = (int) $repo->get_meta( (int) $post->ID, '_gm_certificate_icon_id', 0 );

			$out[] = array(
				'id'          => (int) $post->ID,
				'title'       => (string) $post->post_title,
				'status'      => (string) $post->post_status,
				'statusLabel' => self::status_label( (string) $post->post_status ),
				'iconUrl'     => HomepageMedia::url( $icon_id, 'thumbnail' ),
				'seal'        => HomepageIcons::abbreviation( (string) $post->post_title ),
			);
		}

		return $out;
	}

	/**
	 * 状态文案。
	 *
	 * @param string $status post_status。
	 */
	public static function status_label( string $status ): string {
		$object = get_post_status_object( $status );

		if ( is_object( $object ) && isset( $object->label ) ) {
			return (string) $object->label;
		}

		return 'publish' === $status ? __( 'Published', 'gm-product-core' ) : ucfirst( $status );
	}
}
