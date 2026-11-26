<?php
/**
 * Plugin Name: WP Share Bar
 * Description: Adds a row of social share buttons (LinkedIn, Facebook, X, WhatsApp, email, copy link) to the top and bottom of every blog post, including new ones (events and other types via a filter). No tracking, no external scripts.
 * Version: 1.1.1
 * Author: SmartSite.ie
 * License: GPL-2.0-or-later
 * Text Domain: wp-share-bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WP_Share_Bar {

	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Styles go in the page head and the copy script in the footer, so they load even when a theme
	 * runs the_content more than once or throws one copy away.
	 */
	public static function enqueue() {
		if ( is_admin() || ! is_singular( self::post_types() ) ) {
			return;
		}
		wp_register_style( 'wp-share-bar', false, array(), '1.1.1' );
		wp_enqueue_style( 'wp-share-bar' );
		wp_add_inline_style( 'wp-share-bar', self::css() );
		wp_register_script( 'wp-share-bar', false, array(), '1.1.1', true );
		wp_enqueue_script( 'wp-share-bar' );
		wp_add_inline_script( 'wp-share-bar', self::js() );
	}

	/**
	 * Post types that get the bar: blog posts by default. Add more (for example "event") with the
	 * wp_share_bar_post_types filter; many event themes already show their own share icons.
	 */
	private static function post_types() {
		$types = array( 'post' );
		return (array) apply_filters( 'wp_share_bar_post_types', $types );
	}

	/** Only on the main single post or event, never in feeds, excerpts or other loops. */
	private static function applies( $content ) {
		if ( is_admin() || is_feed() || ! is_singular( self::post_types() ) || ! in_the_loop() || ! is_main_query() ) {
			return false;
		}
		// Posts that already carry a hand-made bar are left alone.
		if ( false !== strpos( $content, 'data-ss-share' ) ) {
			return false;
		}
		return (bool) apply_filters( 'wp_share_bar_enabled', true, get_the_ID() );
	}

	public static function filter_content( $content ) {
		if ( ! self::applies( $content ) ) {
			return $content;
		}
		if ( 'event' === get_post_type() ) {
			$top    = self::bar( __( 'Share this event', 'wp-share-bar' ) );
			$bottom = self::bar( __( 'Know someone who would enjoy this? Share it', 'wp-share-bar' ) );
		} else {
			$top    = self::bar( __( 'Share this article', 'wp-share-bar' ) );
			$bottom = self::bar( __( 'Enjoyed this? Share it', 'wp-share-bar' ) );
		}
		return $top . $content . $bottom;
	}

	private static function icon( $name ) {
		$i = array(
			'linkedin' => '<svg class="f" width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="9" width="4" height="12"/><circle cx="5" cy="5" r="2.2"/><path d="M10 9h3.8v1.8c.7-1.3 2.1-2.1 3.9-2.1 3.4 0 4.3 2.2 4.3 5.3V21h-4v-6c0-1.4-.4-2.4-1.8-2.4-1.5 0-2.2 1-2.2 2.5V21h-4z"/></svg>',
			'facebook' => '<svg class="f" width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 8V6.5c0-.8.3-1.2 1.3-1.2H17V2h-2.7C11.5 2 10 3.7 10 6.2V8H7.5v3.3H10V22h4V11.3h2.7L17 8z"/></svg>',
			'x'        => '<svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 4l16 16"/><path d="M20 4L4 20"/></svg>',
			'whatsapp' => '<svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5z"/><path d="M9 9c0 3 3 6 6 6l1.2-1.5-2-1-1 .7c-.8-.4-1.5-1.1-1.9-1.9l.7-1-1-2z"/></svg>',
			'email'    => '<svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>',
			'link'     => '<svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>',
		);
		return $i[ $name ];
	}

	private static function bar( $label ) {
		$url   = rawurlencode( get_permalink() );
		$title = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ) );
		$links = array(
			array( 'li', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url, 'linkedin', true ),
			array( 'fb', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $url, 'facebook', true ),
			array( 'xx', 'X', 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title, 'x', true ),
			array( 'wa', 'WhatsApp', 'https://wa.me/?text=' . $title . '%20' . $url, 'whatsapp', true ),
			array( 'em', 'Email', 'mailto:?subject=' . $title . '&body=' . $url, 'email', false ),
		);
		$out  = '<div class="ss-share" data-ss-share-auto><span class="lbl">' . esc_html( $label ) . '</span><div class="btns">';
		foreach ( $links as $l ) {
			$out .= '<a class="' . esc_attr( $l[0] ) . '" href="' . esc_url( $l[2] ) . '"' . ( $l[4] ? ' target="_blank" rel="noopener noreferrer"' : '' ) . ' aria-label="' . esc_attr( sprintf( /* translators: %s network name */ __( 'Share on %s', 'wp-share-bar' ), $l[1] ) ) . '" title="' . esc_attr( $l[1] ) . '">' . self::icon( $l[3] ) . '</a>';
		}
		$out .= '<button class="cp" type="button" data-copy="' . esc_url( get_permalink() ) . '" aria-label="' . esc_attr__( 'Copy link', 'wp-share-bar' ) . '" title="' . esc_attr__( 'Copy link', 'wp-share-bar' ) . '">' . self::icon( 'link' ) . '</button>';
		$out .= '</div><span class="msg" aria-live="polite"></span></div>';
		return $out;
	}

	private static function css() {
		$css = '.ss-share{--ssb-bg:#0b1d33;--ssb-border:rgba(255,255,255,.1);--ssb-label:#19b8d8;--ssb-btn-bg:rgba(255,255,255,.06);--ssb-btn-border:rgba(255,255,255,.18);--ssb-btn-color:#fff;--ssb-accent:#19b8d8;--ssb-accent-text:#061426;--ssb-copy:#3b8df0;--ssb-msg:#7fdcf0;'
			. 'display:flex;flex-wrap:wrap;align-items:center;gap:12px 14px;margin:8px 0 28px;padding:14px 18px;background:var(--ssb-bg);border:1px solid var(--ssb-border);border-radius:16px}'
			. '.ss-share .lbl{font-weight:800;font-size:.8rem;letter-spacing:.1em;text-transform:uppercase;color:var(--ssb-label);margin-right:4px}'
			. '.ss-share .btns{display:flex;flex-wrap:wrap;gap:10px}'
			. '.ss-share a,.ss-share button{width:44px;height:44px;border-radius:50%;border:1px solid var(--ssb-btn-border);background:var(--ssb-btn-bg);color:var(--ssb-btn-color);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;text-decoration:none!important;padding:0;transition:transform .15s,background .15s,border-color .15s}'
			. '.ss-share svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}'
			. '.ss-share svg.f{fill:currentColor;stroke:none}'
			. '.ss-share a:hover,.ss-share button:hover,.ss-share a:focus-visible,.ss-share button:focus-visible{transform:translateY(-2px);color:#fff}'
			. '.ss-share .li:hover{background:#0a66c2;border-color:#0a66c2}.ss-share .fb:hover{background:#1877f2;border-color:#1877f2}'
			. '.ss-share .xx:hover{background:#000;border-color:#555}.ss-share .wa:hover{background:#25d366;border-color:#25d366}'
			. '.ss-share .em:hover{background:var(--ssb-accent);border-color:var(--ssb-accent);color:var(--ssb-accent-text)}.ss-share .cp:hover{background:var(--ssb-copy);border-color:var(--ssb-copy)}'
			. '.ss-share .msg{font-size:.82rem;color:var(--ssb-msg);min-width:80px}'
			. '@media(max-width:520px){.ss-share{padding:12px}.ss-share a,.ss-share button{width:42px;height:42px}}';
		return $css;
	}

	private static function js() {
		return '(function(){document.addEventListener("click",function(e){var b=e.target.closest("[data-copy]");if(!b)return;var url=b.getAttribute("data-copy"),box=b.closest(".ss-share"),msg=box&&box.querySelector(".msg");'
			. 'var done=function(){if(msg){msg.textContent="Link copied";setTimeout(function(){msg.textContent=""},2200)}};'
			. 'if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(url).then(done,function(){window.prompt("Copy this link",url)})}else{window.prompt("Copy this link",url)}});})();';
	}
}

WP_Share_Bar::init();
