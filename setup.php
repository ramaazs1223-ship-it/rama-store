<?php
// Ramah Tamimi Beauty - setup
set_time_limit(0); ini_set('memory_limit','512M'); ini_set('display_errors','1');
$errors=[];
add_filter('wp_fatal_error_handler_enabled','__return_false');
wp_set_current_user(1);
require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
require_once ABSPATH.'wp-admin/includes/theme.php';
$dir='/wordpress/rt/';
$data=json_decode(file_get_contents($dir.'data.json'),true);
$email='hello@ramahtamimi.example';
$phone='0775563610';
$wa='https://wa.me/962775563610?text='.rawurlencode('Hello, I have a question');

function rt_img($name){
  static $cache=[]; global $dir;
  if(isset($cache[$name])) return $cache[$name];
  $ext=$name==='logo'?'png':'jpg';
  $up=wp_upload_dir(); $file=$up['path'].'/rama-'.sanitize_file_name($name).'.'.$ext;
  copy($dir.$name.'.'.$ext,$file);
  $id=wp_insert_attachment(['post_mime_type'=>$ext==='png'?'image/png':'image/jpeg','post_title'=>'Ramah Tamimi '.$name,'post_status'=>'inherit'],$file);
  wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$file));
  update_post_meta($id,'_wp_attachment_image_alt',str_replace('-',' ',$name));
  return $cache[$name]=$id;
}
function rt_cat($name){
  $t=term_exists($name,'product_cat');
  if(!$t) $t=wp_insert_term($name,'product_cat');
  return (int)$t['term_id'];
}
function rt_base($p,$d){
  $p->set_name($d['name']); $p->set_status('publish');
  $p->set_short_description($d['short']); $p->set_description($d['desc']);
  $p->set_category_ids([rt_cat($d['cat'])]); $p->set_featured($d['featured']);
  $p->set_reviews_allowed(true);
  $p->set_purchase_note('Thank you for letting us be part of your ritual.');
  $ids=array_map('rt_img',$d['images']);
  $p->set_image_id(array_shift($ids)); $p->set_gallery_image_ids($ids);
}
function rt_page($title,$slug,$content=''){
  return wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>$title,'post_name'=>$slug,'post_content'=>$content]);
}
function rt_id(){ return substr(md5(uniqid('',true)),0,7); }
function rt_box($children,$settings=[],$inner=false){ return ['id'=>rt_id(),'elType'=>'container','isInner'=>$inner,'settings'=>$settings,'elements'=>$children]; }
function rt_w($type,$settings){ return ['id'=>rt_id(),'elType'=>'widget','widgetType'=>$type,'settings'=>$settings,'elements'=>[]]; }
function rt_pad($t,$s){ return ['unit'=>'px','top'=>"$t",'bottom'=>"$t",'left'=>"$s",'right'=>"$s",'isLinked'=>false]; }
function rt_head($t,$color='#2E2824',$tag='h2'){ return rt_w('heading',['title'=>$t,'align'=>'center','title_color'=>$color,'header_size'=>$tag]); }
function rt_para($t,$color='#4A413A'){ return rt_w('text-editor',['editor'=>'<p style="text-align:center">'.$t.'</p>','text_color'=>$color]); }
function rt_btn($t,$url){ return rt_w('button',['text'=>$t,'link'=>['url'=>$url],'align'=>'center','background_color'=>'#2E2824','button_text_color'=>'#F4F1ED']); }
function rt_pic($name,$url=''){ $id=rt_img($name); $s=['image'=>['id'=>$id,'url'=>wp_get_attachment_url($id)]];
  if($url){ $s['link_to']='custom'; $s['link']=['url'=>$url]; } return rt_w('image',$s); }
function rt_section($children,$bg=''){ $s=['padding'=>rt_pad(70,20)]; if($bg){ $s['background_background']='classic'; $s['background_color']=$bg; } return rt_box($children,$s); }
function rt_row($cols,$width){ $out=[]; foreach($cols as $c) $out[]=rt_box($c,['content_width'=>'full','width'=>['unit'=>'%','size'=>$width],'width_mobile'=>['unit'=>'%','size'=>100]],true);
  return rt_box($out,['content_width'=>'full','flex_direction'=>'row','flex_wrap'=>'wrap','flex_justify_content'=>'center'],true); }
function rt_save($id,$els){
  update_post_meta($id,'_elementor_data',wp_slash(wp_json_encode($els)));
  update_post_meta($id,'_elementor_edit_mode','builder');
  update_post_meta($id,'_elementor_template_type','wp-page');
  update_post_meta($id,'_elementor_version',ELEMENTOR_VERSION);
  update_post_meta($id,'_wp_page_template','elementor_header_footer');
}

/* 1. Settings */
try {
$opts=['blogname'=>'Ramah Tamimi Beauty','blogdescription'=>'Your skin, softly yours','admin_email'=>$email,'timezone_string'=>'Asia/Amman',
'woocommerce_email_from_address'=>$email,'woocommerce_default_country'=>'JO','woocommerce_currency'=>'JOD','woocommerce_price_num_decimals'=>2,
'woocommerce_coming_soon'=>'no','woocommerce_enable_reviews'=>'yes','woocommerce_enable_review_rating'=>'yes','woocommerce_manage_stock'=>'yes',
'elementor_experiment-container'=>'active','elementor_disable_color_schemes'=>'yes','elementor_disable_typography_schemes'=>'yes','elementor_onboarded'=>true];
foreach($opts as $k=>$v) update_option($k,$v);
update_option('woocommerce_onboarding_profile',['skipped'=>true]);
global $wp_rewrite; $wp_rewrite->set_permalink_structure('/%postname%/');
$w=get_option('sidebars_widgets'); $w['sidebar-1']=[]; update_option('sidebars_widgets',$w);
} catch(\Throwable $e) { $errors[]='Section 1: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 2. Shipping and payments */
try {
foreach([['Amman','JO:AM','state',2],['Rest of Jordan','JO','country',4]] as $z){
  $zone=new WC_Shipping_Zone(); $zone->set_zone_name($z[0]); $zone->add_location($z[1],$z[2]); $zone->save();
  $iid=$zone->add_shipping_method('flat_rate');
  update_option('woocommerce_flat_rate_'.$iid.'_settings',['title'=>'Delivery','tax_status'=>'none','cost'=>(string)$z[3]]);
}
update_option('woocommerce_cod_settings',['enabled'=>'yes','title'=>'Cash on delivery','description'=>'Pay when your order arrives.']);
update_option('woocommerce_bacs_settings',['enabled'=>'yes','title'=>'Direct bank transfer','description'=>'Test payment method for a student project. Do not send money.']);
} catch(\Throwable $e) { $errors[]='Section 2: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 3. Users */
try {
foreach(['manager'=>'shop_manager','customer'=>'customer'] as $login=>$role){
  if(!username_exists($login)) wp_insert_user(['user_login'=>$login,'user_pass'=>'Rama@2026','user_email'=>$login.'@example.com','display_name'=>ucfirst($login),'role'=>$role]);
}
$customer=username_exists('customer');
} catch(\Throwable $e) { $errors[]='Section 3: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 4. Products */
try {
$map=[];
foreach($data['simple'] as $d){
  $p=new WC_Product_Simple(); rt_base($p,$d);
  $p->set_regular_price((string)$d['price']); if($d['sale']) $p->set_sale_price((string)$d['sale']);
  $p->set_manage_stock(true); $p->set_stock_quantity($d['stock']);
  $map[$d['name']]=$p->save();
}
foreach($data['grouped'] as $d){
  $p=new WC_Product_Grouped(); rt_base($p,$d);
  $kids=[]; foreach($d['children'] as $c) $kids[]=$map[$c];
  $p->set_children($kids); $map[$d['name']]=$p->save();
}
foreach($data['variable'] as $d){
  $p=new WC_Product_Variable(); rt_base($p,$d);
  $a=new WC_Product_Attribute(); $a->set_name('Shade'); $a->set_options(array_column($d['vars'],'value'));
  $a->set_visible(true); $a->set_variation(true);
  $p->set_attributes([$a]); $pid=$p->save();
  foreach($d['vars'] as $v){
    $x=new WC_Product_Variation(); $x->set_parent_id($pid); $x->set_attributes(['shade'=>$v['value']]);
    $x->set_regular_price((string)$v['price']); $x->set_manage_stock(true); $x->set_stock_quantity($v['stock']);
    $x->set_image_id(rt_img($v['image'])); $x->save();
  }
  WC_Product_Variable::sync($pid); $map[$d['name']]=$pid;
}
} catch(\Throwable $e) { $errors[]='Section 4: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 5. SEO and review */
try {
foreach(['Face Cream','Lipstick','Vitamin C8 Serum'] as $n){
  update_post_meta($map[$n],'_yoast_wpseo_focuskw',$n);
  update_post_meta($map[$n],'_yoast_wpseo_metadesc',$n.' from Ramah Tamimi Beauty. Soft, modern beauty essentials with delivery across Jordan.');
}
$c=wp_insert_comment(['comment_post_ID'=>$map['Face Cream'],'comment_author'=>'Test customer','comment_author_email'=>'customer@example.com',
'user_id'=>$customer,'comment_content'=>'Sample review: soft texture and my skin feels calm.','comment_type'=>'review','comment_approved'=>1]);
update_comment_meta($c,'rating',5);
wc_delete_product_transients($map['Face Cream']);
} catch(\Throwable $e) { $errors[]='Section 5: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 6. WooCommerce pages and wishlist */
try {
WC_Install::create_pages();
wp_update_post(['ID'=>wc_get_page_id('cart'),'post_content'=>'[woocommerce_cart]']);
wp_update_post(['ID'=>wc_get_page_id('checkout'),'post_content'=>'[woocommerce_checkout]']);
global $wpdb;
$p=$wpdb->prefix.'tinvwl_';
$sql=[
"CREATE TABLE IF NOT EXISTS `{$p}lists` (`ID` bigint(20) NOT NULL AUTO_INCREMENT, `author` bigint(20) NOT NULL DEFAULT '0', `date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP, `title` text NULL, `status` varchar(20) NOT NULL DEFAULT 'public', `type` varchar(20) NOT NULL DEFAULT 'list', `share_key` varchar(45) NOT NULL, PRIMARY KEY  (`ID`), KEY `author_type` (`author`,`type`), KEY `share_key` (`share_key`))",
"CREATE TABLE IF NOT EXISTS `{$p}items` (`ID` bigint(20) NOT NULL AUTO_INCREMENT, `wishlist_id` bigint(20) NOT NULL DEFAULT '0', `product_id` bigint(20) NOT NULL DEFAULT '0', `variation_id` bigint(20) NOT NULL DEFAULT '0', `formdata` text NULL, `author` bigint(20) NOT NULL DEFAULT '0', `date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP, `quantity` bigint(20) NOT NULL DEFAULT '1', `price` varchar(255) NOT NULL DEFAULT '0', `in_stock` tinyint(1) NOT NULL DEFAULT '1', PRIMARY KEY  (`ID`), KEY `unique_product` (`wishlist_id`,`product_id`,`variation_id`))",
"CREATE TABLE IF NOT EXISTS `{$p}analytics` (`ID` varchar(32) NOT NULL, `wishlist_id` bigint(20) NOT NULL DEFAULT '0', `product_id` bigint(20) NOT NULL DEFAULT '0', `variation_id` bigint(20) NOT NULL DEFAULT '0', `visite_author` bigint(20) NOT NULL DEFAULT '0', `visite` bigint(20) NOT NULL DEFAULT '0', `click_author` bigint(20) NOT NULL DEFAULT '0', `click` bigint(20) NOT NULL DEFAULT '0', `cart` bigint(20) NOT NULL DEFAULT '0', `sell_of_wishlist` bigint(20) NOT NULL DEFAULT '0', `sell_as_gift` bigint(20) NOT NULL DEFAULT '0', PRIMARY KEY  (`ID`))"];
foreach($sql as $q) $wpdb->query($q);
if(!$wpdb->get_var("SHOW TABLES LIKE '{$p}items'")) $errors[]='Wishlist tables: '.$wpdb->last_error;
else {
  $v=defined('TINVWL_FVERSION')?TINVWL_FVERSION:'2.15.1';
  update_option('tinvwl_db_ver',$v);
  update_option('tinvwl_schema_revision_f','3:'.$v);
  update_option('tinvwl_schema_revision_f_verified','3:'.$v);
  update_option('tinvwl_utf8mb4_schema_f','1');
  delete_option('tinvwl_schema_revision_f_error'); delete_option('tinvwl_schema_revision_f_lock_error');
  if(class_exists('TInvWL_Activator')) TInvWL_Activator::load_data();
}
$wish=rt_page('Wishlist','wishlist','[ti_wishlistsview]');
update_option('tinvwl-page',array_merge((array)get_option('tinvwl-page',[]),['wishlist'=>$wish]));
update_option('tinvwl-add_to_wishlist',array_merge((array)get_option('tinvwl-add_to_wishlist',[]),['position'=>'after']));
} catch(\Throwable $e) { $errors[]='Section 6: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 7. Home, About, Contact, policies */
try {
$shop=get_permalink(wc_get_page_id('shop'));
$home=rt_page('Home','home'); $about=rt_page('About','about'); $contact=rt_page('Contact','contact');
$hero=rt_img('hero');
$cats=[]; foreach([['Skincare','01-face-cream'],['Makeup','01-lipstick'],['Sets & Tools','02-glow-trio']] as $c){
  $url=get_term_link(rt_cat($c[0]),'product_cat'); $cats[]=[rt_pic($c[1],$url),rt_btn($c[0],$url)];
}
$heroid=rt_img('hero');
$steps=[]; foreach([['1 · Cleanse','03-foaming-cleanser','Foaming Cleanser'],['2 · Treat','04-vitamin-c8-serum','Vitamin C8 Serum'],['3 · Moisturise','01-face-cream','Face Cream']] as $t){
  $url=get_permalink($map[$t[2]]); $steps[]=[rt_pic($t[1],$url),rt_head($t[0],'#2E2824','h3'),rt_btn($t[2],$url)];
}
rt_save($home,[
  rt_box([rt_row([[rt_head('Your skin, softly yours','#2E2824','h1'),rt_para('Quiet luxury for your daily ritual.'),rt_btn('Shop now',$shop)],[rt_pic('hero',$shop)]],48)],
    ['background_background'=>'classic','background_color'=>'#D9D0C6','padding'=>rt_pad(50,30),'min_height'=>['unit'=>'vh','size'=>70],'flex_justify_content'=>'center']),
  rt_section([rt_head('Most loved'),rt_w('shortcode',['shortcode'=>'[featured_products limit="3" columns="3"]'])]),
  rt_box([rt_row($cats,33)],['content_width'=>'full','padding'=>rt_pad(0,0)]),
  rt_section([rt_head('Your ritual in three steps'),rt_row($steps,30)],'#F6F3EF'),
  rt_section([rt_row([[rt_head('Slow down'),rt_para('The day is loud. Your mirror does not have to be. A few quiet minutes, soft textures and shades that look like you.'),rt_btn('Our story',get_permalink($about))],[rt_pic('08-resurfacing-mask')]],45)],'#D9D0C6'),
  rt_section([rt_w('eael-cta-box',['eael_cta_title'=>'Ritual sets','eael_cta_content'=>'<p>Everything your glow needs, in one set.</p>','eael_cta_btn_text'=>'Discover the sets',
    'eael_cta_btn_link'=>['url'=>get_term_link(rt_cat('Sets & Tools'),'product_cat')]])]),
  rt_section([rt_row([
    [rt_w('eael-info-box',['eael_infobox_img_type'=>'icon','eael_infobox_title'=>'Gentle formulas','eael_infobox_text'=>'Made for everyday care.'])],
    [rt_w('eael-info-box',['eael_infobox_img_type'=>'icon','eael_infobox_title'=>'Across Jordan','eael_infobox_text'=>'Delivery to every governorate.'])],
    [rt_w('eael-info-box',['eael_infobox_img_type'=>'icon','eael_infobox_title'=>'Pay at the door','eael_infobox_text'=>'Cash on delivery.'])]],31)]),
]);
rt_save($about,[rt_section([rt_head('The story','#2E2824','h1'),rt_pic('extra-makeup-collection-banner'),
  rt_para('Ramah Tamimi Beauty began with a simple wish: makeup and skincare that feel calm, warm and honest. This is a student project store.'),rt_btn('Shop now',$shop)])]);
$wrappers=[]; foreach([['name','name-1','Your name'],['email','email-1','Email'],['textarea','textarea-1','Message']] as $k=>$f)
  $wrappers[]=['wrapper_id'=>'wrapper-'.($k+1),'fields'=>[['element_id'=>$f[1],'type'=>$f[0],'cols'=>12,'field_label'=>$f[2],'required'=>true]]];
$fid=Forminator_API::add_form('Contact Ramah',$wrappers,['formName'=>'Contact Ramah','submitData'=>['custom-submit-text'=>'Send'],'thankyou-message'=>'Thank you, your message arrived.']);
$form=is_wp_error($fid)?'':'[forminator_form id="'.$fid.'"]';
rt_save($contact,[rt_section([rt_head('Say hello','#2E2824','h1'),rt_para('Amman, Jordan · '.$email.' · '.$phone),rt_w('shortcode',['shortcode'=>$form]),rt_btn('Chat on WhatsApp',$wa)])]);
update_option('show_on_front','page'); update_option('page_on_front',$home);
$links=[];
foreach(['privacy'=>['Privacy Policy','We collect your name, address, phone and email only to prepare and deliver your order. We never sell your data.'],
'returns'=>['Returns Policy','Unopened items can be returned or exchanged within 7 days. Opened cosmetics cannot be returned for hygiene reasons. Damaged items are replaced.'],
'shipping'=>['Shipping Policy','Amman: 2 JOD, 1 to 2 days. Rest of Jordan: 4 JOD, 2 to 4 days.'],
'terms'=>['Terms and Conditions','This is a student project and not a real shop. Product photos belong to SKKN BY KIM and are used for study only. No affiliation with the brand.']] as $slug=>$x){
  $id=rt_page($x[0],$slug); rt_save($id,[rt_section([rt_head($x[0],'#2E2824','h1'),rt_para($x[1])])]);
  if($slug==='privacy') update_option('wp_page_for_privacy_policy',$id);
  if($slug==='terms') update_option('woocommerce_terms_page_id',$id);
  $links[]='<a style="color:#2E2824" href="'.get_permalink($id).'">'.$x[0].'</a>';
}
} catch(\Throwable $e) { $errors[]='Section 7: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 8. Menu, header, footer */
try {
$menu=wp_create_nav_menu('rama-menu');
foreach([$home,wc_get_page_id('shop'),$about,$contact,$wish,wc_get_page_id('cart'),wc_get_page_id('myaccount')] as $pid){
  wp_update_nav_menu_item($menu,0,['menu-item-object-id'=>$pid,'menu-item-object'=>'page','menu-item-type'=>'post_type','menu-item-status'=>'publish']);
}
set_theme_mod('nav_menu_locations',['primary'=>$menu,'handheld'=>$menu]);
$head=rt_box([rt_para('Delivery across Jordan · Cash on delivery','#2E2824'),
  rt_box([rt_pic('logo',home_url('/'))],['content_width'=>'full','width'=>['unit'=>'px','size'=>220]],true),
  rt_w('navigation-menu',['menu'=>'rama-menu','layout'=>'horizontal','navmenu_align'=>'center','dropdown'=>'tablet','color_menu_item'=>'#2E2824'])],
  ['flex_direction'=>'column','flex_align_items'=>'center','background_background'=>'classic','background_color'=>'#F6F3EF','padding'=>rt_pad(8,20)]);
$foot=rt_box([rt_row([
  [rt_head('Ramah Tamimi','#2E2824','h3'),rt_para('Soft makeup and skincare from Amman.')],
  [rt_head('Help','#2E2824','h3'),rt_para(implode('<br>',$links))],
  [rt_head('Talk to us','#2E2824','h3'),rt_para($phone.'<br>'.$email),rt_w('button',['text'=>'WhatsApp','link'=>['url'=>$wa,'is_external'=>'on'],'align'=>'center','background_color'=>'#2F6B4F','button_text_color'=>'#FFFFFF','_css_classes'=>'rt-wa'])]],31),
  rt_para('Student project store','#6E5C4C')],['background_background'=>'classic','background_color'=>'#D9D0C6','padding'=>rt_pad(50,20)]);
foreach([['Header','type_header',[$head]],['Footer','type_footer',[$foot]]] as $h){
  $id=wp_insert_post(['post_type'=>'elementor-hf','post_status'=>'publish','post_title'=>$h[0]]);
  rt_save($id,$h[2]);
  update_post_meta($id,'_wp_page_template','elementor_canvas');
  update_post_meta($id,'ehf_template_type',$h[1]);
  update_post_meta($id,'ehf_target_include_locations',['rule'=>['basic-global'],'specific'=>[]]);
}
} catch(\Throwable $e) { $errors[]='Section 8: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 9. Design */
try {
wp_update_custom_css_post('@import url("https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Jost:wght@300;400;500&display=swap");
body,.site,.site-content{background:#EDE9E4!important;color:#4A413A;font-family:Jost,sans-serif}
h1,h2,h3,.elementor-heading-title,.product_title,.woocommerce-loop-product__title{font-family:"Cormorant Garamond",serif!important;color:#2E2824;letter-spacing:.04em}
a{color:#6E5C4C}
.button,button,input[type=submit],.added_to_cart,.wc-block-components-button{background-color:#2E2824!important;color:#F4F1ED!important;border-radius:0!important;letter-spacing:.12em;text-transform:uppercase}
ul.products li.product{background:#F4F1ED;padding:12px 12px 20px;text-align:center;transition:transform .5s,box-shadow .5s}
ul.products li.product:hover{transform:translateY(-6px);box-shadow:0 18px 34px rgba(46,40,36,.14)}
.price,.price ins .amount{color:#6E5C4C!important}
.onsale{background:#2E2824!important;color:#F4F1ED!important;border:0!important}
.storefront-breadcrumb{background:transparent!important}
h1.elementor-heading-title{font-size:clamp(38px,6vw,64px)!important;line-height:1.1}
.rt-wa{position:fixed!important;bottom:80px;left:18px;width:auto!important;z-index:999}
.rt-wa .elementor-button{border-radius:40px!important;background-color:#2F6B4F!important}');
set_theme_mod('storefront_background_color','#EDE9E4');
} catch(\Throwable $e) { $errors[]='Section 9: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 10. Test order */
try {
$o=wc_create_order(['customer_id'=>$customer]);
$o->add_product(wc_get_product($map['Face Cream']),1); $o->add_product(wc_get_product($map['Eye Cream']),1);
$addr=['first_name'=>'Test','last_name'=>'Customer','address_1'=>'University Street','city'=>'Amman','state'=>'JO:AM','country'=>'JO','email'=>'customer@example.com','phone'=>'0790000000'];
$o->set_address($addr,'billing'); $o->set_address($addr,'shipping');
$o->set_payment_method('cod'); $o->set_payment_method_title('Cash on delivery');
$o->calculate_totals(); $o->update_status('processing');
} catch(\Throwable $e) { $errors[]='Section 10: '.$e->getMessage().' (line '.$e->getLine().')'; }

/* 11. Clean up */
try {
foreach(['hello-world'=>'post','sample-page'=>'page','privacy-policy'=>'page','refund_returns'=>'page'] as $slug=>$type){
  $x=get_posts(['name'=>$slug,'post_type'=>$type,'post_status'=>'any','numberposts'=>1]);
  if($x) wp_delete_post($x[0]->ID,true);
}
delete_plugins(array_values(array_filter(['akismet/akismet.php','hello.php'],function($f){return file_exists(WP_PLUGIN_DIR.'/'.$f);})));
foreach(wp_get_themes() as $slug=>$t) if($slug!=='storefront') delete_theme($slug);
foreach(['_wc_activation_redirect','elementor_activation_redirect'] as $t) delete_transient($t);
if(class_exists('\Elementor\Plugin')) \Elementor\Plugin::$instance->files_manager->clear_cache();
flush_rewrite_rules();
} catch(\Throwable $e) { $errors[]='Section 11: '.$e->getMessage().' (line '.$e->getLine().')'; }

if($errors){ echo "RAMA ERRORS:\n".implode("\n",$errors)."\n"; exit(1); }
