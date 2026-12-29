<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Product stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <h1 class="h3 mb-4">Product stock</h1>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form id="product-form" class="row g-3" novalidate>
                <div class="col-md-5">
                    <label for="name" class="form-label">Product name</label>
                    <input type="text" class="form-control" id="name" name="name" maxlength="255" required>
                    <div class="invalid-feedback" data-error-for="name"></div>
                </div>
                <div class="col-md-3">
                    <label for="quantity" class="form-label">Quantity in stock</label>
                    <input type="number" class="form-control" id="quantity" name="quantity" min="0" step="1" required>
                    <div class="invalid-feedback" data-error-for="quantity"></div>
                </div>
                <div class="col-md-3">
                    <label for="price" class="form-label">Price per item</label>
                    <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" required>
                    <div class="invalid-feedback" data-error-for="price"></div>
                </div>
                <div class="col-md-1 d-flex align-items-start">
                    <button type="submit" class="btn btn-primary w-100" style="margin-top: 2rem">Add</button>
                </div>
            </form>
        </div>
    </div>

    <div id="alert" class="alert alert-danger d-none" role="alert"></div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-dark">
                <tr>
                    <th scope="col">Product name</th>
                    <th scope="col" class="text-end">Quantity in stock</th>
                    <th scope="col" class="text-end">Price per item</th>
                    <th scope="col">Datetime submitted</th>
                    <th scope="col" class="text-end">Total value number</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody id="product-rows"></tbody>
                <tfoot>
                <tr class="fw-bold">
                    <td colspan="4" class="text-end">Sum total</td>
                    <td class="text-end" id="grand-total"></td>
                    <td></td>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
</main>

<script>
    (() => {
        const routes = {
            store: @json(route('products.store')),
            update: @json(route('products.update', ['id' => '__ID__'])),
        };
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        const form = document.getElementById('product-form');
        const rows = document.getElementById('product-rows');
        const grandTotal = document.getElementById('grand-total');
        const alertBox = document.getElementById('alert');

        let state = @json($payload);
        let editingId = null;

        const money = (value) => Number(value).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

        const dateTime = (iso) => {
            const d = new Date(iso);
            const pad = (n) => String(n).padStart(2, '0');

            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} `
                + `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
        };

        const el = (tag, props = {}, children = []) => {
            const node = Object.assign(document.createElement(tag), props);
            children.forEach((child) => node.append(child));

            return node;
        };

        const input = (name, type, value, attrs = {}) => {
            const field = el('input', { name, type, value, className: 'form-control form-control-sm' });
            Object.entries(attrs).forEach(([key, val]) => field.setAttribute(key, val));

            return el('div', {}, [field, el('div', { className: 'invalid-feedback' })]);
        };

        const displayRow = (product) => el('tr', {}, [
            el('td', { textContent: product.name }),
            el('td', { textContent: product.quantity, className: 'text-end' }),
            el('td', { textContent: money(product.price), className: 'text-end' }),
            el('td', { textContent: dateTime(product.submitted_at) }),
            el('td', { textContent: money(product.total_value), className: 'text-end' }),
            el('td', { className: 'text-end' }, [
                el('button', {
                    type: 'button',
                    textContent: 'Edit',
                    className: 'btn btn-sm btn-outline-secondary',
                    onclick: () => { editingId = product.id; render(); },
                }),
            ]),
        ]);

        const editRow = (product) => {
            const row = el('tr', { className: 'table-warning' });
            let saving = false;
            const save = async () => {
                if (saving) return;
                saving = true;

                const data = Object.fromEntries(
                    [...row.querySelectorAll('input')].map((field) => [field.name, field.value])
                );
                const ok = await send('PUT', routes.update.replace('__ID__', encodeURIComponent(product.id)), data, row);

                saving = false;

                if (ok) {
                    editingId = null;
                    render();
                }
            };

            row.append(
                el('td', {}, [input('name', 'text', product.name, { maxlength: 255 })]),
                el('td', {}, [input('quantity', 'number', product.quantity, { min: 0, step: 1 })]),
                el('td', {}, [input('price', 'number', product.price, { min: 0, step: 0.01 })]),
                el('td', { textContent: dateTime(product.submitted_at) }),
                el('td', { textContent: money(product.total_value), className: 'text-end' }),
                el('td', { className: 'text-end text-nowrap' }, [
                    el('button', { type: 'button', textContent: 'Save', className: 'btn btn-sm btn-success me-1', onclick: save }),
                    el('button', {
                        type: 'button',
                        textContent: 'Cancel',
                        className: 'btn btn-sm btn-outline-secondary',
                        onclick: () => { editingId = null; render(); },
                    }),
                ]),
            );
            row.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') save();
            });

            return row;
        };

        const render = () => {
            rows.replaceChildren(...state.products.map(
                (product) => product.id === editingId ? editRow(product) : displayRow(product)
            ));

            if (state.products.length === 0) {
                rows.append(el('tr', {}, [
                    el('td', { colSpan: 6, className: 'text-center text-muted py-4', textContent: 'No products submitted yet.' }),
                ]));
            }

            grandTotal.textContent = money(state.grand_total);
        };

        const clearErrors = (scope) => {
            scope.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            alertBox.classList.add('d-none');
        };

        const showErrors = (scope, errors) => {
            Object.entries(errors).forEach(([name, messages]) => {
                const field = scope.querySelector(`[name="${name}"]`);

                if (field) {
                    field.classList.add('is-invalid');
                    field.parentElement.querySelector('.invalid-feedback').textContent = messages[0];
                }
            });
        };

        const send = async (method, url, data, scope) => {
            clearErrors(scope);

            try {
                const response = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(data),
                });
                const body = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    showErrors(scope, body.errors ?? {});

                    return false;
                }

                if (!response.ok) {
                    throw new Error(body.message || `Request failed (${response.status}).`);
                }

                state = body;

                return true;
            } catch (error) {
                alertBox.textContent = error.message || 'Something went wrong. Please try again.';
                alertBox.classList.remove('d-none');

                return false;
            }
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;

            const ok = await send('POST', routes.store, Object.fromEntries(new FormData(form)), form);

            button.disabled = false;

            if (ok) {
                form.reset();
                form.querySelector('#name').focus();
                render();
            }
        });

        render();
    })();
</script>
</body>
</html>
