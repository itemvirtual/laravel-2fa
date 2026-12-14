<?php

namespace Itemvirtual\Laravel2fa\Tests\Feature;

use Illuminate\Http\Request;
use Itemvirtual\Laravel2fa\Laravel2faFacade as Laravel2fa;
use Itemvirtual\Laravel2fa\Tests\TestCase;

class RecoveryCodesDisabledTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTwoFactorTables();

        config()->set('laravel-2fa.enable_recovery_codes', false);
        config()->set('laravel-2fa.guards.web.views.challenge', 'laravel-2fa::challenge');
    }

    private function pending($id): array
    {
        return ['laravel-2fa.web.pending' => ['id' => $id, 'remember' => false]];
    }

    public function test_challenge_view_hides_the_recovery_mode()
    {
        $user = $this->createUser(true);

        $this->withSession($this->pending($user->id))
            ->get('/two-factor/challenge')
            ->assertOk()
            ->assertSee('name="code"', false)
            ->assertDontSee('name="recovery_code"', false)
            ->assertDontSee('function l2faSetMode(mode)', false);
    }

    public function test_recovery_code_is_ignored_in_the_challenge()
    {
        $user = $this->createUser(true);

        $this->withSession($this->pending($user->id))
            ->post('/two-factor/challenge', ['recovery_code' => $user->getRecoveryCodes()[0]])
            ->assertSessionHasErrors('code');

        $this->assertGuest('web');
        $this->assertCount(8, $user->fresh()->getRecoveryCodes());
    }

    public function test_download_redirects()
    {
        $user = $this->createUser(true);

        $this->actingAs($user, 'web')
            ->get('/two-factor/recovery-codes/download')
            ->assertRedirect('/dashboard');
    }

    public function test_regenerate_does_not_change_the_codes()
    {
        $user = $this->createUser(true);
        $codes = $user->getRecoveryCodes();

        $this->assertSame([], Laravel2fa::regenerateRecoveryCodes(Request::create('/'), $user));
        $this->assertSame($codes, $user->fresh()->getRecoveryCodes());
    }

    public function test_form_fields_hide_the_recovery_codes_options()
    {
        $user = $this->createUser(true);
        $this->actingAs($user, 'web');

        $html = Laravel2fa::formFields('web', $user)->render();

        $this->assertStringNotContainsString('name="two_factor_regenerate_codes"', $html);
        $this->assertStringNotContainsString('recovery-codes/download', $html);
    }
}
