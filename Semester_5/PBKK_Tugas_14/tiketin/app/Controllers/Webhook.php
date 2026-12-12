<?php

namespace App\Controllers;

use App\Services\PaymentService;

/** Callback payment gateway. Tanpa sesi dan CSRF; keasliannya dijamin header X-Signature (HMAC-SHA256 atas body). */
class Webhook extends BaseController
{
    public function payment()
    {
        [$code, $msg] = (new PaymentService())->handleCallback(
            (string) $this->request->getBody(),
            $this->request->getHeaderLine('X-Signature') ?: null
        );

        return $this->response->setStatusCode($code)->setJSON(['message' => $msg]);
    }
}
