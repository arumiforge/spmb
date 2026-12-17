<?php

declare(strict_types=1);

namespace Modules\Pesan\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use JsonException;
use Modules\Pesan\Services\WebhookService;

/**
 * Public status webhook of Fonnte (D-157): POST /pesan/webhook/fonnte/<secret>, CSRF exempt
 * (Config\Filters: pesan/webhook/*). Fonnte posts JSON, sometimes form fields. Refused calls answer 403 and are
 * not stored; accepted ones answer 200 {"ok": true}, also when the message id is unknown.
 */
class Webhook extends BaseController
{
    /**
     * Bodies larger than this are refused (a status call is a few hundred bytes).
     */
    private const MAX_BODY = 65536;

    public function fonnte(string $secret = ''): ResponseInterface
    {
        $body = (string) $this->request->getBody();

        if (strlen($body) > self::MAX_BODY) {
            return $this->response->setStatusCode(413)->setJSON(['ok' => false]);
        }

        $payload = $this->payload($body);
        $service = new WebhookService();

        if (! $service->accepts($secret, $payload)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false]);
        }

        $service->handle($payload);

        return $this->response->setStatusCode(200)->setJSON(['ok' => true]);
    }

    /**
     * The JSON object of the body, or the form fields.
     *
     * @return array<string, mixed>
     */
    private function payload(string $body): array
    {
        if (trim($body) !== '' && in_array(ltrim($body)[0], ['{', '['], true)) {
            try {
                $data = json_decode($body, true, 16, JSON_THROW_ON_ERROR);

                return is_array($data) ? $data : [];
            } catch (JsonException) {
                return [];
            }
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : [];
    }
}
