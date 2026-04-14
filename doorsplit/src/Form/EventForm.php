<?php

namespace Drupal\doorsplit\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\doorsplit\Service\DoorsplitApiClient;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Create / edit a DoorSplit event.
 */
class EventForm extends FormBase {

  protected DoorsplitApiClient $api;

  public function __construct(DoorsplitApiClient $api) {
    $this->api = $api;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('doorsplit.api_client'));
  }

  public function getFormId() {
    return 'doorsplit_event_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $event_id = NULL) {
    $event = NULL;
    if ($event_id) {
      $event = $this->api->getEvent($event_id);
      if (isset($event['error'])) {
        $this->messenger()->addError($event['error']);
        return $form;
      }
    }

    $orgs_result = $this->api->listOrganizations();
    $orgs = $orgs_result['items'] ?? [];
    $org_options = [];
    foreach ($orgs as $org) {
      $org_options[$org['org_id']] = $org['name'];
    }

    $form['#attached']['library'][] = 'doorsplit/admin';

    $form['event_id'] = [
      '#type' => 'hidden',
      '#value' => $event_id ?? '',
    ];

    $form['org_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Organization'),
      '#required' => TRUE,
      '#options' => $org_options,
      '#default_value' => $event['org_id'] ?? '',
      '#disabled' => !empty($event_id),
    ];

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Event Name'),
      '#required' => TRUE,
      '#default_value' => $event['name'] ?? '',
      '#maxlength' => 255,
    ];

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#default_value' => $event['description'] ?? '',
      '#rows' => 4,
    ];

    $form['venue'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Venue'),
      '#required' => TRUE,
      '#default_value' => $event['venue'] ?? '',
    ];

    $form['venue_address'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Venue Address'),
      '#default_value' => $event['venue_address'] ?? '',
    ];

    $default_date = '';
    if (!empty($event['event_date'])) {
      $default_date = date('Y-m-d', strtotime($event['event_date']));
    }

    $form['event_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Date'),
      '#required' => TRUE,
      '#default_value' => $default_date,
    ];

    $form['times'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Times'),
    ];

    $form['times']['door_time'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Door Time'),
      '#default_value' => $event['door_time'] ?? '',
      '#description' => $this->t('e.g. 19:00'),
      '#size' => 10,
    ];

    $form['times']['start_time'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Start Time'),
      '#default_value' => $event['start_time'] ?? '',
      '#description' => $this->t('e.g. 20:00'),
      '#size' => 10,
    ];

    $form['times']['end_time'] = [
      '#type' => 'textfield',
      '#title' => $this->t('End Time'),
      '#default_value' => $event['end_time'] ?? '',
      '#description' => $this->t('e.g. 23:00'),
      '#size' => 10,
    ];

    $form['pricing'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Pricing'),
    ];

    $form['pricing']['price'] = [
      '#type' => 'number',
      '#title' => $this->t('Door Price'),
      '#required' => TRUE,
      '#default_value' => $event['price'] ?? '',
      '#min' => 0,
      '#step' => 0.01,
      '#field_prefix' => '$',
    ];

    $form['pricing']['currency'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Currency'),
      '#default_value' => $event['currency'] ?? 'USD',
      '#size' => 5,
    ];

    $form['pricing']['tier1_price'] = [
      '#type' => 'number',
      '#title' => $this->t('Tier 1 (Early Bird) Price'),
      '#default_value' => $event['tier1_price'] ?? '',
      '#min' => 0,
      '#step' => 0.01,
      '#field_prefix' => '$',
    ];

    $default_t1 = '';
    if (!empty($event['tier1_end_date'])) {
      $default_t1 = date('Y-m-d', strtotime($event['tier1_end_date']));
    }

    $form['pricing']['tier1_end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Tier 1 End Date'),
      '#default_value' => $default_t1,
    ];

    $form['pricing']['tier2_price'] = [
      '#type' => 'number',
      '#title' => $this->t('Tier 2 Price'),
      '#default_value' => $event['tier2_price'] ?? '',
      '#min' => 0,
      '#step' => 0.01,
      '#field_prefix' => '$',
    ];

    $default_t2 = '';
    if (!empty($event['tier2_end_date'])) {
      $default_t2 = date('Y-m-d', strtotime($event['tier2_end_date']));
    }

    $form['pricing']['tier2_end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Tier 2 End Date'),
      '#default_value' => $default_t2,
    ];

    $form['capacity'] = [
      '#type' => 'number',
      '#title' => $this->t('Capacity'),
      '#default_value' => $event['capacity'] ?? '',
      '#min' => 0,
      '#step' => 1,
    ];

    if ($event_id) {
      $form['status'] = [
        '#type' => 'select',
        '#title' => $this->t('Status'),
        '#options' => [
          'draft' => $this->t('Draft'),
          'published' => $this->t('Published'),
          'cancelled' => $this->t('Cancelled'),
          'completed' => $this->t('Completed'),
        ],
        '#default_value' => $event['status'] ?? 'draft',
      ];
    }

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $event_id ? $this->t('Update Event') : $this->t('Create Event'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('doorsplit.events'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $event_id = $form_state->getValue('event_id');

    $data = [
      'name' => $form_state->getValue('name'),
      'org_id' => $form_state->getValue('org_id'),
      'description' => $form_state->getValue('description'),
      'venue' => $form_state->getValue('venue'),
      'venue_address' => $form_state->getValue('venue_address'),
      'door_time' => $form_state->getValue('door_time'),
      'start_time' => $form_state->getValue('start_time'),
      'end_time' => $form_state->getValue('end_time'),
      'currency' => $form_state->getValue('currency') ?: 'USD',
    ];

    $event_date = $form_state->getValue('event_date');
    if ($event_date) {
      $start_time = $form_state->getValue('start_time') ?: '20:00';
      $data['event_date'] = $event_date . 'T' . $start_time . ':00Z';
    }

    $price = $form_state->getValue('price');
    if ($price !== '' && $price !== NULL) {
      $data['price'] = (float) $price;
    }

    $tier1 = $form_state->getValue('tier1_price');
    if ($tier1 !== '' && $tier1 !== NULL) {
      $data['tier1_price'] = (float) $tier1;
    }
    $tier1_end = $form_state->getValue('tier1_end_date');
    if ($tier1_end) {
      $data['tier1_end_date'] = $tier1_end . 'T23:59:59Z';
    }

    $tier2 = $form_state->getValue('tier2_price');
    if ($tier2 !== '' && $tier2 !== NULL) {
      $data['tier2_price'] = (float) $tier2;
    }
    $tier2_end = $form_state->getValue('tier2_end_date');
    if ($tier2_end) {
      $data['tier2_end_date'] = $tier2_end . 'T23:59:59Z';
    }

    $capacity = $form_state->getValue('capacity');
    if ($capacity !== '' && $capacity !== NULL) {
      $data['capacity'] = (int) $capacity;
    }

    $status = $form_state->getValue('status');
    if ($status) {
      $data['status'] = $status;
    }

    $data = array_filter($data, fn($v) => $v !== '' && $v !== NULL);

    if ($event_id) {
      unset($data['org_id']);
      $result = $this->api->updateEvent($event_id, $data);
      if (isset($result['error'])) {
        $this->messenger()->addError($result['error']);
        return;
      }
      $this->messenger()->addStatus($this->t('Event updated.'));
    }
    else {
      $result = $this->api->createEvent($data);
      if (isset($result['error'])) {
        $this->messenger()->addError($result['error']);
        return;
      }
      $this->messenger()->addStatus($this->t('Event created.'));
    }

    $form_state->setRedirectUrl(Url::fromRoute('doorsplit.events'));
  }

}
