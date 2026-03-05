import Swal from 'sweetalert2';
import { router } from '@inertiajs/vue3';

export function useSwal() {
    const confirmAction = (config) => {
        Swal.fire({
            title: config.title,
            text: config.text,
            icon: config.icon || 'warning',
            showCancelButton: true,
            confirmButtonText: config.confirmButtonText || 'تأكيد',
            cancelButtonText: 'إلغاء',
            reverseButtons: true,
            customClass: {
                confirmButton: 'px-4 py-2 mx-2 rounded-lg text-white font-bold bg-indigo-600',
                cancelButton: 'px-4 py-2 mx-2 rounded-lg bg-slate-100 text-slate-600 font-bold'
            },
            buttonsStyling: false,
        }).then((result) => {
            if (result.isConfirmed) {
                router.visit(config.url, {
                    method: config.method || 'post',
                    onSuccess: () => {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'تمت العملية بنجاح',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }
                });
            }
        });
    };

    return { confirmAction };
}