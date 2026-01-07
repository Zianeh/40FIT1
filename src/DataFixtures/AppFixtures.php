<?php

namespace App\DataFixtures;

use App\Entity\Challenge;
use App\Entity\ChallengeCategory;
use App\Entity\Evaluation;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // =========================
        // 1) Users
        // =========================
        $user = new User();
        $user->setEmail('test@40fit.fr');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'test1234'));
        $manager->persist($user);

        // =========================
        // 2) Categories
        // =========================
        $categoriesData = [
            ['name' => 'Force',     'slug' => 'force',     'position' => 1],
            ['name' => 'Cardio',    'slug' => 'cardio',    'position' => 2],
            ['name' => 'Endurance', 'slug' => 'endurance', 'position' => 3],
            ['name' => 'Mobilité',  'slug' => 'mobilite',  'position' => 4],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $cat = new ChallengeCategory();
            $cat->setName($c['name']);
            $cat->setSlug($c['slug']);
            $cat->setPosition($c['position']);
            $manager->persist($cat);
            $categories[$c['slug']] = $cat;
        }

        // =========================
        // 3) Challenges
        // comparator: "AT_LEAST" ou "LESS_THAN"
        // unit: "repetition", "seconde", "minute", "metre", "kilometre"
        // =========================
        $challengesData = [
            [
                'category' => 'force',
                'title' => 'Réussir 30 pompes d’affilée',
                'slug' => '30-pompes',
                'description' => 'Objectif de force du haut du corps.',
                'instructions' => 'Corps gainé, descente contrôlée, extension complète.',
                'targetValue' => '30.00',
                'unit' => 'repetition',
                'comparator' => 'AT_LEAST',
            ],
            [
                'category' => 'force',
                'title' => 'Tenir 2 minutes de planche',
                'slug' => 'planche-2-min',
                'description' => 'Objectif de gainage.',
                'instructions' => 'Coudes sous les épaules, bassin neutre, respiration calme.',
                'targetValue' => '120.00',
                'unit' => 'seconde',
                'comparator' => 'AT_LEAST',
            ],
            [
                'category' => 'cardio',
                'title' => 'Courir 2 km en moins de 10 minutes',
                'slug' => '2km-10min',
                'description' => 'Objectif cardio (temps).',
                'instructions' => 'Échauffement 10 min. Mesure le temps total sur 2 km.',
                'targetValue' => '10.00',
                'unit' => 'minute',
                'comparator' => 'LESS_THAN',
            ],
            [
                'category' => 'endurance',
                'title' => 'Marcher 5 km',
                'slug' => 'marcher-5km',
                'description' => 'Objectif d’endurance douce.',
                'instructions' => 'Distance totale 5 km (montre/téléphone).',
                'targetValue' => '5.00',
                'unit' => 'kilometre',
                'comparator' => 'AT_LEAST',
            ],
            [
                'category' => 'mobilite',
                'title' => 'Squat profond (mobilité) - 60 secondes',
                'slug' => 'squat-profond-60s',
                'description' => 'Mobilité hanches/chevilles.',
                'instructions' => 'Reste en bas, talons au sol, dos droit, respiration.',
                'targetValue' => '60.00',
                'unit' => 'seconde',
                'comparator' => 'AT_LEAST',
            ],
        ];

        $challenges = [];
        foreach ($challengesData as $d) {
            $challenge = new Challenge();
            $challenge->setTitle($d['title']);
            $challenge->setSlug($d['slug']);
            $challenge->setDescription($d['description']);
            $challenge->setInstructions($d['instructions']);
            $challenge->setTargetValue($d['targetValue']); // decimal => string ok
            $challenge->setUnit($d['unit']);
            $challenge->setComparator($d['comparator']);
            $challenge->setCategory($categories[$d['category']]);
            $manager->persist($challenge);
            $challenges[] = $challenge;
        }

        // =========================
        // 4) Evaluations (progression réaliste)
        // IMPORTANT: dans ton projet, la relation s’appelle "owner" (pas "user")
        // =========================
        foreach ($challenges as $challenge) {
            // 6 évaluations sur ~30 jours
            for ($i = 0; $i < 6; $i++) {
                $evaluation = new Evaluation();
                $evaluation->setOwner($user);
                $evaluation->setChallenge($challenge);

               $date = (new \DateTime('today'))->modify('-'.(30 - $i * 5).' days');
               $evaluation->setEvaluatedAt($date);


                // Valeurs selon le type de défi
                $slug = $challenge->getSlug();

                if ($slug === '30-pompes') {
                    $val = 10 + ($i * 4) + $faker->numberBetween(0, 2); // monte vers 30
                } elseif ($slug === 'planche-2-min') {
                    $val = 40 + ($i * 12) + $faker->numberBetween(0, 5); // monte vers 120s
                } elseif ($slug === '2km-10min') {
                    // "LESS_THAN": on baisse le temps (ex: 14 -> 10)
                    $val = 14 - ($i * 0.8) - ($faker->numberBetween(0, 2) / 10);
                    if ($val < 9.5) $val = 9.5;
                } elseif ($slug === 'marcher-5km') {
                    $val = 2 + ($i * 0.7) + ($faker->numberBetween(0, 2) / 10);
                    if ($val > 5.5) $val = 5.5;
                } else { // squat profond
                    $val = 20 + ($i * 8) + $faker->numberBetween(0, 4);
                }

                $evaluation->setValue(number_format((float)$val, 2, '.', ''));
                $manager->persist($evaluation);
            }
        }

        $manager->flush();
    }
}
