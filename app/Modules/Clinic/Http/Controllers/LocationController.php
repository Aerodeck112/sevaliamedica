<?php

namespace App\Modules\Clinic\Http\Controllers;

use App\Core\Http\Crud\Field;
use App\Core\Http\Crud\ResourceController;
use App\Modules\Clinic\Models\Location;
use App\Modules\Clinic\Models\Specialty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LocationController extends ResourceController
{
    protected function model(): string
    {
        return Location::class;
    }

    protected function routeBase(): string
    {
        return 'panou.clinic.locations';
    }

    protected function titles(): array
    {
        return ['plural' => 'Locații', 'singular' => 'Locația', 'new' => 'Locație nouă'];
    }

    protected function description(): ?string
    {
        return 'Punctele de lucru, cu adresa și programul afișate pe site.';
    }

    protected function orderBy(Builder $query): Builder
    {
        return $query->orderBy('sort')->orderBy('name');
    }

    protected function fields(): array
    {
        return [
            Field::make('name', 'Denumire')->rules('required|string|max:120')->list()->searchable(),
            Field::make('address', 'Adresă')->rules('nullable|string|max:255')->list(),
            Field::make('city', 'Localitate')->rules('nullable|string|max:120'),
            Field::make('county', 'Județ')->rules('nullable|string|max:80'),
            Field::make('phone', 'Telefon', 'tel')->rules('nullable|string|max:40')->list(),
            Field::make('email', 'E-mail', 'email')->rules('nullable|email|max:190'),
            Field::make('map_query', 'Adresă pentru hartă')->rules('nullable|string|max:255')->hint('Textul căutat în Google Maps pentru harta încorporată.'),
            Field::make('latitude', 'Latitudine')->rules('nullable|numeric|between:43.5,48.5')->hint('Pentru harta județului și distanțe; din Google Maps: clic dreapta pe clădire → primul număr.'),
            Field::make('longitude', 'Longitudine')->rules('nullable|numeric|between:20,30')->hint('Al doilea număr din Google Maps.'),
            Field::make('specialties', 'Specialități în această locație', 'multiselect')->relation('specialties')->full()
                ->options(fn () => Specialty::active()->pluck('name', 'id')->all()),
            Field::make('site_path', 'Pagina locației pe site')->rules(['nullable', 'string', 'max:190', 'regex:~^/[^\s]*$~'])->hint('Ex. /medicina-de-familie-band-mures'),
            Field::make('site_summary', 'Rezumat pe site')->rules('nullable|string|max:190')->hint('Ex. „Medicină de familie și centru de permanență”.'),
            Field::make('photo_media_id', 'Fotografie a locației', 'image')
                ->hint('Apare în fișa locației de pe harta județului. O fotografie reală a clădirii sau a intrării, orientată pe orizontală (JPG, PNG sau WebP, max. 10 MB). Datele de localizare din fișier se elimină automat.'),
            Field::make('cas_work_point_code', 'Cod punct de lucru CAS')->rules('nullable|string|max:40')->hint('Doar dacă punctul de lucru este contractat; din contract.'),
            Field::make('sort', 'Ordine', 'number')->rules('nullable|integer|min:0|max:999'),
            Field::make('is_active', 'Activă', 'checkbox')->list(),
            Field::make('opening_hours', 'Program de funcționare', 'hours')->rules('nullable|array'),
        ];
    }

    protected function prepare(array $data, ?Model $model): array
    {
        $data['slug'] = $model?->slug ?? Str::slug($data['name']);
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $hours = [];
        foreach ((array) ($data['opening_hours'] ?? []) as $day => $intervals) {
            foreach ((array) $intervals as $interval) {
                [$from, $to] = [$interval[0] ?? null, $interval[1] ?? null];
                if ($from && $to && $from < $to) {
                    $hours[(string) $day][] = [$from, $to];
                }
            }
        }
        $data['opening_hours'] = $hours;

        return $data;
    }
}
