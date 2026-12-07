<?php declare( strict_types=1 );

namespace KadenceWP\KadenceBlocks\Secrets;

use KadenceWP\KadenceBlocks\StellarWP\ProphecyMonorepo\Container\Contracts\Provider;

final class Secrets_Provider extends Provider {

	/**
	 * @inheritDoc
	 */
	public function register(): void {
		add_filter(
			'rest_pre_get_setting',
			$this->container->callback( Secret_Settings::class, 'filter_rest_get_setting' ),
			10,
			2
		);

		add_filter(
			'rest_pre_update_setting',
			$this->container->callback( Secret_Settings::class, 'filter_rest_update_setting' ),
			10,
			3
		);
	}
}
