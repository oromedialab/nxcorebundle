<?php

namespace OroMediaLab\NxCoreBundle\Validator;

use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint;

/**
 * The value names an existing record, looked up by `property`.
 *
 * Request data identifies records by uuid only: `property` can never be
 * the database id (any identifier field; checked again when validating).
 */
#[\Attribute]
class RecordExist extends Constraint
{
    protected string $property;
    
    protected string $entityFqcn;

    protected string $message = 'Record does not exist';

    #[HasNamedArguments]
    public function __construct(
        string $property,
        string $entityFqcn,
        ?string $message = null,
        ?array $groups = null,
        mixed $payload = null
    ) {
        if ('id' === strtolower($property)) {
            throw new \InvalidArgumentException('RecordExist cannot look records up by their database id; use uuid.');
        }
        parent::__construct(
            options: [
                'property' => $property,
                'entityFqcn' => $entityFqcn,
                'message' => $message ?? $this->message,
            ],
            groups: $groups,
            payload: $payload
        );

        $this->property = $property;
        $this->entityFqcn = $entityFqcn;
        $this->message = $message ?? $this->message;
    }

    public function getProperty(): string
    {
        return $this->property;
    }

    public function getEntityFqcn(): string
    {
        return $this->entityFqcn;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getRequiredOptions(): array
    {
        return ['property', 'entityFqcn'];
    }
}
