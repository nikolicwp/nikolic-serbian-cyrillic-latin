<?php
/**
 * Rate limit for the public endpoints (converter, text added by scripts).
 *
 * Counts requests per minute in the fastest store available: a persistent object cache (Redis,
 * Memcached) or APCu, per visitor and for the whole site. Without either, only the whole site is
 * counted, in one option that holds the minute and the count.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rate limiter.
 */
class NWP_Pismo_Rate {

	/**
	 * Count one request; false when the visitor is over the limit for this minute.
	 *
	 * @param string $bucket Endpoint name.
	 * @param int    $limit  Requests per minute.
	 * @return bool
	 */
	public static function allow( $bucket, $limit ) {
		$minute = gmdate( 'YmdHi' );
		// A ceiling for the whole site: a flood from many addresses cannot keep the server busy.
		$per_site = self::count( 'nwp_pismo_' . $bucket . '_all_' . $minute ) <= self::site_factor() * $limit;
		// Per visitor only in a fast store: in the options table every new address would be a new row.
		if ( ! self::fast() ) {
			return $per_site;
		}
		// Many visitors behind one proxy address still get served.
		return self::count( 'nwp_pismo_' . $bucket . '_' . md5( self::client_ip() . $minute ) ) <= $limit && $per_site;
	}

	/**
	 * Charge the characters a request wants converted against a per-minute budget; false when the
	 * visitor or the whole site is over it. Requests are cheap to count but the conversion is not,
	 * so the budget is what keeps a flood of long texts from eating the CPU.
	 *
	 * @param string $bucket  Endpoint name.
	 * @param int    $chars   Characters in this request.
	 * @param int    $visitor Characters per minute per visitor.
	 * @return bool
	 */
	public static function charge( $bucket, $chars, $visitor ) {
		$minute = gmdate( 'YmdHi' );
		$chars  = max( 1, (int) $chars );
		$site   = self::count( 'nwp_pismo_' . $bucket . '_call_' . $minute, $chars ) <= self::site_factor() * $visitor;
		if ( ! self::fast() ) {
			return $site;
		}
		return self::count( 'nwp_pismo_' . $bucket . '_c_' . md5( self::client_ip() . $minute ), $chars ) <= $visitor && $site;
	}

	/**
	 * Is a fast store there (a persistent object cache or APCu)? Without one the counters live in
	 * the options table, and there only the counters of the whole site are kept.
	 *
	 * @return bool
	 */
	public static function fast() {
		return wp_using_ext_object_cache() || ( function_exists( 'apcu_inc' ) && function_exists( 'apcu_enabled' ) && apcu_enabled() );
	}

	/**
	 * How many times the per-visitor limit the whole site may use in a minute: 10 with a fast store,
	 * 3 without one, where the site limit is the only one and a single visitor could otherwise use it up.
	 *
	 * @return int
	 */
	protected static function site_factor() {
		/**
		 * Filters the site-wide multiplier of the per-visitor limits (10 with a fast store, else 3).
		 *
		 * @param int  $factor Multiplier.
		 * @param bool $fast   A persistent object cache or APCu is there.
		 */
		return max( 1, (int) apply_filters( 'nwp_pismo_rate_site_factor', self::fast() ? 10 : 3, self::fast() ) );
	}

	/**
	 * The visitor's address. Behind Cloudflare the real address comes in CF-Connecting-IP (the
	 * REMOTE_ADDR is Cloudflare's own); other proxies can be handled with the filter.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		// The header is trusted only when the request really comes from Cloudflare; anyone else could
		// send a fresh "address" with every request and never hit the limit.
		if ( isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && self::from_cloudflare( $ip ) && filter_var( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ), FILTER_VALIDATE_IP ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		}
		/**
		 * Filters the visitor address used for rate limiting (e.g. X-Forwarded-For behind a trusted proxy).
		 *
		 * @param string $ip Address.
		 */
		return (string) apply_filters( 'nwp_pismo_client_ip', $ip );
	}

	/**
	 * Cloudflare's published address ranges (cloudflare.com/ips).
	 */
	const CLOUDFLARE_RANGES = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);

	/**
	 * Is the connecting address one of Cloudflare's?
	 *
	 * @param string $ip REMOTE_ADDR.
	 * @return bool
	 */
	public static function from_cloudflare( $ip ) {
		/**
		 * Filters whether the proxy headers are trusted for this connection (true behind a proxy of your own).
		 *
		 * @param bool|null $trusted null = decide by Cloudflare's ranges.
		 * @param string    $ip      REMOTE_ADDR.
		 */
		$trusted = apply_filters( 'nwp_pismo_trusted_proxy', null, $ip );
		if ( null !== $trusted ) {
			return (bool) $trusted;
		}
		$bin = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $bin ) {
			return false;
		}
		foreach ( self::CLOUDFLARE_RANGES as $range ) {
			list( $net, $bits ) = explode( '/', $range );
			$nbin               = inet_pton( $net );
			if ( strlen( $nbin ) !== strlen( $bin ) ) {
				continue;
			}
			$bytes = intdiv( (int) $bits, 8 );
			$rest  = (int) $bits % 8;
			if ( substr( $bin, 0, $bytes ) !== substr( $nbin, 0, $bytes ) ) {
				continue;
			}
			if ( 0 === $rest || ( ( ord( $bin[ $bytes ] ) ^ ord( $nbin[ $bytes ] ) ) & ( 0xFF << ( 8 - $rest ) ) ) === 0 ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Increment a per-minute counter and return the new value.
	 *
	 * @param string $key Counter key; it ends with the minute (…_YYYYmmddHHii).
	 * @param int    $by  Increment.
	 * @return int
	 */
	protected static function count( $key, $by = 1 ) {
		$by = max( 1, (int) $by );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_add( $key, 0, 'nwp_pismo_rate', 2 * MINUTE_IN_SECONDS );
			return (int) wp_cache_incr( $key, $by, 'nwp_pismo_rate' );
		}
		if ( self::fast() ) {
			apcu_add( $key, 0, 2 * MINUTE_IN_SECONDS );
			return (int) apcu_inc( $key, $by );
		}
		// One option per counter, holding the minute and the count: no new row every minute.
		$minute = substr( $key, -12 );
		$name   = substr( $key, 0, -13 );
		$saved  = get_option( $name );
		$n      = ( is_array( $saved ) && isset( $saved['m'], $saved['n'] ) && $minute === $saved['m'] ? (int) $saved['n'] : 0 ) + $by;
		update_option(
			$name,
			array(
				'm' => $minute,
				'n' => $n,
			),
			false
		);
		return $n;
	}
}
