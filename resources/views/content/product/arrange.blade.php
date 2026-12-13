@extends('layouts/contentNavbarLayout')
@section('title', 'Arrange products')
@section('content')
<style>
    .arrange-toolbar {
        padding-bottom: 1rem;
    }
    .arrange-list {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    .arrange-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.6rem 0.75rem;
        border: 1px solid #e4e6eb;
        border-radius: 0.5rem;
        background: #fff;
    }
    .arrange-item.sortable-ghost {
        opacity: 0.4;
    }
    .arrange-handle {
        border: 0;
        background: transparent;
        color: #8a8d93;
        cursor: grab;
        font-size: 1.4rem;
        line-height: 1;
        padding: 0.25rem;
    }
    .arrange-handle:active {
        cursor: grabbing;
    }
    .arrange-pos {
        width: 2.5rem;
        text-align: center;
        font-weight: 600;
        color: #566a7f;
    }
    .arrange-thumb {
        width: 52px;
        height: 52px;
        border-radius: 0.4rem;
        object-fit: cover;
        background: #f5f5f9;
        flex: 0 0 52px;
    }
    .arrange-thumb-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        color: #b0b4bb;
        font-size: 1.4rem;
    }
    .arrange-name {
        font-weight: 600;
        margin: 0;
    }
    .arrange-code {
        color: #8a8d93;
        margin: 0;
        font-size: 0.85rem;
    }
    .arrange-badges {
        margin-left: auto;
        display: flex;
        gap: 0.35rem;
        flex-wrap: wrap;
        justify-content: flex-end;
    }
    .arrange-item.is-dim {
        opacity: 0.35;
    }
    .arrange-item.is-match {
        border-color: #696cff;
    }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <div class="arrange-toolbar">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h3 class="mb-1">Arrange products</h3>
                            <p class="mb-0 text-muted">Drag a product by the handle. The top of this list is what customers see first on the shop. Search jumps to a product without taking the others off the list. Click Save when you are done.</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="/product" class="btn btn-outline-secondary">Back</a>
                            <button type="button" class="btn btn-primary" id="save-order" disabled>Save order</button>
                        </div>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <input type="text" id="arrange-search" class="form-control" placeholder="Search by name or code" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted" id="arrange-count"></span>
                            <span class="text-muted" id="arrange-status"></span>
                        </div>
                    </div>
                </div>

                <div id="arrange-list" class="arrange-list"></div>
                <p id="arrange-empty" class="text-muted mb-0" style="display:none;">No products match that search.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
<script>
    const arrangeProducts = @json($products);
    const byId = {};
    arrangeProducts.forEach(function (product) {
        byId[product.id] = product;
    });
    let fullOrder = arrangeProducts.map(function (product) {
        return product.id;
    });
    let dirty = false;

    const list = document.getElementById('arrange-list');
    const search = document.getElementById('arrange-search');
    const saveButton = document.getElementById('save-order');
    const countLabel = document.getElementById('arrange-count');
    const statusLabel = document.getElementById('arrange-status');
    const emptyLabel = document.getElementById('arrange-empty');

    function currentQuery() {
        return search.value.trim().toLowerCase();
    }

    function isMatch(product, query) {
        if (!query) {
            return true;
        }
        const haystack = ((product.name || '') + ' ' + (product.code || '')).toLowerCase();
        return haystack.indexOf(query) !== -1;
    }

    function render() {
        const query = currentQuery();
        list.innerHTML = '';
        const matchCount = query
            ? fullOrder.filter(function (id) { return isMatch(byId[id], query); }).length
            : fullOrder.length;
        emptyLabel.textContent = fullOrder.length === 0
            ? 'There are no products yet.'
            : 'No products match that search.';
        emptyLabel.style.display = matchCount === 0 ? '' : 'none';
        countLabel.textContent = query
            ? matchCount + (matchCount === 1 ? ' match in ' : ' matches in ') + fullOrder.length + ' products'
            : fullOrder.length + ' products';

        fullOrder.forEach(function (id, index) {
            const product = byId[id];
            const row = document.createElement('div');
            const matched = !query || isMatch(product, query);
            row.className = 'arrange-item' + (query ? (matched ? ' is-match' : ' is-dim') : '');
            row.dataset.id = String(id);

            const handle = document.createElement('button');
            handle.type = 'button';
            handle.className = 'arrange-handle';
            handle.setAttribute('aria-label', 'Drag ' + (product.name || 'product'));
            handle.innerHTML = '<i class="bx bx-menu"></i>';

            const position = document.createElement('div');
            position.className = 'arrange-pos';
            position.textContent = index + 1;

            let thumb;
            if (product.image) {
                thumb = document.createElement('img');
                thumb.className = 'arrange-thumb';
                thumb.alt = '';
                thumb.loading = 'lazy';
                thumb.src = product.image;
            } else {
                thumb = document.createElement('div');
                thumb.className = 'arrange-thumb arrange-thumb-empty';
                thumb.innerHTML = '<i class="bx bx-image"></i>';
            }

            const text = document.createElement('div');
            const name = document.createElement('p');
            name.className = 'arrange-name';
            name.textContent = product.name || 'Untitled product';
            const code = document.createElement('p');
            code.className = 'arrange-code';
            code.textContent = product.code || '';
            text.appendChild(name);
            text.appendChild(code);

            const badges = document.createElement('div');
            badges.className = 'arrange-badges';
            if (!product.active) {
                badges.appendChild(badge('Inactive', 'bg-label-secondary'));
            }
            if (!product.in_stock) {
                badges.appendChild(badge('Out of stock', 'bg-label-danger'));
            }

            row.appendChild(handle);
            row.appendChild(position);
            row.appendChild(thumb);
            row.appendChild(text);
            row.appendChild(badges);
            list.appendChild(row);
        });
    }

    function badge(label, className) {
        const el = document.createElement('span');
        el.className = 'badge ' + className;
        el.textContent = label;
        return el;
    }

    function markDirty() {
        dirty = true;
        saveButton.disabled = false;
        statusLabel.textContent = ' You have unsaved changes.';
    }

    function applySearch() {
        const query = currentQuery();
        let firstMatch = null;
        list.querySelectorAll('.arrange-item').forEach(function (row) {
            const product = byId[parseInt(row.dataset.id, 10)];
            const matched = !query || isMatch(product, query);
            row.classList.toggle('is-match', !!query && matched);
            row.classList.toggle('is-dim', !!query && !matched);
            if (matched && !firstMatch) {
                firstMatch = row;
            }
        });
        const matchCount = query
            ? fullOrder.filter(function (id) { return isMatch(byId[id], query); }).length
            : fullOrder.length;
        emptyLabel.textContent = fullOrder.length === 0
            ? 'There are no products yet.'
            : 'No products match that search.';
        emptyLabel.style.display = matchCount === 0 ? '' : 'none';
        countLabel.textContent = query
            ? matchCount + (matchCount === 1 ? ' match in ' : ' matches in ') + fullOrder.length + ' products'
            : fullOrder.length + ' products';
        if (firstMatch && query) {
            firstMatch.scrollIntoView({ block: 'center' });
        }
    }

    render();

    Sortable.create(list, {
        animation: 150,
        handle: '.arrange-handle',
        onEnd: function () {
            const next = Array.from(list.querySelectorAll('.arrange-item')).map(function (row) {
                return parseInt(row.dataset.id, 10);
            });
            if (next.join(',') === fullOrder.join(',')) {
                return;
            }
            fullOrder = next;
            list.querySelectorAll('.arrange-item').forEach(function (row, index) {
                row.querySelector('.arrange-pos').textContent = index + 1;
            });
            markDirty();
        }
    });

    search.addEventListener('input', applySearch);

    saveButton.addEventListener('click', function () {
        saveButton.disabled = true;
        statusLabel.textContent = ' Saving...';

        fetch(@json(route('product.arrange.save')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ order: fullOrder })
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            })
            .then(function (result) {
                const message = (result.data && result.data.msg) ? result.data.msg : 'Something went wrong. Try again.';
                statusLabel.textContent = ' ' + message;
                if (result.data && result.data.code === 200) {
                    dirty = false;
                    saveButton.disabled = true;
                } else {
                    saveButton.disabled = false;
                }
            })
            .catch(function () {
                statusLabel.textContent = ' Could not save. Check your connection and try again.';
                saveButton.disabled = false;
            });
    });

    window.addEventListener('beforeunload', function (event) {
        if (!dirty) {
            return;
        }
        event.preventDefault();
        event.returnValue = '';
    });
</script>
@endpush
