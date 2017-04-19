<?php
/*
* @Author 		pickplugins
* Copyright: 	pickplugins.com
*/

if ( ! defined('ABSPATH')) exit;  // if direct access 
	
	
	
	
	function user_verification_reset_email_templates( ) {
		
		if(current_user_can('manage_options')){
			
			delete_option('uv_email_templates_data');
			
			}
		
		
		}	
	
	
	add_action('wp_ajax_user_verification_reset_email_templates', 'user_verification_reset_email_templates');
	add_action('wp_ajax_nopriv_user_verification_reset_email_templates', 'user_verification_reset_email_templates');
	
	
	
	

	function uv_filter_check_activation( ) {
		
		if( isset( $_GET['activation_key'] ) ) $activation_key = $_GET['activation_key'];
		else return;
		
		global $wpdb;
		
		$meta_data	= $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->usermeta WHERE meta_value = %s", $activation_key ) );
		if( empty( $meta_data ) ) {
			
			uv_show_box_key_error();
			return;
		}

		$user_activation_status = get_user_meta( $meta_data->user_id, 'user_activation_status', true ); 
		
		if( $user_activation_status != 0 ) {
			
			uv_show_box_key_expired();
			return;
		}
		
		uv_show_box_finished();
		update_user_meta( $meta_data->user_id, 'user_activation_status', 1 ); 	
	}			 

	add_action( 'wp_footer', 'uv_filter_check_activation', 100 ); 

	
	
	
	
	function uv_filter_resend_activation_link( ) {
		
		if( isset( $_GET['uv_action'] ) ) $uv_action = $_GET['uv_action'];
		else return;
		
		if( isset( $_GET['id'] ) ) $user_id = $_GET['id'];
		else return;
		
		$user_activation_key = md5(uniqid('', true) );
		
		update_user_meta( $user_id, 'user_activation_key', $user_activation_key ); 
		
		$user_data 	= get_userdata( $user_id );
		$link 		= get_site_url().'/?activation_key='.$user_activation_key;
		// $message 	= "<h3>Please verify your account by clicking the link below</h3>";
		// $message   .= "<a href='$link' style='padding:10px 25px; background:#16A05C; color:#fff;font-size:17px;text-decoration:none;'>Activate</a>";
		// $headers 	= array('Content-Type: text/html; charset=UTF-8');
	  
		uv_mail( 
			$user_data->user_email,
			array( 
				'action' 	=> 'email_confirmed',
				'user_id' 	=> $user_id,
				'link'		=> $link
			)
		);
			
			
		// uv_mail( $user_data->user_email, 'Verify Your Account', $message );
		
		uv_show_box_resend_email();
	}			 
	add_action( 'wp_footer', 'uv_filter_resend_activation_link', 101 ); 

	
	
	// Login Check
	add_action( 'authenticate', 'uv_user_authentication', 9999, 3 );
	function uv_user_authentication( $errors, $username, $passwords ) { 
		
		
		
		
		if( isset( $errors->errors['incorrect_password'] ) ) return $errors;
		
		if( ! $username ) return $errors;
		$user = get_user_by( 'email', $username );
		if( empty( $user ) ) $user = get_user_by( 'login', $username );
		if( empty( $user ) ) return $errors;
		
		
		// echo '<pre>';  print_r( $errors ); echo '</pre>';
		// echo '<pre>';  print_r( $user ); echo '</pre>';
		
		$user_activation_status = get_user_meta( $user->ID, 'user_activation_status', true ); 
		
		if( $user_activation_status == 0 && $user->ID != 1 ) {
			
			$resend_link = get_site_url().'?uv_action=resend&id='. $user->ID;
			
			$message = apply_Filters(
				'account_lock_message', 
				sprintf(
					'<strong>%s</strong> %s <a href="%s">%s</a>', 
					'Error:', 
					'Verified your Email first !',
					$resend_link,
					'Resend Verification Email'
				), 
				$username
			);
			
            return new \WP_Error('authentication_failed', $message);
		}		
        return $errors;
    }


	
	
	
	
	
	function uv_mail( $email_to_add = '', $args = array() ) {
		
		if( empty( $email_to_add ) ) return false;
		
		$action 	= isset( $args['action'] ) ? $args['action'] : '';
		$user_id 	= isset( $args['user_id'] ) ? $args['user_id'] : 1;
		$link 		= isset( $args['link'] ) ? $args['link'] : '';
		$user_info 	= get_userdata( $user_id );
		
		//update_option( 'uv_check_data', $action );

		if( empty( $action ) ) return false; 
		
		$parametar_vars = array(
			'{site_name}'			=> get_bloginfo('name'),
			'{site_description}' 	=> get_bloginfo('description'),
			'{site_url}' 			=>  get_bloginfo('url'),						
			// '{site_logo_url}'		=> $logo_url,

			'{user_name}' 			=> $user_info->user_login,						  
			'{user_avatar}' 		=> get_avatar( $user_id, 60 ),
							
			'{ac_activaton_url}'	=> $link
		);
		
		
		$uv_email_templates_data = get_option( 'uv_email_templates_data' );
		if(empty($uv_email_templates_data)){
				
			$class_uv_emails = new class_uv_emails();
			$templates_data = $class_uv_emails->uv_email_templates_data();
		
		} else {

			$class_uv_emails = new class_uv_emails();
			$templates_data = $class_uv_emails->uv_email_templates_data();
				
			$templates_data = array_merge($templates_data, $uv_email_templates_data);
		}
		
		
		$message_data = isset( $templates_data[$action] ) ? $templates_data[$action] : '';
		if( empty( $message_data ) ) return false; 
		
		
		$email_to 			= strtr( $message_data['email_to'], $parametar_vars );	
		$email_subject 		= strtr( $message_data['subject'], $parametar_vars );
		$email_body 		= strtr( $message_data['html'], $parametar_vars );
		$email_from 		= strtr( $message_data['email_from'], $parametar_vars );	
		$email_from_name 	= strtr( $message_data['email_from_name'], $parametar_vars );				
		$enable 			= strtr( $message_data['enable'], $parametar_vars );	
		
		
		//$emails = array();
		//$emails[] = $email_to;
		//$emails[] = $email_to_add;
		
		$headers = "";
		$headers .= "From: ".$email_from_name." <".$email_from."> \r\n";
		$headers .= "Bcc: ".$email_to." \r\n";		
		$headers .= "MIME-Version: 1.0\r\n";
		$headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";

		$attachments = '';	
		
		$status = wp_mail( $email_to_add, $email_subject, $email_body, $headers, $attachments );
		
		//$status = wp_mail($email_to, $subject, $email_body, $headers, $attachments);
		
		//update_option( 'uv_check_data', $status );
		
		return $status;
	}
	
	
	
	
	
	
	
	
	function uv_show_box_resend_email() {
	
		echo '
		<div class="uv_popup_box_container">
			<div class="uv_popup_box_content">
				<span class="uv_popup_box_close"><i class="fa fa-times-circle-o"></i></span>
				<i class="fa fa-check-square"></i>
				<h3 class="uv_popup_box_data">Activation Email Sent.</h3>
			</div>
		</div>';
	}
	
	function uv_show_box_key_error() {
	
		echo '
		<div class="uv_popup_box_container">
			<div class="uv_popup_box_content">
				<span class="uv_popup_box_close"><i class="fa fa-times-circle-o"></i></span>
				<i class="fa fa-exclamation-triangle"></i>
				<h3 class="uv_popup_box_data">Wrong activation Key !!!.</h3>
			</div>
		</div>';
	}
	
	function uv_show_box_finished() {
	
		echo '
		<div class="uv_popup_box_container">
			<div class="uv_popup_box_content">
				<span class="uv_popup_box_close"><i class="fa fa-times-circle-o"></i></span>
				<i class="fa fa-check-square"></i>
				<h3 class="uv_popup_box_data">Your account is now verified.</h3>
			</div>
		</div>';
	}
	
	function uv_show_box_key_expired() {
	
		echo '
		<div class="uv_popup_box_container">
			<div class="uv_popup_box_content">
				<span class="uv_popup_box_close"><i class="fa fa-times-circle-o"></i></span>
				<i class="fa fa-exclamation-triangle"></i>
				<h3 class="uv_popup_box_data">Your key is Expired !!!</h3>
			</div>
		</div>';
	}
	
	
		