<?php

declare(strict_types=1);

namespace OroMediaLab\NxCoreBundle\Tests\Validator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use OroMediaLab\NxCoreBundle\Entity\User;
use OroMediaLab\NxCoreBundle\Validator\RecordExist;
use OroMediaLab\NxCoreBundle\Validator\RecordExistValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Exception\ConstraintDefinitionException;

/** Records are never looked up by their database id from request data. */
final class RecordExistTest extends TestCase
{
    public function testRefusesTheIdProperty(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RecordExist(property: 'id', entityFqcn: User::class);
    }

    public function testRefusesAnyIdentifierField(): void
    {
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('isIdentifier')->willReturn(true);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturn($metadata);

        $this->expectException(ConstraintDefinitionException::class);

        (new RecordExistValidator($entityManager))->validate('42', new RecordExist(property: 'userKey', entityFqcn: User::class));
    }

    public function testAcceptsUuid(): void
    {
        self::assertSame('uuid', (new RecordExist(property: 'uuid', entityFqcn: User::class))->getProperty());
    }
}
