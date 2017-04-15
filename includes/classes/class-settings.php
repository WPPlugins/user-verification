<?php

/*
* @Author 		pickplugins
* Copyright: 	2015 pickplugins
*/

if ( ! defined('ABSPATH')) exit;  // if direct access 


class class_uv_settings  {
	
	public function __construct(){

		add_action( 'admin_menu', array( $this, 'admin_menu' ), 12 );
    }
	
	public function admin_menu() {
		
		add_menu_page( __( 'Email Templates', UV_TEXTDOMAIN ), __( 'User Verification', UV_TEXTDOMAIN ), 'manage_options', 'email_template', array( $this, 'email_template' ),'dashicons-hammer',72);	
		
		//add_submenu_page( 'uv-settings', __( 'Email Templates', UV_TEXTDOMAIN ), __( 'Email Templates', UV_TEXTDOMAIN ), 'manage_options', 'email-template', array( $this, 'email_template' ) );			
		
	}
	
	public function settings(){
		
		include( UV_PLUGIN_DIR. 'includes/menus/settings.php' ); 
	}	
	
	public function email_template(){
		
		include( UV_PLUGIN_DIR. 'includes/menus/email-templates.php' );
	}	
	
	
} new class_uv_settings();

