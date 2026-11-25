<?php

namespace Database\Seeders;

use App\Models\Discipline;
use App\Models\GlobalSetting;
use App\Models\Publication;
use App\Models\Team;
use App\Models\User;
use App\Services\FixtureGeneratorService;
use App\Services\StandingCalculatorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'tournament_title' => 'TorneoHub',
            'tournament_subtitle' => 'Certamen Multidisciplina Configurable',
            'organization_name' => 'Organización Deportiva',
            'official_publisher_label' => 'Organización oficial',
            'tournament_description' => 'Portal integral para seguir el fixture, las posiciones por disciplina, la tabla general, los equipos y todas las novedades del certamen.',
            'general_points_scheme' => '100,75,50,25,10',
            'require_auth_for_images' => '0',
            'require_participant_document' => '0',
            'participant_document_label' => 'Apto médico',
            'publication_videos_paused' => '0',
            'theme_preset' => 'emerald',
            'theme_primary_color' => '#059669',
            'theme_accent_color' => '#f59e0b',
            'theme_header_style' => 'glass',
            'theme_hero_style' => 'split',
            'theme_card_radius' => 'rounded',
            'theme_surface_style' => 'clean',
        ];

        foreach ($defaults as $key => $value) {
            GlobalSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        $teamsData = [
            ['code' => 'NORTE', 'name' => 'Equipo Norte', 'short_name' => 'Norte', 'color' => '#3b5bdb', 'sort_order' => 1, 'email' => 'norte@torneohub.local'],
            ['code' => 'SUR', 'name' => 'Equipo Sur', 'short_name' => 'Sur', 'color' => '#0ca678', 'sort_order' => 2, 'email' => 'sur@torneohub.local'],
            ['code' => 'ESTE', 'name' => 'Equipo Este', 'short_name' => 'Este', 'color' => '#f59f00', 'sort_order' => 3, 'email' => 'este@torneohub.local'],
            ['code' => 'OESTE', 'name' => 'Equipo Oeste', 'short_name' => 'Oeste', 'color' => '#ae3ec9', 'sort_order' => 4, 'email' => 'oeste@torneohub.local'],
        ];

        foreach ($teamsData as $item) {
            $team = Team::firstOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'short_name' => $item['short_name'],
                    'color' => $item['color'],
                    'sort_order' => $item['sort_order'],
                ]
            );

            User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $team->short_name,
                    'password' => Hash::make('equipo12345'),
                    'shareable_password' => 'equipo12345',
                    'role' => 'team_manager',
                    'team_id' => $team->id,
                ]
            );
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@torneohub.local'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('admin12345'),
                'shareable_password' => 'admin12345',
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'mesa@torneohub.local'],
            [
                'name' => 'Mesa de control',
                'password' => Hash::make('mesa12345'),
                'shareable_password' => 'mesa12345',
                'role' => 'organizer',
            ]
        );

        $disciplinesData = [
            [
                'slug' => 'futbol-7',
                'name' => 'Fútbol 7',
                'description' => 'Encuentros por puntos con definición final.',
                'competition_mode' => 'points_match',
                'scoring_rules' => [
                    'points_win' => 3,
                    'points_draw' => 1,
                    'points_loss' => 0,
                    'has_final' => true,
                    'has_third_place' => false,
                ],
                'roster_rules' => [
                    'min_starters' => 7,
                    'max_starters' => 7,
                    'min_substitutes' => 0,
                    'max_substitutes' => 5,
                    'min_female_starters' => 0,
                    'min_male_starters' => 0,
                    'required_roles' => ['Arquero'],
                    'require_photo' => false,
                    'require_document' => false,
                ],
                'location' => 'Cancha Principal',
                'sort_order' => 1,
            ],
            [
                'slug' => 'voley',
                'name' => 'Vóley',
                'description' => 'Encuentros al mejor de 3 sets.',
                'competition_mode' => 'sets_match',
                'scoring_rules' => [
                    'points_win' => 2,
                    'points_draw' => 0,
                    'points_loss' => 0,
                    'best_of_sets' => 3,
                    'sets_target' => 25,
                    'has_final' => true,
                    'has_third_place' => false,
                ],
                'roster_rules' => [
                    'min_starters' => 6,
                    'max_starters' => 6,
                    'min_substitutes' => 0,
                    'max_substitutes' => 4,
                    'min_female_starters' => 0,
                    'min_male_starters' => 0,
                    'required_roles' => [],
                    'require_photo' => false,
                    'require_document' => false,
                ],
                'location' => 'Polideportivo Cubierto',
                'sort_order' => 2,
            ],
            [
                'slug' => 'carrera-de-postas',
                'name' => 'Carrera de Postas',
                'description' => 'Prueba cronometrada por tiempo oficial (bruto + penalizaciones).',
                'competition_mode' => 'timed_trial',
                'scoring_rules' => [],
                'roster_rules' => [
                    'min_starters' => 4,
                    'max_starters' => 4,
                    'min_substitutes' => 0,
                    'max_substitutes' => 2,
                    'min_female_starters' => 0,
                    'min_male_starters' => 0,
                    'required_roles' => [],
                    'require_photo' => false,
                    'require_document' => false,
                ],
                'location' => 'Pista de Atletismo',
                'sort_order' => 3,
            ],
        ];

        $generator = app(FixtureGeneratorService::class);
        $standings = app(StandingCalculatorService::class);

        foreach ($disciplinesData as $item) {
            $discipline = Discipline::firstOrCreate(['slug' => $item['slug']], $item);
            if ($discipline->isMatchBased() && $discipline->matches()->count() === 0) {
                $generator->generateRoundRobin($discipline);
            }
            $standings->recalculateDisciplineStandings($discipline);
        }

        $standings->recalculateGeneralStandings();

        if (Publication::count() === 0) {
            Publication::create([
                'user_id' => $admin->id,
                'body' => "¡Bienvenidos a TorneoHub!\nDesde este portal vas a poder seguir las novedades, el fixture de cada disciplina, las tablas de posiciones y los planteles de los equipos participantes.",
                'media_bytes' => 0,
            ]);
        }
    }
}
