<?php
/** Apply the archive landing design without changing published posts or global navigation. */
$production=isset($args[1])&&'production'===$args[1];
if(wp_get_environment_type()!=='local'&&!$production){WP_CLI::error('Production requires an explicit production argument.');}
$dir=isset($args[0])?realpath($args[0]):false;$root=realpath(ABSPATH);
if(!$dir||!is_writable($dir)||$dir===$root||strpos($dir.'/',$root.'/')===0){WP_CLI::error('Provide a writable backup directory outside the web root.');}
$id=14;$post=get_post($id);$source=file_get_contents(__DIR__.'/hlt-blog.avia.txt');
if(!$post||$post->post_type!=='page'||$post->post_name!=='news'||!$source){WP_CLI::error('Expected Blog page and source not found.');}
if(!function_exists('Avia_Builder')||!class_exists('ShortcodeHelper')){WP_CLI::error('Load Enfold to rebuild the native layout index.');}
$backup=$dir.'/page-14-before-'.gmdate('Ymd-His').'.json';
if(file_put_contents($backup,wp_json_encode(['post'=>get_post($id,ARRAY_A),'meta'=>get_post_meta($id)],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),LOCK_EX)===false){WP_CLI::error('Could not back up Blog; no changes made.');}chmod($backup,0600);
$tree=ShortcodeHelper::build_shortcode_tree($source);if(count($tree)!==3||$tree[0]['tag']!=='av_section'||$tree[1]['tag']!=='av_section'||$tree[2]['tag']!=='av_section'){WP_CLI::error('Expected three native full-width sections; no changes made.');}
wp_save_post_revision($id);kses_remove_filters();$result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$source]),true);kses_init_filters();if(is_wp_error($result)){WP_CLI::error($result->get_error_message());}
update_post_meta($id,'_aviaLayoutBuilderCleanData',wp_slash($source));update_post_meta($id,'_aviaLayoutBuilder_active','active');
foreach(['_av_css_styles','_avia_sc_parser_state']as $key){delete_post_meta($id,$key);}Avia_Builder()->save_shortcode_tree($id,$tree);clean_post_cache($id);
if(get_post($id)->post_content!==$source||get_post_meta($id,'_aviaLayoutBuilderCleanData',true)!==$source){WP_CLI::error('Saved Blog differs from source; restore from '.$backup);}
WP_CLI::success('Updated archive landing page 14 only. Backup: '.$backup);
