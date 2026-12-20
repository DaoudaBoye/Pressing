<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Domain\PlatformRole;
use App\Modules\Platform\Models\PlatformUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crée un administrateur de la plateforme. Aucun compte par défaut n'est livré.
 */
final class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform:create-admin {--name=} {--email=} {--password=} {--role=super_admin}';

    protected $description = 'Crée un administrateur de la console SaaS';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?? text('Nom', required: true),
            'email' => $this->option('email') ?? text('E-mail', required: true),
            'password' => $this->option('password') ?? password('Mot de passe (12 caractères minimum)', required: true),
            'role' => $this->option('role'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:platform_users,email'],
            'password' => ['required', 'string', 'min:12'],
            'role' => ['required', 'in:'.implode(',', array_column(PlatformRole::cases(), 'value'))],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        PlatformUser::query()->create([...$validator->validated(), 'email' => strtolower($data['email']), 'is_active' => true]);
        $this->info("Administrateur {$data['email']} créé.");

        return self::SUCCESS;
    }
}
