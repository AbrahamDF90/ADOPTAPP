<?php

namespace App\Console\Commands;

use App\Models\Localidad;
use App\Models\Provincia;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * HU-ubicación: carga provincias y localidades de Argentina desde la API
 * oficial georef-ar (apis.datos.gob.ar) para normalizar la ubicación (4FN).
 */
class GeorefSeedCommand extends Command
{
    protected $signature = 'georef:seed';

    protected $description = 'Carga provincias y localidades desde la API georef-ar';

    public function handle(): int
    {
        $this->info('Consultando georef-ar (datos.gob.ar)...');

        $provincias = Http::timeout(30)
            ->get('https://apis.datos.gob.ar/georef/api/provincias', ['max' => 24, 'campos' => 'id,nombre'])
            ->json('provincias', []);

        if (! $provincias) {
            $this->error('No se pudieron obtener las provincias.');

            return self::FAILURE;
        }

        foreach ($provincias as $p) {
            $provincia = Provincia::updateOrCreate(['nombre' => $p['nombre']]);
            $this->info('Provincia: '.$p['nombre']);

            $localidades = Http::timeout(90)
                ->get('https://apis.datos.gob.ar/georef/api/localidades', [
                    'provincia' => $p['nombre'],
                    'max' => 5000,
                    'campos' => 'id,nombre',
                ])
                ->json('localidades', []);

            foreach ($localidades as $l) {
                Localidad::updateOrCreate([
                    'provincia_id' => $provincia->id,
                    'nombre' => $l['nombre'],
                ]);
            }

            $this->line('  -> '.count($localidades).' localidades');
        }

        $this->info('Listo: '.Provincia::count().' provincias y '.Localidad::count().' localidades.');

        return self::SUCCESS;
    }
}
