<?php

namespace Drupal\author_form\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;

/**
 * Provides the Author Form.
 */
class AuthorForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'author_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['full_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Name'),
      '#required' => TRUE,
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
    ];

    $form['password'] = [
      '#type' => 'password',
      '#title' => $this->t('Password'),
      '#required' => TRUE,
    ];

    $form['role'] = [
      '#type' => 'radios',
      '#title' => $this->t('Role'),
      '#options' => [
        'blogger' => $this->t('Blogger'),
        'guest_blogger' => $this->t('Guest Blogger'),
      ],
      '#required' => TRUE,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();

    // Checking username or email already exists
    $existing_user = user_load_by_name($values['full_name']);
    if ($existing_user) {
      \Drupal::messenger()->addMessage($this->t('Username already exists. Please choose another.'), 'error');
      return;
    }

    $existing_email = user_load_by_mail($values['email']);
    if ($existing_email) {
      \Drupal::messenger()->addMessage($this->t('Email already registered. Please use another.'), 'error');
      return;
    }

    // Createing new userr
    $user = User::create();
    $user->setUsername($values['full_name']);
    $user->setEmail($values['email']);
    $user->setPassword($values['password']);
    $user->addRole($values['role']);
    $user->block();
    $user->enforceIsNew();
    $user->save();

    // admin mail 
    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'author_form';
    $langcode = \Drupal::currentUser()->getPreferredLangcode();
    $send = TRUE;

    $admin_to = 'admin@example.com';
    $admin_params = [
      'message' => "New user submitted the form:\n\nName: {$user->getAccountName()}\nEmail: {$user->getEmail()}\nRole: {$values['role']}",
    ];
    $admin_result = $mailManager->mail($module, 'admin_notification', $admin_to, $langcode, $admin_params, NULL, $send);
    if ($admin_result['result'] !== TRUE) {
      \Drupal::messenger()->addMessage($this->t('Problem sending notification to admin.'), 'error');
    }

    // Thank u mail
    $user_to = $values['email'];
    $user_params = [
      'message' => "Hi {$user->getAccountName()},\n\nThank you for your submission. We will get back to you soon.",
    ];
    $user_result = $mailManager->mail($module, 'user_thank_you', $user_to, $langcode, $user_params, NULL, $send);
    if ($user_result['result'] !== TRUE) {
      \Drupal::messenger()->addMessage($this->t('Problem sending thank-you email to user.'), 'error');
    }

    \Drupal::messenger()->addMessage($this->t('Your form has been submitted successfully.'));
  }

}
