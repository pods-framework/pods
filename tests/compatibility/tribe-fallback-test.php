<?php
/**
 * Process-isolated checks for the tribe() fallback.
 *
 * Run from the plugin root:
 * php tests/compatibility/tribe-fallback-test.php
 *
 * Each scenario boots a fresh PHP process so function_exists( 'tribe' ) and
 * class_exists( 'Tribe__Container' ) start clean. No WordPress install is required.
 *
 * @package Pods\Tests
 */

if ( PHP_SAPI !== 'cli' ) {
	fwrite( STDERR, "Run this test from the CLI.\n" );
	exit( 1 );
}

$scenario = $argv[1] ?? 'all';

if ( 'all' === $scenario ) {
	$scenarios = array(
		'fallback',
		'tribe-already-defined',
		'tribe-container-present',
		'activate',
		'activate-selected',
		'error-scrape',
		'sandbox',
		'activate-action-fired',
		'wp-cli-activate',
		'forward-after-load',
		'min-php-without-tribe',
	);

	$failed = 0;

	foreach ( $scenarios as $name ) {
		$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . escapeshellarg( $name );
		passthru( $command, $status );

		if ( 0 !== $status ) {
			++$failed;
			fwrite( STDERR, "FAIL {$name}\n" );
		} else {
			fwrite( STDOUT, "ok {$name}\n" );
		}
	}

	exit( $failed > 0 ? 1 : 0 );
}

/**
 * Fail the current scenario.
 *
 * @param string $message Failure message.
 *
 * @return void
 */
function tribe_fallback_fail( $message ) {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

$GLOBALS['tribe_fallback_hooks']       = array();
$GLOBALS['tribe_fallback_doing']       = '';
$GLOBALS['tribe_fallback_did']         = array();
$GLOBALS['tribe_fallback_request']     = array();
$GLOBALS['tribe_fallback_wrong']       = array();
$GLOBALS['tribe_fallback_container']   = 'pods-container';
$GLOBALS['tribe_fallback_make_prefix'] = 'pods:';

/**
 * Record a WordPress-style action callback.
 *
 * @param string   $hook     Hook name.
 * @param callable $callback Callback.
 * @param int      $priority Priority.
 *
 * @return void
 */
function add_action( $hook, $callback, $priority = 10 ) {
	$GLOBALS['tribe_fallback_hooks'][ $hook ][ $priority ][] = $callback;
}

/**
 * Report the hook currently running.
 *
 * @param string $hook Hook name.
 *
 * @return bool Whether that hook is running.
 */
function doing_action( $hook ) {
	return $GLOBALS['tribe_fallback_doing'] === $hook;
}

/**
 * Report how many times a hook has run.
 *
 * @param string $hook Hook name.
 *
 * @return int Run count.
 */
function did_action( $hook ) {
	return $GLOBALS['tribe_fallback_did'][ $hook ] ?? 0;
}

/**
 * Read a stubbed request value.
 *
 * @param string|null          $var     Request key.
 * @param string               $type    Source. Only request is used by these tests.
 * @param mixed                $default Default value.
 * @param bool                 $strict  Unused.
 * @param array<string, mixed> $params  Unused.
 *
 * @return mixed Request value or the default.
 */
function pods_v( $var = null, $type = 'get', $default = null, $strict = false, $params = array() ) {
	unset( $type, $strict, $params );

	if ( ! is_string( $var ) || ! array_key_exists( $var, $GLOBALS['tribe_fallback_request'] ) ) {
		return $default;
	}

	return $GLOBALS['tribe_fallback_request'][ $var ];
}

/**
 * Stand in for the Pods container.
 *
 * @param string|null $slug_or_class Binding slug or null for the container.
 *
 * @return string Container marker or a prefixed slug.
 */
function pods_container( $slug_or_class = null ) {
	if ( null === $slug_or_class ) {
		return $GLOBALS['tribe_fallback_container'];
	}

	return $GLOBALS['tribe_fallback_make_prefix'] . $slug_or_class;
}

/**
 * Pass CLI argv through unchanged.
 *
 * @param mixed $value Value to unslash.
 *
 * @return mixed Unchanged value.
 */
function wp_unslash( $value ) {
	return $value;
}

/**
 * Cast a CLI argument to a string.
 *
 * @param mixed $value Raw argument.
 *
 * @return string Sanitized argument.
 */
function sanitize_text_field( $value ) {
	return is_scalar( $value ) ? (string) $value : '';
}

/**
 * Record _doing_it_wrong() calls.
 *
 * @param string $function Function name.
 * @param string $message  Message.
 * @param string $version  Version.
 *
 * @return void
 */
function _doing_it_wrong( $function, $message, $version ) {
	unset( $message, $version );

	$GLOBALS['tribe_fallback_wrong'][] = $function;
}

/**
 * Minimal Tribe container used when a scenario needs TEC to appear mid-request.
 */
class Tribe_Fallback_Test_Container {
	/**
	 * Resolve a binding.
	 *
	 * @param string $slug Binding slug.
	 *
	 * @return string Resolved marker.
	 */
	public function make( $slug ) {
		return 'tec:' . $slug;
	}

	/**
	 * Return the shared container.
	 *
	 * @return self Container instance.
	 */
	public static function init() {
		return new self();
	}
}

define( 'ABSPATH', __DIR__ );

if ( 'tribe-already-defined' === $scenario ) {
	/**
	 * Pre-claimed tribe() used to prove Pods does not replace it.
	 *
	 * @param string|null $slug_or_class Unused.
	 *
	 * @return string Owner marker.
	 */
	function tribe( $slug_or_class = null ) {
		unset( $slug_or_class );

		return 'real-tribe';
	}
}

if ( 'tribe-container-present' === $scenario ) {
	class_alias( Tribe_Fallback_Test_Container::class, 'Tribe__Container' );
}

if ( 'min-php-without-tribe' === $scenario ) {
	/**
	 * Marker that TEC's main file loaded and then bailed before defining tribe().
	 *
	 * @return bool Always true in this scenario.
	 */
	function tribe_is_not_min_php_version() {
		return true;
	}
}

if ( 'activate' === $scenario ) {
	$GLOBALS['tribe_fallback_request']['action'] = 'activate';
}

if ( 'activate-selected' === $scenario ) {
	$GLOBALS['tribe_fallback_request']['action2'] = 'activate-selected';
}

if ( 'error-scrape' === $scenario ) {
	$GLOBALS['tribe_fallback_request']['action'] = 'error_scrape';
}

if ( 'sandbox' === $scenario ) {
	define( 'WP_SANDBOX_SCRAPING', true );
}

if ( 'activate-action-fired' === $scenario ) {
	$GLOBALS['tribe_fallback_did']['activate_plugin'] = 1;
}

if ( 'wp-cli-activate' === $scenario ) {
	define( 'WP_CLI', true );
	$_SERVER['argv'] = array( 'wp', 'plugin', 'activate', 'the-events-calendar' );
}

$GLOBALS['tribe_fallback_doing'] = 'plugins_loaded';

require dirname( __DIR__, 2 ) . '/includes/compatibility.php';

$callbacks = $GLOBALS['tribe_fallback_hooks']['plugins_loaded'][ PHP_INT_MAX ] ?? array();

if ( array() === $callbacks ) {
	tribe_fallback_fail( 'Fallback was not scheduled on plugins_loaded.' );
}

foreach ( $callbacks as $callback ) {
	call_user_func( $callback );
}

$tribe_defined = function_exists( 'tribe' );

switch ( $scenario ) {
	case 'fallback':
		if ( ! $tribe_defined ) {
			tribe_fallback_fail( 'Expected the Pods fallback to define tribe().' );
		}

		if ( 'pods-container' !== tribe() ) {
			tribe_fallback_fail( 'tribe() without a slug should return the Pods container.' );
		}

		if ( 'pods:pods.service' !== tribe( 'pods.service' ) ) {
			tribe_fallback_fail( 'tribe() should resolve through pods_container() when TEC is absent.' );
		}

		if ( array( 'tribe', 'tribe' ) !== $GLOBALS['tribe_fallback_wrong'] ) {
			tribe_fallback_fail( 'Pods 2.x calls should still be marked with _doing_it_wrong().' );
		}
		break;

	case 'tribe-already-defined':
		if ( 'real-tribe' !== tribe( 'cache' ) ) {
			tribe_fallback_fail( 'Pods replaced an existing tribe() function.' );
		}

		if ( array() !== $GLOBALS['tribe_fallback_wrong'] ) {
			tribe_fallback_fail( 'An existing tribe() should not be treated as the Pods fallback.' );
		}
		break;

	case 'tribe-container-present':
	case 'activate':
	case 'activate-selected':
	case 'error-scrape':
	case 'sandbox':
	case 'activate-action-fired':
	case 'wp-cli-activate':
		if ( $tribe_defined ) {
			tribe_fallback_fail( 'Pods defined tribe() during ' . $scenario . '.' );
		}
		break;

	case 'forward-after-load':
		if ( ! $tribe_defined ) {
			tribe_fallback_fail( 'Expected the fallback before TEC is included.' );
		}

		if ( 'pods:cache' !== tribe( 'cache' ) ) {
			tribe_fallback_fail( 'Before TEC loads, tribe() should use the Pods container.' );
		}

		class_alias( Tribe_Fallback_Test_Container::class, 'Tribe__Container' );

		if ( 'tec:cache' !== tribe( 'cache' ) ) {
			tribe_fallback_fail( 'After TEC loads, tribe( \'cache\' ) should use Tribe__Container.' );
		}

		$container = tribe();

		if ( ! $container instanceof Tribe_Fallback_Test_Container ) {
			tribe_fallback_fail( 'tribe() with no slug should return the TEC container after it loads.' );
		}

		if ( array( 'tribe' ) !== $GLOBALS['tribe_fallback_wrong'] ) {
			tribe_fallback_fail( 'Forwarded TEC calls must not raise _doing_it_wrong().' );
		}
		break;

	case 'min-php-without-tribe':
		if ( ! $tribe_defined ) {
			tribe_fallback_fail( 'A bailed TEC load should still leave the Pods 2.x fallback in place.' );
		}

		if ( 'pods-container' !== tribe() ) {
			tribe_fallback_fail( 'The fallback should keep using pods_container() when TEC bails early.' );
		}
		break;

	default:
		tribe_fallback_fail( 'Unknown scenario ' . $scenario );
}

exit( 0 );
