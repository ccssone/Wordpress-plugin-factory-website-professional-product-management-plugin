<?php
/**
 * 模块契约。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * 所有可加载模块实现的接口。
 *
 * 模块只负责「挂 hook」，不负责业务规则；
 * 业务规则一律落在 Services / Repositories 层。
 */
interface ModuleInterface {

	/**
	 * 注册本模块的 hook。
	 *
	 * 必须幂等：重复调用不应重复注册。
	 */
	public function register(): void;
}
