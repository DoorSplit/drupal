<?php

namespace Drupal\doorsplit\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a DoorSplit Events embed block.
 *
 * @Block(
 *   id = "doorsplit_events",
 *   admin_label = @Translation("DoorSplit Events"),
 *   category = @Translation("DoorSplit"),
 * )
 */
class DoorsplitEventsBlock extends BlockBase {

  public function defaultConfiguration() {
    return [
      'org_id' => '',
      'event_id' => '',
      'theme' => 'light',
    ];
  }

  public function blockForm($form, FormStateInterface $form_state) {
    $form['org_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Organization ID'),
      '#description' => $this->t('Show all upcoming events for this organization. Leave empty if specifying a single event.'),
      '#default_value' => $this->configuration['org_id'],
    ];

    $form['event_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Event ID'),
      '#description' => $this->t('Show a single event. Leave empty to show all events for the organization above.'),
      '#default_value' => $this->configuration['event_id'],
    ];

    $form['theme'] = [
      '#type' => 'select',
      '#title' => $this->t('Theme'),
      '#options' => [
        'light' => $this->t('Light'),
        'dark' => $this->t('Dark'),
      ],
      '#default_value' => $this->configuration['theme'],
    ];

    return $form;
  }

  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['org_id'] = $form_state->getValue('org_id');
    $this->configuration['event_id'] = $form_state->getValue('event_id');
    $this->configuration['theme'] = $form_state->getValue('theme');
  }

  public function build() {
    $org_id = $this->configuration['org_id'];
    $event_id = $this->configuration['event_id'];
    $theme = $this->configuration['theme'];

    if (empty($org_id) && empty($event_id)) {
      return [
        '#markup' => $this->t('Please configure the DoorSplit Events block with an Organization ID or Event ID.'),
      ];
    }

    $container_id = 'doorsplit-events-' . $this->getDerivativeId() . '-' . mt_rand(1000, 9999);

    $data_attrs = [
      'data-doorsplit' => '',
      'data-container' => $container_id,
      'data-theme' => $theme,
    ];

    if (!empty($org_id)) {
      $data_attrs['data-org-id'] = $org_id;
    }

    if (!empty($event_id)) {
      $data_attrs['data-event-id'] = $event_id;
    }

    $attr_string = '';
    foreach ($data_attrs as $key => $value) {
      if ($value === '') {
        $attr_string .= ' ' . $key;
      }
      else {
        $attr_string .= ' ' . $key . '="' . htmlspecialchars($value, ENT_QUOTES) . '"';
      }
    }

    return [
      '#markup' => '<div id="' . htmlspecialchars($container_id, ENT_QUOTES) . '"></div>'
        . '<script src="https://api.doorsplit.app/widget/v1/embed.js"' . $attr_string . ' async></script>',
      '#allowed_tags' => ['div', 'script'],
      '#cache' => [
        'max-age' => 0,
      ],
    ];
  }

}
