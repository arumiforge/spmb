/** The statuses a row shows, in column order: label key (DaftarUlangData.columns), Status group, row field. */
export const AREAS: ReadonlyArray<{
    key: string;
    group: string;
    field: 'status' | 'administrationStatus' | 'interviewStatus' | 'paymentStatus' | 'equipmentStatus';
}> = [
    { key: 'status', group: 'reregistration', field: 'status' },
    { key: 'administration', group: 'administration', field: 'administrationStatus' },
    { key: 'interview', group: 'interview', field: 'interviewStatus' },
    { key: 'payment', group: 'payment', field: 'paymentStatus' },
    { key: 'equipment', group: 'equipment', field: 'equipmentStatus' },
];
