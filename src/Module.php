<?php
namespace TLDers\ThemeCore;

use TLDers\Core\Features;
use TLDers\Core\Module as Base;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public const DEMO_META = '_tlders_demo';

	public function slug(): string {
		return 'setup';
	}

	public function name(): string {
		return 'TLDers Theme Core';
	}

	public function version(): string {
		return '0.2.0';
	}

	public function description(): string {
		return __( 'Setup wizard, brand settings, starter pages and demo content.', 'tlders-theme-core' );
	}

	protected function menu_title(): string {
		return __( 'Get Started', 'tlders-theme-core' );
	}

	public function free_features(): array {
		return array(
			__( 'Overview of all TLDers plugins', 'tlders-theme-core' ),
			__( 'Brand colours, corner radius and font for every TLDers tool', 'tlders-theme-core' ),
			__( 'Starter pages and a TLDers menu', 'tlders-theme-core' ),
			__( 'Demo content you can remove in one click', 'tlders-theme-core' ),
		);
	}

	public function pro_features(): array {
		return array(
			'setup.designs' => array( 'label' => __( 'Premium page designs', 'tlders-theme-core' ), 'description' => __( 'Landing, review, comparison and deals page layouts, built from blocks and your active TLDers tools.', 'tlders-theme-core' ) ),
			'setup.presets' => array( 'label' => __( 'Brand presets and transfer', 'tlders-theme-core' ), 'description' => __( 'Ready-made colour presets, your own saved presets, and brand settings export and import between sites.', 'tlders-theme-core' ) ),
			'setup.whitelabel' => array( 'label' => __( 'White label', 'tlders-theme-core' ), 'description' => __( 'Your own name and logo instead of TLDers in the WordPress admin.', 'tlders-theme-core' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'accent'      => array( 'type' => 'text', 'label' => __( 'Accent colour', 'tlders-theme-core' ), 'default' => '#2563eb', 'description' => __( 'Buttons and highlights in every TLDers tool. Hex, e.g. #2563eb.', 'tlders-theme-core' ) ),
			'accent_text' => array( 'type' => 'text', 'label' => __( 'Text on accent', 'tlders-theme-core' ), 'default' => '#ffffff' ),
			'radius'      => array( 'type' => 'number', 'label' => __( 'Corner radius (px)', 'tlders-theme-core' ), 'default' => 8, 'min' => 0 ),
			'font'        => array(
				'type'    => 'select',
				'label'   => __( 'Font for TLDers tools', 'tlders-theme-core' ),
				'default' => 'inherit',
				'options' => array(
					'inherit' => __( 'Same as my theme', 'tlders-theme-core' ),
					'system'  => __( 'System UI (fast, no downloads)', 'tlders-theme-core' ),
					'rounded' => __( 'Rounded system font', 'tlders-theme-core' ),
					'serif'   => __( 'Serif', 'tlders-theme-core' ),
				),
			),
		);
	}

	protected function after_sanitize( array $clean ): array {
		foreach ( array( 'accent' => '#2563eb', 'accent_text' => '#ffffff' ) as $k => $def ) {
			$clean[ $k ] = sanitize_hex_color( (string) $clean[ $k ] ) ?: $def;
		}
		$clean['radius'] = min( 32, (int) $clean['radius'] );
		return $clean;
	}

	protected function hooks(): void {
		add_action( 'wp_head', array( $this, 'brand_css' ), 99 );
		add_action( 'admin_post_tlders_setup_pages', array( $this, 'create_pages' ) );
		add_action( 'admin_post_tlders_setup_demo', array( $this, 'import_demo' ) );
		add_action( 'admin_post_tlders_setup_demo_remove', array( $this, 'remove_demo' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	/* ---------------------------------------------------------- Branding */

	public function brand_css_rules(): string {
		$s      = $this->get_settings();
		$fonts  = array(
			'system'  => 'system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif',
			'rounded' => 'ui-rounded,"SF Pro Rounded","Nunito","Segoe UI",system-ui,sans-serif',
			'serif'   => 'ui-serif,Georgia,Cambria,"Times New Roman",serif',
		);
		$accent = sanitize_hex_color( (string) $s['accent'] ) ?: '#2563eb';
		$text   = sanitize_hex_color( (string) $s['accent_text'] ) ?: '#ffffff';
		$radius = max( 0, min( 32, (int) $s['radius'] ) );
		$css    = sprintf( 'body .tlders-tool{--tlders-accent:%1$s;--tlders-accent-text:%2$s;--tlders-radius:%3$dpx}', $accent, $text, $radius );
		if ( isset( $fonts[ $s['font'] ] ) ) {
			$css .= 'body .tlders-tool{font-family:' . $fonts[ $s['font'] ] . '}';
		}
		return $css;
	}

	public function brand_css(): void {
		echo '<style id="tlders-brand">' . $this->brand_css_rules() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- built from sanitized colours and integers.
	}

	/* ------------------------------------------------------ Starter pages */

	/** @return array{created:int, existing:int} */
	public function make_pages( bool $front = false ): array {
		$created = 0;
		$exists  = 0;
		$items   = array();
		foreach ( Suite::plugins() as $slug => [ $name, $title, $page_slug, $content ] ) {
			if ( '' === $title || ! Suite::active( $slug ) ) {
				continue;
			}
			$page = get_page_by_path( $page_slug );
			if ( $page ) {
				++$exists;
				$items[ $page->ID ] = $title;
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_name'    => $page_slug,
					'post_content' => '<!-- wp:shortcode -->' . $content . '<!-- /wp:shortcode -->',
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_tlders_starter', $slug );
				$items[ $id ] = $title;
				++$created;
			}
		}

		// A classic menu with the starter pages (themes with menu locations can assign it).
		if ( $items && function_exists( 'wp_create_nav_menu' ) ) {
			$menu = wp_get_nav_menu_object( 'TLDers' );
			$menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( 'TLDers' );
			if ( $menu_id > 0 ) {
				$in_menu = array_map( static fn( $i ) => (int) $i->object_id, (array) wp_get_nav_menu_items( $menu_id ) );
				foreach ( $items as $page_id => $title ) {
					if ( ! in_array( (int) $page_id, $in_menu, true ) ) {
						wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-object-id' => $page_id, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-title' => $title ) );
					}
				}
			}
		}

		if ( $front ) {
			$home = get_page_by_path( 'best-web-hosting' ) ?: get_page_by_path( 'whois-lookup' );
			if ( $home ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $home->ID );
			}
		}
		return array( 'created' => $created, 'existing' => $exists );
	}

	public function create_pages(): void {
		check_admin_referer( 'tlders_setup_pages' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tlders-theme-core' ) );
		}
		$r = $this->make_pages( ! empty( $_POST['front'] ) );
		$this->back( array( 'tlders_msg' => 'pages', 'n' => $r['created'], 'e' => $r['existing'] ) );
	}

	/* ------------------------------------------------------- Demo content */

	private function demo_post( string $type, string $title, array $meta, string $content = '', string $status = 'publish' ): int {
		if ( ! post_type_exists( $type ) ) {
			return 0;
		}
		$id = wp_insert_post( array( 'post_type' => $type, 'post_status' => $status, 'post_title' => $title, 'post_content' => $content, 'post_excerpt' => wp_trim_words( $content, 20 ) ) );
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, self::DEMO_META, 1 );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		return (int) $id;
	}

	/** @return int Number of demo items created. */
	public function make_demo(): int {
		if ( $this->demo_ids() ) {
			return 0; // Already imported.
		}
		$n     = 0;
		$hosts = array();
		$h     = '_tlders_host_';
		foreach ( array(
			array( 'Northwind Hosting', 'shared', array( 'price_from' => 2.95, 'price_renewal' => 9.99, 'money_back_days' => 30, 'free_domain' => 1, 'free_ssl' => 1, 'rating' => 4.5, 'uptime_guarantee' => '99.9%', 'storage' => '50 GB SSD', 'website' => 'https://example.com/northwind', 'support' => '24/7 chat', 'coupon' => 'DEMO20', 'coupon_text' => 'Extra 20% off' ) ),
			array( 'BlueRiver Cloud', 'cloud', array( 'price_from' => 6, 'price_renewal' => 6, 'money_back_days' => 14, 'free_ssl' => 1, 'rating' => 4.2, 'uptime_guarantee' => '99.99%', 'storage' => '80 GB NVMe', 'website' => 'https://example.com/blueriver', 'support' => 'Tickets' ) ),
			array( 'Acme Web', 'wordpress', array( 'price_from' => 9.5, 'price_renewal' => 14, 'money_back_days' => 45, 'free_domain' => 1, 'free_ssl' => 1, 'free_migration' => 1, 'rating' => 4.7, 'storage' => '20 GB SSD', 'website' => 'https://example.com/acme', 'support' => '24/7 chat, phone' ) ),
		) as [ $name, $type, $meta ] ) {
			$id = $this->demo_post( 'tlders_host', $name, array_combine( array_map( static fn( $k ) => '_tlders_host_' . $k, array_keys( $meta ) ), $meta ), $name . ' is a sample hosting provider created by TLDers Theme Core. Replace it with real providers.' );
			if ( $id ) {
				if ( taxonomy_exists( 'tlders_host_type' ) ) {
					wp_set_object_terms( $id, array( $type ), 'tlders_host_type' );
				}
				$hosts[] = $id;
				++$n;
			}
		}
		$d = '_tlders_deal_';
		$n += (int) (bool) $this->demo_post( 'tlders_hosting_deal', 'Northwind: 70% off shared hosting', array( $d . 'provider' => $hosts[0] ?? '', $d . 'discount' => '70% off', $d . 'coupon' => 'DEMO70', $d . 'merchant_url' => 'https://example.com/northwind', $d . 'expires' => gmdate( 'Y-m-d', strtotime( '+30 days' ) ) ) );
		$n += (int) (bool) $this->demo_post( 'tlders_domain_deal', '.com domains for $5.99', array( $d . 'merchant' => 'Example Registrar', $d . 'merchant_url' => 'https://example.com/registrar', $d . 'tlds' => 'com', $d . 'deal_type' => 'registration', $d . 'deal_price' => 5.99, $d . 'regular_price' => 12.99, $d . 'period' => 'yr', $d . 'coupon' => 'DOTCOM' ) );
		$n += (int) (bool) $this->demo_post( 'tlders_software_deal', 'Lifetime SEO toolkit', array( $d . 'merchant' => 'Example Apps', $d . 'merchant_url' => 'https://example.com/apps', $d . 'category' => 'saas', $d . 'lifetime' => 1, $d . 'deal_price' => 49, $d . 'regular_price' => 399 ) );
		$n += (int) (bool) $this->demo_post( 'tlders_datacenter', 'Northwind Amsterdam', array( '_tlders_dc_provider' => $hosts[0] ?? '', '_tlders_dc_city' => 'Amsterdam', '_tlders_dc_country' => 'Netherlands', '_tlders_dc_region' => 'europe', '_tlders_dc_lat' => 52.37, '_tlders_dc_lng' => 4.9, '_tlders_dc_tier' => 'III' ) );
		$n += (int) (bool) $this->demo_post( 'tlders_datacenter', 'BlueRiver Ashburn', array( '_tlders_dc_provider' => $hosts[1] ?? '', '_tlders_dc_city' => 'Ashburn', '_tlders_dc_country' => 'United States', '_tlders_dc_region' => 'north-america', '_tlders_dc_lat' => 39.04, '_tlders_dc_lng' => -77.49, '_tlders_dc_tier' => 'IV' ) );
		$n += (int) (bool) $this->demo_post( 'tlders_listing', 'samplebrand.com', array( '_tlders_mk_price' => 2500, '_tlders_mk_min_offer' => 800, '_tlders_mk_status' => 'available' ), 'A short, brandable .com, created as demo content.' );
		// The banner stays a draft so demo content never shows up site-wide by surprise.
		$n += (int) (bool) $this->demo_post( 'tlders_banner', 'Demo announcement bar', array( '_tlders_bn_placement' => 'bar_top', '_tlders_bn_message' => '<strong>Demo:</strong> this is a TLDers announcement bar.', '_tlders_bn_cta_text' => 'Learn more', '_tlders_bn_cta_url' => home_url( '/' ), '_tlders_bn_sponsored' => 'no' ), '', 'draft' );
		return $n;
	}

	public function demo_ids(): array {
		// Every post type explicitly: 'any' skips non-public types (data centers, banners…).
		return get_posts( array( 'post_type' => array_values( get_post_types() ), 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => 500, 'fields' => 'ids', 'meta_key' => self::DEMO_META, 'meta_value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	public function import_demo(): void {
		check_admin_referer( 'tlders_setup_demo' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tlders-theme-core' ) );
		}
		$this->back( array( 'tlders_msg' => 'demo', 'n' => $this->make_demo() ) );
	}

	public function remove_demo(): void {
		check_admin_referer( 'tlders_setup_demo_remove' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tlders-theme-core' ) );
		}
		$ids = $this->demo_ids();
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		$this->back( array( 'tlders_msg' => 'removed', 'n' => count( $ids ) ) );
	}

	/* --------------------------------------------------------- Admin page */

	private function back( array $args ): void {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=' . $this->page_slug() ) ) );
		exit;
	}

	public function notices(): void {
		$msg = isset( $_GET['tlders_msg'] ) ? sanitize_key( $_GET['tlders_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$n   = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$e   = isset( $_GET['e'] ) ? absint( $_GET['e'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$texts = array(
			/* translators: 1: created, 2: existing */
			'pages'   => sprintf( __( 'Created %1$d pages (%2$d already existed) and added them to the "TLDers" menu.', 'tlders-theme-core' ), $n, $e ),
			/* translators: %d items */
			'demo'    => $n ? sprintf( __( 'Imported %d demo items.', 'tlders-theme-core' ), $n ) : __( 'Demo content is already imported.', 'tlders-theme-core' ),
			/* translators: %d items */
			'removed' => sprintf( __( 'Removed %d demo items.', 'tlders-theme-core' ), $n ),
		);
		if ( isset( $texts[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $msg ] ) . '</p></div>';
		}
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$post = esc_url( admin_url( 'admin-post.php' ) );
		echo '<div class="wrap"><h1>' . esc_html__( 'Get started with TLDers', 'tlders-theme-core' ) . '</h1>';

		// Step 1: plugins.
		$active = 0;
		$rows   = '';
		foreach ( Suite::plugins() as $slug => [ $name ] ) {
			$on      = Suite::active( $slug );
			$active += $on ? 1 : 0;
			$rows   .= sprintf( '<tr><td>%s</td><td>%s</td><td><a href="%s" target="_blank" rel="noopener">%s</a></td></tr>', esc_html( $name ), $on ? '<span style="color:#00a32a">● ' . esc_html__( 'Active', 'tlders-theme-core' ) . '</span>' : '<span style="color:#8c8f94">○ ' . esc_html__( 'Not active', 'tlders-theme-core' ) . '</span>', esc_url( Suite::repo( $slug ) ), esc_html( $slug . '-wordpress' ) );
		}
		/* translators: 1: active, 2: total */
		echo '<h2>1. ' . esc_html( sprintf( __( 'Plugins (%1$d of %2$d active)', 'tlders-theme-core' ), $active, count( Suite::plugins() ) ) ) . '</h2>';
		echo '<details><summary>' . esc_html__( 'Show all TLDers plugins', 'tlders-theme-core' ) . '</summary><table class="widefat striped" style="max-width:760px;margin-top:.5em"><tbody>' . $rows . '</tbody></table></details>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.

		// Step 2: brand.
		echo '<h2>2. ' . esc_html__( 'Brand', 'tlders-theme-core' ) . '</h2><form method="post" action="options.php">';
		settings_fields( $this->page_slug() );
		do_settings_sections( $this->page_slug() );
		submit_button( __( 'Save brand settings', 'tlders-theme-core' ) );
		echo '</form>';

		// Step 3: pages.
		echo '<h2>3. ' . esc_html__( 'Starter pages', 'tlders-theme-core' ) . '</h2><p>' . esc_html__( 'Creates a page for each active tool (WHOIS lookup, hosting directory, deals, calculator, status…) and a "TLDers" menu. Existing pages are kept.', 'tlders-theme-core' ) . '</p>';
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="tlders_setup_pages">%s<label><input type="checkbox" name="front" value="1"> %s</label> %s</form>', $post, wp_nonce_field( 'tlders_setup_pages', '_wpnonce', true, false ), esc_html__( 'Use the hosting directory (or WHOIS lookup) as my front page', 'tlders-theme-core' ), get_submit_button( __( 'Create starter pages', 'tlders-theme-core' ), 'secondary', 'submit', false ) ); // phpcs:ignore WordPress.Security.EscapeOutput

		// Step 4: demo content.
		$demo = count( $this->demo_ids() );
		echo '<h2>4. ' . esc_html__( 'Demo content', 'tlders-theme-core' ) . '</h2><p>' . esc_html__( 'Sample hosting providers, deals, data centers, a domain listing and a (draft) banner, so you can see every tool working. All of it can be removed in one click.', 'tlders-theme-core' ) . '</p>';
		if ( $demo ) {
			/* translators: %d items */
			printf( '<form method="post" action="%s"><input type="hidden" name="action" value="tlders_setup_demo_remove">%s<p>%s %s</p></form>', $post, wp_nonce_field( 'tlders_setup_demo_remove', '_wpnonce', true, false ), esc_html( sprintf( _n( '%d demo item is on this site.', '%d demo items are on this site.', $demo, 'tlders-theme-core' ), $demo ) ), get_submit_button( __( 'Remove demo content', 'tlders-theme-core' ), 'delete', 'submit', false ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			printf( '<form method="post" action="%s"><input type="hidden" name="action" value="tlders_setup_demo">%s%s</form>', $post, wp_nonce_field( 'tlders_setup_demo', '_wpnonce', true, false ), get_submit_button( __( 'Import demo content', 'tlders-theme-core' ), 'secondary', 'submit', false ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		/** TLDers Pro adds page designs, brand presets and white label here. */
		do_action( 'tlders_setup_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo Features::locked( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in locked().
			}
		}
		echo '</div>';
	}
}
