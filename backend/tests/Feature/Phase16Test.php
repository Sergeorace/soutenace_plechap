<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase16Test extends TestCase
{
    use RefreshDatabase;

    public function test_app_config_public_retourne_versions_et_flags(): void
    {
        config()->set('plechap.min_version', '1.2.0');
        config()->set('plechap.latest_version', '2.0.0');
        config()->set('plechap.force_update', true);
        config()->set('plechap.maintenance', false);
        config()->set('plechap.feature_data_saver', true);

        $this->getJson('/api/v1/app-config')
            ->assertOk()
            ->assertJsonPath('min_version', '1.2.0')
            ->assertJsonPath('latest_version', '2.0.0')
            ->assertJsonPath('force_update', true)
            ->assertJsonPath('maintenance', false)
            ->assertJsonPath('features.data_saver', true);
    }

    public function test_app_config_sans_authentification(): void
    {
        $this->getJson('/api/v1/app-config')->assertOk();
    }
}
