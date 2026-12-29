<?php
/**
 * Plugin
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2024 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

/**
 * Plugin class
 */
final class Plugin {
	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Timesheet entry repository.
	 *
	 * @var TimesheetEntryRepository
	 */
	public readonly TimesheetEntryRepository $entries;

	/**
	 * Registration form.
	 *
	 * @var RegistrationForm
	 */
	public readonly RegistrationForm $registration_form;

	/**
	 * Return instance of this class.
	 *
	 * @return self A single instance of this class.
	 */
	public static function instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Construct plugin.
	 */
	private function __construct() {
		$this->entries           = new TimesheetEntryRepository();
		$this->registration_form = new RegistrationForm( $this->entries );

		$controllers = [
			$this->registration_form,
			new AbilitiesController( $this->entries ),
			new BillabilityController(),
			new Blocks(),
			new CliController(),
			new EmailController(),
			new RewriteController(),
			new TemplateController(),
		];

		if ( \is_admin() ) {
			$controllers[] = new AdminController();
		}

		foreach ( $controllers as $controller ) {
			if ( \method_exists( $controller, 'setup' ) ) {
				$controller->setup();
			}
		}

		\add_action( 'init', $this->init( ... ) );
	}

	/**
	 * Initialize.
	 *
	 * @return void
	 */
	private function init(): void {
		global $wpdb;

		$wpdb->orbis_timesheets = $wpdb->prefix . 'orbis_timesheets';
		$wpdb->orbis_activities = $wpdb->prefix . 'orbis_activities';

		$version = '1.5.0';

		if ( \get_option( 'orbis_timesheets_db_version' ) !== $version ) {
			$this->install();

			\update_option( 'orbis_timesheets_db_version', $version );
		}

		\register_taxonomy(
			'orbis_timesheets_activity',
			[],
			[
				'hierarchical'      => true,
				'labels'            => [
					'name'              => \_x( 'Timesheets Activities', 'taxonomy general name', 'orbis-timesheets' ),
					'singular_name'     => \_x( 'Timesheets Activity', 'taxonomy singular name', 'orbis-timesheets' ),
					'search_items'      => \__( 'Search Timesheets Activities', 'orbis-timesheets' ),
					'all_items'         => \__( 'All Timesheets Activities', 'orbis-timesheets' ),
					'parent_item'       => \__( 'Parent Timesheets Activity', 'orbis-timesheets' ),
					'parent_item_colon' => \__( 'Parent Activity:', 'orbis-timesheets' ),
					'edit_item'         => \__( 'Edit Activity', 'orbis-timesheets' ),
					'update_item'       => \__( 'Update Activity', 'orbis-timesheets' ),
					'add_new_item'      => \__( 'Add New Activity', 'orbis-timesheets' ),
					'new_item_name'     => \__( 'New Activity Name', 'orbis-timesheets' ),
					'menu_name'         => \__( 'Activities', 'orbis-timesheets' ),
				],
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => [ 'slug' => 'genre' ],
			]
		);
	}

	/**
	 * Install.
	 *
	 * @return void
	 */
	private function install(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$sql = <<<SQL
			CREATE TABLE {$wpdb->orbis_activities} (
				id BIGINT(16) UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(128) NOT NULL,
				description TEXT NOT NULL,
				term_id BIGINT(20) UNSIGNED DEFAULT NULL,
				PRIMARY KEY  (id)
			) $charset_collate;

			CREATE TABLE {$wpdb->orbis_timesheets} (
				id BIGINT(16) UNSIGNED NOT NULL AUTO_INCREMENT,
				created TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
				user_id BIGINT(20) UNSIGNED DEFAULT NULL,
				contact_id BIGINT(20) UNSIGNED DEFAULT NULL,
				project_id BIGINT(16) UNSIGNED DEFAULT NULL,
				subscription_id BIGINT(16) UNSIGNED DEFAULT NULL,
				activity_id BIGINT(16) UNSIGNED DEFAULT NULL,
				description TEXT NOT NULL,
				`date` DATE NOT NULL DEFAULT '0000-00-00',
				number_seconds INT(16) UNSIGNED NOT NULL DEFAULT 0,
				billability VARCHAR(16) DEFAULT '',
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY contact_id (contact_id),
				KEY project_id (project_id),
				KEY subscription_id (subscription_id),
				KEY activity_id (activity_id)
			) $charset_collate;
			SQL;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		\dbDelta( $sql );

		\maybe_convert_table_to_utf8mb4( $wpdb->orbis_activities );
		\maybe_convert_table_to_utf8mb4( $wpdb->orbis_timesheets );

		$this->add_foreign_keys();
	}

	/**
	 * Add foreign keys.
	 *
	 * `dbDelta` does not support foreign keys, so they are added separately
	 * when they do not exist yet. References that would violate a foreign
	 * key are cleaned up first. The contact foreign key is only added when
	 * the Orbis Contacts table exists.
	 *
	 * @return void
	 */
	private function add_foreign_keys(): void {
		global $wpdb;

		$table = $wpdb->orbis_timesheets;

		$contacts_table = $wpdb->prefix . 'orbis_contacts';

		$foreign_keys = [
			[
				'name'      => $wpdb->prefix . 'orbis_timesheets_contact_id',
				'reference' => $contacts_table,
				'cleanup'   => "UPDATE $table SET contact_id = NULL WHERE contact_id IS NOT NULL AND contact_id NOT IN ( SELECT id FROM $contacts_table );",
				'sql'       => "ALTER TABLE $table ADD CONSTRAINT {$wpdb->prefix}orbis_timesheets_contact_id FOREIGN KEY ( contact_id ) REFERENCES $contacts_table ( id ) ON DELETE SET NULL;",
			],
		];

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- `dbDelta` does not support foreign keys, the queries are built from table names only.
		foreach ( $foreign_keys as $foreign_key ) {
			$reference_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s;', $wpdb->esc_like( $foreign_key['reference'] ) ) );

			if ( null === $reference_exists ) {
				continue;
			}

			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = %s AND CONSTRAINT_NAME = %s AND CONSTRAINT_TYPE = 'FOREIGN KEY';",
					$table,
					$foreign_key['name']
				)
			);

			if ( null !== $exists ) {
				continue;
			}

			$wpdb->query( $foreign_key['cleanup'] );

			$wpdb->query( $foreign_key['sql'] );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
	}
}
