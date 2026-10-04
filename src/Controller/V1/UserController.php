<?php

namespace OroMediaLab\NxCoreBundle\Controller\V1;

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\Persistence\ManagerRegistry;
use OroMediaLab\NxCoreBundle\Utils\ApiResponse;
use OroMediaLab\NxCoreBundle\Enum\ApiResponseCode;
use OroMediaLab\NxCoreBundle\Entity\User;
use OroMediaLab\NxCoreBundle\Entity\KeyValue;
use OroMediaLab\NxCoreBundle\Entity\Role;
use OroMediaLab\NxCoreBundle\Attribute\ValidateRequest;
use OroMediaLab\NxCoreBundle\Utils\RequestParam;
use Symfony\Component\Validator\Constraints as Assert;

class UserController extends BaseController
{
    #[ValidateRequest(rules: [
        'uuid' => new Assert\Optional([new Assert\Uuid()]),
        // The user's role, by its uuid; required for a new user.
        'role_uuid' => new Assert\Optional([new Assert\Uuid()]),
        'name' => [new Assert\NotBlank(), new Assert\Length(max: 50)],
        'email_address' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 50)],
        'contact_number' => new Assert\Optional([new Assert\Length(max: 50)]),
        'password' => new Assert\Optional([new Assert\Type('string')]),
        'enabled' => new Assert\Optional(),
    ])]
    public function save(
        Request $request,
        ManagerRegistry $doctrine,
        UserPasswordHasherInterface $passwordHasher,
        EventDispatcherInterface $dispatcher
    ): ApiResponse {
        $entityManager = $doctrine->getManager();
        $postData = $request->request->all();
        $uuid = !empty($postData['uuid']) ? $postData['uuid'] : null;
        $isEdit = 'nxcore.routes.api_v1_user_update' === $request->attributes->get('_route');
        $events = array(
            'OnCreated' => false === $isEdit,
            'OnUpdated' => true === $isEdit
        );
        // A host app may forward a prepared user; never taken from request data.
        $user = $request->attributes->get('user');
        $user = $user instanceof User ? $user : null;
        if (true === $isEdit) {
            $user = !empty($uuid) ? $doctrine->getRepository(User::class)->findOneBy(['uuid' => $uuid]) : null;
            if (!$user) {
                return new ApiResponse(ApiResponseCode::NOT_FOUND);
            }
        }
        $role = null;
        if (!empty($postData['role_uuid'])) {
            $role = $doctrine->getRepository(Role::class)->findOneBy(['uuid' => $postData['role_uuid']]);
            if (!$role) {
                return new ApiResponse(ApiResponseCode::NOT_FOUND, ['message' => 'Role not found.']);
            }
        }
        if (!$user) {
            if (!$role) {
                return new ApiResponse(ApiResponseCode::VALIDATION_FAILED, [['field' => 'role_uuid', 'message' => 'This value should not be blank.']]);
            }
            $user = new User;
        }
        if ($role) {
            $user->setRole($role);
        }
        $user->setName($postData['name']);
        $user->setEmailAddress($postData['email_address']);
        $user->setUsername($postData['email_address']);
        if (isset($postData['contact_number'])) {
            $user->setContactNumber((string) $postData['contact_number']);
        }
        if (!empty($postData['password'])) {
            $user->setPassword($passwordHasher->hashPassword($user, $postData['password']));
        }
        if (array_key_exists('enabled', $postData)) {
            $user->setEnabled(filter_var($postData['enabled'], FILTER_VALIDATE_BOOLEAN));
        }
        $entityManager->persist($user);
        $entityManager->flush();
        foreach ($events as $eventName => $eventValue) {
            if (true === $eventValue) {
                $eventFCQN = '\OroMediaLab\NxCoreBundle\Event\Entity\User\\'.$eventName;
                $dispatcher->dispatch(new $eventFCQN($user), $eventFCQN::NAME);
            }
        }
        return new ApiResponse(true === $isEdit ? ApiResponseCode::RESOURCE_UPDATED : ApiResponseCode::RESOURCE_CREATED);
    }

    public function update(Request $request, ManagerRegistry $doctrine): Response
    {
        return $this->forward('nxcore.controller.v1.user_controller::save', [
            'uuid' => RequestParam::get($request, 'uuid'),
            '_route' => $request->attributes->get('_route'),
            '_route_params' => $request->attributes->get('_route_params')
        ]);
    }

    public function index(Request $request, ManagerRegistry $doctrine): ApiResponse
    {
        $entityManager = $doctrine->getManager();
        $params = $request->query->all();
        $items = $doctrine->getRepository(User::class)->fetchAll([
            'filter' => $params
        ]);
        if (!empty($params['uuid']) && empty($items)) {
            return new ApiResponse(ApiResponseCode::NOT_FOUND);
        }
        return new ApiResponse(ApiResponseCode::FETCH_SUCCESS, $items);
    }

    #[ValidateRequest(rules: ['uuid' => [new Assert\NotBlank(), new Assert\Uuid()]])]
    public function delete(Request $request, ManagerRegistry $doctrine): ApiResponse
    {
        $entityManager = $doctrine->getManager();
        $entity = $entityManager->getRepository(User::class)->findOneBy(['uuid' => RequestParam::get($request, 'uuid')]);
        if (!$entity) {
            return new ApiResponse(ApiResponseCode::NOT_FOUND);
        }
        // Delete all associated KeyValue
        $entityManager->getRepository(KeyValue::class)->deleteAllForUser($entity);
        // Delete User Entity
        $entityManager->remove($entity);
        $entityManager->flush();
        return new ApiResponse(ApiResponseCode::RESOURCE_DELETED);
    }
}
