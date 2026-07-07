(() => {
    let tiposUsuario = [];

    function escaparHtml(valor) {
        return String(valor)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function construirFilas(usuarios) {
        if (!Array.isArray(usuarios) || usuarios.length === 0) {
            return `
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">No hay usuarios registrados.</td>
                </tr>
            `;
        }

        return usuarios.map((usuario) => `
            <tr>
                <td class="d-none">${escaparHtml(usuario.id)}</td>
                <td>${escaparHtml(usuario.nombre)}</td>
                <td>${escaparHtml(usuario.correo)}</td>
                <td>${escaparHtml(usuario.tipo_usuario_label || usuario.tipo_usuario)}</td>
                <td>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-primary btn-editar-usuario" data-id="${escaparHtml(usuario.id)}" title="Editar">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-usuario" data-id="${escaparHtml(usuario.id)}" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    async function cargarTiposUsuario() {
        const response = await fetch('usuarios/get_tipos_usuario.php', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });
        const result = await response.json();

        if (!response.ok || !result.success || !Array.isArray(result.data)) {
            throw new Error(result.message || 'No se pudieron cargar los tipos de usuario.');
        }

        tiposUsuario = result.data;
    }

    function renderizarOpcionesTipo(valorSeleccionado = '') {
        const opciones = ['<option value="">Seleccione una opcion</option>'];
        tiposUsuario.forEach((tipo) => {
            const selected = String(tipo.id) === String(valorSeleccionado) ? ' selected' : '';
            opciones.push(`<option value="${escaparHtml(tipo.id)}"${selected}>${escaparHtml(tipo.nombre)}</option>`);
        });
        return opciones.join('');
    }

    function poblarSelectsTipo(valorCrear = '', valorEditar = '') {
        const selectCrear = document.getElementById('crear-id-tipo-usuario');
        const selectEditar = document.getElementById('editar-id-tipo-usuario');

        if (selectCrear) {
            selectCrear.innerHTML = renderizarOpcionesTipo(valorCrear);
        }
        if (selectEditar) {
            selectEditar.innerHTML = renderizarOpcionesTipo(valorEditar);
        }
    }

    async function cargarUsuarios() {
        const tbody = document.getElementById('usuarios-tbody');
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Cargando usuarios...</td></tr>';

        try {
            const response = await fetch('usuarios/get_usuarios.php', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo obtener la lista de usuarios.');
            }

            tbody.innerHTML = construirFilas(result.data);
            inicializarAccionesTabla();
            if (typeof window.initListadoTabla === 'function') {
                window.initListadoTabla({
                    tbodyId: 'usuarios-tbody',
                    buscarInputId: 'usuarios-buscar',
                    ordenSelectId: 'usuarios-orden',
                    columnaNombreIndice: 1
                });
            }
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Error al cargar usuarios.</td></tr>';
        }
    }

    function inicializarFormularioCrear() {
        const form = document.getElementById('form-crear-usuario');
        const modalEl = document.getElementById('usuarioCrearModal');
        const btnGuardar = document.getElementById('btn-crear-usuario');
        if (!form || !modalEl || !btnGuardar) {
            return;
        }

        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }

            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando...';

            try {
                const response = await fetch('usuarios/guardar.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo registrar el usuario.');
                }

                modalInstance.hide();
                form.reset();
                form.classList.remove('was-validated');
                poblarSelectsTipo('', document.getElementById('editar-id-tipo-usuario')?.value || '');
                await Swal.fire({
                    icon: 'success',
                    title: 'Usuario creado',
                    text: result.message,
                    confirmButtonText: 'Aceptar'
                });
                cargarUsuarios();
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error al registrar',
                    text: error.message || 'Ocurrió un error inesperado.',
                    confirmButtonText: 'Reintentar'
                });
            } finally {
                btnGuardar.disabled = false;
                btnGuardar.textContent = 'Guardar';
            }
        });
    }

    function inicializarFormularioEditar() {
        const form = document.getElementById('form-editar-usuario');
        const modalEl = document.getElementById('usuarioEditarModal');
        const btnActualizar = document.getElementById('btn-editar-usuario');
        if (!form || !modalEl || !btnActualizar) {
            return;
        }

        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const password = document.getElementById('editar-password');
            if (password && password.value !== '' && password.value.length < 8) {
                password.setCustomValidity('invalido');
            } else if (password) {
                password.setCustomValidity('');
            }

            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }

            btnActualizar.disabled = true;
            btnActualizar.textContent = 'Actualizando...';

            try {
                const response = await fetch('usuarios/actualizar.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });

                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo actualizar el usuario.');
                }

                modalInstance.hide();
                form.reset();
                form.classList.remove('was-validated');
                await Swal.fire({
                    icon: 'success',
                    title: 'Usuario actualizado',
                    text: result.message,
                    confirmButtonText: 'Aceptar'
                });
                cargarUsuarios();
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error al actualizar',
                    text: error.message || 'Ocurrio un error inesperado.',
                    confirmButtonText: 'Reintentar'
                });
            } finally {
                btnActualizar.disabled = false;
                btnActualizar.textContent = 'Actualizar';
            }
        });
    }

    function inicializarAccionesTabla() {
        const botonesEditar = document.querySelectorAll('.btn-editar-usuario');
        const botonesEliminar = document.querySelectorAll('.btn-eliminar-usuario');
        const editarModalEl = document.getElementById('usuarioEditarModal');
        const editarModal = editarModalEl ? bootstrap.Modal.getOrCreateInstance(editarModalEl) : null;

        botonesEditar.forEach((boton) => {
            boton.addEventListener('click', async () => {
                const id = boton.getAttribute('data-id');
                if (!id || !editarModal) {
                    return;
                }

                try {
                    const response = await fetch(`usuarios/get_usuario.php?id=${encodeURIComponent(id)}`, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'No se pudo obtener el usuario.');
                    }

                    document.getElementById('editar-id').value = result.data.id;
                    document.getElementById('editar-nombre').value = result.data.nombre;
                    document.getElementById('editar-correo').value = result.data.correo;
                    document.getElementById('editar-password').value = '';
                    poblarSelectsTipo(
                        document.getElementById('crear-id-tipo-usuario')?.value || '',
                        result.data.tipo_usuario
                    );
                    editarModal.show();
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo abrir el editor',
                        text: error.message || 'Ocurrio un error inesperado.',
                        confirmButtonText: 'Aceptar'
                    });
                }
            });
        });

        botonesEliminar.forEach((boton) => {
            boton.addEventListener('click', async () => {
                const id = boton.getAttribute('data-id');
                if (!id) {
                    return;
                }

                const confirmacion = await Swal.fire({
                    icon: 'warning',
                    title: 'Eliminar usuario',
                    text: 'Esta accion no se puede deshacer. Deseas continuar?',
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#dc3545'
                });

                if (!confirmacion.isConfirmed) {
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('id', id);

                    const response = await fetch('usuarios/eliminar.php', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData,
                        credentials: 'same-origin'
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'No se pudo eliminar el usuario.');
                    }

                    await Swal.fire({
                        icon: 'success',
                        title: 'Usuario eliminado',
                        text: result.message,
                        confirmButtonText: 'Aceptar'
                    });
                    cargarUsuarios();
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al eliminar',
                        text: error.message || 'Ocurrio un error inesperado.',
                        confirmButtonText: 'Aceptar'
                    });
                }
            });
        });
    }

    function initUsuariosModule() {
        cargarTiposUsuario()
            .then(() => {
                poblarSelectsTipo('', '');
                inicializarFormularioCrear();
                inicializarFormularioEditar();
                cargarUsuarios();
            })
            .catch((error) => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error de configuracion',
                    text: error.message || 'No se pudo inicializar el modulo de usuarios.',
                    confirmButtonText: 'Aceptar'
                });
            });
    }

    async function initPerfilModule() {
        const form = document.getElementById('form-editar-perfil');
        if (!form) {
            return;
        }

        try {
            const response = await fetch(`usuarios/get_usuario.php?id=${encodeURIComponent(window.SAD_USER_ID || '')}`, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo cargar el perfil.');
            }
            document.getElementById('perfil-id').value = result.data.id;
            document.getElementById('perfil-nombre').value = result.data.nombre;
            document.getElementById('perfil-correo').value = result.data.correo;
        } catch (error) {
            await Swal.fire({ icon: 'error', title: 'Error', text: error.message, confirmButtonText: 'Aceptar' });
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const btn = document.getElementById('btn-guardar-perfil');
            btn.disabled = true;
            try {
                const response = await fetch('usuarios/actualizar.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo actualizar el perfil.');
                }
                await Swal.fire({ icon: 'success', title: 'Perfil actualizado', text: result.message, confirmButtonText: 'Aceptar' });
            } catch (error) {
                await Swal.fire({ icon: 'error', title: 'Error', text: error.message, confirmButtonText: 'Aceptar' });
            } finally {
                btn.disabled = false;
            }
        });
    }

    window.initUsuariosModule = initUsuariosModule;
    window.initPerfilModule = initPerfilModule;
})();
