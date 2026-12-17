/** One extension tab as sent by Libraries\WorkspaceTabs::forWorkspace(). */
export interface WorkspaceTabPayload<P = Record<string, unknown>> {
    key: string;
    component: string;
    label: string;
    props: P;
}

/** The registration a workspace is open for (shared by every tab). */
export interface WorkspaceRegistration {
    id: number;
    number: string;
    name: string;
    className: string;
    waveName: string;
}

/** Props every registry component receives. */
export interface WorkspaceTabProps<P = Record<string, unknown>> {
    tab: WorkspaceTabPayload<P>;
    registration: WorkspaceRegistration;
}
