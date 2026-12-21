<?php
/**
 * Annual overview style
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<style>
	.orbis-timesheet-table {
		border-collapse: separate;
		border-spacing: 5px;
		line-height: 1;
	}

	.orbis-timesheet-table th {
		color: var( --bs-secondary-color );
		font-weight: normal;
		padding: 0;
		white-space: nowrap;
	}

	.orbis-timesheet-table thead th {
		height: 1rem;
		text-align: left;
		vertical-align: bottom;
	}

	.orbis-timesheet-month {
		position: relative;
	}

	.orbis-timesheet-month span {
		bottom: 0;
		font-size: 0.75rem;
		left: 0;
		position: absolute;
	}

	.orbis-timesheet-table thead .orbis-timesheet-week {
		font-size: 0.75rem;
		text-align: center;
	}

	.orbis-timesheet-table tbody th,
	.orbis-timesheet-table tfoot th {
		padding-right: 0.25rem;
		text-align: right;
	}

	.orbis-timesheet-table td {
		padding: 0;
	}

	.orbis-timesheet-table tfoot td,
	.orbis-timesheet-table tfoot th {
		padding-top: 0.375rem;
	}

	.orbis-timesheet-day {
		background-color: var( --bs-tertiary-bg );
		border: 1px solid var( --bs-border-color-translucent );
		border-radius: 3px;
		display: block;
		height: 20px;
		width: 20px;
	}

	a.orbis-timesheet-day:hover,
	a.orbis-timesheet-day:focus-visible {
		outline: 2px solid var( --bs-primary );
		outline-offset: 1px;
	}

	.orbis-timesheet-day-today {
		outline: 2px solid var( --bs-emphasis-color );
		outline-offset: 1px;
	}

	.orbis-timesheet-day-selected {
		outline: 2px solid var( --bs-primary );
		outline-offset: 1px;
	}

	/**
	 * Levels like GitHub.
	 *
	 * @link https://www.schemecolor.com/red-orange-green-gradient.php
	 */
	.orbis-timesheet-level-4 {
		background-color: #fab733;
	}

	.orbis-timesheet-level-5 {
		background-color: #acb334;
	}

	.orbis-timesheet-level-6 {
		background-color: #69b34c;
	}

	.orbis-timesheet-level-holiday {
		border: 2px solid var( --bs-danger );
	}
</style>
