(() => {
    /**
     * Módulo SPA: Directorio de Clientes.
     * Lista clientes y permite alta vía modal Bootstrap + AJAX.
     */

    let clientesFormAbort = null;

    function escaparHtml(valor) {
        return String(valor)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function etiquetaTipoCliente(tipo) {
        if (tipo === 'contribuyente') {
            return 'Contribuyente';
        }
        if (tipo === 'consumidor_final') {
            return 'Consumidor final';
        }
        return tipo || '—';
    }

    function filaSinClientes() {
        return '<tr><td colspan="9" class="text-center text-muted py-3">No hay clientes registrados en este momento.</td></tr>';
    }

    function construirFilas(clientes) {
        if (!Array.isArray(clientes) || clientes.length === 0) {
            return filaSinClientes();
        }

        return clientes.map((cliente) => `
            <tr>
                <td class="d-none">${escaparHtml(cliente.id)}</td>
                <td>${escaparHtml(cliente.nombre_comercial || '—')}</td>
                <td>${escaparHtml(cliente.razon_social || '—')}</td>
                <td>${escaparHtml(cliente.dui || '—')}</td>
                <td>${escaparHtml(cliente.nit || '—')}</td>
                <td>${escaparHtml(cliente.nrc || '—')}</td>
                <td>${escaparHtml(cliente.giro || '—')}</td>
                <td>${escaparHtml(cliente.correo || '—')}</td>
                <td>${escaparHtml(etiquetaTipoCliente(cliente.tipo_cliente))}</td>
            </tr>
        `).join('');
    }

    async function cargarClientes() {
        const tbody = document.getElementById('clientes-tbody');
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Cargando clientes...</td></tr>';

        try {
            const response = await fetch('clientes/get_clientes.php', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });

            if (response.status === 500) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Error del servidor al cargar clientes.</td></tr>';
                return;
            }

            if (!response.ok) {
                tbody.innerHTML = filaSinClientes();
                return;
            }

            const result = await response.json();

            if (result?.success && Array.isArray(result.data)) {
                tbody.innerHTML = construirFilas(result.data);

                if (result.data.length > 0 && typeof window.initListadoTabla === 'function') {
                    window.initListadoTabla({
                        tbodyId: 'clientes-tbody',
                        buscarInputId: 'clientes-buscar',
                        ordenSelectId: 'clientes-orden',
                        columnaNombreIndice: 1
                    });
                }
                return;
            }

            tbody.innerHTML = filaSinClientes();
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Error de conexión al cargar clientes.</td></tr>';
        }
    }

    function initFormularioCliente() {
        const form = document.getElementById('form-crear-cliente');
        if (!form) {
            return;
        }

        if (clientesFormAbort) {
            clientesFormAbort.abort();
        }
        clientesFormAbort = new AbortController();
        const { signal } = clientesFormAbort;

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const nombreComercial = String(form.nombre_comercial?.value || '').trim();
            const razonSocial = String(form.razon_social?.value || '').trim();
            if (nombreComercial === '' && razonSocial === '') {
                if (typeof Swal !== 'undefined') {
                    await Swal.fire({
                        icon: 'warning',
                        title: 'Datos incompletos',
                        text: 'Indica al menos el nombre comercial o la razón social.',
                        confirmButtonText: 'Aceptar'
                    });
                }
                return;
            }

            form.classList.add('was-validated');
            if (!form.checkValidity()) {
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            try {
                const response = await fetch('clientes/guardar.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });

                let result = {};
                try {
                    result = await response.json();
                } catch (parseError) {
                    throw new Error('Respuesta inválida del servidor.');
                }

                if (!response.ok || !result.success) {
                    const detalle = result.debug_error || result.debug_sql || '';
                    const mensaje = result.message || 'No se pudo guardar el cliente.';
                    throw new Error(detalle ? `${mensaje}\n${detalle}` : mensaje);
                }

                form.reset();
                form.classList.remove('was-validated');

                const modalEl = document.getElementById('clienteCrearModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                }

                if (typeof Swal !== 'undefined') {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Cliente guardado',
                        text: result.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                }

                await cargarClientes();
            } catch (error) {
                const mensaje = error instanceof Error ? error.message : 'Error al guardar.';
                if (typeof Swal !== 'undefined') {
                    await Swal.fire({ icon: 'error', title: 'Error', text: mensaje, confirmButtonText: 'Aceptar' });
                } else {
                    window.alert(mensaje);
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        }, { signal });
    }

    window.initClientesModule = function initClientesModule() {
        initFormularioCliente();
        void cargarClientes();
    };
})();
