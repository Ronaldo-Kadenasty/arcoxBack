window.addEventListener('warning', msj => {
    console.log(msj.detail);
    Swal.fire({
        icon: 'warning',
        text: msj.detail,
        customClass: {
          container: 'position-absolute'
        },
        toast: true,
        showConfirmButton: false,
        position: 'top-center', 
        timer: 3000
    });
 
});
window.addEventListener('success', msj => {
    console.log(msj.detail);
    Swal.fire({
        icon: 'success',
        text: msj.detail,
        customClass: {
          container: 'position-absolute'
        },
        toast: true,
        showConfirmButton: false,
        position: 'top-end', 
         timer: 3000
    });
 
});
window.addEventListener('error', msj => {
    console.log(msj.detail);
    Swal.fire({
        icon: 'error',
        text: msj.detail,
        customClass: {
          container: 'position-absolute'
        },
        toast: true,
        showConfirmButton: false,
        position: 'top-center', 
         timer: 3000
    });
 
});

window.addEventListener('print-ticket', event => {
    console.log('Ticket');
    console.log(event.detail.saleId);
    let saleId = event.detail.saleId;
    window.open("print://" + saleId, '_blank');
})
