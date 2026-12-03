import Swal from 'sweetalert2';
import type { SweetAlertOptions } from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

function isDarkMode(): boolean {
    return document.documentElement.classList.contains('dark');
}

function themedOptions(options: SweetAlertOptions = {}): SweetAlertOptions {
    const dark = isDarkMode();
    const { customClass, ...rest } = options;

    return {
        buttonsStyling: true,
        reverseButtons: true,
        focusCancel: true,
        background: 'var(--popover)',
        color: 'var(--popover-foreground)',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: dark ? '#404040' : '#e5e5e5',
        customClass: {
            popup: 'swal-app-popup',
            title: 'swal-app-title',
            htmlContainer: 'swal-app-html',
            confirmButton: 'swal-app-confirm',
            cancelButton: 'swal-app-cancel',
            input: 'swal-app-input',
            ...(typeof customClass === 'object' ? customClass : {}),
        },
        ...rest,
    };
}

export async function confirmAction(options: {
    title: string;
    text?: string;
    confirmText?: string;
    cancelText?: string;
    icon?: 'warning' | 'question' | 'info';
}): Promise<boolean> {
    const result = await Swal.fire(
        themedOptions({
            title: options.title,
            text: options.text,
            icon: options.icon ?? 'warning',
            showCancelButton: true,
            confirmButtonText: options.confirmText ?? 'Confirmar',
            cancelButtonText: options.cancelText ?? 'Cancelar',
        }),
    );

    return result.isConfirmed;
}

export async function confirmColumnDelete(options: {
    columnName: string;
    hasCards: boolean;
    targetColumns: Array<{ id: number; name: string }>;
    defaultTargetId: number | null;
}): Promise<{ confirmed: boolean; moveToColumnId: number | null }> {
    if (options.targetColumns.length === 0) {
        await Swal.fire(
            themedOptions({
                title: 'Não é possível excluir',
                text: 'O board precisa ter pelo menos uma coluna.',
                icon: 'info',
                confirmButtonText: 'Entendi',
            }),
        );

        return { confirmed: false, moveToColumnId: null };
    }

    if (!options.hasCards) {
        const confirmed = await confirmAction({
            title: 'Excluir coluna?',
            text: `A coluna "${options.columnName}" será excluída.`,
            confirmText: 'Excluir',
        });

        return { confirmed, moveToColumnId: null };
    }

    const inputOptions = Object.fromEntries(
        options.targetColumns.map((column) => [String(column.id), column.name]),
    );

    const result = await Swal.fire(
        themedOptions({
            title: 'Coluna não está vazia',
            html: `A coluna <strong>${escapeHtml(options.columnName)}</strong> ainda tem cards. Escolha para onde movê-los antes de excluir:`,
            icon: 'warning',
            input: 'select',
            inputOptions,
            inputValue: String(
                options.defaultTargetId ?? options.targetColumns[0]?.id,
            ),
            showCancelButton: true,
            confirmButtonText: 'Mover e excluir',
            cancelButtonText: 'Cancelar',
            inputValidator: (value) => {
                if (!value) {
                    return 'Selecione uma coluna de destino';
                }

                return null;
            },
        }),
    );

    if (!result.isConfirmed) {
        return { confirmed: false, moveToColumnId: null };
    }

    return {
        confirmed: true,
        moveToColumnId: Number(result.value),
    };
}

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}
