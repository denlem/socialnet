<?php
declare(strict_types=1);

namespace App\Tests\Unit\ResponseDataCreator;

use App\Service\ResponseDataCreator\UserImageUrlCreator;
use App\Service\Image\UserImageUploader\BaseImageUploader;
use App\Constants\ImagesConstant;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserImageUrlCreatorTest extends TestCase
{
    private BaseImageUploader $baseImageUploader;
    private UserImageUrlCreator $userImageUrlCreator;

    protected function setUp(): void
    {
        $this->baseImageUploader = $this->createMock(BaseImageUploader::class);
        $this->userImageUrlCreator = new UserImageUrlCreator($this->baseImageUploader);
    }

    #[DataProvider('usersImagesProvider')]
    public function testBuildsUsersUrlsWhenImagesProvided(array $user): void
    {
        $this->baseImageUploader
            ->expects($this->once())
            ->method('getUserImagesUrl')
            ->with($user['id'], ImagesConstant::USER_PROFILE_IMAGE_FOLDER)
            ->willReturn("/uploads/users/{$user['id']}/profile/");

        $result = $this->userImageUrlCreator->getUserImages($user);

        self::assertSame("/uploads/users/{$user['id']}/profile/{$user['imageUrl']}", $result['imageUrl']);
        self::assertSame("/uploads/users/{$user['id']}/profile/{$user['imageSmallUrl']}", $result['imageSmallUrl']);
    }

    public static function usersImagesProvider(): array
    {
        return [
            [[
                 'id' => 10,
                 'imageUrl' => 'orig.jpg',
                 'imageSmallUrl' => 'small.jpg',
             ]],
            [[
                 'id' => 15,
                 'imageUrl' => 'orig15.jpg',
                 'imageSmallUrl' => 'small15.jpg',
             ]],
        ];
    }

    public function testReturnsNoImageWhenFieldsAreEmpty(): void
    {
        $user = [
            'id' => 11,
            'imageUrl' => '',
            'imageSmallUrl' => null,
        ];

        $this->baseImageUploader
            ->expects($this->once())
            ->method('getUserImagesUrl')
            ->with(11, ImagesConstant::USER_PROFILE_IMAGE_FOLDER)
            ->willReturn('/uploads/users/11/profile/');

        $result = $this->userImageUrlCreator->getUserImages($user);

        self::assertSame(ImagesConstant::NO_IMAGE, $result['imageUrl']);
        self::assertSame(ImagesConstant::NO_IMAGE, $result['imageSmallUrl']);
    }
}