<?php

use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('brevo mail transport sends notification payload over HTTPS', function () {
    Http::fake([
        'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<test-id>'], 201),
    ]);

    config()->set('mail.default', 'brevo');
    config()->set('services.brevo.key', 'xkeysib-test-key');

    $user = User::factory()->create([
        'name' => 'Angelo Ang',
        'email' => 'angelo@example.com',
        'role' => 'student',
    ]);

    $user->notify(new RegistrationConfirmedNotification('1234567890'));

    Http::assertSent(function (Request $request) {
        $data = $request->data();

        return $request->url() === 'https://api.brevo.com/v3/smtp/email'
            && $request->hasHeader('api-key', 'xkeysib-test-key')
            && $data['to'][0]['email'] === 'angelo@example.com'
            && str_contains($data['htmlContent'] ?? '', '1234567890');
    });
});
