<?php

use App\Models\User;
use App\Services\ProfileApiService;
use Auth0\Laravel\Entities\CredentialEntity;
use Auth0\Laravel\Guards\GuardContract;
use Illuminate\Support\Facades\Http;

function actingAsProfileUser(array $permissions = []): User
{
    $user = new User(['user_id' => '1000000000', 'name' => 'Test User']);
    $credential = CredentialEntity::create(
        user: $user,
        accessToken: 'test-token',
        accessTokenDecoded: ['permissions' => $permissions],
    );
    auth('auth0-session')->setImpersonating($credential, GuardContract::SOURCE_SESSION);
    test()->actingAs($user, 'auth0-session');

    return $user;
}

function completeProfile(array $overrides = []): array
{
    return array_merge([
        'odsOrganisation' => ['org_id' => 'RX1', 'name' => 'NHS Hospitals'],
        'organisationName' => null,
        'afcBand' => ['id' => 5, 'code' => '5', 'name' => 'Band 5'],
        'region' => ['id' => 3, 'code' => 'NW', 'name' => 'North West'],
    ], $overrides);
}

beforeEach(function () {
    config(['app.profile_api_url' => 'https://profile.test/api']);
});

it('allows access when the profile has all mandatory fields', function () {
    Http::fake(['profile.test/*' => Http::response(['data' => completeProfile()])]);
    actingAsProfileUser();

    $this->get(route('frameworks'))->assertOk();

    Http::assertSent(fn ($request) => $request->url() === 'https://profile.test/api/v2/user/profile'
        && $request->hasHeader('Authorization', 'Bearer test-token'));
});

it('redirects to the profile incomplete page when mandatory fields are missing', function () {
    Http::fake(['profile.test/*' => Http::response(['data' => completeProfile([
        'odsOrganisation' => null,
        'afcBand' => null,
    ])])]);
    actingAsProfileUser();

    $this->get(route('frameworks'))->assertRedirect(route('profile-incomplete'));

    $this->get(route('profile-incomplete'))
        ->assertOk()
        ->assertSee(__('pages.profile-incomplete.title'))
        ->assertSee('Organisation')
        ->assertSee('Band')
        ->assertDontSee('<li>Region</li>', false)
        ->assertSee(config('app.profile_url'));
});

it('blocks the admin panel when mandatory fields are missing', function () {
    Http::fake(['profile.test/*' => Http::response(['data' => completeProfile(['region' => null])])]);
    actingAsProfileUser(['framework:viewAny']);

    $this->get('/admin')->assertRedirect(route('profile-incomplete'));
});

it('redirects away from the profile incomplete page once the profile is complete', function () {
    Http::fake(['profile.test/*' => Http::response(['data' => completeProfile()])]);
    actingAsProfileUser();

    $this->get(route('profile-incomplete'))->assertRedirect(route('frameworks'));
});

it('allows access when the profile api is unavailable', function () {
    Http::fake(['profile.test/*' => Http::response([], 500)]);
    actingAsProfileUser();

    $this->get(route('frameworks'))->assertOk();
});

it('checks the profile api on each request', function () {
    Http::fakeSequence('profile.test/*')
        ->push(['data' => completeProfile(['region' => null])])
        ->push(['data' => completeProfile()]);
    actingAsProfileUser();

    $this->get(route('frameworks'))->assertRedirect(route('profile-incomplete'));
    $this->get(route('frameworks'))->assertOk();
});

it('treats free text values as present', function (array $overrides) {
    expect(app(ProfileApiService::class)->findMissingFields(completeProfile($overrides)))->toBe([]);
})->with([
    'organisation name' => [['odsOrganisation' => null, 'organisationName' => 'My Trust']],
    'other band' => [['afcBand' => 'Band other']],
    'other region' => [['region' => 'Scotland']],
]);

it('treats empty values as missing', function () {
    $profile = [
        'odsOrganisation' => ['org_id' => null, 'name' => null],
        'organisationName' => ' ',
        'afcBand' => null,
        'region' => '',
    ];

    expect(app(ProfileApiService::class)->findMissingFields($profile))
        ->toBe(['Organisation', 'Band', 'Region']);
});
