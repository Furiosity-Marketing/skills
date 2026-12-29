<?php
/*
 * Read-only scan comparing legacy font_icon values in Divi 4 backups with
 * escaped icon entities/unicode values in converted Divi 5 content.
 *
 * Run with:
 *   wp eval-file /tmp/divi5-icon-scan.php --url=<site-url>
 */
global $wpdb;
$rows = $wpdb->get_results(
    "SELECT pm.post_id, pm.meta_value AS old_content, p.post_content, p.post_type, p.post_status, p.post_title
     FROM {$wpdb->postmeta} pm
     JOIN {$wpdb->posts} p ON p.ID = pm.post_id
     WHERE pm.meta_key = '_et_pb_divi_4_content'
       AND pm.meta_value LIKE '%font_icon=%'
       AND p.post_status NOT IN ('trash','auto-draft','inherit')"
);
$summary = [];
foreach ( $rows as $row ) {
    preg_match_all( '/font_icon="([^"]+)"/', $row->old_content, $old_matches );
    preg_match_all( '/\\\\u0026#x([0-9A-Fa-f]+);/', $row->post_content, $entity_matches );
    preg_match_all( '/"unicode":"([^"]*)"/', $row->post_content, $unicode_matches );
    $old_values = array_values( array_unique( $old_matches[1] ) );
    $entity_values = array_values( array_unique( $entity_matches[1] ) );
    $unicode_values = array_values( array_unique( $unicode_matches[1] ) );
    $summary[] = [
        'id' => (int) $row->post_id,
        'type' => $row->post_type,
        'status' => $row->post_status,
        'title' => $row->post_title,
        'old_font_icons' => $old_values,
        'entity_hex_values_in_d5' => $entity_values,
        'unicode_values_in_d5' => array_slice( $unicode_values, 0, 20 ),
        'entity_unicode_count' => count( $entity_matches[0] ),
        'font_icon_count' => count( $old_matches[0] ),
    ];
}
echo wp_json_encode( $summary, JSON_PRETTY_PRINT ), "\n";
