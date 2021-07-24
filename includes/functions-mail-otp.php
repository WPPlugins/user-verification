<?php
if ( ! defined('ABSPATH')) exit;  // if direct access



add_action('login_form', 'user_verification_login_form_otp');
function user_verification_login_form_otp(){

    $user_verification_settings = get_option('user_verification_settings');
    $enable_default_login = isset($user_verification_settings['email_otp']['enable_default_login']) ? $user_verification_settings['email_otp']['enable_default_login'] : 'no';

    if($enable_default_login != 'yes') return;

    //if($default_login_page == 'yes'):
    ?>
    <?php
    wp_enqueue_script('scripts-login');
    wp_enqueue_style('font-awesome-5');

    ?>

        <div id="send-otp"  class="">

            <span>Send OTP</span>
            <span class="icon-loading"><i class="fas fa-spin fa-spinner"></i></span>
        </div>

    <script>





    </script>
    <style>
        .user-pass-wrap, .forgetmenot, .submit{
            display:none;
        }
        #send-otp{
            text-align: center;
            padding: 10px;
            background: #2271b1;
            margin: 0 0 15px 0;
            color: #fff;
            border-radius: 3px;
            cursor: pointer;
        }

        #send-otp .icon-loading{
            display:none;
        }
        #send-otp.loading .icon-loading{
            display: inline-block;
        }

    </style>


    <?php
    //endif;
}



function user_verification_send_otp(){

    $response = array();
    $error = new WP_Error();

    $user_login = isset($_POST['user_login']) ? sanitize_text_field($_POST['user_login']) : '';

    // Check if username is empty or null
    if(empty($user_login)):
        $error->add( 'empty_user_login', __( 'ERROR: User login should not empty.', 'job-board-manager' ) );
    endif;



    // Check if user name or user email is valid or not
    $user = (is_email($user_login)) ? get_user_by( 'email', $user_login ) :  get_user_by( 'login', $user_login );
    $user_id = isset($user->ID) ? $user->ID : '';

    error_log($user_id);

    if(empty($user_id)){
        $error->add( 'user_not_found', __( 'ERROR: User not found.', 'job-board-manager' ) );
    }


    $user_verification_settings = get_option('user_verification_settings');
    //$default_login_page = isset($user_verification_settings['recaptcha']['default_login_page']) ? $user_verification_settings['recaptcha']['default_login_page'] : '';
    $captcha_error = isset($user_verification_settings['messages']['captcha_error']) ? $user_verification_settings['messages']['captcha_error'] : '';
    $secretkey = isset($user_verification_settings['recaptcha']['secretkey']) ? $user_verification_settings['recaptcha']['secretkey'] : '';





    if(isset($_POST['g-recaptcha-response'])):
        $captcha = isset($_POST['g-recaptcha-response']) ? sanitize_text_field($_POST['g-recaptcha-response']) : '';

        $response = wp_remote_get("https://www.google.com/recaptcha/api/siteverify?secret=". $secretkey ."&response=". $captcha);
        $response = json_decode($response["body"], true);

        if( $response["success"] != true){
            $error->add( 'recaptcha', $captcha_error );
        }
    endif;


    $uv_otp_count = get_transient('uv_otp_count_'.$user_id);


    if($uv_otp_count >= 4) {
        $error->add('tried_limit_reached', 'Sorry you have tried too many times.');
    }




        if ( !$error->has_errors() ) {


        $user_email = isset($user->user_email) ? $user->user_email : '';
        $phone_number = get_user_meta($user_id,'phone_number', true);



        $password = wp_generate_password(6, false, false);
        //$password = wp_rand(100000, 999999);

        //wp_set_password( $password, $user_id );
        update_user_meta($user_id, 'uv_otp', $password);
        update_user_meta($user_id, 'uv_otp_limit', 1);


        if(!empty($uv_otp_count)){
            $uv_otp_count += 1 ;
        }else{
            $uv_otp_count = 1;
        }

        set_transient( 'uv_otp_count_'.$user_id, $uv_otp_count, 60 );


            $user_data = array();
            $user_data['user_email'] = $user_email;
            $user_data['phone_number'] = $phone_number;
            $user_data['user_id'] = $user_id;
            $user_data['otp'] = $password;


            $otp_via_mail = user_verification_send_otp_via_mail($user_data);
            //$otp_via_sms = user_verification_send_otp_via_sms($user_data);


            $response['success_message'] = '<div class="message">OTP has been sent successfully.</div>';


            $response['otp_via_mail'] = $otp_via_mail;
            //$response['otp_via_sms'] = $otp_via_sms;
            $response['password'] = $password;
            $response['uv_otp_count'] = $uv_otp_count;




    }
    else{

        $error_messages = $error->get_error_messages();

        ob_start();
            if(!empty($error_messages))
                foreach ($error_messages as $message){
                    ?>
                    <div class="message"><?php echo $message; ?></div>
                    <?php
                }

        $response['error'] = ob_get_clean();


    }

    echo json_encode($response);
    die();
}


add_action('wp_ajax_user_verification_send_otp', 'user_verification_send_otp');
add_action('wp_ajax_nopriv_user_verification_send_otp', 'user_verification_send_otp');


add_filter('check_password','user_verification_check_password_otp', 99, 4);
function user_verification_check_password_otp($check, $password, $hash, $user_id) {

    $user_verification_settings = get_option('user_verification_settings');
    $enable_default_login = isset($user_verification_settings['email_otp']['enable_default_login']) ? $user_verification_settings['email_otp']['enable_default_login'] : 'no';

    if($enable_default_login != 'yes') return $check;

//    error_log($check);
//    error_log($password);
//    error_log($hash);
//    error_log($user_id);

    //$errors = [];

    return true;

}


add_filter('wp_authenticate_user','user_verification_auth_otp',10,2);
function user_verification_auth_otp($user, $password) {


    $user_verification_settings = get_option('user_verification_settings');
    $enable_default_login = isset($user_verification_settings['email_otp']['enable_default_login']) ? $user_verification_settings['email_otp']['enable_default_login'] : 'no';

    if($enable_default_login != 'yes') return $user;

    $error = array();


    $user_id = isset($user->ID) ? $user->ID : '';
    $uv_otp = isset($_POST['pwd']) ? sanitize_text_field($_POST['pwd']) : '';

    $saved_otp = get_user_meta($user_id,'uv_otp', true);
    $otp_error = 'OTP is not correct';

//    error_log($saved_otp);
//    error_log($uv_otp);
    //error_log(serialize($user));


    if($saved_otp == $uv_otp){
        return  $user;

    }else{
        return new WP_Error( 'user_not_verified', $otp_error );
    }




}




function user_verification_send_otp_via_mail($user_data){

    $user_email = $user_data['user_email'];
    $phone_number = $user_data['phone_number'];
    $user_id = $user_data['user_id'];
    $otp = $user_data['otp'];



    $user_verification_settings = get_option('user_verification_settings');


    $class_user_verification_emails = new class_user_verification_emails();
    $email_templates_data = $class_user_verification_emails->email_templates_data();

    $logo_id = isset($user_verification_settings['logo_id']) ? $user_verification_settings['logo_id'] : '';

    $email_templates_data = isset($user_verification_settings['email_templates_data']['send_mail_otp']) ? $user_verification_settings['email_templates_data']['send_mail_otp'] : $email_templates_data['send_mail_otp'];


    //error_log(serialize($email_templates_data));

    $email_bcc = isset($email_templates_data['email_bcc']) ? $email_templates_data['email_bcc'] : '';
    $email_from = isset($email_templates_data['email_from']) ? $email_templates_data['email_from'] : '';
    $email_from_name = isset($email_templates_data['email_from_name']) ? $email_templates_data['email_from_name'] : '';
    $reply_to = isset($email_templates_data['reply_to']) ? $email_templates_data['reply_to'] : '';
    $reply_to_name = isset($email_templates_data['reply_to_name']) ? $email_templates_data['reply_to_name'] : '';
    $email_subject = isset($email_templates_data['subject']) ? $email_templates_data['subject'] : '';
    $email_body = isset($email_templates_data['html']) ? $email_templates_data['html'] : '';

    $email_body = do_shortcode($email_body);
    $email_body = wpautop($email_body);


    $user_data 	= get_userdata( $user_id );




    $site_name = get_bloginfo('name');
    $site_description = get_bloginfo('description');
    $site_url = get_bloginfo('url');
    $site_logo_url = wp_get_attachment_url($logo_id);

    $vars = array(
        '{site_name}'=> esc_html($site_name),
        '{site_description}' => esc_html($site_description),
        '{site_url}' => esc_url_raw($site_url),
        '{site_logo_url}' => esc_url_raw($site_logo_url),

        '{first_name}' => esc_html($user_data->first_name),
        '{last_name}' => esc_html($user_data->last_name),
        '{user_display_name}' => esc_html($user_data->display_name),
        '{user_email}' => esc_html($user_data->user_email),
        '{user_name}' => esc_html($user_data->user_nicename),
        '{user_avatar}' => get_avatar( $user_data->user_email, 60 ),

        '{otp_code}' => $otp,

    );



    $vars = apply_filters('user_verification_mail_vars', $vars);



    $email_data['email_to'] =  $user_data->user_email;
    $email_data['email_bcc'] =  $email_bcc;
    $email_data['email_from'] = $email_from ;
    $email_data['email_from_name'] = $email_from_name;
    $email_data['reply_to'] = $reply_to;
    $email_data['reply_to_name'] = $reply_to_name;

    $email_data['subject'] = strtr($email_subject, $vars);
    $email_data['html'] = strtr($email_body, $vars);
    $email_data['attachments'] = array();




    return $class_user_verification_emails->send_email($email_data);


    //return true;

}


function user_verification_send_otp_via_sms($user_data){

    return true;
}


function your_function( $user_login, $user ) {
    $user_id = isset($user->ID) ? $user->ID : '';

    wp_set_password(  '',  $user_id );

}
//add_action('wp_login', 'your_function', 10, 2);





