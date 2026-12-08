<?php
/** Apply the approved collection heading through Enfold's native shop banner. */
$production = isset( $args[1] ) && 'production' === $args[1];
if ( wp_get_environment_type() !== 'local' && ! $production ) {
    WP_CLI::error( 'Production requires an explicit production argument.' );
}
$backup_dir = isset( $args[0] ) ? realpath( $args[0] ) : false;
$web_root = realpath( ABSPATH );
if ( ! $backup_dir || ! is_writable( $backup_dir ) || $backup_dir === $web_root || 0 === strpos( $backup_dir . '/', $web_root . '/' ) ) {
    WP_CLI::error( 'Provide a writable backup directory outside the web root.' );
}
$before = get_option( 'avia_options_enfold' );
if ( ! is_array( $before ) || ! isset( $before['avia'] ) || ! is_array( $before['avia'] ) ) {
    WP_CLI::error( 'Expected native Enfold options were not found.' );
}
$settings = array(
    'shop_banner' => 'av-active-shop-banner av-scroll',
    'shop_banner_location' => '',
    'shop_banner_image' => '',
    'shop_banner_overlay_color' => '#ffffff',
    'shop_banner_overlay_opacity' => '1',
    'shop_banner_message' => '<span style="display:block;text-align:left;font-size:clamp(16px,5vw,70px);font-weight:700;line-height:0.95;letter-spacing:-0.025em;">AMULETUM<br>CAPSULE COLLECTION</span>',
    'shop_banner_message_color' => '#000000',
);
$backup = $backup_dir . '/enfold-before-shop-title-' . gmdate( 'Ymd-His' ) . '.json';
if ( false === file_put_contents( $backup, wp_json_encode( $before, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), LOCK_EX ) ) {
    WP_CLI::error( 'Could not back up Enfold options; no changes made.' );
}
chmod( $backup, 0600 );
$expected = $before;
foreach ( $settings as $key => $value ) {
    $expected['avia'][ $key ] = $value;
}
update_option( 'avia_options_enfold', $expected );
wp_cache_delete( 'avia_options_enfold', 'options' );
if ( get_option( 'avia_options_enfold' ) !== $expected ) {
    update_option( 'avia_options_enfold', $before );
    WP_CLI::error( 'Unexpected saved options; restored the previous values. Backup: ' . $backup );
}
WP_CLI::success( 'Applied only the seven approved shop banner settings. Backup: ' . $backup );
echo wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
