<?php

namespace Drupal\doorsplit\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\doorsplit\Service\DoorsplitApiClient;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Admin pages for the DoorSplit module.
 */
class DoorsplitAdminController extends ControllerBase {

  protected DoorsplitApiClient $api;

  public function __construct(DoorsplitApiClient $api) {
    $this->api = $api;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('doorsplit.api_client')
    );
  }

  /* ------------------------------------------------------------------
   * Connection / Login page
   * ----------------------------------------------------------------*/

  public function connectionPage(): array {
    $is_auth = $this->api->isAuthenticated();
    $user_info = NULL;

    if ($is_auth) {
      $user_info = $this->api->getMe();
      if (isset($user_info['error'])) {
        $this->api->clearToken();
        $is_auth = FALSE;
        $user_info = NULL;
      }
    }

    $module_path = \Drupal::service('extension.list.module')->getPath('doorsplit');

    $build = [
      '#theme' => 'doorsplit_admin_connection',
      '#is_authenticated' => $is_auth,
      '#user_info' => $user_info,
      '#disconnect_url' => Url::fromRoute('doorsplit.disconnect')->toString(),
      '#save_token_url' => Url::fromRoute('doorsplit.save_token')->toString(),
      '#icon_url' => '/' . $module_path . '/images/doorsplit-icon.png',
      '#attached' => [
        'library' => ['doorsplit/admin'],
        'drupalSettings' => [
          'doorsplit' => [
            'isAuthenticated' => $is_auth,
            'saveTokenUrl' => Url::fromRoute('doorsplit.save_token')->toString(),
          ],
        ],
      ],
    ];

    return $build;
  }

  /* ------------------------------------------------------------------
   * Save token endpoint (called from JS after EngagePlus login)
   * ----------------------------------------------------------------*/

  public function saveToken(Request $request): JsonResponse {
    $content = json_decode($request->getContent(), TRUE);
    $token = $content['token'] ?? '';

    if (empty($token)) {
      return new JsonResponse(['error' => 'Token is required.'], 400);
    }

    $this->api->saveToken($token);
    return new JsonResponse(['message' => 'Connected successfully.']);
  }

  /* ------------------------------------------------------------------
   * Organizations page
   * ----------------------------------------------------------------*/

  public function organizationsPage(): array {
    if (!$this->api->isAuthenticated()) {
      return $this->notConnectedMessage();
    }

    $result = $this->api->listOrganizations();
    $orgs = $result['items'] ?? [];

    $build = [
      '#theme' => 'doorsplit_admin_organizations',
      '#organizations' => $orgs,
      '#create_url' => Url::fromRoute('doorsplit.organization_create')->toString(),
    ];

    $build['#attached']['library'][] = 'doorsplit/admin';
    return $build;
  }

  /* ------------------------------------------------------------------
   * Events page
   * ----------------------------------------------------------------*/

  public function eventsPage(Request $request): array {
    if (!$this->api->isAuthenticated()) {
      return $this->notConnectedMessage();
    }

    $org_id = $request->query->get('org_id');

    $orgs_result = $this->api->listOrganizations();
    $orgs = $orgs_result['items'] ?? [];

    if (empty($org_id) && !empty($orgs)) {
      $org_id = $orgs[0]['org_id'];
    }

    $events = [];
    if ($org_id) {
      $result = $this->api->listEvents($org_id);
      $events = $result['items'] ?? [];
    }

    $build = [
      '#theme' => 'doorsplit_admin_events',
      '#events' => $events,
      '#organizations' => $orgs,
      '#current_org_id' => $org_id,
      '#create_url' => Url::fromRoute('doorsplit.event_create')->toString(),
    ];

    $build['#attached']['library'][] = 'doorsplit/admin';
    return $build;
  }

  /* ------------------------------------------------------------------
   * Embed widget help page
   * ----------------------------------------------------------------*/

  public function embedPage(): array {
    if (!$this->api->isAuthenticated()) {
      return $this->notConnectedMessage();
    }

    $orgs_result = $this->api->listOrganizations();
    $orgs = $orgs_result['items'] ?? [];

    $build = [
      '#theme' => 'doorsplit_admin_embed',
      '#organizations' => $orgs,
    ];

    $build['#attached']['library'][] = 'doorsplit/admin';
    return $build;
  }

  /* ------------------------------------------------------------------
   * API proxy (for potential JS-driven interactions)
   * ----------------------------------------------------------------*/

  public function apiProxy(Request $request): JsonResponse {
    $content = json_decode($request->getContent(), TRUE);
    $method = strtoupper($content['method'] ?? 'GET');
    $path = $content['path'] ?? '';
    $body = $content['body'] ?? NULL;

    if (empty($path) || strpos($path, '/') !== 0) {
      return new JsonResponse(['error' => 'Invalid path.'], 400);
    }

    $allowed_prefixes = ['/organizations', '/events', '/users/me', '/search', '/discover'];
    $valid = FALSE;
    foreach ($allowed_prefixes as $prefix) {
      if (strpos($path, $prefix) === 0) {
        $valid = TRUE;
        break;
      }
    }

    if (!$valid) {
      return new JsonResponse(['error' => 'Path not allowed.'], 403);
    }

    $result = $this->api->request($method, $path, $body);

    if (isset($result['error'])) {
      return new JsonResponse($result, 400);
    }

    return new JsonResponse($result);
  }

  /* ------------------------------------------------------------------
   * Helpers
   * ----------------------------------------------------------------*/

  protected function notConnectedMessage(): array {
    return [
      '#markup' => '<div class="doorsplit-not-connected"><p>' .
        $this->t('Please <a href="@url">connect your DoorSplit account</a> first.', [
          '@url' => Url::fromRoute('doorsplit.admin')->toString(),
        ]) . '</p></div>',
      '#attached' => [
        'library' => ['doorsplit/admin'],
      ],
    ];
  }

}
