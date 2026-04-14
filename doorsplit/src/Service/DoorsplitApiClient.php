<?php

namespace Drupal\doorsplit\Service;

use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;

/**
 * HTTP client for the DoorSplit REST API.
 */
class DoorsplitApiClient {

  const API_BASE = 'https://api.doorsplit.app';
  const STATE_TOKEN_KEY = 'doorsplit.access_token';

  protected ClientInterface $httpClient;
  protected StateInterface $state;
  protected $logger;

  public function __construct(ClientInterface $http_client, StateInterface $state, LoggerChannelFactoryInterface $logger_factory) {
    $this->httpClient = $http_client;
    $this->state = $state;
    $this->logger = $logger_factory->get('doorsplit');
  }

  /* ------------------------------------------------------------------
   * Token management
   * ----------------------------------------------------------------*/

  public function saveToken(string $token): void {
    $this->state->set(self::STATE_TOKEN_KEY, $this->encrypt($token));
  }

  public function getToken(): string {
    $encrypted = $this->state->get(self::STATE_TOKEN_KEY, '');
    if (empty($encrypted)) {
      return '';
    }
    return $this->decrypt($encrypted);
  }

  public function clearToken(): void {
    $this->state->delete(self::STATE_TOKEN_KEY);
  }

  public function isAuthenticated(): bool {
    return !empty($this->getToken());
  }

  /* ------------------------------------------------------------------
   * Encryption helpers
   * ----------------------------------------------------------------*/

  protected function encrypt(string $value): string {
    if (!function_exists('openssl_encrypt')) {
      return base64_encode($value);
    }
    $key = $this->encryptionKey();
    $iv = openssl_random_pseudo_bytes(16);
    $cipher = openssl_encrypt($value, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $cipher);
  }

  protected function decrypt(string $value): string {
    $raw = base64_decode($value, TRUE);
    if (!function_exists('openssl_decrypt') || $raw === FALSE || strlen($raw) < 17) {
      return base64_decode($value);
    }
    $key = $this->encryptionKey();
    $iv = substr($raw, 0, 16);
    $cipher = substr($raw, 16);
    $plain = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return $plain !== FALSE ? $plain : '';
  }

  protected function encryptionKey(): string {
    $salt = \Drupal\Core\Site\Settings::getHashSalt();
    return hash('sha256', $salt . 'doorsplit', TRUE);
  }

  /* ------------------------------------------------------------------
   * Authenticated API requests
   * ----------------------------------------------------------------*/

  public function request(string $method, string $path, ?array $body = NULL, array $query = []): array {
    $token = $this->getToken();
    if (empty($token)) {
      return ['error' => 'Not authenticated. Please connect your DoorSplit account.'];
    }

    $url = self::API_BASE . $path;
    if (!empty($query)) {
      $url .= '?' . http_build_query($query);
    }

    $options = [
      'headers' => [
        'Authorization' => 'Bearer ' . $token,
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
      ],
      'timeout' => 30,
      'http_errors' => FALSE,
    ];

    if ($body !== NULL && in_array(strtoupper($method), ['POST', 'PUT'], TRUE)) {
      $options['json'] = $body;
      unset($options['headers']['Content-Type']);
    }

    try {
      $response = $this->httpClient->request($method, $url, $options);
      $code = $response->getStatusCode();
      $decoded = json_decode((string) $response->getBody(), TRUE) ?? [];

      if ($code >= 400) {
        $message = $decoded['error'] ?? 'API request failed (HTTP ' . $code . ').';
        $this->logger->error('DoorSplit API error: @message', ['@message' => $message]);
        return ['error' => $message];
      }

      return $decoded;
    }
    catch (RequestException $e) {
      $this->logger->error('DoorSplit API exception: @message', ['@message' => $e->getMessage()]);
      return ['error' => 'Failed to connect to DoorSplit API.'];
    }
  }

  /**
   * Make a public (unauthenticated) API request.
   */
  public function publicRequest(string $method, string $path, ?array $body = NULL, array $query = []): array {
    $url = self::API_BASE . $path;
    if (!empty($query)) {
      $url .= '?' . http_build_query($query);
    }

    $options = [
      'headers' => [
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
      ],
      'timeout' => 30,
      'http_errors' => FALSE,
    ];

    if ($body !== NULL && in_array(strtoupper($method), ['POST', 'PUT'], TRUE)) {
      $options['json'] = $body;
      unset($options['headers']['Content-Type']);
    }

    try {
      $response = $this->httpClient->request($method, $url, $options);
      $code = $response->getStatusCode();
      $decoded = json_decode((string) $response->getBody(), TRUE) ?? [];

      if ($code >= 400) {
        $message = $decoded['error'] ?? 'API request failed (HTTP ' . $code . ').';
        return ['error' => $message];
      }

      return $decoded;
    }
    catch (RequestException $e) {
      return ['error' => 'Failed to connect to DoorSplit API.'];
    }
  }

  /* ------------------------------------------------------------------
   * Convenience wrappers
   * ----------------------------------------------------------------*/

  public function getMe(): array {
    return $this->request('GET', '/users/me');
  }

  public function listOrganizations(): array {
    return $this->request('GET', '/organizations');
  }

  public function getOrganization(string $org_id): array {
    return $this->request('GET', '/organizations/' . rawurlencode($org_id));
  }

  public function createOrganization(array $data): array {
    return $this->request('POST', '/organizations', $data);
  }

  public function updateOrganization(string $org_id, array $data): array {
    return $this->request('PUT', '/organizations/' . rawurlencode($org_id), $data);
  }

  public function listEvents(?string $org_id = NULL): array {
    $query = [];
    if ($org_id) {
      $query['org_id'] = $org_id;
    }
    return $this->request('GET', '/events', NULL, $query);
  }

  public function getEvent(string $event_id): array {
    return $this->request('GET', '/events/' . rawurlencode($event_id));
  }

  public function createEvent(array $data): array {
    return $this->request('POST', '/events', $data);
  }

  public function updateEvent(string $event_id, array $data): array {
    return $this->request('PUT', '/events/' . rawurlencode($event_id), $data);
  }

  public function deleteEvent(string $event_id): array {
    return $this->request('DELETE', '/events/' . rawurlencode($event_id));
  }

}
