<?php

declare(strict_types=1);

namespace Database\Seeders;

use LogicException;
use App\Models\User;
use Illuminate\Database\Seeder;
use Database\Factories\UserFactory;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Applications\Enums\InstallationEnvironment;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;
use App\Domain\Applications\Database\Factories\CategoryFactory;
use App\Domain\Workspaces\Database\Factories\DepartmentFactory;
use App\Domain\Applications\Database\Factories\ApplicationFactory;
use App\Domain\Applications\Database\Factories\InstallationFactory;
use App\Domain\Customers\Database\Factories\CustomerAccountFactory;
use App\Domain\Customers\Database\Factories\ExternalIdentityFactory;
use App\Domain\Workspaces\Database\Factories\WorkspaceMemberFactory;

/** Fictitious data for local development. Operators use the password "password". */
final class DatabaseSeeder extends Seeder
{
    private const array CATEGORIES = [
        'technical_support' => 'Assistenza tecnica',
        'bug_report' => 'Bug',
        'feature_request' => 'Nuova funzionalità',
        'commercial' => 'Commerciale',
        'billing' => 'Fatturazione/abbonamenti',
        'training' => 'Formazione',
        'other' => 'Altro',
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new LogicException('Demo data must never be seeded in production.');
        }

        foreach (['alfa', 'beta'] as $slug) {
            $workspace = WorkspaceFactory::new()->createOne(['name' => "Demo {$slug}", 'slug' => "demo-{$slug}"]);

            $this->seedOperator("admin@{$slug}.example.test", $workspace, WorkspaceRole::Admin);
            $agent = $this->seedOperator("agent@{$slug}.example.test", $workspace, WorkspaceRole::Agent);

            $department = DepartmentFactory::new()->for($workspace)->createOne(['name' => 'Supporto']);
            $department->users()->attach($agent, ['workspace_id' => $workspace->id]);

            $this->seedApplications($workspace, $department->id);
        }
    }

    private function seedOperator(string $email, Workspace $workspace, WorkspaceRole $role): User
    {
        $user = UserFactory::new()->createOne(['email' => $email]);
        WorkspaceMemberFactory::new()->for($workspace)->for($user)->createOne(['role' => $role]);

        return $user;
    }

    private function seedApplications(Workspace $workspace, string $departmentId): void
    {
        foreach (['gestionale', 'crm'] as $slug) {
            $application = ApplicationFactory::new()->for($workspace)->createOne(['name' => ucfirst($slug), 'slug' => $slug]);
            $application->departments()->attach($departmentId, ['workspace_id' => $workspace->id]);

            foreach (array_keys(self::CATEGORIES) as $position => $key) {
                CategoryFactory::new()->forApplication($application)->createOne([
                    'key' => $key,
                    'label' => self::CATEGORIES[$key],
                    'default_department_id' => $departmentId,
                    'sort_order' => $position,
                ]);
            }

            foreach ([InstallationEnvironment::Production, InstallationEnvironment::Staging] as $environment) {
                $installation = InstallationFactory::new()->for($application)->createOne(['environment' => $environment]);

                foreach (['tenant-1', 'tenant-2'] as $tenant) {
                    $account = CustomerAccountFactory::new()->for($installation)->createOne(['external_tenant_id' => $tenant]);
                    ExternalIdentityFactory::new()->for($account, 'account')->createOne(['external_user_id' => '1']);
                }
            }
        }
    }
}
