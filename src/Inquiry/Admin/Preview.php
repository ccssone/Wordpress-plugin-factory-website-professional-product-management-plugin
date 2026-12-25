<?php
/**
 * 表单预览（仅登录且有权限的用户）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Inquiry\Repositories\FormRepository;
use GMProductCore\Inquiry\Services\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * admin-post 预览入口。
 */
final class Preview implements ModuleInterface {

	/**
	 * 注册。
	 */
	public function register(): void {
		add_action( 'admin_post_gm_inquiry_preview', array( $this, 'render' ) );
	}

	/**
	 * 输出预览页。
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_gm_forms' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'gm-product-core' ) );
		}

		$id = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		check_admin_referer( 'gm_inquiry_preview_' . $id );

		$form = ( new FormRepository() )->find( $id );

		if ( ! is_array( $form ) ) {
			wp_die( esc_html__( 'Form not found.', 'gm-product-core' ) );
		}

		nocache_headers();
		?>
		<!doctype html>
		<html lang="en">
		<head>
			<meta charset="utf-8">
			<meta name="viewport" content="width=device-width,initial-scale=1">
			<meta name="robots" content="noindex,nofollow">
			<title><?php echo esc_html( (string) $form['name'] ); ?> — Preview</title>
			<link rel="stylesheet" href="<?php echo esc_url( GM_CORE_URL . 'assets/inquiry/css/frontend-inquiry.css?ver=' . rawurlencode( \GMProductCore\Inquiry\InquiryModule::VERSION ) ); ?>">
			<style>
				body{margin:0;background:#f3f6f8;font:14px/1.5 Arial,Helvetica,sans-serif;color:#243342}
				.gm-inq-preview-bar{background:#173b5e;color:#fff;padding:10px 18px;font-size:13px;display:flex;justify-content:space-between;gap:12px}
				.gm-inq-preview-bar a{color:#fff}
				.gm-inq-preview-wrap{max-width:760px;margin:28px auto;padding:0 16px 40px}
				.gm-inq-preview-note{background:#fff4e4;border-left:4px solid #bd781f;padding:10px 12px;margin-bottom:16px;font-size:12px;color:#5a4020}
				.gm-inq-section{background:transparent;padding:0}
				.gm-inq-section .container{max-width:none;padding:0}
				.gm-inq-section__head{margin-bottom:14px}
				.gm-inq-form{background:#fff;border:1px solid #dce3e9;border-radius:8px;padding:18px}
			</style>
		</head>
		<body>
			<div class="gm-inq-preview-bar">
				<span><?php echo esc_html( (string) $form['name'] ); ?> · <?php echo esc_html( ucfirst( (string) $form['status'] ) ); ?></span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . \GMProductCore\Inquiry\Admin\Pages\BuilderPage::SLUG . '&id=' . $id ) ); ?>"><?php esc_html_e( 'Back to Form Builder', 'gm-product-core' ); ?></a>
			</div>
			<div class="gm-inq-preview-wrap">
				<div class="gm-inq-preview-note"><?php esc_html_e( 'Preview only. Submissions from this preview are still validated and stored if you submit.', 'gm-product-core' ); ?></div>
				<?php echo Renderer::form_html( $form, array( 'source_url' => '', 'source_title' => 'Preview' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</body>
		</html>
		<?php
		exit;
	}
}
