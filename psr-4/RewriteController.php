<?php
/**
 * Rewrite controller
 *
 * @package Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

/**
 * Rewrite controller class
 */
final class RewriteController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_filter( 'query_vars', $this->query_vars( ... ) );

		\add_action( 'init', $this->init( ... ) );
	}

	/**
	 * Query vars.
	 *
	 * @link https://developer.wordpress.org/reference/hooks/query_vars/
	 * @param string[] $query_vars Query vars.
	 * @return string[]
	 */
	private function query_vars( $query_vars ) {
		$query_vars[] = 'orbis_timesheets_route';

		return $query_vars;
	}

	/**
	 * Initialize.
	 *
	 * @link https://make.wordpress.org/core/2015/10/07/add_rewrite_rule-accepts-an-array-of-query-vars-in-wordpress-4-4/
	 * @return void
	 */
	private function init(): void {
		\add_rewrite_rule(
			'tijdregistraties/registreren/?$',
			[
				'orbis_timesheets_route' => 'register',
			],
			'top'
		);

		\add_rewrite_rule(
			'tijdregistraties/jaaroverzicht/?$',
			[
				'orbis_timesheets_route' => 'annual_overview',
			],
			'top'
		);

		\add_rewrite_rule(
			'tijdregistraties/weekoverzicht/?$',
			[
				'orbis_timesheets_route' => 'weekly_overview',
			],
			'top'
		);

		\add_rewrite_rule(
			'tijdregistraties/weekrapport/?$',
			[
				'orbis_timesheets_route' => 'weekly_report',
			],
			'top'
		);

		\add_rewrite_rule(
			'tijdregistraties/maandrapport/?$',
			[
				'orbis_timesheets_route' => 'monthly_report',
			],
			'top'
		);

		\add_rewrite_rule(
			'tijdregistraties/projecten/?$',
			[
				'orbis_timesheets_route' => 'projects_top',
			],
			'top'
		);

		\add_rewrite_rule(
			'tijdregistraties/abonnementen/?$',
			[
				'orbis_timesheets_route' => 'subscriptions_top',
			],
			'top'
		);

		\add_rewrite_rule(
			'tijdregistraties/contacten/?$',
			[
				'orbis_timesheets_route' => 'contacts_top',
			],
			'top'
		);
	}
}
