<?php
/** Apply only the Avia coupon. Production requires an explicit mode and private backup path. */
$production = isset( $args[1] ) && 'production' === $args[1];
if ( wp_get_environment_type() !== 'local' && ! $production ) {
    WP_CLI::error( 'Production requires a backup directory and explicit production argument.' );
}
$backup_dir = isset( $args[0] ) ? realpath( $args[0] ) : realpath( '/hlt-backups' );
if ( ! $backup_dir || ! is_writable( $backup_dir ) || 0 === strpos( $backup_dir . '/', realpath( ABSPATH ) . '/' ) ) {
    WP_CLI::error( 'Provide a writable backup directory outside the web root.' );
}
$id = 526;
if ( ! function_exists( 'Avia_Builder' ) || ! class_exists( 'ShortcodeHelper' ) ) {
    WP_CLI::error( 'Load the Enfold theme to rebuild its layout index (omit --skip-themes).' );
}
$post = get_post( $id );
$clean = get_post_meta( $id, '_aviaLayoutBuilderCleanData', true );
$section = file_get_contents( __DIR__ . '/hlt-access-pass.avia.txt' );
$pattern = '/\[av_section\b[^\]]*av_uid=\x27av-mqwv3gxi\x27[^\]]*\].*?\[\/av_section\]/s';
if ( ! $post || 'page' !== $post->post_type || 'home-opening' !== $post->post_name || ! $section || ! preg_match( $pattern, $clean ) || ! preg_match( $pattern, $post->post_content ) ) {
    WP_CLI::error( 'Expected HOME coupon section not found; no changes made.' );
}
$backup = $backup_dir . '/page-526-before-' . gmdate( 'Ymd-His' ) . '.json';
$snapshot = wp_json_encode( array( 'post' => get_post( $id, ARRAY_A ), 'meta' => get_post_meta( $id ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
if ( false === file_put_contents( $backup, $snapshot ) ) {
    WP_CLI::error( 'Could not save page backup; no changes made.' );
}
wp_save_post_revision( $id );
$updated_clean = preg_replace_callback( $pattern, function () use ( $section ) { return $section; }, $clean, 1, $clean_count );
$updated_content = preg_replace_callback( $pattern, function () use ( $section ) { return $section; }, $post->post_content, 1, $content_count );
if ( 1 !== $clean_count || 1 !== $content_count ) {
    WP_CLI::error( 'Coupon replacement was ambiguous; no changes made.' );
}
// Avia code blocks intentionally contain the scoped style and clipboard script.
kses_remove_filters();
$result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $updated_content ) ), true );
kses_init_filters();
if ( is_wp_error( $result ) ) {
    WP_CLI::error( $result->get_error_message() );
}
update_post_meta( $id, '_aviaLayoutBuilderCleanData', wp_slash( $updated_clean ) );
foreach ( array( '_av_css_styles', '_avia_sc_parser_state' ) as $key ) {
    delete_post_meta( $id, $key );
}
// Enfold checks this index before rendering the first full-width section.
// Removing it without rebuilding nests the whole page in a narrow container.
$tree = ShortcodeHelper::build_shortcode_tree( $updated_clean );
Avia_Builder()->save_shortcode_tree( $id, $tree );
if ( empty( $tree[0]['tag'] ) || 'av_section' !== $tree[0]['tag'] ) {
    WP_CLI::error( 'Unexpected first layout element. Restore from: ' . $backup );
}
clean_post_cache( $id );
if ( trim( get_post_meta( $id, '_aviaLayoutBuilderCleanData', true ) ) !== trim( $updated_clean ) || get_post( $id )->post_content !== $updated_content ) {
    WP_CLI::error( 'Saved content differs from expected content. Restore from: ' . $backup );
}
WP_CLI::success( 'Updated only the Avia coupon section on HOME (526). Backup: ' . $backup );
