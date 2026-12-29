<?php
/*
 * Generic post-Divi-5-migration remediation for stripped Code module HTML.
 *
 * Scans posts that have _et_pb_divi_4_content backups, matches old et_pb_code
 * modules to new wp:divi/code blocks in document order, and restores the old
 * raw inner HTML when it differs. Intended to run immediately after migration,
 * before editors make post-migration changes.
 *
 * Dry run:
 *   wp eval-file /tmp/divi5-restore-code-html-auto.php --url=<site-url>
 * Apply only after inspecting candidates, confirming a backup, and verifying staging:
 *   DIVI5_STAGING_CONFIRMED=1 RESTORE_CODE_HTML_APPLY=1 wp eval-file /tmp/divi5-restore-code-html-auto.php --url=<site-url>
 */
$apply_requested   = '1' === getenv( 'RESTORE_CODE_HTML_APPLY' );
$staging_confirmed = '1' === getenv( 'DIVI5_STAGING_CONFIRMED' );
$apply             = $apply_requested && $staging_confirmed;
if ( $apply_requested && ! $staging_confirmed ) {
    echo "SAFETY apply blocked: set DIVI5_STAGING_CONFIRMED=1 only after WP-CLI home/siteurl verification proves this is staging.\n";
}
$encode_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$summary = [ 'scanned' => 0, 'candidates' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0, 'blocks' => 0, 'unchanged' => 0 ];

global $wpdb;
$rows = $wpdb->get_results(
    "SELECT p.ID, p.post_name, p.post_content, m.meta_value AS old_content
     FROM {$wpdb->posts} p
     INNER JOIN {$wpdb->postmeta} m ON p.ID = m.post_id
     WHERE m.meta_key = '_et_pb_divi_4_content'
       AND p.post_status NOT IN ('trash','auto-draft','inherit')
       AND m.meta_value LIKE '%[et_pb_code%'
     ORDER BY p.ID ASC"
);

foreach ( $rows as $row ) {
    $summary['scanned']++;
    $id = (int) $row->ID;
    preg_match_all( '/\[et_pb_code(?:\s[^\]]*)?\](.*?)\[\/et_pb_code\]/s', $row->old_content, $old_matches );
    preg_match_all( '/<!-- wp:divi\/code\s+\{.*?\}\s+(?:\/)?-->/s', $row->post_content, $cur_matches );
    $bodies = $old_matches[1];
    $old_count = count( $bodies );
    $cur_count = count( $cur_matches[0] );
    if ( 0 === $old_count || 0 === $cur_count ) {
        continue;
    }
    if ( $old_count !== $cur_count ) {
        echo 'SKIP ', $id, ' ', $row->post_name, ' body/block count mismatch old=', $old_count, ' current=', $cur_count, "\n";
        $summary['skipped']++;
        continue;
    }

    $index = 0;
    $errors = [];
    $different = 0;
    $new_content = preg_replace_callback(
        '/(<!-- wp:divi\/code\s+)(\{.*?\})(\s+(?:\/)?-->)/s',
        function ( $m ) use ( &$index, $bodies, $encode_flags, &$errors, &$different ) {
            $attrs = json_decode( $m[2], true );
            if ( ! is_array( $attrs ) ) {
                $errors[] = 'json decode failed';
                return $m[0];
            }
            if ( ! isset( $attrs['content']['innerContent']['desktop'] ) || ! is_array( $attrs['content']['innerContent']['desktop'] ) ) {
                $attrs['content']['innerContent']['desktop'] = [];
            }
            $body = $bodies[ $index ];
            $current = $attrs['content']['innerContent']['desktop']['value'] ?? '';
            if ( $current !== $body ) {
                $different++;
            }
            $attrs['content']['innerContent']['desktop']['value'] = $body;
            $index++;
            $json = json_encode( $attrs, $encode_flags );
            if ( false === $json ) {
                $errors[] = 'json encode failed';
                return $m[0];
            }
            return $m[1] . $json . $m[3];
        },
        $row->post_content,
        -1,
        $replacement_count
    );

    if ( ! empty( $errors ) || null === $new_content || $replacement_count !== $old_count ) {
        echo 'SKIP ', $id, ' ', $row->post_name, ' errors=', implode( '|', $errors ), ' replacements=', var_export( $replacement_count, true ), ' expected=', $old_count, "\n";
        $summary['skipped']++;
        continue;
    }
    if ( 0 === $different || $new_content === $row->post_content ) {
        $summary['unchanged']++;
        continue;
    }

    $summary['candidates']++;
    echo ( $apply ? 'UPDATE' : 'DRY' ), ' ', $id, ' ', $row->post_name, ' blocks=', $replacement_count, ' changed_blocks=', $different, ' old_len=', strlen( $row->post_content ), ' new_len=', strlen( $new_content ), "\n";
    if ( $apply ) {
        $result = wp_update_post(
            [
                'ID' => $id,
                'post_content' => wp_slash( $new_content ),
            ],
            true
        );
        if ( is_wp_error( $result ) ) {
            echo 'ERROR ', $id, ' ', $result->get_error_message(), "\n";
            $summary['errors']++;
            continue;
        }
        $summary['updated']++;
    }
    $summary['blocks'] += $replacement_count;
}
echo 'SUMMARY scanned=', $summary['scanned'], ' candidates=', $summary['candidates'], ' updated=', $summary['updated'], ' skipped=', $summary['skipped'], ' unchanged=', $summary['unchanged'], ' errors=', $summary['errors'], ' blocks=', $summary['blocks'], ' apply=', ( $apply ? 'yes' : 'no' ), "\n";
if ( $apply && class_exists( 'ET_Core_PageResource' ) ) {
    ET_Core_PageResource::do_remove_static_resources( 'all', 'all', true, 'all', false, false, true );
    echo "STATIC_RESOURCES marked stale\n";
}
