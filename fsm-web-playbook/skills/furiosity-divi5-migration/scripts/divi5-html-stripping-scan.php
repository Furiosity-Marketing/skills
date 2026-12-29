<?php
/*
 * Read-only scan comparing Divi 4 backup content to converted Divi 5 content
 * for stripped HTML tags in Code modules and other raw-content areas.
 *
 * Run with:
 *   wp eval-file /tmp/divi5-html-stripping-scan.php --url=<site-url>
 */
global $wpdb;
$tags = [ 'form', 'input', 'script', 'iframe', 'select', 'textarea', 'button', 'style', 'lottie-player' ];
$rows = $wpdb->get_results(
    "SELECT pm.post_id, pm.meta_value AS old_content, p.post_content, p.post_type, p.post_status, p.post_name, p.post_title
     FROM {$wpdb->postmeta} pm
     JOIN {$wpdb->posts} p ON p.ID = pm.post_id
     WHERE pm.meta_key = '_et_pb_divi_4_content'
       AND p.post_status NOT IN ('trash','auto-draft','inherit')"
);
function scan_decode_json_escapes( $content ) {
    return preg_replace_callback(
        '/\\\\u([0-9A-Fa-f]{4})/',
        function ( $m ) {
            return html_entity_decode( '&#x' . $m[1] . ';', ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        },
        $content
    );
}
function scan_tag_count( $content, $tag ) {
    return preg_match_all( '/<\s*' . preg_quote( $tag, '/' ) . '(?:\s|>|\/)/i', $content );
}
$out = [];
foreach ( $rows as $row ) {
    $old = $row->old_content;
    $cur = scan_decode_json_escapes( $row->post_content );
    $diff = [];
    foreach ( $tags as $tag ) {
        $old_count = scan_tag_count( $old, $tag );
        $cur_count = scan_tag_count( $cur, $tag );
        if ( $old_count !== $cur_count ) {
            $diff[ $tag ] = [ 'old' => $old_count, 'current' => $cur_count ];
        }
    }
    if ( ! empty( $diff ) ) {
        $out[] = [
            'id' => (int) $row->post_id,
            'type' => $row->post_type,
            'status' => $row->post_status,
            'slug' => $row->post_name,
            'title' => html_entity_decode( $row->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
            'tagDiffs' => $diff,
        ];
    }
}
echo wp_json_encode( $out, JSON_PRETTY_PRINT ), "\n";
