<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use App\Service\IntervalsClient;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Activity;

#[AsCommand(
    name: 'app:import-activities',
    description: 'Importa actividades desde intervals.icu sin duplicar',
)]
class ImportActivitiesCommand{
    public function __construct(
        private IntervalsClient $client,
        private EntityManagerInterface $em,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Fecha inicial AAAA-MM-DD (por defecto hace 30 días)')] ?string $oldest = null,
        #[Argument('Fecha final AAAA-MM-DD (por defecto hoy)')] ?string $newest = null,
    ): int {
        $newest ??= (new \DateTimeImmutable())->format('Y-m-d');
        $oldest ??= (new \DateTimeImmutable('-30 days'))->format('Y-m-d');

        $activities = $this->client->fetchActivities($oldest, $newest);
        $repo = $this->em->getRepository(Activity::class);

        $created = 0;
        $updated = 0;

        foreach ($activities as $data) {
            $activity = $repo->findOneBy(['externalId' => (string) $data['id']]);

            if ($activity === null) {
                $activity = new Activity();
                $activity->setExternalId((string) $data['id']);
                $this->em->persist($activity);
                $created++;
            } else {
                $updated++;
            }

            $activity->setType($data['type']);
            $activity->setName($data['name'] ?? '');
            $activity->setStartedAt(new \DateTimeImmutable($data['start_date_local']));
            $activity->setDistanceMeters(isset($data['distance']) ? (int) round($data['distance']) : null);
            $activity->setMovingSeconds((int) ($data['moving_time'] ?? 0));
            $activity->setElevationGainMeters(isset($data['total_elevation_gain']) ? (int) round($data['total_elevation_gain']) : null);
            $activity->setAverageHeartRate(isset($data['average_heartrate']) ? (int) round($data['average_heartrate']) : null);
            $activity->setTrainingLoad(isset($data['icu_training_load']) ? (int) round($data['icu_training_load']) : null);
        }

        $this->em->flush();

        $io->success(sprintf(
            'Importadas %d actividades: %d creadas, %d actualizadas.',
            count($activities),
            $created,
            $updated,
        ));

        return Command::SUCCESS;

    }
}
