<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exception\ValidationException;
use App\Model\Enums\Role;
use App\Model\User;
use App\Service\ImageUploadService;
use App\Service\UserService;
use PHPUnit\Framework\TestCase;

final class ImageUploadServiceTest extends TestCase
{
    private string $tempDir;
    private ImageUploadService $uploadService;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wdpai_avatars_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0755, true);
        $this->uploadService = new ImageUploadService($this->tempDir, '/uploads/avatars', ImageUploadService::MAX_FILE_SIZE);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            foreach (glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            @rmdir($this->tempDir);
        }
    }

    public function testValidPngIsSavedWithRandomNameAndResizedTo256(): void
    {
        $tmpPng = $this->createSamplePng(400, 300);

        try {
            $relativePath = $this->uploadService->uploadAvatar([
                'name' => '../../malicious_name.PNG',
                'type' => 'image/png',
                'tmp_name' => $tmpPng,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tmpPng),
            ]);

            $this->assertMatchesRegularExpression('~^/uploads/avatars/[0-9a-f]{32}\.png$~', $relativePath);

            $savedFile = $this->tempDir . DIRECTORY_SEPARATOR . basename($relativePath);
            $this->assertFileExists($savedFile);

            $dimensions = getimagesize($savedFile);
            $this->assertIsArray($dimensions);
            $this->assertSame(256, $dimensions[0]);
            $this->assertSame(256, $dimensions[1]);
        } finally {
            @unlink($tmpPng);
        }
    }

    public function testRejectsOversizedFile(): void
    {
        $tmpPng = $this->createSamplePng(64, 64);

        try {
            $smallLimitService = new ImageUploadService($this->tempDir, '/uploads/avatars', 100);
            $this->expectException(ValidationException::class);

            $smallLimitService->uploadAvatar([
                'name' => 'avatar.png',
                'type' => 'image/png',
                'tmp_name' => $tmpPng,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tmpPng),
            ]);
        } finally {
            @unlink($tmpPng);
        }
    }

    public function testRejectsPhpScriptDisguisedAsPng(): void
    {
        $fakeFile = tempnam(sys_get_temp_dir(), 'spoof_');
        file_put_contents($fakeFile, '<?php echo "pwned"; ?>');

        try {
            $this->expectException(ValidationException::class);

            $this->uploadService->uploadAvatar([
                'name' => 'shell.png',
                'type' => 'image/png',
                'tmp_name' => $fakeFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($fakeFile),
            ]);
        } finally {
            @unlink($fakeFile);
        }
    }

    public function testRejectsDisallowedExtension(): void
    {
        $tmpPng = $this->createSamplePng(64, 64);

        try {
            $this->expectException(ValidationException::class);

            $this->uploadService->uploadAvatar([
                'name' => 'avatar.gif',
                'type' => 'image/gif',
                'tmp_name' => $tmpPng,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tmpPng),
            ]);
        } finally {
            @unlink($tmpPng);
        }
    }

    public function testUserServiceDeletesPreviousAvatarWhenUploadingNewOne(): void
    {
        $repo = new InMemoryUserProfileRepo();
        $repo->seed(new User(1, 'jan@example.com', 'hash', 'Jan', Role::USER));
        $userService = new UserService($repo, null, $this->uploadService);

        $firstTmp = $this->createSamplePng(300, 300);
        $secondTmp = $this->createSamplePng(320, 320);

        try {
            $firstUser = $userService->updateAvatar(1, 1, [
                'name' => 'first.png',
                'type' => 'image/png',
                'tmp_name' => $firstTmp,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($firstTmp),
            ]);

            $firstPath = (string) $firstUser->getAvatarPath();
            $firstDiskPath = $this->tempDir . DIRECTORY_SEPARATOR . basename($firstPath);
            $this->assertFileExists($firstDiskPath);

            $secondUser = $userService->updateAvatar(1, 1, [
                'name' => 'second.png',
                'type' => 'image/png',
                'tmp_name' => $secondTmp,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($secondTmp),
            ]);

            $secondPath = (string) $secondUser->getAvatarPath();
            $secondDiskPath = $this->tempDir . DIRECTORY_SEPARATOR . basename($secondPath);

            $this->assertNotSame($firstPath, $secondPath);
            $this->assertFileDoesNotExist($firstDiskPath);
            $this->assertFileExists($secondDiskPath);
        } finally {
            @unlink($firstTmp);
            @unlink($secondTmp);
        }
    }

    private function createSamplePng(int $width, int $height): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'img_');
        $image = imagecreatetruecolor($width, $height);
        $color = imagecolorallocate($image, 70, 72, 212);
        imagefilledrectangle($image, 0, 0, $width, $height, (int) $color);
        imagepng($image, $tmpFile);
        imagedestroy($image);

        return (string) $tmpFile;
    }
}
