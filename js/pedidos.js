(() => {
    const esAdmin = window.SAD_ROLE_ID === '2';
    const formatoMonedaSV = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
    const COSTO_POR_MINUTO_EXCEDENTE = 0.15;
    let cronometroIntervalId = null;
    let segundosAcumulados = 0;
    let ordenTiempoActivaId = 0;
    let ordenEstado = 'finalizada';
    let cobrarTiempoDiseno = true;
    let ultimoPedidoId = 0;
    let cargoTiempoPendiente = 0;
    let itemsPedido = [];
    let catalogoProductos = [];
    let monitoreoOrdenesIntervalId = null;
    let monitoreoOrdenesData = [];
    const dashboardTitle = document.title;
    const CARRITO_STORAGE_KEY = 'sad_pedidos_carrito';

    function formatCurrency(value) {
        return `$${formatoMonedaSV.format(Number(value) || 0)}`;
    }

    function escapeHtml(value) {
        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function calcularMinutosExcedidos(segundos) {
        const minutos = Math.floor(segundos / 60);
        return Math.max(minutos - 30, 0);
    }

    function actualizarDisplayCronometro() {
        const horas = String(Math.floor(segundosAcumulados / 3600)).padStart(2, '0');
        const minutos = String(Math.floor((segundosAcumulados % 3600) / 60)).padStart(2, '0');
        const segundos = String(segundosAcumulados % 60).padStart(2, '0');
        const minutosExcedidos = calcularMinutosExcedidos(segundosAcumulados);
        const monto = cobrarTiempoDiseno ? (minutosExcedidos * COSTO_POR_MINUTO_EXCEDENTE) : 0;

        const tiempo = document.getElementById('cronometro-tiempo');
        const costo = document.getElementById('cronometro-costo');
        const badgeModo = document.getElementById('badge-modo-orden');
        if (tiempo) {
            tiempo.textContent = `${horas}:${minutos}:${segundos}`;
        }
        if (costo) {
            costo.textContent = formatCurrency(monto);
        }
        if (badgeModo) {
            badgeModo.className = cobrarTiempoDiseno ? 'badge text-bg-primary' : 'badge text-bg-secondary';
            badgeModo.textContent = cobrarTiempoDiseno ? 'MODO: DISENO' : 'MODO: VENTA DIRECTA';
        }

        if (ordenTiempoActivaId > 0 && ordenEstado !== 'finalizada') {
            document.title = `[${horas}:${minutos}:${segundos}] Art Design`;
        } else {
            document.title = dashboardTitle;
        }

        let floating = document.getElementById('floating-cronometro');
        if (ordenTiempoActivaId > 0 && ordenEstado !== 'finalizada') {
            if (!floating) {
                floating = document.createElement('div');
                floating.id = 'floating-cronometro';
                floating.style.position = 'fixed';
                floating.style.top = '10px';
                floating.style.right = '12px';
                floating.style.zIndex = '1080';
                floating.style.background = '#212529';
                floating.style.color = '#fff';
                floating.style.padding = '6px 10px';
                floating.style.borderRadius = '8px';
                floating.style.fontSize = '12px';
                floating.style.boxShadow = '0 2px 8px rgba(0,0,0,0.2)';
                document.body.appendChild(floating);
            }
            floating.textContent = `${cobrarTiempoDiseno ? 'DISENO' : 'VENTA'} ${horas}:${minutos}:${segundos}`;
        } else if (floating) {
            floating.remove();
        }
    }

    function detenerCronometroInterval() {
        if (cronometroIntervalId !== null) {
            clearInterval(cronometroIntervalId);
            cronometroIntervalId = null;
        }
    }

    function cargarCarritoDesdeStorage() {
        try {
            const raw = window.localStorage.getItem(CARRITO_STORAGE_KEY);
            if (!raw) {
                return [];
            }
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) {
                return [];
            }
            return parsed.filter((item) =>
                item && Number.isFinite(Number(item.id_producto)) && Number.isFinite(Number(item.precio)) && Number.isFinite(Number(item.cantidad))
            );
        } catch (error) {
            return [];
        }
    }

    function guardarCarritoEnStorage() {
        try {
            window.localStorage.setItem(CARRITO_STORAGE_KEY, JSON.stringify(itemsPedido));
        } catch (error) {
            // Ignorado: almacenamiento no disponible.
        }
    }

    function limpiarCarritoStorage() {
        try {
            window.localStorage.removeItem(CARRITO_STORAGE_KEY);
        } catch (error) {
            // Ignorado: almacenamiento no disponible.
        }
    }

    function iniciarCronometro() {
        detenerCronometroInterval();
        cronometroIntervalId = setInterval(() => {
            segundosAcumulados += 1;
            actualizarDisplayCronometro();
        }, 1000);
    }

    async function syncCronometro(url) {
        const minutosExcedidos = calcularMinutosExcedidos(segundosAcumulados);
        const montoCobrado = cobrarTiempoDiseno ? (minutosExcedidos * COSTO_POR_MINUTO_EXCEDENTE) : 0;
        const formData = new FormData();
        formData.append('id', String(ordenTiempoActivaId));
        formData.append('segundos_acumulados', String(segundosAcumulados));
        formData.append('minutos_excedidos', String(minutosExcedidos));
        formData.append('monto_cobrado', montoCobrado.toFixed(2));
        if (ultimoPedidoId > 0) {
            formData.append('id_pedido', String(ultimoPedidoId));
        }

        const response = await fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData,
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'No se pudo sincronizar cronometro.');
        }
    }

    async function cargarCatalogoProductos() {
        const response = await fetch('productos/get_productos.php', {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok || !result.success || !Array.isArray(result.data)) {
            throw new Error(result.message || 'No se pudo cargar el catalogo de productos.');
        }
        catalogoProductos = result.data;
    }

    function renderCatalogoSelect() {
        const select = document.getElementById('producto-selector');
        if (!select) {
            return;
        }
        const options = ['<option value="">Seleccione producto</option>'];
        catalogoProductos.forEach((p) => {
            options.push(`<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)} (${formatCurrency(p.precio)})</option>`);
        });
        select.innerHTML = options.join('');
    }

    function renderItemsPedido() {
        const tbody = document.getElementById('items-pedido-tbody');
        const totalEl = document.getElementById('total-pedido');
        if (!tbody || !totalEl) {
            return;
        }

        if (itemsPedido.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Sin productos agregados.</td></tr>';
            totalEl.textContent = formatCurrency(0);
            return;
        }

        const rows = [];
        let total = 0;
        itemsPedido.forEach((item, idx) => {
            const subtotal = item.precio * item.cantidad;
            total += subtotal;
            rows.push(`
                <tr>
                    <td>${escapeHtml(item.nombre)}</td>
                    <td>${formatCurrency(item.precio)}</td>
                    <td>${escapeHtml(item.cantidad)}</td>
                    <td>${formatCurrency(subtotal)}</td>
                    <td>${item.bloqueado ? '<span class="badge text-bg-secondary">Fijo</span>' : `<button type="button" class="btn btn-sm btn-outline-danger" data-remove-index="${idx}"><i class="bi bi-trash"></i></button>`}</td>
                </tr>
            `);
        });
        tbody.innerHTML = rows.join('');
        totalEl.textContent = formatCurrency(total);
        guardarCarritoEnStorage();

        tbody.querySelectorAll('[data-remove-index]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const idx = Number.parseInt(btn.getAttribute('data-remove-index') || '-1', 10);
                if (!Number.isInteger(idx) || idx < 0) {
                    return;
                }
                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Quitar producto',
                    text: 'Deseas quitar este producto del pedido?',
                    showCancelButton: true,
                    confirmButtonText: 'Si, quitar',
                    cancelButtonText: 'Cancelar'
                });
                if (result.isConfirmed) {
                    if (itemsPedido[idx] && itemsPedido[idx].bloqueado) {
                        await Swal.fire({ icon: 'info', title: 'Elemento fijo', text: 'El cargo extra por tiempo no se puede eliminar.', confirmButtonText: 'Aceptar' });
                        return;
                    }
                    itemsPedido.splice(idx, 1);
                    renderItemsPedido();
                }
            });
        });
    }

    async function initOrdenesModule() {
        detenerCronometroInterval();
        if (monitoreoOrdenesIntervalId !== null) {
            clearInterval(monitoreoOrdenesIntervalId);
            monitoreoOrdenesIntervalId = null;
        }
        itemsPedido = [];
        ordenTiempoActivaId = 0;
        segundosAcumulados = 0;
        ordenEstado = 'finalizada';
        cobrarTiempoDiseno = true;
        ultimoPedidoId = 0;
        cargoTiempoPendiente = 0;
        actualizarDisplayCronometro();

        try {
            await cargarCatalogoProductos();
            renderCatalogoSelect();
            const estadoResponse = await fetch('pedidos/get_orden_tiempo_activa.php', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const estadoResult = await estadoResponse.json();
            if (estadoResponse.ok && estadoResult.success && estadoResult.data) {
                ordenTiempoActivaId = Number(estadoResult.data.id) || 0;
                segundosAcumulados = Number(estadoResult.data.segundos_reales ?? estadoResult.data.segundos_acumulados) || 0;
                ordenEstado = String(estadoResult.data.estado || 'pausada');
                cobrarTiempoDiseno = Number(estadoResult.data.cobrar_tiempo ?? 1) === 1;
                actualizarDisplayCronometro();
                if (ordenEstado === 'activa') {
                    iniciarCronometro();
                }
            }
        } catch (error) {
            await Swal.fire({ icon: 'error', title: 'Catalogo no disponible', text: error.message, confirmButtonText: 'Aceptar' });
        }

        const addBtn = document.getElementById('btn-agregar-item');
        const selector = document.getElementById('producto-selector');
        const cantidadInput = document.getElementById('cantidad-selector');
        const formPedido = document.getElementById('form-guardar-pedido');
        const btnVaciarFormulario = document.getElementById('btn-vaciar-formulario');
        const btnIniciar = document.getElementById('btn-iniciar-cronometro');
        const btnPausar = document.getElementById('btn-pausar-cronometro');
        const btnFinalizar = document.getElementById('btn-finalizar-cronometro');
        const cargoTiempoEl = document.getElementById('cargo-tiempo-pendiente');
        const switchCobrarTiempo = document.getElementById('switch-cobrar-tiempo');
        const notaVentaDirecta = document.getElementById('nota-venta-directa');

        if (cargoTiempoEl) {
            cargoTiempoPendiente = Number(cargoTiempoEl.getAttribute('data-monto') || 0);
            if (cargoTiempoPendiente > 0) {
                itemsPedido.push({
                    id_producto: -1,
                    nombre: 'Cargo Extra por Tiempo',
                    precio: cargoTiempoPendiente,
                    cantidad: 1,
                    bloqueado: true
                });
            }
        }
        if (switchCobrarTiempo) {
            switchCobrarTiempo.checked = cobrarTiempoDiseno;
            switchCobrarTiempo.addEventListener('change', () => {
                cobrarTiempoDiseno = switchCobrarTiempo.checked;
                if (notaVentaDirecta) {
                    notaVentaDirecta.classList.toggle('d-none', cobrarTiempoDiseno);
                }
                actualizarDisplayCronometro();
            });
        }
        if (notaVentaDirecta) {
            notaVentaDirecta.classList.toggle('d-none', cobrarTiempoDiseno);
        }

        function actualizarEstadoBotonesCronometro() {
            if (!btnIniciar || !btnPausar || !btnFinalizar) {
                return;
            }
            const hayOrdenActiva = ordenTiempoActivaId > 0;
            btnIniciar.disabled = hayOrdenActiva && ordenEstado === 'activa';
            btnPausar.disabled = !hayOrdenActiva || ordenEstado !== 'activa';
            btnFinalizar.disabled = !hayOrdenActiva || ordenEstado === 'finalizada';
            if (switchCobrarTiempo) {
                switchCobrarTiempo.disabled = hayOrdenActiva;
            }
        }

        actualizarEstadoBotonesCronometro();
        actualizarDisplayCronometro();

        if (addBtn && selector && cantidadInput) {
            addBtn.addEventListener('click', async () => {
                const idProducto = Number.parseInt(selector.value, 10);
                const cantidad = Number.parseInt(cantidadInput.value, 10);
                if (!Number.isInteger(idProducto) || idProducto <= 0 || !Number.isInteger(cantidad) || cantidad <= 0) {
                    await Swal.fire({ icon: 'warning', title: 'Dato invalido', text: 'Selecciona producto y cantidad valida.', confirmButtonText: 'Aceptar' });
                    return;
                }
                const producto = catalogoProductos.find((p) => Number(p.id) === idProducto);
                if (!producto) {
                    return;
                }
                if (Number(producto.stock) < cantidad) {
                    await Swal.fire({ icon: 'warning', title: 'Stock insuficiente', text: 'No hay stock suficiente para ese producto.', confirmButtonText: 'Aceptar' });
                    return;
                }
                itemsPedido.push({
                    id_producto: idProducto,
                    nombre: producto.nombre,
                    precio: Number(producto.precio),
                    cantidad
                });
                renderItemsPedido();
            });
        }

        if (btnVaciarFormulario) {
            btnVaciarFormulario.addEventListener('click', async () => {
                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Vaciar formulario',
                    text: 'Se eliminaran todos los productos del pedido actual.',
                    showCancelButton: true,
                    confirmButtonText: 'Si, vaciar',
                    cancelButtonText: 'Cancelar'
                });
                if (!result.isConfirmed) {
                    return;
                }
                itemsPedido = itemsPedido.filter((item) => item.bloqueado);
                renderItemsPedido();
            });
        }

        if (formPedido) {
            formPedido.addEventListener('submit', async (event) => {
                event.preventDefault();
                const itemsEnviables = itemsPedido.filter((item) => !item.bloqueado);
                if (itemsEnviables.length === 0) {
                    await Swal.fire({ icon: 'warning', title: 'Pedido vacio', text: 'Agrega al menos un producto.', confirmButtonText: 'Aceptar' });
                    return;
                }
                const canal = (document.getElementById('canal-orden-tiempo')?.value || 'presencial');
                const formData = new FormData();
                formData.append('canal', canal);
                formData.append('items', JSON.stringify(itemsEnviables.map((item) => ({ id_producto: item.id_producto, cantidad: item.cantidad }))));

                try {
                    const response = await fetch('pedidos/agregar.php', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                        credentials: 'same-origin'
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'No se pudo guardar el pedido.');
                    }
                    itemsPedido = [];
                    cargoTiempoPendiente = 0;
                    ultimoPedidoId = Number(result.id_pedido) || 0;
                    limpiarCarritoStorage();
                    renderItemsPedido();
                    await Swal.fire({
                        icon: 'success',
                        title: 'Pedido guardado',
                        text: result.message,
                        confirmButtonText: 'Ver ticket'
                    });
                    window.open(`pedidos/detalle.php?id=${encodeURIComponent(result.id_pedido)}`, '_blank');
                } catch (error) {
                    await Swal.fire({ icon: 'error', title: 'Error al guardar', text: error.message, confirmButtonText: 'Aceptar' });
                }
            });
        }

        if (btnIniciar) {
            btnIniciar.addEventListener('click', async () => {
                const canal = String(document.getElementById('canal-orden-tiempo')?.value || 'presencial');
                const tipoImpresion = String(document.getElementById('tipo-impresion-tiempo')?.value || '').trim();
                if (tipoImpresion === '') {
                    await Swal.fire({ icon: 'warning', title: 'Dato requerido', text: 'Ingresa el tipo de impresion.', confirmButtonText: 'Aceptar' });
                    return;
                }
                try {
                    const formData = new FormData();
                    formData.append('canal', canal);
                    formData.append('tipo_impresion', tipoImpresion);
                    formData.append('cobrar_tiempo', cobrarTiempoDiseno ? '1' : '0');
                    const response = await fetch('pedidos/iniciar_tiempo.php', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                        credentials: 'same-origin'
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'No se pudo iniciar el cronometro.');
                    }
                    ordenTiempoActivaId = Number(result.data.id) || 0;
                    segundosAcumulados = Number(result.data.segundos_acumulados) || 0;
                    ordenEstado = 'activa';
                    cobrarTiempoDiseno = Number(result.data.cobrar_tiempo ?? (cobrarTiempoDiseno ? 1 : 0)) === 1;
                    actualizarDisplayCronometro();
                    iniciarCronometro();
                    actualizarEstadoBotonesCronometro();
                    await Swal.fire({ icon: 'success', title: 'Cronometro iniciado', text: result.message, timer: 1200, showConfirmButton: false });
                } catch (error) {
                    await Swal.fire({ icon: 'error', title: 'Error', text: error.message, confirmButtonText: 'Aceptar' });
                }
            });
        }

        if (btnPausar) {
            btnPausar.addEventListener('click', async () => {
                if (ordenTiempoActivaId <= 0 || ordenEstado !== 'activa') {
                    return;
                }
                detenerCronometroInterval();
                try {
                    await syncCronometro('pedidos/pausar_tiempo.php');
                    ordenEstado = 'pausada';
                    actualizarEstadoBotonesCronometro();
                    await Swal.fire({ icon: 'success', title: 'Cronometro pausado', timer: 1000, showConfirmButton: false });
                } catch (error) {
                    actualizarEstadoBotonesCronometro();
                    await Swal.fire({ icon: 'error', title: 'Error', text: error.message, confirmButtonText: 'Aceptar' });
                }
            });
        }

        if (btnFinalizar) {
            btnFinalizar.addEventListener('click', async () => {
                if (ordenTiempoActivaId <= 0) {
                    return;
                }
                detenerCronometroInterval();
                try {
                    await syncCronometro('ordenes/finalizar.php');
                    ordenEstado = 'finalizada';
                    ordenTiempoActivaId = 0;
                    actualizarEstadoBotonesCronometro();
                    await Swal.fire({ icon: 'success', title: 'Cronometro finalizado', timer: 1200, showConfirmButton: false });
                } catch (error) {
                    actualizarEstadoBotonesCronometro();
                    await Swal.fire({ icon: 'error', title: 'Error', text: error.message, confirmButtonText: 'Aceptar' });
                }
            });
        }

        const carritoPersistido = cargarCarritoDesdeStorage();
        if (carritoPersistido.length > 0) {
            itemsPedido = [...itemsPedido, ...carritoPersistido.filter((item) => !item.bloqueado)];
        }
        renderItemsPedido();
    }

    function renderPedidosRows(pedidos) {
        const colspan = esAdmin ? 8 : 7;
        if (!Array.isArray(pedidos) || pedidos.length === 0) {
            return `<tr><td colspan="${colspan}" class="text-center text-muted py-4">No se encontraron pedidos.</td></tr>`;
        }
        const badgePago = (estadoPago) => {
            if (estadoPago === 'cobrado') {
                return '<span class="badge text-bg-success">cobrado</span>';
            }
            return '<span class="badge text-bg-danger">pendiente</span>';
        };
        const badgeEntrega = (estadoEntrega) => {
            if (estadoEntrega === 'entregado') {
                return '<span class="badge text-bg-primary">entregado</span>';
            }
            return '<span class="badge text-bg-warning">no_entregado</span>';
        };
        const accionesEstado = (pedido) => {
            const botones = [];
            if (pedido.estado_pago === 'pendiente') {
                botones.push(`<button type="button" class="btn btn-sm btn-success" onclick="cambiarEstadoPedido(${Number(pedido.id)}, 'cobrar')">💰 Cobrar</button>`);
            }
            if (pedido.estado_entrega === 'no_entregado' && pedido.estado_pago === 'cobrado') {
                botones.push(`<button type="button" class="btn btn-sm btn-primary" onclick="cambiarEstadoPedido(${Number(pedido.id)}, 'entregar')">📦 Entregar</button>`);
            }
            if (pedido.estado_entrega === 'entregado') {
                botones.push('<span class="text-success fw-semibold">✅ Completado</span>');
            }
            botones.push(`<button type="button" class="btn btn-sm btn-outline-primary" data-ticket-id="${escapeHtml(pedido.id)}">Ticket</button>`);
            return botones.join(' ');
        };
        return pedidos.map((pedido) => `
            <tr>
                <td>${escapeHtml(pedido.id)}</td>
                <td>${escapeHtml(pedido.fecha)}</td>
                ${esAdmin ? `<td>${escapeHtml(pedido.vendedor)}</td>` : ''}
                <td>${escapeHtml(pedido.canal)}</td>
                <td>${badgePago(pedido.estado_pago)}</td>
                <td>${badgeEntrega(pedido.estado_entrega)}</td>
                <td>${formatCurrency(pedido.total)}</td>
                <td class="d-flex flex-wrap gap-2">${accionesEstado(pedido)}</td>
            </tr>
        `).join('');
    }

    function renderPaginacionPedidos(pagination) {
        const nav = document.getElementById('pedidos-paginacion');
        if (!nav || !pagination) {
            return;
        }
        const { page, total_pages, has_prev, has_next, total } = pagination;
        nav.innerHTML = `
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-muted">Total: ${total} pedido(s)</span>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item ${has_prev ? '' : 'disabled'}">
                        <button type="button" class="page-link" data-page="${page - 1}" ${has_prev ? '' : 'disabled'}>Anterior</button>
                    </li>
                    <li class="page-item disabled"><span class="page-link">Pagina ${page} de ${total_pages}</span></li>
                    <li class="page-item ${has_next ? '' : 'disabled'}">
                        <button type="button" class="page-link" data-page="${page + 1}" ${has_next ? '' : 'disabled'}>Siguiente</button>
                    </li>
                </ul>
            </div>
        `;
        nav.querySelectorAll('[data-page]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const pageInput = document.getElementById('filtro-page');
                if (pageInput) {
                    pageInput.value = btn.getAttribute('data-page');
                    cargarPedidosConFiltros();
                }
            });
        });
    }

    async function cargarPedidosConFiltros() {
        const tbody = document.getElementById('pedidos-tbody');
        const filtrosForm = document.getElementById('filtros-pedidos');
        if (!tbody || !filtrosForm) {
            return;
        }
        const colspan = esAdmin ? 8 : 7;
        const params = new URLSearchParams(new FormData(filtrosForm));
        tbody.innerHTML = `<tr><td colspan="${colspan}" class="text-center text-muted py-4">Cargando pedidos...</td></tr>`;
        try {
            const response = await fetch(`pedidos/get_pedidos.php?${params.toString()}`, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo cargar el listado de pedidos.');
            }
            tbody.innerHTML = renderPedidosRows(result.data);
            renderPaginacionPedidos(result.pagination);
            tbody.querySelectorAll('[data-ticket-id]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = btn.getAttribute('data-ticket-id');
                    if (id) {
                        window.open(`pedidos/detalle.php?id=${encodeURIComponent(id)}`, '_blank');
                    }
                });
            });
        } catch (error) {
            tbody.innerHTML = `<tr><td colspan="${colspan}" class="text-center text-danger py-4">Error al cargar pedidos.</td></tr>`;
        }
    }

    function formatClock(segundosTotales) {
        const horas = String(Math.floor(segundosTotales / 3600)).padStart(2, '0');
        const minutos = String(Math.floor((segundosTotales % 3600) / 60)).padStart(2, '0');
        const segundos = String(segundosTotales % 60).padStart(2, '0');
        return `${horas}:${minutos}:${segundos}`;
    }

    function renderMonitoreoOrdenes() {
        const tbody = document.getElementById('monitoreo-ordenes-tbody');
        if (!tbody) {
            return;
        }
        if (!Array.isArray(monitoreoOrdenesData) || monitoreoOrdenesData.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Sin ordenes activas.</td></tr>';
            return;
        }
        tbody.innerHTML = monitoreoOrdenesData.map((orden) => {
            const modoDiseno = Number(orden.cobrar_tiempo) === 1;
            const colorTiempo = modoDiseno ? '#0d6efd' : '#6c757d';
            return `
                <tr>
                    <td>${escapeHtml(orden.vendedor)}</td>
                    <td>${escapeHtml(orden.estado)}</td>
                    <td><span class="badge ${modoDiseno ? 'text-bg-primary' : 'text-bg-secondary'}">${modoDiseno ? 'DISENO' : 'VENTA DIRECTA'}</span></td>
                    <td><strong style="color:${colorTiempo};" data-monitoreo-segundos="${Number(orden.segundos_reales) || 0}">${formatClock(Number(orden.segundos_reales) || 0)}</strong></td>
                </tr>
            `;
        }).join('');
    }

    async function cargarMonitoreoOrdenes() {
        const tbody = document.getElementById('monitoreo-ordenes-tbody');
        if (!tbody) {
            return;
        }
        try {
            const response = await fetch('ordenes/monitoreo_datos.php', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.data)) {
                throw new Error(result.message || 'No se pudo cargar monitoreo.');
            }
            monitoreoOrdenesData = result.data.map((item) => ({
                ...item,
                segundos_reales: Number(item.segundos_reales) || 0
            }));
            renderMonitoreoOrdenes();
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger py-3">Error al cargar monitoreo.</td></tr>';
        }
    }

    function iniciarTickMonitoreo() {
        if (monitoreoOrdenesIntervalId !== null) {
            clearInterval(monitoreoOrdenesIntervalId);
        }
        monitoreoOrdenesIntervalId = setInterval(() => {
            const banner = document.getElementById('banner-orden-proceso');
            const bannerCronometro = document.getElementById('banner-orden-cronometro');
            if (banner && bannerCronometro) {
                const current = Number.parseInt(banner.getAttribute('data-segundos') || '0', 10);
                const safe = Number.isFinite(current) ? current + 1 : 1;
                banner.setAttribute('data-segundos', String(safe));
                bannerCronometro.textContent = formatClock(safe);
            }

            monitoreoOrdenesData = monitoreoOrdenesData.map((orden) => {
                if (String(orden.estado) === 'activa') {
                    return { ...orden, segundos_reales: Number(orden.segundos_reales) + 1 };
                }
                return orden;
            });
            renderMonitoreoOrdenes();
        }, 1000);
    }

    function initPedidosModule() {
        detenerCronometroInterval();
        document.title = dashboardTitle;
        const floating = document.getElementById('floating-cronometro');
        if (floating) {
            floating.remove();
        }
        const filtrosForm = document.getElementById('filtros-pedidos');
        if (!filtrosForm) {
            return;
        }
        const banner = document.getElementById('banner-orden-proceso');
        const bannerCronometro = document.getElementById('banner-orden-cronometro');
        if (banner && bannerCronometro) {
            const segundos = Number.parseInt(banner.getAttribute('data-segundos') || '0', 10);
            bannerCronometro.textContent = formatClock(Number.isFinite(segundos) ? segundos : 0);
        }
        filtrosForm.addEventListener('input', () => {
            const pageInput = document.getElementById('filtro-page');
            if (pageInput) {
                pageInput.value = '1';
            }
            cargarPedidosConFiltros();
        });
        cargarPedidosConFiltros();
        if (document.getElementById('monitoreo-ordenes-tbody') && esAdmin) {
            cargarMonitoreoOrdenes();
            iniciarTickMonitoreo();
        }
    }

    window.initOrdenesModule = initOrdenesModule;
    window.initPedidosModule = initPedidosModule;
})();
