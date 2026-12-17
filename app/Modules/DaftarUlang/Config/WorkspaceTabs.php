<?php

use Modules\DaftarUlang\Libraries\Tabs\InterviewTab;
use Modules\DaftarUlang\Libraries\Tabs\PlaceholderTab;
use Modules\DaftarUlang\Libraries\WorkspaceTab;

/**
 * Extension tabs of the re-registration workspace (D-160), see Libraries\WorkspaceTab. Owned by the coordinator.
 * Stage 16 replaces the "pembayaran" placeholder with its PaymentTab, stage 17 the "perlengkapan" one with its
 * EquipmentTab (and each adds its component to Pages/workspace/registry.tsx). Orders: 30 interview, 40 payment,
 * 50 equipment.
 *
 * @return list<WorkspaceTab>
 */
return [
    new InterviewTab(),
    new PlaceholderTab('pembayaran', 'Pembayaran', 'payment_status', 'payment', 40),
    new PlaceholderTab('perlengkapan', 'Perlengkapan', 'equipment_status', 'equipment', 50),
];
