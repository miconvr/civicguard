<?php

use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use App\Services\AiRouter;
use App\Services\TextBeeSmsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function fakeTextBeeApi(): void
{
    config(['services.textbee.api_key' => 'test-textbee-key']);
    Http::fake([
        'https://api.textbee.dev/api/v1/gateway/send-sms' => Http::response([
            'data' => ['smsBatchId' => 'test-batch-id'],
        ]),
    ]);
}

function verifiedSmsStaff(string $role, string $phoneNumber): User
{
    return User::factory()->create([
        'role' => $role,
        'phone_number' => $phoneNumber,
        'phone_number_verified_at' => now(),
        'sms_case_alerts_enabled' => true,
    ]);
}

test('staff verify a Philippine mobile number before enabling SMS alerts', function () {
    fakeTextBeeApi();
    $tanod = User::factory()->create(['role' => 'tanod']);

    $this->actingAs($tanod)
        ->post(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertSessionHas('sms_verification_pending', true)
        ->assertSessionHas('sms_phone_number', '+639171234567');

    $this->actingAs($tanod)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSeeInOrder(['name="code"', '<details', 'Change phone number or resend code', 'name="phone_number"', '</details>'], false);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
        && $request->hasHeader('x-api-key', 'test-textbee-key')
        && $request['recipients'] === ['+639171234567']
        && str_contains($request['message'], 'verification code'));

    $verificationMessage = Http::recorded()->first()[0]['message'];
    preg_match('/code: (\d{6})/', $verificationMessage, $matches);

    expect($matches)->toHaveKey(1);

    $origin = parse_url(config('app.url'), PHP_URL_HOST);
    expect(str_ends_with($verificationMessage, "\n@{$origin} #{$matches[1]}"))->toBeTrue();

    $this->actingAs($tanod)
        ->post(route('profile.sms.verify'), ['code' => $matches[1]])
        ->assertSessionHas('sms_status');

    expect($tanod->fresh()->phone_number)->toBe('+639171234567')
        ->and($tanod->fresh()->phone_number_verified_at)->not->toBeNull()
        ->and($tanod->fresh()->sms_case_alerts_enabled)->toBeFalse();

    $this->actingAs($tanod)
        ->patch(route('profile.sms.update'), ['sms_case_alerts_enabled' => '1'])
        ->assertSessionHas('sms_status');

    expect($tanod->fresh()->sms_case_alerts_enabled)->toBeTrue();
});

test('unverified staff can add a phone number before requesting a code', function () {
    $tanod = User::factory()->create(['role' => 'tanod']);

    $this->actingAs($tanod)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('data-pending="false"', false)
        ->assertSee('x-show="!pending && !verified"', false)
        ->assertSee('id="sms-phone-number"', false)
        ->assertSee('>+63</span>', false)
        ->assertSee('maxlength="10"', false)
        ->assertSee('pattern="9[0-9]{9}"', false)
        ->assertSee('x-show="pending && !codeExpired"', false)
        ->assertDontSee('Six-digit verification code');
});

test('expired verification challenges clear the pending code prompt', function () {
    fakeTextBeeApi();
    $tanod = User::factory()->create(['role' => 'tanod']);

    $this->actingAs($tanod)
        ->postJson(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertOk()
        ->assertSessionHas('sms_verification_pending', true)
        ->assertSessionHas('sms_verification_expires_at');

    $this->travel(6)->minutes();

    $this->actingAs($tanod)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('data-pending="false"', false)
        ->assertSee('data-code-expired="true"', false)
        ->assertSee('x-show="pending && !codeExpired"', false)
        ->assertSessionMissing('sms_verification_pending');
});

test('phone verification accepts only ten digits after the fixed +63 prefix', function () {
    $tanod = User::factory()->create(['role' => 'tanod']);

    foreach (['09171234567', '+639171234567'] as $phoneNumber) {
        $this->actingAs($tanod)
            ->postJson(route('profile.sms.send-code'), ['phone_number' => $phoneNumber])
            ->assertStatus(422)
            ->assertJsonPath('errors.phone_number.0', __('Enter exactly 10 digits after +63, starting with 9.'));
    }

    Http::assertNothingSent();
});

test('rate limited SMS verification requests return to the profile with a cooldown message', function () {
    fakeTextBeeApi();
    $tanod = User::factory()->create(['role' => 'tanod']);

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($tanod)
            ->from(route('profile.edit'))
            ->post(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
            ->assertRedirect(route('profile.edit'));
    }

    $this->actingAs($tanod)
        ->from(route('profile.edit'))
        ->post(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('sms_cooldown_message', __('Too many verification codes were requested. Wait 15 minutes before requesting another.'))
        ->assertSessionHas('sms_verification_pending', true)
        ->assertSessionHasInput('phone_number', '9171234567');

    Http::assertSentCount(3);
});

test('AJAX SMS code requests return clear success and cooldown responses without redirects', function () {
    fakeTextBeeApi();
    $tanod = User::factory()->create(['role' => 'tanod']);

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($tanod)
            ->postJson(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('pending', true)
            ->assertSessionHas('sms_verification_pending', true);
    }

    $this->actingAs($tanod)
        ->postJson(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertTooManyRequests()
        ->assertJsonPath('success', false)
        ->assertJsonPath('pending', true)
        ->assertJsonPath('code_expired', false)
        ->assertJsonPath('message', __('Too many verification codes were requested. Wait 15 minutes before requesting another.'))
        ->assertSessionHas('sms_cooldown_message', __('Too many verification codes were requested. Wait 15 minutes before requesting another.'));

    $this->actingAs($tanod)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('data-rate-limit-message="'.__('Too many verification codes were requested. Wait 15 minutes before requesting another.').'"', false);

    Http::assertSentCount(3);
});

test('rate limit hides an expired verification code prompt', function () {
    fakeTextBeeApi();
    $tanod = User::factory()->create(['role' => 'tanod']);

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($tanod)
            ->postJson(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
            ->assertOk();
    }

    $this->travel(6)->minutes();

    $this->actingAs($tanod)
        ->postJson(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertTooManyRequests()
        ->assertJsonPath('pending', false)
        ->assertJsonPath('code_expired', true)
        ->assertSessionMissing('sms_verification_pending');
});

test('AJAX SMS code requests surface TextBee delivery acceptance failures', function () {
    config(['services.textbee.api_key' => 'test-textbee-key']);
    Http::fake([
        'https://api.textbee.dev/api/v1/gateway/send-sms' => Http::response([], 503),
    ]);
    $tanod = User::factory()->create(['role' => 'tanod']);

    $this->actingAs($tanod)
        ->postJson(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertStatus(502)
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.phone_number.0', __('We could not send a verification code. Please try again later.'));
});

test('AJAX staff can verify their number and save SMS alerts without redirects', function () {
    fakeTextBeeApi();
    $tanod = User::factory()->create(['role' => 'tanod']);

    $this->actingAs($tanod)
        ->postJson(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertOk()
        ->assertJsonPath('phone_number', '+639171234567')
        ->assertSessionHas('sms_phone_number', '+639171234567');

    $this->actingAs($tanod)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('data-pending="true"', false)
        ->assertSee('+639171234567');

    $message = Http::recorded()->first()[0]['message'];
    preg_match('/code: (\d{6})/', $message, $matches);

    expect($matches)->toHaveKey(1);

    $wrongCode = $matches[1] === '100000' ? '100001' : '100000';

    $this->actingAs($tanod)
        ->postJson(route('profile.sms.verify'), ['code' => $wrongCode])
        ->assertStatus(422)
        ->assertJsonPath('pending', true)
        ->assertJsonPath('errors.code.0', __('That verification code is incorrect.'))
        ->assertSessionHas('sms_verification_pending', true);

    $this->actingAs($tanod)
        ->postJson(route('profile.sms.verify'), ['code' => $matches[1]])
        ->assertOk()
        ->assertJsonPath('verified', true)
        ->assertJsonPath('phone_number', '+639171234567')
        ->assertSessionMissing('sms_verification_pending')
        ->assertSessionMissing('sms_phone_number');

    $this->actingAs($tanod)
        ->patchJson(route('profile.sms.update'), ['sms_case_alerts_enabled' => '1'])
        ->assertOk()
        ->assertJsonPath('enabled', true);

    expect($tanod->fresh()->phone_number)->toBe('+639171234567')
        ->and($tanod->fresh()->phone_number_verified_at)->not->toBeNull()
        ->and($tanod->fresh()->sms_case_alerts_enabled)->toBeTrue();
});

test('new reports text only opted-in verified admins and officials with generic content', function () {
    fakeTextBeeApi();
    $official = verifiedSmsStaff('official', '+639171111111');
    verifiedSmsStaff('tanod', '+639172222222');
    User::factory()->create([
        'role' => 'official',
        'phone_number' => '+639173333333',
        'phone_number_verified_at' => now(),
        'sms_case_alerts_enabled' => false,
    ]);
    $resident = User::factory()->create(['role' => 'resident']);
    $category = ReportCategory::create(['name' => 'Private Test Category', 'default_severity' => 'low']);
    $this->mock(AiRouter::class)->shouldReceive('generateText')->andReturn(null);

    $this->actingAs($resident)
        ->post(route('reports.store'), [
            'category_id' => $category->id,
            'description' => 'Sensitive report description must not be sent by SMS.',
            'location_text' => 'Private Test Location',
        ])
        ->assertRedirect(route('reports.index'));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['recipients'] === ['+639171111111']
        && ! str_contains($request['message'], 'Sensitive report description')
        && ! str_contains($request['message'], 'Private Test Location')
        && ! str_contains($request['message'], 'Private Test Category'));

    expect($official->sms_case_alerts_enabled)->toBeTrue();
});

test('assignment alerts go only to a newly assigned opted-in tanod', function () {
    fakeTextBeeApi();
    $official = User::factory()->create(['role' => 'official']);
    $tanod = verifiedSmsStaff('tanod', '+639174444444');
    $replacementTanod = verifiedSmsStaff('tanod', '+639175555555');
    $resident = User::factory()->create(['role' => 'resident']);
    $category = ReportCategory::create(['name' => 'Assignment Test', 'default_severity' => 'low']);
    $report = Report::create([
        'user_id' => $resident->id,
        'category_id' => $category->id,
        'description' => 'Private assignment details.',
        'location_text' => 'Private assignment location',
        'severity' => 'low',
        'status' => 'pending',
    ]);

    $this->actingAs($official)
        ->patch(route('admin.reports.update', $report), ['assigned_to' => $tanod->id])
        ->assertSessionHas('status');

    Http::assertSentCount(1);
    $this->actingAs($official)
        ->patch(route('admin.reports.assign', $report), ['assigned_to' => $tanod->id])
        ->assertSessionHas('status');

    Http::assertSentCount(1);
    $this->actingAs($official)
        ->patch(route('admin.reports.update', $report), ['assigned_to' => $replacementTanod->id])
        ->assertSessionHas('status');

    $sentNumbers = Http::recorded()->map(fn (array $recorded) => $recorded[0]['recipients'][0])->all();

    expect($sentNumbers)->toBe(['+639174444444', '+639175555555']);
    Http::assertSent(fn (Request $request) => $request['recipients'] === ['+639174444444']
        && ! str_contains($request['message'], 'Private assignment details')
        && ! str_contains($request['message'], 'Private assignment location'));

    $this->actingAs($official)
        ->patch(route('admin.reports.assign', $report), ['assigned_to' => $replacementTanod->id])
        ->assertSessionHas('status');

    Http::assertSentCount(2);
});

test('staff cannot enable SMS alerts without a verified phone number', function () {
    $tanod = User::factory()->create(['role' => 'tanod']);

    $this->actingAs($tanod)
        ->patch(route('profile.sms.update'), ['sms_case_alerts_enabled' => '1'])
        ->assertSessionHasErrors('sms_case_alerts_enabled');

    expect($tanod->fresh()->sms_case_alerts_enabled)->toBeFalse();
});

test('staff cannot enable SMS alerts without provider configuration', function () {
    config(['services.textbee.api_key' => null]);
    $tanod = User::factory()->create([
        'role' => 'tanod',
        'phone_number' => '+639176666666',
        'phone_number_verified_at' => now(),
    ]);

    $this->actingAs($tanod)
        ->patch(route('profile.sms.update'), ['sms_case_alerts_enabled' => '1'])
        ->assertSessionHasErrors('sms_case_alerts_enabled');

    expect($tanod->fresh()->sms_case_alerts_enabled)->toBeFalse();
});

test('TextBee response must include a batch id to count as accepted', function () {
    config(['services.textbee.api_key' => 'test-textbee-key']);
    Http::fake([
        'https://api.textbee.dev/api/v1/gateway/send-sms' => Http::response(['data' => []]),
    ]);

    $sms = app(TextBeeSmsService::class);

    expect($sms->sendVerificationCode('+639171234567', '123456', 1))->toBeFalse();
});

test('SMS preferences are available only to staff', function () {
    $tanod = User::factory()->create(['role' => 'tanod']);
    $resident = User::factory()->create(['role' => 'resident']);

    $this->actingAs($tanod)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('SMS case alerts');

    $this->actingAs($resident)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('SMS case alerts');

    $this->actingAs($resident)
        ->post(route('profile.sms.send-code'), ['phone_number' => '9171234567'])
        ->assertForbidden();
});

test('assignment remains saved and reports SMS delivery failures', function () {
    config(['services.textbee.api_key' => 'test-textbee-key']);
    Http::fake([
        'https://api.textbee.dev/api/v1/gateway/send-sms' => Http::response(['error' => 'rejected'], 503),
    ]);

    $official = User::factory()->create(['role' => 'official']);
    $tanod = verifiedSmsStaff('tanod', '+639175555555');
    $resident = User::factory()->create(['role' => 'resident']);
    $category = ReportCategory::create(['name' => 'SMS Failure Test', 'default_severity' => 'low']);
    $report = Report::create([
        'user_id' => $resident->id,
        'category_id' => $category->id,
        'description' => 'SMS delivery failure details.',
        'location_text' => 'SMS failure test location',
        'severity' => 'low',
        'status' => 'pending',
    ]);

    $this->actingAs($official)
        ->patch(route('admin.reports.assign', $report), ['assigned_to' => $tanod->id])
        ->assertSessionHas('error', __('Tanod assigned, but the SMS alert could not be sent. Please check SMS configuration.'));

    expect($report->fresh()->assigned_to)->toBe($tanod->id);
});
