<?php
/**
 * Demo content importer. Usage: wp eval-file demo/demo-import.php [reset|purge|verify] [count=N] [seed=N] [no-comments]
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

if ( ! defined( 'WP_IMPORTING' ) ) {
	define( 'WP_IMPORTING', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core constant that stops pings and enclosure checks.
}

/**
 * Creates, verifies, and removes the Retropen demo content.
 */
final class Retropen_Demo_Import {

	const FLAG       = '_retropen_demo';
	const BACKUP     = '_retropen_demo_settings_backup';
	const STATE      = '_retropen_demo_state';
	const POST_COUNT = 50;
	const SIDEBAR    = 'sidebar-1';

	/**
	 * Raw positional arguments.
	 *
	 * @var array
	 */
	private array $args;

	/**
	 * One of import, reset, purge, verify.
	 *
	 * @var string
	 */
	private string $mode = 'import';

	/**
	 * Number of posts to import.
	 *
	 * @var int
	 */
	private int $count = self::POST_COUNT;

	/**
	 * Seed for every random choice.
	 *
	 * @var int
	 */
	private int $seed = 1;

	/**
	 * Whether comments are generated.
	 *
	 * @var bool
	 */
	private bool $with_comments = true;

	/**
	 * Unix timestamp of today at 00:00 UTC.
	 *
	 * @var int
	 */
	private int $anchor = 0;

	/**
	 * Administrator user ID.
	 *
	 * @var int
	 */
	private int $admin_id = 0;

	/**
	 * Demo author IDs keyed by login.
	 *
	 * @var array
	 */
	private array $authors = [];

	/**
	 * Category term IDs keyed by slug.
	 *
	 * @var array
	 */
	private array $categories = [];

	/**
	 * Tag term IDs keyed by slug.
	 *
	 * @var array
	 */
	private array $tags = [];

	/**
	 * Demo page IDs keyed by slug.
	 *
	 * @var array
	 */
	private array $pages = [];

	/**
	 * Demo post IDs keyed by spec index.
	 *
	 * @var array
	 */
	private array $posts = [];

	/**
	 * File hashes of every image used so far, keyed by hash.
	 *
	 * @var array
	 */
	private array $hashes = [];

	/**
	 * Resolved picsum seeds keyed by requested seed and size.
	 *
	 * @var array
	 */
	private array $resolved = [];

	/**
	 * Images sideloaded in this run.
	 *
	 * @var int
	 */
	private int $images = 0;

	/**
	 * Failed image downloads in this run.
	 *
	 * @var int
	 */
	private int $failed = 0;

	/**
	 * Verification problems.
	 *
	 * @var array
	 */
	private array $problems = [];

	/**
	 * Stores the CLI arguments.
	 */
	public function __construct( array $args ) {
		$this->args = $args;
	}

	/**
	 * Entry point.
	 */
	public function run(): void {
		$this->parse_args();

		if ( is_multisite() ) {
			WP_CLI::error( 'This importer does not support multisite: users are network-wide and cannot be removed per site.' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/user.php';

		$this->anchor = (int) strtotime( gmdate( 'Y-m-d 00:00:00' ) . ' UTC' );
		$this->set_admin();

		if ( 'verify' === $this->mode ) {
			$this->verify();
			return;
		}

		if ( 'purge' === $this->mode ) {
			$this->purge();
			WP_CLI::success( 'Demo content removed and settings restored.' );
			return;
		}

		if ( 'reset' === $this->mode ) {
			$this->purge();
		} elseif ( $this->demo_exists() ) {
			WP_CLI::error( 'Demo content already exists. Run with "reset" to replace it, or "purge" to remove it and restore the previous settings.' );
		}

		wp_defer_term_counting( true );
		wp_defer_comment_counting( true );

		$this->backup_settings();
		$this->remove_default_content();
		$this->import_users();
		$this->import_terms();
		$this->import_pages();
		$this->import_posts();
		$this->import_media();
		$this->import_meta();
		$this->import_comments();
		$this->import_menus();
		$this->import_widgets();
		$this->import_customizer();

		wp_defer_term_counting( false );
		wp_defer_comment_counting( false );

		$this->clear_caches();

		WP_CLI::success(
			sprintf(
				'Imported %d posts and %d images (%d failed downloads), seed %d.',
				count( $this->posts ),
				$this->images,
				$this->failed,
				$this->seed
			)
		);
	}

	/**
	 * Reads the positional arguments.
	 */
	private function parse_args(): void {
		foreach ( $this->args as $arg ) {
			if ( in_array( $arg, [ 'reset', 'purge', 'verify' ], true ) ) {
				$this->mode = $arg;
			} elseif ( 'no-comments' === $arg ) {
				$this->with_comments = false;
			} elseif ( preg_match( '/^count=(\d+)$/', $arg, $m ) ) {
				$this->count = max( 1, (int) $m[1] );
			} elseif ( preg_match( '/^seed=(\d+)$/', $arg, $m ) ) {
				$this->seed = (int) $m[1];
			} else {
				WP_CLI::error( sprintf( 'Unknown argument "%s". Use reset, purge, verify, no-comments, count=N, or seed=N.', $arg ) );
			}
		}

		if ( $this->count > self::POST_COUNT ) {
			WP_CLI::warning( sprintf( 'Only %d posts are defined; importing %d.', self::POST_COUNT, self::POST_COUNT ) );
			$this->count = self::POST_COUNT;
		}
	}

	/**
	 * Switches to the first administrator when no user is set.
	 */
	private function set_admin(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			$admins = get_users(
				[
					'role'    => 'administrator',
					'orderby' => 'ID',
					'order'   => 'ASC',
					'number'  => 1,
					'fields'  => 'ID',
				]
			);
			if ( ! $admins ) {
				WP_CLI::error( 'No administrator account found.' );
			}
			wp_set_current_user( (int) $admins[0] );
		}
		$this->admin_id = get_current_user_id();
	}

	/**
	 * Seeds the random generator for one item.
	 */
	private function rng( string $type, int $index ): void {
		mt_srand( crc32( "{$this->seed}:{$type}:{$index}" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand -- Seeded runs must be repeatable.
		$this->rand( 0, 1 );
	}

	/**
	 * Returns a seeded random integer.
	 */
	private function rand( int $min, int $max ): int {
		return mt_rand( $min, $max ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- Seeded runs must be repeatable.
	}

	/**
	 * Returns $count distinct values of $items in seeded order.
	 */
	private function pick( array $items, int $count ): array {
		$items = array_values( $items );
		$total = count( $items );
		for ( $i = $total - 1; $i > 0; $i-- ) {
			$j           = $this->rand( 0, $i );
			$tmp         = $items[ $i ];
			$items[ $i ] = $items[ $j ];
			$items[ $j ] = $tmp;
		}
		return array_slice( $items, 0, $count );
	}

	/**
	 * Converts a GMT timestamp to the post_date pair.
	 */
	private function dates( int $timestamp ): array {
		$gmt = gmdate( 'Y-m-d H:i:s', $timestamp );
		return [ get_date_from_gmt( $gmt ), $gmt ];
	}

	/**
	 * Returns every flagged post ID of any type and status.
	 */
	private function flagged_posts( string $type = '' ): array {
		return get_posts(
			[
				'post_type'        => $type ? $type : array_values( get_post_types() ),
				'post_status'      => array_keys( get_post_stati() ),
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'meta_key'         => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo items are found by their flag.
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			]
		);
	}

	/**
	 * Returns every flagged term ID.
	 */
	private function flagged_terms( array $taxonomies ): array {
		$terms = get_terms(
			[
				'taxonomy'   => $taxonomies,
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo items are found by their flag.
			]
		);
		return is_wp_error( $terms ) ? [] : array_map( 'intval', $terms );
	}

	/**
	 * Returns every flagged user ID.
	 */
	private function flagged_users(): array {
		return array_map(
			'intval',
			get_users(
				[
					'meta_key' => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo items are found by their flag.
					'fields'   => 'ID',
				]
			)
		);
	}

	/**
	 * Returns every flagged comment ID.
	 */
	private function flagged_comments(): array {
		return array_map(
			'intval',
			get_comments(
				[
					'meta_key' => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo items are found by their flag.
					'fields'   => 'ids',
					'status'   => 'all',
				]
			)
		);
	}

	/**
	 * Returns whether any demo content exists.
	 */
	private function demo_exists(): bool {
		return $this->flagged_posts()
			|| $this->flagged_users()
			|| $this->flagged_terms( [ 'category', 'post_tag', 'nav_menu' ] )
			|| false !== get_option( self::STATE );
	}

	/**
	 * Options saved before the import and restored by purge.
	 */
	private function backup_keys(): array {
		$keys = [
			'theme_mods_' . get_stylesheet(),
			'site_logo',
			'sidebars_widgets',
			'sticky_posts',
			'blogname',
			'blogdescription',
			'site_icon',
			'show_on_front',
			'page_on_front',
			'page_for_posts',
		];
		foreach ( array_keys( $this->widgets_data() ) as $id_base ) {
			$keys[] = 'widget_' . $id_base;
		}
		return $keys;
	}

	/**
	 * Saves the current settings once.
	 */
	private function backup_settings(): void {
		if ( false !== get_option( self::BACKUP ) ) {
			return;
		}

		$sentinel = new stdClass();
		$backup   = [
			'options'    => [],
			'cron_hooks' => $this->cron_hooks(),
		];
		foreach ( $this->backup_keys() as $key ) {
			$value                     = get_option( $key, $sentinel );
			$backup['options'][ $key ] = [
				'exists' => $value !== $sentinel,
				'value'  => $value !== $sentinel ? $value : null,
			];
		}
		add_option( self::BACKUP, $backup, '', false );
	}

	/**
	 * Restores the settings backup and deletes it.
	 */
	private function restore_settings(): void {
		$backup = get_option( self::BACKUP );
		if ( ! is_array( $backup ) || empty( $backup['options'] ) ) {
			return;
		}

		$mods_key = 'theme_mods_' . get_stylesheet();
		$options  = $backup['options'];

		$write_mods = function () use ( $options, $mods_key ): void {
			if ( ! isset( $options[ $mods_key ] ) ) {
				return;
			}
			$current = get_option( $mods_key );
			if ( $options[ $mods_key ]['exists'] ) {
				$mods = (array) $options[ $mods_key ]['value'];
				if ( is_array( $current ) && isset( $current['custom_css_post_id'] ) && ! isset( $mods['custom_css_post_id'] ) ) {
					$mods['custom_css_post_id'] = $current['custom_css_post_id'];
				}
				update_option( $mods_key, $mods );
			} else {
				delete_option( $mods_key );
			}
		};

		$write_mods();

		if ( isset( $options['site_logo'] ) ) {
			if ( $options['site_logo']['exists'] ) {
				update_option( 'site_logo', $options['site_logo']['value'] );
			} else {
				delete_option( 'site_logo' );
			}
		}

		$write_mods();

		foreach ( $options as $key => $entry ) {
			if ( $key === $mods_key || 'site_logo' === $key ) {
				continue;
			}
			if ( $entry['exists'] ) {
				update_option( $key, $entry['value'] );
			} elseif ( 0 === strpos( $key, 'widget_' ) ) {
				$current = get_option( $key );
				if ( is_array( $current ) ) {
					unset( $current['_multiwidget'] );
				}
				if ( ! empty( $current ) ) {
					delete_option( $key );
				}
			} else {
				delete_option( $key );
			}
		}

		delete_option( self::BACKUP );
	}

	/**
	 * Returns the hook names currently in the cron array.
	 */
	private function cron_hooks(): array {
		$hooks = [];
		foreach ( (array) _get_cron_array() as $events ) {
			foreach ( array_keys( (array) $events ) as $hook ) {
				$hooks[ $hook ] = true;
			}
		}
		return array_keys( $hooks );
	}

	/**
	 * Unschedules cron events the import caused.
	 */
	private function clean_cron( array $demo_ids ): void {
		$backup = get_option( self::BACKUP );
		$before = is_array( $backup ) && isset( $backup['cron_hooks'] ) ? $backup['cron_hooks'] : [];
		$ids    = array_flip( $demo_ids );

		foreach ( (array) _get_cron_array() as $timestamp => $events ) {
			foreach ( (array) $events as $hook => $instances ) {
				foreach ( (array) $instances as $event ) {
					$event_args = isset( $event['args'] ) ? (array) $event['args'] : [];
					$names_demo = false;
					foreach ( $event_args as $value ) {
						if ( is_numeric( $value ) && isset( $ids[ (int) $value ] ) ) {
							$names_demo = true;
						}
					}
					$theme_new = 0 === strpos( $hook, 'retropen' ) && ! in_array( $hook, $before, true );
					if ( $names_demo || $theme_new ) {
						wp_unschedule_event( (int) $timestamp, $hook, $event_args );
					}
				}
			}
		}
	}

	/**
	 * Deletes all demo content and restores the settings.
	 */
	private function purge(): void {
		$post_ids = $this->flagged_posts();
		$total    = count( $post_ids );

		foreach ( $post_ids as $id ) {
			if ( 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( $id, true );
			} else {
				wp_delete_post( $id, true );
			}
		}

		foreach ( $this->flagged_comments() as $comment_id ) {
			wp_delete_comment( $comment_id, true );
		}

		foreach ( $this->flagged_terms( [ 'nav_menu' ] ) as $menu_id ) {
			wp_delete_nav_menu( $menu_id );
		}

		foreach ( $this->flagged_terms( [ 'category', 'post_tag' ] ) as $term_id ) {
			$term = get_term( $term_id );
			if ( $term && ! is_wp_error( $term ) ) {
				wp_delete_term( $term_id, $term->taxonomy );
			}
		}

		foreach ( $this->flagged_users() as $user_id ) {
			wp_delete_user( $user_id );
		}

		$state = get_option( self::STATE );
		if ( is_array( $state ) && ! empty( $state['widgets'] ) ) {
			foreach ( $state['widgets'] as $widget_id ) {
				if ( ! preg_match( '/^(.+)-(\d+)$/', $widget_id, $m ) ) {
					continue;
				}
				$instances = get_option( 'widget_' . $m[1] );
				if ( is_array( $instances ) && isset( $instances[ (int) $m[2] ] ) ) {
					unset( $instances[ (int) $m[2] ] );
					update_option( 'widget_' . $m[1], $instances );
				}
			}
		}

		$this->clean_cron( $post_ids );
		$this->restore_settings();
		delete_option( self::STATE );

		$this->clear_caches( $post_ids );

		WP_CLI::log( sprintf( 'Purged %d demo posts, pages, attachments, and menu items.', $total ) );
	}

	/**
	 * Permanently deletes core's untouched default content.
	 */
	private function remove_default_content(): void {
		$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
		if ( $hello && $hello->post_modified_gmt === $hello->post_date_gmt && false !== strpos( $hello->post_content, 'This is your first post' ) ) {
			wp_delete_post( $hello->ID, true );
		}

		$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
		if ( $sample && $sample->post_modified_gmt === $sample->post_date_gmt && false !== strpos( $sample->post_content, 'This is an example page' ) ) {
			wp_delete_post( $sample->ID, true );
		}

		$comment = get_comment( 1 );
		if ( $comment && 'https://wordpress.org/' === $comment->comment_author_url && false !== strpos( $comment->comment_content, 'To get started with moderating' ) ) {
			wp_delete_comment( 1, true );
		}
	}

	/**
	 * Creates the demo authors.
	 */
	private function import_users(): void {
		foreach ( $this->authors_data() as $index => $author ) {
			$this->rng( 'user', $index );
			$id = wp_insert_user(
				[
					'user_login'   => $author['login'],
					'user_email'   => $author['login'] . '@example.com',
					'user_pass'    => wp_generate_password( 24 ),
					'display_name' => $author['name'],
					'nickname'     => $author['name'],
					'first_name'   => strtok( $author['name'], ' ' ),
					'last_name'    => trim( strstr( $author['name'], ' ' ) ),
					'description'  => $author['bio'],
					'role'         => 'author',
					'user_url'     => '',
				]
			);
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( 'Could not create user ' . $author['login'] . ': ' . $id->get_error_message() );
				continue;
			}
			update_user_meta( $id, self::FLAG, '1' );
			if ( '' !== $author['job'] ) {
				update_user_meta( $id, 'retropen_job_title', sanitize_text_field( $author['job'] ) );
			}
			$this->authors[ $author['login'] ] = (int) $id;
		}
	}

	/**
	 * Creates categories and tags.
	 */
	private function import_terms(): void {
		$index = 0;
		foreach ( $this->categories_data() as $slug => $cat ) {
			$this->rng( 'term', $index++ );
			$term = wp_insert_term(
				$cat[0],
				'category',
				[
					'slug'        => $slug,
					'description' => $cat[1],
				]
			);
			if ( is_wp_error( $term ) ) {
				WP_CLI::warning( 'Could not create category ' . $slug . ': ' . $term->get_error_message() );
				continue;
			}
			add_term_meta( $term['term_id'], self::FLAG, '1', true );
			$this->categories[ $slug ] = (int) $term['term_id'];
		}

		foreach ( $this->tags_data() as $slug => $tag ) {
			$this->rng( 'term', $index++ );
			$term = wp_insert_term(
				$tag[0],
				'post_tag',
				[
					'slug'        => $slug,
					'description' => $tag[1],
				]
			);
			if ( is_wp_error( $term ) ) {
				WP_CLI::warning( 'Could not create tag ' . $slug . ': ' . $term->get_error_message() );
				continue;
			}
			add_term_meta( $term['term_id'], self::FLAG, '1', true );
			$this->tags[ $slug ] = (int) $term['term_id'];
		}
	}

	/**
	 * Creates the About, Contact, and Privacy pages.
	 */
	private function import_pages(): void {
		$order = 0;
		foreach ( $this->pages_data() as $slug => $page ) {
			[ $date, $gmt ] = $this->dates( $this->anchor - ( 130 + $order ) * DAY_IN_SECONDS );

			$id = wp_insert_post(
				[
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => $page['title'],
					'post_name'      => $slug,
					'post_content'   => $page['content'],
					'post_excerpt'   => $page['excerpt'],
					'post_author'    => $this->admin_id,
					'post_date'      => $date,
					'post_date_gmt'  => $gmt,
					'menu_order'     => $order++,
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
					'meta_input'     => [ self::FLAG => '1' ],
				],
				true
			);
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( 'Could not create page ' . $slug . ': ' . $id->get_error_message() );
				continue;
			}
			$this->pages[ $slug ] = (int) $id;
		}
	}

	/**
	 * Returns the spec for every post to import.
	 */
	private function post_specs(): array {
		return array_slice( $this->posts_data(), 0, $this->count, true );
	}

	/**
	 * Returns the spec index of posts that stay without a featured image.
	 */
	private function no_image_indexes(): array {
		return [ 3, 14, 24, 33, 44 ];
	}

	/**
	 * Returns the spec index of sticky posts.
	 */
	private function sticky_indexes(): array {
		return [ 0, 11 ];
	}

	/**
	 * Builds the classic-editor body for a post spec.
	 */
	private function build_body( int $index, array $spec ): string {
		$quotes = $this->quotes_data();
		$quote  = $quotes[ ( $spec['q'] ?? $index ) % count( $quotes ) ];
		$block  = sprintf( "<blockquote><p>%s</p>\n<p><cite>%s</cite></p></blockquote>", $quote[0], $quote[1] );
		$p      = $spec['p'];

		switch ( $spec['kind'] ) {
			case 'gallery':
				$caption = isset( $spec['cap'] ) ? ' caption="' . esc_attr( $spec['cap'] ) . '"' : '';
				return "<p>{$p[0]}</p>\n\n[gallery ids=\"{{retropen_gallery}}\"{$caption}]\n\n<p>{$p[1]}</p>";

			case 'video':
				return "<p>{$p[0]}</p>\n\n{$spec['video']}\n\n<p>{$p[1]}</p>";

			case 'code':
				return sprintf(
					"<p>%s</p>\n\n[retropen_code lang=\"%s\" caption=\"%s\"%s]\n%s\n[/retropen_code]\n\n<p>%s</p>",
					$p[0],
					$spec['lang'],
					esc_attr( $spec['cap'] ),
					isset( $spec['label'] ) ? ' label="' . esc_attr( $spec['label'] ) . '"' : '',
					esc_html( $spec['code'] ),
					$p[1]
				);

			case 'letter':
				return "{$block}\n\n<p>{$p[0]}</p>\n\n<p>{$p[1]}</p>";
		}

		$items = '';
		foreach ( $spec['l'] as $item ) {
			$items .= "<li>{$item}</li>\n";
		}
		return "<p>{$p[0]}</p>\n\n<h2>{$spec['h']}</h2>\n\n<p>{$p[1]}</p>\n\n<ul>\n{$items}</ul>\n\n{$block}";
	}

	/**
	 * Creates the demo posts.
	 */
	private function import_posts(): void {
		$specs    = $this->post_specs();
		$logins   = array_keys( $this->authors );
		$tag_keys = array_keys( $this->tags );
		$progress = WP_CLI\Utils\make_progress_bar( 'Creating posts', count( $specs ) );

		foreach ( $specs as $index => $spec ) {
			$this->rng( 'post', $index );

			if ( $this->rand( 1, 100 ) <= 34 ) {
				$age = $this->rand( HOUR_IN_SECONDS, 7 * DAY_IN_SECONDS );
			} else {
				$age = $this->rand( 7 * DAY_IN_SECONDS, 120 * DAY_IN_SECONDS );
			}
			[ $date, $gmt ] = $this->dates( $this->anchor - $age );

			$author   = $logins ? $this->authors[ $logins[ $this->rand( 0, count( $logins ) - 1 ) ] ] : $this->admin_id;
			$post_tag = [];
			foreach ( $this->pick( $tag_keys, $this->rand( 2, 5 ) ) as $slug ) {
				$post_tag[] = $this->tags[ $slug ];
			}

			$id = wp_insert_post(
				[
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'post_title'     => $spec['t'],
					'post_name'      => sanitize_title( $spec['t'] ),
					'post_excerpt'   => $spec['x'],
					'post_content'   => $this->build_body( $index, $spec ),
					'post_author'    => $author,
					'post_date'      => $date,
					'post_date_gmt'  => $gmt,
					'post_category'  => isset( $this->categories[ $spec['c'] ] ) ? [ $this->categories[ $spec['c'] ] ] : [],
					'tax_input'      => [ 'post_tag' => $post_tag ],
					'comment_status' => 'open',
					'ping_status'    => 'closed',
					'meta_input'     => [ self::FLAG => 'post:' . $index ],
				],
				true
			);

			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( 'Could not create post "' . $spec['t'] . '": ' . $id->get_error_message() );
				$progress->tick();
				continue;
			}

			$this->posts[ $index ] = (int) $id;
			$progress->tick();
		}
		$progress->finish();

		$sticky = [];
		foreach ( $this->sticky_indexes() as $index ) {
			if ( isset( $this->posts[ $index ] ) ) {
				$sticky[] = $this->posts[ $index ];
			}
		}
		foreach ( $sticky as $id ) {
			stick_post( $id );
		}
	}

	/**
	 * Returns the cache folder for downloads.
	 */
	private function cache_dir(): string {
		$dir = trailingslashit( sys_get_temp_dir() ) . 'retropen-demo-cache';
		wp_mkdir_p( $dir );
		return $dir;
	}

	/**
	 * Downloads one picsum image into the cache and returns the path.
	 */
	private function download( string $seed, int $w, int $h ): string {
		$file = $this->cache_dir() . "/{$seed}_{$w}x{$h}.jpg";
		if ( file_exists( $file ) && filesize( $file ) > 0 ) {
			return $file;
		}

		$url = "https://picsum.photos/seed/{$seed}/{$w}/{$h}.jpg";
		for ( $try = 1; $try <= 3; $try++ ) {
			$tmp = download_url( $url, 60 );
			if ( ! is_wp_error( $tmp ) ) {
				if ( copy( $tmp, $file ) ) {
					wp_delete_file( $tmp );
					return $file;
				}
				wp_delete_file( $tmp );
			}
		}

		++$this->failed;
		WP_CLI::warning( "Download failed after 3 tries: {$url}" );
		return '';
	}

	/**
	 * Returns a cached image for the seed, re-seeding photos already used.
	 */
	private function unique_image( string $seed, int $w, int $h ): array {
		$key = "{$seed}_{$w}x{$h}";
		if ( isset( $this->resolved[ $key ] ) ) {
			return $this->resolved[ $key ];
		}

		for ( $try = 0; $try < 6; $try++ ) {
			$candidate = $try ? "{$seed}-r{$try}" : $seed;
			$path      = $this->download( $candidate, $w, $h );
			if ( '' === $path ) {
				return [ '', '' ];
			}
			$hash = md5_file( $path );
			if ( ! isset( $this->hashes[ $hash ] ) ) {
				$this->hashes[ $hash ]  = true;
				$this->resolved[ $key ] = [ $path, $candidate ];
				return $this->resolved[ $key ];
			}
		}

		WP_CLI::warning( "Could not find a unique photo for {$seed}; using a repeat." );
		$this->resolved[ $key ] = [ $path, $candidate ];
		return $this->resolved[ $key ];
	}

	/**
	 * Copies a local file into the media library and flags it.
	 */
	private function sideload_file( string $path, string $name, int $parent_id, array $data, string $alt ): int {
		if ( '' === $path || ! file_exists( $path ) ) {
			return 0;
		}

		$tmp = wp_tempnam( $name );
		if ( ! $tmp || ! copy( $path, $tmp ) ) {
			return 0;
		}

		$id = media_handle_sideload(
			[
				'name'     => $name,
				'tmp_name' => $tmp,
			],
			$parent_id,
			null,
			$data
		);

		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			WP_CLI::warning( "Could not sideload {$name}: " . $id->get_error_message() );
			return 0;
		}

		update_post_meta( $id, self::FLAG, '1' );
		update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
		++$this->images;
		return (int) $id;
	}

	/**
	 * Sideloads a picsum image for a slot.
	 */
	private function sideload_image( string $seed, int $w, int $h, int $parent_id, string $title, string $caption, string $alt, int $order = 0 ): int {
		[ $path, $used ] = $this->unique_image( $seed, $w, $h );
		return $this->sideload_file(
			$path,
			$used . '.jpg',
			$parent_id,
			[
				'post_title'   => $title,
				'post_excerpt' => $caption,
				'menu_order'   => $order,
			],
			$alt
		);
	}

	/**
	 * Sideloads featured images and galleries, then fills gallery IDs into the post bodies.
	 */
	private function import_media(): void {
		$specs    = $this->post_specs();
		$captions = $this->captions_data();
		$pool     = [];

		foreach ( $specs as $spec ) {
			if ( 'gallery' === $spec['kind'] ) {
				for ( $n = 1; $n <= 12; $n++ ) {
					$pool[] = "retropen-{$this->seed}-gallery-{$n}";
				}
				break;
			}
		}
		foreach ( $pool as $seed ) {
			$this->unique_image( $seed, 800, 600 );
		}

		if ( isset( $this->pages['about'] ) ) {
			$about = $this->sideload_image(
				"retropen-{$this->seed}-about",
				1600,
				700,
				$this->pages['about'],
				'The Ledger reading room',
				'The reading room where the Ledger is written, most afternoons.',
				'Writing desk in the Inkwell Ledger reading room'
			);
			if ( $about ) {
				set_post_thumbnail( $this->pages['about'], $about );
			}
		}

		$progress = WP_CLI\Utils\make_progress_bar( 'Sideloading images', count( $this->posts ) );
		foreach ( $this->posts as $index => $post_id ) {
			$spec = $specs[ $index ];
			$this->rng( 'media', $index );

			if ( ! in_array( $index, $this->no_image_indexes(), true ) ) {
				$thumb = $this->sideload_image(
					"retropen-{$this->seed}-feature-{$index}",
					1320,
					960,
					$post_id,
					$spec['t'],
					$captions[ $index % count( $captions ) ],
					'Photograph for “' . $spec['t'] . '”'
				);
				if ( $thumb ) {
					set_post_thumbnail( $post_id, $thumb );
				}
			}

			if ( 'gallery' === $spec['kind'] ) {
				$size = [ 4, 8 ][ $this->rand( 0, 1 ) ];
				$ids  = [];
				foreach ( $this->pick( $pool, $size ) as $order => $seed ) {
					$id = $this->sideload_image(
						$seed,
						800,
						600,
						$post_id,
						sprintf( '%s — plate %d', $spec['t'], $order + 1 ),
						'',
						sprintf( 'Plate %d from “%s”', $order + 1, $spec['t'] ),
						$order + 1
					);
					if ( $id ) {
						$ids[] = $id;
					}
				}

				$content = get_post_field( 'post_content', $post_id );
				if ( $ids ) {
					$content = str_replace( '{{retropen_gallery}}', implode( ',', $ids ), $content );
				} else {
					$content = preg_replace( '/\[gallery ids="\{\{retropen_gallery\}\}"[^\]]*\]/', '', $content );
				}
				wp_update_post(
					[
						'ID'           => $post_id,
						'post_content' => $content,
					]
				);
			}
			$progress->tick();
		}
		$progress->finish();
	}

	/**
	 * Writes the view counter the theme reads.
	 */
	private function import_meta(): void {
		foreach ( $this->posts as $index => $post_id ) {
			$this->rng( 'views', $index );
			$roll = $this->rand( 1, 100 );
			if ( $roll <= 8 ) {
				$views = $this->rand( 0, 30 );
			} elseif ( $roll <= 65 ) {
				$views = $this->rand( 80, 1400 );
			} elseif ( $roll <= 92 ) {
				$views = $this->rand( 1400, 9000 );
			} else {
				$views = $this->rand( 9000, 48000 );
			}
			update_post_meta( $post_id, '_retropen_views', $views );
		}
	}

	/**
	 * Creates threaded comments on the demo posts.
	 */
	private function import_comments(): void {
		if ( ! $this->with_comments ) {
			return;
		}

		$people  = $this->commenters_data();
		$pool    = $this->comments_data();
		$replies = $this->replies_data();
		$staff   = $this->staff_replies_data();

		foreach ( $this->posts as $index => $post_id ) {
			$this->rng( 'comments', $index );
			$total   = $this->rand( 0, 12 );
			$post_ts = (int) get_post_time( 'U', true, $post_id );
			$made    = [];

			for ( $k = 0; $k < $total; $k++ ) {
				$parent      = 0;
				$parent_ts   = $post_ts;
				$parent_name = '';
				$depth       = 1;
				if ( $made && 1 === $this->rand( 1, 3 ) ) {
					$pick = $made[ $this->rand( 0, count( $made ) - 1 ) ];
					if ( $pick['depth'] < 4 ) {
						$parent      = $pick['id'];
						$parent_ts   = $pick['ts'];
						$parent_name = $pick['name'];
						$depth       = $pick['depth'] + 1;
					}
				}

				$span = max( 60, $this->anchor - $parent_ts - 60 );
				$ts   = $parent_ts + $this->rand( min( 600, $span ), min( $span, 21 * DAY_IN_SECONDS ) );
				$ts   = min( $ts, $this->anchor );

				$is_staff = $parent && 1 === $this->rand( 1, 3 );
				if ( $is_staff ) {
					$name    = 'The Ink Desk';
					$email   = 'desk@example.com';
					$user_id = $this->admin_id;
					$text    = $staff[ $this->rand( 0, count( $staff ) - 1 ) ];
				} else {
					$person = $people[ $this->rand( 0, count( $people ) - 1 ) ];
					if ( $parent && $person === $parent_name ) {
						$person = $people[ ( array_search( $person, $people, true ) + 1 ) % count( $people ) ];
					}
					$name    = $person;
					$email   = sanitize_title( $person ) . '@example.com';
					$user_id = 0;
					$text    = $parent ? $replies[ $this->rand( 0, count( $replies ) - 1 ) ] : $pool[ $this->rand( 0, count( $pool ) - 1 ) ];
				}

				[ $date, $gmt ] = $this->dates( $ts );
				$comment_id     = wp_insert_comment(
					[
						'comment_post_ID'      => $post_id,
						'comment_author'       => $name,
						'comment_author_email' => $email,
						'comment_author_url'   => '',
						'comment_content'      => $text,
						'comment_parent'       => $parent,
						'comment_date'         => $date,
						'comment_date_gmt'     => $gmt,
						'comment_approved'     => 1,
						'comment_type'         => 'comment',
						'user_id'              => $user_id,
						'comment_meta'         => [ self::FLAG => '1' ],
					]
				);

				if ( $comment_id ) {
					$made[] = [
						'id'    => (int) $comment_id,
						'ts'    => $ts,
						'name'  => $name,
						'depth' => $depth,
					];
				}
			}
		}
	}

	/**
	 * Creates the primary and footer menus for empty locations.
	 */
	private function import_menus(): void {
		$locations = get_theme_mod( 'nav_menu_locations' );
		$locations = is_array( $locations ) ? $locations : [];

		foreach ( $this->menus_data() as $location => $menu ) {
			if ( ! empty( $locations[ $location ] ) && is_nav_menu( $locations[ $location ] ) ) {
				continue;
			}

			$menu_id = wp_create_nav_menu( $menu['name'] );
			if ( is_wp_error( $menu_id ) ) {
				WP_CLI::warning( 'Could not create menu ' . $menu['name'] . ': ' . $menu_id->get_error_message() );
				continue;
			}
			add_term_meta( $menu_id, self::FLAG, '1', true );

			$position = 1;
			foreach ( $menu['items'] as $item ) {
				$data = [
					'menu-item-status'   => 'publish',
					'menu-item-position' => $position++,
				];
				if ( 'home' === $item[0] ) {
					$data['menu-item-type']  = 'custom';
					$data['menu-item-title'] = $item[1];
					$data['menu-item-url']   = home_url( '/' );
				} elseif ( 'page' === $item[0] && isset( $this->pages[ $item[1] ] ) ) {
					$data['menu-item-type']      = 'post_type';
					$data['menu-item-object']    = 'page';
					$data['menu-item-object-id'] = $this->pages[ $item[1] ];
				} elseif ( 'category' === $item[0] && isset( $this->categories[ $item[1] ] ) ) {
					$data['menu-item-type']      = 'taxonomy';
					$data['menu-item-object']    = 'category';
					$data['menu-item-object-id'] = $this->categories[ $item[1] ];
				} else {
					continue;
				}

				$item_id = wp_update_nav_menu_item( $menu_id, 0, $data );
				if ( ! is_wp_error( $item_id ) ) {
					update_post_meta( $item_id, self::FLAG, '1' );
				}
			}

			$locations[ $location ] = (int) $menu_id;
		}

		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * Fills the sidebar with the theme's widgets when it is empty.
	 */
	private function import_widgets(): void {
		$sidebars = get_option( 'sidebars_widgets', [] );
		$sidebars = is_array( $sidebars ) ? $sidebars : [];
		$current  = isset( $sidebars[ self::SIDEBAR ] ) ? (array) $sidebars[ self::SIDEBAR ] : [];
		$created  = [];

		$defaults = [ 'block-2', 'block-3', 'block-4', 'block-5', 'block-6' ];
		if ( $current && ! array_diff( $current, $defaults ) ) {
			$sidebars['wp_inactive_widgets'] = array_merge( isset( $sidebars['wp_inactive_widgets'] ) ? (array) $sidebars['wp_inactive_widgets'] : [], $current );
			$current                         = [];
		}

		if ( ! $current ) {
			global $wp_widget_factory;
			foreach ( $this->widgets_data() as $id_base => $values ) {
				$widget = $wp_widget_factory->get_widget_object( $id_base );
				if ( ! $widget ) {
					WP_CLI::warning( "Widget {$id_base} is not registered; skipped." );
					continue;
				}
				$instances = get_option( 'widget_' . $id_base, [] );
				$instances = is_array( $instances ) ? $instances : [];
				$numbers   = array_filter( array_keys( $instances ), 'is_int' );
				$number    = max( array_merge( [ 1 ], $numbers ) ) + 1;

				$instances[ $number ]      = $widget->update( $values, [] );
				$instances['_multiwidget'] = 1;
				update_option( 'widget_' . $id_base, $instances );

				$current[] = "{$id_base}-{$number}";
				$created[] = "{$id_base}-{$number}";
			}
			$sidebars[ self::SIDEBAR ] = $current;
			update_option( 'sidebars_widgets', $sidebars );
		}

		$state = [
			'seed'    => $this->seed,
			'count'   => $this->count,
			'anchor'  => $this->anchor,
			'widgets' => $created,
		];
		update_option( self::STATE, $state, false );
	}

	/**
	 * Draws a PNG with centered text and returns the temp path.
	 */
	private function draw_png( int $w, int $h, string $text, array $bg, array $fg ): string {
		$im    = imagecreatetruecolor( $w, $h );
		$back  = imagecolorallocate( $im, $bg[0], $bg[1], $bg[2] );
		$front = imagecolorallocate( $im, $fg[0], $fg[1], $fg[2] );
		imagefilledrectangle( $im, 0, 0, $w, $h, $back );

		$font = '';
		foreach ( $this->font_candidates() as $candidate ) {
			if ( file_exists( $candidate ) ) {
				$font = $candidate;
				break;
			}
		}

		if ( $font && function_exists( 'imagettftext' ) ) {
			$size = $h * 0.6;
			do {
				$box    = imagettfbbox( $size, 0, $font, $text );
				$text_w = $box[2] - $box[0];
				$text_h = $box[1] - $box[7];
				$size  -= 2;
			} while ( ( $text_w > $w * 0.88 || $text_h > $h * 0.7 ) && $size > 6 );
			$x = (int) ( ( $w - $text_w ) / 2 - $box[0] );
			$y = (int) ( ( $h - $text_h ) / 2 - $box[7] );
			imagettftext( $im, $size + 2, 0, $x, $y, $front, $font, $text );
		} else {
			$small = imagecreatetruecolor( imagefontwidth( 5 ) * strlen( $text ) + 4, imagefontheight( 5 ) + 4 );
			imagefilledrectangle( $small, 0, 0, imagesx( $small ), imagesy( $small ), imagecolorallocate( $small, $bg[0], $bg[1], $bg[2] ) );
			imagestring( $small, 5, 2, 2, $text, imagecolorallocate( $small, $fg[0], $fg[1], $fg[2] ) );
			$scale = min( ( $w * 0.88 ) / imagesx( $small ), ( $h * 0.7 ) / imagesy( $small ) );
			$dst_w = (int) ( imagesx( $small ) * $scale );
			$dst_h = (int) ( imagesy( $small ) * $scale );
			imagecopyresampled( $im, $small, (int) ( ( $w - $dst_w ) / 2 ), (int) ( ( $h - $dst_h ) / 2 ), 0, 0, $dst_w, $dst_h, imagesx( $small ), imagesy( $small ) );
		}

		$tmp = wp_tempnam( 'retropen-brand.png' );
		imagepng( $im, $tmp );
		return $tmp;
	}

	/**
	 * Bold TrueType fonts to try for the logo.
	 */
	private function font_candidates(): array {
		return [
			'/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf',
			'/usr/share/fonts/dejavu/DejaVuSerif-Bold.ttf',
			'/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/truetype/liberation/LiberationSerif-Bold.ttf',
			'/usr/share/fonts/liberation/LiberationSerif-Bold.ttf',
			'/Library/Fonts/Arial Bold.ttf',
			'/System/Library/Fonts/Supplemental/Arial Bold.ttf',
			'C:/Windows/Fonts/arialbd.ttf',
		];
	}

	/**
	 * Creates the logo and site icon attachments.
	 */
	private function brand_images(): array {
		$brand = $this->brand_data();

		$logo_png = $this->draw_png( 600, 160, $brand['name'], [ 44, 44, 44 ], [ 245, 230, 66 ] );
		$logo     = $this->sideload_file(
			$logo_png,
			'inkwell-ledger-logo.png',
			0,
			[
				'post_title'   => $brand['name'] . ' logo',
				'post_excerpt' => '',
			],
			$brand['name']
		);
		wp_delete_file( $logo_png );

		$icon_png = $this->draw_png( 512, 512, mb_substr( $brand['name'], 4, 1 ), [ 204, 51, 34 ], [ 253, 250, 244 ] );
		$icon     = $this->sideload_file(
			$icon_png,
			'inkwell-ledger-icon.png',
			0,
			[
				'post_title'   => $brand['name'] . ' site icon',
				'post_excerpt' => '',
			],
			$brand['name'] . ' icon'
		);
		wp_delete_file( $icon_png );

		return [ $logo, $icon ];
	}

	/**
	 * Writes the site identity and every theme setting through the Customizer.
	 */
	private function import_customizer(): void {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';

		[ $logo, $icon ] = $this->brand_images();

		$GLOBALS['wp_customize'] = new WP_Customize_Manager(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Core reads the manager from this global.
		$manager                 = $GLOBALS['wp_customize'];
		do_action( 'customize_register', $manager );

		$values = $this->customizer_values();
		if ( $logo ) {
			$values['custom_logo'] = $logo;
		}
		if ( $icon ) {
			$values['site_icon'] = $icon;
		}

		foreach ( $values as $id => $value ) {
			$setting = $manager->get_setting( $id );
			if ( ! $setting ) {
				if ( 0 === strpos( $id, 'retropen_' ) ) {
					set_theme_mod( $id, $value );
					WP_CLI::log( "Setting {$id} is not registered; stored with set_theme_mod()." );
				} else {
					WP_CLI::warning( "Setting {$id} is not registered; skipped." );
				}
				continue;
			}
			$manager->set_post_value( $id, $value );
			$setting->save();
		}

		do_action( 'customize_save_after', $manager );

		update_option( 'show_on_front', 'posts' );
	}

	/**
	 * Clears the theme's caches for the demo posts.
	 */
	private function clear_caches( array $ids = [] ): void {
		$ids = $ids ? $ids : array_values( $this->posts );
		foreach ( $ids as $id ) {
			wp_cache_delete( 'retropen_reading_time_' . $id, 'retropen_reading_time' );
			wp_cache_delete( 'retropen_views_' . $id, 'retropen_views' );
			delete_transient( 'retropen_views_throttle_' . $id );
		}
		if ( function_exists( 'retropen_flush_adjacent_cache' ) ) {
			retropen_flush_adjacent_cache();
		}
	}

	/**
	 * Records one verification problem.
	 */
	private function problem( string $message ): void {
		$this->problems[] = $message;
	}

	/**
	 * Checks every demo item against the data model.
	 */
	private function verify(): void {
		$state = get_option( self::STATE );
		if ( ! is_array( $state ) ) {
			WP_CLI::error( 'No demo content found.' );
		}
		$this->seed  = (int) $state['seed'];
		$this->count = (int) $state['count'];
		$specs       = $this->post_specs();
		$now         = time();

		foreach ( array_keys( $this->pages_data() ) as $slug ) {
			$page = get_page_by_path( $slug, OBJECT, 'page' );
			if ( $page ) {
				$this->pages[ $slug ] = (int) $page->ID;
			}
		}

		$found = [];
		foreach ( $this->flagged_posts( 'post' ) as $post_id ) {
			$flag = (string) get_post_meta( $post_id, self::FLAG, true );
			if ( preg_match( '/^post:(\d+)$/', $flag, $m ) ) {
				$found[ (int) $m[1] ] = $post_id;
			}
		}

		foreach ( $specs as $index => $spec ) {
			if ( ! isset( $found[ $index ] ) ) {
				$this->problem( "Post #{$index} \"{$spec['t']}\" is missing." );
				continue;
			}
			$this->verify_post( $index, $spec, $found[ $index ], $now );
		}
		if ( count( $found ) !== count( $specs ) ) {
			$this->problem( sprintf( 'Expected %d demo posts, found %d.', count( $specs ), count( $found ) ) );
		}

		$sticky = array_map( 'intval', (array) get_option( 'sticky_posts', [] ) );
		foreach ( $this->sticky_indexes() as $index ) {
			if ( isset( $found[ $index ] ) && ! in_array( $found[ $index ], $sticky, true ) ) {
				$this->problem( "Post #{$index} should be sticky." );
			}
		}

		$this->verify_users();
		$this->verify_terms();
		$this->verify_pages();
		$this->verify_site( $state );

		if ( $this->problems ) {
			foreach ( $this->problems as $message ) {
				WP_CLI::warning( $message );
			}
			WP_CLI::error( sprintf( '%d problems found.', count( $this->problems ) ) );
		}
		WP_CLI::success( sprintf( 'Verified %d demo posts; no problems found.', count( $found ) ) );
	}

	/**
	 * Checks one demo post.
	 */
	private function verify_post( int $index, array $spec, int $post_id, int $now ): void {
		$post  = get_post( $post_id );
		$label = "Post #{$index} ({$post->post_name})";

		if ( 'publish' !== $post->post_status ) {
			$this->problem( "{$label}: status is {$post->post_status}." );
		}
		if ( '' === trim( $post->post_excerpt ) ) {
			$this->problem( "{$label}: excerpt is empty." );
		}
		if ( '0000-00-00 00:00:00' === $post->post_date_gmt || strtotime( $post->post_date_gmt . ' UTC' ) > $now ) {
			$this->problem( "{$label}: GMT date is missing or in the future." );
		}

		$cats = wp_get_post_categories( $post_id, [ 'fields' => 'slugs' ] );
		if ( [ $spec['c'] ] !== $cats ) {
			$this->problem( "{$label}: category should be {$spec['c']}." );
		}
		$tag_count = count( wp_get_post_tags( $post_id, [ 'fields' => 'ids' ] ) );
		if ( $tag_count < 2 || $tag_count > 5 ) {
			$this->problem( "{$label}: has {$tag_count} tags, expected 2-5." );
		}
		if ( ! user_can( (int) $post->post_author, 'edit_posts' ) || ! get_user_meta( (int) $post->post_author, self::FLAG, true ) ) {
			$this->problem( "{$label}: author is not a demo author." );
		}

		$views = get_post_meta( $post_id, '_retropen_views', true );
		if ( '' === $views || ! ctype_digit( (string) $views ) ) {
			$this->problem( "{$label}: _retropen_views should be a non-negative integer." );
		}

		$thumb = (int) get_post_thumbnail_id( $post_id );
		if ( in_array( $index, $this->no_image_indexes(), true ) ) {
			if ( $thumb ) {
				$this->problem( "{$label}: should have no featured image." );
			}
		} else {
			$this->verify_image( $label . ' featured image', $thumb, $post_id );
		}

		$content = $post->post_content;
		switch ( $spec['kind'] ) {
			case 'gallery':
				if ( ! preg_match( '/\[gallery ids="([\d,]+)"/', $content, $m ) ) {
					$this->problem( "{$label}: gallery shortcode with ids is missing." );
					break;
				}
				$ids = array_map( 'intval', explode( ',', $m[1] ) );
				if ( ! in_array( count( $ids ), [ 4, 8 ], true ) ) {
					$this->problem( "{$label}: gallery has " . count( $ids ) . ' images, expected 4 or 8.' );
				}
				foreach ( $ids as $order => $id ) {
					$this->verify_image( "{$label} gallery image {$id}", $id, $post_id );
					if ( (int) get_post_field( 'menu_order', $id ) !== $order + 1 ) {
						$this->problem( "{$label}: gallery image {$id} has the wrong menu_order." );
					}
				}
				break;
			case 'video':
				if ( false === strpos( $content, "\n{$spec['video']}\n" ) ) {
					$this->problem( "{$label}: video URL is not on its own line." );
				}
				break;
			case 'code':
				if ( ! preg_match( '/\[retropen_code lang="[a-z]+" caption="[^"]+"[^\]]*\].+\[\/retropen_code\]/s', $content ) ) {
					$this->problem( "{$label}: retropen_code shortcode is missing or malformed." );
				}
				break;
			case 'letter':
				if ( false === strpos( $content, '<blockquote>' ) || false === strpos( $content, '<cite>' ) ) {
					$this->problem( "{$label}: quoted letter is missing its blockquote or citation." );
				}
				break;
			default:
				foreach ( [ '<h2>', '<ul>', '<blockquote>' ] as $tag ) {
					if ( false === strpos( $content, $tag ) ) {
						$this->problem( "{$label}: body is missing {$tag}." );
					}
				}
		}

		$post_ts = strtotime( $post->post_date_gmt . ' UTC' );
		foreach ( get_comments( [ 'post_id' => $post_id ] ) as $comment ) {
			$ts = strtotime( $comment->comment_date_gmt . ' UTC' );
			if ( $ts <= $post_ts || $ts > $now ) {
				$this->problem( "{$label}: comment {$comment->comment_ID} is dated outside the post's lifetime." );
			}
			if ( ! get_comment_meta( (int) $comment->comment_ID, self::FLAG, true ) ) {
				$this->problem( "{$label}: comment {$comment->comment_ID} is not flagged." );
			}
		}
	}

	/**
	 * Checks one image attachment.
	 */
	private function verify_image( string $label, int $id, int $parent_id ): void {
		if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
			$this->problem( "{$label}: attachment is missing." );
			return;
		}
		if ( 0 !== strpos( (string) get_post_mime_type( $id ), 'image/' ) ) {
			$this->problem( "{$label}: attachment is not an image." );
		}
		if ( (int) get_post_field( 'post_parent', $id ) !== $parent_id ) {
			$this->problem( "{$label}: attachment parent should be {$parent_id}." );
		}
		if ( '' === (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
			$this->problem( "{$label}: alt text is empty." );
		}
		$file = get_attached_file( $id );
		if ( ! $file || ! file_exists( $file ) ) {
			$this->problem( "{$label}: file is missing on disk." );
		}
		if ( ! get_post_meta( $id, self::FLAG, true ) ) {
			$this->problem( "{$label}: attachment is not flagged." );
		}
	}

	/**
	 * Checks the demo authors.
	 */
	private function verify_users(): void {
		foreach ( $this->authors_data() as $author ) {
			$user = get_user_by( 'login', $author['login'] );
			if ( ! $user ) {
				$this->problem( "User {$author['login']} is missing." );
				continue;
			}
			if ( ! in_array( 'author', (array) $user->roles, true ) ) {
				$this->problem( "User {$author['login']} should have the author role." );
			}
			if ( '' === trim( (string) $user->description ) ) {
				$this->problem( "User {$author['login']} has no bio." );
			}
			$job = (string) get_user_meta( $user->ID, 'retropen_job_title', true );
			if ( $job !== $author['job'] ) {
				$this->problem( "User {$author['login']}: retropen_job_title should be \"{$author['job']}\"." );
			}
		}
	}

	/**
	 * Checks categories and tags.
	 */
	private function verify_terms(): void {
		foreach ( $this->categories_data() as $slug => $cat ) {
			$term = get_term_by( 'slug', $slug, 'category' );
			if ( ! $term ) {
				$this->problem( "Category {$slug} is missing." );
			} elseif ( $term->description !== $cat[1] ) {
				$this->problem( "Category {$slug} description is wrong." );
			}
		}
		foreach ( $this->tags_data() as $slug => $tag ) {
			$term = get_term_by( 'slug', $slug, 'post_tag' );
			if ( ! $term ) {
				$this->problem( "Tag {$slug} is missing." );
			} elseif ( $term->description !== $tag[1] ) {
				$this->problem( "Tag {$slug} description is wrong." );
			}
		}
	}

	/**
	 * Checks the demo pages.
	 */
	private function verify_pages(): void {
		foreach ( $this->pages_data() as $slug => $page ) {
			$post = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $post || 'publish' !== $post->post_status || ! get_post_meta( $post->ID, self::FLAG, true ) ) {
				$this->problem( "Page {$slug} is missing or not a published demo page." );
				continue;
			}
			if ( 'about' === $slug ) {
				$this->verify_image( 'About page featured image', (int) get_post_thumbnail_id( $post->ID ), $post->ID );
			}
		}
	}

	/**
	 * Checks menus, widgets, identity, and theme settings.
	 */
	private function verify_site( array $state ): void {
		$locations = get_theme_mod( 'nav_menu_locations' );
		foreach ( array_keys( $this->menus_data() ) as $location ) {
			$menu_id = is_array( $locations ) && ! empty( $locations[ $location ] ) ? (int) $locations[ $location ] : 0;
			if ( ! $menu_id || ! wp_get_nav_menu_items( $menu_id ) ) {
				$this->problem( "Menu location {$location} has no menu with items." );
			}
		}

		$sidebars = get_option( 'sidebars_widgets', [] );
		$in_bar   = isset( $sidebars[ self::SIDEBAR ] ) ? (array) $sidebars[ self::SIDEBAR ] : [];
		if ( ! $in_bar ) {
			$this->problem( 'Sidebar ' . self::SIDEBAR . ' is empty.' );
		}
		foreach ( $state['widgets'] as $widget_id ) {
			if ( ! in_array( $widget_id, $in_bar, true ) ) {
				$this->problem( "Widget {$widget_id} is not in the sidebar." );
			}
			if ( preg_match( '/^(.+)-(\d+)$/', $widget_id, $m ) ) {
				$instances = get_option( 'widget_' . $m[1] );
				$expected  = $this->widgets_data()[ $m[1] ] ?? [];
				foreach ( $expected as $key => $value ) {
					$stored = $instances[ (int) $m[2] ][ $key ] ?? null;
					if ( (string) $stored !== (string) $value ) {
						$this->problem( "Widget {$widget_id}: {$key} should be \"{$value}\"." );
					}
				}
			}
		}

		foreach ( $this->customizer_values() as $id => $value ) {
			if ( 'blogname' === $id || 'blogdescription' === $id ) {
				$stored = get_option( $id );
			} else {
				$stored = get_theme_mod( $id );
			}
			if ( is_bool( $value ) ? (bool) $stored !== $value : (string) $stored !== (string) $value ) {
				$this->problem( "Setting {$id} should be \"" . ( is_bool( $value ) ? var_export( $value, true ) : $value ) . '".' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Prints a boolean for the report.
			}
		}

		$logo = (int) get_theme_mod( 'custom_logo' );
		if ( ! $logo || ! get_post_meta( $logo, self::FLAG, true ) || 'image/png' !== get_post_mime_type( $logo ) ) {
			$this->problem( 'custom_logo is not the demo PNG logo.' );
		}
		$icon = (int) get_option( 'site_icon' );
		if ( ! $icon || ! get_post_meta( $icon, self::FLAG, true ) || 'image/png' !== get_post_mime_type( $icon ) ) {
			$this->problem( 'site_icon is not the demo PNG icon.' );
		}
		if ( 'posts' !== get_option( 'show_on_front' ) ) {
			$this->problem( 'show_on_front should be "posts".' );
		}
		if ( false === get_option( self::BACKUP ) ) {
			$this->problem( 'The settings backup option is missing.' );
		}
	}

	/**
	 * The brand profile.
	 */
	private function brand_data(): array {
		return [
			'name'    => 'The Inkwell Ledger',
			'tagline' => 'Notes on pens, paper, and the slow art of the letter',
			'email'   => 'desk@example.com',
			'letters' => 'letters@example.com',
			'phone'   => '555-0142',
			'fax'     => '555-0167',
			'address' => '14 Quillmark Lane, Penhollow, Fictionshire PN1 4QL',
			'hours'   => 'Tuesday to Saturday, 10:00–18:00',
			'social'  => [
				'X'         => 'https://x.com/inkwellledger',
				'Instagram' => 'https://www.instagram.com/inkwellledger',
				'Facebook'  => 'https://www.facebook.com/inkwellledger',
				'YouTube'   => 'https://www.youtube.com/@inkwellledger',
			],
			'about'   => 'The Inkwell Ledger is a reader-funded notebook about fountain pens, good paper, and the people who still write letters by hand. We test everything at a real desk and answer every letter we receive.',
		];
	}

	/**
	 * Values for every Customizer setting.
	 */
	private function customizer_values(): array {
		$brand = $this->brand_data();
		return [
			'blogname'                       => $brand['name'],
			'blogdescription'                => $brand['tagline'],
			'retropen_strip_left'            => 'Vol. VII &nbsp;·&nbsp; No. 38 &nbsp;·&nbsp; The Autumn Folio',
			'retropen_strip_center'          => 'Posted from the ink desk &nbsp;·&nbsp; 14 Quillmark Lane, Penhollow',
			'retropen_strip_right'           => 'Reader-Supported Issue',
			'retropen_eyebrow'               => 'A Handwritten Journal Called',
			'retropen_tagline_strip'         => 'Pens &nbsp;✎&nbsp; Paper &nbsp;✎&nbsp; Ink &nbsp;✎&nbsp; Letters',
			'retropen_footer_eyebrow'        => 'Mailed Weekly From the Ink Desk',
			'retropen_footer_tagline'        => 'Written by hand &nbsp;✎&nbsp; Typed up later',
			'retropen_footer_about_title'    => 'About the Ledger',
			'retropen_footer_about'          => $brand['about'] . ' Write to ' . $brand['email'] . ' or call ' . $brand['phone'] . ', ' . $brand['hours'] . '.',
			'retropen_footer_sections_title' => 'Browse the Drawers',
			'retropen_single_featured_image' => true,
			'retropen_show_placeholder'      => true,
			'retropen_show_printed_on'       => true,
			'retropen_printed_on_title'      => 'Written With',
			'retropen_printed_on_1'          => 'Tomoe River 52gsm',
			'retropen_printed_on_2'          => 'Iron Gall Blue-Black',
			'retropen_printed_on_3'          => 'A Broad Italic Nib',
			'retropen_colophon_left'         => '✎ The Inkwell Ledger &nbsp;·&nbsp; Vol. VII &nbsp;·&nbsp; Est. 2019',
			'retropen_colophon_right'        => $brand['address'] . ' &nbsp;·&nbsp; All rights reserved',
		];
	}

	/**
	 * Sidebar widgets and their settings, in display order.
	 */
	private function widgets_data(): array {
		$brand = $this->brand_data();
		return [
			'retropen_about'             => [
				'ornament_title' => 'About the Ledger',
				'text'           => $brand['about'],
				'link_text'      => 'Meet the letter writers',
				'link_url'       => isset( $this->pages['about'] ) ? get_permalink( $this->pages['about'] ) : home_url( '/' ),
			],
			'retropen_recent_dispatches' => [
				'title'  => 'Fresh From the Desk',
				'number' => 5,
			],
			'retropen_sections'          => [
				'title'      => 'The Drawers',
				'show_empty' => false,
				'number'     => 50,
			],
			'retropen_topics'            => [
				'title'  => 'Ink Tags',
				'number' => 30,
			],
		];
	}

	/**
	 * Nav menus by location.
	 */
	private function menus_data(): array {
		return [
			'primary' => [
				'name'  => 'Ledger Tabs',
				'items' => [
					[ 'home', 'Front Page' ],
					[ 'category', 'fountain-pens' ],
					[ 'category', 'inks' ],
					[ 'category', 'paper-notebooks' ],
					[ 'category', 'letter-writing' ],
					[ 'category', 'penmanship' ],
					[ 'page', 'about' ],
					[ 'page', 'contact' ],
				],
			],
			'footer'  => [
				'name'  => 'Footer Drawers',
				'items' => [
					[ 'category', 'journaling' ],
					[ 'category', 'nibs-repairs' ],
					[ 'category', 'calligraphy' ],
					[ 'category', 'vintage-pens' ],
					[ 'category', 'workbench' ],
					[ 'page', 'privacy' ],
				],
			],
		];
	}

	/**
	 * Demo authors.
	 */
	private function authors_data(): array {
		return [
			[
				'login' => 'marguerite.ashdown',
				'name'  => 'Marguerite Ashdown',
				'job'   => 'Editor-at-Large · Letters & Correspondence',
				'bio'   => 'Marguerite has answered every reader letter since the first issue and keeps the pen pal register in a green cloth ledger. She writes with a medium stub and refuses to own a ballpoint.',
			],
			[
				'login' => 'theo.vandermeer',
				'name'  => 'Theo Vandermeer',
				'job'   => 'Nib Grinder · Repairs Desk',
				'bio'   => 'Theo tunes nibs at pen shows most weekends and runs the Ledger repair clinic. He has restored more than four hundred lever fillers and still loses his loupe twice a day.',
			],
			[
				'login' => 'priya.nandakumar',
				'name'  => 'Priya Nandakumar',
				'job'   => 'Ink Correspondent · Colour & Chemistry',
				'bio'   => 'Priya trained as a lab chemist before turning her attention to ink. She swatches every bottle that arrives at the office and keeps the notes in a very organised shoebox.',
			],
			[
				'login' => 'oskar.lindqvist',
				'name'  => 'Oskar Lindqvist',
				'job'   => 'Paper Reviewer · Notebooks & Stock',
				'bio'   => 'Oskar tests paper for feathering, ghosting, and bleed-through, then writes about it in a notebook that has already failed all three tests.',
			],
			[
				'login' => 'hollis.brennan',
				'name'  => 'Hollis Brennan',
				'job'   => 'Penmanship Instructor · Copperplate & Italic',
				'bio'   => 'Hollis teaches the Thursday evening handwriting class and believes anyone can improve their hand in ten minutes a day, as long as they keep the ten minutes.',
			],
			[
				'login' => 'june.okafor',
				'name'  => 'June Okafor',
				'job'   => '',
				'bio'   => 'June is a reader turned regular contributor who writes about journaling, travel diaries, and the notebooks she carries on long train journeys.',
			],
		];
	}

	/**
	 * Categories: slug => [ name, description ].
	 */
	private function categories_data(): array {
		return [
			'fountain-pens'   => [ 'Fountain Pens', 'Daily writers, grail pens, and honest notes on how they behave on an ordinary Tuesday afternoon.' ],
			'inks'            => [ 'Inks', 'Swatches, shading, sheen, and the occasional ink that stains everything it touches.' ],
			'paper-notebooks' => [ 'Paper & Notebooks', 'Bleed-through tests, ruling debates, and the notebooks we keep coming back to.' ],
			'letter-writing'  => [ 'Letter Writing', 'Pen pals, postage, and the lost habit of the long, slow reply.' ],
			'penmanship'      => [ 'Penmanship', 'Drills, hands, and practical advice for writing faster without falling apart.' ],
			'journaling'      => [ 'Journaling', 'How our writers keep daily logs, commonplace books, and travel diaries.' ],
			'nibs-repairs'    => [ 'Nibs & Repairs', 'Grinding, tuning, and rescuing pens from the back of the drawer.' ],
			'calligraphy'     => [ 'Calligraphy', 'Broad-edge, pointed-pen, and brush lettering for patient hands.' ],
			'desk-setups'     => [ 'Desk Setups', 'Reader desks, blotters, lamps, and the objects that make writing easier.' ],
			'pen-shows'       => [ 'Pen Shows', 'Reports from trade tables, swap meets, and hotel ballrooms full of nibs.' ],
			'workbench'       => [ 'The Workbench', 'Small scripts, spreadsheets, and templates we use to run a pen hobby.' ],
			'vintage-pens'    => [ 'Vintage Pens', 'Lever fillers, celluloid, and the pens our grandparents actually used.' ],
		];
	}

	/**
	 * Tags: slug => [ name, description ].
	 */
	private function tags_data(): array {
		$names        = [
			'iron-gall'         => 'Iron Gall',
			'shimmer-ink'       => 'Shimmer Ink',
			'sheen'             => 'Sheen',
			'shading'           => 'Shading',
			'tomoe-river'       => 'Tomoe River',
			'cotton-paper'      => 'Cotton Paper',
			'dot-grid'          => 'Dot Grid',
			'lined-paper'       => 'Lined Paper',
			'extra-fine-nib'    => 'Extra Fine Nib',
			'broad-nib'         => 'Broad Nib',
			'stub-nib'          => 'Stub Nib',
			'flex-nib'          => 'Flex Nib',
			'italic-nib'        => 'Italic Nib',
			'piston-filler'     => 'Piston Filler',
			'converter'         => 'Converter',
			'eyedropper'        => 'Eyedropper',
			'lever-filler'      => 'Lever Filler',
			'celluloid'         => 'Celluloid',
			'ebonite'           => 'Ebonite',
			'pen-pals'          => 'Pen Pals',
			'postage-stamps'    => 'Postage Stamps',
			'wax-seals'         => 'Wax Seals',
			'envelopes'         => 'Envelopes',
			'copperplate'       => 'Copperplate',
			'spencerian'        => 'Spencerian',
			'italic-hand'       => 'Italic Hand',
			'palmer-method'     => 'Palmer Method',
			'cursive'           => 'Cursive',
			'daily-carry'       => 'Daily Carry',
			'travel-journal'    => 'Travel Journal',
			'commonplace-book'  => 'Commonplace Book',
			'bullet-journal'    => 'Bullet Journal',
			'ink-swatches'      => 'Ink Swatches',
			'pen-maintenance'   => 'Pen Maintenance',
			'nib-grinding'      => 'Nib Grinding',
			'restoration'       => 'Restoration',
			'budget-pens'       => 'Budget Pens',
			'grail-pens'        => 'Grail Pens',
			'beginner-friendly' => 'Beginner Friendly',
			'left-handed'       => 'Left-Handed',
			'desk-lamps'        => 'Desk Lamps',
			'blotting-paper'    => 'Blotting Paper',
			'pen-cases'         => 'Pen Cases',
			'spreadsheets'      => 'Spreadsheets',
			'templates'         => 'Templates',
			'pen-show-finds'    => 'Pen Show Finds',
			'letterpress'       => 'Letterpress',
			'field-notes'       => 'Field Notes',
		];
		$descriptions = [
			'iron-gall'         => 'Inks that go down pale and darken on the page. Permanent, archival, and worth a little care.',
			'tomoe-river'       => 'The thin, sheen-loving paper everyone argues about.',
			'stub-nib'          => 'Flat-ground nibs that add line variation without much effort.',
			'lever-filler'      => 'The classic mid-century filling system, and how to keep one alive.',
			'pen-pals'          => 'Stories from our pen pal register and the letters it produces.',
			'copperplate'       => 'The pointed-pen script of old ledgers and wedding invitations.',
			'commonplace-book'  => 'Notebooks for copying out the passages you want to keep.',
			'nib-grinding'      => 'Reshaping nibs by hand, carefully, with a lot of test paper.',
			'beginner-friendly' => 'Good starting points if you are new to pens, ink, or paper.',
			'left-handed'       => 'Advice and gear for writers who push the pen rather than pull it.',
			'spreadsheets'      => 'Tracking pens, inks, and letters in rows and columns.',
			'pen-show-finds'    => 'What came home from the trade tables.',
		];
		$tags         = [];
		foreach ( $names as $slug => $name ) {
			$tags[ $slug ] = [ $name, $descriptions[ $slug ] ?? '' ];
		}
		return $tags;
	}

	/**
	 * Static pages.
	 */
	private function pages_data(): array {
		$brand  = $this->brand_data();
		$social = '';
		foreach ( $brand['social'] as $label => $url ) {
			$social .= sprintf( "<li><a href=\"%s\">%s</a></li>\n", esc_url( $url ), esc_html( $label ) );
		}

		return [
			'about'   => [
				'title'   => 'About the Ledger',
				'excerpt' => 'Who writes the Ledger, how we test, and why we still answer letters by hand.',
				'content' => "<p>{$brand['about']}</p>\n\n<h2>How we work</h2>\n\n<p>Every pen we write about is bought or borrowed, inked, and carried for at least a month before a review goes up. Paper is tested with the same six inks, and notebooks travel in the same canvas bag so that wear is comparable.</p>\n\n<ul>\n<li>No sponsored reviews and no affiliate links.</li>\n<li>Every reader letter gets a handwritten reply.</li>\n<li>Corrections are printed at the top of the original post.</li>\n</ul>\n\n<blockquote><p>“Sir, more than kisses, letters mingle souls.”</p>\n<p><cite>— John Donne, “To Sir Henry Wotton”</cite></p></blockquote>\n\n<p>The Ledger is written by a small group of contributors and edited from a narrow room above a stationery shop in Penhollow. If you would like to write for us, send a letter, or an email if you must.</p>",
			],
			'contact' => [
				'title'   => 'Contact the Ink Desk',
				'excerpt' => 'Letters, emails, and the occasional phone call are all welcome.',
				'content' => "<p>We read everything that arrives, though letters written by hand tend to get answered first.</p>\n\n<h2>Where to find us</h2>\n\n<ul>\n<li>Email: <a href=\"mailto:{$brand['email']}\">{$brand['email']}</a></li>\n<li>Pen pal register: <a href=\"mailto:{$brand['letters']}\">{$brand['letters']}</a></li>\n<li>Telephone: {$brand['phone']}</li>\n<li>Post: {$brand['address']}</li>\n<li>Reading room hours: {$brand['hours']}</li>\n</ul>\n\n<h2>Elsewhere</h2>\n\n<ul>\n{$social}</ul>\n\n<p>Press and trade enquiries go to the same address. We do not accept review samples we cannot pay for.</p>",
			],
			'privacy' => [
				'title'   => 'Privacy Notice',
				'excerpt' => 'What we keep, what we do not, and how to ask us to forget you.',
				'content' => "<p>The Inkwell Ledger collects as little as possible. Comment forms store your name, email address, and comment so that we can show and moderate them; your email address is never published.</p>\n\n<h2>What we keep</h2>\n\n<ul>\n<li>Comments and the name you choose to show with them.</li>\n<li>Your email address, for replies and moderation only.</li>\n<li>Anonymous view counts on each post.</li>\n</ul>\n\n<p>To see or remove anything we hold about you, write to <a href=\"mailto:{$brand['email']}\">{$brand['email']}</a> and we will reply within a week.</p>",
			],
		];
	}

	/**
	 * Captions for featured images.
	 */
	private function captions_data(): array {
		return [
			'From the Ledger photo drawer.',
			'Photographed at the ink desk, late afternoon.',
			'A reader’s photograph, used with thanks.',
			'Taken on a grey morning in Penhollow.',
			'From our contributor’s travel notebook.',
			'Shot on the reading room windowsill.',
			'From the autumn photo box.',
		];
	}

	/**
	 * Quotations with real citations.
	 */
	private function quotes_data(): array {
		return [
			[ '“Sir, more than kisses, letters mingle souls; for, thus friends absent speak.”', '— John Donne, “To Sir Henry Wotton” (c. 1597)' ],
			[ '“I have made this longer than usual because I have not had time to make it shorter.”', '— Blaise Pascal, <em>Lettres provinciales</em> (1657)' ],
			[ '“Either write something worth reading or do something worth writing.”', '— Benjamin Franklin, <em>Poor Richard’s Almanack</em> (1738)' ],
			[ '“Beneath the rule of men entirely great, the pen is mightier than the sword.”', '— Edward Bulwer-Lytton, <em>Richelieu</em> (1839)' ],
			[ '“You can’t wait for inspiration. You have to go after it with a club.”', '— Jack London, “Getting into Print” (1903)' ],
			[ '“Words are, of course, the most powerful drug used by mankind.”', '— Rudyard Kipling, speech to the Royal College of Surgeons (1923)' ],
			[ '“A word after a word after a word is power.”', '— Margaret Atwood, “Spelling” (1981)' ],
			[ '“The difference between the almost right word and the right word is really a large matter.”', '— Mark Twain, letter to George Bainton (1888)' ],
			[ '“How vain it is to sit down to write when you have not stood up to live.”', '— Henry David Thoreau, journal entry (1851)' ],
			[ '“Letters are expectation packaged in an envelope.”', '— Shana Alexander, <em>The Feminine Eye</em> (1970)' ],
		];
	}

	/**
	 * Names used by commenters.
	 */
	private function commenters_data(): array {
		return [
			'Agnes Whitlow',
			'Bernard Okonkwo',
			'Clara Fenwick',
			'Dmitri Halloran',
			'Elsie Marchetti',
			'Felix Armitage',
			'Greta Solberg',
			'Hamid Rostami',
			'Iris Kettering',
			'Jonah Pemberton',
			'Keiko Sato',
			'Lionel Dufresne',
			'Mabel Ortega',
			'Nils Haraldsen',
			'Odette Lambert',
			'Rufus Tennant',
		];
	}

	/**
	 * Top-level comment texts.
	 */
	private function comments_data(): array {
		return [
			'This is exactly the nudge I needed. I have three pens inked and none of them get used.',
			'Printed this out and pinned it above my desk. The part about slowing down before the line is so true.',
			'I tried this last weekend with a cheap steel nib and it worked better than I expected.',
			'Lovely piece. My grandmother wrote like this and I have been trying to copy her hand for years.',
			'Do you have a recommendation for someone who writes very small? Extra fine nibs always feel scratchy to me.',
			'The photographs alone are worth the visit. That lamp is now on my wish list.',
			'I disagree slightly about the paper, but the rest is spot on. Thin paper is worth the ghosting.',
			'Saving this for my pen club meeting on Thursday. We argue about this every month.',
			'Such a calm read on a busy morning. Thank you for writing it.',
			'I would love a follow-up on how this holds up after a full year.',
			'Left-handed writer here: this is one of the few guides that actually works for us.',
			'The quote at the end made me go and find my old letters in the attic.',
			'I used to think this was fussy. Now I do it every Sunday with a cup of tea.',
			'Great tip on flushing. I lost a vintage pen to dried ink before I learned that.',
			'Is there a printable version of the practice sheet? I would happily pay for one.',
			'The comparison was really fair. Most reviews just pick a winner and move on.',
			'My pen pal in Lisbon sent me a link to this. Hello from the other side of the letter!',
			'I laughed at the bit about losing the loupe. Mine is in a drawer I cannot find.',
			'Came for the pens, stayed for the writing. Subscribed to the newsletter.',
			'Tried the warm-up routine before an exam and my hand did not cramp once.',
		];
	}

	/**
	 * Reply texts from readers.
	 */
	private function replies_data(): array {
		return [
			'Agreed completely. Same thing happened to me.',
			'Try a medium stub. It hides a lot of wobble.',
			'I had the opposite experience, oddly enough. Might be the paper.',
			'Seconding this. A follow-up would be great.',
			'Ha, I thought I was the only one.',
			'There is a good thread about this in the reader mailbag from last spring.',
			'Thin paper is worth it for letters, less so for journals, in my view.',
			'Would love to see your results if you try it.',
		];
	}

	/**
	 * Replies from the editorial desk.
	 */
	private function staff_replies_data(): array {
		return [
			'Thank you for writing in. We are planning a follow-up for the winter issue.',
			'Good question. Theo says a gentle smoothing usually helps; bring it to the next clinic if not.',
			'A printable sheet is on the list. We will announce it in the newsletter first.',
			'We love hearing this. Send us a photo of the result if you can.',
			'Fair point, and noted for the next round of paper tests.',
		];
	}

	/**
	 * Every demo post, in import order. Kinds rotate: standard, gallery, video, code, letter.
	 */
	private function posts_data(): array {
		return [
			[
				'kind' => 'standard',
				'c'    => 'fountain-pens',
				't'    => 'Three Months With a Single Pen',
				'x'    => 'I inked one pen in June and refused to switch. Here is what stuck and what did not.',
				'h'    => 'What the rotation was hiding',
				'p'    => [
					'At the start of summer I emptied every pen on my desk except one: a plain black piston filler with a medium steel nib. The rule was simple. No swaps, no backups, no emergency gel pen in the coat pocket.',
					'By the third week I had stopped noticing the pen at all, which turned out to be the point. The habits that surfaced were about paper, posture, and how often I actually sat down to write.',
				],
				'l'    => [ 'I refilled every nine days, almost to the hour.', 'Medium steel was forgiving on cheap office paper.', 'I wrote more because I never had to choose.', 'The clip wore a pale line into my shirt pocket.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'desk-setups',
				't'    => 'Seven Reader Desks From the Autumn Mailbag',
				'x'    => 'Blotters, lamps, and one very organised shoebox, sent in by readers this season.',
				'cap'  => 'Reader desks from the autumn mailbag.',
				'p'    => [
					'We asked for photographs of the place where you actually write, not the tidied version. You delivered: coffee rings, half-open envelopes, and at least one cat asleep on a ream of paper.',
					'A few patterns kept repeating. Warm lamps win over cool ones, pen trays beat cups, and nearly everyone keeps a scrap pad within reach for testing nibs.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'calligraphy',
				't'     => 'Grease Pencil and the Confident Line',
				'x'     => 'An open short drawn stroke by stroke, and what it teaches about committing to a line.',
				'video' => 'https://www.youtube.com/watch?v=pKmSdY56VtY',
				'p'     => [
					'HERO was drawn almost entirely with hand-made strokes inside a 3D tool, and every line still carries the hesitation and speed of a real hand.',
					'Watch how the artists commit to a stroke rather than feathering it. It is the lesson every calligraphy teacher repeats: slow down before the line, not during it.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'A Tiny Script to Track My Ink Rotation',
				'x'    => 'Twelve lines of Python that tell me which pens have been inked for too long.',
				'lang' => 'python',
				'cap'  => 'rotation.py',
				'code' => "import csv\nfrom datetime import date\n\ndef days_inked(row):\n    start = date.fromisoformat(row[\"inked_on\"])\n    return (date.today() - start).days\n\nwith open(\"pens.csv\", newline=\"\") as fh:\n    for row in csv.DictReader(fh):\n        if days_inked(row) > 21:\n            print(f\"Flush {row['pen']}: {days_inked(row)} days with {row['ink']}\")",
				'p'    => [
					'Every pen person eventually finds a dried-out nib in a drawer. I got tired of it and wrote the smallest possible reminder.',
					'The spreadsheet has three columns: pen, ink, and the date I filled it. Anything older than three weeks gets flagged for a flush on Sunday evening.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'letter-writing',
				't'    => 'On Answering Letters Slowly',
				'x'    => 'Why a two-week reply can say more than a same-day message.',
				'q'    => 0,
				'p'    => [
					'A reader on the coast wrote to apologise for taking a month to answer her pen pal. Her pen pal wrote back to say the wait had been the best part.',
					'Slow replies give the other person time to wonder, and give you time to have something worth saying. The letter becomes a record of a season rather than a single afternoon.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'inks',
				't'    => 'Iron Gall Inks Without the Fear',
				'x'    => 'They darken on the page and deserve respect, not panic. A practical guide.',
				'h'    => 'The care that actually matters',
				'p'    => [
					'Iron gall inks have a reputation that outruns their risk. Modern formulas are far gentler than the corrosive recipes in old ledgers, but they still reward a little discipline.',
					'The ink goes down pale blue and oxidises to a deep grey-black within hours. It is permanent, water-resistant, and wonderfully archival on good paper.',
				],
				'l'    => [ 'Flush the pen every four to six weeks.', 'Avoid vintage pens with steel parts in the feed.', 'Keep the cap on between sessions.', 'Never mix it with other inks in the same converter.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'pen-shows',
				't'    => 'Scenes From the Harbourside Pen Show',
				'x'    => 'Trays of celluloid, a queue for nib grinding, and the best pastry in the ballroom.',
				'p'    => [
					'The Harbourside show filled two ballrooms this year, and by ten in the morning the aisle outside the nib grinder’s table was already three deep.',
					'Prices on vintage lever fillers were fair, modern Japanese pens sold out early, and the swap table did quiet business all weekend.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'journaling',
				't'     => 'Watching Spring While Ruling a New Journal',
				'x'     => 'A quiet open short and a Sunday spent setting up next year’s notebook.',
				'video' => 'https://www.youtube.com/watch?v=WhWc3b3KhnY',
				'p'     => [
					'I keep a short film playing while I rule pages for a new journal. This week it was Spring, a gentle story about a shepherd girl and her dog.',
					'Its palette of moss, bark, and cold blue ended up in my ink choices for the first month of the new book.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'Styling Handwritten Fonts on the Web',
				'x'    => 'A handful of CSS rules that make a screen feel a little more like a notebook.',
				'lang' => 'css',
				'cap'  => 'handwriting.css',
				'code' => ".note-title {\n  font-family: \"Caveat\", cursive;\n  font-size: clamp(1.6rem, 3vw, 2.5rem);\n  transform: rotate(-0.6deg);\n  text-wrap: balance;\n}\n\n.note-body {\n  font-family: \"Lato\", sans-serif;\n  line-height: 1.85;\n}",
				'p'    => [
					'Readers keep asking how we make headings look hand-lettered without turning the whole page into a scrapbook.',
					'The trick is restraint: one handwriting face for titles, a sturdy sans-serif for reading, and the smallest possible tilt.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'vintage-pens',
				't'    => 'A Letter Found Inside a 1950s Pen Box',
				'x'    => 'The previous owner left a note folded under the tray. We went looking for its story.',
				'q'    => 1,
				'p'    => [
					'The pen was ordinary, a green-striped lever filler with a tired sac. The note beneath the tray was not: two pages in a neat, sloping hand, addressed to a brother overseas.',
					'It was never posted. We will not print the whole letter, but we are trying to find the family, and the pen sits on our desk waiting to go home.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'paper-notebooks',
				't'    => 'The Great Dot Grid Versus Lined Debate',
				'x'    => 'We asked twelve writers which ruling they reach for, and nobody agreed.',
				'h'    => 'Where each ruling wins',
				'p'    => [
					'Few topics fill our inbox faster. Dot grid people call lined paper rigid; lined people call dot grid indecisive. Both sides are right about something.',
					'After a month of swapping notebooks between writers, the answer depended less on taste than on what each person was trying to write.',
				],
				'l'    => [ 'Lined for long letters and drafts.', 'Dot grid for lists, diagrams, and layouts.', 'Blank for sketches and calligraphy practice.', 'Graph for anyone who secretly loves tables.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'fountain-pens',
				't'    => 'A Drawer Full of Demonstrator Pens',
				'x'    => 'Clear barrels show every drop of ink, and every shortcut taken when cleaning.',
				'cap'  => 'Demonstrators, arranged by ink colour.',
				'p'    => [
					'Demonstrators are the aquariums of the pen world. You see the ink slosh, the piston turn, and the tiny bubble that refuses to leave the feed.',
					'We photographed the collection of a reader who owns nothing else, arranged by ink colour from pale teal to almost black.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'penmanship',
				't'     => 'Gesture Drills With Sprite Fright',
				'x'     => 'Loose warm-up practice using an open film as a moving model.',
				'video' => 'https://www.youtube.com/watch?v=_cMxraX_5RE',
				'p'     => [
					'Penmanship drills get dull. One trick is to pause a film on an expressive frame and copy the silhouette with a single continuous line.',
					'Sprite Fright is full of quick, exaggerated poses that suit this perfectly. Ten minutes of gesture work loosens the wrist before a page of letters.',
				],
			],
			[
				'kind'  => 'code',
				'c'     => 'workbench',
				't'     => 'What a Page of Ink Really Costs',
				'x'     => 'A back-of-the-envelope function that puts expensive bottles into perspective.',
				'lang'  => 'javascript',
				'cap'   => 'cost-per-page.js',
				'label' => 'JS',
				'code'  => "function costPerPage(bottlePrice, bottleMl, mlPerPage = 0.012) {\n  const pages = bottleMl / mlPerPage;\n  return (bottlePrice / pages).toFixed(4);\n}\n\nconsole.log(costPerPage(18, 50)); // 0.0043",
				'p'     => [
					'A fifty-millilitre bottle can feel like an extravagance until you work out how many pages it fills.',
					'At roughly twelve microlitres per page of medium-nib handwriting, even boutique inks cost less than half a cent a page.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'letter-writing',
				't'    => 'What We Learned From a Year of Pen Pals',
				'x'    => 'Forty readers swapped letters for twelve months. Their notes back were remarkable.',
				'q'    => 2,
				'p'    => [
					'Last January we paired forty readers who had never met. Each pair promised one letter a month for a year.',
					'Thirty-one pairs made it to December. Several have since met in person, and two are planning a walking holiday together.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'nibs-repairs',
				't'    => 'How to Smooth a Scratchy Nib at Home',
				'x'    => 'Micro-mesh, patience, and knowing when to stop before you make it worse.',
				'h'    => 'The careful sequence',
				'p'    => [
					'Most scratchy nibs are not broken, just misaligned. Before reaching for abrasives, look at the tipping under a loupe and check that both tines sit level.',
					'If alignment is fine and the nib still catches, a few figure-eights on fine micro-mesh can help. The goal is to polish, not to reshape.',
				],
				'l'    => [ 'Check tine alignment under a 10x loupe.', 'Flush the pen so ink does not hide the problem.', 'Use 12000-grit micro-mesh, never sandpaper.', 'Stop after ten strokes and test on paper.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'calligraphy',
				't'    => 'Broad-Edge Alphabets From the Winter Class',
				'x'    => 'Student sheets from eight weeks of foundational hand practice.',
				'p'    => [
					'Our winter class met every Thursday evening in the back room of a stationery shop. Eight weeks, one alphabet, and a great many ruled guidelines.',
					'The sheets show the change from week one to week eight. The biggest improvement came from students who practised ten minutes a day rather than two hours on Sunday.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'desk-setups',
				't'     => 'A Desk Lamp Lesson From Tears of Steel',
				'x'     => 'Warm light, cool light, and why film lighting applies to your writing desk.',
				'video' => 'https://www.youtube.com/watch?v=R6MlUcmOul8',
				'p'     => [
					'Tears of Steel was an experiment in combining live action with computer graphics, and much of its craft is in the lighting.',
					'Watching it again, I noticed how the warm key lights on faces make every scene feel calmer. The same is true of a desk lamp at 2700 kelvin.',
				],
			],
			[
				'kind'  => 'code',
				'c'     => 'workbench',
				't'     => 'Printing Your Own Practice Guidelines',
				'x'     => 'An SVG template for ruled practice sheets at any spacing you like.',
				'lang'  => 'markup',
				'cap'   => 'guidelines.svg',
				'label' => 'SVG',
				'code'  => "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"210mm\" height=\"297mm\">\n  <defs>\n    <pattern id=\"rule\" width=\"210\" height=\"9\" patternUnits=\"userSpaceOnUse\">\n      <line x1=\"0\" y1=\"8.5\" x2=\"210\" y2=\"8.5\" stroke=\"#ccc8b4\" stroke-width=\"0.4\"/>\n    </pattern>\n  </defs>\n  <rect width=\"100%\" height=\"100%\" fill=\"url(#rule)\"/>\n</svg>",
				'p'     => [
					'Store-bought guide sheets never have quite the right spacing. This template draws faint rules nine millimetres apart on an A4 page.',
					'Change the pattern height to suit your x-height, print on cheap copy paper, and slip it under a sheet of something nicer.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'penmanship',
				't'    => 'The Palmer Method and the Arm That Writes',
				'x'    => 'Old copybooks insisted the arm, not the fingers, should do the work. They had a point.',
				'q'    => 7,
				'p'    => [
					'A reader sent us her mother’s school copybook from 1938, every page filled with ovals and push-pulls. The margin notes from the teacher are sterner than any review we have written.',
					'We tried the drills for a fortnight. Our letters became rounder and our hands stopped aching, even if the ovals never looked as neat as hers.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'journaling',
				't'    => 'Keeping a Commonplace Book Again',
				'x'    => 'Copying passages out by hand is slow, which is exactly why it works.',
				'h'    => 'How our editors organise theirs',
				'p'    => [
					'A commonplace book is simply a notebook of things worth keeping: quotations, recipes, overheard lines, and the odd diagram. Writers kept them for centuries before the index card was invented.',
					'Copying by hand forces you to decide what matters. By the end of a page you remember the passage far better than if you had highlighted it.',
				],
				'l'    => [ 'Number every page before you start.', 'Keep an index on the last four pages.', 'Write the source under each entry.', 'Leave room for your own reply.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'inks',
				't'    => 'Twelve Blues on the Same Page',
				'x'    => 'Swatches of every blue ink in the office, tested on one sheet of cotton paper.',
				'cap'  => 'Blue inks on 300gsm cotton, dried overnight.',
				'p'    => [
					'Blue is the colour most readers ask about, and the one that varies most between brands. We swatched every bottle in the office on a single sheet.',
					'The range surprised us: from a near-turquoise that glows under a lamp to a deep navy that reads as black in low light.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'pen-shows',
				't'     => 'Coffee Run and the Pen Show Queue',
				'x'     => 'A short open film about caffeine, and why you need one before the doors open.',
				'video' => 'https://www.youtube.com/watch?v=PVGeM40dABA',
				'p'     => [
					'Anyone who has waited outside a pen show at eight in the morning will recognise the energy of Coffee Run.',
					'Our advice for first-timers: eat breakfast, bring cash, and head straight for the nib grinder before the queue forms.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'A Postage Log in Plain SQL',
				'x'    => 'One table, one query, and an honest picture of who actually writes back.',
				'lang' => 'sql',
				'cap'  => 'letters.sql',
				'code' => "CREATE TABLE letters (\n  id INTEGER PRIMARY KEY,\n  recipient TEXT NOT NULL,\n  sent_on DATE NOT NULL,\n  stamp_cost REAL,\n  replied_on DATE\n);\n\nSELECT recipient, julianday(replied_on) - julianday(sent_on) AS days\nFROM letters\nWHERE replied_on IS NOT NULL\nORDER BY days;",
				'p'    => [
					'After a year of pen pals I wanted to know how long replies really took, so I logged every envelope in a small database.',
					'The fastest correspondent answered in six days. The slowest took eleven weeks and sent the longest letter of the year.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'letter-writing',
				't'    => 'Letters to a Grandfather Who Kept Every One',
				'x'    => 'Forty years of birthday letters, found in a biscuit tin and read in one sitting.',
				'q'    => 5,
				'p'    => [
					'When my grandfather moved into a smaller flat we found a biscuit tin under his bed. Inside was every letter I had sent him since I learned to write.',
					'The early ones are mostly drawings of horses. The later ones are embarrassing in different ways. He had answered every one of them.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'vintage-pens',
				't'    => 'Buying Your First Vintage Lever Filler',
				'x'    => 'What to check at the table, what to ask the seller, and what to walk away from.',
				'h'    => 'A short checklist for the table',
				'p'    => [
					'Lever fillers are the gentlest way into vintage pens. They are common, cheap to repair, and most were built to survive decades in a school satchel.',
					'The sac inside is almost always perished on an unrestored pen, so budget for a replacement. The things to worry about are cracks, bent nibs, and missing parts.',
				],
				'l'    => [ 'Look for hairline cracks near the lever slot.', 'Check the nib for bent or misaligned tines.', 'Ask whether the sac has been replaced.', 'Walk away from discoloured celluloid that smells of vinegar.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'paper-notebooks',
				't'    => 'Inside Six Notebooks We Refused to Give Away',
				'x'    => 'The notebooks that survived the office clear-out, and why they earned their place.',
				'p'    => [
					'Every spring the office donates the notebooks nobody uses. Every spring the same six come back out of the box.',
					'We opened them up to show what they are used for: recipes, pen tests, a year of lunch receipts, and one very long list of birds.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'inks',
				't'     => 'Colour Notes From Cosmos Laundromat',
				'x'     => 'Borrowing an open film’s palette to choose three inks for winter.',
				'video' => 'https://www.youtube.com/watch?v=Y-rmzh0PI3c',
				'p'     => [
					'Cosmos Laundromat moves from grey island sheep to saturated dream-worlds, and the jump in colour is dramatic.',
					'We paused on four frames, picked the closest ink for each, and ended up with a winter rotation of slate, teal, and one alarming magenta.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'A Weekly Reminder to Flush Your Pens',
				'x'    => 'A shell script that turns the rotation list into Sunday desktop notifications.',
				'lang' => 'bash',
				'cap'  => 'flush-reminder.sh',
				'code' => "#!/usr/bin/env bash\n# Remind me every Sunday which pens need a flush.\npython3 ~/ledger/rotation.py | while read -r line; do\n  notify-send \"Ink desk\" \"\$line\"\ndone",
				'p'    => [
					'A reminder is only useful if it arrives when you are near the pens. Mine now pops up on Sunday afternoons, just before tea.',
					'The script reuses the rotation list from an earlier post, so the only setup is a weekly scheduled task.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'letter-writing',
				't'    => 'A Thank-You Note Worth Rewriting Twice',
				'x'    => 'Three drafts of five sentences, and why the third was worth the paper.',
				'q'    => 6,
				'p'    => [
					'The first draft said thank you. The second said thank you and explained why. The third said only the why, and it was the one I sent.',
					'Short notes deserve drafts more than long letters do. Every word is carrying more of the weight.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'calligraphy',
				't'    => 'Choosing Your First Pointed Pen Nib',
				'x'    => 'Flexible, firm, or somewhere in between. How to pick a nib you will not give up on.',
				'h'    => 'Three nibs worth starting with',
				'p'    => [
					'Pointed pen nibs are cheap, which makes it tempting to buy a dozen. Resist. Beginners do better with one firm nib and a lot of practice.',
					'A firmer nib forgives uneven pressure while you learn the rhythm of thick downstrokes and thin upstrokes.',
				],
				'l'    => [ 'A firm, general-purpose steel nib for drills.', 'A medium-flex nib once your pressure is even.', 'A very fine, flexible nib only for finished work.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'vintage-pens',
				't'    => 'Celluloid Patterns Up Close',
				'x'    => 'Marbled, striped, and pearl-flecked barrels from the repair bench.',
				'cap'  => 'Barrels from the repair bench, before polishing.',
				'p'    => [
					'Celluloid was mixed by hand, so no two barrels are quite the same. Under a macro lens the patterns look more like geology than plastic.',
					'These came through the repair bench this month. Most will go back to their owners; one has been adopted by the office.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'letter-writing',
				't'     => 'Sintel and the Letters We Never Send',
				'x'     => 'A film about searching for someone, and the drafts we leave in the drawer.',
				'video' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ',
				'p'     => [
					'Sintel is a story about searching for someone who has gone. It reminded me of the drawer where I keep the letters I never finished.',
					'This week I finished one of them and posted it. The reply came back faster than any letter I have ever sent.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'A Simple Format for Sharing Ink Swatches',
				'x'    => 'A tiny data format so readers can swap swatch notes without sending photos.',
				'lang' => 'json',
				'cap'  => 'swatch.json',
				'code' => "{\n  \"ink\": \"Harbour Slate\",\n  \"paper\": \"cotton 300gsm\",\n  \"nib\": \"medium stub\",\n  \"dry_seconds\": 14,\n  \"sheen\": false,\n  \"notes\": \"Greys out after a week in the pen.\"\n}",
				'p'    => [
					'Photographs of ink are notoriously unreliable. Screens, lamps, and cameras all lie in different directions.',
					'This small format records what matters: the paper, the nib, drying time, and a sentence of honest notes.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'fountain-pens',
				't'    => 'A Reader Writes About Her Father’s Pen',
				'x'    => 'A worn black pen, a signature on a lease, and a nib that still remembers his hand.',
				'q'    => 3,
				'p'    => [
					'The pen had signed a lease, two marriage certificates, and forty years of school reports. The nib is worn to a slant that only suits his hand.',
					'She asked whether to have it reground. We suggested she leave it alone and learn to write at his angle instead.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'desk-setups',
				't'    => 'Making a Desk Blotter From Scrap Leather',
				'x'    => 'An afternoon project that protects the desk and makes every page feel better.',
				'h'    => 'What you need',
				'p'    => [
					'A blotter gives the nib a little cushion and saves the desk from the inevitable spill. Ours is made from an offcut bought for the price of a coffee.',
					'The whole project takes an afternoon, most of which is waiting for the edge paint to dry.',
				],
				'l'    => [ 'A leather offcut at least 50 by 35 centimetres.', 'A sharp knife and a steel rule.', 'Edge paint or beeswax.', 'Four small felt pads for the corners.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'letter-writing',
				't'    => 'Envelopes From Around the World',
				'x'    => 'Stamps, postmarks, and handwriting from a year of reader mail.',
				'p'    => [
					'The mailbag this year brought letters from thirty-four countries. We kept the envelopes, with permission, for a wall in the reading room.',
					'The postmarks tell their own stories: one letter took four months and three countries to arrive.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'vintage-pens',
				't'     => 'Agent 327 and the Pen in the Breast Pocket',
				'x'     => 'Every good spy carries a fountain pen. We tried to identify this one.',
				'video' => 'https://www.youtube.com/watch?v=mN0zPOpADL4',
				'p'     => [
					'Agent 327 is a loving parody of old spy films, right down to the pen clipped to the inside pocket.',
					'Our repair desk argued about the model for an entire lunch break. The consensus is a mid-century lever filler, and nobody is backing down.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'Signing Blog Posts Like Letters',
				'x'    => 'A few lines of PHP that add a handwritten-style sign-off to single posts.',
				'lang' => 'php',
				'cap'  => 'functions.php',
				'code' => "<?php\nadd_filter( 'the_content', function ( \$content ) {\n\tif ( ! is_single() ) {\n\t\treturn \$content;\n\t}\n\treturn \$content . '<p class=\"signature\">Yours in ink, M.</p>';\n} );",
				'p'    => [
					'Letters end with a signature, so why not posts? A small filter adds a closing line to every single post on a site.',
					'Style the signature with a handwriting font and a slight tilt, and it feels far more personal than an author box.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'penmanship',
				't'    => 'Notes From a Left-Handed Writer',
				'x'    => 'Smudges, hooks, and the pens that finally made writing comfortable.',
				'q'    => 4,
				'p'    => [
					'For thirty years I wrote with my wrist hooked over the line and a grey smear along the side of my hand. Nobody suggested another way.',
					'A fast-drying ink, a slightly turned page, and a fine nib changed everything. I now write letters for pleasure, which my teachers would never have believed.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'pen-shows',
				't'    => 'What to Pack for Your First Pen Show',
				'x'    => 'Cash, a loupe, test paper, and a firm budget written on the back of your hand.',
				'h'    => 'The bag we actually carry',
				'p'    => [
					'Your first pen show is overwhelming in the best way. Hundreds of tables, thousands of pens, and a strong temptation to spend the rent.',
					'A little preparation keeps it fun. Decide what you are looking for before you walk in, and give yourself permission to buy one thing you were not.',
				],
				'l'    => [ 'Cash in small notes for the swap tables.', 'A loupe for checking nibs and cracks.', 'A small pad of your usual paper.', 'A soft pen case with empty slots.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'nibs-repairs',
				't'    => 'Before and After at the Repair Clinic',
				'x'    => 'Bent tines, cracked caps, and dried-out sacs, and how they looked when they left.',
				'cap'  => 'Clinic work from October, before and after.',
				'p'    => [
					'The repair clinic sees around forty pens a month. Most need a new sac and a clean; a few need a small miracle.',
					'These are the ones Theo was proudest of this month, photographed on the bench before they went home.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'calligraphy',
				't'     => 'Elephants Dream and Strange Letterforms',
				'x'     => 'The first open movie is full of machinery that looks like it could write.',
				'video' => 'https://vimeo.com/1132937',
				'p'     => [
					'Elephants Dream is strange, cold, and full of machines. Watching it with a calligrapher’s eye, the gears and cables start to look like pen strokes.',
					'We filled two practice sheets with letterforms borrowed from its shapes: tall, mechanical, and surprisingly legible.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'Counting Words per Page Across Notebooks',
				'x'    => 'A short script that shows how much ruling and nib size change what fits on a page.',
				'lang' => 'python',
				'cap'  => 'words_per_page.py',
				'code' => "pages = {\n    \"A5 lined, fine nib\": [212, 198, 225],\n    \"A5 dot grid, medium\": [171, 164, 180],\n    \"B6 blank, broad stub\": [96, 104, 88],\n}\n\nfor notebook, counts in pages.items():\n    average = sum(counts) / len(counts)\n    print(f\"{notebook}: {average:.0f} words per page\")",
				'p'    => [
					'I counted the words on three pages of every notebook in my bag. The results explain why some journals last a year and others barely a season.',
					'Nib size matters more than paper size. A broad stub on a small page fits fewer than half the words of a fine nib on A5.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'journaling',
				't'    => 'The Diary Entry My Grandmother Wrote Twice',
				'x'    => 'The same day, recorded once in pencil and again in ink ten years later.',
				'q'    => 8,
				'p'    => [
					'Her diary for 1962 has an entry in pencil for the day she moved to the city. Ten years later she wrote about the same day again, in ink, on the facing page.',
					'The two accounts barely agree. The pencil is all nerves; the ink is all fondness. Both, I think, are true.',
				],
			],
			[
				'kind' => 'standard',
				'c'    => 'penmanship',
				't'    => 'Ten-Minute Warm-Ups That Actually Help',
				'x'    => 'Ovals, push-pulls, and the drills our class keeps coming back to.',
				'h'    => 'The ten-minute routine',
				'p'    => [
					'Warm-ups feel like a waste of good paper until you try writing without them. The first line is always the worst, so make it a line nobody reads.',
					'Our class uses the same short routine every week. It takes ten minutes and noticeably steadies everything that follows.',
				],
				'l'    => [ 'Two minutes of continuous ovals.', 'Two minutes of push-pull strokes.', 'Three minutes of your weakest letters.', 'Three minutes copying a short passage slowly.' ],
			],
			[
				'kind' => 'gallery',
				'c'    => 'journaling',
				't'    => 'Travel Journals From Three Summers',
				'x'    => 'Tickets, pressed flowers, and very bad sketches of cathedrals.',
				'p'    => [
					'June has kept a travel journal on every trip since university. We asked her to open three of them for us.',
					'The pages are crowded with tickets, receipts, and sketches she insists are not for publication. We published them anyway, with her blessing.',
				],
			],
			[
				'kind'  => 'video',
				'c'     => 'fountain-pens',
				't'     => 'Storyboarding Big Buck Bunny on a Legal Pad',
				'x'     => 'Pausing a classic open film and sketching its key frames with a fountain pen.',
				'video' => 'https://vimeo.com/1084537',
				'p'     => [
					'Storyboards are one of the best exercises for a new pen. You draw fast, you draw small, and you learn how the nib behaves at speed.',
					'Big Buck Bunny has clear, readable staging. Twelve frames filled a legal pad page and taught me more about my medium nib than a month of journaling.',
				],
			],
			[
				'kind' => 'code',
				'c'    => 'workbench',
				't'    => 'Pairing Pen Pals Fairly',
				'x'    => 'The short script we use to match readers without anyone getting the same partner twice.',
				'lang' => 'python',
				'cap'  => 'pairings.py',
				'code' => "import random\n\ndef pair(readers, history, seed):\n    rng = random.Random(seed)\n    pool = readers[:]\n    rng.shuffle(pool)\n    pairs = []\n    while len(pool) > 1:\n        a = pool.pop()\n        b = next((r for r in pool if (a, r) not in history), pool[0])\n        pool.remove(b)\n        pairs.append((a, b))\n    return pairs",
				'p'    => [
					'Every January we pair new pen pals. Doing it by hand used to take an evening and still produced repeats.',
					'The script shuffles the register, skips pairs that have written before, and uses a fixed seed so we can reproduce the list if anyone asks.',
				],
			],
			[
				'kind' => 'letter',
				'c'    => 'letter-writing',
				't'    => 'Why We Still Seal Letters With Wax',
				'x'    => 'It is not practical, and that is the whole point.',
				'q'    => 9,
				'p'    => [
					'A wax seal adds nothing to the security of a letter and a great deal to the moment of opening it.',
					'We keep a small stick of dark red wax at the desk and use it for letters that deserve ceremony: birthdays, apologies, and first letters to new pen pals.',
				],
			],
		];
	}
}

( new Retropen_Demo_Import( isset( $args ) && is_array( $args ) ? $args : [] ) )->run();
