<?php

namespace Drupal\doorsplit\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\doorsplit\Service\DoorsplitApiClient;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirm deletion of a DoorSplit event.
 */
class EventDeleteForm extends ConfirmFormBase {

  protected DoorsplitApiClient $api;
  protected string $eventId = '';
  protected string $eventName = '';

  public function __construct(DoorsplitApiClient $api) {
    $this->api = $api;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('doorsplit.api_client'));
  }

  public function getFormId() {
    return 'doorsplit_event_delete_form';
  }

  public function getQuestion() {
    return $this->t('Are you sure you want to delete the event %name?', ['%name' => $this->eventName]);
  }

  public function getCancelUrl() {
    return Url::fromRoute('doorsplit.events');
  }

  public function getConfirmText() {
    return $this->t('Delete');
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $event_id = NULL) {
    $this->eventId = $event_id ?? '';

    if ($this->eventId) {
      $event = $this->api->getEvent($this->eventId);
      $this->eventName = $event['name'] ?? $this->eventId;
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $result = $this->api->deleteEvent($this->eventId);

    if (isset($result['error'])) {
      $this->messenger()->addError($result['error']);
    }
    else {
      $this->messenger()->addStatus($this->t('Event %name has been deleted.', ['%name' => $this->eventName]));
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
