<?php

namespace App\Http\Controllers;

use App\Services\TrainingCertificates;
use Illuminate\Http\Response;

/** Public certificate check (/verify/{code}). Shows only what is printed on the certificate. Never cached. */
class VerifyCertificateController extends Controller
{
    public function __invoke(TrainingCertificates $certificates, string $code): Response
    {
        $result = $certificates->verify($code);

        return response()
            ->view('certificates.verify', ['result' => $result], $result['status'] === 'not_found' ? 404 : 200)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
