<?php

namespace App\Services\Pms;

/**
 * Applies the events of a PMS of some types to GRMS (docs/pms-contract.md, section 5). A handler is called inside the hotel of the credential, only in
 * the mode live of its flow, and only for an event that is not a repeat and not stale.
 */
interface PmsEventHandler
{
    // the types of event it applies
    public function types(): array;

    /**
     * @param array $event the whole event (id, type, version, occurred_at, hotel, data)
     * @return array ['status' => 'accepted'|'rejected', 'reason' => string|null]; an exception means "try again later"
     */
    public function apply(array $event): array;
}
