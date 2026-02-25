<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

class ExerciseSeeder extends Seeder
{
    public function run(): void
    {
        // Nomenclature musculaire standardisée :
        // Pectoraux · Pectoraux supérieurs · Pectoraux inférieurs
        // Deltoïde antérieur · Deltoïde médian · Deltoïde postérieur
        // Triceps · Grand dorsal · Trapèze · Rhomboïdes · Érecteurs spinaux
        // Biceps · Brachial · Avant-bras
        // Quadriceps · Ischio-jambiers · Fessiers · Adducteurs · Abducteurs
        // Mollets · Soléaire · Abdominaux · Obliques · Core

        $exercises = [

            // ══════════════════════════════════════════════════════
            //  PUSH — Pectoraux
            // ══════════════════════════════════════════════════════
            ['name' => 'Développé couché barre',               'muscles' => ['Pectoraux', 'Deltoïde antérieur', 'Triceps'],                'category' => 'Push'],
            ['name' => 'Développé couché haltères',            'muscles' => ['Pectoraux', 'Deltoïde antérieur', 'Triceps'],                'category' => 'Push'],
            ['name' => 'Développé couché prise serrée',        'muscles' => ['Pectoraux', 'Triceps'],                                      'category' => 'Push'],
            ['name' => 'Développé incliné barre',              'muscles' => ['Pectoraux supérieurs', 'Deltoïde antérieur', 'Triceps'],      'category' => 'Push'],
            ['name' => 'Développé incliné haltères',           'muscles' => ['Pectoraux supérieurs', 'Deltoïde antérieur', 'Triceps'],      'category' => 'Push'],
            ['name' => 'Développé incliné prise serrée',       'muscles' => ['Pectoraux supérieurs', 'Triceps'],                           'category' => 'Push'],
            ['name' => 'Développé décliné barre',              'muscles' => ['Pectoraux inférieurs', 'Triceps'],                           'category' => 'Push'],
            ['name' => 'Développé décliné haltères',           'muscles' => ['Pectoraux inférieurs', 'Triceps'],                           'category' => 'Push'],
            ['name' => 'Développé Smith machine plat',         'muscles' => ['Pectoraux', 'Deltoïde antérieur', 'Triceps'],                'category' => 'Push'],
            ['name' => 'Développé Smith machine incliné',      'muscles' => ['Pectoraux supérieurs', 'Deltoïde antérieur', 'Triceps'],      'category' => 'Push'],
            ['name' => 'Développé machine pectoraux',          'muscles' => ['Pectoraux', 'Triceps'],                                      'category' => 'Push'],
            ['name' => 'Écarté haltères plat',                 'muscles' => ['Pectoraux', 'Deltoïde antérieur'],                          'category' => 'Push'],
            ['name' => 'Écarté haltères incliné',              'muscles' => ['Pectoraux supérieurs', 'Deltoïde antérieur'],                'category' => 'Push'],
            ['name' => 'Écarté haltères décliné',              'muscles' => ['Pectoraux inférieurs'],                                     'category' => 'Push'],
            ['name' => 'Écarté poulie croisée haut',           'muscles' => ['Pectoraux inférieurs', 'Deltoïde antérieur'],               'category' => 'Push'],
            ['name' => 'Écarté poulie croisée bas',            'muscles' => ['Pectoraux supérieurs', 'Deltoïde antérieur'],               'category' => 'Push'],
            ['name' => 'Écarté poulie croisée milieu',         'muscles' => ['Pectoraux', 'Deltoïde antérieur'],                          'category' => 'Push'],
            ['name' => 'Crossover câbles',                     'muscles' => ['Pectoraux', 'Deltoïde antérieur'],                          'category' => 'Push'],
            ['name' => 'Pec deck (Butterfly machine)',         'muscles' => ['Pectoraux'],                                                'category' => 'Push'],
            ['name' => 'Pompes',                               'muscles' => ['Pectoraux', 'Deltoïde antérieur', 'Triceps', 'Core'],       'category' => 'Push'],
            ['name' => 'Pompes inclinées (pieds surélevés)',   'muscles' => ['Pectoraux supérieurs', 'Deltoïde antérieur', 'Triceps'],     'category' => 'Push'],
            ['name' => 'Pompes déclinées (mains surélevées)',  'muscles' => ['Pectoraux inférieurs', 'Triceps'],                          'category' => 'Push'],
            ['name' => 'Pompes diamant',                       'muscles' => ['Triceps', 'Pectoraux'],                                     'category' => 'Push'],
            ['name' => 'Pompes archer',                        'muscles' => ['Pectoraux', 'Deltoïde antérieur', 'Triceps'],               'category' => 'Push'],
            ['name' => 'Pull-over haltère',                    'muscles' => ['Grand dorsal', 'Pectoraux', 'Triceps'],                     'category' => 'Push'],
            ['name' => 'Pull-over poulie',                     'muscles' => ['Grand dorsal', 'Pectoraux'],                               'category' => 'Push'],
            ['name' => 'Dips barre parallèles',                'muscles' => ['Pectoraux inférieurs', 'Triceps', 'Deltoïde antérieur'],    'category' => 'Push'],
            ['name' => 'Dips lestés',                          'muscles' => ['Pectoraux inférieurs', 'Triceps', 'Deltoïde antérieur'],    'category' => 'Push'],
            ['name' => 'Ring dips',                            'muscles' => ['Pectoraux', 'Triceps', 'Deltoïde antérieur'],              'category' => 'Push'],

            // ══════════════════════════════════════════════════════
            //  PUSH — Épaules
            // ══════════════════════════════════════════════════════
            ['name' => 'Développé militaire barre',            'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],
            ['name' => 'Développé militaire haltères',         'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],
            ['name' => 'Développé militaire assis barre',      'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],
            ['name' => 'Développé militaire Smith machine',    'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],
            ['name' => 'Overhead press machine',               'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],
            ['name' => 'Arnold press',                         'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],
            ['name' => 'Push press',                           'muscles' => ['Deltoïde antérieur', 'Triceps', 'Quadriceps'],             'category' => 'Push'],
            ['name' => 'Landmine press unilatéral',            'muscles' => ['Deltoïde antérieur', 'Pectoraux supérieurs', 'Triceps'],    'category' => 'Push'],
            ['name' => 'Élévations latérales haltères',        'muscles' => ['Deltoïde médian'],                                         'category' => 'Push'],
            ['name' => 'Élévations latérales câble',           'muscles' => ['Deltoïde médian'],                                         'category' => 'Push'],
            ['name' => 'Élévations latérales machine',         'muscles' => ['Deltoïde médian'],                                         'category' => 'Push'],
            ['name' => 'Élévations latérales incliné',         'muscles' => ['Deltoïde médian'],                                         'category' => 'Push'],
            ['name' => 'Élévations frontales haltères',        'muscles' => ['Deltoïde antérieur'],                                      'category' => 'Push'],
            ['name' => 'Élévations frontales barre',           'muscles' => ['Deltoïde antérieur'],                                      'category' => 'Push'],
            ['name' => 'Élévations frontales câble',           'muscles' => ['Deltoïde antérieur'],                                      'category' => 'Push'],
            ['name' => 'Élévations frontales disque',          'muscles' => ['Deltoïde antérieur'],                                      'category' => 'Push'],
            ['name' => 'Handstand push-up',                    'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],
            ['name' => 'Pike push-up',                         'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps'],         'category' => 'Push'],

            // ══════════════════════════════════════════════════════
            //  PUSH — Triceps
            // ══════════════════════════════════════════════════════
            ['name' => 'Extension triceps poulie haute corde', 'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Extension triceps poulie haute barre', 'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Extension triceps poulie prise inversée', 'muscles' => ['Triceps'],                                               'category' => 'Push'],
            ['name' => 'Extension triceps unilatéral câble',   'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Triceps overhead extension barre EZ',  'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Triceps overhead extension haltère',   'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Triceps overhead extension câble',     'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Skull crusher barre',                  'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Skull crusher barre EZ',               'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Skull crusher haltères',               'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Kickback triceps haltère',             'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Kickback triceps câble',               'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'Bench dip (chaise)',                   'muscles' => ['Triceps', 'Deltoïde antérieur'],                           'category' => 'Push'],
            ['name' => 'Triceps machine',                      'muscles' => ['Triceps'],                                                  'category' => 'Push'],
            ['name' => 'JM Press',                             'muscles' => ['Triceps', 'Pectoraux'],                                    'category' => 'Push'],

            // ══════════════════════════════════════════════════════
            //  PULL — Dos
            // ══════════════════════════════════════════════════════
            ['name' => 'Traction pronation large',             'muscles' => ['Grand dorsal', 'Biceps', 'Trapèze'],                       'category' => 'Pull'],
            ['name' => 'Traction pronation prise serrée',      'muscles' => ['Grand dorsal', 'Biceps', 'Rhomboïdes'],                    'category' => 'Pull'],
            ['name' => 'Traction supination (Chin-up)',        'muscles' => ['Grand dorsal', 'Biceps'],                                  'category' => 'Pull'],
            ['name' => 'Traction prise neutre',                'muscles' => ['Grand dorsal', 'Biceps', 'Brachial'],                      'category' => 'Pull'],
            ['name' => 'Traction lestée',                      'muscles' => ['Grand dorsal', 'Biceps', 'Trapèze'],                       'category' => 'Pull'],
            ['name' => 'Ring pull-up',                         'muscles' => ['Grand dorsal', 'Biceps', 'Core'],                          'category' => 'Pull'],
            ['name' => 'Archer pull-up',                       'muscles' => ['Grand dorsal', 'Biceps'],                                  'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise large',      'muscles' => ['Grand dorsal', 'Biceps'],                                  'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise serrée',     'muscles' => ['Grand dorsal', 'Biceps', 'Rhomboïdes'],                    'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise neutre',     'muscles' => ['Grand dorsal', 'Biceps'],                                  'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise inversée',   'muscles' => ['Grand dorsal', 'Biceps'],                                  'category' => 'Pull'],
            ['name' => 'Tirage poulie basse prise large',      'muscles' => ['Rhomboïdes', 'Trapèze', 'Biceps'],                        'category' => 'Pull'],
            ['name' => 'Tirage poulie basse prise serrée',     'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps'],                    'category' => 'Pull'],
            ['name' => 'Rowing barre pronation',               'muscles' => ['Grand dorsal', 'Trapèze', 'Rhomboïdes', 'Biceps'],         'category' => 'Pull'],
            ['name' => 'Rowing barre supination',              'muscles' => ['Grand dorsal', 'Biceps'],                                  'category' => 'Pull'],
            ['name' => 'Rowing T-bar',                         'muscles' => ['Grand dorsal', 'Trapèze', 'Rhomboïdes'],                   'category' => 'Pull'],
            ['name' => 'Rowing T-bar prise large',             'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Deltoïde postérieur'],       'category' => 'Pull'],
            ['name' => 'Rowing haltère unilatéral',            'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps'],                    'category' => 'Pull'],
            ['name' => 'Rowing machine buste soutenu',         'muscles' => ['Rhomboïdes', 'Trapèze', 'Biceps'],                        'category' => 'Pull'],
            ['name' => 'Rowing câble unilatéral',              'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps'],                    'category' => 'Pull'],
            ['name' => 'Rowing Smith machine',                 'muscles' => ['Grand dorsal', 'Trapèze', 'Biceps'],                       'category' => 'Pull'],
            ['name' => 'Rowing poulie haute unilatéral',       'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps'],                    'category' => 'Pull'],
            ['name' => 'Soulevé de terre conventionnel',       'muscles' => ['Érecteurs spinaux', 'Ischio-jambiers', 'Fessiers', 'Trapèze'], 'category' => 'Pull'],
            ['name' => 'Soulevé de terre sumo',                'muscles' => ['Érecteurs spinaux', 'Adducteurs', 'Fessiers', 'Ischio-jambiers'], 'category' => 'Pull'],
            ['name' => 'Soulevé de terre roumain',             'muscles' => ['Ischio-jambiers', 'Fessiers', 'Érecteurs spinaux'],        'category' => 'Pull'],
            ['name' => 'Soulevé de terre déficit',             'muscles' => ['Érecteurs spinaux', 'Ischio-jambiers', 'Fessiers'],        'category' => 'Pull'],
            ['name' => 'Good morning barre',                   'muscles' => ['Ischio-jambiers', 'Fessiers', 'Érecteurs spinaux'],        'category' => 'Pull'],
            ['name' => 'Hyperextensions (Roman chair)',        'muscles' => ['Érecteurs spinaux', 'Fessiers', 'Ischio-jambiers'],        'category' => 'Pull'],
            ['name' => 'Reverse hyperextension',               'muscles' => ['Fessiers', 'Ischio-jambiers', 'Érecteurs spinaux'],        'category' => 'Pull'],
            ['name' => 'Face pull câble',                      'muscles' => ['Deltoïde postérieur', 'Trapèze', 'Rhomboïdes'],            'category' => 'Pull'],
            ['name' => 'Face pull élastique',                  'muscles' => ['Deltoïde postérieur', 'Trapèze'],                          'category' => 'Pull'],
            ['name' => 'Oiseau haltères (Reverse fly)',        'muscles' => ['Deltoïde postérieur', 'Rhomboïdes'],                       'category' => 'Pull'],
            ['name' => 'Oiseau câble',                         'muscles' => ['Deltoïde postérieur', 'Rhomboïdes'],                       'category' => 'Pull'],
            ['name' => 'Oiseau machine',                       'muscles' => ['Deltoïde postérieur', 'Rhomboïdes'],                       'category' => 'Pull'],
            ['name' => 'Shrugs barre',                         'muscles' => ['Trapèze'],                                                 'category' => 'Pull'],
            ['name' => 'Shrugs haltères',                      'muscles' => ['Trapèze'],                                                 'category' => 'Pull'],
            ['name' => 'Shrugs câble',                         'muscles' => ['Trapèze'],                                                 'category' => 'Pull'],
            ['name' => 'Rowing debout barre (Upright row)',    'muscles' => ['Trapèze', 'Deltoïde médian', 'Biceps'],                    'category' => 'Pull'],
            ['name' => 'Rowing debout câble',                  'muscles' => ['Trapèze', 'Deltoïde médian'],                              'category' => 'Pull'],
            ['name' => 'Tirage nuque poulie haute',            'muscles' => ['Grand dorsal', 'Biceps'],                                  'category' => 'Pull'],
            ['name' => 'Seal row',                             'muscles' => ['Rhomboïdes', 'Grand dorsal', 'Biceps'],                    'category' => 'Pull'],
            ['name' => 'Meadows row',                          'muscles' => ['Grand dorsal', 'Rhomboïdes'],                              'category' => 'Pull'],

            // ══════════════════════════════════════════════════════
            //  PULL — Biceps
            // ══════════════════════════════════════════════════════
            ['name' => 'Curl biceps barre',                    'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl biceps barre EZ',                 'muscles' => ['Biceps', 'Brachial'],                                      'category' => 'Pull'],
            ['name' => 'Curl haltères alternés',               'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl haltères simultané',              'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl marteau haltères',                'muscles' => ['Brachial', 'Biceps', 'Avant-bras'],                        'category' => 'Pull'],
            ['name' => 'Curl marteau câble',                   'muscles' => ['Brachial', 'Biceps'],                                      'category' => 'Pull'],
            ['name' => 'Curl concentration',                   'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl incliné haltères',                'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl araignée (Spider curl)',          'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl câble bas prise supination',      'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl câble haut prise supination',     'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl câble bilatéral',                 'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl barre appuyé (Preacher curl)',    'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl barre EZ prédicateur',            'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl machine',                         'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Reverse curl barre',                   'muscles' => ['Avant-bras', 'Biceps'],                                   'category' => 'Pull'],
            ['name' => 'Reverse curl barre EZ',                'muscles' => ['Avant-bras', 'Biceps'],                                   'category' => 'Pull'],
            ['name' => 'Zottman curl',                         'muscles' => ['Biceps', 'Avant-bras'],                                   'category' => 'Pull'],
            ['name' => 'Curl 21s',                             'muscles' => ['Biceps'],                                                  'category' => 'Pull'],
            ['name' => 'Curl corde marteau poulie',            'muscles' => ['Brachial', 'Avant-bras'],                                  'category' => 'Pull'],
            ['name' => 'Wrist curl (flexion poignet)',         'muscles' => ['Avant-bras'],                                              'category' => 'Pull'],
            ['name' => 'Reverse wrist curl',                   'muscles' => ['Avant-bras'],                                              'category' => 'Pull'],
            ['name' => 'Farmer carry',                         'muscles' => ['Avant-bras', 'Trapèze', 'Core'],                          'category' => 'Pull'],

            // ══════════════════════════════════════════════════════
            //  LEGS — Quadriceps
            // ══════════════════════════════════════════════════════
            ['name' => 'Squat barre high bar',                 'muscles' => ['Quadriceps', 'Fessiers', 'Ischio-jambiers', 'Core'],       'category' => 'Legs'],
            ['name' => 'Squat barre low bar',                  'muscles' => ['Quadriceps', 'Fessiers', 'Ischio-jambiers'],               'category' => 'Legs'],
            ['name' => 'Squat haltères',                       'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Squat hack machine',                   'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Squat bulgare (Bulgarian split squat)','muscles' => ['Quadriceps', 'Fessiers', 'Ischio-jambiers'],               'category' => 'Legs'],
            ['name' => 'Goblet squat',                         'muscles' => ['Quadriceps', 'Fessiers', 'Core'],                          'category' => 'Legs'],
            ['name' => 'Sumo squat',                           'muscles' => ['Adducteurs', 'Fessiers', 'Quadriceps'],                   'category' => 'Legs'],
            ['name' => 'Sissy squat',                          'muscles' => ['Quadriceps'],                                              'category' => 'Legs'],
            ['name' => 'Front squat barre',                    'muscles' => ['Quadriceps', 'Core', 'Fessiers'],                          'category' => 'Legs'],
            ['name' => 'Overhead squat',                       'muscles' => ['Quadriceps', 'Core', 'Deltoïde antérieur'],                'category' => 'Legs'],
            ['name' => 'Squat sauté (Jump squat)',             'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Presse à cuisses 45°',                 'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Presse à cuisses horizontal',          'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Presse à cuisses unilatérale',         'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Fentes avant haltères',                'muscles' => ['Quadriceps', 'Fessiers', 'Ischio-jambiers'],               'category' => 'Legs'],
            ['name' => 'Fentes avant barre',                   'muscles' => ['Quadriceps', 'Fessiers', 'Ischio-jambiers'],               'category' => 'Legs'],
            ['name' => 'Fentes marchées',                      'muscles' => ['Quadriceps', 'Fessiers', 'Ischio-jambiers'],               'category' => 'Legs'],
            ['name' => 'Fentes arrière haltères',              'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Fentes arrière barre',                 'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Fentes latérales',                     'muscles' => ['Adducteurs', 'Fessiers', 'Quadriceps'],                   'category' => 'Legs'],
            ['name' => 'Fentes sautées (Lunge jump)',          'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Step-up haltères',                     'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Step-up barre',                        'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Leg extension machine',                'muscles' => ['Quadriceps'],                                              'category' => 'Legs'],
            ['name' => 'Leg extension unilatéral',             'muscles' => ['Quadriceps'],                                              'category' => 'Legs'],
            ['name' => 'Hack squat machine',                   'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Pendulum squat',                       'muscles' => ['Quadriceps', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Pistol squat',                         'muscles' => ['Quadriceps', 'Fessiers', 'Core'],                          'category' => 'Legs'],
            ['name' => 'Wall sit',                             'muscles' => ['Quadriceps'],                                              'category' => 'Legs'],

            // ══════════════════════════════════════════════════════
            //  LEGS — Ischio-jambiers & Fessiers
            // ══════════════════════════════════════════════════════
            ['name' => 'Romanian deadlift barre',              'muscles' => ['Ischio-jambiers', 'Fessiers', 'Érecteurs spinaux'],        'category' => 'Legs'],
            ['name' => 'Romanian deadlift haltères',           'muscles' => ['Ischio-jambiers', 'Fessiers'],                             'category' => 'Legs'],
            ['name' => 'SLDL (jambes tendues barre)',           'muscles' => ['Ischio-jambiers', 'Fessiers'],                             'category' => 'Legs'],
            ['name' => 'SLDL unilatéral haltère',              'muscles' => ['Ischio-jambiers', 'Fessiers', 'Core'],                     'category' => 'Legs'],
            ['name' => 'Leg curl couché machine',              'muscles' => ['Ischio-jambiers'],                                         'category' => 'Legs'],
            ['name' => 'Leg curl assis machine',               'muscles' => ['Ischio-jambiers'],                                         'category' => 'Legs'],
            ['name' => 'Leg curl debout machine',              'muscles' => ['Ischio-jambiers'],                                         'category' => 'Legs'],
            ['name' => 'Leg curl câble debout',                'muscles' => ['Ischio-jambiers'],                                         'category' => 'Legs'],
            ['name' => 'Nordic curl',                          'muscles' => ['Ischio-jambiers'],                                         'category' => 'Legs'],
            ['name' => 'Hip thrust barre',                     'muscles' => ['Fessiers', 'Ischio-jambiers'],                             'category' => 'Legs'],
            ['name' => 'Hip thrust machine',                   'muscles' => ['Fessiers'],                                                'category' => 'Legs'],
            ['name' => 'Hip thrust haltère unilatéral',        'muscles' => ['Fessiers', 'Ischio-jambiers'],                             'category' => 'Legs'],
            ['name' => 'Pont fessier au sol',                  'muscles' => ['Fessiers', 'Ischio-jambiers'],                             'category' => 'Legs'],
            ['name' => 'Pont fessier unilatéral',              'muscles' => ['Fessiers', 'Ischio-jambiers'],                             'category' => 'Legs'],
            ['name' => 'Donkey kick câble',                    'muscles' => ['Fessiers'],                                                'category' => 'Legs'],
            ['name' => 'Donkey kick élastique',                'muscles' => ['Fessiers'],                                                'category' => 'Legs'],
            ['name' => 'Kickback câble bas',                   'muscles' => ['Fessiers'],                                                'category' => 'Legs'],
            ['name' => 'Hip abduction machine',                'muscles' => ['Abducteurs', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Hip adduction machine',                'muscles' => ['Adducteurs'],                                              'category' => 'Legs'],
            ['name' => 'Clamshell élastique',                  'muscles' => ['Abducteurs', 'Fessiers'],                                  'category' => 'Legs'],
            ['name' => 'Cable pull-through',                   'muscles' => ['Fessiers', 'Ischio-jambiers', 'Érecteurs spinaux'],        'category' => 'Legs'],
            ['name' => 'Glute drive machine',                  'muscles' => ['Fessiers'],                                                'category' => 'Legs'],

            // ══════════════════════════════════════════════════════
            //  LEGS — Mollets
            // ══════════════════════════════════════════════════════
            ['name' => 'Mollets debout barre',                 'muscles' => ['Mollets'],                                                 'category' => 'Legs'],
            ['name' => 'Mollets debout machine',               'muscles' => ['Mollets'],                                                 'category' => 'Legs'],
            ['name' => 'Mollets debout haltères',              'muscles' => ['Mollets'],                                                 'category' => 'Legs'],
            ['name' => 'Mollets debout unilatéral haltère',    'muscles' => ['Mollets'],                                                 'category' => 'Legs'],
            ['name' => 'Mollets à la presse',                  'muscles' => ['Mollets'],                                                 'category' => 'Legs'],
            ['name' => 'Mollets assis machine (Seated calf)',  'muscles' => ['Soléaire', 'Mollets'],                                     'category' => 'Legs'],
            ['name' => 'Mollets assis haltères',               'muscles' => ['Soléaire', 'Mollets'],                                     'category' => 'Legs'],
            ['name' => 'Mollets sautés (Calf raise jump)',     'muscles' => ['Mollets'],                                                 'category' => 'Legs'],
            ['name' => 'Tibial raise',                         'muscles' => ['Avant-bras'],                                              'category' => 'Legs'],

            // ══════════════════════════════════════════════════════
            //  CORE — Abdominaux
            // ══════════════════════════════════════════════════════
            ['name' => 'Crunch classique',                     'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Crunch à la poulie haute',             'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Crunch machine',                       'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Crunch inversé',                       'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Crunch au sol jambes soulevées',       'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Sit-up',                               'muscles' => ['Abdominaux', 'Fessiers'],                                  'category' => 'Core'],
            ['name' => 'Sit-up avec rotation',                 'muscles' => ['Abdominaux', 'Obliques'],                                  'category' => 'Core'],
            ['name' => 'Relevé de jambes suspendu',            'muscles' => ['Abdominaux', 'Fessiers'],                                  'category' => 'Core'],
            ['name' => 'Relevé de jambes à plat',              'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Toes to bar',                          'muscles' => ['Abdominaux', 'Avant-bras'],                               'category' => 'Core'],
            ['name' => 'Knee raise suspendu',                  'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Dragon flag',                          'muscles' => ['Abdominaux', 'Core'],                                      'category' => 'Core'],
            ['name' => 'Ab wheel',                             'muscles' => ['Abdominaux', 'Core', 'Grand dorsal'],                      'category' => 'Core'],
            ['name' => 'Ab wheel unilatéral',                  'muscles' => ['Abdominaux', 'Obliques'],                                  'category' => 'Core'],
            ['name' => 'Hollow body hold',                     'muscles' => ['Abdominaux', 'Core'],                                      'category' => 'Core'],
            ['name' => 'L-sit',                                'muscles' => ['Abdominaux', 'Core', 'Quadriceps'],                        'category' => 'Core'],
            ['name' => 'Vacuum abdominal',                     'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Cable crunch genoux',                  'muscles' => ['Abdominaux'],                                              'category' => 'Core'],

            // ══════════════════════════════════════════════════════
            //  CORE — Obliques & Stabilisation
            // ══════════════════════════════════════════════════════
            ['name' => 'Planche frontale',                     'muscles' => ['Core', 'Abdominaux'],                                      'category' => 'Core'],
            ['name' => 'Planche frontale sur mains',           'muscles' => ['Core', 'Abdominaux', 'Deltoïde antérieur'],                'category' => 'Core'],
            ['name' => 'Planche latérale gauche',              'muscles' => ['Obliques', 'Core'],                                        'category' => 'Core'],
            ['name' => 'Planche latérale droite',              'muscles' => ['Obliques', 'Core'],                                        'category' => 'Core'],
            ['name' => 'Planche dynamique (taps épaules)',     'muscles' => ['Core', 'Abdominaux', 'Obliques'],                          'category' => 'Core'],
            ['name' => 'Russian twists haltère',               'muscles' => ['Obliques', 'Abdominaux'],                                  'category' => 'Core'],
            ['name' => 'Russian twists médecine-ball',         'muscles' => ['Obliques', 'Abdominaux'],                                  'category' => 'Core'],
            ['name' => 'Pallof press câble',                   'muscles' => ['Obliques', 'Core'],                                        'category' => 'Core'],
            ['name' => 'Landmine rotation',                    'muscles' => ['Obliques', 'Core', 'Deltoïde antérieur'],                  'category' => 'Core'],
            ['name' => 'Woodchop câble haut→bas',              'muscles' => ['Obliques', 'Core'],                                        'category' => 'Core'],
            ['name' => 'Woodchop câble bas→haut',              'muscles' => ['Obliques', 'Core'],                                        'category' => 'Core'],
            ['name' => 'Dead bug',                             'muscles' => ['Core', 'Abdominaux'],                                      'category' => 'Core'],
            ['name' => 'Bird dog',                             'muscles' => ['Core', 'Érecteurs spinaux'],                               'category' => 'Core'],
            ['name' => 'Mountain climbers',                    'muscles' => ['Core', 'Deltoïde antérieur'],                              'category' => 'Core'],
            ['name' => 'Swiss ball crunch',                    'muscles' => ['Abdominaux'],                                              'category' => 'Core'],
            ['name' => 'Swiss ball planche',                   'muscles' => ['Core', 'Abdominaux'],                                      'category' => 'Core'],
            ['name' => 'GHD sit-up',                          'muscles' => ['Abdominaux', 'Fessiers'],                                  'category' => 'Core'],
            ['name' => 'Suitcase carry',                       'muscles' => ['Obliques', 'Core', 'Trapèze'],                            'category' => 'Core'],

            // ══════════════════════════════════════════════════════
            //  FULL BODY
            // ══════════════════════════════════════════════════════
            ['name' => 'Kettlebell swing',                     'muscles' => ['Fessiers', 'Ischio-jambiers', 'Érecteurs spinaux', 'Core'], 'category' => 'Full Body'],
            ['name' => 'Kettlebell swing unilatéral',          'muscles' => ['Fessiers', 'Ischio-jambiers', 'Core'],                     'category' => 'Full Body'],
            ['name' => 'Kettlebell snatch',                     'muscles' => ['Fessiers', 'Ischio-jambiers', 'Deltoïde antérieur'],       'category' => 'Full Body'],
            ['name' => 'Kettlebell clean & press',             'muscles' => ['Fessiers', 'Ischio-jambiers', 'Deltoïde antérieur', 'Triceps'], 'category' => 'Full Body'],
            ['name' => 'Kettlebell Turkish get-up',            'muscles' => ['Core', 'Deltoïde antérieur', 'Fessiers'],                  'category' => 'Full Body'],
            ['name' => 'Thruster barre',                       'muscles' => ['Quadriceps', 'Fessiers', 'Deltoïde antérieur', 'Triceps'], 'category' => 'Full Body'],
            ['name' => 'Thruster haltères',                    'muscles' => ['Quadriceps', 'Fessiers', 'Deltoïde antérieur', 'Triceps'], 'category' => 'Full Body'],
            ['name' => 'Clean barre',                          'muscles' => ['Fessiers', 'Ischio-jambiers', 'Érecteurs spinaux', 'Trapèze'], 'category' => 'Full Body'],
            ['name' => 'Clean and jerk (Épaulé-jeté)',         'muscles' => ['Fessiers', 'Ischio-jambiers', 'Deltoïde antérieur', 'Triceps'], 'category' => 'Full Body'],
            ['name' => 'Arraché (Snatch)',                     'muscles' => ['Fessiers', 'Ischio-jambiers', 'Deltoïde antérieur'],       'category' => 'Full Body'],
            ['name' => 'Deadlift kettlebell',                  'muscles' => ['Ischio-jambiers', 'Fessiers', 'Érecteurs spinaux'],        'category' => 'Full Body'],
            ['name' => 'Bear crawl',                           'muscles' => ['Core', 'Deltoïde antérieur', 'Quadriceps'],               'category' => 'Full Body'],
            ['name' => 'Man maker haltères',                   'muscles' => ['Quadriceps', 'Pectoraux', 'Deltoïde antérieur', 'Core'],   'category' => 'Full Body'],
            ['name' => 'Sled push',                            'muscles' => ['Quadriceps', 'Fessiers', 'Core'],                          'category' => 'Full Body'],
            ['name' => 'Sled pull',                            'muscles' => ['Ischio-jambiers', 'Fessiers', 'Grand dorsal'],             'category' => 'Full Body'],
            ['name' => 'Battle ropes',                         'muscles' => ['Deltoïde antérieur', 'Core', 'Trapèze'],                   'category' => 'Full Body'],
            ['name' => 'Atlas stone lift',                     'muscles' => ['Érecteurs spinaux', 'Fessiers', 'Pectoraux', 'Biceps'],    'category' => 'Full Body'],
            ['name' => 'Tire flip',                            'muscles' => ['Fessiers', 'Ischio-jambiers', 'Pectoraux', 'Triceps'],     'category' => 'Full Body'],

            // ══════════════════════════════════════════════════════
            //  CARDIO
            // ══════════════════════════════════════════════════════
            ['name' => 'Course à pied',                        'muscles' => ['Ischio-jambiers', 'Quadriceps', 'Mollets'],                'category' => 'Cardio'],
            ['name' => 'Sprint',                               'muscles' => ['Quadriceps', 'Ischio-jambiers', 'Fessiers', 'Mollets'],   'category' => 'Cardio'],
            ['name' => 'Tapis de course marche inclinée',      'muscles' => ['Fessiers', 'Ischio-jambiers', 'Mollets'],                  'category' => 'Cardio'],
            ['name' => 'Vélo stationnaire',                    'muscles' => ['Quadriceps', 'Ischio-jambiers', 'Mollets'],                'category' => 'Cardio'],
            ['name' => 'Vélo elliptique',                      'muscles' => ['Quadriceps', 'Ischio-jambiers', 'Grand dorsal'],           'category' => 'Cardio'],
            ['name' => 'Rameur',                               'muscles' => ['Grand dorsal', 'Ischio-jambiers', 'Érecteurs spinaux'],    'category' => 'Cardio'],
            ['name' => 'Stepper',                              'muscles' => ['Fessiers', 'Quadriceps', 'Mollets'],                       'category' => 'Cardio'],
            ['name' => 'Corde à sauter',                       'muscles' => ['Mollets', 'Ischio-jambiers'],                              'category' => 'Cardio'],
            ['name' => 'Burpees',                              'muscles' => ['Pectoraux', 'Triceps', 'Quadriceps', 'Core'],              'category' => 'Cardio'],
            ['name' => 'Box jumps',                            'muscles' => ['Quadriceps', 'Fessiers', 'Mollets'],                       'category' => 'Cardio'],
            ['name' => 'Assault bike',                         'muscles' => ['Quadriceps', 'Grand dorsal', 'Deltoïde antérieur'],        'category' => 'Cardio'],
            ['name' => 'SkiErg',                               'muscles' => ['Grand dorsal', 'Deltoïde antérieur', 'Core'],              'category' => 'Cardio'],
            ['name' => 'Natation',                             'muscles' => ['Grand dorsal', 'Deltoïde antérieur', 'Pectoraux'],         'category' => 'Cardio'],
            ['name' => 'HIIT intervalle',                      'muscles' => ['Quadriceps', 'Ischio-jambiers', 'Core'],                   'category' => 'Cardio'],
        ];

        foreach ($exercises as $exercise) {
            Exercise::updateOrCreate(
                ['name' => $exercise['name'], 'is_global' => true],
                array_merge($exercise, ['is_global' => true, 'user_id' => null])
            );
        }
    }
}
