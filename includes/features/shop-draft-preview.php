<?php
/** World Shading: managed customisation module. */
defined( 'ABSPATH' ) || exit;

/** WoodMart may return cached category slides. Order the original nodes before carousel initialization. */
add_filter( 'elementor/frontend/the_content', static function ( $html ) {
    if ( ! function_exists( 'is_shop' ) || ! is_shop() || false === strpos( $html, 'ws-native-category-circles' )
        || false === strpos( $html, 'elementor-element-f6f37238' )
        || ! function_exists( 'WorldShading\Custom\ShopCategoryPriority\priority_map' ) ) return $html;
    $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'name' ) );
    if ( is_wp_error( $terms ) || ! $terms ) return $html;
    $map = \WorldShading\Custom\ShopCategoryPriority\priority_map();
    $rank = static fn( $term ) => $map[ $term->term_id ]['priority'] ?? PHP_INT_MAX;
    usort( $terms, static fn( $a, $b ) => $rank( $a ) <=> $rank( $b ) );
    $has_children = array_fill_keys( wp_list_pluck( $terms, 'parent' ), true );
    $parents = $single = array();
    foreach ( $terms as $term ) {
        if ( $term->parent ) continue;
        if ( isset( $has_children[ $term->term_id ] ) || PHP_INT_MAX !== $rank( $term ) ) $parents[] = $term;
        else $single[] = $term;
    }
    $terms = array_merge( $parents, $single );
    $slugs = wp_json_encode( wp_list_pluck( $terms, 'slug' ), JSON_HEX_TAG | JSON_HEX_AMP );
    return $html . '<script data-no-optimize="1" data-no-translation>
    (function(order){
        const track=document.querySelector(".elementor-33040 .ws-native-category-circles .wd-carousel-wrap");
        if(!track) return;
        const ranks=new Map(order.map((slug,i)=>[slug,i]));
        const slides=Array.from(track.children);
        const rank=slide=>{
            const link=slide.querySelector("a.category-link");
            return link ? ranks.get(link.pathname.split("/").filter(Boolean).pop()) ?? order.length : order.length;
        };
        const sorted=slides.slice().sort((a,b)=>rank(a)-rank(b));
        if(sorted.some((el,i)=>el!==slides[i])) {
            track.append(...sorted);
            track.scrollTo({left:0,behavior:"instant"});
        }
    })(' . $slugs . ');
    </script>';
}, 98 );
/** Compact native mobile swipe row with a fixed directory shortcut. */
add_action( 'wp_head', static function () {
    if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() ) ) return;
    ?>
    <style media="(max-width:767px)">
    <?php if ( is_shop() ) : ?>
    .elementor-33040 .elementor-element-a1db0d7{--circle:62px;--slots:4}
    .elementor-33040 .elementor-element-a1db0d7>.e-con-inner{container:shop-strip / inline-size;gap:0!important;align-items:flex-start;padding-bottom:7px;border-bottom:1px solid #e2e3e9}
    .elementor-33040 .elementor-element-a1db0d7>.e-con-inner>*{--tile:calc((100cqw - 32px) / var(--slots))}
    @container shop-strip (width < 332px){.elementor-33040 .elementor-element-a1db0d7>.e-con-inner>*{--slots:3}}
    @container shop-strip (width >= 416px){.elementor-33040 .elementor-element-a1db0d7>.e-con-inner>*{--slots:5}}
    @container shop-strip (width >= 510px){.elementor-33040 .elementor-element-a1db0d7>.e-con-inner>*{--slots:6}}
    @container shop-strip (width >= 600px){.elementor-33040 .elementor-element-a1db0d7>.e-con-inner>*{--slots:7}}
    @container shop-strip (width >= 690px){.elementor-33040 .elementor-element-a1db0d7>.e-con-inner>*{--slots:8}}
    .elementor-33040 .elementor-element.elementor-element-f6f37238{width:var(--tile)!important;padding:0!important;position:relative;background:transparent!important;border:0!important}
    <?php else : ?>
    .elementor-33040 .elementor-element-a1db0d7{--circle:clamp(58px,16vw,74px)}
    .elementor-33040 .elementor-element-a1db0d7>.e-con-inner{gap:6px!important;align-items:flex-start}
    .elementor-33040 .elementor-element.elementor-element-f6f37238{width:24%!important;padding:0!important;position:relative;background:transparent!important;border:0!important}
    <?php endif; ?>
    .elementor-33040 .elementor-element-f6f37238 .elementor-icon-box-wrapper{gap:0!important}
    .elementor-33040 .elementor-element-f6f37238 .elementor-icon-box-icon{margin:0 auto 7px!important;line-height:0}
    .elementor-33040 .elementor-element-f6f37238 .elementor-icon{display:inline-grid;place-items:center;width:var(--circle);height:var(--circle);padding:0!important;border:1px solid #f7c8bc;background:#fff1eb;color:#e54b2c;font-size:24px}
    .elementor-33040 .elementor-element-f6f37238 .elementor-icon-box-title,.elementor-33040 .ws-native-category-circles .wd-entities-title{font-size:13px!important;line-height:1.3!important;text-wrap:balance;word-break:normal;margin:0}
    .elementor-33040 .ws-native-category-circles{min-width:0;flex:1 1 0%!important;margin-bottom:0!important}
    <?php if ( is_shop() ) : ?>
    .elementor-33040 .elementor-element-a1db0d7 :is(.elementor-icon-box-title,.elementor-icon-box-title a,.wd-entities-title){font-size:12px!important;line-height:15px!important;font-weight:500!important}
    .elementor-33040 .elementor-element-a1db0d7 :is(.elementor-icon-box-title,.wd-entities-title){display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;height:30px;overflow:hidden;text-align:center}
    .elementor-33040 .elementor-element-f6f37238 .wsc-view-prefix{display:none}
    .elementor-33040 .ws-native-category-circles :is(.elementor-widget-container,.wd-carousel,.wd-carousel-inner,.wd-carousel-wrap,.wd-cats){margin:0!important;padding:0!important}
    .elementor-33040 .ws-native-category-circles .wd-carousel-item{flex:0 0 var(--tile)!important;width:var(--tile)!important;padding:0!important;scroll-snap-align:start}
    .elementor-33040 .ws-native-category-circles .wd-cat-thumb img{width:100%;height:100%;object-fit:cover}
    <?php else : ?>
    .elementor-33040 .ws-native-category-circles .wd-carousel-item{flex:0 0 33.33333%!important;width:33.33333%!important;padding-inline:3px!important}
    <?php endif; ?>
    .elementor-33040 .ws-native-category-circles .wd-cat-thumb{width:var(--circle)!important;height:var(--circle)!important;margin-inline:auto}
    .elementor-33040 .ws-native-category-circles .wd-cat-content{padding:0!important;margin-top:7px}
    .elementor-33040 .ws-native-category-circles .wd-carousel-wrap{scrollbar-width:none;overflow-anchor:none;scroll-snap-type:x proximity}
    .elementor-33040 .ws-native-category-circles .wd-carousel-wrap::-webkit-scrollbar{display:none}
    .elementor-33040 .elementor-element-f6f37238 :is(.elementor-icon-box-wrapper,.elementor-icon-box-content,.elementor-icon-box-title,.elementor-icon-box-title a){position:static}
    .elementor-33040 .elementor-element-f6f37238 .elementor-icon-box-title a::after{content:"";position:absolute;inset:0;z-index:2;border-radius:inherit}
    <?php if ( ! is_shop() ) : ?>
    @media(max-width:359px){
      .elementor-33040 .elementor-element.elementor-element-f6f37238{width:30%!important}
      .elementor-33040 .ws-native-category-circles .wd-carousel-item{flex-basis:50%!important;width:50%!important}
    }
    <?php endif; ?>
    </style>
    <?php
}, 100 );

/** The icon box may already be cached in the default language by Elementor. */
add_filter( 'elementor/frontend/the_content', static function ( $html ) {
    if ( false === strpos( $html, 'elementor-element-f6f37238' ) ) return $html;
    if ( is_rtl() ) $html = str_replace( 'View All Categories', 'عرض جميع الفئات', $html );
    if ( function_exists( 'is_shop' ) && is_shop() && false !== strpos( $html, 'ws-native-category-circles' ) ) {
        $html = preg_replace(
            '~(<div class="elementor-icon-box-title">\s*<a\b[^>]*>\s*)(View |عرض )(All Categories|جميع الفئات)(\s*</a>)~u',
            '$1<span class="wsc-view-prefix">$2</span>$3$4', $html, 1
        ) ?? $html;
    }
    return $html;
}, 99 );
/** Admin-only shop draft preview; no public layout or condition is changed. */
add_action( 'wp', static function () {
    if ( is_admin() || ! isset( $_GET['wsc_shop_preview'] ) || ! is_string( $_GET['wsc_shop_preview'] ) || '33040' !== $_GET['wsc_shop_preview']
        || ! is_user_logged_in() || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', 33040 )
        || 'draft' !== get_post_status( 33040 ) || 'woodmart' !== get_template()
        || ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() )
        || ! class_exists( '\XTS\Modules\Layouts\Global_Data' ) ) { return; }
    if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
    nocache_headers();
    header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
    \XTS\Modules\Layouts\Global_Data::get_instance()->set_data( 'layout_id', 33040 );
    add_filter( 'woodmart_layout_id', static function ( $id ) {
        return in_array( (int) $id, array( 1294, 1295, 840, 33040 ), true ) ? 33040 : $id;
    }, 99 );
    add_filter( 'term_link', static function ( $url, $term, $taxonomy ) {
        return ( 'product_cat' === $taxonomy || 'product_brand' === $taxonomy || 0 === strpos( $taxonomy, 'pa_' ) ) ? add_query_arg( 'wsc_shop_preview', 33040, $url ) : $url;
    }, 99, 3 );
    add_filter( 'elementor/widget/render_content', static function ( $html, $widget ) {
        if ( ! in_array( $widget->get_name(), array( 'wd_sidebar', 'wd_shop_archive_active_filters' ), true ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) { return $html; }
        $tags = new WP_HTML_Tag_Processor( $html );
        while ( $tags->next_tag( 'A' ) ) {
            $href = $tags->get_attribute( 'href' );
            if ( is_string( $href ) && 0 === strpos( $href, home_url( '/' ) ) ) {
                $tags->set_attribute( 'href', add_query_arg( 'wsc_shop_preview', 33040, $href ) );
            }
        }
        return $tags->get_updated_html();
    }, 99, 2 );
    add_action( 'admin_bar_menu', static function ( $bar ) {
        $bar->add_node( array( 'id' => 'wsc-shop-draft', 'title' => 'DRAFT shop preview — not live', 'href' => admin_url( 'post.php?post=33040&action=elementor' ) ) );
    }, 100 );
}, 5 );

/** Elementor Shortcode widgets. No assets or catalogue queries outside the directory. */
add_shortcode( 'wsc_category_search', static function () {
    $label = is_rtl() ? 'البحث في الفئات' : 'Search categories';
    return '<label class="wsc-find" hidden><svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10" cy="10" r="7"/><path d="M15 15l6 6"/></svg><input type="search" autocomplete="off" aria-label="' . esc_attr( $label ) . '" placeholder="' . esc_attr( $label ) . '"></label>';
} );

add_shortcode( 'wsc_category_directory', static function () {
    if ( ! taxonomy_exists( 'product_cat' ) ) return '';
    $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'name' ) );
    if ( ! $terms || is_wp_error( $terms ) ) return '';

    // Stable sort keeps WooCommerce's alphabetical order for equal priorities.
    $priorities = function_exists( 'WorldShading\Custom\ShopCategoryPriority\priority_map' )
        ? \WorldShading\Custom\ShopCategoryPriority\priority_map() : array();
    $rank = static fn( $term ) => $priorities[ $term->term_id ]['priority'] ?? PHP_INT_MAX;
    usort( $terms, static fn( $a, $b ) => $rank( $a ) <=> $rank( $b ) );
    $groups = $photos = array();
    foreach ( $terms as $term ) {
        $groups[ $term->parent ][] = $term;
        $photos[ $term->term_id ] = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
    }
    $attachments = array_unique( array_filter( $photos ) );
    if ( $attachments ) _prime_post_caches( $attachments, false, true );
    $image = static function ( $term ) use ( $photos ) {
        $id = $photos[ $term->term_id ];
        $img = $id ? wp_get_attachment_image( $id, 'thumbnail', false, array(
            'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '72px',
        ) ) : '';
        return '<span class="wsc-thumb" aria-hidden="true">' . ( $img ?: '<svg width="24" height="24" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linejoin="round"><path d="M12 2 2 7v10l10 5 10-5V7L12 2ZM2 7l10 5 10-5M12 12v10M7 4.5l10 5"/></svg>' ) . '</span>';
    };
    $cards = static function ( $items, $list_id = '' ) use ( &$cards, $groups, $image ) {
        echo $list_id ? '<ul id="' . esc_attr( $list_id ) . '">' : '<ul>';
        foreach ( $items as $item ) {
            $url = get_term_link( $item );
            if ( is_wp_error( $url ) ) continue;
            echo '<li><a href="' . esc_url( $url ) . '">' . $image( $item ) . '<bdi>' . esc_html( $item->name ) . '</bdi></a>';
            if ( isset( $groups[ $item->term_id ] ) ) $cards( $groups[ $item->term_id ] );
            echo '</li>';
        }
        echo '</ul>';
    };
    $parents = $single = array();
    foreach ( $groups[0] ?? array() as $root ) {
        if ( isset( $groups[ $root->term_id ] ) || PHP_INT_MAX !== $rank( $root ) ) $parents[] = $root;
        else $single[] = $root;
    }
    $rtl = is_rtl();
    $view = $rtl ? 'عرض الكل' : 'View all';
    ob_start();
    ?>
    <style>
    .wd-page-content:has(.wsc-directory) .wd-content-layout{padding-block:0 32px}
    .wd-page-content:has(.wsc-directory) .wd-page-title{padding-block:14px 10px}
    .wsc-find:not([hidden]){display:flex;align-items:center;position:relative;margin:0;color:#525d73}
    .wsc-find svg{position:absolute;inset-inline-start:14px;pointer-events:none}
    .wsc-find input[type=search]{width:100%;height:44px;padding-inline:42px 14px;border-radius:10px;background:#fff;border:1px solid #d5d9e2;font-size:16px}
    /* Section gap plus both section insets equals one internal column gap. */
    /* Size the directory in normal flow so flex intrinsic sizing cannot reserve phantom rows. */
    .elementor .wsc-catalog.e-con{display:block}
    .wsc-catalog>.wsc-directory-source{margin-block-start:var(--row-gap,12px);container-type:inline-size}
    .wsc-directory{--cols:1;--inset:6px;--gap:6px;--min-card:68px;--accent:#e54b2c;--line:#ebecef;color:#141d3b;display:grid;grid-template-columns:repeat(var(--cols),minmax(0,1fr));gap:10px var(--gap);align-items:start}
    @container (min-width:540px){.wsc-directory{--cols:2}}
    @container (min-width:800px){.wsc-directory{--cols:3}}
    @container (min-width:1050px){.wsc-directory{--cols:4}}
    @container (min-width:1250px){.wsc-directory{--cols:5}}
    @container (min-width:1430px){.wsc-directory{--cols:6}}
    .wsc-directory [hidden]{display:none!important}
    .wsc-directory section,.wsc-directory .direct{--span:min(var(--items,1),var(--cols));grid-column:span var(--span);min-width:0}
    .wsc-directory section,.wsc-directory .direct{background:#fff;border:1px solid #e9eaf0;border-radius:12px;padding:0 calc(var(--inset) - 1px)}
    .wsc-directory section{container-type:inline-size}
    .wsc-directory [role=status]{grid-column:1/-1}
    .wsc-directory header{display:grid;grid-template-columns:32px minmax(0,1fr) auto 34px;grid-template-rows:auto auto;align-items:center;align-content:center;column-gap:8px;min-height:var(--head,66px);padding:6px 3px;cursor:pointer}
    .wsc-directory h2,.wsc-directory .direct strong{margin:0;color:inherit;font-size:16px;font-weight:650;line-height:1.25;letter-spacing:normal}
    .wsc-directory h2{grid-area:1/2;align-self:end}
    .wsc-directory bdi{overflow-wrap:anywhere;min-width:0}
    .wsc-directory small{grid-area:2/2;align-self:start;font-size:12px;font-weight:400;color:#5c6478;line-height:18px}
    .wsc-directory header .wsc-thumb{grid-area:1/1/3/2;width:32px;height:32px}
    .wsc-directory .wsc-action{display:inline-flex;align-items:center;gap:5px;font-size:13px;line-height:18px;font-weight:600;color:#b63519;white-space:nowrap}
    .wsc-directory header>a{grid-area:1/3/3/4;min-height:36px;padding-inline:4px;justify-self:end;border-radius:6px}
    .wsc-directory header h2>a{color:inherit;font:inherit}
    .wsc-directory header:has(h2>a) :is(h2,small){grid-column:2/4}
    .wsc-directory .wsc-action svg{width:15px;height:15px;color:var(--accent);flex:none}
    .wsc-directory:dir(rtl) .wsc-action svg{transform:scaleX(-1)}
    .wsc-directory header button{grid-area:1/4/3/5;display:grid;place-items:center;min-height:34px;min-width:0;width:34px;padding:0;border:0;background:#f6f7f9;color:#454e63;border-radius:8px;box-shadow:none}
    .wsc-directory header button:after{content:"";width:8px;height:8px;border:solid currentColor;border-width:0 1.5px 1.5px 0;transform:translateY(-2px) rotate(45deg)}
    .wsc-directory header button[aria-expanded=true]:after{transform:translateY(2px) rotate(225deg)}
    @container(max-width:360px){
      .wsc-directory header{column-gap:4px;padding:5px 1px}
      .wsc-directory header:has(>a) .wsc-thumb{grid-row:1}
      .wsc-directory header:has(>a) h2{grid-column:2/4;align-self:center}
      .wsc-directory header>a{grid-row:2;min-height:24px;font-size:12px!important;padding-inline:0;gap:3px}
      .wsc-directory header:has(>a) small{grid-column:1/3;align-self:center;white-space:nowrap;font-size:12px!important}
    }
    .wsc-directory .direct{align-self:stretch;display:flex;padding:calc(var(--inset) - 1px);min-height:calc(var(--head,66px) + max(var(--min-card),var(--label-height,0px)) + var(--inset))}
    .wsc-directory .direct>a{display:flex;align-items:center;gap:10px;width:100%;padding:5px;color:inherit;border-radius:8px}
    .wsc-directory .direct>a>span:last-child{min-width:0}
    .wsc-directory .direct strong{display:block;overflow-wrap:anywhere;margin-bottom:6px}
    .wsc-directory .direct .wsc-thumb{width:34%;max-width:104px;height:auto;aspect-ratio:1}
    .wsc-directory ul{display:grid;grid-template-columns:repeat(var(--span),minmax(0,1fr));gap:7px calc(2 * var(--inset) + var(--gap));list-style:none;margin:0;padding:0 0 calc(var(--inset) - 1px)}
    .wsc-directory li{display:flex;flex-direction:column;min-width:0;margin:0;padding:0}
    .wsc-directory li ul{grid-template-columns:1fr;margin-block-start:8px;padding:0;padding-inline-start:10px;border-inline-start:1px solid var(--line)}
    .wsc-directory li a{display:flex;align-items:center;gap:8px;min-height:max(var(--min-card),var(--label-height,0px));padding:5px;padding-inline-end:10px;border:1px solid var(--line);border-radius:10px;color:inherit;font-size:15px;font-weight:550;line-height:1.35;transition:border-color .15s,background .15s}
    .wsc-directory .wsc-thumb{display:grid;place-items:center;flex:none;width:72px;height:56px;background:#f6f7fa;border-radius:7px;overflow:hidden;color:#6d7789}
    .wsc-directory header .wsc-thumb{width:32px;height:32px}
    .wsc-directory .wsc-thumb img{width:100%;height:100%;min-height:0;object-fit:cover}
    .wsc-directory li a:after{content:"";margin-inline-start:auto;flex:none;width:8px;height:8px;border:solid #70798b;border-width:0 1.5px 1.5px 0;transform:rotate(-45deg)}
    .wsc-directory:dir(rtl) li a:after{transform:rotate(135deg)}
    /* The native link covers only its own panel. Child links and buttons sit above it. */
    .wsc-catalog .wsc-directory :is(section,.direct){position:relative;isolation:isolate}
    .wsc-catalog .wsc-directory :is(header,header a,.direct>a){position:static}
    .wsc-catalog .wsc-directory :is(header a,.direct>a)::before{content:"";position:absolute;inset:-1px;z-index:1;border-radius:12px;cursor:pointer}
    .wsc-catalog .wsc-directory :is(li>a,header button){position:relative;z-index:2}
    .wsc-catalog .wsc-directory :is(a,a:hover,a:focus,a:active,a:visited,a *,button){cursor:pointer;text-decoration:none!important}
    .wsc-directory{--shift:3px;--warm:#fff8f4;--edge:rgba(229,75,44,.48)}
    .wsc-directory:dir(rtl){--shift:-3px}
    .wsc-directory :is(section,.direct,li>a,header button){transition:background-color .16s ease,border-color .16s ease,color .16s ease}
    .wsc-directory li a:after{width:7px;height:7px}
    .wsc-directory .wsc-action svg,.wsc-directory li a:after{transition:translate .18s ease,border-color .16s ease}
    .wsc-directory :is(section:has(>header a:active),.direct:has(>a:active),li>a:active){border-color:var(--edge);background-color:var(--warm)}
    .wsc-directory header button:active{background:#ffe6db;color:#b63519}
    @media(hover:hover) and (pointer:fine){
      .wsc-directory :is(section:has(>header a:hover),.direct:has(>a:hover),li>a:hover){border-color:var(--edge);background-color:var(--warm)}
      .wsc-directory a:hover .wsc-action svg,.wsc-directory a.wsc-action:hover svg,.wsc-directory li a:hover:after{translate:var(--shift) 0;border-color:var(--accent)}
      .wsc-directory header button:hover{background:#fff0eb;color:#b63519}
    }
    @media(prefers-reduced-motion:reduce){
      .wsc-directory :is(section,.direct,li>a,header button,.wsc-action svg),.wsc-directory li a:after{transition:none}
      .wsc-directory{--shift:0px}
    }
    .wsc-directory :is(a,button):focus-visible,.wsc-find input:focus-visible{outline:2px solid #172547;outline-offset:2px}
    .wsc-directory .mobile-count{display:none}
    @media(max-width:600px){
      .wsc-directory .mobile-count{display:inline}
      .wsc-directory .count-label{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
      .wsc-directory{--inset:7px;--min-card:52px;row-gap:9px}
      .wsc-directory header{display:flex;flex-wrap:nowrap;gap:4px 6px;min-height:46px;padding:6px 1px}
      .wsc-directory header button{display:none}
      .wsc-directory header .wsc-thumb{width:24px;height:24px;border-radius:6px}
      .wsc-directory header h2,.wsc-directory .direct strong{font-size:14px;align-self:center;min-width:0}
      .wsc-directory header small{flex:none;align-self:center;padding:1px 6px;border-radius:10px;background:#fff2ec;color:#90402d;font-size:11px!important;line-height:16px}
      .wsc-directory header>a{flex:none;margin-inline-start:auto;min-height:30px;gap:3px;font-size:12px!important}
      .wsc-directory section>ul{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
      .wsc-directory section>ul>li:only-child{grid-column:1/-1}
      .wsc-directory li a{flex:1;min-height:52px;padding:4px 5px;gap:5px;font-size:13px;line-height:1.28;border-radius:8px;background:#fafbfc}
      .wsc-directory li bdi{text-align:start;overflow-wrap:anywhere}
      .wsc-directory li .wsc-thumb{width:36px;height:38px;border-radius:5px}
      .wsc-directory li a:after{width:5px;height:5px;margin-inline-end:2px}
      .wsc-directory .direct{min-height:0}
      .wsc-directory .direct>a{padding:2px}
      .wsc-directory .direct .wsc-thumb{width:76px;height:54px}
      .wsc-directory .direct strong{margin-bottom:2px}
      @media(max-width:380px){
        .wsc-directory li .wsc-thumb{width:30px;height:34px}
        .wsc-directory li a:after{display:none}
      }
    }
    </style>
    <div class="wsc-directory">
    <?php
    $arrow = '<svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h14m-6-6 6 6-6 6"/></svg>';
    foreach ( array_merge( $parents, $single ) as $parent ) {
        $link = get_term_link( $parent );
        $items = $groups[ $parent->term_id ] ?? array();
        $name = $parent->name;
        if ( ! $items ) {
            if ( is_wp_error( $link ) ) continue;
            echo '<div class="direct"><a href="' . esc_url( $link ) . '">' . $image( $parent )
                . '<span><strong><bdi>' . esc_html( $name ) . '</bdi></strong><span class="wsc-action">'
                . ( $rtl ? 'عرض المنتجات' : 'View products' ) . $arrow . '</span></span></a></div>';
            continue;
        }
        $count = count( $items );
        $label = $rtl ? 'الفئات الفرعية · ' . $count : $count . ' ' . _n( 'subcategory', 'subcategories', $count, 'world-shading-custom' );
        $list_id = wp_unique_id( 'wsc-children-' );
        $heading = '<bdi>' . esc_html( $name ) . '</bdi>';
        if ( 1 === $count && ! is_wp_error( $link ) ) {
            $heading = '<a href="' . esc_url( $link ) . '">' . $heading . '</a>';
        }
        echo '<section style="--items:' . (int) $count . '"><header>' . $image( $parent )
            . '<h2>' . $heading . '</h2><small><span class="count-label">' . esc_html( $label ) . '</span><span class="mobile-count" aria-hidden="true">' . (int) $count . '</span></small>';
        if ( $count > 1 && ! is_wp_error( $link ) ) echo '<a class="wsc-action" href="' . esc_url( $link ) . '" aria-label="' . esc_attr( $view . ' — ' . $name ) . '">' . esc_html( $view ) . $arrow . '</a>';
        echo '<button type="button" aria-expanded="true" aria-controls="' . esc_attr( $list_id ) . '" aria-label="' . esc_attr( $name ) . '"></button></header>';
        $cards( $items, $list_id );
        echo '</section>';
    }
    ?>
    <div role="status" hidden><?php echo $rtl ? 'لم يتم العثور على فئات مطابقة' : 'No matching categories. Try another search.'; ?></div>
    </div>
    <script>
    (() => {
        const dir = document.currentScript?.previousElementSibling;
        if (!dir?.matches('.wsc-directory')) return;
        if (dir.matches(':dir(rtl)')) {
            const heading = dir.closest('.wsc-catalog')?.querySelector('h1');
            if (heading?.textContent.trim() === 'All Categories') heading.textContent = 'جميع الفئات';
            const crumbs = dir.closest('.wd-page-content')?.querySelector('.wd-breadcrumbs');
            const home = crumbs?.querySelector('a');
            const title = crumbs?.querySelector('.wd-last');
            if (home?.textContent.trim() === 'Home') home.textContent = 'الرئيسية';
            if (title?.textContent.trim() === 'All Categories') title.textContent = 'جميع الفئات';
        }
        const sections = [...dir.querySelectorAll('section, .direct')];
        const field = dir.closest('.wsc-catalog')?.querySelector('.wsc-find');
        const phone = matchMedia('(max-width:600px)');
        phone.addEventListener('change', () => {
            if (phone.matches) sections.forEach(g => {
                if (g.querySelector('button')) expand(g,true);
            });
        });
        function expand(group, open) {
            open = phone.matches || open;
            group.querySelector('button').setAttribute('aria-expanded',String(open));
            group.querySelector('ul').hidden = !open;
        }
        sections.forEach(group => group.querySelector('header button')?.addEventListener('click', () => {
            expand(group,group.querySelector('ul').hidden);
        }));
        // Share the tallest visible label's natural height, including after fonts load.
        // Remember the tallest label at this width while searching or collapsing groups.
        if ('ResizeObserver' in window) {
            const labels = [...dir.querySelectorAll('li > a > bdi')];
            const titles = [...dir.querySelectorAll('header h2')];
            let frame, lastWidth, tallest = 0;
            const observer = new ResizeObserver(() => {
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(() => {
                    const width = dir.clientWidth;
                    if (width !== lastWidth) {
                        lastWidth = width;
                        tallest = 0;
                    }
                    tallest = labels.reduce((max, el) => Math.max(max, el.offsetHeight), tallest);
                    const head = titles.reduce((height, title) => Math.max(height, title.offsetHeight + 34), 66) + 'px';
                    if (dir.style.getPropertyValue('--head') !== head) dir.style.setProperty('--head',head);
                    const value = (tallest + 12) + 'px';
                    if (dir.style.getPropertyValue('--label-height') !== value) dir.style.setProperty('--label-height', value);
                });
            });
            [...labels,...titles].forEach(label => observer.observe(label));
            observer.observe(dir);
        }
        if (!field) return;
        field.hidden = false;
        const input = field.querySelector('input');
        const clean = s => s.toLowerCase().normalize('NFKD').replace(/[\u0640\u064b-\u065f\u0300-\u036f]/g,'').replace(/[إأآ]/g,'ا').trim();
        function filter() {
            const q = clean(input.value);
            for (const group of sections) {
                const all = clean(group.querySelector('bdi').textContent).includes(q);
                if (group.matches('.direct')) { group.hidden = !all; continue; }
                for (const item of group.querySelectorAll('li')) item.hidden = !all && !clean(item.textContent).includes(q);
                group.hidden = !group.querySelector('li:not([hidden])');
                
                if (q) {
                    group.dataset.wasOpen ??= group.querySelector('button').getAttribute('aria-expanded');
                    expand(group,true);
                } else if (group.dataset.wasOpen) {
                    expand(group,group.dataset.wasOpen === 'true');
                    delete group.dataset.wasOpen;
                }
            }
            dir.querySelector('[role=status]').hidden = sections.some(g => !g.hidden);
        }
        input.addEventListener('input',filter);
        if (input.value) filter();
    })();
    </script>
    <?php
    return ob_get_clean();
} );

/** Map opt-in Elementor fallback widgets to the directory before their queries run. */
add_filter( 'elementor/frontend/builder_content_data', static function ( $data ) {
    if ( ! is_array( $data ) || ! taxonomy_exists( 'product_cat' ) ) return $data;
    $map = array(
        'wd_product_categories' => array( 'wsc-directory-source', '[wsc_category_directory]' ),
        'wp-widget-woocommerce_product_categories' => array( 'wsc-search-source', '[wsc_category_search]' ),
    );
    $prepare = static function ( &$nodes ) use ( &$prepare, $map ) {
        foreach ( $nodes as &$node ) {
            $rule = $map[ $node['widgetType'] ?? '' ] ?? null;
            if ( $rule && in_array( $rule[0], explode( ' ', $node['settings']['_css_classes'] ?? '' ), true ) ) {
                $node['widgetType'] = 'shortcode';
                $node['settings']['shortcode'] = $rule[1];
            }
            if ( ! empty( $node['elements'] ) ) $prepare( $node['elements'] );
        }
    };
    foreach ( $data as &$root ) {
        if ( in_array( 'wsc-catalog', explode( ' ', $root['settings']['css_classes'] ?? '' ), true ) && ! empty( $root['elements'] ) ) $prepare( $root['elements'] );
    }
    return $data;
} );
