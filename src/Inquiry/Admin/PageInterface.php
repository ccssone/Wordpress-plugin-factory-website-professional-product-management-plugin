<?php
/**
 * 询盘后台页面契约。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * 每个后台页面只负责：菜单元信息、权限、输出 HTML 与在 load 阶段处理提交。
 */
interface PageInterface {

	/**
	 * 页面 slug（admin.php?page=...）。
	 */
	public function slug(): string;

	/**
	 * 菜单标题。
	 */
	public function title(): string;

	/**
	 * 所需能力。
	 */
	public function capability(): string;

	/**
	 * 在 admin header 输出前处理 POST / GET 动作。
	 */
	public function on_load(): void;

	/**
	 * 输出页面内容。
	 */
	public function render(): void;
}
