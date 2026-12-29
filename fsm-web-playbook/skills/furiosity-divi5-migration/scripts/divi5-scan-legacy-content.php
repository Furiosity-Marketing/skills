<?php
/*
 * Read-only scan for remaining Divi 4 shortcode-like content after migration.
 * Run with:
 *   wp eval-file /tmp/divi5-scan-legacy-content.php --url=<site URL>
 */
global $wpdb;

// Treat any remaining et_pb shortcode as a candidate except the known
// line-break placeholder, which can legitimately appear inside restored raw
// code. Review scan output rather than assuming every candidate is structural.
$candidate_pattern = '/\[et_pb_(?!line_break_holder\b)[A-Za-z0-9_]+(?=[\s\]])/';
$count             = 0;
$last_id           = 0;
$batch_size        = 250;

do {
	// IDs and batch size are integers controlled by this script, so direct
	// interpolation is safe and avoids wpdb::prepare percent-collision with LIKE.
	$rows = $wpdb->get_results(
		"SELECT ID, post_type, post_status, post_title, post_content
		 FROM {$wpdb->posts}
		 WHERE post_status NOT IN ('trash','auto-draft','inherit')
		   AND post_content LIKE '%[et_pb_%'
		   AND ID > {$last_id}
		 ORDER BY ID ASC
		 LIMIT {$batch_size}"
	);

	foreach ( $rows as $row ) {
		$last_id    = (int) $row->ID;
		$candidates = preg_match_all( $candidate_pattern, $row->post_content, $candidate_matches );
		if ( ! $candidates ) {
			continue;
		}
		$count++;
		$legacy = substr_count( $row->post_content, '[et_pb_' );
		$use5   = get_post_meta( $row->ID, '_et_pb_use_divi_5', true );
		$backup = strlen( get_post_meta( $row->ID, '_et_pb_divi_4_content', true ) );
		$pos    = strpos( $row->post_content, '[et_pb_' );
		$snip   = false === $pos ? '' : substr( $row->post_content, $pos, 120 );
		$snip   = str_replace( [ "\r", "\n" ], ' ', $snip );
		echo $row->ID, ' type=', $row->post_type, ' status=', $row->post_status, ' legacy=', $legacy, ' candidates=', $candidates, ' use5=', ( '' === $use5 ? '(empty)' : $use5 ), ' backup=', $backup, ' title=', str_replace( "\n", ' ', $row->post_title ), ' snippet=', $snip, "\n";
	}
} while ( count( $rows ) === $batch_size );

echo 'SUMMARY structural_candidates=', $count, " note=nonstructural et_pb_line_break_holder matches inside restored raw code are excluded\n";
