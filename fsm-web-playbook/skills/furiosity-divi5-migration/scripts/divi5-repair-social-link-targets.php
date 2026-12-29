<?php
/*
 * Optional remediation for converted Divi Social Follow modules whose child
 * network modules carry linkTarget=on while the parent module does not.
 *
 * Dry run:
 *   wp eval-file /tmp/divi5-repair-social-link-targets.php --url=<site-url>
 * Apply only after inspecting candidates, confirming a backup, and verifying staging:
 *   DIVI5_STAGING_CONFIRMED=1 FIX_SOCIAL_TARGETS_APPLY=1 wp eval-file /tmp/divi5-repair-social-link-targets.php --url=<site-url>
 */
global $wpdb;

$apply_requested   = '1' === getenv( 'FIX_SOCIAL_TARGETS_APPLY' );
$staging_confirmed = '1' === getenv( 'DIVI5_STAGING_CONFIRMED' );
$apply             = $apply_requested && $staging_confirmed;
if ( $apply_requested && ! $staging_confirmed ) {
	echo "SAFETY apply blocked: set DIVI5_STAGING_CONFIRMED=1 only after WP-CLI home/siteurl verification proves this is staging.\n";
}
$rows  = $wpdb->get_results(
    "SELECT ID, post_content, post_type, post_status, post_title
     FROM {$wpdb->posts}
     WHERE post_status NOT IN ('trash','auto-draft','inherit')
       AND post_content LIKE '%wp:divi/social-media-follow%'"
);

$scanned            = 0;
$changed_posts      = 0;
$changed_modules    = 0;
$already_ok_modules = 0;
$errors             = [];

$module_pattern = '/<!-- wp:divi\/social-media-follow\s+(\{.*?\})\s+-->(.*?)<!-- \/wp:divi\/social-media-follow\s*-->/s';
$child_pattern  = '/<!-- wp:divi\/social-media-follow-network\s+(\{.*?\})\s*\/-->/s';

foreach ( $rows as $row ) {
    $row_changed_modules = 0;
    $new                 = preg_replace_callback(
        $module_pattern,
        function ( $matches ) use ( &$row_changed_modules, &$already_ok_modules, $child_pattern ) {
            $parent = json_decode( $matches[1], true );
            if ( ! is_array( $parent ) ) {
                return $matches[0];
            }

            $child_target_on = false;
            if ( preg_match_all( $child_pattern, $matches[2], $children ) ) {
                foreach ( $children[1] as $child_json ) {
                    $child = json_decode( $child_json, true );
                    $target = $child['button']['innerContent']['desktop']['value']['linkTarget'] ?? '';
                    if ( 'on' === $target ) {
                        $child_target_on = true;
                        break;
                    }
                }
            }

            if ( ! $child_target_on ) {
                return $matches[0];
            }

            $parent_target = $parent['button']['innerContent']['desktop']['value']['linkTarget'] ?? '';
            if ( 'on' === $parent_target ) {
                $already_ok_modules++;
                return $matches[0];
            }

            if ( ! isset( $parent['button'] ) || ! is_array( $parent['button'] ) ) {
                $parent['button'] = [];
            }
            if ( ! isset( $parent['button']['innerContent'] ) || ! is_array( $parent['button']['innerContent'] ) ) {
                $parent['button']['innerContent'] = [];
            }
            if ( ! isset( $parent['button']['innerContent']['desktop'] ) || ! is_array( $parent['button']['innerContent']['desktop'] ) ) {
                $parent['button']['innerContent']['desktop'] = [];
            }
            if ( ! isset( $parent['button']['innerContent']['desktop']['value'] ) || ! is_array( $parent['button']['innerContent']['desktop']['value'] ) ) {
                $parent['button']['innerContent']['desktop']['value'] = [];
            }
            $parent['button']['innerContent']['desktop']['value']['linkTarget'] = 'on';

            $encoded = wp_json_encode( $parent, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
            if ( ! $encoded ) {
                return $matches[0];
            }

            $row_changed_modules++;
            return str_replace( $matches[1], $encoded, $matches[0] );
        },
        $row->post_content
    );

    if ( 0 === $row_changed_modules || $new === $row->post_content ) {
        continue;
    }

    $scanned++;
    $changed_posts++;
    $changed_modules += $row_changed_modules;
    echo ( $apply ? 'UPDATE' : 'DRY' ), ' ', $row->ID, ' ', $row->post_type, ' ', $row->post_status, ' ', str_replace( "\n", ' ', $row->post_title ), ' modules=', $row_changed_modules, "\n";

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

echo 'SUMMARY candidate_posts=', count( $rows ), ' changed_posts=', $changed_posts, ' changed_modules=', $changed_modules, ' already_ok_modules=', $already_ok_modules, ' apply=', ( $apply ? 'yes' : 'no' ), ' errors=', count( $errors ), "\n";
if ( $apply && class_exists( 'ET_Core_PageResource' ) ) {
    ET_Core_PageResource::do_remove_static_resources( 'all', 'all', true, 'all', false, false, true );
    echo "STATIC_RESOURCES marked stale\n";
}
