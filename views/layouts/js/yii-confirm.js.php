(() => {
  const overrideYiiConfirm = () => {
    if (typeof yii === 'undefined' || typeof Swal === 'undefined') {
      return;
    }

    yii.confirm = function (message, okCallback, cancelCallback) {
      const excluir = /^(excluir|apagar|confirma a exclus)/i.test(message || 'excluir');
      Swal.fire({
        title: excluir ? 'Confirmar exclusão' : 'Confirmar',
        text: message || 'Tem certeza que deseja excluir este item?',
        icon: 'warning',
        width: 500,
        showCancelButton: true,
        confirmButtonText: excluir ? 'Excluir' : 'Sim',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
      }).then((result) => (result.isConfirmed ? okCallback : cancelCallback)?.());
    };
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', overrideYiiConfirm);
  } else {
    overrideYiiConfirm();
  }
})();
