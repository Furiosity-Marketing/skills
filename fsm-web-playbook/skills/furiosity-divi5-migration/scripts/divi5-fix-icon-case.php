<?php
/*
 * Optional remediation for a Divi 5.20-era migration defect in which escaped
 * lowercase icon hex entities become uppercase and no longer resolve.
 *
 * Dry run:
 *   wp eval-file /tmp/divi5-fix-icon-case.php --url=<site-url>
 * Apply only after inspecting candidates, confirming a backup, and verifying staging:
 *   DIVI5_STAGING_CONFIRMED=1 FIX_ICON_CASE_APPLY=1 wp eval-file /tmp/divi5-fix-icon-case.php --url=<site-url>
 */
global $wpdb;
$apply_requested   = '1' === getenv( 'FIX_ICON_CASE_APPLY' );
$staging_confirmed = '1' === getenv( 'DIVI5_STAGING_CONFIRMED' );
$apply             = $apply_requested && $staging_confirmed;
if ( $apply_requested && ! $staging_confirmed ) {
	echo "SAFETY apply blocked: set DIVI5_STAGING_CONFIRMED=1 only after WP-CLI home/siteurl verification proves this is staging.\n";
}
$rows  = $wpdb->get_results(
    "SELECT ID, post_content, post_type, post_status, post_title
     FROM {$wpdb->posts}
     WHERE post_status NOT IN ('trash','auto-draft','inherit')
       AND post_content LIKE '%\\\\u0026#x%'"
);
$scanned = 0;
$changed_posts = 0;
$total_replacements = 0;
$errors = [];
foreach ( $rows as $row ) {
    $scanned++;
    $hex_count = 0;
    $new = preg_replace_callback(
        '/\\\\u0026#x([0-9A-Fa-f]+);/',
        function ( $m ) use ( &$hex_count ) {
            $lower = strtolower( $m[1] );
            if ( $lower !== $m[1] ) {
                $hex_count++;
            }
            return '\\u0026#x' . $lower . ';';
        },
        $row->post_content
    );
    if ( 0 === $hex_count || $new === $row->post_content ) {
        continue;
    }
    $changed_posts++;
    $total_replacements += $hex_count;
    echo ( $apply ? 'UPDATE' : 'DRY' ), ' ', $row->ID, ' ', $row->post_type, ' ', $row->post_status, ' ', str_replace( "\n", ' ', $row->post_title ), ' replacements=', $hex_count, "\n";
    if ( $apply ) {
        $result = wp_update_post(
            [
                'ID' => (int) $row->ID,
                'post_content' => wp_slash( $new ),
            ],
            true
        );
        if ( is_wp_error( $result ) ) {
            $errors[] = $row->ID . ': ' . $result->get_error_message();
            echo 'ERROR ', $row->ID, ' ', $result->get_error_message(), "\n";
        }
    }
}
echo 'SUMMARY scanned=', $scanned, ' changed_posts=', $changed_posts, ' replacements=', $total_replacements, ' apply=', ( $apply ? 'yes' : 'no' ), ' errors=', count( $errors ), "\n";
if ( $apply && class_exists( 'ET_Core_PageResource' ) ) {
    ET_Core_PageResource::do_remove_static_resources( 'all', 'all', true, 'all', false, false, true );
    echo "STATIC_RESOURCES marked stale\n";
}
