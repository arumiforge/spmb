/**
 * Browser storage key of the hidden "ready" message of the setup checklist: per signed-in account; the browser keeps
 * storage per school host, so schools never share it.
 */
export function readyDismissKey(userId: number | undefined): string {
    return `spmb:dasbor:siap:${userId ?? 0}`;
}
