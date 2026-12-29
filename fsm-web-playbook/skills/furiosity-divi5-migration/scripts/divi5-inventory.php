<?php
/**
 * Read-only WordPress/Divi inventory for planning a Divi 4 to Divi 5 migration.
 *
 * Run inside WP-CLI on the target server, ideally on staging:
 *   wp eval-file /tmp/divi5-inventory.php --path=/confirmed/site/public --url=<site-url>
 *
 * Optionally write machine-readable JSON:
 *   DIVI5_INVENTORY_OUT=/tmp/divi5-inventory.json wp eval-file /tmp/divi5-inventory.php --path=/confirmed/site/public
 *
 * This script does not modify WordPress content, options, or caches. It reads
 * the database, theme/plugin metadata, and bounded filesystem statistics, and
 * writes only the explicitly requested JSON report file.
 */

global $wpdb;

if ( ! function_exists( 'wp_json_encode' ) ) {
	echo "ERROR WordPress functions unavailable; run through WP-CLI eval-file.\n";
	exit( 1 );
}

if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

function divi5_inventory_dir_stats( $path, $count_lines = false ) {
	$result = [
		'path'      => $path,
		'exists'    => is_dir( $path ),
		'files'     => 0,
		'bytes'     => 0,
		'codeFiles' => 0,
		'codeLines' => 0,
	];
	if ( ! is_dir( $path ) ) {
		return $result;
	}

	try {
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS )
		);
		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() ) {
				continue;
			}
			$result['files']++;
			$result['bytes'] += (int) $file->getSize();
			if ( $count_lines ) {
				$ext = strtolower( pathinfo( $file->getFilename(), PATHINFO_EXTENSION ) );
				if ( in_array( $ext, [ 'php', 'css', 'js', 'json', 'html', 'htm' ], true ) ) {
					$result['codeFiles']++;
					$lines = file( $file->getPathname(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
					if ( is_array( $lines ) ) {
						$result['codeLines'] += count( $lines );
					}
				}
			}
		}
	} catch ( Exception $e ) {
		$result['error'] = $e->getMessage();
	}
	return $result;
}

function divi5_inventory_table_bytes_expression() {
	return '(COALESCE(data_length,0)+COALESCE(index_length,0))';
}

$theme  = wp_get_theme();
$parent = $theme->parent();
$out    = [
	'generatedAt' => gmdate( 'c' ),
	'site'        => [
		'home'         => home_url( '/' ),
		'siteurl'      => site_url(),
		'blogId'       => function_exists( 'get_current_blog_id' ) ? get_current_blog_id() : 1,
		'multisite'    => is_multisite(),
		'wpVersion'    => get_bloginfo( 'version' ),
		'phpVersion'   => PHP_VERSION,
		'environment'  => function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : '',
		'objectCache'  => wp_using_ext_object_cache(),
		'scriptDebug'  => defined( 'SCRIPT_DEBUG' ) ? (bool) SCRIPT_DEBUG : false,
	],
	'theme'       => [
		'activeName'      => $theme->get( 'Name' ),
		'activeVersion'   => $theme->get( 'Version' ),
		'stylesheet'      => $theme->get_stylesheet(),
		'template'        => $theme->get_template(),
		'parentName'      => $parent ? $parent->get( 'Name' ) : '',
		'parentVersion'   => $parent ? $parent->get( 'Version' ) : '',
		'isDiviFamily'    => ( 'divi' === strtolower( (string) $theme->get_template() ) || 'divi' === strtolower( (string) $theme->get_stylesheet() ) || 'Divi' === $theme->get( 'Name' ) || ( $parent && 'Divi' === $parent->get( 'Name' ) ) ),
	],
	'postStatusCounts' => [],
	'publishedPostTypeCounts' => [],
	'divi'        => [
		'builderEnabledObjectCounts' => [],
		'legacyShortcodeObjectCounts' => [],
		'legacyModuleOccurrences' => [],
		'themeBuilderCandidates' => [],
	],
	'plugins'     => [
		'active'  => [],
		'mustUse' => [],
	],
	'database'    => [],
	'filesystem'  => [],
];

// Post/post-type counts.
$rows = $wpdb->get_results(
	"SELECT post_type, post_status, COUNT(*) AS object_count
	 FROM {$wpdb->posts}
	 WHERE post_type <> 'revision'
	 GROUP BY post_type, post_status
	 ORDER BY post_type, post_status"
);
foreach ( $rows as $row ) {
	$type = (string) $row->post_type;
	if ( ! isset( $out['postStatusCounts'][ $type ] ) ) {
		$out['postStatusCounts'][ $type ] = [];
	}
	$out['postStatusCounts'][ $type ][ $row->post_status ] = (int) $row->object_count;
	if ( 'publish' === $row->post_status ) {
		$out['publishedPostTypeCounts'][ $type ] = (int) $row->object_count;
	}
}
arsort( $out['publishedPostTypeCounts'] );

// Objects using the legacy builder flag.
$rows = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT p.post_type, COUNT(*) AS object_count
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE pm.meta_key = %s
		   AND pm.meta_value IN ('on','1','yes','true')
		   AND p.post_status NOT IN ('trash','auto-draft','inherit')
		 GROUP BY p.post_type
		 ORDER BY object_count DESC",
		'_et_pb_use_builder'
	)
);
foreach ( $rows as $row ) {
	$out['divi']['builderEnabledObjectCounts'][ $row->post_type ] = (int) $row->object_count;
}

// Objects containing legacy shortcode markers.
$rows = $wpdb->get_results(
	"SELECT post_type, COUNT(*) AS object_count
	 FROM {$wpdb->posts}
	 WHERE post_status NOT IN ('trash','auto-draft','inherit')
	   AND post_content LIKE '%[et_pb_%'
	 GROUP BY post_type
	 ORDER BY object_count DESC"
);
foreach ( $rows as $row ) {
	$out['divi']['legacyShortcodeObjectCounts'][ $row->post_type ] = (int) $row->object_count;
}

// Module occurrence counts. Fetch in ID-ordered batches so large catalogs do
// not load every matching post_content value into memory at once.
$module_counts = [];
$last_id       = 0;
$batch_size    = 500;
$et_pb_like    = '%' . $wpdb->esc_like( '[et_pb_' ) . '%';
do {
	$content_rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_content
			 FROM {$wpdb->posts}
			 WHERE post_status NOT IN ('trash','auto-draft','inherit')
			   AND post_content LIKE %s
			   AND ID > %d
			 ORDER BY ID ASC
			 LIMIT %d",
			$et_pb_like,
			$last_id,
			$batch_size
		)
	);
	foreach ( $content_rows as $content_row ) {
		$last_id = (int) $content_row->ID;
		if ( preg_match_all( '/\[(et_pb_[A-Za-z0-9_]+)/', $content_row->post_content, $matches ) ) {
			foreach ( $matches[1] as $module ) {
				if ( 'et_pb_line_break_holder' === $module ) {
					continue;
				}
				if ( ! isset( $module_counts[ $module ] ) ) {
					$module_counts[ $module ] = 0;
				}
				$module_counts[ $module ]++;
			}
		}
	}
} while ( count( $content_rows ) === $batch_size );
arsort( $module_counts );
$out['divi']['legacyModuleOccurrences'] = $module_counts;

// Theme Builder / Divi Library candidates. Exact storage can vary by Divi version;
// keep this deliberately broad but bounded.
$layout_types = [ 'et_template', 'et_pb_layout', 'et_header_layout', 'et_body_layout', 'et_footer_layout' ];
$placeholders = implode( ',', array_fill( 0, count( $layout_types ), '%s' ) );
$sql = $wpdb->prepare(
	"SELECT ID, post_type, post_status, post_title
	 FROM {$wpdb->posts}
	 WHERE post_type IN ($placeholders)
	   AND post_status NOT IN ('trash','auto-draft','inherit')
	 ORDER BY post_type, ID
	 LIMIT 300",
	$layout_types
);
$rows = $wpdb->get_results( $sql );
$layout_type_counts = [];
foreach ( $rows as $row ) {
	if ( ! isset( $layout_type_counts[ $row->post_type ] ) ) {
		$layout_type_counts[ $row->post_type ] = 0;
	}
	$layout_type_counts[ $row->post_type ]++;
	$meta = get_post_meta( (int) $row->ID );
	$interesting = [];
	foreach ( $meta as $key => $values ) {
		if ( 0 === strpos( $key, '_et_' ) ) {
			$interesting[ $key ] = is_array( $values ) && 1 === count( $values ) ? $values[0] : $values;
		}
	}
	$out['divi']['themeBuilderCandidates'][] = [
		'id'     => (int) $row->ID,
		'type'   => $row->post_type,
		'status' => $row->post_status,
		'title'  => html_entity_decode( $row->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'meta'   => $interesting,
	];
}
$out['divi']['layoutCandidateTypeCounts'] = $layout_type_counts;

// Plugins.
$active_plugins = (array) get_option( 'active_plugins', [] );
if ( is_multisite() ) {
	$network_active = (array) get_site_option( 'active_sitewide_plugins', [] );
	foreach ( array_keys( $network_active ) as $plugin_file ) {
		if ( ! in_array( $plugin_file, $active_plugins, true ) ) {
			$active_plugins[] = $plugin_file;
		}
	}
}
$all_plugins = function_exists( 'get_plugins' ) ? get_plugins() : [];
foreach ( $active_plugins as $plugin_file ) {
	$data = isset( $all_plugins[ $plugin_file ] ) ? $all_plugins[ $plugin_file ] : [];
	$out['plugins']['active'][] = [
		'file'    => $plugin_file,
		'name'    => isset( $data['Name'] ) ? $data['Name'] : $plugin_file,
		'version' => isset( $data['Version'] ) ? $data['Version'] : '',
	];
}
$mu_plugins = function_exists( 'get_mu_plugins' ) ? get_mu_plugins() : [];
foreach ( $mu_plugins as $plugin_file => $data ) {
	$out['plugins']['mustUse'][] = [
		'file'    => $plugin_file,
		'name'    => isset( $data['Name'] ) ? $data['Name'] : $plugin_file,
		'version' => isset( $data['Version'] ) ? $data['Version'] : '',
	];
}

// Database size and largest tables.
$bytes_expr = divi5_inventory_table_bytes_expression();
$total_bytes = (int) $wpdb->get_var( "SELECT COALESCE(SUM({$bytes_expr}),0) FROM information_schema.TABLES WHERE table_schema = DATABASE()" );
$out['database'] = [
	'totalBytes' => $total_bytes,
	'totalGiB'   => round( $total_bytes / 1024 / 1024 / 1024, 3 ),
	'largestTables' => [],
];
$rows = $wpdb->get_results(
	"SELECT table_name, table_rows, {$bytes_expr} AS bytes
	 FROM information_schema.TABLES
	 WHERE table_schema = DATABASE()
	 ORDER BY bytes DESC
	 LIMIT 20"
);
foreach ( $rows as $row ) {
	$out['database']['largestTables'][] = [
		'table' => $row->table_name,
		'rows'  => (int) $row->table_rows,
		'bytes' => (int) $row->bytes,
		'miB'   => round( (int) $row->bytes / 1024 / 1024, 2 ),
	];
}

// Bounded filesystem statistics.
$uploads = wp_upload_dir();
$out['filesystem'] = [
	'uploads'    => divi5_inventory_dir_stats( isset( $uploads['basedir'] ) ? $uploads['basedir'] : '', false ),
	'childTheme' => divi5_inventory_dir_stats( get_stylesheet_directory(), true ),
];

$json = wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
$output_path = getenv( 'DIVI5_INVENTORY_OUT' );
if ( $output_path ) {
	$written = file_put_contents( $output_path, $json . "\n" );
	if ( false === $written ) {
		echo "WARNING could not write DIVI5_INVENTORY_OUT={$output_path}\n";
	}
}

// Human-readable concise stdout. Machine-readable detail goes to the JSON path.
echo 'home=', home_url( '/' ), "\n";
echo 'siteurl=', site_url(), "\n";
echo 'wp=', get_bloginfo( 'version' ), ' php=', PHP_VERSION, ' multisite=', is_multisite() ? 'yes' : 'no', "\n";
echo 'theme=', $theme->get( 'Name' ), ' ', $theme->get( 'Version' ), ' template=', $theme->get_template(), ' parent=', ( $parent ? $parent->get( 'Name' ) . ' ' . $parent->get( 'Version' ) : '(none)' ), "\n";
echo 'active_plugins=', count( $out['plugins']['active'] ), ' must_use=', count( $out['plugins']['mustUse'] ), "\n";
echo 'database_gib=', $out['database']['totalGiB'], "\n";
echo 'uploads_files=', $out['filesystem']['uploads']['files'], ' uploads_mib=', round( $out['filesystem']['uploads']['bytes'] / 1024 / 1024, 2 ), "\n";
echo 'legacy_shortcode_objects=', array_sum( $out['divi']['legacyShortcodeObjectCounts'] ), ' builder_enabled_objects=', array_sum( $out['divi']['builderEnabledObjectCounts'] ), ' layout_candidates=', count( $out['divi']['themeBuilderCandidates'] ), ' layout_types=', wp_json_encode( $layout_type_counts ), "\n";
echo 'top_post_types=', wp_json_encode( array_slice( $out['publishedPostTypeCounts'], 0, 12, true ) ), "\n";
echo 'top_legacy_modules=', wp_json_encode( array_slice( $module_counts, 0, 15, true ) ), "\n";
if ( $output_path ) {
	echo 'json=', $output_path, "\n";
} else {
	echo "json=(not written; set DIVI5_INVENTORY_OUT)\n";
}
