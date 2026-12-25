<?php
/**
 * 询盘后台页面基类。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin;

use GMProductCore\Inquiry\Admin\InquiryMenu;

defined( 'ABSPATH' ) || exit;

/**
 * 权限、Flash 消息、原型外壳。
 */
abstract class BasePage implements PageInterface {

	/**
	 * 页面 slug 常量由子类定义。
	 */
	public const SLUG = '';

	/**
	 * slug。
	 */
	public function slug(): string {
		return static::SLUG;
	}

	/**
	 * 权限检查。
	 */
	protected function guard(): void {
		if ( ! current_user_can( $this->capability() ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gm-product-core' ) );
		}
	}

	/**
	 * load 阶段：默认做权限检查并处理子类动作。
	 */
	public function on_load(): void {
		$this->guard();
		$this->handle();
	}

	/**
	 * 处理 POST / 动作。子类覆盖。
	 */
	protected function handle(): void {}

	/**
	 * 当前页面 URL。
	 *
	 * @param array<string,scalar> $args 查询参数。
	 */
	protected function url( array $args = array() ): string {
		return InquiryMenu::url( $this->slug(), $args );
	}

	/**
	 * 跳转并结束。
	 *
	 * @param array<string,scalar> $args 查询参数。
	 */
	protected function redirect( array $args = array() ): void {
		wp_safe_redirect( $this->url( $args ) );
		exit;
	}

	/**
	 * 保存一条 Flash 消息。
	 *
	 * @param string $type    success|error|warn。
	 * @param string $message 消息。
	 */
	protected function flash( string $type, string $message ): void {
		set_transient(
			'gm_inq_flash_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			60
		);
	}

	/**
	 * 读取并清空 Flash。
	 *
	 * @return array{type:string,message:string}|null
	 */
	protected function take_flash(): ?array {
		$key   = 'gm_inq_flash_' . get_current_user_id();
		$flash = get_transient( $key );

		if ( ! is_array( $flash ) ) {
			return null;
		}

		delete_transient( $key );

		return array(
			'type'    => (string) ( $flash['type'] ?? 'success' ),
			'message' => (string) ( $flash['message'] ?? '' ),
		);
	}

	/**
	 * 原型页面标题 + 右侧动作。
	 *
	 * @param string $title   标题。
	 * @param string $subtitle 副标题。
	 * @param string $actions 动作 HTML（已转义）。
	 */
	protected function head( string $title, string $subtitle = '', string $actions = '' ): void {
		?>
		<div class="head">
			<div>
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( '' !== $subtitle ) : ?>
					<div class="muted"><?php echo esc_html( $subtitle ); ?></div>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $actions ) : ?>
				<div class="actions"><?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 调用方拼装已转义按钮 ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Flash 提示。
	 */
	protected function notices(): void {
		$flash = $this->take_flash();

		if ( $flash && '' !== $flash['message'] ) {
			$class = match ( $flash['type'] ) {
				'error' => 'notice is-error',
				'warn'  => 'notice warn',
				default => 'notice is-success',
			};

			printf(
				'<div class="%1$s"><p>%2$s</p></div>',
				esc_attr( $class ),
				esc_html( $flash['message'] )
			);
		}
	}

	/**
	 * 页面外壳开始。
	 */
	protected function open(): void {
		echo '<div class="wrap gm-inq">';
	}

	/**
	 * 页面外壳结束。
	 */
	protected function close(): void {
		echo '</div>';
	}

	/**
	 * 读取并校验 POST nonce。
	 *
	 * @param string $action nonce action。
	 * @param string $name   字段名。
	 */
	protected function verify_nonce( string $action, string $name ): bool {
		if ( ! isset( $_POST[ $name ] ) ) {
			return false;
		}

		return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST[ $name ] ) ), $action );
	}

	/**
	 * 提交值。
	 *
	 * @param string $key     键。
	 * @param mixed  $default 默认。
	 * @return mixed
	 */
	protected function post( string $key, mixed $default = '' ): mixed {
		return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 调用方负责清洗
	}

	/**
	 * 分页控件。
	 *
	 * @param int $page  当前页。
	 * @param int $pages 总页数。
	 * @param array<string,scalar> $args 保留参数。
	 */
	protected function pagination( int $page, int $pages, array $args = array() ): void {
		if ( $pages <= 1 ) {
			return;
		}

		echo '<div class="gm-inq-pagination">';

		for ( $i = 1; $i <= $pages; $i++ ) {
			if ( $pages > 12 && $i > 2 && $i < $pages - 1 && abs( $i - $page ) > 2 ) {
				if ( 3 === $i ) {
					echo '<span class="muted">…</span>';
				}
				continue;
			}

			$url = $this->url( array_merge( $args, array( 'paged' => $i ) ) );

			printf(
				'<a class="%1$s" href="%2$s">%3$d</a>',
				$i === $page ? 'is-current' : '',
				esc_url( $url ),
				$i
			);
		}

		echo '</div>';
	}
}
