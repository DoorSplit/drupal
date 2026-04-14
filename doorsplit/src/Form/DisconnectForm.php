<?php

namespace Drupal\doorsplit\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\doorsplit\Service\DoorsplitApiClient;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirm disconnection from DoorSplit.
 */
class DisconnectForm extends ConfirmFormBase {

  protected DoorsplitApiClient $api;

  public function __construct(DoorsplitApiClient $api) {
    $this->api = $api;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('doorsplit.api_client'));
  }

  public function getFormId() {
    return 'doorsplit_disconnect_form';
  }

  public function getQuestion() {
    return $this->t('Are you sure you want to disconnect from DoorSplit?');
  }

  public function getDescription() {
    return $this->t('This will remove your stored access token. You can reconnect at any time.');
  }

  public function getCancelUrl() {
    return Url::fromRoute('doorsplit.admin');
  }

  public function getConfirmText() {
    return $this->t('Disconnect');
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->api->clearToken();
    $this->messenger()->addStatus($this->t('Disconnected from DoorSplit.'));
    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
