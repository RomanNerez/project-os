<?php

namespace App\Containers\AppSection\Release\Tests\Functional\WEB;

use App\Containers\AppSection\Authorization\Enums\Permission;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Release\UI\WEB\Controllers\CreateReleaseController;
use App\Containers\AppSection\User\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CreateReleaseController::class)]
final class CreateReleaseTest extends WebTestCase
{
    /**
     * @return void
     */
    public function testCreatesReleaseAsDraft(): void
    {
        $this->actingAs(User::factory()->withWorkspacePermissions(Permission::RELEASES_MANAGE)->createOne(), 'web');

        $this->store([])->assertRedirect()->assertSessionHasNoErrors();

        $release = Release::sole();
        self::assertSame('1.4.0', $release->version);
        self::assertSame('<p>Новий розділ</p>', $release->body);
        self::assertNull($release->published_at);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidVersions(): array
    {
        return [
            'prefixed' => ['v1.4'],
            'two parts' => ['1.4'],
            'prefixed full' => ['v1.4.0'],
        ];
    }

    /**
     * @param string $version
     * @return void
     */
    #[DataProvider('invalidVersions')]
    public function testRejectsInvalidVersionFormat(string $version): void
    {
        $this->actingAs(User::factory()->superAdmin()->createOne(), 'web');

        $this->store(['version' => $version])->assertSessionHasErrors('version');

        self::assertSame(0, Release::count());
    }

    /**
     * @return void
     */
    public function testRejectsDuplicateVersion(): void
    {
        Release::factory()->createOne(['version' => '1.4.0']);
        $this->actingAs(User::factory()->superAdmin()->createOne(), 'web');

        $this->store([])->assertSessionHasErrors('version');

        self::assertSame(1, Release::count());
    }

    /**
     * @return void
     */
    public function testRejectsEmptyBody(): void
    {
        $this->actingAs(User::factory()->superAdmin()->createOne(), 'web');

        $this->store(['body' => ''])->assertSessionHasErrors('body');

        self::assertSame(0, Release::count());
    }

    /**
     * @return void
     */
    public function testUserWithoutPermissionIsForbidden(): void
    {
        $this->actingAs(User::factory()->createOne(), 'web');

        $this->store([])->assertForbidden();

        self::assertSame(0, Release::count());
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function store(array $overrides): TestResponse
    {
        return $this->post(route('settings.releases.store'), [
            'version' => '1.4.0',
            'body' => '<p>Новий розділ</p>',
            ...$overrides,
        ]);
    }
}
