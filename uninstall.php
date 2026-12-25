<?php
/**
 * Uninstall routine for Taza Makani Lookup & Dubai Rent Cheques.
 *
 * This plugin does not create database tables or store user telemetry.
 * Any future options registered under the taza_makani_ prefix are cleaned here.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'taza_makani_settings' );
