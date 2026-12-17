import Swal from 'sweetalert2';

export const BIB_SWAL_DEFAULTS = {
    padding: '2em',
    customClass: 'sweet-alerts',
};

export function bibSwal(options) {
    return Swal.fire(Swal.fire({ padding: '2em', customClass: 'sweet-alerts',  ...BIB_SWAL_DEFAULTS, ...options }));
}
