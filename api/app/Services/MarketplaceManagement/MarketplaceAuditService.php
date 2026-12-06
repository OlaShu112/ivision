<?php

namespace App\Services\MarketplaceManagement;

use App\Services\AuditService;
use InvalidArgumentException;

class MarketplaceAuditService
{
    public function __construct(
        private readonly AuditService $audit
    ) {
    }

    public function record(
        string $action,
        ?int $storeId = null,
        ?int $userId = null,
        ?string $entityType = null,
        ?int $entityId = null,
        array $metadata = []
    ): void {
        if (
            ! preg_match(
                '/^marketplace\.[a-z0-9_]+(?:\.[a-z0-9_]+)+$/',
                $action
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid marketplace audit action.'
            );
        }

        $allowedMetadata = [
            'previous_status',
            'new_status',
            'status_version',
            'changed_fields',
            'business_category_id',
            'outcome',
            'source',
        ];

        $safeMetadata = array_intersect_key(
            $metadata,
            array_flip($allowedMetadata)
        );

        $safeMetadata['module'] = 'marketplace';

        $this->audit->record(
            action: $action,
            storeId: $storeId,
            userId: $userId,
            entityType: $entityType,
            entityId: $entityId,
            metadata: $safeMetadata
        );
    }
}
