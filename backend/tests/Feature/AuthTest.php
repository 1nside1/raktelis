<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_signs_in_and_stores_a_lowercase_email_and_a_hashed_password(): void
    {
        $this->postJson('/api/auth/register', ['name' => 'Jonas', 'email' => 'Jonas@Example.com', 'password' => 'long-enough'])
            ->assertCreated()
            ->assertExactJson(['data' => ['name' => 'Jonas', 'email' => 'jonas@example.com', 'is_demo' => false]]);

        $this->getJson('/api/auth/me')->assertJsonPath('data.email', 'jonas@example.com');
        $this->assertTrue(Hash::check('long-enough', User::sole()->password));
    }

    #[DataProvider('invalidAccounts')]
    public function test_register_rejects(array $change, string $field): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/auth/register', ['name' => 'Jonas', 'email' => 'new@example.com', 'password' => 'long-enough', ...$change])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public static function invalidAccounts(): array
    {
        return [
            'a used email in other letters' => [['email' => 'TAKEN@example.com'], 'email'],
            'the demo email' => [['email' => 'demo@raktelis.example'], 'email'],
            'something that is not an email' => [['email' => 'jonas'], 'email'],
            'a list as email' => [['email' => ['a@example.com']], 'email'],
            'a short password' => [['password' => '1234567'], 'password'],
            'no name' => [['name' => ' '], 'name'],
            'a null byte in the name' => [['name' => "Jo\0nas"], 'name'],
            'a control character in the name' => [['name' => "Jo\x1Bnas"], 'name'],
            'a null byte in the email' => [['email' => "new\0x@example.com"], 'email'],
            'a null byte in the password' => [['password' => "long\0enough"], 'password'],
            'a line break in the password' => [['password' => "long-enough\n"], 'password'],
            '25 letters with 75 bytes as password' => [['password' => str_repeat('€', 25)], 'password'],
        ];
    }

    public function test_a_password_of_exactly_72_bytes_is_accepted(): void
    {
        $password = str_repeat('€', 24);

        $this->postJson('/api/auth/register', ['name' => 'Jonas', 'email' => 'new@example.com', 'password' => $password])->assertCreated();
        $this->assertTrue(Hash::check($password, User::sole()->password));
    }

    #[DataProvider('brokenTexts')]
    public function test_broken_utf8_is_rejected(string $path, string $field): void
    {
        // As a form, because JSON cannot contain broken UTF-8.
        $form = ['name' => 'Jonas', 'email' => 'new@example.com', 'password' => 'long-enough'];
        $form[$field] = "\xFF".$form[$field];

        $this->post("/api/auth/{$path}", $form, ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);
    }

    public static function brokenTexts(): array
    {
        return [['register', 'name'], ['register', 'email'], ['register', 'password'], ['login', 'email'], ['login', 'password']];
    }

    public function test_sign_in_with_a_null_byte_is_an_ordinary_mistake(): void
    {
        $this->login("jonas\0x@example.com", 'long-enough')->assertUnprocessable()->assertOnlyJsonValidationErrors('email');
        $this->login('jonas@example.com', "long\0enough")->assertUnprocessable()->assertOnlyJsonValidationErrors('password');
    }

    public function test_the_same_new_email_twice_at_the_same_moment_is_rejected(): void
    {
        // Another request saves the email after our check, but before we save it.
        User::creating(fn () => DB::table('users')->insert(['name' => 'First', 'email' => 'new@example.com', 'password' => 'x']));

        $this->postJson('/api/auth/register', ['name' => 'Second', 'email' => 'new@example.com', 'password' => 'long-enough'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'This email already has an account.']);
        $this->assertGuest();
    }

    public function test_the_database_refuses_an_email_with_capital_letters(): void
    {
        $this->expectException(QueryException::class);

        User::factory()->create(['email' => 'Jonas@example.com']);
    }

    public function test_login_ignores_capital_letters_and_gives_the_same_answer_for_a_wrong_email_or_password(): void
    {
        User::factory()->create(['email' => 'jonas@example.com', 'password' => 'long-enough']);

        $wrongPassword = $this->login('jonas@example.com', 'wrong')->assertUnprocessable();
        $wrongEmail = $this->login('nobody@example.com', 'wrong')->assertUnprocessable();
        $this->assertSame($wrongPassword->json(), $wrongEmail->json());
        $this->assertGuest();

        $this->login('JONAS@example.com', 'long-enough')->assertOk()->assertJsonPath('data.email', 'jonas@example.com');
        $this->assertAuthenticated();
    }

    public function test_the_session_id_changes_at_sign_in_and_the_old_session_ends_at_sign_out(): void
    {
        // Real sessions in the database, as in production.
        config(['session.driver' => 'database']);
        User::factory()->create(['email' => 'jonas@example.com', 'password' => 'long-enough']);

        $guest = $this->sessionCookie($this->getJson('/api/auth/me'));
        $signedIn = $this->sessionCookie($this->useSession($guest)->login('jonas@example.com', 'long-enough')->assertOk());

        $this->assertNotSame($guest, $signedIn);
        $this->assertDatabaseMissing('sessions', ['id' => $guest]);
        $this->assertDatabaseHas('sessions', ['id' => $signedIn, 'user_id' => User::sole()->id]);

        $signedOut = $this->sessionCookie($this->useSession($signedIn)->postJson('/api/auth/logout')->assertOk());

        $this->assertNotSame($signedIn, $signedOut);
        $this->assertDatabaseMissing('sessions', ['id' => $signedIn]);
        // Someone who copied the old cookie is a guest.
        $this->useSession($signedIn)->getJson('/api/auth/me')->assertExactJson(['data' => null]);
    }

    public function test_the_session_cookie_is_secure_http_only_and_same_site_lax(): void
    {
        config(['session.secure' => true]); // the Dockerfile sets SESSION_SECURE_COOKIE=true

        $cookie = $this->getJson('/api/auth/me')->getCookie(config('session.cookie'), decrypt: false);

        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    #[DataProvider('sessionPosts')]
    public function test_a_post_without_a_valid_token_is_rejected(string $path): void
    {
        $this->turnOnCsrfCheck();

        $this->postJson($path)->assertStatus(419);
        $this->postJson($path, headers: ['X-CSRF-TOKEN' => 'wrong'])->assertStatus(419);
        $this->postJson($path, headers: ['Sec-Fetch-Site' => 'cross-site'])->assertStatus(419);
    }

    public static function sessionPosts(): array
    {
        return array_map(fn (string $name) => ["/api/auth/{$name}"], ['register', 'login', 'demo', 'logout']);
    }

    public function test_a_post_with_a_valid_token_or_from_our_own_page_is_accepted(): void
    {
        $this->turnOnCsrfCheck();

        $this->withSession(['_token' => 'right'])->postJson('/api/auth/logout', headers: ['X-CSRF-TOKEN' => 'right'])->assertOk();
        // Browsers write this header themselves. A page on another website cannot change it.
        $this->postJson('/api/auth/logout', headers: ['Sec-Fetch-Site' => 'same-origin'])->assertOk();
    }

    public function test_every_post_route_is_protected_or_does_not_use_the_session(): void
    {
        $withoutProtection = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('POST', $route->methods()) && ! in_array('web', $route->gatherMiddleware()))
            ->map->uri()->values()->all();

        $this->assertSame(['api/cart/quote'], $withoutProtection);
        $this->postJson('/api/cart/quote', ['items' => []])->assertOk()->assertCookieMissing(config('session.cookie'));
    }

    public function test_a_sixth_attempt_is_blocked_for_this_ip_but_not_for_the_owner_of_the_email(): void
    {
        User::factory()->create(['email' => 'jonas@example.com', 'password' => 'long-enough']);

        for ($i = 0; $i < 5; $i++) {
            $this->login('jonas@example.com', 'wrong', ip: '198.51.100.1')->assertUnprocessable();
        }

        $this->login('Jonas@example.com', 'long-enough', ip: '198.51.100.1')->assertTooManyRequests();
        $this->login('jonas@example.com', 'long-enough', ip: '198.51.100.2')->assertOk();
    }

    public function test_one_ip_can_try_twenty_times_in_a_minute_with_different_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->login("user{$i}@example.com", 'wrong')->assertUnprocessable();
        }

        $this->login('user20@example.com', 'wrong')->assertTooManyRequests();
    }

    public function test_demo_button(): void
    {
        $this->postJson('/api/auth/demo')->assertStatus(503);

        $this->seed(DemoUserSeeder::class);
        $password = User::sole()->password;
        $this->seed(DemoUserSeeder::class); // again: changes nothing

        $this->assertSame($password, User::sole()->password);
        $this->postJson('/api/auth/demo')->assertOk()
            ->assertExactJson(['data' => ['name' => 'Demo user', 'email' => User::DEMO_EMAIL, 'is_demo' => true]]);
        $this->assertAuthenticated();
    }

    private function login(string $email, string $password, string $ip = '198.51.100.9')
    {
        return $this->postJson('/api/auth/login', compact('email', 'password'), ['CF-Connecting-IP' => $ip]);
    }

    /** Laravel switches the check off in tests. Any other name than "testing" switches it on again. */
    private function turnOnCsrfCheck(): void
    {
        $this->app['env'] = 'local';
    }

    /** The id of the session that this answer's cookie belongs to. */
    private function sessionCookie($response): string
    {
        return $response->getCookie(config('session.cookie'))->getValue();
    }

    /** Sends the cookie of this session, as a browser would. */
    private function useSession(string $id): static
    {
        $this->app['auth']->forgetGuards(); // each request must find the user from the cookie

        return $this->withCredentials()->withCookie(config('session.cookie'), $id);
    }
}
