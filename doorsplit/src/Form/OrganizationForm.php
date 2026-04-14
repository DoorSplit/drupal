<?php

namespace Drupal\doorsplit\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\doorsplit\Service\DoorsplitApiClient;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Create / edit a DoorSplit organization.
 */
class OrganizationForm extends FormBase {

  protected DoorsplitApiClient $api;

  public function __construct(DoorsplitApiClient $api) {
    $this->api = $api;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('doorsplit.api_client'));
  }

  public function getFormId() {
    return 'doorsplit_organization_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $org_id = NULL) {
    $org = NULL;
    if ($org_id) {
      $org = $this->api->getOrganization($org_id);
      if (isset($org['error'])) {
        $this->messenger()->addError($org['error']);
        return $form;
      }
    }

    $form['#attached']['library'][] = 'doorsplit/admin';

    $form['org_id'] = [
      '#type' => 'hidden',
      '#value' => $org_id ?? '',
    ];

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Organization Name'),
      '#required' => TRUE,
      '#default_value' => $org['name'] ?? '',
      '#maxlength' => 255,
    ];

    $form['type'] = [
      '#type' => 'select',
      '#title' => $this->t('Type'),
      '#required' => TRUE,
      '#options' => [
        'band' => $this->t('Band'),
        'promoter' => $this->t('Promoter'),
        'venue' => $this->t('Venue'),
        'company' => $this->t('Company'),
        'other' => $this->t('Other'),
      ],
      '#default_value' => $org['type'] ?? 'band',
    ];

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#default_value' => $org['description'] ?? '',
      '#rows' => 4,
    ];

    $form['website'] = [
      '#type' => 'url',
      '#title' => $this->t('Website'),
      '#default_value' => $org['website'] ?? '',
    ];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $org_id ? $this->t('Update Organization') : $this->t('Create Organization'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('doorsplit.organizations'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $org_id = $form_state->getValue('org_id');
    $data = [
      'name' => $form_state->getValue('name'),
      'type' => $form_state->getValue('type'),
      'description' => $form_state->getValue('description'),
      'website' => $form_state->getValue('website'),
    ];

    $data = array_filter($data, fn($v) => $v !== '' && $v !== NULL);

    if ($org_id) {
      $result = $this->api->updateOrganization($org_id, $data);
      if (isset($result['error'])) {
        $this->messenger()->addError($result['error']);
        return;
      }
      $this->messenger()->addStatus($this->t('Organization updated.'));
    }
    else {
      $result = $this->api->createOrganization($data);
      if (isset($result['error'])) {
        $this->messenger()->addError($result['error']);
        return;
      }
      $this->messenger()->addStatus($this->t('Organization created.'));
    }

    $form_state->setRedirectUrl(Url::fromRoute('doorsplit.organizations'));
  }

}
