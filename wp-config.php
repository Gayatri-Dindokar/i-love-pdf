<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'i_love_pdf' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '[%%25S;L;G Ownn;lS#)h]zno@o^7u3_qCrZL3ru/UwZ/+o4O=Q$LkX!U+E]VDD<' );
define( 'SECURE_AUTH_KEY',  '3pnY H.J3JC*)}-?)Knors.lq$rB(9Ru>?2R1>%b-,A2#u*pcM4FMGB)H v^^}#Y' );
define( 'LOGGED_IN_KEY',    '2Vd>P7N=n/=7 ECwDmbk^Y`%<[W@?ByNi2F:>)08?pT:|$#=gx2s|O@a|zR/ts#9' );
define( 'NONCE_KEY',        'oE}:PhDA C$K}~H8MAzwvF$xTxlm{; 9Pjx#PedK3pe@qeTH>xTN^CicbqK&Ltc$' );
define( 'AUTH_SALT',        'v9NWJxs|4Ro3B/,$p+Cq1+!}:jHjPzUAA)T=qGdc@:]1E8w|zcSpo}qh9Iz28j[ ' );
define( 'SECURE_AUTH_SALT', 'pv%xoS*bO+kp#^&YN2xIf9N{X25c#i}haJN-OeVGWe1Zdmo|?EEKD{BbR`3c/I8s' );
define( 'LOGGED_IN_SALT',   'W`%X4?tfsxQswkJ1n|86eez$`2+@(=gahH.z&13$e8?zciehB9TOawVy(fk;qM>n' );
define( 'NONCE_SALT',       '5?D.Sg0||eJi/H^LS ]UGAuRkHgEg|%sZF6:Cg=mYjrc C)yF>.j`iB37i5H&Rv`' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */


/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
