<?php

declare(strict_types=1);

namespace LicenseClient\Console\Commands;

use Illuminate\Console\Command;
use LicenseClient\LicenseClient;

final class CheckLicenseCommand extends Command
{
    protected $signature = 'license:check {token? : Override the configured token}';

    protected $description = 'Verify the current license (offline, plus heartbeat if required).';

    public function handle(LicenseClient $client): int
    {
        $result = $client->check($this->argument('token'));

        $this->components->twoColumnDetail('Valid', $result->valid ? '<fg=green>yes</>' : '<fg=red>no</>');
        $this->components->twoColumnDetail('Reason', $result->reason);
        $this->components->twoColumnDetail('Source', $result->source);
        $this->components->twoColumnDetail('Online verification', $result->onlineVerification ? 'yes' : 'no');

        if ($result->expiresAt !== null) {
            $this->components->twoColumnDetail('Expires at', $result->expiresAt);
        }

        if ($result->features !== []) {
            $this->components->twoColumnDetail('Features', implode(', ', $result->features));
        }

        return $result->valid ? self::SUCCESS : self::FAILURE;
    }
}
