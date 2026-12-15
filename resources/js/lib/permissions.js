/**
 * Pengecekan hak akses di sisi frontend.
 *
 * Dipakai bersama store `page` dari Inertia:
 *
 *   import { page } from '@inertiajs/svelte';
 *   import { can } from '../lib/permissions.js';
 *
 *   {#if can($page, 'master-users', 'create')} ... {/if}
 *
 * Catatan: ini hanya untuk tampilan. Pengamanan sebenarnya tetap ada di
 * middleware `permission:{menu},{aksi}` pada routes/web.php.
 */

export function authUser(pageData) {
    return pageData?.props?.auth?.user ?? null;
}

export function isSuperAdmin(pageData) {
    return Boolean(authUser(pageData)?.is_super_admin);
}

export function can(pageData, menu, action = 'view') {
    const user = authUser(pageData);

    if (!user) {
        return false;
    }

    if (user.is_super_admin) {
        return true;
    }

    return Boolean(pageData?.props?.auth?.permissions?.[menu]?.[action]);
}

export function canAny(pageData, menu, actions = ['view']) {
    return actions.some((action) => can(pageData, menu, action));
}
