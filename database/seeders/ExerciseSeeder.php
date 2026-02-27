<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

class ExerciseSeeder extends Seeder
{
    private const ALLOWED_MUSCLES = [
        'Pectoraux (chef claviculaire)', 'Pectoraux (chef sternal)', 'Pectoraux (chef costal)',
        'Deltoïde antérieur', 'Deltoïde médian', 'Deltoïde postérieur',
        'Triceps (chef long)', 'Triceps (chef latéral)', 'Triceps (chef médial)',
        'Biceps (chef long)', 'Biceps (chef court)',
        'Avant-bras (fléchisseurs)', 'Avant-bras (extenseurs)', 'Brachial',
        'Grand dorsal', 'Trapèze (supérieur)', 'Trapèze (moyen)', 'Trapèze (inférieur)', 'Rhomboïdes',
        'Érecteurs spinaux',
        'Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Quadriceps (vaste médial)',
        'Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)', 'Ischio-jambiers (semi-membraneux)',
        'Grand fessier', 'Moyen fessier', 'Petit fessier',
        'Adducteurs (long)', 'Adducteurs (court)', 'Gracile', 'Abducteurs',
        'Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)', 'Soléaire',
        'Abdominaux (droit)', 'Obliques (internes)', 'Obliques (externes)', 'Transverse',
        'Core (stabilisateurs)',
    ];

    private const MUSCLE_ALIASES = [
        // Groupes -> sous-muscles détaillés
        'Pectoraux' => ['Pectoraux (chef claviculaire)', 'Pectoraux (chef sternal)', 'Pectoraux (chef costal)'],
        'Épaules' => ['Deltoïde antérieur', 'Deltoïde médian', 'Deltoïde postérieur'],
        'Epaules' => ['Deltoïde antérieur', 'Deltoïde médian', 'Deltoïde postérieur'],
        'Triceps' => ['Triceps (chef long)', 'Triceps (chef latéral)', 'Triceps (chef médial)'],
        'Biceps' => ['Biceps (chef long)', 'Biceps (chef court)'],
        'Avant-bras' => ['Avant-bras (fléchisseurs)', 'Avant-bras (extenseurs)', 'Brachial'],
        'Dos' => ['Grand dorsal'],
        'Dorsaux' => ['Grand dorsal'],
        'Trapèze' => ['Trapèze (supérieur)', 'Trapèze (moyen)', 'Trapèze (inférieur)'],
        'Trapeze' => ['Trapèze (supérieur)', 'Trapèze (moyen)', 'Trapèze (inférieur)'],
        'Quadriceps' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Quadriceps (vaste médial)'],
        'Ischios' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)', 'Ischio-jambiers (semi-membraneux)'],
        'Ischios-jambiers' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)', 'Ischio-jambiers (semi-membraneux)'],
        'Ischio-jambiers' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)', 'Ischio-jambiers (semi-membraneux)'],
        'Fessiers' => ['Grand fessier', 'Moyen fessier', 'Petit fessier'],
        'Adducteurs' => ['Adducteurs (long)', 'Adducteurs (court)', 'Gracile'],
        'Mollets' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)', 'Soléaire'],
        'Abdominaux' => ['Abdominaux (droit)', 'Obliques (internes)', 'Obliques (externes)', 'Transverse'],
        'Core' => ['Core (stabilisateurs)'],

        // Noms legacy utilisés ailleurs dans le projet
        'Épaules antérieures' => ['Deltoïde antérieur'],
        'Épaules médianes' => ['Deltoïde médian'],
        'Épaules postérieures' => ['Deltoïde postérieur'],
        'Epaules anterieures' => ['Deltoïde antérieur'],
        'Epaules medianes' => ['Deltoïde médian'],
        'Epaules posterieures' => ['Deltoïde postérieur'],
        'Pectoraux hauts' => ['Pectoraux (chef claviculaire)'],
        'Pectoraux bas' => ['Pectoraux (chef costal)'],
        'Pectoraux internes' => ['Pectoraux (chef sternal)'],
        'Triceps longs' => ['Triceps (chef long)'],
        'Biceps longs' => ['Biceps (chef long)'],
        'Fléchisseurs' => ['Avant-bras (fléchisseurs)'],
        'Obliques' => ['Obliques (internes)', 'Obliques (externes)'],
    ];

    public function run(): void
    {
        // Nomenclature musculaire précise (sous-muscles anatomiques)
        // Pectoraux (chef claviculaire) · Pectoraux (chef sternal) · Pectoraux (chef costal)
        // Deltoïde antérieur · Deltoïde médian · Deltoïde postérieur
        // Triceps (chef long) · Triceps (chef latéral) · Triceps (chef médial)
        // Biceps (chef long) · Biceps (chef court)
        // Avant-bras (fléchisseurs) · Avant-bras (extenseurs) · Brachial
        // Grand dorsal · Trapèze (supérieur) · Trapèze (moyen) · Trapèze (inférieur) · Rhomboïdes
        // Érecteurs spinaux
        // Quadriceps (droit fémoral) · Quadriceps (vaste latéral) · Quadriceps (vaste médial)
        // Ischio-jambiers (biceps fémoral) · Ischio-jambiers (semi-tendineux) · Ischio-jambiers (semi-membraneux)
        // Grand fessier · Moyen fessier · Petit fessier
        // Adducteurs (long) · Adducteurs (court) · Gracile · Abducteurs
        // Gastrocnémien (chef médial) · Gastrocnémien (chef latéral) · Soléaire
        // Abdominaux (droit) · Obliques (internes) · Obliques (externes) · Transverse
        // Core (stabilisateurs)

        $exercises = [

            // ══════════════════════════════════════════════════════
            //  PUSH — Pectoraux
            // ══════════════════════════════════════════════════════
            ['name' => 'Développé couché barre',               'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur', 'Triceps (chef médial)'],                'category' => 'Push'],
            ['name' => 'Développé couché haltères',            'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur', 'Triceps (chef médial)'],                'category' => 'Push'],
            ['name' => 'Développé couché prise serrée',        'muscles' => ['Triceps (chef médial)', 'Triceps (chef long)', 'Pectoraux (chef sternal)'],               'category' => 'Push'],
            ['name' => 'Développé incliné barre',              'muscles' => ['Pectoraux (chef claviculaire)', 'Deltoïde antérieur', 'Triceps (chef médial)'],           'category' => 'Push'],
            ['name' => 'Développé incliné haltères',           'muscles' => ['Pectoraux (chef claviculaire)', 'Deltoïde antérieur', 'Triceps (chef médial)'],           'category' => 'Push'],
            ['name' => 'Développé incliné prise serrée',       'muscles' => ['Triceps (chef médial)', 'Triceps (chef long)', 'Pectoraux (chef claviculaire)'],          'category' => 'Push'],
            ['name' => 'Développé décliné barre',              'muscles' => ['Pectoraux (chef costal)', 'Triceps (chef long)', 'Deltoïde antérieur'],                   'category' => 'Push'],
            ['name' => 'Développé décliné haltères',           'muscles' => ['Pectoraux (chef costal)', 'Triceps (chef long)', 'Deltoïde antérieur'],                   'category' => 'Push'],
            ['name' => 'Développé Smith machine plat',         'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur', 'Triceps (chef médial)'],                'category' => 'Push'],
            ['name' => 'Développé Smith machine incliné',      'muscles' => ['Pectoraux (chef claviculaire)', 'Deltoïde antérieur', 'Triceps (chef médial)'],           'category' => 'Push'],
            ['name' => 'Développé machine pectoraux',          'muscles' => ['Pectoraux (chef sternal)', 'Triceps (chef médial)'],                                      'category' => 'Push'],
            ['name' => 'Écarté haltères plat',                 'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur'],                                        'category' => 'Push'],
            ['name' => 'Écarté haltères incliné',              'muscles' => ['Pectoraux (chef claviculaire)', 'Deltoïde antérieur'],                                    'category' => 'Push'],
            ['name' => 'Écarté haltères décliné',              'muscles' => ['Pectoraux (chef costal)', 'Deltoïde antérieur'],                                          'category' => 'Push'],
            ['name' => 'Écarté poulie croisée haut',           'muscles' => ['Pectoraux (chef costal)', 'Deltoïde antérieur'],                                          'category' => 'Push'],
            ['name' => 'Écarté poulie croisée bas',            'muscles' => ['Pectoraux (chef claviculaire)', 'Deltoïde antérieur'],                                    'category' => 'Push'],
            ['name' => 'Écarté poulie croisée milieu',         'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur'],                                         'category' => 'Push'],
            ['name' => 'Crossover câbles',                     'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur'],                                         'category' => 'Push'],
            ['name' => 'Pec deck (Butterfly machine)',         'muscles' => ['Pectoraux (chef sternal)'],                                                               'category' => 'Push'],
            ['name' => 'Pompes',                               'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur', 'Triceps (chef médial)', 'Core (stabilisateurs)'], 'category' => 'Push'],
            ['name' => 'Pompes inclinées (pieds surélevés)',   'muscles' => ['Pectoraux (chef claviculaire)', 'Deltoïde antérieur', 'Triceps (chef médial)'],           'category' => 'Push'],
            ['name' => 'Pompes déclinées (mains surélevées)',  'muscles' => ['Pectoraux (chef costal)', 'Triceps (chef long)', 'Deltoïde antérieur'],                   'category' => 'Push'],
            ['name' => 'Pompes diamant',                       'muscles' => ['Triceps (chef médial)', 'Triceps (chef long)', 'Pectoraux (chef sternal)'],               'category' => 'Push'],
            ['name' => 'Pompes archer',                        'muscles' => ['Pectoraux (chef sternal)', 'Deltoïde antérieur', 'Triceps (chef médial)'],                'category' => 'Push'],
            ['name' => 'Pull-over haltère',                    'muscles' => ['Grand dorsal', 'Pectoraux (chef sternal)', 'Triceps (chef long)'],                        'category' => 'Push'],
            ['name' => 'Pull-over poulie',                     'muscles' => ['Grand dorsal', 'Pectoraux (chef sternal)'],                                               'category' => 'Push'],
            ['name' => 'Dips barre parallèles',                'muscles' => ['Pectoraux (chef costal)', 'Triceps (chef long)', 'Deltoïde antérieur'],                   'category' => 'Push'],
            ['name' => 'Dips lestés',                          'muscles' => ['Pectoraux (chef costal)', 'Triceps (chef long)', 'Deltoïde antérieur'],                   'category' => 'Push'],
            ['name' => 'Ring dips',                            'muscles' => ['Pectoraux (chef costal)', 'Triceps (chef long)', 'Deltoïde antérieur'],                   'category' => 'Push'],

            // ══════════════════════════════════════════════════════
            //  PUSH — Épaules
            // ══════════════════════════════════════════════════════
            ['name' => 'Développé militaire barre',            'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],
            ['name' => 'Développé militaire haltères',         'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],
            ['name' => 'Développé militaire assis barre',      'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],
            ['name' => 'Développé militaire Smith machine',    'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],
            ['name' => 'Overhead press machine',               'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],
            ['name' => 'Arnold press',                         'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],
            ['name' => 'Push press',                           'muscles' => ['Deltoïde antérieur', 'Triceps (chef latéral)', 'Quadriceps (droit fémoral)'],             'category' => 'Push'],
            ['name' => 'Landmine press unilatéral',            'muscles' => ['Deltoïde antérieur', 'Pectoraux (chef claviculaire)', 'Triceps (chef latéral)'],          'category' => 'Push'],
            ['name' => 'Élévations latérales haltères',        'muscles' => ['Deltoïde médian'],                                                                        'category' => 'Push'],
            ['name' => 'Élévations latérales câble',           'muscles' => ['Deltoïde médian'],                                                                        'category' => 'Push'],
            ['name' => 'Élévations latérales machine',         'muscles' => ['Deltoïde médian'],                                                                        'category' => 'Push'],
            ['name' => 'Élévations latérales incliné',         'muscles' => ['Deltoïde médian'],                                                                        'category' => 'Push'],
            ['name' => 'Élévations frontales haltères',        'muscles' => ['Deltoïde antérieur'],                                                                     'category' => 'Push'],
            ['name' => 'Élévations frontales barre',           'muscles' => ['Deltoïde antérieur'],                                                                     'category' => 'Push'],
            ['name' => 'Élévations frontales câble',           'muscles' => ['Deltoïde antérieur'],                                                                     'category' => 'Push'],
            ['name' => 'Élévations frontales disque',          'muscles' => ['Deltoïde antérieur'],                                                                     'category' => 'Push'],
            ['name' => 'Handstand push-up',                    'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],
            ['name' => 'Pike push-up',                         'muscles' => ['Deltoïde antérieur', 'Deltoïde médian', 'Triceps (chef latéral)'],                        'category' => 'Push'],

            // ══════════════════════════════════════════════════════
            //  PUSH — Triceps
            // ══════════════════════════════════════════════════════
            ['name' => 'Extension triceps poulie haute corde',    'muscles' => ['Triceps (chef latéral)', 'Triceps (chef médial)'],                                     'category' => 'Push'],
            ['name' => 'Extension triceps poulie haute barre',    'muscles' => ['Triceps (chef latéral)', 'Triceps (chef médial)'],                                     'category' => 'Push'],
            ['name' => 'Extension triceps poulie prise inversée', 'muscles' => ['Triceps (chef latéral)', 'Triceps (chef médial)'],                                     'category' => 'Push'],
            ['name' => 'Extension triceps unilatéral câble',      'muscles' => ['Triceps (chef latéral)', 'Triceps (chef médial)'],                                     'category' => 'Push'],
            ['name' => 'Triceps overhead extension barre EZ',     'muscles' => ['Triceps (chef long)'],                                                                 'category' => 'Push'],
            ['name' => 'Triceps overhead extension haltère',      'muscles' => ['Triceps (chef long)'],                                                                 'category' => 'Push'],
            ['name' => 'Triceps overhead extension câble',        'muscles' => ['Triceps (chef long)'],                                                                 'category' => 'Push'],
            ['name' => 'Skull crusher barre',                     'muscles' => ['Triceps (chef long)', 'Triceps (chef médial)'],                                        'category' => 'Push'],
            ['name' => 'Skull crusher barre EZ',                  'muscles' => ['Triceps (chef long)', 'Triceps (chef médial)'],                                        'category' => 'Push'],
            ['name' => 'Skull crusher haltères',                  'muscles' => ['Triceps (chef long)', 'Triceps (chef médial)'],                                        'category' => 'Push'],
            ['name' => 'Kickback triceps haltère',                'muscles' => ['Triceps (chef latéral)'],                                                              'category' => 'Push'],
            ['name' => 'Kickback triceps câble',                  'muscles' => ['Triceps (chef latéral)'],                                                              'category' => 'Push'],
            ['name' => 'Bench dip (chaise)',                      'muscles' => ['Triceps (chef médial)', 'Triceps (chef long)', 'Deltoïde antérieur'],                  'category' => 'Push'],
            ['name' => 'Triceps machine',                         'muscles' => ['Triceps (chef latéral)', 'Triceps (chef médial)'],                                     'category' => 'Push'],
            ['name' => 'JM Press',                                'muscles' => ['Triceps (chef médial)', 'Triceps (chef long)', 'Pectoraux (chef sternal)'],            'category' => 'Push'],

            // ══════════════════════════════════════════════════════
            //  PULL — Dos
            // ══════════════════════════════════════════════════════
            ['name' => 'Traction pronation large',             'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Trapèze (moyen)'],                                  'category' => 'Pull'],
            ['name' => 'Traction pronation prise serrée',      'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Rhomboïdes'],                                       'category' => 'Pull'],
            ['name' => 'Traction supination (Chin-up)',        'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Rhomboïdes'],                                       'category' => 'Pull'],
            ['name' => 'Traction prise neutre',                'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Rhomboïdes'],                                       'category' => 'Pull'],
            ['name' => 'Traction lestée',                      'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Trapèze (moyen)'],                                  'category' => 'Pull'],
            ['name' => 'Ring pull-up',                         'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Core (stabilisateurs)'],                            'category' => 'Pull'],
            ['name' => 'Archer pull-up',                       'muscles' => ['Grand dorsal', 'Biceps (chef long)'],                                                     'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise large',      'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Trapèze (moyen)'],                                  'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise serrée',     'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Rhomboïdes'],                                       'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise neutre',     'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Rhomboïdes'],                                       'category' => 'Pull'],
            ['name' => 'Tirage poulie haute prise inversée',   'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Rhomboïdes'],                                       'category' => 'Pull'],
            ['name' => 'Tirage poulie basse prise large',      'muscles' => ['Grand dorsal', 'Trapèze (moyen)', 'Rhomboïdes', 'Biceps (chef long)'],                    'category' => 'Pull'],
            ['name' => 'Tirage poulie basse prise serrée',     'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps (chef long)'],                                       'category' => 'Pull'],
            ['name' => 'Rowing barre pronation',               'muscles' => ['Grand dorsal', 'Trapèze (moyen)', 'Rhomboïdes', 'Biceps (chef long)'],                    'category' => 'Pull'],
            ['name' => 'Rowing barre supination',              'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Rhomboïdes'],                                       'category' => 'Pull'],
            ['name' => 'Rowing T-bar',                         'muscles' => ['Grand dorsal', 'Trapèze (moyen)', 'Rhomboïdes'],                                          'category' => 'Pull'],
            ['name' => 'Rowing T-bar prise large',             'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Deltoïde postérieur'],                                      'category' => 'Pull'],
            ['name' => 'Rowing haltère unilatéral',            'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps (chef long)'],                                       'category' => 'Pull'],
            ['name' => 'Rowing machine buste soutenu',         'muscles' => ['Rhomboïdes', 'Trapèze (moyen)', 'Biceps (chef long)'],                                    'category' => 'Pull'],
            ['name' => 'Rowing câble unilatéral',              'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps (chef long)'],                                       'category' => 'Pull'],
            ['name' => 'Rowing Smith machine',                 'muscles' => ['Grand dorsal', 'Trapèze (moyen)', 'Biceps (chef long)'],                                  'category' => 'Pull'],
            ['name' => 'Rowing poulie haute unilatéral',       'muscles' => ['Grand dorsal', 'Rhomboïdes', 'Biceps (chef long)'],                                       'category' => 'Pull'],
            ['name' => 'Soulevé de terre conventionnel',       'muscles' => ['Érecteurs spinaux', 'Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Trapèze (supérieur)'], 'category' => 'Pull'],
            ['name' => 'Soulevé de terre sumo',                'muscles' => ['Érecteurs spinaux', 'Adducteurs (long)', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'], 'category' => 'Pull'],
            ['name' => 'Soulevé de terre roumain',             'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Érecteurs spinaux'],                 'category' => 'Pull'],
            ['name' => 'Soulevé de terre déficit',             'muscles' => ['Érecteurs spinaux', 'Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Trapèze (supérieur)'], 'category' => 'Pull'],
            ['name' => 'Good morning barre',                   'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Érecteurs spinaux'],                 'category' => 'Pull'],
            ['name' => 'Hyperextensions (Roman chair)',        'muscles' => ['Érecteurs spinaux', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'],                 'category' => 'Pull'],
            ['name' => 'Reverse hyperextension',               'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Érecteurs spinaux'],                 'category' => 'Pull'],
            ['name' => 'Face pull câble',                      'muscles' => ['Deltoïde postérieur', 'Trapèze (moyen)', 'Rhomboïdes'],                                   'category' => 'Pull'],
            ['name' => 'Face pull élastique',                  'muscles' => ['Deltoïde postérieur', 'Trapèze (moyen)'],                                                 'category' => 'Pull'],
            ['name' => 'Oiseau haltères (Reverse fly)',        'muscles' => ['Deltoïde postérieur', 'Rhomboïdes'],                                                      'category' => 'Pull'],
            ['name' => 'Oiseau câble',                         'muscles' => ['Deltoïde postérieur', 'Rhomboïdes'],                                                      'category' => 'Pull'],
            ['name' => 'Oiseau machine',                       'muscles' => ['Deltoïde postérieur', 'Rhomboïdes'],                                                      'category' => 'Pull'],
            ['name' => 'Shrugs barre',                         'muscles' => ['Trapèze (supérieur)'],                                                                    'category' => 'Pull'],
            ['name' => 'Shrugs haltères',                      'muscles' => ['Trapèze (supérieur)'],                                                                    'category' => 'Pull'],
            ['name' => 'Shrugs câble',                         'muscles' => ['Trapèze (supérieur)'],                                                                    'category' => 'Pull'],
            ['name' => 'Rowing debout barre (Upright row)',    'muscles' => ['Trapèze (supérieur)', 'Deltoïde médian', 'Biceps (chef long)'],                           'category' => 'Pull'],
            ['name' => 'Rowing debout câble',                  'muscles' => ['Trapèze (supérieur)', 'Deltoïde médian'],                                                 'category' => 'Pull'],
            ['name' => 'Tirage nuque poulie haute',            'muscles' => ['Grand dorsal', 'Biceps (chef long)', 'Trapèze (moyen)'],                                  'category' => 'Pull'],
            ['name' => 'Seal row',                             'muscles' => ['Rhomboïdes', 'Grand dorsal', 'Biceps (chef long)'],                                       'category' => 'Pull'],
            ['name' => 'Meadows row',                          'muscles' => ['Grand dorsal', 'Rhomboïdes'],                                                             'category' => 'Pull'],

            // ══════════════════════════════════════════════════════
            //  PULL — Biceps
            // ══════════════════════════════════════════════════════
            ['name' => 'Curl biceps barre',                    'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl biceps barre EZ',                 'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl haltères alternés',               'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl haltères simultané',              'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl marteau haltères',                'muscles' => ['Brachial', 'Biceps (chef long)', 'Avant-bras (fléchisseurs)'],                            'category' => 'Pull'],
            ['name' => 'Curl marteau câble',                   'muscles' => ['Brachial', 'Biceps (chef long)', 'Avant-bras (fléchisseurs)'],                            'category' => 'Pull'],
            ['name' => 'Curl concentration',                   'muscles' => ['Biceps (chef court)'],                                                                    'category' => 'Pull'],
            ['name' => 'Curl incliné haltères',                'muscles' => ['Biceps (chef long)'],                                                                     'category' => 'Pull'],
            ['name' => 'Curl araignée (Spider curl)',          'muscles' => ['Biceps (chef court)'],                                                                    'category' => 'Pull'],
            ['name' => 'Curl câble bas prise supination',      'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl câble haut prise supination',     'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl câble bilatéral',                 'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl barre appuyé (Preacher curl)',    'muscles' => ['Biceps (chef court)'],                                                                    'category' => 'Pull'],
            ['name' => 'Curl barre EZ prédicateur',            'muscles' => ['Biceps (chef court)'],                                                                    'category' => 'Pull'],
            ['name' => 'Curl machine',                         'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Reverse curl barre',                   'muscles' => ['Avant-bras (extenseurs)', 'Biceps (chef court)'],                                         'category' => 'Pull'],
            ['name' => 'Reverse curl barre EZ',                'muscles' => ['Avant-bras (extenseurs)', 'Biceps (chef court)'],                                         'category' => 'Pull'],
            ['name' => 'Zottman curl',                         'muscles' => ['Biceps (chef long)', 'Avant-bras (extenseurs)'],                                          'category' => 'Pull'],
            ['name' => 'Curl 21s',                             'muscles' => ['Biceps (chef long)', 'Biceps (chef court)'],                                              'category' => 'Pull'],
            ['name' => 'Curl corde marteau poulie',            'muscles' => ['Brachial', 'Avant-bras (fléchisseurs)'],                                                  'category' => 'Pull'],
            ['name' => 'Wrist curl (flexion poignet)',         'muscles' => ['Avant-bras (fléchisseurs)'],                                                              'category' => 'Pull'],
            ['name' => 'Reverse wrist curl',                   'muscles' => ['Avant-bras (extenseurs)'],                                                               'category' => 'Pull'],
            ['name' => 'Farmer carry',                         'muscles' => ['Avant-bras (fléchisseurs)', 'Trapèze (supérieur)', 'Core (stabilisateurs)'],              'category' => 'Pull'],

            // ══════════════════════════════════════════════════════
            //  LEGS — Quadriceps
            // ══════════════════════════════════════════════════════
            ['name' => 'Squat barre high bar',                 'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'], 'category' => 'Legs'],
            ['name' => 'Squat barre low bar',                  'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'], 'category' => 'Legs'],
            ['name' => 'Squat haltères',                       'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Grand fessier'],               'category' => 'Legs'],
            ['name' => 'Squat hack machine',                   'muscles' => ['Quadriceps (vaste latéral)', 'Quadriceps (droit fémoral)', 'Grand fessier'],               'category' => 'Legs'],
            ['name' => 'Squat bulgare (Bulgarian split squat)','muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'],         'category' => 'Legs'],
            ['name' => 'Goblet squat',                         'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Grand fessier', 'Core (stabilisateurs)'], 'category' => 'Legs'],
            ['name' => 'Sumo squat',                           'muscles' => ['Adducteurs (long)', 'Grand fessier', 'Quadriceps (droit fémoral)'],                       'category' => 'Legs'],
            ['name' => 'Sissy squat',                          'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste médial)'],                                 'category' => 'Legs'],
            ['name' => 'Front squat barre',                    'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Core (stabilisateurs)', 'Grand fessier'], 'category' => 'Legs'],
            ['name' => 'Overhead squat',                       'muscles' => ['Quadriceps (droit fémoral)', 'Core (stabilisateurs)', 'Deltoïde antérieur'],               'category' => 'Legs'],
            ['name' => 'Squat sauté (Jump squat)',             'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier'],                                             'category' => 'Legs'],
            ['name' => 'Presse à cuisses 45°',                 'muscles' => ['Quadriceps (vaste latéral)', 'Quadriceps (droit fémoral)', 'Grand fessier'],               'category' => 'Legs'],
            ['name' => 'Presse à cuisses horizontal',          'muscles' => ['Quadriceps (vaste latéral)', 'Quadriceps (droit fémoral)', 'Grand fessier'],               'category' => 'Legs'],
            ['name' => 'Presse à cuisses unilatérale',         'muscles' => ['Quadriceps (vaste latéral)', 'Quadriceps (droit fémoral)', 'Grand fessier'],               'category' => 'Legs'],
            ['name' => 'Fentes avant haltères',                'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'],         'category' => 'Legs'],
            ['name' => 'Fentes avant barre',                   'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'],         'category' => 'Legs'],
            ['name' => 'Fentes marchées',                      'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Ischio-jambiers (biceps fémoral)'],         'category' => 'Legs'],
            ['name' => 'Fentes arrière haltères',              'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier'],                                             'category' => 'Legs'],
            ['name' => 'Fentes arrière barre',                 'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier'],                                             'category' => 'Legs'],
            ['name' => 'Fentes latérales',                     'muscles' => ['Adducteurs (long)', 'Grand fessier', 'Quadriceps (droit fémoral)'],                       'category' => 'Legs'],
            ['name' => 'Fentes sautées (Lunge jump)',          'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier'],                                             'category' => 'Legs'],
            ['name' => 'Step-up haltères',                     'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier'],                                             'category' => 'Legs'],
            ['name' => 'Step-up barre',                        'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier'],                                             'category' => 'Legs'],
            ['name' => 'Leg extension machine',                'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste médial)'],                                 'category' => 'Legs'],
            ['name' => 'Leg extension unilatéral',             'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste médial)'],                                 'category' => 'Legs'],
            ['name' => 'Hack squat machine',                   'muscles' => ['Quadriceps (vaste latéral)', 'Quadriceps (droit fémoral)', 'Grand fessier'],               'category' => 'Legs'],
            ['name' => 'Pendulum squat',                       'muscles' => ['Quadriceps (vaste latéral)', 'Quadriceps (droit fémoral)', 'Grand fessier'],               'category' => 'Legs'],
            ['name' => 'Pistol squat',                         'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Core (stabilisateurs)'],                   'category' => 'Legs'],
            ['name' => 'Wall sit',                             'muscles' => ['Quadriceps (droit fémoral)', 'Quadriceps (vaste médial)'],                                 'category' => 'Legs'],

            // ══════════════════════════════════════════════════════
            //  LEGS — Ischio-jambiers & Fessiers
            // ══════════════════════════════════════════════════════
            ['name' => 'Romanian deadlift barre',              'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Érecteurs spinaux'],                  'category' => 'Legs'],
            ['name' => 'Romanian deadlift haltères',           'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Grand fessier'],                                       'category' => 'Legs'],
            ['name' => 'SLDL (jambes tendues barre)',           'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Grand fessier'],                                       'category' => 'Legs'],
            ['name' => 'SLDL unilatéral haltère',              'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Core (stabilisateurs)'],              'category' => 'Legs'],
            ['name' => 'Leg curl couché machine',              'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)'],                    'category' => 'Legs'],
            ['name' => 'Leg curl assis machine',               'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)'],                    'category' => 'Legs'],
            ['name' => 'Leg curl debout machine',              'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)'],                    'category' => 'Legs'],
            ['name' => 'Leg curl câble debout',                'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)'],                    'category' => 'Legs'],
            ['name' => 'Nordic curl',                          'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-membraneux)'],                   'category' => 'Legs'],
            ['name' => 'Hip thrust barre',                     'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)'],                                       'category' => 'Legs'],
            ['name' => 'Hip thrust machine',                   'muscles' => ['Grand fessier'],                                                                           'category' => 'Legs'],
            ['name' => 'Hip thrust haltère unilatéral',        'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)'],                                       'category' => 'Legs'],
            ['name' => 'Pont fessier au sol',                  'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)'],                                       'category' => 'Legs'],
            ['name' => 'Pont fessier unilatéral',              'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)'],                                       'category' => 'Legs'],
            ['name' => 'Donkey kick câble',                    'muscles' => ['Grand fessier'],                                                                           'category' => 'Legs'],
            ['name' => 'Donkey kick élastique',                'muscles' => ['Grand fessier'],                                                                           'category' => 'Legs'],
            ['name' => 'Kickback câble bas',                   'muscles' => ['Grand fessier'],                                                                           'category' => 'Legs'],
            ['name' => 'Hip abduction machine',                'muscles' => ['Moyen fessier', 'Abducteurs'],                                                             'category' => 'Legs'],
            ['name' => 'Hip adduction machine',                'muscles' => ['Adducteurs (long)', 'Adducteurs (court)'],                                                 'category' => 'Legs'],
            ['name' => 'Clamshell élastique',                  'muscles' => ['Moyen fessier', 'Abducteurs'],                                                             'category' => 'Legs'],
            ['name' => 'Cable pull-through',                   'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Érecteurs spinaux'],                  'category' => 'Legs'],
            ['name' => 'Glute drive machine',                  'muscles' => ['Grand fessier'],                                                                           'category' => 'Legs'],

            // ══════════════════════════════════════════════════════
            //  LEGS — Mollets
            // ══════════════════════════════════════════════════════
            ['name' => 'Mollets debout barre',                 'muscles' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)'],                             'category' => 'Legs'],
            ['name' => 'Mollets debout machine',               'muscles' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)'],                             'category' => 'Legs'],
            ['name' => 'Mollets debout haltères',              'muscles' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)'],                             'category' => 'Legs'],
            ['name' => 'Mollets debout unilatéral haltère',    'muscles' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)'],                             'category' => 'Legs'],
            ['name' => 'Mollets à la presse',                  'muscles' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)'],                             'category' => 'Legs'],
            ['name' => 'Mollets assis machine (Seated calf)',  'muscles' => ['Soléaire'],                                                                                'category' => 'Legs'],
            ['name' => 'Mollets assis haltères',               'muscles' => ['Soléaire'],                                                                                'category' => 'Legs'],
            ['name' => 'Mollets sautés (Calf raise jump)',     'muscles' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)'],                             'category' => 'Legs'],
            ['name' => 'Tibial raise',                         'muscles' => ['Avant-bras (extenseurs)'],                                                                 'category' => 'Legs'],

            // ══════════════════════════════════════════════════════
            //  CORE — Abdominaux
            // ══════════════════════════════════════════════════════
            ['name' => 'Crunch classique',                     'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Crunch à la poulie haute',             'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Crunch machine',                       'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Crunch inversé',                       'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Crunch au sol jambes soulevées',       'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Sit-up',                               'muscles' => ['Abdominaux (droit)', 'Grand fessier'],                                                     'category' => 'Core'],
            ['name' => 'Sit-up avec rotation',                 'muscles' => ['Abdominaux (droit)', 'Obliques (externes)'],                                               'category' => 'Core'],
            ['name' => 'Relevé de jambes suspendu',            'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Relevé de jambes à plat',              'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Toes to bar',                          'muscles' => ['Abdominaux (droit)', 'Avant-bras (fléchisseurs)'],                                         'category' => 'Core'],
            ['name' => 'Knee raise suspendu',                  'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Dragon flag',                          'muscles' => ['Abdominaux (droit)', 'Core (stabilisateurs)'],                                             'category' => 'Core'],
            ['name' => 'Ab wheel',                             'muscles' => ['Abdominaux (droit)', 'Core (stabilisateurs)', 'Grand dorsal'],                             'category' => 'Core'],
            ['name' => 'Ab wheel unilatéral',                  'muscles' => ['Abdominaux (droit)', 'Obliques (externes)'],                                               'category' => 'Core'],
            ['name' => 'Hollow body hold',                     'muscles' => ['Abdominaux (droit)', 'Core (stabilisateurs)'],                                             'category' => 'Core'],
            ['name' => 'L-sit',                                'muscles' => ['Abdominaux (droit)', 'Core (stabilisateurs)', 'Quadriceps (droit fémoral)'],               'category' => 'Core'],
            ['name' => 'Vacuum abdominal',                     'muscles' => ['Abdominaux (droit)', 'Transverse'],                                                        'category' => 'Core'],
            ['name' => 'Cable crunch genoux',                  'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],

            // ══════════════════════════════════════════════════════
            //  CORE — Obliques & Stabilisation
            // ══════════════════════════════════════════════════════
            ['name' => 'Planche frontale',                     'muscles' => ['Core (stabilisateurs)', 'Abdominaux (droit)'],                                             'category' => 'Core'],
            ['name' => 'Planche frontale sur mains',           'muscles' => ['Core (stabilisateurs)', 'Abdominaux (droit)', 'Deltoïde antérieur'],                       'category' => 'Core'],
            ['name' => 'Planche latérale gauche',              'muscles' => ['Obliques (externes)', 'Core (stabilisateurs)'],                                            'category' => 'Core'],
            ['name' => 'Planche latérale droite',              'muscles' => ['Obliques (externes)', 'Core (stabilisateurs)'],                                            'category' => 'Core'],
            ['name' => 'Planche dynamique (taps épaules)',     'muscles' => ['Core (stabilisateurs)', 'Abdominaux (droit)', 'Obliques (externes)'],                      'category' => 'Core'],
            ['name' => 'Russian twists haltère',               'muscles' => ['Obliques (externes)', 'Obliques (internes)'],                                              'category' => 'Core'],
            ['name' => 'Russian twists médecine-ball',         'muscles' => ['Obliques (externes)', 'Obliques (internes)'],                                              'category' => 'Core'],
            ['name' => 'Pallof press câble',                   'muscles' => ['Obliques (externes)', 'Core (stabilisateurs)'],                                            'category' => 'Core'],
            ['name' => 'Landmine rotation',                    'muscles' => ['Obliques (externes)', 'Core (stabilisateurs)', 'Deltoïde antérieur'],                      'category' => 'Core'],
            ['name' => 'Woodchop câble haut→bas',              'muscles' => ['Obliques (externes)', 'Core (stabilisateurs)'],                                            'category' => 'Core'],
            ['name' => 'Woodchop câble bas→haut',              'muscles' => ['Obliques (externes)', 'Core (stabilisateurs)'],                                            'category' => 'Core'],
            ['name' => 'Dead bug',                             'muscles' => ['Core (stabilisateurs)', 'Abdominaux (droit)'],                                             'category' => 'Core'],
            ['name' => 'Bird dog',                             'muscles' => ['Core (stabilisateurs)', 'Érecteurs spinaux'],                                              'category' => 'Core'],
            ['name' => 'Mountain climbers',                    'muscles' => ['Core (stabilisateurs)', 'Deltoïde antérieur'],                                             'category' => 'Core'],
            ['name' => 'Swiss ball crunch',                    'muscles' => ['Abdominaux (droit)'],                                                                      'category' => 'Core'],
            ['name' => 'Swiss ball planche',                   'muscles' => ['Core (stabilisateurs)', 'Abdominaux (droit)'],                                             'category' => 'Core'],
            ['name' => 'GHD sit-up',                          'muscles' => ['Abdominaux (droit)', 'Grand fessier'],                                                     'category' => 'Core'],
            ['name' => 'Suitcase carry',                       'muscles' => ['Obliques (externes)', 'Core (stabilisateurs)', 'Trapèze (supérieur)'],                     'category' => 'Core'],

            // ══════════════════════════════════════════════════════
            //  FULL BODY
            // ══════════════════════════════════════════════════════
            ['name' => 'Kettlebell swing',                     'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Érecteurs spinaux', 'Core (stabilisateurs)'], 'category' => 'Full Body'],
            ['name' => 'Kettlebell swing unilatéral',          'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Core (stabilisateurs)'],              'category' => 'Full Body'],
            ['name' => 'Kettlebell snatch',                     'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Deltoïde antérieur'],                 'category' => 'Full Body'],
            ['name' => 'Kettlebell clean & press',             'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Deltoïde antérieur', 'Triceps (chef latéral)'], 'category' => 'Full Body'],
            ['name' => 'Kettlebell Turkish get-up',            'muscles' => ['Core (stabilisateurs)', 'Deltoïde antérieur', 'Grand fessier'],                            'category' => 'Full Body'],
            ['name' => 'Thruster barre',                       'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Deltoïde antérieur', 'Triceps (chef latéral)'], 'category' => 'Full Body'],
            ['name' => 'Thruster haltères',                    'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Deltoïde antérieur', 'Triceps (chef latéral)'], 'category' => 'Full Body'],
            ['name' => 'Clean barre',                          'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Érecteurs spinaux', 'Trapèze (supérieur)'], 'category' => 'Full Body'],
            ['name' => 'Clean and jerk (Épaulé-jeté)',         'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Deltoïde antérieur', 'Triceps (chef latéral)'], 'category' => 'Full Body'],
            ['name' => 'Arraché (Snatch)',                     'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Deltoïde antérieur'],                  'category' => 'Full Body'],
            ['name' => 'Deadlift kettlebell',                  'muscles' => ['Érecteurs spinaux', 'Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Trapèze (supérieur)'], 'category' => 'Full Body'],
            ['name' => 'Bear crawl',                           'muscles' => ['Core (stabilisateurs)', 'Deltoïde antérieur', 'Quadriceps (droit fémoral)'],               'category' => 'Full Body'],
            ['name' => 'Man maker haltères',                   'muscles' => ['Quadriceps (droit fémoral)', 'Pectoraux (chef sternal)', 'Deltoïde antérieur', 'Core (stabilisateurs)'], 'category' => 'Full Body'],
            ['name' => 'Sled push',                            'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Core (stabilisateurs)'],                    'category' => 'Full Body'],
            ['name' => 'Sled pull',                            'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Grand dorsal'],                       'category' => 'Full Body'],
            ['name' => 'Battle ropes',                         'muscles' => ['Deltoïde antérieur', 'Core (stabilisateurs)', 'Trapèze (supérieur)'],                      'category' => 'Full Body'],
            ['name' => 'Atlas stone lift',                     'muscles' => ['Érecteurs spinaux', 'Grand fessier', 'Pectoraux (chef sternal)', 'Biceps (chef long)'],    'category' => 'Full Body'],
            ['name' => 'Tire flip',                            'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Pectoraux (chef sternal)', 'Triceps (chef long)'], 'category' => 'Full Body'],

            // ══════════════════════════════════════════════════════
            //  CARDIO
            // ══════════════════════════════════════════════════════
            ['name' => 'Course à pied',                        'muscles' => ['Ischio-jambiers (biceps fémoral)', 'Quadriceps (droit fémoral)', 'Gastrocnémien (chef médial)'], 'category' => 'Cardio'],
            ['name' => 'Sprint',                               'muscles' => ['Quadriceps (droit fémoral)', 'Ischio-jambiers (biceps fémoral)', 'Grand fessier', 'Gastrocnémien (chef médial)'], 'category' => 'Cardio'],
            ['name' => 'Tapis de course marche inclinée',      'muscles' => ['Grand fessier', 'Ischio-jambiers (biceps fémoral)', 'Gastrocnémien (chef médial)'],         'category' => 'Cardio'],
            ['name' => 'Vélo stationnaire',                    'muscles' => ['Quadriceps (droit fémoral)', 'Ischio-jambiers (biceps fémoral)', 'Gastrocnémien (chef médial)'], 'category' => 'Cardio'],
            ['name' => 'Vélo elliptique',                      'muscles' => ['Quadriceps (droit fémoral)', 'Ischio-jambiers (biceps fémoral)', 'Grand dorsal'],           'category' => 'Cardio'],
            ['name' => 'Rameur',                               'muscles' => ['Grand dorsal', 'Ischio-jambiers (biceps fémoral)', 'Érecteurs spinaux'],                    'category' => 'Cardio'],
            ['name' => 'Stepper',                              'muscles' => ['Grand fessier', 'Quadriceps (droit fémoral)', 'Gastrocnémien (chef médial)'],               'category' => 'Cardio'],
            ['name' => 'Corde à sauter',                       'muscles' => ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)'],                             'category' => 'Cardio'],
            ['name' => 'Burpees',                              'muscles' => ['Pectoraux (chef sternal)', 'Triceps (chef médial)', 'Quadriceps (droit fémoral)', 'Core (stabilisateurs)'], 'category' => 'Cardio'],
            ['name' => 'Box jumps',                            'muscles' => ['Quadriceps (droit fémoral)', 'Grand fessier', 'Gastrocnémien (chef médial)'],               'category' => 'Cardio'],
            ['name' => 'Assault bike',                         'muscles' => ['Quadriceps (droit fémoral)', 'Grand dorsal', 'Deltoïde antérieur'],                        'category' => 'Cardio'],
            ['name' => 'SkiErg',                               'muscles' => ['Grand dorsal', 'Deltoïde antérieur', 'Core (stabilisateurs)'],                             'category' => 'Cardio'],
            ['name' => 'Natation',                             'muscles' => ['Grand dorsal', 'Deltoïde antérieur', 'Pectoraux (chef sternal)'],                          'category' => 'Cardio'],
            ['name' => 'HIIT intervalle',                      'muscles' => ['Quadriceps (droit fémoral)', 'Ischio-jambiers (biceps fémoral)', 'Core (stabilisateurs)'], 'category' => 'Cardio'],
        ];

        foreach ($exercises as $exercise) {
            $muscles = $this->normalizeMuscles($exercise['muscles'] ?? []);
            Exercise::updateOrCreate(
                ['name' => $exercise['name'], 'is_global' => true],
                array_merge($exercise, [
                    'muscles' => $muscles,
                    'is_global' => true,
                    'user_id' => null,
                ])
            );
        }

        // Cleanup pass for older global rows that may still contain generic muscle names.
        Exercise::query()
            ->where('is_global', true)
            ->whereNotNull('muscles')
            ->get(['id', 'muscles'])
            ->each(function (Exercise $exercise): void {
                $current = is_array($exercise->muscles) ? $exercise->muscles : [];
                $fixed   = $this->normalizeMuscles($current);

                if ($fixed !== $current) {
                    $exercise->update(['muscles' => $fixed]);
                }
            });
    }

    private function normalizeMuscles(array $muscles): array
    {
        $normalized = [];
        $aliases    = $this->aliasLookup();
        $allowed    = $this->allowedLookup();

        foreach ($muscles as $muscle) {
            $name = trim((string) $muscle);
            if ($name === '') {
                continue;
            }

            $expanded = self::MUSCLE_ALIASES[$name]
                ?? $aliases[$this->canonicalMuscleKey($name)]
                ?? [$name];

            foreach ($expanded as $item) {
                $resolved = in_array($item, self::ALLOWED_MUSCLES, true)
                    ? $item
                    : ($allowed[$this->canonicalMuscleKey($item)] ?? null);

                if ($resolved !== null) {
                    $normalized[] = $resolved;
                }
            }
        }

        return array_values(array_unique($normalized));
    }

    private function aliasLookup(): array
    {
        static $lookup = null;
        if ($lookup !== null) {
            return $lookup;
        }

        $lookup = [];
        foreach (self::MUSCLE_ALIASES as $key => $value) {
            $lookup[$this->canonicalMuscleKey((string) $key)] = $value;
        }

        return $lookup;
    }

    private function allowedLookup(): array
    {
        static $lookup = null;
        if ($lookup !== null) {
            return $lookup;
        }

        $lookup = [];
        foreach (self::ALLOWED_MUSCLES as $muscle) {
            $lookup[$this->canonicalMuscleKey($muscle)] = $muscle;
        }

        return $lookup;
    }

    private function canonicalMuscleKey(string $value): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $base  = $ascii !== false ? $ascii : $value;
        $base  = strtolower($base);
        $base  = preg_replace('/[^a-z0-9]+/u', ' ', $base) ?? $base;

        return trim($base);
    }
}
