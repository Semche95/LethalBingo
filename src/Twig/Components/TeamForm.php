<?php

namespace App\Twig\Components;

use App\Entity\Team;
use App\Form\TeamFormType;
use App\Repository\TeamMemberRepository;
use App\Service\RefreshEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\LiveComponent\LiveCollectionTrait;
use Symfony\UX\LiveComponent\LiveResponder;

#[AsLiveComponent]
final class TeamForm extends AbstractController
{
    use DefaultActionTrait;
    use LiveCollectionTrait;

    #[LiveProp(fieldName: 'formData')]
    public ?Team $team = null;

    #[LiveProp]
    public string $mode;

    public function __construct(
        private readonly LiveResponder $liveResponder,
        private readonly TeamMemberRepository $teamMemberRepository,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * @return FormInterface<Team|null>
     */
    protected function instantiateForm(): FormInterface
    {
        return $this->createForm(
            TeamFormType::class,
            $this->team,
            ['disabled' => $this->isLocked()],
        );
    }

    // A team with a started game can no longer be changed.
    public function isLocked(): bool
    {
        return $this->team?->hasStartedGame() ?? false;
    }

    #[LiveAction]
    #[IsGranted('ROLE_REFEREE')]
    public function save(EntityManagerInterface $em): void
    {
        $this->assertNotLocked();
        $this->submitForm();

        /** @var Team $team */
        $team = $this->getForm()->getData();
        $em->persist($team);
        $em->flush();

        $this->liveResponder->emit(RefreshEvent::TeamList->value);
        $this->liveResponder->dispatchBrowserEvent(
            $this->mode === 'edit' ? 'team:updated' : 'team:added',
            [
                'id' => $team->getId(),
                'name' => $team->getName(),
                'members' => $this->teamMemberRepository->findNamesByTeamOrdered($team->getId()),
                'flash' => ['type' => 'success', 'message' => $this->translator->trans('team.saved')],
            ],
        );
    }

    #[LiveAction]
    #[IsGranted('ROLE_REFEREE')]
    public function addCollectionItem(PropertyAccessorInterface $propertyAccessor, #[LiveArg] string $name): void
    {
        $this->assertNotLocked();
        $propertyPath = $this->fieldNameToPropertyPath($name, $this->formName);
        $data = $propertyAccessor->getValue($this->formValues, $propertyPath);

        if (!\is_array($data)) {
            $propertyAccessor->setValue($this->formValues, $propertyPath, []);
            $data = [];
        }

        $index = $data !== [] ? max(array_keys($data)) + 1 : 0;
        $propertyAccessor->setValue($this->formValues, $propertyPath . '[' . $index . ']', ['name' => '', 'captain' => false]);

        $this->ensureCaptainSelected();
    }

    #[LiveAction]
    #[IsGranted('ROLE_REFEREE')]
    public function removeCollectionItem(
        PropertyAccessorInterface $propertyAccessor,
        #[LiveArg] string $name,
        #[LiveArg] int $index,
    ): void {
        $this->assertNotLocked();
        $propertyPath = $this->fieldNameToPropertyPath($name, $this->formName);
        $data = $propertyAccessor->getValue($this->formValues, $propertyPath);
        unset($data[$index]);
        $propertyAccessor->setValue($this->formValues, $propertyPath, $data);

        $this->ensureCaptainSelected();
    }

    private function assertNotLocked(): void
    {
        if ($this->isLocked()) {
            throw new BadRequestHttpException();
        }
    }

    private function ensureCaptainSelected(): void
    {
        $members = $this->formValues['members'] ?? [];

        if (empty($members)) {
            return;
        }

        foreach ($members as $member) {
            if (!empty($member['captain'])) {
                return;
            }
        }

        $firstKey = array_key_first($members);
        $this->formValues['members'][$firstKey]['name'] ??= '';
        $this->formValues['members'][$firstKey]['captain'] = '1';
    }
}
