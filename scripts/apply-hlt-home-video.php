<?php
/** Apply the native full-width Avia video to page 431, without changing homepage/menu settings. */
$production = isset( $args[1] ) && 'production' === $args[1];
if ( wp_get_environment_type() !== 'local' && ! $production ) {
    WP_CLI::error( 'Production requires an explicit production argument.' );
}
$backup_dir = isset( $args[0] ) ? realpath( $args[0] ) : false;
if ( ! $backup_dir || ! is_writable( $backup_dir ) || 0 === strpos( $backup_dir . '/', realpath( ABSPATH ) . '/' ) ) {
    WP_CLI::error( 'Provide a writable backup directory outside the web root.' );
}
if ( ! function_exists( 'Avia_Builder' ) || ! class_exists( 'ShortcodeHelper' ) ) {
    WP_CLI::error( 'Load Enfold to rebuild its layout index.' );
}
$id = 431;
$post = get_post( $id );
$clean = get_post_meta( $id, '_aviaLayoutBuilderCleanData', true );
if ( ! $post || 'page' !== $post->post_type || 'home-2' !== $post->post_name ) {
    WP_CLI::error( 'Expected page 431 home-2 was not found.' );
}
$pattern = '/\[av_codeblock\b[^\]]*av_uid=\x27av-mlsvdqre\x27[^\]]*\].*?\[\/av_codeblock\]|\[av_section\b[^\]]*av_uid=\x27av-hlt431-video\x27[^\]]*\].*?\[\/av_section\]/s';
$section = "[av_section min_height='100' padding='no-padding' shadow='no-border-styling' bottom_border='no-border-styling' color='main_color' background='bg_color' video='" . home_url( '/wp-content/uploads/2025/04/video-home.mp4' ) . "' video_ratio='16:9' scroll_down='aviaTBscroll_down' id='hlt-home-video' av_uid='av-hlt431-video' sc_version='1.0'][/av_section]";
$updated = array();
foreach ( array( $post->post_content, $clean ) as $source ) {
    $result = preg_replace_callback( $pattern, function () use ( $section ) { return $section; }, $source, -1, $count );
    if ( 1 !== $count ) {
        WP_CLI::error( 'Expected exactly one video hero; no changes made.' );
    }
    $updated[] = trim( str_replace( array( '<!-- wp:shortcode -->', '<!-- /wp:shortcode -->' ), '', $result ) );
}
$backup = $backup_dir . '/page-431-before-' . gmdate( 'Ymd-His' ) . '.json';
if ( false === file_put_contents( $backup, wp_json_encode( array( 'post' => get_post( $id, ARRAY_A ), 'meta' => get_post_meta( $id ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) ) {
    WP_CLI::error( 'Could not back up page; no changes made.' );
}
wp_save_post_revision( $id );
kses_remove_filters();
$result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $updated[0] ) ), true );
kses_init_filters();
if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
update_post_meta( $id, '_aviaLayoutBuilderCleanData', wp_slash( $updated[1] ) );
foreach ( array( '_av_css_styles', '_avia_sc_parser_state' ) as $key ) { delete_post_meta( $id, $key ); }
$tree = ShortcodeHelper::build_shortcode_tree( $updated[1] );
Avia_Builder()->save_shortcode_tree( $id, $tree );
clean_post_cache( $id );
if ( 'av_section' !== $tree[0]['tag'] || get_post( $id )->post_content !== $updated[0] || get_post_meta( $id, '_aviaLayoutBuilderCleanData', true ) !== $updated[1] ) {
    WP_CLI::error( 'Unexpected saved layout. Restore from: ' . $backup );
}
WP_CLI::success( 'Updated only the video hero on page 431. Backup: ' . $backup );
