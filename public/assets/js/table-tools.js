/* ================================================================
   TABLE TOOLS — "Columns" picker + "Print" for any list table.

   Usage:
     <div data-table-tools="institutes"></div>      ← toolbar goes here
     <table id="institutes" data-print-title="All Institutes"> … </table>

   On a <th>:
     data-no-toggle  → always shown, not in the Columns list (e.g. #)
     data-no-print   → left out of the printout (e.g. Actions)
     data-hidden     → hidden until the user ticks it

   The chosen columns are remembered per table in this browser.
   ================================================================ */
(function () {
    'use strict';

    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));

    // Visible text of a cell, without buttons/forms/icons/avatars. The clone
    // is laid out off-screen so innerText keeps real line breaks only.
    const scratch = document.createElement('div');
    scratch.style.cssText = 'position:absolute;left:-10000px;top:0;width:600px;opacity:0;pointer-events:none';

    function cellText(cell) {
        const clone = cell.cloneNode(true);
        clone.querySelectorAll('button, form, .btn, script, .no-print, .table-avatar, .tbl-avatar, .avatar-circle, i.bi')
            .forEach((n) => n.remove());
        const wrap = document.createElement('div');
        wrap.innerHTML = clone.innerHTML;
        scratch.appendChild(wrap);
        if (!scratch.isConnected) document.body.appendChild(scratch);
        const text = wrap.innerText;
        wrap.remove();
        return text.split('\n').map((l) => l.trim()).filter(Boolean).join('\n');
    }

    function setup(holder) {
        const table = document.getElementById(holder.dataset.tableTools);
        if (!table || !table.tHead) return;

        const headers = Array.from(table.tHead.rows[0].cells);
        const storeKey = 'table-cols:' + table.id;
        let hidden;
        try { hidden = JSON.parse(localStorage.getItem(storeKey)); } catch (e) { hidden = null; }
        if (!Array.isArray(hidden)) {
            hidden = headers.map((th, i) => (th.hasAttribute('data-hidden') ? i : null)).filter((i) => i !== null);
        }

        function apply() {
            Array.from(table.rows).forEach((row) => {
                // Skip full-width rows (empty state uses colspan)
                if (row.cells.length !== headers.length) return;
                Array.from(row.cells).forEach((cell, i) => {
                    cell.classList.toggle('tt-hidden', hidden.includes(i));
                });
            });
        }

        // ── Columns dropdown ──
        const items = headers.map((th, i) => {
            if (th.hasAttribute('data-no-toggle')) return '';
            const label = th.innerText.trim() || th.getAttribute('aria-label') || ('Column ' + (i + 1));
            return '<li><label class="dropdown-item tt-col-item">'
                + '<input type="checkbox" class="form-check-input me-2" data-col="' + i + '"' + (hidden.includes(i) ? '' : ' checked') + '>'
                + esc(label) + '</label></li>';
        }).join('');

        holder.classList.add('tt-toolbar');
        holder.innerHTML =
            '<div class="dropdown">'
            + '<button type="button" class="tt-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside">'
            + '<i class="bi bi-layout-three-columns"></i><span>Columns</span></button>'
            + '<ul class="dropdown-menu dropdown-menu-end tt-col-menu">'
            + '<li><h6 class="dropdown-header">Show columns</h6></li>' + items
            + '<li><hr class="dropdown-divider"></li>'
            + '<li><button type="button" class="dropdown-item small" data-tt-reset><i class="bi bi-arrow-counterclockwise me-2"></i>Show all</button></li>'
            + '</ul></div>'
            + '<button type="button" class="tt-btn" data-tt-print><i class="bi bi-printer"></i><span>Print</span></button>';

        holder.addEventListener('change', (e) => {
            const box = e.target.closest('input[data-col]');
            if (!box) return;
            const col = Number(box.dataset.col);
            hidden = box.checked ? hidden.filter((i) => i !== col) : hidden.concat(col);
            localStorage.setItem(storeKey, JSON.stringify(hidden));
            apply();
        });

        // Cards often clip overflow; let the menu float above them.
        const toggle = holder.querySelector('[data-bs-toggle="dropdown"]');
        if (window.bootstrap && toggle) {
            bootstrap.Dropdown.getOrCreateInstance(toggle, {
                popperConfig: (cfg) => Object.assign({}, cfg, { strategy: 'fixed' }),
            });
        }

        holder.querySelector('[data-tt-reset]').addEventListener('click', () => {
            hidden = [];
            localStorage.setItem(storeKey, '[]');
            holder.querySelectorAll('input[data-col]').forEach((b) => { b.checked = true; });
            apply();
        });

        holder.querySelector('[data-tt-print]').addEventListener('click', () => printTable(table, headers, hidden));

        apply();
    }

    function printTable(table, headers, hidden) {
        const cols = headers
            .map((th, i) => i)
            .filter((i) => !hidden.includes(i) && !headers[i].hasAttribute('data-no-print'));

        const head = cols.map((i) => '<th>' + esc(headers[i].innerText.trim()) + '</th>').join('');
        const rows = Array.from(table.tBodies[0] ? table.tBodies[0].rows : [])
            .filter((row) => row.cells.length === headers.length);
        const body = rows
            .map((row) => '<tr>' + cols.map((i) => '<td>' + esc(cellText(row.cells[i])).replace(/\n/g, '<br>') + '</td>').join('') + '</tr>')
            .join('');

        const title = table.dataset.printTitle || document.title;
        const org = document.body.dataset.orgName || '';
        const when = new Date().toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' });

        const html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + esc(title) + '</title><style>'
            + 'body{font-family:"Segoe UI",Arial,sans-serif;color:#111;margin:24px;font-size:12px}'
            + '.hd{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #4361ee;padding-bottom:8px;margin-bottom:14px}'
            + 'h1{font-size:18px;margin:0}.org{font-size:12px;color:#555;margin-top:2px}.meta{font-size:11px;color:#666;text-align:right}'
            + 'table{width:100%;border-collapse:collapse}th{background:#eef1fd;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em}'
            + 'th,td{border:1px solid #ccd3e0;padding:6px 8px;vertical-align:top}tr:nth-child(even) td{background:#fafbff}'
            + '.empty{text-align:center;color:#777;padding:20px}@page{margin:12mm}'
            + '</style></head><body>'
            + '<div class="hd"><div><h1>' + esc(title) + '</h1>' + (org ? '<div class="org">' + esc(org) + '</div>' : '') + '</div>'
            + '<div class="meta">Printed ' + esc(when) + '<br>' + rows.length + ' record(s)</div></div>'
            + '<table><thead><tr>' + head + '</tr></thead><tbody>'
            + (body || '<tr><td class="empty" colspan="' + cols.length + '">No records</td></tr>')
            + '</tbody></table></body></html>';

        const win = window.open('', '_blank', 'width=1000,height=700');
        if (!win) { alert('Please allow pop-ups for this site to print.'); return; }
        win.document.open();
        win.document.write(html);
        win.document.close();
        win.focus();
        // Let the new window lay out before the print dialog opens
        setTimeout(() => { win.print(); }, 250);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-table-tools]').forEach(setup);
    });
})();
