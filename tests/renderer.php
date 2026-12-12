<?php
define('ABSPATH', __DIR__);
define('EMAILIT_PLUGIN_FILE', dirname(__DIR__).'/emailit_widget.php');
define('EMAILIT_VERSION', '15.1.0');
$options = array(); $enqueued = array();
function get_option($key,$default=false){global $options;return isset($options[$key])?$options[$key]:$default;}
function wp_strip_all_tags($s,$remove=false){return strip_tags($s);}
function wp_parse_url($s){return parse_url($s);}
function is_feed(){return false;}
function plugins_url($p,$f){return 'https://publisher.example/wp-content/plugins/e-mailit/'.$p;}
function wp_enqueue_style($h,$url,$deps,$ver){global $enqueued;$enqueued['style']=array($h,$url,$deps,$ver);}
function wp_register_script($h,$url,$deps,$ver,$footer){global $enqueued;$enqueued['script']=array($h,$url,$deps,$ver,$footer);}
function wp_enqueue_script($h){}
function check($value,$message){if(!$value){fwrite(STDERR,$message."\n");exit(1);}}
require dirname(__DIR__).'/include/class-weshareai-settings.php';
require dirname(__DIR__).'/include/class-weshareai-renderer.php';
Weshareai_Renderer::enqueue_runtime();
check($enqueued['style'][3]==='15.1.0','CSS version');
check($enqueued['script'][3]==='15.1.0','JS version');
check($enqueued['script'][2]===array('jquery'),'WordPress jQuery dependency');
check($enqueued['script'][4]===true,'footer script');
$legacy=Weshareai_Settings::defaults();$legacy['after_share_dialog']='true';
$options['weshareai_settings']=array('after_share'=>array('mode'=>'cta','cta'=>array('message'=>'Read the next story','label'=>'Read more','url'=>'https://publisher.example/next')));
$c=Weshareai_Renderer::build_config($legacy);
check($c['after_share_dialog']===true,'CTA dialog preserved');
check($c['cta']['url']==='https://publisher.example/next','CTA URL preserved');
$options['weshareai_settings']['after_share']['cta']['url']='javascript:alert(1)';
$c=Weshareai_Renderer::build_config($legacy);
check($c['after_share_dialog']===false&&!isset($c['cta']),'invalid CTA rejected');
$options['weshareai_settings']=array('after_share'=>array('mode'=>'disabled'));
$c=Weshareai_Renderer::build_config($legacy);
check($c['after_share_dialog']===false,'disabled after-share respected');
echo "Renderer contracts passed.\n";
