<?php
/**
 * Plugin Name: PDF Preview Manager
 * Description: Upload a PDF from the WordPress admin and preview it on the frontend.
 * Version: 1.0.0
 * Author: Your Name
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/*
|--------------------------------------------------------------------------
| Plugin Constants
|--------------------------------------------------------------------------
*/

define( 'PPM_PATH', plugin_dir_path( __FILE__ ) );
define( 'PPM_URL', plugin_dir_url( __FILE__ ) );


/*
|--------------------------------------------------------------------------
| Load Plugin Files
|--------------------------------------------------------------------------
*/

require_once PPM_PATH . 'includes/admin.php';
require_once PPM_PATH . 'includes/frontend.php';