<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\File;

/**
 * A Google service account file with a key made just for the test.
 */
trait FakesServiceAccount
{
    private $serviceAccountFile;
    private $serviceAccountPath;

    // returns the public key that checks what the server signs
    protected function fakeServiceAccount(): string
    {
        // a test that asks for a second account does not leave the first one behind
        $this->removeServiceAccount();

        // PHP on some machines has no OpenSSL configuration file, so give it a minimal one
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $privateKey, null, $options);
        @unlink($config);

        $this->serviceAccountFile = 'json/test-account-'.uniqid().'.json';
        File::ensureDirectoryExists(storage_path('app/json'));
        $this->serviceAccountPath = storage_path('app/'.$this->serviceAccountFile);
        file_put_contents($this->serviceAccountPath, json_encode([
          'project_id' => 'demo-project',
          'client_email' => 'server@demo-project.iam.gserviceaccount.com',
          'private_key' => $privateKey,
          'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['services.firebase.credentials_file' => $this->serviceAccountFile]);

        return openssl_pkey_get_details($key)['key'];
    }

    /** @after */
    public function removeServiceAccountAfterTheTest(): void
    {
        $this->removeServiceAccount();
    }

    protected function removeServiceAccount(): void
    {
        // the path was kept when the file was made: after the test the application (storage_path) is gone
        if ($this->serviceAccountPath) {
          @unlink($this->serviceAccountPath);
          $this->serviceAccountPath = null;
        }
    }
}
