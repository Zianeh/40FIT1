<?php

namespace App\Controller;

use App\Repository\ChallengeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/challenge', name: 'challenge_')]
final class ChallengeController extends AbstractController
{
    #[Route('/{id}', name: 'show')]
    public function show(ChallengeRepository $challengeRepository, int $id): Response
    {
        $challenge = $challengeRepository->find($id);

        if (!$challenge) {
            throw $this->createNotFoundException("Challenge #{$id} introuvable");
        }

        return $this->render('challenge/show.html.twig', [
            'challenge' => $challenge,
        ]);
    }
}
