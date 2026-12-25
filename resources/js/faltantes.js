/**
 * Lo que falta por responder en un formulario de matriz, en orden de aparición:
 * los grupos de radios sin marcar y lo que lleve data-exigido vacío. El servidor
 * lo vuelve a comprobar; esto evita preguntar «¿Validar?» para rechazarlo después.
 */
export default (form) => {
    const grupos = new Set();

    return [...form.querySelectorAll('input[type=radio], [data-exigido]')].filter(campo => {
        // :disabled y no .disabled: también vale para un <fieldset> apagado.
        if (campo.matches(':disabled')) return false;

        if (campo.type === 'radio') {
            if (grupos.has(campo.name)) return false;
            grupos.add(campo.name);

            return ! form.querySelector(`input[type=radio][name="${CSS.escape(campo.name)}"]:checked`);
        }

        // Casillas: al menos una marcada.
        if (campo.matches('fieldset')) return ! campo.querySelector(':checked');

        // Lista de filas: al menos una con algo escrito.
        if (campo.matches('[data-filas]')) return ! [...campo.querySelectorAll('[data-fila]')].some(conAlgo);

        // El servidor descarta las filas enteras vacías, así que no piden nada.
        const fila = campo.closest('[data-fila]');

        return vacio(campo) && (! fila || conAlgo(fila));
    });
};

const vacio = campo => campo.value.trim() === '' && ! campo.validity.badInput;

const conAlgo = fila => [...fila.querySelectorAll('input, select, textarea')].some(campo => ! vacio(campo));
