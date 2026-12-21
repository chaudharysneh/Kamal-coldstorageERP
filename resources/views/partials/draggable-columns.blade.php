<style>
    table.dc-resizable-table {
        table-layout: fixed;
    }
    table.dc-resizable-table tbody > tr > td.dc-wrap-cell,
    table.dc-resizable-table tbody > tr > td.dc-wrap-cell * {
        white-space: normal !important;
        overflow-wrap: anywhere;
    }
    table.dc-resizable-table thead > tr > th {
        position: relative;
        overflow: visible;
    }
    .pl-col-resizer {
        position: absolute;
        top: 0;
        right: -6px;
        width: 12px;
        height: 100%;
        cursor: col-resize;
        z-index: 6;
        touch-action: none;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s ease;
    }
    table.dc-resizable-table thead th:last-child .pl-col-resizer {
        right: 2px;
    }
    .pl-col-resizer::before {
        content: "";
        position: absolute;
        top: 14%;
        bottom: 14%;
        left: 50%;
        width: 1px;
        transform: translateX(-50%);
        background: rgba(100, 116, 139, 0.35);
        transition: background 0.15s ease, top 0.15s ease, bottom 0.15s ease, width 0.15s ease;
    }
    .pl-col-resizer::after {
        content: "";
        position: relative;
        z-index: 1;
        display: block;
        width: 4px;
        height: 18px;
        border-radius: 999px;
        background: #ff9f43;
        opacity: 0.78;
        box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.9);
        transition: all 0.15s ease;
    }
    .pl-col-resizer:hover,
    .pl-col-resizer.is-resizing {
        background: rgba(255, 159, 67, 0.15);
        border-radius: 4px;
    }
    table.dc-resizable-table thead th:hover .pl-col-resizer::before,
    .pl-col-resizer:hover::before,
    .pl-col-resizer.is-resizing::before {
        top: 0;
        bottom: 0;
        width: 2px;
        background: #ff9f43;
    }
    table.dc-resizable-table thead th:hover .pl-col-resizer::after,
    .pl-col-resizer:hover::after,
    .pl-col-resizer.is-resizing::after {
        width: 5px;
        height: 24px;
        opacity: 1;
        background: #f97316;
        box-shadow: 0 0 0 3px rgba(255, 159, 67, 0.25);
    }
    @media (max-width: 1024.98px) {
        .pl-col-resizer {
            display: none !important;
        }
    }
</style>

<script>
(function () {
    if (window.__dcDraggableColsLoaded) return;
    window.__dcDraggableColsLoaded = true;

    window.initDraggableColumns = function (selector, storageKey, options) {
        options = options || {};
        const enableResize = options.resize !== false;
        const tables = document.querySelectorAll(selector || 'table.datanew:not([data-manual-draggable-columns]), table.table:not([data-manual-draggable-columns])');
        tables.forEach(function (table, idx) {
            if (!table || table.dataset.dcInitialized === '1') return;
            const thead = table.querySelector('thead');
            if (!thead) return;

            table.dataset.dcInitialized = '1';
            if (enableResize) {
                table.classList.add('dc-resizable-table');
            }

            const key = (storageKey || ('dc_col_widths_' + window.location.pathname)) + '_' + idx;
            const orderKey = 'dc_col_order_' + window.location.pathname + '_' + idx;
            let savedWidths = {};
            try {
                savedWidths = JSON.parse(localStorage.getItem(key) || '{}') || {};
            } catch (_) {
                savedWidths = {};
            }
            const autoWidths = {};

            function applySavedOrder() {
                let order = null;
                try {
                    order = JSON.parse(localStorage.getItem(orderKey) || 'null');
                } catch (_) {
                    order = null;
                }
                const ths = Array.from(thead.querySelectorAll('tr > th'));
                ths.forEach(function (th, index) {
                    if (th.dataset.dcOrigIdx === undefined) {
                        th.dataset.dcOrigIdx = String(index);
                    }
                });
                if (!Array.isArray(order) || !order.length) return;
                if (ths.length !== order.length) return;
                const rows = table.querySelectorAll('tr');
                rows.forEach(function (row) {
                    const cells = Array.from(row.children);
                    if (cells.length !== order.length) return;
                    const ordered = order.map(function (origIdx) { return cells[origIdx]; });
                    ordered.forEach(function (cell) {
                        if (cell) row.appendChild(cell);
                    });
                });
            }

            function saveWidths() {
                try {
                    localStorage.setItem(key, JSON.stringify(savedWidths));
                } catch (_) {}
            }

            function applyWidths() {
                if (!enableResize) return;
                const ths = thead.querySelectorAll('tr > th');
                let total = 0;
                ths.forEach(function (th, i) {
                    const colKey = 'col_' + i;
                    const w = savedWidths[colKey] || autoWidths[colKey];
                    if (typeof w === 'number' && isFinite(w) && w > 0) {
                        th.style.width = w + 'px';
                        th.style.minWidth = w + 'px';
                        th.style.maxWidth = w + 'px';
                        total += w;
                    } else {
                        total += th.getBoundingClientRect().width || 100;
                    }
                });
                if ((Object.keys(savedWidths).length > 0 || Object.keys(autoWidths).length > 0) && total > 0) {
                    table.style.width = total + 'px';
                }
            }

            function fitNameColumns() {
                if (!enableResize) return;
                const ths = Array.from(thead.querySelectorAll('tr > th'));
                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');
                if (!context) return;

                ths.forEach(function (th, index) {
                    if (!/\bname\b/i.test(th.textContent || '')) return;
                    const colKey = 'col_' + index;
                    const cells = Array.from(table.querySelectorAll('tbody > tr')).map(function (row) {
                        return row.children[index];
                    }).filter(function (cell) {
                        return cell && cell.colSpan <= 1;
                    });
                    cells.forEach(function (cell) {
                        cell.classList.add('dc-wrap-cell');
                    });
                    if (typeof savedWidths[colKey] === 'number') return;

                    let width = 0;
                    function measure(element) {
                        const text = (element.innerText || element.textContent || '').replace(/\s+/g, ' ').trim();
                        if (!text) return;
                        const style = window.getComputedStyle(element);
                        context.font = style.font;
                        width = Math.max(
                            width,
                            context.measureText(text).width
                                + (parseFloat(style.paddingLeft) || 0)
                                + (parseFloat(style.paddingRight) || 0)
                                + 24
                        );
                    }

                    measure(th);
                    cells.forEach(function (cell) {
                        measure(cell);
                    });
                    autoWidths[colKey] = Math.max(80, Math.ceil(width));
                });
            }

            function applySavedOrderToBody() {
                let order = null;
                try {
                    order = JSON.parse(localStorage.getItem(orderKey) || 'null');
                } catch (_) {
                    order = null;
                }
                const ths = Array.from(thead.querySelectorAll('tr > th'));
                if (!Array.isArray(order) || order.length !== ths.length) return;
                const bodyRows = table.querySelectorAll('tbody > tr');
                bodyRows.forEach(function (row) {
                    if (row.dataset.dcOrdered === '1') return;
                    const cells = Array.from(row.children);
                    if (cells.length !== order.length) return;
                    row.dataset.dcOrdered = '1';
                    const ordered = order.map(function (origIdx) { return cells[origIdx]; });
                    ordered.forEach(function (cell) {
                        if (cell) row.appendChild(cell);
                    });
                });
            }

            function attachResizers() {
                if (table._dcApplying) return;
                table._dcApplying = true;
                try {
                applySavedOrderToBody();
                const ths = thead.querySelectorAll('tr > th');
                ths.forEach(function (th, i) {
                    if (th.dataset.dcOrigIdx === undefined) {
                        th.dataset.dcOrigIdx = String(i);
                    }
                    if (enableResize && !th.querySelector('.pl-col-resizer')) {
                        const colKey = 'col_' + i;
                        const resizer = document.createElement('span');
                        resizer.className = 'pl-col-resizer';
                        resizer.setAttribute('role', 'separator');
                        resizer.setAttribute('aria-orientation', 'vertical');
                        resizer.setAttribute('title', 'Drag to resize • Double-click to auto-fit');
                        resizer.dataset.colKey = colKey;

                        resizer.addEventListener('pointerdown', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            th.setAttribute('draggable', 'false');
                            const startX = e.clientX;
                            const startW = Math.max(60, Math.round(th.getBoundingClientRect().width));
                            resizer.classList.add('is-resizing');
                            document.body.style.cursor = 'col-resize';
                            document.body.style.userSelect = 'none';

                            function onMove(ev) {
                                const nextW = Math.max(60, Math.round(startW + (ev.clientX - startX)));
                                savedWidths[colKey] = nextW;
                                delete autoWidths[colKey];
                                applyWidths();
                            }

                            function onUp() {
                                th.setAttribute('draggable', 'true');
                                resizer.classList.remove('is-resizing');
                                document.body.style.cursor = '';
                                document.body.style.userSelect = '';
                                document.removeEventListener('pointermove', onMove);
                                document.removeEventListener('pointerup', onUp);
                                saveWidths();
                            }

                            document.addEventListener('pointermove', onMove);
                            document.addEventListener('pointerup', onUp);
                        });

                        resizer.addEventListener('dblclick', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            delete savedWidths[colKey];
                            th.style.width = '';
                            th.style.minWidth = '';
                            th.style.maxWidth = '';
                            delete autoWidths[colKey];
                            fitNameColumns();
                            saveWidths();
                            applyWidths();
                        });

                        th.appendChild(resizer);
                    }

                    if (!th.dataset.dcDragBound) {
                        th.dataset.dcDragBound = '1';
                        th.setAttribute('draggable', 'true');
                        th.style.cursor = 'grab';

                        th.addEventListener('dragstart', function (e) {
                            if (e.target.closest('.pl-col-resizer')) {
                                e.preventDefault();
                                return;
                            }
                            const currentIdx = Array.prototype.indexOf.call(th.parentNode.children, th);
                            e.dataTransfer.effectAllowed = 'move';
                            e.dataTransfer.setData('text/plain', String(currentIdx));
                            table._dcDragFrom = currentIdx;
                            th.style.opacity = '0.5';
                        });

                        th.addEventListener('dragend', function () {
                            th.style.opacity = '';
                            table._dcDragFrom = null;
                        });

                        th.addEventListener('dragover', function (e) {
                            e.preventDefault();
                            e.dataTransfer.dropEffect = 'move';
                        });

                        th.addEventListener('drop', function (e) {
                            e.preventDefault();
                            const fromIdx = table._dcDragFrom;
                            const toIdx = Array.prototype.indexOf.call(th.parentNode.children, th);
                            if (fromIdx === null || fromIdx === undefined || fromIdx === toIdx || fromIdx < 0 || toIdx < 0) return;

                            const rows = table.querySelectorAll('tr');
                            rows.forEach(function (row) {
                                const cells = row.children;
                                if (fromIdx >= cells.length || toIdx >= cells.length) return;
                                const moved = cells[fromIdx];
                                if (fromIdx < toIdx) {
                                    row.insertBefore(moved, cells[toIdx].nextSibling);
                                } else {
                                    row.insertBefore(moved, cells[toIdx]);
                                }
                            });
                            try {
                                const currentOrder = Array.from(thead.querySelectorAll('tr > th')).map(function (h) {
                                    return parseInt(h.dataset.dcOrigIdx, 10);
                                });
                                localStorage.setItem(orderKey, JSON.stringify(currentOrder));
                            } catch (_) {}
                            applyWidths();
                            table.dispatchEvent(new CustomEvent('dc:columnOrderChanged', { bubbles: true }));
                        });
                    }
                });
                if (enableResize) {
                    fitNameColumns();
                    applyWidths();
                }
                } finally {
                    table._dcApplying = false;
                }
            }

            applySavedOrder();
            attachResizers();

            const headerObserver = new MutationObserver(attachResizers);
            headerObserver.observe(thead, { childList: true, subtree: true });
            const tbody = table.querySelector('tbody');
            if (tbody) {
                const bodyObserver = new MutationObserver(attachResizers);
                bodyObserver.observe(tbody, { childList: true });
            }
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.initDraggableColumns();
    });
})();
</script>
