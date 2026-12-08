<?php

declare(strict_types=1);

namespace Tests\Support\Berkas;

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use Modules\Berkas\Database\Seeds\InstallSeeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Services\TemplateStorage;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Shared set-up for Berkas tests: default document types, registrations (RegistrationFixtures), staff
 * users, uploaded-file simulation and clean-up of stored files.
 */
trait BerkasTestHelpers
{
    use RegistrationFixtures;

    /**
     * @var list<string> temporary copies handed to the upload code
     */
    private array $tmpFiles = [];

    protected function fixture(string $name): string
    {
        return str_starts_with($name, '/') ? $name : __DIR__ . '/' . $name;
    }

    /**
     * Copy of a fixture in the temp dir, as PHP would hold an upload.
     */
    protected function tmpCopy(string $fixture): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'berkas-test');
        copy($this->fixture($fixture), $path);
        $this->tmpFiles[] = $path;

        return $path;
    }

    /**
     * Fakes $_FILES['berkas'] (or another field) for the next request. A
     * fixture path starting with "/" is used as is.
     */
    protected function fakeUpload(string $fixture, ?string $clientName = null, int $error = UPLOAD_ERR_OK, string $field = 'berkas'): void
    {
        $tmp    = $this->tmpCopy($fixture);
        $_FILES = [$field => [
            'name'     => $clientName ?? $fixture,
            'type'     => 'application/octet-stream',
            'tmp_name' => $tmp,
            'error'    => $error,
            'size'     => filesize($tmp),
        ]];
        service('superglobals')->setFilesArray($_FILES);
    }

    protected function clearUpload(): void
    {
        $_FILES = [];
        service('superglobals')->setFilesArray([]);
    }

    /**
     * Loads the route table, for rendering views outside a request.
     */
    protected function loadRoutes(): void
    {
        service('routes')->loadRoutes();
    }

    protected function seedTypes(): void
    {
        (new InstallSeeder(config('Database')))->run();
    }

    /**
     * @return array<string, mixed>
     */
    protected function type(string $code): array
    {
        return model(DocumentTypeModel::class, false)->where('code', $code)->first();
    }

    protected function makeUser(string $username, string $group): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => $username, 'email' => $username . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => ucfirst($username) . ' Test']));
        $user = $users->findById($users->getInsertID());
        $user->addGroup($group);
        $user->activate();

        return $user;
    }

    protected function removeStoredFiles(): void
    {
        foreach ($this->tmpFiles as $tmp) {
            @unlink($tmp);
        }

        $this->tmpFiles = [];

        foreach (['student_document_versions', 'upload_drafts'] as $table) {
            if (db_connect()->tableExists($table)) {
                foreach (db_connect()->table($table)->select('file_path')->get()->getResultArray() as $row) {
                    @unlink(WRITEPATH . 'uploads/berkas/' . $row['file_path']);
                }
            }
        }

        // Example files of the test's document types only (the folder is shared with the dev app).
        if (db_connect()->fieldExists('template_path', 'document_types')) {
            foreach (model(DocumentTypeModel::class, false)->withDeleted()->where('template_path IS NOT NULL')->findColumn('template_path') ?? [] as $stored) {
                (new TemplateStorage())->delete((string) $stored);
            }
        }

        $this->clearUpload();
    }
}
