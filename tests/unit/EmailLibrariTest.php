<?php

declare(strict_types=1);

use Cirebonweb\Libraries\EmailLibrari;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;

final class EmailLibrariTest extends CIUnitTestCase
{
    public function testDevelopmentUsesOnlyLoopbackWithoutReadingProductionCredentials(): void
    {
        Services::injectMock('settings', new class {
            public function get(string $key): string
            {
                return match ($key) {
                    'App.smtpEmail' => 'sender@example.invalid',
                    'App.smtpNama' => 'CORE test',
                    default => throw new LogicException('Unexpected settings lookup: ' . $key),
                };
            }
        });
        $library = new class extends EmailLibrari {
            protected function isDevelopment(): bool { return true; }

            public function transport(): Email { return $this->configEmail(); }
        };
        $transport = $library->transport();
        self::assertSame('smtp', $transport->protocol);
        self::assertSame('127.0.0.1', $transport->SMTPHost);
        self::assertSame(25, $transport->SMTPPort);
        self::assertSame('', $transport->SMTPUser);
        self::assertSame('', $transport->SMTPPass);
        self::assertSame('', $transport->SMTPCrypto);
    }

    public function testUndecryptableSmtpPasswordFailsRepeatedlyWithoutSendingOrLeaking(): void
    {
        Services::injectMock('settings', new class {
            public function get(string $key): string
            {
                return match ($key) {
                    'App.smtpProtocol' => 'smtp',
                    'App.smtpHost' => 'smtp.example.invalid',
                    'App.smtpUser' => 'test-user',
                    'App.smtpPass' => base64_encode('invalid ciphertext for regression test'),
                    default => throw new LogicException('Should fail before building email transport.'),
                };
            }
        });
        config('Encryption')->key = str_repeat('a', 32);
        $library = $this->getMockBuilder(EmailLibrari::class)->onlyMethods(['logEmail'])->getMock();
        $library->expects(self::exactly(2))->method('logEmail')->with(
            'sistem', 'otomatis', 'standar', 'test@example.invalid', 'Test', self::anything(), 0,
            'Konfigurasi email tidak dapat digunakan.',
        )->willReturn(true);

        for ($i = 0; $i < 2; $i++) {
            self::assertFalse($library->kirimEmail('sistem', 'otomatis', 'standar', 'test@example.invalid', 'Test', 'Test'));
        }
    }

    public function testRejectedDeliveryReturnsFalseWithSanitizedStatus(): void
    {
        Services::injectMock('settings', new class {
            public function get(string $key): string { return 'CORE test'; }
        });
        $transport = $this->createMock(Email::class);
        $transport->expects(self::once())->method('send')->with(false)->willReturn(false);
        $transport->expects(self::once())->method('clear')->with(true);
        $library = $this->getMockBuilder(EmailLibrari::class)->onlyMethods(['configEmail', 'logEmail'])->getMock();
        $library->method('configEmail')->willReturn($transport);
        $library->expects(self::once())->method('logEmail')->with(
            'sistem', 'otomatis', 'standar', 'test@example.invalid', 'Test', self::anything(), 0,
            'Transport email menolak pengiriman.',
        )->willReturn(true);

        self::assertFalse($library->kirimEmail('sistem', 'otomatis', 'standar', 'test@example.invalid', 'Test', 'Test'));
    }
}