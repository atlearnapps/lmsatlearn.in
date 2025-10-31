<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * User sign-up form.
 *
 * @package    core
 * @subpackage auth
 * @copyright  1999 onwards Martin Dougiamas  http://dougiamas.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/formslib.php');
require_once($CFG->dirroot.'/user/profile/lib.php');
require_once($CFG->dirroot . '/user/editlib.php');
global $CFG;

class login_signup_form extends moodleform implements renderable, templatable {
    function definition() {
        global $USER, $CFG ,$DB;

        $mform = $this->_form;
        $mform->addElement('html','<div><span style="display: flex; align-items: center; justify-content: center;font-weight: bold;font-size: 16px;">Sign Up</span></div>');
        $roles = [
            4 => 'Teacher',
            5 => 'Student'
        ];
        $mform->addElement('html', '<div class="role-toggle">');
           
        foreach ($roles as $value => $label) {
            $id = 'role_' . $value;
            // mark teacher (4) as checked by default
            $checked = ($value === 4) ? " checked='checked'" : '';
            $mform->addElement('html', "
                <input type='radio' name='customrole' id='{$id}' value='{$value}'{$checked}>
                <label for='{$id}'>{$label}</label>
            ");
        }
       
       
        $mform->addElement('html', '</div>');
        // Moodle form expects 'customrole' as a real field
        $mform->addElement('hidden', 'customrole', 4); // default to Teacher
        $mform->setType('customrole', PARAM_INT);
          // Auth0 Signup Button (replaces Google)
          $state = bin2hex(random_bytes(16));

          $auth0_signup_url = "https://dev-yqj2guchohe24jhn.us.auth0.com/authorize?" . http_build_query([
              'client_id' => '47oQNmpqPqvPsyugKyifg2HXv5d9TtKf',
              'response_type' => 'code',
              'redirect_uri' => 'https://lms.atlearn.in/admin/oauth2callback.php',
              'scope' => 'openid profile email',
              'screen_hint' => 'signup',
              'connection' => 'Username-Password-Authentication',
              'state' => $state
          ]);
          
          // Auth0 Signup Button - Styled to match your provided UI
          $mform->addElement('html', '<div style="text-align: center; margin-bottom: 20px;margin-top:15px;">
           <a href="'.$auth0_signup_url.'" 
             style="display: flex; align-items: center; justify-content: center; 
                    background-color: #f1f1f1; border-radius: 8px; padding: 10px; 
                    text-decoration: none; color: #000; font-weight: bold; 
                    font-size: 14px; width: 330px; margin: auto; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
              <img src="https://accounts.google.com/favicon.ico" 
                   alt="Google Logo" style="width: 20px; height: 20px; margin-right: 10px;">
               SignUp via Google
          </a>
      </div>');
        $mform->addElement('html', '<div class="rui-loginpage-intro-content mb-3 mt-3 text-center login-page-content">'
            .'<div style="display:flex;align-items:center;gap:12px;">'
            .'<span style="flex:1;height:1px;background:#e5e7eb;"></span>'
            .'<span>Or</span>'
            .'<span style="flex:1;height:1px;background:#e5e7eb;"></span>'
            .'</div>'
        .'</div>');

      
                    
        $mform->addElement('text', 'username', get_string('username'));
        $mform->setType('username', PARAM_RAW);
        $mform->addRule('username', get_string('missingusername'), 'required', null, 'client');
       
        $mform->addElement('text', 'email', get_string('email'), 'maxlength="100" size="25"');
        $mform->setType('email', core_user::get_property_type('email'));
        $mform->addRule('email', get_string('missingemail'), 'required', null, 'client');
       

        if (!empty($CFG->passwordpolicy)){
            $mform->addElement('static', 'passwordpolicyinfo', '', print_password_policy());
        }
        $mform->addElement('password', 'password', get_string('password'), [
            'maxlength' => MAX_PASSWORD_CHARACTERS,
            'size' => 12,
            'autocomplete' => 'new-password'
        ]);
        $mform->setType('password', core_user::get_property_type('password'));
        $mform->addRule('password', get_string('missingpassword'), 'required', null, 'client');
        $mform->addRule('password', get_string('maximumchars', '', MAX_PASSWORD_CHARACTERS),
            'maxlength', MAX_PASSWORD_CHARACTERS, 'client');

     


        if (signup_captcha_enabled()) {
            $mform->addElement('recaptcha', 'recaptcha_element', get_string('security_question', 'auth'));
            $mform->addHelpButton('recaptcha_element', 'recaptcha', 'auth');
            $mform->closeHeaderBefore('recaptcha_element');
        }

        // Hook for plugins to extend form definition.
        core_login_extend_signup_form($mform);

        // Add "Agree to sitepolicy" controls. By default it is a link to the policy text and a checkbox but
        // it can be implemented differently in custom sitepolicy handlers.
        $manager = new \core_privacy\local\sitepolicy\manager();
        $manager->signup_form($mform);

        // buttons
        $this->set_display_vertical();
        $this->add_action_buttons(true, get_string('createaccount'));

    }


    /**
     * Validate user supplied data on the signup form.
     *
     * @param array $data array of ("fieldname"=>value) of submitted data
     * @param array $files array of uploaded files "element_name"=>tmp_file_path
     * @return array of "element_name"=>"error_description" if there are errors,
     *         or an empty array if everything is OK (true allowed for backwards compatibility too).
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // Extend validation for any form extensions from plugins.
        $errors = array_merge($errors, core_login_validate_extend_signup_form($data));

       // Role value check (optional, for safety).
       if (!in_array($data['customrole'], [4, 5])) {
        $errors['customrole'] = get_string('invalidrole', 'auth');
    }
        if (signup_captcha_enabled()) {
            $recaptchaelement = $this->_form->getElement('recaptcha_element');
            if (!empty($this->_form->_submitValues['g-recaptcha-response'])) {
                $response = $this->_form->_submitValues['g-recaptcha-response'];
                if (!$recaptchaelement->verify($response)) {
                    $errors['recaptcha_element'] = get_string('incorrectpleasetryagain', 'auth');
                }
            } else {
                $errors['recaptcha_element'] = get_string('missingrecaptchachallengefield');
            }
        }

        $errors += signup_validate_data($data, $files);

        return $errors;
    }

    /**
     * Export this data so it can be used as the context for a mustache template.
     *
     * @param renderer_base $output Used to do a final render of any components that need to be rendered for export.
     * @return array
     */
    public function export_for_template(renderer_base $output) {
        ob_start();
        $this->display();
        $formhtml = ob_get_contents();
        ob_end_clean();
        $context = [
            'formhtml' => $formhtml
        ];
        return $context;
    }
}
