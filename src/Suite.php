<?php
namespace TLDers\ThemeCore;

defined( 'ABSPATH' ) || exit;

/**
 * The TLDers plugin suite: names, repos and the starter page each plugin provides.
 */
final class Suite {

	public const GITHUB = 'https://github.com/tlderscom/';

	/** slug => [ name, starter page title, page slug, page content (shortcodes) ] */
	public static function plugins(): array {
		return apply_filters(
			'tlders_suite_plugins',
			array(
				'tlders-core'                  => array( 'TLDers Core', '', '', '' ),
				'tlders-whois-rdap'            => array( 'WHOIS & RDAP Lookup', __( 'WHOIS Lookup', 'tlders-theme-core' ), 'whois-lookup', '[tlders_whois]' ),
				'tlders-domain-name-generator' => array( 'Domain Name Generator', __( 'Domain Name Generator', 'tlders-theme-core' ), 'domain-name-generator', '[tlders_name_generator]' ),
				'tlders-dns-manager'           => array( 'DNS Manager', __( 'DNS Lookup', 'tlders-theme-core' ), 'dns-lookup', "[tlders_dns_lookup]\n\n[tlders_dns_propagation]" ),
				'tlders-ssl-checker'           => array( 'SSL Checker', __( 'SSL Checker', 'tlders-theme-core' ), 'ssl-checker', '[tlders_ssl_checker]' ),
				'tlders-domain-deals'          => array( 'Domain Deals', __( 'Domain Deals', 'tlders-theme-core' ), 'domain-coupons', "[tlders_disclosure]\n\n[tlders_domain_deals]" ),
				'tlders-domain-portfolio'      => array( 'Domain Portfolio Manager', '', '', '' ),
				'tlders-domain-marketplace'    => array( 'Domain Marketplace', __( 'Sell Your Domain', 'tlders-theme-core' ), 'sell-your-domain', '[tlders_submit_domain]' ),
				'tlders-hosting-affiliates'    => array( 'Hosting Affiliates', __( 'Best Web Hosting', 'tlders-theme-core' ), 'best-web-hosting', "[tlders_disclosure]\n\n[tlders_hosts]" ),
				'tlders-hosting-deals'         => array( 'Hosting Deals & Coupons', __( 'Hosting Coupons', 'tlders-theme-core' ), 'hosting-coupons', "[tlders_disclosure]\n\n[tlders_hosting_deals]" ),
				'tlders-hosting-comparison'    => array( 'Hosting Comparison', __( 'Compare Web Hosts', 'tlders-theme-core' ), 'compare-web-hosting', '[tlders_compare_tool]' ),
				'tlders-hosting-reviews'       => array( 'Hosting Reviews', __( 'Hosting Reviews', 'tlders-theme-core' ), 'hosting-reviews', '[tlders_review_table]' ),
				'tlders-uptime-monitor'        => array( 'Uptime Monitor', __( 'Status', 'tlders-theme-core' ), 'status', '[tlders_status]' ),
				'tlders-website-migration'     => array( 'Website Migration', __( 'Website Migration Checklist', 'tlders-theme-core' ), 'website-migration', "[tlders_migration_check]\n\n[tlders_migration_checklist]" ),
				'tlders-server-finder'         => array( 'Server Finder', __( 'Data Center Finder', 'tlders-theme-core' ), 'data-centers', "[tlders_server_finder]\n\n[tlders_datacenters]" ),
				'tlders-hosting-calculator'    => array( 'Hosting Calculator', __( 'Hosting Calculator', 'tlders-theme-core' ), 'hosting-calculator', '[tlders_hosting_calculator]' ),
				'tlders-affiliate-links'       => array( 'Affiliate Link Manager', '', '', '' ),
				'tlders-promo-banners'         => array( 'Promo Banners', '', '', '' ),
				'tlders-affiliate-disclosure'  => array( 'Affiliate Disclosure', __( 'Affiliate Disclosure', 'tlders-theme-core' ), 'affiliate-disclosure', '[tlders_disclosure]' ),
				'tlders-price-tracker'         => array( 'Price Tracker', '', '', '' ),
				'tlders-software-deals'        => array( 'Software Deals', __( 'Software Deals', 'tlders-theme-core' ), 'software-deals-coupons', "[tlders_disclosure]\n\n[tlders_software_deals]" ),
				'tlders-theme-core'            => array( 'Theme Core', '', '', '' ),
				'tlders-blocks'                => array( 'Blocks', '', '', '' ),
				'tlders-analytics'             => array( 'Analytics', '', '', '' ),
				'tlders-license-manager'       => array( 'License Manager', '', '', '' ),
				'tlders-wp-toolkit'            => array( 'WordPress Toolkit', '', '', '' ),
				'tlders-web-tools'             => array( 'Web Tools', __( 'Web Tools', 'tlders-theme-core' ), 'web-tools', "[tlders_my_ip]\n\n[tlders_ip_lookup]\n\n[tlders_http_headers]" ),
				'tlders-product-comparison'    => array( 'Product Comparison', '', '', '' ),
			)
		);
	}

	public static function active( string $slug ): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( $slug . '/' . $slug . '.php' );
	}

	public static function repo( string $slug ): string {
		return self::GITHUB . $slug . '-wordpress';
	}
}
