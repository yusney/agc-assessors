<?php

declare(strict_types=1);

namespace Tests\Unit\Providers;

use App\Models\User;
use App\Policies\MediaPolicy;
use App\Policies\UserPolicy;
use App\Providers\AppServiceProvider;
use Awcodes\Curator\Models\Media;
use PHPUnit\Framework\TestCase;

final class AppServiceProviderTest extends TestCase
{
    public function test_agc_model_class_resolves_to_correct_policy_name(): void
    {
        $policy = AppServiceProvider::guessPolicyName(
            'AGC\\Infrastructure\\Persistence\\Eloquent\\Models\\NewsModel',
        );

        $this->assertSame('App\\Policies\\NewsModelPolicy', $policy);
    }

    public function test_agc_team_member_model_resolves_to_correct_policy_name(): void
    {
        $policy = AppServiceProvider::guessPolicyName(
            'AGC\\Infrastructure\\Persistence\\Eloquent\\Models\\TeamMemberModel',
        );

        $this->assertSame('App\\Policies\\TeamMemberModelPolicy', $policy);
    }

    public function test_user_and_media_resolve_to_their_policies(): void
    {
        $this->assertSame(UserPolicy::class, AppServiceProvider::guessPolicyName(User::class));
        $this->assertSame(MediaPolicy::class, AppServiceProvider::guessPolicyName(Media::class));
    }

    public function test_arbitrary_model_outside_agc_namespace_returns_null(): void
    {
        $policy = AppServiceProvider::guessPolicyName('Illuminate\\Foundation\\Auth\\User');

        $this->assertNull($policy);
    }
}
