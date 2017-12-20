<?php

/*
* @Author 		pickplugins
* Copyright: 	2015 pickplugins
*/

if ( ! defined('ABSPATH')) exit;  // if direct access 


class class_column_users{
	
	public function __construct(){

		add_filter( 'manage_users_custom_column', array( $this, 'manage_users_custom_column_function' ), 10, 3 );
		add_filter( 'manage_users_columns', array( $this, 'manage_users_columns_function' ) );
    }
	
	public function manage_users_columns_function( $columns ) {
		
		$new_columns 	= array();
		$count 			= 0;
		
		foreach( $columns as $column_key => $column_title ){ $count++;
			
			if( $count == 3 ) $new_columns[ 'uv' ] = __('Verfication Status', UV_TEXTDOMAIN);
			else $new_columns[ $column_key ] = $column_title;
		}
		
		return $new_columns;
    }
	
	public function manage_users_custom_column_function( $val, $column_name, $user_id ) {
		
		ob_start();
		
		$super_admins	= get_super_admins();
		$this_user		= get_user_by( 'id', $user_id );
	
		if( $column_name == 'uv'  ) {
			// && ! in_array( $this_user->user_login, $super_admins )
			
			$user_activation_status = get_user_meta( $user_id, 'user_activation_status', true );
			$user_activation_status = empty( $user_activation_status ) ? 0 : $user_activation_status;
			$uv_status 				= $user_activation_status == 1 ? __('Approved', UV_TEXTDOMAIN) : __('Pending approval', UV_TEXTDOMAIN);
							
			echo "<div class='uv_status'>$uv_status</div>";
			echo "<div class='row-actions'>";
			echo "<span class='uv_action uv_approve' user_id='$user_id' do='approve'>Approve now</span> | ";
			echo "<span class='uv_action uv_remove_approval' user_id='$user_id' do='remove_approval'>Remove Approval</span>";
			echo "</div>";
		}
		
		return ob_get_clean();
    }


} new class_column_users();

